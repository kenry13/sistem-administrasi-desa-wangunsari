<?php

declare(strict_types=1);

namespace App\Actions\Penduduk;

use App\Enums\StatusPenduduk;
use App\Models\Penduduk;
use App\Models\User;
use App\Services\Penduduk\SinkronkanStatusPenugasan;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

final readonly class UbahPenduduk
{
    public function __construct(private SinkronkanStatusPenugasan $sinkronkanStatus) {}

    public function findForUpdate(User $actor, int $pendudukId): Penduduk
    {
        $penduduk = Penduduk::query()
            ->with('rt:id,rw_id')
            ->findOrFail($pendudukId);
        Gate::forUser($actor)->authorize('update', $penduduk);

        return $penduduk;
    }

    /** @param array<string, mixed> $attributes */
    public function handle(User $actor, int $pendudukId, array $attributes): Penduduk
    {
        $target = Penduduk::query()->findOrFail($pendudukId);
        Gate::forUser($actor)->authorize('update', $target);

        return DB::transaction(function () use ($actor, $pendudukId, $attributes): Penduduk {
            $penduduk = Penduduk::query()->lockForUpdate()->findOrFail($pendudukId);
            $statusSebelumnya = $penduduk->status;
            $nikSebelumnya = $penduduk->nik;
            $penduduk->fill($attributes);

            if ($penduduk->status !== StatusPenduduk::Meninggal) {
                $penduduk->tanggal_meninggal = null;
            }

            $changedFields = array_keys($penduduk->getDirty());
            $penduduk->save();

            $user = User::query()
                ->where('penduduk_id', $penduduk->getKey())
                ->lockForUpdate()
                ->first();

            if ($user !== null && $user->nik !== $penduduk->nik) {
                $user->forceFill(['nik' => $penduduk->nik])->save();
            }

            if (
                in_array($penduduk->status, [StatusPenduduk::Pindah, StatusPenduduk::Meninggal], true)
                && ! in_array($statusSebelumnya, [StatusPenduduk::Pindah, StatusPenduduk::Meninggal], true)
            ) {
                $tanggalEfektif = $penduduk->status === StatusPenduduk::Meninggal
                    ? CarbonImmutable::parse($penduduk->tanggal_meninggal)
                    : CarbonImmutable::today();

                $this->sinkronkanStatus->handle($actor, $penduduk, $tanggalEfektif);
            }

            if ($changedFields !== []) {
                activity('penduduk')
                    ->causedBy($actor)
                    ->performedOn($penduduk)
                    ->withProperties([
                        'penduduk_id' => $penduduk->getKey(),
                        'changed_fields' => $changedFields,
                    ])
                    ->log('Data penduduk diperbarui');
            }

            if ($user !== null && $nikSebelumnya !== $penduduk->nik) {
                activity('penduduk')
                    ->causedBy($actor)
                    ->performedOn($user)
                    ->withProperties([
                        'penduduk_id' => $penduduk->getKey(),
                        'changed_fields' => ['nik'],
                    ])
                    ->log('NIK akun diselaraskan dengan data penduduk');
            }

            return $penduduk->refresh();
        }, 3);
    }
}
