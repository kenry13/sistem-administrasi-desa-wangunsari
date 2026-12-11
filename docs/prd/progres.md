# Progres Pengembangan Proyek

## 1. Informasi Proyek

- **Nama proyek:** SID Wangunsari — Sistem Informasi Desa Wangunsari
- **Deskripsi singkat:** Aplikasi administrasi desa berbasis web untuk akun dan akses, wilayah, kepegawaian, kependudukan, mutasi, dan alur pengajuan surat desa.
- **Lokasi repository:** `C:\Codes\PKM\sid-wangunsari`
- **Tanggal audit terakhir:** 11 Desember 2026
- **Branch aktif:** `develop`
- **Commit aktif:** `3473f06` — merge antrean, detail, dan pelacakan surat
- **Kondisi Git:** worktree bersih dan branch sinkron dengan `origin/develop`.
- **Kondisi umum:** Fondasi, master data, kependudukan, pengajuan surat, tindakan status surat, antrean, detail, dan pelacakan sudah terintegrasi. Fitur cetak/notifikasi, laporan, pengaturan operasional, arsip, serta impor data lama belum tersedia. Pengujian otomatis utama lulus.

## 2. Ringkasan Progres

Modul yang ditemukan sudah terimplementasi secara substansial atau terintegrasi:

- Autentikasi dan akun.
- Pengguna serta matriks akses.
- Wilayah dan ketua wilayah.
- Kepegawaian dan jabatan.
- Penduduk serta mutasi.
- Import dan ekspor penduduk.
- Persuratan inti, pengajuan, antrean, detail, pelacakan, lampiran privat, dan aksi transisi.

Modul atau fitur yang masih menunggu pekerjaan:

- PDF surat dan QR verifikasi.
- Notifikasi in-app dan kanal eksternal.
- Arsip surat operasional.
- Laporan surat dan penduduk.
- Pengaturan profil desa dan format nomor surat melalui UI.
- Impor data lama melalui Artisan command.
- Surat Kartu Keluarga dan Surat Kematian.
- Dashboard dan UI lanjutan yang masih memakai placeholder.
- Verifikasi browser/manual responsif 360 px dan 1366 px.

## 3. Status Pengembangan Modul

