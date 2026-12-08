<div class="split-preview">
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white border-bottom py-2 d-flex align-items-center justify-content-between">
            <div class="d-flex align-items-center gap-2">
                <i class="fa-solid fa-eye text-primary"></i>
                <span class="fw-semibold">Pratinjau Surat</span>
            </div>
        </div>
        <div class="card-body p-0">
            <div class="paper-wrap">
                <div id="previewPages"></div>
            </div>
        </div>
    </div>
</div>

<div id="paperMeasure" class="measure-portrait">
   <table class="kop">
    <tr>
        <td class="kop-logo-cell">
            <img src="{{ asset('assets/logo-karawangkab.svg') }}" alt="Logo" class="kop-logo">
        </td>
        <td class="kop-text-cell">
            <div class="k-pemerintah">PEMERINTAH KABUPATEN KARAWANG</div>
            <div class="k-dinas">DINAS KOMUNIKASI DAN INFORMATIKA</div>
            <div class="k-alamat1">Jl. Jenderal Ahmad Yani Nomor 1 Karawang, Kode Pos 41312</div>
            <div class="k-alamat2">Laman: https://diskominfo.karawangkab.go.id &nbsp;&nbsp; Pos-El: diskominfo@karawangkab.go.id</div>
        </td>
        <td class="kop-spacer-cell"></td>
    </tr>
</table>
<div class="line-thick"></div>
<div class="line-thin"></div>
    <div class="meta-wrap">
        <div class="meta-left">
            <table>
                <tr>
                    <td>Nomor</td>
                    <td>:</td>
                    <td id="prevNomor" class="ph">Belum diisi</td>
                </tr>
                <tr>
                    <td>Sifat</td>
                    <td>:</td>
                    <td>Biasa</td>
                </tr>
                <tr>
                    <td>Lampiran</td>
                    <td>:</td>
                    <td>1 (satu) berkas</td>
                </tr>
                <tr>
                    <td style="vertical-align:top;">Hal</td>
                    <td style="vertical-align:top;">:</td>
                    <td style="max-width:220px;">Rekomendasi Komunikasi Publik Hasil Pemantauan Isu dan Aduan Masyarakat
                        Kabupaten Karawang</td>
                </tr>
            </table>
        </div>
        <div class="meta-right">
            Karawang, <span id="prevTanggal">{{ \Carbon\Carbon::now()->translatedFormat('d F Y') }}</span>
        </div>
    </div>
    <div class="yth-wrap">
        <table id="prevDears" class="yth-table"></table>
        <div class="yth-di">di -</div>
        <div class="yth-kota">KARAWANG</div>
    </div>
    <div class="surat-body">
        <p>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; Dengan hormat, berikut ini kami sampaikan Rekomendasi
            Komunikasi Atas Hasil Pemantauan Isu Publik dan Aduan Masyarakat, periode <span
                id="prevPeriode">{{ \Carbon\Carbon::now()->translatedFormat('l, d F Y') }}</span> per pukul 12.00 WIB.
        </p>
        <div class="surat-title"><span class="st-point">A.</span><span class="st-text">PENDAHULUAN</span></div>
        <div class="surat-section-body b-section-body">
            <p>Berdasarkan Peraturan Menteri Komunikasi dan Informatika Republik Indonesia Nomor 4 Tahun 2024 tentang
                Penyelenggaraan Urusan Pemerintahan Konkuren Bidang Komunikasi dan Informatika, Pasal 8 menjelaskan
                bahwa Sub Kegiatan Monitoring Informasi Kebijakan, Opini, dan Aspirasi Publik, salah satu aktivitasnya
                adalah melakukan pemantauan isu publik serta pemantauan aduan masyarakat.</p>
            <p>Pemantauan isu publik dilakukan dengan cara:</p>
            <ol class="surat-list">
                <li>1. Mengumpulkan informasi dari media massa dan media sosial</li>
                <li>2. Menganalisis informasi kebijakan</li>
                <li>3. Menyusun rekomendasi komunikasi atas hasil analisis, termasuk isu terindikasi krisis.</li>
            </ol>
            <p>Pemantauan aduan masyarakat dilakukan dengan cara:</p>
            <ol class="surat-list">
                <li>1. Mengumpulkan data aduan masyarakat</li>
                <li>2. Menganalisis data aduan masyarakat</li>
                <li>3. Menyusun rekomendasi komunikasi</li>
            </ol>
        </div>
    </div>
