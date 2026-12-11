# 12 — Alur Kerja per Role

Dokumen ini menjelaskan **siapa melakukan apa** di sistem. Dipakai sebagai acuan manusia dan AI sebelum membuat fitur surat (Prompt 9 dan seterusnya). Detail status ada di [05-alur-surat.md](./05-alur-surat.md), izin di [02-peran-hak-akses.md](./02-peran-hak-akses.md).

## 1. Gambaran besar

```mermaid
flowchart LR
    A[Penduduk<br/>mengajukan] --> B[RT<br/>memeriksa]
    B -->|setuju| C[RW<br/>memeriksa]
    B -->|tolak| A
    C -->|setuju| D[Pihak Desa<br/>memproses]
    C -->|tolak| A
    D -->|tolak| A
    D --> E[Nomor + tanda tangan]
    E --> F[Selesai]
    F --> G[Diserahkan ke warga]
```

Satu orang boleh punya **lebih dari satu role** (mis. Ketua RT yang juga warga). Ia melihat gabungan menu dan data kedua role.

## 2. Siklus akun (dari data warga sampai bisa login)

1. **Pihak Desa / Admin** mencatat warga di menu **Penduduk** (input manual atau impor Excel).
2. **Admin** membuat akun di menu **Pengguna**, memilih Penduduk yang sudah ada (NIK akun otomatis mengikuti NIK penduduk) dan role **Penduduk**.
3. Sistem membuat **kata sandi sementara acak**, ditampilkan **sekali** di layar. Admin menyampaikannya ke warga lewat jalur yang aman.
4. Warga login dengan **email atau NIK**. Karena `must_change_password` aktif, ia **wajib mengganti kata sandi** sebelum bisa memakai fitur lain.
5. Role **Rukun Tetangga / Rukun Warga / Pihak Desa** **tidak diberikan manual**. Role itu otomatis bertambah saat orang tersebut ditetapkan sebagai ketua RT/RW aktif (menu **RT/RW**) atau pegawai aktif (menu **Kepegawaian**), dan dicabut saat masa jabatan berakhir.
6. Akun tanpa email tidak bisa reset sandi lewat email. **Admin** yang mereset dari menu Pengguna.

## 3. Penduduk (warga)

| Langkah | Penjelasan |
|---|---|
| Login | Email atau NIK. Pertama kali: ganti kata sandi |
| Dashboard | Jumlah surat aktif dan surat yang perlu diperbaiki |
| Ajukan surat | Pilih jenis surat, isi formulir bertahap: data pemohon (terisi otomatis), data pihak terkait, unggah lampiran, tinjau, kirim |
| Untuk siapa | Untuk diri sendiri, atau untuk anggota keluarga (`untuk_penduduk_id`) |
| Setelah kirim | Status `menunggu_rt`, tracking pertama tercatat, nomor resi dibuat |
| Pelacakan | Daftar surat sendiri atau cari dengan nomor resi. Timeline: Penduduk → RT → RW → Desa → Selesai |
| Ditolak | Status `perlu_perbaikan` + alasan. Warga memperbaiki lalu mengajukan ulang (kembali ke `menunggu_rt`) |
| Batalkan | Boleh hanya saat `draft`, `menunggu_rt`, `menunggu_rw`, `perlu_perbaikan`. Alasan wajib |
| Hasil | Saat `selesai`: ambil cetakan di kantor desa; Penduduk tidak mengunduh PDF |
| Tidak bisa | Melihat surat orang lain, memproses surat, membuka menu administrasi |

## 4. Ketua RT

| Langkah | Penjelasan |
|---|---|
| Cakupan | Detail baca-saja untuk surat dengan `rt_id` = RT yang ia pimpin (ketua aktif), pada status apa pun; mengikuti `Surat::untukPengguna` |
| Menu | Dashboard, Antrean Surat, Laporan ringkas, (plus menu Penduduk jika juga warga) |
| Antrean | Surat berstatus `menunggu_rt` |
| Memeriksa | Pada tahap RT: data pemohon, isi formulir, dan lampiran. Di luar tahap RT: detail baca-saja, NIK tetap dimasker, lampiran disembunyikan |
| Setuju | Hanya saat `menunggu_rt`. Status → `menunggu_rw`; tracking tercatat (nama dan jabatan RT disimpan sebagai snapshot), lalu kembali ke antrean dengan toast nomor resi dan tahap tujuan |
| Tolak | Hanya saat `menunggu_rt`. Alasan wajib. Status → `perlu_perbaikan`, kembali ke warga; kembali ke antrean dengan toast nomor resi dan tahap tujuan |
| Tidak bisa | Memberi nomor surat, melihat surat RT lain, atau memproses surat milik/untuk dirinya |
| Pergantian ketua | Ketua lama kehilangan akses antrean otomatis. Riwayat tracking lama tetap utuh |

## 5. Ketua RW

