<?php

use App\Enums\RoleKode;
use App\Models\KetuaRt;
use App\Models\KetuaRw;
use App\Models\Penduduk;
use App\Models\Rt;
use App\Models\Rw;
use App\Models\Surat\Surat;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

beforeEach(function (): void {
    app(RolePermissionSeeder::class)->run();
});

it('forbids users without wilayah permission and renders the managed region list', function (): void {
    $resident = User::factory()->create();
    $resident->assignRole(RoleKode::Penduduk->label());

    $this->actingAs($resident)
        ->get(route('wilayah.index'))
        ->assertForbidden();

    $administrator = User::factory()->create();
    $administrator->assignRole(RoleKode::Administrator->label());

    $rw = Rw::factory()->create(['nomor' => 55]);
    $rt = Rt::factory()->for($rw, 'rw')->create(['nomor' => 1]);
    Penduduk::factory()->for($rt, 'rt')->count(2)->create();
    $emptyRw = Rw::factory()->create(['nomor' => 56]);

    $this->actingAs($administrator)
        ->get(route('wilayah.index'))
        ->assertOk()
        ->assertSee('RW 55')
        ->assertSee('Daftar RW')
        ->assertSee('2');

    $tableHtml = Livewire::test('pages::wilayah.index')->html();

    preg_match('/<tr[^>]*>.*?RW 55.*?<\/tr>/s', $tableHtml, $rwRow);
    preg_match('/<tr[^>]*>.*?RW '.$emptyRw->nomor.'.*?<\/tr>/s', $tableHtml, $emptyRwRow);

    expect(preg_replace('/\s+/', ' ', strip_tags($rwRow[0] ?? '')))
        ->toContain('RW 55 1 2')
        ->and(preg_replace('/\s+/', ' ', strip_tags($emptyRwRow[0] ?? '')))
        ->toContain('RW 56 0 0');
});

it('renders table edge padding and stacks the region panels below xl', function (): void {
    $administrator = User::factory()->create();
    $administrator->assignRole(RoleKode::Administrator->label());
    $this->actingAs($administrator);

    Livewire::test('pages::wilayah.index')
        ->assertSee('[&_th:first-child]:!ps-4', false)
        ->assertSee('[&_td:first-child]:!ps-4', false)
        ->assertSee('[&_th:last-child]:!pe-4', false)
        ->assertSee('[&_td:last-child]:!pe-4', false)
        ->assertSee('xl:grid-cols-2', false);
});

it('enforces unique RW numbers and RT numbers within their RW', function (): void {
    $administrator = User::factory()->create();
    $administrator->assignRole(RoleKode::Administrator->label());
    $this->actingAs($administrator);

    $rw = Livewire::test('pages::wilayah.index')
        ->call('openCreateRw')
        ->set('rwForm.nomor', '51')
        ->call('saveRw')
        ->assertHasNoErrors();

    $rwId = Rw::query()->where('nomor', 51)->value('id');

    $rw->call('openCreateRw')
        ->set('rwForm.nomor', '51')
        ->call('saveRw')
        ->assertHasErrors(['rwForm.nomor']);

    $rw->call('selectRw', $rwId)
        ->call('openCreateRt')
        ->set('rtForm.nomor', '1')
        ->set('rtForm.namaDaerah', 'Cempaka')
        ->call('saveRt')
        ->assertHasNoErrors();

    $rw->call('openCreateRt')
        ->set('rtForm.nomor', '1')
        ->call('saveRt')
        ->assertHasErrors(['rtForm.nomor']);

    $otherRw = Rw::factory()->create(['nomor' => 52]);

    $rw->call('selectRw', $otherRw->getKey())
        ->call('openCreateRt')
        ->set('rtForm.nomor', '1')
        ->call('saveRt')
        ->assertHasNoErrors();

    expect(Rt::query()->where('nomor', 1)->count())->toBe(2);
});

