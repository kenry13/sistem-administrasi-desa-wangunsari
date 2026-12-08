<?php

declare(strict_types=1);

namespace App\Queries\Wilayah;

use App\Enums\StatusPenduduk;
use App\Models\Penduduk;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

final readonly class KetuaPendudukSearchQuery
{
    /** @return Collection<int, Penduduk> */
    public function handle(?int $rtId, ?int $rwId, string $search): Collection
    {
        $term = trim($search);

        if ($term === '' || ($rtId === null && $rwId === null)) {
            return collect();
        }

        return Penduduk::query()
            ->select(['id', 'rt_id', 'nik', 'nama', 'status'])
            ->withExists('user')
            ->where('status', StatusPenduduk::Aktif)
            ->where(function (Builder $query) use ($term): void {
                $query->where('nama', 'like', '%'.$term.'%')
                    ->orWhere('nik', 'like', '%'.$term.'%');
            })
            ->when($rtId !== null, fn (Builder $query): Builder => $query->where('rt_id', $rtId))
            ->when($rwId !== null, fn (Builder $query): Builder => $query->whereHas(
                'rt',
                fn (Builder $rts): Builder => $rts->where('rw_id', $rwId),
            ))
            ->orderBy('nama')
            ->orderBy('id')
            ->limit(10)
            ->get();
    }
}
