<?php

declare(strict_types=1);

namespace App\Actions\Pengguna;

use App\Contracts\Pengguna\PenggunaRepositoryInterface;
use App\DataTransferObjects\Pengguna\BuatPenggunaResult;
use App\DataTransferObjects\Pengguna\PenggunaData;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final readonly class BuatPengguna
{
    public function __construct(
        private PenggunaRepositoryInterface $pengguna,
        private SinkronRole $sinkronRole,
    ) {}

    public function handle(User $actor, PenggunaData $data): BuatPenggunaResult
    {
        Gate::forUser($actor)->authorize('create', User::class);

        $generatedPassword = $data->temporaryPassword === null || $data->temporaryPassword === ''
            ? Str::random(32)
            : null;
        $password = $generatedPassword ?? $data->temporaryPassword;

        $user = DB::transaction(function () use ($actor, $data, $password): User {
            $penduduk = $data->pendudukId === null
                ? null
                : $this->pengguna->lockPendudukForAccount($data->pendudukId);

            if ($penduduk !== null && $this->pengguna->pendudukIsLinkedToAnotherUser($penduduk->getKey())) {
                throw ValidationException::withMessages([
                    'form.pendudukId' => 'Penduduk tersebut sudah tertaut ke akun lain.',
                ]);
            }

            $nik = $penduduk?->nik ?? $data->nik;

            if ($data->email === null && $nik === null) {
                throw ValidationException::withMessages([
                    'form.email' => 'Email atau NIK wajib diisi.',
                ]);
            }

            $user = User::query()->create([
                'name' => $data->name,
                'email' => $data->email,
                'password' => $password,
            ]);

            $user->forceFill([
                'nik' => $nik,
                'penduduk_id' => $penduduk?->getKey(),
                'is_active' => true,
                'must_change_password' => true,
            ])->save();

            $this->sinkronRole->handle($actor, $user, $data->roleNames);

            activity('pengguna')
                ->causedBy($actor)
                ->performedOn($user)
                ->withProperties([
                    'role_names' => $data->roleNames,
                    'nik_set' => $nik !== null,
                    'penduduk_linked' => $penduduk !== null,
                ])
                ->log('Pengguna dibuat');

            return $user->load(['roles', 'penduduk']);
        });

        return new BuatPenggunaResult($user, $generatedPassword);
    }
}
