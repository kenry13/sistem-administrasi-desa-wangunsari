<?php

declare(strict_types=1);

namespace App\Models\Surat;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $tahun
 * @property string $kode
 * @property int $terakhir
 */
#[Fillable(['tahun', 'kode', 'terakhir'])]
final class PenomoranSurat extends Model
{
    protected function casts(): array
    {
        return [
            'tahun' => 'integer',
            'terakhir' => 'integer',
        ];
    }
}
