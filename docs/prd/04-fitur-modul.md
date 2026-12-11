# 04 — Fitur & Modul

## 1. Peta menu (mengacu sistem lama)
Menu ditampilkan **sesuai role**; satu sidebar dengan grup yang dirender dari permission.

| Grup | Menu | Role |
|---|---|---|
| (Utama) | Dashboard | Semua |
| **Layanan Surat** | Pengajuan Surat | Penduduk |
| | Pelacakan Surat | Penduduk |
| | Antrean Surat | RT, RW, Desa |
| | Arsip Surat | Pihak Desa aktif, Admin |
| **Data Kependudukan** | Penduduk | Desa, Admin |
| | Penduduk Masuk | Desa, Admin |
| | Penduduk Keluar | Desa, Admin |
| | Kartu Keluarga *(fase lanjut)* | Desa, Admin |
| **Administrasi** | Kepegawaian (pegawai, jabatan) | Admin |
| | RT/RW | Admin |
| | Pengaturan (profil desa, nomor surat, template) | Admin |
| | Laporan | Desa, Admin (RT/RW ringkas) |
| **Peralatan** | Pengguna | Admin |
| | Akses Pengguna (role & permission) | Admin |
| | Menu Management *(opsional, lihat catatan)* | Admin |
| | Pengaturan Akun / Ganti Password | Semua |
| | Logout | Semua |

> Catatan: "Menu Management" di sistem lama membuat menu dinamis dari DB. Di versi baru disarankan menu **statis berbasis permission** (lebih sederhana dan aman). Kerjakan hanya bila desa benar-benar perlu mengubah menu sendiri.

## 2. Daftar fitur per modul

### M1 — Autentikasi & Akun *(sudah ada)*
- Login, logout, reset kata sandi, 2FA, profil, tema tampilan.
- Tambahan: kewajiban ganti kata sandi pada login pertama; 2FA wajib untuk Admin & Desa.

### M2 — Pengguna, Role & Akses
- CRUD pengguna oleh Admin; aktif/nonaktif; reset kata sandi.
- Penautan pengguna ↔ penduduk ↔ pegawai.
- Kelola role & permission; log perubahan.

### M3 — Master Wilayah & Kepegawaian
- CRUD RW, RT (dusun opsional), penugasan ketua RT/RW.
- CRUD pegawai & jabatan; penandatangan default surat.

### M4 — Kependudukan
- CRUD penduduk (NIK unik, KK, alamat, RT/RW, status).
- Pencarian, filter, impor Excel, ekspor.
- Penduduk Masuk / Keluar (mutasi sederhana dengan tanggal dan alasan).
- Riwayat perubahan data.
- Fase lanjut: Kartu Keluarga, kelahiran, kematian.

### M5 — Persuratan (inti)
Lihat [05-alur-surat.md](./05-alur-surat.md). Ringkasan fitur:
- Pengajuan surat berformulir (wizard) per jenis, prefill dari data penduduk.
- Unggah lampiran (KTP, KK, PBB) ke penyimpanan privat.
- Antrean RT / RW / Desa dengan filter status, tanggal, jenis.
- Aksi: setujui, tolak (wajib alasan), teruskan, beri nomor, selesaikan, serahkan, batalkan.
- Pelacakan berbasis nomor resi + timeline.
- Cetak/unduh PDF on-demand untuk Surat Keterangan dan Domisili; jenis lain belum didukung. QR verifikasi belum termasuk tahap ini.
- Arsip Surat tersedia untuk Pihak Desa aktif dan Admin; warga mengambil surat cetak di kantor desa.
- Notifikasi (di aplikasi; WhatsApp/email opsional) tiap perubahan status.
- Penomoran surat otomatis, aman konkurensi, reset per tahun.

### M6 — Dashboard
- Penduduk: surat aktif, perlu perbaikan, riwayat singkat.
- RT/RW/Desa: jumlah antrean, surat lewat SLA, aktivitas terbaru.
- Admin: total pengguna, penduduk, surat per status/jenis, grafik bulanan.

### M7 — Laporan
- Rekap surat per periode/jenis/status/RT-RW; rekap penduduk.
- Ekspor Excel/PDF.

### M8 — Pengaturan & Audit
- Profil desa (nama, logo, alamat, kades), format nomor surat, template teks.
- Log aktivitas (siapa, kapan, apa) dapat dicari.

## 3. Prioritas (MoSCoW)
| Prioritas | Fitur |
|---|---|
| Must | M1–M3, M4 (penduduk), M5 (5 jenis surat aktif), M6 dasar |
| Should | Penduduk masuk/keluar, laporan, notifikasi, QR verifikasi, log audit |
| Could | Kartu Keluarga, Surat Kematian, WhatsApp, impor massal |
| Won't (rilis ini) | Bansos, inventaris, keuangan, API publik |

## 4. Pertanyaan terbuka
- Jenis tambahan apa yang diminta desa (SKTM, SKCK pengantar, usaha)? Rancang agar jenis surat bisa ditambah tanpa mengubah alur.