| No | Modul | Status | Ringkasan Implementasi | Bukti Implementasi |
|---|---|---|---|---|
| 1 | Autentikasi | Selesai | Login email/NIK, akun aktif/nonaktif, 2FA bawaan Fortify, ganti kata sandi wajib, reset kata sandi, dan logout. | `routes/web.php`, `config/fortify.php`, `app/Providers/FortifyServiceProvider.php`, `resources/views/pages/auth/` |
| 2 | Pengguna & Akses | Selesai | CRUD pengguna, reset kata sandi, aktif/nonaktif, tautan penduduk, sinkron role, matriks izin, dan log perubahan. | `app/Livewire/Forms/PenggunaForm.php`, `resources/views/pages/pengguna/⚡index.blade.php`, `resources/views/pages/pengguna/⚡akses.blade.php`, `app/Actions/Pengguna/`, `app/Actions/Akses/` |
| 3 | Wilayah & Ketua | Selesai | CRUD RW/RT, penetapan ketua aktif, riwayat ketua, validasi domisili, dan sinkron role. | `app/Livewire/Forms/Wilayah/`, `app/Actions/Wilayah/`, `app/Queries/Wilayah/` |
| 4 | Kepegawaian | Selesai | CRUD jabatan dan pegawai, Kepala Desa tunggal, status aktif, pengakhiran penugasan, dan sinkron role. | `app/Livewire/Forms/Kepegawaian/`, `app/Actions/Kepegawaian/`, `app/Queries/Kepegawaian/` |
| 5 | Penduduk | Selesai | CRUD, detail, pencarian/filter, masking NIK, log akses NIK, mutasi masuk/keluar, impor/ekspor Excel. | `app/Livewire/Forms/Penduduk/`, `app/Actions/Penduduk/`, `app/Services/Penduduk/`, `app/Queries/Penduduk/` |
| 6 | Dashboard | Selesai dasar | Dashboard berbasis role dengan statistik pengguna, penduduk, surat aktif, perlu perbaikan, dan antrean. | `app/Http/Controllers/DashboardController.php`, `resources/views/dashboard.blade.php` |
| 7 | Persuratan inti | Selesai | Enum status/jenis, state machine, Action transisi, transaksi atomic, tracking append-only, policy, penomoran ter-lock. | `app/Services/Surat/`, `app/Actions/Surat/`, `app/Policies/SuratPolicy.php`, `app/Models/Surat/` |
| 8 | Pengajuan Surat | Selesai dasar | Wizard Keterangan dan Domisili, draft, lampiran privat, validasi kelengkapan, batal, dan ajukan ulang. | `app/Livewire/Forms/Surat/PengajuanSuratForm.php`, `resources/views/pages/surat/⚡pengajuan.blade.php`, `tests/Feature/SuratPengajuanTest.php` |
| 9 | Antrean & Detail | Selesai | Antrean per tahap/wilayah, detail berbasis policy, aksi Desa/RT/RW, SLA visual, timeline, dan pelacakan warga. | `resources/views/pages/surat/⚡antrean.blade.php`, `resources/views/pages/surat/⚡detail.blade.php`, `resources/views/pages/surat/⚡pelacakan.blade.php` |
| 10 | Lampiran Surat | Selesai dasar | Penyimpanan private disk, route ber-policy, validasi upload, dan log akses lampiran. | `app/Actions/Surat/UnggahLampiranSurat.php`, `app/Policies/SuratLampiranPolicy.php`, `app/Http/Controllers/SuratLampiranController.php` |
| 11 | Arsip Surat | Menunggu integrasi | Route dan menu tersedia, tetapi mengarah ke halaman placeholder. | `routes/web.php`, `resources/views/pages/placeholder.blade.php` |
| 12 | Cetak/PDF & QR | Belum dimulai | Tidak ditemukan template PDF, controller cetak, library PDF, atau QR pada source aplikasi. | Tidak ada implementasi relevan ditemukan |
| 13 | Notifikasi | Belum dimulai | Tabel notifikasi tersedia, tetapi tidak ditemukan Notification class, listener status surat, atau pengiriman. | `database/migrations/2026_12_05_132148_create_notifications_table.php`; tidak ada implementasi di `app/Notifications/` |
| 14 | Laporan | Belum dimulai | Route dan menu tersedia, tetapi mengarah ke halaman placeholder. | `routes/web.php`, `resources/views/pages/placeholder.blade.php` |
| 15 | Pengaturan Desa | Belum dimulai | Migration/settings dan seeder bawaan tersedia, tetapi UI Pengaturan hanya placeholder. | `app/Models/Setting.php`, `database/seeders/SettingSeeder.php`, `routes/web.php` |
| 16 | Migrasi Data Lama | Belum dimulai | Belum ditemukan command rekonsiliasi atau pemetaan dump lama. | Tidak ada `app/Console/Commands/sid:import-lama` ditemukan |
| 17 | Kartu Keluarga/Kematian | Belum dimulai | Tidak ada migration dan UI aktif untuk kedua jenis surat tersebut. | Tidak ada tabel/model implementasi ditemukan |

## 4. Fitur yang Sudah Selesai

