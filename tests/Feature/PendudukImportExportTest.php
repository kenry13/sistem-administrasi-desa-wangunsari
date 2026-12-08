<?php

declare(strict_types=1);

use App\Actions\Penduduk\EksporPenduduk;
use App\Actions\Penduduk\KonfirmasiImporPenduduk;
use App\Actions\Penduduk\UnduhKesalahanImporPenduduk;
use App\Actions\Penduduk\UnduhTemplatePenduduk;
use App\Jobs\Penduduk\ImporPendudukJob;
use App\Models\Penduduk;
use App\Models\Rt;
use App\Models\Rw;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Rap2hpoutre\FastExcel\FastExcel;
use Rap2hpoutre\FastExcel\SheetCollection;
use Spatie\Permission\Models\Permission;
use ZipArchive;

function pendudukImportManager(): User
{
    $manager = User::factory()->create();
    $manager->givePermissionTo(Permission::findByName('penduduk.kelola', 'web'));
    $manager->givePermissionTo(Permission::findByName('penduduk.lihat', 'web'));

    return $manager;
}

beforeEach(function (): void {
    app(RolePermissionSeeder::class)->run();
});

it('restricts import downloads to data managers while allowing viewers to export', function (): void {
    $viewer = User::factory()->create();
    $viewer->givePermissionTo(Permission::findByName('penduduk.lihat', 'web'));
    $resident = Penduduk::factory()->create(['nik' => '3273010101010041']);

    $this->actingAs($viewer)
        ->get(route('penduduk.import.template'))
        ->assertForbidden();

    $this->actingAs($viewer)
        ->post(route('penduduk.export'))
        ->assertOk()
        ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

    $manager = pendudukImportManager();

    $response = $this->actingAs($manager)->get(route('penduduk.import.template'));

    $response->assertOk()
        ->assertHeader('content-disposition');

    $path = app(UnduhTemplatePenduduk::class)->handle($manager);
    $rows = (new FastExcel)->import($path);
    $archive = new ZipArchive;
    expect($archive->open($path))->toBeTrue();
    $workbook = $archive->getFromName('xl/workbook.xml');
    $archive->close();

    expect($rows[0]['NIK'])->toBe('0000000000000001')
        ->and($rows[0]['Nama'])->toContain('FIKTIF')
        ->and($workbook)->toContain('Petunjuk');

    if (is_file($path)) {
        unlink($path);
    }
});

it('previews without writing, imports leading-zero identifiers as text, and skips a repeated import', function (): void {
    $manager = pendudukImportManager();
    $this->actingAs($manager);
    $rw = Rw::factory()->create(['nomor' => 3]);
    $rt = Rt::factory()->for($rw, 'rw')->create(['nomor' => 4]);

    $component = Livewire::test('pages::penduduk.index')
        ->call('openImport')
        ->set('importForm.file', pendudukImportXlsx([
            pendudukImportRow('0000000000000011', 'Penduduk Berawalan Nol', ['RW' => '3', 'RT' => '4']),
        ]))
        ->call('previewImport')
        ->assertHasNoErrors()
        ->assertSet('importPreview.counts.create', 1);

    expect(Penduduk::query()->where('nik', '0000000000000011')->exists())->toBeFalse();

    $component->call('confirmImport')->assertHasNoErrors();

    $imported = Penduduk::query()->where('nik', '0000000000000011')->firstOrFail();
    $importActivity = DB::table('activity_log')
        ->where('log_name', 'penduduk')
        ->where('description', 'Data penduduk diimpor')
        ->latest('id')
        ->first();

    expect($imported->nik)->toBe('0000000000000011')
        ->and($imported->rt_id)->toBe($rt->getKey())
        ->and(User::query()->count())->toBe(1)
        ->and($importActivity)->not->toBeNull()
        ->and((string) $importActivity?->properties)->not->toContain('0000000000000011')
        ->and((string) $importActivity?->properties)->not->toContain($imported->alamat);

    Livewire::test('pages::penduduk.index')
        ->call('openImport')
        ->set('importForm.file', pendudukImportXlsx([
            pendudukImportRow('0000000000000011', 'Penduduk Berawalan Nol', ['RW' => '3', 'RT' => '4']),
        ]))
        ->call('previewImport')
        ->assertSet('importPreview.counts.skip', 1)
        ->call('confirmImport')
        ->assertHasNoErrors();

    expect(Penduduk::query()->where('nik', '0000000000000011')->count())->toBe(1);
});

