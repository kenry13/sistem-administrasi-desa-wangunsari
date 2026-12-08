<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\RoleKode;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        $permissionRegistrar = app(PermissionRegistrar::class);
        $permissionRegistrar->forgetCachedPermissions();

        $permissionNames = [
            'dashboard.lihat',
            'pengguna.kelola',
            'akses.kelola',
            'penduduk.lihat',
            'penduduk.kelola',
            'mutasi.lihat',
            'mutasi.kelola',
            'wilayah.kelola',
            'pegawai.kelola',
            'surat.ajukan',
            'surat.lihat-sendiri',
            'surat.proses-rt',
            'surat.proses-rw',
            'surat.proses-desa',
            'surat.beri-nomor',
            'surat.arsip',
            'laporan.lihat',
            'pengaturan.kelola',
        ];

        foreach ($permissionNames as $permissionName) {
            Permission::query()->firstOrCreate([
                'name' => $permissionName,
                'guard_name' => 'web',
            ]);
        }

        $permissionsByRole = [
            RoleKode::Administrator->value => [
                'dashboard.lihat',
                'pengguna.kelola',
                'akses.kelola',
                'penduduk.lihat',
                'penduduk.kelola',
                'mutasi.lihat',
                'mutasi.kelola',
                'wilayah.kelola',
                'pegawai.kelola',
                'surat.arsip',
                'laporan.lihat',
                'pengaturan.kelola',
            ],
            RoleKode::Penduduk->value => [
                'dashboard.lihat',
                'surat.ajukan',
                'surat.lihat-sendiri',
            ],
            RoleKode::PihakDesa->value => [
                'dashboard.lihat',
                'penduduk.lihat',
                'penduduk.kelola',
                'mutasi.lihat',
                'mutasi.kelola',
                'surat.proses-desa',
                'surat.beri-nomor',
                'surat.arsip',
                'laporan.lihat',
            ],
            RoleKode::RukunWarga->value => [
                'dashboard.lihat',
                'surat.proses-rw',
                'laporan.lihat',
            ],
            RoleKode::RukunTetangga->value => [
                'dashboard.lihat',
                'surat.proses-rt',
                'laporan.lihat',
            ],
        ];

        $roles = [];

        foreach (RoleKode::cases() as $roleKode) {
            $roles[$roleKode->value] = Role::query()->firstOrCreate([
                'name' => $roleKode->label(),
                'guard_name' => 'web',
            ]);
        }

        $permissionRegistrar->forgetCachedPermissions();

        foreach (RoleKode::cases() as $roleKode) {
            $permissions = Permission::query()
                ->whereIn('name', $permissionsByRole[$roleKode->value])
                ->where('guard_name', 'web')
                ->get();

            $roles[$roleKode->value]->syncPermissions($permissions);
        }

        $permissionRegistrar->forgetCachedPermissions();
    }
}
