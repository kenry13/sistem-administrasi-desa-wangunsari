<?php

declare(strict_types=1);

namespace App\Actions\Penduduk;

use App\Enums\StatusPenduduk;
use App\Models\Penduduk;
use App\Models\User;
use App\Services\Penduduk\PendudukSpreadsheet;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

final readonly class ProsesImporPenduduk
{
    public function __construct(private PendudukSpreadsheet $spreadsheet) {}

    /**
     * @return array{created: int, updated: int, skipped: int, failed: int, errors: list<array<string, mixed>>}
     */
    public function handle(User $actor, string $token): array
    {
        Gate::forUser($actor)->authorize('create', Penduduk::class);

        $key = 'penduduk:impor:'.$token;
        $metadata = Cache::get($key);

        if (
            is_array($metadata)
            && ($metadata['user_id'] ?? null) === $actor->getKey()
            && ($metadata['state'] ?? null) === 'completed'
        ) {
            $report = Cache::get('penduduk:impor:laporan:'.$token);

            if (is_array($report)) {
                return $report;
            }
        }

        if (
            is_array($metadata)
            && ($metadata['user_id'] ?? null) === $actor->getKey()
            && ($metadata['state'] ?? null) === 'cancelled'
        ) {
            return ['created' => 0, 'updated' => 0, 'skipped' => 0, 'failed' => 0, 'errors' => []];
        }

        if (
            ! is_array($metadata)
            || ($metadata['user_id'] ?? null) !== $actor->getKey()
            || ! in_array($metadata['state'] ?? null, ['previewed', 'queued', 'processing'], true)
            || ! is_string($metadata['path'] ?? null)
            || ! is_string($metadata['extension'] ?? null)
            || ! is_string($metadata['hash'] ?? null)
            || ! is_string($metadata['mode'] ?? null)
        ) {
            throw ValidationException::withMessages(['importForm.file' => 'Pratinjau impor tidak ditemukan atau sudah kedaluwarsa.']);
        }

        $disk = Storage::disk('local');
        $absolutePath = $disk->path($metadata['path']);

        if (! $disk->exists($metadata['path']) || hash_file('sha256', $absolutePath) !== $metadata['hash']) {
            throw ValidationException::withMessages(['importForm.file' => 'Berkas pratinjau tidak tersedia atau telah berubah. Unggah ulang untuk melanjutkan.']);
        }

        Cache::put($key, [...$metadata, 'state' => 'processing'], now()->addDay());

        $rows = $this->spreadsheet->readRows($absolutePath, $metadata['extension']);
        $validation = $this->spreadsheet->validateRows($rows, $metadata['mode']);
        $counts = ['created' => 0, 'updated' => 0, 'skipped' => 0, 'failed' => 0];
        $errors = [];

        foreach (array_chunk($validation['records'], 200) as $records) {
            $batch = DB::transaction(function () use ($actor, $records): array {
                $counts = ['created' => 0, 'updated' => 0, 'skipped' => 0, 'failed' => 0];
                $failedRecords = [];

                foreach ($records as $record) {
                    if ($record['operation'] === 'rejected') {
                        $counts['failed']++;

                        continue;
                    }

                    if ($record['operation'] === 'skip') {
                        $counts['skipped']++;

                        continue;
                    }

                    $existing = Penduduk::withTrashed()
                        ->where('nik', $record['attributes']['nik'])
                        ->lockForUpdate()
                        ->first();

                    if ($existing?->trashed()) {
                        $counts['failed']++;
                        $failedRecords[] = [$record, 'Data dengan NIK ini telah dihapus dan tidak dapat diperbarui.'];

                        continue;
                    }

                    if ($record['operation'] === 'create' && $existing !== null) {
                        $counts['skipped']++;

                        continue;
                    }

                    if ($record['operation'] === 'update' && $existing === null) {
                        $counts['failed']++;
                        $failedRecords[] = [$record, 'Data yang akan diperbarui tidak lagi ditemukan.'];

                        continue;
                    }

                    if ($record['operation'] === 'create') {
                        $penduduk = Penduduk::query()->create($record['attributes']);
                        $counts['created']++;
                        $changedFields = array_keys($record['attributes']);
                    } else {
                        $penduduk = $existing;
                        $originalStatus = $penduduk->status;
                        $attributes = array_filter(
                            $record['attributes'],
                            static fn (mixed $value, string $field): bool => $field === 'nik' || $value !== null,
                            ARRAY_FILTER_USE_BOTH,
                        );
                        $penduduk->fill($attributes);

                        if (
                            $penduduk->isDirty('status')
                            && $penduduk->status !== $originalStatus
                            && (
                                in_array($originalStatus, [StatusPenduduk::Pindah, StatusPenduduk::Meninggal], true)
                                || in_array($penduduk->status, [StatusPenduduk::Pindah, StatusPenduduk::Meninggal], true)
                            )
                        ) {
                            $counts['failed']++;
                            $failedRecords[] = [$record, 'Status pindah atau meninggal harus diubah melalui halaman Penduduk.'];

                            continue;
                        }

                        $changedFields = array_keys($penduduk->getDirty());
                        $penduduk->save();
                        $counts['updated']++;
                    }

                    if ($changedFields !== []) {
                        activity('penduduk')
                            ->causedBy($actor)
                            ->performedOn($penduduk)
                            ->withProperties([
                                'penduduk_id' => $penduduk->getKey(),
                                'changed_fields' => $changedFields,
                            ])
                            ->log($record['operation'] === 'create' ? 'Data penduduk diimpor' : 'Data penduduk diperbarui melalui impor');
                    }
                }

                return ['counts' => $counts, 'failedRecords' => $failedRecords];
            }, 3);

            foreach ($batch['counts'] as $name => $count) {
                $counts[$name] += $count;
            }

            foreach ($batch['failedRecords'] as [$record, $reason]) {
                $errors[] = $this->spreadsheet->errorFileRow($record['values'], $record['row'], $reason);
            }
        }

        foreach ($validation['records'] as $record) {
            if ($record['operation'] !== 'rejected') {
                continue;
            }

            $errors[] = $this->spreadsheet->errorFileRow(
                $record['values'],
                $record['row'],
                collect($record['errors'])->pluck('message')->implode(' '),
            );
        }

        $report = [...$counts, 'errors' => $errors];
        Cache::put('penduduk:impor:laporan:'.$token, $report, now()->addDay());
        Cache::put($key, [...$metadata, 'state' => 'completed'], now()->addDay());
        $disk->delete($metadata['path']);

        return $report;
    }

    public function fail(string $token): void
    {
        $key = 'penduduk:impor:'.$token;
        $metadata = Cache::get($key);

        if (! is_array($metadata) || ! is_string($metadata['path'] ?? null)) {
            return;
        }

        Storage::disk('local')->delete($metadata['path']);
        Cache::put($key, [...$metadata, 'state' => 'failed'], now()->addDay());
        Cache::put('penduduk:impor:laporan:'.$token, [
            'created' => 0,
            'updated' => 0,
            'skipped' => 0,
            'failed' => 0,
            'errors' => [],
            'message' => 'Impor gagal diproses. Silakan unggah ulang atau hubungi administrator.',
        ], now()->addDay());
    }
}
