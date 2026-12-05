<?php

declare(strict_types=1);

namespace App\Models\Surat;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $surat_id
 * @property int $jenis_keterangan_id
 */
#[Fillable(['surat_id', 'jenis_keterangan_id', 'keperluan'])]
final class SuratKeterangan extends Model
{
    protected function casts(): array
    {
        return [
            'surat_id' => 'integer',
            'jenis_keterangan_id' => 'integer',
        ];
    }

    /** @return BelongsTo<Surat, $this> */
    public function surat(): BelongsTo
    {
        return $this->belongsTo(Surat::class);
    }

    /** @return BelongsTo<JenisSuratKeterangan, $this> */
    public function jenisKeterangan(): BelongsTo
    {
        return $this->belongsTo(JenisSuratKeterangan::class, 'jenis_keterangan_id');
    }
}
