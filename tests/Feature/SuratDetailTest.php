<?php

use App\Enums\RoleKode;
use App\Enums\StatusSurat;
use App\Models\KetuaRt;
use App\Models\Pegawai;
use App\Models\PegawaiJabatan;
use App\Models\Penduduk;
use App\Models\Surat\Surat;
use App\Models\Surat\SuratTracking;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\RolePermissionSeeder;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-12-10 09:30:00', 'Asia/Jakarta'));
    app(RolePermissionSeeder::class)->run();
});

it('denies administrator and users outside the responsible region from viewing a detail', function (): void {
    $surat = buatSuratUntukDetail(Penduduk::factory()->create(), StatusSurat::MenungguRt);
    $administrator = User::factory()->administrator()->create();
    $rtLuarWilayah = buatKetuaRtUntukDetail(Penduduk::factory()->create());

    $this->actingAs($administrator)
        ->get(route('surat.show', $surat))
        ->assertForbidden();

    $this->actingAs($rtLuarWilayah)
        ->get(route('surat.show', $surat))
        ->assertForbidden();
});

it('masks the NIK for RT and shows only a role label to the resident', function (): void {
    $pemohon = Penduduk::factory()->create([
        'nik' => '1234567890123456',
    ]);
    $surat = buatSuratUntukDetail($pemohon, StatusSurat::MenungguRt);
    $rt = buatKetuaRtUntukDetail($pemohon);
    SuratTracking::factory()->for($surat)->create([
        'status' => StatusSurat::MenungguRt,
        'aktor_nama' => 'Nama Rahasia Petugas',
        'aktor_jabatan' => 'Ketua RT 01',
        'waktu' => now(),
    ]);

    Livewire::actingAs($rt)
        ->test('pages::surat.detail', ['surat' => $surat])
        ->assertSee('1234••••••••3456')
        ->assertDontSee('1234567890123456');

    $warga = User::factory()->penduduk()->for($pemohon, 'penduduk')->create();

    Livewire::actingAs($warga)
        ->test('pages::surat.detail', ['surat' => $surat])
        ->assertSee('Ketua RT 01')
        ->assertDontSee('Nama Rahasia Petugas')
        ->assertDontSee('1234567890123456')
        ->assertSee('Penduduk')
        ->assertSee('RT');
});

it('shows only policy-authorized actions and stores RT approval tracking', function (): void {
    $pemohon = Penduduk::factory()->create();
    $surat = buatSuratUntukDetail($pemohon, StatusSurat::MenungguRt);
    $rt = buatKetuaRtUntukDetail($pemohon);

    $detail = Livewire::actingAs($rt)
        ->test('pages::surat.detail', ['surat' => $surat])
        ->assertSee('Setujui')
        ->assertSee('Tolak')
        ->assertDontSee('Terima')
        ->call('mintaSetujui')
        ->call('setujui')
        ->assertHasNoErrors();

    expect($surat->fresh()->status)->toBe(StatusSurat::MenungguRw);
    $this->assertDatabaseHas('surat_trackings', [
        'surat_id' => $surat->getKey(),
        'status' => StatusSurat::MenungguRw->value,
        'aktor_id' => $rt->getKey(),
    ]);
});

it('requires a rejection reason and handles a stale transition without a server error', function (): void {
    $pemohon = Penduduk::factory()->create();
    $surat = buatSuratUntukDetail($pemohon, StatusSurat::MenungguRt);
    $rt = buatKetuaRtUntukDetail($pemohon);
    $detail = Livewire::actingAs($rt)
        ->test('pages::surat.detail', ['surat' => $surat])
        ->call('mintaTolak')
        ->call('tolak')
        ->assertHasErrors(['form.alasan' => 'required']);

    $detail->set('form.alasan', 'Lampiran tidak terbaca')
        ->call('tolak')
        ->assertHasNoErrors();

    expect($surat->fresh()->status)->toBe(StatusSurat::PerluPerbaikan);

    $suratKedua = buatSuratUntukDetail($pemohon, StatusSurat::MenungguRt);
    $detailKedua = Livewire::actingAs($rt)
        ->test('pages::surat.detail', ['surat' => $suratKedua])
        ->call('mintaSetujui');

    $suratKedua->update(['status' => StatusSurat::MenungguRw]);

    $detailKedua->call('setujui')
        ->assertHasNoErrors();

    expect($suratKedua->fresh()->status)->toBe(StatusSurat::MenungguRw);
});

