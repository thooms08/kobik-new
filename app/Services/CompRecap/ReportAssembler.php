<?php

namespace App\Services\CompRecap;

/**
 * Menggabungkan data Tangkar + LAPOR! (+ pemetaan nama instansi) menjadi model
 * laporan tunggal yang dipakai pratinjau maupun generator .docx.
 */
class ReportAssembler
{
    /**
     * @param array $stored  ['tangkar'=>[], 'lapor'=>[], ...] hasil ComplaintAggregator
     * @param array $alias   normKey LAPOR => normKey Tangkar | null  (dari database + pilihan pengguna)
     */
    public function assemble(array $stored, array $alias, array $periode): array
    {
        $tangkar = $stored['tangkar'];
        $lapor   = $stored['lapor'];
        [$mapping, $unmatched] = $this->matchLapor($tangkar, $lapor, $alias);

        $colSum = fn(array $rows, string $f) => array_sum(array_column($rows, $f));

        // Urutan BAB III & daftar isi: akumulasi total Tangkar + LAPOR! terbanyak -> terendah (seri: urutan rekap Tangkar).
        // Semua instansi yang ada pengaduannya masuk BAB III: instansi Tangkar (dengan/tanpa pasangan LAPOR!) dan
        // instansi yang HANYA ada di LAPOR!. Yang tanpa pengaduan sama sekali tidak ditampilkan.
        $blocks = [];
        foreach ($tangkar as $i => $t) {
            $l        = $mapping[$t['key']] ?? null;
            $combined = $t['total'] + ($l !== null ? $l['total'] : 0);
            if ($combined > 0) {
                $blocks[] = ['i' => $i, 't' => $t, 'l' => $l, 'name' => TextHelper::displayName($t, $l), 'sum' => $combined];
            }
        }
        foreach (array_values($unmatched) as $j => $l) {
            if ($l['total'] > 0) {
                $blocks[] = ['i' => count($tangkar) + $j, 't' => null, 'l' => $l, 'name' => TextHelper::displayName(null, $l), 'sum' => $l['total']];
            }
        }
        usort($blocks, fn($a, $b) => ($b['sum'] <=> $a['sum']) ?: ($a['i'] <=> $b['i']));

        return [
            'periode'   => $periode,
            'tangkar'   => $tangkar,
            'lapor'     => $lapor,
            'laporHasPct' => (bool) ($stored['laporHasPct'] ?? false),
            'blocks'    => $blocks,      // blok BAB III terurut: ['t','l','name','sum']
            'mapping'   => $mapping,     // normKey Tangkar => entri LAPOR!
            'unmatched' => $unmatched,   // entri LAPOR! yang belum punya pasangan Tangkar
            'totals'    => [
                'tangkar' => ['total' => $colSum($tangkar, 'total'), 'menunggu' => $colSum($tangkar, 'menunggu'),
                    'proses' => $colSum($tangkar, 'proses'), 'selesai' => $colSum($tangkar, 'selesai')],
                'lapor'   => ['total' => $colSum($lapor, 'total'), 'menunggu' => $colSum($lapor, 'menunggu'),
                    'proses' => $colSum($lapor, 'proses'), 'selesai' => $colSum($lapor, 'selesai')],
            ],
        ];
    }

