<?php

namespace App\Http\Controllers;

use App\Models\DropExcel;
use App\Models\InstansiAlias;
use App\Models\Report;
use App\Services\CompRecap\ComplaintAggregator;
use App\Services\CompRecap\DocxReportBuilder;
use App\Services\CompRecap\ReportAssembler;
use App\Services\CompRecap\TextHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class CompRecapWordController extends Controller
{
    /* ─────────────────────────────────────────────────────────────
     | Download PDF via mPDF
     | POST /comp-recap/download-pdf
     ──────────────────────────────────────────────────────────────*/
    public function downloadPdf(Request $request)
    {
        $validated = $request->validate([
            'jenis'          => 'required|in:bulanan,semester1,semester2,tahunan',
            'periodeLabel'   => 'required|string|max:120',
            'narasi'         => 'required|string|max:200',
            'tahun'          => 'required|string|size:4',
            'namaTtd'        => 'nullable|string|max:120',
            'nipTtd'         => 'nullable|string|max:30',
            'pangkat'        => 'nullable|string|max:80',
            'tangkar'        => 'required|array|min:1',
            'lapor'          => 'required|array|min:1',
            'tangkarDetails' => 'nullable|array',
            'laporDetails'   => 'nullable|array',
        ]);

        $html = view('dashboard.com-recap.generate.g-pdf', $this->buildViewData($validated))->render();

        // Buat tmp dir jika belum ada
        $tmpDir = storage_path('app/mpdf-tmp');
        if (!is_dir($tmpDir)) {
            mkdir($tmpDir, 0755, true);
        }

        $mpdf = new \Mpdf\Mpdf([
            'mode'              => 'utf-8',
            'format'            => [215.9, 330.2], // F4/Folio
            'orientation'       => 'P',
            'margin_top'        => 30,
            'margin_right'      => 25.4,
            'margin_bottom'     => 28,
            'margin_left'       => 25.4,
            'margin_header'     => 12.5,
            'margin_footer'     => 6,
            'default_font'      => 'dejavuserif',
            'default_font_size' => 12,
            'tempDir'           => $tmpDir,
            'autoScriptToLang'  => false,
            'autoVietnamese'    => false,
            'autoArabic'        => false,
        ]);

        $mpdf->SetDirectionality('ltr');
        $mpdf->setAutoTopMargin = false;
        $mpdf->WriteHTML($html);

        $safeLabel = preg_replace('/[^a-zA-Z0-9\-]/', '-', strtoupper($validated['periodeLabel']));
        $filename  = 'Laporan-Pengaduan-' . $safeLabel . '.pdf';

        return response(
            $mpdf->Output($filename, \Mpdf\Output\Destination::STRING_RETURN),
            200,
            [
                'Content-Type'        => 'application/pdf',
                'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            ]
        );
    }

    /* ─────────────────────────────────────────────────────────────
     | Preview HTML (render g-word.blade.php)
     | POST /comp-recap/preview-word
     ──────────────────────────────────────────────────────────────*/
    public function previewWord(Request $request)
    {
        $validated = $request->validate([
            'jenis'          => 'required|in:bulanan,semester1,semester2,tahunan',
            'periodeLabel'   => 'required|string|max:120',
            'narasi'         => 'required|string|max:200',
            'tahun'          => 'required|string|size:4',
            'namaTtd'        => 'nullable|string|max:120',
            'nipTtd'         => 'nullable|string|max:30',
            'pangkat'        => 'nullable|string|max:80',
            'tangkar'        => 'required|array|min:1',
            'lapor'          => 'required|array|min:1',
            'tangkarDetails' => 'nullable|array',
            'laporDetails'   => 'nullable|array',
        ]);

        return view('dashboard.com-recap.generate.g-word', $this->buildViewData($validated));
    }

    /* ═════════════════════════════════════════════════════════════
     | LAPORAN WORD DINAMIS (data mentah Excel → agregasi otomatis → .docx)
     |
     |   POST /comp-recap/analyze        unggah Excel mentah, hitung agregasi, simpan hasil sementara
     |   POST /comp-recap/preview        data pratinjau (periode / pemetaan instansi dapat diubah)
     |   POST /comp-recap/download-word  bangun .docx dari hasil agregasi + template resmi
     ══════════════════════════════════════════════════════════════*/

    public const STORE_DIR = 'app/comp-recap';

    private const FILE_SLOTS = [
        'fileTangkar'      => ['max' => 262144, 'col' => 'file_tangkar',       'msg' => 'Unggah file pengaduan Tangkar.'],
        'fileRekapTangkar' => ['max' => 30720,  'col' => 'file_rekap_tangkar', 'msg' => 'Unggah file rekapitulasi Tangkar.'],
        'fileLapor'        => ['max' => 262144, 'col' => 'file_lapor',         'msg' => 'Unggah file pengaduan LAPOR!.'],
        'fileRekapLapor'   => ['max' => 30720,  'col' => 'file_rekap_lapor',   'msg' => 'Unggah file rekapitulasi LAPOR!.'],
    ];

    public function analyze(Request $request)
    {
        $request->validate([
            'bulan'       => 'required|integer|min:1|max:12',
            'prev_token'  => ['nullable', 'regex:/^[A-Za-z0-9]{40}$/'],
            'report_uuid' => 'nullable|uuid|exists:reports,uuid',
        ], [
            'bulan.required' => 'Pilih bulan laporan.',
        ]);

        [$existingPaths, $existingMeta] = $this->resolveExistingFiles(
            $request->input('prev_token'),
            $request->input('report_uuid')
        );

        $fileRules = [];
        $fileMsgs  = ['*.mimes' => 'Semua file harus berformat .xlsx.'];
        foreach (self::FILE_SLOTS as $slot => $cfg) {
            $hasExisting = isset($existingPaths[$slot]) && is_file($existingPaths[$slot]);
            $fileRules[$slot] = ($hasExisting ? 'nullable' : 'required') . '|file|mimes:xlsx|max:' . $cfg['max'];
            $fileMsgs[$slot . '.required'] = $cfg['msg'];
        }
        $request->validate($fileRules, $fileMsgs);

        @set_time_limit(0);
        @ini_set('memory_limit', '512M');

        $this->cleanup();
        $token  = Str::random(40);
        $dir    = storage_path(self::STORE_DIR);
        $tmpDir = $dir . '/tmp/' . $token;
        if (!is_dir($tmpDir)) {
            mkdir($tmpDir, 0755, true);
        }

        $paths     = [];
        $filesMeta = [];
        foreach (array_keys(self::FILE_SLOTS) as $slot) {
            $dest = $tmpDir . '/' . $slot . '.xlsx';
            if ($request->hasFile($slot)) {
                $uploaded = $request->file($slot);
                $filesMeta[$slot] = [
                    'name' => $uploaded->getClientOriginalName(),
                    'size' => (int) $uploaded->getSize(),
                ];
                $uploaded->move($tmpDir, $slot . '.xlsx');
            } else {
                copy($existingPaths[$slot], $dest);
                $filesMeta[$slot] = $existingMeta[$slot] ?? [
                    'name' => $slot . '.xlsx',
                    'size' => (int) filesize($dest),
                ];
            }
            $paths[$slot] = $dest;
        }

        $agg = new ComplaintAggregator();
        try {
            $t  = $agg->aggregate($paths['fileTangkar'], 'tangkar');
            $l  = $agg->aggregate($paths['fileLapor'], 'lapor');
            $rt = $agg->readRekapTangkar($paths['fileRekapTangkar']);
            $rl = $agg->readRekapLapor($paths['fileRekapLapor']);
        } catch (\Throwable $e) {
            File::deleteDirectory($tmpDir);
            return response()->json(['message' => $e->getMessage()], 422);
        }
        if (!$t['instansi'] || !$rt['rows']) {
            File::deleteDirectory($tmpDir);
            return response()->json(['message' => 'Data Tangkar atau rekap Tangkar kosong.'], 422);
        }

        // Periode = Januari s.d. bulan yang dipilih; tahun diambil dari data (rekap Tangkar / tanggal pengaduan).
        $tahun  = $this->detectYear($rt, $t);
        $period = TextHelper::buildPeriod('bulanan', (int) $request->input('bulan'), $tahun);

        // Kategori bertanda merah (Sheet 1) tidak ditampilkan di uraian & tabel kategori BAB III.
        $tangkarRaw = ComplaintAggregator::applyExclusions($t['instansi'], $t['red']);
        $laporRaw   = ComplaintAggregator::applyExclusions($l['instansi'], $l['red']);
        // Angka total/status mengikuti rekap; urutan instansi Tangkar mengikuti file rekap Tangkar.
        $tangkar = ComplaintAggregator::applyRekapTangkar($tangkarRaw, $rt['rows']);
        $lapor   = ComplaintAggregator::applyRekap($laporRaw, $rl['rows']);

        $warnings = $this->consistencyWarnings($period, $t, $l, $rt, $tangkarRaw, $laporRaw, $tangkar, $lapor);
        $meta = [
            'rowsTangkar'     => $t['rows'],
            'rowsLapor'       => $l['rows'],
            'sheetTangkar'    => $t['sheet'],
            'sheetLapor'      => $l['sheet'],
            'instansiTangkar' => count($tangkar),
            'instansiLapor'   => count($lapor),
            'rekapFrom'       => $rt['from'],
            'rekapTo'         => $rt['to'],
        ];

        file_put_contents($dir . '/' . $token . '.json', json_encode([
            'tangkar' => $tangkar, 'lapor' => $lapor, 'laporHasPct' => $rl['hasPct'], 'tahun' => $tahun,
            'warnings' => $warnings, 'files' => $filesMeta, 'meta' => $meta,
        ], JSON_UNESCAPED_UNICODE));

        return response()->json([
            'token'    => $token,
            'periode'  => $period['rentang'],
            'tahun'    => $tahun,
            'warnings' => $warnings,
            'files'    => $filesMeta,
            'meta'     => $meta,
        ]);
    }

    /**
     * Pemeriksaan kesamaan periode & keselarasan file rekap dengan file pengaduan.
     * @return string[]
     */
    private function consistencyWarnings(array $period, array $t, array $l, array $rt, array $tangkarRaw, array $laporRaw, array $tangkar, array $lapor): array
    {
        $w = [];

        // 1) periode: rentang tanggal pengaduan harus berada dalam rentang rekap
        if ($rt['from'] && $rt['to'] && $t['dateMin'] && ($t['dateMin'] < $rt['from'] || $t['dateMax'] > $rt['to'])) {
            $w[] = sprintf('PERIODE BERBEDA: tanggal pada file pengaduan Tangkar (%s s.d. %s) berada di luar rentang file rekap Tangkar (%s s.d. %s). Pastikan file rekap dan file pengaduan untuk periode yang sama.',
                $t['dateMin'], $t['dateMax'], $rt['from'], $rt['to']);
        }
        if ($rt['from'] && $rt['to'] && ($rt['from'] !== $period['from'] || $rt['to'] !== $period['to'])) {
            $w[] = sprintf('File rekap Tangkar mencakup %s s.d. %s, sedangkan periode laporan yang dipilih %s. Periksa kembali pilihan periode bila perlu.',
                $rt['from'], $rt['to'], $period['rentang']);
        }

        // 2) jumlah per instansi: data pengaduan vs rekap
        $cmp = function (string $nama, array $raw, array $final) use (&$w): void {
            $rawBy = [];
            foreach ($raw as $x) {
                $rawBy[$x['key']] = $x['total'];
            }
            $bad = [];
            $noRaw = 0;
            foreach ($final as $x) {
                if (!isset($rawBy[$x['key']])) {
                    $noRaw++;
                    continue;
                }
                if ($rawBy[$x['key']] !== $x['total']) {
                    $bad[] = sprintf('%s (rekap %d, pengaduan %d)', $x['name'], $x['total'], $rawBy[$x['key']]);
                }
            }
            $finalKeys = array_flip(array_column($final, 'key'));
            $dropped = count(array_filter(array_keys($rawBy), fn($k) => !isset($finalKeys[$k])));
            if ($bad) {
                $w[] = sprintf('%d instansi %s jumlah pengaduannya berbeda antara file rekap dan file pengaduan, mis. %s. Kemungkinan beda periode atau data belum sinkron.',
                    count($bad), $nama, implode('; ', array_slice($bad, 0, 3)));
            }
            if ($noRaw) {
                $w[] = "$noRaw instansi $nama ada di rekap tetapi tidak ada di file pengaduan (tabel kategorinya kosong).";
            }
            if ($dropped) {
                $w[] = "$dropped instansi $nama ada di file pengaduan tetapi tidak ada di rekap, sehingga tidak ditampilkan.";
            }
        };
        $cmp('Tangkar', $tangkarRaw, $tangkar);
        $cmp('LAPOR!', $laporRaw, $lapor);

        // 3) kategori vs total (setelah kategori merah dibuang)
        foreach (['Tangkar' => $tangkar, 'LAPOR!' => $lapor] as $nama => $list) {
            $diff = 0;
            foreach ($list as $x) {
                if ($x['cats'] && array_sum(array_column($x['cats'], 1)) !== $x['total']) {
                    $diff++;
                }
            }
            if ($diff) {
                $w[] = "$diff instansi $nama memiliki jumlah kategori (di luar yang bertanda merah) yang tidak sama dengan total rekap; narasi memakai total rekap, tabel kategori memakai jumlah kategori.";
            }
        }

        // 4) informasi
        $nT = array_sum(array_map(fn($x) => count($x['catsRed'] ?? []), $tangkarRaw));
        $nL = array_sum(array_map(fn($x) => count($x['catsRed'] ?? []), $laporRaw));
        if ($nT || $nL) {
            $w[] = "Kategori bertanda merah di Sheet 1 tidak ditampilkan di BAB III (Tangkar: $nT, LAPOR!: $nL kategori).";
        }
        if (!empty($l['excluded'])) {
            $w[] = 'Baris LAPOR! tanpa nama instansi tidak dihitung: ' . array_sum($l['excluded']) . ' baris.';
        }
        return $w;
    }

    public function preview(Request $request)
    {
        $v = $this->validateGenerate($request);
        [$d, $stored] = $this->assemble($v);

        return response()->json($this->formatPreviewResponse($d, $stored, new ReportAssembler()));
    }

    /**
     * Siapkan data awal halaman Edit untuk laporan yang dipilih.
     */
    public function buildEditData(Report $report): array
    {
        $report->load('dropExcel');

        $base = [
            'reportUuid'  => $report->uuid,
            'namaLaporan' => $report->name,
            'bulan'       => $report->bulan,
            'namaTtd'     => $report->nama_ttd,
            'nipTtd'      => $report->nip_ttd,
            'pangkat'     => $report->pangkat,
            'bulanTtd'    => $report->bulan_ttd,
            'mapping'     => $report->mapping ?? [],
            'files'       => [],
            'hasSavedData'=> false,
        ];

        [$existingPaths, $filesMeta] = $this->resolveExistingFiles(null, $report->uuid);
        $hasAllFiles = count($existingPaths) === count(self::FILE_SLOTS);
        if (!$hasAllFiles || !$report->bulan) {
            return $base;
        }

        $analysisFile = storage_path(self::STORE_DIR . '/reports/' . $report->uuid . '/analysis.json');
        $stored = is_file($analysisFile) ? json_decode(file_get_contents($analysisFile), true) : null;
        if (!is_array($stored) || empty($stored['tangkar'])) {
            return $base;
        }

        $this->cleanup();
        $token = Str::random(40);
        $dir   = storage_path(self::STORE_DIR);
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        $stored['files'] = $filesMeta;
        file_put_contents($dir . '/' . $token . '.json', json_encode($stored, JSON_UNESCAPED_UNICODE));

        $asm    = new ReportAssembler();
        $alias  = $this->mergedAliases($report->mapping ?? []);
        $period = TextHelper::buildPeriod('bulanan', (int) $report->bulan, (string) ($stored['tahun'] ?? $report->tahun ?? date('Y')));
        $d      = $asm->assemble($stored, $alias, $period);
        $pv     = $this->formatPreviewResponse($d, $stored, $asm);

        return array_merge($base, $pv, [
            'hasSavedData' => true,
            'token'        => $token,
            'files'        => $filesMeta,
            'analysis'     => [
                'periode'  => $period['rentang'],
                'tahun'    => $stored['tahun'] ?? $report->tahun,
                'warnings' => $stored['warnings'] ?? [],
                'meta'     => [
                    'rowsTangkar'     => $stored['meta']['rowsTangkar'] ?? 0,
                    'rowsLapor'       => $stored['meta']['rowsLapor'] ?? 0,
                    'instansiTangkar' => count($stored['tangkar'] ?? []),
                    'instansiLapor'   => count($stored['lapor'] ?? []),
                ],
            ],
        ]);
    }

    public function downloadWord(Request $request)
    {
        $v = $this->validateGenerate($request);
        @set_time_limit(0);
        [$d, $stored] = $this->assemble($v);

        // simpan pilihan pemetaan agar bulan berikutnya otomatis
        $names = [];
        foreach ($d['unmatched'] as $u) {
            $names[$u['key']] = $u['name'];
        }
        foreach ($d['lapor'] as $u) {
            $names[$u['key']] = $u['name'];
        }
        $tnames = [];
        foreach ($stored['tangkar'] as $t) {
            $tnames[$t['key']] = $t['name'];
        }
        foreach ($v['mapping'] as $laporKey => $tangkarKey) {
            if (!isset($names[$laporKey])) {
                continue;
            }
            $tangkarKey = $tangkarKey === '' ? null : $tangkarKey;
            if ($tangkarKey !== null && !isset($tnames[$tangkarKey])) {
                continue;
            }
            InstansiAlias::updateOrCreate(['lapor_key' => $laporKey], [
                'lapor_name'  => $names[$laporKey],
                'tangkar_key' => $tangkarKey,
                'tangkar_name' => $tangkarKey !== null ? $tnames[$tangkarKey] : null,
            ]);
        }

        $cfg = [
            'nama_ttd'  => $v['namaTtd'] ?? 'POLTAK S.M.L. TORUAN S.STP., MM',
            'nip'       => $v['nipTtd'] ?? '19760726 199603 1 003',
            'pangkat'   => $v['pangkat'] ?? 'Pembina Tingkat I',
            'bulan_ttd' => $v['bulanTtd'] ?? (TextHelper::BULAN[(int) date('n')] . ' ' . date('Y')),
            'update_fields' => false, // tanpa dialog "update fields" saat dokumen dibuka
        ];

        try {
            $tmp = (new DocxReportBuilder())->build(DocxReportBuilder::templatePath(), $d, $cfg);
        } catch (\Throwable $e) {
            report($e);
            return response()->json(['message' => 'Gagal membuat laporan: ' . $e->getMessage()], 500);
        }

        $reportData = [
            'name'      => $v['namaLaporan'] ?? ('Laporan Pengaduan ' . $d['periode']['narasi']),
            'bulan'     => (int) $v['bulan'],
            'tahun'     => (string) ($stored['tahun'] ?? date('Y')),
            'nama_ttd'  => $cfg['nama_ttd'],
            'nip_ttd'   => $cfg['nip'],
            'pangkat'   => $cfg['pangkat'],
            'bulan_ttd' => $cfg['bulan_ttd'],
            'mapping'   => $v['mapping'],
        ];

        if (!empty($v['reportUuid'])) {
            $report = Report::where('uuid', $v['reportUuid'])->firstOrFail();
            if ($report->user_id === null) {
                $reportData['user_id'] = auth()->id();
            }
            $report->update($reportData);
        } else {
            $reportData['user_id'] = auth()->id();
            $report = Report::create($reportData);
        }

        $this->persistReportFiles($report, $v['token'], $stored);

        $filename = 'Laporan-Pengaduan-' . preg_replace('/[^a-zA-Z0-9\-]/', '-', $d['periode']['header']) . '.docx';
        return response()->download($tmp, $filename, [
            'Content-Type'  => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'X-Report-Uuid' => $report->uuid,
        ])->deleteFileAfterSend(true);
    }

    private function validateGenerate(Request $request): array
    {
        $v = $request->validate([
            'token'       => ['required', 'regex:/^[A-Za-z0-9]{40}$/'],
            'bulan'       => 'required|integer|min:1|max:12',
            'reportUuid'  => 'nullable|uuid|exists:reports,uuid',
            'namaLaporan' => 'nullable|string|max:120',
            'namaTtd'     => 'nullable|string|max:120',
            'nipTtd'      => 'nullable|string|max:30',
            'pangkat'     => 'nullable|string|max:80',
            'bulanTtd'    => 'nullable|string|max:40',
            'mapping'     => 'nullable|array',
        ]);
        // Kunci mapping = nama instansi (bisa mengandung titik/koma), jadi TIDAK divalidasi dengan aturan wildcard
        // "mapping.*" (Laravel menganggap titik sebagai pemisah bersarang). Dirapikan manual di sini.
        $map = [];
        foreach (($v['mapping'] ?? []) as $k => $val) {
            $map[(string) $k] = (is_string($val) && $val !== '') ? mb_substr($val, 0, 300) : null;
        }
        $v['mapping'] = $map;
        return $v;
    }

    /** @return array{0:array,1:array} [model laporan, data tersimpan] */
    private function assemble(array $v): array
    {
        $file = storage_path(self::STORE_DIR . '/' . $v['token'] . '.json');
        if (!is_file($file)) {
            abort(response()->json(['message' => 'Sesi data kedaluwarsa. Unggah ulang file Excel.'], 410));
        }
        $stored = json_decode(file_get_contents($file), true);

        $alias  = $this->mergedAliases($v['mapping']);
        $period = TextHelper::buildPeriod('bulanan', (int) $v['bulan'], (string) ($stored['tahun'] ?? date('Y')));
        return [(new ReportAssembler())->assemble($stored, $alias, $period), $stored];
    }

    private function mergedAliases(array $overrides): array
    {
        $alias = InstansiAlias::query()->pluck('tangkar_key', 'lapor_key')->all();
        foreach ($overrides as $laporKey => $tangkarKey) {
            $alias[$laporKey] = $tangkarKey === '' ? null : $tangkarKey;
        }
        return $alias;
    }

    private function formatPreviewResponse(array $d, array $stored, ReportAssembler $asm): array
    {
        return [
            'preview'   => $asm->preview($d),
            'unmatched' => [],
            'options'   => [],
            'totals'    => $d['totals'],
        ];
    }

    /**
     * Cari file Excel tersimpan dari sesi sebelumnya (prev_token) atau dari riwayat laporan (report_uuid).
     * @return array{0:array<string,string>,1:array<string,array{name:string,size:int}>}
     */
    private function resolveExistingFiles(?string $prevToken, ?string $reportUuid): array
    {
        $paths = [];
        $meta  = [];

        if ($prevToken) {
            $jsonFile = storage_path(self::STORE_DIR . '/' . $prevToken . '.json');
            $stored   = is_file($jsonFile) ? json_decode(file_get_contents($jsonFile), true) : null;
            $tmpDir   = storage_path(self::STORE_DIR . '/tmp/' . $prevToken);
            foreach (array_keys(self::FILE_SLOTS) as $slot) {
                $p = $tmpDir . '/' . $slot . '.xlsx';
                if (is_file($p)) {
                    $paths[$slot] = $p;
                    $meta[$slot]  = $stored['files'][$slot] ?? ['name' => $slot . '.xlsx', 'size' => (int) filesize($p)];
                }
            }
        }

        if ($reportUuid) {
            $report = Report::with('dropExcel')->where('uuid', $reportUuid)->first();
            $drop   = $report?->dropExcel;
            if ($drop) {
                foreach (self::FILE_SLOTS as $slot => $cfg) {
                    if (isset($paths[$slot])) {
                        continue;
                    }
                    $rel = $drop->{$cfg['col']} ?? null;
                    $abs = $rel ? storage_path('app/' . $rel) : null;
                    if ($abs && is_file($abs)) {
                        $paths[$slot] = $abs;
                        $meta[$slot]  = $drop->files_meta[$slot] ?? ['name' => basename($abs), 'size' => (int) filesize($abs)];
                    }
                }
            }
        }

        return [$paths, $meta];
    }

    private function persistReportFiles(Report $report, string $token, array $stored): void
    {
        $relDir = 'comp-recap/reports/' . $report->uuid;
        $absDir = storage_path('app/' . $relDir);
        if (!is_dir($absDir)) {
            mkdir($absDir, 0755, true);
        }

        $tmpDir    = storage_path(self::STORE_DIR . '/tmp/' . $token);
        $dropData  = [];
        $filesMeta = $stored['files'] ?? [];
        $existing  = $report->dropExcel;

        foreach (self::FILE_SLOTS as $slot => $cfg) {
            $destRel = $relDir . '/' . $slot . '.xlsx';
            $destAbs = $absDir . '/' . $slot . '.xlsx';
            $srcTmp  = $tmpDir . '/' . $slot . '.xlsx';
            if (is_file($srcTmp)) {
                copy($srcTmp, $destAbs);
            }
            if (is_file($destAbs)) {
                $dropData[$cfg['col']] = $destRel;
                if (!isset($filesMeta[$slot])) {
                    $filesMeta[$slot] = $existing?->files_meta[$slot] ?? [
                        'name' => $slot . '.xlsx',
                        'size' => (int) filesize($destAbs),
                    ];
                }
            }
        }

        $stored['files'] = $filesMeta;
        file_put_contents($absDir . '/analysis.json', json_encode($stored, JSON_UNESCAPED_UNICODE));

        $dropData['files_meta'] = $filesMeta;
        DropExcel::updateOrCreate(['report_id' => $report->id], $dropData);
    }

    /** Tahun laporan: dari rekap Tangkar (akhir lalu awal rentang), lalu tanggal pengaduan, terakhir tahun berjalan. */
    private function detectYear(array $rt, array $t): string
    {
        foreach ([$rt['to'] ?? null, $rt['from'] ?? null, $t['dateMax'] ?? null, $t['dateMin'] ?? null] as $d) {
            if (is_string($d) && preg_match('/^(\d{4})-/', $d, $m) === 1) {
                return $m[1];
            }
        }
        return date('Y');
    }

    /** Hapus hasil sementara > 1 hari. */
    private function cleanup(): void
    {
        $cutoff = time() - 86400;
        foreach (glob(storage_path(self::STORE_DIR . '/*.json')) ?: [] as $f) {
            if (filemtime($f) < $cutoff) {
                @unlink($f);
            }
        }
        foreach (glob(storage_path(self::STORE_DIR . '/tmp/*'), GLOB_ONLYDIR) ?: [] as $d) {
            if (filemtime($d) < $cutoff) {
                File::deleteDirectory($d);
            }
        }
    }


    /* ── Build data untuk blade template ────────────────────────*/
    private function buildViewData(array $v): array
    {
        $tangkar        = $v['tangkar'];
        $lapor          = $v['lapor'];
        $tangkarDetails = $v['tangkarDetails'] ?? [];
        $laporDetails   = $v['laporDetails']   ?? [];

        $totalTangkar    = (int) array_sum(array_column($tangkar, 'total'));
        $menungguTangkar = (int) array_sum(array_column($tangkar, 'menunggu'));
        $totalLapor      = (int) array_sum(array_column($lapor,   'total'));
        $prosesLapor     = (int) array_sum(array_column($lapor,   'proses'));

        return [
            'periodeLabel'   => strtoupper($v['periodeLabel']),
            'narasi'         => $v['narasi'],
            'tahun'          => $v['tahun'],
            'namaTtd'        => $v['namaTtd']  ?? 'POLTAK S.M.L. TORUAN S.STP., MM',
            'nipTtd'         => $v['nipTtd']   ?? '19760726 199603 1 003',
            'pangkat'        => $v['pangkat']  ?? 'Pembina Tingkat I',
            'tangkar'        => $tangkar,
            'lapor'          => $lapor,
            'top10Tangkar'   => array_slice($tangkar, 0, 10),
            'top10Lapor'     => array_slice($lapor,   0, 10),
            'tangkarDetails' => $tangkarDetails,
            'laporDetails'   => $laporDetails,
            'totalTangkar'   => $totalTangkar,
            'totalLapor'     => $totalLapor,
            'menungguTangkar'=> $menungguTangkar,
            'prosesLapor'    => $prosesLapor,
            'waitTangkar'    => array_values(array_filter($tangkar, fn($r) => (int)($r['menunggu'] ?? 0) > 0)),
            'prosesLapList'  => array_values(array_filter($lapor,   fn($r) => (int)($r['proses']   ?? 0) > 0)),
            'terbilang'      => fn(int $n) => self::terbilang($n),
        ];
    }

    /* ── Terbilang ──────────────────────────────────────────────*/
    private static function terbilang(int $n): string
    {
        if ($n === 0) return 'Nol';
        $satuan = ['', 'Satu', 'Dua', 'Tiga', 'Empat', 'Lima', 'Enam', 'Tujuh', 'Delapan', 'Sembilan',
                   'Sepuluh', 'Sebelas', 'Dua Belas', 'Tiga Belas', 'Empat Belas', 'Lima Belas',
                   'Enam Belas', 'Tujuh Belas', 'Delapan Belas', 'Sembilan Belas'];
        $ber = function (int $x) use (&$ber, $satuan): string {
            if ($x < 20) return $satuan[$x];
            if ($x < 100) {
                $t = ['','','Dua Puluh','Tiga Puluh','Empat Puluh','Lima Puluh',
                      'Enam Puluh','Tujuh Puluh','Delapan Puluh','Sembilan Puluh'];
                return $t[intdiv($x, 10)] . ($x % 10 ? ' ' . $satuan[$x % 10] : '');
            }
            if ($x < 1000) {
                $h = intdiv($x, 100);
                return ($h === 1 ? 'Seratus' : $satuan[$h] . ' Ratus') . ($x % 100 ? ' ' . $ber($x % 100) : '');
            }
            if ($x < 1_000_000) {
                $r = intdiv($x, 1000);
                return ($r === 1 ? 'Seribu' : $ber($r) . ' Ribu') . ($x % 1000 ? ' ' . $ber($x % 1000) : '');
            }
            if ($x < 1_000_000_000) {
                $jt = intdiv($x, 1_000_000);
                return $ber($jt) . ' Juta' . ($x % 1_000_000 ? ' ' . $ber($x % 1_000_000) : '');
            }
            return (string) $x;
        };
        return $ber($n);
    }

    /* ── Nama bulan (Bahasa Indonesia) ───────────────────────────*/
    private static function bulanIndo(int $n): string
    {
        $bulan = [
            1  => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
            'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
        ];
        return $bulan[$n] ?? '';
    }
}
