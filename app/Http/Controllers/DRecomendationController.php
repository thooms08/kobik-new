<?php

namespace App\Http\Controllers;

use App\Models\Recomendation;
use App\Models\Dear;
use App\Models\Issue;
use App\Models\RComunication;
use App\Models\RInstation;
use App\Models\RSource;
use App\Models\RTittle;
use App\Models\DocumentBundle;
use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Mpdf\Mpdf;

class DRecomendationController extends Controller
{
    private const EAGER = [
        'dears',
        'issues.r_instations',
        'issues.r_tittles.r_source',
        'issues.comunications',
    ];

    private function validationRules(): array
    {
        return [
            'reference_number'                      => 'required|string|max:255',
            'letter_date'                           => 'required|date',
            'domination'                            => 'required|string',
            'conclusion'                            => 'required|string',
            'dears'                                 => 'required|array|min:1',
            'dears.*'                               => 'required|string|max:255',
            'issues'                                => 'required|array|min:1',
            'issues.*.category'                     => 'required|string|max:255',
            'issues.*.number_of_complaints'         => 'required|integer|min:1',
            'issues.*.r_instations'                 => 'required|array|min:1',
            'issues.*.r_instations.*'               => 'required|string|max:255',
            'issues.*.comunications'                => 'required|array|min:1',
            'issues.*.comunications.*'              => 'required|string',
            'issues.*.r_tittles'                    => 'nullable|array',
            'issues.*.r_tittles.*.tanggal'          => 'required_with:issues.*.r_tittles.*.long_tittle,issues.*.r_tittles.*.source,issues.*.r_tittles.*.url|nullable|date',
            'issues.*.r_tittles.*.long_tittle'      => 'nullable|string',
            'issues.*.r_tittles.*.source'           => 'nullable|in:instagram,tiktok,facebook,x,youtube,threads,other',
            'issues.*.r_tittles.*.other_name'       => 'nullable|string|max:100',
            'issues.*.r_tittles.*.url'              => 'nullable|url',
        ];
    }

    private function validationMessages(): array
    {
        return [
            'reference_number.required'              => 'Nomor surat wajib diisi.',
            'letter_date.required'                   => 'Tanggal surat wajib diisi.',
            'letter_date.date'                       => 'Format tanggal surat tidak valid.',
            'domination.required'                    => 'Kolom dominasi wajib diisi.',
            'conclusion.required'                    => 'Kesimpulan dan penutup wajib diisi.',
            'dears.required'                         => 'Minimal satu penerima wajib diisi.',
            'dears.*.required'                       => 'Nama penerima tidak boleh kosong.',
            'issues.required'                        => 'Minimal satu isu wajib diisi.',
            'issues.*.category.required'             => 'Kategori isu wajib diisi.',
            'issues.*.number_of_complaints.required' => 'Jumlah aduan wajib diisi.',
            'issues.*.number_of_complaints.min'      => 'Jumlah aduan minimal 1.',
            'issues.*.r_instations.required'         => 'Minimal satu instansi terkait wajib diisi.',
            'issues.*.r_instations.*.required'       => 'Nama instansi tidak boleh kosong.',
            'issues.*.comunications.required'        => 'Minimal satu rekomendasi komunikasi per isu wajib diisi.',
            'issues.*.comunications.*.required'      => 'Isi rekomendasi komunikasi tidak boleh kosong.',
            'issues.*.r_tittles.*.source.in'        => 'Platform sumber berita tidak valid.',
            'issues.*.r_tittles.*.other_name.max'   => 'Nama platform lainnya maksimal 100 karakter.',
            'issues.*.r_tittles.*.url.url'          => 'URL tautan sumber berita tidak valid.',
            'issues.*.r_tittles.*.tanggal.date'     => 'Format tanggal berita tidak valid.',
            'issues.*.r_tittles.*.tanggal.required_with' => 'Tanggal berita wajib diisi jika ada data judul, platform, atau URL.',
        ];
    }

