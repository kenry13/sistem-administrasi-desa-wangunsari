<?php

declare(strict_types=1);

namespace App\Models\Surat;

use App\Enums\JenisKelamin;
use App\Enums\PeranPihak;
use App\Models\Penduduk;
use Carbon\CarbonImmutable;
use Database\Factories\Surat\SuratPihakFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $surat_id
 * @property PeranPihak $peran
 * @property int $urutan
 * @property int|null $penduduk_id
 * @property JenisKelamin $jenis_kelamin
 * @property CarbonImmutable $tanggal_lahir
 */
#[Fillable([
    'surat_id',
    'peran',
    'urutan',
    'penduduk_id',
    'nik',
    'nik_jenis',
    'nama',
    'jenis_kelamin',
    'tempat_lahir',
    'tanggal_lahir',
    'agama',
    'pendidikan',
    'pekerjaan',
    'status_kawin',
    'no_kk',
    'warga_negara',
    'negara_nama',
    'no_passport',
    'kitas_kitap',
    'alamat',
    'keterangan',
])]
final class SuratPihak extends Model
{
    /** @use HasFactory<SuratPihakFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'surat_id' => 'integer',
            'peran' => PeranPihak::class,
            'urutan' => 'integer',
            'penduduk_id' => 'integer',
            'jenis_kelamin' => JenisKelamin::class,
            'tanggal_lahir' => 'immutable_date',
        ];
    }

    /** @return BelongsTo<Surat, $this> */
    public function surat(): BelongsTo
    {
        return $this->belongsTo(Surat::class);
    }

    /** @return BelongsTo<Penduduk, $this> */
    public function penduduk(): BelongsTo
    {
        return $this->belongsTo(Penduduk::class);
    }

    /** @return HasMany<SuratLampiran, $this> */
    public function lampirans(): HasMany
    {
        return $this->hasMany(SuratLampiran::class, 'pihak_id');
    }
}
