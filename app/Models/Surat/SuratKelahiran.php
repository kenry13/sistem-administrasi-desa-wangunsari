<?php

declare(strict_types=1);

namespace App\Models\Surat;

use App\Enums\JenisKelamin;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $surat_id
 * @property CarbonImmutable $tanggal_lahir
 * @property JenisKelamin $jenis_kelamin
 */
#[Fillable([
    'surat_id',
    'nama_anak',
    'tempat_lahir',
    'tanggal_lahir',
    'waktu_lahir',
    'anak_ke',
    'berat',
    'panjang',
    'jenis_kelamin',
])]
final class SuratKelahiran extends Model
{
    protected function casts(): array
    {
        return [
            'surat_id' => 'integer',
            'tanggal_lahir' => 'immutable_date',
            'anak_ke' => 'integer',
            'berat' => 'integer',
            'panjang' => 'integer',
            'jenis_kelamin' => JenisKelamin::class,
        ];
    }

    /** @return BelongsTo<Surat, $this> */
    public function surat(): BelongsTo
    {
        return $this->belongsTo(Surat::class);
    }
}
