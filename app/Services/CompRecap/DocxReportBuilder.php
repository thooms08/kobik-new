<?php

namespace App\Services\CompRecap;

use DOMDocument;
use DOMElement;
use DOMNode;
use RuntimeException;
use ZipArchive;

/**
 * Membangun .docx laporan dengan memakai template resmi (storage/app/laporan-template.docx)
 * sebagai prototipe format. Bagian dinamis (daftar isi, BAB I–III, lampiran) dibangun ulang
 * dengan meng-clone elemen prototipe sehingga font, border, spasi, dan penomoran identik
 * dengan laporan asli. Port 1:1 dari prototipe yang sudah diuji terhadap Laporan-Agustus-2025.docx.
 */
class DocxReportBuilder
{
    private const W     = 'http://schemas.openxmlformats.org/wordprocessingml/2006/main';
    private const W14   = 'http://schemas.microsoft.com/office/word/2010/wordml';
    private const XMLNS = 'http://www.w3.org/XML/1998/namespace';

    // Model tata letak (poin). Dikalibrasi terhadap render nyata pada 14 skenario; tinggi dibuat konservatif
    // lalu page break eksplisit dipasang sehingga nomor halaman di daftar isi sama dengan halaman sebenarnya.
    private const LY_CAP = 740.0;         // tinggi isi per halaman yang dipakai (nyata ±778,9)
    private const LY_ONE = 800.0;         // blok setinggi ini masih muat sendirian dalam satu halaman
    private const LY_FIRST_USED = 126.6;  // tinggi judul BAB III di halaman pertamanya
    private const LY_MARGIN = 25.0;       // cadangan per blok
    private const LY_WORD_TRAIL = 22.0;   // paragraf penutup sel LAPOR! (dirender Word, diabaikan LibreOffice)
    private const LY_GAP_BEFORE = 160;    // twips (8 pt): spasi sebelum baris "3.N.2" = jarak nama instansi -> 3.N.1
    private const LY_CPL = 73;            // karakter per baris narasi
    private const LY_W = 32;              // label lebih panjang dari ini membungkus 2 baris
    private const LY_ITEM_CPL = 74;       // karakter per baris item daftar 10 besar

    private DOMDocument $doc;
    private DOMElement $body;
    /** @var DOMNode[] */
    private array $kids = [];
    private int $bm = 100;

