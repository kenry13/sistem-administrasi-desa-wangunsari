<?php

declare(strict_types=1);

namespace App\Services\Surat;

use App\Enums\AksiSurat;
use App\Enums\StatusSurat;
use App\Exceptions\TransisiSuratTidakValid;
use App\Models\KetuaRt;
use App\Models\KetuaRw;
use App\Models\Pegawai;
use App\Models\Penduduk;
use App\Models\Surat\Surat;
use App\Models\User;
use Closure;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final readonly class PencatatTransisiSurat
{
    public function __construct(private PetaTransisiSurat $peta) {}

    /**
     * @param  Closure(Surat): void  $otorisasi
     * @param  Closure(Surat, StatusSurat): (array<string, mixed>|null)  $siapkan
     * @param  (Closure(Surat): Pegawai)|null  $tujuan
     */
    public function handle(
        User $aktor,
        Surat $surat,
        AksiSurat $aksi,
        Closure $otorisasi,
        Closure $siapkan,
        ?string $catatan = null,
        ?Closure $tujuan = null,
    ): Surat {
        return DB::transaction(function () use (
            $aktor,
            $surat,
            $aksi,
            $otorisasi,
            $siapkan,
            $catatan,
            $tujuan,
        ): Surat {
            $suratTerkunci = Surat::query()
                ->lockForUpdate()
                ->whereKey($surat->getKey())
                ->firstOrFail();

            if ($surat->status !== $suratTerkunci->status) {
                throw TransisiSuratTidakValid::untuk($suratTerkunci->status, $aksi);
            }

            $transisi = $this->peta->cari($suratTerkunci->status, $aksi);

            if ($transisi === null) {
                throw TransisiSuratTidakValid::untuk($suratTerkunci->status, $aksi);
            }

            $otorisasi($suratTerkunci);

            $pegawaiTujuan = $tujuan === null ? null : $tujuan($suratTerkunci);
            $atribut = $siapkan($suratTerkunci, $transisi['status']);

            if ($atribut === null) {
                return $suratTerkunci;
            }

            $suratTerkunci->forceFill([
                ...$atribut,
                'status' => $transisi['status'],
                'updated_by' => $aktor->getKey(),
            ])->save();

            $aktorSnapshot = $this->snapshotAktor($aktor, $transisi['tahap'], $suratTerkunci);

            $suratTerkunci->trackings()->create([
                'status' => $transisi['status'],
                'keterangan' => $this->keterangan($aksi, $transisi['tahap']),
                'catatan' => $catatan,
                'aktor_id' => $aktor->getKey(),
                'aktor_nama' => $aktorSnapshot['nama'],
                'aktor_jabatan' => $aktorSnapshot['jabatan'],
                'ke_pegawai_id' => $pegawaiTujuan?->getKey(),
                'ke_nama' => $pegawaiTujuan === null
                    ? null
                    : Penduduk::query()->whereKey($pegawaiTujuan->penduduk_id)->value('nama'),
                'waktu' => now('Asia/Jakarta'),
            ]);

            return $suratTerkunci->refresh();
        }, 3);
    }

    /**
     * @return array{nama: string, jabatan: string}
     */
    private function snapshotAktor(User $aktor, string $tahap, Surat $surat): array
    {
        $nama = Penduduk::query()
            ->whereKey($aktor->penduduk_id)
            ->value('nama') ?? $aktor->name;

        $jabatan = match ($tahap) {
            'pemilik' => 'Penduduk',
            'rt' => $this->jabatanKetuaRt($aktor, $surat),
            'rw' => $this->jabatanKetuaRw($aktor, $surat),
            'desa' => $this->jabatanPegawai($aktor),
            default => throw new InvalidArgumentException('Tahap persuratan tidak dikenal.'),
        };

        return ['nama' => $nama, 'jabatan' => $jabatan];
    }

    private function jabatanKetuaRt(User $aktor, Surat $surat): string
    {
        $ketua = KetuaRt::query()
            ->with('rt.rw')
            ->where('penduduk_id', $aktor->penduduk_id)
            ->where('rt_id', $surat->rt_id)
            ->where('is_aktif', true)
            ->where(function ($query): void {
                $query->whereNull('mulai')->orWhereDate('mulai', '<=', now('Asia/Jakarta')->toDateString());
            })
            ->where(function ($query): void {
                $query->whereNull('selesai')->orWhereDate('selesai', '>=', now('Asia/Jakarta')->toDateString());
            })
            ->firstOrFail();

        return sprintf('Ketua RT %02d / RW %02d', $ketua->rt->nomor, $ketua->rt->rw->nomor);
    }

    private function jabatanKetuaRw(User $aktor, Surat $surat): string
    {
        $ketua = KetuaRw::query()
            ->with('rw')
            ->where('penduduk_id', $aktor->penduduk_id)
            ->where('rw_id', $surat->rw_id)
            ->where('is_aktif', true)
            ->where(function ($query): void {
                $query->whereNull('mulai')->orWhereDate('mulai', '<=', now('Asia/Jakarta')->toDateString());
            })
            ->where(function ($query): void {
                $query->whereNull('selesai')->orWhereDate('selesai', '>=', now('Asia/Jakarta')->toDateString());
            })
            ->firstOrFail();

        return sprintf('Ketua RW %02d', $ketua->rw->nomor);
    }

    private function jabatanPegawai(User $aktor): string
    {
        return (string) Pegawai::query()
            ->with('jabatan')
            ->where('penduduk_id', $aktor->penduduk_id)
            ->where('is_aktif', true)
            ->firstOrFail()
            ->jabatan
            ->nama;
    }

    private function keterangan(AksiSurat $aksi, string $tahap): string
    {
        return match ($aksi) {
            AksiSurat::Ajukan => 'Diajukan oleh pemohon',
            AksiSurat::AjukanUlang => 'Diajukan ulang oleh pemohon',
            AksiSurat::Setujui => 'Disetujui '.strtoupper($tahap),
            AksiSurat::Tolak => 'Ditolak '.strtoupper($tahap),
            AksiSurat::Terima => 'Diterima oleh Desa',
            AksiSurat::Teruskan => 'Diteruskan kepada pegawai',
            AksiSurat::BeriNomor => 'Nomor surat diterbitkan',
            AksiSurat::Selesaikan => 'Surat diselesaikan',
            AksiSurat::Serahkan => 'Surat diserahkan kepada pemohon',
            AksiSurat::Batalkan => 'Dibatalkan oleh pemohon',
        };
    }
}
