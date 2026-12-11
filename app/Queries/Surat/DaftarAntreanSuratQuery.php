<?php

declare(strict_types=1);

namespace App\Queries\Surat;

use App\Enums\JenisSurat;
use App\Enums\RoleKode;
use App\Enums\StatusSurat;
use App\Models\Pegawai;
use App\Models\Surat\Surat;
use App\Models\Surat\SuratTracking;
use App\Models\User;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;

final readonly class DaftarAntreanSuratQuery
{
    /**
     * @param  array{tahap?: string, pencarian?: string, jenis?: string, dari?: string, sampai?: string, status?: string}  $filter
     */
    public function handle(User $user, array $filter): Paginator
    {
        $statusPerTahap = $this->statusPerTahap($user);
        $tahap = $filter['tahap'] ?? 'semua';
        $statusDiizinkan = $tahap === 'semua'
            ? array_merge(...array_values($statusPerTahap))
            : ($statusPerTahap[$tahap] ?? []);

        $query = Surat::query()
            ->untukPengguna($user)
            ->bukanPemohonAtauTujuan($user)
            ->whereIn('status', $statusDiizinkan)
            ->with([
                'rt:id,rw_id,nomor',
                'rw:id,nomor',
                'trackings' => fn (HasMany $builder) => $builder
                    ->select(['id', 'surat_id', 'ke_pegawai_id', 'waktu'])
                    ->whereNotNull('ke_pegawai_id')
                    ->latest('waktu')
                    ->limit(1),
            ])
            ->addSelect([
                'mulai_tahap_at' => SuratTracking::query()
                    ->select('waktu')
                    ->whereColumn('surat_trackings.surat_id', 'surats.id')
                    ->whereColumn('surat_trackings.status', 'surats.status')
                    ->oldest('waktu')
                    ->limit(1),
            ])
            ->when(
                filled($filter['pencarian'] ?? null),
                function (Builder $builder) use ($filter): void {
                    $pencarian = trim($filter['pencarian']);
                    $builder->where(function (Builder $builder) use ($pencarian): void {
                        $builder->where('no_resi', 'like', "%{$pencarian}%")
                            ->orWhere('pemohon_nama', 'like', "%{$pencarian}%")
                            ->orWhere('untuk_nama', 'like', "%{$pencarian}%");
                    });
                },
            )
            ->when(
                ($jenis = JenisSurat::tryFrom($filter['jenis'] ?? '')) !== null,
                fn (Builder $builder) => $builder->where('jenis', $jenis),
            )
            ->when(
                filled($filter['dari'] ?? null),
                fn (Builder $builder) => $builder->whereDate('diajukan_at', '>=', $filter['dari']),
            )
            ->when(
                filled($filter['sampai'] ?? null),
                fn (Builder $builder) => $builder->whereDate('diajukan_at', '<=', $filter['sampai']),
            );

        $status = StatusSurat::tryFrom($filter['status'] ?? '');

        if (
            $status !== null
            && in_array($status->value, $statusPerTahap['desa'] ?? [], true)
            && in_array($status->value, $statusDiizinkan, true)
        ) {
            $query->where('status', $status);
        }

        return $query
            ->orderByRaw('COALESCE(mulai_tahap_at, surats.diajukan_at) ASC')
            ->orderBy('id')
            ->simplePaginate(15);
    }

    /**
     * @return array<string, list<string>>
     */
    private function statusPerTahap(User $user): array
    {
        $status = [];

        if ($user->hasRole(RoleKode::RukunTetangga->label()) && $user->can('surat.proses-rt')) {
            $status['rt'] = [StatusSurat::MenungguRt->value];
        }

        if ($user->hasRole(RoleKode::RukunWarga->label()) && $user->can('surat.proses-rw')) {
            $status['rw'] = [StatusSurat::MenungguRw->value];
        }

        if (
            $user->hasRole(RoleKode::PihakDesa->label())
            && $user->can('surat.proses-desa')
            && Pegawai::query()
                ->where('penduduk_id', $user->penduduk_id)
                ->where('is_aktif', true)
                ->exists()
        ) {
            $status['desa'] = [
                StatusSurat::MenungguDesa->value,
                StatusSurat::DiprosesDesa->value,
            ];
        }

        return $status;
    }
}
