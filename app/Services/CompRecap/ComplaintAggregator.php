<?php

namespace App\Services\CompRecap;

use RuntimeException;

/**
 * Membaca data mentah pengaduan (Tangkar / SP4N LAPOR!) secara streaming dan
 * mengagregasi per instansi: total, status, dan jumlah per kategori.
 */
class ComplaintAggregator
{
    private const SPEC = [
        'tangkar' => [
            'unit'     => 'unit organisasi',
            'kategori' => 'kategori',
            'status'   => 'status',
            'tanggal'  => 'tanggal pengaduan',
        ],
        'lapor' => [
            'unit'     => 'instansi terdisposisi',
            'kategori' => 'kategori laporan',
            'status'   => 'status detail',
            'tanggal'  => 'tanggal laporan masuk',
        ],
    ];

    private const MONTH_MAP = [
        'jan' => 1, 'januari' => 1, 'feb' => 2, 'februari' => 2, 'mar' => 3, 'maret' => 3, 'apr' => 4, 'april' => 4,
        'may' => 5, 'mei' => 5, 'jun' => 6, 'juni' => 6, 'jul' => 7, 'juli' => 7, 'aug' => 8, 'agu' => 8,
        'agt' => 8, 'agustus' => 8, 'sep' => 9, 'sept' => 9, 'september' => 9, 'oct' => 10, 'okt' => 10,
        'oktober' => 10, 'nov' => 11, 'november' => 11, 'dec' => 12, 'des' => 12, 'desember' => 12,
    ];

