<?php

use App\Enums\StatusSurat;
use App\Models\KetuaRt;
use App\Models\KetuaRw;
use App\Models\Pegawai;
use App\Models\PegawaiJabatan;
use App\Models\Penduduk;
use App\Models\Rt;
use App\Models\Rw;
use App\Models\Surat\Surat;
use App\Models\Surat\SuratLampiran;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\Storage;
use Spatie\Activitylog\Models\Activity;

beforeEach(function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-12-10 09:30:00', 'Asia/Jakarta'));
    app(RolePermissionSeeder::class)->run();
    Storage::fake('private');
});

function buatLampiranControllerUji(Surat $surat): SuratLampiran
{
    $path = "surat/{$surat->getKey()}/ktp.png";
    Storage::disk('private')->put($path, 'lampiran privat');

    return $surat->lampirans()->create([
        'jenis' => 'ktp',
        'disk' => 'private',
        'path' => $path,
        'nama_asli' => 'ktp.png',
        'mime' => 'image/png',
        'ukuran' => strlen('lampiran privat'),
        'hash' => hash('sha256', 'lampiran privat'),
    ]);
}

function buatKetuaRtUntukLampiran(Rt $rt): User
{
    $penduduk = Penduduk::factory()->for($rt)->create();
    KetuaRt::factory()->for($rt)->for($penduduk)->create([
        'mulai' => now('Asia/Jakarta')->toDateString(),
        'selesai' => null,
        'is_aktif' => true,
    ]);

    return User::factory()->rukunTetangga()->for($penduduk, 'penduduk')->create();
}

function buatKetuaRwUntukLampiran(Rw $rw): User
{
    $penduduk = Penduduk::factory()->create();
    KetuaRw::factory()->for($rw)->for($penduduk)->create([
        'mulai' => now('Asia/Jakarta')->toDateString(),
        'selesai' => null,
        'is_aktif' => true,
    ]);

    return User::factory()->rukunWarga()->for($penduduk, 'penduduk')->create();
}

function buatPetugasDesaUntukLampiran(): User
{
    $penduduk = Penduduk::factory()->create();
    $jabatan = PegawaiJabatan::factory()->create([
        'nama' => 'Petugas Pengolah Surat',
        'is_kepala_desa' => false,
        'menerima_surat' => true,
    ]);
    Pegawai::factory()
        ->for($penduduk, 'penduduk')
        ->for($jabatan, 'jabatan')
        ->create(['is_aktif' => true]);

    return User::factory()->pihakDesa()->for($penduduk, 'penduduk')->create();
}

it('serves an owner’s private lampiran inline with security headers and a privacy-safe activity log', function (): void {
    $pemohon = Penduduk::factory()->create();
    $pemilik = User::factory()->penduduk()->for($pemohon, 'penduduk')->create();
    $surat = Surat::factory()->untukPemohon($pemohon)->create();
    $lampiran = buatLampiranControllerUji($surat);

    $response = $this->actingAs($pemilik)->get(route('surat.lampiran.tampil', $lampiran));

    $response->assertOk()
        ->assertHeader('Content-Type', 'image/png')
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('Content-Disposition', 'inline; filename=ktp.png');

    $activity = Activity::query()->where('log_name', 'data-sensitif')->firstOrFail();
    expect($activity->properties->toArray())->toBe([
        'surat_id' => $surat->getKey(),
        'jenis_lampiran' => 'ktp',
    ])->and($activity->properties->toJson())->not->toContain($pemohon->nik);
});

it('allows RT, RW, and village staff only for their current processing stage', function (): void {
    $rw = Rw::factory()->create();
    $rt = Rt::factory()->for($rw)->create();
    $pemohon = Penduduk::factory()->for($rt)->create();
    $suratMenungguRt = Surat::factory()->untukPemohon($pemohon)
        ->status(StatusSurat::MenungguRt)
        ->create();
    $lampiranRt = buatLampiranControllerUji($suratMenungguRt);
    $ketuaRt = buatKetuaRtUntukLampiran($rt);

    $this->actingAs($ketuaRt)
        ->get(route('surat.lampiran.tampil', $lampiranRt))
        ->assertOk();

    $suratMenungguRw = Surat::factory()->untukPemohon($pemohon)
        ->status(StatusSurat::MenungguRw)
        ->create();
    $lampiranRw = buatLampiranControllerUji($suratMenungguRw);
    $ketuaRw = buatKetuaRwUntukLampiran($rw);

    $this->actingAs($ketuaRt)
        ->get(route('surat.lampiran.tampil', $lampiranRw))
        ->assertForbidden();

    $this->actingAs($ketuaRw)
        ->get(route('surat.lampiran.tampil', $lampiranRw))
        ->assertOk();

    $suratMenungguDesa = Surat::factory()->untukPemohon($pemohon)
        ->status(StatusSurat::MenungguDesa)
        ->create();
    $lampiranDesa = buatLampiranControllerUji($suratMenungguDesa);
    $petugasDesa = buatPetugasDesaUntukLampiran();

    $this->actingAs($petugasDesa)
        ->get(route('surat.lampiran.tampil', $lampiranDesa))
        ->assertOk();
});

it('forbids other owners, staff outside the surat region, and administrators', function (): void {
    $rwA = Rw::factory()->create();
    $rwB = Rw::factory()->create();
    $rtA = Rt::factory()->for($rwA)->create();
    $rtB = Rt::factory()->for($rwB)->create();
    $pemohon = Penduduk::factory()->for($rtB)->create();
    $surat = Surat::factory()->untukPemohon($pemohon)
        ->status(StatusSurat::MenungguRt)
        ->create();
    $lampiran = buatLampiranControllerUji($surat);
    $pemilikLain = Penduduk::factory()->for($rtB)->create();
    $penggunaLain = User::factory()->penduduk()->for($pemilikLain, 'penduduk')->create();
    $ketuaRtLain = buatKetuaRtUntukLampiran($rtA);
    $ketuaRwLain = buatKetuaRwUntukLampiran($rwA);
    $administrator = User::factory()->administrator()->create();

    $this->actingAs($penggunaLain)
        ->get(route('surat.lampiran.tampil', $lampiran))
        ->assertForbidden();

    $this->actingAs($ketuaRtLain)
        ->get(route('surat.lampiran.tampil', $lampiran))
        ->assertForbidden();

    $this->actingAs($ketuaRwLain)
        ->get(route('surat.lampiran.tampil', $lampiran))
        ->assertForbidden();

    $this->actingAs($administrator)
        ->get(route('surat.lampiran.tampil', $lampiran))
        ->assertForbidden();
});
