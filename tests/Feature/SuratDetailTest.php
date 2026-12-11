<?php

use App\Enums\RoleKode;
use App\Enums\StatusSurat;
use App\Models\KetuaRt;
use App\Models\KetuaRw;
use App\Models\Pegawai;
use App\Models\PegawaiJabatan;
use App\Models\Penduduk;
use App\Models\Surat\Surat;
use App\Models\Surat\SuratTracking;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\DemoSeeder;
use Database\Seeders\JabatanSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\SettingSeeder;
use Database\Seeders\WilayahSeeder;
use Illuminate\Support\Facades\Artisan;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-12-10 09:30:00', 'Asia/Jakarta'));
    app(RolePermissionSeeder::class)->run();
});

it('denies administrator and users outside the responsible region from viewing a detail', function (): void {
    $surat = buatSuratUntukDetail(Penduduk::factory()->create(), StatusSurat::MenungguRt);
    $administrator = User::factory()->administrator()->create();
    $rtLuarWilayah = buatKetuaRtUntukDetail(Penduduk::factory()->create());
    $ketuaBerakhir = buatKetuaRtUntukDetail(Penduduk::factory()->for($surat->rt)->create());
    KetuaRt::query()
        ->where('penduduk_id', $ketuaBerakhir->penduduk_id)
        ->update(['selesai' => now('Asia/Jakarta')->subDay()->toDateString()]);

    $this->actingAs($administrator)
        ->get(route('surat.show', $surat))
        ->assertForbidden();

    $this->actingAs($rtLuarWilayah)
        ->get(route('surat.show', $surat))
        ->assertForbidden();

    $this->actingAs($ketuaBerakhir)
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

    $suratKedua->forceFill(['status' => StatusSurat::MenungguRw])->save();

    $detailKedua->call('setujui')
        ->assertHasNoErrors()
        ->assertDispatched('toast-show', fn (string $event, array $params): bool => str_contains(
            $params['slots']['text'],
            'Anda tidak lagi berwenang',
        ) || str_contains($params['slots']['text'], 'Status surat telah berubah'));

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

it('returns the demo RT to the queue after approval without a forbidden rerender', function (): void {
    $petugas = siapkanAkunDemoSurat()['rt'];
    $rtId = KetuaRt::query()->where('penduduk_id', $petugas->penduduk_id)->value('rt_id');
    $surat = Surat::query()
        ->where('rt_id', $rtId)
        ->where('status', StatusSurat::MenungguRt)
        ->where('pemohon_id', '!=', $petugas->penduduk_id)
        ->where(function ($query) use ($petugas): void {
            $query->whereNull('untuk_penduduk_id')
                ->orWhere('untuk_penduduk_id', '!=', $petugas->penduduk_id);
        })
        ->firstOrFail();
    $surat->forceFill([
        'pemohon_nik' => '1234567890123456',
        'untuk_nik' => '1234567890123456',
    ])->save();
    tambahkanLampiranDemoSurat($surat);

    Livewire::actingAs($petugas)
        ->test('pages::surat.detail', ['surat' => $surat])
        ->call('mintaSetujui')
        ->call('setujui')
        ->assertRedirectToRoute('surat.antrean')
        ->assertDispatched('toast-show', fn (string $event, array $params): bool => str_contains(
            $params['slots']['text'],
            $surat->no_resi,
        ) && str_contains($params['slots']['text'], 'antrean RW'));

    expect($surat->fresh()->status)->toBe(StatusSurat::MenungguRw);

    Livewire::actingAs($petugas)
        ->test('pages::surat.antrean')
        ->assertDontSee($surat->no_resi);

    Livewire::actingAs($petugas)
        ->test('pages::surat.detail', ['surat' => $surat])
        ->assertSee('1234••••••••3456')
        ->assertDontSee('1234567890123456')
        ->assertSee('Lampiran hanya dapat dilihat pada tahap pemeriksaan Anda')
        ->assertDontSee('ktp-demo-rahasia.png')
        ->assertDontSee('Lihat')
        ->assertDontSee('wire:click="mintaSetujui"', false)
        ->assertDontSee('wire:click="mintaTolak"', false);
});

it('returns the demo RW to the queue after approval without a forbidden rerender', function (): void {
    $petugas = siapkanAkunDemoSurat()['rw'];
    $rwId = KetuaRw::query()->where('penduduk_id', $petugas->penduduk_id)->value('rw_id');
    $surat = Surat::query()
        ->where('rw_id', $rwId)
        ->where('status', StatusSurat::MenungguRw)
        ->where('pemohon_id', '!=', $petugas->penduduk_id)
        ->where(function ($query) use ($petugas): void {
            $query->whereNull('untuk_penduduk_id')
                ->orWhere('untuk_penduduk_id', '!=', $petugas->penduduk_id);
        })
        ->firstOrFail();
    $surat->forceFill([
        'pemohon_nik' => '1234567890123456',
        'untuk_nik' => '1234567890123456',
    ])->save();
    tambahkanLampiranDemoSurat($surat);

    Livewire::actingAs($petugas)
        ->test('pages::surat.detail', ['surat' => $surat])
        ->call('mintaSetujui')
        ->call('setujui')
        ->assertRedirectToRoute('surat.antrean')
        ->assertDispatched('toast-show', fn (string $event, array $params): bool => str_contains(
            $params['slots']['text'],
            $surat->no_resi,
        ) && str_contains($params['slots']['text'], 'antrean Desa'));

    expect($surat->fresh()->status)->toBe(StatusSurat::MenungguDesa);

    Livewire::actingAs($petugas)
        ->test('pages::surat.antrean')
        ->assertDontSee($surat->no_resi);

    Livewire::actingAs($petugas)
        ->test('pages::surat.detail', ['surat' => $surat])
        ->assertSee('1234••••••••3456')
        ->assertDontSee('1234567890123456')
        ->assertSee('Lampiran hanya dapat dilihat pada tahap pemeriksaan Anda')
        ->assertDontSee('ktp-demo-rahasia.png')
        ->assertDontSee('Lihat')
        ->assertDontSee('wire:click="mintaSetujui"', false)
        ->assertDontSee('wire:click="mintaTolak"', false);
});

it('hides the number action after the demo village employee issues a number', function (): void {
    $petugas = siapkanAkunDemoSurat()['desa'];
    $surat = Surat::query()
        ->where('status', StatusSurat::DiprosesDesa)
        ->whereNull('no_surat')
        ->where('pemohon_id', '!=', $petugas->penduduk_id)
        ->firstOrFail();

    Livewire::actingAs($petugas)
        ->test('pages::surat.detail', ['surat' => $surat])
        ->assertSee('Beri nomor')
        ->call('beriNomor')
        ->assertHasNoErrors()
        ->assertNoRedirect()
        ->assertDontSee('Beri nomor')
        ->assertSee($surat->fresh()->no_surat);

    expect($surat->fresh()->no_surat)->not->toBeNull();
});

it('keeps village receive and forward actions on detail while refreshing their data', function (): void {
    $petugas = siapkanAkunDemoSurat()['desa'];
    $suratMenunggu = Surat::query()
        ->where('status', StatusSurat::MenungguDesa)
        ->where('pemohon_id', '!=', $petugas->penduduk_id)
        ->firstOrFail();

    Livewire::actingAs($petugas)
        ->test('pages::surat.detail', ['surat' => $suratMenunggu])
        ->call('terima')
        ->assertHasNoErrors()
        ->assertNoRedirect()
        ->assertSee('Diproses Desa');

    expect($suratMenunggu->fresh()->status)->toBe(StatusSurat::DiprosesDesa);

    $suratDiproses = Surat::query()
        ->where('status', StatusSurat::DiprosesDesa)
        ->where('pemohon_id', '!=', $petugas->penduduk_id)
        ->firstOrFail();
    $pegawaiTujuan = Pegawai::query()
        ->where('is_aktif', true)
        ->where('penduduk_id', '!=', $petugas->penduduk_id)
        ->whereHas('jabatan', fn ($query) => $query->where('menerima_surat', true))
        ->firstOrFail();

    Livewire::actingAs($petugas)
        ->test('pages::surat.detail', ['surat' => $suratDiproses])
        ->call('mintaTeruskan')
        ->set('form.pegawaiTujuanId', $pegawaiTujuan->getKey())
        ->call('teruskan')
        ->assertHasNoErrors()
        ->assertNoRedirect()
        ->assertSee('Diteruskan kepada '.$pegawaiTujuan->penduduk->nama);

    expect($suratDiproses->fresh()->status)->toBe(StatusSurat::DiprosesDesa);
    $this->assertDatabaseHas('surat_trackings', [
        'surat_id' => $suratDiproses->getKey(),
        'ke_pegawai_id' => $pegawaiTujuan->getKey(),
    ]);
});

it('returns RT, RW, and village officers to the queue after rejection with the destination in the toast', function (
    string $peran,
    StatusSurat $status,
): void {
    $petugas = siapkanAkunDemoSurat()[$peran];
    $query = Surat::query()
        ->where('status', $status)
        ->where('pemohon_id', '!=', $petugas->penduduk_id)
        ->where(function ($query) use ($petugas): void {
            $query->whereNull('untuk_penduduk_id')
                ->orWhere('untuk_penduduk_id', '!=', $petugas->penduduk_id);
        });

    if ($peran === 'rt') {
        $query->where(
            'rt_id',
            KetuaRt::query()->where('penduduk_id', $petugas->penduduk_id)->value('rt_id'),
        );
    } elseif ($peran === 'rw') {
        $query->where(
            'rw_id',
            KetuaRw::query()->where('penduduk_id', $petugas->penduduk_id)->value('rw_id'),
        );
    }

    $surat = $query->firstOrFail();

    Livewire::actingAs($petugas)
        ->test('pages::surat.detail', ['surat' => $surat])
        ->call('mintaTolak')
        ->set('form.alasan', 'Dokumen perlu diperbaiki')
        ->call('tolak')
        ->assertRedirectToRoute('surat.antrean')
        ->assertDispatched('toast-show', fn (string $event, array $params): bool => str_contains(
            $params['slots']['text'],
            $surat->no_resi,
        ) && str_contains($params['slots']['text'], 'warga untuk perbaikan'));

    expect($surat->fresh()->status)->toBe(StatusSurat::PerluPerbaikan);
})->with([
    'RT' => ['rt', StatusSurat::MenungguRt],
    'RW' => ['rw', StatusSurat::MenungguRw],
    'Desa' => ['desa', StatusSurat::DiprosesDesa],
]);

it('lets current demo RT and RW leaders read every status in their active wilayah', function (): void {
    $akunDemo = siapkanAkunDemoSurat();

    foreach (['rt', 'rw'] as $peran) {
        $petugas = $akunDemo[$peran];
        $rt = $petugas->penduduk->rt;
        $rtSurat = $peran === 'rt' ? $rt : $rt->newQuery()->where('rw_id', $rt->rw_id)->firstOrFail();

        foreach (StatusSurat::cases() as $status) {
            $pemohon = Penduduk::factory()->for($rtSurat)->create();
            $surat = buatSuratUntukDetail($pemohon, $status);
            $detail = Livewire::actingAs($petugas)
                ->test('pages::surat.detail', ['surat' => $surat])
                ->assertSee($surat->no_resi);

            if ($status !== ($peran === 'rt' ? StatusSurat::MenungguRt : StatusSurat::MenungguRw)) {
                $detail
                    ->assertDontSee('wire:click="mintaSetujui"', false)
                    ->assertDontSee('wire:click="mintaTolak"', false)
                    ->assertSee('Lampiran hanya dapat dilihat pada tahap pemeriksaan Anda');
            }
        }
    }
});

it('keeps the completion banner resident-facing only for the letter owner', function (): void {
    $petugas = siapkanAkunDemoSurat()['desa'];
    $pemohon = Penduduk::factory()->for($petugas->penduduk->rt)->create();
    $surat = buatSuratUntukDetail($pemohon, StatusSurat::Selesai);
    $warga = User::factory()->penduduk()->for($pemohon, 'penduduk')->create();

    Livewire::actingAs($petugas)
        ->test('pages::surat.detail', ['surat' => $surat])
        ->assertSee('Surat telah selesai; menunggu penyerahan')
        ->assertDontSee('Surat siap diambil di kantor desa');

    Livewire::actingAs($warga)
        ->test('pages::surat.detail', ['surat' => $surat])
        ->assertSee('Surat siap diambil di kantor desa')
        ->assertDontSee('Surat telah selesai; menunggu penyerahan');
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

function tambahkanLampiranDemoSurat(Surat $surat): void
{
    $surat->lampirans()->create([
        'jenis' => 'ktp',
        'disk' => 'private',
        'path' => "surat/{$surat->getKey()}/ktp-demo.png",
        'nama_asli' => 'ktp-demo-rahasia.png',
        'mime' => 'image/png',
        'ukuran' => 10,
        'hash' => hash('sha256', 'lampiran demo'),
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

/**
 * @return array{rt: User, rw: User, desa: User}
 */
function siapkanAkunDemoSurat(): array
{
    app()->detectEnvironment(fn (): string => 'local');
    app(WilayahSeeder::class)->run();
    app(JabatanSeeder::class)->run();
    app(SettingSeeder::class)->run();

    Artisan::call('db:seed', [
        '--class' => DemoSeeder::class,
        '--no-interaction' => true,
    ]);

    return [
        'rt' => User::query()->where('email', 'demo-rukun-tetangga@example.test')->firstOrFail(),
        'rw' => User::query()->where('email', 'demo-rukun-warga@example.test')->firstOrFail(),
        'desa' => User::query()->where('email', 'demo-pihak-desa@example.test')->firstOrFail(),
    ];
}
