<?php

namespace Database\Factories;

use App\Enums\JenisKelamin;
use App\Enums\StatusPenduduk;
use App\Models\Penduduk;
use App\Models\Rt;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Penduduk>
 */
class PendudukFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $faker = fake('id_ID');

        return [
            'rt_id' => Rt::factory(),
            'nik' => $faker->unique()->numerify('################'),
            'no_kk' => $faker->numerify('################'),
            'nama' => $faker->name(),
            'jenis_kelamin' => $faker->randomElement(JenisKelamin::cases()),
            'tempat_lahir' => $faker->city(),
            'tanggal_lahir' => $faker->date('Y-m-d', '-18 years'),
            'agama' => $faker->randomElement(['Islam', 'Kristen', 'Katolik', 'Hindu', 'Buddha', 'Konghucu']),
            'pendidikan' => $faker->randomElement(['SD', 'SMP', 'SMA', 'Diploma', 'Sarjana']),
            'pekerjaan' => $faker->jobTitle(),
            'status_kawin' => $faker->randomElement(['Belum Kawin', 'Kawin', 'Cerai Hidup', 'Cerai Mati']),
            'hub_dgn_kk' => 'Kepala Keluarga',
            'hub_dgn_kk_urutan' => 1,
            'warga_negara' => 'WNI',
            'negara_nama' => null,
            'no_passport' => null,
            'kitas_kitap' => null,
            'alamat' => $faker->address(),
            'status' => StatusPenduduk::Aktif,
            'tanggal_meninggal' => null,
            'foto_ktp_path' => null,
        ];
    }
}
