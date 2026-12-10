<?php

declare(strict_types=1);

namespace App\Services\Surat;

use App\Enums\JenisSurat;
use App\Models\Setting;
use App\Models\Surat\PenomoranSurat as PenomoranSuratModel;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final readonly class PenomoranSurat
{
    /**
     * @var array<string, string>
     */
    private const KODE_DEFAULT = [
        'keterangan' => 'SKT',
        'domisili' => 'DOM',
        'kelahiran' => 'KEL',
        'pindah' => 'PIN',
        'nikah' => 'NKH',
        'kartu_keluarga' => 'KK',
        'kematian' => 'KMT',
    ];

    public function nomorRegistrasi(JenisSurat $jenis, int $tahun): string
    {
        $kode = $this->kode($jenis);
        $urut = $this->urut($tahun, 'REG-'.$kode);

        return sprintf('REG/%d/%s/%06d', $tahun, $kode, $urut);
    }

    public function nomorSurat(JenisSurat $jenis, int $tahun, int $bulan): string
    {
        $kode = $this->kode($jenis);
        $urut = $this->urut($tahun, $kode);
        $format = Setting::query()->where('key', 'surat.format_nomor')->value('value')
            ?: '{urut}/{kode}/{bulan-romawi}/{tahun}';

        $nomor = strtr($format, [
            '{urut}' => (string) $urut,
            '{kode}' => $kode,
            '{bulan-romawi}' => $this->bulanRomawi($bulan),
            '{tahun}' => (string) $tahun,
        ]);

        if (preg_match('/\{[^}]+\}/', $nomor) === 1) {
            throw ValidationException::withMessages([
                'format_nomor' => 'Format nomor surat berisi penanda yang tidak dikenal.',
            ]);
        }

        return $nomor;
    }

    private function kode(JenisSurat $jenis): string
    {
        return Setting::query()->where('key', 'surat.kode.'.$jenis->value)->value('value')
            ?: self::KODE_DEFAULT[$jenis->value];
    }

    private function urut(int $tahun, string $kode): int
    {
        $waktu = now('Asia/Jakarta');

        DB::table('penomoran_surats')->insertOrIgnore([
            'tahun' => $tahun,
            'kode' => $kode,
            'terakhir' => 0,
            'created_at' => $waktu,
            'updated_at' => $waktu,
        ]);

        $penomoran = PenomoranSuratModel::query()
            ->where('tahun', $tahun)
            ->where('kode', $kode)
            ->lockForUpdate()
            ->firstOrFail();

        $penomoran->terakhir++;
        $penomoran->save();

        return $penomoran->terakhir;
    }

    private function bulanRomawi(int $bulan): string
    {
        return [
            1 => 'I',
            2 => 'II',
            3 => 'III',
            4 => 'IV',
            5 => 'V',
            6 => 'VI',
            7 => 'VII',
            8 => 'VIII',
            9 => 'IX',
            10 => 'X',
            11 => 'XI',
            12 => 'XII',
        ][$bulan] ?? throw new \InvalidArgumentException('Bulan harus antara 1 dan 12.');
    }
}
