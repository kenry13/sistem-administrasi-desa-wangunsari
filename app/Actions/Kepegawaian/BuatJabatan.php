<?php

declare(strict_types=1);

namespace App\Actions\Kepegawaian;

use App\DataTransferObjects\Kepegawaian\JabatanData;
use App\Models\PegawaiJabatan;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

final readonly class BuatJabatan
{
    public function handle(User $actor, JabatanData $data): PegawaiJabatan
    {
        Gate::forUser($actor)->authorize('manageKepegawaian', User::class);

        return DB::transaction(function () use ($actor, $data): PegawaiJabatan {
            $jabatans = PegawaiJabatan::query()
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            if ($data->isKepalaDesa) {
                foreach ($jabatans->where('is_kepala_desa', true) as $jabatanLama) {
                    $jabatanLama->forceFill(['is_kepala_desa' => false])->save();
                }
            }

            $jabatan = PegawaiJabatan::query()->create([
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
                ->log('Jabatan dibuat');

            return $jabatan;
        }, 3);
    }
}
