<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
<style>
/* ================================================
   Template PDF — Laporan Pengaduan Pelayanan Publik
   mPDF render: Times New Roman 12pt
   Margin: Atas 2.54cm, Bawah 2.54cm, Kiri 3cm, Kanan 2.54cm
   Line spacing: 1.5
   Kertas: A4 Portrait
================================================ */

@page {
    size: A4 portrait;
    margin-top:    2.54cm;
    margin-bottom: 2.54cm;
    margin-left:   3.0cm;
    margin-right:  2.54cm;
}

* {
    box-sizing: border-box;
    margin: 0;
    padding: 0;
}

body {
    font-family: 'Times New Roman', Times, serif;
    font-size: 12pt;
    color: #000;
    line-height: 1.5;
}

/* ── Heading terpusat ── */
.h-center {
    text-align: center;
    font-weight: bold;
    font-size: 12pt;
    line-height: 1.5;
    margin: 0;
}

/* ── Paragraf justify dengan indent awal ── */
p.justify {
    text-align: justify;
    text-indent: 1.25cm;
    margin: 0;
    line-height: 1.5;
}

/* ── Paragraf berindent kiri (bullet-list gaya asli) ── */
p.noindent {
    text-align: justify;
    text-indent: 0;
    margin-left: 1.25cm;
    margin-right: 0;
    margin-top: 0;
    margin-bottom: 0;
    line-height: 1.5;
}

/* ── Paragraf rata kiri biasa ── */
p.left {
    text-align: left;
    margin: 0;
    line-height: 1.5;
}

/* ── Baris kosong ── */
.br { line-height: 1.5; font-size: 12pt; }
.br-sm { line-height: 0.8; font-size: 8pt; }

/* ── Pemisah halaman ── */
.page-break { page-break-after: always; }

/* ── Tabel ── */
table.wd-tbl {
    width: 100%;
    border-collapse: collapse;
    font-family: 'Times New Roman', Times, serif;
    font-size: 12pt;
    margin-top: 3pt;
    margin-bottom: 5pt;
}
table.wd-tbl th,
table.wd-tbl td {
    border: 1px solid #000;
    padding: 3pt 5pt;
    vertical-align: middle;
}
table.wd-tbl th {
    background-color: #D3D3D3;
    font-weight: bold;
    text-align: center;
}
table.wd-tbl td.center { text-align: center; }
table.wd-tbl .total-row td {
    font-weight: bold;
    background-color: #efefef;
}

/* Caption tabel */
.tbl-caption {
    text-align: center;
    font-style: italic;
    font-size: 12pt;
    margin-bottom: 2pt;
}

/* ── TTD ── */
table.ttd-tbl {
    width: 100%;
    border: none;
    font-family: 'Times New Roman', Times, serif;
    font-size: 12pt;
}
table.ttd-tbl td {
    border: none;
    padding: 0;
    text-align: center;
    vertical-align: top;
}

/* ── Judul instansi BAB III ── */
.inst-title {
    font-weight: bold;
    margin-top: 8pt;
    margin-bottom: 0;
    line-height: 1.5;
}
.inst-sub {
    font-weight: bold;
    margin: 0;
    line-height: 1.5;
}
</style>
</head>
<body>

{{-- ═══════════════════════════════════════════
     HALAMAN 1 — KATA PENGANTAR
═══════════════════════════════════════════ --}}
<p class="h-center">KATA PENGANTAR</p>
<p class="br">&nbsp;</p>

