<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
<title>Surat Siap Jadi</title>
<style>{!! file_get_contents(resource_path('css/dashboard/document/generate/pdf-all.css')) !!}</style>
</head>
<body>
@if($bundle->recomendation)
@php $recomendation = $bundle->recomendation; @endphp

{{-- ═══════════════════════════════════════════════════════
     SURAT REKOMENDASI — HALAMAN PORTRAIT (Kop, Meta, Yth, A)
     ═══════════════════════════════════════════════════════ --}}

    <!-- Kop Surat -->
    <table class="kop-table">
        <tr>
            <td class="kop-logo-cell">
                <img src="{{ public_path('assets/logo-karawangkab.png') }}"
                     alt="Logo Karawang"
                     class="kop-logo">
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

    <!-- Meta Surat -->
    <table class="meta-table">
        <tr>
            <td class="meta-left">
                <table class="meta-left-inner">
                    <tr>
                        <td>Nomor</td>
                        <td class="td-colon">:</td>
                        <td>{{ $recomendation->reference_number }}</td>
                    </tr>
                    <tr>
                        <td>Sifat</td>
                        <td class="td-colon">:</td>
                        <td>Biasa</td>
                    </tr>
                    <tr>
                        <td>Lampiran</td>
                        <td class="td-colon">:</td>
                        <td>1 (satu) berkas</td>
                    </tr>
                    <tr>
                        <td style="vertical-align:top;">Hal</td>
                        <td class="td-colon" style="vertical-align:top;">:</td>
                        <td>Rekomendasi Komunikasi Publik Hasil Pemantauan Isu dan Aduan Masyarakat Kabupaten Karawang</td>
                    </tr>
                </table>
            </td>
            <td class="meta-right">
                Karawang, {{ ($recomendation->letter_date ?? $recomendation->created_at)->translatedFormat('d F Y') }}
            </td>
        </tr>
    </table>

    <!-- Yang Terhormat -->
    <div class="yth-section">
        <table class="yth-table">
            @foreach($recomendation->dears as $i => $dear)
            <tr>
                @if($i === 0)
                    <td class="yth-label" rowspan="{{ $recomendation->dears->count() + 2 }}">Yth.</td>
                @endif
                <td class="yth-no">{{ $i + 1 }}.</td>
                <td class="yth-name">{{ $dear->name }}</td>
            </tr>
            @endforeach
            <tr><td colspan="2" class="yth-di">di -</td></tr>
            <tr><td colspan="2" class="yth-kota">K A R A W A N G</td></tr>
        </table>
    </div>

    <!-- Body: pembuka + A. Pendahuluan -->
    <div class="surat-body">
        <p>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; Dengan hormat, berikut ini kami sampaikan Rekomendasi Komunikasi Atas Hasil Pemantauan Isu Publik dan Aduan Masyarakat, periode {{ ($recomendation->letter_date ?? $recomendation->created_at)->translatedFormat('l, d F Y') }} per pukul 12.00 WIB.</p>

        <div class="section-title">
            <table class="section-title-table"><tr>
                <td class="st-point">A.</td><td>PENDAHULUAN</td>
            </tr></table>
        </div>
        <div class="section-body">
            <p>Berdasarkan Peraturan Menteri Komunikasi dan Informatika Republik Indonesia
                Nomor 4 Tahun 2024 tentang Penyelenggaraan Urusan Pemerintahan Konkuren
                Bidang Komunikasi dan Informatika, Pasal 8 menjelaskan bahwa Sub Kegiatan
                Monitoring Informasi Kebijakan, Opini, dan Aspirasi Publik, salah satu aktivitasnya
                adalah melakukan pemantauan isu publik serta pemantauan aduan masyarakat.
            </p>
            <p>Pemantauan isu publik dilakukan dengan cara:</p>
            <ol class="surat-list">
                <li>Mengumpulkan informasi dari media massa dan media sosial</li>
                <li>Menganalisis informasi kebijakan</li>
                <li>Menyusun rekomendasi komunikasi atas hasil analisis, termasuk isu terindikasi krisis.</li>
            </ol>
            <p>Pemantauan aduan masyarakat dilakukan dengan cara:</p>
            <ol class="surat-list">
                <li>Mengumpulkan data aduan masyarakat</li>
                <li>Menganalisis data aduan masyarakat</li>
                <li>Menyusun rekomendasi komunikasi</li>
            </ol>
        </div>
    </div>

{{-- ═══════════════════════════════════════════════════════
     HALAMAN LANDSCAPE : tabel isu (Point B)
     ═══════════════════════════════════════════════════════ --}}
