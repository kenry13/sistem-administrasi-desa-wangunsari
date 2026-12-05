# 10 — PRD Tabel Basis Data (Detail)

Melengkapi [06-basis-data.md](./06-basis-data.md). Dirancang dari audit dump `satu9351_suratdesa.sql` (sistem lama, 51 tabel).

## 1. Temuan audit dump lama
| Temuan | Dampak untuk rancangan baru |
|---|---|
| 51 tabel, tetapi hanya ±22 tabel terkait administrasi/surat; sisanya konten web (`artikel*`, `galeri*`, `faq`, `contact_*`, `g_forms`, `social_media`, `footer_instagrams`, `hari_besar_nasionals`, `notif_*`) | **Tidak dibawa** (website profil desa adalah aplikasi terpisah) |
| `surats` dan semua tabel detail surat **kosong** (0 baris) | Tidak ada data surat yang dimigrasi; cukup skema baru + seeder. Jika produksi asli berisi surat, ikuti `readmi.md` |
| Data ada: `users` ±231, `penduduks` ±145, `penduduk_masuks` ±435, 15 RW, 75 RT, 11 pegawai | Dapat diimpor lewat command terpisah (bukan seeder) |
| `p_permissions` 161 baris berbasis nama route, `p_menu` 60 baris (menu dinamis) | Diganti set permission kecil per fitur + menu statis |
| Tabel `surat_nikahs`, `surat_kelahirans`, `surat_k_k_penduduks` berisi kolom datar `ayah_*`, `ibu_*`, `anak_*`, `calon_*` (±17 kolom × tiap pihak) | Diganti satu tabel `surat_pihaks` |
| Lampiran berupa kolom `foto_ktp`, `foto_kk`, `foto_pbb` di banyak tabel | Diganti `surat_lampirans` |
| `surats.tanggal` bertipe varchar; `penduduks.penduduk_ada` varchar; NIK varchar(255) | Perbaiki tipe: `date`, enum, `char(16)` |
| `pegawai_jabatans` berisi placeholder "JABATAN 1–8" | Perlu nama jabatan asli dari desa |
| `users` memuat sisa Jetstream (`current_team_id`, `profile_photo_path`) | Tidak dibawa |
| Dump berisi data pribadi nyata | **Jangan** masuk repo/seeder/prompt AI. Hanya skema yang dipakai |

## 2. Konvensi
- Engine InnoDB, `utf8mb4_unicode_ci`.
- PK `id` bigint unsigned. FK `constrained()`; `restrictOnDelete` untuk data inti, `nullOnDelete` hanya untuk referensi opsional.
- `softDeletes` pada: `penduduks`, `pegawais`, `surats`. **Tidak** pada `surat_trackings`.
- Kolom audit `created_by`, `updated_by` (FK `users`, nullable) pada tabel master & surat.
- Enum disimpan `string` + PHP Backed Enum (bukan DB enum agar mudah ubah).

## 3. Enum PHP
| Enum | Nilai |
|---|---|
| `JenisKelamin` | `L`, `P` |
| `StatusPenduduk` | `aktif`, `pindah`, `meninggal`, `tidak_diketahui` |
| `JenisMutasi` | `masuk`, `keluar` |
| `JenisSurat` | `keterangan`, `domisili`, `kelahiran`, `pindah`, `nikah` (+`kartu_keluarga`, `kematian` fase lanjut) |
| `StatusSurat` | `draft`, `menunggu_rt`, `menunggu_rw`, `menunggu_desa`, `diproses_desa`, `perlu_perbaikan`, `selesai`, `diserahkan`, `dibatalkan` |
| `PeranPihak` | `subjek`, `ayah`, `ibu`, `anak`, `calon`, `pengikut` |
| `JenisLampiran` | `ktp`, `kk`, `pbb`, `lainnya` |
| `RoleKode` | `administrator`, `penduduk`, `pihak_desa`, `rukun_warga`, `rukun_tetangga` |

