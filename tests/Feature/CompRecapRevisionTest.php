<?php

namespace Tests\Feature;

use App\Models\Report;
use App\Models\User;
use App\Services\CompRecap\DocxReportBuilder;
use App\Services\CompRecap\ReportAssembler;
use App\Services\CompRecap\TextHelper;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;
use ZipArchive;

class CompRecapRevisionTest extends TestCase
{
    use RefreshDatabase;

    private array $tempPaths = [];
    private array $createdReportDirs = [];

    protected function tearDown(): void
    {
        foreach ($this->tempPaths as $path) {
            if (is_file($path)) {
                @unlink($path);
            }
        }
        foreach ($this->createdReportDirs as $dir) {
            if (is_dir($dir)) {
                File::deleteDirectory($dir);
            }
        }
        parent::tearDown();
    }

    public function test_bab1_status_tables_sort_descending_in_preview_and_docx(): void
    {
        $tangkar = [
            ['key' => 'dinas pupr', 'name' => 'DINAS PEKERJAAN UMUM DAN PENATAAN RUANG', 'total' => 5, 'menunggu' => 1, 'proses' => 2, 'selesai' => 2, 'cats' => [['Jalan', 5]]],
            ['key' => 'dinas perhubungan', 'name' => 'DINAS PERHUBUNGAN', 'total' => 8, 'menunggu' => 3, 'proses' => 1, 'selesai' => 4, 'cats' => [['Parkir', 8]]],
            ['key' => 'polres karawang', 'name' => 'POLRES KARAWANG', 'total' => 120, 'menunggu' => 111, 'proses' => 5, 'selesai' => 4, 'cats' => [['Lalu Lintas', 120]]],
            ['key' => 'dinas sosial', 'name' => 'DINAS SOSIAL', 'total' => 20, 'menunggu' => 13, 'proses' => 4, 'selesai' => 3, 'cats' => [['Bantuan', 20]]],
        ];
        $lapor = [
            ['key' => 'dinas perhubungan', 'name' => 'DINAS PERHUBUNGAN', 'total' => 4, 'menunggu' => 1, 'proses' => 1, 'selesai' => 2, 'cats' => [['Parkir', 4]]],
            ['key' => 'polres karawang', 'name' => 'POLRES KARAWANG', 'total' => 10, 'menunggu' => 6, 'proses' => 3, 'selesai' => 1, 'cats' => [['Keamanan', 10]]],
        ];

        $period = TextHelper::buildPeriod('bulanan', 10, '2026');
        $d = (new ReportAssembler())->assemble([
            'tangkar' => $tangkar,
            'lapor' => $lapor,
            'laporHasPct' => true,
        ], [], $period);

        $preview = (new ReportAssembler())->preview($d);
        $tables = $preview['bab1']['tables'];

        // Tabel 1: Menunggu Tangkar
        $this->assertSame('POLRES KARAWANG', $tables[0]['rows'][0][0]);
        $this->assertSame(111, $tables[0]['rows'][0][1]);
        $this->assertSame('DINAS SOSIAL', $tables[0]['rows'][1][0]);
        $this->assertSame(13, $tables[0]['rows'][1][1]);
        $this->assertSame('DINAS PERHUBUNGAN', $tables[0]['rows'][2][0]);
        $this->assertSame('DINAS PEKERJAAN UMUM DAN PENATAAN RUANG', $tables[0]['rows'][3][0]);

        // Tabel 2: Menunggu LAPOR!
        $this->assertSame('POLRES KARAWANG', $tables[1]['rows'][0][0]);
        $this->assertSame(6, $tables[1]['rows'][0][1]);

        // Tabel 3: Proses Tangkar
        $this->assertSame('POLRES KARAWANG', $tables[2]['rows'][0][0]);
        $this->assertSame(5, $tables[2]['rows'][0][1]);
        $this->assertSame('DINAS SOSIAL', $tables[2]['rows'][1][0]);
        $this->assertSame(4, $tables[2]['rows'][1][1]);

        // Tabel 4: Proses LAPOR!
        $this->assertSame('POLRES KARAWANG', $tables[3]['rows'][0][0]);
        $this->assertSame(3, $tables[3]['rows'][0][1]);

        // Verifikasi urutan yang sama di .docx
        $docxPath = (new DocxReportBuilder())->build(storage_path('app/laporan-template.docx'), $d, [
            'nama_ttd' => 'TEST TTD',
            'nip' => '12345',
            'pangkat' => 'Pembina',
            'bulan_ttd' => 'Oktober 2026',
            'update_fields' => false,
        ]);
        $this->tempPaths[] = $docxPath;

        $zip = new ZipArchive();
        $this->assertTrue($zip->open($docxPath) === true);
        $docXml = $zip->getFromName('word/document.xml');
        $zip->close();

        // Di Tabel 1 DOCX, POLRES KARAWANG (111) harus muncul sebelum DINAS SOSIAL (13) dan DINAS PEKERJAAN UMUM (1)
        $posPolres = strpos($docXml, 'POLRES KARAWANG');
        $posSosial = strpos($docXml, 'DINAS SOSIAL');
        $posPupr = strpos($docXml, 'DINAS PEKERJAAN UMUM DAN PENATAAN RUANG');
        $this->assertNotFalse($posPolres);
        $this->assertNotFalse($posSosial);
        $this->assertNotFalse($posPupr);
        $this->assertLessThan($posSosial, $posPolres);
        $this->assertLessThan($posPupr, $posSosial);

        // Peraturan Bupati Karawang Nomor 88 Tahun 2025 tetap statis (tidak menjadi 2026)
        $this->assertSame(2, substr_count($docXml, 'Peraturan Bupati Karawang Nomor 88 Tahun 2025'));
        $this->assertStringNotContainsString('Peraturan Bupati Karawang Nomor 88 Tahun 2026', $docXml);

        // Kolom persentase lampiran Tangkar & SP4N LAPOR! menggunakan tanda %
        $this->assertStringEndsWith('%', $preview['lampiran']['tangkar'][0][5]);
        $this->assertStringEndsWith('%', $preview['lampiran']['lapor'][0][5]);
        $this->assertStringEndsWith('%', $preview['lampiran']['totalTangkar'][4]);
        $this->assertStringEndsWith('%', $preview['lampiran']['totalLapor'][4]);
        $this->assertStringContainsString('40%', $docXml);
        $this->assertStringContainsString('10%', $docXml);
    }