<pagebreak orientation="landscape" margin-top="25" margin-right="15" margin-bottom="15" margin-left="15" />

    <div class="surat-body">
        <div class="section-title">
            <table class="section-title-table"><tr>
                <td class="st-point">B.</td>
                <td>HASIL PEMANTAUAN ISU PUBLIK DAN REKOMENDASI KOMUNIKASI</td>
            </tr></table>
        </div>
        <div class="section-body">
            <p>Isu yang berkembang di Kabupaten Karawang saat ini didominasi oleh
                {{ $recomendation->domination }}
                dengan rekapitulasi sebagai berikut:
            </p>

            <table class="tbl-isu">
                <thead>
                    <tr>
                        <th class="th-no">No.</th>
                        <th class="th-kategori">Kategori Isu</th>
                        <th class="th-tanggal">Tanggal</th>
                        <th class="th-berita">Judul Berita &amp; Sumber</th>
                        <th class="th-aduan">Jml. Aduan</th>
                        <th class="th-sumber">Sumber Platform</th>
                        <th class="th-instansi">Instansi Terkait</th>
                        <th class="th-rekkom">Rekomendasi Komunikasi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($recomendation->issues as $i => $issue)
                        @php
                            $tittles   = $issue->r_tittles->filter(fn($t) => $t->tanggal || $t->long_tittle || $t->source || $t->r_source)->values();
                            $rowCount  = $tittles->count() ?: 1;
                            $instansiHtml = $issue->r_instations->map(fn($ins, $idx) =>
                                ($idx + 1) . '. ' . $ins->name
                            )->implode('<br>');
                            $rekkomHtml = $issue->comunications->map(fn($c, $idx) =>
                                ($idx + 1) . '. ' . $c->content
                            )->implode('<br>');
                        @endphp
                        @if($tittles->count() > 0)
                            @foreach($tittles as $tIdx => $tittle)
                            <tr>
                                @if($tIdx === 0)
                                <td style="text-align:center; vertical-align:middle;" rowspan="{{ $rowCount }}">{{ $i + 1 }}</td>
                                <td style="text-align:center; vertical-align:middle;" rowspan="{{ $rowCount }}">{{ $issue->category }}</td>
                                @endif
                                <td style="text-align:center; vertical-align:middle;">
                                    @if($tittle->tanggal){{ $tittle->tanggal->format('d/m/Y') }}@else -@endif
                                </td>
                                <td class="col-berita">
                                    @if($tittle->long_tittle)
                                        <div class="berita-judul">{{ $tittle->long_tittle }}</div>
                                    @endif
                                    @if($tittle->source)
                                        @if($tittle->long_tittle)<br>@endif
                                        <div class="berita-sumber-label">Sumber:</div>
                                        <a href="{{ $tittle->source }}" class="berita-source">{{ $tittle->source }}</a>
                                    @endif
                                    @if(!$tittle->long_tittle && !$tittle->source)-@endif
                                </td>
                                @if($tIdx === 0)
                                <td style="text-align:center; vertical-align:middle;" rowspan="{{ $rowCount }}">{{ number_format($issue->number_of_complaints) }}</td>
                                @endif
                                <td style="text-align:center; vertical-align:middle;">{{ $tittle->r_source ? $tittle->r_source->display_label : '-' }}</td>
                                @if($tIdx === 0)
                                <td class="col-instansi" rowspan="{{ $rowCount }}">{!! $instansiHtml !!}</td>
                                <td class="col-rekkom" rowspan="{{ $rowCount }}">{!! $rekkomHtml !!}</td>
                                @endif
                            </tr>
                            @endforeach
                        @else
                        <tr>
                            <td style="text-align:center; vertical-align:middle;">{{ $i + 1 }}</td>
                            <td>{{ $issue->category }}</td>
                            <td style="text-align:center; vertical-align:middle;">-</td>
                            <td class="col-berita">-</td>
                            <td style="text-align:center; vertical-align:middle;">{{ number_format($issue->number_of_complaints) }}</td>
                            <td style="text-align:center; vertical-align:middle;">-</td>
                            <td class="col-instansi">{!! $instansiHtml !!}</td>
                            <td class="col-rekkom">{!! $rekkomHtml !!}</td>
                        </tr>
                        @endif
                    @endforeach
                </tbody>
            </table>
            <p><em>Data terlampir.</em></p>
        </div>
    </div>

