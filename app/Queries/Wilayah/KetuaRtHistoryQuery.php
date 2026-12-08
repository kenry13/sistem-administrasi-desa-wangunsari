<?php

declare(strict_types=1);

namespace App\Queries\Wilayah;

use App\Models\KetuaRt;
use Illuminate\Database\Eloquent\Builder;

final readonly class KetuaRtHistoryQuery
{
    /** @return Builder<KetuaRt> */
    public function handle(int $rtId): Builder
    {
        return KetuaRt::query()
            ->select(['id', 'rt_id', 'penduduk_id', 'mulai', 'selesai', 'is_aktif'])
            ->with('penduduk:id,nama')
            ->where('rt_id', $rtId)
            ->orderByDesc('mulai')
            ->orderByDesc('id');
    }
}
