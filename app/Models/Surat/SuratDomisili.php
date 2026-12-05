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
 * @property CarbonImmutable|null $tinggal_sejak
 */
#[Fillable(['surat_id', 'alamat', 'alamat_asal', 'tinggal_sejak'])]
final class SuratDomisili extends Model
{
    protected function casts(): array
    {
        return [
            'surat_id' => 'integer',
            'tinggal_sejak' => 'immutable_date',
        ];
    }

    /** @return BelongsTo<Surat, $this> */
    public function surat(): BelongsTo
    {
        return $this->belongsTo(Surat::class);
    }
}
