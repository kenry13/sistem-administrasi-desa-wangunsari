<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasUserAudit;
use App\Models\Surat\Surat;
use Database\Factories\RtFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $rw_id
 * @property int $nomor
 * @property string|null $nama_daerah
 */
#[Fillable(['rw_id', 'nomor', 'nama_daerah'])]
final class Rt extends Model
{
    /** @use HasFactory<RtFactory> */
    use HasFactory;

    use HasUserAudit;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'rw_id' => 'integer',
            'nomor' => 'integer',
        ];
    }

    /** @return BelongsTo<Rw, $this> */
    public function rw(): BelongsTo
    {
        return $this->belongsTo(Rw::class);
    }

    /** @return HasMany<Penduduk, $this> */
    public function penduduks(): HasMany
    {
        return $this->hasMany(Penduduk::class);
    }

    /** @return HasMany<KetuaRt, $this> */
    public function ketuaRts(): HasMany
    {
        return $this->hasMany(KetuaRt::class);
    }

    /** @return HasMany<Surat, $this> */
    public function surats(): HasMany
    {
        return $this->hasMany(Surat::class);
    }
}
