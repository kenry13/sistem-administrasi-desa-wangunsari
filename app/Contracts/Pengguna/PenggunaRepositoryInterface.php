<?php

declare(strict_types=1);

namespace App\Contracts\Pengguna;

use App\DataTransferObjects\Pengguna\PenggunaListFilter;
use App\Models\Penduduk;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface PenggunaRepositoryInterface
{
    /** @return LengthAwarePaginator<int, User> */
    public function paginateUsers(PenggunaListFilter $filter): LengthAwarePaginator;

    /** @return Collection<int, Penduduk> */
    public function searchPenduduks(string $search, ?int $exceptUserId = null, ?int $selectedPendudukId = null): Collection;

    public function findUser(int $id): User;

    public function lockUserForUpdate(int $id): User;

    public function lockPendudukForAccount(int $id): Penduduk;

    public function pendudukIsLinkedToAnotherUser(int $pendudukId, ?int $exceptUserId = null): bool;

    /** @return Collection<int, User> */
    public function lockActiveAdministrators(): Collection;
}
