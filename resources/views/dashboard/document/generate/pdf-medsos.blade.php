<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <title>Lampiran Media Sosial</title>
    <style>
        {!! file_get_contents(resource_path('css/dashboard/document/generate/pdf-medsos.css')) !!}
    </style>
</head>

<body>
    <!-- Judul -->
    <div class="tbl-title">TABEL ASPIRASI MASYARAKAT DAN TRENDING TOPIK</div>
    <div class="tbl-title">PADA MEDIA SOSIAL</div>
    <div class="tbl-subtitle">
        {{ mb_strtoupper($socmed->created_at->translatedFormat('l, d F Y')) }}
    </div>
    <!-- Tabel -->
    <table class="tbl-medsos">
        <tbody>
            <tr>
                <th style="width:20pt;">No.</th>
                <th style="width:15%;">Akun Medsos</th>
                <th style="width:80pt;">Gambar</th>
                <th>Isi Berita</th>
                <th style="width:20%;">Instansi</th>
            </tr>
            @foreach ($rows as $i => $row)
                <tr>
                    <td class="col-no">{{ $i + 1 }}</td>
                    <td class="col-account">{{ $row['socmed_account'] }}</td>
                    <td class="col-img">
                        @if (!empty($row['image_paths']))
                            @foreach ($row['image_paths'] as $imgPath)
                                <img src="{{ $imgPath }}" alt="Gambar"
                                    style="max-width:72pt; width:100%; height:auto; display:block; margin:0 auto 3pt;">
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
</body>

</html>
