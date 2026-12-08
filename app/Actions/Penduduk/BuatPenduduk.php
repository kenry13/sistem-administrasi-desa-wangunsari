<?php

declare(strict_types=1);

namespace App\Actions\Penduduk;

use App\Models\Penduduk;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

final readonly class BuatPenduduk
{
    /** @param array<string, mixed> $attributes */
    public function handle(User $actor, array $attributes): Penduduk
    {
        Gate::forUser($actor)->authorize('create', Penduduk::class);

        return DB::transaction(function () use ($actor, $attributes): Penduduk {
            $penduduk = Penduduk::query()->create($attributes);

            activity('penduduk')
                ->causedBy($actor)
                ->performedOn($penduduk)
                ->withProperties([
                    'penduduk_id' => $penduduk->getKey(),
                    'changed_fields' => array_keys($attributes),
                ])
                ->log('Data penduduk ditambahkan');

            return $penduduk;
        }, 3);
    }
}
