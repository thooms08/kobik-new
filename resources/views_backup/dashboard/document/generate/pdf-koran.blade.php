<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
<title>Lampiran Koran</title>
<style>{!! file_get_contents(resource_path('css/dashboard/document/generate/pdf-koran.css')) !!}</style>
</head>
<body>
    <!-- Judul -->
    <div class="tbl-title">TABEL PEMBERITAAN REKOMENDASI KOMUNIKASI</div>
    <div class="tbl-title">PADA MEDIA CETAK LOKAL KARAWANG</div>
    <div class="tbl-subtitle">
        {{ mb_strtoupper($newspaper->created_at->translatedFormat('l, d F Y')) }}
    </div>
    <!-- Tabel -->
    <table class="tbl-koran">
        <tbody>
            {{-- Header — tidak pakai thead agar tidak repeat di halaman baru --}}
            <tr>
                <th style="width:20pt;">No.</th>
                <th style="width:18%;">Nama Media</th>
                <th style="width:80pt;">Gambar</th>
                <th>Inti Berita</th>
            </tr>
            @foreach($rows as $i => $row)
            <tr>
                <td class="col-no">{{ $i + 1 }}</td>
                <td class="col-media">{{ $row['media_name'] }}</td>
                <td class="col-img">
                    @if(!empty($row['image_paths']))
                        @foreach($row['image_paths'] as $imgPath)
                        <img src="{{ $imgPath }}"
                             alt="Gambar"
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
</body>
</html>
