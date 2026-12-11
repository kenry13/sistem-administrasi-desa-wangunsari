<?php

use App\Enums\RoleKode;
use App\Enums\StatusSurat;
use App\Models\KetuaRt;
use App\Models\KetuaRw;
use App\Models\Penduduk;
use App\Models\Rt;
use App\Models\Rw;
use App\Models\Surat\Surat;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;

beforeEach(function (): void {
    app(RolePermissionSeeder::class)->run();
});

it('counts active and returned letters only for the resident', function (): void {
    $resident = Penduduk::factory()->create();
    $otherResident = Penduduk::factory()->create();
    $user = User::factory()->create();
    $user->forceFill(['penduduk_id' => $resident->id])->save();
    $user->assignRole(RoleKode::Penduduk->label());

    Surat::factory()->untukPemohon($resident)->status(StatusSurat::MenungguRt)->create();
    Surat::factory()->untukPemohon($resident)->status(StatusSurat::PerluPerbaikan)->create();
    Surat::factory()->untukPemohon($resident)->status(StatusSurat::Selesai)->create();
    Surat::factory()->untukPemohon($otherResident)->status(StatusSurat::MenungguRt)->create();
    Surat::factory()->untukPemohon($otherResident)->status(StatusSurat::MenungguRw)->create([
        'untuk_penduduk_id' => $resident->getKey(),
        'untuk_nama' => $resident->nama,
        'untuk_nik' => $resident->nik,
    ]);

    $response = $this->actingAs($user)->get(route('dashboard'));

    $response->assertOk()
        ->assertSee('data-stat-key="surat-aktif"', false)
        ->assertSee('data-stat-key="surat-perlu-perbaikan"', false)
        ->assertSee('href="'.route('surat.pelacakan').'"', false)
        ->assertSee('href="'.route('surat.pelacakan', ['status' => StatusSurat::PerluPerbaikan->value]).'"', false);
    expect(preg_match('/<[^>]*data-stat-key="surat-aktif"[^>]*data-stat-value="2"[^>]*>/', $response->getContent()))->toBe(1)
        ->and(preg_match('/<[^>]*data-stat-key="surat-perlu-perbaikan"[^>]*data-stat-value="1"[^>]*>/', $response->getContent()))->toBe(1);
});

it('counts the RT queue within its assigned region and stage', function (): void {
    $rt = Rt::factory()->create();
    $otherRt = Rt::factory()->create();
    $leader = Penduduk::factory()->for($rt)->create();
    $user = User::factory()->create();
    $user->forceFill(['penduduk_id' => $leader->id])->save();
    $user->assignRole(RoleKode::RukunTetangga->label());
    KetuaRt::factory()->for($rt, 'rt')->for($leader, 'penduduk')->create();

    Surat::factory()->untukPemohon($leader)->status(StatusSurat::MenungguRt)->create();
    Surat::factory()
        ->untukPemohon(Penduduk::factory()->for($rt)->create())
        ->status(StatusSurat::MenungguRt)
        ->create();
    Surat::factory()
        ->untukPemohon(Penduduk::factory()->for($otherRt)->create())
        ->status(StatusSurat::MenungguRt)
        ->create();
    Surat::factory()->untukPemohon($leader)->status(StatusSurat::MenungguRw)->create();

    $response = $this->actingAs($user)->get(route('dashboard'));

    $response->assertOk()
        ->assertSee('data-stat-key="surat-antrean-wilayah"', false)
        ->assertSee('href="'.route('surat.antrean').'"', false);
    expect(preg_match('/<[^>]*data-stat-key="surat-antrean-wilayah"[^>]*data-stat-value="1"[^>]*>/', $response->getContent()))->toBe(1);
});

it('counts the RW queue within its assigned region and stage', function (): void {
    $rw = Rw::factory()->create();
    $otherRw = Rw::factory()->create();
    $rtInRw = Rt::factory()->for($rw)->create();
    $anotherRtInRw = Rt::factory()->for($rw)->create();
    $rtInOtherRw = Rt::factory()->for($otherRw)->create();
    $leader = Penduduk::factory()->for($rtInRw)->create();
    $user = User::factory()->create();
    $user->forceFill(['penduduk_id' => $leader->id])->save();
    $user->assignRole(RoleKode::RukunWarga->label());
    KetuaRw::factory()->for($rw, 'rw')->for($leader, 'penduduk')->create();

    Surat::factory()
        ->untukPemohon(Penduduk::factory()->for($anotherRtInRw)->create())
        ->status(StatusSurat::MenungguRw)
        ->create();
    Surat::factory()
        ->untukPemohon(Penduduk::factory()->for($rtInOtherRw)->create())
        ->status(StatusSurat::MenungguRw)
        ->create();
    Surat::factory()->untukPemohon($leader)->status(StatusSurat::MenungguRt)->create();

    $response = $this->actingAs($user)->get(route('dashboard'));

    $response->assertOk()
        ->assertSee('data-stat-key="surat-antrean-wilayah"', false);
    expect(preg_match('/<[^>]*data-stat-key="surat-antrean-wilayah"[^>]*data-stat-value="1"[^>]*>/', $response->getContent()))->toBe(1);
});

