<?php

use App\Enums\PeranPihak;
use App\Enums\RoleKode;
use App\Enums\StatusSurat;
use App\Models\Pegawai;
use App\Models\PegawaiJabatan;
use App\Models\Penduduk;
use App\Models\Setting;
use App\Models\Surat\JenisSuratKeterangan;
use App\Models\Surat\Surat;
use App\Models\Surat\SuratPihak;
use App\Models\User;
use App\Services\Pengaturan\PengaturanDesa;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\Storage;
use Spatie\Activitylog\Models\Activity;

beforeEach(function (): void {
    app(RolePermissionSeeder::class)->run();
});

it('downloads PDFs for completed and handed-over letters', function (StatusSurat $status): void {
    $petugas = buatPegawaiAktifUntukPdf();
    $surat = Surat::factory()->status($status)->create([
        'no_surat' => '123/SKT/XII/2026',
        'tanggal_surat' => '2026-12-10',
        'selesai_at' => '2026-12-10 09:00:00',
        'pemohon_nama' => 'Pemohon Snapshot',
        'pemohon_nik' => '3201010101010007',
    ]);

    $response = $this->actingAs($petugas)
        ->get(route('surat.pdf', ['surat' => $surat, 'unduh' => 1]));

    $response->assertOk()
        ->assertHeader('Content-Type', 'application/pdf')
        ->assertHeader('X-Content-Type-Options', 'nosniff');

    expect($response->headers->get('Content-Disposition'))
        ->toContain('attachment; filename="surat-'.strtolower($surat->no_resi).'.pdf"')
        ->and(substr($response->getContent(), 0, 4))
        ->toBe('%PDF');

    $activity = Activity::query()->where('description', 'PDF surat diunduh')->firstOrFail();

    expect($activity->causer_id)->toBe($petugas->getKey())
        ->and($activity->subject_id)->toBe($surat->getKey())
        ->and($activity->properties->toArray())->toEqualCanonicalizing([
            'surat_id' => $surat->getKey(),
            'no_resi' => $surat->no_resi,
        ])
        ->and($activity->properties->toJson())
        ->not->toContain('3201010101010007');
})->with([
    'selesai' => StatusSurat::Selesai,
    'diserahkan' => StatusSurat::Diserahkan,
]);

it('previews a PDF inline without recording a download', function (): void {
    $petugas = buatPegawaiAktifUntukPdf();
    $surat = Surat::factory()->selesai()->create([
        'no_surat' => '124/SKT/XII/2026',
    ]);

    $response = $this->actingAs($petugas)->get(route('surat.pdf', $surat));

    $response->assertOk()
        ->assertHeader('Content-Type', 'application/pdf');

    expect($response->headers->get('Content-Disposition'))->toContain('inline; filename=');
    $this->assertDatabaseMissing('activity_log', ['description' => 'PDF surat diunduh']);
});

it('embeds the public village logo when rendering a PDF', function (): void {
    $petugas = buatPegawaiAktifUntukPdf();
    $surat = Surat::factory()->selesai()->create([
        'no_surat' => '124/SKT/XII/2026',
    ]);

    Storage::fake('public');
    Storage::disk('public')->put(
        'desa/logo.png',
        base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAIAAACQd1PeAAAADUlEQVR4nGP4z8AAAAMBAQDJ/pLvAAAAAElFTkSuQmCC', true),
    );
    Setting::query()->updateOrCreate(
        ['key' => 'desa.logo'],
        ['value' => 'desa/logo.png', 'group' => 'desa'],
    );
    app(PengaturanDesa::class)->forgetCache();

    $this->actingAs($petugas)
        ->get(route('surat.pdf', $surat))
        ->assertOk()
        ->assertHeader('Content-Type', 'application/pdf');
});

