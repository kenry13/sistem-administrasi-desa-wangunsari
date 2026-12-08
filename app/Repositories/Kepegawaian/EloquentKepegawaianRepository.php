<?php

declare(strict_types=1);

namespace App\Repositories\Kepegawaian;

use App\Contracts\Kepegawaian\KepegawaianRepositoryInterface;
use App\DataTransferObjects\Kepegawaian\PegawaiListFilter;
use App\Models\Pegawai;
use App\Queries\Kepegawaian\JabatanListQuery;
use App\Queries\Kepegawaian\PegawaiListQuery;
use App\Queries\Kepegawaian\PegawaiPendudukSearchQuery;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Trigger: the employee and position lists share filtered, paginated query shapes and must eager-load displayed relations.
 */
final readonly class EloquentKepegawaianRepository implements KepegawaianRepositoryInterface
{
    public function __construct(
        private PegawaiListQuery $pegawaiList,
        private JabatanListQuery $jabatanList,
        private PegawaiPendudukSearchQuery $pendudukSearch,
    ) {}

    public function paginatePegawais(PegawaiListFilter $filter): LengthAwarePaginator
    {
        return $this->pegawaiList->handle($filter)
            ->paginate(min(max($filter->perPage, 1), 50), ['*'], 'pegawaiPage');
    }

    public function paginateJabatans(int $perPage): LengthAwarePaginator
    {
        return $this->jabatanList->handle()
            ->paginate(min(max($perPage, 1), 50), ['*'], 'jabatanPage');
    }

    public function searchPendudukPegawai(string $search, ?int $exceptPegawaiId = null, ?int $selectedPendudukId = null): Collection
    {
        return $this->pendudukSearch->handle($search, $exceptPegawaiId, $selectedPendudukId);
    }

    public function countActiveKepalaDesa(): int
    {
        return Pegawai::query()
            ->where('is_aktif', true)
            ->whereHas('jabatan', fn (Builder $query): Builder => $query->where('is_kepala_desa', true))
            ->count();
    }
}
