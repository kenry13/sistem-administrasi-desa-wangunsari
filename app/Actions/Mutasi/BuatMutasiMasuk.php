<?php

declare(strict_types=1);

namespace App\Actions\Mutasi;

use App\Enums\JenisMutasi;
use App\Enums\StatusPenduduk;
use App\Models\Penduduk;
use App\Models\PendudukMutasi;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

final readonly class BuatMutasiMasuk
{
    /**
     * @param  array{
     *     mode: string,
     *     pendudukId?: int|null,
     *     rtId?: int|null,
     *     alamat: string,
     *     alamatAsal: string,
     *     tanggal: string,
     *     keterangan?: string|null,
     *     pendudukAttributes?: array<string, mixed>
     * }  $data
     */
    public function handle(User $actor, array $data): PendudukMutasi
    {
        Gate::forUser($actor)->authorize('createMutasi', Penduduk::class);

        return DB::transaction(function () use ($actor, $data): PendudukMutasi {
            if ($data['mode'] === 'baru') {
                $attributes = $data['pendudukAttributes'] ?? null;

                if (! is_array($attributes)) {
                    throw ValidationException::withMessages([
                        'form.mode' => 'Data penduduk baru belum lengkap.',
                    ]);
                }

                $attributes['status'] = StatusPenduduk::Aktif;
                $attributes['tanggal_meninggal'] = null;
                $attributes['rt_id'] = $data['rtId'] ?? null;
                $attributes['alamat'] = $data['alamat'];
                $penduduk = Penduduk::query()->create($attributes);
            } elseif ($data['mode'] === 'tautkan') {
                $penduduk = Penduduk::query()
                    ->lockForUpdate()
                    ->findOrFail((int) ($data['pendudukId'] ?? 0));

                if ($penduduk->status === StatusPenduduk::Meninggal) {
                    throw ValidationException::withMessages([
                        'form.pendudukId' => 'Penduduk berstatus meninggal tidak dapat ditautkan sebagai penduduk masuk.',
                    ]);
                }

                $penduduk->forceFill([
                    'rt_id' => $data['rtId'] ?? null,
                    'alamat' => $data['alamat'],
                    'status' => StatusPenduduk::Aktif,
                    'tanggal_meninggal' => null,
                ])->save();
            } else {
                throw ValidationException::withMessages([
                    'form.mode' => 'Pilih cara pencatatan penduduk masuk yang valid.',
                ]);
            }

            $mutasi = PendudukMutasi::query()->create([
                'penduduk_id' => $penduduk->getKey(),
                'jenis' => JenisMutasi::Masuk,
                'tanggal' => $data['tanggal'],
                'nama' => $penduduk->nama,
                'alamat' => $data['alamatAsal'],
                'keterangan' => $data['keterangan'] ?? null,
            ]);

            activity('mutasi')
                ->causedBy($actor)
                ->performedOn($mutasi)
                ->withProperties([
                    'penduduk_id' => $penduduk->getKey(),
                    'mutasi_id' => $mutasi->getKey(),
                    'jenis' => JenisMutasi::Masuk->value,
                    'tanggal' => $mutasi->tanggal->toDateString(),
                ])
                ->log('Mutasi penduduk masuk dicatat');

            return $mutasi;
        }, 3);
    }
}
