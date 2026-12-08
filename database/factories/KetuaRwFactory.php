<?php

namespace Database\Factories;

use App\Models\KetuaRw;
use App\Models\Penduduk;
use App\Models\Rw;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<KetuaRw>
 */
class KetuaRwFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'rw_id' => Rw::factory(),
            'penduduk_id' => Penduduk::factory(),
            'mulai' => fake()->optional()->date(),
            'selesai' => null,
            'is_aktif' => true,
        ];
    }
}