## 4. Tabel

### 4.1 Akun & akses
**`users`** (dasar starter kit + tambahan)
| Kolom | Tipe | Catatan |
|---|---|---|
| name | string | |
| email | string unique nullable | login alternatif |
| nik | char(16) unique nullable | login alternatif (keputusan desa) |
| password | string | |
| two_factor_* | (Fortify) | |
| email_verified_at | timestamp null | |
| is_active | bool default true | |
| must_change_password | bool default false | true untuk akun baru buatan admin |
| penduduk_id | FK penduduks null | penautan warga |
| last_login_at | timestamp null | |

**`roles`, `permissions`, `model_has_roles`, `model_has_permissions`, `role_has_permissions`** — dari `spatie/laravel-permission` (nama tabel standar; tidak memakai prefiks `p_`).

Role (5): `Administrator`, `Penduduk`, `Pihak Desa`, `Rukun Warga`, `Rukun Tetangga` (nama sama dengan sistem lama).

Permission (format `modul.aksi`), contoh: `dashboard.lihat`, `pengguna.kelola`, `akses.kelola`, `penduduk.lihat|kelola`, `mutasi.lihat|kelola`, `wilayah.kelola`, `pegawai.kelola`, `surat.ajukan`, `surat.lihat-sendiri`, `surat.proses-rt|rw|desa`, `surat.beri-nomor`, `surat.arsip`, `laporan.lihat`, `pengaturan.kelola`.

### 4.2 Wilayah
**`rws`**: `nomor` smallint **unique**.
**`rts`**: `rw_id` FK, `nomor` smallint, `nama_daerah` string null; **unique(`rw_id`,`nomor`)**.
**`ketua_rws`**: `rw_id` FK, `penduduk_id` FK, `mulai` date null, `selesai` date null, `is_aktif` bool.
**`ketua_rts`**: `rt_id` FK, `penduduk_id` FK, `mulai`, `selesai`, `is_aktif`.
> Satu ketua aktif per RT/RW (validasi di Action). Riwayat ketua tersimpan.

### 4.3 Kependudukan
**`penduduks`**
| Kolom | Tipe | Catatan |
|---|---|---|
| rt_id | FK rts null | |
| nik | char(16) unique | |
| no_kk | char(16) index null | |
| nama | string index | |
| jenis_kelamin | string | enum |
| tempat_lahir | string | |
| tanggal_lahir | date | |
| agama, pendidikan, pekerjaan, status_kawin | string null | referensi bebas dulu; tabel referensi bila diminta |
| hub_dgn_kk | string null | |
| hub_dgn_kk_urutan | tinyint null | |
| warga_negara | string default `WNI` | |
| negara_nama, no_passport, kitas_kitap | string null | untuk WNA |
| alamat | text | |
| status | string default `aktif` | gantikan `penduduk_ada` |
| tanggal_meninggal | date null | |
| foto_ktp_path | string null | disk privat |
| softDeletes, created_by, updated_by | | |

**`penduduk_mutasis`** (gabungan `penduduk_masuks` + `penduduk_keluars`)
`penduduk_id` FK null, `jenis` (masuk/keluar), `tanggal` date, `nama` string (snapshot), `alamat` text, `keterangan` text null, audit. Index (`jenis`,`tanggal`).

### 4.4 Kepegawaian
**`pegawai_jabatans`**: `nama`, `urutan` int, `is_kepala_desa` bool, `menerima_surat` bool.
**`pegawais`**: `nip` string null, `penduduk_id` FK, `jabatan_id` FK, `is_aktif` bool, softDeletes, audit.

