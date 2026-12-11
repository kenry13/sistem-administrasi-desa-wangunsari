# 13 — Keputusan Bisnis yang Sudah Disepakati

Daftar aturan yang sudah diputuskan selama pengembangan. **AI wajib mengikuti dan tidak menebak ulang.** Kalau ada yang perlu diubah, ubah dokumen ini lebih dulu, baru kodenya.

## Akun dan akses
- Tidak ada registrasi publik. Akun dibuat Administrator.
- Administrator adalah admin dari pihak desa sendiri; sistem diserahkan penuh kepada desa.
- Login dengan email atau NIK. Akun nonaktif ditolak dengan pesan umum.
- Akun baru: kata sandi sementara acak (tampil sekali), `must_change_password = true`.
- NIK akun mengikuti NIK penduduk yang ditautkan dan tidak boleh berbeda.
- Tidak ada hapus akun, hanya nonaktifkan. Administrator aktif terakhir tidak boleh dinonaktifkan atau dilepas rolenya. Administrator tidak boleh menonaktifkan dirinya sendiri.
- Role Administrator tidak memberi izin memproses surat (`surat.proses-*` terkunci). Akun multi-role Pihak Desa/RT/RW dengan penugasan aktif dan izin tahap dapat memproses melalui role penugasannya; Admin murni tetap ditolak.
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
- Pada halaman data penduduk, NIK penuh hanya terlihat oleh pemegang `penduduk.kelola` dan setiap tampilan dicatat di log tanpa menyimpan NIK. Di detail surat, NIK snapshot penuh dapat dilihat pegawai Desa aktif yang berwenang dengan `surat.proses-desa`; warga dan petugas RT/RW melihat NIK dimasker. Membuka detail surat tidak dicatat sebagai akses NIK dan log tidak boleh menyimpan NIK.

## Impor dan ekspor penduduk
- Pratinjau wajib sebelum impor. NIK yang sudah ada: lewati (default); mode perbarui perlu konfirmasi eksplisit.
- Mode perbarui hanya menimpa sel yang terisi. Impor tidak pernah mengubah NIK, akun, ketua, atau pegawai.
- Impor yang mengubah status penduduk lama menjadi pindah atau meninggal ditolak (lewat halaman Penduduk).
- Maksimal 2 MB / 2000 baris. Di atas 500 baris masuk antrean. File sementara dihapus setelah selesai atau 24 jam.
- Ekspor mengikuti filter aktif. NIK dimasker untuk pengguna tanpa `penduduk.kelola`. Formula injection dinetralkan.

