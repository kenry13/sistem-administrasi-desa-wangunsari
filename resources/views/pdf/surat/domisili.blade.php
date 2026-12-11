@extends('pdf.surat.layout')

@php
    $namaSubjek = $subjek?->nama ?: ($surat->untuk_nama ?: $surat->pemohon_nama);
    $nikSubjek = $subjek?->nik ?: ($surat->untuk_nik ?: $surat->pemohon_nik);
@endphp

@section('isi')
    <p>
        Yang bertanda tangan di bawah ini, {{ $surat->penandatangan_jabatan ?? 'Pejabat yang berwenang' }}
        pada Pemerintah Desa, menerangkan bahwa surat ini
        diajukan oleh {{ $surat->pemohon_nama }} (NIK {{ $surat->pemohon_nik }}).
    </p>

    <p>Adapun identitas dan keterangan domisili yang tercatat pada permohonan adalah sebagai berikut:</p>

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
            <td>Alamat tercatat</td>
            <td>:</td>
            <td>{{ $subjek?->alamat ?? '—' }}</td>
        </tr>
        <tr>
            <td>Alamat domisili</td>
            <td>:</td>
            <td>{{ $surat->domisili?->alamat ?? '—' }}</td>
        </tr>
        <tr>
            <td>Alamat asal</td>
            <td>:</td>
            <td>{{ $surat->domisili?->alamat_asal ?: '—' }}</td>
        </tr>
        <tr>
            <td>Tinggal sejak</td>
            <td>:</td>
            <td>{{ $surat->domisili?->tinggal_sejak?->translatedFormat('d F Y') ?? '—' }}</td>
        </tr>
    </table>

    <p>
        Surat pengantar keterangan domisili ini dibuat berdasarkan data yang tercatat pada permohonan
        dan dapat dipergunakan sebagaimana mestinya.
    </p>

    <p>Demikian surat ini dibuat dengan sebenar-benarnya untuk digunakan sebagaimana mestinya.</p>
@endsection

@section('judulSurat')
    Pengantar Keterangan Domisili
@endsection
