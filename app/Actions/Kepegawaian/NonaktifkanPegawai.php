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

final readonly class NonaktifkanPegawai
{
    public function __construct(private SinkronRolePenugasan $sinkronRole) {}

    public function handle(User $actor, int $targetId): void
    {
        Gate::forUser($actor)->authorize('manageKepegawaian', User::class);

        DB::transaction(function () use ($actor, $targetId): void {
            $pegawai = Pegawai::query()->lockForUpdate()->findOrFail($targetId);
            Penduduk::query()->lockForUpdate()->findOrFail($pegawai->penduduk_id);

            if ($pegawai->is_aktif) {
                $pegawai->forceFill(['is_aktif' => false])->save();

                activity('kepegawaian')
                    ->causedBy($actor)
                    ->performedOn($pegawai)
                    ->withProperties([
                        'pegawai_id' => $pegawai->getKey(),
                        'penduduk_id' => $pegawai->penduduk_id,
                    ])
                    ->log('Pegawai dinonaktifkan');
            }

            $this->sinkronRole->handle($actor, $pegawai->penduduk_id, RoleKode::PihakDesa);
        }, 3);
    }
}
