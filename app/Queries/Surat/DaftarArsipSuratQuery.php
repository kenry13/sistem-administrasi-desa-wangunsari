<?php

declare(strict_types=1);

namespace App\Queries\Surat;

use App\Enums\JenisSurat;
use App\Enums\StatusSurat;
use App\Models\Surat\Surat;
use App\Models\User;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Database\Eloquent\Builder;

final readonly class DaftarArsipSuratQuery
{
    /**
     * @param  array{pencarian?: string, jenis?: string, status?: string, dari?: string, sampai?: string}  $filter
     */
    public function handle(User $user, array $filter): Paginator
    {
        return Surat::query()
            ->select([
                'id',
                'jenis',
                'status',
                'pemohon_id',
                'untuk_penduduk_id',
                'pemohon_nama',
                'no_resi',
                'no_surat',
                'selesai_at',
            ])
            ->untukPengguna($user)
            ->whereIn('status', [
                StatusSurat::Selesai->value,
                StatusSurat::Diserahkan->value,
            ])
            ->when(
                filled($filter['pencarian'] ?? null),
                function (Builder $builder) use ($filter): void {
                    $pencarian = trim($filter['pencarian']);
                    $builder->where(function (Builder $builder) use ($pencarian): void {
                        $builder->where('no_surat', 'like', "%{$pencarian}%")
                            ->orWhere('no_resi', 'like', "%{$pencarian}%")
                            ->orWhere('pemohon_nama', 'like', "%{$pencarian}%")
                            ->orWhere('untuk_nama', 'like', "%{$pencarian}%");
                    });
                },
            )
            ->when(
                ($jenis = JenisSurat::tryFrom($filter['jenis'] ?? '')) !== null,
                fn (Builder $builder) => $builder->where('jenis', $jenis->value),
            )
            ->when(
                in_array($filter['status'] ?? '', [
                    StatusSurat::Selesai->value,
                    StatusSurat::Diserahkan->value,
                ], true),
                fn (Builder $builder) => $builder->where('status', $filter['status']),
            )
            ->when(
                filled($filter['dari'] ?? null),
                fn (Builder $builder) => $builder->whereDate('selesai_at', '>=', $filter['dari']),
            )
            ->when(
                filled($filter['sampai'] ?? null),
                fn (Builder $builder) => $builder->whereDate('selesai_at', '<=', $filter['sampai']),
            )
            ->orderByDesc('selesai_at')
            ->orderByDesc('id')
            ->simplePaginate(15);
    }
}
