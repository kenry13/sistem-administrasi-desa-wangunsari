<?php

namespace Database\Factories\Surat;

use App\Enums\StatusSurat;
use App\Models\Surat\Surat;
use App\Models\Surat\SuratTracking;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SuratTracking>
 */
class SuratTrackingFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'surat_id' => Surat::factory(),
            'status' => StatusSurat::Draft,
            'keterangan' => 'Surat dibuat',
            'catatan' => null,
            'aktor_id' => null,
            'aktor_nama' => 'Sistem',
            'aktor_jabatan' => 'Sistem',
            'ke_pegawai_id' => null,
            'ke_nama' => null,
            'waktu' => now(),
        ];
    }
}
