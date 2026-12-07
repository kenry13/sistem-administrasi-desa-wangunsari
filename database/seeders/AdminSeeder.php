<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\RoleKode;
use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;
use Spatie\Permission\Models\Role;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $email = trim((string) config('seeders.admin.email', ''));
        $password = (string) config('seeders.admin.password', '');
        $missingVariables = [];

        if ($email === '') {
            $missingVariables[] = 'ADMIN_EMAIL';
        }

        if ($password === '') {
            $missingVariables[] = 'ADMIN_PASSWORD';
        }

        if ($missingVariables !== []) {
            throw new RuntimeException(
                'Tidak dapat membuat akun Administrator. Isi variabel environment berikut: '.
                implode(', ', $missingVariables).'.',
            );
        }

        $user = User::query()->firstOrCreate(
            ['email' => $email],
            [
                'name' => RoleKode::Administrator->label(),
                'password' => $password,
            ],
        );

        $user->forceFill(['must_change_password' => true])->save();
        $user->syncRoles(Role::findOrCreate(RoleKode::Administrator->label(), 'web'));
    }
}
