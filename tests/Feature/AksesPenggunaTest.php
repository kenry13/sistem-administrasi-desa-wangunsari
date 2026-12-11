<?php

use App\Actions\Akses\SinkronIzin;
use App\Enums\RoleKode;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

beforeEach(function (): void {
    app(RolePermissionSeeder::class)->run();

    $this->administrator = User::factory()->create();
    $this->administrator->assignRole(RoleKode::Administrator->label());
    $this->actingAs($this->administrator);
});

it('allows only users with access management permission to open the matrix', function (): void {
    $resident = User::factory()->create();
    $resident->assignRole(RoleKode::Penduduk->label());

    $this->actingAs($resident)
        ->get(route('akses.index'))
        ->assertForbidden();
});

it('shows the permission matrix and previews the selected role menu', function (): void {
    $this->get(route('akses.index'))
        ->assertOk()
        ->assertSee('Akses Pengguna')
        ->assertSee('Terkunci')
        ->assertSee('Pengguna')
        ->assertDontSee('Antrean Surat');

    Livewire::test('pages::pengguna.akses')
        ->set('selectedRole', RoleKode::Penduduk->label())
        ->assertSee('Pengajuan Surat')
        ->assertSee('Pelacakan Surat')
        ->assertDontSee('data-menu-preview-item="Pengaturan"', false);
});

it('updates role permissions, refreshes the permission cache, and logs the change', function (): void {
    $resident = User::factory()->create();
    $resident->assignRole(RoleKode::Penduduk->label());
    expect($resident->can('laporan.lihat'))->toBeFalse();

    Livewire::test('pages::pengguna.akses')
        ->call('togglePermission', RoleKode::Penduduk->label(), 'laporan.lihat')
        ->assertHasNoErrors();

    expect($resident->fresh()->can('laporan.lihat'))->toBeTrue();
    $this->assertDatabaseHas('activity_log', [
        'log_name' => 'akses',
        'description' => 'Izin role diperbarui',
    ]);
});

it('keeps administrator processing permissions locked while archive permission remains editable', function (): void {
    Livewire::test('pages::pengguna.akses')
        ->assertSee('surat.proses-rt')
        ->assertSee('surat.proses-rw')
        ->assertSee('surat.proses-desa')
        ->assertSee('surat.arsip')
        ->assertSee('Terkunci');

    foreach (['surat.proses-rt', 'surat.proses-rw', 'surat.proses-desa'] as $permissionName) {
        expect(fn () => app(SinkronIzin::class)->handle(
            $this->administrator,
            RoleKode::Administrator->label(),
            $permissionName,
            true,
        ))->toThrow(AuthorizationException::class);

        expect(Role::findByName(RoleKode::Administrator->label())->hasPermissionTo($permissionName, 'web'))->toBeFalse();
    }

    Livewire::test('pages::pengguna.akses')
        ->call('togglePermission', RoleKode::Administrator->label(), 'surat.arsip')
        ->assertHasNoErrors();

    expect(Role::findByName(RoleKode::Administrator->label())->hasPermissionTo('surat.arsip', 'web'))
        ->toBeFalse();
});

it('restores administrator archive permission idempotently when the permission seeder is rerun', function (): void {
    $role = Role::findByName(RoleKode::Administrator->label());
    $role->revokePermissionTo('surat.arsip');

    expect($role->fresh()->hasPermissionTo('surat.arsip', 'web'))->toBeFalse();

    app(RolePermissionSeeder::class)->run();

    expect(Role::findByName(RoleKode::Administrator->label())->hasPermissionTo('surat.arsip', 'web'))
        ->toBeTrue();

    app(RolePermissionSeeder::class)->run();

    expect(Role::findByName(RoleKode::Administrator->label())->hasPermissionTo('surat.arsip', 'web'))
        ->toBeTrue();
});

it('does not include a sensitive identifier in permission audit records', function (): void {
    $this->administrator->forceFill(['nik' => '3201010101010007'])->save();

    Livewire::test('pages::pengguna.akses')
        ->call('togglePermission', RoleKode::Penduduk->label(), 'laporan.lihat')
        ->assertHasNoErrors();

    $activity = DB::table('activity_log')->where('log_name', 'akses')->first();

    expect((string) $activity->properties)
        ->not->toContain('3201010101010007')
        ->not->toContain('password');
});