    public function test_history_edit_flow_persists_files_allows_single_file_replacement_and_updates_same_report(): void
    {
        $user = User::factory()->create(['role' => 'admin', 'username' => 'admin_test']);
        $this->actingAs($user);

        // 1. Buat laporan awal lewat alur analyze -> preview -> download-word
        $files = $this->createSampleExcelUploads([
            ['DINAS PEKERJAAN UMUM DAN PENATAAN RUANG', 5, 1, 2, 2],
            ['DINAS PERHUBUNGAN', 8, 3, 1, 4],
            ['POLRES KARAWANG', 120, 111, 5, 4],
            ['DINAS SOSIAL', 20, 13, 4, 3],
        ]);

        $analyzeRes = $this->postJson(route('comp-recap.analyze'), [
            'bulan' => 10,
            'fileTangkar' => $files['fileTangkar'],
            'fileRekapTangkar' => $files['fileRekapTangkar'],
            'fileLapor' => $files['fileLapor'],
            'fileRekapLapor' => $files['fileRekapLapor'],
        ]);
        $analyzeRes->assertOk()->assertJsonStructure(['token', 'periode', 'files', 'meta']);
        $token = $analyzeRes->json('token');

        $previewRes = $this->postJson(route('comp-recap.preview'), [
            'token' => $token,
            'bulan' => 10,
            'namaLaporan' => 'Laporan Oktober 2026',
        ]);
        $previewRes->assertOk();
        $this->assertSame('POLRES KARAWANG', $previewRes->json('preview.bab1.tables.0.rows.0.0'));
        $this->assertSame(111, $previewRes->json('preview.bab1.tables.0.rows.0.1'));

        $downloadRes = $this->post(route('comp-recap.download-word'), [
            'token' => $token,
            'bulan' => 10,
            'namaLaporan' => 'Laporan Oktober 2026',
            'namaTtd' => 'POLTAK TEST',
            'nipTtd' => '19760726',
            'pangkat' => 'Pembina',
            'bulanTtd' => 'Oktober 2026',
        ]);
        $downloadRes->assertOk();

        $report = Report::with('dropExcel')->first();
        $this->assertNotNull($report);
        $this->assertSame('Laporan Oktober 2026', $report->name);
        $this->assertSame(10, $report->bulan);
        $this->assertNotNull($report->dropExcel);
        $this->createdReportDirs[] = storage_path('app/comp-recap/reports/' . $report->uuid);

        // 2. Halaman index memakai tombol pensil Edit, dan route show mengarah ke edit
        $indexRes = $this->get(route('comp-recap.index'));
        $indexRes->assertOk();
        $indexRes->assertSee('fa-pen', false);
        $indexRes->assertDontSee('fa-eye', false);
        $indexRes->assertSee(route('comp-recap.edit', $report->uuid), false);

        $this->get(route('comp-recap.show', $report->uuid))
            ->assertRedirect(route('comp-recap.edit', $report->uuid));

        // 3. Buka halaman Edit: periode, 4 file, tombol Simpan Perubahan, dan pratinjau langsung tersedia
        $editRes = $this->get(route('comp-recap.edit', $report->uuid));
        $editRes->assertOk();
        $editRes->assertSee('Edit Laporan Word');
        $editRes->assertSee('Simpan Perubahan &amp; Unduh Word', false);
        $editData = $editRes->viewData('editData');
        $this->assertTrue($editData['hasSavedData']);
        $this->assertSame(10, $editData['bulan']);
        $this->assertCount(4, $editData['files']);
        $this->assertSame('POLRES KARAWANG', $editData['preview']['bab1']['tables'][0]['rows'][0][0]);

        // 4. Ganti HANYA 1 file (fileRekapTangkar), lalu analyze -> preview -> download-word (update entri yang sama)
        $newRekapTangkar = $this->makeRekapTangkarUpload([
            ['DINAS PEKERJAAN UMUM DAN PENATAAN RUANG', 5, 1, 2, 2],
            ['DINAS PERHUBUNGAN', 8, 3, 1, 4],
            ['POLRES KARAWANG', 120, 111, 5, 4],
            ['DINAS SOSIAL', 260, 250, 4, 6],
        ], 'rekap-tangkar-baru.xlsx');

        $reAnalyzeRes = $this->postJson(route('comp-recap.analyze'), [
            'bulan' => 11,
            'report_uuid' => $report->uuid,
            'prev_token' => $editData['token'],
            'fileRekapTangkar' => $newRekapTangkar,
        ]);
        $reAnalyzeRes->assertOk();
        $newToken = $reAnalyzeRes->json('token');
        $this->assertSame('rekap-tangkar-baru.xlsx', $reAnalyzeRes->json('files.fileRekapTangkar.name'));

        $rePreviewRes = $this->postJson(route('comp-recap.preview'), [
            'token' => $newToken,
            'bulan' => 11,
            'reportUuid' => $report->uuid,
            'namaLaporan' => 'Laporan November 2026 Revisi',
        ]);
        $rePreviewRes->assertOk();
        $this->assertSame('DINAS SOSIAL', $rePreviewRes->json('preview.bab1.tables.0.rows.0.0'));
        $this->assertSame(250, $rePreviewRes->json('preview.bab1.tables.0.rows.0.1'));

        $reDownloadRes = $this->post(route('comp-recap.download-word'), [
            'token' => $newToken,
            'bulan' => 11,
            'reportUuid' => $report->uuid,
            'namaLaporan' => 'Laporan November 2026 Revisi',
            'namaTtd' => 'POLTAK REVISI',
        ]);
        $reDownloadRes->assertOk();

        $this->assertSame(1, Report::count());
        $report->refresh();
        $this->assertSame('Laporan November 2026 Revisi', $report->name);
        $this->assertSame(11, $report->bulan);
        $this->assertSame('POLTAK REVISI', $report->nama_ttd);
        $this->assertSame('rekap-tangkar-baru.xlsx', $report->dropExcel->files_meta['fileRekapTangkar']['name']);

        // 5. Riwayat lama tanpa file tersimpan tetap bisa dibuka tanpa error
        $legacy = Report::create([
            'name' => 'oktober',
            'user_id' => $user->id,
        ]);
        $legacyRes = $this->get(route('comp-recap.edit', $legacy->uuid));
        $legacyRes->assertOk();
        $legacyData = $legacyRes->viewData('editData');
        $this->assertFalse($legacyData['hasSavedData']);
        $this->assertSame('oktober', $legacyData['namaLaporan']);

        // 6. Hapus laporan juga menghapus direktori file tersimpan
        $reportDir = storage_path('app/comp-recap/reports/' . $report->uuid);
        $this->assertDirectoryExists($reportDir);
        $this->delete(route('comp-recap.destroy', $report->uuid))
            ->assertRedirect(route('comp-recap.index'));
        $this->assertDirectoryDoesNotExist($reportDir);
    }

