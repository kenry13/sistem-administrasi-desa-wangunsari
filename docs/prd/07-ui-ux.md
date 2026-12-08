# 07 — UI/UX

Basis: **Flux UI + Tailwind CSS 4 + Livewire 4**. Sistem lama memakai sidebar kiri dengan grup menu, kartu statistik, dan mode gelap; pola itu dipertahankan, dengan perbaikan di bawah.

## 1. Prinsip
1. **Mobile-first untuk Penduduk** (mayoritas akses via HP), **desktop-first untuk petugas** (tabel & antrean).
2. Satu tujuan per layar; aksi utama selalu jelas (satu tombol primer).
3. Status selalu terlihat (badge berwarna + teks, bukan warna saja).
4. Bahasa sederhana, hindari istilah teknis; pesan error menjelaskan cara memperbaiki.
5. Aksesibel: kontras AA, fokus keyboard terlihat, ukuran sentuh ≥ 44px, ukuran font dasar ≥ 16px.

## 2. Layout
| Area | Saran |
|---|---|
| Sidebar (desktop) | Flux `sidebar` dengan grup: Layanan Surat, Data Kependudukan, Administrasi, Peralatan. Dapat dilipat; grup dirender sesuai permission |
| Mobile | Sidebar jadi drawer + **bottom navigation** 3–4 item untuk Penduduk (Beranda, Ajukan, Lacak, Akun) |
| Header | Pencarian global (NIK/nama/no. resi), notifikasi (lonceng), toggle tema, menu akun |
| Konten | Judul halaman + breadcrumb + area aksi di kanan; lebar maksimum ±1200px |
| Footer | Nama desa & versi, ringkas |

## 3. Identitas visual
- **Warna primer:** hijau zamrud/teal (desa, alam, resmi) — mis. Tailwind `emerald-600`; aksen emas/kuning lembut untuk sorotan; netral `zinc`/`slate`.
- **Status:** abu (draft), biru (menunggu), kuning/amber (perlu perbaikan/terlambat), hijau (selesai), merah (batal/ditolak).
- **Tipografi:** Inter atau Plus Jakarta Sans; judul 600, isi 400.
- **Logo & lambang desa** di sidebar dan kop surat PDF.
- **Mode gelap** dipertahankan (sudah ada di pengaturan tampilan).
- Sudut membulat sedang (`rounded-lg`), bayangan tipis, ruang putih lega.

## 4. Halaman kunci
### Dashboard
- Penduduk: kartu "Ajukan Surat Baru", daftar surat aktif dengan progress stepper mini, kartu "Perlu Perbaikan" bila ada.
- Petugas: kartu hitung antrean (Menunggu / Terlambat / Selesai hari ini), tabel antrean terbaru, aksi cepat.
- Admin: kartu statistik (pengguna, penduduk, surat), grafik surat per bulan & per jenis. Hilangkan kartu "Change Password" lama; pindahkan ke menu akun.

### Pengajuan surat
- Mulai dari **galeri kartu jenis surat** (ikon + deskripsi singkat + syarat dokumen).
- Formulir **wizard 3 langkah**: Data → Lampiran → Tinjau & Kirim; indikator langkah; data pemohon terisi otomatis dari profil.
- Simpan draft otomatis; validasi inline; pratinjau ringkasan sebelum kirim.

### Pelacakan
- Input nomor resi + daftar surat saya.
- **Timeline vertikal** (titik, waktu, aktor, catatan) + stepper horizontal: Penduduk → RT → RW → Desa → Selesai. Tahap aktif disorot, penolakan menampilkan alasan jelas dan tombol "Perbaiki".

### Antrean petugas
- Tabel dengan filter (status, jenis, tanggal), pencarian, kolom badge status, penanda terlambat.
- Klik baris → **panel samping (drawer)** berisi data pemohon, lampiran (pratinjau gambar), riwayat, dan tombol Setujui/Tolak. Tolak membuka modal alasan wajib.
- Aksi massal (opsional) untuk setujui beberapa.

### Data penduduk
- Tabel dengan pencarian NIK/nama, filter RT/RW, ekspor; form dalam modal atau halaman terpisah; tampilan detail dengan tab (Biodata, Keluarga, Riwayat Surat).

### Akses pengguna
- Matriks role × permission dengan toggle; pratinjau menu yang akan terlihat untuk role tersebut.

## 5. Komponen Flux yang dipakai
`flux:sidebar`, `flux:navlist`, `flux:table`, `flux:badge`, `flux:modal`, `flux:input`, `flux:select`, `flux:date-picker`, `flux:file-upload`, `flux:toast`, `flux:dropdown`, `flux:tabs`, `flux:callout`. Bangun komponen kustom: `status-badge`, `surat-timeline`, `surat-stepper`, `stat-card`, `empty-state`.

## 6. Kondisi khusus
- **Empty state** ramah ("Belum ada surat. Ajukan surat pertama Anda").
- **Loading**: skeleton / `wire:loading` pada tabel & tombol.
- **Error & konfirmasi**: toast untuk sukses; modal konfirmasi untuk aksi tak terbalik (batal, tolak).
- **Cetak**: stylesheet khusus; PDF A4/F4 dengan kop surat, margin standar, QR verifikasi.

## 7. Wireframe teks (sidebar petugas Desa)
```
[Logo] SID Wangunsari
─────────────────
 Dashboard
 LAYANAN SURAT
  Antrean Surat   (12)
  Arsip Surat
 DATA KEPENDUDUKAN
  Penduduk
  Penduduk Masuk
  Penduduk Keluar
 LAPORAN
─────────────────
 [Avatar] Nama · Jabatan ▾
```

## 8. Rekomendasi tambahan
- Buat **design token** (warna, radius, spasi) di `resources/css/app.css` agar mudah diganti tema.
- Uji di layar 360px dan 1366px.
- Lakukan uji coba kegunaan singkat dengan 3–5 warga dan 2–3 petugas sebelum rilis.