it('rejects duplicate NIKs in a file, invalid dates, and terminal status changes', function (): void {
    $manager = pendudukImportManager();
    $existing = Penduduk::factory()->create([
        'nik' => '3273010101010051',
        'nama' => 'Nama Sebelum Impor',
    ]);

    $this->actingAs($manager);

    $component = Livewire::test('pages::penduduk.index')
        ->call('openImport')
        ->set('importForm.file', pendudukImportCsv([
            pendudukImportRow('3273010101010051', 'Tidak Boleh Diganti'),
            pendudukImportRow('3273010101010051', 'Duplikat Dalam Berkas'),
            pendudukImportRow('3273010101010052', 'Tanggal Salah', ['Tanggal Lahir' => '2025-02-31']),
            pendudukImportRow('3273010101010054', 'Warga Asing', ['Warga Negara' => 'WNA']),
            pendudukImportRow('3273010101010055', 'Tanggal Masa Depan', ['Tanggal Lahir' => now()->addDay()->toDateString()]),
        ]))
        ->call('previewImport');

    $component->assertHasNoErrors()
        ->assertSet('importPreview.counts.rejected', 5)
        ->assertSee('3273••••••••0051')
        ->assertSee('NIK ini muncul lebih dari sekali dalam file.')
        ->assertSee('Tanggal lahir harus berformat YYYY-MM-DD atau DD/MM/YYYY.')
        ->assertSee('No. Paspor wajib diisi untuk WNA.')
        ->assertSee('Tanggal lahir tidak boleh di masa depan.')
        ->assertDontSee('3273010101010051');

    expect($existing->fresh()->nama)->toBe('Nama Sebelum Impor');

    $terminal = Penduduk::factory()->create([
        'nik' => '3273010101010053',
        'status' => 'pindah',
    ]);

    Livewire::test('pages::penduduk.index')
        ->call('openImport')
        ->set('importForm.mode', 'update')
        ->set('importForm.file', pendudukImportCsv([
            pendudukImportRow('3273010101010053', 'Penduduk Kembali', ['Status Penduduk' => 'aktif']),
        ]))
        ->call('previewImport')
        ->assertSet('importPreview.counts.rejected', 1)
        ->assertSee('Perubahan status pindah atau meninggal harus dilakukan melalui halaman Penduduk.');

    expect($terminal->fresh()->status->value)->toBe('pindah');
});

it('requires explicit update confirmation and never changes a linked account', function (): void {
    $manager = pendudukImportManager();
    $resident = Penduduk::factory()->create([
        'nik' => '3273010101010061',
        'nama' => 'Nama Lama',
    ]);
    $originalReligion = $resident->agama;
    $account = User::factory()->create();
    $account->forceFill([
        'penduduk_id' => $resident->getKey(),
        'nik' => $resident->nik,
    ])->save();
    $this->actingAs($manager);

    $component = Livewire::test('pages::penduduk.index')
        ->call('openImport')
        ->set('importForm.mode', 'update')
        ->set('importForm.file', pendudukImportCsv([
            pendudukImportRow($resident->nik, 'Nama Baru', ['Agama' => '']),
        ]))
        ->call('previewImport')
        ->assertSet('importPreview.counts.update', 1)
        ->assertHasNoErrors();

    $component->call('confirmImport', true)
        ->assertHasNoErrors();

    expect($resident->fresh()->nama)->toBe('Nama Baru')
        ->and($resident->fresh()->agama)->toBe($originalReligion)
        ->and($account->fresh()->nik)->toBe('3273010101010061')
        ->and($account->fresh()->penduduk_id)->toBe($resident->getKey());
});

it('provides a masked, formula-safe error workbook after importing valid rows', function (): void {
    $manager = pendudukImportManager();
    $existing = Penduduk::factory()->create(['nik' => '3273010101010101']);
    $this->actingAs($manager);

    $component = Livewire::test('pages::penduduk.index')
        ->call('openImport')
        ->set('importForm.file', pendudukImportCsv([
            pendudukImportRow($existing->nik, 'Duplicate row'),
            pendudukImportRow($existing->nik, 'Repeated row'),
            pendudukImportRow('3273010101010102', 'Valid row'),
        ]))
        ->call('previewImport')
        ->assertSet('importPreview.counts.rejected', 2)
        ->assertSet('importPreview.counts.valid', 1);

    $token = $component->get('importToken');
    $component->call('confirmImport')
        ->assertHasNoErrors()
        ->assertSee('Impor selesai.');

    $reportKey = 'penduduk:impor:laporan:'.$token;
    $report = Cache::get($reportKey);
    $report['errors'][0]['Nama'] = '=1+1';
    Cache::put($reportKey, $report, now()->addDay());

    $path = app(UnduhKesalahanImporPenduduk::class)->handle($manager, $token);
    $archive = new ZipArchive;
    expect($archive->open($path))->toBeTrue();
    $sheet = $archive->getFromName('xl/worksheets/sheet1.xml');
    $archive->close();

    expect($sheet)
        ->toContain('3273••••••••0101')
        ->toContain('=1+1')
        ->not->toContain('3273010101010101')
        ->not->toContain('<f');

    if (is_file($path)) {
        unlink($path);
    }
});

