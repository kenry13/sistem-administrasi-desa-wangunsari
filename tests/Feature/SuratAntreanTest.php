<?php

use App\Enums\JenisSurat;
use App\Enums\RoleKode;
use App\Enums\StatusSurat;
use App\Models\KetuaRt;
use App\Models\KetuaRw;
use App\Models\Pegawai;
use App\Models\PegawaiJabatan;
use App\Models\Penduduk;
use App\Models\Rt;
use App\Models\Rw;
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

function buatKetuaRtAntrean(Rt $rt, ?Penduduk $penduduk = null): array
{
    $penduduk ??= Penduduk::factory()->for($rt)->create();
    KetuaRt::factory()->for($rt)->for($penduduk)->create([
        'mulai' => now('Asia/Jakarta')->toDateString(),
        'selesai' => null,
        'is_aktif' => true,
    ]);

    $user = User::factory()
        ->rukunTetangga()
        ->for($penduduk, 'penduduk')
        ->create();

    return ['user' => $user, 'penduduk' => $penduduk];
}

function buatSuratAntrean(Penduduk $pemohon, StatusSurat $status, array $atribut = []): Surat
{
    return Surat::factory()
        ->untukPemohon($pemohon)
        ->status($status)
        ->create([
            'diajukan_at' => now('Asia/Jakarta'),
            ...$atribut,
        ]);
}

it('shows only waiting letters in the active RT scope and hides the officer own letters', function (): void {
    $rw = Rw::factory()->create();
    $rtA = Rt::factory()->for($rw)->create();
    $rtB = Rt::factory()->for($rw)->create();
    $ketua = buatKetuaRtAntrean($rtA);
    $suratAntrean = buatSuratAntrean(
        Penduduk::factory()->for($rtA)->create(['nik' => '3273123456780001']),
        StatusSurat::MenungguRt,
        ['no_resi' => 'WS-ANTREANRT01'],
    );
    $suratLuarWilayah = buatSuratAntrean(
        Penduduk::factory()->for($rtB)->create(),
        StatusSurat::MenungguRt,
        ['no_resi' => 'WS-LUARWILAYAH1'],
    );
    $suratTahapLain = buatSuratAntrean(
        Penduduk::factory()->for($rtA)->create(),
        StatusSurat::MenungguRw,
        ['no_resi' => 'WS-TAHAPLAIN001'],
    );
    $suratUntukKetua = buatSuratAntrean(
        Penduduk::factory()->for($rtA)->create(),
        StatusSurat::MenungguRt,
        [
            'untuk_penduduk_id' => $ketua['penduduk']->getKey(),
            'untuk_nama' => $ketua['penduduk']->nama,
            'untuk_nik' => $ketua['penduduk']->nik,
            'no_resi' => 'WS-UNTUKKETUA001',
        ],
    );
    $suratMilikKetua = buatSuratAntrean(
        $ketua['penduduk'],
        StatusSurat::MenungguRt,
        ['no_resi' => 'WS-MILIKKETUA001'],
    );

    $component = Livewire::actingAs($ketua['user'])
        ->test('pages::surat.antrean')
        ->assertSee($suratAntrean->no_resi)
        ->assertDontSee($suratLuarWilayah->no_resi)
        ->assertDontSee($suratTahapLain->no_resi)
        ->assertDontSee($suratUntukKetua->no_resi)
        ->assertDontSee($suratMilikKetua->no_resi)
        ->assertSee('3273••••••••0001')
        ->assertDontSee('3273123456780001');

    expect($component->instance()->daftarAntrean->first()->relationLoaded('rt'))->toBeTrue();
});

it('hides the queue when the RT appointment has ended', function (): void {
    $rt = Rt::factory()->create();
    $ketua = buatKetuaRtAntrean($rt);
    KetuaRt::query()
        ->where('penduduk_id', $ketua['penduduk']->getKey())
        ->update(['selesai' => now('Asia/Jakarta')->subDay()->toDateString()]);
    $surat = buatSuratAntrean(
        Penduduk::factory()->for($rt)->create(),
        StatusSurat::MenungguRt,
    );

    Livewire::actingAs($ketua['user'])
        ->test('pages::surat.antrean')
        ->assertDontSee($surat->no_resi)
        ->assertSee('Tidak ada surat menunggu');
});

