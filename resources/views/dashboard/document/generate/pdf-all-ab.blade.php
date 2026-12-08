<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <title>Surat Siap Jadi</title>
    <style>
        {!! file_get_contents(resource_path('css/dashboard/document/generate/pdf-all.css')) !!}
    </style>
</head>

<body>
    @if ($bundle->recomendation)
        @php $recomendation = $bundle->recomendation; @endphp


        <!-- Kop Surat -->
        <table class="kop-table">
            <tr>
                <td class="kop-logo-cell">
                    <img src="{{ public_path('assets/logo-karawangkab.png') }}" alt="Logo Karawang" class="kop-logo">
                </td>
                <td class="kop-text-cell">
                    <div class="k-pemerintah">PEMERINTAH KABUPATEN KARAWANG</div>
                    <div class="k-dinas">DINAS KOMUNIKASI DAN INFORMATIKA</div>
                    <div class="k-alamat1">Jl. Jenderal Ahmad Yani Nomor 1 Karawang, Kode Pos 41312</div>
                    <div class="k-alamat2">Laman: https://diskominfo.karawangkab.go.id &nbsp;&nbsp; Pos-El:
                        diskominfo@karawangkab.go.id</div>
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
                            <td>Rekomendasi Komunikasi Publik Hasil Pemantauan Isu dan Aduan Masyarakat Kabupaten
                                Karawang</td>
                        </tr>
                    </table>
                </td>
                <td class="meta-right">
                    Karawang,
                    {{ ($recomendation->letter_date ?? $recomendation->created_at)->translatedFormat('d F Y') }}
                </td>
            </tr>
        </table>

        <!-- Yang Terhormat -->
        <div class="yth-section">
            <table class="yth-table">
                @foreach ($recomendation->dears as $i => $dear)
                    <tr>
                        @if ($i === 0)
                            <td class="yth-label" rowspan="{{ $recomendation->dears->count() + 2 }}">Yth.</td>
                        @endif
                        <td class="yth-no">{{ $i + 1 }}.</td>
                        <td class="yth-name">{{ $dear->name }}</td>
                    </tr>
                @endforeach
                <tr>
                    <td colspan="2" class="yth-di">di -</td>
                </tr>
                <tr>
                    <td colspan="2" class="yth-kota">K A R A W A N G</td>
                </tr>
            </table>
        </div>

        <!-- Body: pembuka + A. Pendahuluan -->
        <div class="surat-body">
            <p>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; Dengan hormat, berikut ini kami sampaikan Rekomendasi
                Komunikasi Atas Hasil Pemantauan Isu Publik dan Aduan Masyarakat, periode
                {{ ($recomendation->letter_date ?? $recomendation->created_at)->translatedFormat('l, d F Y') }} per
                pukul 12.00 WIB.</p>

            <div class="section-title">
                <table class="section-title-table">
                    <tr>
                        <td class="st-point">A.</td>
                        <td>PENDAHULUAN</td>
                    </tr>
                </table>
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

        <pagebreak orientation="landscape" margin-top="17" margin-right="19" margin-bottom="15" margin-left="23" />

        <div class="surat-body">
            @include('dashboard.document.generate.partials.bagian-b-tabel')
        </div>

    @endif
</body>

</html>
