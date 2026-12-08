<?php

declare(strict_types=1);

namespace App\Queries\Penduduk;

use App\Models\Penduduk;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

final readonly class DaftarPendudukQuery
{
    /**
     * @param  array{
     *     search?: string,
     *     id?: int|null,
     *     rwId?: int|null,
     *     rtId?: int|null,
     *     status?: string|null,
     *     excludeStatus?: string|null,
     *     jenisKelamin?: string|null,
     *     perPage?: int
     * }  $filters
     * @return LengthAwarePaginator<int, Penduduk>
     */
    public function handle(array $filters): LengthAwarePaginator
    {
        $perPage = max(1, min($filters['perPage'] ?? 15, 50));

        return $this->filteredQuery($filters)
            ->select([
                'id',
                'rt_id',
                'nik',
                'no_kk',
                'nama',
                'jenis_kelamin',
                'status',
                'tanggal_lahir',
            ])
            ->with([
                'rt:id,rw_id,nomor,nama_daerah',
                'rt.rw:id,nomor',
            ])
            ->orderBy('nama')
            ->orderBy('id')
            ->paginate($perPage);
    }

    /**
     * @param  array{
     *     search?: string,
     *     id?: int|null,
     *     rwId?: int|null,
     *     rtId?: int|null,
     *     status?: string|null,
     *     excludeStatus?: string|null,
     *     jenisKelamin?: string|null
     * }  $filters
     * @return Builder<Penduduk>
     */
    public function forExport(array $filters): Builder
    {
        return $this->filteredQuery($filters)
            ->with(['rt:id,rw_id,nomor,nama_daerah', 'rt.rw:id,nomor'])
            ->orderBy('penduduks.id');
    }

    /**
     * @param array{
     *     search?: string,
     *     id?: int|null,
     *     rwId?: int|null,
     *     rtId?: int|null,
     *     status?: string|null,
     *     excludeStatus?: string|null,
     *     jenisKelamin?: string|null
     * } $filters
     * @return Builder<Penduduk>
     */
    private function filteredQuery(array $filters): Builder
    {
        $search = trim($filters['search'] ?? '');

        return Penduduk::query()
            ->when(($filters['id'] ?? null) !== null, fn (Builder $query): Builder => $query->whereKey($filters['id']))
            ->when($search !== '', function (Builder $query) use ($search): void {
                $term = '%'.$search.'%';

                $query->where(function (Builder $query) use ($term): void {
                    $query->where('nama', 'like', $term)
                        ->orWhere('nik', 'like', $term)
                        ->orWhere('no_kk', 'like', $term);
                });
            })
            ->when(($filters['rwId'] ?? null) !== null, function (Builder $query) use ($filters): void {
                $query->whereHas('rt', function (Builder $query) use ($filters): void {
                    $query->where('rw_id', $filters['rwId']);
                });
            })
            ->when(($filters['rtId'] ?? null) !== null, fn (Builder $query): Builder => $query->where('rt_id', $filters['rtId']))
            ->when(($filters['status'] ?? null) !== null, fn (Builder $query): Builder => $query->where('status', $filters['status']))
            ->when(($filters['excludeStatus'] ?? null) !== null, fn (Builder $query): Builder => $query->where('status', '!=', $filters['excludeStatus']))
            ->when(($filters['jenisKelamin'] ?? null) !== null, fn (Builder $query): Builder => $query->where('jenis_kelamin', $filters['jenisKelamin']));
    }
}
