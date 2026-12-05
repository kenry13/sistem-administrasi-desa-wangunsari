<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\JenisMutasi;
use App\Models\Concerns\HasUserAudit;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int|null $penduduk_id
 * @property JenisMutasi $jenis
 * @property CarbonImmutable $tanggal
 */
#[Fillable(['penduduk_id', 'jenis', 'tanggal', 'nama', 'alamat', 'keterangan'])]
final class PendudukMutasi extends Model
{
    use HasUserAudit;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'penduduk_id' => 'integer',
            'jenis' => JenisMutasi::class,
            'tanggal' => 'immutable_date',
        ];
    }

    /** @return BelongsTo<Penduduk, $this> */
    public function penduduk(): BelongsTo
    {
        return $this->belongsTo(Penduduk::class);
    }
}
