<?php

use App\Enums\RoleKode;
use App\Models\Pegawai;
use App\Models\PegawaiJabatan;
use App\Models\Penduduk;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

beforeEach(function (): void {
    app(RolePermissionSeeder::class)->run();
});

it('forbids users without pegawai permission and warns when no active Kepala Desa exists', function (): void {
    $resident = User::factory()->create();
    $resident->assignRole(RoleKode::Penduduk->label());

    $this->actingAs($resident)
        ->get(route('pegawai.index'))
        ->assertForbidden();

    $administrator = User::factory()->create();
    $administrator->assignRole(RoleKode::Administrator->label());

    $this->actingAs($administrator)
        ->get(route('pegawai.index'))
        ->assertOk()
        ->assertSee('Kepegawaian Desa')
        ->assertSee('Belum ada Kepala Desa aktif');
});

it('renders table edge padding and keeps the employee panels full width', function (): void {
    $administrator = User::factory()->create();
    $administrator->assignRole(RoleKode::Administrator->label());
    $this->actingAs($administrator);

    Livewire::test('pages::pegawai.index')
        ->assertSee('[&_th:first-child]:!ps-4', false)
        ->assertSee('[&_td:first-child]:!ps-4', false)
        ->assertSee('[&_th:last-child]:!pe-4', false)
        ->assertSee('[&_td:last-child]:!pe-4', false)
        ->assertDontSee('lg:grid-cols-2', false);
});

it('keeps only one jabatan marked as Kepala Desa and warns about multiple active occupants', function (): void {
    $administrator = User::factory()->create();
    $administrator->assignRole(RoleKode::Administrator->label());
    $this->actingAs($administrator);

    $jabatanLama = PegawaiJabatan::factory()->create([
        'nama' => 'Kepala Desa Lama',
        'is_kepala_desa' => true,
    ]);

    Livewire::test('pages::pegawai.index')
        ->call('openCreateJabatan')
        ->set('jabatanForm.nama', 'Kepala Desa Baru')
        ->set('jabatanForm.urutan', '1')
        ->set('jabatanForm.isKepalaDesa', true)
        ->set('jabatanForm.menerimaSurat', true)
        ->call('saveJabatan')
        ->assertHasNoErrors();

    $jabatanBaru = PegawaiJabatan::query()->where('nama', 'Kepala Desa Baru')->firstOrFail();

    expect($jabatanLama->fresh()->is_kepala_desa)->toBeFalse()
        ->and($jabatanBaru->is_kepala_desa)->toBeTrue();

    Pegawai::factory()->create(['jabatan_id' => $jabatanBaru->getKey()]);
    Pegawai::factory()->create(['jabatan_id' => $jabatanBaru->getKey()]);

    $this->get(route('pegawai.index'))
        ->assertOk()
        ->assertSee('Terdapat 2 pegawai aktif dengan jabatan Kepala Desa');
});

it('prevents deleting a jabatan that has a soft-deleted employee history', function (): void {
    $administrator = User::factory()->create();
    $administrator->assignRole(RoleKode::Administrator->label());
    $this->actingAs($administrator);

    $jabatan = PegawaiJabatan::factory()->create(['nama' => 'Jabatan Bersejarah']);
    $pegawai = Pegawai::factory()->create(['jabatan_id' => $jabatan->getKey()]);
    $pegawai->delete();

    Livewire::test('pages::pegawai.index')
        ->call('requestDeleteJabatan', $jabatan->getKey())
        ->call('confirmAction')
        ->assertHasErrors(['jabatan']);

    $this->assertModelExists($jabatan);
});

