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
            Permission::findOrCreate($permissionName, 'web');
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

        foreach (RoleKode::cases() as $roleKode) {
            $role = Role::findOrCreate($roleKode->label(), 'web');
            $role->syncPermissions($permissionsByRole[$roleKode->value]);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
