<?php

declare(strict_types=1);

namespace App\Actions\Surat;

use App\Enums\StatusSurat;
use App\Models\Surat\Surat;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

final class HapusDraftSurat
{
    public function handle(User $aktor, Surat $surat): void
    {
        $berkas = DB::transaction(function () use ($aktor, $surat): array {
            $suratTerkunci = Surat::query()->lockForUpdate()->findOrFail($surat->getKey());

            abort_unless(
                $aktor->is_active
                    && $aktor->can('surat.ajukan')
                    && $aktor->penduduk_id === $suratTerkunci->pemohon_id
                    && $suratTerkunci->status === StatusSurat::Draft
                    && $suratTerkunci->diajukan_at === null
                    && ! $suratTerkunci->trackings()->where('status', '!=', StatusSurat::Draft->value)->exists(),
                403,
            );

            $lampiran = $suratTerkunci->lampirans()
                ->lockForUpdate()
                ->get(['disk', 'path'])
                ->map(fn ($item): array => ['disk' => $item->disk, 'path' => $item->path])
                ->all();

            $suratTerkunci->lampirans()->delete();
            $suratTerkunci->pihaks()->delete();
            $suratTerkunci->keterangan()->delete();
            $suratTerkunci->domisili()->delete();
            $suratTerkunci->delete();

            return $lampiran;
        }, 3);

        foreach ($berkas as $item) {
            if ($item['disk'] !== config('surat.private_disk')) {
                throw new RuntimeException('Disk lampiran draf tidak sesuai konfigurasi privat.');
            }

            if (! Storage::disk($item['disk'])->delete($item['path'])) {
                throw new RuntimeException('Berkas lampiran draft tidak dapat dihapus.');
            }
        }
    }
}
