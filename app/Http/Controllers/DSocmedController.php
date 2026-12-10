<?php

namespace App\Http\Controllers;

use App\Models\Socmed;
use App\Models\SInstation;
use App\Models\Simage;
use App\Models\DocumentBundle;
use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Mpdf\Mpdf;

class DSocmedController extends Controller
{

    public function create(Request $request)
    {
        $bundleUuid = $request->query('bundle_uuid');
        $bundle     = $bundleUuid ? DocumentBundle::with(['recomendation', 'newspaper'])->where('uuid', $bundleUuid)->first() : null;

        return view('dashboard.document.action.medsos', [
            'bundleUuid'           => $bundleUuid,
            'bundle'               => $bundle,
            'bundleRecomendation'  => $bundle?->recomendation,
            'bundleNewspaper'      => $bundle?->newspaper,
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'rows'                       => 'required|array|min:1',
            'rows.*.socmed_account'      => 'required|string|max:255',
            'rows.*.images'              => 'nullable|array',
            'rows.*.images.*'            => 'image|mimes:jpeg,png,webp|max:2048',
            'rows.*.news'                => 'required|string',
            'rows.*.instations'          => 'required|array|min:1',
            'rows.*.instations.*'        => 'required|string|max:255',
        ], [
            'rows.required'                  => 'Minimal satu baris data wajib diisi.',
            'rows.*.socmed_account.required' => 'Akun medsos wajib diisi.',
            'rows.*.images.*.image'          => 'File harus berupa gambar.',
            'rows.*.images.*.mimes'          => 'Format gambar harus JPG, PNG, atau WEBP.',
            'rows.*.images.*.max'            => 'Ukuran gambar maksimal 2 MB.',
            'rows.*.news.required'           => 'Isi berita wajib diisi.',
            'rows.*.instations.required'     => 'Minimal satu instansi wajib diisi.',
            'rows.*.instations.*.required'   => 'Nama instansi tidak boleh kosong.',
        ]);

        Storage::disk('public')->makeDirectory('assets/socmed-images');

        $groupUuid   = (string) Str::uuid();
        $firstSocmed = null;

        foreach ($request->rows as $rowData) {
            $socmed = Socmed::create([
                'group_uuid'     => $groupUuid,
                'socmed_account' => $rowData['socmed_account'],
                'news'           => $rowData['news'],
            ]);

            if (!empty($rowData['images'])) {
                foreach ($rowData['images'] as $imageFile) {
                    if ($imageFile && $imageFile->isValid()) {
                        $ext = $imageFile->getClientOriginalExtension() ?: $imageFile->extension();
                        $imageName = bin2hex(random_bytes(16)) . ($ext ? '.' . $ext : '');
                        $imageFile->storeAs('assets/socmed-images', $imageName, 'public');
                        Simage::create(['socmed_id' => $socmed->id, 'image' => $imageName]);
                    }
                }
            }

            foreach ($rowData['instations'] as $instName) {
                SInstation::create(['socmed_id' => $socmed->id, 'name' => $instName]);
            }

            if (!$firstSocmed) $firstSocmed = $socmed;
        }

        $bundleUuid = $request->input('bundle_uuid');
        if ($bundleUuid) {
            $existingBundle = DocumentBundle::where('uuid', $bundleUuid)->first();
            if ($existingBundle) {
                $existingBundle->update(['socmed_id' => $firstSocmed->id]);
            } else {
                DocumentBundle::create(['socmed_id' => $firstSocmed->id]);
            }
        } else {
            DocumentBundle::create(['socmed_id' => $firstSocmed->id]);
        }

        ActivityLog::create([
            'user_id'        => Auth::id(),
            'action'         => 'create',
            'document_type'  => 'medsos',
            'document_label' => $firstSocmed->socmed_account,
        ]);

        if ($request->ajax() || $request->wantsJson()) {
            $bundle = DocumentBundle::where('socmed_id', $firstSocmed->id)->first();
            $response = [
                'success'    => true,
                'message'    => 'Lampiran Media Sosial berhasil disimpan.',
                'uuid'       => $firstSocmed->uuid,
                'edit_url'   => route('documents.social-media.edit', $firstSocmed->uuid),
                'bundle_uuid' => $bundle?->uuid,
            ];
            if ($request->input('_action') === 'print') {
                $response['download_url'] = route('documents.social-media.download-pdf', $firstSocmed->uuid);
            }
            return response()->json($response);
        }

        return redirect()->route('documents.social-media.edit', $firstSocmed->uuid)
            ->with('success', 'Lampiran Media Sosial berhasil disimpan.');
    }

