<?php

declare(strict_types=1);

namespace App\Queries\Wilayah;

use App\DataTransferObjects\Wilayah\WilayahListFilter;
use App\Models\Rt;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;

final readonly class RtListQuery
{
    /** @return Builder<Rt> */
    public function handle(int $rwId, WilayahListFilter $filter): Builder
    {
        return Rt::query()
            ->select(['id', 'rw_id', 'nomor', 'nama_daerah'])
            ->withCount('penduduks')
            ->with([
                'ketuaRts' => fn (HasMany $query): HasMany => $query
                    ->select(['id', 'rt_id', 'penduduk_id', 'mulai'])
                    ->where('is_aktif', true)
                    ->with('penduduk:id,nama')
                    ->orderByDesc('mulai')
                    ->orderByDesc('id'),
            ])
            ->where('rw_id', $rwId)
            ->when(trim($filter->search) !== '', function (Builder $query) use ($filter): void {
                $term = '%'.trim($filter->search).'%';

                $query->where(function (Builder $query) use ($term): void {
                    $query->where('nomor', 'like', $term)
                        ->orWhere('nama_daerah', 'like', $term);
                });
            })
            ->orderBy('nomor')
            ->orderBy('id');
    }
}
