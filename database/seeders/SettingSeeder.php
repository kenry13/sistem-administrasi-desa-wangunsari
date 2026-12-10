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
            'desa.kecamatan' => ['value' => '[PLACEHOLDER: isi nama kecamatan]', 'group' => 'desa'],
            'desa.kabupaten' => ['value' => '[PLACEHOLDER: isi nama kabupaten]', 'group' => 'desa'],
            'desa.provinsi' => ['value' => '[PLACEHOLDER: isi nama provinsi]', 'group' => 'desa'],
            'desa.kode_pos' => ['value' => '[PLACEHOLDER: isi kode pos]', 'group' => 'desa'],
            'desa.alamat' => ['value' => '[PLACEHOLDER: isi alamat kantor desa]', 'group' => 'desa'],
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
            Setting::query()->updateOrCreate(['key' => $key], $setting);
        }
    }
}
