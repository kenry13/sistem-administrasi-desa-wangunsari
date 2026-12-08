<?php

declare(strict_types=1);

namespace App\Actions\Pengguna;

use App\Contracts\Pengguna\PenggunaRepositoryInterface;
use App\DataTransferObjects\Pengguna\PenggunaData;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

final readonly class UbahPengguna
{
    public function __construct(
        private PenggunaRepositoryInterface $pengguna,
        private SinkronRole $sinkronRole,
    ) {}

    public function handle(User $actor, User $target, PenggunaData $data): User
    {
        Gate::forUser($actor)->authorize('update', $target);

        return DB::transaction(function () use ($actor, $target, $data): User {
            $user = $this->pengguna->lockUserForUpdate($target->getKey());
            $penduduk = $data->pendudukId === null
                ? null
                : $this->pengguna->lockPendudukForAccount($data->pendudukId);

            if (
                $penduduk !== null
                && $this->pengguna->pendudukIsLinkedToAnotherUser($penduduk->getKey(), $user->getKey())
            ) {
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

            $emailChanged = $user->email !== $data->email;
            $user->forceFill([
                'name' => $data->name,
                'email' => $data->email,
                'nik' => $nik,
                'penduduk_id' => $penduduk?->getKey(),
            ]);

            if ($emailChanged) {
                $user->email_verified_at = null;
            }

            $changedFields = array_keys($user->getDirty());
            $user->save();
            $this->sinkronRole->handle($actor, $user, $data->roleNames);

            if ($changedFields !== []) {
                activity('pengguna')
                    ->causedBy($actor)
                    ->performedOn($user)
                    ->withProperties(['changed_fields' => $changedFields])
                    ->log('Data pengguna diperbarui');
            }

            return $user->load(['roles', 'penduduk']);
        });
    }
}
