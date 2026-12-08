<?php

use App\Enums\RoleKode;
use App\Enums\StatusPenduduk;
use App\Models\Penduduk;
use App\Models\Rt;
use App\Models\Rw;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

beforeEach(function (): void {
    app(RolePermissionSeeder::class)->run();

    $this->administrator = User::factory()->create();
    $this->administrator->assignRole(RoleKode::Administrator->label());
    $this->actingAs($this->administrator);
});

it('allows only users with resident viewing permission to open the list', function (): void {
    $resident = User::factory()->create();
    $resident->assignRole(RoleKode::Penduduk->label());

    $this->actingAs($resident)
        ->get(route('penduduk.index'))
        ->assertForbidden();
});

it('masks identifiers and filters residents by linked region and status', function (): void {
    $rw = Rw::factory()->create(['nomor' => 42]);
    $rt = Rt::factory()->for($rw, 'rw')->create(['nomor' => 3]);
    $resident = Penduduk::factory()->for($rt, 'rt')->create([
        'nik' => '3273010101010001',
        'no_kk' => '3273010101010002',
        'nama' => 'Warga Sasaran',
    ]);
    $other = Penduduk::factory()->create(['nama' => 'Warga Lain']);

    $this->get(route('penduduk.index'))
        ->assertOk()
        ->assertSee('3273••••••••0001')
        ->assertDontSee('3273010101010001');

    Livewire::test('pages::penduduk.index')
        ->set('search', 'Warga Sasaran')
        ->set('rwFilter', (string) $rw->getKey())
        ->set('rtFilter', (string) $rt->getKey())
        ->set('statusFilter', StatusPenduduk::Aktif->value)
        ->assertSee($resident->nama)
        ->assertDontSee($other->nama)
        ->assertDontSee($resident->nik);
});

it('creates and updates resident records and synchronizes a linked account NIK', function (): void {
    $rw = Rw::factory()->create();
    $rt = Rt::factory()->for($rw, 'rw')->create();

    Livewire::test('pages::penduduk.index')
        ->call('openCreate')
        ->set('form.nik', '3273010101010011')
        ->set('form.noKk', '3273010101010012')
        ->set('form.nama', 'Penduduk Baru')
        ->set('form.jenisKelamin', 'L')
        ->set('form.tempatLahir', 'Bandung')
        ->set('form.tanggalLahir', '1990-01-01')
        ->set('form.alamat', 'Jalan Melati')
        ->set('form.rwId', $rw->getKey())
        ->set('form.rtId', $rt->getKey())
        ->call('save')
        ->assertHasNoErrors();

    $penduduk = Penduduk::query()->where('nik', '3273010101010011')->firstOrFail();
    $user = User::factory()->create();
    $user->forceFill([
        'penduduk_id' => $penduduk->getKey(),
        'nik' => $penduduk->nik,
    ])->save();

    Livewire::test('pages::penduduk.index')
        ->call('editPenduduk', $penduduk->getKey())
        ->assertSet('form.nik', '3273010101010011')
        ->set('form.nik', '3273010101010013')
        ->call('save')
        ->assertHasNoErrors();

    expect($penduduk->fresh()->nik)->toBe('3273010101010013')
        ->and($user->fresh()->nik)->toBe('3273010101010013')
        ->and(DB::table('activity_log')->where('log_name', 'data-sensitif')->exists())->toBeTrue();
});

it('rejects invalid or duplicate NIK, a future birth date, and an inconsistent death date', function (): void {
    Penduduk::factory()->create(['nik' => '3273010101010021']);

    Livewire::test('pages::penduduk.index')
        ->call('openCreate')
        ->set('form.nik', '3273010101010021')
        ->set('form.nama', 'NIK Duplikat')
        ->set('form.jenisKelamin', 'L')
        ->set('form.tempatLahir', 'Bandung')
        ->set('form.tanggalLahir', now()->addDay()->toDateString())
        ->set('form.alamat', 'Jalan Kenanga')
        ->call('save')
        ->assertHasErrors(['form.nik', 'form.tanggalLahir']);

    Livewire::test('pages::penduduk.index')
        ->call('openCreate')
        ->set('form.nik', '3273010101010022')
        ->set('form.nama', 'Status Tidak Konsisten')
        ->set('form.jenisKelamin', 'P')
        ->set('form.tempatLahir', 'Bandung')
        ->set('form.tanggalLahir', '1992-02-02')
        ->set('form.alamat', 'Jalan Kenanga')
        ->set('form.tanggalMeninggal', '2020-01-01')
        ->call('save')
        ->assertHasErrors(['form.tanggalMeninggal']);
});

