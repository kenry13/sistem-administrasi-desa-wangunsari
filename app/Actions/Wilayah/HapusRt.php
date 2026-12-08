<?php

declare(strict_types=1);

namespace App\Actions\Wilayah;

use App\Models\Rt;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

final readonly class HapusRt
{
    public function handle(User $actor, int $targetId): void
    {
        Gate::forUser($actor)->authorize('manageWilayah', User::class);

        DB::transaction(function () use ($actor, $targetId): void {
            $rt = Rt::query()->lockForUpdate()->findOrFail($targetId);

            if ($rt->penduduks()->withTrashed()->exists()) {
                throw ValidationException::withMessages([
                    'rt' => 'RT tidak dapat dihapus karena memiliki data Penduduk, termasuk yang sudah dihapus.',
                ]);
            }

            if ($rt->surats()->withTrashed()->exists()) {
                throw ValidationException::withMessages([
                    'rt' => 'RT tidak dapat dihapus karena memiliki data surat, termasuk yang sudah dihapus.',
                ]);
            }

            if ($rt->ketuaRts()->exists()) {
                throw ValidationException::withMessages([
                    'rt' => 'RT tidak dapat dihapus karena memiliki riwayat ketua.',
                ]);
            }

            activity('wilayah')
                ->causedBy($actor)
                ->withProperties([
                    'rw_id' => $rt->rw_id,
                    'rt_id' => $rt->getKey(),
                    'nomor' => $rt->nomor,
                ])
                ->log('RT dihapus');

            $rt->delete();
        }, 3);
    }
}
