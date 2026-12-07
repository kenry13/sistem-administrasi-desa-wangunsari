<?php

declare(strict_types=1);

namespace App\Queries\Akses;

use App\Enums\RoleKode;
use Illuminate\Support\Collection;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

final readonly class MuatMatriksAksesQuery
{
    /**
     * @return array{
     *     roles: Collection<string, Role>,
     *     permissions: Collection<int, Permission>
     * }
     */
    public function handle(): array
    {
        $roleNames = array_map(
            static fn (RoleKode $role): string => $role->label(),
            RoleKode::cases(),
        );

        return [
            'roles' => Role::query()
                ->where('guard_name', 'web')
                ->whereIn('name', $roleNames)
                ->with('permissions:id,name')
                ->get()
                ->keyBy('name'),
            'permissions' => Permission::query()
                ->where('guard_name', 'web')
                ->orderBy('name')
                ->get(['id', 'name']),
        ];
    }
}