    /**
     * @param array $d   hasil ReportAssembler::assemble()
     * @param array $cfg ['nama_ttd','nip','pangkat','bulan_ttd','update_fields']
     * @return string path file .docx sementara (hapus setelah dikirim)
     */
    public static function templatePath(): string
{
    $custom = storage_path('app/laporan-template.docx');

    return is_file($custom)
        ? $custom
        : base_path('Laporan-Agustus-2025.docx');
}
    public function build(string $templatePath, array $d, array $cfg): string
    {
        if (!is_file($templatePath)) {
            throw new RuntimeException('Template laporan tidak ditemukan: ' . $templatePath);
        }
        $zip = new ZipArchive();
        if ($zip->open($templatePath) !== true) {
            throw new RuntimeException('Template laporan tidak dapat dibuka.');
        }
        $docXml    = $zip->getFromName('word/document.xml');
        $headerXml = $zip->getFromName('word/header1.xml');
        $settings  = $zip->getFromName('word/settings.xml');
        $zip->close();

        $this->doc = new DOMDocument();
        $this->doc->preserveWhiteSpace = true;
        $this->doc->loadXML($docXml, LIBXML_NONET);
        $this->body = $this->doc->getElementsByTagNameNS(self::W, 'body')->item(0);
        $this->kids = [];
        foreach ($this->body->childNodes as $c) {
            if ($c instanceof DOMElement) {
                $this->kids[] = $c;
            }
        }
        $this->checkAnchors();

        $per     = $d['periode'];
        $narasi  = $per['narasi'];
        $tangkar = $d['tangkar'];
        $lapor   = $d['lapor'];
        $T       = $d['totals']['tangkar'];
        $L       = $d['totals']['lapor'];

        // prototipe (dikloning sebelum bagian dokumen dimodifikasi)
        $P = fn(int $i) => $this->stripIds($this->kids[$i]->cloneNode(true));
        $proto = [
            'item_menunggu' => $P(28), 'cap' => $P(29), 'tbl_stat' => $P(30), 'empty_after_tbl' => $P(31),
            'item_none' => $P(32), 'top10' => $P(43), 'top10_l' => $P(61), 'inst_head' => $P(77), 'inst_tbl' => $P(78),
            'inst_tbl_nolapor' => $P(88), 'empty_inst' => $P(79), 'lamp_t' => $P(318),
        ];

        // ── BAB I ────────────────────────────────────────────────
        $tblNo = 0;
        $statTable = function (string $title, string $col, array $rows, int $total) use (&$tblNo, $proto, $narasi): array {
            $tblNo++;
            $out = [];
            $cap = $proto['cap']->cloneNode(true);
            $this->setRuns($cap, sprintf('Tabel %d. %s di %s', $tblNo, $title, $narasi));
            $out[] = $cap;
            $tb  = $proto['tbl_stat']->cloneNode(true);
            $trs = $this->children($tb, 'tr');
            $hdr = $trs[0];
            $bodyRow = $trs[1];
            $totRow  = $trs[count($trs) - 1];
            $this->setCell($this->children($hdr, 'tc')[2], $col);
            foreach (array_slice($trs, 1) as $r) {
                $tb->removeChild($r);
            }
            foreach ($rows as $i => [$name, $cnt]) {
                $r   = $bodyRow->cloneNode(true);
                $tcs = $this->children($r, 'tc');
                $this->setCell($tcs[0], (string) ($i + 1));
                $this->setCell($tcs[1], $name);
                $this->setCell($tcs[2], (string) $cnt);
                $tb->appendChild($r);
            }
            $tt = $totRow->cloneNode(true);
            $this->setCell($this->children($tt, 'tc')[1], (string) $total);
            $tb->appendChild($tt);
            $out[] = $tb;
            $out[] = $proto['empty_after_tbl']->cloneNode(true);
            return $out;
        };

        $newStat = [];
        $p = $this->stripIds($this->kids[26]->cloneNode(true));
        $this->setRuns($p, sprintf('Total pengaduan sejumlah %d (%s) pengaduan di Aplikasi Tangkar;', $T['total'], TextHelper::terbilang($T['total'])));
        $newStat[] = $p;
        $p = $this->stripIds($this->kids[27]->cloneNode(true));
        $this->setRuns($p, sprintf('Total pengaduan sejumlah %d (%s) pengaduan melalui SP4N Lapor!', $L['total'], TextHelper::terbilang($L['total'])));
        $newStat[] = $p;

        $statBlock = function (int $n, string $platform, string $kind, string $none, array $rows) use (&$newStat, $proto, $statTable): void {
            if ($n > 0) {
                if ($kind === 'menunggu') {
                    $s     = sprintf('Total pengaduan yang menunggu tindak lanjut sejumlah %d (%s) pengaduan %s, di mana terdapat pada:  ', $n, TextHelper::terbilang($n), $platform);
                    $title = 'Tabel Pengaduan Masyarakat Yang Menunggu Tindak Lanjut';
                    $col   = 'Menunggu';
                } else {
                    $s     = sprintf('Total pengaduan yang masih dalam proses tindak lanjut sejumlah %d (%s) pengaduan %s', $n, TextHelper::terbilang($n), $platform);
                    $title = 'Tabel Pengaduan Masyarakat Yang Dalam Proses Tindak Lanjut';
                    $col   = 'Proses';
                }
                $it = $proto['item_menunggu']->cloneNode(true);
                $this->setRuns($it, $s);
                $newStat[] = $it;
                foreach ($statTable($title, $col, $rows, $n) as $node) {
                    $newStat[] = $node;
                }
                return;
            }
            $it = $proto['item_none']->cloneNode(true);
            $this->setRuns($it, $none);
            $newStat[] = $it;
        };
        $rowsTm = ReportAssembler::statusRows($tangkar, 'menunggu');
        $rowsLm = ReportAssembler::statusRows($lapor, 'menunggu');
        $rowsTp = ReportAssembler::statusRows($tangkar, 'proses');
        $rowsLp = ReportAssembler::statusRows($lapor, 'proses');
        $statBlock($T['menunggu'], 'di Aplikasi Tangkar', 'menunggu', 'Tidak ada pengaduan yang menunggu pada Aplikasi Tangkar', $rowsTm);
        $statBlock($L['menunggu'], 'di SP4N Lapor!', 'menunggu', 'Tidak ada pengaduan yang menunggu pada SP4N Lapor!', $rowsLm);
        $statBlock($T['proses'], 'di Aplikasi Tangkar', 'proses', 'Tidak ada pengaduan yang masih dalam proses di Aplikasi Tangkar', $rowsTp);
        $statBlock($L['proses'], 'di SP4N Lapor!', 'proses', 'Tidak ada pengaduan yang masih dalam proses di SP4N Lapor!', $rowsLp);

        $anchor = $this->kids[26];
        foreach ($newStat as $n) {
            $this->body->insertBefore($n, $anchor);
        }
        for ($i = 26; $i <= 37; $i++) {
            $this->body->removeChild($this->kids[$i]);
        }

        // ── BAB II ───────────────────────────────────────────────
        foreach ([41, 59, 76] as $i) {
            $this->setRuns($this->kids[$i], $per['label']);
        }
        $this->setRuns($this->kids[42], "Berikut ini rekapitulasi 10 besar jumlah pengaduan pelayanan publik terbanyak melalui aplikasi Tangkar selama $narasi per unit organisasi, yaitu sebagai berikut:");
        $this->setRuns($this->kids[60], "Berikut ini rekapitulasi 10 besar jumlah pengaduan pelayanan publik terbanyak melalui SP4N Lapor! selama $narasi per unit organisasi, yaitu sebagai berikut:");
        $this->setRuns($this->kids[71], "Rincian lengkap rekapitulasi pengaduan pelayanan publik terbanyak melalui Tangkar dan SP4N Lapor selama $narasi dapat dilihat pada Lampiran;");
        $top10 = function (array $items, int $firstIdx, DOMNode $protoItem): array {
            usort($items, fn($x, $y) => $y['total'] <=> $x['total']); // urut total menurun (stabil)
            $first = $this->kids[$firstIdx];
            $texts = [];
            foreach (array_slice($items, 0, 10) as $t) {
                $p = $protoItem->cloneNode(true);
                $txt = sprintf('%s sebanyak %d pengaduan, dengan capaian penyelesaian sebanyak %d pengaduan atau %d%%;',
                    mb_strtoupper($t['name'], 'UTF-8'), $t['total'], $t['selesai'], TextHelper::pctInt($t['selesai'], $t['total']));
                $this->setRuns($p, $txt);
                $texts[] = $txt;
                $this->body->insertBefore($p, $first);
            }
            for ($i = $firstIdx; $i < $firstIdx + 10; $i++) {
                $this->body->removeChild($this->kids[$i]);
            }
            return $texts;
        };
        $topTexts = [$top10($tangkar, 43, $proto['top10']), $top10($lapor, 61, $proto['top10_l'])]; // daftar LAPOR! = daftar bernomor sendiri (mulai dari 1)
        // BAB II dan bagian LAPOR! mulai di halaman baru (tata letak deterministik); baris kosong pengganjal dibuang
        $this->setPageBreakBefore($this->kids[38]);
        $this->setPageBreakBefore($this->kids[57]);
        for ($i = 53; $i <= 56; $i++) {
            $this->body->removeChild($this->kids[$i]);
        }

        // ── BAB III ──────────────────────────────────────────────
        $firstOld = $this->kids[77];
        $blocks = [];
        $instansiRows = [];
        $heights = [];
        foreach ($d['blocks'] as $idx0 => $blk) {   // urutan: akumulasi Tangkar + LAPOR! terbanyak -> terendah
            $idx   = $idx0 + 1;
            $tRaw  = $blk['t'];                    // null bila instansi hanya ada di LAPOR!
            $lRaw  = $blk['l'];
            $t     = ($tRaw !== null && !empty($tRaw['cats'])) ? $tRaw : null; // Tangkar yang punya kategori
            $dname = $blk['name'];                  // nama mengikuti LAPOR! bila ada pasangannya
            $hp  = $proto['inst_head']->cloneNode(true);
            $this->setRuns($hp, sprintf('3.%d %s', $idx, mb_strtoupper($dname, 'UTF-8')));
            $this->setKeepNext($hp);
            $bmName = '_Toc_inst' . $idx;
            $this->addBookmark($hp, $this->nextBm(), $bmName);
            $instansiRows[] = [$idx, mb_strtoupper($dname, 'UTF-8'), $bmName];

            $l = ($lRaw !== null && !empty($lRaw['cats'])) ? $lRaw : null;   // LAPOR! yang punya kategori
            $heights[] = $this->blockHeight($t, $l, $narasi, $dname);

            $tbl  = $proto['inst_tbl']->cloneNode(true);
            $trs  = $this->children($tbl, 'tr');
            $disp = TextHelper::titleName($dname);
            $noneProto = $this->children($proto['inst_tbl_nolapor'], 'tr')[3];
            $noneRow = function (string $text) use ($noneProto): DOMElement {
                $tr = $noneProto->cloneNode(true);
                $this->setCell($this->children($tr, 'tc')[1], $text);
                return $tr;
            };
            $narr = function (DOMElement $cell, array $ent) use ($disp, $narasi): void {
                $ps     = $this->children($cell, 'p');
                $nested = $this->children($cell, 'tbl')[0];
                $this->setRuns($ps[0], TextHelper::narasiSegments($ent, $disp, $narasi));
                $ntr = $this->children($nested, 'tr');
                $row = $ntr[2];
                $tot = $ntr[count($ntr) - 1];
                foreach (array_slice($ntr, 1) as $r) {
                    $nested->removeChild($r);
                }
                $sum = 0;
                foreach ($ent['cats'] as [$c, $n]) {
                    $r   = $row->cloneNode(true);
                    $tcs = $this->children($r, 'tc');
                    $this->setCell($tcs[0], (string) $c);
                    $this->setCell($tcs[1], (string) $n);
                    $nested->appendChild($r);
                    $sum += $n;
                }
                $tt = $tot->cloneNode(true);
                $this->setCell($this->children($tt, 'tc')[1], (string) $sum);
                $nested->appendChild($tt);
            };
            $this->setCell($this->children($trs[0], 'tc')[0], "3.$idx.1");
            if ($t !== null) {
                $narr($this->children($trs[1], 'tc')[1], $t);
                $this->shrinkTrailing($this->children($trs[1], 'tc')[1]); // paragraf penutup sel: 1 pt
                $this->spaceBeforeRow($trs[2], self::LY_GAP_BEFORE);      // jarak ke butir 3.N.2 = jarak nama instansi -> 3.N.1
            } else {
                $nr = $noneRow(TextHelper::noneText((int) ($tRaw['total'] ?? 0), 'Aplikasi Tangkar'));
                $tbl->replaceChild($nr, $trs[1]);
                $trs[1] = $nr;
            }
            $this->setCell($this->children($trs[2], 'tc')[0], "3.$idx.2");
            if ($l !== null) {
                $narr($this->children($trs[3], 'tc')[1], $l);
            } else {
                $nr = $noneRow(TextHelper::noneText((int) ($lRaw['total'] ?? 0), 'SP4N LAPOR'));
                $tbl->replaceChild($nr, $trs[3]);
                $trs[3] = $nr;
            }
            foreach ([1, 3] as $k) {
                $this->setCantSplit($trs[$k]);
            }
            foreach ([0, 2] as $k) {
                $this->dropTrHeight($trs[$k]);
                foreach ($this->descendants($trs[$k], 'p') as $pp) {
                    $this->setKeepNext($pp);
                }
            }
            $blocks[] = [$hp, $tbl];
        }
        $old = [];
        for ($i = 77; $i < 315; $i++) {
            $old[] = $this->kids[$i];
        }
        $statTables = array_values(array_filter([$rowsTm, $rowsLm, $rowsTp, $rowsLp]));
        $p1 = $this->pagesBab1(array_map('count', $statTables));
        $p2 = $this->pagesBab2($topTexts[0], $topTexts[1]);
        $bab2Page = $p1 + 1;
        $bab3Page = $p1 + $p2 + 1;
        [$est, $breaks, $splitFirst] = $this->planBlocks($heights, $bab3Page);
        foreach ($blocks as $bi => [$hp, $tbl]) {
            if (isset($breaks[$bi])) {
                $this->setPageBreakBefore($hp);
            }
        }
        foreach ($blocks as $bi => [$hp, $tbl]) {
            $this->body->insertBefore($hp, $firstOld);
            if ($bi === 0 && $splitFirst) {
                // bagian LAPOR! (baris 3.N.2 dst.) menjadi tabel kedua yang diawali page break
                $tblB = $tbl->cloneNode(true);
                foreach (array_slice($this->children($tbl, 'tr'), 2) as $r) {
                    $tbl->removeChild($r);
                }
                foreach (array_slice($this->children($tblB, 'tr'), 0, 2) as $r) {
                    $tblB->removeChild($r);
                }
                $sep = $proto['empty_inst']->cloneNode(true);
                $this->setTinyParagraph($sep);
                $this->setPageBreakBefore($sep);
                $this->body->insertBefore($tbl, $firstOld);
                $this->body->insertBefore($sep, $firstOld);
                $this->body->insertBefore($tblB, $firstOld);
            } else {
                $this->body->insertBefore($tbl, $firstOld);
            }
            $this->body->insertBefore($proto['empty_inst']->cloneNode(true), $firstOld);
        }
        foreach ($old as $e) {
            $this->body->removeChild($e);
        }

        // ── Lampiran ─────────────────────────────────────────────
        $this->setRuns($this->kids[317], $per['lampiran']);
        $this->setRuns($this->kids[323], $per['lampiran']);
        $lampTable = function (DOMElement $tb, array $rowsData, array $totalRow, bool $hasPct): void {
            $trs      = $this->children($tb, 'tr');
            $protoRow = $hasPct ? $trs[2] : $trs[1];
            $tot      = $trs[count($trs) - 1];
            foreach (array_slice($trs, 1) as $r) {
                $tb->removeChild($r);
            }
            foreach ($rowsData as $i => $vals) {
                $r    = $protoRow->cloneNode(true);
                $tcs  = $this->children($r, 'tc');
                $cells = array_merge([(string) ($i + 1)], $vals);
                foreach ($tcs as $k => $tc) {
                    if (isset($cells[$k])) {
                        $this->setCell($tc, (string) $cells[$k]);
                    }
                }
                $tb->appendChild($r);
            }
            $tt  = $tot->cloneNode(true);
            $tcs = $this->children($tt, 'tc');
            $this->setCell($tcs[0], 'TOTAL KESELURUHAN');
            foreach ($totalRow as $k => $v) {
                if (isset($tcs[$k + 1])) {
                    $this->setCell($tcs[$k + 1], (string) $v);
                }
            }
            $tb->appendChild($tt);
        };
        $rowsT = array_map(fn($t) => [mb_strtoupper($t['name'], 'UTF-8'), $t['total'], $t['menunggu'], $t['proses'], $t['selesai'],
            TextHelper::fmtPct($t['selesai'], $t['total'])], $tangkar);
        $lampTable($this->kids[318], $rowsT, [$T['total'], $T['menunggu'], $T['proses'], $T['selesai'], TextHelper::fmtPct($T['selesai'], $T['total'])], true);
        if (!empty($d['laporHasPct'])) {
            // file rekap LAPOR! memiliki kolom persentase -> pakai tabel 7 kolom (sama dengan Tangkar)
            $tbL = $proto['lamp_t'];
            $this->body->replaceChild($tbL, $this->kids[324]);
            $rowsL = array_map(fn($l) => [$l['name'], $l['total'], $l['menunggu'], $l['proses'], $l['selesai'],
                TextHelper::fmtPct($l['selesai'], $l['total'])], $lapor);
            $lampTable($tbL, $rowsL, [$L['total'], $L['menunggu'], $L['proses'], $L['selesai'], TextHelper::fmtPct($L['selesai'], $L['total'])], true);
            $this->setColWidths($tbL, [560, 3300, 900, 1100, 1000, 1000, 1502]); // nama instansi LAPOR! lebih panjang
        } else {
            $rowsL = array_map(fn($l) => [$l['name'], $l['total'], $l['menunggu'], $l['proses'], $l['selesai']], $lapor);
            $lampTable($this->kids[324], $rowsL, [$L['total'], $L['menunggu'], $L['proses'], $L['selesai']], false);
        }

        // ── Daftar isi ───────────────────────────────────────────
        $toc  = $this->kids[16];
        $trs  = $this->children($toc, 'tr');
        $rL1  = $trs[0]->cloneNode(true);
        $rBab = $trs[3]->cloneNode(true);
        $rSub = $trs[5]->cloneNode(true);
        $rLast = $trs[count($trs) - 1]->cloneNode(true);
        foreach ($trs as $r) {
            $toc->removeChild($r);
        }
        $tocRow = function (DOMElement $protoRow, $label, ?string $bm, string $page): DOMElement {
            $r   = $protoRow->cloneNode(true);
            $tcs = $this->children($r, 'tc');
            $p   = $this->children($tcs[0], 'p')[0];
            if (is_string($label)) {
                $this->setRuns($p, $label);
            } else {
                $runs = $this->children($p, 'r');
                $this->setText($this->children($runs[0], 't')[0], $label[0]);
                $this->setText($this->children($runs[1], 't')[0], $label[1]);
            }
            if ($bm !== null) {
                $this->setPageref($tcs[2], $bm, $page);
            } else {
                $this->setCell($tcs[2], $page);
            }
            $this->dropTrHeight($r);
            return $r;
        };
        foreach ([['_Toc_bab1', 18], ['_Toc_bab2', 38], ['_Toc_bab3', 73]] as [$nm, $i]) {
            $this->addBookmark($this->kids[$i], $this->nextBm(), $nm);
        }
        $toc->appendChild($tocRow($rL1, 'Kata Pengantar', null, 'i'));
        $toc->appendChild($tocRow($rL1, 'Daftar Isi', null, 'ii'));
        $toc->appendChild($tocRow($rL1, 'BAB I    Pendahuluan', '_Toc_bab1', '1'));
        $toc->appendChild($tocRow($rBab, ['BAB II Rekapitulasi Pengaduan Pelayanan Publik melalui Aplikasi Tangkar', " dan SP4N Lapor $narasi"], '_Toc_bab2', (string) $bab2Page));
        $toc->appendChild($tocRow($rBab, ['BAB III Rincian Pengaduan Pelayanan Publik per Instansi melalui Aplikasi Tangkar', " dan SP4N Lapor $narasi"], '_Toc_bab3', (string) $bab3Page));
        foreach ($instansiRows as [$idx, $nm, $bmn]) {
            $toc->appendChild($tocRow($rSub, $nm, $bmn, (string) $est[$idx - 1]));
        }
        $toc->appendChild($rLast);

        // ── token teks (kata pengantar, dll.) ────────────────────
        $tok = [
            '${NARASI}' => $narasi, '${TAHUN}' => '2025', '${BULAN_TTD}' => $cfg['bulan_ttd'],
            '${NAMA_TTD}' => $cfg['nama_ttd'], '${PANGKAT}' => $cfg['pangkat'], '${NIP}' => $cfg['nip'],
        ];
        $left = [];
        foreach ($this->descendants($this->body, 't') as $t) {
            if (str_contains($t->textContent, '${')) {
                $new = strtr($t->textContent, $tok);
                $this->setText($t, $new);
                if (str_contains($new, '${')) {
                    $left[] = $new;
                }
            }
        }
        if ($left) {
            throw new RuntimeException('Token template belum terisi: ' . implode(' | ', array_slice($left, 0, 3)));
        }
        $newDoc = $this->doc->saveXML();

        // ── header ───────────────────────────────────────────────
        $hd = new DOMDocument();
        $hd->preserveWhiteSpace = true;
        $hd->loadXML($headerXml, LIBXML_NONET);
        foreach ($hd->getElementsByTagNameNS(self::W, 't') as $t) {
            if (str_contains($t->textContent, '{{PERIODE_HEADER}}')) {
                $new = str_replace('{{PERIODE_HEADER}}', $per['header'], $t->textContent);
                while ($t->firstChild) {
                    $t->removeChild($t->firstChild);
                }
                $t->appendChild($hd->createTextNode($new));
                $t->setAttributeNS(self::XMLNS, 'xml:space', 'preserve');
            }
        }
        $newHeader = $hd->saveXML();

        // ── settings: minta Word memperbarui nomor halaman daftar isi ──
        if (($cfg['update_fields'] ?? false) && $settings !== false && !str_contains($settings, 'w:updateFields')) {
            if (preg_match('/<w:(hdrShapeDefaults|footnotePr|endnotePr|compat)\b/', $settings, $m, PREG_OFFSET_CAPTURE)) {
                $pos      = $m[0][1];
                $settings = substr($settings, 0, $pos) . '<w:updateFields w:val="true"/>' . substr($settings, $pos);
            }
        }

        $tmp = tempnam(sys_get_temp_dir(), 'lap');
        copy($templatePath, $tmp);
        $out = new ZipArchive();
        if ($out->open($tmp) !== true) {
            throw new RuntimeException('Gagal menulis berkas laporan.');
        }
        $out->addFromString('word/document.xml', $newDoc);
        $out->addFromString('word/header1.xml', $newHeader);
        if ($settings !== false) {
            $out->addFromString('word/settings.xml', $settings);
        }
        $out->close();
        return $tmp;
    }