| Langkah | Penjelasan |
|---|---|
| Cakupan | Detail baca-saja untuk surat dari semua RT di bawah RW yang ia pimpin (ketua aktif), pada status apa pun; mengikuti `Surat::untukPengguna` |
| Antrean | Surat berstatus `menunggu_rw` |
| Memeriksa | Pada tahap RW: data pemohon, isi formulir, dan lampiran. Di luar tahap RW: detail baca-saja, NIK tetap dimasker, lampiran disembunyikan |
| Setuju | Hanya saat `menunggu_rw`. Status → `menunggu_desa`; kembali ke antrean dengan toast nomor resi dan tahap tujuan |
| Tolak | Hanya saat `menunggu_rw`. Alasan wajib. Status → `perlu_perbaikan`; kembali ke antrean dengan toast nomor resi dan tahap tujuan |
| Lainnya | Larangan memproses surat milik/untuk dirinya tetap berlaku. Ketua yang masa jabatannya berakhir dan ketua wilayah lain ditolak |

## 6. Pihak Desa

| Langkah | Penjelasan |
|---|---|
| Cakupan | Seluruh surat yang sudah sampai tahap Desa |
| Antrean | `menunggu_desa` dan `diproses_desa` |
| Terima | Status → `diproses_desa`, pegawai penerima tercatat |
| Teruskan | Ke pegawai lain (jabatan yang `menerima_surat`). Tracking mencatat dari siapa ke siapa |
| Nomor surat | Dibuat otomatis (format dari pengaturan), aman dari nomor ganda. Nomor yang sudah terbit tetap ditampilkan dan tombol **Beri nomor** disembunyikan |
| Penandatangan | Pegawai dengan jabatan yang ditetapkan (mis. Kepala Desa). Namanya disimpan sebagai snapshot di surat |
| Selesaikan | Status → `selesai`. PDF siap dicetak atau diunduh |
| Serahkan | Status → `diserahkan` setelah warga menerima |
| Tolak | Alasan wajib. Status → `perlu_perbaikan`; kembali ke antrean dengan toast nomor resi dan tahap tujuan |
| Aksi tahap Desa | **Terima**, **Teruskan**, dan **Beri nomor** tetap di halaman detail dan menyegarkan data |
| Detail selesai | Warga pemilik melihat informasi surat siap diambil; petugas melihat teks netral bahwa surat menunggu penyerahan |
| Arsip | Menu Arsip Surat untuk Pihak Desa aktif berizin dan Administrator berizin; menampilkan surat berstatus `selesai` atau `diserahkan` |
| Cetak/unduh PDF | Pihak Desa aktif berizin dan Administrator berizin dapat mengunduh/pratinjau surat `selesai`/`diserahkan` dengan `no_surat` terisi. Pihak Desa tidak boleh mengunduh surat milik sendiri atau yang ditujukan kepadanya; Administrator tidak memerlukan penugasan pegawai dan tidak terkena larangan tersebut |
| Kependudukan | Kelola data penduduk, impor/ekspor, mutasi masuk dan keluar |
| Laporan | Rekap surat dan penduduk |

## 7. Administrator

| Area | Penjelasan |
|---|---|
| Pengguna | Administrator adalah admin dari pihak desa sendiri; membuat, mengubah, menonaktifkan akun, dan mereset kata sandi. Tidak ada hapus akun |
| Akses | Atur izin per role; `surat.proses-*` tetap terkunci untuk role Administrator, sedangkan `surat.arsip` tersedia |
| Wilayah | Kelola RW/RT dan penetapan ketua |
| Kepegawaian | Kelola jabatan dan pegawai |
| Pengaturan | Profil desa, format nomor surat |
| Laporan | Semua laporan |
| Tidak bisa | Memproses surat melalui role Administrator atau membuka lampiran. Admin murni hanya melihat detail secara baca-saja dengan NIK dimasker; akses proses akun multi-role mengikuti role dan penugasan aktif Pihak Desa/RT/RW. Menonaktifkan dirinya sendiri atau Administrator aktif terakhir |

## 8. Matriks status surat → siapa yang bertindak

| Status | Posisi surat | Yang bisa bertindak | Aksi |
|---|---|---|---|
| `draft` | Penduduk | Pemilik | Lanjut isi, kirim, batalkan |
| `menunggu_rt` | Antrean RT | Ketua RT wilayah | Setuju, tolak. Pemilik: batalkan |
| `menunggu_rw` | Antrean RW | Ketua RW wilayah | Setuju, tolak. Pemilik: batalkan |
| `menunggu_desa` | Antrean Desa | Pihak Desa | Terima, tolak |
| `diproses_desa` | Ditangani pegawai | Pihak Desa | Teruskan, beri nomor, selesaikan, tolak |
| `perlu_perbaikan` | Kembali ke warga | Pemilik | Perbaiki lalu ajukan ulang (kembali ke RT), batalkan |
| `selesai` | Siap diambil | Pihak Desa | Serahkan |
| `diserahkan` | Final | — | Hanya lihat |
| `dibatalkan` | Final | — | Hanya lihat |

## 9. Kejadian otomatis yang perlu diketahui

| Kejadian | Efek |
|---|---|
| Penduduk berstatus pindah atau meninggal | Akun dinonaktifkan, jabatan ketua/pegawai diakhiri, role dicabut |
| Ketua RT/RW diganti | Ketua lama berakhir pada tanggal mulai ketua baru, role disinkronkan |
| Pegawai dinonaktifkan | Role Pihak Desa dicabut bila tidak ada penugasan aktif lain |
| Setiap transisi surat | Header surat dan tracking berubah bersamaan dalam satu transaksi |
