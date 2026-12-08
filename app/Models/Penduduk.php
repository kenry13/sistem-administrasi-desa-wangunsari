<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\JenisKelamin;
use App\Enums\StatusPenduduk;
use App\Models\Concerns\HasUserAudit;
use App\Models\Surat\Surat;
use Carbon\CarbonImmutable;
use Database\Factories\PendudukFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int $id
 * @property int|null $rt_id
 * @property string $nik
 * @property string|null $no_kk
 * @property string $nama
 * @property JenisKelamin $jenis_kelamin
 * @property StatusPenduduk $status
 * @property CarbonImmutable $tanggal_lahir
 * @property CarbonImmutable|null $tanggal_meninggal
 */
#[Fillable([
    'rt_id',
    'nik',
    'no_kk',
    'nama',
    'jenis_kelamin',
    'tempat_lahir',
    'tanggal_lahir',
    'agama',
    'pendidikan',
    'pekerjaan',
    'status_kawin',
    'hub_dgn_kk',
    'hub_dgn_kk_urutan',
    'warga_negara',
    'negara_nama',
    'no_passport',
    'kitas_kitap',
    'alamat',
    'status',
    'tanggal_meninggal',
    'foto_ktp_path',
])]
final class Penduduk extends Model
{
    /** @use HasFactory<PendudukFactory> */
    use HasFactory;

    use HasUserAudit;
    use SoftDeletes;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'rt_id' => 'integer',
            'jenis_kelamin' => JenisKelamin::class,
            'tanggal_lahir' => 'immutable_date',
            'hub_dgn_kk_urutan' => 'integer',
            'status' => StatusPenduduk::class,
            'tanggal_meninggal' => 'immutable_date',
        ];
    }

    /** @return BelongsTo<Rt, $this> */
    public function rt(): BelongsTo
    {
        return $this->belongsTo(Rt::class);
    }

    /** @return HasOne<User, $this> */
    public function user(): HasOne
    {
        return $this->hasOne(User::class);
    }

    /** @return HasMany<PendudukMutasi, $this> */
    public function mutasis(): HasMany
    {
        return $this->hasMany(PendudukMutasi::class);
    }

    /** @return HasMany<Pegawai, $this> */
    public function pegawais(): HasMany
    {
        return $this->hasMany(Pegawai::class);
    }

    /** @return HasMany<KetuaRw, $this> */
    public function ketuaRws(): HasMany
    {
        return $this->hasMany(KetuaRw::class);
    }

    /** @return HasMany<KetuaRt, $this> */
    public function ketuaRts(): HasMany
    {
        return $this->hasMany(KetuaRt::class);
    }

    /** @return HasMany<Surat, $this> */
    public function surats(): HasMany
    {
        return $this->hasMany(Surat::class, 'pemohon_id');
    }

    /** @return HasMany<Surat, $this> */
    public function suratUntuk(): HasMany
    {
        return $this->hasMany(Surat::class, 'untuk_penduduk_id');
    }

    /** @return HasMany<Penduduk, $this> */
    public function keluarga(): HasMany
    {
        return $this->hasMany(self::class, 'no_kk', 'no_kk')
            ->whereNotNull('penduduks.no_kk')
            ->whereKeyNot($this->getKey())
            ->orderBy('hub_dgn_kk_urutan')
            ->orderBy('id');
    }
}
