<?php

declare(strict_types=1);

namespace App\Actions\Kepegawaian;

use App\DataTransferObjects\Kepegawaian\JabatanData;
use App\Models\PegawaiJabatan;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

final readonly class UbahJabatan
{
    public function handle(User $actor, int $targetId, JabatanData $data): PegawaiJabatan
    {
        Gate::forUser($actor)->authorize('manageKepegawaian', User::class);

        return DB::transaction(function () use ($actor, $targetId, $data): PegawaiJabatan {
            $jabatans = PegawaiJabatan::query()
                ->orderBy('id')
                ->lockForUpdate()
                ->get();
            $jabatan = $jabatans->firstWhere('id', $targetId);

            abort_if($jabatan === null, 404);

            if ($data->isKepalaDesa) {
                foreach ($jabatans->where('is_kepala_desa', true) as $jabatanLama) {
                    if ($jabatanLama->isNot($jabatan)) {
                        $jabatanLama->forceFill(['is_kepala_desa' => false])->save();
                    }
                }
            }

            $jabatan->update([
                'nama' => $data->nama,
                'urutan' => $data->urutan,
                'is_kepala_desa' => $data->isKepalaDesa,
                'menerima_surat' => $data->menerimaSurat,
            ]);

            activity('kepegawaian')
                ->causedBy($actor)
                ->performedOn($jabatan)
                ->withProperties([
                    'jabatan_id' => $jabatan->getKey(),
                    'is_kepala_desa' => $data->isKepalaDesa,
                    'menerima_surat' => $data->menerimaSurat,
                    'urutan' => $data->urutan,
                ])
                ->log('Jabatan diperbarui');

            return $jabatan;
        }, 3);
    }
}
