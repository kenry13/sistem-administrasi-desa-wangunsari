<?php

use App\Enums\JenisSurat;
use App\Enums\RoleKode;
use App\Enums\StatusSurat;
use App\Models\Pegawai;
use App\Models\PegawaiJabatan;
use App\Models\Penduduk;
use App\Models\Surat\Surat;
use App\Models\User;
use App\Queries\Surat\DaftarArsipSuratQuery;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

beforeEach(function (): void {
    app(RolePermissionSeeder::class)->run();
});

it('allows active village employees and administrators with archive permission to open the archive', function (): void {
    $petugas = buatPegawaiAktifUntukArsip();

    $this->actingAs($petugas)
        ->get(route('surat.arsip'))
        ->assertOk()
        ->assertSee('Arsip Surat');

    $administrator = User::factory()->administrator()->create();

    $this->actingAs($administrator)
        ->get(route('surat.arsip'))
        ->assertOk()
        ->assertSee('Arsip Surat');

    $this->get(route('dashboard'))
        ->assertOk()
        ->assertSee('data-menu-route="surat.arsip"', false)
        ->assertSee('Layanan Surat');

    foreach ([
        User::factory()->penduduk()->create(),
        User::factory()->rukunTetangga()->create(),
        User::factory()->rukunWarga()->create(),
    ] as $user) {
        $this->actingAs($user)
            ->get(route('surat.arsip'))
            ->assertForbidden();
    }

    $tanpaPegawai = User::factory()->pihakDesa()->create();

    $this->actingAs($tanpaPegawai)
        ->get(route('surat.arsip'))
        ->assertForbidden();

    $tidakAktif = buatPegawaiAktifUntukArsip();
    $tidakAktif->forceFill(['is_active' => false])->save();

    $this->actingAs($tidakAktif)
        ->get(route('surat.arsip'))
        ->assertForbidden();
});

it('filters completed letters by type status date range and search without displaying NIK', function (): void {
    $petugas = buatPegawaiAktifUntukArsip();
    $included = Surat::factory()->keterangan()->selesai()->create([
        'no_surat' => '501/SKT/III/2026',
        'no_resi' => 'WS-ARSIP-CARI-0001',
        'pemohon_nama' => 'Pemohon Arsip Dicari',
        'pemohon_nik' => '3201010101010011',
        'selesai_at' => '2026-03-15 09:00:00',
    ]);
    $wrongStatus = Surat::factory()->keterangan()->diprosesDesa()->create([
        'no_surat' => '502/SKT/III/2026',
        'no_resi' => 'WS-ARSIP-STATUS-0002',
        'pemohon_nama' => 'Pemohon Arsip Dicari',
        'selesai_at' => '2026-03-15 09:00:00',
    ]);
    $wrongType = Surat::factory()->domisili()->selesai()->create([
        'no_surat' => '503/DOM/III/2026',
        'no_resi' => 'WS-ARSIP-JENIS-0003',
        'pemohon_nama' => 'Pemohon Arsip Dicari',
        'selesai_at' => '2026-03-15 09:00:00',
    ]);
    $outsideDate = Surat::factory()->keterangan()->selesai()->create([
        'no_surat' => '504/SKT/II/2026',
        'no_resi' => 'WS-ARSIP-TANGGAL-0004',
        'pemohon_nama' => 'Pemohon Arsip Dicari',
        'selesai_at' => '2026-02-28 09:00:00',
    ]);
    $differentSearch = Surat::factory()->keterangan()->selesai()->create([
        'no_surat' => '505/SKT/III/2026',
        'no_resi' => 'WS-ARSIP-NAMA-0005',
        'pemohon_nama' => 'Pemohon Lain',
        'selesai_at' => '2026-03-15 09:00:00',
    ]);

    Livewire::actingAs($petugas)
        ->test('pages::surat.arsip')
        ->set('pencarian', 'Pemohon Arsip Dicari')
        ->set('jenis', JenisSurat::Keterangan->value)
        ->set('status', StatusSurat::Selesai->value)
        ->set('dari', '2026-03-01')
        ->set('sampai', '2026-03-31')
        ->call('terapkanFilter')
        ->assertHasNoErrors()
        ->assertSee($included->no_resi)
        ->assertDontSee($wrongStatus->no_resi)
        ->assertDontSee($wrongType->no_resi)
        ->assertDontSee($outsideDate->no_resi)
        ->assertDontSee($differentSearch->no_resi)
        ->assertDontSee('3201010101010011');
});