it('shows RW and Desa stage letters with access-controlled status filtering', function (): void {
    $rw = Rw::factory()->create();
    $rt = Rt::factory()->for($rw)->create();
    $rwLead = Penduduk::factory()->for($rt)->create();
    KetuaRw::factory()->for($rw)->for($rwLead)->create([
        'mulai' => now('Asia/Jakarta')->toDateString(),
        'selesai' => null,
        'is_aktif' => true,
    ]);
    $rwUser = User::factory()->rukunWarga()->for($rwLead, 'penduduk')->create();
    $suratRw = buatSuratAntrean(
        Penduduk::factory()->for($rt)->create(),
        StatusSurat::MenungguRw,
        ['no_resi' => 'WS-RW-ANTREAN001'],
    );

    Livewire::actingAs($rwUser)
        ->test('pages::surat.antrean')
        ->assertSee($suratRw->no_resi);

    $desaPenduduk = Penduduk::factory()->create();
    $desaUser = User::factory()->pihakDesa()->for($desaPenduduk, 'penduduk')->create();
    $jabatan = PegawaiJabatan::factory()->create([
        'nama' => 'Petugas Uji',
        'is_kepala_desa' => false,
        'menerima_surat' => true,
    ]);
    Pegawai::factory()
        ->for($desaPenduduk, 'penduduk')
        ->for($jabatan, 'jabatan')
        ->create(['is_aktif' => true]);
    $suratMenungguDesa = buatSuratAntrean(
        Penduduk::factory()->for($rt)->create(),
        StatusSurat::MenungguDesa,
        ['no_resi' => 'WS-DESA-MENUNGGU1'],
    );
    $suratDiprosesDesa = buatSuratAntrean(
        Penduduk::factory()->for($rt)->create(),
        StatusSurat::DiprosesDesa,
        ['no_resi' => 'WS-DESA-DIPROSES1'],
    );

    Livewire::actingAs($desaUser)
        ->test('pages::surat.antrean')
        ->assertSee($suratMenungguDesa->no_resi)
        ->assertSee($suratDiprosesDesa->no_resi)
        ->set('status', StatusSurat::DiprosesDesa->value)
        ->call('terapkanFilter')
        ->assertDontSee($suratMenungguDesa->no_resi)
        ->assertSee($suratDiprosesDesa->no_resi);
});

it('combines RT and RW waiting stages for an account with both roles', function (): void {
    $rw = Rw::factory()->create();
    $rtA = Rt::factory()->for($rw)->create();
    $rtB = Rt::factory()->for($rw)->create();
    $pemimpin = Penduduk::factory()->for($rtA)->create();
    KetuaRt::factory()->for($rtA)->for($pemimpin)->create([
        'mulai' => now()->subMonth()->toDateString(),
        'selesai' => null,
        'is_aktif' => true,
    ]);
    KetuaRw::factory()->for($rw)->for($pemimpin)->create([
        'mulai' => now()->subMonth()->toDateString(),
        'selesai' => null,
        'is_aktif' => true,
    ]);
    $user = User::factory()->for($pemimpin, 'penduduk')->create();
    $user->syncRoles([
        RoleKode::RukunTetangga->label(),
        RoleKode::RukunWarga->label(),
    ]);
    $suratRt = buatSuratAntrean(
        Penduduk::factory()->for($rtA)->create(),
        StatusSurat::MenungguRt,
        ['no_resi' => 'WS-MULTIROLE-RT1'],
    );
    $suratRw = buatSuratAntrean(
        Penduduk::factory()->for($rtB)->create(),
        StatusSurat::MenungguRw,
        ['no_resi' => 'WS-MULTIROLE-RW1'],
    );

    Livewire::actingAs($user)
        ->test('pages::surat.antrean')
        ->assertSee($suratRt->no_resi)
        ->assertSee($suratRw->no_resi)
        ->assertSee('RT')
        ->assertSee('RW');
});

