# SID Wangunsari — Sistem Administrasi Desa

SID Wangunsari adalah aplikasi internal untuk mendukung administrasi Pemerintah Desa Wangunsari. Website profil desa untuk masyarakat merupakan aplikasi terpisah.

## Status proyek

Proyek saat ini masih berupa fondasi aplikasi. Fitur yang sudah tersedia mencakup:

- Login, logout, reset kata sandi, dan autentikasi dua faktor.
- Dashboard awal yang masih berupa placeholder.
- Pengaturan profil, kata sandi, tampilan, dan penghapusan akun.

Modul data penduduk, kartu keluarga, mutasi, surat-menyurat, pelayanan, bantuan sosial, inventaris, dan laporan **belum diimplementasikan**. Daftar tersebut merupakan arah pengembangan, bukan fitur yang sudah dapat digunakan. Skema basis data saat ini masih berisi tabel dasar Laravel untuk pengguna, sesi, cache, dan antrean; belum ada tabel domain administrasi desa maupun sistem role dan hak akses.

Registrasi publik juga belum diaktifkan. Saat ini belum tersedia alur khusus untuk membuat dan mengelola akun perangkat desa.

## Tech stack

| Komponen | Teknologi / versi minimum |
|---|---|
| Bahasa server | PHP `^8.3` |
| Framework | Laravel `^13.17` |
| UI reaktif | Livewire `^4.1` |
| Autentikasi | Laravel Fortify `^1.37.2` |
| Komponen UI | Flux UI `^2.13.1` |
| CSS | Tailwind CSS `^4.0.7` |
| Build aset | Vite Plus dan Laravel Vite Plugin |
| Basis data yang dipilih | MySQL (`.env.example`); MariaDB juga didukung |
| Pengujian | Pest `^5.3` |

Untuk pengembangan lokal di Windows, **Laragon dengan MySQL atau MariaDB** merupakan pilihan yang praktis. Laragon adalah rekomendasi lingkungan lokal, bukan dependensi aplikasi; aplikasi Laravel juga dapat dijalankan di lingkungan lain yang menyediakan PHP, Composer, Node.js, dan basis data yang sesuai.

Catatan database: `.env.example` proyek ini menggunakan MySQL pada `127.0.0.1:3306`. Konfigurasi Laravel juga mendukung MariaDB. Jika `DB_CONNECTION` tidak disetel, konfigurasi Laravel menggunakan SQLite sebagai nilai bawaan.

## Prasyarat

- PHP 8.3 atau lebih baru.
- Composer 2.
- Node.js dan npm.
- MySQL atau MariaDB (untuk konfigurasi yang disarankan).
- Ekstensi PHP `pdo_mysql` saat menggunakan MySQL/MariaDB.
- Git.

Periksa instalasi:

```bash
php -v
composer -V
node -v
npm -v
mysql --version
```

## Menjalankan di Windows dengan Laragon

1. Jalankan MySQL/MariaDB dari Laragon.
2. Clone repository dan buka terminal di direktori proyek:

   ```bash
   git clone <url-repository> sid-wangunsari
   cd sid-wangunsari
   ```

3. Pasang dependensi PHP dan JavaScript:

   ```bash
   composer install
   npm install
   ```

4. Salin `.env.example` menjadi `.env`, lalu buat application key. Di PowerShell:

   ```powershell
   if (-not (Test-Path .env)) {
       Copy-Item .env.example .env
       php artisan key:generate
   }
   ```

   Jika `.env` sudah ada, jangan menimpanya atau mengganti `APP_KEY`; cukup periksa dan sesuaikan nilai konfigurasi yang diperlukan.

5. Buat basis data kosong bernama `sid_wangunsari` melalui phpMyAdmin/HeidiSQL atau jalankan SQL berikut:

   ```sql
   CREATE DATABASE sid_wangunsari
       CHARACTER SET utf8mb4
       COLLATE utf8mb4_unicode_ci;
   ```

