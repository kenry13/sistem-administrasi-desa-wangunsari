<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PendudukSpreadsheetController;
use App\Http\Controllers\SuratLampiranController;
use App\Http\Controllers\SuratPdfController;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\Rules\Password;

Route::get('/', function () {
    return redirect()->route(auth()->check() ? 'dashboard' : 'login');
})->name('home');

Route::middleware('auth')->group(function (): void {
    Route::view('password/change', 'pages.auth.change-password')->name('password.change');

    Route::post('password/change', function (Request $request) {
        $validated = $request->validate([
            'current_password' => ['required', 'string', 'current_password'],
            'password' => ['required', 'string', Password::defaults(), 'confirmed'],
        ]);

        $user = $request->user();
        abort_unless($user instanceof User, 403);

        $user->forceFill([
            'password' => $validated['password'],
            'must_change_password' => false,
        ])->save();

        return redirect()->route('dashboard')->with('status', 'Kata sandi berhasil diperbarui.');
    })->name('password.change.update');

    Route::middleware('verified')->group(function (): void {
        Route::get('dashboard', DashboardController::class)
            ->middleware('permission:dashboard.lihat')
            ->name('dashboard');

        Route::livewire('surat/pengajuan', 'pages::surat.pengajuan')
            ->middleware('permission:surat.ajukan')
            ->name('surat.pengajuan');

        Route::get('surat/lampiran/{lampiran}', SuratLampiranController::class)
            ->middleware('permission:surat.ajukan|surat.proses-rt|surat.proses-rw|surat.proses-desa')
            ->name('surat.lampiran.tampil');

        Route::livewire('surat/pelacakan', 'pages::surat.pelacakan')
            ->middleware('permission:surat.lihat-sendiri')
            ->name('surat.pelacakan');

        Route::livewire('surat/antrean', 'pages::surat.antrean')
            ->middleware('permission:surat.proses-rt|surat.proses-rw|surat.proses-desa')
            ->name('surat.antrean');

        Route::livewire('surat/arsip', 'pages::surat.arsip')->name('surat.arsip');

        Route::get('surat/{surat}/pdf', SuratPdfController::class)->name('surat.pdf');

        Route::livewire('surat/{surat}', 'pages::surat.detail')->name('surat.show');

        Route::livewire('penduduk', 'pages::penduduk.index')
            ->middleware('permission:penduduk.lihat')
            ->name('penduduk.index');

        Route::livewire('penduduk/masuk', 'pages::mutasi.masuk')
            ->middleware('permission:mutasi.lihat')
            ->name('mutasi.masuk');

        Route::livewire('penduduk/keluar', 'pages::mutasi.keluar')
            ->middleware('permission:mutasi.lihat')
            ->name('mutasi.keluar');

        Route::get('penduduk/impor/template', [PendudukSpreadsheetController::class, 'template'])
            ->middleware('permission:penduduk.kelola')
            ->name('penduduk.import.template');

        Route::get('penduduk/impor/{token}/kesalahan', [PendudukSpreadsheetController::class, 'errors'])
            ->middleware('permission:penduduk.kelola')
            ->name('penduduk.import.errors');

        Route::post('penduduk/ekspor', [PendudukSpreadsheetController::class, 'export'])
            ->middleware('permission:penduduk.lihat')
            ->name('penduduk.export');

        Route::livewire('penduduk/{penduduk}', 'pages::penduduk.show')
            ->middleware('permission:penduduk.lihat')
            ->name('penduduk.show');

        Route::livewire('pegawai', 'pages::pegawai.index')
            ->middleware('permission:pegawai.kelola')
            ->name('pegawai.index');

        Route::livewire('wilayah', 'pages::wilayah.index')
            ->middleware('permission:wilayah.kelola')
            ->name('wilayah.index');

        Route::livewire('pengaturan', 'pages::settings.pengaturan-desa')
            ->middleware('permission:pengaturan.kelola')
            ->name('pengaturan.index');

        Route::view('laporan', 'pages.placeholder', [
            'title' => 'Laporan',
        ])->middleware('permission:laporan.lihat')->name('laporan.index');

        Route::livewire('pengguna', 'pages::pengguna.index')
            ->middleware('permission:pengguna.kelola')
            ->name('pengguna.index');

        Route::livewire('pengguna/akses', 'pages::pengguna.akses')
            ->middleware('permission:akses.kelola')
            ->name('akses.index');
    });
});

require __DIR__.'/settings.php';
