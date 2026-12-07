<?php

declare(strict_types=1);

namespace App\Repositories\Pengguna;

use App\Contracts\Pengguna\PenggunaRepositoryInterface;
use App\DataTransferObjects\Pengguna\PenggunaListFilter;
use App\Enums\RoleKode;
use App\Models\Penduduk;
use App\Models\User;
use App\Queries\Pengguna\CariPendudukQuery;
use App\Queries\Pengguna\DaftarPenggunaQuery;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

final readonly class EloquentPenggunaRepository implements PenggunaRepositoryInterface
{
    public function __construct(
        private DaftarPenggunaQuery $daftarPengguna,
        private CariPendudukQuery $cariPenduduk,
    ) {}

    public function paginateUsers(PenggunaListFilter $filter): LengthAwarePaginator
    {
        return $this->daftarPengguna
            ->handle($filter)
            ->paginate(min(max($filter->perPage, 1), 50));
    }

    public function searchPenduduks(string $search, ?int $exceptUserId = null, ?int $selectedPendudukId = null): Collection
    {
        return $this->cariPenduduk->handle($search, $exceptUserId, $selectedPendudukId);
    }

    public function findUser(int $id): User
    {
        return User::query()
            ->with(['roles:id,name', 'penduduk:id,nik,nama'])
            ->findOrFail($id);
    }

    public function lockUserForUpdate(int $id): User
    {
        return User::query()
            ->with('roles')
            ->lockForUpdate()
            ->findOrFail($id);
    }

    public function lockPendudukForAccount(int $id): Penduduk
    {
        return Penduduk::query()
            ->lockForUpdate()
            ->findOrFail($id);
    }

    public function pendudukIsLinkedToAnotherUser(int $pendudukId, ?int $exceptUserId = null): bool
    {
        return User::query()
            ->where('penduduk_id', $pendudukId)
            ->when($exceptUserId !== null, fn ($query) => $query->whereKeyNot($exceptUserId))
            ->exists();
    }

    public function lockActiveAdministrators(): Collection
    {
        return User::query()
            ->role(RoleKode::Administrator->label())
            ->where('is_active', true)
            ->lockForUpdate()
            ->get(['id']);
    }
}
