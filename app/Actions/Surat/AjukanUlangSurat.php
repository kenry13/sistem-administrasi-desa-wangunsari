<?php

declare(strict_types=1);

namespace App\Actions\Surat;

use App\Enums\AksiSurat;
use App\Enums\StatusSurat;
use App\Models\Surat\Surat;
use App\Models\User;
use App\Services\Surat\PencatatTransisiSurat;
use Illuminate\Support\Facades\Gate;

final readonly class AjukanUlangSurat
{
    public function __construct(
        private PencatatTransisiSurat $pencatat,
        private ValidasiKelengkapanSurat $validasiKelengkapan,
    ) {}

    public function handle(User $aktor, Surat $surat): Surat
    {
        return $this->pencatat->handle(
            $aktor,
            $surat,
            AksiSurat::AjukanUlang,
            function (Surat $suratTerkunci) use ($aktor): void {
                Gate::forUser($aktor)->authorize('resubmit', $suratTerkunci);
            },
            function (Surat $suratTerkunci, StatusSurat $statusTujuan): array {
                $this->validasiKelengkapan->handle($suratTerkunci);

                return [];
            },
        );
    }
}
