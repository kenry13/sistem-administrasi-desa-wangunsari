<?php

declare(strict_types=1);

namespace App\Actions\Wilayah;

use App\DataTransferObjects\Wilayah\RtData;
use App\Models\Rt;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

final readonly class UbahRt
{
    public function handle(User $actor, int $targetId, RtData $data): Rt
    {
        Gate::forUser($actor)->authorize('manageWilayah', User::class);

        return DB::transaction(function () use ($actor, $targetId, $data): Rt {
            $rt = Rt::query()->lockForUpdate()->findOrFail($targetId);

            if ($rt->rw_id !== $data->rwId) {
                throw ValidationException::withMessages([
                    'rtForm.rwId' => 'RW RT tidak dapat diubah setelah RT dibuat.',
                ]);
            }

            if (Rt::query()
                ->where('rw_id', $rt->rw_id)
                ->where('nomor', $data->nomor)
                ->whereKeyNot($rt->getKey())
                ->exists()) {
                throw ValidationException::withMessages([
                    'rtForm.nomor' => 'Nomor RT tersebut sudah digunakan di RW ini.',
                ]);
            }

            $rt->update([
                'nomor' => $data->nomor,
                'nama_daerah' => $data->namaDaerah,
            ]);

            activity('wilayah')
                ->causedBy($actor)
                ->performedOn($rt)
                ->withProperties([
                    'rw_id' => $rt->rw_id,
                    'rt_id' => $rt->getKey(),
                    'nomor' => $data->nomor,
                ])
                ->log('RT diperbarui');

            return $rt;
        }, 3);
    }
}
