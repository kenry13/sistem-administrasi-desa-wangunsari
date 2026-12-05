# 06 — Rancangan Basis Data

Rancangan awal; finalkan setelah audit data lama ([09](./09-roadmap-migrasi.md)). Aturan umum: migration baru yang dapat diaudit, foreign key eksplisit, soft delete pada data inti, kolom `created_by`/`updated_by`.

## 1. Entitas utama
```mermaid
erDiagram
    USERS ||--o| PENDUDUKS : terhubung
    USERS ||--o| PEGAWAIS : terhubung
    RWS ||--o{ RTS : memiliki
    RTS ||--o{ PENDUDUKS : berisi
    PENDUDUKS ||--o{ SURATS : pemohon
    SURATS ||--o{ SURAT_TRACKINGS : riwayat
    SURATS ||--o| SURAT_DETAIL : detail
    PEGAWAI_JABATANS ||--o{ PEGAWAIS : jabatan
```

## 2. Tabel
| Tabel | Isi penting |
|---|---|
| `users` | Akun (dari starter kit) + `penduduk_id`, `pegawai_id`, `is_active` |
| `roles`, `permissions`, pivot | Dari spatie/permission |
| `rws`, `rts` | Wilayah, ketua (`penduduk_id`/`pegawai_id`) |
| `penduduks` | NIK, KK, nama, TTL, jenis kelamin, agama, pekerjaan, alamat, `rt_id`, status |
| `penduduk_mutasis` | Masuk/keluar: jenis, tanggal, alasan, asal/tujuan |
| `pegawais`, `pegawai_jabatans` | Perangkat desa & jabatan |
| `surats` | Header: `jenis`, `status`, pemohon, subjek, `no_resi`, `reg_no`, `no_surat`, `rt_id`, `rw_id`, `alasan_batal`, tanggal, audit |
| `surat_trackings` | Riwayat append-only (lihat 05) |
| `surat_keterangan_jenis` | Referensi sub-jenis keterangan |
| `surat_keterangans`, `surat_domisilis`, `surat_kelahirans`, `surat_pindahs`, `surat_pindah_pengikuts`, `surat_nikahs` | Detail per jenis |
| `surat_lampirans` | Lampiran: `surat_id`, jenis, path, disk, hash, ukuran |
| `settings` | Profil desa, format nomor |
| `activity_log` | Audit |
| `notifications` | Notifikasi in-app |

Fase lanjut: `kartu_keluargas`, `surat_kks`, `surat_kematians`.

## 3. Prinsip
- **Snapshot**: header & detail menyimpan nama/NIK/alamat saat pengajuan; tidak ikut berubah bila profil diperbarui.
- Lampiran dipindah ke tabel `surat_lampirans` (lama: kolom `foto_ktp`, `foto_pbb`, `foto_kk`).
- Indeks: `surats(status, rt_id)`, `surats(rw_id, status)`, `surats(no_resi)` unik, `penduduks(nik)` unik, `surat_trackings(surat_id, created_at)`.
- Nomor surat: tabel penghitung atau `lockForUpdate` per (tahun, jenis/kode).
- Enum disimpan sebagai string; validasi lewat cast Enum.
- FK nullable + `nullOnDelete` hanya bila memang diperlukan histori; hindari hapus keras data surat.

## 4. Seeder
`RolePermissionSeeder`, `WilayahSeeder`, `JenisSuratSeeder`, `SettingSeeder`; akun uji hanya untuk lokal.