it('blocks deleting referenced regions and permits deleting an empty RT', function (): void {
    $administrator = User::factory()->create();
    $administrator->assignRole(RoleKode::Administrator->label());
    $this->actingAs($administrator);

    $rw = Rw::factory()->create(['nomor' => 60]);
    $rtWithResident = Rt::factory()->for($rw, 'rw')->create(['nomor' => 1]);
    $resident = Penduduk::factory()->for($rtWithResident, 'rt')->create();
    $resident->delete();

    $rtWithLetter = Rt::factory()->for($rw, 'rw')->create(['nomor' => 2]);
    $letter = Surat::factory()->create(['rt_id' => $rtWithLetter->getKey(), 'rw_id' => $rw->getKey()]);
    $letter->delete();

    $rtWithChairHistory = Rt::factory()->for($rw, 'rw')->create(['nomor' => 3]);
    $formerChair = Penduduk::factory()->for($rtWithChairHistory, 'rt')->create();
    KetuaRt::factory()->create([
        'rt_id' => $rtWithChairHistory->getKey(),
        'penduduk_id' => $formerChair->getKey(),
        'is_aktif' => false,
        'mulai' => '2024-01-01',
        'selesai' => '2024-12-31',
    ]);

    $emptyRt = Rt::factory()->for($rw, 'rw')->create(['nomor' => 4]);

    Livewire::test('pages::wilayah.index')
        ->call('requestDeleteRw', $rw->getKey())
        ->call('confirmDeletion')
        ->assertHasErrors(['rw']);

    foreach ([$rtWithResident, $rtWithLetter, $rtWithChairHistory] as $referencedRt) {
        Livewire::test('pages::wilayah.index')
            ->call('selectRw', $rw->getKey())
            ->call('requestDeleteRt', $referencedRt->getKey())
            ->call('confirmDeletion')
            ->assertHasErrors(['rt']);
    }

    Livewire::test('pages::wilayah.index')
        ->call('selectRw', $rw->getKey())
        ->call('requestDeleteRt', $emptyRt->getKey())
        ->call('confirmDeletion')
        ->assertHasNoErrors();

    $this->assertModelExists($rw);
    $this->assertDatabaseMissing('rts', ['id' => $emptyRt->getKey()]);
});

