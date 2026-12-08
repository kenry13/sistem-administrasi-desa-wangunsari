<?php

namespace Database\Factories;

use App\Models\Pegawai;
use App\Models\PegawaiJabatan;
use App\Models\Penduduk;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Pegawai>
 */
class PegawaiFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nip' => fake()->optional()->numerify('##################'),
            'penduduk_id' => Penduduk::factory(),
            'jabatan_id' => PegawaiJabatan::factory(),
            'is_aktif' => true,
        ];
    }
}
