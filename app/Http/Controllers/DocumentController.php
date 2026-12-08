<?php

namespace App\Http\Controllers;

use App\Models\Socmed;
use App\Models\Newspaper;
use App\Models\DocumentBundle;
use Illuminate\Http\Request;
use Mpdf\Mpdf;

class DocumentController extends Controller
{

    public function index()
    {
        $bundles = DocumentBundle::with(['recomendation', 'socmed', 'newspaper'])
            ->latest()
            ->get();

        $recomendations = $bundles->filter(fn($b) => $b->recomendation_id !== null);
        $socmeds        = $bundles->filter(fn($b) => $b->socmed_id !== null);
        $newspapers     = $bundles->filter(fn($b) => $b->newspaper_id !== null);
        $activeBundles  = $bundles->filter(
            fn($b) => $b->recomendation_id !== null
                || $b->socmed_id !== null
                || $b->newspaper_id !== null
        );

        return view('dashboard.document.index', compact('bundles', 'recomendations', 'socmeds', 'newspapers', 'activeBundles'));
    }


    public function downloadPdfAll(DocumentBundle $bundle)
    {
        $bundle->load([
            'recomendation.dears',
            'recomendation.issues.r_instations',
            'recomendation.issues.r_tittles.r_source',
            'recomendation.issues.comunications',
            'socmed',
            'newspaper',
        ]);

        $medsosRows = [];
        if ($bundle->socmed) {
            $allMedsos = $bundle->socmed->group_uuid
                ? Socmed::where('group_uuid', $bundle->socmed->group_uuid)
                ->orderBy('id')
                ->with('s_instations', 's_images')
                ->get()
                : collect([$bundle->socmed->load('s_instations', 's_images')]);

            $medsosRows = $allMedsos->map(function ($row) {
                $imagePaths = [];
                foreach ($row->s_images as $img) {
                    $p = storage_path('app/public/assets/socmed-images/' . $img->image);
                    if (file_exists($p)) $imagePaths[] = $p;
                }
                return [
                    'socmed_account' => $row->socmed_account,
                    'news'           => $row->news,
                    'image_paths'    => $imagePaths,
                    'instations'     => $row->s_instations->pluck('name')->toArray(),
                ];
            })->toArray();
        }

        $koranRows = [];
        if ($bundle->newspaper) {
            $allKoran = $bundle->newspaper->group_uuid
                ? Newspaper::where('group_uuid', $bundle->newspaper->group_uuid)
                ->orderBy('id')
                ->with('n_images')
                ->get()
                : collect([$bundle->newspaper->load('n_images')]);

            $koranRows = $allKoran->map(function ($row) {
                $imagePaths = [];
                foreach ($row->n_images as $img) {
                    $p = storage_path('app/public/assets/newspaper-images/' . $img->image);
                    if (file_exists($p)) $imagePaths[] = $p;
                }
                return [
                    'media_name'  => $row->media_name,
                    'news'        => $row->news,
                    'image_paths' => $imagePaths,
                ];
            })->toArray();
        }

        // ===== PART 1: Generate PDF untuk Point A + B =====
        $htmlPartAB = view('dashboard.document.generate.pdf-all-ab', compact('bundle', 'medsosRows', 'koranRows'))->render();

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

        // ===== PART 2: Generate PDF untuk Point C + Lampiran =====
        $htmlPartC = view('dashboard.document.generate.pdf-all-c-lampiran', compact('bundle', 'medsosRows', 'koranRows'))->render();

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

        $filename = 'Surat-Siap-Jadi-' . now()->format('d-m-Y') . '.pdf';

        return response(
            $mpdfAB->Output($filename, \Mpdf\Output\Destination::STRING_RETURN),
            200,
            [
                'Content-Type'        => 'application/pdf',
                'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            ]
        );
    }
}
