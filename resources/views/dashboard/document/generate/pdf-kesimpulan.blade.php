<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <title>Kesimpulan dan Penutup</title>
    <style>
        {!! file_get_contents(resource_path('css/dashboard/document/generate/pdf-rekomendasi.css')) !!}
    </style>
</head>

<body>

    <div class="surat-body">
        <div class="section-title">
            <table class="section-title-table">
                <tr>
                    <td class="st-point">C.</td>
                    <td>KESIMPULAN DAN PENUTUP</td>
                </tr>
            </table>
        </div>
        <div class="section-body">
            <p>Kesimpulan atas hasil pemantauan isu yang memerlukan perhatian segera adalah:</p>
            <p style="white-space:pre-line;">{{ $recomendation->conclusion }}</p>
            <p>Demikian laporan hasil pemantauan isu publik dan aduan
                masyarakat di wilayah Kabupaten Karawang ini disampaikan, sebagai bahan pertimbangan dalam penyusunan
                strategi komunikasi publik bagi SKPD terkait melalui kanal media sosial. Atas perhatiannya, kami ucapkan
                terima kasih.</p>
        </div>

        <!-- TTE -->
        <div class="ttd-wrap">
            <table class="ttd-outer">
                <tr>
                    <td class="ttd-spacer-cell"></td>
                    <td class="ttd-label-cell">
                        KEPALA DINAS KOMUNIKASI DAN INFORMATIKA<br>KABUPATEN KARAWANG
                    </td>
                </tr>
                <tr>
                    <td class="ttd-spacer-cell"></td>
                    <td class="ttd-box-cell">
                        <table class="tte-box-table">
                            <tr>
                                <td class="tte-logo-cell">
                                    <img src="{{ public_path('assets/logo-karawangkab.png') }}" alt="Logo Karawang"
                                        class="tte-logo">
                                </td>
                                <td class="tte-text-cell">
                                    <div>Ditandatangani secara elektronik oleh:</div>
                                    <br><br>
                                    <div style="font-weight:bold;">POLTAK S.M.L TORUAN, S.S.T.P., M.M.</div>
                                    <div>Pembina Utama Muda</div>
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>
            </table>
        </div>

        <!-- Tembusan -->
        <div class="tembusan-wrap">
            <div>Tembusan:</div>
            <ol class="surat-list" style="margin-top:2pt;">
                <li>Bupati Karawang;</li>
                <li>Wakil Bupati Karawang;</li>
                <li>Sekretaris Daerah Kabupaten Karawang.</li>
            </ol>
        </div>
    </div>

</body>

</html>
