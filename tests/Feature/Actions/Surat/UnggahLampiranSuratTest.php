<?php

use App\Actions\Surat\HapusLampiranSurat;
use App\Actions\Surat\UnggahLampiranSurat;
use App\Enums\StatusSurat;
use App\Models\Penduduk;
use App\Models\Surat\Surat;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;

beforeEach(function (): void {
    app(RolePermissionSeeder::class)->run();
    Storage::fake('private');
    Storage::fake('public');
});

it('stores a randomly named private attachment with its metadata and hash', function (): void {
    $pemohon = Penduduk::factory()->create();
    $aktor = User::factory()->penduduk()->for($pemohon, 'penduduk')->create();
    $surat = Surat::factory()->untukPemohon($pemohon)->create();
    $file = UploadedFile::fake()->image('identitas.jpg');

    $lampiran = app(UnggahLampiranSurat::class)->handle($aktor, $surat, 'ktp', $file);

    expect($lampiran->disk)->toBe('private')
        ->and($lampiran->nama_asli)->toBe('identitas.jpg')
        ->and($lampiran->mime)->toBe('image/jpeg')
        ->and($lampiran->ukuran)->toBe($file->getSize())
        ->and($lampiran->hash)->toBe(hash_file('sha256', Storage::disk('private')->path($lampiran->path)))
        ->and(basename($lampiran->path))->not->toBe('identitas.jpg');

    Storage::disk('private')->assertExists($lampiran->path);
    Storage::disk('public')->assertMissing($lampiran->path);
});

it('replaces an attachment and removes the previous private file', function (): void {
    $pemohon = Penduduk::factory()->create();
    $aktor = User::factory()->penduduk()->for($pemohon, 'penduduk')->create();
    $surat = Surat::factory()->untukPemohon($pemohon)->create();
    $action = app(UnggahLampiranSurat::class);
    $lama = $action->handle($aktor, $surat, 'ktp', UploadedFile::fake()->image('ktp-lama.png'));

    $baru = $action->handle($aktor, $surat->fresh(), 'ktp', UploadedFile::fake()->image('ktp-baru.png'));

    expect($baru->getKey())->toBe($lama->getKey())
        ->and($baru->path)->not->toBe($lama->path)
        ->and($baru->nama_asli)->toBe('ktp-baru.png');
    Storage::disk('private')->assertMissing($lama->path);
    Storage::disk('private')->assertExists($baru->path);
    $this->assertDatabaseCount('surat_lampirans', 1);
});

it('rejects unsupported, oversized, and MIME-spoofed files', function (): void {
    $pemohon = Penduduk::factory()->create();
    $aktor = User::factory()->penduduk()->for($pemohon, 'penduduk')->create();
    $surat = Surat::factory()->untukPemohon($pemohon)->create();
    $action = app(UnggahLampiranSurat::class);

    expect(fn () => $action->handle(
        $aktor,
        $surat,
        'ktp',
        UploadedFile::fake()->create('ktp.jpg', 10, 'text/plain'),
    ))->toThrow(ValidationException::class);

    expect(fn () => $action->handle(
        $aktor,
        $surat,
        'ktp',
        UploadedFile::fake()->create('besar.pdf', 2049, 'application/pdf'),
    ))->toThrow(ValidationException::class);

    expect(fn () => $action->handle(
        $aktor,
        $surat,
        'ktp',
        UploadedFile::fake()->createWithContent('dokumen.jpg', '%PDF-1.7 tidak cocok dengan ekstensi'),
    ))->toThrow(ValidationException::class);

    $this->assertDatabaseCount('surat_lampirans', 0);
});

it('allows deleting an owner’s attachment only while the surat is editable', function (): void {
    $pemohon = Penduduk::factory()->create();
    $aktor = User::factory()->penduduk()->for($pemohon, 'penduduk')->create();
    $surat = Surat::factory()->untukPemohon($pemohon)->create();
    $path = "surat/{$surat->getKey()}/ktp.png";
    Storage::disk('private')->put($path, 'lampiran');
    $lampiran = $surat->lampirans()->create([
        'jenis' => 'ktp',
        'disk' => 'private',
        'path' => $path,
        'nama_asli' => 'ktp.png',
        'mime' => 'image/png',
        'ukuran' => 8,
        'hash' => hash('sha256', 'lampiran'),
    ]);

    app(HapusLampiranSurat::class)->handle($aktor, $lampiran);

    $this->assertDatabaseMissing('surat_lampirans', ['id' => $lampiran->getKey()]);
    Storage::disk('private')->assertMissing($path);

    $suratMenungguRt = Surat::factory()
        ->untukPemohon($pemohon)
        ->status(StatusSurat::MenungguRt)
        ->create();
    $lampiranTerkunci = $suratMenungguRt->lampirans()->create([
        'jenis' => 'ktp',
        'disk' => 'private',
        'path' => $path,
        'nama_asli' => 'ktp.png',
        'mime' => 'image/png',
        'ukuran' => 8,
        'hash' => hash('sha256', 'lampiran'),
    ]);

    expect(fn () => app(HapusLampiranSurat::class)->handle($aktor, $lampiranTerkunci))
        ->toThrow(HttpException::class);
});
