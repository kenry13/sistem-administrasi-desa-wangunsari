# 11 — Prompt untuk AI Coding

Panduan: kerjakan **berurutan**, satu prompt = satu sesi/commit. Setelah tiap tahap: jalankan `vendor/bin/pint`, `php artisan test`, review diff, lalu commit.

## 0. Persiapan sebelum prompt pertama
1. Salin folder `prd/` ke `docs/prd/` di proyek.
2. Buat branch: `git checkout -b feat/fondasi-auth-database`.
3. Pasang paket:
   ```bash
   composer require spatie/laravel-permission spatie/laravel-activitylog
   composer require --dev laravel/boost
   php artisan boost:install
   npx skills add Foysal50x/skills
   npx skills add vercel-labs/agent-skills --skill frontend-design
   ```
4. **Jangan** taruh file `.sql` lama berisi data asli di repo/`docs`. Simpan di luar proyek (atau `.gitignore`).
5. Tempel `CLAUDE.md` di bawah ke root proyek.

## 1. `CLAUDE.md` (tempel ke root proyek)
```markdown
# SID Wangunsari — Aturan Proyek

Aplikasi administrasi desa (internal). Fokus: persuratan + kependudukan dasar.
Dokumen kebutuhan ada di `docs/prd/` — baca file yang relevan SEBELUM mengerjakan tugas.

## Stack
PHP 8.3, Laravel 13, Livewire 4, Fortify, Flux UI, Tailwind 4, Pest, MySQL/MariaDB.
Bahasa UI: Indonesia. Timezone: Asia/Jakarta. Locale: id.

## Arsitektur
- Logika bisnis di `app/Actions/<Domain>/` (satu kelas = satu use case, method `handle`).
- Komponen Livewire tipis: validasi (Form Object) -> panggil Action -> tampilkan hasil.
- Status/jenis/peran memakai Backed Enum di `app/Enums/`. DILARANG indeks array config.
- Otorisasi: Policy + permission spatie. Setiap route, komponen Livewire, dan unduhan file wajib terotorisasi di sisi server.
- Query data surat/penduduk harus melalui scope pengguna (RT/RW/penduduk). DILARANG `Model::find($id)` mentah pada data sensitif.
- Transisi status surat: dalam DB transaction, ubah header + tulis `surat_trackings` bersamaan. Tracking append-only.
- Migration baru, jangan edit migration yang sudah di-commit/dipakai bersama.

## Keamanan & data pribadi
- NIK/data pribadi tidak boleh masuk log, pesan error, atau seeder.
- Seeder hanya data referensi + akun demo (via factory, hanya `local`/`staging`).
- Lampiran di disk privat; akses lewat route ber-policy.
- Jangan commit `.env`, dump SQL, data penduduk asli.
- Jangan menjalankan `migrate:fresh` di luar database lokal.

## Gaya kode
- Laravel Pint (`vendor/bin/pint`). Type hint & return type lengkap. `declare(strict_types=1)` di file baru.
- Nama domain Indonesia (Surat, Penduduk), istilah teknis Inggris.
- Teks UI via bahasa Indonesia langsung/`lang/id`.

## Definition of Done
1. `vendor/bin/pint` bersih  2. `php artisan test` hijau  3. Ada tes Pest untuk Action/aturan akses yang ditambah
4. UI dicek di lebar 360px dan 1366px  5. Ringkas perubahan + file yang diubah.

## Cara bekerja
Mulai dengan rencana singkat; tunggu persetujuan untuk perubahan besar. Kerjakan hanya yang diminta. Jika ada yang ambigu, tanyakan; jangan menebak aturan bisnis.
```

---

## Prompt 1 — Halaman login (Fortify + Flux)
```text
Baca CLAUDE.md dan docs/prd/01-overview.md, 02-peran-hak-akses.md, 07-ui-ux.md.

TUGAS: Rapikan halaman login SID Wangunsari. Jangan ubah logika Fortify yang sudah ada kecuali disebut.

Langkah:
1. Periksa dulu struktur auth bawaan starter kit (view/komponen login, layout auth, config/fortify.php). Jelaskan singkat apa yang ada sebelum mengubah.
2. Ubah login agar menerima satu kolom "Email atau NIK" + kata sandi + "Ingat saya". Implementasikan lewat Fortify::authenticateUsing: jika input 16 digit angka -> cari berdasarkan users.nik, selain itu berdasarkan email. Tolak jika users.is_active = false. Pesan error umum ("Email/NIK atau kata sandi salah") agar tidak membocorkan keberadaan akun. Rate limiting tetap aktif.
3. Hapus/nonaktifkan registrasi publik (tidak ada route /register). Link "Daftar" tidak tampil.
4. Desain halaman: layout dua kolom di desktop (kiri form, kanan panel hijau zamrud dengan nama "SID Wangunsari" + tagline "Sistem Informasi Desa Wangunsari"), satu kolom di mobile. Pakai komponen Flux (flux:input, flux:button, flux:field, flux:checkbox). Tampilkan/sembunyikan kata sandi, state loading di tombol, error inline. Dukung mode gelap. Tersedia placeholder logo di resources/images/logo-desa.svg.
5. Semua teks berbahasa Indonesia (login, lupa kata sandi, reset, verifikasi 2FA). Set APP_LOCALE=id, APP_TIMEZONE=Asia/Jakarta, dan buat lang/id bila perlu.
6. Ganti halaman welcome Laravel di "/" : redirect ke /login bila belum login, ke /dashboard bila sudah.
7. Setelah login pertama, jika users.must_change_password = true, paksa ke halaman ganti kata sandi (middleware). (Kolom ditambah di prompt 2; untuk sekarang buat middleware yang aman bila kolom belum ada, atau kerjakan setelah prompt 2.)

Tes Pest: login dengan email, login dengan NIK, akun nonaktif ditolak, kredensial salah, /register tidak ada, / mengarahkan dengan benar.
Jangan menambah paket baru. Beri ringkasan file yang diubah.
```