    // ───────────────────────── tata letak ─────────────────────────

    /** @return array{0:float,1:float} [tinggi blok, tinggi bagian LAPOR!] (poin, sudah dengan cadangan) */
    private function blockHeight(?array $t, ?array $l, string $narasi, string $dname): array
    {
        $t = $t ?? ['cats' => [], 'total' => 0];
        $nlen = function (array $ent) use ($dname, $narasi): int {
            if (empty($ent['cats'])) {
                return 0;
            }
            $len = 0;
            foreach (TextHelper::narasiSegments($ent, TextHelper::titleName($dname), $narasi) as [$txt]) {
                $len += mb_strlen($txt, 'UTF-8');
            }
            return $len;
        };
        $wrap = fn(array $cats) => count(array_filter($cats, fn($c) => mb_strlen($c[0], 'UTF-8') > self::LY_W));
        $h  = 154.9 + 14.84 * count($t['cats']) + 19.36 * (int) ceil($nlen($t) / self::LY_CPL) + 14.93 * $wrap($t['cats']);
        $hb = 40.0;
        if ($l !== null) {
            $hb += 15.39 * count($l['cats']) + 24.55 * (int) ceil($nlen($l) / self::LY_CPL) + 4.47 * $wrap($l['cats']);
            $h  += $hb - 40.0 + self::LY_WORD_TRAIL;
            $hb += self::LY_WORD_TRAIL;
        }
        return [$h + self::LY_MARGIN, $hb + self::LY_MARGIN];
    }