it('rejects duplicate active employees, synchronizes roles, and soft-deletes safely', function (): void {
    $administrator = User::factory()->create();
    $administrator->assignRole(RoleKode::Administrator->label());
    $this->actingAs($administrator);

    $jabatan = PegawaiJabatan::factory()->create(['nama' => 'Kaur Pelayanan']);
    $penduduk = Penduduk::factory()->create(['nik' => '3201010101010901']);
    $akun = User::factory()->create();
    $akun->forceFill(['penduduk_id' => $penduduk->getKey()])->save();
    $akun->assignRole(RoleKode::Administrator->label());
    $akun->assignRole(RoleKode::Penduduk->label());

    Livewire::test('pages::pegawai.index')
        ->call('openCreatePegawai')
        ->set('pegawaiForm.pendudukId', (string) $penduduk->getKey())
        ->set('pegawaiForm.jabatanId', (string) $jabatan->getKey())
        ->set('pegawaiForm.nip', 'NIP-RAHASIA-0901')
        ->set('pegawaiForm.isAktif', true)
        ->call('savePegawai')
        ->assertHasNoErrors();

    $pegawai = Pegawai::query()->where('penduduk_id', $penduduk->getKey())->firstOrFail();

    expect($akun->fresh()->hasRole(RoleKode::PihakDesa->label()))->toBeTrue()
        ->and($akun->fresh()->hasRole(RoleKode::Administrator->label()))->toBeTrue()
        ->and($akun->fresh()->hasRole(RoleKode::Penduduk->label()))->toBeTrue();

    Livewire::test('pages::pegawai.index')
        ->call('openCreatePegawai')
        ->set('pegawaiForm.pendudukId', (string) $penduduk->getKey())
        ->set('pegawaiForm.jabatanId', (string) $jabatan->getKey())
        ->set('pegawaiForm.isAktif', true)
        ->call('savePegawai')
        ->assertHasErrors(['pegawaiForm.pendudukId']);

    expect(Pegawai::query()->where('penduduk_id', $penduduk->getKey())->where('is_aktif', true)->count())->toBe(1);

    $component = Livewire::test('pages::pegawai.index')
        ->call('requestDeactivatePegawai', $pegawai->getKey())
        ->call('confirmAction')
        ->assertHasNoErrors();

    expect($pegawai->fresh()->is_aktif)->toBeFalse()
        ->and($akun->fresh()->hasRole(RoleKode::PihakDesa->label()))->toBeFalse()
        ->and($akun->fresh()->hasRole(RoleKode::Administrator->label()))->toBeTrue()
        ->and($akun->fresh()->hasRole(RoleKode::Penduduk->label()))->toBeTrue();

    $component->call('activatePegawai', $pegawai->getKey())->assertHasNoErrors();

    expect($pegawai->fresh()->is_aktif)->toBeTrue()
        ->and($akun->fresh()->hasRole(RoleKode::PihakDesa->label()))->toBeTrue();

    $component
        ->call('requestDeletePegawai', $pegawai->getKey())
        ->call('confirmAction')
        ->assertHasNoErrors();

    expect(Pegawai::withTrashed()->findOrFail($pegawai->getKey())->trashed())->toBeTrue()
        ->and($akun->fresh()->hasRole(RoleKode::PihakDesa->label()))->toBeFalse();

    $serializedActivities = DB::table('activity_log')
        ->get(['properties', 'attribute_changes'])
        ->map(fn (object $activity): string => (string) $activity->properties.' '.(string) $activity->attribute_changes)
        ->implode(' ');

    expect($serializedActivities)
        ->not->toContain($penduduk->nik)
        ->not->toContain('NIP-RAHASIA-0901');
});

it('shows a reminder when an active employee has no linked account', function (): void {
    $administrator = User::factory()->create();
    $administrator->assignRole(RoleKode::Administrator->label());
    $this->actingAs($administrator);

    $jabatan = PegawaiJabatan::factory()->create();
    $penduduk = Penduduk::factory()->create();

    Livewire::test('pages::pegawai.index')
        ->call('openCreatePegawai')
        ->set('pegawaiForm.pendudukId', (string) $penduduk->getKey())
        ->set('pegawaiForm.jabatanId', (string) $jabatan->getKey())
        ->set('pegawaiForm.isAktif', true)
        ->call('savePegawai')
        ->assertHasNoErrors()
        ->assertSee('Penduduk ini belum punya akun, buat di menu Pengguna.');

    expect(Pegawai::query()->where('penduduk_id', $penduduk->getKey())->where('is_aktif', true)->exists())->toBeTrue();
});
