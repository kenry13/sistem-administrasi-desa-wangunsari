<?php

declare(strict_types=1);

namespace App\Actions\Wilayah;

use App\DataTransferObjects\Wilayah\KetuaData;
use App\Enums\RoleKode;
use App\Enums\StatusPenduduk;
use App\Models\KetuaRw;
use App\Models\Penduduk;
use App\Models\Rw;
use App\Models\User;
use App\Services\Penugasan\SinkronRolePenugasan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

final readonly class TetapkanKetuaRw
{
    public function __construct(private SinkronRolePenugasan $sinkronRole) {}

    public function handle(User $actor, KetuaData $data): bool
    {
        Gate::forUser($actor)->authorize('manageWilayah', User::class);

        return DB::transaction(function () use ($actor, $data): bool {
            $rw = Rw::query()->lockForUpdate()->findOrFail($data->unitId);
            $penduduk = Penduduk::query()
                ->whereKey($data->pendudukId)
                ->where('status', StatusPenduduk::Aktif)
                ->whereHas('rt', fn (Builder $query): Builder => $query->where('rw_id', $rw->getKey()))
                ->lockForUpdate()
                ->first();

            if ($penduduk === null) {
                throw ValidationException::withMessages([
                    'ketuaRwForm.pendudukId' => 'Ketua RW harus Penduduk aktif yang tinggal di salah satu RT pada RW tersebut.',
                ]);
            }

            $activeKetua = $rw->ketuaRws()
                ->where('is_aktif', true)
                ->lockForUpdate()
                ->first();

            if ($activeKetua !== null) {
                $activeKetua->forceFill([
                    'is_aktif' => false,
                    'selesai' => $data->mulai,
                ])->save();
            }

            $ketua = KetuaRw::query()->create([
                'rw_id' => $rw->getKey(),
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
                $accountExists = $this->sinkronRole->handle($actor, (int) $pendudukId, RoleKode::RukunWarga);
                $hasAccount = (int) $pendudukId === $penduduk->getKey() ? $accountExists : $hasAccount;
            }

            activity('wilayah')
                ->causedBy($actor)
                ->performedOn($ketua)
                ->withProperties([
                    'rw_id' => $rw->getKey(),
                    'penduduk_id' => $penduduk->getKey(),
                    'ketua_lama_id' => $activeKetua?->getKey(),
                ])
                ->log('Ketua RW ditetapkan');

            return $hasAccount;
        }, 3);
    }
}
