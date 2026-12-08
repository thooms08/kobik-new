<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <title>Kesimpulan dan Lampiran</title>
    <style>
        {!! file_get_contents(resource_path('css/dashboard/document/generate/pdf-all.css')) !!}
    </style>
</head>

<body>
    @if ($bundle->recomendation)
        @php $recomendation = $bundle->recomendation; @endphp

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
                <p>Demikian laporan hasil pemantauan isu publik dan
                    aduan masyarakat di wilayah Kabupaten Karawang ini disampaikan, sebagai bahan pertimbangan dalam
                    penyusunan strategi komunikasi publik bagi SKPD terkait melalui kanal media sosial. Atas
                    perhatiannya, kami ucapkan terima kasih.</p>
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
                                        <img src="{{ public_path('assets/logo-karawangkab.png') }}"
                                            alt="Logo Karawang" class="tte-logo">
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

    @endif



    @if ($bundle->socmed && !empty($medsosRows))
        <!-- LAMPIRAN SOSMED -->
        <div class="page-break">
            <div class="lamp-title">TABEL ASPIRASI MASYARAKAT DAN TRENDING TOPIK</div>
            <div class="lamp-title">PADA MEDIA SOSIAL</div>
            <div class="lamp-subtitle">{{ mb_strtoupper($bundle->socmed->created_at->translatedFormat('l, d F Y')) }}
            </div>
            <table class="tbl-medsos">
                <tbody>
                    <tr>
                        <th style="width:20pt;">No.</th>
                        <th style="width:15%;">Akun Medsos</th>
                        <th style="width:80pt;">Gambar</th>
                        <th>Isi Berita</th>
                        <th style="width:20%;">Instansi</th>
                    </tr>
                    @foreach ($medsosRows as $i => $row)
                        <tr>
                            <td class="col-no">{{ $i + 1 }}</td>
                            <td class="col-account">{{ $row['socmed_account'] }}</td>
                            <td class="col-img">
                                @if (!empty($row['image_paths']))
                                    @foreach ($row['image_paths'] as $imgPath)
                                        <img src="{{ $imgPath }}" alt="Gambar"
                                            style="max-width:72pt;width:100%;height:auto;display:block;margin:0 auto 3pt;">
                                    @endforeach
                                @else
                                    -
                                @endif
                            </td>
                            <td class="col-news">{{ $row['news'] }}</td>
                            <td class="col-inst">
                                @foreach ($row['instations'] as $ii => $inst)
                                    <div>{{ $ii + 1 }}. {{ $inst }}</div>
                                @endforeach
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    @if ($bundle->newspaper && !empty($koranRows))
        <!-- LAMPIRAN KORAN -->
        <div class="page-break">
            <div class="lamp-title">TABEL PEMBERITAAN REKOMENDASI KOMUNIKASI</div>
            <div class="lamp-title">PADA MEDIA CETAK LOKAL KARAWANG</div>
            <div class="lamp-subtitle">
                {{ mb_strtoupper($bundle->newspaper->created_at->translatedFormat('l, d F Y')) }}</div>
            <table class="tbl-koran">
                <tbody>
                    <tr>
                        <th style="width:20pt;">No.</th>
                        <th style="width:18%;">Nama Media</th>
                        <th style="width:80pt;">Gambar</th>
                        <th>Inti Berita</th>
                    </tr>
                    @foreach ($koranRows as $i => $row)
                        <tr>
                            <td class="col-no">{{ $i + 1 }}</td>
                            <td class="col-media">{{ $row['media_name'] }}</td>
                            <td class="col-img">
                                @if (!empty($row['image_paths']))
                                    @foreach ($row['image_paths'] as $imgPath)
                                        <img src="{{ $imgPath }}" alt="Gambar"
                                            style="max-width:72pt;width:100%;height:auto;display:block;margin:0 auto 3pt;">
                                    @endforeach
                                @else
                                    -
                                @endif
                            </td>
                            <td class="col-news">{{ $row['news'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</body>

</html>