    /** @return array{0:array,1:array} */
    public function matchLapor(array $tangkar, array $lapor, array $alias): array
    {
        $tkeys = [];
        $tnorm = [];
        foreach ($tangkar as $t) {
            $tkeys[$t['key']] = true;
            $tnorm[TextHelper::stripKab($t['key'])] = $t['key'];
        }
        $mapping   = [];
        $unmatched = [];
        foreach ($lapor as $l) {
            $k      = $l['key'];
            $target = null;
            $decided = false;
            if (isset($tkeys[$k])) {
                $target = $k;                                    // nama identik = instansi yang sama
            } elseif (isset($tnorm[TextHelper::stripKab($k)])) {
                $target = $tnorm[TextHelper::stripKab($k)];      // sama setelah "Kabupaten Karawang" dibuang
            } elseif (array_key_exists($k, $alias)) {
                $decided = true;                                 // pilihan staf / pemetaan tersimpan
                $target  = ($alias[$k] !== null && isset($tkeys[$alias[$k]])) ? $alias[$k] : null;
            }
            if ($target === null) {
                $l['decided'] = $decided;
                $unmatched[]  = $l;
                continue;
            }
            if (!isset($mapping[$target])) {
                $mapping[$target] = $l;
                continue;
            }
            // dua nama LAPOR! menuju satu instansi Tangkar -> gabungkan
            $a = $mapping[$target];
            foreach (['total', 'menunggu', 'proses', 'selesai'] as $f) {
                $a[$f] += $l[$f];
            }
            $cm = [];
            foreach (array_merge($a['cats'], $l['cats']) as [$c, $n]) {
                $cm[$c] = ($cm[$c] ?? 0) + $n;
            }
            $cats = [];
            foreach ($cm as $c => $n) {
                $cats[] = [(string) $c, $n];
            }
            usort($cats, fn($x, $y) => $y[1] <=> $x[1]
                ?: strcmp(mb_strtolower($x[0], 'UTF-8'), mb_strtolower($y[0], 'UTF-8')));
            $a['cats'] = $cats;
            $mapping[$target] = $a;
        }
        return [$mapping, $unmatched];
    }

    /** Saran pemetaan otomatis (kemiripan nama) untuk instansi LAPOR! yang belum cocok. */
    public function suggest(array $unmatchedEntry, array $tangkar): ?array
    {
        $a = $this->simplify($unmatchedEntry['key']);
        $best = null;
        $bestScore = 0.0;
        foreach ($tangkar as $t) {
            $b = $this->simplify($t['key']);
            similar_text($a, $b, $pct);
            if ($pct > $bestScore) {
                $bestScore = $pct;
                $best      = $t;
            }
        }
        return ($best !== null && $bestScore >= 70.0)
            ? ['key' => $best['key'], 'name' => $best['name'], 'score' => round($bestScore)] : null;
    }

    private function simplify(string $key): string
    {
        $k = TextHelper::stripKab($key);
        $k = preg_replace('/[^\p{L}\p{N} ]+/u', ' ', $k);
        return trim(preg_replace('/\s+/u', ' ', $k));
    }

    /**
     * Baris tabel status BAB I (Menunggu / Proses), diurutkan dari jumlah terbanyak ke terkecil.
     * @return array<int,array{0:string,1:int}>
     */
    public static function statusRows(array $list, string $field): array
    {
        $rows = [];
        foreach ($list as $x) {
            $val = (int) ($x[$field] ?? 0);
            if ($val > 0) {
                $rows[] = [mb_strtoupper($x['name'], 'UTF-8'), $val];
            }
        }
        usort($rows, fn($a, $b) => $b[1] <=> $a[1]);
        return $rows;
    }

