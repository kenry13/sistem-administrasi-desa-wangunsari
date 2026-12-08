<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

#[Signature('penduduk:bersihkan-impor-kedaluwarsa')]
#[Description('Hapus berkas impor dan ekspor penduduk yang kedaluwarsa')]
final class BersihkanImporPendudukKedaluwarsa extends Command
{
    public function handle(): int
    {
        $disk = Storage::disk('local');
        $expiredImports = 0;
        $expiredDownloads = 0;
        $importCutoff = now()->subDay()->getTimestamp();
        $downloadCutoff = now()->subHour()->getTimestamp();

        foreach ($disk->allFiles('penduduk/imports') as $path) {
            if ($disk->lastModified($path) < $importCutoff) {
                $disk->delete($path);
                $expiredImports++;
            }
        }

        foreach ($disk->allFiles('penduduk/downloads') as $path) {
            if ($disk->lastModified($path) < $downloadCutoff) {
                $disk->delete($path);
                $expiredDownloads++;
            }
        }

        $this->info("Berkas impor dihapus: {$expiredImports}; berkas unduhan dihapus: {$expiredDownloads}.");

        return self::SUCCESS;
    }
}