    /**
     * Pemaketan blok ke halaman. Blok tidak dipecah antar-halaman, kecuali blok PERTAMA yang boleh mulai di
     * halaman judul BAB III dengan bagian LAPOR!-nya pindah ke halaman berikutnya.
     * @param array<int,array{0:float,1:float}> $heights
     * @return array{0:int[],1:array<int,bool>,2:bool} [halaman tiap blok, indeks blok yang diawali page break, blok pertama dipisah?]
     */
    private function planBlocks(array $heights, int $startPage): array // [halaman, indeks page break, pisah blok pertama?]
    {
        $page   = $startPage;
        $used   = self::LY_FIRST_USED;
        $pages  = [];
        $breaks = [];
        $splitFirst = false;
        foreach ($heights as $i => [$h, $hb]) {
            if ($i === 0 && $used + $h > self::LY_CAP) {
                $pages[] = $page;
                $page++;
                $used = $hb;
                $splitFirst = true; // bagian LAPOR! dipaksa ke halaman berikutnya (tabel dipisah + page break)
                continue;
            }
            if ($used + $h > self::LY_CAP && $used > 0) {
                $page++;
                $used = 0.0;
                $breaks[$i] = true;
            }
            $pages[] = $page;
            if ($h > self::LY_CAP) {
                $page += max(0, (int) ceil($h / self::LY_ONE) - 1);
                $used = self::LY_CAP;
                continue;
            }
            $used += $h;
        }
        return [$pages, $breaks, $splitFirst];
    }