    private function saveIssues(Recomendation $recomendation, array $issuesData): void
    {
        foreach ($issuesData as $issueData) {
            $issue = Issue::create([
                'recomendation_id'     => $recomendation->id,
                'category'             => $issueData['category'],
                'number_of_complaints' => $issueData['number_of_complaints'],
            ]);

            foreach ($issueData['r_instations'] as $agencyName) {
                RInstation::create(['issue_id' => $issue->id, 'name' => $agencyName]);
            }

            foreach ($issueData['comunications'] as $content) {
                if (trim($content) === '') continue;
                RComunication::create([
                    'issue_id'          => $issue->id,
                    'recomendation_id'  => $recomendation->id,
                    'content'           => $content,
                ]);
            }

            if (!empty($issueData['r_tittles'])) {
                foreach ($issueData['r_tittles'] as $tittleData) {
                    $tanggal    = !empty(trim($tittleData['tanggal'] ?? ''))     ? $tittleData['tanggal']     : null;
                    $longTittle = !empty(trim($tittleData['long_tittle'] ?? '')) ? $tittleData['long_tittle'] : null;
                    $url        = !empty(trim($tittleData['url'] ?? ''))         ? $tittleData['url']         : null;
                    $source     = $tittleData['source']      ?? null;
                    $otherName  = !empty(trim($tittleData['other_name'] ?? ''))  ? $tittleData['other_name']  : null;
                    
                    // Skip jika semua field kosong
                    if (!$tanggal && !$longTittle && !$url && !$source) continue;
                    
                    $tittle = RTittle::create([
                        'issue_id'    => $issue->id,
                        'tanggal'     => $tanggal,
                        'long_tittle' => $longTittle,
                        'source'      => $url,
                    ]);
                    if ($source) {
                        RSource::create([
                            'r_tittle_id' => $tittle->id,
                            'source'      => $source,
                            'other_name'  => $otherName,
                        ]);
                    }
                }
            }
        }
    }

    private function deleteIssues(Recomendation $recomendation): void
    {
        $recomendation->loadMissing('issues.r_instations', 'issues.r_tittles.r_source', 'issues.comunications');
        foreach ($recomendation->issues as $issue) {
            $issue->r_instations()->delete();
            foreach ($issue->r_tittles as $tittle) {
                $tittle->r_source()->delete();
            }
            $issue->r_tittles()->delete();
            $issue->comunications()->delete();
        }
        $recomendation->issues()->delete();
    }

    public function create(Request $request)
    {
        $bundleUuid = $request->query('bundle_uuid');
        $bundle     = $bundleUuid
            ? DocumentBundle::with(['socmed', 'newspaper'])->where('uuid', $bundleUuid)->first()
            : null;

        return view('dashboard.document.action.rekomendasi', [
            'bundleUuid'       => $bundleUuid,
            'bundle'           => $bundle,
            'bundleSocmed'     => $bundle?->socmed,
            'bundleNewspaper'  => $bundle?->newspaper,
        ]);
    }

    public function store(Request $request)
    {
        $request->validate($this->validationRules(), $this->validationMessages());

        $recomendation = Recomendation::create([
            'reference_number' => $request->reference_number,
            'letter_date'      => $request->letter_date,
            'domination'       => $request->domination,
            'conclusion'       => $request->conclusion,
        ]);

        foreach ($request->dears as $name) {
            Dear::create(['recomendation_id' => $recomendation->id, 'name' => $name]);
        }

        $this->saveIssues($recomendation, $request->issues);
        $bundleUuid = $request->input('bundle_uuid');
        if ($bundleUuid) {
            $existingBundle = DocumentBundle::where('uuid', $bundleUuid)->first();
            if ($existingBundle) {
                $existingBundle->update(['recomendation_id' => $recomendation->id]);
            } else {
                DocumentBundle::create(['recomendation_id' => $recomendation->id]);
            }
        } else {
            DocumentBundle::create(['recomendation_id' => $recomendation->id]);
        }

        ActivityLog::create([
            'user_id'        => Auth::id(),
            'action'         => 'create',
            'document_type'  => 'rekomendasi',
            'document_label' => $recomendation->reference_number,
        ]);

        if ($request->ajax() || $request->wantsJson()) {
            $bundle = DocumentBundle::where('recomendation_id', $recomendation->id)->first();
            $response = [
                'success'     => true,
                'message'     => 'Surat Rekomendasi berhasil disimpan.',
                'uuid'        => $recomendation->uuid,
                'edit_url'    => route('documents.recommendation.edit', $recomendation->uuid),
                'bundle_uuid' => $bundle?->uuid,
            ];
            if ($request->input('_action') === 'print') {
                $response['download_url'] = route('documents.recommendation.download-pdf', $recomendation->uuid);
            }
            return response()->json($response);
        }

        return redirect()->route('documents.recommendation.edit', $recomendation->uuid)
            ->with('success', 'Surat Rekomendasi berhasil disimpan.');
    }

