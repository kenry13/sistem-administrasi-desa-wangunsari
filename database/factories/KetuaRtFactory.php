<?php

namespace Database\Factories;

use App\Models\KetuaRt;
use App\Models\Penduduk;
use App\Models\Rt;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<KetuaRt>
 */
class KetuaRtFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'rt_id' => Rt::factory(),
            'penduduk_id' => Penduduk::factory(),
            'mulai' => fake()->optional()->date(),
            'selesai' => null,
            'is_aktif' => true,
        ];
    }
}
