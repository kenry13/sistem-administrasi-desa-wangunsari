<?php

declare(strict_types=1);

namespace App\Models\Surat;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $surat_id
 * @property CarbonImmutable $tanggal
 */
#[Fillable(['surat_id', 'tanggal', 'waktu', 'tempat', 'dengan_seorang', 'calon_a', 'calon_b'])]
final class SuratNikah extends Model
{
    protected function casts(): array
    {
        return [
            'surat_id' => 'integer',
            'tanggal' => 'immutable_date',
        ];
    }

    /** @return BelongsTo<Surat, $this> */
    public function surat(): BelongsTo
    {
        return $this->belongsTo(Surat::class);
    }
}
