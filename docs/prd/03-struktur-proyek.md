# 03 — Struktur Proyek

Basis: Laravel 13 + Livewire 4 (starter kit Flux). Prinsip: **kelompokkan menurut domain**, logika bisnis di *Action*, komponen Livewire tipis.

## 1. Struktur folder
```
app/
├── Actions/                  # satu kelas = satu use case
│   └── Surat/
│       ├── AjukanSurat.php
│       ├── SetujuiSurat.php
│       ├── TolakSurat.php
│       ├── TeruskanSurat.php
│       ├── BeriNomorSurat.php
│       ├── SelesaikanSurat.php
│       └── BatalkanSurat.php
├── Enums/                    # StatusSurat, JenisSurat, TahapSurat, RoleKode
├── Http/
│   ├── Controllers/          # hanya unduh PDF/file, webhook, API
│   └── Middleware/
├── Livewire/
│   ├── Dashboard/
│   ├── Penduduk/             # CRUD data kependudukan
│   ├── Surat/
│   │   ├── Pengajuan/        # wizard per jenis
│   │   ├── Antrean/          # RT, RW, Desa
│   │   ├── Pelacakan/
│   │   └── Detail.php
│   ├── Kepegawaian/
│   ├── Wilayah/              # RT/RW
│   ├── Laporan/
│   ├── Pengaturan/
│   └── Admin/                # Pengguna, Akses, Menu
├── Models/
│   ├── Surat/                # Surat, SuratTracking, SuratKeterangan, ...
│   └── ...
├── Policies/
├── Services/                 # PDF, penomoran, penyimpanan file
├── Support/                  # helper, trait scope wilayah
└── Notifications/
database/
├── migrations/
├── factories/
└── seeders/                  # RolePermissionSeeder, WilayahSeeder, JenisSuratSeeder
resources/
├── views/
│   ├── components/           # komponen blade/flux kustom
│   ├── layouts/              # app (sidebar), auth
│   ├── livewire/             # view komponen Livewire (mirror app/Livewire)
│   └── pdf/surat/            # template cetak per jenis
routes/
├── web.php                   # grup per role: penduduk, rt, rw, desa, admin
└── api.php                   # opsional, bila klien API masih dipakai
tests/
├── Feature/Surat/            # alur end-to-end per role
├── Feature/Otorisasi/        # isolasi RT/RW
└── Unit/                     # Action, Enum, penomoran
docs/prd/                     # dokumen ini
```

## 2. Konvensi
| Hal | Aturan |
|---|---|
| Bahasa kode | Nama domain Indonesia (`Surat`, `Penduduk`), istilah teknis Inggris |
| Tabel | Jamak snake_case (`surat_trackings`) |
| Enum | Backed enum string, label via method `label()` |
| Status | Enum, **bukan** indeks array config |
| Route | Prefix per role: `/penduduk/...`, `/rt/...`, `/rw/...`, `/desa/...`, `/admin/...` |
| Livewire | Komponen tipis; panggil Action; validasi pakai Form Object |
| Style | Laravel Pint; analisis statis Larastan (opsional) |
| Tes | Pest; satu tes per transisi status + per aturan akses |

## 3. Layering
`Livewire/Controller → Action → Model/Service`. Policy dipanggil di Action dan komponen (`$this->authorize`). Tidak ada query berat di view.

## 4. Paket yang disarankan
- `spatie/laravel-permission` — role & permission
- `barryvdh/laravel-dompdf` (atau Browsershot) — PDF surat
- `spatie/laravel-activitylog` — log audit
- `maatwebsite/excel` — ekspor laporan & impor data lama
- `simplesoftwareio/simple-qrcode` — QR verifikasi keaslian surat (opsional)
