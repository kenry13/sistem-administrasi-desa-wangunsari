<?php

declare(strict_types=1);

namespace App\Actions\Kepegawaian;

use App\DataTransferObjects\Kepegawaian\PegawaiData;
use App\Enums\RoleKode;
use App\Models\Pegawai;
use App\Models\PegawaiJabatan;
use App\Models\Penduduk;
use App\Models\User;
use App\Services\Penugasan\SinkronRolePenugasan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

final readonly class BuatPegawai
{
    public function __construct(private SinkronRolePenugasan $sinkronRole) {}

    public function handle(User $actor, PegawaiData $data): bool
    {
        Gate::forUser($actor)->authorize('manageKepegawaian', User::class);

        return DB::transaction(function () use ($actor, $data): bool {
            Penduduk::query()->lockForUpdate()->findOrFail($data->pendudukId);
            PegawaiJabatan::query()->findOrFail($data->jabatanId);

            if ($data->isAktif && Pegawai::query()
                ->where('penduduk_id', $data->pendudukId)
                ->where('is_aktif', true)
                ->exists()) {
                throw ValidationException::withMessages([
                    'pegawaiForm.pendudukId' => 'Penduduk tersebut sudah menjadi pegawai aktif.',
                ]);
            }

            $pegawai = Pegawai::query()->create([
                'penduduk_id' => $data->pendudukId,
                'jabatan_id' => $data->jabatanId,
                'nip' => $data->nip,
                'is_aktif' => $data->isAktif,
            ]);

            $hasAccount = $data->isAktif
                ? $this->sinkronRole->handle($actor, $data->pendudukId, RoleKode::PihakDesa)
                : true;

            activity('kepegawaian')
                ->causedBy($actor)
                ->performedOn($pegawai)
                ->withProperties([
                    'pegawai_id' => $pegawai->getKey(),
                    'penduduk_id' => $data->pendudukId,
                    'jabatan_id' => $data->jabatanId,
                    'is_aktif' => $data->isAktif,
                    'nip_diisi' => $data->nip !== null,
                ])
                ->log('Pegawai dibuat');

            return $hasAccount;
        }, 3);
    }
}