## Prompt 2 — Migrations
```text
Baca CLAUDE.md dan docs/prd/10-prd-tabel.md (utama) serta 06-basis-data.md.

TUGAS: Buat migration untuk seluruh tabel pada bagian 4 (4.1–4.6) docs/prd/10-prd-tabel.md. JANGAN membuat tabel fase lanjut (4.7) dan JANGAN membuat tabel konten web (artikel, galeri, faq, dll).

Aturan:
- Migration baru terpisah per kelompok, urut sesuai dependensi FK: tambahan users -> rws/rts -> penduduks -> penduduk_mutasis -> pegawai_jabatans/pegawais -> ketua_rws/ketua_rts -> jenis_surat_keterangans -> surats -> surat_trackings -> surat_pihaks -> tabel detail -> surat_lampirans -> penomoran_surats -> settings.
- Tabel spatie permission & activitylog: publish dan jalankan migration vendor-nya (jangan tulis ulang).
- Untuk users: buat migration ALTER (tambah nik, is_active, must_change_password, penduduk_id, last_login_at). Jangan edit migration users bawaan.
- Terapkan tipe, unique, index, dan FK persis seperti dokumen (nik char(16) unique, no_resi unique, dst.). Enum disimpan string.
- Sertakan down() yang benar.
- Jalankan php artisan migrate:fresh HANYA di DB lokal sid_wangunsari dan laporkan hasilnya.

Jika ada ketidakjelasan atau konflik dengan dokumen, tanyakan sebelum menulis. Jangan menambah kolom di luar dokumen tanpa izin.
```

## Prompt 3 — Enum, Model, Relasi, Factory
```text
Baca CLAUDE.md dan docs/prd/10-prd-tabel.md bagian 3 (Enum) dan 5 (Relasi).

TUGAS:
1. Buat semua Backed Enum (string) di app/Enums dengan method label() berbahasa Indonesia. Untuk StatusSurat tambahkan method: label(), warna() (nama warna Flux badge), tahap() dan isFinal().
2. Buat Model Eloquent di app/Models (Surat dalam app/Models/Surat/ untuk Surat, SuratTracking, SuratPihak, SuratLampiran, dan model detail) dengan: $fillable/guarded yang aman, casts (enum, date), relasi lengkap dua arah sesuai ERD, SoftDeletes sesuai dokumen, dan trait untuk created_by/updated_by.
3. Buat scope pengguna: Surat::scopeUntukPengguna(User) — Penduduk: miliknya; RT: surat dengan rt_id wilayahnya; RW: rw_id wilayahnya; Pihak Desa & Administrator: semua. Penentuan wilayah RT/RW dari ketua_rts/ketua_rws aktif melalui users.penduduk_id.
4. Aktifkan Model::preventLazyLoading() di non-produksi.
5. Factory untuk: Rw, Rt, Penduduk (NIK 16 digit valid unik, data fiktif lokal id_ID), Pegawai, PegawaiJabatan, User (state per role), Surat (state per jenis & status), SuratPihak.
6. Tes Pest unit: relasi utama, scope pengguna (RT-A tidak melihat surat RT-B), cast enum.

Jangan membuat Policy/Action di tugas ini.
```

