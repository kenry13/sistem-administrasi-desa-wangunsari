<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\RoleKode;
use App\Models\User;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

final class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('pengguna.kelola');
    }

    public function create(User $user): bool
    {
        return $user->can('pengguna.kelola');
    }

    public function update(User $user, User $target): bool
    {
        return $user->can('pengguna.kelola');
    }

    public function toggleActive(User $user, User $target): bool
    {
        return $user->can('pengguna.kelola');
    }

    public function resetPassword(User $user, User $target): bool
    {
        return $user->can('pengguna.kelola');
    }

    public function syncRoles(User $user, User $target): bool
    {
        return $user->can('pengguna.kelola');
    }

    public function manageAccess(User $user): bool
    {
        return $user->can('akses.kelola');
    }

    public function manageWilayah(User $user): bool
    {
        return $user->can('wilayah.kelola');
    }

    public function manageKepegawaian(User $user): bool
    {
        return $user->can('pegawai.kelola');
    }

    public function managePermission(User $user, Role $role, Permission $permission): bool
    {
        if (! $user->can('akses.kelola')) {
            return false;
        }

        return ! (
            $role->name === RoleKode::Administrator->label()
            && str_starts_with($permission->name, 'surat.proses-')
        );
    }

    public function delete(User $user, User $target): bool
    {
        return $user->is($target) && ! $target->hasRole(RoleKode::Administrator->label());
    }
}
