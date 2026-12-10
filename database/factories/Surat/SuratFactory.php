<?php

namespace Database\Factories\Surat;

use App\Enums\JenisSurat;
use App\Enums\StatusSurat;
use App\Models\Penduduk;
use App\Models\Rt;
use App\Models\Surat\Surat;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Surat>
 */
class SuratFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'jenis' => JenisSurat::Keterangan,
            'status' => StatusSurat::Draft,
            'pemohon_id' => Penduduk::factory(),
            'untuk_penduduk_id' => null,
            'rt_id' => null,
            'rw_id' => null,
            'pemohon_nama' => fake('id_ID')->name(),
            'pemohon_nik' => fake('id_ID')->numerify('################'),
            'untuk_nama' => null,
            'untuk_nik' => null,
            'no_resi' => strtoupper(fake()->unique()->bothify('????-########')),
            'reg_no' => null,
            'no_surat' => null,
            'tanggal_surat' => null,
            'rt_ketua_nama' => null,
            'rt_ketua_nik' => null,
            'rw_ketua_nama' => null,
            'rw_ketua_nik' => null,
            'penandatangan_id' => null,
            'penandatangan_nama' => null,
            'penandatangan_nip' => null,
            'penandatangan_jabatan' => null,
            'diajukan_at' => null,
            'selesai_at' => null,
            'dibatalkan_at' => null,
            'alasan_batal' => null,
        ];
    }

    public function untukJenis(JenisSurat $jenis): static
    {
        return $this->state(fn (array $attributes): array => [
            'jenis' => $jenis,
        ]);
    }

    public function draft(): static
    {
        return $this->status(StatusSurat::Draft);
    }

    public function menungguRt(): static
    {
        return $this->status(StatusSurat::MenungguRt);
    }

    public function menungguRw(): static
    {
        return $this->status(StatusSurat::MenungguRw);
    }

    public function menungguDesa(): static
    {
        return $this->status(StatusSurat::MenungguDesa);
    }

    public function diprosesDesa(): static
    {
        return $this->status(StatusSurat::DiprosesDesa);
    }

    public function perluPerbaikan(): static
    {
        return $this->status(StatusSurat::PerluPerbaikan);
    }

    public function selesai(): static
    {
        return $this->status(StatusSurat::Selesai);
    }

    public function diserahkan(): static
    {
        return $this->status(StatusSurat::Diserahkan);
    }

    public function dibatalkan(): static
    {
        return $this->status(StatusSurat::Dibatalkan);
    }

    public function status(StatusSurat $status): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => $status,
        ]);
    }

    public function denganRiwayat(): static
    {
        return $this->afterCreating(function (Surat $surat): void {
            $riwayat = match ($surat->status) {
                StatusSurat::Draft => [StatusSurat::Draft],
                StatusSurat::MenungguRt => [StatusSurat::Draft, StatusSurat::MenungguRt],
                StatusSurat::MenungguRw => [
                    StatusSurat::Draft,
                    StatusSurat::MenungguRt,
                    StatusSurat::MenungguRw,
                ],
                StatusSurat::MenungguDesa => [
                    StatusSurat::Draft,
                    StatusSurat::MenungguRt,
                    StatusSurat::MenungguRw,
                    StatusSurat::MenungguDesa,
                ],
                StatusSurat::DiprosesDesa => [
                    StatusSurat::Draft,
                    StatusSurat::MenungguRt,
                    StatusSurat::MenungguRw,
                    StatusSurat::MenungguDesa,
                    StatusSurat::DiprosesDesa,
                ],
                StatusSurat::PerluPerbaikan => [
                    StatusSurat::Draft,
                    StatusSurat::MenungguRt,
                    StatusSurat::MenungguRw,
                    StatusSurat::MenungguDesa,
                    StatusSurat::DiprosesDesa,
                    StatusSurat::PerluPerbaikan,
                ],
                StatusSurat::Selesai => [
                    StatusSurat::Draft,
                    StatusSurat::MenungguRt,
                    StatusSurat::MenungguRw,
                    StatusSurat::MenungguDesa,
                    StatusSurat::DiprosesDesa,
                    StatusSurat::Selesai,
                ],
                StatusSurat::Diserahkan => [
                    StatusSurat::Draft,
                    StatusSurat::MenungguRt,
                    StatusSurat::MenungguRw,
                    StatusSurat::MenungguDesa,
                    StatusSurat::DiprosesDesa,
                    StatusSurat::Selesai,
                    StatusSurat::Diserahkan,
                ],
                StatusSurat::Dibatalkan => [StatusSurat::Draft, StatusSurat::Dibatalkan],
            };

            foreach ($riwayat as $index => $status) {
                $surat->trackings()->create([
                    'status' => $status,
                    'keterangan' => $index === 0
                        ? 'Surat dibuat'
                        : 'Riwayat '.str_replace('_', ' ', $status->value),
                    'catatan' => null,
                    'aktor_id' => null,
                    'aktor_nama' => 'Data uji',
                    'aktor_jabatan' => 'Penduduk',
                    'ke_pegawai_id' => null,
                    'ke_nama' => null,
                    'waktu' => now('Asia/Jakarta')->subMinutes(count($riwayat) - $index),
                ]);
            }
        });
    }

    public function keterangan(): static
    {
        return $this->untukJenis(JenisSurat::Keterangan);
    }

    public function domisili(): static
    {
        return $this->untukJenis(JenisSurat::Domisili);
    }

    public function kelahiran(): static
    {
        return $this->untukJenis(JenisSurat::Kelahiran);
    }

    public function pindah(): static
    {
        return $this->untukJenis(JenisSurat::Pindah);
    }

    public function nikah(): static
    {
        return $this->untukJenis(JenisSurat::Nikah);
    }

    public function kartuKeluarga(): static
    {
        return $this->untukJenis(JenisSurat::KartuKeluarga);
    }

    public function kematian(): static
    {
        return $this->untukJenis(JenisSurat::Kematian);
    }

    public function untukPemohon(Penduduk $penduduk): static
    {
        return $this->for($penduduk, 'pemohon')->state([
            'pemohon_nama' => $penduduk->nama,
            'pemohon_nik' => $penduduk->nik,
            'rt_id' => $penduduk->rt_id,
            'rw_id' => $penduduk->rt_id === null
                ? null
                : Rt::query()->whereKey($penduduk->rt_id)->value('rw_id'),
        ]);
    }
}
