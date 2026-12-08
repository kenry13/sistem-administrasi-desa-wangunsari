<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\PegawaiJabatan;
use Illuminate\Database\Seeder;

class JabatanSeeder extends Seeder
{
    public function run(): void
    {
        // Nama jabatan resmi menyusul dari desa.
        $jabatan = [
            ['nama' => 'Kepala Desa', 'is_kepala_desa' => true, 'menerima_surat' => true],
            ['nama' => 'Sekretaris Desa', 'is_kepala_desa' => false, 'menerima_surat' => true],
            ['nama' => 'Kaur Umum', 'is_kepala_desa' => false, 'menerima_surat' => true],
            ['nama' => 'Kaur Keuangan', 'is_kepala_desa' => false, 'menerima_surat' => false],
            ['nama' => 'Kaur Perencanaan', 'is_kepala_desa' => false, 'menerima_surat' => false],
            ['nama' => 'Kasi Pemerintahan', 'is_kepala_desa' => false, 'menerima_surat' => true],
            ['nama' => 'Kasi Kesejahteraan', 'is_kepala_desa' => false, 'menerima_surat' => true],
            ['nama' => 'Kasi Pelayanan', 'is_kepala_desa' => false, 'menerima_surat' => true],
            ['nama' => 'Staf', 'is_kepala_desa' => false, 'menerima_surat' => true],
        ];

        foreach ($jabatan as $urutan => $atribut) {
            PegawaiJabatan::query()->updateOrCreate(
                ['nama' => $atribut['nama']],
                [
                    'urutan' => $urutan + 1,
                    'is_kepala_desa' => $atribut['is_kepala_desa'],
                    'menerima_surat' => $atribut['menerima_surat'],
                ],
            );
        }
    }
}
