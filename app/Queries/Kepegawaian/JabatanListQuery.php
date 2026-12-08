<?php

declare(strict_types=1);

namespace App\Queries\Kepegawaian;

use App\Models\PegawaiJabatan;
use Illuminate\Database\Eloquent\Builder;

final readonly class JabatanListQuery
{
    /** @return Builder<PegawaiJabatan> */
    public function handle(): Builder
    {
        return PegawaiJabatan::query()
            ->select(['id', 'nama', 'urutan', 'is_kepala_desa', 'menerima_surat'])
            ->withCount('pegawais')
            ->orderBy('urutan')
            ->orderBy('id');
    }
}
