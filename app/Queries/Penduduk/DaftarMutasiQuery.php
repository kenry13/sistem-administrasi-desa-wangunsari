<?php

declare(strict_types=1);

namespace App\Queries\Penduduk;

use App\Enums\JenisMutasi;
use App\Models\PendudukMutasi;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

final readonly class DaftarMutasiQuery
{
    /**
     * @param  array{tanggalMulai?: string|null, tanggalAkhir?: string|null, perPage?: int}  $filters
     * @return LengthAwarePaginator<int, PendudukMutasi>
     */
    public function handle(JenisMutasi $jenis, array $filters): LengthAwarePaginator
    {
        return PendudukMutasi::query()
            ->select(['id', 'penduduk_id', 'jenis', 'tanggal', 'nama', 'alamat', 'keterangan'])
            ->with('penduduk:id,nama')
            ->where('jenis', $jenis)
            ->when(
                ($filters['tanggalMulai'] ?? null) !== null,
                fn (Builder $query): Builder => $query->whereDate('tanggal', '>=', $filters['tanggalMulai']),
            )
            ->when(
                ($filters['tanggalAkhir'] ?? null) !== null,
                fn (Builder $query): Builder => $query->whereDate('tanggal', '<=', $filters['tanggalAkhir']),
            )
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->paginate(max(1, min($filters['perPage'] ?? 15, 50)));
    }
}
