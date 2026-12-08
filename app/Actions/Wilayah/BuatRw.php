<?php

declare(strict_types=1);

namespace App\Actions\Wilayah;

use App\Models\Rw;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

final readonly class BuatRw
{
    public function handle(User $actor, int $nomor): Rw
    {
        Gate::forUser($actor)->authorize('manageWilayah', User::class);

        return DB::transaction(function () use ($actor, $nomor): Rw {
            $rw = Rw::query()->create(['nomor' => $nomor]);

            activity('wilayah')
                ->causedBy($actor)
                ->performedOn($rw)
                ->withProperties(['rw_id' => $rw->getKey(), 'nomor' => $nomor])
                ->log('RW dibuat');

            return $rw;
        }, 3);
    }
}
