<?php

use App\Actions\Surat\HapusDraftSurat;
use App\Actions\Surat\SimpanDraftSurat;
use App\Enums\JenisSurat;
use App\Enums\StatusSurat;
use App\Models\Penduduk;
use App\Models\Rt;
use App\Models\Rw;
use App\Models\Surat\JenisSuratKeterangan;
use App\Models\Surat\Surat;
use App\Models\Surat\SuratLampiran;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;

beforeEach(function (): void {
    app(RolePermissionSeeder::class)->run();
});

function dataKeteranganDraft(?int $jenisKeteranganId, string $keperluan = 'Keperluan administrasi'): array
{
    return [
        'untukPendudukId' => null,
        'detail' => [
            'jenis_keterangan_id' => $jenisKeteranganId,
            'keperluan' => $keperluan,
        ],
    ];
}

it('creates Keterangan and Domisili drafts with the subject snapshot', function (): void {
    $rw = Rw::factory()->create();
    $rt = Rt::factory()->for($rw)->create();
    $pemohon = Penduduk::factory()->for($rt)->create([
        'nama' => 'Nama Pemohon',
        'nik' => '3201010101010001',
    ]);
    $aktor = User::factory()->penduduk()->for($pemohon, 'penduduk')->create();
    $jenisKeterangan = JenisSuratKeterangan::query()->create([
        'nama' => 'Surat Keterangan Uji',
        'is_aktif' => true,
    ]);

    $keterangan = app(SimpanDraftSurat::class)->handle(
        $aktor,
        JenisSurat::Keterangan,
        dataKeteranganDraft($jenisKeterangan->getKey()),
    );
    $domisili = app(SimpanDraftSurat::class)->handle(
        $aktor,
        JenisSurat::Domisili,
        [
            'untukPendudukId' => null,
            'detail' => [
                'alamat' => 'Alamat Domisili',
                'alamat_asal' => null,
                'tinggal_sejak' => null,
            ],
        ],
    );

    expect($keterangan->status)->toBe(StatusSurat::Draft)
        ->and($keterangan->jenis)->toBe(JenisSurat::Keterangan)
        ->and($keterangan->keterangan->keperluan)->toBe('Keperluan administrasi')
        ->and($keterangan->pihaks->sole()->nama)->toBe('Nama Pemohon')
        ->and($keterangan->pihaks->sole()->nik)->toBe('3201010101010001')
        ->and($keterangan->pihaks->sole()->penduduk_id)->toBe($pemohon->getKey())
        ->and($domisili->status)->toBe(StatusSurat::Draft)
        ->and($domisili->domisili->alamat)->toBe('Alamat Domisili');
});

it('allows a same-KK active family member and rejects residents outside the family', function (): void {
    $rt = Rt::factory()->create();
    $pemohon = Penduduk::factory()->for($rt)->create(['no_kk' => '3201010101010001']);
    $anggotaKeluarga = Penduduk::factory()->for($rt)->create([
        'no_kk' => $pemohon->no_kk,
        'status' => 'aktif',
    ]);
    $orangLain = Penduduk::factory()->for($rt)->create(['no_kk' => '3201010101010002']);
    $aktor = User::factory()->penduduk()->for($pemohon, 'penduduk')->create();
    $jenisKeterangan = JenisSuratKeterangan::query()->create([
        'nama' => 'Surat Keterangan Uji',
        'is_aktif' => true,
    ]);

    $surat = app(SimpanDraftSurat::class)->handle(
        $aktor,
        JenisSurat::Keterangan,
        [
            ...dataKeteranganDraft($jenisKeterangan->getKey()),
            'untukPendudukId' => $anggotaKeluarga->getKey(),
        ],
    );

    expect($surat->untuk_penduduk_id)->toBe($anggotaKeluarga->getKey())
        ->and($surat->untuk_nama)->toBe($anggotaKeluarga->nama)
        ->and($surat->pihaks->sole()->penduduk_id)->toBe($anggotaKeluarga->getKey())
        ->and($surat->pihaks->sole()->nik)->toBe($anggotaKeluarga->nik);

    expect(fn () => app(SimpanDraftSurat::class)->handle(
        $aktor,
        JenisSurat::Keterangan,
        [
            ...dataKeteranganDraft($jenisKeterangan->getKey()),
            'untukPendudukId' => $orangLain->getKey(),
        ],
    ))->toThrow(ModelNotFoundException::class);
});

