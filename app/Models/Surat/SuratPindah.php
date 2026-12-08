<?php

declare(strict_types=1);

namespace App\Models\Surat;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $surat_id
 * @property int $jml_pengikut
 */
#[Fillable([
    'surat_id',
    'ke_provinsi',
    'ke_kab_kota',
    'ke_kecamatan',
    'ke_desa_kel',
    'ke_rt',
    'ke_rw',
    'ke_alamat_lengkap',
    'alasan_pindah',
    'jml_pengikut',
])]
final class SuratPindah extends Model
{
    protected function casts(): array
    {
        return [
            'surat_id' => 'integer',
            'jml_pengikut' => 'integer',
        ];
    }

    /** @return BelongsTo<Surat, $this> */
    public function surat(): BelongsTo
    {
        return $this->belongsTo(Surat::class);
    }
}
