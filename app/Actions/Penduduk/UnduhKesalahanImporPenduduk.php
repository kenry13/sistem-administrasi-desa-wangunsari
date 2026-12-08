<?php

declare(strict_types=1);

namespace App\Actions\Penduduk;

use App\Models\Penduduk;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Rap2hpoutre\FastExcel\FastExcel;

final class UnduhKesalahanImporPenduduk
{
    public function handle(User $actor, string $token): string
    {
        Gate::forUser($actor)->authorize('create', Penduduk::class);

        $metadata = Cache::get('penduduk:impor:'.$token);
        $report = Cache::get('penduduk:impor:laporan:'.$token);

        if (
            ! is_array($metadata)
            || ($metadata['user_id'] ?? null) !== $actor->getKey()
            || ($metadata['state'] ?? null) !== 'completed'
            || ! is_array($report)
            || ! is_array($report['errors'] ?? null)
            || $report['errors'] === []
        ) {
            throw ValidationException::withMessages(['importForm.file' => 'Berkas kesalahan tidak ditemukan atau sudah kedaluwarsa.']);
        }

        $disk = Storage::disk('local');
        $directory = 'penduduk/downloads';
        $disk->makeDirectory($directory);
        $relativePath = $directory.'/kesalahan-impor-'.Str::random(24).'.xlsx';

        (new FastExcel($report['errors']))
            ->stringValues()
            ->escapeFormulas()
            ->export($disk->path($relativePath));

        return $disk->path($relativePath);
    }
}