<p class="justify">Puji syukur kepada Allah SWT atas rahmat-Nya, buku Laporan Pengaduan Pelayanan Publik di Lingkungan Pemerintah Kabupaten Karawang {{ $narasi }} dapat diselesaikan. Buku laporan ini dibuat sebagai bahan monitoring, evaluasi, maupun perencanaan pembangunan serta pelayanan publik di Lingkungan Pemerintah Kabupaten Karawang.</p>
<p class="br-sm">&nbsp;</p>
<p class="justify">Sesuai dengan amanat UU 25 tahun 2009 tentang Pelayanan Publik, bahwa pengelolaan pengaduan masyarakat memiliki arti yang sangat penting bagi peningkatan kualitas pelayanan publik. Pengawasan yang dilakukan oleh masyarakat terhadap penyelenggaraan pembangunan merupakan kontrol sosial yang sangat penting untuk mewujudkan pemerintah yang bersih dan bebas dari korupsi, kolusi, dan nepotisme. Oleh karena itu pengaduan masyarakat perlu ditangani secara cepat, tepat, efektif, efisien dan dapat dipertanggungjawabkan.</p>
<p class="br-sm">&nbsp;</p>
<p class="justify">Buku Laporan Pengaduan Pelayanan Publik ini dapat memberikan informasi bagi penyelenggara Pemerintahan untuk menciptakan transparansi dan akuntabilitas pelaksanaan pemerintahan sehingga dapat membangun kepercayaan masyarakat atas pelayanan publik yang diberikan. Hal ini sejalan dengan Peraturan Daerah Kabupaten Karawang Nomor 15 Tahun 2016 tentang Penyelenggaraan Pelayanan Publik serta Peraturan Bupati Karawang Nomor 88 Tahun {{ $tahun }} tentang Pengelolaan Pengaduan Pelayanan Publik di Lingkungan Pemerintah Daerah.</p>
<p class="br-sm">&nbsp;</p>
<p class="justify">Buku laporan pengaduan ini memuat laporan pengaduan dari Aplikasi Tanggap Karawang (TANGKAR) dan Sistem Pengelolaan Pengaduan Pelayanan Publik Nasional Layanan Aspirasi dan Pengaduan Online Rakyat (SP4N LAPOR!) dari Android, website, lapor.go.id, facebook, instagram, twitter, whatsapp, sms gateway, email, dalam {{ $narasi }}.</p>
<p class="br-sm">&nbsp;</p>
<p class="justify">Atas nama pimpinan, diucapkan terima kasih dan penghargaan setinggi-tingginya kepada Tim Pengelolaan Pengaduan Pelayanan Publik Pemerintah Kabupaten Karawang, khususnya kepada Pejabat Penghubung dan Admin Unit Penyelenggara Pelayanan (UPP) pada Perangkat Daerah Kabupaten Karawang serta Instansi Vertikal / BUMN / BUMD di Kabupaten Karawang; dan semua pihak yang terlibat langsung maupun secara tidak langsung dalam pengelolaan pengaduan.</p>

<p class="br">&nbsp;</p>

<table class="ttd-tbl">
    <tr>
        <td style="width:50%;">&nbsp;</td>
        <td style="width:50%;">
            <p class="left" style="text-align:center;">Karawang,&nbsp;&nbsp;{{ $tahun }}</p>
            <p class="left" style="text-align:center;">KEPALA DINAS KOMUNIKASI DAN INFORMATIKA KABUPATEN KARAWANG</p>
            <br/><br/><br/>
            <p class="left" style="text-align:center;font-weight:bold;">{{ $namaTtd }}</p>
            <p class="left" style="text-align:center;">{{ $pangkat }}</p>
            <p class="left" style="text-align:center;">NIP. {{ $nipTtd }}</p>
        </td>
    </tr>
</table>

<div class="page-break"></div>

{{-- ═══════════════════════════════════════════
     HALAMAN 2 — BAB I: PENDAHULUAN
═══════════════════════════════════════════ --}}
<p class="h-center">BAB I</p>
<p class="h-center">PENDAHULUAN</p>
<p class="br">&nbsp;</p>

