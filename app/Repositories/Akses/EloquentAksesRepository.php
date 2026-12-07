<?php

declare(strict_types=1);

namespace App\Repositories\Akses;

use App\Contracts\Akses\AksesRepositoryInterface;
use App\Queries\Akses\MuatMatriksAksesQuery;
use Illuminate\Support\Collection;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

final readonly class EloquentAksesRepository implements AksesRepositoryInterface
{
    public function __construct(private MuatMatriksAksesQuery $matriksAkses) {}

    /**
     * @return array{
     *     roles: Collection<string, Role>,
     *     permissions: Collection<int, Permission>
     * }
     */
    public function permissionMatrix(): array
    {
        return $this->matriksAkses->handle();
    }
}
