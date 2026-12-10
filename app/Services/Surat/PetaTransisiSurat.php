<?php

declare(strict_types=1);

namespace App\Services\Surat;

use App\Enums\AksiSurat;
use App\Enums\StatusSurat;

final readonly class PetaTransisiSurat
{
    /**
     * @var array<string, array<string, array{status: string, tahap: string}>>
     */
    private const TRANSISI = [
        'draft' => [
            'ajukan' => ['status' => 'menunggu_rt', 'tahap' => 'pemilik'],
            'batalkan' => ['status' => 'dibatalkan', 'tahap' => 'pemilik'],
        ],
        'menunggu_rt' => [
            'setujui' => ['status' => 'menunggu_rw', 'tahap' => 'rt'],
            'tolak' => ['status' => 'perlu_perbaikan', 'tahap' => 'rt'],
            'batalkan' => ['status' => 'dibatalkan', 'tahap' => 'pemilik'],
        ],
        'menunggu_rw' => [
            'setujui' => ['status' => 'menunggu_desa', 'tahap' => 'rw'],
            'tolak' => ['status' => 'perlu_perbaikan', 'tahap' => 'rw'],
            'batalkan' => ['status' => 'dibatalkan', 'tahap' => 'pemilik'],
        ],
        'menunggu_desa' => [
            'terima' => ['status' => 'diproses_desa', 'tahap' => 'desa'],
            'tolak' => ['status' => 'perlu_perbaikan', 'tahap' => 'desa'],
        ],
        'diproses_desa' => [
            'teruskan' => ['status' => 'diproses_desa', 'tahap' => 'desa'],
            'beri_nomor' => ['status' => 'diproses_desa', 'tahap' => 'desa'],
            'selesaikan' => ['status' => 'selesai', 'tahap' => 'desa'],
            'tolak' => ['status' => 'perlu_perbaikan', 'tahap' => 'desa'],
        ],
        'perlu_perbaikan' => [
            'ajukan_ulang' => ['status' => 'menunggu_rt', 'tahap' => 'pemilik'],
            'batalkan' => ['status' => 'dibatalkan', 'tahap' => 'pemilik'],
        ],
        'selesai' => [
            'serahkan' => ['status' => 'diserahkan', 'tahap' => 'desa'],
        ],
    ];

    /**
     * @return array{status: StatusSurat, tahap: string}|null
     */
    public function cari(StatusSurat $status, AksiSurat $aksi): ?array
    {
        $transisi = self::TRANSISI[$status->value][$aksi->value] ?? null;

        if ($transisi === null) {
            return null;
        }

        return [
            'status' => StatusSurat::from($transisi['status']),
            'tahap' => $transisi['tahap'],
        ];
    }
}
