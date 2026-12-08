<?php

declare(strict_types=1);

namespace App\Queries\Wilayah;

use App\Models\KetuaRw;
use Illuminate\Database\Eloquent\Builder;

final readonly class KetuaRwHistoryQuery
{
    /** @return Builder<KetuaRw> */
    public function handle(int $rwId): Builder
    {
        return KetuaRw::query()
            ->select(['id', 'rw_id', 'penduduk_id', 'mulai', 'selesai', 'is_aktif'])
            ->with('penduduk:id,nama')
            ->where('rw_id', $rwId)
            ->orderByDesc('mulai')
            ->orderByDesc('id');
    }
}
