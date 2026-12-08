<?php

declare(strict_types=1);

namespace App\Queries\Kepegawaian;

use App\Models\Penduduk;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

final readonly class PegawaiPendudukSearchQuery
{
    /** @return Collection<int, Penduduk> */
    public function handle(string $search, ?int $exceptPegawaiId = null, ?int $selectedPendudukId = null): Collection
    {
        $term = trim($search);

        if ($term === '' && $selectedPendudukId === null) {
            return collect();
        }

        return Penduduk::query()
            ->select(['id', 'rt_id', 'nik', 'nama'])
            ->withExists('user')
            ->where(function (Builder $query) use ($term, $selectedPendudukId): void {
                if ($term !== '') {
                    $query->where('nama', 'like', '%'.$term.'%')
                        ->orWhere('nik', 'like', '%'.$term.'%');
                }

                if ($selectedPendudukId !== null) {
                    $query->orWhereKey($selectedPendudukId);
                }
            })
            ->whereDoesntHave('pegawais', function (Builder $query) use ($exceptPegawaiId): void {
                $query->where('is_aktif', true)
                    ->when($exceptPegawaiId !== null, fn (Builder $query): Builder => $query->whereKeyNot($exceptPegawaiId));
            })
            ->orderBy('nama')
            ->orderBy('id')
            ->limit(10)
            ->get();
    }
}