    /**
     * @param string      $kind       'tangkar' | 'lapor'
     * @param string|null $filterFrom Y-m-d (opsional) — hanya hitung baris pada rentang ini
     * @param string|null $filterTo   Y-m-d
     */
    public function aggregate(string $path, string $kind, ?string $filterFrom = null, ?string $filterTo = null): array
    {
        $spec   = self::SPEC[$kind];
        $reader = new XlsxStreamReader($path);

        [$sheet, $headerRow, $cols] = $this->locateSheet($reader, $spec);
        if ($sheet === null) {
            throw new RuntimeException(sprintf(
                'Sheet data %s tidak ditemukan. Pastikan ada sheet dengan kolom: %s, %s, %s.',
                $kind === 'tangkar' ? 'Tangkar' : 'LAPOR!',
                ucwords($spec['unit']), ucwords($spec['kategori']), ucwords($spec['status'])
            ));
        }

        $inst     = [];
        $excluded = [];
        $months   = [];
        $rowCount = 0;
        $dateMin  = null;
        $dateMax  = null;
        $outside  = 0;

        foreach ($reader->rows($sheet) as $rowNum => $cells) {
            if ($rowNum <= $headerRow) {
                continue;
            }
            $unit = trim((string) ($cells[$cols['unit']] ?? ''));
            if ($unit !== '') {
                $unit = TextHelper::renameInstansi($unit, $kind === 'lapor'); // nama lama -> nama baru
            }
            $kat  = trim((string) ($cells[$cols['kategori']] ?? ''));
            $st   = (string) ($cells[$cols['status']] ?? '');
            if ($unit === '' && $kat === '' && trim($st) === '') {
                continue; // baris kosong
            }
            $rowCount++;

            $date = isset($cols['tanggal'], $cells[$cols['tanggal']])
                ? $this->parseDate($cells[$cols['tanggal']]) : null;
            if ($date !== null) {
                $months[substr($date, 0, 7)] = ($months[substr($date, 0, 7)] ?? 0) + 1;
                $dateMin = $dateMin === null || $date < $dateMin ? $date : $dateMin;
                $dateMax = $dateMax === null || $date > $dateMax ? $date : $dateMax;
                if (($filterFrom !== null && $date < $filterFrom) || ($filterTo !== null && $date > $filterTo)) {
                    $outside++;
                    continue;
                }
            }

            if ($unit === '') {
                $excluded['tanpa instansi'] = ($excluded['tanpa instansi'] ?? 0) + 1;
                continue;
            }
            // Semua status ikut dihitung per kategori (sama seperti pivot Sheet1); status Tunda/Arsip
            // hanya tidak masuk hitungan Selesai/Proses/Menunggu.
            $cls = $kind === 'lapor' ? $this->classifyLapor($st) : $this->classifyTangkar($st);

            $key = TextHelper::normKey($unit);
            if (!isset($inst[$key])) {
                $inst[$key] = ['names' => [], 'total' => 0, 'menunggu' => 0, 'proses' => 0, 'selesai' => 0, 'cats' => []];
            }
            $e = &$inst[$key];
            $e['names'][$unit] = ($e['names'][$unit] ?? 0) + 1;
            $e['total']++;
            if (in_array($cls, ['menunggu', 'proses', 'selesai'], true)) {
                $e[$cls]++;
            }
            $label = $kat !== '' ? $kat : '(Tanpa Kategori)';
            $ck    = mb_strtolower($label, 'UTF-8');
            if (!isset($e['cats'][$ck])) {
                $e['cats'][$ck] = ['labels' => [], 'count' => 0];
            }
            $e['cats'][$ck]['labels'][$label] = ($e['cats'][$ck]['labels'][$label] ?? 0) + 1;
            $e['cats'][$ck]['count']++;
            unset($e);
        }

        $list = [];
        foreach ($inst as $key => $e) {
            $cats = [];
            foreach ($e['cats'] as $c) {
                $cats[] = [self::mostFrequent($c['labels']), $c['count']];
            }
            usort($cats, fn($a, $b) => $b[1] <=> $a[1]
                ?: strcmp(mb_strtolower($a[0], 'UTF-8'), mb_strtolower($b[0], 'UTF-8')));
            $list[] = [
                'key'      => $key,
                'name'     => self::mostFrequent($e['names']),
                'total'    => $e['total'],
                'menunggu' => $e['menunggu'],
                'proses'   => $e['proses'],
                'selesai'  => $e['selesai'],
                'cats'     => $cats,
            ];
        }
        self::sortInstansi($list);
        ksort($months);

        // kategori bertanda merah di sheet pertama (pivot) -> jangan tampil di BAB III
        $red   = [];
        $names = $reader->sheetNames();
        if (count($names) > 1 && $names[0] !== $sheet) {
            $red = $this->readRedCategories($reader, $names[0], array_keys($inst), $kind === 'lapor');
        }

        return [
            'sheet'    => $sheet,
            'rows'     => $rowCount,
            'outside'  => $outside,
            'instansi' => $list,
            'excluded' => $excluded,
            'months'   => $months,
            'dateMin'  => $dateMin,
            'dateMax'  => $dateMax,
            'red'      => $red,
        ];
    }

    /**
     * Kategori yang diberi warna merah pada sheet pertama (tabel pivot) per instansi.
     * @param string[] $knownKeys kunci instansi (normKey) hasil agregasi data mentah
     * @return array<string,array<string,bool>> kunciInstansi => [kategoriHurufKecil => true]
     */
    private function readRedCategories(XlsxStreamReader $reader, string $sheet, array $knownKeys, bool $keepNew): array
    {
        $known = array_flip(array_map('strval', $knownKeys));
        $cur   = null;
        $out   = [];
        foreach ($reader->rowsStyled($sheet) as $rowNum => [$cells, $red]) {
            $label = trim((string) ($cells[0] ?? ''));
            if ($label === '' || in_array(mb_strtolower($label, 'UTF-8'), ['row labels', 'grand total'], true)) {
                continue;
            }
            $k = TextHelper::normKey(TextHelper::renameInstansi($label, $keepNew));
            if (isset($known[$k])) {
                $cur = $k;
                continue;
            }
            if ($cur !== null && (!empty($red[0]) || !empty($red[1]))) {
                $out[$cur][mb_strtolower($label, 'UTF-8')] = true;
            }
        }
        return $out;
    }

