<?php

declare(strict_types=1);

namespace App\Queries\Surat;

use App\Enums\StatusSurat;
use App\Models\Penduduk;
use App\Models\Surat\Surat;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Database\Eloquent\Builder;

final readonly class DaftarPelacakanSuratQuery
{
    public function handle(
        Penduduk $penduduk,
        ?string $status = null,
        ?string $nomorResi = null,
    ): Paginator {
        return Surat::query()
            ->where(function (Builder $query) use ($penduduk): void {
                $query->where('pemohon_id', $penduduk->getKey())
                    ->orWhere('untuk_penduduk_id', $penduduk->getKey());
            })
            ->when(
                ($statusSurat = StatusSurat::tryFrom($status ?? '')) !== null,
                fn (Builder $query) => $query->where('status', $statusSurat),
            )
            ->when(
                filled($nomorResi),
                fn (Builder $query) => $query->where('no_resi', 'like', '%'.trim($nomorResi).'%'),
            )
            ->with(['rt:id,rw_id,nomor', 'rw:id,nomor'])
            ->latest('created_at')
            ->latest('id')
            ->simplePaginate(15);
    }
}
