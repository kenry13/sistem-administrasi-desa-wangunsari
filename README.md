# SID Wangunsari — Sistem Administrasi Desa

Aplikasi internal untuk perangkat desa Wangunsari: data penduduk, kartu keluarga, mutasi, surat-menyurat, pelayanan, bantuan sosial, dan inventaris.

> Website profil desa (publik) dikembangkan terpisah. Kedua sistem direncanakan memakai satu basis data dengan pemisahan hak akses.

## Teknologi

| Komponen | Versi / Pilihan |
|---|---|
| Framework | Laravel 13 |
| Starter kit | Livewire (autentikasi Laravel Fortify) |
| CSS | Tailwind CSS (via Vite) |
| Database | MySQL / MariaDB |
| PHP | 8.3 atau lebih baru |

## Prasyarat

Pastikan sudah terpasang:

- PHP >= 8.3 dengan ekstensi `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `zip`, `gd`
- Composer 2
- Node.js dan npm
- MySQL / MariaDB
- Git

Cek versi:

```bash
php -v
composer -V
node -v
npm -v
mysql --version
```

> Rekomendasi di Windows: [Laragon](https://laragon.org) atau Laravel Herd, karena PHP, MySQL, dan Composer sudah termasuk.

## Instalasi (clone dari repository)

### 1. Clone dan masuk ke folder proyek

```bash
git clone <url-repository> sid-wangunsari
cd sid-wangunsari
```

### 2. Pasang dependensi

```bash
composer install
npm install
```

### 3. Siapkan file environment

```bash
cp .env.example .env        # Windows CMD: copy .env.example .env
php artisan key:generate
```

### 4. Buat database

Buat database kosong di MySQL:

```sql
CREATE DATABASE sid_wangunsari CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

### 5. Atur `.env`

Sesuaikan nilai berikut:

```dotenv
APP_NAME="SID Wangunsari"
APP_URL=http://localhost:8000
APP_TIMEZONE=Asia/Jakarta

APP_LOCALE=id
APP_FALLBACK_LOCALE=en
APP_FAKER_LOCALE=id_ID

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=sid_wangunsari
DB_USERNAME=root
DB_PASSWORD=
```

Session, cache, dan queue memakai driver `database`, jadi tabelnya dibuat otomatis oleh migrasi.

### 6. Jalankan migrasi

```bash
php artisan migrate
```

Jika ada seeder (role dan akun admin awal):

```bash
php artisan db:seed
```

### 7. Buat symbolic link storage

Diperlukan untuk file upload (foto, lampiran, dokumen):

```bash
php artisan storage:link
```

### 8. Jalankan aplikasi

Cara cepat (server Laravel dan Vite sekaligus):

```bash
composer run dev
```

Atau di dua terminal terpisah:

```bash
php artisan serve
npm run dev
```

Buka <http://localhost:8000>.

## Build untuk produksi

```bash
npm run build
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

Di server produksi pastikan:

- `APP_ENV=production` dan `APP_DEBUG=false`
- `APP_KEY` baru, jangan memakai key dari lingkungan lokal
- `.env` tidak masuk ke repository
- Backup database terjadwal (data penduduk sangat sensitif)

## Perintah yang sering dipakai

| Perintah | Fungsi |
|---|---|
| `php artisan migrate` | Menjalankan migrasi baru |
| `php artisan migrate:fresh --seed` | Reset database lalu seed ulang (hanya untuk lokal) |
| `php artisan make:model Nama -mfs` | Membuat model + migrasi + factory + seeder |
| `php artisan optimize:clear` | Membersihkan semua cache |
| `php artisan test` | Menjalankan test |
| `npm run build` | Build aset produksi |

## Troubleshooting

| Masalah | Solusi |
|---|---|
| `could not find driver` | Aktifkan `extension=pdo_mysql` di `php.ini`, restart PHP/server |
| `Access denied for user 'root'` | Periksa `DB_USERNAME` dan `DB_PASSWORD` di `.env` |
| `Unknown database` | Database belum dibuat (lihat langkah 4) |
| Perubahan `.env` tidak terbaca | Jalankan `php artisan config:clear` |
| Tampilan tanpa style | Pastikan `npm run dev` berjalan, atau jalankan `npm run build` |
| Gambar upload tidak tampil | Jalankan `php artisan storage:link` |

## Tahap pengembangan

1. Setup proyek, autentikasi, dan layout dashboard
2. Master wilayah (Dusun, RW, RT) dan data perangkat desa
3. Data penduduk dan kartu keluarga (termasuk import Excel)
4. Mutasi penduduk (kelahiran, kematian, datang, pindah)
5. Surat-menyurat dan penomoran surat
6. Pelayanan masyarakat, bantuan sosial, inventaris, dan laporan

## Keamanan data

- Data penduduk bersifat sensitif. Akses dibatasi berdasarkan role dan jabatan.
- Registrasi publik dinonaktifkan. Akun hanya dibuat oleh administrator.
- Jangan commit `.env`, data penduduk asli, atau file backup database ke repository.