    private function itemLines(string $text): int
    {
        return max(1, (int) ceil(mb_strlen($text, 'UTF-8') / self::LY_ITEM_CPL));
    }

    /** Jumlah halaman BAB I (pendahuluan tetap + butir + tabel menunggu/proses). */
    private function pagesBab1(array $tableRows): int
    {
        $h = 880.0 + 20.0 * array_sum($tableRows) + 100.0 * count($tableRows) + 25.0;
        return max(2, (int) ceil($h / self::LY_CAP));
    }

    /** Jumlah halaman BAB II (bagian Tangkar dan bagian LAPOR! masing-masing mulai di halaman baru). */
    private function pagesBab2(array $textsT, array $textsL): int
    {
        $part = function (array $texts): int {
            $lines = array_sum(array_map(fn($t) => $this->itemLines($t), $texts));
            return max(1, (int) ceil((87.2 + 27.7 * $lines + 20.0) / self::LY_CAP));
        };
        return $part($textsT) + $part($textsL);
    }

    private function setPageBreakBefore(DOMElement $p): void
    {
        $ppr = $this->child($p, 'pPr');
        if ($ppr === null) {
            $ppr = $this->el('pPr');
            $p->insertBefore($ppr, $p->firstChild);
        }
        if ($this->child($ppr, 'pageBreakBefore') !== null) {
            return;
        }
        $after = null;
        foreach ($ppr->childNodes as $c) {
            if ($c instanceof DOMElement && in_array($c->localName, ['pStyle', 'keepNext', 'keepLines'], true)) {
                $after = $c;
            }
        }
        $ref = $after !== null ? $after->nextSibling : $ppr->firstChild;
        $ppr->insertBefore($this->el('pageBreakBefore'), $ref);
    }

