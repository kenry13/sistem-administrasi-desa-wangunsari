<?php

declare(strict_types=1);

namespace App\Queries\Wilayah;

use App\DataTransferObjects\Wilayah\WilayahListFilter;
use App\Models\Penduduk;
use App\Models\Rt;
use App\Models\Rw;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;

final readonly class RwListQuery
{
    /** @return Builder<Rw> */
    public function handle(WilayahListFilter $filter): Builder
    {
        return Rw::query()
            ->select(['id', 'nomor'])
            ->withCount('rts')
            ->addSelect([
                'penduduks_count' => Penduduk::query()
                    ->selectRaw('count(*)')
                    ->whereIn('rt_id', Rt::query()
                        ->select('id')
                        ->whereColumn('rw_id', 'rws.id')),
            ])
            ->withCasts(['penduduks_count' => 'integer'])
            ->with([
                'ketuaRws' => fn (HasMany $query): HasMany => $query
                    ->select(['id', 'rw_id', 'penduduk_id', 'mulai'])
                    ->where('is_aktif', true)
                    ->with('penduduk:id,nama')
                    ->orderByDesc('mulai')
                    ->orderByDesc('id'),
            ])
            ->when(trim($filter->search) !== '', function (Builder $query) use ($filter): void {
                $query->where('nomor', 'like', '%'.trim($filter->search).'%');
            })
            ->orderBy('nomor')
            ->orderBy('id');
    }
}
