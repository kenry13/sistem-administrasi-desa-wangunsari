<?php

declare(strict_types=1);

namespace App\Queries\Surat;

use App\Models\Penduduk;
use App\Models\Surat\Surat;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

final class DaftarSuratPendudukQuery
{
    public function handle(Penduduk $pemohon, int $perPage = 10): LengthAwarePaginator
    {
        return Surat::query()
            ->where('pemohon_id', $pemohon->getKey())
            ->with(['lampirans', 'keterangan.jenisKeterangan', 'domisili'])
            ->latest('created_at')
            ->latest('id')
            ->paginate($perPage);
    }
}
