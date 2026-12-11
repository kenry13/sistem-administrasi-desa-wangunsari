<?php

use App\Actions\Surat\AjukanSurat;
use App\Actions\Surat\AjukanUlangSurat;
use App\Actions\Surat\BatalkanSurat;
use App\Actions\Surat\BeriNomorSurat;
use App\Actions\Surat\SelesaikanSurat;
use App\Actions\Surat\SerahkanSurat;
use App\Actions\Surat\SetujuiSurat;
use App\Actions\Surat\TerimaSuratDesa;
use App\Actions\Surat\TeruskanSuratDesa;
use App\Actions\Surat\TolakSurat;
use App\Enums\JenisLampiran;
use App\Enums\JenisSurat;
use App\Enums\RoleKode;
use App\Enums\StatusSurat;
use App\Exceptions\TransisiSuratTidakValid;
use App\Models\KetuaRt;
use App\Models\KetuaRw;
use App\Models\Pegawai;
use App\Models\PegawaiJabatan;
use App\Models\Penduduk;
use App\Models\Rt;
use App\Models\Rw;
use App\Models\Setting;
use App\Models\Surat\JenisSuratKeterangan;
use App\Models\Surat\PenomoranSurat;
use App\Models\Surat\Surat;
use App\Models\Surat\SuratKeterangan;
use App\Models\Surat\SuratLampiran;
use App\Models\Surat\SuratTracking;
use App\Models\User;
use App\Services\Pengaturan\PengaturanDesa;
use Carbon\CarbonImmutable;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\SettingSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

function seedSuratActions(): void
{
    app(RolePermissionSeeder::class)->run();
    app(SettingSeeder::class)->run();
}

function lengkapiSuratUntukPengajuan(Surat $surat): void
{
    Storage::fake('private');

    $jenisKeterangan = JenisSuratKeterangan::query()->create([
        'nama' => 'Surat Keterangan Uji',
        'is_aktif' => true,
    ]);
    SuratKeterangan::query()->create([
        'surat_id' => $surat->getKey(),
        'jenis_keterangan_id' => $jenisKeterangan->getKey(),
        'keperluan' => 'Keperluan pengujian',
    ]);

    foreach ([JenisLampiran::Ktp, JenisLampiran::Kk] as $jenis) {
        $path = "surat/{$surat->getKey()}/{$jenis->value}.png";
        Storage::disk('private')->put($path, 'lampiran uji');
        SuratLampiran::query()->create([
            'surat_id' => $surat->getKey(),
            'jenis' => $jenis,
            'disk' => 'private',
            'path' => $path,
            'nama_asli' => "{$jenis->value}.png",
            'mime' => 'image/png',
            'ukuran' => 12,
            'hash' => hash('sha256', 'lampiran uji'),
        ]);
    }
}

/**
 * @return array{user: User, pegawai: Pegawai, penduduk: Penduduk, jabatan: PegawaiJabatan}
 */
function buatPegawaiSurat(bool $kepalaDesa = false, ?string $namaJabatan = null): array
{
    $penduduk = Penduduk::factory()->create();
    $jabatan = PegawaiJabatan::factory()->create([
        'nama' => $namaJabatan ?? ($kepalaDesa ? 'Kepala Desa' : 'Staf Pelayanan'),
        'is_kepala_desa' => $kepalaDesa,
        'menerima_surat' => true,
    ]);
    $pegawai = Pegawai::factory()
        ->for($penduduk, 'penduduk')
        ->for($jabatan, 'jabatan')
        ->create(['is_aktif' => true]);
    $user = User::factory()
        ->pihakDesa()
        ->for($penduduk, 'penduduk')
        ->create();

    return [
        'user' => $user,
        'pegawai' => $pegawai,
        'penduduk' => $penduduk,
        'jabatan' => $jabatan,
    ];
}

function buatKetuaRtSurat(Rt $rt, ?Penduduk $penduduk = null): array
{
    $penduduk ??= Penduduk::factory()->for($rt)->create();
    $ketua = KetuaRt::factory()->for($rt)->for($penduduk)->create([
        'mulai' => now('Asia/Jakarta')->toDateString(),
        'selesai' => null,
        'is_aktif' => true,
    ]);
    $user = User::factory()
        ->rukunTetangga()
        ->for($penduduk, 'penduduk')
        ->create();

    return ['user' => $user, 'penduduk' => $penduduk, 'ketua' => $ketua];
}

