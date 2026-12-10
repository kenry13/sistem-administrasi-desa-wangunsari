<?php

declare(strict_types=1);

namespace App\Actions\Surat;

use App\Enums\AksiSurat;
use App\Enums\StatusSurat;
use App\Models\Penduduk;
use App\Models\Surat\Surat;
use App\Models\User;
use App\Services\Surat\PencatatTransisiSurat;
use Illuminate\Support\Facades\Gate;

final readonly class SetujuiSurat
{
    public function __construct(private PencatatTransisiSurat $pencatat) {}

    public function handle(User $aktor, Surat $surat): Surat
    {
        return $this->pencatat->handle(
            $aktor,
            $surat,
            AksiSurat::Setujui,
            function (Surat $suratTerkunci) use ($aktor): void {
                Gate::forUser($aktor)->authorize('approve', $suratTerkunci);
            },
            function (Surat $suratTerkunci, StatusSurat $statusTujuan) use ($aktor): array {
                $penduduk = Penduduk::query()->findOrFail($aktor->penduduk_id);

                return match ($suratTerkunci->status) {
                    StatusSurat::MenungguRt => [
                        'rt_ketua_nama' => $penduduk->nama,
                        'rt_ketua_nik' => $penduduk->nik,
                    ],
                    StatusSurat::MenungguRw => [
                        'rw_ketua_nama' => $penduduk->nama,
                        'rw_ketua_nik' => $penduduk->nik,
                    ],
                    default => [],
                };
            },
        );
    }
}
