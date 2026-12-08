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

final readonly class HapusPegawai
{
    public function __construct(private SinkronRolePenugasan $sinkronRole) {}

    public function handle(User $actor, int $targetId): void
    {
        Gate::forUser($actor)->authorize('manageKepegawaian', User::class);

        DB::transaction(function () use ($actor, $targetId): void {
            $pegawai = Pegawai::query()->lockForUpdate()->findOrFail($targetId);
            Penduduk::query()->lockForUpdate()->findOrFail($pegawai->penduduk_id);
            $pegawai->delete();

            $this->sinkronRole->handle($actor, $pegawai->penduduk_id, RoleKode::PihakDesa);

            activity('kepegawaian')
                ->causedBy($actor)
                ->withProperties([
                    'pegawai_id' => $pegawai->getKey(),
                    'penduduk_id' => $pegawai->penduduk_id,
                    'jabatan_id' => $pegawai->jabatan_id,
                ])
                ->log('Pegawai dihapus');
        }, 3);
    }
}
