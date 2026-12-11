<?php

use App\Actions\Pengaturan\SimpanPengaturanDesa;
use App\Enums\JenisSurat;
use App\Enums\RoleKode;
use App\Models\Setting;
use App\Models\Surat\Surat;
use App\Models\User;
use App\Services\Pengaturan\PengaturanDesa;
use App\Services\Surat\PenomoranSurat;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\SettingSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function (): void {
    app(RolePermissionSeeder::class)->run();
    app(PengaturanDesa::class)->forgetCache();
});

it('allows only the administrator to open and save village settings', function (): void {
    foreach ([
        RoleKode::Penduduk,
        RoleKode::RukunTetangga,
        RoleKode::RukunWarga,
        RoleKode::PihakDesa,
    ] as $role) {
        $user = User::factory()->create();
        $user->assignRole($role->label());

        $this->actingAs($user)
            ->get(route('pengaturan.index'))
            ->assertForbidden();

        expect(fn () => app(SimpanPengaturanDesa::class)->handle($user, [], null))
            ->toThrow(AuthorizationException::class);
    }

    $administrator = User::factory()->create();
    $administrator->assignRole(RoleKode::Administrator->label());

    $this->actingAs($administrator)
        ->get(route('pengaturan.index'))
        ->assertOk()
        ->assertSee('Pengaturan Desa')
        ->assertSee('Profil Desa')
        ->assertSee('Penomoran Surat');

    Livewire::test('pages::settings.pengaturan-desa')
        ->set('form.nama', 'Desa Uji')
        ->set('form.kecamatan', 'Kecamatan Uji')
        ->set('form.telepon', '0266123456')
        ->set('form.email', 'desa@example.test')
        ->set('form.formatNomor', 'SURAT/{urut}/{kode}/{tahun}')
        ->set('form.kodeKeterangan', 'SKD')
        ->call('simpan')
        ->assertHasNoErrors();

    $this->assertDatabaseHas('settings', [
        'key' => 'desa.nama',
        'value' => 'Desa Uji',
    ]);
    $this->assertDatabaseHas('settings', [
        'key' => 'desa.telepon',
        'value' => '0266123456',
    ]);
    $this->assertDatabaseHas('settings', [
        'key' => 'surat.format_nomor',
        'value' => 'SURAT/{urut}/{kode}/{tahun}',
    ]);
    $this->assertDatabaseHas('settings', [
        'key' => 'surat.kode.keterangan',
        'value' => 'SKD',
    ]);

    expect(app(PengaturanDesa::class)->get('desa.telepon'))->toBe('0266123456');

    $activity = DB::table('activity_log')
        ->where('log_name', 'pengaturan')
        ->firstOrFail();
    $properties = json_decode((string) $activity->properties, true, flags: JSON_THROW_ON_ERROR);

    expect($properties['changed_fields'])
        ->toContain('desa.nama', 'desa.telepon', 'desa.email', 'surat.format_nomor', 'surat.kode.keterangan')
        ->and((string) $activity->properties)
        ->not->toContain('Desa Uji')
        ->not->toContain('0266123456')
        ->not->toContain('desa@example.test')
        ->not->toContain('SURAT/{urut}/{kode}/{tahun}');
});

it('rejects a number format without the required order placeholder', function (): void {
    $administrator = User::factory()->create();
    $administrator->assignRole(RoleKode::Administrator->label());

    $this->actingAs($administrator);

    Livewire::test('pages::settings.pengaturan-desa')
        ->set('form.formatNomor', '{kode}/{tahun}')
        ->call('simpan')
        ->assertHasErrors('form.formatNomor')
        ->assertSee('Format nomor surat wajib memuat {urut}.');
});

it('rejects unknown number format placeholders', function (): void {
    $administrator = User::factory()->create();
    $administrator->assignRole(RoleKode::Administrator->label());

    $this->actingAs($administrator);

    Livewire::test('pages::settings.pengaturan-desa')
        ->set('form.formatNomor', '{urut}/{kode}/{nomor-baru}')
        ->call('simpan')
        ->assertHasErrors('form.formatNomor')
        ->assertSee('Format nomor surat memuat placeholder yang tidak dikenal.');
});

