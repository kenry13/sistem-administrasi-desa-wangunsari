<?php

use App\Models\Pegawai;
use App\Models\PegawaiJabatan;
use App\Models\Penduduk;

test('pegawai factory creates an active employee with their resident and position', function () {
    $pegawai = Pegawai::factory()->create();

    $pegawai->load(['penduduk', 'jabatan']);

    expect($pegawai->is_aktif)->toBeTrue();
    expect($pegawai->penduduk)->toBeInstanceOf(Penduduk::class);
    expect($pegawai->jabatan)->toBeInstanceOf(PegawaiJabatan::class);
});