function buatKetuaRwSurat(Rw $rw): array
{
    $penduduk = Penduduk::factory()->create();
    $ketua = KetuaRw::factory()->for($rw)->for($penduduk)->create([
        'mulai' => now('Asia/Jakarta')->toDateString(),
        'selesai' => null,
        'is_aktif' => true,
    ]);
    $user = User::factory()
        ->rukunWarga()
        ->for($penduduk, 'penduduk')
        ->create();

    return ['user' => $user, 'penduduk' => $penduduk, 'ketua' => $ketua];
}

beforeEach(function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-12-10 09:30:00', 'Asia/Jakarta'));
});

it('mengajukan surat dengan snapshot pemohon, wilayah, resi, registrasi, dan tracking', function (): void {
    seedSuratActions();

    $rw = Rw::factory()->create();
    $rt = Rt::factory()->for($rw)->create();
    $pemohon = Penduduk::factory()->for($rt)->create(['nama' => 'Nama Pemohon', 'nik' => '3201010101010001']);
    $penerima = Penduduk::factory()->for($rt)->create(['nama' => 'Nama Penerima', 'nik' => '3201010101010002']);
    $aktor = User::factory()->penduduk()->for($pemohon, 'penduduk')->create();
    $surat = Surat::factory()->for($pemohon, 'pemohon')->create([
        'untuk_penduduk_id' => $penerima->id,
        'pemohon_nama' => 'Snapshot Lama',
        'pemohon_nik' => '0000000000000000',
    ]);
    lengkapiSuratUntukPengajuan($surat);

    expect($aktor->is_active)->toBeTrue();
    expect($aktor->can('surat.ajukan'))->toBeTrue();
    expect($aktor->penduduk_id)->toBe($pemohon->id);
    expect($surat->pemohon_id)->toBe($pemohon->id);
    expect(Surat::query()->untukPengguna($aktor)->whereKey($surat->id)->exists())->toBeTrue();
    expect($aktor->can('submit', $surat))->toBeTrue();

    $diajukan = app(AjukanSurat::class)->handle($aktor, $surat);

    expect($diajukan->status)->toBe(StatusSurat::MenungguRt);
    expect($diajukan->pemohon_nama)->toBe('Nama Pemohon');
    expect($diajukan->pemohon_nik)->toBe('3201010101010001');
    expect($diajukan->untuk_nama)->toBe('Nama Penerima');
    expect($diajukan->untuk_nik)->toBe('3201010101010002');
    expect($diajukan->rt_id)->toBe($rt->id);
    expect($diajukan->rw_id)->toBe($rw->id);
    expect($diajukan->reg_no)->toBe('REG/2026/SKT/000001');
    expect($diajukan->no_resi)->toMatch('/^WS-[ABCDEFGHJKLMNPQRSTUVWXYZ23456789]{12}$/');
    expect($diajukan->diajukan_at?->toDateString())->toBe('2026-12-10');
    $this->assertDatabaseHas('surat_trackings', [
        'surat_id' => $surat->id,
        'status' => 'menunggu_rt',
        'keterangan' => 'Diajukan oleh pemohon',
        'aktor_id' => $aktor->id,
        'aktor_nama' => 'Nama Pemohon',
        'aktor_jabatan' => 'Penduduk',
    ]);

    $pemohon->update(['nama' => 'Nama Pemohon Baru', 'nik' => '3201010101010099']);
    expect($diajukan->fresh()->pemohon_nama)->toBe('Nama Pemohon');
    expect($diajukan->fresh()->pemohon_nik)->toBe('3201010101010001');
});

