<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingSeeder extends Seeder
{
    public function run(): void
    {
        $settings = [
            'desa.nama' => ['value' => 'Wangunsari', 'group' => 'desa'],
            'desa.kecamatan' => ['value' => null, 'group' => 'desa'],
            'desa.kabupaten' => ['value' => null, 'group' => 'desa'],
            'desa.provinsi' => ['value' => null, 'group' => 'desa'],
            'desa.kode_pos' => ['value' => null, 'group' => 'desa'],
            'desa.alamat' => ['value' => null, 'group' => 'desa'],
            'desa.telepon' => ['value' => null, 'group' => 'desa'],
            'desa.email' => ['value' => null, 'group' => 'desa'],
            'desa.logo' => ['value' => null, 'group' => 'desa'],
            'surat.format_nomor' => [
                'value' => '{urut}/{kode}/{bulan-romawi}/{tahun}',
                'group' => 'surat',
            ],
            'surat.kode.keterangan' => ['value' => 'SKT', 'group' => 'surat'],
            'surat.kode.domisili' => ['value' => 'DOM', 'group' => 'surat'],
            'surat.kode.kelahiran' => ['value' => 'KEL', 'group' => 'surat'],
            'surat.kode.pindah' => ['value' => 'PIN', 'group' => 'surat'],
            'surat.kode.nikah' => ['value' => 'NKH', 'group' => 'surat'],
            'surat.kode.kartu_keluarga' => ['value' => 'KK', 'group' => 'surat'],
            'surat.kode.kematian' => ['value' => 'KMT', 'group' => 'surat'],
        ];

        foreach ($settings as $key => $setting) {
            Setting::query()->firstOrCreate(['key' => $key], $setting);
        }
    }
}
