<?php

declare(strict_types=1);

namespace App\Actions\Kepegawaian;

use App\Models\PegawaiJabatan;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

final readonly class HapusJabatan
{
    public function handle(User $actor, int $targetId): void
    {
        Gate::forUser($actor)->authorize('manageKepegawaian', User::class);

        DB::transaction(function () use ($actor, $targetId): void {
            $jabatan = PegawaiJabatan::query()->lockForUpdate()->findOrFail($targetId);

            if ($jabatan->pegawais()->withTrashed()->exists()) {
                throw ValidationException::withMessages([
                    'jabatan' => 'Jabatan tidak dapat dihapus karena masih digunakan atau memiliki riwayat pegawai.',
                ]);
            }

            activity('kepegawaian')
                ->causedBy($actor)
                ->withProperties([
                    'jabatan_id' => $jabatan->getKey(),
                    'is_kepala_desa' => $jabatan->is_kepala_desa,
                ])
                ->log('Jabatan dihapus');

            $jabatan->delete();
        }, 3);
    }
}
