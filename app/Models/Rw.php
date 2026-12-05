<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasUserAudit;
use Database\Factories\RwFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $nomor
 */
#[Fillable(['nomor'])]
final class Rw extends Model
{
    /** @use HasFactory<RwFactory> */
    use HasFactory;

    use HasUserAudit;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'nomor' => 'integer',
        ];
    }

    /** @return HasMany<Rt, $this> */
    public function rts(): HasMany
    {
        return $this->hasMany(Rt::class);
    }

    /** @return HasMany<KetuaRw, $this> */
    public function ketuaRws(): HasMany
    {
        return $this->hasMany(KetuaRw::class);
    }
}