it('allows administrators to download and preview PDFs without employee or owner restrictions', function (): void {
    $pemohon = Penduduk::factory()->create([
        'nik' => '3201010101010013',
    ]);
    $administrator = User::factory()
        ->administrator()
        ->for($pemohon, 'penduduk')
        ->create();
    $surat = Surat::factory()->untukPemohon($pemohon)->selesai()->create([
        'untuk_penduduk_id' => $pemohon->getKey(),
        'untuk_nama' => $pemohon->nama,
        'untuk_nik' => $pemohon->nik,
        'no_surat' => '125/SKT/XII/2026',
    ]);

    $response = $this->actingAs($administrator)
        ->get(route('surat.pdf', ['surat' => $surat, 'unduh' => 1]));

    $response->assertOk()
        ->assertHeader('Content-Type', 'application/pdf');

    expect(substr($response->getContent(), 0, 4))->toBe('%PDF')
        ->and($response->headers->get('Content-Disposition'))
        ->toContain('attachment; filename=');

    $activity = Activity::query()->where('description', 'PDF surat diunduh')->firstOrFail();

    expect($activity->properties->toJson())->not->toContain('3201010101010013');

    $this->get(route('surat.pdf', $surat))
        ->assertOk()
        ->assertHeader('Content-Type', 'application/pdf');

    expect(Activity::query()->where('description', 'PDF surat diunduh')->count())->toBe(1);
});

it('forbids residents and RT or RW from downloading PDFs', function (): void {
    $surat = Surat::factory()->selesai()->create([
        'no_surat' => '125/SKT/XII/2026',
    ]);
    $pemilik = User::factory()
        ->penduduk()
        ->for($surat->pemohon, 'penduduk')
        ->create();
    $rt = User::factory()->rukunTetangga()->create();
    $rw = User::factory()->rukunWarga()->create();

    foreach ([$pemilik, $rt, $rw] as $user) {
        $this->actingAs($user)
            ->get(route('surat.pdf', ['surat' => $surat, 'unduh' => 1]))
            ->assertForbidden();
    }
});

it('forbids village staff from downloading their own or addressed letters', function (): void {
    $pemohon = Penduduk::factory()->create();
    $pemohonPetugas = buatPegawaiAktifUntukPdf($pemohon);
    $suratPemohon = Surat::factory()
        ->untukPemohon($pemohon)
        ->selesai()
        ->create(['no_surat' => '126/SKT/XII/2026']);

    $tujuan = Penduduk::factory()->create();
    $petugasTujuan = buatPegawaiAktifUntukPdf($tujuan);
    $suratTujuan = Surat::factory()->selesai()->create([
        'untuk_penduduk_id' => $tujuan->getKey(),
        'untuk_nama' => $tujuan->nama,
        'untuk_nik' => $tujuan->nik,
        'no_surat' => '127/SKT/XII/2026',
    ]);

    $this->actingAs($pemohonPetugas)
        ->get(route('surat.pdf', ['surat' => $suratPemohon, 'unduh' => 1]))
        ->assertForbidden();

    $this->actingAs($petugasTujuan)
        ->get(route('surat.pdf', ['surat' => $suratTujuan, 'unduh' => 1]))
        ->assertForbidden();
});

it('allows an Administrator with an active village assignment to download own and addressed letters', function (): void {
    $pemohon = Penduduk::factory()->create();
    $pegawaiDesa = buatPegawaiAktifUntukPdf($pemohon);
    $pegawaiDesa->assignRole(RoleKode::Administrator->label());
    $suratPemohon = Surat::factory()
        ->untukPemohon($pemohon)
        ->selesai()
        ->create(['no_surat' => '127/SKT/XII/2026']);

    $suratTujuan = Surat::factory()->selesai()->create([
        'untuk_penduduk_id' => $pemohon->getKey(),
        'untuk_nama' => $pemohon->nama,
        'untuk_nik' => $pemohon->nik,
        'no_surat' => '128/SKT/XII/2026',
    ]);

    $this->actingAs($pegawaiDesa)
        ->get(route('surat.pdf', ['surat' => $suratPemohon, 'unduh' => 1]))
        ->assertOk();

    $this->get(route('surat.pdf', ['surat' => $suratTujuan, 'unduh' => 1]))
        ->assertOk();
});

