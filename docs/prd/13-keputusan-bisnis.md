# 13 — Keputusan Bisnis yang Sudah Disepakati

Daftar aturan yang sudah diputuskan selama pengembangan. **AI wajib mengikuti dan tidak menebak ulang.** Kalau ada yang perlu diubah, ubah dokumen ini lebih dulu, baru kodenya.

## Akun dan akses
- Tidak ada registrasi publik. Akun dibuat Administrator.
- Login dengan email atau NIK. Akun nonaktif ditolak dengan pesan umum.
- Akun baru: kata sandi sementara acak (tampil sekali), `must_change_password = true`.
- NIK akun mengikuti NIK penduduk yang ditautkan dan tidak boleh berbeda.
- Tidak ada hapus akun, hanya nonaktifkan. Administrator aktif terakhir tidak boleh dinonaktifkan atau dilepas rolenya. Administrator tidak boleh menonaktifkan dirinya sendiri.
- Administrator tidak memiliki izin memproses surat (`surat.proses-*` terkunci).
- Role RT/RW/Pihak Desa otomatis mengikuti penugasan aktif. Akun multi-role: cakupan digabung (OR).

## Wilayah dan kepegawaian
- Nomor RW unik. Nomor RT unik per RW. RW sebuah RT tidak bisa diubah saat edit.
- Hapus RW/RT hanya bila kosong (tanpa RT, penduduk, surat, atau riwayat ketua, termasuk data yang soft-delete).
- Satu ketua aktif per RT/RW. Ketua baru menutup ketua lama. Ketua harus berdomisili di wilayahnya. Riwayat ketua disimpan.
- Hanya satu jabatan bertanda Kepala Desa (otomatis menghapus tanda sebelumnya). Jabatan terpakai tidak bisa dihapus.
- Satu penduduk tidak boleh menjadi pegawai aktif ganda. Hapus pegawai: soft delete dengan konfirmasi.

## Penduduk dan mutasi
- NIK 16 digit unik. Tanggal lahir tidak boleh di masa depan. Tanggal meninggal wajib bila status meninggal.
- Hapus penduduk ditolak bila punya akun, jabatan aktif, atau surat. Gunakan perubahan status.
- Mengubah NIK penduduk yang punya akun ikut mengubah `users.nik` (satu transaksi).
- Mutasi masuk: bisa membuat penduduk baru **atau** menautkan penduduk yang sudah ada.
- Mutasi keluar: peringatan + konfirmasi bila ada akun, jabatan, atau surat berjalan. Surat tidak dibatalkan otomatis.
- Status pindah atau meninggal: akun dinonaktifkan, penugasan aktif diakhiri, role disinkronkan.
- NIK penuh hanya terlihat oleh pemegang `penduduk.kelola`. Setiap tampilan NIK penuh dicatat di log (tanpa menyimpan NIK).

## Impor dan ekspor penduduk
- Pratinjau wajib sebelum impor. NIK yang sudah ada: lewati (default); mode perbarui perlu konfirmasi eksplisit.
- Mode perbarui hanya menimpa sel yang terisi. Impor tidak pernah mengubah NIK, akun, ketua, atau pegawai.
- Impor yang mengubah status penduduk lama menjadi pindah atau meninggal ditolak (lewat halaman Penduduk).
- Maksimal 2 MB / 2000 baris. Di atas 500 baris masuk antrean. File sementara dihapus setelah selesai atau 24 jam.
- Ekspor mengikuti filter aktif. NIK dimasker untuk pengguna tanpa `penduduk.kelola`. Formula injection dinetralkan.

## Persuratan (sudah ditetapkan di PRD, dikerjakan di Prompt 9+)
- Status memakai enum `StatusSurat`. Tracking append-only. Header dan tracking berubah bersamaan dalam transaksi.
- Penolakan dan pembatalan wajib alasan. Pembatalan hanya di `draft`, `menunggu_rt`, `menunggu_rw`.
- Snapshot nama, NIK, penandatangan tidak berubah mengikuti profil terkini.
- Nomor surat dibuat sekali, aman dari nomor ganda, tidak berubah setelah `selesai`.
- Lampiran di disk privat, diakses lewat route ber-policy.

## Data dan keamanan
- Data penduduk asli tidak masuk repo, seeder, atau prompt AI.
- Seeder referensi idempoten. Akun demo hanya di `local` dan `staging`.
- Log audit tidak memuat kata sandi atau NIK penuh.
- Satu perintah tes dalam satu waktu (database test dipakai bersama).
