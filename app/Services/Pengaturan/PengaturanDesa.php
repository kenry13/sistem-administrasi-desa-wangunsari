<?php

declare(strict_types=1);

namespace App\Services\Pengaturan;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;

final class PengaturanDesa
{
    private const CACHE_KEY = 'pengaturan.desa';

    /**
     * @var array<string, string|null>
     */
    private const DEFAULTS = [
        'desa.nama' => 'Wangunsari',
        'desa.kecamatan' => null,
        'desa.kabupaten' => null,
        'desa.provinsi' => null,
        'desa.kode_pos' => null,
        'desa.alamat' => null,
        'desa.telepon' => null,
        'desa.email' => null,
        'desa.logo' => null,
        'surat.format_nomor' => '{urut}/{kode}/{bulan-romawi}/{tahun}',
        'surat.kode.keterangan' => 'SKT',
        'surat.kode.domisili' => 'DOM',
        'surat.kode.kelahiran' => 'KEL',
        'surat.kode.pindah' => 'PIN',
        'surat.kode.nikah' => 'NKH',
        'surat.kode.kartu_keluarga' => 'KK',
        'surat.kode.kematian' => 'KMT',
    ];

    /**
     * @return array<string, string|null>
     */
    public function all(): array
    {
        return Cache::remember(self::CACHE_KEY, now()->addMinutes(5), function (): array {
            /** @var array<string, string|null> $storedSettings */
            $storedSettings = Setting::query()->pluck('value', 'key')->all();
            $settings = array_replace(self::DEFAULTS, $storedSettings);

            foreach ($settings as $key => $value) {
                if ($value !== null && str_starts_with($value, '[PLACEHOLDER:')) {
                    $settings[$key] = null;
                }
            }

            return $settings;
        });
    }

    public function get(string $key): ?string
    {
        return $this->all()[$key] ?? null;
    }

    public function forgetCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }
}