it('replaces active leaders, validates residency, synchronizes roles, and preserves surat scope', function (): void {
    $administrator = User::factory()->create();
    $administrator->assignRole(RoleKode::Administrator->label());
    $this->actingAs($administrator);

    $rw = Rw::factory()->create(['nomor' => 70]);
    $rt = Rt::factory()->for($rw, 'rw')->create(['nomor' => 1]);
    $rtLain = Rt::factory()->for($rw, 'rw')->create(['nomor' => 2]);
    $pendudukLama = Penduduk::factory()->for($rt, 'rt')->create(['nik' => '3201010101010701']);
    $pendudukBaru = Penduduk::factory()->for($rt, 'rt')->create(['nik' => '3201010101010702']);
    $pendudukLain = Penduduk::factory()->for($rtLain, 'rt')->create();
    $akunLama = User::factory()->create();
    $akunLama->forceFill(['penduduk_id' => $pendudukLama->getKey()])->save();
    $akunLama->assignRole(RoleKode::Penduduk->label());
    $akunBaru = User::factory()->create();
    $akunBaru->forceFill(['penduduk_id' => $pendudukBaru->getKey()])->save();
    $akunBaru->assignRole(RoleKode::Penduduk->label());
    $pengaju = Penduduk::factory()->for($rtLain, 'rt')->create();
    $surat = Surat::factory()->create([
        'pemohon_id' => $pengaju->getKey(),
        'rt_id' => $rt->getKey(),
        'rw_id' => $rw->getKey(),
    ]);

    $component = Livewire::test('pages::wilayah.index')
        ->call('selectRw', $rw->getKey())
        ->call('selectRt', $rt->getKey())
        ->set('ketuaRtForm.pendudukId', (string) $pendudukLama->getKey())
        ->set('ketuaRtForm.mulai', '2025-01-01')
        ->call('assignRtLeader')
        ->assertHasNoErrors();

    expect($akunLama->fresh()->hasRole(RoleKode::RukunTetangga->label()))->toBeTrue()
        ->and(Surat::query()->untukPengguna($akunLama)->whereKey($surat->getKey())->exists())->toBeTrue();

    $component
        ->set('ketuaRtForm.pendudukId', (string) $pendudukBaru->getKey())
        ->set('ketuaRtForm.mulai', '2025-02-01')
        ->call('assignRtLeader')
        ->assertHasNoErrors();

    $riwayatRtLama = KetuaRt::query()->where('rt_id', $rt->getKey())->where('penduduk_id', $pendudukLama->getKey())->firstOrFail();

    expect($riwayatRtLama->is_aktif)->toBeFalse()
        ->and($riwayatRtLama->selesai?->toDateString())->toBe('2025-02-01')
        ->and($akunLama->fresh()->hasRole(RoleKode::RukunTetangga->label()))->toBeFalse()
        ->and($akunLama->fresh()->hasRole(RoleKode::Penduduk->label()))->toBeTrue()
        ->and($akunBaru->fresh()->hasRole(RoleKode::RukunTetangga->label()))->toBeTrue()
        ->and($akunBaru->fresh()->hasRole(RoleKode::Penduduk->label()))->toBeTrue()
        ->and(KetuaRt::query()->where('rt_id', $rt->getKey())->where('is_aktif', true)->count())->toBe(1)
        ->and(Surat::query()->untukPengguna($akunLama)->whereKey($surat->getKey())->exists())->toBeFalse()
        ->and(Surat::query()->untukPengguna($akunBaru)->whereKey($surat->getKey())->exists())->toBeTrue();

    $component
        ->call('selectRw', $rw->getKey())
        ->set('ketuaRwForm.pendudukId', (string) $pendudukLama->getKey())
        ->set('ketuaRwForm.mulai', '2025-03-01')
        ->call('assignRwLeader')
        ->assertHasNoErrors();

    $akunBaru->assignRole(RoleKode::Administrator->label());

    $component
        ->set('ketuaRwForm.pendudukId', (string) $pendudukBaru->getKey())
        ->set('ketuaRwForm.mulai', '2025-04-01')
        ->call('assignRwLeader')
        ->assertHasNoErrors();

    $riwayatRwLama = KetuaRw::query()->where('rw_id', $rw->getKey())->where('penduduk_id', $pendudukLama->getKey())->firstOrFail();

    expect($riwayatRwLama->is_aktif)->toBeFalse()
        ->and($riwayatRwLama->selesai?->toDateString())->toBe('2025-04-01')
        ->and($akunLama->fresh()->hasRole(RoleKode::RukunWarga->label()))->toBeFalse()
        ->and($akunBaru->fresh()->hasRole(RoleKode::RukunWarga->label()))->toBeTrue()
        ->and($akunBaru->fresh()->hasRole(RoleKode::Administrator->label()))->toBeTrue()
        ->and($akunBaru->fresh()->hasRole(RoleKode::Penduduk->label()))->toBeTrue()
        ->and(KetuaRw::query()->where('rw_id', $rw->getKey())->where('is_aktif', true)->count())->toBe(1);

    $activeKetuaRw = KetuaRw::query()->where('rw_id', $rw->getKey())->where('is_aktif', true)->firstOrFail();

    $component
        ->call('requestEndKetuaRw', $activeKetuaRw->getKey())
        ->set('ketuaRwForm.selesai', '2025-05-01')
        ->call('confirmEndKetua')
        ->assertHasNoErrors();

    expect($akunBaru->fresh()->hasRole(RoleKode::RukunWarga->label()))->toBeFalse()
        ->and($akunBaru->fresh()->hasRole(RoleKode::Administrator->label()))->toBeTrue()
        ->and($akunBaru->fresh()->hasRole(RoleKode::Penduduk->label()))->toBeTrue();

    $serializedActivities = DB::table('activity_log')
        ->get(['properties', 'attribute_changes'])
        ->map(fn (object $activity): string => (string) $activity->properties.' '.(string) $activity->attribute_changes)
        ->implode(' ');

    expect($serializedActivities)
        ->not->toContain($pendudukLama->nik)
        ->not->toContain($pendudukBaru->nik)
        ->not->toContain($pendudukLain->nik);
});

it('rejects a leader who does not live in the assigned RT or RW', function (): void {
    $administrator = User::factory()->create();
    $administrator->assignRole(RoleKode::Administrator->label());
    $this->actingAs($administrator);

    $rw = Rw::factory()->create(['nomor' => 80]);
    $otherRw = Rw::factory()->create(['nomor' => 81]);
    $rt = Rt::factory()->for($rw, 'rw')->create(['nomor' => 1]);
    $otherRt = Rt::factory()->for($otherRw, 'rw')->create(['nomor' => 1]);
    $outsider = Penduduk::factory()->for($otherRt, 'rt')->create();

    Livewire::test('pages::wilayah.index')
        ->call('selectRw', $rw->getKey())
        ->call('selectRt', $rt->getKey())
        ->set('ketuaRtForm.pendudukId', (string) $outsider->getKey())
        ->set('ketuaRtForm.mulai', '2025-01-01')
        ->call('assignRtLeader')
        ->assertHasErrors(['ketuaRtForm.pendudukId']);

    Livewire::test('pages::wilayah.index')
        ->call('selectRw', $rw->getKey())
        ->set('ketuaRwForm.pendudukId', (string) $outsider->getKey())
        ->set('ketuaRwForm.mulai', '2025-01-01')
        ->call('assignRwLeader')
        ->assertHasErrors(['ketuaRwForm.pendudukId']);

    expect(KetuaRt::query()->count())->toBe(0)
        ->and(KetuaRw::query()->count())->toBe(0);
});