    /** Buang kategori bertanda merah dari daftar kategori (hanya untuk uraian & tabel BAB III). */
    public static function applyExclusions(array $list, array $red): array
    {
        foreach ($list as $i => $e) {
            $ex   = $red[$e['key']] ?? [];
            $keep = [];
            $drop = [];
            foreach ($e['cats'] as $c) {
                if (isset($ex[mb_strtolower($c[0], 'UTF-8')])) {
                    $drop[] = $c;
                } else {
                    $keep[] = $c;
                }
            }
            $list[$i]['cats']    = $keep;
            $list[$i]['catsRed'] = $drop;
        }
        return $list;
    }

    /**
     * Rekapitulasi Tangkar: baris judul (berisi rentang tanggal), header (No | OPD | Total | Menunggu |
     * Proses | Selesai | Persentase %), lalu satu baris per OPD. Urutan baris = urutan laporan.
     * @return array{rows:array,from:?string,to:?string}
     */
    public function readRekapTangkar(string $path): array
    {
        $reader = new XlsxStreamReader($path);
        foreach ($reader->sheetNames() as $sheet) {
            $col  = null;
            $out  = [];
            $from = null;
            $to   = null;
            foreach ($reader->rows($sheet) as $cells) {
                if ($col === null) {
                    $map = [];
                    foreach ($cells as $i => $v) {
                        if (is_string($v)) {
                            $map[self::normHeader($v)] = $i;
                            if (preg_match('#(\d{4})[/-](\d{2})[/-](\d{2})\s*(?:-|s\.?d\.?|sampai)\s*(\d{4})[/-](\d{2})[/-](\d{2})#iu', $v, $m)) {
                                $from = "$m[1]-$m[2]-$m[3]";
                                $to   = "$m[4]-$m[5]-$m[6]";
                            }
                        }
                    }
                    $nameKey = null;
                    foreach (['opd', 'unit organisasi', 'unit kerja', 'nama opd'] as $cand) {
                        if (isset($map[$cand])) {
                            $nameKey = $cand;
                            break;
                        }
                    }
                    if ($nameKey !== null && isset($map['total'], $map['proses'], $map['selesai'])) {
                        $col = [
                            'unit'    => $map[$nameKey],
                            'total'   => $map['total'],
                            'belum'   => $map['menunggu'] ?? ($map['belum'] ?? null),
                            'proses'  => $map['proses'],
                            'selesai' => $map['selesai'],
                        ];
                    }
                    continue;
                }
                $unit = trim((string) ($cells[$col['unit']] ?? ''));
                if ($unit === '' || preg_match('/^total/i', $unit) || !is_numeric($cells[$col['total']] ?? null)) {
                    continue;
                }
                $out[] = [
                    'unit'    => TextHelper::renameInstansi($unit, false),
                    'total'   => (int) $cells[$col['total']],
                    'belum'   => $col['belum'] !== null ? (int) ($cells[$col['belum']] ?? 0) : 0,
                    'proses'  => (int) ($cells[$col['proses']] ?? 0),
                    'selesai' => (int) ($cells[$col['selesai']] ?? 0),
                ];
            }
            if ($col !== null) {
                return ['rows' => $out, 'from' => $from, 'to' => $to];
            }
        }
        throw new RuntimeException('File rekap Tangkar tidak memiliki kolom: OPD, Total, Menunggu, Proses, Selesai.');
    }

    /**
     * Angka total/status Tangkar mengikuti rekap; URUTAN instansi mengikuti urutan baris rekap.
     * Instansi rekap tanpa data mentah tetap muncul (tanpa kategori); instansi mentah di luar rekap dibuang.
     */
    public static function applyRekapTangkar(array $tangkar, array $rekap): array
    {
        $by = [];
        foreach ($tangkar as $t) {
            $by[$t['key']] = $t;
        }
        $out = [];
        foreach ($rekap as $r) {
            $key = TextHelper::normKey($r['unit']);
            if (isset($out[$key])) {   // nama lama + nama baru = instansi yang sama -> digabung
                $out[$key]['total']    += $r['total'];
                $out[$key]['menunggu'] += $r['belum'];
                $out[$key]['proses']   += $r['proses'];
                $out[$key]['selesai']  += $r['selesai'];
                continue;
            }
            $t = $by[$key] ?? ['key' => $key, 'name' => $r['unit'], 'cats' => [], 'catsRed' => []];
            $t['total']    = $r['total'];
            $t['menunggu'] = $r['belum'];
            $t['proses']   = $r['proses'];
            $t['selesai']  = $r['selesai'];
            $out[$key]     = $t;
        }
        return array_values($out);
    }

