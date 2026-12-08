<?php

declare(strict_types=1);

namespace App\Actions\Wilayah;

use App\Models\Rw;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

final readonly class HapusRw
{
    public function handle(User $actor, int $targetId): void
    {
        Gate::forUser($actor)->authorize('manageWilayah', User::class);

        DB::transaction(function () use ($actor, $targetId): void {
            $rw = Rw::query()->lockForUpdate()->findOrFail($targetId);

            if ($rw->rts()->exists()) {
                throw ValidationException::withMessages([
                    'rw' => 'RW tidak dapat dihapus karena masih memiliki RT.',
                ]);
            }

            if ($rw->ketuaRws()->exists()) {
                throw ValidationException::withMessages([
                    'rw' => 'RW tidak dapat dihapus karena memiliki riwayat ketua.',
                ]);
            }

            activity('wilayah')
                ->causedBy($actor)
                ->withProperties(['rw_id' => $rw->getKey(), 'nomor' => $rw->nomor])
                ->log('RW dihapus');

            $rw->delete();
        }, 3);
    }
}
