<?php

declare(strict_types=1);

namespace App\Actions\Wilayah;

use App\DataTransferObjects\Wilayah\RtData;
use App\Models\Rt;
use App\Models\Rw;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

final readonly class BuatRt
{
    public function handle(User $actor, RtData $data): Rt
    {
        Gate::forUser($actor)->authorize('manageWilayah', User::class);

        return DB::transaction(function () use ($actor, $data): Rt {
            Rw::query()->lockForUpdate()->findOrFail($data->rwId);

            if (Rt::query()->where('rw_id', $data->rwId)->where('nomor', $data->nomor)->exists()) {
                throw ValidationException::withMessages([
                    'rtForm.nomor' => 'Nomor RT tersebut sudah digunakan di RW ini.',
                ]);
            }

            $rt = Rt::query()->create([
                'rw_id' => $data->rwId,
                'nomor' => $data->nomor,
                'nama_daerah' => $data->namaDaerah,
            ]);

            activity('wilayah')
                ->causedBy($actor)
                ->performedOn($rt)
                ->withProperties([
                    'rw_id' => $data->rwId,
                    'rt_id' => $rt->getKey(),
                    'nomor' => $data->nomor,
                ])
                ->log('RT dibuat');

            return $rt;
        }, 3);
    }
}