    private function checkAnchors(): void
    {
        $exp = [0 => 'KATA PENGANTAR', 18 => 'BAB I', 26 => 'Total pengaduan', 28 => 'Total pengaduan', 29 => 'Tabel 1',
            32 => 'Tidak ada', 33 => 'Tidak ada', 34 => 'Total pengaduan', 35 => 'Tabel 2', 38 => 'BAB II',
            73 => 'BAB III', 77 => '3.1', 315 => 'LAPORAN', 321 => 'LAPORAN'];
        foreach ($exp as $i => $start) {
            $t = isset($this->kids[$i]) ? trim($this->kids[$i]->textContent) : '';
            if (!str_starts_with($t, $start)) {
                throw new RuntimeException(sprintf('Template tidak sesuai di elemen %d: "%s" (diharapkan "%s"). Gunakan laporan-template.docx bawaan sistem.', $i, mb_substr($t, 0, 40), $start));
            }
        }
        foreach ([16, 30, 36, 78, 88, 318, 324] as $i) {
            if (!isset($this->kids[$i]) || $this->kids[$i]->localName !== 'tbl') {
                throw new RuntimeException("Template tidak sesuai: elemen $i seharusnya tabel.");
            }
        }
    }

    // ───────────────────────── util DOM ─────────────────────────

    private function nextBm(): int
    {
        return ++$this->bm;
    }

    private function el(string $local): DOMElement
    {
        return $this->doc->createElementNS(self::W, 'w:' . $local);
    }

    /** @return DOMElement[] anak langsung dengan nama lokal tertentu */
    private function children(DOMNode $n, string $local): array
    {
        $out = [];
        foreach ($n->childNodes as $c) {
            if ($c instanceof DOMElement && $c->localName === $local && $c->namespaceURI === self::W) {
                $out[] = $c;
            }
        }
        return $out;
    }

    private function child(DOMNode $n, string $local): ?DOMElement
    {
        return $this->children($n, $local)[0] ?? null;
    }

    /** @return DOMElement[] semua turunan (statis) dengan nama lokal tertentu */
    private function descendants(DOMNode $n, string $local): array
    {
        $out = [];
        foreach ($n->getElementsByTagNameNS(self::W, $local) as $e) {
            $out[] = $e;
        }
        return $out;
    }