{{-- ═══════════════════════════════════════════════════════
     KEMBALI PORTRAIT : kesimpulan + ttd + tembusan (Point C)
     ═══════════════════════════════════════════════════════ --}}
<pagebreak orientation="portrait" margin-top="20" margin-right="15" margin-bottom="21" margin-left="17.5" />

    <div class="surat-body">
        <div class="section-title">
            <table class="section-title-table"><tr>
                <td class="st-point">C.</td><td>KESIMPULAN DAN PENUTUP</td>
            </tr></table>
        </div>
        <div class="section-body">
            <p>Kesimpulan atas hasil pemantauan isu yang memerlukan perhatian segera adalah:</p>
            <p style="white-space:pre-line;">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; {{ $recomendation->conclusion }}</p>
            <p>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; Demikian laporan hasil pemantauan isu publik dan aduan masyarakat di wilayah Kabupaten Karawang ini disampaikan, sebagai bahan pertimbangan dalam penyusunan strategi komunikasi publik bagi SKPD terkait melalui kanal media sosial. Atas perhatiannya, kami ucapkan terima kasih.</p>
        </div>

        <!-- TTE -->
        <div class="ttd-wrap">
            <table class="ttd-inner">
                <tr>
                    <td class="ttd-label-cell">
                        KEPALA DINAS KOMUNIKASI DAN INFORMATIKA<br>KABUPATEN KARAWANG
                    </td>
                </tr>
                <tr>
                    <td>
                        <table class="tte-box-table">
                            <tr>
                                <td class="tte-logo-cell">
                                    <img src="{{ public_path('assets/logo-karawangkab.png') }}"
                                         alt="Logo Karawang"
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

@endif



@if($bundle->socmed && !empty($medsosRows))
<!-- LAMPIRAN SOSMED -->
<div class="{{ $bundle->recomendation ? 'page-break' : '' }}">
    <div class="lamp-title">TABEL ASPIRASI MASYARAKAT DAN TRENDING TOPIK PADA MEDIA SOSIAL</div>
    <div class="lamp-subtitle">{{ mb_strtoupper($bundle->socmed->created_at->translatedFormat('l, d F Y')) }}</div>
    <table class="tbl-medsos">
        <tbody>
            <tr>
                <th style="width:20pt;">No.</th>
                <th style="width:15%;">Akun Medsos</th>
                <th style="width:80pt;">Gambar</th>
                <th>Isi Berita</th>
                <th style="width:20%;">Instansi</th>
            </tr>
            @foreach($medsosRows as $i => $row)
            <tr>
                <td class="col-no">{{ $i + 1 }}</td>
                <td class="col-account">{{ $row['socmed_account'] }}</td>
                <td class="col-img">
                    @if(!empty($row['image_paths']))
                        @foreach($row['image_paths'] as $imgPath)
                        <img src="{{ $imgPath }}" alt="Gambar" style="max-width:72pt;width:100%;height:auto;display:block;margin:0 auto 3pt;">
                        @endforeach
                    @else -
                    @endif
                </td>
                <td class="col-news">{{ $row['news'] }}</td>
                <td class="col-inst">
                    @foreach($row['instations'] as $ii => $inst)
                        <div>{{ $ii + 1 }}. {{ $inst }}</div>
                    @endforeach
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endif

@if($bundle->newspaper && !empty($koranRows))
<!-- LAMPIRAN KORAN -->
<div class="{{ ($bundle->recomendation || $bundle->socmed) ? 'page-break' : '' }}">
    <div class="lamp-title">TABEL PEMBERITAAN REKOMENDASI KOMUNIKASI</div>
    <div class="lamp-title">PADA MEDIA CETAK LOKAL KARAWANG</div>
    <div class="lamp-subtitle">{{ mb_strtoupper($bundle->newspaper->created_at->translatedFormat('l, d F Y')) }}</div>
    <table class="tbl-koran">
        <tbody>
            <tr>
                <th style="width:20pt;">No.</th>
                <th style="width:18%;">Nama Media</th>
                <th style="width:80pt;">Gambar</th>
                <th>Inti Berita</th>
            </tr>
            @foreach($koranRows as $i => $row)
            <tr>
                <td class="col-no">{{ $i + 1 }}</td>
                <td class="col-media">{{ $row['media_name'] }}</td>
                <td class="col-img">
                    @if(!empty($row['image_paths']))
                        @foreach($row['image_paths'] as $imgPath)
                        <img src="{{ $imgPath }}" alt="Gambar" style="max-width:72pt;width:100%;height:auto;display:block;margin:0 auto 3pt;">
                        @endforeach
                    @else -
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