it('menjalankan rantai persetujuan hingga serah terima dan menjaga snapshot', function (): void {
    seedSuratActions();

    $rw = Rw::factory()->create();
    $rt = Rt::factory()->for($rw)->create();
    $pemohon = Penduduk::factory()->for($rt)->create(['nama' => 'Pemohon Awal']);
    $pemohonUser = User::factory()->penduduk()->for($pemohon, 'penduduk')->create();
    $ketuaRt = buatKetuaRtSurat($rt);
    $ketuaRw = buatKetuaRwSurat($rw);
    $pegawaiDesa = buatPegawaiSurat(true, 'Kepala Desa');
    $surat = Surat::factory()->for($pemohon, 'pemohon')->create();
    lengkapiSuratUntukPengajuan($surat);
    $namaKepalaDesaSaatSelesai = $pegawaiDesa['penduduk']->nama;

    $surat = app(AjukanSurat::class)->handle($pemohonUser, $surat);
    expect($ketuaRt['user']->can('approve', $surat))->toBeTrue();
    $surat = app(SetujuiSurat::class)->handle($ketuaRt['user'], $surat);
    $pemohonRtSnapshot = $ketuaRt['penduduk']->fresh();
    $pemohonRtSnapshot->update(['nama' => 'Ketua RT Baru', 'nik' => '3201010101010088']);
    $surat = app(SetujuiSurat::class)->handle($ketuaRw['user'], $surat);
    $surat = app(TerimaSuratDesa::class)->handle($pegawaiDesa['user'], $surat);
    $surat = app(BeriNomorSurat::class)->handle($pegawaiDesa['user'], $surat);
    $nomorSurat = $surat->no_surat;
    $surat = app(SelesaikanSurat::class)->handle($pegawaiDesa['user'], $surat);
    $pegawaiDesa['penduduk']->update(['nama' => 'Kepala Desa Baru']);
    $surat = app(SerahkanSurat::class)->handle($pegawaiDesa['user'], $surat);

    expect($surat->status)->toBe(StatusSurat::Diserahkan);
    expect($surat->rt_ketua_nama)->toBe($ketuaRt['penduduk']->nama);
    expect($surat->rt_ketua_nik)->toBe($ketuaRt['penduduk']->nik);
    expect($surat->rw_ketua_nama)->toBe($ketuaRw['penduduk']->nama);
    expect($surat->penandatangan_nama)->toBe($namaKepalaDesaSaatSelesai);
    expect($surat->penandatangan_jabatan)->toBe('Kepala Desa');
    expect($surat->no_surat)->toBe($nomorSurat);
    expect($surat->tanggal_surat?->toDateString())->toBe('2026-12-10');
    expect($surat->trackings()->orderBy('id')->pluck('status')->all())->toBe([
        StatusSurat::MenungguRt,
        StatusSurat::MenungguRw,
        StatusSurat::MenungguDesa,
        StatusSurat::DiprosesDesa,
        StatusSurat::DiprosesDesa,
        StatusSurat::Selesai,
        StatusSurat::Diserahkan,
    ]);
    expect($surat->trackings()->where(
        'aktor_jabatan',
        sprintf('Ketua RT %02d / RW %02d', $rt->nomor, $rw->nomor),
    )->exists())->toBeTrue();

    expect(fn () => app(BeriNomorSurat::class)->handle($pegawaiDesa['user'], $surat))
        ->toThrow(TransisiSuratTidakValid::class);
    expect($surat->fresh()->no_surat)->toBe($nomorSurat);
});

it('menolak RT lintas wilayah, RW lintas wilayah, ketua kedaluwarsa, admin, dan pengguna biasa', function (): void {
    seedSuratActions();

    $rwSatu = Rw::factory()->create();
    $rwDua = Rw::factory()->create();
    $rtSatu = Rt::factory()->for($rwSatu)->create();
    $rtDua = Rt::factory()->for($rwDua)->create();
    $ketuaRtSatu = buatKetuaRtSurat($rtSatu);
    $ketuaRwSatu = buatKetuaRwSurat($rwSatu);
    $pemohonRtDua = Penduduk::factory()->for($rtDua)->create();
    $suratRtDua = Surat::factory()
        ->untukPemohon($pemohonRtDua)
        ->menungguRt()
        ->create();
    $suratRwDua = Surat::factory()
        ->untukPemohon($pemohonRtDua)
        ->menungguRw()
        ->create();
    $administrator = User::factory()->administrator()->create();
    $penggunaBiasa = User::factory()->create();

    expect($ketuaRtSatu['user']->can('approve', $suratRtDua))->toBeFalse();
    expect($ketuaRwSatu['user']->can('approve', $suratRwDua))->toBeFalse();
    expect($administrator->can('approve', $suratRtDua))->toBeFalse();
    expect($penggunaBiasa->can('approve', $suratRtDua))->toBeFalse();

    $ketuaKedaluwarsa = Penduduk::factory()->for($rtDua)->create();
    KetuaRt::factory()->for($rtDua)->for($ketuaKedaluwarsa)->create([
        'is_aktif' => true,
        'mulai' => now('Asia/Jakarta')->subYear()->toDateString(),
        'selesai' => now('Asia/Jakarta')->subDay()->toDateString(),
    ]);
    $userKedaluwarsa = User::factory()
        ->rukunTetangga()
        ->for($ketuaKedaluwarsa, 'penduduk')
        ->create();

    expect(Surat::query()->untukPengguna($userKedaluwarsa)->whereKey($suratRtDua->id)->exists())->toBeFalse();
    expect($userKedaluwarsa->can('approve', $suratRtDua))->toBeFalse();
});

