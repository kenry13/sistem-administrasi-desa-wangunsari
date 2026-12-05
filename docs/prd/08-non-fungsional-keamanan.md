# 08 — Non-Fungsional & Keamanan

## 1. Keamanan & privasi
Data kependudukan bersifat sensitif (UU Pelindungan Data Pribadi).
- Otorisasi server-side (Policy + scope wilayah) pada **setiap** route, komponen Livewire, dan unduhan file.
- Lampiran identitas disimpan di disk **privat** (`storage/app/private`), diakses lewat route bertanda tangan/ber-policy; tidak pernah URL publik.
- Validasi unggahan: tipe (jpg/png/pdf), ukuran maks (mis. 2 MB), nama file diacak, pindai MIME sebenarnya.
- 2FA wajib untuk Admin & Pihak Desa; rate limiting login (Fortify); kebijakan kata sandi kuat.
- Properti Livewire sensitif dikunci (`#[Locked]`) agar ID tidak dapat dimanipulasi klien.
- Pencegahan IDOR: ambil record melalui scope pengguna, bukan `find($id)` mentah.
- `APP_DEBUG=false`, HTTPS wajib, header keamanan (CSP, HSTS), cookie `secure` & `httpOnly`.
- Masking NIK di daftar (mis. `3273••••••••0001`); tampil penuh hanya bila perlu.
- Kredensial seeder hanya lokal; larang di produksi (cek di CI).

## 2. Audit
- Log aktivitas: login, ubah role, lihat/unduh dokumen sensitif, setiap transisi surat, ubah data penduduk.
- Log tidak memuat NIK/data pribadi mentah.
- Retensi log ≥ 1 tahun (ditentukan desa).

## 3. Performa
- Halaman daftar ≤ 2 dtk untuk 10.000 baris (paginasi server-side, indeks sesuai).
- Hindari N+1 (eager loading; `Model::preventLazyLoading()` di non-produksi).
- PDF dan notifikasi dijalankan lewat **queue**.
- Cache untuk statistik dashboard (TTL singkat).

## 4. Keandalan
- Backup harian database + file, terenkripsi, disimpan di luar server; uji restore berkala.
- Transaksi DB untuk setiap transisi surat; idempotensi pada penomoran.
- Pemantauan error (log + opsional Sentry/Flare) dan health check.

## 5. Kompatibilitas
- Browser modern 2 versi terakhir (Chrome, Edge, Firefox, Safari); Android Chrome & iOS Safari.
- Responsif 360px ke atas.

## 6. Pengujian (Pest)
| Lapis | Cakupan |
|---|---|
| Unit | Enum, penomoran, aturan transisi |
| Feature | Setiap Action surat; alur penuh Penduduk→RT→RW→Desa; penolakan, perbaikan, pembatalan |
| Otorisasi | RT-A tidak dapat melihat/memproses surat RT-B; penduduk tidak melihat surat orang lain; unduhan file |
| Livewire | Komponen pengajuan, antrean, filter |
| Browser (opsional) | Smoke test alur utama |
CI: `pint --test`, `php artisan test`, `npm run build`.

## 7. Lingkungan & deployment
- Lokal: Laragon (MySQL/MariaDB). Staging: salinan produksi dengan data anonim. Produksi: VPS/hosting dengan PHP 8.3+, queue worker (Supervisor), scheduler (cron).
- Konfigurasi via `.env`; rahasia tidak masuk repositori.
- Deploy: `composer install --no-dev`, `npm run build`, `php artisan migrate --force`, `optimize`.

## 8. Kepatuhan data
- Dasar penggunaan data & persetujuan warga dicatat oleh desa.
- Data uji/pengembangan wajib dianonimkan.
