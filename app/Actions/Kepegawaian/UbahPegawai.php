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

final readonly class UbahPegawai
{
    public function __construct(private SinkronRolePenugasan $sinkronRole) {}

    public function handle(User $actor, int $targetId, PegawaiData $data): bool
    {
        Gate::forUser($actor)->authorize('manageKepegawaian', User::class);

        return DB::transaction(function () use ($actor, $targetId, $data): bool {
            $pegawai = Pegawai::query()->lockForUpdate()->findOrFail($targetId);
            $pendudukIds = array_values(array_unique([$pegawai->penduduk_id, $data->pendudukId]));
            sort($pendudukIds);
            Penduduk::query()
                ->whereKey($pendudukIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();
            PegawaiJabatan::query()->findOrFail($data->jabatanId);

            if ($data->isAktif && Pegawai::query()
                ->where('penduduk_id', $data->pendudukId)
                ->where('is_aktif', true)
                ->whereKeyNot($pegawai->getKey())
                ->exists()) {
                throw ValidationException::withMessages([
                    'pegawaiForm.pendudukId' => 'Penduduk tersebut sudah menjadi pegawai aktif.',
                ]);
            }

            $oldPendudukId = $pegawai->penduduk_id;

            $pegawai->update([
                'penduduk_id' => $data->pendudukId,
                'jabatan_id' => $data->jabatanId,
                'nip' => $data->nip,
                'is_aktif' => $data->isAktif,
            ]);

            $pendudukIds = array_values(array_unique([$oldPendudukId, $data->pendudukId]));
            sort($pendudukIds);

            $hasAccount = true;

            foreach ($pendudukIds as $pendudukId) {
                $accountExists = $this->sinkronRole->handle($actor, (int) $pendudukId, RoleKode::PihakDesa);
                $hasAccount = (int) $pendudukId === $data->pendudukId ? $accountExists : $hasAccount;
            }

            activity('kepegawaian')
                ->causedBy($actor)
                ->performedOn($pegawai)
                ->withProperties([
                    'pegawai_id' => $pegawai->getKey(),
                    'penduduk_id' => $data->pendudukId,
                    'penduduk_lama_id' => $oldPendudukId,
                    'jabatan_id' => $data->jabatanId,
                    'is_aktif' => $data->isAktif,
                    'nip_diisi' => $data->nip !== null,
                ])
                ->log('Pegawai diperbarui');

            return $hasAccount;
        }, 3);
    }
}
