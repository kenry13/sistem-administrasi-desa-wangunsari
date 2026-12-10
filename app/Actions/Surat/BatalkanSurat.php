<?php

declare(strict_types=1);

namespace App\Actions\Surat;

use App\Enums\AksiSurat;
use App\Enums\StatusSurat;
use App\Models\Surat\Surat;
use App\Models\User;
use App\Services\Surat\PencatatTransisiSurat;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

final readonly class BatalkanSurat
{
    public function __construct(private PencatatTransisiSurat $pencatat) {}

    public function handle(User $aktor, Surat $surat, string $alasan): Surat
    {
        $alasan = trim($alasan);

        if ($alasan === '') {
            throw ValidationException::withMessages([
                'alasan' => 'Alasan pembatalan wajib diisi.',
            ]);
        }

        return $this->pencatat->handle(
            $aktor,
            $surat,
            AksiSurat::Batalkan,
            function (Surat $suratTerkunci) use ($aktor): void {
                Gate::forUser($aktor)->authorize('cancel', $suratTerkunci);
            },
            static function (Surat $suratTerkunci, StatusSurat $statusTujuan) use ($alasan): array {
                return [
                    'dibatalkan_at' => now('Asia/Jakarta'),
                    'alasan_batal' => $alasan,
                ];
            },
            $alasan,
        );
    }
}
