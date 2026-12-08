<?php

declare(strict_types=1);

namespace App\Actions\Wilayah;

use App\DataTransferObjects\Wilayah\KetuaData;
use App\Enums\RoleKode;
use App\Enums\StatusPenduduk;
use App\Models\KetuaRt;
use App\Models\Penduduk;
use App\Models\Rt;
use App\Models\User;
use App\Services\Penugasan\SinkronRolePenugasan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

final readonly class TetapkanKetuaRt
{
    public function __construct(private SinkronRolePenugasan $sinkronRole) {}

    public function handle(User $actor, KetuaData $data): bool
    {
        Gate::forUser($actor)->authorize('manageWilayah', User::class);

        return DB::transaction(function () use ($actor, $data): bool {
            $rt = Rt::query()->lockForUpdate()->findOrFail($data->unitId);
            $penduduk = Penduduk::query()
                ->whereKey($data->pendudukId)
                ->where('rt_id', $rt->getKey())
                ->where('status', StatusPenduduk::Aktif)
                ->lockForUpdate()
                ->first();

            if ($penduduk === null) {
                throw ValidationException::withMessages([
                    'ketuaRtForm.pendudukId' => 'Ketua RT harus Penduduk aktif yang tinggal di RT tersebut.',
                ]);
            }

            $activeKetua = $rt->ketuaRts()
                ->where('is_aktif', true)
                ->lockForUpdate()
                ->first();

            if ($activeKetua !== null) {
                $activeKetua->forceFill([
                    'is_aktif' => false,
                    'selesai' => $data->mulai,
                ])->save();
            }

            $ketua = KetuaRt::query()->create([
                'rt_id' => $rt->getKey(),
                'penduduk_id' => $penduduk->getKey(),
                'mulai' => $data->mulai,
                'selesai' => null,
                'is_aktif' => true,
            ]);

            $pendudukIds = array_values(array_unique(array_filter([
                $activeKetua?->penduduk_id,
                $penduduk->getKey(),
            ])));
            sort($pendudukIds);

            $hasAccount = false;

            foreach ($pendudukIds as $pendudukId) {
                $accountExists = $this->sinkronRole->handle($actor, (int) $pendudukId, RoleKode::RukunTetangga);
                $hasAccount = (int) $pendudukId === $penduduk->getKey() ? $accountExists : $hasAccount;
            }

            activity('wilayah')
                ->causedBy($actor)
                ->performedOn($ketua)
                ->withProperties([
                    'rt_id' => $rt->getKey(),
                    'penduduk_id' => $penduduk->getKey(),
                    'ketua_lama_id' => $activeKetua?->getKey(),
                ])
                ->log('Ketua RT ditetapkan');

            return $hasAccount;
        }, 3);
    }
}
