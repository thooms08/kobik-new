{{--
    action/word/daftar-isi.blade.php
    ───────────────────────────────────────────────────────────
    Partial HTML PREVIEW (browser) — DAFTAR ISI
    Variabel dinamis diisi oleh word.js.
    Untuk mPDF, gunakan generate/word/daftar-isi.blade.php.

    Variabel:
        $narasi         — string
        $tangkarDetails — array
        $laporDetails   — array
--}}
<div class="di-preview">

    {{-- Judul --}}
    <p class="di-title">DAFTAR ISI</p>

    <table class="di-tbl">

        {{-- Kata Pengantar --}}
        <tr class="di-l1">
            <td class="di-label">Kata Pengantar</td>
            <td class="di-dots"></td>
            <td class="di-num">i</td>
        </tr>

        {{-- Daftar Isi --}}
        <tr class="di-l1">
            <td class="di-label">Daftar Isi</td>
            <td class="di-dots"></td>
            <td class="di-num">ii</td>
        </tr>

        {{-- BAB I --}}
        <tr class="di-l2">
            <td class="di-label">
                <span class="di-bab-num">BAB I</span><span class="di-bab-text">&nbsp;&nbsp; Pendahuluan</span>
            </td>
            <td class="di-dots"></td>
            <td class="di-num">1</td>
        </tr>

        {{-- BAB II --}}
        <tr class="di-l2">
            <td class="di-label">
                <span class="di-bab-num">BAB II</span><span class="di-bab-text">Rekapitulasi Pengaduan Pelayanan Publik melalui Aplikasi Tangkar dan SP4N Lapor <span class="di-narasi">{{ $narasi ?? '' }}</span></span>
            </td>
            <td class="di-dots"></td>
            <td class="di-num">2</td>
        </tr>

        @if(!empty($tangkarDetails) || !empty($laporDetails))
        {{-- BAB III --}}
        <tr class="di-l2">
            <td class="di-label">
                <span class="di-bab-num">BAB III</span><span class="di-bab-text">Rincian Pengaduan Pelayanan Publik per Instansi melalui Aplikasi Tangkar dan SP4N Lapor <span class="di-narasi">{{ $narasi ?? '' }}</span></span>
            </td>
            <td class="di-dots"></td>
            <td class="di-num">5</td>
        </tr>

        {{-- Sub-entri instansi Tangkar --}}
        @php $subNo = 1; $subPage = 5; @endphp
        @foreach($tangkarDetails ?? [] as $d)
        <tr class="di-sub">
            <td class="di-label">
                <span class="di-sub-num">{{ $subNo }}.</span><span class="di-sub-text">&nbsp;{{ strtoupper($d['instansi'] ?? '') }}</span>
            </td>
            <td class="di-dots"></td>
            <td class="di-num">{{ $subPage }}</td>
        </tr>
        @php $subNo++; $subPage++; @endphp
        @endforeach

        {{-- Sub-entri instansi SP4N LAPOR! --}}
        @foreach($laporDetails ?? [] as $d)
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

        {{-- LAMPIRAN-LAMPIRAN (tanpa dots & nomor) --}}
        <tr class="di-lampiran">
            <td class="di-label" colspan="3">LAMPIRAN-LAMPIRAN</td>
        </tr>

    </table>

</div>
