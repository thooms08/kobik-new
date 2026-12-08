@php
   
    $dominationText = preg_replace('/^\s*oleh\s+/iu', '', trim($recomendation->domination ?? ''));
    if (!function_exists('insertSoftBreaks')) {
        function insertSoftBreaks(string $text, int $maxLength = 22): string {
            if (empty($text)) return $text;
            $tokens = preg_split('/(\s+)/u', $text, -1, PREG_SPLIT_DELIM_CAPTURE);
            $result = [];
            foreach ($tokens as $token) {
                if (mb_strlen($token) > $maxLength && !preg_match('/\s/u', $token)) {
                    $chunks = mb_str_split($token, $maxLength);
                    $result[] = implode("\u{200B}", $chunks);
                } else {
                    $result[] = $token;
                }
            }
            return implode('', $result);
        }
    }
    if (!function_exists('bEstimateLines')) {
        function bEstimateLines(?string $text, int $perLine): int {
            $total = 0;
            foreach (preg_split('/\R/u', trim($text ?? '')) as $line) {
                $total += max(1, (int) ceil(mb_strlen($line) / $perLine));
            }
            return $total;
        }
    }
    if (!function_exists('bChunkText')) {
        // Potong HANYA di akhir baris asli atau akhir kalimat, tidak di tengah kalimat
        function bChunkText(?string $text, int $max = 180): array {
            $chunks = [];
            foreach (preg_split('/\R/u', trim($text ?? '')) as $line) {
                $buf = '';
                foreach (preg_split('/(?<=[.!?;])\s+/u', trim($line)) as $sentence) {
                    if ($buf !== '' && mb_strlen($buf.' '.$sentence) > $max) {
                        $chunks[] = $buf;
                        $buf = $sentence;
                    } else {
                        $buf = $buf === '' ? $sentence : $buf.' '.$sentence;
                    }
                }
                $chunks[] = $buf; // baris kosong tetap dipertahankan
            }
            return $chunks;
        }
    }
@endphp

<div class="b-section-title">
    <table class="section-title-table">
        <tr>
            <td class="st-point">B.</td>
            <td>HASIL PEMANTAUAN ISU PUBLIK DAN REKOMENDASI KOMUNIKASI</td>
        </tr>
    </table>