it('menolak seluruh Action pemrosesan untuk Administrator murni', function (): void {
    seedSuratActions();

    $administrator = User::factory()->administrator()->create();
    $suratRt = Surat::factory()->menungguRt()->create();
    $suratDesa = Surat::factory()->menungguDesa()->create();
    $suratDiproses = Surat::factory()->diprosesDesa()->create([
        'no_surat' => '701/SKT/XII/2026',
    ]);
    $suratSelesai = Surat::factory()->selesai()->create([
        'no_surat' => '702/SKT/XII/2026',
    ]);
    $suratDraft = Surat::factory()->draft()->create();
    $pegawaiTujuan = buatPegawaiSurat()['pegawai'];

    expect(fn () => app(SetujuiSurat::class)->handle($administrator, $suratRt))
        ->toThrow(AuthorizationException::class);
    expect(fn () => app(TolakSurat::class)->handle($administrator, $suratRt, 'Alasan uji'))
        ->toThrow(AuthorizationException::class);
    expect(fn () => app(TerimaSuratDesa::class)->handle($administrator, $suratDesa))
        ->toThrow(AuthorizationException::class);
    expect(fn () => app(TeruskanSuratDesa::class)->handle($administrator, $suratDiproses, $pegawaiTujuan))
        ->toThrow(AuthorizationException::class);
    expect(fn () => app(BeriNomorSurat::class)->handle($administrator, $suratDiproses))
        ->toThrow(AuthorizationException::class);
    expect(fn () => app(SelesaikanSurat::class)->handle($administrator, $suratDiproses))
        ->toThrow(AuthorizationException::class);
    expect(fn () => app(SerahkanSurat::class)->handle($administrator, $suratSelesai))
        ->toThrow(AuthorizationException::class);
    expect(fn () => app(BatalkanSurat::class)->handle($administrator, $suratDraft, 'Alasan uji'))
        ->toThrow(AuthorizationException::class);

    expect($suratRt->fresh()->status)->toBe(StatusSurat::MenungguRt)
        ->and($suratDesa->fresh()->status)->toBe(StatusSurat::MenungguDesa)
        ->and($suratDiproses->fresh()->status)->toBe(StatusSurat::DiprosesDesa)
        ->and($suratSelesai->fresh()->status)->toBe(StatusSurat::Selesai)
        ->and($suratDraft->fresh()->status)->toBe(StatusSurat::Draft);
});

it('allows an active village employee with the Administrator role to receive and record their own job', function (): void {
    seedSuratActions();

    $pegawaiDesa = buatPegawaiSurat();
    $pegawaiDesa['user']->assignRole(RoleKode::Administrator->label());
    $surat = Surat::factory()->menungguDesa()->create();

    $suratDiterima = app(TerimaSuratDesa::class)->handle($pegawaiDesa['user'], $surat);
    $tracking = $suratDiterima->trackings()->firstOrFail();

    expect($suratDiterima->status)->toBe(StatusSurat::DiprosesDesa)
        ->and($tracking->aktor_id)->toBe($pegawaiDesa['user']->getKey())
        ->and($tracking->aktor_nama)->toBe($pegawaiDesa['penduduk']->nama)
        ->and($tracking->aktor_jabatan)->toBe($pegawaiDesa['jabatan']->nama);
});

