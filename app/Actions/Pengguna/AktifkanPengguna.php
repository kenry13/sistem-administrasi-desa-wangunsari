<?php

declare(strict_types=1);

namespace App\Actions\Pengguna;

use App\Contracts\Pengguna\PenggunaRepositoryInterface;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

final readonly class AktifkanPengguna
{
    public function __construct(private PenggunaRepositoryInterface $pengguna) {}

    public function handle(User $actor, User $target): bool
    {
        Gate::forUser($actor)->authorize('toggleActive', $target);

        return DB::transaction(function () use ($actor, $target): bool {
            $user = $this->pengguna->lockUserForUpdate($target->getKey());

            if ($user->is_active) {
                return false;
            }

            $user->forceFill(['is_active' => true])->save();

            activity('pengguna')
                ->causedBy($actor)
                ->performedOn($user)
                ->withProperties(['is_active' => true])
                ->log('Akun pengguna diaktifkan');

            return true;
        });
    }
}