it('rejects invalid detail values but permits incomplete draft fields', function (): void {
    $pemohon = Penduduk::factory()->create();
    $aktor = User::factory()->penduduk()->for($pemohon, 'penduduk')->create();

    $draft = app(SimpanDraftSurat::class)->handle(
        $aktor,
        JenisSurat::Domisili,
        ['untukPendudukId' => null, 'detail' => []],
    );

    expect($draft->domisili->alamat)->toBe('');

    expect(fn () => app(SimpanDraftSurat::class)->handle(
        $aktor,
        JenisSurat::Domisili,
        [
            'untukPendudukId' => null,
            'detail' => [
                'alamat' => str_repeat('x', 5001),
                'unexpected' => 'Tidak boleh disimpan',
            ],
        ],
    ))->toThrow(ValidationException::class);
});

it('forbids editing a submitted surat and saving another owner’s draft', function (): void {
    $pemohon = Penduduk::factory()->create();
    $aktor = User::factory()->penduduk()->for($pemohon, 'penduduk')->create();
    $suratMenungguRt = Surat::factory()->untukPemohon($pemohon)->status(StatusSurat::MenungguRt)->create();
    $suratOrangLain = Surat::factory()->create();

    expect(fn () => app(SimpanDraftSurat::class)->handle(
        $aktor,
        JenisSurat::Keterangan,
        ['untukPendudukId' => null, 'detail' => []],
        $suratMenungguRt,
    ))->toThrow(HttpException::class);

    expect(fn () => app(SimpanDraftSurat::class)->handle(
        $aktor,
        JenisSurat::Keterangan,
        ['untukPendudukId' => null, 'detail' => []],
        $suratOrangLain,
    ))->toThrow(HttpException::class);
});

it('deletes an unsubmitted draft and its private attachment file', function (): void {
    Storage::fake('private');

    $pemohon = Penduduk::factory()->create();
    $aktor = User::factory()->penduduk()->for($pemohon, 'penduduk')->create();
    $surat = Surat::factory()->untukPemohon($pemohon)->create();
    $path = "surat/{$surat->getKey()}/ktp.png";
    Storage::disk('private')->put($path, 'lampiran');
    $lampiran = SuratLampiran::query()->create([
        'surat_id' => $surat->getKey(),
        'jenis' => 'ktp',
        'disk' => 'private',
        'path' => $path,
        'nama_asli' => 'ktp.png',
        'mime' => 'image/png',
        'ukuran' => 8,
        'hash' => hash('sha256', 'lampiran'),
    ]);

    app(HapusDraftSurat::class)->handle($aktor, $surat);

    $this->assertSoftDeleted('surats', ['id' => $surat->getKey()]);
    $this->assertDatabaseMissing('surat_lampirans', ['id' => $lampiran->getKey()]);
    Storage::disk('private')->assertMissing($path);
});

it('does not delete a draft that has already been submitted', function (): void {
    $pemohon = Penduduk::factory()->create();
    $aktor = User::factory()->penduduk()->for($pemohon, 'penduduk')->create();
    $surat = Surat::factory()->untukPemohon($pemohon)
        ->status(StatusSurat::Draft)
        ->create(['diajukan_at' => now()]);

    expect(fn () => app(HapusDraftSurat::class)->handle($aktor, $surat))
        ->toThrow(HttpException::class);
});