</div>

<div id="paperMeasureB" class="measure-landscape">
    <div class="b-section-title">
        <table class="section-title-table">
            <tr>
                <td class="st-point">B.</td>
                <td>HASIL PEMANTAUAN ISU PUBLIK DAN REKOMENDASI KOMUNIKASI</td>
            </tr>
        </table>
    </div>
    <div class="b-section-body">
        <p>Isu yang berkembang di Kabupaten Karawang saat ini didominasi oleh <span id="prevDominasi"
                class="ph">...</span> sebagai berikut:</p>
        <table class="tbl-isu-b">
            <colgroup>
                <col style="width:4.1%"><col style="width:12.5%"><col style="width:19.7%">
                <col style="width:7.6%"><col style="width:9.5%"><col style="width:12.4%"><col style="width:34.2%">
            </colgroup>
            <thead><tr><td colspan="7" class="b-edge-top"></td></tr></thead>
            <tfoot><tr><td colspan="7" class="b-edge-bottom"></td></tr></tfoot>
            <tbody id="prevIsuTable">
                <tr class="b-row-header">
                    <th class="b-th b-th-no"      style="width:4.1%">No.</th>
                    <th class="b-th b-th-kategori" style="width:12.5%">Kategori Isu</th>
                    <th class="b-th b-th-berita"   style="width:19.7%">Judul Berita</th>
                    <th class="b-th b-th-aduan"    style="width:7.6%">Jumlah<br>Aduan</th>
                    <th class="b-th b-th-sumber"   style="width:9.5%">Sumber</th>
                    <th class="b-th b-th-instansi" style="width:12.4%">Instansi<br>Terkait</th>
                    <th class="b-th b-th-rekkom"   style="width:34.2%">Rekomendasi Komunikasi</th>
                </tr>
            </tbody>
        </table>
        <p class="b-data-terlampir"><em>Data terlampir.</em></p>
    </div>
</div>

<div id="paperMeasureC" class="measure-portrait measure-c">
    <div class="surat-body surat-body-c">
        <div class="surat-title"><span class="st-point">C.</span><span class="st-text">KESIMPULAN DAN PENUTUP</span>
        </div>
        <div class="surat-section-body">
            <p>Kesimpulan atas hasil pemantauan isu yang memerlukan perhatian segera adalah:</p>
            <p id="prevConclusion" class="ph text-conclusion">Belum diisi...</p>
            <p class="alenia">Demikian laporan hasil pemantauan isu publik dan aduan masyarakat di wilayah Kabupaten
                Karawang ini disampaikan, sebagai bahan pertimbangan dalam penyusunan strategi komunikasi publik bagi
                SKPD terkait melalui kanal media sosial. Atas perhatiannya, kami ucapkan terima kasih.</p>
        </div>
        <div style="margin-top:18px;">
            <table class="ttd">
                <tr>
                    <td style="font-weight:bold; font-size:7.75px; text-align:left; padding-bottom:5px; line-height:1.3;">
                        KEPALA DINAS KOMUNIKASI DAN INFORMATIKA<br>KABUPATEN KARAWANG
                    </td>
                </tr>
                <tr>
                    <td>
                        <table style="width:100%; border:0.6px solid #000; border-collapse:collapse;">
                            <tr>
                                <td style="width:31px; vertical-align:top; padding:5px 2.5px 5px 5px;">
                                    <img src="{{ asset('assets/logo-karawangkab.svg') }}" alt="Logo"
                                        style="width:27px; height:auto;">
                                </td>
                                <td style="vertical-align:top; font-size:6.55px; line-height:1.4; text-align:left; padding:5px 5px 5px 0;">
                                    <div>Ditandatangani secara elektronik oleh:</div>
                                    <div style="height:21px;"></div>
                                    <div style="font-weight:bold;">POLTAK S.M.L TORUAN, S.S.T.P., M.M.</div>
                                    <div>Pembina Utama Muda</div>
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>
            </table>
        </div>
        <div style="margin-top:11px; font-size:7.75px;">
            <div>Tembusan:</div>
            <ol class="surat-list" style="margin-top:1px;">
                <li>Bupati Karawang;</li>
                <li>Wakil Bupati Karawang;</li>
                <li>Sekretaris Daerah Kabupaten Karawang.</li>
            </ol>
        </div>
    </div>
</div>
