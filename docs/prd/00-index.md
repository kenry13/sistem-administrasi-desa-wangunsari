# PRD SID Wangunsari — Indeks

Dokumen kebutuhan produk (PRD) untuk membangun ulang sistem administrasi desa, dengan **sistem persuratan sebagai modul inti**. PRD dipecah agar mudah dirujuk per topik.

| No | Dokumen | Isi |
|---|---|---|
| 01 | [Overview](./01-overview.md) | Latar belakang, tujuan, ruang lingkup, metrik |
| 02 | [Peran & Hak Akses](./02-peran-hak-akses.md) | Role, matriks izin, cakupan RT/RW |
| 03 | [Struktur Proyek](./03-struktur-proyek.md) | Konvensi folder, penamaan, layering |
| 04 | [Fitur & Modul](./04-fitur-modul.md) | Daftar fitur per modul + peta menu |
| 05 | [Alur Surat](./05-alur-surat.md) | State machine, tracking, jenis surat |
| 06 | [Basis Data](./06-basis-data.md) | Rancangan tabel & relasi |
| 07 | [UI/UX](./07-ui-ux.md) | Saran desain, layout, komponen |
| 08 | [Non-Fungsional & Keamanan](./08-non-fungsional-keamanan.md) | Keamanan, performa, audit, pengujian |
| 09 | [Roadmap & Migrasi](./09-roadmap-migrasi.md) | Fase rilis, migrasi data lama, risiko |
| 10 | [PRD Tabel](./10-prd-tabel.md) | Detail kolom, enum, seeder, hasil audit dump lama |
| 11 | [Prompt AI](./11-prompt-ai.md) | CLAUDE.md dan prompt berurutan untuk vibe coding |
| 12 | [Alur per Role](./12-alur-per-role.md) | Siapa melakukan apa, siklus akun, matriks status |
| 13 | [Keputusan Bisnis](./13-keputusan-bisnis.md) | Aturan yang sudah disepakati (wajib diikuti AI) |
| 14 | [Alur Git](./14-git-workflow.md) | Cabang, PR, rilis, pesan commit |
| 15 | [Progres dan Rencana](./15-progres-dan-rencana.md) | Yang selesai, urutan berikutnya, keputusan tertunda |

**Sumber:** README proyek baru (Laravel 13 + Livewire 4 + Flux UI), `readmi.md` (panduan sistem lama), dan tangkapan layar menu sistem lama (SI Surat Desa).

**Status dokumen:** Draf v0.1 — butuh validasi oleh perangkat desa (poin terbuka ada di tiap dokumen, bagian "Pertanyaan terbuka").