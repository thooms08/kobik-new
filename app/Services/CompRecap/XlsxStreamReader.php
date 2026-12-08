<?php

namespace App\Services\CompRecap;

use RuntimeException;
use XMLReader;
use ZipArchive;

/**
 * Pembaca .xlsx streaming (XMLReader). Memori nyaris konstan sehingga aman untuk
 * puluhan ribu baris / file puluhan MB. Hanya membaca nilai sel (tanpa gaya).
 */
class XlsxStreamReader
{
    /** Batas panjang (byte) teks yang disimpan dari sharedStrings.xml. */
    private const MAX_SHARED_LEN = 500;

    private array $sharedStrings = [];
    private bool $sharedLoaded = false;
    /** @var array<int,bool>|null indeks xf (cellXfs) yang berwarna merah (isi atau huruf) */
    private ?array $redXf = null;
    /** @var array<string,string> nama sheet => path di dalam zip */
    private array $sheets = [];

    public function __construct(private readonly string $path)
    {
        $zip = new ZipArchive();
        if ($zip->open($path) !== true) {
            throw new RuntimeException('File Excel tidak dapat dibuka (bukan .xlsx yang valid).');
        }
        $wb   = $zip->getFromName('xl/workbook.xml');
        $rels = $zip->getFromName('xl/_rels/workbook.xml.rels');
        $zip->close();
        if ($wb === false || $rels === false) {
            throw new RuntimeException('Struktur file .xlsx tidak dikenali.');
        }

        $relMap = [];
        $rx = new \DOMDocument();
        $rx->loadXML($rels);
        foreach ($rx->getElementsByTagName('Relationship') as $rel) {
            $target = $rel->getAttribute('Target');
            $target = ltrim($target, '/');
            if (!str_starts_with($target, 'xl/')) {
                $target = 'xl/' . $target;
            }
            $relMap[$rel->getAttribute('Id')] = $target;
        }
        $wx = new \DOMDocument();
        $wx->loadXML($wb);
        foreach ($wx->getElementsByTagName('sheet') as $sheet) {
            $rid = $sheet->getAttributeNS('http://schemas.openxmlformats.org/officeDocument/2006/relationships', 'id');
            if (isset($relMap[$rid])) {
                $this->sheets[$sheet->getAttribute('name')] = $relMap[$rid];
            }
        }
    }

    /** @return string[] */
    public function sheetNames(): array
    {
        return array_keys($this->sheets);
    }

    private function loadSharedStrings(): void
    {
        if ($this->sharedLoaded) {
            return;
        }
        $this->sharedLoaded = true;
        $zip = new ZipArchive();
        $zip->open($this->path);
        $exists = $zip->locateName('xl/sharedStrings.xml') !== false;
        $zip->close();
        if (!$exists) {
            return;
        }
        $r = new XMLReader();
        $r->open('zip://' . $this->path . '#xl/sharedStrings.xml');
        $cur = null;
        $inPh = false;
        while ($r->read()) {
            if ($r->nodeType === XMLReader::ELEMENT) {
                if ($r->localName === 'si') {
                    if ($r->isEmptyElement) {
                        $this->sharedStrings[] = '';
                    } else {
                        $cur = '';
                    }
                } elseif ($r->localName === 'rPh') {
                    $inPh = true;
                } elseif ($r->localName === 't' && $cur !== null && !$inPh) {
                    $cur .= $r->readString();
                }
            } elseif ($r->nodeType === XMLReader::END_ELEMENT) {
                if ($r->localName === 'si' && $cur !== null) {
                    // Teks panjang (isi pengaduan, dsb.) tidak dibutuhkan untuk agregasi -> tidak disimpan supaya
                    // memori tetap kecil pada file ratusan ribu baris. Kolom yang dipakai (instansi, kategori,
                    // status, tanggal) selalu pendek.
                    $this->sharedStrings[] = strlen($cur) > self::MAX_SHARED_LEN ? '' : $cur;
                    $cur = null;
                } elseif ($r->localName === 'rPh') {
                    $inPh = false;
                }
            }
        }
        $r->close();
    }

    /** "AB12" -> 27 (indeks kolom berbasis 0). */
    private static function colIndex(string $ref): int
    {
        $n = 0;
        $len = strlen($ref);
        for ($i = 0; $i < $len; $i++) {
            $c = ord($ref[$i]);
            if ($c < 65 || $c > 90) {
                if ($c >= 97 && $c <= 122) {
                    $c -= 32;
                } else {
                    break;
                }
            }
            $n = $n * 26 + ($c - 64);
        }
        return $n - 1;
    }

    /**
     * @return \Generator<int,array<int,mixed>> nomor baris => [indeksKolom => nilai]
     */
    public function rows(string $sheetName): \Generator
    {
        foreach ($this->iterate($sheetName, false) as $rowNum => [$cells]) {
            yield $rowNum => $cells;
        }
    }

    /**
     * Seperti rows(), tetapi juga memberi tahu kolom mana yang berwarna merah.
     * @return \Generator<int,array{0:array<int,mixed>,1:array<int,bool>}> nomor baris => [nilai, kolomMerah]
     */
    public function rowsStyled(string $sheetName): \Generator
    {
        yield from $this->iterate($sheetName, true);
    }

