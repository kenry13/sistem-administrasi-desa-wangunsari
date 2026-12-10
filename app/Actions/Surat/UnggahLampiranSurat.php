<?php

declare(strict_types=1);

namespace App\Actions\Surat;

use App\Enums\StatusPenduduk;
use App\Enums\StatusSurat;
use App\Models\Surat\Surat;
use App\Models\Surat\SuratLampiran;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

final class UnggahLampiranSurat
{
    public function handle(User $aktor, Surat $surat, string $jenis, UploadedFile $file): SuratLampiran
    {
        $konfigurasi = config("surat.jenis.{$surat->jenis->value}.lampiran", []);

        if (! array_key_exists($jenis, $konfigurasi)) {
            throw ValidationException::withMessages([
                'lampiran' => 'Jenis lampiran tidak berlaku untuk surat ini.',
            ]);
        }

        $this->otorisasiPemilik($aktor, $surat);

        Validator::make(
            ['file' => $file],
            ['file' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'extensions:jpg,jpeg,png,pdf', 'max:2048']],
        )->validate();

        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($file->getRealPath());
        $ekstensiAsli = strtolower($file->getClientOriginalExtension());

        $ekstensiCocok = match ($mime) {
            'image/jpeg' => in_array($ekstensiAsli, ['jpg', 'jpeg'], true),
            'image/png' => $ekstensiAsli === 'png',
            'application/pdf' => $ekstensiAsli === 'pdf',
            default => false,
        };

        if (! $ekstensiCocok) {
            throw ValidationException::withMessages([
                'lampiran' => 'Berkas harus berupa JPG, PNG, atau PDF yang valid.',
            ]);
        }

        $ekstensi = match ($mime) {
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'application/pdf' => 'pdf',
        };
        $diskNama = config('surat.private_disk');
        $disk = Storage::disk($diskNama);
        $path = $file->storeAs(
            "surat/{$surat->getKey()}",
            Str::uuid().'.'.$ekstensi,
            $diskNama,
        );

        if (! is_string($path)) {
            throw new RuntimeException('Berkas lampiran tidak dapat disimpan.');
        }

        $hash = hash_file('sha256', $disk->path($path));

        if (! is_string($hash)) {
            $disk->delete($path);

            throw new RuntimeException('Hash lampiran tidak dapat dihitung.');
        }

        try {
            [$lampiran, $berkasLama] = DB::transaction(function () use (
                $aktor,
                $surat,
                $jenis,
                $file,
                $mime,
                $hash,
                $diskNama,
                $path,
            ): array {
                $suratTerkunci = Surat::query()->lockForUpdate()->findOrFail($surat->getKey());
                $this->otorisasiPemilik($aktor, $suratTerkunci);
                $lampiran = $suratTerkunci->lampirans()
                    ->where('jenis', $jenis)
                    ->lockForUpdate()
                    ->first();
                $berkasLama = $lampiran === null
                    ? null
                    : ['disk' => $lampiran->disk, 'path' => $lampiran->path];

                if ($lampiran === null) {
                    $lampiran = new SuratLampiran;
                    $lampiran->surat_id = $suratTerkunci->getKey();
                    $lampiran->jenis = $jenis;
                }

                $lampiran->forceFill([
                    'disk' => $diskNama,
                    'path' => $path,
                    'nama_asli' => $file->getClientOriginalName(),
                    'mime' => $mime,
                    'ukuran' => $file->getSize(),
                    'hash' => $hash,
                    'created_by' => $aktor->getKey(),
                ])->save();

                return [$lampiran, $berkasLama];
            }, 3);
        } catch (Throwable $exception) {
            if (! $disk->delete($path)) {
                throw new RuntimeException('Penyimpanan gagal dan berkas sementara tidak dapat dibersihkan.', previous: $exception);
            }

            throw $exception;
        }

        if ($berkasLama !== null && ! Storage::disk($berkasLama['disk'])->delete($berkasLama['path'])) {
            throw new RuntimeException('Lampiran lama tidak dapat dihapus setelah penggantian.');
        }

        return $lampiran;
    }

    private function otorisasiPemilik(User $aktor, Surat $surat): void
    {
        abort_unless(
            $aktor->is_active
                && $aktor->can('surat.ajukan')
                && $aktor->penduduk_id === $surat->pemohon_id
                && in_array($surat->status, [StatusSurat::Draft, StatusSurat::PerluPerbaikan], true)
                && $surat->pemohon()->where('status', StatusPenduduk::Aktif->value)->exists(),
            403,
        );
    }
}
