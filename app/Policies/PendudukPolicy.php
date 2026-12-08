<?php

namespace App\Policies;

use App\Models\Penduduk;
use App\Models\User;

final class PendudukPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('penduduk.lihat');
    }

    public function view(User $user, Penduduk $penduduk): bool
    {
        return $user->can('penduduk.lihat');
    }

    public function create(User $user): bool
    {
        return $user->can('penduduk.kelola');
    }

    public function update(User $user, Penduduk $penduduk): bool
    {
        return $user->can('penduduk.kelola');
    }

    public function delete(User $user, Penduduk $penduduk): bool
    {
        return $user->can('penduduk.kelola');
    }

    public function manageMutasi(User $user): bool
    {
        return $user->can('mutasi.lihat');
    }

    public function createMutasi(User $user): bool
    {
        return $user->can('mutasi.kelola');
    }

    public function viewFullNik(User $user, Penduduk $penduduk): bool
    {
        return $user->can('penduduk.kelola');
    }
}
