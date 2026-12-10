<?php

use App\Enums\AksiSurat;
use App\Enums\StatusSurat;
use App\Services\Surat\PetaTransisiSurat;

test('peta mengizinkan semua transisi yang ditetapkan', function (): void {
    $transisiYangDiizinkan = [
        'draft' => [
            'ajukan' => ['menunggu_rt', 'pemilik'],
            'batalkan' => ['dibatalkan', 'pemilik'],
        ],
        'menunggu_rt' => [
            'setujui' => ['menunggu_rw', 'rt'],
            'tolak' => ['perlu_perbaikan', 'rt'],
            'batalkan' => ['dibatalkan', 'pemilik'],
        ],
        'menunggu_rw' => [
            'setujui' => ['menunggu_desa', 'rw'],
            'tolak' => ['perlu_perbaikan', 'rw'],
            'batalkan' => ['dibatalkan', 'pemilik'],
        ],
        'menunggu_desa' => [
            'terima' => ['diproses_desa', 'desa'],
            'tolak' => ['perlu_perbaikan', 'desa'],
        ],
        'diproses_desa' => [
            'teruskan' => ['diproses_desa', 'desa'],
            'beri_nomor' => ['diproses_desa', 'desa'],
            'selesaikan' => ['selesai', 'desa'],
            'tolak' => ['perlu_perbaikan', 'desa'],
        ],
        'perlu_perbaikan' => [
            'ajukan_ulang' => ['menunggu_rt', 'pemilik'],
            'batalkan' => ['dibatalkan', 'pemilik'],
        ],
        'selesai' => [
            'serahkan' => ['diserahkan', 'desa'],
        ],
    ];
    $peta = new PetaTransisiSurat;

    foreach ($transisiYangDiizinkan as $status => $aksiYangDiizinkan) {
        foreach ($aksiYangDiizinkan as $aksi => [$statusTujuan, $tahap]) {
            expect($peta->cari(StatusSurat::from($status), AksiSurat::from($aksi)))
                ->toBe([
                    'status' => StatusSurat::from($statusTujuan),
                    'tahap' => $tahap,
                ]);
        }
    }
});

test('peta menolak setiap pasangan status dan aksi yang tidak terdaftar', function (): void {
    $transisiYangDiizinkan = [
        'draft' => ['ajukan', 'batalkan'],
        'menunggu_rt' => ['setujui', 'tolak', 'batalkan'],
        'menunggu_rw' => ['setujui', 'tolak', 'batalkan'],
        'menunggu_desa' => ['terima', 'tolak'],
        'diproses_desa' => ['teruskan', 'beri_nomor', 'selesaikan', 'tolak'],
        'perlu_perbaikan' => ['ajukan_ulang', 'batalkan'],
        'selesai' => ['serahkan'],
    ];
    $peta = new PetaTransisiSurat;

    foreach (StatusSurat::cases() as $status) {
        foreach (AksiSurat::cases() as $aksi) {
            $diizinkan = in_array($aksi->value, $transisiYangDiizinkan[$status->value] ?? [], true);

            if (! $diizinkan) {
                expect($peta->cari($status, $aksi))->toBeNull();
            }
        }
    }
});
