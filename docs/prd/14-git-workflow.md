# 14 — Alur Kerja Git

## Cabang
| Cabang | Fungsi | Aturan |
|---|---|---|
| `main` | Kode stabil yang siap dipasang ke server | Hanya menerima merge dari `develop` (rilis). Diberi tag versi |
| `develop` | Tempat semua fitur bergabung | Selalu lulus tes. Target semua PR fitur |
| `feat/<nama>` | Satu fitur | Dibuat dari `develop`, hidup pendek, dihapus setelah merge |
| `fix/<nama>` | Perbaikan bug | Dari `develop` |
| `style/<nama>`, `docs/<nama>`, `chore/<nama>` | Tampilan, dokumen, rutinitas | Dari `develop` |
| `hotfix/<nama>` | Perbaikan darurat di produksi | Dari `main`, digabung ke `main` **dan** `develop` |

Aturan emas: **satu cabang = satu tujuan yang bisa dijelaskan dalam satu kalimat.**

## Menyelesaikan cabang yang sekarang
Cabang `feat/fondasi-auth-database` sudah terlalu besar (login, tabel, seeder, menu, pengguna, wilayah, pegawai, penduduk, impor). Jangan ditambah lagi. Tutup sekarang:

```bash
# 1. pastikan bersih dan tes hijau
git status
php artisan test

# 2. pastikan tidak ada file rahasia/data asli yang ikut
git ls-files | grep -iE "\.env$|\.sql$|\.xlsx$|\.csv$"     # harus kosong

# 3. buat develop dari main (belum ada)
git checkout main
git checkout -b develop

# 4. gabungkan fondasi ke develop (riwayat tetap utuh)
git merge --no-ff feat/fondasi-auth-database -m "feat: fondasi auth, database, akses, wilayah, penduduk"

# 5. (jika memakai GitHub) kirim ke remote
git push -u origin main
git push -u origin develop
```

Kalau memakai GitHub, lebih baik lewat **Pull Request**: push `feat/fondasi-auth-database`, lalu buat PR dengan base `develop`, tinjau diff, lalu merge. Hapus cabang fitur setelah merge.

Setelah itu `main` bisa dibiarkan di commit awal sampai ada rilis pertama.

## Alur untuk setiap tugas berikutnya
```bash
git checkout develop
git pull                      # jika ada remote
git checkout -b feat/alur-surat-action
# ... kerjakan bersama AI, commit kecil dan sering ...
php artisan test              # satu perintah saja
vendor/bin/pint
git push -u origin feat/alur-surat-action
# buat PR -> develop, tinjau, merge, hapus cabang
```

Pecah tugas besar menjadi beberapa cabang kecil. Contoh untuk persuratan:
| Cabang | Isi |
|---|---|
| `feat/surat-action-status` | Action transisi status, penomoran, tracking, tes |
| `feat/surat-pengajuan` | Formulir pengajuan 5 jenis surat + lampiran |
| `feat/surat-antrean` | Antrean RT/RW/Desa + pelacakan |
| `feat/surat-pdf` | Template cetak PDF + QR verifikasi |
| `feat/surat-notifikasi` | Notifikasi |

## Pesan commit
Format: `<tipe>: <ringkasan singkat berbahasa Indonesia>`
- `feat:` fitur baru, `fix:` perbaikan bug, `style:` tampilan, `refactor:`, `test:`, `docs:`, `chore:`.
- Contoh: `feat: antrean surat RT dengan filter status`.

## Aturan sebelum merge ke `develop`
- `php artisan test` hijau, `vendor/bin/pint` bersih, `npm run build` berhasil.
- Dicek manual di browser (HP dan desktop) untuk perubahan tampilan.
- Tidak ada `.env`, dump SQL, atau data penduduk asli di commit.
- Dokumen yang relevan (`docs/prd/13-keputusan-bisnis.md`, `15-progres-dan-rencana.md`) diperbarui bila ada keputusan atau kemajuan baru.

## Rilis ke `main`
```bash
git checkout main
git merge --no-ff develop -m "release: v0.1.0"
git tag v0.1.0
git push origin main --tags
```
Rilis dilakukan saat sekumpulan fitur sudah diuji pengguna (pilot), bukan setiap kali fitur selesai.

## Perlindungan cabang (GitHub)
Settings → Branches: lindungi `main` dan `develop` (wajib PR, larang push langsung, wajib status check tes bila CI sudah ada).

## Perlu dokumen `.md` untuk tiap tugas?
- **Tugas kecil** (perbaikan, tampilan): tidak perlu. Cukup prompt dan pesan commit yang jelas.
- **Fitur besar** (persuratan): satu berkas spesifikasi singkat di `docs/tasks/NN-nama.md` (tujuan, batas, aturan, kriteria selesai) yang dilampirkan ke prompt AI. Templat:
  ```markdown
  # Tugas NN — <nama>
  ## Tujuan
  ## Di dalam lingkup / di luar lingkup
  ## Aturan bisnis (rujuk 13-keputusan-bisnis.md)
  ## Kriteria selesai (tes yang harus ada)
  ```
- Kemajuan keseluruhan dicatat di [15-progres-dan-rencana.md](./15-progres-dan-rencana.md), bukan di tiap cabang.
