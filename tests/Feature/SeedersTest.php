<?php

use App\Enums\RoleKode;
use App\Enums\StatusPenduduk;
use App\Enums\StatusSurat;
use App\Models\KetuaRt;
use App\Models\KetuaRw;
use App\Models\Surat\Surat;
use App\Models\User;
use Database\Seeders\AdminSeeder;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoSeeder;
use Database\Seeders\JabatanSeeder;
use Database\Seeders\JenisKeteranganSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\SettingSeeder;
use Database\Seeders\WilayahSeeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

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

it('keeps roles and permissions stable when seeding twice with a warmed cache', function (): void {
    config([
        'seeders.admin.email' => null,
        'seeders.admin.password' => null,
    ]);

    app(PermissionRegistrar::class)->getPermissions();

    expect(Artisan::call('db:seed', [
        '--class' => DatabaseSeeder::class,
        '--no-interaction' => true,
    ]))->toBe(0);

    $firstCounts = [
        'roles' => Role::query()->count(),
        'permissions' => Permission::query()->count(),
    ];

    expect(Artisan::call('db:seed', [
        '--class' => DatabaseSeeder::class,
        '--no-interaction' => true,
    ]))->toBe(0);

    expect([
        'roles' => Role::query()->count(),
        'permissions' => Permission::query()->count(),
    ])->toBe($firstCounts);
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
        'seeders.demo.password' => 'password-demo-lokal',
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
    config(['seeders.demo.password' => 'password-demo-lokal']);

    app(DemoSeeder::class)->run();

    expect(User::query()->count())->toBe(0)
        ->and(DB::table('penduduks')->count())->toBe(0)
        ->and(Surat::query()->count())->toBe(0);
});

it('uses the local demo password and updates existing demo accounts on repeated runs', function (): void {
    $this->app->detectEnvironment(fn (): string => 'local');
    config(['seeders.demo.password' => null]);
    app(RolePermissionSeeder::class)->run();
    app(WilayahSeeder::class)->run();
    app(JabatanSeeder::class)->run();

    Artisan::call('db:seed', [
        '--class' => DemoSeeder::class,
        '--no-interaction' => true,
    ]);
    $initialOutput = Artisan::output();

    $users = User::query()->get();

    expect($users)->toHaveCount(5);

    foreach ($users as $user) {
        expect(Hash::check('password', $user->password))->toBeTrue()
            ->and($user->must_change_password)->toBeFalse();
    }

    config(['seeders.demo.password' => 'local-demo-password']);
    Artisan::call('db:seed', [
        '--class' => DemoSeeder::class,
        '--no-interaction' => true,
    ]);
    $repeatedOutput = Artisan::output();

    $rtUser = User::query()->where('email', 'demo-rukun-tetangga@example.test')->firstOrFail();
    $rwUser = User::query()->where('email', 'demo-rukun-warga@example.test')->firstOrFail();
    $desaUser = User::query()->where('email', 'demo-pihak-desa@example.test')->firstOrFail();
    $pendudukUser = User::query()->where('email', 'demo-penduduk@example.test')->firstOrFail();
    $users = User::query()->get();

    $rwId = KetuaRw::query()
        ->where('penduduk_id', $rwUser->penduduk_id)
        ->value('rw_id');

    expect($users)->toHaveCount(5)
        ->and(DB::table('penduduks')->count())->toBe(36)
        ->and($pendudukUser->penduduk->status)->toBe(StatusPenduduk::Aktif)
        ->and(DB::table('penduduks')
            ->where('no_kk', $pendudukUser->penduduk->no_kk)
            ->where('id', '!=', $pendudukUser->penduduk_id)
            ->where('status', 'aktif')
            ->exists())->toBeTrue()
        ->and(Surat::query()->distinct('status')->count('status'))->toBe(9)
        ->and($initialOutput.' '.$repeatedOutput)->not->toContain('kata sandi')
        ->and($rtUser->getRoleNames()->all())->toEqualCanonicalizing(['Rukun Tetangga', 'Penduduk'])
        ->and($rwUser->getRoleNames()->all())->toEqualCanonicalizing(['Rukun Warga', 'Penduduk'])
        ->and($desaUser->getRoleNames()->all())->toEqualCanonicalizing(['Pihak Desa', 'Penduduk'])
        ->and(KetuaRt::query()->where('penduduk_id', $rtUser->penduduk_id)->exists())->toBeTrue()
        ->and(KetuaRw::query()->where('penduduk_id', $rwUser->penduduk_id)->exists())->toBeTrue()
        ->and(Surat::query()
            ->where('rt_id', $rtUser->penduduk->rt_id)
            ->where('status', StatusSurat::MenungguRt)
            ->where('pemohon_id', '!=', $rtUser->penduduk_id)
            ->count())->toBeGreaterThanOrEqual(2)
        ->and(Surat::query()
            ->where('pemohon_id', $rtUser->penduduk_id)
            ->where('status', StatusSurat::MenungguRt)
            ->exists())->toBeTrue()
        ->and(Surat::query()
            ->where('rw_id', $rwId)
            ->where('status', StatusSurat::MenungguRw)
            ->count())->toBeGreaterThanOrEqual(2)
        ->and(Surat::query()
            ->where('rw_id', $rwId)
            ->where('status', StatusSurat::MenungguDesa)
            ->count())->toBeGreaterThanOrEqual(2)
        ->and(Surat::query()
            ->where('rw_id', $rwId)
            ->where('status', StatusSurat::DiprosesDesa)
            ->count())->toBeGreaterThanOrEqual(2);

    foreach ($users as $user) {
        expect(Hash::check('local-demo-password', $user->password))->toBeTrue()
            ->and($user->must_change_password)->toBeFalse();
    }
});

it('uses and prints one random staging password for each demo account', function (): void {
    $this->app->detectEnvironment(fn (): string => 'staging');
    config(['seeders.demo.password' => 'configured-local-password']);
    app(RolePermissionSeeder::class)->run();
    app(WilayahSeeder::class)->run();
    app(JabatanSeeder::class)->run();

    Artisan::call('db:seed', [
        '--class' => DemoSeeder::class,
        '--no-interaction' => true,
    ]);
    $output = Artisan::output();
    $matches = [];

    expect(preg_match_all('/Akun demo ([^ ]+) - kata sandi: ([^\\r\\n]+)/', $output, $matches))
        ->toBe(5)
        ->and($matches[1])->toEqualCanonicalizing([
            'demo-administrator@example.test',
            'demo-penduduk@example.test',
            'demo-pihak-desa@example.test',
            'demo-rukun-warga@example.test',
            'demo-rukun-tetangga@example.test',
        ]);

    foreach ($matches[1] as $index => $email) {
        $user = User::query()->where('email', $email)->firstOrFail();
        $printedPassword = $matches[2][$index];

        expect($printedPassword)->not->toBe('password')
            ->and($printedPassword)->not->toBe('configured-local-password')
            ->and(Hash::check($printedPassword, $user->password))->toBeTrue()
            ->and($user->must_change_password)->toBeTrue();
    }
});