<p class="justify">Setiap warga negara berhak untuk mendapatkan pelayanan publik yang berkualitas, hal ini sesuai dengan amanat Undang - Undang Nomor 25 Tahun 2009 tentang Pelayanan Publik. Dimana tingkat kepuasan masyarakat terhadap pelayanan publik, menjadi salah satu tolak ukur capaian keberhasilan kinerja pemerintah. Salah satu upaya dalam meningkatkan kualitas pelayanan publik adalah memperkuat partisipasi masyarakat melalui pengelolaan pengaduan pelayanan publik yang cepat, tepat, efektif, efisien dan dapat dipertanggungjawabkan.</p>
<p class="br-sm">&nbsp;</p>
<p class="justify">Hal tersebut telah diatur dalam Peraturan Presiden Nomor 76 Tahun 2013 tentang Pengelolaan Pengaduan Pelayanan Publik, dan di tingkat daerah melalui Peraturan Bupati Karawang Nomor 88 Tahun {{ $tahun }} tentang Pengelolaan Pengaduan Pelayanan Publik di Lingkungan Pemerintah Daerah. Peraturan ini telah memberikan kepastian dan jaminan hukum bagi setiap masyarakat untuk dapat berpartisipasi aktif dalam penyelenggaraan pelayanan publik.</p>
<p class="br-sm">&nbsp;</p>
<p class="justify">Sebagai bentuk keseriusan Pemerintah Kabupaten Karawang dalam mengelola pengaduan pelayanan publik, yaitu dengan menyediakan Layanan Pengaduan Tanggap Karawang (Tangkar) dan SP4N Lapor. Tangkar dan SP4N Lapor dibentuk untuk merealisasikan kebijakan "No Wrong Door Policy", yang menjamin hak masyarakat agar pengaduan dari manapun dan jenis apapun, akan disalurkan kepada penyelenggara pelayanan publik yang berwenang menanganinya.</p>
<p class="br-sm">&nbsp;</p>
<p class="justify">Bentuk keseriusan tersebut di tuangkan dalam Aplikasi Tangkar dan SP4N Lapor yang merupakan jembatan komunikasi antara masyarakat dengan Pemerintah Daerah, sehingga terjalin komunikasi dua arah, interaktif dan dialogis, yang cepat merespon bila ada keluhan dan permasalahan di tengah masyarakat. Dengan adanya Tangkar dan SP4N Lapor, diharapkan pengaduan masyarakat mengenai pelayanan publik di Kabupaten Karawang dapat ditangani dengan cepat, transparan, dan akuntabel. Selain itu Out Put Aplikasi Tangkar dan SP4N Lapor tersebut dapat dipergunakan oleh pembuat kebijakan pada Dinas/Instansi terkait sebagai referensi dalam menyusun bahan kebijakan perencanaan, pelaksanaan, monitoring dan evaluasi dalam rangka peningkatan pelayanan prima kepada masyarakat.</p>
<p class="br-sm">&nbsp;</p>
<p class="justify">Laporan rekapitulasi pengaduan Tangkar dan SP4N Lapor {{ $narasi }} sebagai berikut:</p>

<p class="noindent">Total pengaduan sejumlah <strong>{{ number_format($totalTangkar, 0, ',', '.') }} ({{ $terbilang($totalTangkar) }})</strong> pengaduan di Aplikasi Tangkar;</p>
<p class="noindent">Total pengaduan sejumlah <strong>{{ number_format($totalLapor, 0, ',', '.') }} ({{ $terbilang($totalLapor) }})</strong> pengaduan melalui SP4N Lapor!</p>

@if(count($waitTangkar) > 0)
<p class="noindent">Total pengaduan yang menunggu tindak lanjut sejumlah <strong>{{ $menungguTangkar }} ({{ $terbilang($menungguTangkar) }})</strong> pengaduan di Aplikasi Tangkar, di mana terdapat pada:</p>
<p class="br-sm">&nbsp;</p>
<p class="tbl-caption">Tabel 1. Tabel Pengaduan Masyarakat Yang Menunggu Tindak Lanjut di {{ $narasi }}</p>
<table class="wd-tbl">
    <thead><tr><th style="width:8%;">No</th><th>OPD</th><th style="width:18%;">Menunggu</th></tr></thead>
    <tbody>
        @foreach($waitTangkar as $i => $r)
        <tr><td class="center">{{ $i+1 }}</td><td>{{ $r['opd'] ?? '' }}</td><td class="center">{{ $r['menunggu'] ?? 0 }}</td></tr>
        @endforeach
        <tr class="total-row"><td colspan="2" class="center">TOTAL JUMLAH PENGADUAN</td><td class="center">{{ $menungguTangkar }}</td></tr>
    </tbody>
