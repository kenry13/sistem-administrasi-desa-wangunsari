<?php

declare(strict_types=1);

namespace App\Queries\Pengguna;

use App\Models\Penduduk;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

final readonly class CariPendudukQuery
{
    /** @return Collection<int, Penduduk> */
    public function handle(string $search, ?int $exceptUserId, ?int $selectedPendudukId): Collection
    {
        return Penduduk::query()
            ->select(['id', 'nik', 'nama'])
            ->where(function (Builder $query) use ($exceptUserId, $selectedPendudukId): void {
                $query->whereDoesntHave('user');

                if ($exceptUserId !== null) {
                    $query->orWhereHas('user', fn (Builder $users): Builder => $users->whereKey($exceptUserId));
                }

                if ($selectedPendudukId !== null) {
                    $query->orWhereKey($selectedPendudukId);
                }
            })
            ->when($search !== '', function (Builder $query) use ($search): void {
                $term = '%'.$search.'%';

                $query->where(function (Builder $query) use ($term): void {
                    $query->where('nama', 'like', $term)
                        ->orWhere('nik', 'like', $term);
                });
            })
            ->orderBy('nama')
            ->limit(10)
            ->get();
    }
}
