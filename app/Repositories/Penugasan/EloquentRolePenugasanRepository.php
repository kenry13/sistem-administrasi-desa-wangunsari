<?php

declare(strict_types=1);

namespace App\Repositories\Penugasan;

use App\Contracts\Penugasan\RolePenugasanRepositoryInterface;
use App\Enums\RoleKode;
use App\Models\KetuaRt;
use App\Models\KetuaRw;
use App\Models\Pegawai;
use App\Models\User;
use Illuminate\Support\Collection;
use InvalidArgumentException;

/**
 * Trigger: role synchronization must atomically read active assignments across three domain tables and lock linked accounts.
 */
final readonly class EloquentRolePenugasanRepository implements RolePenugasanRepositoryInterface
{
    /** @return Collection<int, User> */
    public function lockUsersForPenduduk(int $pendudukId): Collection
    {
        return User::query()
            ->with('roles')
            ->where('penduduk_id', $pendudukId)
            ->orderBy('id')
            ->lockForUpdate()
            ->get();
    }

    public function hasActiveAssignment(int $pendudukId, RoleKode $role): bool
    {
        return match ($role) {
            RoleKode::RukunTetangga => KetuaRt::query()
                ->where('penduduk_id', $pendudukId)
                ->where('is_aktif', true)
                ->exists(),
            RoleKode::RukunWarga => KetuaRw::query()
                ->where('penduduk_id', $pendudukId)
                ->where('is_aktif', true)
                ->exists(),
            RoleKode::PihakDesa => Pegawai::query()
                ->where('penduduk_id', $pendudukId)
                ->where('is_aktif', true)
                ->exists(),
            default => throw new InvalidArgumentException('Role ini tidak dapat disinkronkan dari penugasan.'),
        };
    }
}