    private function createSampleExcelUploads(array $tangkarRekapRows): array
    {
        $tangkarRawRows = [];
        foreach ($tangkarRekapRows as [$opd, $total, $menunggu, $proses, $selesai]) {
            $tangkarRawRows[] = ['2026-10-05', 'Pelayanan', $opd, 'Selesai'];
        }
        $laporRawRows = [
            ['2026-10-06', 'Keamanan', 'Menunggu', 'POLRES KARAWANG'],
            ['2026-10-07', 'Parkir', 'Proses', 'DINAS PERHUBUNGAN'],
        ];
        $laporRekapRows = [
            ['DINAS PERHUBUNGAN', 4, 1, 1, 2, 50],
            ['POLRES KARAWANG', 10, 6, 3, 1, 10],
        ];

        return [
            'fileTangkar' => $this->makeXlsxUpload(
                'tangkar.xlsx',
                ['Tanggal Pengaduan', 'Kategori', 'Unit Organisasi', 'Status'],
                $tangkarRawRows
            ),
            'fileRekapTangkar' => $this->makeRekapTangkarUpload($tangkarRekapRows, 'rekap-tangkar.xlsx'),
            'fileLapor' => $this->makeXlsxUpload(
                'lapor.xlsx',
                ['Tanggal Laporan Masuk', 'Kategori Laporan', 'Status Detail', 'Instansi Terdisposisi'],
                $laporRawRows
            ),
            'fileRekapLapor' => $this->makeXlsxUpload(
                'rekap-lapor.xlsx',
                ['No', 'Unit Kerja', 'Total', 'Belum Ditindaklanjuti', 'Proses', 'Selesai', '%'],
                array_map(fn($r, $i) => array_merge([$i + 1], $r), $laporRekapRows, array_keys($laporRekapRows))
            ),
        ];
    }

