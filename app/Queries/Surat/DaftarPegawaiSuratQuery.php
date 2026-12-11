<?php

declare(strict_types=1);

namespace App\Queries\Surat;

use App\Models\Pegawai;
use Illuminate\Database\Eloquent\Collection;

final readonly class DaftarPegawaiSuratQuery
{
    /**
     * @return Collection<int, Pegawai>
     */
    public function handle(): Collection
    {
        return Pegawai::query()
            ->select(['id', 'penduduk_id', 'jabatan_id', 'is_aktif'])
            ->with([
                'penduduk:id,nama',
                'jabatan:id,nama,is_kepala_desa,menerima_surat',
            ])
            ->where('is_aktif', true)
            ->orderBy('id')
            ->get();
    }
}
