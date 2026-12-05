<?php

declare(strict_types=1);

namespace App\Models\Surat;

use App\Enums\JenisLampiran;
use App\Models\Concerns\HasCreatedBy;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $surat_id
 * @property int|null $pihak_id
 * @property JenisLampiran $jenis
 * @property int $ukuran
 */
#[Fillable([
    'surat_id',
    'pihak_id',
    'jenis',
    'disk',
    'path',
    'nama_asli',
    'mime',
    'ukuran',
    'hash',
])]
final class SuratLampiran extends Model
{
    use HasCreatedBy;

    protected function casts(): array
    {
        return [
            'surat_id' => 'integer',
            'pihak_id' => 'integer',
            'jenis' => JenisLampiran::class,
            'ukuran' => 'integer',
        ];
    }

    /** @return BelongsTo<Surat, $this> */
    public function surat(): BelongsTo
    {
        return $this->belongsTo(Surat::class);
    }

    /** @return BelongsTo<SuratPihak, $this> */
    public function pihak(): BelongsTo
    {
        return $this->belongsTo(SuratPihak::class, 'pihak_id');
    }

    /** @return BelongsTo<User, $this> */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