## Prompt 4 — Seeder
```text
Baca CLAUDE.md dan docs/prd/10-prd-tabel.md bagian 6 (Seeder) dan 4.1.

TUGAS: Buat seeder sesuai tabel seeder di dokumen:
- RolePermissionSeeder: 5 role (Administrator, Penduduk, Pihak Desa, Rukun Warga, Rukun Tetangga) + permission format modul.aksi + pemetaan role->permission sesuai matriks di docs/prd/02-peran-hak-akses.md. Idempoten (firstOrCreate/syncPermissions), reset cache permission.
- WilayahSeeder: 15 RW dan 75 RT dengan nomor 1..N per RW (tanya saya dulu pembagian RT per RW jika tidak seragam; asumsi sementara 5 RT per RW).
- JabatanSeeder: Kepala Desa (is_kepala_desa=true), Sekretaris Desa, Kaur Umum, Kaur Keuangan, Kaur Perencanaan, Kasi Pemerintahan, Kasi Kesejahteraan, Kasi Pelayanan, Staf. Tandai menerima_surat sesuai kebutuhan; saya akan menyesuaikan nama asli nanti.
- JenisKeteranganSeeder: Surat Keterangan Usaha, Belum Kawin, Janda/Duda, Tidak Mampu.
- SettingSeeder: profil desa (nama Wangunsari; kolom lain placeholder) dan format nomor surat default.
- AdminSeeder: buat 1 Administrator; email & kata sandi dibaca dari env (ADMIN_EMAIL, ADMIN_PASSWORD) — jika kosong, batalkan dengan pesan. must_change_password = true. TANPA kata sandi hardcode.
- DemoSeeder (hanya app()->environment('local','staging')): 1 akun per role (kata sandi acak dicetak ke console, bukan hardcode), 30 penduduk fiktif, beberapa surat contoh di berbagai status via factory.
- DatabaseSeeder memanggil seeder referensi selalu, DemoSeeder bersyarat.

Tes Pest: seeder idempoten (dua kali jalan tidak duplikat), role & permission terbentuk, AdminSeeder gagal tanpa env.
Jangan memakai atau meminta data penduduk asli.
```

## Prompt 5 — Menu per role, layout, dashboard dasar
```text
Baca CLAUDE.md, docs/prd/04-fitur-modul.md (peta menu) dan 07-ui-ux.md.

TUGAS: Ubah layout aplikasi (flux sidebar) agar menu dirender statis dari permission, memakai peta menu di dokumen. Grup: Layanan Surat, Data Kependudukan, Administrasi, Peralatan. Item hanya tampil jika pengguna punya permission; halaman tujuan sementara berupa placeholder berbahasa Indonesia dengan empty state. Dashboard berbeda per role (kartu ringkasan placeholder dengan data nyata dari DB: jumlah penduduk, surat per status untuk role yang berhak). Bottom navigation untuk role Penduduk di mobile. Route dikelompokkan dengan middleware permission, bukan hanya menyembunyikan menu.
Tes: tiap role hanya mengakses route yang diizinkan (403 untuk lainnya).
```

## Prompt 6 — Pengguna & Akses (Admin)
```text
Baca CLAUDE.md, docs/prd/02-peran-hak-akses.md, 04-fitur-modul.md (M2).
TUGAS: Halaman Admin: CRUD Pengguna (buat akun perangkat desa/RT/RW/penduduk, aktif/nonaktif, reset kata sandi, tautkan ke penduduk), dan Akses Pengguna (matriks role x permission). Catat perubahan ke activity log. Akun baru: kata sandi sementara + must_change_password. Action per use case, Policy, tes Pest termasuk otorisasi.
```

## Prompt 7+ (urutan berikutnya)
Gunakan pola sama: sebutkan dokumen rujukan, batasi tugas, minta tes.
| No | Tugas | Dokumen rujukan |
|---|---|---|
| 7 | CRUD Wilayah (RW/RT, ketua) & Kepegawaian | 04 (M3), 10 §4.2, 4.4 |
| 8 | CRUD Penduduk + impor Excel + mutasi masuk/keluar | 04 (M4), 10 §4.3 |
| 9 | Action alur surat (ajukan, setujui, tolak, teruskan, nomor, selesai, serahkan, batal) + tes tiap transisi | 05, 10 §4.5 |
| 10 | UI pengajuan surat (wizard 5 jenis) + lampiran privat | 05, 07 |
| 11 | Antrean RT/RW/Desa + pelacakan timeline | 05, 07 |
| 12 | PDF surat + QR verifikasi, notifikasi | 04 (M5) |
| 13 | Command `sid:import-lama` + rekonsiliasi | 09, 10 §6 |

## Template prompt umum
```text
Baca CLAUDE.md dan docs/prd/<file>.md bagian <bagian>.
TUGAS: <satu hal yang jelas>.
BATASAN: <yang tidak boleh diubah>; jangan tambah paket tanpa izin.
KRITERIA SELESAI: <perilaku yang dites>; pint & test hijau.
Mulai dengan rencana singkat, tunggu persetujuan sebelum menulis kode.
```

## Tips mencegah AI "ngaco"
- Selalu sebut file PRD yang harus dibaca; jangan hanya menjelaskan ulang dari ingatan.
- Minta rencana dulu untuk tugas > 5 file.
- Tolak perubahan di luar lingkup (refactor tak diminta, paket baru).
- Review khusus: Policy, scope query, upload file, transaksi status.
- Bila AI bertanya, jawab; jangan suruh "pilih sendiri" untuk aturan bisnis.