</table>
<p class="br-sm">&nbsp;</p>
@else
<p class="noindent">Tidak ada pengaduan yang menunggu pada SP4N Lapor!</p>
@endif

<p class="noindent">Tidak ada pengaduan yang masih dalam proses di Aplikasi Tangkar</p>

@if(count($prosesLapList) > 0)
<p class="noindent">Total pengaduan yang masih dalam proses tindak lanjut sejumlah <strong>{{ $prosesLapor }} ({{ $terbilang($prosesLapor) }})</strong> pengaduan di SP4N Lapor!</p>
<p class="br-sm">&nbsp;</p>
<p class="tbl-caption">Tabel 3. Tabel Pengaduan Masyarakat Yang Dalam Proses Tindak Lanjut di {{ $narasi }}</p>
<table class="wd-tbl">
    <thead><tr><th style="width:8%;">No</th><th>ODP</th><th style="width:18%;">Proses</th></tr></thead>
    <tbody>
        @foreach($prosesLapList as $i => $r)
        <tr><td class="center">{{ $i+1 }}</td><td>{{ $r['unit'] ?? '' }}</td><td class="center">{{ $r['proses'] ?? 0 }}</td></tr>
        @endforeach
        <tr class="total-row"><td colspan="2" class="center">TOTAL JUMLAH PENGADUAN</td><td class="center">{{ $prosesLapor }}</td></tr>
    </tbody>
</table>
@else
<p class="noindent">Tidak ada pengaduan yang masih dalam proses di SP4N Lapor!</p>
@endif

<div class="page-break"></div>

{{-- ═══════════════════════════════════════════
     HALAMAN 3 — BAB II: REKAPITULASI
═══════════════════════════════════════════ --}}
<p class="h-center">BAB II</p>
<p class="h-center">REKAPITULASI PENGADUAN PELAYANAN PUBLIK</p>
<p class="h-center">MELALUI APLIKASI TANGKAR</p>
<p class="h-center">{{ $periodeLabel }}</p>
<p class="br">&nbsp;</p>

<p class="justify">Berikut ini rekapitulasi 10 besar jumlah pengaduan pelayanan publik terbanyak melalui aplikasi Tangkar selama {{ $narasi }} per unit organisasi, yaitu sebagai berikut:</p>

@foreach($top10Tangkar as $r)
<p class="noindent"><strong>{{ $r['opd'] ?? '' }}</strong> sebanyak {{ number_format((int)($r['total']??0),0,',','.') }} pengaduan, dengan capaian penyelesaian sebanyak {{ number_format((int)($r['selesai']??0),0,',','.') }} pengaduan atau {{ $r['persen']??0 }}%;</p>
@endforeach

<p class="br">&nbsp;</p>
<p class="h-center">REKAPITULASI PENGADUAN PELAYANAN PUBLIK</p>
<p class="h-center">MELALUI SP4N LAPOR!</p>
<p class="h-center">{{ $periodeLabel }}</p>
<p class="br">&nbsp;</p>

<p class="justify">Berikut ini rekapitulasi 10 besar jumlah pengaduan pelayanan publik terbanyak melalui SP4N Lapor! selama {{ $narasi }} per unit organisasi, yaitu sebagai berikut:</p>

@foreach($top10Lapor as $r)
<p class="noindent"><strong>{{ $r['unit'] ?? '' }}</strong> sebanyak {{ number_format((int)($r['total']??0),0,',','.') }} pengaduan, dengan capaian penyelesaian sebanyak {{ number_format((int)($r['selesai']??0),0,',','.') }} pengaduan atau {{ $r['persen']??0 }}%;</p>
@endforeach

<p class="br-sm">&nbsp;</p>
<p class="justify">Rincian lengkap rekapitulasi pengaduan pelayanan publik terbanyak melalui Tangkar dan SP4N Lapor selama {{ $narasi }} dapat dilihat pada Lampiran;</p>

{{-- ═══════════════════════════════════════════
     HALAMAN 4+ — BAB III (jika ada detail)
═══════════════════════════════════════════ --}}
@if(count($tangkarDetails) > 0 || count($laporDetails) > 0)
<div class="page-break"></div>