it('keeps the self-or-recipient processing restriction for an Administrator with an active village role', function (): void {
    seedSuratActions();

    $pegawaiDesa = buatPegawaiSurat();
    $pegawaiDesa['user']->assignRole(RoleKode::Administrator->label());
    $surat = Surat::factory()
        ->for($pegawaiDesa['penduduk'], 'pemohon')
        ->menungguDesa()
        ->create();

    expect(fn () => app(TerimaSuratDesa::class)->handle($pegawaiDesa['user'], $surat))
        ->toThrow(AuthorizationException::class);
    expect($surat->fresh()->status)->toBe(StatusSurat::MenungguDesa);
});

it('menggabungkan cakupan multi-role tetapi melarang petugas memproses suratnya sendiri atau untuk dirinya', function (): void {
    seedSuratActions();

    $rw = Rw::factory()->create();
    $rt = Rt::factory()->for($rw)->create();
    $ketua = Penduduk::factory()->for($rt)->create();
    $ketuaRt = KetuaRt::factory()->for($rt)->for($ketua)->create([
        'mulai' => now('Asia/Jakarta')->toDateString(),
        'selesai' => null,
        'is_aktif' => true,
    ]);
    $petugas = User::factory()
        ->penduduk()
        ->rukunTetangga()
        ->for($ketua, 'penduduk')
        ->create();
    $suratWarga = Surat::factory()
        ->untukPemohon(Penduduk::factory()->for($rt)->create())
        ->menungguRt()
        ->create();
    $suratMilikPetugas = Surat::factory()
        ->untukPemohon($ketua)
        ->menungguRt()
        ->create();
    $suratUntukPetugas = Surat::factory()
        ->untukPemohon(Penduduk::factory()->for($rt)->create())
        ->menungguRt()
        ->create(['untuk_penduduk_id' => $ketua->id]);

    expect($petugas->can('approve', $suratWarga))->toBeTrue();
    expect($petugas->can('approve', $suratMilikPetugas))->toBeFalse();
    expect($petugas->can('approve', $suratUntukPetugas))->toBeFalse();
});

it('menolak klik ganda memakai model usang dan hanya menyimpan satu tracking', function (): void {
    seedSuratActions();

    $rw = Rw::factory()->create();
    $rt = Rt::factory()->for($rw)->create(['nomor' => 3]);
    $pemohon = Penduduk::factory()->for($rt)->create();
    $pemohonUser = User::factory()->penduduk()->for($pemohon, 'penduduk')->create();
    $ketuaRt = buatKetuaRtSurat($rt);
    $surat = Surat::factory()->for($pemohon, 'pemohon')->create();
    lengkapiSuratUntukPengajuan($surat);
    $surat = app(AjukanSurat::class)->handle($pemohonUser, $surat);
    $modelUsang = clone $surat;

    app(SetujuiSurat::class)->handle($ketuaRt['user'], $surat);

    expect(fn () => app(SetujuiSurat::class)->handle($ketuaRt['user'], $modelUsang))
        ->toThrow(TransisiSuratTidakValid::class);
    expect($surat->trackings()->count())->toBe(2);
    expect($surat->fresh()->status)->toBe(StatusSurat::MenungguRw);
});

it('menolak penolakan atau pembatalan tanpa alasan dan mencatat alasan pembatalan', function (): void {
    seedSuratActions();

    $rw = Rw::factory()->create();
    $rt = Rt::factory()->for($rw)->create();
    $pemohon = Penduduk::factory()->for($rt)->create();
    $pemohonUser = User::factory()->penduduk()->for($pemohon, 'penduduk')->create();
    $suratDraft = Surat::factory()->for($pemohon, 'pemohon')->create();

    expect(fn () => app(BatalkanSurat::class)->handle($pemohonUser, $suratDraft, '  '))
        ->toThrow(ValidationException::class);
    expect($suratDraft->fresh()->status)->toBe(StatusSurat::Draft);

    $ketuaRt = buatKetuaRtSurat($rt);
    $suratMenungguRt = Surat::factory()->untukPemohon(Penduduk::factory()->for($rt)->create())
        ->menungguRt()
        ->create();

    expect(fn () => app(TolakSurat::class)->handle($ketuaRt['user'], $suratMenungguRt, ''))
        ->toThrow(ValidationException::class);
    expect($suratMenungguRt->fresh()->status)->toBe(StatusSurat::MenungguRt);

    $suratPerbaikan = Surat::factory()->untukPemohon($pemohon)
        ->perluPerbaikan()
        ->create();
    $dibatalkan = app(BatalkanSurat::class)->handle($pemohonUser, $suratPerbaikan, 'Data tidak jadi diproses');

    expect($dibatalkan->status)->toBe(StatusSurat::Dibatalkan);
    expect($dibatalkan->alasan_batal)->toBe('Data tidak jadi diproses');
    expect($dibatalkan->dibatalkan_at)->not->toBeNull();
    expect($dibatalkan->trackings()->latest('waktu')->value('catatan'))->toBe('Data tidak jadi diproses');
});

