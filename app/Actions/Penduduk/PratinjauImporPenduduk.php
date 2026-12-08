<?php

declare(strict_types=1);

namespace App\Actions\Penduduk;

use App\Models\Penduduk;
use App\Models\User;
use App\Services\Penduduk\PendudukSpreadsheet;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use ZipArchive;

final readonly class PratinjauImporPenduduk
{
    public function __construct(private PendudukSpreadsheet $spreadsheet) {}

    /**
     * @return array{
     *     token: string,
     *     counts: array{valid: int, create: int, update: int, skip: int, rejected: int},
     *     errors: list<array{row: int, nik: string, column: string, message: string}>,
     *     canImport: bool,
     *     mode: string,
     *     rows: int
     * }
     */
    public function handle(User $actor, TemporaryUploadedFile $file, string $mode): array
    {
        Gate::forUser($actor)->authorize('create', Penduduk::class);

        if (! in_array($mode, ['skip', 'update'], true)) {
            throw ValidationException::withMessages(['importForm.mode' => 'Pilih cara menangani NIK yang sudah terdaftar.']);
        }

        if (! RateLimiter::attempt('penduduk-import:'.$actor->getKey(), 5, static fn (): bool => true, 3600)) {
            throw ValidationException::withMessages(['importForm.file' => 'Batas impor tercapai. Coba kembali setelah satu jam.']);
        }

        $extension = strtolower($file->getClientOriginalExtension());
        $path = $file->getRealPath();

        if (! in_array($extension, ['xlsx', 'csv'], true) || ! is_string($path) || ! is_file($path)) {
            throw ValidationException::withMessages(['importForm.file' => 'Unggah berkas .xlsx atau .csv yang valid.']);
        }

        if ($file->getSize() > 2 * 1024 * 1024) {
            throw ValidationException::withMessages(['importForm.file' => 'Ukuran berkas maksimum 2 MB.']);
        }

        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($path);

        if (! is_string($mime) || ! $this->hasValidContent($path, $extension, $mime)) {
            throw ValidationException::withMessages(['importForm.file' => 'Isi berkas tidak sesuai dengan format .xlsx atau .csv yang diizinkan.']);
        }

        $token = Str::random(48);
        $storedPath = $file->storeAs('penduduk/imports', $token.'.'.$extension, 'local');

        if (! is_string($storedPath)) {
            throw ValidationException::withMessages(['importForm.file' => 'Berkas tidak dapat disimpan dengan aman. Silakan coba kembali.']);
        }

        $hash = hash_file('sha256', Storage::disk('local')->path($storedPath));

        if (! is_string($hash)) {
            Storage::disk('local')->delete($storedPath);

            throw ValidationException::withMessages(['importForm.file' => 'Berkas tidak dapat diperiksa. Silakan unggah ulang.']);
        }

        $rows = $this->spreadsheet->readRows(Storage::disk('local')->path($storedPath), $extension);

        if (count($rows) > 2000) {
            $result = [
                'counts' => ['valid' => 0, 'create' => 0, 'update' => 0, 'skip' => 0, 'rejected' => 1],
                'errors' => [[
                    'row' => 2002,
                    'nik' => '••••',
                    'column' => 'File',
                    'message' => 'Berkas melebihi batas maksimum 2.000 baris data.',
                ]],
            ];
        } elseif ($rows === []) {
            $result = [
                'counts' => ['valid' => 0, 'create' => 0, 'update' => 0, 'skip' => 0, 'rejected' => 1],
                'errors' => [[
                    'row' => 1,
                    'nik' => '••••',
                    'column' => 'File',
                    'message' => 'Berkas tidak memiliki baris data untuk dipratinjau.',
                ]],
            ];
        } else {
            $result = $this->spreadsheet->validateRows($rows, $mode);
        }

        Cache::put('penduduk:impor:'.$token, [
            'user_id' => $actor->getKey(),
            'path' => $storedPath,
            'extension' => $extension,
            'hash' => $hash,
            'mode' => $mode,
            'state' => 'previewed',
            'expires_at' => now()->addDay()->toIso8601String(),
            'counts' => $result['counts'],
            'rows_count' => count($rows),
        ], now()->addDay());

        return [
            'token' => $token,
            'counts' => $result['counts'],
            'errors' => $result['errors'],
            'canImport' => $result['counts']['valid'] > 0 && count($rows) <= 2000,
            'mode' => $mode,
            'rows' => count($rows),
        ];
    }

    private function hasValidContent(string $path, string $extension, string $mime): bool
    {
        if ($extension === 'csv') {
            return in_array($mime, ['text/csv', 'text/plain', 'application/csv'], true);
        }

        if (! in_array($mime, [
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'application/zip',
        ], true)) {
            return false;
        }

        $archive = new ZipArchive;

        if ($archive->open($path) !== true) {
            return false;
        }

        $hasWorkbook = $archive->locateName('[Content_Types].xml') !== false
            && $archive->locateName('xl/workbook.xml') !== false;
        $hasMacro = false;
        $uncompressedSize = 0;

        for ($index = 0; $index < $archive->numFiles; $index++) {
            $name = strtolower((string) $archive->getNameIndex($index));
            $entry = $archive->statIndex($index);

            if (! is_array($entry) || ! is_int($entry['size'] ?? null)) {
                $archive->close();

                return false;
            }

            $uncompressedSize += $entry['size'];

            if ($uncompressedSize > 20 * 1024 * 1024) {
                $archive->close();

                return false;
            }

            if (str_contains($name, 'vbaproject.bin')) {
                $hasMacro = true;
                break;
            }
        }

        $archive->close();

        return $hasWorkbook && ! $hasMacro;
    }
}
