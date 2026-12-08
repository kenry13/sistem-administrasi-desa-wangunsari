<?php

declare(strict_types=1);

namespace App\Actions\Penduduk;

use App\Models\Penduduk;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

final class LihatLaporanImporPenduduk
{
    /**
     * @return array{state: string, report: array<string, mixed>|null}
     */
    public function handle(User $actor, string $token): array
    {
        Gate::forUser($actor)->authorize('create', Penduduk::class);

        $metadata = Cache::get('penduduk:impor:'.$token);

        if (! is_array($metadata) || ($metadata['user_id'] ?? null) !== $actor->getKey()) {
            throw ValidationException::withMessages(['importForm.file' => 'Laporan impor tidak ditemukan atau sudah kedaluwarsa.']);
        }

        $report = Cache::get('penduduk:impor:laporan:'.$token);

        return [
            'state' => is_string($metadata['state'] ?? null) ? $metadata['state'] : 'failed',
            'report' => is_array($report) ? $report : null,
        ];
    }
}
