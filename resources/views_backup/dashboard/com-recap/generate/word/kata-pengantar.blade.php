{{--
    generate/word/kata-pengantar.blade.php
    ───────────────────────────────────────────────────────────
    Partial HTML untuk mPDF — KATA PENGANTAR
    Dipanggil dari controller: view('...kata-pengantar')->render()
    kemudian di-WriteHTML() oleh mPDF.

    Variabel yang dibutuhkan:
        $periodeLabel  — string  cth. "BULAN AGUSTUS 2025"
        $narasi        — string  cth. "Bulan Agustus 2025"
        $tahun         — string  cth. "2025"
        $namaTtd       — string  cth. "POLTAK S.M.L. TORUAN S.STP., MM"
        $nipTtd        — string  cth. "19760726 199603 1 003"
        $pangkat       — string  cth. "Pembina Tingkat I"
        $bulanTtd      — string  cth. "Januari"  (bulan penandatanganan)
--}}
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
<style>{!! file_get_contents(resource_path('css/dashboard/comp-recap/generate/word/kata-pengantar.css')) !!}</style>
</head>
<body>

{{-- ── Judul ── --}}
<p class="kp-title">KATA PENGANTAR</p>

{{-- ── Paragraf 1 ── --}}
<p class="kp-para">Puji syukur kepada Allah SWT atas rahmat-Nya, buku Laporan Pengaduan Pelayanan Publik di Lingkungan Pemerintah Kabupaten Karawang {{ $narasi }} dapat diselesaikan. Buku laporan ini dibuat sebagai bahan monitoring, evaluasi, maupun perencanaan pembangunan serta pelayanan publik di Lingkungan Pemerintah Kabupaten Karawang.</p>
<span class="kp-gap"></span>

{{-- ── Paragraf 2 ── --}}
<p class="kp-para">Sesuai dengan amanat UU 25 tahun 2009 tentang Pelayanan Publik, bahwa pengelolaan pengaduan masyarakat memiliki arti yang sangat penting bagi peningkatan kualitas pelayanan publik. Pengawasan yang dilakukan oleh masyarakat terhadap penyelenggaraan pembangunan merupakan kontrol sosial yang sangat penting untuk mewujudkan pemerintah yang bersih dan bebas dari korupsi, kolusi, dan nepotisme. Oleh karena itu pengaduan masyarakat perlu ditangani secara cepat, tepat, efektif, efisien dan dapat dipertanggungjawabkan.</p>
<span class="kp-gap"></span>

{{-- ── Paragraf 3 ── --}}
<p class="kp-para">Buku Laporan Pengaduan Pelayanan Publik ini dapat memberikan informasi bagi penyelenggara Pemerintahan untuk menciptakan transparansi dan akuntabilitas pelaksanaan pemerintahan sehingga dapat membangun kepercayaan masyarakat atas pelayanan publik yang diberikan. Hal ini sejalan dengan Peraturan Daerah Kabupaten Karawang Nomor 15 Tahun 2016 tentang Penyelenggaraan Pelayanan Publik serta Peraturan Bupati Karawang Nomor 88 Tahun {{ $tahun }} tentang Pengelolaan Pengaduan Pelayanan Publik di Lingkungan Pemerintah Daerah.</p>
<span class="kp-gap"></span>

{{-- ── Paragraf 4 ── --}}
<p class="kp-para">Buku laporan pengaduan ini memuat laporan pengaduan dari Aplikasi Tanggap Karawang (TANGKAR) dan Sistem Pengelolaan Pengaduan Pelayanan Publik Nasional Layanan Aspirasi dan Pengaduan Online Rakyat (SP4N LAPOR!) dari Android, website, lapor.go.id, Facebook, Instagram, Twitter, WhatsApp, SMS Gateway, email, dalam {{ $narasi }}.</p>
<span class="kp-gap"></span>

{{-- ── Paragraf 5 ── --}}
<p class="kp-para">Atas nama pimpinan, diucapkan terima kasih dan penghargaan setinggi-tingginya kepada Tim Pengelolaan Pengaduan Pelayanan Publik Pemerintah Kabupaten Karawang, khususnya kepada Pejabat Penghubung dan Admin Unit Penyelenggara Pelayanan (UPP) pada Perangkat Daerah Kabupaten Karawang serta Instansi Vertikal / BUMN / BUMD di Kabupaten Karawang; dan semua pihak yang terlibat langsung maupun secara tidak langsung dalam pengelolaan pengaduan.</p>

{{-- ── Tanda Tangan ── --}}
<table class="kp-ttd-wrap">
    <tr>
        <td class="kp-ttd-spacer"></td>
        <td class="kp-ttd-block">
            <p class="kp-ttd-kota">Karawang, &nbsp; {{ $bulanTtd }} {{ $tahun }}</p>
            <p class="kp-ttd-jabatan">KEPALA DINAS KOMUNIKASI DAN INFORMATIKA KABUPATEN KARAWANG</p>
            <span class="kp-ttd-space"></span>
            <p class="kp-ttd-nama">{{ $namaTtd }}</p>
            <p class="kp-ttd-pangkat">{{ $pangkat }}</p>
            <p class="kp-ttd-nip">NIP. {{ $nipTtd }}</p>
        </td>
    </tr>
</table>

</body>
</html>