## Persuratan (sudah ditetapkan di PRD, dikerjakan di Prompt 9+)
- Status memakai enum `StatusSurat`. Tracking append-only. Header dan tracking berubah bersamaan dalam transaksi.
- Peta transisi menjadi satu sumber kebenaran untuk Action. Setiap transisi mengunci baris surat, membaca ulang status, dan menulis header serta tracking secara atomik.
- Penolakan dan pembatalan wajib alasan. Pembatalan pemilik diizinkan pada `draft`, `menunggu_rt`, `menunggu_rw`, dan `perlu_perbaikan`.
- Pengajuan ulang setelah penolakan kembali ke RT dan mengulang rantai persetujuan.
- Petugas tidak boleh memproses surat bila ia pemohon atau penduduk tujuan. Role Administrator tidak memberi izin memproses; akun yang juga memiliki role pemrosesan, izin, dan penugasan aktif dapat bertindak melalui role tersebut. Pengguna multi-role mendapat gabungan cakupan, tetapi masa jabatan ketua harus sedang berlaku.
- Semua pengguna berizin `surat.proses-desa` yang memiliki penugasan pegawai aktif dapat memproses tahap Desa. Penerusan ke pegawai aktif dengan jabatan `menerima_surat` hanya catatan penugasan, bukan pembatas akses.
- Antrean RT hanya berisi `menunggu_rt`, RW hanya `menunggu_rw`, dan Desa berisi `menunggu_desa` serta `diproses_desa`. Data RT/RW mengikuti cakupan `Surat::untukPengguna` dan masa jabatan aktif; akun multi-role melihat gabungan tahapnya. Surat milik petugas atau yang ditujukan kepadanya tidak masuk antrean, tetapi tetap dapat dilihat melalui Pelacakan.
- Detail surat dapat dilihat pemohon/penduduk tujuan, ketua RT/RW aktif untuk semua status surat dalam wilayahnya (cakupan tetap mengikuti `Surat::untukPengguna`), pegawai Desa aktif berizin, serta Administrator. Admin murni mendapat detail baca-saja untuk semua status, NIK dimasker, tanpa tombol aksi dan tanpa daftar/tautan lampiran; akun dual-role mengikuti akses detail, aksi, dan NIK dari role penugasannya yang aktif. Akses tambahan RT/RW hanya-baca; tombol aksi tetap mengikuti Policy dan status saat ini. RT/RW wilayah lain dan ketua yang masa jabatannya berakhir ditolak. Petugas tidak boleh memproses surat miliknya sendiri atau yang ditujukan kepadanya. Lampiran tetap tidak dapat diakses Administrator. Petugas melihat nama dan jabatan pelaku di timeline; warga hanya melihat jabatan.
- NIK pada detail surat tetap dimasker untuk RT/RW. Daftar dan tautan lampiran petugas hanya tampil pada tahap pemeriksaannya; di luar tahap itu tampil pesan bahwa lampiran hanya dapat dilihat pada tahap pemeriksaan. Policy akses lampiran tetap membatasi pembukaan berkas sesuai tahap dan wilayah.
- Setelah Setujui/Tolak berhasil di RT/RW/Desa, petugas kembali ke antrean dengan toast yang menyebut nomor resi dan tahap tujuan. Aksi Desa Terima, Teruskan, dan Beri nomor tidak memindahkan tahap sehingga tetap di detail dengan data yang disegarkan.
- Penanda SLA antrean menggunakan ambang 2 hari kerja (Senin–Jumat), hanya sebagai informasi visual dan tidak mengubah status. Daftar tidak memperbarui otomatis; pengguna memakai tombol Segarkan.
- Warga dapat melacak surat yang diajukan maupun yang ditujukan kepadanya, dengan pencarian resi yang tetap dibatasi pada surat miliknya. Arsip dan PDF tersedia bagi Pihak Desa aktif berizin serta Administrator berizin tanpa syarat pegawai aktif; arsip memuat surat `selesai`/`diserahkan`, dan PDF hanya tersedia bila `no_surat` terisi. Larangan surat milik sendiri/tujuan berlaku bagi Pihak Desa, bukan Administrator. Warga mengambil cetakan di kantor desa. PDF tahap ini hanya mendukung Surat Keterangan dan Domisili; QR verifikasi belum termasuk.
- Penandatangan default adalah pegawai aktif dengan jabatan Kepala Desa. Saat menyelesaikan, pegawai aktif lain dapat dipilih.
- Snapshot nama, NIK, penandatangan tidak berubah mengikuti profil terkini.
- `no_resi` memakai `WS-` dan 12 karakter acak kriptografis tanpa karakter mirip. `reg_no` memakai `REG/{tahun}/{kode}/{urut 6 digit}`; nomor registrasi dan nomor surat memakai counter terpisah per tahun/kode di `penomoran_surats`.
- Kode default jenis surat dapat diubah dari Pengaturan: `keterangan=SKT`, `domisili=DOM`, `kelahiran=KEL`, `pindah=PIN`, `nikah=NKH`, `kartu_keluarga=KK`, `kematian=KMT`. Format `no_surat` mengikuti `surat.format_nomor`, default `{urut}/{kode}/{bulan-romawi}/{tahun}`.
- Nomor surat dibuat sekali, aman dari nomor ganda, dan tidak berubah setelah `selesai`. Pemanggilan ulang `beri_nomor` ketika nomor telah ada tidak mengubah nomor atau menambah tracking. Setelah `no_surat` terisi, nomor tetap ditampilkan dan tombol **Beri nomor** disembunyikan.
- Tracking adalah jejak audit transisi; Action persuratan tidak menulis `activity_log` dan tidak mencatat NIK di log.
- Lampiran di disk privat, diakses lewat route ber-policy.
- Pengajuan awal hanya mengaktifkan Surat Keterangan dan Domisili. Kelahiran, Pindah, dan Nikah tetap ditampilkan sebagai belum tersedia sampai tahap berikutnya.
- Pemilik dapat menghapus draf yang belum pernah diajukan; berkas lampirannya ikut dihapus. Surat yang pernah diajukan hanya dapat dibatalkan sesuai peta transisi.
- Lampiran hanya dapat diakses pemilik dan petugas RT/RW/Desa yang berwenang pada tahap serta wilayah surat; Administrator tidak dapat mengaksesnya.
- Surat dapat diajukan untuk diri sendiri atau penduduk aktif lain dengan nomor KK yang sama. Pemeriksaan dilakukan di server.
- Pemohon dapat menyimpan beberapa draf tanpa batas khusus; daftar surat sendiri menyediakan akses untuk melanjutkannya.
- Syarat awal di konfigurasi: KTP dan KK wajib untuk Keterangan serta Domisili; PBB opsional untuk Domisili. Persyaratan dapat diubah setelah konfirmasi desa.
- Kelengkapan bidang detail dan lampiran wajib diverifikasi saat Ajukan/Ajukan Ulang, bukan saat simpan draf.
- Akun demo Penduduk ditautkan ke penduduk aktif ber-RT dan berbagi nomor KK dengan setidaknya satu anggota aktif lain.

## Data dan keamanan
- Data penduduk asli tidak masuk repo, seeder, atau prompt AI.
- Seeder referensi idempoten. Akun demo hanya di `local` dan `staging`.
- Log audit tidak memuat kata sandi atau NIK penuh.
- Satu perintah tes dalam satu waktu (database test dipakai bersama).