it('rejects duplicate and invalid letter codes', function (): void {
    $administrator = User::factory()->create();
    $administrator->assignRole(RoleKode::Administrator->label());

    $this->actingAs($administrator);

    Livewire::test('pages::settings.pengaturan-desa')
        ->set('form.kodeDomisili', 'SKT')
        ->call('simpan')
        ->assertHasErrors('form.kodeDomisili')
        ->assertSee('Kode jenis surat harus unik.');

    Livewire::test('pages::settings.pengaturan-desa')
        ->set('form.kodeKelahiran', 'kel!')
        ->call('simpan')
        ->assertHasErrors('form.kodeKelahiran');
});

it('rejects non-image and oversized village logos', function (): void {
    Storage::fake('public');

    $administrator = User::factory()->create();
    $administrator->assignRole(RoleKode::Administrator->label());

    $this->actingAs($administrator);

    Livewire::test('pages::settings.pengaturan-desa')
        ->set('form.logo', UploadedFile::fake()->createWithContent('logo.txt', 'bukan gambar'))
        ->call('simpan')
        ->assertHasErrors('form.logo');

    Livewire::test('pages::settings.pengaturan-desa')
        ->set('form.logo', UploadedFile::fake()->image('logo.png')->size(2049))
        ->call('simpan')
        ->assertHasErrors('form.logo');
});

it('previews letter numbers without advancing the numbering counter', function (): void {
    $administrator = User::factory()->create();
    $administrator->assignRole(RoleKode::Administrator->label());
    $this->travelTo(now('Asia/Jakarta')->setDate(2026, 12, 11)->setTime(12, 0));
    $this->actingAs($administrator);

    Livewire::test('pages::settings.pengaturan-desa')
        ->call('pilihTab', 'penomoran')
        ->assertSee('1/SKT/XII/2026');

    $this->assertDatabaseCount('penomoran_surats', 0);
});

it('uses the new format for the next number and leaves issued numbers unchanged', function (): void {
    $administrator = User::factory()->create();
    $administrator->assignRole(RoleKode::Administrator->label());

    $suratLama = Surat::factory()->create([
        'jenis' => JenisSurat::Keterangan,
        'no_surat' => '9/SKT/II/2025',
    ]);

    $this->actingAs($administrator);

    Livewire::test('pages::settings.pengaturan-desa')
        ->set('form.formatNomor', 'DESA/{kode}/{urut}/{tahun}')
        ->set('form.kodeKeterangan', 'SKD')
        ->call('simpan')
        ->assertHasNoErrors();

    expect(app(PenomoranSurat::class)->nomorSurat(JenisSurat::Keterangan, 2026, 12))
        ->toBe('DESA/SKD/1/2026')
        ->and($suratLama->fresh()->no_surat)
        ->toBe('9/SKT/II/2025');
});

it('stores randomized public logos and removes the previous logo', function (): void {
    Storage::fake('public');
    $pathLogoLama = 'desa/logo-lama.png';
    Storage::disk('public')->put($pathLogoLama, 'logo lama');
    Setting::query()->create([
        'key' => 'desa.logo',
        'value' => $pathLogoLama,
        'group' => 'desa',
    ]);

    $administrator = User::factory()->create();
    $administrator->assignRole(RoleKode::Administrator->label());

    $this->actingAs($administrator);

    Livewire::test('pages::settings.pengaturan-desa')
        ->set('form.logo', UploadedFile::fake()->image('logo-baru.png'))
        ->call('simpan')
        ->assertHasNoErrors();

    $pathLogoBaru = (string) Setting::query()->where('key', 'desa.logo')->value('value');

    expect($pathLogoBaru)
        ->not->toBe($pathLogoLama)
        ->and(basename($pathLogoBaru))
        ->not->toBe('logo-baru.png');

    Storage::disk('public')->assertExists($pathLogoBaru);
    Storage::disk('public')->assertMissing($pathLogoLama);
});

it('keeps administrator-entered settings when the seeder runs again', function (): void {
    Setting::query()->create([
        'key' => 'desa.telepon',
        'value' => '0266999888',
        'group' => 'desa',
    ]);

    app(SettingSeeder::class)->run();

    $this->assertDatabaseHas('settings', [
        'key' => 'desa.telepon',
        'value' => '0266999888',
    ]);
});
