<?php

use App\Actions\Surat\AjukanSurat;
use App\Actions\Surat\AjukanUlangSurat;
use App\Actions\Surat\SimpanDraftSurat;
use App\Enums\JenisSurat;
use App\Enums\StatusSurat;
use App\Models\Penduduk;
use App\Models\Rt;
use App\Models\Rw;
use App\Models\Surat\JenisSuratKeterangan;
use App\Models\Surat\Surat;
use App\Models\Surat\SuratTracking;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\SettingSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

beforeEach(function (): void {
    app(RolePermissionSeeder::class)->run();
    app(SettingSeeder::class)->run();
    Storage::fake('private');
});

it('shows active letter types to Penduduk and forbids users without surat.ajukan', function (): void {
    $pemohon = Penduduk::factory()->create();
    $penduduk = User::factory()->penduduk()->for($pemohon, 'penduduk')->create();

    $this->actingAs($penduduk)
        ->get(route('surat.pengajuan'))
        ->assertOk()
        ->assertSee('Surat Keterangan')
        ->assertSee('Keterangan Domisili')
        ->assertSee('Segera hadir')
        ->assertSee('Draf dan surat saya');

    $this->actingAs(User::factory()->create())
        ->get(route('surat.pengajuan'))
        ->assertForbidden();
});

it('saves an incomplete draft when a resident chooses a letter type', function (): void {
    $pemohon = Penduduk::factory()->create();
    $user = User::factory()->penduduk()->for($pemohon, 'penduduk')->create();

    Livewire::actingAs($user)
        ->test('pages::surat.pengajuan')
        ->call('pilihJenis', 'keterangan')
        ->assertSet('jenisDipilih', 'keterangan')
        ->assertSet('langkah', 1);

    $this->assertDatabaseHas('surats', [
        'pemohon_id' => $pemohon->getKey(),
        'jenis' => 'keterangan',
        'status' => 'draft',
    ]);
});

it('submits the three-step Keterangan wizard with private attachments and tracking', function (): void {
    $rw = Rw::factory()->create();
    $rt = Rt::factory()->for($rw)->create();
    $pemohon = Penduduk::factory()->for($rt)->create();
    $user = User::factory()->penduduk()->for($pemohon, 'penduduk')->create();
    $jenisKeterangan = JenisSuratKeterangan::query()->create([
        'nama' => 'Surat Keterangan Uji',
        'is_aktif' => true,
    ]);

    Livewire::actingAs($user)
        ->test('pages::surat.pengajuan')
        ->call('pilihJenis', 'keterangan')
        ->set('form.detail.jenis_keterangan_id', $jenisKeterangan->getKey())
        ->set('form.detail.keperluan', 'Pengurusan administrasi')
        ->call('lanjutKeLampiran')
        ->assertSet('langkah', 2)
        ->set('unggahan.ktp', UploadedFile::fake()->image('ktp.jpg'))
        ->call('unggahLampiran', 'ktp')
        ->set('unggahan.kk', UploadedFile::fake()->image('kk.png'))
        ->call('unggahLampiran', 'kk')
        ->call('lanjutKeTinjau')
        ->assertSet('langkah', 3)
        ->call('kirim')
        ->assertHasNoErrors()
        ->assertSet('pengajuanBerhasil', true)
        ->assertSee('Menunggu RT');

    $surat = Surat::query()->where('pemohon_id', $pemohon->getKey())->sole();

    expect($surat->status)->toBe(StatusSurat::MenungguRt)
        ->and($surat->no_resi)->toMatch('/^WS-[ABCDEFGHJKLMNPQRSTUVWXYZ23456789]{12}$/');
    $this->assertDatabaseHas('surat_trackings', [
        'surat_id' => $surat->getKey(),
        'status' => StatusSurat::MenungguRt->value,
        'keterangan' => 'Diajukan oleh pemohon',
    ]);
    $this->assertDatabaseCount('surat_lampirans', 2);
});

it('rejects Ajukan and Ajukan Ulang while required fields or attachments are missing', function (): void {
    $pemohon = Penduduk::factory()->create();
    $user = User::factory()->penduduk()->for($pemohon, 'penduduk')->create();
    $jenisKeterangan = JenisSuratKeterangan::query()->create([
        'nama' => 'Surat Keterangan Uji',
        'is_aktif' => true,
    ]);
    $action = app(SimpanDraftSurat::class);
    $draft = $action->handle(
        $user,
        JenisSurat::Keterangan,
        [
            'untukPendudukId' => null,
            'detail' => [
                'jenis_keterangan_id' => $jenisKeterangan->getKey(),
                'keperluan' => 'Keperluan lengkap',
            ],
        ],
    );

    expect(fn () => app(AjukanSurat::class)->handle($user, $draft))
        ->toThrow(ValidationException::class);
    expect($draft->fresh()->status)->toBe(StatusSurat::Draft)
        ->and($draft->fresh()->diajukan_at)->toBeNull();
    expect($draft->trackings()->count())->toBe(0);

    $suratPerbaikan = Surat::factory()->untukPemohon($pemohon)
        ->perluPerbaikan()
        ->create();
    SuratTracking::factory()->for($suratPerbaikan)->create([
        'status' => StatusSurat::PerluPerbaikan,
        'catatan' => 'Lengkapi dokumen',
    ]);

    expect(fn () => app(AjukanUlangSurat::class)->handle($user, $suratPerbaikan))
        ->toThrow(ValidationException::class);
    expect($suratPerbaikan->fresh()->status)->toBe(StatusSurat::PerluPerbaikan);
});

it('shows the latest correction reason and forbids another resident from resuming the draft', function (): void {
    $pemohon = Penduduk::factory()->create();
    $surat = Surat::factory()->untukPemohon($pemohon)->perluPerbaikan()->create();
    $surat->trackings()->create([
        'status' => StatusSurat::PerluPerbaikan,
        'keterangan' => 'Ditolak RT',
        'catatan' => 'Mohon perbaiki alamat',
        'aktor_id' => null,
        'aktor_nama' => 'Petugas Uji',
        'aktor_jabatan' => 'Ketua RT',
        'waktu' => now(),
    ]);
    $pemilik = User::factory()->penduduk()->for($pemohon, 'penduduk')->create();
    $penggunaLain = User::factory()->penduduk()->for(Penduduk::factory()->create(), 'penduduk')->create();

    $this->actingAs($pemilik)
        ->get(route('surat.pengajuan', ['surat' => $surat->getKey()]))
        ->assertOk()
        ->assertSee('Mohon perbaiki alamat');

    $this->actingAs($penggunaLain)
        ->get(route('surat.pengajuan', ['surat' => $surat->getKey()]))
        ->assertForbidden();
});
