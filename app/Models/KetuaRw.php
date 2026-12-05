<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasUserAudit;
use Carbon\CarbonImmutable;
use Database\Factories\KetuaRwFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $rw_id
 * @property int $penduduk_id
 * @property CarbonImmutable|null $mulai
 * @property CarbonImmutable|null $selesai
 * @property bool $is_aktif
 */
#[Fillable(['rw_id', 'penduduk_id', 'mulai', 'selesai', 'is_aktif'])]
final class KetuaRw extends Model
{
    /** @use HasFactory<KetuaRwFactory> */
    use HasFactory;

    use HasUserAudit;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'rw_id' => 'integer',
            'penduduk_id' => 'integer',
            'mulai' => 'immutable_date',
            'selesai' => 'immutable_date',
            'is_aktif' => 'boolean',
        ];
    }

    /** @return BelongsTo<Rw, $this> */
    public function rw(): BelongsTo
    {
        return $this->belongsTo(Rw::class);
    }

    /** @return BelongsTo<Penduduk, $this> */
    public function penduduk(): BelongsTo
    {
        return $this->belongsTo(Penduduk::class);
    }
}
