# 02 — Peran & Hak Akses

## 1. Role
| Role | Kode | Cakupan data |
|---|---|---|
| Administrator | `admin` | Seluruh sistem |
| Pihak Desa | `desa` | Seluruh surat yang masuk tahap Desa |
| Ketua RW | `rw` | Surat dari RT di bawah RW-nya |
| Ketua RT | `rt` | Surat warga RT-nya |
| Penduduk | `penduduk` | Surat miliknya sendiri |

Sub-jabatan Pihak Desa (kades, sekdes, kaur, staf) ditangani lewat jabatan pegawai + permission, bukan role baru.

## 2. Implementasi
- Paket yang disarankan: **spatie/laravel-permission** (role + permission), dipadukan **Laravel Policy** per model.
- Cakupan wilayah: kolom `rt_id`/`rw_id` pada profil pengguna dan scope Eloquent (`ForUser`) — **jangan** mengandalkan penyembunyian tombol di UI.
- Satu pengguna dapat memiliki satu role utama (boleh ditambah role lain, mis. pegawai desa yang juga warga).

## 3. Matriks izin (ringkas)
| Aksi | Penduduk | RT | RW | Desa | Admin |
|---|:-:|:-:|:-:|:-:|:-:|
| Ajukan surat | ✓ | – | – | – | – |
| Lihat surat sendiri | ✓ | – | – | – | – |
| Perbaiki surat yang ditolak | ✓ | – | – | – | – |
| Batalkan (status Penduduk/RT/RW) | ✓ | – | – | – | – |
| Lihat antrean wilayah | – | ✓ | ✓ | ✓ (semua) | ✓ |
| Setujui / tolak | – | ✓ | ✓ | ✓ | – |
| Teruskan antarpegawai | – | – | – | ✓ | – |
| Beri nomor surat | – | – | – | ✓ | – |
| Selesaikan & serahkan | – | – | – | ✓ | – |
| Lihat arsip surat | – | – | – | ✓ (Pihak Desa aktif, `surat.arsip`) | ✓ (`surat.arsip`; tanpa syarat pegawai aktif) |
| Cetak/unduh PDF | – | – | – | ✓ (surat selesai/diserahkan, `no_surat` terisi; bukan milik/tujuan petugas) | ✓ (surat selesai/diserahkan, `no_surat` terisi; tanpa syarat pegawai aktif) |
| Kelola penduduk | – | – | – | ✓ | ✓ |
| Kelola pegawai, RT/RW | – | – | – | – | ✓ |
| Kelola pengguna & akses | – | – | – | – | ✓ |
| Laporan | – | ringkas | ringkas | ✓ | ✓ |

## 4. Aturan
- Akun perangkat desa dibuat Admin (tidak ada registrasi publik).
- Penduduk terhubung ke satu record `penduduks` agar data pemohon terisi otomatis.
- Semua perubahan role/izin dicatat di log audit.
- Role Administrator tidak memberi izin memproses surat (pemisahan tugas). Akun multi-role Pihak Desa/RT/RW dengan penugasan aktif dan izin tahap dapat memproses melalui role penugasannya; Admin murni tidak dapat memproses.
- Arsip surat dan unduh PDF tersedia untuk Pihak Desa aktif berizin serta Administrator berizin; Administrator tidak memerlukan penugasan pegawai. Detail untuk Admin murni baca-saja dengan NIK dimasker, dan lampiran tetap tidak dapat dibuka.

## 5. Pertanyaan terbuka
- Bolehkah Desa menolak/mengembalikan surat ke RT/RW atau hanya ke Penduduk?
- Apakah RT/RW boleh mengajukan surat atas nama warga (layanan bantu)?