it('shows full NIK to an active village employee', function (): void {
    $pemohon = Penduduk::factory()->create([
        'nik' => '1234567890123456',
    ]);
    $surat = buatSuratUntukDetail($pemohon, StatusSurat::MenungguDesa);
    $pegawaiDesa = buatPegawaiDesaUntukDetail();

    Livewire::actingAs($pegawaiDesa)
        ->test('pages::surat.detail', ['surat' => $surat])
        ->assertSee('1234567890123456');
});

it('allows a petugas to view their own letter without process actions', function (): void {
    $pemohon = Penduduk::factory()->create();
    $surat = buatSuratUntukDetail($pemohon, StatusSurat::MenungguRt);
    KetuaRt::factory()
        ->for($pemohon->rt)
        ->for($pemohon)
        ->create([
            'mulai' => now()->subMonth()->toDateString(),
            'selesai' => null,
            'is_aktif' => true,
        ]);
    $petugas = User::factory()->penduduk()->for($pemohon, 'penduduk')->create();
    $petugas->syncRoles([
        RoleKode::Penduduk->label(),
        RoleKode::RukunTetangga->label(),
    ]);

    Livewire::actingAs($petugas)
        ->test('pages::surat.detail', ['surat' => $surat])
        ->assertDontSee('wire:click="mintaSetujui"', false)
        ->assertDontSee('wire:click="mintaTolak"', false)
        ->call('setujui')
        ->assertHasNoErrors();

    expect($surat->fresh()->status)->toBe(StatusSurat::MenungguRt);
});

it('shows the latest correction reason and lets the resident cancel with a reason', function (): void {
    $pemohon = Penduduk::factory()->create();
    $surat = buatSuratUntukDetail($pemohon, StatusSurat::PerluPerbaikan);
    SuratTracking::factory()->for($surat)->create([
        'status' => StatusSurat::PerluPerbaikan,
        'keterangan' => 'Ditolak RT',
        'catatan' => 'Mohon perbaiki alamat',
        'waktu' => now(),
    ]);
    $warga = User::factory()->penduduk()->for($pemohon, 'penduduk')->create();

    $detail = Livewire::actingAs($warga)
        ->test('pages::surat.detail', ['surat' => $surat])
        ->assertSee('Penduduk')
        ->assertSee('RT')
        ->assertSee('Alasan perlu perbaikan')
        ->assertSee('Mohon perbaiki alamat')
        ->assertSee('Perbaiki')
        ->assertSee('Batalkan')
        ->assertDontSee('wire:click="mintaSetujui"', false)
        ->call('mintaBatalkan')
        ->call('batalkan')
        ->assertHasErrors(['form.alasan' => 'required']);

    $detail->set('form.alasan', 'Pengajuan tidak diperlukan lagi')
        ->call('batalkan')
        ->assertHasNoErrors();

    expect($surat->fresh()->status)->toBe(StatusSurat::Dibatalkan);
    $this->assertDatabaseHas('surat_trackings', [
        'surat_id' => $surat->getKey(),
        'status' => StatusSurat::Dibatalkan->value,
        'catatan' => 'Pengajuan tidak diperlukan lagi',
    ]);
});

function buatSuratUntukDetail(Penduduk $pemohon, StatusSurat $status): Surat
{
    return Surat::factory()->untukPemohon($pemohon)->status($status)->create([
        'diajukan_at' => now(),
    ]);
}

function buatKetuaRtUntukDetail(Penduduk $penduduk): User
{
    $ketua = Penduduk::factory()->for($penduduk->rt)->create();
    KetuaRt::factory()
        ->for($penduduk->rt)
        ->for($ketua)
        ->create([
            'mulai' => now()->subMonth()->toDateString(),
            'selesai' => null,
            'is_aktif' => true,
        ]);

    return User::factory()
        ->rukunTetangga()
        ->for($ketua, 'penduduk')
        ->create();
}

function buatPegawaiDesaUntukDetail(): User
{
    $pegawaiPenduduk = Penduduk::factory()->create();
    $user = User::factory()->pihakDesa()->for($pegawaiPenduduk, 'penduduk')->create();
    $jabatan = PegawaiJabatan::factory()->create([
        'nama' => 'Pegawai Pengolah',
        'is_kepala_desa' => false,
        'menerima_surat' => true,
    ]);
    Pegawai::factory()
        ->for($pegawaiPenduduk, 'penduduk')
        ->for($jabatan, 'jabatan')
        ->create(['is_aktif' => true]);

    return $user;
}
