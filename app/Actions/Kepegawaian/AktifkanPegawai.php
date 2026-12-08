<?php

declare(strict_types=1);

namespace App\Actions\Kepegawaian;

use App\Enums\RoleKode;
use App\Models\Pegawai;
use App\Models\Penduduk;
use App\Models\User;
use App\Services\Penugasan\SinkronRolePenugasan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

final readonly class AktifkanPegawai
{
    public function __construct(private SinkronRolePenugasan $sinkronRole) {}

    public function handle(User $actor, int $targetId): bool
    {
        Gate::forUser($actor)->authorize('manageKepegawaian', User::class);

        return DB::transaction(function () use ($actor, $targetId): bool {
            $pegawai = Pegawai::query()->lockForUpdate()->findOrFail($targetId);

            Penduduk::query()->lockForUpdate()->findOrFail($pegawai->penduduk_id);

            if (! $pegawai->is_aktif) {
                if (Pegawai::query()
                    ->where('penduduk_id', $pegawai->penduduk_id)
                    ->where('is_aktif', true)
                    ->whereKeyNot($pegawai->getKey())
                    ->exists()) {
                    throw ValidationException::withMessages([
                        'pegawai' => 'Penduduk tersebut sudah menjadi pegawai aktif.',
                    ]);
                }

                $pegawai->forceFill(['is_aktif' => true])->save();

                activity('kepegawaian')
                    ->causedBy($actor)
                    ->performedOn($pegawai)
                    ->withProperties([
                        'pegawai_id' => $pegawai->getKey(),
                        'penduduk_id' => $pegawai->penduduk_id,
                    ])
                    ->log('Pegawai diaktifkan');
            }

            return $this->sinkronRole->handle($actor, $pegawai->penduduk_id, RoleKode::PihakDesa);
        }, 3);
    }
}
