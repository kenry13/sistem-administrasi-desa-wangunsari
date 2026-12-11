@extends('pdf.surat.layout')

@php
    $namaSubjek = $subjek?->nama ?: ($surat->untuk_nama ?: $surat->pemohon_nama);
    $nikSubjek = $subjek?->nik ?: ($surat->untuk_nik ?: $surat->pemohon_nik);
    $namaJenisKeterangan = $surat->keterangan?->jenisKeterangan?->nama ?? 'Keterangan';
    $keperluan = $surat->keterangan?->keperluan;
@endphp

@section('isi')
    <p>
        Yang bertanda tangan di bawah ini, {{ $surat->penandatangan_jabatan ?? 'Pejabat yang berwenang' }}
        pada Pemerintah Desa, menerangkan bahwa surat ini
        diajukan oleh {{ $surat->pemohon_nama }} (NIK {{ $surat->pemohon_nik }}).
    </p>

    <p>Adapun keterangan mengenai yang bersangkutan adalah sebagai berikut:</p>

    <table class="identitas">
        <tr>
            <td>Nama</td>
            <td>:</td>
            <td>{{ $namaSubjek }}</td>
        </tr>
        <tr>
            <td>NIK</td>
            <td>:</td>
            <td>{{ $nikSubjek }}</td>
        </tr>
        <tr>
            <td>Alamat</td>
            <td>:</td>
            <td>{{ $subjek?->alamat ?? '—' }}</td>
        </tr>
        <tr>
            <td>Jenis keterangan</td>
            <td>:</td>
            <td>{{ $namaJenisKeterangan }}</td>
        </tr>
    </table>

    <p>
        Berdasarkan data dan keterangan yang tercatat pada permohonan, yang bersangkutan adalah warga
        yang tercatat pada permohonan. Surat keterangan ini dibuat untuk
        {{ $keperluan ?: 'keperluan sebagaimana tercantum pada permohonan' }}.
    </p>

    <p>Demikian surat keterangan ini dibuat dengan sebenar-benarnya agar dapat dipergunakan sebagaimana mestinya.</p>
@endsection

@section('judulSurat')
    Surat Keterangan {{ $namaJenisKeterangan }}
@endsection
