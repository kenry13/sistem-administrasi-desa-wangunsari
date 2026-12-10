<?php

declare(strict_types=1);

namespace App\Actions\Surat;

use App\Enums\AksiSurat;
use App\Enums\StatusSurat;
use App\Models\Penduduk;
use App\Models\Rt;
use App\Models\Surat\Surat;
use App\Models\User;
use App\Services\Surat\PencatatTransisiSurat;
use App\Services\Surat\PenomoranSurat;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

final readonly class AjukanSurat
{
    public function __construct(
        private PencatatTransisiSurat $pencatat,
        private PenomoranSurat $penomoran,
        private ValidasiKelengkapanSurat $validasiKelengkapan,
    ) {}

    public function handle(User $aktor, Surat $surat): Surat
    {
        return $this->pencatat->handle(
            $aktor,
            $surat,
            AksiSurat::Ajukan,
            function (Surat $suratTerkunci) use ($aktor): void {
                Gate::forUser($aktor)->authorize('submit', $suratTerkunci);
            },
            function (Surat $suratTerkunci, StatusSurat $statusTujuan): array {
                $this->validasiKelengkapan->handle($suratTerkunci);

                $pemohon = Penduduk::query()
                    ->lockForUpdate()
                    ->findOrFail($suratTerkunci->pemohon_id);
                $rwId = $pemohon->rt_id === null
                    ? null
                    : Rt::query()->whereKey($pemohon->rt_id)->value('rw_id');
                $untuk = $suratTerkunci->untuk_penduduk_id === null
                    ? null
                    : Penduduk::query()->lockForUpdate()->findOrFail($suratTerkunci->untuk_penduduk_id);
                $waktu = now('Asia/Jakarta');

                return [
                    'diajukan_at' => $waktu,
                    'no_resi' => $this->buatNoResi(),
                    'reg_no' => $this->penomoran->nomorRegistrasi($suratTerkunci->jenis, $waktu->year),
                    'rt_id' => $pemohon->rt_id,
                    'rw_id' => $rwId,
                    'pemohon_nama' => $pemohon->nama,
                    'pemohon_nik' => $pemohon->nik,
                    'untuk_nama' => $untuk?->nama,
                    'untuk_nik' => $untuk?->nik,
                ];
            },
        );
    }

    private function buatNoResi(): string
    {
        $alfabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

        for ($percobaan = 0; $percobaan < 5; $percobaan++) {
            $noResi = 'WS-';

            for ($posisi = 0; $posisi < 12; $posisi++) {
                $noResi .= $alfabet[random_int(0, strlen($alfabet) - 1)];
            }

            if (! Surat::query()->where('no_resi', $noResi)->exists()) {
                return $noResi;
            }
        }

        throw ValidationException::withMessages([
            'no_resi' => 'Nomor resi tidak dapat dibuat saat ini. Silakan ajukan kembali.',
        ]);
    }
}