it('applies queue search, letter type, and submitted date filters together', function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-12-10 10:00:00', 'Asia/Jakarta'));
    $rt = Rt::factory()->create();
    $ketua = buatKetuaRtAntrean($rt);
    $matchingSurat = buatSuratAntrean(
        Penduduk::factory()->for($rt)->create(),
        StatusSurat::MenungguRt,
        [
            'no_resi' => 'WS-FILTERMATCH01',
            'jenis' => JenisSurat::Keterangan,
            'diajukan_at' => CarbonImmutable::parse('2026-12-09 08:00:00', 'Asia/Jakarta'),
        ],
    );
    $suratDiLuarTanggal = buatSuratAntrean(
        Penduduk::factory()->for($rt)->create(),
        StatusSurat::MenungguRt,
        [
            'no_resi' => 'WS-FILTEROUTDATE',
            'jenis' => JenisSurat::Keterangan,
            'diajukan_at' => CarbonImmutable::parse('2026-12-08 08:00:00', 'Asia/Jakarta'),
        ],
    );
    $suratJenisLain = buatSuratAntrean(
        Penduduk::factory()->for($rt)->create(),
        StatusSurat::MenungguRt,
        [
            'no_resi' => 'WS-FILTEROUTTYPE',
            'jenis' => JenisSurat::Domisili,
            'diajukan_at' => CarbonImmutable::parse('2026-12-09 08:00:00', 'Asia/Jakarta'),
        ],
    );

    Livewire::actingAs($ketua['user'])
        ->test('pages::surat.antrean')
        ->set('pencarian', 'WS-FILTER')
        ->set('jenis', JenisSurat::Keterangan->value)
        ->set('dari', '2026-12-09')
        ->set('sampai', '2026-12-10')
        ->call('terapkanFilter')
        ->assertSee($matchingSurat->no_resi)
        ->assertDontSee($suratDiLuarTanggal->no_resi)
        ->assertDontSee($suratJenisLain->no_resi);
});

it('orders the oldest stage first and marks only items past two weekdays late', function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-12-10 10:00:00', 'Asia/Jakarta'));
    config(['surat.sla_hari_kerja' => 2]);

    $rt = Rt::factory()->create();
    $ketua = buatKetuaRtAntrean($rt);
    $oldPemohon = Penduduk::factory()->for($rt)->create();
    $recentPemohon = Penduduk::factory()->for($rt)->create();
    $oldSurat = buatSuratAntrean($oldPemohon, StatusSurat::MenungguRt, [
        'no_resi' => 'WS-LEBIHDUAHARI1',
        'diajukan_at' => CarbonImmutable::parse('2026-12-09 08:00:00', 'Asia/Jakarta'),
    ]);
    $recentSurat = buatSuratAntrean($recentPemohon, StatusSurat::MenungguRt, [
        'no_resi' => 'WS-DUAHARI00001',
        'diajukan_at' => CarbonImmutable::parse('2026-12-07 08:00:00', 'Asia/Jakarta'),
    ]);
    SuratTracking::factory()->for($oldSurat)->create([
        'status' => StatusSurat::MenungguRt,
        'waktu' => CarbonImmutable::parse('2026-12-07 08:00:00', 'Asia/Jakarta'),
    ]);
    SuratTracking::factory()->for($recentSurat)->create([
        'status' => StatusSurat::MenungguRt,
        'waktu' => CarbonImmutable::parse('2026-12-08 08:00:00', 'Asia/Jakarta'),
    ]);

    Livewire::actingAs($ketua['user'])
        ->test('pages::surat.antrean')
        ->assertSeeInOrder([$oldSurat->no_resi, $recentSurat->no_resi])
        ->assertSee('3 hari kerja')
        ->assertSee('2 hari kerja')
        ->assertSee('TERLAMBAT');
});