| Modul | Fitur | Implementasi | Lokasi File | Status Pengujian |
|---|---|---|---|---|
| Autentikasi | Login email atau NIK, akun nonaktif, ganti kata sandi | Fortify + middleware wajib ganti kata sandi | `app/Providers/FortifyServiceProvider.php`, `routes/web.php`, `resources/views/pages/auth/` | Teruji |
| Pengguna | Buat, ubah, aktifkan/nonaktifkan, reset sandi | Action dan Livewire form | `app/Actions/Pengguna/`, `app/Livewire/Forms/PenggunaForm.php` | Teruji |
| Akses | Matriks izin dan sinkron role | Spatie permission + aksi sinkron | `app/Livewire/Forms/AksesForm.php`, `app/Actions/Akses/SinkronIzin.php` | Teruji |
| Wilayah | CRUD RW/RT dan riwayat ketua | Action, query, Livewire, model | `app/Actions/Wilayah/`, `app/Queries/Wilayah/`, `app/Livewire/Forms/Wilayah/` | Teruji |
| Kepegawaian | Jabatan dan pegawai aktif/nonaktif | Action dan komponen pegawai | `app/Actions/Kepegawaian/`, `resources/views/pages/pegawai/⚡index.blade.php` | Teruji |
| Penduduk | CRUD, detail, filtering, mutasi, impor/ekspor | Action, query, spreadsheet, Livewire | `app/Actions/Penduduk/`, `app/Queries/Penduduk/`, `app/Services/Penduduk/PendudukSpreadsheet.php` | Teruji |
| Persuratan | State machine dan tracking | Peta transisi + pencatat transisi dalam DB transaction | `app/Services/Surat/PetaTransisiSurat.php`, `app/Services/Surat/PencatatTransisiSurat.php` | Teruji |
| Persuratan | Setujui, tolak, terima, teruskan, nomor, selesai, serahkan, batal | Action domain per use case | `app/Actions/Surat/` | Teruji |
| Pengajuan | Draft Keterangan/Domisili dan lampiran | Wizard Livewire, validasi, penyimpanan private | `app/Livewire/Forms/Surat/PengajuanSuratForm.php`, `app/Actions/Surat/SimpanDraftSurat.php` | Teruji |
| Antrean | RT/RW/Desa berdasarkan wilayah dan status | Query scope + Policy | `app/Queries/Surat/DaftarAntreanSuratQuery.php`, `app/Models/Surat/Surat.php` | Teruji |
| Pelacakan | Cari resi dan riwayat warga | Query scoped pemilik/tujuan | `app/Queries/Surat/DaftarPelacakanSuratQuery.php`, `resources/views/pages/surat/⚡pelacakan.blade.php` | Teruji |

## 5. Fitur yang Sedang Dikerjakan

Tidak ada indikasi branch fitur aktif atau worktree yang sedang mengerjakan fitur baru pada audit ini. Berkas implementasi berikut merupakan sebagian implementasi yang masih perlu penyelesaian sesuai PRD:

| Modul | Fitur | Progres Aktual | Kekurangan | Langkah Penyelesaian |
|---|---|---|---|---|
| Pengaturan | Format nomor dan profil desa | Tabel settings dan seeder tersedia | Tidak ada UI pengelolaan dan belum ada policy/action khusus | Bangun UI/action setelah keputusan profil dan format dari desa |
| Arsip | Arsip surat | Permission, route, dan status selesai/diserahkan tersedia | Halaman masih placeholder tanpa daftar/unduh | Implementasikan daftar arsip ber-filter dan Policy |
| Surat Kelahiran/Pindah/Nikah | Pengajuan kelima jenis awal | Skema detail dan model terdapat untuk kelahiran, pindah, nikah | Pengajuan UI belum diaktifkan; keputusan PRD menetapkan belum aktif sampai tahap berikutnya | Aktifkan wizard dan tes kelengkapan setelah aturan desa final |
| 2FA | Wajib untuk Admin dan Desa | Model/route dan halaman setting 2FA tersedia | Belum ditemukan penegakan wajib 2FA berbasis role di middleware | Tambahkan kebijakan login setelah keputusan operasional |

## 6. Fitur yang Belum Dikerjakan

