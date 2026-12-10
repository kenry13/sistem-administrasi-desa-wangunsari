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

final readonly class TeruskanSuratDesa
{
    public function __construct(private PencatatTransisiSurat $pencatat) {}

    public function handle(User $aktor, Surat $surat, Pegawai $pegawaiTujuan): Surat
    {
        return $this->pencatat->handle(
            $aktor,
            $surat,
            AksiSurat::Teruskan,
            function (Surat $suratTerkunci) use ($aktor): void {
                Gate::forUser($aktor)->authorize('forwardAtVillage', $suratTerkunci);
            },
            static fn (Surat $suratTerkunci, StatusSurat $statusTujuan): array => [],
            null,
            function (Surat $suratTerkunci) use ($pegawaiTujuan): Pegawai {
                $pegawai = Pegawai::query()
                    ->with('jabatan')
                    ->whereKey($pegawaiTujuan->getKey())
                    ->where('is_aktif', true)
                    ->whereHas('jabatan', fn ($query) => $query->where('menerima_surat', true))
                    ->lockForUpdate()
                    ->first();

                if ($pegawai === null) {
                    throw ValidationException::withMessages([
                        'pegawai_tujuan' => 'Tujuan harus pegawai aktif dengan jabatan yang menerima surat.',
                    ]);
                }

                return $pegawai;
            },
        );
    }
}
