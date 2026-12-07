<?php

declare(strict_types=1);

namespace App\Actions\Pengguna;

use App\Contracts\Pengguna\PenggunaRepositoryInterface;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

final readonly class ResetKataSandi
{
    public function __construct(private PenggunaRepositoryInterface $pengguna) {}

    public function handle(User $actor, User $target): string
    {
        Gate::forUser($actor)->authorize('resetPassword', $target);

        $temporaryPassword = Str::random(32);

        DB::transaction(function () use ($actor, $target, $temporaryPassword): void {
            $user = $this->pengguna->lockUserForUpdate($target->getKey());
            $user->forceFill([
                'password' => $temporaryPassword,
                'must_change_password' => true,
            ])->save();

            activity('pengguna')
                ->causedBy($actor)
                ->performedOn($user)
                ->withProperties(['must_change_password' => true])
                ->log('Kata sandi pengguna direset');
        });

        return $temporaryPassword;
    }
}