    /**
     * Baca file rekapitulasi LAPOR! (No | Unit Kerja | Total | Belum Ditindaklanjuti | Proses | Selesai [| %]).
     * Kolom persentase boleh tidak ada; bila ada, boleh tanpa judul (kolom tepat setelah "Selesai" berisi angka).
     * @return array{rows:array,hasPct:bool}
     */
    public function readRekapLapor(string $path): array
    {
        $reader = new XlsxStreamReader($path);
        foreach ($reader->sheetNames() as $sheet) {
            $col    = null;
            $out    = [];
            $hasPct = false;
            foreach ($reader->rows($sheet) as $cells) {
                if ($col === null) {
                    $map = [];
                    foreach ($cells as $i => $v) {
                        $map[self::normHeader((string) $v)] = $i;
                    }
                    $belum = null;
                    $pct   = null;
                    foreach ($map as $h => $i) {
                        $h = (string) $h;
                        if ($belum === null && (str_starts_with($h, 'belum') || str_starts_with($h, 'menunggu'))) {
                            $belum = $i;
                        }
                        if ($pct === null && (str_contains($h, 'persen') || $h === '%')) {
                            $pct = $i;
                        }
                    }
                    if (isset($map['unit kerja'], $map['total'], $map['proses'], $map['selesai'])) {
                        $col = [
                            'unit'    => $map['unit kerja'],
                            'total'   => $map['total'],
                            'belum'   => $belum,
                            'proses'  => $map['proses'],
                            'selesai' => $map['selesai'],
                            'pct'     => $pct ?? ($map['selesai'] + 1),
                        ];
                        $hasPct = $pct !== null;
                    }
                    continue;
                }
                $unit = trim((string) ($cells[$col['unit']] ?? ''));
                if ($unit === '' || preg_match('/^total/i', $unit) || !is_numeric($cells[$col['total']] ?? null)) {
                    continue;
                }
                if (is_numeric($cells[$col['pct']] ?? null)) {
                    $hasPct = true;
                }
                $out[] = [
                    'unit'    => TextHelper::renameInstansi($unit, true),
                    'total'   => (int) $cells[$col['total']],
                    'belum'   => $col['belum'] !== null ? (int) ($cells[$col['belum']] ?? 0) : 0,
                    'proses'  => (int) ($cells[$col['proses']] ?? 0),
                    'selesai' => (int) ($cells[$col['selesai']] ?? 0),
                ];
            }
            if ($col !== null) {
                return ['rows' => $out, 'hasPct' => $hasPct];
            }
        }
        throw new RuntimeException('File rekap LAPOR! tidak memiliki kolom: Unit Kerja, Total, Proses, Selesai.');
    }

    /**
     * Override angka total/status LAPOR! dengan rekap; urutan mengikuti file rekap LAPOR!; instansi di luar rekap
     * dibuang. Baris rekap dengan nama lama + nama baru (instansi yang sama) digabung menjadi satu.
     */
    public static function applyRekap(array $lapor, array $rekap): array
    {
        $by = [];
        foreach ($lapor as $l) {
            $by[$l['key']] = $l;
        }
        $out = [];
        foreach ($rekap as $r) {
            $key = TextHelper::normKey($r['unit']);
            if (isset($out[$key])) {
                $out[$key]['total']    += $r['total'];
                $out[$key]['menunggu'] += $r['belum'];
                $out[$key]['proses']   += $r['proses'];
                $out[$key]['selesai']  += $r['selesai'];
                continue;
            }
            $l = $by[$key] ?? ['key' => $key, 'name' => $r['unit'], 'cats' => []];
            $l['total']    = $r['total'];
            $l['menunggu'] = $r['belum'];
            $l['proses']   = $r['proses'];
            $l['selesai']  = $r['selesai'];
            $out[$key]     = $l;
        }
        return array_values($out); // urutan = urutan baris file rekap LAPOR!
    }