it('searches archive numbers and applicant names', function (): void {
    $petugas = buatPegawaiAktifUntukArsip();
    $suratNomor = Surat::factory()->selesai()->create([
        'no_surat' => '601/SKT/III/2026',
        'no_resi' => 'WS-ARSIP-SEARCH-0001',
        'pemohon_nama' => 'Pemohon Satu',
    ]);
    $suratResi = Surat::factory()->selesai()->create([
        'no_surat' => '602/SKT/III/2026',
        'no_resi' => 'WS-ARSIP-SEARCH-0002',
        'pemohon_nama' => 'Pemohon Dua',
    ]);
    $suratNama = Surat::factory()->selesai()->create([
        'no_surat' => '603/SKT/III/2026',
        'no_resi' => 'WS-ARSIP-SEARCH-0003',
        'pemohon_nama' => 'Pemohon Tiga Unik',
    ]);

    $query = app(DaftarArsipSuratQuery::class);

    foreach ([
        '601/SKT/III/2026' => $suratNomor,
        'WS-ARSIP-SEARCH-0002' => $suratResi,
        'Pemohon Tiga Unik' => $suratNama,
    ] as $term => $suratYangDiharapkan) {
        $hasil = $query->handle($petugas, ['pencarian' => $term]);

        expect($hasil->getCollection()->modelKeys())->toBe([$suratYangDiharapkan->getKey()]);
    }
});

it('runs the archive query in a constant number of queries and excludes NIK columns', function (): void {
    $petugas = buatPegawaiAktifUntukArsip();
    Surat::factory()->selesai()->count(15)->create();
    $jumlahQuery = 0;
    DB::listen(function () use (&$jumlahQuery): void {
        $jumlahQuery++;
    });

    $hasil = app(DaftarArsipSuratQuery::class)->handle($petugas, []);
    $atribut = $hasil->getCollection()->firstOrFail()->getAttributes();

    expect($jumlahQuery)->toBeLessThanOrEqual(2)
        ->and($atribut)->not->toHaveKey('pemohon_nik')
        ->and($atribut)->not->toHaveKey('untuk_nik');
});

it('shows only permitted archive actions and a friendly empty state', function (): void {
    $petugas = buatPegawaiAktifUntukArsip();
    $suratMilikPetugas = Surat::factory()->selesai()->create([
        'pemohon_id' => $petugas->penduduk_id,
        'pemohon_nama' => 'Petugas Arsip',
        'no_surat' => '701/SKT/III/2026',
    ]);
    $surat = Surat::factory()->selesai()->create([
        'no_surat' => '702/SKT/III/2026',
        'pemohon_nama' => 'Pemohon Arsip',
    ]);

    Livewire::actingAs($petugas)
        ->test('pages::surat.arsip')
        ->assertSee($surat->no_surat)
        ->assertSee(route('surat.pdf', ['surat' => $surat->getKey(), 'unduh' => 1]), false)
        ->assertDontSee(route('surat.pdf', ['surat' => $suratMilikPetugas->getKey(), 'unduh' => 1]), false);

    $surat->delete();
    $suratMilikPetugas->delete();

    Livewire::actingAs($petugas)
        ->test('pages::surat.arsip')
        ->assertSee('Belum ada surat di arsip');
});

it('allows an Administrator to download their own letter even with an active village assignment', function (): void {
    $pemohon = Penduduk::factory()->create();
    $administrator = User::factory()
        ->administrator()
        ->for($pemohon, 'penduduk')
        ->create();
    $suratMilikAdministrator = Surat::factory()
        ->untukPemohon($pemohon)
        ->selesai()
        ->create(['no_surat' => '801/SKT/III/2026']);

    Livewire::actingAs($administrator)
        ->test('pages::surat.arsip')
        ->assertSee(route('surat.pdf', ['surat' => $suratMilikAdministrator->getKey(), 'unduh' => 1]), false);

    $pegawaiDesa = buatPegawaiAktifUntukArsip();
    $pegawaiDesa->assignRole(RoleKode::Administrator->label());
    $suratMilikPegawai = Surat::factory()
        ->untukPemohon($pegawaiDesa->penduduk)
        ->selesai()
        ->create(['no_surat' => '802/SKT/III/2026']);

    Livewire::actingAs($pegawaiDesa)
        ->test('pages::surat.arsip')
        ->assertSee(route('surat.pdf', ['surat' => $suratMilikPegawai->getKey(), 'unduh' => 1]), false);

    $this->actingAs($pegawaiDesa)
        ->get(route('surat.pdf', ['surat' => $suratMilikPegawai, 'unduh' => 1]))
        ->assertOk();
});

function buatPegawaiAktifUntukArsip(): User
{
    $penduduk = Penduduk::factory()->create();
    $petugas = User::factory()->pihakDesa()->for($penduduk, 'penduduk')->create();
    $jabatan = PegawaiJabatan::factory()->create([
        'nama' => 'Petugas Desa Arsip',
        'is_kepala_desa' => false,
        'menerima_surat' => true,
    ]);

    Pegawai::factory()
        ->for($penduduk, 'penduduk')
        ->for($jabatan, 'jabatan')
        ->create(['is_aktif' => true]);

    return $petugas;
}
