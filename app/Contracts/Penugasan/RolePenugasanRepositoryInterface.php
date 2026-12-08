<?php

declare(strict_types=1);

namespace App\Contracts\Penugasan;

use App\Enums\RoleKode;
use App\Models\User;
use Illuminate\Support\Collection;

interface RolePenugasanRepositoryInterface
{
    /** @return Collection<int, User> */
    public function lockUsersForPenduduk(int $pendudukId): Collection;

    public function hasActiveAssignment(int $pendudukId, RoleKode $role): bool;
}
