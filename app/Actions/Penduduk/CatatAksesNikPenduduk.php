<?php

declare(strict_types=1);

namespace App\Actions\Penduduk;

use App\Models\Penduduk;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

final readonly class CatatAksesNikPenduduk
{
    public function handle(User $actor, Penduduk $penduduk): void
    {
        Gate::forUser($actor)->authorize('viewFullNik', $penduduk);

        activity('data-sensitif')
            ->causedBy($actor)
            ->performedOn($penduduk)
            ->withProperties([
                'penduduk_id' => $penduduk->getKey(),
                'data_ditampilkan' => 'nik',
            ])
            ->log('NIK penduduk ditampilkan');
    }
}
