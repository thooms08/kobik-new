<?php

namespace App\Http\Controllers;

use App\Models\Newspaper;
use App\Models\Nimage;
use App\Models\DocumentBundle;
use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Mpdf\Mpdf;

class DNewspaperController extends Controller
{

    public function create(Request $request)
    {
        $bundleUuid = $request->query('bundle_uuid');
        $bundle     = $bundleUuid ? DocumentBundle::with(['recomendation', 'socmed'])->where('uuid', $bundleUuid)->first() : null;

        return view('dashboard.document.action.koran', [
            'bundleUuid'          => $bundleUuid,
            'bundle'              => $bundle,
            'bundleRecomendation' => $bundle?->recomendation,
            'bundleSocmed'        => $bundle?->socmed,
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'rows'              => 'required|array|min:1',
            'rows.*.media_name' => 'required|string|max:255',
            'rows.*.images'     => 'nullable|array',
            'rows.*.images.*'   => 'image|mimes:jpeg,png,webp|max:2048',
            'rows.*.news'       => 'required|string',
        ], [
            'rows.required'                 => 'Minimal satu baris data wajib diisi.',
            'rows.*.media_name.required'    => 'Nama media wajib diisi.',
            'rows.*.images.*.image'         => 'File harus berupa gambar.',
            'rows.*.images.*.mimes'         => 'Format gambar harus JPG, PNG, atau WEBP.',
            'rows.*.images.*.max'           => 'Ukuran gambar maksimal 2 MB.',
            'rows.*.news.required'          => 'Inti berita wajib diisi.',
        ]);

        Storage::disk('public')->makeDirectory('assets/newspaper-images');

        $groupUuid      = (string) Str::uuid();
        $firstNewspaper = null;

        foreach ($request->rows as $rowData) {
            $newspaper = Newspaper::create([
                'group_uuid' => $groupUuid,
                'media_name' => $rowData['media_name'],
                'news'       => $rowData['news'],
            ]);

            if (!empty($rowData['images'])) {
                foreach ($rowData['images'] as $imageFile) {
                    if ($imageFile && $imageFile->isValid()) {
                        // LOW-04: random_bytes untuk nama file yang aman secara kriptografis
                        $imageName = bin2hex(random_bytes(16)) . '.' . $imageFile->getClientOriginalExtension();
                        $imageFile->storeAs('assets/newspaper-images', $imageName, 'public');
                        Nimage::create(['newspaper_id' => $newspaper->id, 'image' => $imageName]);
                    }
                }
            }

            if (!$firstNewspaper) $firstNewspaper = $newspaper;
        }

        $bundleUuid = $request->input('bundle_uuid');
        if ($bundleUuid) {
            $existingBundle = DocumentBundle::where('uuid', $bundleUuid)->first();
            if ($existingBundle) {
                $existingBundle->update(['newspaper_id' => $firstNewspaper->id]);
            } else {
                DocumentBundle::create(['newspaper_id' => $firstNewspaper->id]);
            }
        } else {
            DocumentBundle::create(['newspaper_id' => $firstNewspaper->id]);
        }

        ActivityLog::create([
            'user_id'        => Auth::id(),
            'action'         => 'create',
            'document_type'  => 'koran',
            'document_label' => $firstNewspaper->media_name,
        ]);

        if ($request->ajax() || $request->wantsJson()) {
            $bundle = DocumentBundle::where('newspaper_id', $firstNewspaper->id)->first();
            $response = [
                'success'    => true,
                'message'    => 'Lampiran Koran berhasil disimpan.',
                'uuid'       => $firstNewspaper->uuid,
                'edit_url'   => route('documents.newspaper.edit', $firstNewspaper->uuid),
                'bundle_uuid' => $bundle?->uuid,
            ];
            if ($request->input('_action') === 'print') {
                $response['download_url'] = route('documents.newspaper.download-pdf', $firstNewspaper->uuid);
            }
            return response()->json($response);
        }

        return redirect()->route('documents.newspaper.edit', $firstNewspaper->uuid)
            ->with('success', 'Lampiran Koran berhasil disimpan.');
    }