| Modul | Fitur | Deskripsi Kebutuhan | Dependensi | Prioritas |
|---|---|---|---|---|
| PDF | Cetak/unduh surat per jenis | Template per jenis, kop desa, nomor, penandatangan, dan QR verifikasi | Penataan template, format nomor, penandatangan | Tinggi |
| Notifikasi | Pemberitahuan perubahan status | In-app wajib; email/WhatsApp bersifat keputusan | Keputusan kanal dan job/queue | Sedang |
| Laporan | Rekap surat dan penduduk | Filter periode/status/jenis/wilayah serta ekspor | Hak laporan dan penyamaan format | Sedang |
| Arsip | Pencarian dan unduh arsip | Daftar surat selesai/diserahkan dengan filter | PDF atau definisi arsip akhir | Tinggi |
| Migrasi | `sid:import-lama` | Import idempoten, crosswalk, checkpoint, rekonsiliasi, dan pemindahan lampiran | Data lama/dump di luar repo, backup, rekonsiliasi | Tinggi sebelum produksi |
| Kartu Keluarga | Surat KK | Detail dan workflow khusus fase lanjut | Keputusan desa dan model pendukung | Rendah |
| Kematian | Surat kematian | Detail dan workflow khusus fase lanjut | Keputusan desa | Rendah |
| Inventaris/Bansos/Keuangan | Modul luar scope rilis | Belum ada kebutuhan implementasi pada PRD saat ini | Keputusan pengembangan lanjutan | Rendah |

## 7. Status Database

- Terdapat 28 migration, termasuk migration pengguna dasar, spatie permission, 24 migration domain menurut catatan progres lama, queue/cache/session, notifikasi, dan activity log.
- Tabel domain utama tersedia: `users`, `rws`, `rts`, `penduduks`, `penduduk_mutasis`, `pegawai_jabatans`, `pegawais`, `ketua_rws`, `ketua_rts`, `surats`, `surat_trackings`, `surat_pihaks`, detail surat Keterangan/Domisili/Kelahiran/Pindah/Nikah, lampiran, penomoran, setting, dan activity log.
- Migration notifikasi tersedia, tetapi belum terdapat implementasi penggunaannya.
- Seeder referensi tersedia dan idempoten untuk role/permission, wilayah, jabatan, jenis keterangan, setting, admin, serta akun demo lokal/staging.
- Factory tersedia untuk wilayah, penduduk, pegawai, pengguna, surat, pihak surat, dan tracking.
- Belum ada migration atau model untuk `surat_kartu_keluargas`, `surat_kematians`, atau modul Kartu Keluarga/Kematian.
- Migrasi data lama belum tersedia sehingga integrasi data nyata dari sistem lama belum dapat diverifikasi.
- Keputusan database sudah menghindari data penduduk asli di seeder/repository.

## 8. Status UI/UX dan Halaman Website

| Halaman | Fungsi | Status Tampilan | Status Integrasi Backend | Kekurangan |
|---|---|---|---|---|
| Login & reset | Autentikasi, lupa/reset, 2FA | Tersedia dalam bahasa Indonesia | Terintegrasi Fortify | Wajib 2FA berbasis role belum terverifikasi |
| Dashboard | Ringkasan per role | Tersedia | Terhubung ke query database nyata | Grafik admin dan kartu aktivitas lanjutan belum ditemukan |
| Pengajuan Surat | Draft Keterangan/Domisili | Tersedia responsif berbasis Flux | Terhubung ke Action dan lampiran private | Jenis Kelahiran/Pindah/Nikah belum aktif |
| Pelacakan | Daftar surat dan pencarian resi | Tersedia | Scoped kepada pemilik/tujuan | Cetak/unduh PDF belum tersedia |
| Antrean Surat | Filter dan tindakan RT/RW/Desa | Tersedia | Terhubung ke scope, Policy, dan Action | Pemeriksaan manual browser belum tercatat |
| Detail Surat | Informasi, timeline, lampiran, aksi | Tersedia | Berbasis surat, Policy, dan transisi | PDF dan riwayat cetak belum tersedia |
| Pengguna | CRUD akun dan reset sandi | Tersedia | Terhubung ke repository/Action | Tidak ditemukan masalah utama pada inspeksi kode |
| Akses | Matriks role dan permission | Tersedia | Terhubung ke Spatie permission | Pratinjau menu dinamis tidak terlihat sebagai fitur terpisah |
| Wilayah | RW/RT dan ketua | Tersedia | Terhubung ke Action dan riwayat | Butuh data RT/RW asli untuk validasi |
| Kepegawaian | Jabatan dan pegawai | Tersedia | Terintegrasi | Nama jabatan asli masih perlu keputusan |
| Penduduk | CRUD, detail, mutasi, impor/ekspor | Tersedia | Terintegrasi | Responsivitas dan pencarian data nyata perlu validasi |
| Arsip | Arsip surat | Placeholder | Route dengan permission | Belum ada daftar atau hasil arsip |
| Pengaturan | Profil dan format nomor | Placeholder | Route dengan permission | Belum ada form dan Action |
| Laporan | Rekap dan ekspor | Placeholder | Route dengan permission | Belum ada report/query/export |

