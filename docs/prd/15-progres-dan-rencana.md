# 15 — Progres dan Rencana

Diperbarui setiap kali satu cabang fitur digabung ke `develop`.

## Selesai
| Modul | Isi | Cabang |
|---|---|---|
| Fondasi | Login email/NIK, wajib ganti kata sandi, halaman 403, bahasa Indonesia | `feat/fondasi-auth-database` |
| Database | 24 migration (kependudukan, wilayah, kepegawaian, surat, spatie, log) | idem |
| Seeder | Role + permission, 15 RW / 75 RT, jabatan, jenis keterangan, pengaturan, admin, demo | idem |
| Navigasi | Sidebar per role, dashboard per role, navigasi bawah (HP) | idem |
| Pengguna & Akses | CRUD pengguna, reset sandi, matriks izin | idem |
| Wilayah & Kepegawaian | RW/RT, ketua + riwayat, jabatan, pegawai, sinkron role | idem |
| Penduduk | CRUD, detail, mutasi masuk/keluar, impor & ekspor Excel | idem |
| Persuratan inti | Peta transisi, 10 Action, policy, penomoran ber-lock, tracking atomik, factory riwayat, dan tes; selesai di worktree, belum digabung | `feat/surat-action-status` |
| Pengajuan surat | Wizard Keterangan dan Domisili, draf, lampiran privat, pembatalan, validasi kelengkapan, dan tes; Kelahiran/Pindah/Nikah belum aktif | `feat/surat-pengajuan` |
| Antrean, detail, dan pelacakan surat | Antrean per tahap/wilayah, detail berbasis policy, aksi 10 Action, timeline, pelacakan warga, SLA visual, tautan dashboard, data demo, dan tes alur penuh; selesai di worktree, belum digabung | `feat/surat-antrean` |

## Berikutnya (urutan disarankan)
| No | Cabang | Isi | Bergantung pada |
|---|---|---|---|
| 12 | `feat/surat-pdf-arsip` | PDF on-demand Keterangan/Domisili dan Arsip Surat untuk Pihak Desa aktif serta Admin; detail Admin baca-saja, pemrosesan mengikuti role/penugasan aktif; QR dan jenis lain belum didukung | 11 |
| 13 | `feat/notifikasi` | Notifikasi in-app (dan opsional WhatsApp/email) | 11 |
| 14 | `feat/laporan` | Rekap surat dan penduduk, ekspor | 11 |
| 15 | `feat/pengaturan-desa` | Profil desa, format nomor surat, penandatangan | 9 |
| 16 | `feat/impor-data-lama` | Command impor dari sistem lama + rekonsiliasi | 8 |
| 17 | `chore/produksi` | Deploy, backup, CI, pemantauan | semua |

## Fase lanjut (belum dijadwalkan)
Kartu Keluarga, Surat Kematian, bantuan sosial, inventaris.

## Hal yang masih menunggu keputusan desa
1. Nama jabatan pegawai yang sebenarnya dan penandatangan spesifik per jenis surat.
2. Tanda tangan digital/QR atau cetak manual.
3. Pembagian RT per RW yang sebenarnya (sementara 5 RT per RW).
4. Kanal notifikasi (in-app, email, WhatsApp).
5. Jenis surat tambahan di luar lima jenis awal.