    public static function sortInstansi(array &$list): void
    {
        usort($list, fn($a, $b) => $b['total'] <=> $a['total']
            ?: strcmp(mb_strtolower($a['name'], 'UTF-8'), mb_strtolower($b['name'], 'UTF-8')));
    }

    // ───────────────────────── helper internal ─────────────────────────

    private function locateSheet(XlsxStreamReader $reader, array $spec): array
    {
        foreach ($reader->sheetNames() as $name) {
            $n = 0;
            foreach ($reader->rows($name) as $rowNum => $cells) {
                $map = [];
                foreach ($cells as $i => $v) {
                    if (is_string($v)) {
                        $map[self::normHeader($v)] = $i;
                    }
                }
                if (isset($map[$spec['unit']], $map[$spec['kategori']], $map[$spec['status']])) {
                    return [$name, $rowNum, [
                        'unit'     => $map[$spec['unit']],
                        'kategori' => $map[$spec['kategori']],
                        'status'   => $map[$spec['status']],
                        'tanggal'  => $map[$spec['tanggal']] ?? null,
                    ]];
                }
                if (++$n >= 15) {
                    break;
                }
            }
        }
        return [null, 0, []];
    }

    private static function normHeader(string $s): string
    {
        return mb_strtolower(trim(preg_replace('/\s+/u', ' ', $s)), 'UTF-8');
    }

    private static function mostFrequent(array $counter): string
    {
        $best = null;
        $bestN = -1;
        foreach ($counter as $label => $n) {
            $label = (string) $label;
            if ($n > $bestN || ($n === $bestN && strcmp($label, (string) $best) < 0)) {
                $best  = $label;
                $bestN = $n;
            }
        }
        return (string) $best;
    }

    private function classifyTangkar(string $st): string
    {
        $s = mb_strtolower(trim($st), 'UTF-8');
        if (str_starts_with($s, 'selesai')) {
            return 'selesai';
        }
        if (str_starts_with($s, 'menunggu') || str_starts_with($s, 'belum') || $s === 'baru') {
            return 'menunggu';
        }
        if (str_contains($s, 'proses')) {
            return 'proses';
        }
        return 'lain';
    }

    private function classifyLapor(string $st): ?string
    {
        $s = mb_strtolower(trim($st), 'UTF-8');
        if ($s === 'selesai') {
            return 'selesai';
        }
        if ($s === 'proses') {
            return 'proses';
        }
        if (str_starts_with($s, 'belum')) {
            return 'menunggu';
        }
        return null; // tunda, arsip, dsb. tidak dihitung
    }

    /** Menerima string tanggal / serial Excel; mengembalikan 'Y-m-d' atau null. */
    private function parseDate(mixed $v): ?string
    {
        if (is_int($v) || is_float($v)) {
            if ($v < 20000 || $v > 80000) {
                return null;
            }
            return gmdate('Y-m-d', (int) round(($v - 25569) * 86400));
        }
        $s = trim((string) $v);
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})/', $s, $m)) {
            return "$m[1]-$m[2]-$m[3]";
        }
        if (preg_match('/^(\d{1,2})[\s\/\-]([A-Za-z]+)[\s\/,\-]*(\d{4})/u', $s, $m)) {
            $mo = self::MONTH_MAP[mb_strtolower($m[2], 'UTF-8')] ?? null;
            return $mo ? sprintf('%04d-%02d-%02d', $m[3], $mo, $m[1]) : null;
        }
        if (preg_match('/^(\d{1,2})[\/-](\d{1,2})[\/-](\d{4})/', $s, $m)) {
            return sprintf('%04d-%02d-%02d', $m[3], $m[2], $m[1]);
        }
        return null;
    }
}
