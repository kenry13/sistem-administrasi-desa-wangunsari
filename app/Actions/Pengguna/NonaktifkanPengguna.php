<?php

declare(strict_types=1);

namespace App\Actions\Pengguna;

use App\Contracts\Pengguna\PenggunaRepositoryInterface;
use App\Enums\RoleKode;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

final readonly class NonaktifkanPengguna
{
    public function __construct(private PenggunaRepositoryInterface $pengguna) {}

    public function handle(User $actor, User $target): bool
    {
        Gate::forUser($actor)->authorize('toggleActive', $target);

        return DB::transaction(function () use ($actor, $target): bool {
            $user = $this->pengguna->lockUserForUpdate($target->getKey());

            if (! $user->is_active) {
                return false;
            }

            $isAdministrator = $user->hasRole(RoleKode::Administrator->label());

            if ($actor->is($user) && $isAdministrator) {
                throw new AuthorizationException('Administrator tidak dapat menonaktifkan akunnya sendiri.');
            }

            if ($isAdministrator && $this->pengguna->lockActiveAdministrators()->count() <= 1) {
                throw new AuthorizationException('Minimal satu Administrator aktif harus dipertahankan.');
            }

            $user->forceFill(['is_active' => false])->save();

            activity('pengguna')
                ->causedBy($actor)
                ->performedOn($user)
                ->withProperties(['is_active' => false])
                ->log('Akun pengguna dinonaktifkan');

            return true;
        });
    }
}