    private function stripIds(DOMNode $n): DOMNode
    {
        $all = [$n];
        foreach ($n->getElementsByTagName('*') as $e) {
            $all[] = $e;
        }
        foreach ($all as $e) {
            $del = [];
            foreach ($e->attributes as $a) {
                if ($a->namespaceURI === self::W14
                    || ($a->namespaceURI === self::W && str_starts_with($a->localName, 'rsid'))) {
                    $del[] = $a;
                }
            }
            foreach ($del as $a) {
                $e->removeAttributeNode($a);
            }
        }
        return $n;
    }

    private function setText(DOMElement $t, string $s): void
    {
        while ($t->firstChild) {
            $t->removeChild($t->firstChild);
        }
        $t->appendChild($this->doc->createTextNode($s));
        $t->setAttributeNS(self::XMLNS, 'xml:space', 'preserve');
    }

    private function baseRpr(DOMElement $p): ?DOMElement
    {
        foreach ($this->children($p, 'r') as $r) {
            if ($this->child($r, 't') !== null) {
                $rp = $this->child($r, 'rPr');
                return $rp ? $rp->cloneNode(true) : null;
            }
        }
        $runs = $this->children($p, 'r');
        if ($runs && $this->child($runs[0], 'rPr')) {
            return $this->child($runs[0], 'rPr')->cloneNode(true);
        }
        $ppr = $this->child($p, 'pPr');
        if ($ppr && $this->child($ppr, 'rPr')) {
            return $this->child($ppr, 'rPr')->cloneNode(true);
        }
        return null;
    }

    private function withBold(?DOMElement $rpr, bool $bold): DOMElement
    {
        $rp = $rpr ? $rpr->cloneNode(true) : $this->el('rPr');
        foreach (['b', 'bCs'] as $tag) {
            foreach ($this->children($rp, $tag) as $x) {
                $rp->removeChild($x);
            }
        }
        if ($bold) {
            $firstEl = null;
            foreach ($rp->childNodes as $c) {
                if ($c instanceof DOMElement) {
                    $firstEl = $c;
                    break;
                }
            }
            if ($firstEl !== null && $firstEl->localName === 'rFonts') {
                $ref = $firstEl->nextSibling;
            } else {
                $ref = $firstEl;
            }
            $rp->insertBefore($this->el('b'), $ref);
            $rp->insertBefore($this->el('bCs'), $ref);
        }
        return $rp;
    }

    private function mkRun(string $text, ?DOMElement $rpr, bool $bold): DOMElement
    {
        $r  = $this->el('r');
        $rp = $this->withBold($rpr, $bold);
        if ($rp->hasChildNodes()) {
            $r->appendChild($rp);
        }
        $t = $this->el('t');
        $t->appendChild($this->doc->createTextNode($text));
        $t->setAttributeNS(self::XMLNS, 'xml:space', 'preserve');
        $r->appendChild($t);
        return $r;
    }

    /** @param string|array<int,array{0:string,1:?bool}> $segments */
    private function setRuns(DOMNode $p, $segments): void
    {
        if (is_string($segments)) {
            $segments = [[$segments, null]];
        }
        $rpr       = $this->baseRpr($p);
        $firstBold = $rpr !== null && $this->child($rpr, 'b') !== null;
        foreach (iterator_to_array($p->childNodes) as $ch) {
            if ($ch instanceof DOMElement && in_array($ch->localName, ['r', 'hyperlink', 'proofErr', 'bookmarkStart', 'bookmarkEnd'], true)) {
                $p->removeChild($ch);
            }
        }
        foreach ($segments as [$text, $bold]) {
            $p->appendChild($this->mkRun($text, $rpr, $bold === null ? $firstBold : $bold));
        }
    }

    private function setCell(DOMElement $tc, string $text): void
    {
        $ps = $this->children($tc, 'p');
        foreach (array_slice($ps, 1) as $extra) {
            $tc->removeChild($extra);
        }
        if ($text === '') {
            foreach ($this->children($ps[0], 'r') as $r) {
                $ps[0]->removeChild($r);
            }
            return;
        }
        $this->setRuns($ps[0], $text);
    }

    private function addBookmark(DOMElement $p, int $id, string $name): void
    {
        $s = $this->el('bookmarkStart');
        $s->setAttributeNS(self::W, 'w:id', (string) $id);
        $s->setAttributeNS(self::W, 'w:name', $name);
        $e = $this->el('bookmarkEnd');
        $e->setAttributeNS(self::W, 'w:id', (string) $id);
        $ppr = $this->child($p, 'pPr');
        if ($ppr !== null) {
            $p->insertBefore($s, $ppr->nextSibling);
        } else {
            $p->insertBefore($s, $p->firstChild);
        }
        $p->appendChild($e);
    }

    private function fieldRun(?DOMElement $rpr, string $type): DOMElement
    {
        $r = $this->el('r');
        if ($rpr !== null && $rpr->hasChildNodes()) {
            $r->appendChild($rpr->cloneNode(true));
        }
        $f = $this->el('fldChar');
        $f->setAttributeNS(self::W, 'w:fldCharType', $type);
        $r->appendChild($f);
        return $r;
    }

