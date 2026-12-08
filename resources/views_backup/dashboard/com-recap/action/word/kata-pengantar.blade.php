{{--
    action/word/kata-pengantar.blade.php
    ───────────────────────────────────────────────────────────
    Partial HTML PREVIEW (ditampilkan di browser dalam #wordPaperMeasure).
    Di-include ke dalam word.blade.php melalui JS (innerHTML) atau
    via @include dari blade induk pratinjau.

    Variabel JS yang diisi dinamis oleh word.js ke dalam elemen ini:
        data-narasi, data-tahun, data-nama-ttd, data-nip, data-pangkat,
        data-bulan-ttd

    Karena pratinjau live di browser tidak pakai Blade pass-variable,
    placeholder teks dikosongkan dan diisi oleh renderPreview() di word.js.
    Blade ini hanya dipakai saat di-render dari PHP (preview server-side).

    Untuk mPDF, gunakan generate/word/kata-pengantar.blade.php.
--}}
<div class="kp-preview">

    {{-- Judul --}}
    <p class="kp-title">KATA PENGANTAR</p>

    {{-- Paragraf 1 --}}
    <p class="kp-para">Puji syukur kepada Allah SWT atas rahmat-Nya, buku Laporan Pengaduan Pelayanan Publik di Lingkungan Pemerintah Kabupaten Karawang <span class="kp-narasi">{{ $narasi ?? '' }}</span> dapat diselesaikan. Buku laporan ini dibuat sebagai bahan monitoring, evaluasi, maupun perencanaan pembangunan serta pelayanan publik di Lingkungan Pemerintah Kabupaten Karawang.</p>
    <span class="kp-gap"></span>

    {{-- Paragraf 2 --}}
    <p class="kp-para">Sesuai dengan amanat UU 25 tahun 2009 tentang Pelayanan Publik, bahwa pengelolaan pengaduan masyarakat memiliki arti yang sangat penting bagi peningkatan kualitas pelayanan publik. Pengawasan yang dilakukan oleh masyarakat terhadap penyelenggaraan pembangunan merupakan kontrol sosial yang sangat penting untuk mewujudkan pemerintah yang bersih dan bebas dari korupsi, kolusi, dan nepotisme. Oleh karena itu pengaduan masyarakat perlu ditangani secara cepat, tepat, efektif, efisien dan dapat dipertanggungjawabkan.</p>
    <span class="kp-gap"></span>

    {{-- Paragraf 3 --}}
    <p class="kp-para">Buku Laporan Pengaduan Pelayanan Publik ini dapat memberikan informasi bagi penyelenggara Pemerintahan untuk menciptakan transparansi dan akuntabilitas pelaksanaan pemerintahan sehingga dapat membangun kepercayaan masyarakat atas pelayanan publik yang diberikan. Hal ini sejalan dengan Peraturan Daerah Kabupaten Karawang Nomor 15 Tahun 2016 tentang Penyelenggaraan Pelayanan Publik serta Peraturan Bupati Karawang Nomor 88 Tahun <span class="kp-tahun">{{ $tahun ?? '' }}</span> tentang Pengelolaan Pengaduan Pelayanan Publik di Lingkungan Pemerintah Daerah.</p>
    <span class="kp-gap"></span>

    {{-- Paragraf 4 --}}
    <p class="kp-para">Buku laporan pengaduan ini memuat laporan pengaduan dari Aplikasi Tanggap Karawang (TANGKAR) dan Sistem Pengelolaan Pengaduan Pelayanan Publik Nasional Layanan Aspirasi dan Pengaduan Online Rakyat (SP4N LAPOR!) dari Android, website, lapor.go.id, Facebook, Instagram, Twitter, WhatsApp, SMS Gateway, email, dalam <span class="kp-narasi">{{ $narasi ?? '' }}</span>.</p>
    <span class="kp-gap"></span>

    {{-- Paragraf 5 --}}
    <p class="kp-para">Atas nama pimpinan, diucapkan terima kasih dan penghargaan setinggi-tingginya kepada Tim Pengelolaan Pengaduan Pelayanan Publik Pemerintah Kabupaten Karawang, khususnya kepada Pejabat Penghubung dan Admin Unit Penyelenggara Pelayanan (UPP) pada Perangkat Daerah Kabupaten Karawang serta Instansi Vertikal / BUMN / BUMD di Kabupaten Karawang; dan semua pihak yang terlibat langsung maupun secara tidak langsung dalam pengelolaan pengaduan.</p>

    {{-- Tanda Tangan --}}
    <table class="kp-ttd-wrap">
        <tr>
            <td class="kp-ttd-spacer"></td>
            <td class="kp-ttd-block">
                <p class="kp-ttd-kota">Karawang, &nbsp; <span class="kp-bulan-ttd">{{ $bulanTtd ?? '' }}</span> <span class="kp-tahun">{{ $tahun ?? '' }}</span></p>
                <p class="kp-ttd-jabatan">KEPALA DINAS KOMUNIKASI DAN INFORMATIKA KABUPATEN KARAWANG</p>
                <span class="kp-ttd-space"></span>
                <p class="kp-ttd-nama"><span class="kp-nama-ttd">{{ $namaTtd ?? '' }}</span></p>
                <p class="kp-ttd-pangkat"><span class="kp-pangkat">{{ $pangkat ?? '' }}</span></p>
                <p class="kp-ttd-nip">NIP. <span class="kp-nip">{{ $nipTtd ?? '' }}</span></p>
            </td>
        </tr>
    </table>

</div>
