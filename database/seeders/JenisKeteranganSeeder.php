<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Surat\JenisSuratKeterangan;
use Illuminate\Database\Seeder;

class JenisKeteranganSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            'Surat Keterangan Usaha',
            'Belum Kawin',
            'Janda/Duda',
            'Tidak Mampu',
        ] as $nama) {
            JenisSuratKeterangan::query()->firstOrCreate(
                ['nama' => $nama],
                ['is_aktif' => true],
            );
        }
    }
}