    public function downloadPdf(Recomendation $recomendation)
    {
        $recomendation->load(self::EAGER);

        // ===== PART 1: Generate PDF untuk Point A + B (halaman 1-2) =====
        $htmlPartAB = view('dashboard.document.generate.pdf-rekomendasi-ab', compact('recomendation'))->render();

        $mpdfAB = new Mpdf([
            'mode'                 => 'utf-8',
            'format'               => 'A4',
            'orientation'          => 'P',
            'margin_top'           => 5,
            'margin_right'         => 15,
            'margin_bottom'        => 21,
            'margin_left'          => 17.5,
            'margin_header'        => 0,
            'margin_footer'        => 0,
            'default_font'         => 'dejavusanscondensed',
            'default_font_size'    => 11,
            'shrink_tables_to_fit' => 0,
            'tempDir'              => storage_path('app/mpdf-tmp'),
        ]);
        $mpdfAB->setBasePath(public_path());
        $mpdfAB->WriteHTML($htmlPartAB);
        
        // ===== PART 2: Generate PDF untuk Point C (kesimpulan) =====
        $htmlPartC = view('dashboard.document.generate.pdf-kesimpulan', compact('recomendation'))->render();
        
        $mpdfC = new Mpdf([
            'mode'                 => 'utf-8',
            'format'               => 'A4',
            'orientation'          => 'P',
            'margin_top'           => 5,
            'margin_right'         => 15,
            'margin_bottom'        => 21,
            'margin_left'          => 17.5,
            'margin_header'        => 0,
            'margin_footer'        => 0,
            'default_font'         => 'dejavusanscondensed',
            'default_font_size'    => 11,
            'shrink_tables_to_fit' => 0,
            'tempDir'              => storage_path('app/mpdf-tmp'),
        ]);
        $mpdfC->setBasePath(public_path());
        $mpdfC->WriteHTML($htmlPartC);
        
        // ===== MERGE: Gabungkan kedua PDF =====
        // Save PDF C ke temp file
        $tempFileC = storage_path('app/mpdf-tmp/temp-part-c-' . uniqid() . '.pdf');
        $mpdfC->Output($tempFileC, \Mpdf\Output\Destination::FILE);
        
        // Import pages dari PDF C ke PDF AB
        $pagecount = $mpdfAB->SetSourceFile($tempFileC);
        for ($i = 1; $i <= $pagecount; $i++) {
            $mpdfAB->AddPage();
            $import_page = $mpdfAB->ImportPage($i);
            $mpdfAB->UseTemplate($import_page);
        }
        
        // Cleanup temp file
        @unlink($tempFileC);

        $filename = 'Surat-Rekomendasi-' .
            str_replace(['/', '\\', ' '], '-', $recomendation->reference_number) . '.pdf';

        return response(
            $mpdfAB->Output($filename, \Mpdf\Output\Destination::STRING_RETURN),
            200,
            [
                'Content-Type'        => 'application/pdf',
                'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            ]
        );
    }

    public function edit(Recomendation $recomendation)
    {
        $recomendation->load(self::EAGER);

        $bundle = DocumentBundle::with(['socmed', 'newspaper'])
            ->where('recomendation_id', $recomendation->id)
            ->first();

        return view('dashboard.document.action.rekomendasi', [
            'recomendation'    => $recomendation,
            'bundleUuid'       => $bundle?->uuid,
            'bundle'           => $bundle,
            'bundleSocmed'     => $bundle?->socmed,
            'bundleNewspaper'  => $bundle?->newspaper,
        ]);
    }

    public function update(Request $request, Recomendation $recomendation)
    {
        $request->validate($this->validationRules(), $this->validationMessages());

        $recomendation->update([
            'reference_number' => $request->reference_number,
            'letter_date'      => $request->letter_date,
            'domination'       => $request->domination,
            'conclusion'       => $request->conclusion,
        ]);

        $recomendation->dears()->delete();
        foreach ($request->dears as $name) {
            Dear::create(['recomendation_id' => $recomendation->id, 'name' => $name]);
        }

        $this->deleteIssues($recomendation);
        $this->saveIssues($recomendation, $request->issues);

        ActivityLog::create([
            'user_id'        => Auth::id(),
            'action'         => 'edit',
            'document_type'  => 'rekomendasi',
            'document_label' => $recomendation->reference_number,
        ]);

        if ($request->ajax() || $request->wantsJson()) {
            $bundle = DocumentBundle::where('recomendation_id', $recomendation->id)->first();
            $response = [
                'success'     => true,
                'message'     => 'Surat Rekomendasi berhasil diperbarui.',
                'uuid'        => $recomendation->uuid,
                'edit_url'    => route('documents.recommendation.edit', $recomendation->uuid),
                'bundle_uuid' => $bundle?->uuid,
            ];
            if ($request->input('_action') === 'print') {
                $response['download_url'] = route('documents.recommendation.download-pdf', $recomendation->uuid);
            }
            return response()->json($response);
        }

        return redirect()->route('documents.recommendation.edit', $recomendation->uuid)
            ->with('success', 'Surat Rekomendasi berhasil diperbarui.');
    }

    public function destroy(Recomendation $recomendation)
    {
        $label = $recomendation->reference_number;

        $this->deleteIssues($recomendation);
        $recomendation->dears()->delete();
        $recomendation->comunications()->delete();
        $recomendation->delete();

        ActivityLog::create([
            'user_id'        => Auth::id(),
            'action'         => 'delete',
            'document_type'  => 'rekomendasi',
            'document_label' => $label,
        ]);

        return redirect()->route('documents.index')
            ->with('success_delete', 'Surat Rekomendasi berhasil dihapus.');
    }
}
