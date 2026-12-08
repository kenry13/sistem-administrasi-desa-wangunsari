# 09 — Roadmap & Migrasi

## 1. Fase rilis
| Fase | Isi | Hasil |
|---|---|---|
| **0. Fondasi** *(berjalan)* | Auth, 2FA, pengaturan akun | Selesai |
| **1. Akses & master** | Role/permission, pengguna, RW/RT, pegawai/jabatan, layout sidebar per role | Admin dapat membuat akun perangkat desa |
| **2. Kependudukan** | CRUD penduduk, impor Excel, penautan user↔penduduk | Data warga siap jadi referensi |
| **3. Persuratan inti** | Enum & state machine, 5 jenis surat, antrean RT/RW/Desa, tracking, nomor surat | Alur end-to-end berjalan |
| **4. Cetak & notifikasi** | Template PDF, QR verifikasi, notifikasi, lampiran privat | Surat dapat diunduh/dicetak |
| **5. Dashboard & laporan** | Statistik, rekap, ekspor | Pimpinan dapat memantau |
| **6. Migrasi & pilot** | Impor data lama, rekonsiliasi, uji pengguna, pilot 1–2 RW | Siap produksi |
| **7. Lanjutan** | Penduduk masuk/keluar lanjutan, KK, kematian, bansos, inventaris | Sesuai prioritas desa |

Urutan fase 4–5 dapat ditukar sesuai kebutuhan desa.

## 2. Definition of Done (per fitur)
- Kriteria penerimaan terpenuhi; tes Pest hijau; Policy diuji; Pint lulus.
- UI dicek di mobile & desktop; empty/loading/error state ada.
- Tercatat di log audit bila menyangkut data sensitif.
- Dokumentasi README/PRD diperbarui.

## 3. Migrasi dari sistem lama
Ikuti panduan `readmi.md`. Ringkasan:
1. **Baseline & backup** database + file lama; uji restore.
2. **Audit sumber**: hitung baris per jenis/status, header tanpa detail, duplikat nomor, file hilang, surat berjalan.
3. **Pemetaan status lama → enum baru** (tidak ada nilai yang dibuang; label tak dikenal ditandai untuk keputusan manual).

| Status lama | Status baru (usulan) |
|---|---|
| `PENDUDUK` | `draft` / `perlu_perbaikan` (tentukan dari tracking terakhir) |
| `RUKUN TETANGGA` | `menunggu_rt` |
| `RUKUN WARGA` | `menunggu_rw` |
| `PIHAK DESA` | `menunggu_desa` / `diproses_desa` |
| `SELESAI` | `selesai` / `diserahkan` |
| `DIBATALKAN` | `dibatalkan` |
| `SURAT DIBUAT` | `draft` |

4. **Skrip impor idempoten** (batch, checkpoint, crosswalk ID lama→baru), pertahankan `no_resi`, `no_surat`, `reg_no`, waktu, dan urutan tracking.
5. **Rekonsiliasi**: jumlah baris per tabel/jenis/status, rentang tanggal, relasi, jumlah event per surat, hash file.
6. **Cutover**: jendela pemeliharaan, sumber lama read-only, tanpa dual-write.
7. **Pantau & rollback**: simpan sistem lama hingga masa retensi dan persetujuan terpenuhi.

Penting: jangan menulis ulang riwayat tracking lama; data historis dipertahankan apa adanya. Lampiran dipindahkan ke penyimpanan privat dengan referensi di `surat_lampirans`.

## 4. Risiko
| Risiko | Dampak | Mitigasi |
|---|---|---|
| Data lama tidak bersih (duplikat, relasi yatim) | Impor gagal/salah | Audit awal, laporan anomali, keputusan manual |
| Kebocoran data pribadi | Tinggi | Policy, file privat, log audit, anonimisasi data uji |
| Resistensi pengguna (RT/RW kurang terbiasa) | Adopsi rendah | UI sederhana, pelatihan, panduan singkat, pilot |
| Perubahan kebutuhan alur oleh desa | Pengerjaan ulang | State machine terpusat, jenis surat modular |
| Ketergantungan satu pengembang | Kontinuitas | Dokumentasi, tes, konvensi jelas |

## 5. Keputusan yang perlu dari desa
1. Format nomor surat per jenis dan aturan reset tahunan.
2. Siapa penandatangan dan apakah perlu TTD/QR digital.
3. Jenis surat aktif di v1 (termasuk KK & kematian atau tidak).
4. Batas waktu proses (SLA) per tahap.
5. Identitas login Penduduk (NIK/email/HP) dan cara verifikasi akun warga.
6. Kanal notifikasi yang dipakai.
