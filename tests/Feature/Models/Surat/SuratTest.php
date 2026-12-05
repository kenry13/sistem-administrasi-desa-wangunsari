<?php

use App\Enums\JenisSurat;
use App\Enums\StatusSurat;
use App\Models\KetuaRt;
use App\Models\KetuaRw;
use App\Models\Penduduk;
use App\Models\Rt;
use App\Models\Rw;
use App\Models\Surat\Surat;
use App\Models\Surat\SuratPihak;
use App\Models\Surat\SuratTracking;
use App\Models\User;

test('surat relates to pemohon, tracking, and parties and casts enum fields', function () {
    $pemohon = Penduduk::factory()->create();
    $surat = Surat::factory()->untukPemohon($pemohon)->create();
    $tracking = SuratTracking::factory()->for($surat)->create();
    $pihak = SuratPihak::factory()->for($surat)->create();

    $surat->load(['pemohon', 'trackings', 'pihaks']);

    expect($surat->jenis)->toBe(JenisSurat::Keterangan);
    expect($surat->status)->toBe(StatusSurat::Draft);
    expect($surat->pemohon->is($pemohon))->toBeTrue();
    expect($surat->trackings->sole()->is($tracking))->toBeTrue();
    expect($surat->pihaks->sole()->is($pihak))->toBeTrue();
});

test('penduduk only sees their own surat', function () {
    $pemohon = Penduduk::factory()->create();
    $otherPemohon = Penduduk::factory()->create();
    $user = User::factory()->penduduk()->for($pemohon, 'penduduk')->create();
    $ownSurat = Surat::factory()->untukPemohon($pemohon)->create();
    Surat::factory()->untukPemohon($otherPemohon)->create();

    $visibleIds = Surat::query()->untukPengguna($user)->pluck('id')->all();

    expect($visibleIds)->toBe([$ownSurat->id]);
});

test('rt chair only sees surat in their active rt', function () {
    $rw = Rw::factory()->create();
    $rtA = Rt::factory()->for($rw)->create();
    $rtB = Rt::factory()->for($rw)->create();
    $chair = Penduduk::factory()->for($rtA)->create();
    KetuaRt::factory()->create([
        'rt_id' => $rtA->id,
        'penduduk_id' => $chair->id,
        'is_aktif' => true,
    ]);
    $user = User::factory()->rukunTetangga()->for($chair, 'penduduk')->create();
    $suratA = Surat::factory()->untukPemohon(Penduduk::factory()->for($rtA)->create())->create();
    Surat::factory()->untukPemohon(Penduduk::factory()->for($rtB)->create())->create();

    $visibleIds = Surat::query()->untukPengguna($user)->pluck('id')->all();

    expect($visibleIds)->toBe([$suratA->id]);
});

test('inactive rt chair does not see their rt surat', function () {
    $rw = Rw::factory()->create();
    $rt = Rt::factory()->for($rw)->create();
    $chair = Penduduk::factory()->for($rt)->create();
    KetuaRt::factory()->create([
        'rt_id' => $rt->id,
        'penduduk_id' => $chair->id,
        'is_aktif' => false,
    ]);
    $user = User::factory()->rukunTetangga()->for($chair, 'penduduk')->create();
    Surat::factory()->untukPemohon(Penduduk::factory()->for($rt)->create())->create();

    expect(Surat::query()->untukPengguna($user)->exists())->toBeFalse();
});

test('rw chair sees surat from every rt under their rw', function () {
    $rw = Rw::factory()->create();
    $rtA = Rt::factory()->for($rw)->create();
    $rtB = Rt::factory()->for($rw)->create();
    $chair = Penduduk::factory()->for($rtA)->create();
    KetuaRw::factory()->create([
        'rw_id' => $rw->id,
        'penduduk_id' => $chair->id,
        'is_aktif' => true,
    ]);
    $user = User::factory()->rukunWarga()->for($chair, 'penduduk')->create();
    $suratA = Surat::factory()->untukPemohon(Penduduk::factory()->for($rtA)->create())->create();
    $suratB = Surat::factory()->untukPemohon(Penduduk::factory()->for($rtB)->create())->create();
    Surat::factory()->create();

    $visibleIds = Surat::query()->untukPengguna($user)->pluck('id')->all();

    expect($visibleIds)->toHaveCount(2);
    expect($visibleIds)->toContain($suratA->id, $suratB->id);
});

test('desa and administrator users see all surat', function () {
    $surats = Surat::factory()->count(3)->create();
    $desaUser = User::factory()->pihakDesa()->create();
    $adminUser = User::factory()->administrator()->create();

    $desaVisibleIds = Surat::query()->untukPengguna($desaUser)->pluck('id')->all();
    $adminVisibleIds = Surat::query()->untukPengguna($adminUser)->pluck('id')->all();

    expect($desaVisibleIds)->toHaveCount($surats->count());
    expect($adminVisibleIds)->toBe($desaVisibleIds);
});

test('users without a matching role see no surat', function () {
    Surat::factory()->create();
    $user = User::factory()->create();

    expect(Surat::query()->untukPengguna($user)->exists())->toBeFalse();
});

test('status surat exposes its Indonesian label, stage, finality, and badge color', function () {
    $expected = [
        'draft' => ['Draf', 'zinc', 'penduduk', false],
        'menunggu_rt' => ['Menunggu persetujuan RT', 'blue', 'rt', false],
        'menunggu_rw' => ['Menunggu persetujuan RW', 'indigo', 'rw', false],
        'menunggu_desa' => ['Menunggu persetujuan Desa', 'violet', 'desa', false],
        'diproses_desa' => ['Diproses Desa', 'purple', 'desa', false],
        'perlu_perbaikan' => ['Perlu perbaikan', 'amber', 'penduduk', false],
        'selesai' => ['Selesai', 'green', 'selesai', false],
        'diserahkan' => ['Diserahkan', 'emerald', 'selesai', true],
        'dibatalkan' => ['Dibatalkan', 'red', 'selesai', true],
    ];

    foreach (StatusSurat::cases() as $status) {
        expect([
            $status->label(),
            $status->warna(),
            $status->tahap(),
            $status->isFinal(),
        ])->toBe($expected[$status->value]);
    }
});

test('a user with penduduk and rt roles sees the union of their scopes', function () {
    $rw = Rw::factory()->create();
    $rt = Rt::factory()->for($rw)->create();
    $chair = Penduduk::factory()->for($rt)->create();
    KetuaRt::factory()->create([
        'rt_id' => $rt->id,
        'penduduk_id' => $chair->id,
        'is_aktif' => true,
    ]);
    $user = User::factory()
        ->penduduk()
        ->rukunTetangga()
        ->for($chair, 'penduduk')
        ->create();
    $ownSurat = Surat::factory()->untukPemohon($chair)->create();
    $rtSurat = Surat::factory()->untukPemohon(Penduduk::factory()->for($rt)->create())->create();

    $visibleIds = Surat::query()->untukPengguna($user)->pluck('id')->all();

    expect($visibleIds)->toContain($ownSurat->id, $rtSurat->id);
    expect($visibleIds)->toHaveCount(2);
});
