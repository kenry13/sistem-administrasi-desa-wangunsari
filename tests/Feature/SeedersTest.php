<?php

use App\Enums\RoleKode;
use App\Models\KetuaRt;
use App\Models\KetuaRw;
use App\Models\Surat\Surat;
use App\Models\User;
use Database\Seeders\AdminSeeder;
use Database\Seeders\DemoSeeder;
use Database\Seeders\JabatanSeeder;
use Database\Seeders\JenisKeteranganSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\SettingSeeder;
use Database\Seeders\WilayahSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

it('keeps reference seeders idempotent', function (): void {
    $seeders = [
        RolePermissionSeeder::class,
        WilayahSeeder::class,
        JabatanSeeder::class,
        JenisKeteranganSeeder::class,
        SettingSeeder::class,
    ];
    $tables = [
        'roles',
        'permissions',
        'role_has_permissions',
        'rws',
        'rts',
        'pegawai_jabatans',
        'jenis_surat_keterangans',
        'settings',
    ];

    foreach ($seeders as $seeder) {
        app($seeder)->run();
    }

    $firstCounts = collect($tables)
        ->mapWithKeys(fn (string $table): array => [$table => DB::table($table)->count()])
        ->all();

    foreach ($seeders as $seeder) {
        app($seeder)->run();
    }

    $secondCounts = collect($tables)
        ->mapWithKeys(fn (string $table): array => [$table => DB::table($table)->count()])
        ->all();

    expect($secondCounts)->toBe($firstCounts);
});

it('creates the RoleKode roles and the permissions mapped by the access matrix', function (): void {
    app(RolePermissionSeeder::class)->run();

    $expectedPermissions = [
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
    $expectedRoleNames = array_map(
        fn (RoleKode $roleKode): string => $roleKode->label(),
        RoleKode::cases(),
    );
    $permissionsByRole = [
        'Administrator' => [
            'dashboard.lihat', 'pengguna.kelola', 'akses.kelola', 'penduduk.lihat',
            'penduduk.kelola', 'mutasi.lihat', 'mutasi.kelola', 'wilayah.kelola',
            'pegawai.kelola', 'surat.arsip', 'laporan.lihat', 'pengaturan.kelola',
        ],
        'Penduduk' => ['dashboard.lihat', 'surat.ajukan', 'surat.lihat-sendiri'],
        'Pihak Desa' => [
            'dashboard.lihat', 'penduduk.lihat', 'penduduk.kelola', 'mutasi.lihat',
            'mutasi.kelola', 'surat.proses-desa', 'surat.beri-nomor', 'surat.arsip',
            'laporan.lihat',
        ],
        'Rukun Warga' => ['dashboard.lihat', 'surat.proses-rw', 'laporan.lihat'],
        'Rukun Tetangga' => ['dashboard.lihat', 'surat.proses-rt', 'laporan.lihat'],
    ];

    expect(Role::query()->where('guard_name', 'web')->pluck('name')->all())
        ->toEqualCanonicalizing($expectedRoleNames)
        ->and(Permission::query()->where('guard_name', 'web')->pluck('name')->all())
        ->toEqualCanonicalizing($expectedPermissions);

    foreach ($permissionsByRole as $roleName => $expectedRolePermissions) {
        $role = Role::findByName($roleName, 'web');

        expect($role->permissions->pluck('name')->all())
            ->toEqualCanonicalizing($expectedRolePermissions);
    }
});

it('fails clearly when admin environment values are missing', function (
    ?string $email,
    ?string $password,
    string $missingVariable,
): void {
    config([
        'seeders.admin.email' => $email,
        'seeders.admin.password' => $password,
    ]);

    expect(fn () => app(AdminSeeder::class)->run())
        ->toThrow(RuntimeException::class, $missingVariable);
})->with([
    'both values missing' => [null, null, 'ADMIN_EMAIL, ADMIN_PASSWORD'],
    'email missing' => [null, bin2hex(random_bytes(16)), 'ADMIN_EMAIL'],
    'password missing' => ['admin@example.test', null, 'ADMIN_PASSWORD'],
]);

it('creates the configured administrator and keeps its password on repeated runs', function (): void {
    $password = bin2hex(random_bytes(16));
    config([
        'seeders.admin.email' => 'admin@example.test',
        'seeders.admin.password' => $password,
    ]);

    app(RolePermissionSeeder::class)->run();
    app(AdminSeeder::class)->run();

    $administrator = User::query()->where('email', 'admin@example.test')->firstOrFail();
    $administrator->forceFill(['must_change_password' => false])->save();

    app(AdminSeeder::class)->run();

    expect(User::query()->count())->toBe(1)
        ->and($administrator->fresh()->must_change_password)->toBeTrue()
        ->and($administrator->hasRole(RoleKode::Administrator->label()))->toBeTrue()
        ->and(Hash::check($password, $administrator->password))->toBeTrue();
});

it('does not seed demo data in production', function (): void {
    $this->app->detectEnvironment(fn (): string => 'production');

    app(DemoSeeder::class)->run();

    expect(User::query()->count())->toBe(0)
        ->and(DB::table('penduduks')->count())->toBe(0)
        ->and(Surat::query()->count())->toBe(0);
});

it('creates demo petugas accounts with resident roles and linked heads', function (): void {
    $this->app->detectEnvironment(fn (): string => 'local');
    app(RolePermissionSeeder::class)->run();
    app(WilayahSeeder::class)->run();

    app(DemoSeeder::class)->run();

    $rtUser = User::query()->where('email', 'demo-rukun-tetangga@example.test')->firstOrFail();
    $rwUser = User::query()->where('email', 'demo-rukun-warga@example.test')->firstOrFail();
    $desaUser = User::query()->where('email', 'demo-pihak-desa@example.test')->firstOrFail();

    expect(User::query()->count())->toBe(5)
        ->and(DB::table('penduduks')->count())->toBe(30)
        ->and($rtUser->getRoleNames()->all())->toEqualCanonicalizing(['Rukun Tetangga', 'Penduduk'])
        ->and($rwUser->getRoleNames()->all())->toEqualCanonicalizing(['Rukun Warga', 'Penduduk'])
        ->and($desaUser->getRoleNames()->all())->toEqualCanonicalizing(['Pihak Desa', 'Penduduk'])
        ->and(KetuaRt::query()->where('penduduk_id', $rtUser->penduduk_id)->exists())->toBeTrue()
        ->and(KetuaRw::query()->where('penduduk_id', $rwUser->penduduk_id)->exists())->toBeTrue()
        ->and(Surat::query()->distinct('status')->count('status'))->toBe(9);
});
