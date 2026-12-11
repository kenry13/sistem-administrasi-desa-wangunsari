<?php

use App\Enums\RoleKode;
use App\Models\Pegawai;
use App\Models\PegawaiJabatan;
use App\Models\Penduduk;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;

beforeEach(function (): void {
    app(RolePermissionSeeder::class)->run();
});

it('shows only permitted menu links for each role', function (): void {
    $menuRoutesByRole = [
        RoleKode::Administrator->label() => [
            'penduduk.index',
            'mutasi.masuk',
            'mutasi.keluar',
            'pegawai.index',
            'wilayah.index',
            'pengaturan.index',
            'laporan.index',
            'pengguna.index',
            'akses.index',
            'surat.arsip',
        ],
        RoleKode::Penduduk->label() => [
            'surat.pengajuan',
            'surat.pelacakan',
        ],
        RoleKode::PihakDesa->label() => [
            'surat.antrean',
            'surat.arsip',
            'penduduk.index',
            'mutasi.masuk',
            'mutasi.keluar',
            'laporan.index',
        ],
        RoleKode::RukunWarga->label() => [
            'surat.antrean',
            'laporan.index',
        ],
        RoleKode::RukunTetangga->label() => [
            'surat.antrean',
            'laporan.index',
        ],
    ];
    $allMenuRoutes = [
        'surat.pengajuan',
        'surat.pelacakan',
        'surat.antrean',
        'surat.arsip',
        'penduduk.index',
        'mutasi.masuk',
        'mutasi.keluar',
        'pegawai.index',
        'wilayah.index',
        'pengaturan.index',
        'laporan.index',
        'pengguna.index',
        'akses.index',
    ];

    foreach ($menuRoutesByRole as $roleName => $visibleRoutes) {
        if ($roleName === RoleKode::PihakDesa->label()) {
            $penduduk = Penduduk::factory()->create();
            $user = User::factory()
                ->pihakDesa()
                ->for($penduduk, 'penduduk')
                ->create();
            $jabatan = PegawaiJabatan::factory()->create([
                'is_kepala_desa' => false,
                'menerima_surat' => true,
            ]);

            Pegawai::factory()
                ->for($penduduk, 'penduduk')
                ->for($jabatan, 'jabatan')
                ->create(['is_aktif' => true]);
        } else {
            $user = User::factory()->create();
            $user->assignRole($roleName);
        }

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertOk()
            ->assertSee('data-menu-route="dashboard"', false)
            ->assertDontSee('data-menu-route="profile.edit"', false)
            ->assertDontSee('data-menu-route="password.change"', false)
            ->assertSee('data-test="sidebar-logout-button"', false)
            ->assertDontSee('@if', false)
            ->assertDontSee('@endif', false)
            ->assertDontSee('request="request"', false)
            ->assertDontSee('routels="routels"', false);
        $response->assertSee('Pengaturan Akun')
            ->assertSee('Ganti Kata Sandi');

        if ($roleName === RoleKode::Penduduk->label()) {
            $response->assertSee('data-test="resident-bottom-navigation"', false);
        } else {
            $response->assertDontSee('data-test="resident-bottom-navigation"', false);
        }

        if ($roleName === RoleKode::Administrator->label()) {
            $response->assertSee('Layanan Surat');
        }

        foreach ($visibleRoutes as $routeName) {
            $response->assertSee('data-menu-route="'.$routeName.'"', false);
        }

        foreach (array_diff($allMenuRoutes, $visibleRoutes) as $routeName) {
            $response->assertDontSee('data-menu-route="'.$routeName.'"', false);
        }
    }
});

it('shows the combined menu and resident mobile navigation for users with multiple roles', function (): void {
    $penduduk = Penduduk::factory()->create();
    $user = User::factory()->for($penduduk, 'penduduk')->create();
    $user->syncRoles([
        RoleKode::Penduduk->label(),
        RoleKode::RukunTetangga->label(),
    ]);

    $response = $this->actingAs($user)->get(route('dashboard'));

    $response->assertOk()
        ->assertSee('data-menu-route="surat.pengajuan"', false)
        ->assertSee('data-menu-route="surat.antrean"', false)
        ->assertSee('data-test="resident-bottom-navigation"', false)
        ->assertSee('Beranda')
        ->assertSee('Ajukan')
        ->assertSee('Lacak')
        ->assertSee('Akun');

    $this->get(route('surat.pengajuan'))
        ->assertOk()
        ->assertSee('data-menu-route="surat.pengajuan"', false)
        ->assertSee('data-current="data-current"', false)
        ->assertSee('aria-current="page"', false);
});

it('returns forbidden for routes outside the users permissions', function (): void {
    $forbiddenRoutesByRole = [
        RoleKode::Penduduk->label() => ['penduduk.index', 'surat.arsip', 'pegawai.index'],
        RoleKode::RukunTetangga->label() => ['wilayah.index', 'surat.arsip'],
        RoleKode::Administrator->label() => ['surat.antrean'],
    ];

    foreach ($forbiddenRoutesByRole as $roleName => $routeNames) {
        $user = User::factory()->create();
        $user->assignRole($roleName);
        $this->actingAs($user);

        foreach ($routeNames as $routeName) {
            $this->get(route($routeName))
                ->assertForbidden()
                ->assertSee('Akses ditolak')
                ->assertDontSee('User does not have the right permissions.');
        }
    }
});

it('accepts any of the queue permissions for the shared queue route', function (): void {
    $user = User::factory()->create();
    $user->assignRole(RoleKode::RukunWarga->label());

    $this->actingAs($user)
        ->get(route('surat.antrean'))
        ->assertOk()
        ->assertSee('Tidak ada surat menunggu');
});
