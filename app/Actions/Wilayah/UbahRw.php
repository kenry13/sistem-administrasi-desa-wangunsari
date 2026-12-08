<?php

declare(strict_types=1);

namespace App\Actions\Wilayah;

use App\Models\Rw;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

final readonly class UbahRw
{
    public function handle(User $actor, int $targetId, int $nomor): Rw
    {
        Gate::forUser($actor)->authorize('manageWilayah', User::class);

        return DB::transaction(function () use ($actor, $targetId, $nomor): Rw {
            $rw = Rw::query()->lockForUpdate()->findOrFail($targetId);
            $rw->update(['nomor' => $nomor]);

            activity('wilayah')
                ->causedBy($actor)
                ->performedOn($rw)
                ->withProperties(['rw_id' => $rw->getKey(), 'nomor' => $nomor])
                ->log('RW diperbarui');

            return $rw;
        }, 3);
    }
}