it('shows Desa queue and resident totals from database records', function (): void {
    $user = User::factory()->create();
    $user->assignRole(RoleKode::PihakDesa->label());
    $resident = Penduduk::factory()->create();
    Penduduk::factory()->create();

    Surat::factory()->untukPemohon($resident)->status(StatusSurat::MenungguDesa)->create();
    Surat::factory()->untukPemohon($resident)->status(StatusSurat::DiprosesDesa)->create();
    Surat::factory()->untukPemohon($resident)->status(StatusSurat::MenungguRt)->create();

    $response = $this->actingAs($user)->get(route('dashboard'));

    $response->assertOk()
        ->assertSee('data-stat-key="surat-antrean-desa"', false)
        ->assertSee('data-stat-key="penduduk-total"', false);
    expect(preg_match('/<[^>]*data-stat-key="surat-antrean-desa"[^>]*data-stat-value="2"[^>]*>/', $response->getContent()))->toBe(1)
        ->and(preg_match('/<[^>]*data-stat-key="penduduk-total"[^>]*data-stat-value="2"[^>]*>/', $response->getContent()))->toBe(1);
});

it('combines the dashboard cards for a resident with a Desa role', function (): void {
    $resident = Penduduk::factory()->create();
    $user = User::factory()->create();
    $user->forceFill(['penduduk_id' => $resident->id])->save();
    $user->syncRoles([
        RoleKode::Penduduk->label(),
        RoleKode::PihakDesa->label(),
    ]);

    Surat::factory()->untukPemohon($resident)->status(StatusSurat::PerluPerbaikan)->create();
    Surat::factory()->untukPemohon($resident)->status(StatusSurat::MenungguDesa)->create();
    Surat::factory()
        ->untukPemohon(Penduduk::factory()->create())
        ->status(StatusSurat::MenungguDesa)
        ->create();

    $response = $this->actingAs($user)->get(route('dashboard'));

    $response->assertOk()
        ->assertSee('data-stat-key="surat-perlu-perbaikan"', false)
        ->assertSee('data-stat-key="surat-antrean-desa"', false)
        ->assertSee('data-stat-key="penduduk-total"', false);
    expect(preg_match('/<[^>]*data-stat-key="surat-perlu-perbaikan"[^>]*data-stat-value="1"[^>]*>/', $response->getContent()))->toBe(1)
        ->and(preg_match('/<[^>]*data-stat-key="surat-antrean-desa"[^>]*data-stat-value="1"[^>]*>/', $response->getContent()))->toBe(1)
        ->and(preg_match('/<[^>]*data-stat-key="penduduk-total"[^>]*data-stat-value="2"[^>]*>/', $response->getContent()))->toBe(1);
});

it('shows administrator totals and the count for every letter status', function (): void {
    $administrator = User::factory()->create();
    $administrator->assignRole(RoleKode::Administrator->label());
    User::factory()->create();
    $resident = Penduduk::factory()->create();
    Penduduk::factory()->create();

    Surat::factory()->untukPemohon($resident)->status(StatusSurat::MenungguRt)->create();
    Surat::factory()->untukPemohon($resident)->status(StatusSurat::Selesai)->create();

    $response = $this->actingAs($administrator)->get(route('dashboard'));

    $response->assertOk()
        ->assertSee('data-stat-key="pengguna-total"', false)
        ->assertSee('data-stat-key="penduduk-total"', false)
        ->assertSee('data-status-key="menunggu_rt"', false)
        ->assertSee('data-status-key="selesai"', false);
    expect(preg_match('/<[^>]*data-stat-key="pengguna-total"[^>]*data-stat-value="2"[^>]*>/', $response->getContent()))->toBe(1)
        ->and(preg_match('/<[^>]*data-stat-key="penduduk-total"[^>]*data-stat-value="2"[^>]*>/', $response->getContent()))->toBe(1)
        ->and(preg_match('/<[^>]*data-status-key="menunggu_rt"[^>]*data-status-count="1"[^>]*>/', $response->getContent()))->toBe(1)
        ->and(preg_match('/<[^>]*data-status-key="selesai"[^>]*data-status-count="1"[^>]*>/', $response->getContent()))->toBe(1);
});
