<?php

declare(strict_types=1);

namespace App\Models\Surat;

use App\Enums\StatusSurat;
use App\Models\Pegawai;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Factories\Surat\SuratTrackingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * @property int $id
 * @property int $surat_id
 * @property StatusSurat $status
 * @property CarbonImmutable $waktu
 */
#[Fillable([
    'surat_id',
    'status',
    'keterangan',
    'catatan',
    'aktor_id',
    'aktor_nama',
    'aktor_jabatan',
    'ke_pegawai_id',
    'ke_nama',
    'waktu',
])]
final class SuratTracking extends Model
{
    /** @use HasFactory<SuratTrackingFactory> */
    use HasFactory;

    public const UPDATED_AT = null;

    protected function casts(): array
    {
        return [
            'surat_id' => 'integer',
            'status' => StatusSurat::class,
            'aktor_id' => 'integer',
            'ke_pegawai_id' => 'integer',
            'waktu' => 'immutable_datetime',
        ];
    }

    protected static function booted(): void
    {
        self::updating(static function (): void {
            throw new LogicException('Surat tracking tidak dapat diubah.');
        });

        self::deleting(static function (): void {
            throw new LogicException('Surat tracking tidak dapat dihapus.');
        });
    }

    /** @return BelongsTo<Surat, $this> */
    public function surat(): BelongsTo
    {
        return $this->belongsTo(Surat::class);
    }

    /** @return BelongsTo<User, $this> */
    public function aktor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'aktor_id');
    }

    /** @return BelongsTo<Pegawai, $this> */
    public function kePegawai(): BelongsTo
    {
        return $this->belongsTo(Pegawai::class, 'ke_pegawai_id');
    }
}
