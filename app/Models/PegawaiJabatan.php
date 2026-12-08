<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasUserAudit;
use Database\Factories\PegawaiJabatanFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $nama
 * @property int $urutan
 * @property bool $is_kepala_desa
 * @property bool $menerima_surat
 */
#[Fillable(['nama', 'urutan', 'is_kepala_desa', 'menerima_surat'])]
final class PegawaiJabatan extends Model
{
    /** @use HasFactory<PegawaiJabatanFactory> */
    use HasFactory;

    use HasUserAudit;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'urutan' => 'integer',
            'is_kepala_desa' => 'boolean',
            'menerima_surat' => 'boolean',
        ];
    }

    /** @return HasMany<Pegawai, $this> */
    public function pegawais(): HasMany
    {
        return $this->hasMany(Pegawai::class, 'jabatan_id');
    }
}
