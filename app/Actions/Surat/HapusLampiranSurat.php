<?php

declare(strict_types=1);

namespace App\Actions\Surat;

use App\Enums\StatusPenduduk;
use App\Enums\StatusSurat;
use App\Models\Surat\Surat;
use App\Models\Surat\SuratLampiran;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

final class HapusLampiranSurat
{
    public function handle(User $aktor, SuratLampiran $lampiran): void
    {
        [$diskNama, $path] = DB::transaction(function () use ($aktor, $lampiran): array {
            $lampiranTerkunci = SuratLampiran::query()
                ->lockForUpdate()
                ->with('surat')
                ->findOrFail($lampiran->getKey());
            $surat = Surat::query()->lockForUpdate()->findOrFail($lampiranTerkunci->surat_id);

            abort_unless(
                $aktor->is_active
                    && $aktor->can('surat.ajukan')
                    && $aktor->penduduk_id === $surat->pemohon_id
                    && in_array($surat->status, [StatusSurat::Draft, StatusSurat::PerluPerbaikan], true)
                    && $surat->pemohon()->where('status', StatusPenduduk::Aktif->value)->exists(),
                403,
            );

            abort_unless($lampiranTerkunci->disk === config('surat.private_disk'), 404);
            $lampiranTerkunci->delete();

            return [$lampiranTerkunci->disk, $lampiranTerkunci->path];
        }, 3);

        if (! Storage::disk($diskNama)->delete($path)) {
            throw new RuntimeException('Berkas lampiran tidak dapat dihapus.');
        }
    }
}