### 4.5 Persuratan
**`surats`** (header)
| Kolom | Tipe | Catatan |
|---|---|---|
| jenis | string index | `JenisSurat` |
| status | string index | `StatusSurat` |
| pemohon_id | FK penduduks | yang mengajukan |
| untuk_penduduk_id | FK penduduks null | bila surat untuk orang lain |
| rt_id, rw_id | FK null | wilayah pemohon saat diajukan |
| pemohon_nama, pemohon_nik | string | snapshot |
| untuk_nama, untuk_nik | string null | snapshot |
| no_resi | string unique | kode lacak |
| reg_no | string null unique | |
| no_surat | string null unique | |
| tanggal_surat | date null | (lama: varchar) |
| rt_ketua_nama, rt_ketua_nik | string null | snapshot penyetuju |
| rw_ketua_nama, rw_ketua_nik | string null | snapshot penyetuju |
| penandatangan_id | FK pegawais null | |
| penandatangan_nama, penandatangan_nip, penandatangan_jabatan | string null | snapshot |
| diajukan_at, selesai_at | timestamp null | |
| dibatalkan_at | timestamp null | |
| alasan_batal | text null | |
| softDeletes, created_by, updated_by | | |

Index: (`status`,`rt_id`), (`status`,`rw_id`), (`pemohon_id`,`status`).

**`surat_trackings`** (append-only; **tanpa** `updated_at`, tanpa softDeletes)
`surat_id` FK, `status` string, `keterangan` string, `catatan` text null, `aktor_id` FK users null, `aktor_nama`, `aktor_jabatan` (snapshot), `ke_pegawai_id` FK null, `ke_nama` null, `waktu` datetime, `created_at`. Index (`surat_id`,`waktu`).

**`surat_pihaks`** (pengganti kolom datar ayah/ibu/anak/calon/pengikut/anggota KK)
`surat_id` FK, `peran` string, `urutan` tinyint default 1, `penduduk_id` FK null, `nik` string null, `nik_jenis` string null (NIK/NIK Sementara/dll), `nama`, `jenis_kelamin`, `tempat_lahir`, `tanggal_lahir`, `agama`, `pendidikan`, `pekerjaan`, `status_kawin`, `no_kk`, `warga_negara`, `negara_nama`, `no_passport`, `kitas_kitap`, `alamat` text null, `keterangan` string null. Index (`surat_id`,`peran`).

**Tabel detail (1:1 dengan `surats`, `surat_id` unique)**
| Tabel | Kolom khusus |
|---|---|
| `surat_keterangans` | `jenis_keterangan_id` FK, `keperluan` text null |
| `surat_domisilis` | `alamat` text, `alamat_asal` text null, `tinggal_sejak` date null |
| `surat_kelahirans` | `nama_anak`, `tempat_lahir`, `tanggal_lahir`, `waktu_lahir` time, `anak_ke` tinyint, `berat` int (gram), `panjang` int (cm), `jenis_kelamin` |
| `surat_pindahs` | `ke_provinsi`, `ke_kab_kota`, `ke_kecamatan`, `ke_desa_kel`, `ke_rt`, `ke_rw`, `ke_alamat_lengkap` text, `alasan_pindah` text, `jml_pengikut` tinyint |
| `surat_nikahs` | `tanggal` date, `waktu` time, `tempat` text, `dengan_seorang` string null, `calon_a`, `calon_b` |

Pihak terkait memakai `surat_pihaks`: subjek (semua jenis), ayah+ibu (kelahiran, nikah), anak (kelahiran, nikah), calon (nikah), pengikut (pindah).

**`jenis_surat_keterangans`**: `nama` string unique, `is_aktif` bool. Seed: Surat Keterangan Usaha, Belum Kawin, Janda/Duda, Tidak Mampu.

**`surat_lampirans`**: `surat_id` FK, `pihak_id` FK null, `jenis` string, `disk` string default `private`, `path`, `nama_asli`, `mime`, `ukuran` unsigned int, `hash` char(64) null, `created_by`.

**`penomoran_surats`**: `tahun` smallint, `kode` string, `terakhir` unsigned int; unique(`tahun`,`kode`). Dibaca dengan `lockForUpdate()`.

