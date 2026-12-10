<?php

declare(strict_types=1);

namespace App\Actions\Surat;

use App\Enums\JenisSurat;
use App\Models\Surat\JenisSuratKeterangan;
use App\Models\Surat\Surat;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

final class ValidasiKelengkapanSurat
{
    public function handle(Surat $surat): void
    {
        $konfigurasi = config("surat.jenis.{$surat->jenis->value}");

        if (! is_array($konfigurasi) || ($konfigurasi['aktif'] ?? false) !== true) {
            throw ValidationException::withMessages([
                'jenis' => 'Jenis surat ini belum tersedia untuk diajukan.',
            ]);
        }

        $detail = match ($surat->jenis) {
            JenisSurat::Keterangan => $surat->keterangan()->first(),
            JenisSurat::Domisili => $surat->domisili()->first(),
            default => null,
        };
        $errors = [];

        foreach ($konfigurasi['bidang'] as $nama => $definisi) {
            $nilai = $detail?->{$nama};

            if ($definisi['wajib'] && blank($nilai)) {
                $errors["detail.{$nama}"] = "Bidang {$definisi['label']} wajib diisi.";
            }

            if (
                ($definisi['sumber'] ?? null) === 'jenis_surat_keterangan'
                && $nilai !== null
                && ! JenisSuratKeterangan::query()
                    ->whereKey($nilai)
                    ->where('is_aktif', true)
                    ->exists()
            ) {
                $errors["detail.{$nama}"] = 'Pilih jenis keterangan yang masih aktif.';
            }
        }

        foreach ($konfigurasi['lampiran'] as $jenis => $definisi) {
            if (! $definisi['wajib']) {
                continue;
            }

            $lampiran = $surat->lampirans()
                ->where('jenis', $jenis)
                ->first();

            if (
                $lampiran === null
                || $lampiran->disk !== config('surat.private_disk')
                || ! Storage::disk($lampiran->disk)->exists($lampiran->path)
            ) {
                $errors["lampiran.{$jenis}"] = "Lampiran {$definisi['label']} wajib diunggah.";
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }
}
