<?php

use App\Enums\JenisMutasi;
use App\Enums\RoleKode;
use App\Enums\StatusPenduduk;
use App\Enums\StatusSurat;
use App\Models\KetuaRt;
use App\Models\Penduduk;
use App\Models\PendudukMutasi;
use App\Models\Rt;
use App\Models\Rw;
use App\Models\Surat\Surat;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

beforeEach(function (): void {
    app(RolePermissionSeeder::class)->run();

    $this->administrator = User::factory()->create();
    $this->administrator->assignRole(RoleKode::Administrator->label());
    $this->actingAs($this->administrator);
});

it('allows only users with mutation viewing permission to open mutation pages', function (): void {
    $resident = User::factory()->create();
    $resident->assignRole(RoleKode::Penduduk->label());

    $this->actingAs($resident)
        ->get(route('mutasi.masuk'))
        ->assertForbidden();

    $this->get(route('mutasi.keluar'))
        ->assertForbidden();
});

it('creates a new resident and incoming mutation atomically', function (): void {
    $rw = Rw::factory()->create(['nomor' => 45]);
    $rt = Rt::factory()->for($rw, 'rw')->create(['nomor' => 2]);

    Livewire::test('pages::mutasi.masuk')
        ->call('openCreate')
        ->set('form.mode', 'baru')
        ->set('form.alamatAsal', 'Jalan Asal')
        ->set('form.tanggal', now()->subDay()->toDateString())
        ->set('form.alamat', 'Jalan Tujuan')
        ->set('form.rwId', $rw->getKey())
        ->set('form.rtId', $rt->getKey())
        ->set('form.keterangan', 'Pindah ke desa')
        ->set('pendudukForm.nik', '3273010101011001')
        ->set('pendudukForm.noKk', '3273010101011002')
        ->set('pendudukForm.nama', 'Warga Mutasi Masuk')
        ->set('pendudukForm.jenisKelamin', 'L')
        ->set('pendudukForm.tempatLahir', 'Bandung')
        ->set('pendudukForm.tanggalLahir', '1990-01-01')
        ->call('save')
        ->assertHasNoErrors();

    $penduduk = Penduduk::query()->where('nik', '3273010101011001')->firstOrFail();
    $mutasi = PendudukMutasi::query()->where('penduduk_id', $penduduk->getKey())->firstOrFail();

    expect($penduduk->status)->toBe(StatusPenduduk::Aktif)
        ->and($penduduk->rt_id)->toBe($rt->getKey())
        ->and($penduduk->alamat)->toBe('Jalan Tujuan')
        ->and($mutasi->jenis)->toBe(JenisMutasi::Masuk)
        ->and($mutasi->alamat)->toBe('Jalan Asal');
});

it('can link an existing resident for an incoming mutation', function (): void {
    $rw = Rw::factory()->create();
    $rt = Rt::factory()->for($rw, 'rw')->create();
    $resident = Penduduk::factory()->create([
        'rt_id' => null,
        'status' => StatusPenduduk::Pindah,
        'nik' => '3273010101011011',
    ]);

    Livewire::test('pages::mutasi.masuk')
        ->call('openCreate')
        ->set('form.mode', 'tautkan')
        ->call('pilihPenduduk', $resident->getKey())
        ->set('form.rwId', $rw->getKey())
        ->set('form.rtId', $rt->getKey())
        ->set('form.alamat', 'Alamat baru')
        ->set('form.alamatAsal', 'Alamat asal')
        ->set('form.tanggal', now()->subDay()->toDateString())
        ->call('save')
        ->assertHasNoErrors();

    expect($resident->fresh()->status)->toBe(StatusPenduduk::Aktif)
        ->and($resident->fresh()->rt_id)->toBe($rt->getKey())
        ->and(PendudukMutasi::query()->where('penduduk_id', $resident->getKey())->count())->toBe(1);
});

