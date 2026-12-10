<?php

declare(strict_types=1);

namespace App\Actions\Surat;

use App\Enums\JenisSurat;
use App\Enums\PeranPihak;
use App\Enums\StatusPenduduk;
use App\Enums\StatusSurat;
use App\Livewire\Forms\Surat\PengajuanSuratForm;
use App\Models\Penduduk;
use App\Models\Surat\Surat;
use App\Models\Surat\SuratDomisili;
use App\Models\Surat\SuratKeterangan;
use App\Models\Surat\SuratPihak;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class SimpanDraftSurat
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(
        User $aktor,
        JenisSurat $jenis,
        array $data,
        ?Surat $surat = null,
    ): Surat {
        $konfigurasi = config("surat.jenis.{$jenis->value}");

        if (! is_array($konfigurasi) || ($konfigurasi['aktif'] ?? false) !== true) {
            throw ValidationException::withMessages([
                'jenis' => 'Jenis surat ini belum tersedia.',
            ]);
        }

        if (! $aktor->is_active || ! $aktor->can('surat.ajukan') || $aktor->penduduk_id === null) {
            abort(403);
        }

        if ($surat !== null) {
            abort_unless(
                $surat->pemohon_id === $aktor->penduduk_id
                    && $surat->jenis === $jenis
                    && in_array($surat->status, [StatusSurat::Draft, StatusSurat::PerluPerbaikan], true),
                403,
            );
        }

        $dataTervalidasi = Validator::make($data, PengajuanSuratForm::rulesUntuk($jenis))->validate();

        return DB::transaction(function () use ($aktor, $jenis, $dataTervalidasi, $surat): Surat {
            $pemohon = Penduduk::query()
                ->whereKey($aktor->penduduk_id)
                ->where('status', StatusPenduduk::Aktif->value)
                ->lockForUpdate()
                ->firstOrFail();
            $tujuan = $this->pendudukTujuan($pemohon, $dataTervalidasi['untukPendudukId'] ?? null);

            if ($surat === null) {
                $surat = new Surat;
                $surat->forceFill([
                    'jenis' => $jenis,
                    'status' => StatusSurat::Draft,
                    'pemohon_id' => $pemohon->getKey(),
                    'untuk_penduduk_id' => $tujuan->is($pemohon) ? null : $tujuan->getKey(),
                    'pemohon_nama' => $pemohon->nama,
                    'pemohon_nik' => $pemohon->nik,
                    'untuk_nama' => $tujuan->is($pemohon) ? null : $tujuan->nama,
                    'untuk_nik' => $tujuan->is($pemohon) ? null : $tujuan->nik,
                    'no_resi' => 'DRAFT-'.Str::uuid(),
                    'created_by' => $aktor->getKey(),
                    'updated_by' => $aktor->getKey(),
                ])->save();
            } else {
                $surat = Surat::query()->lockForUpdate()->findOrFail($surat->getKey());

                if (
                    $surat->pemohon_id !== $pemohon->getKey()
                    || $surat->jenis !== $jenis
                    || ! in_array($surat->status, [StatusSurat::Draft, StatusSurat::PerluPerbaikan], true)
                ) {
                    abort(403);
                }

                $surat->forceFill([
                    'untuk_penduduk_id' => $tujuan->is($pemohon) ? null : $tujuan->getKey(),
                    'pemohon_nama' => $pemohon->nama,
                    'pemohon_nik' => $pemohon->nik,
                    'untuk_nama' => $tujuan->is($pemohon) ? null : $tujuan->nama,
                    'untuk_nik' => $tujuan->is($pemohon) ? null : $tujuan->nik,
                    'updated_by' => $aktor->getKey(),
                ])->save();
            }

            $this->simpanDetail($surat, $jenis, $dataTervalidasi['detail'] ?? []);
            $this->simpanSnapshotSubjek($surat, $tujuan);

            return $surat->refresh()->load([
                'pihaks',
                'lampirans',
                'keterangan.jenisKeterangan',
                'domisili',
            ]);
        }, 3);
    }

    private function pendudukTujuan(Penduduk $pemohon, mixed $tujuanId): Penduduk
    {
        if ($tujuanId === null) {
            return $pemohon;
        }

        if ($pemohon->no_kk === null) {
            throw ValidationException::withMessages([
                'untukPendudukId' => 'Data nomor KK pemohon belum tersedia.',
            ]);
        }

        return Penduduk::query()
            ->where('status', StatusPenduduk::Aktif->value)
            ->where('no_kk', $pemohon->no_kk)
            ->whereKey($tujuanId)
            ->lockForUpdate()
            ->firstOrFail();
    }

    /**
     * @param  array<string, mixed>  $detail
     */
    private function simpanDetail(Surat $surat, JenisSurat $jenis, array $detail): void
    {
        if ($jenis === JenisSurat::Keterangan) {
            if (blank($detail['jenis_keterangan_id'] ?? null)) {
                $surat->keterangan()->delete();

                return;
            }

            SuratKeterangan::query()->updateOrCreate(
                ['surat_id' => $surat->getKey()],
                [
                    'jenis_keterangan_id' => $detail['jenis_keterangan_id'],
                    'keperluan' => $detail['keperluan'] ?? null,
                ],
            );

            return;
        }

        if ($jenis === JenisSurat::Domisili) {
            SuratDomisili::query()->updateOrCreate(
                ['surat_id' => $surat->getKey()],
                [
                    'alamat' => $detail['alamat'] ?? '',
                    'alamat_asal' => $detail['alamat_asal'] ?? null,
                    'tinggal_sejak' => $detail['tinggal_sejak'] ?? null,
                ],
            );
        }
    }

    private function simpanSnapshotSubjek(Surat $surat, Penduduk $subjek): void
    {
        SuratPihak::query()->updateOrCreate(
            [
                'surat_id' => $surat->getKey(),
                'peran' => PeranPihak::Subjek,
                'urutan' => 1,
            ],
            [
                'penduduk_id' => $subjek->getKey(),
                'nik' => $subjek->nik,
                'nik_jenis' => 'NIK',
                'nama' => $subjek->nama,
                'jenis_kelamin' => $subjek->jenis_kelamin,
                'tempat_lahir' => $subjek->tempat_lahir,
                'tanggal_lahir' => $subjek->tanggal_lahir,
                'agama' => $subjek->agama ?? '',
                'pendidikan' => $subjek->pendidikan ?? '',
                'pekerjaan' => $subjek->pekerjaan ?? '',
                'status_kawin' => $subjek->status_kawin ?? '',
                'no_kk' => $subjek->no_kk ?? '',
                'warga_negara' => $subjek->warga_negara,
                'negara_nama' => $subjek->negara_nama ?? '',
                'no_passport' => $subjek->no_passport ?? '',
                'kitas_kitap' => $subjek->kitas_kitap ?? '',
                'alamat' => $subjek->alamat,
            ],
        );
    }
}
