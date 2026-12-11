<?php

declare(strict_types=1);

namespace App\Models\Surat;

use App\Enums\JenisSurat;
use App\Enums\RoleKode;
use App\Enums\StatusSurat;
use App\Models\Concerns\HasUserAudit;
use App\Models\KetuaRt;
use App\Models\KetuaRw;
use App\Models\Pegawai;
use App\Models\Penduduk;
use App\Models\Rt;
use App\Models\Rw;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Factories\Surat\SuratFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int $id
 * @property JenisSurat $jenis
 * @property StatusSurat $status
 * @property int $pemohon_id
 * @property int|null $untuk_penduduk_id
 * @property int|null $rt_id
 * @property int|null $rw_id
 * @property string $pemohon_nama
 * @property string $pemohon_nik
 * @property string|null $untuk_nama
 * @property string|null $untuk_nik
 * @property string $no_resi
 * @property string|null $reg_no
 * @property string|null $no_surat
 * @property CarbonImmutable|null $tanggal_surat
 * @property CarbonImmutable|null $diajukan_at
 * @property CarbonImmutable|null $selesai_at
 * @property CarbonImmutable|null $dibatalkan_at
 */
#[Fillable([
    'jenis',
    'pemohon_id',
    'untuk_penduduk_id',
    'rt_id',
    'rw_id',
    'pemohon_nama',
    'pemohon_nik',
    'untuk_nama',
    'untuk_nik',
    'rt_ketua_nama',
    'rt_ketua_nik',
    'rw_ketua_nama',
    'rw_ketua_nik',
    'penandatangan_id',
    'penandatangan_nama',
    'penandatangan_nip',
    'penandatangan_jabatan',
    'diajukan_at',
    'selesai_at',
    'dibatalkan_at',
    'alasan_batal',
])]
final class Surat extends Model
{
    /** @use HasFactory<SuratFactory> */
    use HasFactory;

    use HasUserAudit;
    use SoftDeletes;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'jenis' => JenisSurat::class,
            'status' => StatusSurat::class,
            'pemohon_id' => 'integer',
            'untuk_penduduk_id' => 'integer',
            'rt_id' => 'integer',
            'rw_id' => 'integer',
            'penandatangan_id' => 'integer',
            'tanggal_surat' => 'immutable_date',
            'diajukan_at' => 'immutable_datetime',
            'selesai_at' => 'immutable_datetime',
            'dibatalkan_at' => 'immutable_datetime',
        ];
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeUntukPengguna(Builder $query, User $user): void
    {
        if ($user->hasAnyRole([
            RoleKode::PihakDesa->label(),
            RoleKode::Administrator->label(),
        ])) {
            return;
        }

        $tanggalHariIni = now('Asia/Jakarta')->toDateString();

        $query->where(function (Builder $scopedQuery) use ($user, $tanggalHariIni): void {
            $hasScope = false;

            if ($user->hasRole(RoleKode::Penduduk->label()) && $user->penduduk_id !== null) {
                $scopedQuery->orWhere('pemohon_id', $user->penduduk_id);
                $hasScope = true;
            }

            if ($user->hasRole(RoleKode::RukunTetangga->label())) {
                $scopedQuery->orWhereIn(
                    'rt_id',
                    KetuaRt::query()
                        ->where('penduduk_id', $user->penduduk_id)
                        ->where('is_aktif', true)
                        ->where(function (Builder $query) use ($tanggalHariIni): void {
                            $query->whereNull('mulai')->orWhereDate('mulai', '<=', $tanggalHariIni);
                        })
                        ->where(function (Builder $query) use ($tanggalHariIni): void {
                            $query->whereNull('selesai')->orWhereDate('selesai', '>=', $tanggalHariIni);
                        })
                        ->select('rt_id'),
                );
                $hasScope = true;
            }

            if ($user->hasRole(RoleKode::RukunWarga->label())) {
                $scopedQuery->orWhereIn(
                    'rw_id',
                    KetuaRw::query()
                        ->where('penduduk_id', $user->penduduk_id)
                        ->where('is_aktif', true)
                        ->where(function (Builder $query) use ($tanggalHariIni): void {
                            $query->whereNull('mulai')->orWhereDate('mulai', '<=', $tanggalHariIni);
                        })
                        ->where(function (Builder $query) use ($tanggalHariIni): void {
                            $query->whereNull('selesai')->orWhereDate('selesai', '>=', $tanggalHariIni);
                        })
                        ->select('rw_id'),
                );
                $hasScope = true;
            }

            if (! $hasScope) {
                $scopedQuery->whereKey([]);
            }
        });
    }

    /**
     * Exclude letters the current officer is not allowed to process themselves.
     *
     * @param  Builder<self>  $query
     */
    public function scopeBukanPemohonAtauTujuan(Builder $query, User $user): void
    {
        if ($user->penduduk_id === null) {
            return;
        }

        $query
            ->where('pemohon_id', '!=', $user->penduduk_id)
            ->where(function (Builder $scopedQuery) use ($user): void {
                $scopedQuery->whereNull('untuk_penduduk_id')
                    ->orWhere('untuk_penduduk_id', '!=', $user->penduduk_id);
            });
    }

    /** @return BelongsTo<Penduduk, $this> */
    public function pemohon(): BelongsTo
    {
        return $this->belongsTo(Penduduk::class, 'pemohon_id');
    }

    /** @return BelongsTo<Penduduk, $this> */
    public function untukPenduduk(): BelongsTo
    {
        return $this->belongsTo(Penduduk::class, 'untuk_penduduk_id');
    }

    /** @return BelongsTo<Rt, $this> */
    public function rt(): BelongsTo
    {
        return $this->belongsTo(Rt::class);
    }

    /** @return BelongsTo<Rw, $this> */
    public function rw(): BelongsTo
    {
        return $this->belongsTo(Rw::class);
    }

    /** @return BelongsTo<Pegawai, $this> */
    public function penandatangan(): BelongsTo
    {
        return $this->belongsTo(Pegawai::class, 'penandatangan_id');
    }

    /** @return HasMany<SuratTracking, $this> */
    public function trackings(): HasMany
    {
        return $this->hasMany(SuratTracking::class);
    }

    /** @return HasMany<SuratPihak, $this> */
    public function pihaks(): HasMany
    {
        return $this->hasMany(SuratPihak::class);
    }

    /** @return HasMany<SuratLampiran, $this> */
    public function lampirans(): HasMany
    {
        return $this->hasMany(SuratLampiran::class);
    }

    /** @return HasOne<SuratKeterangan, $this> */
    public function keterangan(): HasOne
    {
        return $this->hasOne(SuratKeterangan::class);
    }

    /** @return HasOne<SuratDomisili, $this> */
    public function domisili(): HasOne
    {
        return $this->hasOne(SuratDomisili::class);
    }

    /** @return HasOne<SuratKelahiran, $this> */
    public function kelahiran(): HasOne
    {
        return $this->hasOne(SuratKelahiran::class);
    }

    /** @return HasOne<SuratPindah, $this> */
    public function pindah(): HasOne
    {
        return $this->hasOne(SuratPindah::class);
    }

    /** @return HasOne<SuratNikah, $this> */
    public function nikah(): HasOne
    {
        return $this->hasOne(SuratNikah::class);
    }

    /** @return BelongsTo<User, $this> */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** @return BelongsTo<User, $this> */
    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
