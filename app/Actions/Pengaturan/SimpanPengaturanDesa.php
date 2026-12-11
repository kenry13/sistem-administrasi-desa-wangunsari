<?php

declare(strict_types=1);

namespace App\Actions\Pengaturan;

use App\Models\Setting;
use App\Models\User;
use App\Services\Pengaturan\PengaturanDesa;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use RuntimeException;
use Throwable;

final readonly class SimpanPengaturanDesa
{
    public function __construct(private PengaturanDesa $pengaturanDesa) {}

    /**
     * @param  array<string, string|null>  $values
     */
    public function handle(User $actor, array $values, ?TemporaryUploadedFile $logo): void
    {
        Gate::forUser($actor)->authorize('pengaturan.kelola');

        $logoPath = null;

        if ($logo !== null) {
            $storedLogoPath = $logo->storePublicly('desa', 'public');

            if ($storedLogoPath === false) {
                throw new RuntimeException('Logo desa gagal disimpan.');
            }

            $logoPath = $storedLogoPath;
            $values['desa.logo'] = $logoPath;
        }

        $logoLama = null;

        try {
            DB::transaction(function () use ($actor, $values, &$logoLama): void {
                $settings = Setting::query()
                    ->whereIn('key', array_keys($values))
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('key');

                if (array_key_exists('desa.logo', $values)) {
                    $logoLama = $settings->get('desa.logo')?->value;
                }

                $changedFields = [];

                foreach ($values as $key => $value) {
                    $setting = $settings->get($key);

                    if (! $setting instanceof Setting) {
                        $setting = new Setting([
                            'key' => $key,
                            'group' => explode('.', $key, 2)[0],
                        ]);
                    }

                    if ($setting->value === $value && $setting->exists) {
                        continue;
                    }

                    $setting->value = $value;
                    $setting->group = explode('.', $key, 2)[0];
                    $setting->save();
                    $changedFields[] = $key;
                }

                if ($changedFields !== []) {
                    activity('pengaturan')
                        ->causedBy($actor)
                        ->withProperties(['changed_fields' => $changedFields])
                        ->log('Pengaturan desa diperbarui');
                }
            }, attempts: 3);
        } catch (Throwable $exception) {
            if (
                $logoPath !== null
                && Storage::disk('public')->exists($logoPath)
                && ! Storage::disk('public')->delete($logoPath)
            ) {
                throw new RuntimeException(
                    'Logo baru gagal dibersihkan setelah penyimpanan pengaturan dibatalkan.',
                    0,
                    $exception,
                );
            }

            throw $exception;
        }

        $this->pengaturanDesa->forgetCache();

        if (
            $logoPath !== null
            && $logoLama !== null
            && $logoLama !== $logoPath
            && Storage::disk('public')->exists($logoLama)
            && ! Storage::disk('public')->delete($logoLama)
        ) {
            throw new RuntimeException('Logo desa lama gagal dihapus.');
        }
    }
}