    public function downloadPdf(Socmed $socmed)
    {
        if ($socmed->group_uuid) {
            $allRows = Socmed::where('group_uuid', $socmed->group_uuid)
                ->orderBy('id')
                ->with('s_instations', 's_images')
                ->get();
        } else {
            $allRows = collect([$socmed->load('s_instations', 's_images')]);
        }

        $rows = $allRows->map(function ($row) {
            $imagePaths = [];
            foreach ($row->s_images as $img) {
                $p = Storage::disk('public')->path('assets/socmed-images/' . $img->image);
                if (file_exists($p)) $imagePaths[] = $p;
            }
            return [
                'socmed_account' => $row->socmed_account,
                'news'           => $row->news,
                'image_paths'    => $imagePaths,
                'instations'     => $row->s_instations->pluck('name')->toArray(),
            ];
        })->toArray();

        $html = view('dashboard.document.generate.pdf-medsos', compact('socmed', 'rows'))->render();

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

        $filename = 'Lampiran-Media-Sosial-' . $socmed->created_at->format('d-m-Y') . '.pdf';

        return response(
            $mpdf->Output($filename, \Mpdf\Output\Destination::STRING_RETURN),
            200,
            [
                'Content-Type'        => 'application/pdf',
                'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            ]
        );
    }

    public function edit(Socmed $socmed)
    {
        if ($socmed->group_uuid) {
            $allRows = Socmed::where('group_uuid', $socmed->group_uuid)
                ->orderBy('id')
                ->with('s_instations', 's_images')
                ->get();
        } else {
            $allRows = collect([$socmed->load('s_instations', 's_images')]);
        }

        $bundle = DocumentBundle::with(['recomendation', 'newspaper'])
            ->where('socmed_id', $socmed->id)
            ->first();

        return view('dashboard.document.action.medsos', [
            'socmed'               => $socmed,
            'allRows'              => $allRows,
            'bundleUuid'           => $bundle?->uuid,
            'bundle'               => $bundle,
            'bundleRecomendation'  => $bundle?->recomendation,
            'bundleNewspaper'      => $bundle?->newspaper,
        ]);
    }

    public function update(Request $request, Socmed $socmed)
    {
        $request->validate([
            'rows'                       => 'required|array|min:1',
            'rows.*.socmed_account'      => 'required|string|max:255',
            'rows.*.images'              => 'nullable|array',
            'rows.*.images.*'            => 'image|mimes:jpeg,png,webp|max:2048',
            'rows.*.existing_images'     => 'nullable|array',
            'rows.*.existing_images.*'   => 'nullable|string',
            'rows.*.news'                => 'required|string',
            'rows.*.instations'          => 'required|array|min:1',
            'rows.*.instations.*'        => 'required|string|max:255',
        ], [
            'rows.required'                  => 'Minimal satu baris data wajib diisi.',
            'rows.*.socmed_account.required' => 'Akun medsos wajib diisi.',
            'rows.*.images.*.image'          => 'File harus berupa gambar.',
            'rows.*.images.*.mimes'          => 'Format gambar harus JPG, PNG, atau WEBP.',
            'rows.*.images.*.max'            => 'Ukuran gambar maksimal 2 MB.',
            'rows.*.news.required'           => 'Isi berita wajib diisi.',
            'rows.*.instations.required'     => 'Minimal satu instansi wajib diisi.',
            'rows.*.instations.*.required'   => 'Nama instansi tidak boleh kosong.',
        ]);

        $groupUuid = $socmed->group_uuid ?? (string) Str::uuid();
        $groupRows = $socmed->group_uuid
            ? Socmed::where('group_uuid', $socmed->group_uuid)->with('s_images')->get()
            : collect([$socmed->load('s_images')]);

        $bundleToUpdate = DocumentBundle::whereIn('socmed_id', $groupRows->pluck('id'))->first();

        // Kumpulkan gambar lama milik grup ini sebelum record dihapus agar validasi kepemilikan valid.
        $ownedExistingImages = $groupRows
            ->flatMap(fn($row) => $row->s_images->pluck('image'))
            ->filter()
            ->unique()
            ->flip();

        $firstSocmed        = null;
        $keptExistingImages = [];
        $newlyStoredImages  = [];

        Storage::disk('public')->makeDirectory('assets/socmed-images');

        try {
            DB::transaction(function () use ($request, $groupRows, $groupUuid, $ownedExistingImages, $bundleToUpdate, &$firstSocmed, &$keptExistingImages, &$newlyStoredImages) {
                foreach ($request->rows as $rowData) {
                    $newSocmed = Socmed::create([
                        'group_uuid'     => $groupUuid,
                        'socmed_account' => $rowData['socmed_account'],
                        'news'           => $rowData['news'],
                    ]);

                    // HIGH-04: validasi existing_images — tolak path traversal, deduplikasi, & verifikasi kepemilikan dari grup sebelum dihapus
                    if (!empty($rowData['existing_images']) && is_array($rowData['existing_images'])) {
                        $rowKept = [];
                        foreach ($rowData['existing_images'] as $rawExistingName) {
                            $rawExistingName = (string) $rawExistingName;
                            $existingName = basename($rawExistingName);
                            if (!$existingName || $existingName !== $rawExistingName || isset($rowKept[$existingName])) {
                                continue;
                            }
                            if (!$ownedExistingImages->has($existingName)) {
                                continue;
                            }
                            if (Storage::disk('public')->exists('assets/socmed-images/' . $existingName)) {
                                Simage::create(['socmed_id' => $newSocmed->id, 'image' => $existingName]);
                                $rowKept[$existingName] = true;
                                $keptExistingImages[$existingName] = true;
                            }
                        }
                    }

                    if (!empty($rowData['images'])) {
                        foreach ($rowData['images'] as $imageFile) {
                            if ($imageFile && $imageFile->isValid()) {
                                // LOW-04: gunakan random_bytes untuk nama file yang aman
                                $ext = $imageFile->getClientOriginalExtension() ?: $imageFile->extension();
                                $imageName = bin2hex(random_bytes(16)) . ($ext ? '.' . $ext : '');
                                $imageFile->storeAs('assets/socmed-images', $imageName, 'public');
                                $newlyStoredImages[] = $imageName;
                                Simage::create(['socmed_id' => $newSocmed->id, 'image' => $imageName]);
                            }
                        }
                    }

                    foreach ($rowData['instations'] as $instName) {
                        SInstation::create(['socmed_id' => $newSocmed->id, 'name' => $instName]);
                    }

                    if (!$firstSocmed) {
                        $firstSocmed = $newSocmed;
                    }
                }

                if ($bundleToUpdate) {
                    $bundleToUpdate->update(['socmed_id' => $firstSocmed->id]);
                }

                foreach ($groupRows as $row) {
                    $row->s_images()->delete();
                    $row->s_instations()->delete();
                    $row->delete();
                }
            });
        } catch (\Throwable $e) {
            foreach ($newlyStoredImages as $newImageName) {
                Storage::disk('public')->delete('assets/socmed-images/' . $newImageName);
            }
            throw $e;
        }

        // Hapus file fisik lama hanya jika tidak lagi dipertahankan di data baru.
        foreach ($ownedExistingImages->keys() as $oldImageName) {
            if (!isset($keptExistingImages[$oldImageName])) {
                Storage::disk('public')->delete('assets/socmed-images/' . $oldImageName);
            }
        }

        ActivityLog::create([
            'user_id'        => Auth::id(),
            'action'         => 'edit',
            'document_type'  => 'medsos',
            'document_label' => $firstSocmed->socmed_account,
        ]);

        if ($request->ajax() || $request->wantsJson()) {
            $bundle = DocumentBundle::where('socmed_id', $firstSocmed->id)->first();
            $response = [
                'success'    => true,
                'message'    => 'Lampiran Media Sosial berhasil diperbarui.',
                'uuid'       => $firstSocmed->uuid,
                'edit_url'   => route('documents.social-media.edit', $firstSocmed->uuid),
                'bundle_uuid' => $bundle?->uuid,
            ];
            if ($request->input('_action') === 'print') {
                $response['download_url'] = route('documents.social-media.download-pdf', $firstSocmed->uuid);
            }
            return response()->json($response);
        }

        return redirect()->route('documents.social-media.edit', $firstSocmed->uuid)
            ->with('success', 'Lampiran Media Sosial berhasil diperbarui.');
    }

    public function destroy(Socmed $socmed)
    {
        $label = $socmed->socmed_account;

        $groupRows = $socmed->group_uuid
            ? Socmed::where('group_uuid', $socmed->group_uuid)->with('s_images')->get()
            : collect([$socmed->load('s_images')]);

        foreach ($groupRows as $row) {
            foreach ($row->s_images as $img) {
                Storage::disk('public')->delete('assets/socmed-images/' . $img->image);
            }
            $row->s_images()->delete();
            $row->s_instations()->delete();
            $row->delete();
        }

        ActivityLog::create([
            'user_id'        => Auth::id(),
            'action'         => 'delete',
            'document_type'  => 'medsos',
            'document_label' => $label,
        ]);

        return redirect()->route('documents.index')->with('success_delete', 'Lampiran Media Sosial berhasil dihapus.');
    }
}
