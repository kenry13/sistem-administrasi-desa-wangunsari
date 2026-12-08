<?php

declare(strict_types=1);

namespace App\Models\Surat;

use App\Models\Concerns\HasUserAudit;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $nama
 * @property bool $is_aktif
 */
#[Fillable(['nama', 'is_aktif'])]
final class JenisSuratKeterangan extends Model
{
    use HasUserAudit;

    protected function casts(): array
    {
        return [
            'is_aktif' => 'boolean',
        ];
    }

    /** @return HasMany<SuratKeterangan, $this> */
    public function suratKeterangans(): HasMany
    {
        return $this->hasMany(SuratKeterangan::class, 'jenis_keterangan_id');
    }
}
