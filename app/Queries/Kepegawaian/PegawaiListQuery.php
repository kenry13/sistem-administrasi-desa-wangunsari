<?php

declare(strict_types=1);

namespace App\Queries\Kepegawaian;

use App\DataTransferObjects\Kepegawaian\PegawaiListFilter;
use App\Models\Pegawai;
use Illuminate\Database\Eloquent\Builder;

final readonly class PegawaiListQuery
{
    /** @return Builder<Pegawai> */
    public function handle(PegawaiListFilter $filter): Builder
    {
        return Pegawai::query()
            ->select(['id', 'nip', 'penduduk_id', 'jabatan_id', 'is_aktif', 'created_at'])
            ->with([
                'penduduk:id,nama,nik',
                'penduduk.user:id,penduduk_id',
                'jabatan:id,nama,urutan,is_kepala_desa',
            ])
            ->when(trim($filter->search) !== '', function (Builder $query) use ($filter): void {
                $term = '%'.trim($filter->search).'%';

                $query->where(function (Builder $query) use ($term): void {
                    $query->where('nip', 'like', $term)
                        ->orWhereHas('penduduk', function (Builder $penduduk) use ($term): void {
                            $penduduk->where('nama', 'like', $term)
                                ->orWhere('nik', 'like', $term);
                        });
                });
            })
            ->when($filter->jabatanId !== null, fn (Builder $query): Builder => $query->where('jabatan_id', $filter->jabatanId))
            ->when($filter->isAktif !== null, fn (Builder $query): Builder => $query->where('is_aktif', $filter->isAktif))
            ->orderBy('penduduk_id')
            ->orderBy('id');
    }
}