    /** Indeks xf yang memakai warna merah (isi solid merah atau huruf merah). */
    private function loadRedStyles(): array
    {
        if ($this->redXf !== null) {
            return $this->redXf;
        }
        $this->redXf = [];
        $zip = new ZipArchive();
        $zip->open($this->path);
        $xml = $zip->getFromName('xl/styles.xml');
        $zip->close();
        if ($xml === false) {
            return $this->redXf;
        }
        $d = new \DOMDocument();
        $d->loadXML($xml);
        $isRed = function (?\DOMElement $c): bool {
            if ($c === null) {
                return false;
            }
            $rgb = strtoupper($c->getAttribute('rgb'));
            if ($rgb !== '') {
                return substr($rgb, -6) === 'FF0000';
            }
            return $c->getAttribute('indexed') === '10';
        };
        $redFont = [];
        $fonts = $d->getElementsByTagName('fonts')->item(0);
        if ($fonts) {
            $i = 0;
            foreach ($fonts->childNodes as $f) {
                if ($f instanceof \DOMElement && $f->localName === 'font') {
                    $c = $f->getElementsByTagName('color')->item(0);
                    $redFont[$i] = $isRed($c instanceof \DOMElement ? $c : null);
                    $i++;
                }
            }
        }
        $redFill = [];
        $fills = $d->getElementsByTagName('fills')->item(0);
        if ($fills) {
            $i = 0;
            foreach ($fills->childNodes as $f) {
                if ($f instanceof \DOMElement && $f->localName === 'fill') {
                    $pf = $f->getElementsByTagName('patternFill')->item(0);
                    $fg = $f->getElementsByTagName('fgColor')->item(0);
                    $redFill[$i] = $pf instanceof \DOMElement && $pf->getAttribute('patternType') === 'solid'
                        && $isRed($fg instanceof \DOMElement ? $fg : null);
                    $i++;
                }
            }
        }
        $xfs = $d->getElementsByTagName('cellXfs')->item(0);
        if ($xfs) {
            $i = 0;
            foreach ($xfs->childNodes as $x) {
                if ($x instanceof \DOMElement && $x->localName === 'xf') {
                    $this->redXf[$i] = !empty($redFont[(int) $x->getAttribute('fontId')])
                        || !empty($redFill[(int) $x->getAttribute('fillId')]);
                    $i++;
                }
            }
        }
        return $this->redXf;
    }

    private function iterate(string $sheetName, bool $styled): \Generator
    {
        if (!isset($this->sheets[$sheetName])) {
            throw new RuntimeException("Sheet '$sheetName' tidak ditemukan.");
        }
        $this->loadSharedStrings();

        $redXf = $styled ? $this->loadRedStyles() : [];
        $r = new XMLReader();
        $r->open('zip://' . $this->path . '#' . $this->sheets[$sheetName]);
        try {
            $cells = [];
            $red = [];
            $rowNum = 0;
            while ($r->read()) {
                if ($r->nodeType === XMLReader::ELEMENT && $r->localName === 'row') {
                    $rowNum = (int) $r->getAttribute('r') ?: $rowNum + 1;
                    $cells  = [];
                    $red    = [];
                    if ($r->isEmptyElement) {
                        yield $rowNum => [$cells, $red];
                    }
                } elseif ($r->nodeType === XMLReader::END_ELEMENT && $r->localName === 'row') {
                    yield $rowNum => [$cells, $red];
                } elseif ($r->nodeType === XMLReader::ELEMENT && $r->localName === 'c') {
                    $ref  = $r->getAttribute('r');
                    $type = $r->getAttribute('t');
                    $col  = $ref !== '' ? self::colIndex($ref) : count($cells);
                    if ($styled && !empty($redXf[(int) $r->getAttribute('s')])) {
                        $red[$col] = true;
                    }
                    $v    = null;
                    $is   = null;
                    if (!$r->isEmptyElement) {
                        $depth = $r->depth;
                        while ($r->read()) {
                            if ($r->nodeType === XMLReader::END_ELEMENT && $r->depth === $depth) {
                                break;
                            }
                            if ($r->nodeType === XMLReader::ELEMENT) {
                                if ($r->localName === 'v') {
                                    $v = $r->readString();
                                } elseif ($r->localName === 't') {
                                    $is = ($is ?? '') . $r->readString();
                                }
                            }
                        }
                    }
                    switch ($type) {
                        case 's':
                            $val = $this->sharedStrings[(int) $v] ?? '';
                            break;
                        case 'inlineStr':
                            $val = $is;
                            break;
                        case 'e':
                            $val = null;
                            break;
                        case 'str':
                        case 'b':
                            $val = $v;
                            break;
                        default:
                            $val = $v === null ? null : (is_numeric($v) ? $v + 0 : $v);
                    }
                    if ($val !== null && $val !== '') {
                        $cells[$col] = $val;
                    }
                }
            }
        } finally {
            $r->close();
        }
    }
}