## 9. Status Pengujian dan Kualitas Kode

- `php artisan test --compact`: **189 tes lulus, 1339 assertion lulus**.
- Waktu eksekusi tercatat sekitar 36 detik.
- `vendor/bin/pint --test --format agent`: lulus.
- `vendor/bin/phpstan analyse --no-progress`: lulus tanpa temuan.
- `npm.cmd run build`: lulus; Vite menghasilkan manifest dan aset.
- Perintah `npm run build` pertama kali gagal karena PowerShell execution policy pada `npm.ps1`; penggunaan `npm.cmd run build` berhasil.
- Pengujian browser otomatis dan smoke test manual desktop/mobile belum ditemukan.
- Tidak ditemukan hasil Playwright/browser test dalam repository.
- Tes mencakup autentikasi, role/navigation, pengguna, akses, wilayah, pegawai, penduduk, mutasi, impor/ekspor, dashboard, surat, lampiran, action, dan seeder.

## 10. Kendala dan Kekurangan

| Kelompok | Temuan | Dampak | Solusi yang Disarankan |
|---|---|---|---|
| Fitur | PDF, QR, notifikasi, laporan, arsip, dan pengaturan belum selesai | Siklus surat belum dapat dicetak/dilaporkan sepenuhnya | Kerjakan sesudah alur surat inti stabil dan keputusan PDF/notifikasi diputuskan |
| Migrasi | Tidak ada command impor data lama | Risiko data lama belum bisa dipindahkan ke produksi | Implementasikan audit source, batch, checkpoint, dan rekonsiliasi |
| Keamanan | Wajib 2FA Admin/Desa belum terlihat ditegakkan sebagai kondisi login | Sesuai PRD, login sensitif belum tentu memenuhi aturan 2FA wajib | Tambahkan middleware/policy penegakan 2FA |
| UI/UX | Arsip, pengaturan, dan laporan hanya placeholder | Navigasi masih menampilkan menu tanpa fungsi lengkap | Ganti placeholder dengan implementasi sesuai prioritas |
| Pengujian | Belum ada bukti uji browser/manual 360 px dan 1366 px | Risiko layout dan interaksi pada perangkat nyata | Jalankan smoke test manual dan browser |
| Data | Nama jabatan, pembagian RT, dan format penandatangan belum dikonfirmasi | Seeder dan penandatangan masih bersifat sementara | Konfirmasi pihak desa sebelum rilis |
| Deployment | Belum ada CI, backup, monitoring, atau prosedur produksi dalam audit source | Operasional produksi belum terverifikasi | Tambahkan workflow dan prosedur deployment |

## 11. Kebutuhan Pengembangan

### A. Kebutuhan Teknis

- Library PDF/QR bila diputuskan untuk implementasi cetak.
- Template cetak per jenis surat.
- Mekanisme Notification/queue untuk status surat.
- Query dan ekspor laporan surat/penduduk.
- Implementasi arsip surat dan pengaturan desa.
- Artisan command impor data lama beserta rekonsiliasi.
- CI untuk Pint, Larastan, Pest, dan build frontend.
- Queue worker dan scheduler untuk job, backup, dan pemeliharaan.
- Konfigurasi HTTPS, cookie aman, backup terenkripsi, monitoring, dan health check untuk produksi.

### B. Kebutuhan Data