it('mengajukan ulang surat perbaikan kembali ke antrean RT', function (): void {
    seedSuratActions();

    $pemohon = Penduduk::factory()->create();
    $aktor = User::factory()->penduduk()->for($pemohon, 'penduduk')->create();
    $surat = Surat::factory()->untukPemohon($pemohon)
        ->perluPerbaikan()
        ->create();
    lengkapiSuratUntukPengajuan($surat);

    $diajukanUlang = app(AjukanUlangSurat::class)->handle($aktor, $surat);

    expect($diajukanUlang->status)->toBe(StatusSurat::MenungguRt);
    expect($diajukanUlang->trackings()->latest('waktu')->value('keterangan'))
        ->toBe('Diajukan ulang oleh pemohon');
});

it('meneruskan hanya kepada pegawai aktif yang jabatannya menerima surat', function (): void {
    seedSuratActions();

    $aktorDesa = buatPegawaiSurat();
    $tujuanValid = buatPegawaiSurat();
    $tujuanTidakMenerima = buatPegawaiSurat(false, 'Bendahara');
    $tujuanTidakMenerima['jabatan']->update(['menerima_surat' => false]);
    $surat = Surat::factory()->diprosesDesa()->create();

    $diteruskan = app(TeruskanSuratDesa::class)->handle(
        $aktorDesa['user'],
        $surat,
        $tujuanValid['pegawai'],
    );

    expect($diteruskan->status)->toBe(StatusSurat::DiprosesDesa);
    expect($diteruskan->trackings()->latest('waktu')->value('ke_pegawai_id'))
        ->toBe($tujuanValid['pegawai']->id);
    expect($diteruskan->trackings()->latest('waktu')->value('ke_nama'))
        ->toBe($tujuanValid['penduduk']->nama);

    expect(fn () => app(TeruskanSuratDesa::class)->handle(
        $aktorDesa['user'],
        $diteruskan,
        $tujuanTidakMenerima['pegawai'],
    ))->toThrow(ValidationException::class);

    $tujuanValid['pegawai']->update(['is_aktif' => false]);
    expect(fn () => app(TeruskanSuratDesa::class)->handle(
        $aktorDesa['user'],
        $diteruskan->fresh(),
        $tujuanValid['pegawai'],
    ))->toThrow(ValidationException::class);
});

it('mengalokasikan nomor sesuai format, berurutan, reset tahunan, dan idempoten', function (): void {
    seedSuratActions();

    $pegawaiDesa = buatPegawaiSurat();
    $this->travelTo(CarbonImmutable::parse('2026-12-10 09:30:00', 'Asia/Jakarta'));
    $suratSatu = Surat::factory()->untukJenis(JenisSurat::Keterangan)->diprosesDesa()->create();
    $suratDua = Surat::factory()->untukJenis(JenisSurat::Keterangan)->diprosesDesa()->create();
    $suratLainJenis = Surat::factory()->untukJenis(JenisSurat::Nikah)->diprosesDesa()->create();
    $action = app(BeriNomorSurat::class);

    $suratSatu = $action->handle($pegawaiDesa['user'], $suratSatu);
    $jumlahTracking = $suratSatu->trackings()->count();
    $action->handle($pegawaiDesa['user'], $suratSatu->fresh());
    $suratDua = $action->handle($pegawaiDesa['user'], $suratDua);
    $suratLainJenis = $action->handle($pegawaiDesa['user'], $suratLainJenis);

    expect($suratSatu->no_surat)->toBe('1/SKT/XII/2026');
    expect($suratDua->no_surat)->toBe('2/SKT/XII/2026');
    expect($suratLainJenis->no_surat)->toBe('1/NKH/XII/2026');
    expect($suratSatu->trackings()->count())->toBe($jumlahTracking);
    expect($suratSatu->fresh()->no_surat)->toBe('1/SKT/XII/2026');

    $this->travelTo(CarbonImmutable::parse('2027-01-03 09:30:00', 'Asia/Jakarta'));
    $suratTahunBaru = Surat::factory()->untukJenis(JenisSurat::Keterangan)->diprosesDesa()->create();
    $suratTahunBaru = $action->handle($pegawaiDesa['user'], $suratTahunBaru);

    expect($suratTahunBaru->no_surat)->toBe('1/SKT/I/2027');

    Setting::query()->where('key', 'surat.format_nomor')->update(['value' => '{kode}-{urut}-{tahun}']);
    app(PengaturanDesa::class)->forgetCache();
    $suratFormatKustom = Surat::factory()->untukJenis(JenisSurat::Keterangan)->diprosesDesa()->create();
    $suratFormatKustom = $action->handle($pegawaiDesa['user'], $suratFormatKustom);

    expect($suratFormatKustom->no_surat)->toBe('SKT-2-2027');
    expect(Setting::query()->where('key', 'surat.kode.nikah')->value('value'))->toBe('NKH');
});