    /** Model pratinjau (teks identik dengan isi .docx). */
    public function preview(array $d): array
    {
        $per = $d['periode'];
        $N   = $per['narasi'];
        $T   = $d['totals']['tangkar'];
        $L   = $d['totals']['lapor'];

        $bab1 = [
            sprintf('Total pengaduan sejumlah %d (%s) pengaduan di Aplikasi Tangkar;', $T['total'], TextHelper::terbilang($T['total'])),
            sprintf('Total pengaduan sejumlah %d (%s) pengaduan melalui SP4N Lapor!', $L['total'], TextHelper::terbilang($L['total'])),
        ];
        $tables = [];
        $stat = function (int $n, string $platform, string $kind, array $rows, string $none) use (&$bab1, &$tables, $N) {
            if ($n <= 0) {
                $bab1[] = $none;
                return;
            }
            $bab1[] = $kind === 'menunggu'
                ? sprintf('Total pengaduan yang menunggu tindak lanjut sejumlah %d (%s) pengaduan %s, di mana terdapat pada:', $n, TextHelper::terbilang($n), $platform)
                : sprintf('Total pengaduan yang masih dalam proses tindak lanjut sejumlah %d (%s) pengaduan %s', $n, TextHelper::terbilang($n), $platform);
            $tables[] = [
                'title' => sprintf('Tabel %d. %s di %s', count($tables) + 1,
                    $kind === 'menunggu' ? 'Tabel Pengaduan Masyarakat Yang Menunggu Tindak Lanjut' : 'Tabel Pengaduan Masyarakat Yang Dalam Proses Tindak Lanjut', $N),
                'col'   => $kind === 'menunggu' ? 'Menunggu' : 'Proses',
                'rows'  => $rows,
                'total' => $n,
            ];
        };
        $stat($T['menunggu'], 'di Aplikasi Tangkar', 'menunggu', self::statusRows($d['tangkar'], 'menunggu'), 'Tidak ada pengaduan yang menunggu pada Aplikasi Tangkar');
        $stat($L['menunggu'], 'di SP4N Lapor!', 'menunggu', self::statusRows($d['lapor'], 'menunggu'), 'Tidak ada pengaduan yang menunggu pada SP4N Lapor!');
        $stat($T['proses'], 'di Aplikasi Tangkar', 'proses', self::statusRows($d['tangkar'], 'proses'), 'Tidak ada pengaduan yang masih dalam proses di Aplikasi Tangkar');
        $stat($L['proses'], 'di SP4N Lapor!', 'proses', self::statusRows($d['lapor'], 'proses'), 'Tidak ada pengaduan yang masih dalam proses di SP4N Lapor!');

        $top = function (array $list): array {
            usort($list, fn($x, $y) => $y['total'] <=> $x['total']); // urut total menurun (stabil)
            return array_map(fn($x) => sprintf('%s sebanyak %d pengaduan, dengan capaian penyelesaian sebanyak %d pengaduan atau %d%%;',
                mb_strtoupper($x['name'], 'UTF-8'), $x['total'], $x['selesai'], TextHelper::pctInt($x['selesai'], $x['total'])),
                array_slice($list, 0, 10));
        };

        $bab3 = [];
        foreach ($d['blocks'] as $i => $blk) {
            $t = $blk['t'];
            $l = $blk['l'];
            $disp = TextHelper::titleName($blk['name']);
            $block = function (?array $e, string $platform) use ($disp, $N) {
                if ($e === null || empty($e['cats'])) {
                    return ['narasi' => TextHelper::noneText((int) ($e['total'] ?? 0), $platform), 'bold' => '', 'akhir' => '', 'cats' => [], 'total' => 0];
                }
                $seg = TextHelper::narasiSegments($e, $disp, $N);
                return [
                    'narasi' => $seg[0][0],
                    'bold'   => isset($seg[1]) ? rtrim($seg[1][0]) : '',
                    'akhir'  => isset($seg[2]) ? ' ' . $seg[2][0] : '',
                    'cats'   => $e['cats'],
                    'total'  => array_sum(array_column($e['cats'], 1)),
                ];
            };
            $bab3[] = ['no' => $i + 1, 'name' => mb_strtoupper($blk['name'], 'UTF-8'),
                'tangkar' => $block($t, 'Aplikasi Tangkar'), 'lapor' => $block($l, 'SP4N LAPOR')];
        }

        return [
            'periode' => $per,
            'bab1'    => ['items' => $bab1, 'tables' => $tables],
            'bab2'    => ['tangkar' => $top($d['tangkar']), 'lapor' => $top($d['lapor'])],
            'bab3'    => $bab3,
            'lampiran' => [
                'tangkar' => array_map(fn($t) => [mb_strtoupper($t['name'], 'UTF-8'), $t['total'], $t['menunggu'], $t['proses'], $t['selesai'],
                    TextHelper::fmtPct($t['selesai'], $t['total'])], $d['tangkar']),
                'lapor'   => array_map(fn($l) => array_merge([$l['name'], $l['total'], $l['menunggu'], $l['proses'], $l['selesai']],
                    $d['laporHasPct'] ? [TextHelper::fmtPct($l['selesai'], $l['total'])] : []), $d['lapor']),
                'hasPctLapor'  => $d['laporHasPct'],
                'totalTangkar' => [$T['total'], $T['menunggu'], $T['proses'], $T['selesai'], TextHelper::fmtPct($T['selesai'], $T['total'])],
                'totalLapor'   => array_merge([$L['total'], $L['menunggu'], $L['proses'], $L['selesai']],
                    $d['laporHasPct'] ? [TextHelper::fmtPct($L['selesai'], $L['total'])] : []),
            ],
        ];
    }
}