it('forbids PDF access for every status other than completed or handed over', function (StatusSurat $status): void {
    $petugas = buatPegawaiAktifUntukPdf();
    $surat = Surat::factory()->status($status)->create([
        'no_surat' => '128/SKT/XII/2026',
    ]);

    $this->actingAs($petugas)
        ->get(route('surat.pdf', ['surat' => $surat, 'unduh' => 1]))
        ->assertForbidden();
})->with([
    'draft' => StatusSurat::Draft,
    'menunggu RT' => StatusSurat::MenungguRt,
    'menunggu RW' => StatusSurat::MenungguRw,
    'menunggu Desa' => StatusSurat::MenungguDesa,
    'diproses Desa' => StatusSurat::DiprosesDesa,
    'perlu perbaikan' => StatusSurat::PerluPerbaikan,
    'dibatalkan' => StatusSurat::Dibatalkan,
]);

it('forbids PDF access when a completed letter has no official number', function (): void {
    $petugas = buatPegawaiAktifUntukPdf();
    $surat = Surat::factory()->selesai()->create(['no_surat' => null]);

    $this->actingAs($petugas)
        ->get(route('surat.pdf', ['surat' => $surat, 'unduh' => 1]))
        ->assertForbidden();
});

it('returns a clear response when the letter type has no PDF template', function (): void {
    $petugas = buatPegawaiAktifUntukPdf();
    $surat = Surat::factory()->kelahiran()->selesai()->create([
        'no_surat' => '129/KEL/XII/2026',
    ]);

    $this->actingAs($petugas)
        ->get(route('surat.pdf', ['surat' => $surat, 'unduh' => 1]))
        ->assertUnprocessable()
        ->assertSeeText('PDF untuk jenis surat Pengantar Keterangan Kelahiran belum didukung.');
});

it('renders snapshot identity region and signer with the live village letterhead', function (): void {
    $pemohon = Penduduk::factory()->create([
        'nama' => 'Nama Pemohon Terkini',
        'nik' => '3201010101010008',
    ]);
    $penandatanganPenduduk = Penduduk::factory()->create(['nama' => 'Nama Penandatangan Terkini']);
    $jabatan = PegawaiJabatan::factory()->create(['nama' => 'Kepala Desa']);
    $pegawai = Pegawai::factory()
        ->for($penandatanganPenduduk, 'penduduk')
        ->for($jabatan, 'jabatan')
        ->create(['is_aktif' => true]);
    $surat = Surat::factory()->selesai()->create([
        'pemohon_id' => $pemohon->getKey(),
        'pemohon_nama' => 'Nama Pemohon Snapshot',
        'pemohon_nik' => '3201010101010007',
        'untuk_nama' => 'Nama Subjek Snapshot',
        'untuk_nik' => '3201010101010009',
        'rt_ketua_nama' => 'Ketua RT Snapshot',
        'rw_ketua_nama' => 'Ketua RW Snapshot',
        'penandatangan_id' => $pegawai->getKey(),
        'penandatangan_nama' => 'Nama Penandatangan Snapshot',
        'penandatangan_jabatan' => 'Kepala Desa Snapshot',
        'penandatangan_nip' => '198001012000011001',
        'no_surat' => '130/SKT/XII/2026',
        'tanggal_surat' => '2026-12-10',
    ]);
    SuratPihak::factory()->for($surat)->create([
        'penduduk_id' => $pemohon->getKey(),
        'peran' => PeranPihak::Subjek,
        'nama' => 'Nama Subjek Snapshot',
        'nik' => '3201010101010009',
        'alamat' => 'Alamat wilayah snapshot',
    ]);
    $jenisKeterangan = JenisSuratKeterangan::query()->create([
        'nama' => 'Surat Keterangan Usaha',
        'is_aktif' => true,
    ]);
    $surat->keterangan()->create([
        'jenis_keterangan_id' => $jenisKeterangan->getKey(),
        'keperluan' => 'Pengajuan bantuan usaha',
    ]);
    Setting::query()->updateOrCreate(
        ['key' => 'desa.nama'],
        ['value' => 'Desa Profil Live', 'group' => 'desa'],
    );
    app(PengaturanDesa::class)->forgetCache();

    $pemohon->forceFill([
        'nama' => 'Nama Pemohon Terbaru',
        'nik' => '3201010101010012',
    ])->save();
    $penandatanganPenduduk->forceFill(['nama' => 'Nama Penandatangan Terbaru'])->save();
    $surat->load(['pihaks', 'keterangan.jenisKeterangan']);
    $subjek = $surat->pihaks->firstWhere('peran', PeranPihak::Subjek);

    $html = view('pdf.surat.keterangan', [
        'surat' => $surat,
        'pengaturan' => app(PengaturanDesa::class)->all(),
        'subjek' => $subjek,
        'logoDataUri' => null,
    ])->render();

    expect($html)
        ->toContain('Nomor: 130/SKT/XII/2026')
        ->toContain('Nama Pemohon Snapshot')
        ->toContain('3201010101010007')
        ->toContain('Nama Subjek Snapshot')
        ->toContain('Alamat wilayah snapshot')
        ->toContain('Ketua RT Snapshot')
        ->toContain('Ketua RW Snapshot')
        ->toContain('Nama Penandatangan Snapshot')
        ->toContain('198001012000011001')
        ->toContain('Desa Profil Live')
        ->not->toContain('Nama Pemohon Terbaru')
        ->not->toContain('3201010101010012')
        ->not->toContain('Nama Penandatangan Terbaru');
});

