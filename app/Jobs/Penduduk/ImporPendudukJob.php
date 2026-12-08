<?php

declare(strict_types=1);

namespace App\Jobs\Penduduk;

use App\Actions\Penduduk\ProsesImporPenduduk;
use App\Models\User;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

final class ImporPendudukJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 300;

    /** @param string $token Random per-import token; no uploaded data is serialized. */
    public function __construct(public int $userId, public string $token) {}

    /** @return array<int, int> */
    public function backoff(): array
    {
        return [30, 60, 120];
    }

    public function handle(ProsesImporPenduduk $proses): void
    {
        $actor = User::query()->find($this->userId);

        if ($actor === null) {
            $proses->fail($this->token);

            return;
        }

        $proses->handle($actor, $this->token);
    }

    public function failed(?Throwable $exception): void
    {
        app(ProsesImporPenduduk::class)->fail($this->token);
    }
}
