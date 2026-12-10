<?php

declare(strict_types=1);

namespace App\Actions\Surat;

use App\Enums\AksiSurat;
use App\Enums\StatusSurat;
use App\Models\Pegawai;
use App\Models\Surat\Surat;
use App\Models\User;
use App\Services\Surat\PencatatTransisiSurat;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

final readonly class SelesaikanSurat
{
    public function __construct(private PencatatTransisiSurat $pencatat) {}

    public function handle(User $aktor, Surat $surat, ?Pegawai $penandatangan = null): Surat
    {
        return $this->pencatat->handle(
            $aktor,
            $surat,
            AksiSurat::Selesaikan,
            function (Surat $suratTerkunci) use ($aktor): void {
                Gate::forUser($aktor)->authorize('complete', $suratTerkunci);
            },
            function (Surat $suratTerkunci, StatusSurat $statusTujuan) use ($penandatangan): array {
                if (blank($suratTerkunci->no_surat)) {
                    throw ValidationException::withMessages([
                        'no_surat' => 'Surat harus diberi nomor sebelum diselesaikan.',
                    ]);
                }

                $query = Pegawai::query()
                    ->with('jabatan')
                    ->where('is_aktif', true)
                    ->lockForUpdate();

                $pegawai = $penandatangan === null
                    ? $query->whereHas('jabatan', fn ($query) => $query->where('is_kepala_desa', true))
                        ->first()
                    : $query->whereKey($penandatangan->getKey())->first();

                if ($pegawai === null) {
                    throw ValidationException::withMessages([
                        'penandatangan' => $penandatangan === null
                            ? 'Pegawai aktif dengan jabatan Kepala Desa belum tersedia.'
                            : 'Penandatangan harus pegawai aktif.',
                    ]);
                }

                return [
                    'penandatangan_id' => $pegawai->getKey(),
                    'penandatangan_nama' => $pegawai->penduduk()->value('nama'),
                    'penandatangan_nip' => $pegawai->nip,
                    'penandatangan_jabatan' => $pegawai->jabatan->nama,
                    'tanggal_surat' => now('Asia/Jakarta')->toDateString(),
                    'selesai_at' => now('Asia/Jakarta'),
                ];
            },
        );
    }
}
