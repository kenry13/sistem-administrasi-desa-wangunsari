<?php

namespace Database\Factories;

use App\Models\Rt;
use App\Models\Rw;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Rt>
 */
class RtFactory extends Factory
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
            'nomor' => fake()->unique()->numberBetween(1, 99),
            'nama_daerah' => fake()->optional()->streetName(),
        ];
    }
}
