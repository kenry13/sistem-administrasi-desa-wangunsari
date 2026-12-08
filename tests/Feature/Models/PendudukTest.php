<?php

use App\Enums\JenisKelamin;
use App\Models\Penduduk;
use App\Models\Rw;
use App\Models\User;

test('penduduk and user have a one-to-one relationship and penduduk enum casts', function () {
    $penduduk = Penduduk::factory()->create([
        'jenis_kelamin' => JenisKelamin::Perempuan,
    ]);
    $user = User::factory()->for($penduduk, 'penduduk')->create();

    $penduduk->load('user');
    $user->load('penduduk');

    expect($penduduk->jenis_kelamin)->toBe(JenisKelamin::Perempuan);
    expect($penduduk->user->is($user))->toBeTrue();
    expect($user->penduduk->is($penduduk))->toBeTrue();
});

test('audit columns record the authenticated creator and updater', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    $rw = Rw::factory()->create();
    $rw->update(['nomor' => $rw->nomor + 1]);

    expect($rw->created_by)->toBe($user->id);
    expect($rw->updated_by)->toBe($user->id);
});
