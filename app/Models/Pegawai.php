<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasUserAudit;
use App\Models\Surat\Surat;
use App\Models\Surat\SuratTracking;
use Database\Factories\PegawaiFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int $id
 * @property string|null $nip
 * @property int $penduduk_id
 * @property int $jabatan_id
 * @property bool $is_aktif
 */
#[Fillable(['nip', 'penduduk_id', 'jabatan_id', 'is_aktif'])]
final class Pegawai extends Model
{
    /** @use HasFactory<PegawaiFactory> */
    use HasFactory;

    use HasUserAudit;
    use SoftDeletes;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'penduduk_id' => 'integer',
            'jabatan_id' => 'integer',
            'is_aktif' => 'boolean',
        ];
    }

    /** @return BelongsTo<Penduduk, $this> */
    public function penduduk(): BelongsTo
    {
        return $this->belongsTo(Penduduk::class);
    }

    /** @return BelongsTo<PegawaiJabatan, $this> */
    public function jabatan(): BelongsTo
    {
        return $this->belongsTo(PegawaiJabatan::class, 'jabatan_id');
    }

    /** @return HasMany<Surat, $this> */
    public function suratDitandatangani(): HasMany
    {
        return $this->hasMany(Surat::class, 'penandatangan_id');
    }

    /** @return HasMany<SuratTracking, $this> */
    public function trackingTujuan(): HasMany
    {
        return $this->hasMany(SuratTracking::class, 'ke_pegawai_id');
    }
}