it('rejects mismatched file content, files over the size limit, and more than 2000 rows', function (): void {
    $manager = pendudukImportManager();
    $this->actingAs($manager);

    Livewire::test('pages::penduduk.index')
        ->call('openImport')
        ->set('importForm.file', UploadedFile::fake()->image('bukan-csv.csv'))
        ->call('previewImport')
        ->assertHasErrors(['importForm.file']);

    Livewire::test('pages::penduduk.index')
        ->call('openImport')
        ->set('importForm.file', UploadedFile::fake()->create('terlalu-besar.csv', 2049, 'text/csv'))
        ->call('previewImport')
        ->assertHasErrors(['importForm.file']);

    $rows = [];

    for ($index = 1; $index <= 2001; $index++) {
        $rows[] = pendudukImportRow(sprintf('%016d', $index), 'Penduduk '.$index);
    }

    Livewire::test('pages::penduduk.index')
        ->call('openImport')
        ->set('importForm.file', pendudukImportCsv($rows))
        ->call('previewImport')
        ->assertSet('importPreview.counts.rejected', 1)
        ->assertSee('Berkas melebihi batas maksimum 2.000 baris data.');
});

it('queues imports above 500 rows without placing source rows in the job payload', function (): void {
    $manager = pendudukImportManager();
    $this->actingAs($manager);
    Queue::fake([ImporPendudukJob::class]);

    $rows = [];

    for ($index = 1; $index <= 501; $index++) {
        $rows[] = pendudukImportRow(sprintf('%016d', $index + 2000), 'Warga '.$index);
    }

    $component = Livewire::test('pages::penduduk.index')
        ->call('openImport')
        ->set('importForm.file', pendudukImportCsv($rows))
        ->call('previewImport')
        ->assertSet('importPreview.counts.valid', 501)
        ->call('confirmImport')
        ->assertSet('importQueued', true)
        ->assertHasNoErrors();

    Queue::assertPushed(ImporPendudukJob::class, function (ImporPendudukJob $job) use ($manager): bool {
        return $job->userId === $manager->getKey()
            && preg_match('/\A[A-Za-z0-9]{48}\z/', $job->token) === 1;
    });

    expect(Penduduk::query()->count())->toBe(0);
});

it('exports only matching rows, masks NIK for viewers, escapes formulas, and audits without personal data', function (): void {
    $viewer = User::factory()->create();
    $viewer->givePermissionTo(Permission::findByName('penduduk.lihat', 'web'));
    $target = Penduduk::factory()->create([
        'nik' => '3273010101010071',
        'nama' => '=HYPERLINK("https://example.invalid","Warga")',
    ]);
    Penduduk::factory()->create([
        'nik' => '3273010101010072',
        'nama' => 'Warga Tidak Sesuai',
    ]);

    $path = app(EksporPenduduk::class)->handle($viewer, ['search' => '=HYPERLINK']);
    $rows = (new FastExcel)->import($path);
    $archive = new ZipArchive;
    expect($archive->open($path))->toBeTrue();
    $sheet = $archive->getFromName('xl/worksheets/sheet1.xml');
    $archive->close();

    expect($rows)->toHaveCount(1)
        ->and($rows[0]['NIK'])->toBe('3273••••••••0071')
        ->and($sheet)->toContain('=HYPERLINK(&quot;https://example.invalid&quot;,&quot;Warga&quot;)')
        ->and($sheet)->not->toContain('<f');

    $activity = DB::table('activity_log')->where('log_name', 'penduduk')->latest('id')->first();
    $properties = json_decode((string) $activity?->properties, true, flags: JSON_THROW_ON_ERROR);

    expect($activity)->not->toBeNull()
        ->and(json_encode($properties, JSON_THROW_ON_ERROR))->not->toContain('3273010101010071')
        ->and(json_encode($properties, JSON_THROW_ON_ERROR))->not->toContain($target->nama);

    $manager = pendudukImportManager();
    $managedPath = app(EksporPenduduk::class)->handle($manager, ['search' => '=HYPERLINK']);
    $managedRows = (new FastExcel)->import($managedPath);

    expect($managedRows[0]['NIK'])->toBe('3273010101010071');

    if (is_file($path)) {
        unlink($path);
    }
    if (is_file($managedPath)) {
        unlink($managedPath);
    }
});

