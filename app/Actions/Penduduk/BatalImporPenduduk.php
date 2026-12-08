<?php

declare(strict_types=1);

namespace App\Actions\Penduduk;

use App\Models\Penduduk;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

final class BatalImporPenduduk
{
    public function handle(User $actor, string $token): void
    {
        Gate::forUser($actor)->authorize('create', Penduduk::class);

        $key = 'penduduk:impor:'.$token;
        $metadata = Cache::get($key);

        if (
            ! is_array($metadata)
            || ($metadata['user_id'] ?? null) !== $actor->getKey()
            || ! in_array($metadata['state'] ?? null, ['previewed', 'queued'], true)
            || ! is_string($metadata['path'] ?? null)
        ) {
            throw ValidationException::withMessages(['importForm.file' => 'Impor yang dapat dibatalkan tidak ditemukan.']);
        }

        Storage::disk('local')->delete($metadata['path']);
        Cache::put($key, [...$metadata, 'state' => 'cancelled'], now()->addDay());
        Cache::forget('penduduk:impor:laporan:'.$token);
    }
}
