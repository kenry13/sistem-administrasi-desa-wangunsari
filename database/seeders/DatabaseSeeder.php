<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $this->call([
            RolePermissionSeeder::class,
            WilayahSeeder::class,
            JabatanSeeder::class,
            JenisKeteranganSeeder::class,
            SettingSeeder::class,
        ]);

        if (filled(config('seeders.admin.email')) || filled(config('seeders.admin.password'))) {
            $this->call(AdminSeeder::class);
        }

        if (app()->environment('local', 'staging')) {
            $this->call(DemoSeeder::class);
        }
    }
}