    public function downloadPdf(Newspaper $newspaper)
    {
        if ($newspaper->group_uuid) {
            $allRows = Newspaper::where('group_uuid', $newspaper->group_uuid)
                ->orderBy('id')
                ->with('n_images')
                ->get();
        } else {
            $allRows = collect([$newspaper->load('n_images')]);
        }

        $rows = $allRows->map(function ($row) {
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

        $html = view('dashboard.document.generate.pdf-koran', compact('newspaper', 'rows'))->render();

        $mpdf = new Mpdf([
            'mode'              => 'utf-8',
            'format'            => 'A4',
            'orientation'       => 'P',
            'margin_top'        => 5,
            'margin_right'      => 15,
            'margin_bottom'     => 21,
            'margin_left'       => 17.5,
            'margin_header'     => 0,
            'margin_footer'     => 0,
            'default_font'      => 'dejavusans',
            'default_font_size' => 11,
            'tempDir'           => storage_path('app/mpdf-tmp'),
        ]);
        $mpdf->setBasePath(public_path());
        $mpdf->WriteHTML($html);

        $filename = 'Lampiran-Koran-' . $newspaper->created_at->format('d-m-Y') . '.pdf';

        return response(
            $mpdf->Output($filename, \Mpdf\Output\Destination::STRING_RETURN),
            200,
            [
                'Content-Type'        => 'application/pdf',
                'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            ]
        );
    }

    public function edit(Newspaper $newspaper)
    {
        if ($newspaper->group_uuid) {
            $allRows = Newspaper::where('group_uuid', $newspaper->group_uuid)
                ->orderBy('id')
                ->with('n_images')
                ->get();
        } else {
            $allRows = collect([$newspaper->load('n_images')]);
        }

        $bundle = DocumentBundle::with(['recomendation', 'socmed'])
            ->where('newspaper_id', $newspaper->id)
            ->first();

        return view('dashboard.document.action.koran', [
            'newspaper'           => $newspaper,
            'allRows'             => $allRows,
            'bundleUuid'          => $bundle?->uuid,
            'bundle'              => $bundle,
            'bundleRecomendation' => $bundle?->recomendation,
            'bundleSocmed'        => $bundle?->socmed,
        ]);
    }

    public function update(Request $request, Newspaper $newspaper)
    {
        $request->validate([
            'rows'              => 'required|array|min:1',
            'rows.*.media_name' => 'required|string|max:255',
            'rows.*.images'     => 'nullable|array',
            'rows.*.images.*'   => 'image|mimes:jpeg,png,webp|max:2048',
            'rows.*.news'       => 'required|string',
        ], [
            'rows.*.media_name.required' => 'Nama media wajib diisi.',
            'rows.*.images.*.image'      => 'File harus berupa gambar.',
            'rows.*.images.*.mimes'      => 'Format gambar harus JPG, PNG, atau WEBP.',
            'rows.*.images.*.max'        => 'Ukuran gambar maksimal 2 MB.',
            'rows.*.news.required'       => 'Inti berita wajib diisi.',
        ]);

        $bundleToUpdate = DocumentBundle::where('newspaper_id', $newspaper->id)->first();

        $groupUuid = $newspaper->group_uuid ?? (string) Str::uuid();
        $groupRows = $newspaper->group_uuid
            ? Newspaper::where('group_uuid', $newspaper->group_uuid)->with('n_images')->get()
            : collect([$newspaper->load('n_images')]);

        foreach ($groupRows as $row) {
            foreach ($row->n_images as $img) {
                Storage::disk('public')->delete('assets/newspaper-images/' . $img->image);
            }
            $row->n_images()->delete();
            $row->delete();
        }

        $firstNewspaper = null;
        Storage::disk('public')->makeDirectory('assets/newspaper-images');

        foreach ($request->rows as $rowData) {
            $newNewspaper = Newspaper::create([
                'group_uuid' => $groupUuid,
                'media_name' => $rowData['media_name'],
                'news'       => $rowData['news'],
            ]);

            if (!empty($rowData['images'])) {
                foreach ($rowData['images'] as $imageFile) {
                    if ($imageFile && $imageFile->isValid()) {
                        // LOW-04: random_bytes untuk nama file yang aman secara kriptografis
                        $imageName = bin2hex(random_bytes(16)) . '.' . $imageFile->getClientOriginalExtension();
                        $imageFile->storeAs('assets/newspaper-images', $imageName, 'public');
                        Nimage::create(['newspaper_id' => $newNewspaper->id, 'image' => $imageName]);
                    }
                }
            }

            // HIGH-04: validasi existing_images — basename + verifikasi kepemilikan via group_uuid
            if (!empty($rowData['existing_images'])) {
                foreach ($rowData['existing_images'] as $existingName) {
                    $existingName = basename((string) $existingName); // strip path traversal
                    if (!$existingName) continue;
                    $owned = Nimage::where('image', $existingName)
                        ->whereHas('newspaper', fn($q) => $q->where('group_uuid', $groupUuid))
                        ->exists();
                    if ($owned) {
                        Nimage::create(['newspaper_id' => $newNewspaper->id, 'image' => $existingName]);
                    }
                }
            }

            if (!$firstNewspaper) $firstNewspaper = $newNewspaper;
        }

        if ($bundleToUpdate) {
            $bundleToUpdate->update(['newspaper_id' => $firstNewspaper->id]);
        }

        ActivityLog::create([
            'user_id'        => Auth::id(),
            'action'         => 'edit',
            'document_type'  => 'koran',
            'document_label' => $firstNewspaper->media_name,
        ]);

        if ($request->ajax() || $request->wantsJson()) {
            $bundle = DocumentBundle::where('newspaper_id', $firstNewspaper->id)->first();
            $response = [
                'success'    => true,
                'message'    => 'Lampiran Koran berhasil diperbarui.',
                'uuid'       => $firstNewspaper->uuid,
                'edit_url'   => route('documents.newspaper.edit', $firstNewspaper->uuid),
                'bundle_uuid' => $bundle?->uuid,
            ];
            if ($request->input('_action') === 'print') {
                $response['download_url'] = route('documents.newspaper.download-pdf', $firstNewspaper->uuid);
            }
            return response()->json($response);
        }

        return redirect()->route('documents.newspaper.edit', $firstNewspaper->uuid)
            ->with('success', 'Lampiran Koran berhasil diperbarui.');
    }

    public function destroy(Newspaper $newspaper)
    {
        $label = $newspaper->media_name;

        $groupRows = $newspaper->group_uuid
            ? Newspaper::where('group_uuid', $newspaper->group_uuid)->with('n_images')->get()
            : collect([$newspaper->load('n_images')]);

        foreach ($groupRows as $row) {
            foreach ($row->n_images as $img) {
                Storage::disk('public')->delete('assets/newspaper-images/' . $img->image);
            }
            $row->n_images()->delete();
            $row->delete();
        }

        ActivityLog::create([
            'user_id'        => Auth::id(),
            'action'         => 'delete',
            'document_type'  => 'koran',
            'document_label' => $label,
        ]);

        return redirect()->route('documents.index')->with('success_delete', 'Lampiran Koran berhasil dihapus.');
    }
}