it('serves exports only with the resident view permission', function (): void {
    $user = User::factory()->create();
    $user->givePermissionTo(Permission::findByName('penduduk.lihat', 'web'));
    Penduduk::factory()->create(['nik' => '3273010101010081']);
    $this->actingAs($user);

    Livewire::test('pages::penduduk.index')
        ->assertSee('method="POST"', escape: false)
        ->assertSee('action="'.route('penduduk.export').'"', escape: false);

    $this->post(route('penduduk.export'), ['status' => 'aktif'])
        ->assertOk()
        ->assertHeader('content-disposition');
});

it('rejects update mode without confirmation at the action boundary', function (): void {
    $manager = pendudukImportManager();
    $this->actingAs($manager);

    $component = Livewire::test('pages::penduduk.index')
        ->call('openImport')
        ->set('importForm.mode', 'update')
        ->set('importForm.file', pendudukImportCsv([
            pendudukImportRow('3273010101010091', 'Warga Baru'),
        ]))
        ->call('previewImport')
        ->assertSet('importPreview.counts.create', 1);

    $token = $component->get('importToken');
    expect(fn () => app(KonfirmasiImporPenduduk::class)
        ->handle($manager, $token, false))
        ->toThrow(ValidationException::class);

    expect(Penduduk::query()->where('nik', '3273010101010091')->exists())->toBeFalse();
});

function pendudukImportCsv(array $rows): UploadedFile
{
    $headers = [
        'NIK',
        'No. KK',
        'Nama',
        'Jenis Kelamin',
        'Tempat Lahir',
        'Tanggal Lahir',
        'Agama',
        'Pendidikan',
        'Pekerjaan',
        'Status Kawin',
        'Hubungan dengan KK',
        'Urutan dalam KK',
        'Warga Negara',
        'Nama Negara',
        'No. Paspor',
        'KITAS/KITAP',
        'Alamat',
        'RW',
        'RT',
        'Status Penduduk',
        'Tanggal Meninggal',
    ];
    $stream = fopen('php://temp', 'r+');
    fputcsv($stream, $headers);

    foreach ($rows as $row) {
        fputcsv($stream, array_map(static fn (string $header): string => (string) ($row[$header] ?? ''), $headers));
    }

    rewind($stream);
    $content = stream_get_contents($stream);
    fclose($stream);

    return UploadedFile::fake()->createWithContent('penduduk.csv', (string) $content);
}

function pendudukImportXlsx(array $rows): UploadedFile
{
    $temporaryPath = tempnam(sys_get_temp_dir(), 'penduduk-import-');

    if ($temporaryPath === false) {
        throw new RuntimeException('Unable to allocate a temporary spreadsheet path.');
    }

    unlink($temporaryPath);
    $spreadsheetPath = $temporaryPath.'.xlsx';

    (new FastExcel(new SheetCollection(['Penduduk' => collect($rows)])))
        ->stringValues()
        ->export($spreadsheetPath);

    $content = file_get_contents($spreadsheetPath);
    unlink($spreadsheetPath);

    if ($content === false) {
        throw new RuntimeException('Unable to read the generated test spreadsheet.');
    }

    return UploadedFile::fake()->createWithContent('penduduk.xlsx', $content);
}

function pendudukImportRow(string $nik, string $nama, array $overrides = []): array
{
    return array_replace([
        'NIK' => $nik,
        'No. KK' => '0000000000000022',
        'Nama' => $nama,
        'Jenis Kelamin' => 'L',
        'Tempat Lahir' => 'Bandung',
        'Tanggal Lahir' => '1990-01-01',
        'Agama' => 'Islam',
        'Pendidikan' => 'SMA/SMK/MA',
        'Pekerjaan' => 'Petani/Pekebun',
        'Status Kawin' => 'Belum Kawin',
        'Hubungan dengan KK' => 'Kepala Keluarga',
        'Urutan dalam KK' => '1',
        'Warga Negara' => 'WNI',
        'Nama Negara' => '',
        'No. Paspor' => '',
        'KITAS/KITAP' => '',
        'Alamat' => 'Alamat contoh',
        'RW' => '',
        'RT' => '',
        'Status Penduduk' => 'aktif',
        'Tanggal Meninggal' => '',
    ], $overrides);
}
