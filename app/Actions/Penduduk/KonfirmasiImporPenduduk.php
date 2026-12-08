<?php

declare(strict_types=1);

namespace App\Actions\Penduduk;

use App\Jobs\Penduduk\ImporPendudukJob;
use App\Models\Penduduk;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

final readonly class KonfirmasiImporPenduduk
{
    public function __construct(private ProsesImporPenduduk $proses) {}

    /**
     * @return array{queued: bool, report: array<string, mixed>|null}
     */
    public function handle(User $actor, string $token, bool $confirmUpdate): array
    {
        Gate::forUser($actor)->authorize('create', Penduduk::class);

        $key = 'penduduk:impor:'.$token;
        $metadata = Cache::get($key);

        if (
            ! is_array($metadata)
            || ($metadata['user_id'] ?? null) !== $actor->getKey()
            || ($metadata['state'] ?? null) !== 'previewed'
            || ! is_string($metadata['mode'] ?? null)
        ) {
            throw ValidationException::withMessages(['importForm.file' => 'Pratinjau impor tidak ditemukan, sudah diproses, atau kedaluwarsa.']);
        }

        if ($metadata['mode'] === 'update' && ! $confirmUpdate) {
            throw ValidationException::withMessages(['confirmImportUpdate' => 'Konfirmasi bahwa baris dengan NIK terdaftar boleh diperbarui.']);
        }

        if (($metadata['counts']['valid'] ?? 0) < 1) {
            throw ValidationException::withMessages(['importForm.file' => 'Tidak ada baris valid untuk diimpor.']);
        }

        if (($metadata['rows_count'] ?? 0) > 500) {
            Cache::put($key, [...$metadata, 'state' => 'queued'], now()->addDay());
            ImporPendudukJob::dispatch($actor->getKey(), $token);

            return ['queued' => true, 'report' => null];
        }

        return [
            'queued' => false,
            'report' => $this->proses->handle($actor, $token),
        ];
    }
}