it('records a departure, deactivates the linked account, ends assignments, and preserves unrelated roles and letters', function (): void {
    $rw = Rw::factory()->create();
    $rt = Rt::factory()->for($rw, 'rw')->create();
    $resident = Penduduk::factory()->for($rt, 'rt')->create([
        'nik' => '3273010101011021',
        'status' => StatusPenduduk::Aktif,
    ]);
    $user = User::factory()->create();
    $user->forceFill([
        'penduduk_id' => $resident->getKey(),
        'nik' => $resident->nik,
        'is_active' => true,
    ])->save();
    $user->assignRole(RoleKode::Penduduk->label(), RoleKode::RukunTetangga->label());
    $assignment = KetuaRt::factory()->for($resident, 'penduduk')->for($rt, 'rt')->create([
        'mulai' => '2020-01-01',
        'is_aktif' => true,
    ]);
    $otherResident = Penduduk::factory()->for($rt, 'rt')->create();
    $letter = Surat::factory()->for($otherResident, 'pemohon')->menungguRt()->create([
        'rt_id' => $rt->getKey(),
        'rw_id' => $rw->getKey(),
    ]);

    expect(Surat::query()->untukPengguna($user)->whereKey($letter->getKey())->exists())->toBeTrue();

    $component = Livewire::test('pages::mutasi.keluar')
        ->call('openCreate')
        ->call('pilihPenduduk', $resident->getKey())
        ->set('form.tanggal', '2024-06-01')
        ->set('form.tujuan', 'Kota tujuan')
        ->set('form.keterangan', 'Pindah domisili')
        ->call('save')
        ->assertHasNoErrors()
        ->assertSet('showConfirmation', true);

    expect(PendudukMutasi::query()->where('penduduk_id', $resident->getKey())->exists())->toBeFalse();

    $component->call('confirmDeparture')
        ->assertHasNoErrors()
        ->assertSet('showConfirmation', false);

    expect($resident->fresh()->status)->toBe(StatusPenduduk::Pindah)
        ->and($user->fresh()->is_active)->toBeFalse()
        ->and($user->fresh()->hasRole(RoleKode::Penduduk->label()))->toBeTrue()
        ->and($user->fresh()->hasRole(RoleKode::RukunTetangga->label()))->toBeFalse()
        ->and($assignment->fresh()->is_aktif)->toBeFalse()
        ->and($assignment->fresh()->selesai->toDateString())->toBe('2024-06-01')
        ->and($letter->fresh()->status)->toBe(StatusSurat::MenungguRt)
        ->and(Surat::query()->untukPengguna($user->fresh())->whereKey($letter->getKey())->exists())->toBeFalse()
        ->and(PendudukMutasi::query()->where('penduduk_id', $resident->getKey())->value('jenis'))->toBe(JenisMutasi::Keluar);
});

it('filters incoming and outgoing mutation lists by their date period', function (): void {
    $first = Penduduk::factory()->create();
    $second = Penduduk::factory()->create();
    PendudukMutasi::query()->create([
        'penduduk_id' => $first->getKey(),
        'jenis' => JenisMutasi::Masuk,
        'tanggal' => '2024-01-05',
        'nama' => $first->nama,
        'alamat' => 'Alamat pertama',
    ]);
    PendudukMutasi::query()->create([
        'penduduk_id' => $second->getKey(),
        'jenis' => JenisMutasi::Masuk,
        'tanggal' => '2024-02-05',
        'nama' => $second->nama,
        'alamat' => 'Alamat kedua',
    ]);

    Livewire::test('pages::mutasi.masuk')
        ->set('tanggalMulai', '2024-02-01')
        ->set('tanggalAkhir', '2024-02-28')
        ->assertSee($second->nama)
        ->assertDontSee($first->nama);
});

it('does not include NIK or address in resident and mutation audit entries', function (): void {
    $resident = Penduduk::factory()->create([
        'nik' => '3273010101011031',
        'alamat' => 'Alamat Rahasia Penduduk',
    ]);

    Livewire::test('pages::penduduk.index')
        ->call('editPenduduk', $resident->getKey())
        ->set('form.nama', 'Nama Diperbarui')
        ->call('save')
        ->assertHasNoErrors();

    $incomingResident = Penduduk::factory()->create([
        'nik' => '3273010101011032',
        'alamat' => 'Alamat Domisili Rahasia',
    ]);

    Livewire::test('pages::mutasi.masuk')
        ->call('openCreate')
        ->set('form.mode', 'tautkan')
        ->call('pilihPenduduk', $incomingResident->getKey())
        ->set('form.rwId', $incomingResident->rt->rw_id)
        ->set('form.rtId', $incomingResident->rt_id)
        ->set('form.alamat', 'Alamat Domisili Rahasia')
        ->set('form.alamatAsal', 'Alamat Asal Rahasia')
        ->set('form.tanggal', now()->subDay()->toDateString())
        ->call('save')
        ->assertHasNoErrors();

    $logs = DB::table('activity_log')->get(['properties']);

    expect($logs)->not->toBeEmpty();

    foreach ($logs as $log) {
        expect((string) $log->properties)
            ->not->toContain('3273010101011031')
            ->not->toContain('Alamat Rahasia Penduduk')
            ->not->toContain('3273010101011032')
            ->not->toContain('Alamat Domisili Rahasia')
            ->not->toContain('Alamat Asal Rahasia');
    }
});