it('renders domisili address details from the submitted letter snapshot', function (): void {
    $surat = Surat::factory()->domisili()->selesai()->create([
        'pemohon_nama' => 'Pemohon Domisili',
        'pemohon_nik' => '3201010101010010',
        'no_surat' => '131/DOM/XII/2026',
        'tanggal_surat' => '2026-12-10',
        'penandatangan_nama' => 'Kepala Desa Snapshot',
        'penandatangan_jabatan' => 'Kepala Desa',
    ]);
    SuratPihak::factory()->for($surat)->create([
        'peran' => PeranPihak::Subjek,
        'nama' => 'Subjek Domisili',
        'nik' => '3201010101010010',
        'alamat' => 'Alamat tercatat saat pengajuan',
    ]);
    $surat->domisili()->create([
        'alamat' => 'Alamat domisili tujuan',
        'alamat_asal' => 'Alamat asal',
        'tinggal_sejak' => '2020-05-01',
    ]);
    $surat->load(['pihaks', 'domisili']);

    $html = view('pdf.surat.domisili', [
        'surat' => $surat,
        'pengaturan' => app(PengaturanDesa::class)->all(),
        'subjek' => $surat->pihaks->firstWhere('peran', PeranPihak::Subjek),
        'logoDataUri' => null,
    ])->render();

    expect($html)
        ->toContain('Nomor: 131/DOM/XII/2026')
        ->toContain('Alamat tercatat saat pengajuan')
        ->toContain('Alamat domisili tujuan')
        ->toContain('Alamat asal')
        ->toContain('1 Mei 2020');
});

function buatPegawaiAktifUntukPdf(?Penduduk $penduduk = null): User
{
    $penduduk ??= Penduduk::factory()->create();
    $petugas = User::factory()->pihakDesa()->for($penduduk, 'penduduk')->create();
    $jabatan = PegawaiJabatan::factory()->create([
        'nama' => 'Petugas Desa',
        'is_kepala_desa' => false,
        'menerima_surat' => true,
    ]);

    Pegawai::factory()
        ->for($penduduk, 'penduduk')
        ->for($jabatan, 'jabatan')
        ->create(['is_aktif' => true]);

    return $petugas;
}
