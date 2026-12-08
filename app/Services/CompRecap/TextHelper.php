<?php

namespace App\Services\CompRecap;

/**
 * Fungsi teks murni (tanpa I/O) untuk laporan pengaduan.
 */
final class TextHelper
{
    public const BULAN = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli',
        'Agustus', 'September', 'Oktober', 'November', 'Desember'];

    /** Singkatan yang selalu ditulis kapital pada nama instansi. */
    private const ACRONYMS = ['PLN', 'PDAM', 'RSUD', 'SAMSAT', 'DPRD', 'BNNK', 'BPJS', 'BNN', 'BPN',
        'TNI', 'POLRI', 'UPT', 'BUMD', 'BUMN', 'RSU', 'KUA', 'DPPKB'];

    private const LOWER_WORDS = ['dan', 'di', 'ke', 'dari', 'yang', 'untuk', 'pada', 'atau', 'dengan'];

    private const SATUAN = ['', 'Satu', 'Dua', 'Tiga', 'Empat', 'Lima', 'Enam', 'Tujuh', 'Delapan', 'Sembilan',
        'Sepuluh', 'Sebelas', 'Dua Belas', 'Tiga Belas', 'Empat Belas', 'Lima Belas', 'Enam Belas',
        'Tujuh Belas', 'Delapan Belas', 'Sembilan Belas'];

    private const PULUH = ['', '', 'Dua Puluh', 'Tiga Puluh', 'Empat Puluh', 'Lima Puluh', 'Enam Puluh',
        'Tujuh Puluh', 'Delapan Puluh', 'Sembilan Puluh'];

    public static function terbilang(int $n): string
    {
        if ($n === 0) {
            return 'Nol';
        }
        return self::bilang($n);
    }

    private static function bilang(int $x): string
    {
        if ($x < 20) {
            return self::SATUAN[$x];
        }
        if ($x < 100) {
            return self::PULUH[intdiv($x, 10)] . ($x % 10 ? ' ' . self::SATUAN[$x % 10] : '');
        }
        if ($x < 1000) {
            $h = intdiv($x, 100);
            return ($h === 1 ? 'Seratus' : self::SATUAN[$h] . ' Ratus') . ($x % 100 ? ' ' . self::bilang($x % 100) : '');
        }
        if ($x < 1000000) {
            $r = intdiv($x, 1000);
            return ($r === 1 ? 'Seribu' : self::bilang($r) . ' Ribu') . ($x % 1000 ? ' ' . self::bilang($x % 1000) : '');
        }
        if ($x < 1000000000) {
            $j = intdiv($x, 1000000);
            return self::bilang($j) . ' Juta' . ($x % 1000000 ? ' ' . self::bilang($x % 1000000) : '');
        }
        return (string) $x;
    }

    /**
     * Perubahan nama instansi (nama lama -> nama baru). Nama baru dipakai di seluruh laporan, dan data
     * dengan nama lama/baru digabung menjadi satu instansi.
     *   Disdikpora -> Disdikbud   | Disparbud -> Disparpora   | Bappeda -> Bapperida
     */
    private const RENAMES = [
        ['name' => 'Dinas Pendidikan dan Kebudayaan',
         'old' => ['dinas pendidikan pemuda dan olah raga', 'disdikpora'], 'new' => ['dinas pendidikan dan kebudayaan', 'disdikbud'],
         'oldRx' => null, 'newRx' => null],
        ['name' => 'Dinas Pariwisata, Pemuda dan Olah Raga',
         'old' => ['dinas pariwisata dan kebudayaan', 'disparbud'], 'new' => ['dinas pariwisata pemuda dan olah raga', 'disparpora'],
         'oldRx' => null, 'newRx' => null],
        ['name' => 'Badan Perencanaan Pembangunan, Riset dan Inovasi Daerah',
         'old' => ['badan perencanaan pembangunan daerah', 'bappeda'],
         'new' => ['badan perencanaan pembangunan riset dan inovasi daerah', 'bapperida'],
         'oldRx' => '/\bbappeda\b/', 'newRx' => '/\bbapperida\b/'],
    ];

    /** Bentuk pembanding nama: huruf kecil, tanda baca dibuang, "olahraga" -> "olah raga", tanpa akhiran "kabupaten karawang". */
    public static function canonName(string $s): string
    {
        $s = mb_strtolower($s, 'UTF-8');
        $s = (string) preg_replace('/[^a-z0-9]+/', ' ', $s);
        $s = (string) preg_replace('/\bolahraga\b/', 'olah raga', $s);
        $s = trim((string) preg_replace('/\s+/', ' ', $s));
        return trim((string) preg_replace('/\s*\bkabupaten karawang$/', '', $s));
    }

    /** Apakah nama ini termasuk instansi yang namanya berubah (nama lama atau nama baru)? */
    public static function isRenameFamily(string $name): bool
    {
        $c = self::canonName($name);
        foreach (self::RENAMES as $r) {
            if (in_array($c, $r['old'], true) || in_array($c, $r['new'], true)
                || ($r['oldRx'] !== null && preg_match($r['oldRx'], $c) === 1)
                || ($r['newRx'] !== null && preg_match($r['newRx'], $c) === 1)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Nama lama -> nama baru. $keepNew = true (untuk LAPOR!): ejaan nama baru yang sudah standar
     * (mis. "... Kabupaten Karawang") dibiarkan apa adanya.
     */
    public static function renameInstansi(string $name, bool $keepNew = false): string
    {
        $c = self::canonName($name);
        foreach (self::RENAMES as $r) {
            $isOld = in_array($c, $r['old'], true) || ($r['oldRx'] !== null && preg_match($r['oldRx'], $c) === 1);
            $isNew = in_array($c, $r['new'], true) || ($r['newRx'] !== null && preg_match($r['newRx'], $c) === 1);
            if ($isOld) {
                return $r['name'];
            }
            if ($isNew) {
                $std = self::normKey((string) preg_replace('/\s+kabupaten\s+karawang\s*$/iu', '', trim($name))) === self::normKey($r['name']);
                return ($keepNew && $std) ? $name : $r['name'];
            }
        }
        return $name;
    }

    /** Buang akhiran "Kabupaten Karawang" (hanya bila sisa nama >= 2 kata, agar "Pemerintah Kabupaten Karawang" tetap utuh). */
    public static function stripKabName(string $name): string
    {
        $name = trim($name);
        $m = trim((string) preg_replace('/\s+kabupaten\s+karawang\s*$/iu', '', $name));
        return count(preg_split('/\s+/u', $m, -1, PREG_SPLIT_NO_EMPTY)) >= 2 ? $m : $name;
    }

    /** Nama instansi di daftar isi & BAB III: mengikuti LAPOR! bila ada pasangannya, selain itu nama Tangkar. */
    public static function displayName(?array $t, ?array $l): string
    {
        return $l !== null ? self::stripKabName($l['name']) : (string) ($t['name'] ?? '');
    }

    /**
     * Kalimat pengganti tabel kategori. $platform tanpa tanda seru: 'Aplikasi Tangkar' | 'SP4N LAPOR'.
     * Total > 0 tetapi kategori kosong (mis. semua kategori bertanda merah) -> tetap dinyatakan ada pengaduannya.
     */
    public static function noneText(int $total, string $platform): string
    {
        return $total > 0
            ? sprintf('Terdapat %d pengaduan melalui %s, rincian kategori tidak tersedia.', $total, $platform)
            : sprintf('Tidak ada pengaduan melalui %s!', $platform);
    }

    /** Kategori dominan hanya bila ada SATU nilai tertinggi yang unik (bukan satu kategori saja, bukan seri). */
    public static function dominant(array $cats): ?array
    {
        if (count($cats) < 2 || $cats[0][1] === $cats[1][1]) {
            return null;
        }
        return $cats[0];
    }

    /**
     * Kalimat pembuka sebelum tabel kategori BAB III.
     * @return array<int,array{0:string,1:bool}> potongan [teks, tebal]
     */
    public static function narasiSegments(array $ent, string $disp, string $narasi): array
    {
        $dom = self::dominant($ent['cats']);
        if ($dom === null) {
            return [[sprintf('Dari total %d pengaduan yang masuk ke %s di %s. Jenis/Kategori pengaduan yang ditujukan %s sebagai berikut:',
                $ent['total'], $disp, $narasi, $disp), false]];
        }
        return [
            [sprintf('Dari total %d pengaduan yang masuk ke %s di %s, didominasi tentang ', $ent['total'], $disp, $narasi), false],
            [mb_strtoupper($dom[0], 'UTF-8') . ' ', true],
            [sprintf('sebanyak %d pengaduan. Jenis/Kategori pengaduan yang ditujukan %s sebagai berikut:', $dom[1], $disp), false],
        ];
    }

    /** "DINAS PERHUBUNGAN" -> "Dinas Perhubungan" (singkatan tetap kapital, kata sambung kecil). */
    public static function titleName(string $name): string
    {
        $tokens = preg_split('/(\s+)/u', trim($name), -1, PREG_SPLIT_DELIM_CAPTURE);
        $out = [];
        foreach ($tokens as $i => $tok) {
            if (trim($tok) === '') {
                $out[] = $tok;
                continue;
            }
            $up = mb_strtoupper(trim($tok, ','), 'UTF-8');
            if (in_array($up, self::ACRONYMS, true) || preg_match('/^[IVX]+A?$/u', $up)) {
                $out[] = mb_strtoupper($tok, 'UTF-8');
                continue;
            }
            $low = mb_strtolower($tok, 'UTF-8');
            if ($i > 0 && in_array(trim($low, ','), self::LOWER_WORDS, true)) {
                $out[] = $low;
                continue;
            }
            if (str_starts_with($low, '(') || str_starts_with($low, '"')) {
                $out[] = mb_substr($low, 0, 2, 'UTF-8') === '' ? $low
                    : mb_strtoupper(mb_substr($low, 0, 2, 'UTF-8'), 'UTF-8') . mb_substr($low, 2, null, 'UTF-8');
                continue;
            }
            $out[] = mb_strtoupper(mb_substr($low, 0, 1, 'UTF-8'), 'UTF-8') . mb_substr($low, 1, null, 'UTF-8');
        }
        return implode('', $out);
    }

    /** Persentase 2 desimal, koma, nol di belakang dibuang, diikuti '%': 99,84% | 100% | 92,5% */
    public static function fmtPct(int $selesai, int $total): string
    {
        if ($total <= 0) {
            return '0%';
        }
        $v = round($selesai * 100.0 / $total + 1e-9, 2);
        $s = rtrim(rtrim(number_format($v, 2, '.', ''), '0'), '.');
        return str_replace('.', ',', $s) . '%';
    }

    public static function pctInt(int $selesai, int $total): int
    {
        return $total > 0 ? (int) round($selesai * 100.0 / $total + 1e-9) : 0;
    }

    /** Kunci pembanding nama instansi: huruf kecil, spasi rapat, tanpa sufiks angka duplikat (" 1"). */
    public static function normKey(?string $s): string
    {
        $s = trim((string) $s);
        $s = preg_replace('/\s+\d+$/u', '', $s);
        $s = preg_replace('/\s+/u', ' ', $s);
        return mb_strtolower($s, 'UTF-8');
    }

    /** Hilangkan akhiran "kabupaten karawang" agar nama Tangkar & LAPOR! bisa dicocokkan. */
    public static function stripKab(string $key): string
    {
        return trim(preg_replace('/\s*kabupaten karawang$/u', '', $key));
    }

    public static function buildPeriod(string $jenis, int $bulan, string $tahun): array
    {
        if ($jenis === 'bulanan') {
            $bl = self::BULAN[max(1, min(12, $bulan))];
            $lamp = $bulan > 1
                ? sprintf('BULAN JANUARI s.d %s %s', mb_strtoupper($bl, 'UTF-8'), $tahun)
                : 'BULAN JANUARI ' . $tahun;
            return [
                'jenis'    => $jenis,
                'header'   => mb_strtoupper($bl, 'UTF-8') . ' ' . $tahun,
                'label'    => 'BULAN ' . mb_strtoupper($bl, 'UTF-8') . ' ' . $tahun,
                'narasi'   => 'Bulan ' . $bl . ' ' . $tahun,
                'lampiran' => $lamp,
                'tahun'    => $tahun,
                'rentang'  => $bulan > 1 ? sprintf('Januari s.d. %s %s', $bl, $tahun) : 'Januari ' . $tahun,
                'from'     => $tahun . '-01-01',   // data selalu dihitung dari Januari
                'to'       => date('Y-m-t', strtotime(sprintf('%s-%02d-01', $tahun, $bulan))),
            ];
        }
        if ($jenis === 'semester1') {
            return ['jenis' => $jenis, 'rentang' => "Semester I $tahun", 'header' => "SEMESTER I $tahun", 'label' => "SEMESTER I (JANUARI - JUNI) $tahun",
                'narasi' => "Semester I Tahun $tahun (Januari - Juni)", 'lampiran' => "SEMESTER I (JANUARI - JUNI) $tahun",
                'tahun' => $tahun, 'from' => "$tahun-01-01", 'to' => "$tahun-06-30"];
        }
        if ($jenis === 'semester2') {
            return ['jenis' => $jenis, 'rentang' => "Semester II $tahun", 'header' => "SEMESTER II $tahun", 'label' => "SEMESTER II (JULI - DESEMBER) $tahun",
                'narasi' => "Semester II Tahun $tahun (Juli - Desember)", 'lampiran' => "SEMESTER II (JULI - DESEMBER) $tahun",
                'tahun' => $tahun, 'from' => "$tahun-07-01", 'to' => "$tahun-12-31"];
        }
        return ['jenis' => 'tahunan', 'rentang' => "Tahun $tahun", 'header' => "TAHUN $tahun", 'label' => "TAHUN $tahun", 'narasi' => "Tahun $tahun",
            'lampiran' => "TAHUN $tahun", 'tahun' => $tahun, 'from' => "$tahun-01-01", 'to' => "$tahun-12-31"];
    }
}