- Nama jabatan perangkat desa yang sebenarnya.
- Pembagian RW/RT aktual bila tidak sama dengan asumsi lima RT per RW.
- Format nomor surat dan penandatangan spesifik.
- Data lama untuk pilot migrasi, disimpan di luar repository.
- Profil desa aktual: nama, alamat, wilayah administratif, logo, dan kode.

### C. Kebutuhan UI/UX

- Template dan layout cetak surat.
- Daftar arsip dengan filter dan aksi unduh.
- Halaman pengaturan profil desa dan nomor surat.
- Laporan dengan tabel, filter, dan ekspor.
- Pengujian visual dan kegunaan di layar 360 px dan 1366 px.

### D. Kebutuhan Keputusan Bisnis

- Apakah surat ditandatangani digital/QR atau cetak manual.
- Kanal notifikasi wajib dan opsional.
- Jenis surat tambahan yang akan diaktifkan.
- Alur persetujuan desa lanjutan bila dibutuhkan.
- Batas waktu SLA per tahap selain ambang visual 2 hari kerja.
- Identitas login warga yang definitif.

## 12. Roadmap dan Langkah Selanjutnya

| Prioritas | Modul/Fitur | Pekerjaan yang Harus Dilakukan | Dependensi | Kriteria Selesai |
|---|---:|---|---|---|
| 1 | Keputusan operasional | Konfirmasi penandatangan, format nomor, QR/cetak, kanal notifikasi, dan pembagian RT/RW aktual | Pihak desa | Keputusan tercatat di dokumen PRD |
| 2 | Pengaturan Desa | Implementasi profil desa, format nomor, dan pemilihan penandatangan | Keputusan prioritas 1 | Pengaturan tersimpan, terotorisasi, dan diuji |
| 3 | PDF & Arsip | Buat template cetak per jenis aktif, QR bila diputuskan, serta daftar arsip | Pengaturan, desain kop/template | PDF dapat dibuat/dicetak/diunduh dan arsip dapat dicari |
| 4 | Laporan | Implementasi rekap surat/penduduk dan ekspor | Query/data perizinan | Filter dan ekspor diuji |
| 5 | Notifikasi | Implementasi in-app; tambahkan kanal eksternal bila dipilih | Keputusan kanal dan queue | Event status menghasilkan notifikasi terverifikasi |
| 6 | Migrasi Data Lama | Bangun/import audit, batch, rekonsiliasi, dan pemindahan lampiran | Data nyata dan backup | Rekonsiliasi lolos tanpa relasi/NIK hilang |
| 7 | Jaminan Rilis | CI, backup, monitoring, queue worker, smoke test, dan pilot | Semua modul rilis | Build dan tes otomatis hijau, pilot terverifikasi |
| 8 | Fase lanjut | Aktifkan Kelahiran/Pindah/Nikah atau tambah KK/Kematian sesuai keputusan | Keputusan desa | Wizard, policy, lampiran, Action, dan tes lengkap |

## 13. Hal yang Membutuhkan Keputusan Pemilik Proyek

- Nama jabatan perangkat desa yang aktual dan siapa penandatangan spesifik.
- Pilihan tanda tangan digital/QR atau cetak manual.
- Pembagian RT aktual jika berbeda dari lima RT setiap RW.
- Kanal notifikasi in-app, email, atau WhatsApp.
- Jenis surat tambahan yang akan dimulai sesudah v1.
- Format dan reset nomor surat per jenis.
- Apakah 2FA harus diwajibkan untuk semua Admin dan Pihak Desa.
- Jadwal pilot dan kebutuhan ekspor atau laporan untuk operasional desa.

## 14. Riwayat Pembaruan Progres

| Tanggal | Perubahan | Modul Terdampak | Keterangan |
|---|---|---|---|
| 11 Desember 2026 | Dokumen progres dibuat berdasarkan audit proyek aktual | Seluruh modul | Audit mencakup dokumentasi PRD, source code, routes, migration, seeder, UI, test, hasil build, kualitas kode, dan status Git. |
