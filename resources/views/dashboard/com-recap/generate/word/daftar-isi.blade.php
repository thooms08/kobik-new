{{--
    generate/word/daftar-isi.blade.php
    ───────────────────────────────────────────────────────────
    Partial HTML untuk mPDF — DAFTAR ISI
    Dipanggil dari controller: view('...daftar-isi')->render()

    Variabel yang dibutuhkan:
        $periodeLabel      — string  cth. "BULAN AGUSTUS 2025"
        $narasi            — string  cth. "Bulan Agustus 2025"
        $tangkarDetails    — array   list detail instansi Tangkar
        $laporDetails      — array   list detail instansi LAPOR

    Catatan nomor halaman:
        Kata Pengantar = i
        Daftar Isi     = ii (bisa lebih dari 1 halaman jika instansi banyak)
        BAB I          = 1
        BAB II         = 2
        BAB III        = 5  (fix, sesuai dokumen asli)
        Sub-instansi   = berurutan mulai 5
        Lampiran-Lampiran = tanpa nomor (sesuai foto)
--}}
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
<style>{!! file_get_contents(resource_path('css/dashboard/comp-recap/generate/word/daftar-isi.css')) !!}</style>
</head>
<body>

{{-- ── Judul ── --}}
<p class="di-title">DAFTAR ISI</p>

<table class="di-tbl">

    {{-- ── Kata Pengantar ── --}}
    <tr class="di-l1">
        <td class="di-label">Kata Pengantar</td>
        <td class="di-dots"></td>
        <td class="di-num">i</td>
    </tr>

    {{-- ── Daftar Isi ── --}}
    <tr class="di-l1">
        <td class="di-label">Daftar Isi</td>
        <td class="di-dots"></td>
        <td class="di-num">ii</td>
    </tr>

    {{-- ── BAB I ── --}}
    <tr class="di-l2">
        <td class="di-label">
            <span class="di-bab-num">BAB I</span><span class="di-bab-text">&nbsp;&nbsp; Pendahuluan</span>
        </td>
        <td class="di-dots"></td>
        <td class="di-num">1</td>
    </tr>

    {{-- ── BAB II ── --}}
    <tr class="di-l2">
        <td class="di-label">
            <span class="di-bab-num">BAB II</span><span class="di-bab-text">Rekapitulasi Pengaduan Pelayanan Publik melalui Aplikasi Tangkar dan SP4N Lapor {{ $narasi }}</span>
        </td>
        <td class="di-dots"></td>
        <td class="di-num">2</td>
    </tr>

    @if(count($tangkarDetails) > 0 || count($laporDetails) > 0)
    {{-- ── BAB III ── --}}
    <tr class="di-l2">
        <td class="di-label">
            <span class="di-bab-num">BAB III</span><span class="di-bab-text">Rincian Pengaduan Pelayanan Publik per Instansi melalui Aplikasi Tangkar dan SP4N Lapor {{ $narasi }}</span>
        </td>
        <td class="di-dots"></td>
        <td class="di-num">5</td>
    </tr>

    {{-- ── Sub-entri: instansi Tangkar ── --}}
    @php $subNo = 1; $subPage = 5; @endphp
    @foreach($tangkarDetails as $d)
    <tr class="di-sub">
        <td class="di-label">
            <span class="di-sub-num">{{ $subNo }}.</span><span class="di-sub-text">&nbsp;{{ strtoupper($d['instansi'] ?? '') }}</span>
        </td>
        <td class="di-dots"></td>
        <td class="di-num">{{ $subPage }}</td>
    </tr>
    @php $subNo++; $subPage++; @endphp
    @endforeach

    {{-- ── Sub-entri: instansi SP4N LAPOR! ── --}}
    @foreach($laporDetails as $d)
    <tr class="di-sub">
        <td class="di-label">
            <span class="di-sub-num">{{ $subNo }}.</span><span class="di-sub-text">&nbsp;{{ strtoupper($d['instansi'] ?? '') }}</span>
        </td>
        <td class="di-dots"></td>
        <td class="di-num">{{ $subPage }}</td>
    </tr>
    @php $subNo++; $subPage++; @endphp
    @endforeach
    @endif

    {{-- ── LAMPIRAN-LAMPIRAN (tanpa dots & nomor, sesuai foto) ── --}}
    <tr class="di-lampiran">
        <td class="di-label" colspan="3">LAMPIRAN-LAMPIRAN</td>
    </tr>

</table>

</body>
</html>
