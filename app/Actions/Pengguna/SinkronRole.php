<?php

declare(strict_types=1);

namespace App\Actions\Pengguna;

use App\Contracts\Pengguna\PenggunaRepositoryInterface;
use App\Enums\RoleKode;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

final readonly class SinkronRole
{
    public function __construct(private PenggunaRepositoryInterface $pengguna) {}

    /**
     * @param  list<string>  $roleNames
     */
    public function handle(User $actor, User $target, array $roleNames): bool
    {
        Gate::forUser($actor)->authorize('syncRoles', $target);

        $allowedRoleNames = array_map(
            static fn (RoleKode $role): string => $role->label(),
            RoleKode::cases(),
        );
        $roleNames = array_values(array_unique($roleNames));

        if ($roleNames === [] || array_diff($roleNames, $allowedRoleNames) !== []) {
            throw ValidationException::withMessages([
                'form.roleNames' => 'Pilih setidaknya satu role yang tersedia.',
            ]);
        }

        return DB::transaction(function () use ($actor, $target, $roleNames): bool {
            $user = $this->pengguna->lockUserForUpdate($target->getKey());
            $isAdministrator = $user->hasRole(RoleKode::Administrator->label());
            $willRemainAdministrator = in_array(RoleKode::Administrator->label(), $roleNames, true);

            if ($actor->is($user) && $isAdministrator && ! $willRemainAdministrator) {
                throw new AuthorizationException('Administrator tidak dapat menghapus role Administrator miliknya sendiri.');
            }

            if ($user->is_active && $isAdministrator && ! $willRemainAdministrator) {
                $activeAdministrators = $this->pengguna->lockActiveAdministrators();

                if ($activeAdministrators->count() <= 1) {
                    throw new AuthorizationException('Minimal satu Administrator aktif harus dipertahankan.');
                }
            }

            $currentRoleNames = $user->getRoleNames()->all();
            $currentSorted = $currentRoleNames;
            $requestedSorted = $roleNames;
            sort($currentSorted);
            sort($requestedSorted);

            if ($currentSorted === $requestedSorted) {
                return false;
            }

            $existingRoleNames = Role::query()
                ->where('guard_name', 'web')
                ->whereIn('name', $roleNames)
                ->pluck('name')
                ->all();

            if (count($existingRoleNames) !== count($roleNames)) {
                throw ValidationException::withMessages([
                    'form.roleNames' => 'Role yang dipilih tidak tersedia.',
                ]);
            }

            $user->syncRoles($roleNames);

            activity('pengguna')
                ->causedBy($actor)
                ->performedOn($user)
                ->withProperties(['role_names' => $roleNames])
                ->log('Role pengguna diperbarui');

            app(PermissionRegistrar::class)->forgetCachedPermissions();

            return true;
        });
    }
}