it('menolak penyelesaian tanpa nomor atau penandatangan aktif', function (): void {
    seedSuratActions();

    $aktorDesa = buatPegawaiSurat();
    $suratTanpaNomor = Surat::factory()->diprosesDesa()->create();

    expect(fn () => app(SelesaikanSurat::class)->handle($aktorDesa['user'], $suratTanpaNomor))
        ->toThrow(ValidationException::class);

    $suratTanpaPenandatangan = Surat::factory()->diprosesDesa()->create(['no_surat' => '1/SKT/XII/2026']);

    expect(fn () => app(SelesaikanSurat::class)->handle($aktorDesa['user'], $suratTanpaPenandatangan))
        ->toThrow(ValidationException::class);

    $penandatanganNonaktif = buatPegawaiSurat(true, 'Kepala Desa');
    $penandatanganNonaktif['pegawai']->update(['is_aktif' => false]);

    expect(fn () => app(SelesaikanSurat::class)->handle(
        $aktorDesa['user'],
        $suratTanpaPenandatangan,
        $penandatanganNonaktif['pegawai'],
    ))->toThrow(ValidationException::class);

    $penandatanganAktif = buatPegawaiSurat(false, 'Sekretaris Desa');
    $selesai = app(SelesaikanSurat::class)->handle(
        $aktorDesa['user'],
        $suratTanpaPenandatangan,
        $penandatanganAktif['pegawai'],
    );

    expect($selesai->penandatangan_nama)->toBe($penandatanganAktif['penduduk']->nama);
    expect($selesai->penandatangan_nip)->toBe($penandatanganAktif['pegawai']->nip);
    expect($selesai->penandatangan_jabatan)->toBe('Sekretaris Desa');
});

it('mengembalikan header dan counter ketika penulisan tracking gagal', function (): void {
    seedSuratActions();

    $pemohon = Penduduk::factory()->create();
    $aktor = User::factory()->penduduk()->for($pemohon, 'penduduk')->create();
    $surat = Surat::factory()->untukPemohon($pemohon)->create();
    lengkapiSuratUntukPengajuan($surat);
    Event::listen('eloquent.creating: '.SuratTracking::class, function (): void {
        throw new RuntimeException('Simulasi kegagalan tracking');
    });

    expect(fn () => app(AjukanSurat::class)->handle($aktor, $surat))
        ->toThrow(RuntimeException::class, 'Simulasi kegagalan tracking');

    expect($surat->fresh()->status)->toBe(StatusSurat::Draft);
    expect($surat->fresh()->reg_no)->toBeNull();
    expect($surat->trackings()->count())->toBe(0);
    expect(PenomoranSurat::query()->exists())->toBeFalse();
});

it('membuat riwayat pabrik data yang berakhir pada setiap status surat', function (): void {
    seedSuratActions();

    foreach (StatusSurat::cases() as $status) {
        $surat = Surat::factory()
            ->status($status)
            ->denganRiwayat()
            ->create();

        expect($surat->trackings()->latest('waktu')->value('status'))
            ->toBe($status);
    }
});