6. Pastikan konfigurasi koneksi di `.env` sesuai dengan MySQL/MariaDB Laragon:

   ```dotenv
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=sid_wangunsari
   DB_USERNAME=root
   DB_PASSWORD=
   ```

   Sesuaikan nama pengguna dan kata sandi bila instalasi lokal Anda tidak menggunakan nilai tersebut.

7. Jalankan migrasi:

   ```bash
   php artisan migrate
   ```

   Untuk membuat akun data uji lokal, jalankan `php artisan db:seed`. Seeder saat ini membuat `test@example.com` dengan kata sandi `password`; kredensial ini hanya untuk pengembangan lokal dan tidak boleh digunakan di server publik atau produksi.

8. Jalankan aplikasi dan Vite di dua terminal:

   ```bash
   php artisan serve
   ```

   ```bash
   npm run dev
   ```

   Buka <http://localhost:8000>.

## Build aset dan pengujian

Build aset untuk produksi:

```bash
npm run build
```

Jalankan pengujian:

```bash
php artisan test
```

## Impor dan ekspor penduduk

Impor di atas 500 baris berjalan melalui antrean database. Untuk pengembangan lokal, jalankan worker dan scheduler di terminal terpisah:

```bash
php artisan queue:work --tries=3 --timeout=300
```

```bash
php artisan schedule:work
```

Scheduler menghapus berkas impor privat yang berumur lebih dari 24 jam dan berkas unduhan sementara yang berumur lebih dari satu jam. Di server, pastikan worker antrean tetap berjalan dan jalankan `php artisan schedule:run` setiap menit melalui scheduler sistem. Jangan arahkan disk berkas privat ke penyimpanan publik.

## Perintah yang sering digunakan

| Perintah | Fungsi |
|---|---|
| `php artisan migrate` | Menjalankan migrasi yang belum diterapkan |
| `php artisan db:seed` | Membuat data uji dari seeder (khusus lokal) |
| `php artisan migrate:fresh --seed` | Menghapus semua tabel lalu migrasi dan seed ulang; hanya untuk database lokal |
| `php artisan optimize:clear` | Membersihkan cache Laravel |
| `php artisan test` | Menjalankan pengujian |
| `npm run dev` | Menjalankan Vite dalam mode pengembangan |
| `npm run build` | Membuat build aset produksi |

## Arah pengembangan

1. Menyelesaikan kebutuhan akun, role, dan hak akses perangkat desa.
2. Data wilayah, penduduk, dan kartu keluarga.
3. Pencatatan mutasi penduduk serta kelahiran dan kematian.
4. Pengelolaan surat dan pelayanan masyarakat.
5. Bantuan sosial, inventaris desa, dan laporan.

Urutan dan cakupan fitur dapat berubah mengikuti kebutuhan desa.

## Keamanan dan data

- Data kependudukan bersifat sensitif. Sebelum mengelola data nyata, implementasikan dan uji otorisasi berbasis role serta batasi akses sesuai tugas pengguna.
- Jangan gunakan akun seeder, `APP_DEBUG=true`, atau konfigurasi kredensial lokal di server yang dapat diakses publik.
- Jangan commit `.env`, data penduduk asli, kredensial, atau file backup basis data.
- Gunakan kata sandi basis data yang kuat dan siapkan backup berkala sebelum aplikasi dipakai untuk operasional.

## Kesimpulan

Fondasi teknis proyek adalah Laravel 13 dan PHP 8.3+, dengan Livewire 4, Fortify, Flux UI, Tailwind CSS 4, dan Vite Plus. MySQL sudah dipilih dalam `.env.example`, sehingga MySQL/MariaDB melalui Laragon cocok untuk pengembangan lokal di Windows. Namun, aplikasi saat ini masih berupa starter administrasi akun; modul administrasi desa dan pengamanan akses berbasis role masih perlu dibangun sebelum aplikasi siap digunakan untuk data operasional.