### 4.6 Sistem
**`settings`**: `key` string unique, `value` text null, `group` string. (Lama: per user; baru: global.) Contoh kunci: `desa.nama`, `desa.kecamatan`, `desa.kabupaten`, `desa.provinsi`, `desa.kode_pos`, `desa.alamat`, `surat.format_nomor`, `surat.kode.{jenis}`.
**`activity_log`** (spatie/activitylog), **`notifications`** (Laravel), plus `jobs`, `failed_jobs`, `cache`, `sessions` bawaan.

### 4.7 Fase lanjut
`kartu_keluargas`, `surat_kartu_keluargas`, `surat_kematians` — dibuat saat fitur diaktifkan.

## 5. Relasi inti
```mermaid
erDiagram
    RWS ||--o{ RTS : memiliki
    RTS ||--o{ PENDUDUKS : berisi
    PENDUDUKS ||--o| USERS : "terhubung"
    PENDUDUKS ||--o{ PENDUDUK_MUTASIS : riwayat
    PENDUDUKS ||--o{ KETUA_RTS : dipilih
    PENDUDUKS ||--o{ PEGAWAIS : bertugas
    PEGAWAI_JABATANS ||--o{ PEGAWAIS : jabatan
    PENDUDUKS ||--o{ SURATS : mengajukan
    SURATS ||--o{ SURAT_TRACKINGS : riwayat
    SURATS ||--o{ SURAT_PIHAKS : pihak
    SURATS ||--o{ SURAT_LAMPIRANS : lampiran
    SURATS ||--o| SURAT_KETERANGANS : detail
    SURATS ||--o| SURAT_DOMISILIS : detail
    SURATS ||--o| SURAT_KELAHIRANS : detail
    SURATS ||--o| SURAT_PINDAHS : detail
    SURATS ||--o| SURAT_NIKAHS : detail
    JENIS_SURAT_KETERANGANS ||--o{ SURAT_KETERANGANS : jenis
```

## 6. Seeder
| Seeder | Isi | Lingkungan |
|---|---|---|
| `RolePermissionSeeder` | 5 role + permission + pemetaan role→permission (idempoten, `firstOrCreate`) | Semua |
| `WilayahSeeder` | RW & RT (lama: 15 RW, 75 RT; **verifikasi** pembagian RT per RW) | Semua |
| `JabatanSeeder` | Jabatan resmi (tunggu daftar dari desa; sementara Kepala Desa, Sekretaris Desa, Kaur, Kasi, Staf) | Semua |
| `JenisKeteranganSeeder` | 4 jenis keterangan | Semua |
| `SettingSeeder` | Profil desa & format nomor surat default | Semua |
| `AdminSeeder` | 1 Administrator awal; kata sandi dari `.env`/prompt saat deploy, wajib ganti | Semua (tanpa kata sandi hardcode) |
| `DemoSeeder` | Satu akun tiap role + penduduk & surat contoh via **factory** | **Hanya lokal/staging** |

Impor data nyata (penduduk, mutasi, pegawai, ketua RT/RW, user) dibuat sebagai **artisan command terpisah** (`sid:import-lama {path}`), membaca file di luar repo, idempoten, dengan laporan rekonsiliasi — bukan seeder.

## 7. Aturan integritas
1. `nik` unik dan 16 digit numerik (validasi + constraint).
2. Header surat dan tracking diubah hanya lewat Action dalam transaksi.
3. `no_surat` diberikan hanya sekali; tidak dapat diubah setelah status `selesai`.
4. Snapshot (nama/NIK/penandatangan) diisi saat transisi terkait dan tidak diperbarui otomatis.
5. Wilayah (`rt_id`,`rw_id`) pada surat disalin dari penduduk saat pengajuan.
6. Penghapusan: penduduk/pegawai/surat soft delete; wilayah tidak dapat dihapus jika masih punya penduduk.