it('validates foreign resident details and requires a death date for deceased residents', function (): void {
    $foreignResident = Livewire::test('pages::penduduk.index')
        ->call('openCreate')
        ->set('form.nik', '3273010101010023')
        ->set('form.noKk', '12')
        ->set('form.nama', 'Warga Asing')
        ->set('form.jenisKelamin', 'P')
        ->set('form.tempatLahir', 'Singapore')
        ->set('form.tanggalLahir', '1993-03-03')
        ->set('form.wargaNegara', 'WNA')
        ->set('form.alamat', 'Jalan Kamboja')
        ->call('save')
        ->assertHasErrors(['form.noKk', 'form.negaraNama']);

    $foreignResident
        ->set('form.noKk', '3273010101010024')
        ->set('form.negaraNama', 'Singapura')
        ->call('save')
        ->assertHasNoErrors();

    expect(Penduduk::query()->where('nik', '3273010101010023')->value('negara_nama'))->toBe('Singapura');

    Livewire::test('pages::penduduk.index')
        ->call('openCreate')
        ->set('form.nik', '3273010101010025')
        ->set('form.nama', 'Warga Meninggal')
        ->set('form.jenisKelamin', 'L')
        ->set('form.tempatLahir', 'Bandung')
        ->set('form.tanggalLahir', '1950-05-05')
        ->set('form.alamat', 'Jalan Mawar')
        ->set('form.status', StatusPenduduk::Meninggal->value)
        ->call('save')
        ->assertHasErrors(['form.tanggalMeninggal']);
});

it('prevents deletion when an account is linked and soft deletes an unreferenced resident', function (): void {
    $linked = Penduduk::factory()->create(['nama' => 'Penduduk Tertaut']);
    $account = User::factory()->create();
    $account->forceFill(['penduduk_id' => $linked->getKey()])->save();

    Livewire::test('pages::penduduk.index')
        ->call('requestDelete', $linked->getKey())
        ->call('confirmDelete')
        ->assertHasErrors(['penduduk']);

    $unreferenced = Penduduk::factory()->create(['nama' => 'Penduduk Dihapus']);

    Livewire::test('pages::penduduk.index')
        ->call('requestDelete', $unreferenced->getKey())
        ->call('confirmDelete')
        ->assertHasNoErrors();

    expect(Penduduk::query()->find($unreferenced->getKey()))->toBeNull()
        ->and(Penduduk::withTrashed()->find($unreferenced->getKey()))->not->toBeNull();
});

it('shows full NIK only to managers and logs access without storing the identifier', function (): void {
    $penduduk = Penduduk::factory()->create([
        'nik' => '3273010101010031',
        'nama' => 'Warga Detail',
    ]);
    $resident = User::factory()->create();
    $role = Role::findByName(RoleKode::PihakDesa->label(), 'web');
    $role->givePermissionTo(Permission::findByName('penduduk.lihat', 'web'));
    $role->revokePermissionTo(Permission::findByName('penduduk.kelola', 'web'));
    app(PermissionRegistrar::class)->forgetCachedPermissions();
    $resident->assignRole($role);

    $this->actingAs($resident)
        ->get(route('penduduk.show', $penduduk))
        ->assertOk()
        ->assertSee('3273••••••••0031')
        ->assertDontSee('3273010101010031');

    $this->actingAs($this->administrator)
        ->get(route('penduduk.show', $penduduk))
        ->assertOk()
        ->assertSee('3273010101010031');

    $activity = DB::table('activity_log')
        ->where('log_name', 'data-sensitif')
        ->latest('id')
        ->first();

    expect($activity)->not->toBeNull()
        ->and(json_decode((string) $activity->properties, true, flags: JSON_THROW_ON_ERROR))
        ->toHaveKey('data_ditampilkan', 'nik')
        ->not->toHaveKey('nik');
});
