<?php

declare(strict_types=1);

namespace App\Actions\Akses;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

final readonly class SinkronIzin
{
    public function handle(User $actor, string $roleName, string $permissionName, bool $granted): bool
    {
        $role = Role::query()
            ->where('guard_name', 'web')
            ->where('name', $roleName)
            ->firstOrFail();
        $permission = Permission::query()
            ->where('guard_name', 'web')
            ->where('name', $permissionName)
            ->firstOrFail();

        Gate::forUser($actor)->authorize('managePermission', [User::class, $role, $permission]);

        $changed = DB::transaction(function () use ($actor, $role, $permission, $granted): bool {
            $role->load('permissions');
            $hasPermission = $role->hasPermissionTo($permission->name, 'web');

            if ($hasPermission === $granted) {
                return false;
            }

            if ($granted) {
                $role->givePermissionTo($permission);
            } else {
                $role->revokePermissionTo($permission);
            }

            activity('akses')
                ->causedBy($actor)
                ->performedOn($role)
                ->withProperties([
                    'role' => $role->name,
                    'permission' => $permission->name,
                    'granted' => $granted,
                ])
                ->log('Izin role diperbarui');

            return true;
        });

        if ($changed) {
            app(PermissionRegistrar::class)->forgetCachedPermissions();
        }

        return $changed;
    }
}
