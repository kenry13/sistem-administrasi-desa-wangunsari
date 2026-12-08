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

## Berikutnya (urutan disarankan)
| No | Cabang | Isi | Bergantung pada |
|---|---|---|---|
| 9 | `feat/surat-action-status` | Action transisi status, penomoran surat, tracking append-only, policy surat | Fondasi |
| 10 | `feat/surat-pengajuan` | Formulir pengajuan 5 jenis (wizard), lampiran privat | 9 |
| 11 | `feat/surat-antrean` | Antrean RT/RW/Desa, aksi setuju/tolak/teruskan, pelacakan timeline | 9, 10 |
| 12 | `feat/surat-pdf` | Template cetak per jenis, QR verifikasi | 11 |
| 13 | `feat/notifikasi` | Notifikasi in-app (dan opsional WhatsApp/email) | 11 |
| 14 | `feat/laporan` | Rekap surat dan penduduk, ekspor | 11 |
| 15 | `feat/pengaturan-desa` | Profil desa, format nomor surat, penandatangan | 9 |
| 16 | `feat/impor-data-lama` | Command impor dari sistem lama + rekonsiliasi | 8 |
| 17 | `chore/produksi` | Deploy, backup, CI, pemantauan | semua |

## Fase lanjut (belum dijadwalkan)
Kartu Keluarga, Surat Kematian, bantuan sosial, inventaris.

## Hal yang masih menunggu keputusan desa
1. Format nomor surat per jenis dan aturan reset tahunan.
2. Nama jabatan pegawai yang sebenarnya dan siapa penandatangan tiap jenis surat.
3. Tanda tangan digital/QR atau cetak manual.
4. Pembagian RT per RW yang sebenarnya (sementara 5 RT per RW).
5. Batas waktu proses (SLA) per tahap.
6. Kanal notifikasi (in-app, email, WhatsApp).
7. Jenis surat tambahan di luar lima jenis awal.