    private function makeRekapTangkarUpload(array $rows, string $filename): UploadedFile
    {
        $numbered = array_map(fn($r, $i) => array_merge([$i + 1], $r), $rows, array_keys($rows));
        return $this->makeXlsxUpload(
            $filename,
            ['No', 'OPD', 'Total', 'Menunggu', 'Proses', 'Selesai'],
            $numbered,
            'Rekapitulasi Pengaduan 2026-01-01 - 2026-10-31'
        );
    }

    private function makeXlsxUpload(string $filename, array $headers, array $rows, ?string $titleRow = null): UploadedFile
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $r = 1;
        if ($titleRow !== null) {
            $sheet->setCellValue([1, $r++], $titleRow);
        }
        foreach ($headers as $c => $h) {
            $sheet->setCellValue([$c + 1, $r], $h);
        }
        $r++;
        foreach ($rows as $row) {
            foreach ($row as $c => $val) {
                $sheet->setCellValue([$c + 1, $r], $val);
            }
            $r++;
        }

        $tmp = tempnam(sys_get_temp_dir(), 'xlsx_') . '.xlsx';
        $this->tempPaths[] = $tmp;
        (new Xlsx($spreadsheet))->save($tmp);

        return new UploadedFile($tmp, $filename, 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);
    }
}
