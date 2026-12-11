<!DOCTYPE html>
<html lang="id">
    <head>
        <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
        <title>{{ $surat->jenis->label() }}</title>
        <style>
            @page {
                size: A4 portrait;
                margin: 2.4cm 2.5cm 2.2cm;
            }

            body {
                color: #111;
                font-family: "DejaVu Sans", sans-serif;
                font-size: 11pt;
                line-height: 1.5;
            }

            table {
                border-collapse: collapse;
                width: 100%;
            }

            .kop {
                border-bottom: 3px double #111;
                margin-bottom: 22px;
                padding-bottom: 10px;
            }

            .logo {
                padding-right: 14px;
                vertical-align: middle;
                width: 82px;
            }

            .logo img {
                height: auto;
                max-height: 76px;
                max-width: 76px;
            }

            .kop-text {
                text-align: center;
                vertical-align: middle;
            }

            .kop-text p {
                margin: 1px 0;
            }

            .kop-pemerintah {
                font-size: 10pt;
                font-weight: bold;
                text-transform: uppercase;
            }

            .kop-desa {
                font-size: 15pt;
                font-weight: bold;
                text-transform: uppercase;
            }

            .kop-wilayah {
                font-size: 10pt;
                text-transform: uppercase;
            }

            .kop-kontak {
                font-size: 9pt;
            }

            .nomor-surat {
                margin: 16px 0 20px;
                text-align: center;
            }

            .nomor-surat h1 {
                font-size: 13pt;
                margin: 0;
                text-decoration: underline;
                text-transform: uppercase;
            }

            .nomor-surat p {
                margin: 2px 0;
            }

            .isi p {
                margin: 0 0 12px;
                text-align: justify;
                text-indent: 36px;
            }

            .identitas {
                margin: 0 0 14px 28px;
            }

            .identitas td {
                padding: 2px 4px;
                vertical-align: top;
            }

            .identitas td:first-child {
                width: 145px;
            }

            .identitas td:nth-child(2) {
                width: 12px;
            }

            .pengesahan {
                margin-top: 20px;
            }

            .pengesahan p {
                margin: 0;
            }

            .tanda-tangan {
                margin-top: 50px;
                min-height: 92px;
            }

            .nama-penandatangan {
                font-weight: bold;
                text-decoration: underline;
            }

            .catatan-wilayah {
                font-size: 9pt;
                margin-top: 20px;
                text-align: left;
            }
        </style>
    </head>
    <body>
        <table class="kop">
            <tr>
                @if ($logoDataUri !== null)
                    <td class="logo">
                        <img src="{{ $logoDataUri }}" alt="Logo desa">
                    </td>
                @endif
                <td class="kop-text">
                    <p class="kop-pemerintah">Pemerintah Desa</p>
                    <p class="kop-desa">{{ $pengaturan['desa.nama'] ?? 'Wangunsari' }}</p>
                    <p class="kop-wilayah">
                        Kecamatan {{ $pengaturan['desa.kecamatan'] ?? '—' }},
                        Kabupaten {{ $pengaturan['desa.kabupaten'] ?? '—' }},
                        Provinsi {{ $pengaturan['desa.provinsi'] ?? '—' }}
                    </p>
                    @if (filled($pengaturan['desa.alamat'] ?? null))
                        <p>{{ $pengaturan['desa.alamat'] }}</p>
                    @endif
                    <p class="kop-kontak">
                        @if (filled($pengaturan['desa.telepon'] ?? null))
                            Tel. {{ $pengaturan['desa.telepon'] }}
                        @endif
                        @if (filled($pengaturan['desa.email'] ?? null))
                            {{ filled($pengaturan['desa.telepon'] ?? null) ? ' | ' : '' }}{{ $pengaturan['desa.email'] }}
                        @endif
                    </p>
                </td>
            </tr>
        </table>

        <div class="nomor-surat">
            <h1>@yield('judulSurat', $surat->jenis->label())</h1>
            <p>Nomor: {{ $surat->no_surat }}</p>
        </div>

        <main class="isi">
            @yield('isi')
        </main>

        @if ($surat->rt_ketua_nama || $surat->rw_ketua_nama)
            <p class="catatan-wilayah">
                Persetujuan wilayah:
                Ketua RT {{ $surat->rt_ketua_nama ?? '—' }},
                Ketua RW {{ $surat->rw_ketua_nama ?? '—' }}.
            </p>
        @endif

        <div class="pengesahan">
            <p>Tanggal: {{ $surat->tanggal_surat?->translatedFormat('d F Y') ?? '' }}</p>
            <p>{{ $surat->penandatangan_jabatan ?? 'Pejabat yang berwenang' }}</p>
            <div class="tanda-tangan"></div>
            <p class="nama-penandatangan">{{ $surat->penandatangan_nama ?? '________________________' }}</p>
            @if ($surat->penandatangan_nip)
                <p>NIP. {{ $surat->penandatangan_nip }}</p>
            @endif
        </div>

        @include('pdf.surat.partials.verifikasi')
    </body>
</html>