</div>
<div class="b-section-body">
    <p>Isu yang berkembang di Kabupaten Karawang saat ini didominasi oleh
        {{ $dominationText }}
        sebagai berikut:</p>

    <table class="tbl-isu-b" style="width:242mm">
        <colgroup>
            <col style="width:4.1%">   
            <col style="width:12.5%"> 
            <col style="width:19.7%"> 
            <col style="width:7.6%">
            <col style="width:9.5%">
            <col style="width:12.4%">
            <col style="width:34.2%">
        </colgroup>
        <thead>
            <tr><td colspan="7" class="b-edge-top"></td></tr>
        </thead>
        <tfoot>
            <tr><td colspan="7" class="b-edge-bottom"></td></tr>
        </tfoot>
        <tbody>
            <tr class="b-row-header">
                <th class="b-th b-th-no"       style="width:4.1%;max-width:4.1%"  >No.</th>
                <th class="b-th b-th-kategori"  style="width:12.5%;max-width:12.5%">Kategori Isu</th>
                <th class="b-th b-th-berita"    style="width:19.7%;max-width:19.7%">Judul Berita</th>
                <th class="b-th b-th-aduan"     style="width:7.6%;max-width:7.6%"  >Jumlah<br>Aduan</th>
                <th class="b-th b-th-sumber"    style="width:9.5%;max-width:9.5%"  >Sumber</th>
                <th class="b-th b-th-instansi"  style="width:12.4%;max-width:12.4%">Instansi<br>Terkait</th>
                <th class="b-th b-th-rekkom"    style="width:34.2%;max-width:34.2%">Rekomendasi Komunikasi</th>
            </tr>
            <tr style="height:0;font-size:0;line-height:0;border:none">
                <td style="width:4.1%;max-width:4.1%;border:none;padding:0"></td>
                <td style="width:12.5%;max-width:12.5%;border:none;padding:0"></td>
                <td style="width:19.7%;max-width:19.7%;border:none;padding:0"></td>
                <td style="width:7.6%;max-width:7.6%;border:none;padding:0"></td>
                <td style="width:9.5%;max-width:9.5%;border:none;padding:0"></td>
                <td style="width:12.4%;max-width:12.4%;border:none;padding:0"></td>
                <td style="width:34.2%;max-width:34.2%;border:none;padding:0"></td>
            </tr>
            @foreach ($recomendation->issues as $isuIdx => $issue)
                @php
                    $tittles = $issue->r_tittles
                        ->filter(fn($t) => ($t->long_tittle ?? '') !== '' || ($t->source ?? '') !== '' || $t->r_source)
                        ->values();
                    $instansiRows = $issue->r_instations->values();
                    $rekkomRows   = $issue->comunications->values();

                    // Estimasi tinggi record untuk menentukan mode
                    $rekLines  = $rekkomRows->sum(fn($k) => bEstimateLines($k->content, 45));
                    $instLines = $instansiRows->sum(fn($i) => bEstimateLines($i->name, 13));
                    $judLines  = $tittles->sum(fn($t) => bEstimateLines($t->long_tittle, 22)
                                     + ($t->source ? bEstimateLines($t->source, 32) + 1 : 0));
                    $isLong = max($rekLines, $instLines, $judLines) > 20;
                @endphp

                @if (!$isLong)
                    {{-- ===== RECORD PENDEK: rowspan, satu baris per judul ===== --}}
                    @php $numRows = max($tittles->count(), 1); @endphp

                    @for ($rowIdx = 0; $rowIdx < $numRows; $rowIdx++)
                        @php
                            $tittle   = $tittles->get($rowIdx);
                            $judul    = $tittle->long_tittle ?? '';
                            $url      = trim($tittle->source ?? '');
                            $platform = $tittle?->r_source?->display_label ?? '-';
                        @endphp

                        <tr class="b-row-data">
                            @if ($rowIdx === 0)
                                <td class="b-td b-td-no" rowspan="{{ $numRows }}">{{ $isuIdx + 1 }}</td>
                                <td class="b-td b-td-kategori" rowspan="{{ $numRows }}">{{ insertSoftBreaks($issue->category ?? '', 8) }}</td>
                            @endif

                            <td class="b-td b-td-berita">
                                @if ($judul !== '')
                                    <span class="b-judul-text">{{ insertSoftBreaks($judul, 12) }}</span>
                                @endif
                                @if ($url !== '')
                                    @if ($judul !== '')
                                        <div class="b-sumber-spacer"></div>
                                    @endif
                                    <span class="b-sumber-label">Sumber:</span>
                                    <a href="{{ $url }}" class="b-sumber-link">{{ insertSoftBreaks($url, 8) }}</a>
                                @endif
                                @if ($judul === '' && $url === '')
                                    -
                                @endif
                            </td>

                            @if ($rowIdx === 0)
                                <td class="b-td b-td-aduan" rowspan="{{ $numRows }}">{{ number_format($issue->number_of_complaints ?? 0) }}</td>
                            @endif

                            <td class="b-td b-td-sumber">{{ $platform }}</td>

                            @if ($rowIdx === 0)
                                <td class="b-td b-td-instansi" rowspan="{{ $numRows }}">
                                    @if ($instansiRows->isNotEmpty())
                                        <ol class="b-inst-list">
                                            @foreach ($instansiRows as $ins)
                                                <li>{{ insertSoftBreaks($ins->name ?? '', 8) }}</li>
                                            @endforeach
                                        </ol>
                                    @else
                                        -
                                    @endif
                                </td>

                                <td class="b-td b-td-rekkom" rowspan="{{ $numRows }}">
                                    @if ($rekkomRows->count() > 1)
                                        <ol class="b-rekkom-list">
                                            @foreach ($rekkomRows as $kom)
                                                <li>{!! nl2br(e(insertSoftBreaks($kom->content ?? '', 22))) !!}</li>
                                            @endforeach
                                        </ol>
                                    @elseif ($rekkomRows->count() === 1)
                                        {!! nl2br(e(insertSoftBreaks($rekkomRows->first()->content ?? '', 22))) !!}
                                    @else
                                        -
                                    @endif
                                </td>
                            @endif
                        </tr>
                    @endfor

                @else
                    {{-- ===== RECORD PANJANG: tanpa rowspan, dipecah per potongan rekomendasi ===== --}}
                    @php
                        $parts = [];
                        foreach ($rekkomRows as $n => $kom) {
                            foreach (bChunkText($kom->content) as $c => $text) {
                                $parts[] = ['no' => $n + 1, 'first' => $c === 0, 'text' => $text];
                            }
                        }
                        $numRows = max(count($parts), $tittles->count(), 1);
                    @endphp

                    @for ($r = 0; $r < $numRows; $r++)
                        @php
                            $tittle   = $tittles->get($r);
                            $judul    = $tittle ? ($tittle->long_tittle ?? '') : '';
                            $url      = $tittle ? trim($tittle->source ?? '') : '';
                            $platform = ($tittle && $tittle->r_source) ? $tittle->r_source->display_label : ($tittle ? '-' : '');
                            $part     = $parts[$r] ?? null;

                            // Class border: baris pertama selalu b-top; baris dengan judul berita ada b-top di kolom berita/sumber
                            $topAll  = $r === 0 ? ' b-top' : '';
                            $topJud  = ($r > 0 && $tittle) ? ' b-top' : $topAll;
                        @endphp

                        <tr class="b-row-data b-split">
                            <td class="b-td b-td-no{{ $topAll }}">{{ $r === 0 ? $isuIdx + 1 : '' }}</td>
                            <td class="b-td b-td-kategori{{ $topAll }}">{{ $r === 0 ? insertSoftBreaks($issue->category ?? '', 8) : '' }}</td>

                            <td class="b-td b-td-berita{{ $topJud }}">
                                @if ($judul !== '')
                                    <span class="b-judul-text">{{ insertSoftBreaks($judul, 12) }}</span>
                                @endif
                                @if ($url !== '')
                                    @if ($judul !== '')
                                        <div class="b-sumber-spacer"></div>
                                    @endif
                                    <span class="b-sumber-label">Sumber:</span>
                                    <a href="{{ $url }}" class="b-sumber-link">{{ insertSoftBreaks($url, 8) }}</a>
                                @endif
                                @if ($r === 0 && $judul === '' && $url === '')
                                    -
                                @endif
                            </td>

                            <td class="b-td b-td-aduan{{ $topAll }}">{{ $r === 0 ? number_format($issue->number_of_complaints ?? 0) : '' }}</td>

                            <td class="b-td b-td-sumber{{ $topJud }}">{{ $platform }}</td>

                            <td class="b-td b-td-instansi{{ $topAll }}">
                                @if ($r === 0)
                                    @if ($instansiRows->isNotEmpty())
                                        <ol class="b-inst-list">
                                            @foreach ($instansiRows as $ins)
                                                <li>{{ insertSoftBreaks($ins->name ?? '', 8) }}</li>
                                            @endforeach
                                        </ol>
                                    @else
                                        -
                                    @endif
                                @endif
                            </td>

                            <td class="b-td b-td-rekkom{{ $topAll }}">
                                @if ($part)
                                    @if ($rekkomRows->count() > 1)
                                        <ol class="b-rekkom-list" start="{{ $part['no'] }}">
                                            @if ($part['first'])
                                                <li>{!! nl2br(e(insertSoftBreaks($part['text'], 22))) !!}</li>
                                            @else
                                                <li style="list-style-type:none">{!! nl2br(e(insertSoftBreaks($part['text'], 22))) !!}</li>
                                            @endif
                                        </ol>
                                    @else
                                        {!! nl2br(e(insertSoftBreaks($part['text'], 22))) !!}
                                    @endif
                                @elseif ($r === 0)
                                    -
                                @endif
                            </td>
                        </tr>
                    @endfor
                @endif
            @endforeach
        </tbody>
    </table>

    <p class="b-data-terlampir"><em>Data terlampir.</em></p>
</div>
