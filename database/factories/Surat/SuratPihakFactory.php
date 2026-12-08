<?php

namespace Database\Factories\Surat;

use App\Enums\JenisKelamin;
use App\Enums\PeranPihak;
use App\Models\Penduduk;
use App\Models\Surat\Surat;
use App\Models\Surat\SuratPihak;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SuratPihak>
 */
class SuratPihakFactory extends Factory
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
            'surat_id' => Surat::factory(),
            'peran' => PeranPihak::Subjek,
            'urutan' => 1,
            'penduduk_id' => null,
            'nik' => $faker->numerify('################'),
            'nik_jenis' => 'NIK',
            'nama' => $faker->name(),
            'jenis_kelamin' => $faker->randomElement(JenisKelamin::cases()),
            'tempat_lahir' => $faker->city(),
            'tanggal_lahir' => $faker->date('Y-m-d', '-18 years'),
            'agama' => 'Islam',
            'pendidikan' => 'SMA',
            'pekerjaan' => $faker->jobTitle(),
            'status_kawin' => 'Belum Kawin',
            'no_kk' => $faker->numerify('################'),
            'warga_negara' => 'WNI',
            'negara_nama' => 'Indonesia',
            'no_passport' => '',
            'kitas_kitap' => '',
            'alamat' => $faker->address(),
            'keterangan' => null,
        ];
    }

    public function untukPenduduk(Penduduk $penduduk): static
    {
        return $this->state([
            'penduduk_id' => $penduduk->id,
            'nik' => $penduduk->nik,
            'nama' => $penduduk->nama,
            'jenis_kelamin' => $penduduk->jenis_kelamin,
            'tempat_lahir' => $penduduk->tempat_lahir,
            'tanggal_lahir' => $penduduk->tanggal_lahir,
            'agama' => $penduduk->agama ?? 'Islam',
            'pendidikan' => $penduduk->pendidikan ?? 'Belum sekolah',
            'pekerjaan' => $penduduk->pekerjaan ?? 'Belum bekerja',
            'status_kawin' => $penduduk->status_kawin ?? 'Belum Kawin',
            'no_kk' => $penduduk->no_kk ?? '',
            'warga_negara' => $penduduk->warga_negara,
            'negara_nama' => $penduduk->negara_nama ?? 'Indonesia',
            'no_passport' => $penduduk->no_passport ?? '',
            'kitas_kitap' => $penduduk->kitas_kitap ?? '',
            'alamat' => $penduduk->alamat,
        ]);
    }
}
