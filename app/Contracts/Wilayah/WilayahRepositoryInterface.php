<?php

declare(strict_types=1);

namespace App\Contracts\Wilayah;

use App\DataTransferObjects\Wilayah\WilayahListFilter;
use App\Models\KetuaRt;
use App\Models\KetuaRw;
use App\Models\Penduduk;
use App\Models\Rt;
use App\Models\Rw;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface WilayahRepositoryInterface
{
    /** @return LengthAwarePaginator<int, Rw> */
    public function paginateRws(WilayahListFilter $filter): LengthAwarePaginator;

    /** @return LengthAwarePaginator<int, Rt> */
    public function paginateRts(int $rwId, WilayahListFilter $filter): LengthAwarePaginator;

    /** @return LengthAwarePaginator<int, KetuaRw> */
    public function paginateKetuaRwHistory(int $rwId, int $perPage): LengthAwarePaginator;

    /** @return LengthAwarePaginator<int, KetuaRt> */
    public function paginateKetuaRtHistory(int $rtId, int $perPage): LengthAwarePaginator;

    /** @return Collection<int, Penduduk> */
    public function searchPendudukKetua(?int $rtId, ?int $rwId, string $search): Collection;
}