<p class="h-center">BAB III</p>
<p class="h-center">RINCIAN PENGADUAN PELAYANAN PUBLIK</p>
<p class="h-center">PER INSTANSI MELALUI APLIKASI TANGKAR DAN SP4N LAPOR!</p>
<p class="h-center">{{ $periodeLabel }}</p>
<p class="br">&nbsp;</p>

@php $instNum = 1; @endphp

@foreach($tangkarDetails as $d)
@php
    $instansi  = $d['instansi'] ?? 'Instansi';
    $totalInst = (int)($d['total'] ?? 0);
    $rows      = $d['rows'] ?? [];
    $dominasi  = !empty($rows) ? ($rows[0]['kategori'] ?? '') : '';
    $domJml    = !empty($rows) ? (int)($rows[0]['jumlah'] ?? 0) : 0;
@endphp
<p class="inst-title">{{ $instNum }}. {{ strtoupper($instansi) }}</p>
<p class="inst-sub">{{ $instNum }}.1 PENGADUAN MELALUI APLIKASI TANGKAR</p>
@if($totalInst > 0 && $dominasi)
<p class="justify">Dari total {{ number_format($totalInst,0,',','.') }} pengaduan yang masuk ke {{ $instansi }} di {{ $narasi }}, didominasi tentang <strong>{{ strtoupper($dominasi) }}</strong> sebanyak {{ number_format($domJml,0,',','.') }} pengaduan. Jenis/Katagori pengaduan yang ditujukan {{ $instansi }} sebagai berikut:</p>
@endif
@if(count($rows) > 0)
<table class="wd-tbl">
    <thead><tr><th>KATEGORI</th><th style="width:22%;">JUMLAH</th></tr></thead>
    <tbody>
        @foreach($rows as $row)
        <tr><td>{{ $row['kategori']??'' }}</td><td class="center">{{ $row['jumlah']??0 }}</td></tr>
        @endforeach
        <tr class="total-row"><td><strong>TOTAL PENGADUAN</strong></td><td class="center"><strong>{{ $totalInst }}</strong></td></tr>
    </tbody>
</table>
<p class="br-sm">&nbsp;</p>
@endif
@php $instNum++; @endphp
@endforeach

@foreach($laporDetails as $d)
@php
    $instansi  = $d['instansi'] ?? 'Instansi';
    $totalInst = (int)($d['total'] ?? 0);
    $rows      = $d['rows'] ?? [];
    $dominasi  = !empty($rows) ? ($rows[0]['kategori'] ?? '') : '';
    $domJml    = !empty($rows) ? (int)($rows[0]['jumlah'] ?? 0) : 0;
@endphp
<p class="inst-title">{{ $instNum }}. {{ strtoupper($instansi) }}</p>
<p class="inst-sub">{{ $instNum }}.1 PENGADUAN MELALUI SP4N LAPOR!</p>
@if($totalInst > 0 && $dominasi)
<p class="justify">Dari total {{ number_format($totalInst,0,',','.') }} pengaduan yang masuk ke {{ $instansi }} di {{ $narasi }}, didominasi tentang <strong>{{ strtoupper($dominasi) }}</strong> sebanyak {{ number_format($domJml,0,',','.') }} pengaduan. Jenis/Katagori pengaduan yang ditujukan {{ $instansi }} sebagai berikut:</p>
@endif
@if(count($rows) > 0)
<table class="wd-tbl">
    <thead><tr><th>KATEGORI</th><th style="width:22%;">JUMLAH</th></tr></thead>
    <tbody>
        @foreach($rows as $row)
        <tr><td>{{ $row['kategori']??'' }}</td><td class="center">{{ $row['jumlah']??0 }}</td></tr>
        @endforeach
        <tr class="total-row"><td><strong>TOTAL PENGADUAN</strong></td><td class="center"><strong>{{ $totalInst }}</strong></td></tr>
    </tbody>
</table>
<p class="br-sm">&nbsp;</p>
@endif
@php $instNum++; @endphp
@endforeach

@endif

</body>
</html>
