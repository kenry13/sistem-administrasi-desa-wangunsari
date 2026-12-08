<?php

declare(strict_types=1);

namespace App\Contracts\Kepegawaian;

use App\DataTransferObjects\Kepegawaian\PegawaiListFilter;
use App\Models\Pegawai;
use App\Models\PegawaiJabatan;
use App\Models\Penduduk;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface KepegawaianRepositoryInterface
{
    /** @return LengthAwarePaginator<int, Pegawai> */
    public function paginatePegawais(PegawaiListFilter $filter): LengthAwarePaginator;

    /** @return LengthAwarePaginator<int, PegawaiJabatan> */
    public function paginateJabatans(int $perPage): LengthAwarePaginator;

    /** @return Collection<int, Penduduk> */
    public function searchPendudukPegawai(string $search, ?int $exceptPegawaiId = null, ?int $selectedPendudukId = null): Collection;

    public function countActiveKepalaDesa(): int;
}
