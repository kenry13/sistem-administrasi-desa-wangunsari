<?php

declare(strict_types=1);

namespace App\Queries\Penduduk;

use App\Models\Rt;
use App\Models\Rw;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

final readonly class DaftarPilihanWilayahQuery
{
    /**
     * @return array{rws: Collection<int, Rw>, rts: Collection<int, Rt>}
     */
    public function handle(?int $rwId): array
    {
        $rws = Rw::query()
            ->select(['id', 'nomor'])
            ->with([
                'rts' => fn (HasMany $query): HasMany => $query
                    ->select(['id', 'rw_id', 'nomor', 'nama_daerah'])
                    ->orderBy('nomor')
                    ->orderBy('id'),
            ])
            ->orderBy('nomor')
            ->orderBy('id')
            ->get();

        return [
            'rws' => $rws,
            'rts' => $rws->firstWhere('id', $rwId)?->rts ?? collect(),
        ];
    }
}
