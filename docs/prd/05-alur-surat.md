# 05 — Alur Surat

## 1. Jenis surat
| Jenis | Rilis | Catatan |
|---|---|---|
| Surat Keterangan | v1 | Sub-jenis lewat referensi `surat_keterangan_jenis` |
| Pengantar Keterangan Domisili | v1 | |
| Pengantar Keterangan Kelahiran | v1 | Data orang tua |
| Pengantar Keterangan Pindah | v1 | Ada pengikut/anggota keluarga |
| Pengantar Keterangan Nikah | v1 | Data calon & keluarga |
| Surat Kartu Keluarga | Fase lanjut | Skema lama ada, UI lama nonaktif |
| Surat Kematian | Fase lanjut | Belum ada di sistem lama |

Desain: setiap jenis = `Enum JenisSurat` + tabel detail + komponen formulir + template PDF; alur persetujuan generik.

## 2. Status (Enum `StatusSurat`)
Ganti indeks array config lama dengan enum bernama. Pisahkan **tahap** (posisi) dan **status** (hasil) agar tidak ambigu.

| Status | Arti |
|---|---|
| `draft` | Disimpan, belum diajukan |
| `menunggu_rt` | Di antrean RT |
| `menunggu_rw` | Di antrean RW |
| `menunggu_desa` | Di antrean Desa |
| `diproses_desa` | Sedang ditangani pegawai (diteruskan/diberi nomor) |
| `perlu_perbaikan` | Ditolak, dikembalikan ke Penduduk |
| `selesai` | Surat jadi, siap diserahkan/diunduh |
| `diserahkan` | Sudah diterima pemohon |
| `dibatalkan` | Dibatalkan pemohon (dengan alasan) |

## 3. Diagram alur
```mermaid
stateDiagram-v2
    [*] --> draft
    draft --> menunggu_rt: ajukan
    menunggu_rt --> menunggu_rw: RT setujui
    menunggu_rt --> perlu_perbaikan: RT tolak
    menunggu_rw --> menunggu_desa: RW setujui
    menunggu_rw --> perlu_perbaikan: RW tolak
    menunggu_desa --> diproses_desa: Desa terima / teruskan
    diproses_desa --> diproses_desa: teruskan ke pegawai lain
    diproses_desa --> selesai: nomor + selesai
    diproses_desa --> perlu_perbaikan: Desa tolak
    selesai --> diserahkan: serahkan
    perlu_perbaikan --> menunggu_rt: ajukan ulang
    draft --> dibatalkan
    menunggu_rt --> dibatalkan
    menunggu_rw --> dibatalkan
    perlu_perbaikan --> dibatalkan
    diserahkan --> [*]
    dibatalkan --> [*]
```

## 4. Aturan transisi
1. Setiap transisi dijalankan oleh satu *Action* dalam **database transaction**: ubah status header **dan** tulis tracking sekaligus.
2. Tracking **append-only**; tidak boleh diedit/dihapus.
3. Penolakan wajib mengisi alasan; pembatalan wajib alasan.
4. Pembatalan oleh pemilik dengan alasan wajib hanya saat status `draft`, `menunggu_rt`, `menunggu_rw`, atau `perlu_perbaikan`.
5. Hanya role dan wilayah yang sesuai yang dapat memproses (Policy).
6. Nomor surat dibuat saat Desa memproses, dengan lock agar tidak ganda.
7. Perbaikan lama yang ditemukan di sistem lama (header `SELESAI` vs tracking `PENDUDUK`) **tidak diulang**: header dan tracking selalu konsisten.

## 5. Tracking
Kolom minimal: `surat_id`, `status`, `keterangan`, `catatan`, `aktor_id`, snapshot nama/jabatan aktor, `dari_*`/`ke_*` (petugas asal/tujuan), `created_at`. Ditampilkan sebagai timeline di halaman penduduk dan petugas.

## 6. Identitas operasional
| Field | Fungsi |
|---|---|
| `no_resi` | Kode pelacakan untuk pemohon (unik, acak mudah dibaca) |
| `reg_no` | Nomor registrasi internal |
| `no_surat` | Nomor resmi surat; format dapat dikonfigurasi, mis. `{urut}/{kode}/{bulan-romawi}/{tahun}` |

## 7. Notifikasi
Setiap perubahan status → notifikasi ke pihak berikutnya (petugas) dan pemohon. Kanal: in-app (wajib), email/WhatsApp (opsional).

## 8. SLA (usulan, perlu persetujuan desa)
Penanda "terlambat" bila surat berada di satu tahap > 2 hari kerja; tampil di dashboard petugas.

## 9. Pertanyaan terbuka
- Apakah Desa perlu persetujuan berjenjang (staf → sekdes → kades) sebelum selesai?
- Apakah pemohon boleh mengunduh PDF sendiri atau hanya mengambil cetakan di kantor desa?
