# 01 — Overview

## 1. Latar belakang
Desa Wangunsari memiliki sistem lama "SI Surat Desa" (Laravel 9, Jetstream, Laravel Mix) yang mengelola data kependudukan dan persuratan. Sistem tersebut akan dibangun ulang di atas fondasi baru (Laravel 13, Livewire 4, Fortify, Flux UI, Tailwind 4) agar lebih mudah dirawat, lebih aman, dan lebih teruji.

Kondisi proyek baru saat ini: baru ada login, 2FA, reset kata sandi, dashboard placeholder, dan pengaturan akun. Belum ada tabel domain, role, maupun hak akses.

## 2. Tujuan
1. Menyediakan layanan surat desa secara daring dari pengajuan hingga hasil diterima warga.
2. Memangkas proses manual berjenjang Penduduk → RT → RW → Desa dengan pelacakan yang transparan.
3. Mengelola data kependudukan dasar sebagai referensi surat.
4. Menjamin keamanan data pribadi melalui otorisasi berbasis role dan cakupan wilayah.
5. Memudahkan migrasi data dari sistem lama tanpa kehilangan riwayat.

## 3. Di luar ruang lingkup
- Website profil desa untuk publik (aplikasi terpisah).
- Registrasi publik mandiri (akun dibuat/diverifikasi perangkat desa).
- Modul bantuan sosial, inventaris, keuangan desa (ditunda, lihat roadmap).
- Aplikasi mobile native (cukup web responsif).

## 4. Pengguna sasaran
| Pengguna | Kebutuhan utama |
|---|---|
| Penduduk | Mengajukan surat, memantau status, mengunduh hasil |
| Ketua RT | Memeriksa dan menyetujui/menolak pengajuan wilayahnya |
| Ketua RW | Memeriksa pengajuan yang sudah disetujui RT di wilayahnya |
| Pihak Desa (staf/kaur/sekdes/kades) | Memproses, menomori, menandatangani, menyelesaikan surat |
| Administrator | Kelola pengguna, role, master data, pengaturan, laporan |

## 5. Metrik keberhasilan
- Waktu rata-rata pengajuan → selesai turun dibanding proses manual (baseline diukur di fase pilot).
- 100% surat memiliki riwayat tracking lengkap.
- 0 temuan akses lintas RT/RW pada uji otorisasi.
- Cakupan tes otomatis alur surat ≥ 80%.
- Migrasi data lama lolos rekonsiliasi (jumlah baris, nomor surat, file).

## 6. Asumsi
- Basis data MySQL/MariaDB; dev di Laragon.
- Bahasa UI Indonesia, zona waktu `Asia/Jakarta`.
- Data penduduk lama (~3.316 pengguna terlihat di dashboard lama) akan diimpor.

## 7. Pertanyaan terbuka
- Apakah surat hasil ditandatangani digital (TTD/QR) atau dicetak manual?
- Apakah penduduk login dengan NIK, email, atau nomor HP?
- Apakah surat Kartu Keluarga dan Kematian diaktifkan di versi baru?
