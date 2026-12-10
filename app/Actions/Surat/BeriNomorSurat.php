<?php

declare(strict_types=1);

namespace App\Actions\Surat;

use App\Enums\AksiSurat;
use App\Enums\StatusSurat;
use App\Models\Surat\Surat;
use App\Models\User;
use App\Services\Surat\PencatatTransisiSurat;
use App\Services\Surat\PenomoranSurat;
use Illuminate\Support\Facades\Gate;

final readonly class BeriNomorSurat
{
    public function __construct(
        private PencatatTransisiSurat $pencatat,
        private PenomoranSurat $penomoran,
    ) {}

    public function handle(User $aktor, Surat $surat): Surat
    {
        return $this->pencatat->handle(
            $aktor,
            $surat,
            AksiSurat::BeriNomor,
            function (Surat $suratTerkunci) use ($aktor): void {
                Gate::forUser($aktor)->authorize('assignNumber', $suratTerkunci);
            },
            function (Surat $suratTerkunci, StatusSurat $statusTujuan): ?array {
                if (filled($suratTerkunci->no_surat)) {
                    return null;
                }

                $waktu = now('Asia/Jakarta');

                return [
                    'no_surat' => $this->penomoran->nomorSurat(
                        $suratTerkunci->jenis,
                        $waktu->year,
                        $waktu->month,
                    ),
                ];
            },
        );
    }
}
