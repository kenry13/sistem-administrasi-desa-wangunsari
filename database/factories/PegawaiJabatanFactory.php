<?php

namespace Database\Factories;

use App\Models\PegawaiJabatan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PegawaiJabatan>
 */
class PegawaiJabatanFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nama' => fake('id_ID')->jobTitle(),
            'urutan' => fake()->numberBetween(1, 20),
            'is_kepala_desa' => false,
            'menerima_surat' => true,
        ];
    }
}