    private function setPageref(DOMElement $cell, string $bookmark, string $cached): void
    {
        $p   = $this->children($cell, 'p')[0];
        $rpr = $this->baseRpr($p);
        foreach ($this->children($p, 'r') as $r) {
            $p->removeChild($r);
        }
        $p->appendChild($this->fieldRun($rpr, 'begin'));
        $r = $this->el('r');
        if ($rpr !== null && $rpr->hasChildNodes()) {
            $r->appendChild($rpr->cloneNode(true));
        }
        $it = $this->el('instrText');
        $it->appendChild($this->doc->createTextNode(" PAGEREF $bookmark \\h "));
        $it->setAttributeNS(self::XMLNS, 'xml:space', 'preserve');
        $r->appendChild($it);
        $p->appendChild($r);
        $p->appendChild($this->fieldRun($rpr, 'separate'));
        $p->appendChild($this->mkRun($cached, $rpr, false));
        $p->appendChild($this->fieldRun($rpr, 'end'));
    }

    private function setKeepNext(DOMElement $p): void
    {
        $ppr = $this->child($p, 'pPr');
        if ($ppr === null) {
            $ppr = $this->el('pPr');
            $p->insertBefore($ppr, $p->firstChild);
        }
        if ($this->child($ppr, 'keepNext') !== null) {
            return;
        }
        $first = null;
        foreach ($ppr->childNodes as $c) {
            if ($c instanceof DOMElement) {
                $first = $c;
                break;
            }
        }
        $ref = ($first !== null && $first->localName === 'pStyle') ? $first->nextSibling : $first;
        $ppr->insertBefore($this->el('keepNext'), $ref);
    }

    /**
     * Paragraf kosong penutup sel di bawah tabel bersarang dibuat setinggi 1 pt (tinggi tetap).
     * Word merender paragraf ini, LibreOffice mengabaikannya; jarak sebenarnya diberikan lewat spaceBeforeRow().
     */
    private function shrinkTrailing(DOMElement $cell): void
    {
        $ps = $this->children($cell, 'p');
        $p  = end($ps);
        if ($p) {
            $this->setTinyParagraph($p);
        }
    }

    /** Paragraf 1 pt: spasi 0, tinggi baris tetap 1 pt, huruf 1 pt. */
    private function setTinyParagraph(DOMElement $p): void
    {
        $ppr = $this->child($p, 'pPr');
        if ($ppr === null) {
            return;
        }
        $sp = $this->child($ppr, 'spacing');
        if ($sp === null) {
            $sp = $this->el('spacing');
            $ppr->appendChild($sp);
        }
        $sp->setAttributeNS(self::W, 'w:before', '0');
        $sp->setAttributeNS(self::W, 'w:after', '0');
        $sp->setAttributeNS(self::W, 'w:line', '20');
        $sp->setAttributeNS(self::W, 'w:lineRule', 'exact');
        $rp = $this->child($ppr, 'rPr');
        if ($rp !== null) {
            foreach (['sz', 'szCs'] as $tag) {
                $e = $this->child($rp, $tag);
                if ($e !== null) {
                    $e->setAttributeNS(self::W, 'w:val', '2');
                }
            }
        }
    }

    /** Spasi sebelum paragraf-paragraf di satu baris tabel (baris judul "3.N.2"). */
    private function spaceBeforeRow(DOMElement $tr, int $twips): void
    {
        foreach ($this->descendants($tr, 'p') as $p) {
            $ppr = $this->child($p, 'pPr');
            $sp  = $ppr !== null ? $this->child($ppr, 'spacing') : null;
            if ($sp !== null) {
                $sp->setAttributeNS(self::W, 'w:before', (string) $twips);
            }
        }
    }

    /** Ubah lebar kolom tabel (gridCol + tcW tiap sel, memperhitungkan gridSpan). */
    private function setColWidths(DOMElement $tb, array $widths): void
    {
        $grid = $this->child($tb, 'tblGrid');
        if ($grid !== null) {
            foreach ($this->children($grid, 'gridCol') as $i => $g) {
                if (isset($widths[$i])) {
                    $g->setAttributeNS(self::W, 'w:w', (string) $widths[$i]);
                }
            }
        }
        foreach ($this->children($tb, 'tr') as $tr) {
            $ci = 0;
            foreach ($this->children($tr, 'tc') as $tc) {
                $pr   = $this->child($tc, 'tcPr');
                $gs   = $pr !== null ? $this->child($pr, 'gridSpan') : null;
                $span = $gs !== null ? max(1, (int) $gs->getAttributeNS(self::W, 'val')) : 1;
                $tcw  = $pr !== null ? $this->child($pr, 'tcW') : null;
                if ($tcw !== null) {
                    $tcw->setAttributeNS(self::W, 'w:w', (string) array_sum(array_slice($widths, $ci, $span)));
                }
                $ci += $span;
            }
        }
    }

    private function setCantSplit(DOMElement $tr): void
    {
        $trpr = $this->child($tr, 'trPr');
        if ($trpr === null) {
            $trpr = $this->el('trPr');
            $ex   = $this->child($tr, 'tblPrEx');
            $tr->insertBefore($trpr, $ex ? $ex->nextSibling : $tr->firstChild);
        }
        foreach ($this->children($trpr, 'trHeight') as $x) {
            $trpr->removeChild($x);
        }
        if ($this->child($trpr, 'cantSplit') === null) {
            $trpr->insertBefore($this->el('cantSplit'), $trpr->firstChild);
        }
    }

    private function dropTrHeight(DOMElement $tr): void
    {
        $trpr = $this->child($tr, 'trPr');
        if ($trpr === null) {
            return;
        }
        foreach ($this->children($trpr, 'trHeight') as $x) {
            $trpr->removeChild($x);
        }
        if (!$trpr->hasChildNodes()) {
            $tr->removeChild($trpr);
        }
    }
}
