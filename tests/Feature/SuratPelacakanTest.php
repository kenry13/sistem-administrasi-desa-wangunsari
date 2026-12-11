<?php

use App\Enums\StatusSurat;
use App\Models\Penduduk;
use App\Models\Surat\Surat;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Livewire\Livewire;

beforeEach(function (): void {
    app(RolePermissionSeeder::class)->run();
});

it('lists a resident applications and letters addressed to them only', function (): void {
    $pemohon = Penduduk::factory()->create();
    $anggotaKeluarga = Penduduk::factory()->create([
        'no_kk' => $pemohon->no_kk,
        'hub_dgn_kk' => 'Anggota Keluarga',
        'hub_dgn_kk_urutan' => 2,
    ]);
    $user = User::factory()->penduduk()->for($pemohon, 'penduduk')->create();

    $suratKeluarga = Surat::factory()->untukPemohon($pemohon)->menungguRt()->create([
        'untuk_penduduk_id' => $anggotaKeluarga->getKey(),
        'untuk_nama' => $anggotaKeluarga->nama,
        'no_resi' => 'WS-KELUARGA0001',
        'diajukan_at' => now(),
    ]);
    $suratUntukWarga = Surat::factory()->untukPemohon(Penduduk::factory()->create())->menungguRw()->create([
        'untuk_penduduk_id' => $pemohon->getKey(),
        'untuk_nama' => $pemohon->nama,
        'no_resi' => 'WS-UNTUKWARGA01',
        'diajukan_at' => now(),
    ]);
    $suratOrangLain = Surat::factory()->untukPemohon(Penduduk::factory()->create())->menungguRt()->create([
        'no_resi' => 'WS-ORANGLAIN001',
        'diajukan_at' => now(),
    ]);

    Livewire::actingAs($user)
        ->test('pages::surat.pelacakan')
        ->assertSee($suratKeluarga->no_resi)
        ->assertSee($suratUntukWarga->no_resi)
        ->assertDontSee($suratOrangLain->no_resi)
        ->set('nomorResi', 'WS-ORANGLAIN001')
        ->call('terapkanFilter')
        ->assertDontSee($suratOrangLain->no_resi)
        ->assertSee('Belum ada surat');
});

it('filters only the resident letters by status and searches by receipt number', function (): void {
    $pemohon = Penduduk::factory()->create();
    $user = User::factory()->penduduk()->for($pemohon, 'penduduk')->create();
    $menungguRt = Surat::factory()->untukPemohon($pemohon)->menungguRt()->create([
        'no_resi' => 'WS-STATUSRT0001',
        'diajukan_at' => now(),
    ]);
    $perbaikan = Surat::factory()->untukPemohon($pemohon)->perluPerbaikan()->create([
        'no_resi' => 'WS-STATUSFIX001',
        'diajukan_at' => now(),
    ]);
    $suratOrangLain = Surat::factory()
        ->untukPemohon(Penduduk::factory()->create())
        ->status(StatusSurat::MenungguRt)
        ->create([
            'no_resi' => 'WS-RESIORANGLAIN',
            'diajukan_at' => now(),
        ]);

    Livewire::actingAs($user)
        ->test('pages::surat.pelacakan')
        ->set('status', StatusSurat::PerluPerbaikan->value)
        ->set('nomorResi', 'WS-STATUSFIX')
        ->call('terapkanFilter')
        ->assertSee($perbaikan->no_resi)
        ->assertDontSee($menungguRt->no_resi)
        ->assertDontSee($suratOrangLain->no_resi);
});
