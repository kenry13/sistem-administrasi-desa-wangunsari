<?php

declare(strict_types=1);

namespace App\Contracts\Akses;

use Illuminate\Support\Collection;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

interface AksesRepositoryInterface
{
    /**
     * @return array{
     *     roles: Collection<string, Role>,
     *     permissions: Collection<int, Permission>
     * }
     */
    public function permissionMatrix(): array;
}
