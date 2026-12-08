<?php

declare(strict_types=1);

namespace App\Services\Penugasan;

use App\Contracts\Penugasan\RolePenugasanRepositoryInterface;
use App\Enums\RoleKode;
use App\Models\User;

final readonly class SinkronRolePenugasan
{
    public function __construct(private RolePenugasanRepositoryInterface $penugasan) {}

    public function handle(User $actor, int $pendudukId, RoleKode $role): bool
    {
        $users = $this->penugasan->lockUsersForPenduduk($pendudukId);

        if ($users->isEmpty()) {
            return false;
        }

        $shouldHaveRole = $this->penugasan->hasActiveAssignment($pendudukId, $role);

        foreach ($users as $user) {
            $hasRole = $user->hasRole($role->label());

            if ($hasRole === $shouldHaveRole) {
                continue;
            }

            if ($shouldHaveRole) {
                $user->assignRole($role->label());
            } else {
                $user->removeRole($role->label());
            }

            activity('penugasan')
                ->causedBy($actor)
                ->performedOn($user)
                ->withProperties([
                    'penduduk_id' => $pendudukId,
                    'role' => $role->label(),
                    'ditetapkan' => $shouldHaveRole,
                ])
                ->log('Role penugasan disinkronkan');
        }

        return true;
    }
}
