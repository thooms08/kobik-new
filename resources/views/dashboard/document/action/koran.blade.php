@extends('dashboard.layouts.app')

@section('title', 'Lampiran Koran')

@section('content')
    @php
        $isEdit = isset($newspaper);
        $currentBundleUuid = $bundleUuid ?? null;

        $hasRekomendasi = isset($bundleRecomendation) && $bundleRecomendation !== null;
        $rekomendasiLabel = $hasRekomendasi ? 'EDIT SURAT REKOMENDASI' : 'BUAT SURAT REKOMENDASI';
        $rekomendasiUrl = $hasRekomendasi
            ? route('documents.recommendation.edit', $bundleRecomendation->uuid)
            : ($currentBundleUuid
                ? route('documents.recommendation', ['bundle_uuid' => $currentBundleUuid])
                : route('documents.recommendation'));

        $hasMedsos = isset($bundleSocmed) && $bundleSocmed !== null;
        $medsosLabel = $hasMedsos ? 'EDIT LAMPIRAN MEDIA' : 'BUAT LAMPIRAN MEDIA';
        $medsosUrl = $hasMedsos
            ? route('documents.social-media.edit', $bundleSocmed->uuid)
            : ($currentBundleUuid
                ? route('documents.social-media', ['bundle_uuid' => $currentBundleUuid])
                : route('documents.social-media'));
    @endphp
    <div class="mb-4 d-flex align-items-start justify-content-between flex-wrap gap-3">
        <div>
            <a href="{{ route('documents.index') }}"
                class="text-decoration-none back-link d-inline-flex align-items-center gap-2 mb-2" style="font-size:.9rem;">
                <i class="fa-solid fa-arrow-left"></i> Kembali ke Penerbitan Dokumen
            </a>
            <h4 class="page-title mb-1">{{ $isEdit ? 'Edit Lampiran Koran' : 'Buat Lampiran Koran' }}</h4>
            <p class="text-secondary mb-0" style="font-size:.95rem;">Isi formulir di sebelah kiri. Pratinjau diperbarui secara
                langsung di sebelah kanan.</p>
        </div>
        @if ($currentBundleUuid || $isEdit)
            <div class="d-flex gap-2 flex-wrap" style="padding-top:.25rem;">
                <a href="{{ $rekomendasiUrl }}" class="btn btn-sm fw-semibold px-3"
                    style="border-radius:8px;background:#DBEAFE;color:#1E3A8A;border:1px solid #93C5FD;font-size:.8rem;white-space:nowrap;">
                    <i class="fa-solid fa-file-signature me-1"></i>{{ $rekomendasiLabel }}
                </a>
                <a href="{{ $medsosUrl }}" class="btn btn-sm fw-semibold px-3"
                    style="border-radius:8px;background:#EDE9FE;color:#4C1D95;border:1px solid #C4B5FD;font-size:.8rem;white-space:nowrap;">
                    <i class="fa-solid fa-hashtag me-1"></i>{{ $medsosLabel }}
                </a>
            </div>
        @endif
    </div>
    @if ($errors->any())
        <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm" role="alert">
            <strong>Terdapat kesalahan pada formulir:</strong>
            <ul class="mb-0 mt-2">
                @foreach ($errors->all() as $e)
                    <li>{{ $e }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    <form id="formKoran"
        action="{{ $isEdit ? route('documents.newspaper.update', $newspaper->uuid) : route('documents.newspaper.store') }}"
        method="POST" enctype="multipart/form-data">
        @csrf
        @if ($isEdit)
            @method('PUT')
        @endif
        <input type="hidden" name="_action" id="formAction" value="save">
        <input type="hidden" name="bundle_uuid" value="{{ $bundleUuid ?? '' }}">

        <div class="split-wrapper">
            <!-- FORM INPUT -->
            <div class="split-form">
                <div class="form-section-card">
                    <div class="form-section-header">
                        <div class="d-flex align-items-center gap-3">
                            <span class="step-badge"><i class="fa-solid fa-newspaper" style="font-size:.75rem;"></i></span>
                            <span class="fw-semibold text-dark">Data Pemberitaan Koran</span>
                        </div>
                        <button type="button" class="btn btn-sm btn-soft-primary px-3" id="btnTambahBaris">
                            <i class="fa-solid fa-plus me-1"></i> Tambah Baris
                        </button>
                    </div>
                    <div class="card-body p-4">
                        <p class="text-secondary mb-3" style="font-size:.88rem;">Setiap baris merepresentasikan satu entri
                            pada tabel lampiran.</p>
                        <div id="barisContainer">
                            @php
                                $barisList = [];
                                if (old('rows')) {
                                    $barisList = old('rows');
                                } elseif ($isEdit) {
                                    $barisList = ($allRows ?? collect([$newspaper]))
                                        ->map(
                                            fn($row) => [
                                                'media_name' => $row->media_name,
                                                'news' => $row->news,
                                                'existing_images' => $row->n_images->pluck('image')->toArray(),
                                            ],
                                        )
                                        ->toArray();
                                } else {
                                    $barisList = [['media_name' => '', 'news' => '']];
                                }
                            @endphp
                            @foreach ($barisList as $bi => $baris)
                                <div class="item-card baris-item">
                                    <div class="d-flex align-items-center justify-content-between mb-3 border-bottom pb-2">
                                        <span class="fw-bold text-dark" style="font-size:.95rem;">Baris
                                            ke-{{ $bi + 1 }}</span>
                                        <button type="button"
                                            class="btn btn-sm btn-outline-danger border-0 btn-remove-baris {{ count($barisList) <= 1 ? 'd-none' : '' }}">
                                            <i class="fa-solid fa-xmark fs-6"></i>
                                        </button>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label fw-semibold text-dark" style="font-size:.85rem;">
                                            Nama Media <span class="text-danger">*</span>
                                        </label>
                                        <input type="text" class="form-control baris-media"
                                            name="rows[{{ $bi }}][media_name]"
                                            value="{{ $baris['media_name'] ?? '' }}" placeholder="Contoh: Radar Karawang">
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label fw-semibold text-dark" style="font-size:.85rem;">
                                            Gambar <span class="text-secondary fw-normal">(maks. 2 MB per file,
                                                JPG/PNG/WEBP)</span>
                                        </label>
                                        <div class="images-container">
                                            @php $existingImages = $baris['existing_images'] ?? []; @endphp
                                            @if (!empty($existingImages))
                                                @foreach ($existingImages as $existingImg)
                                                    <div class="image-item">
                                                        <input type="hidden"
                                                            name="rows[{{ $bi }}][existing_images][]"
                                                            value="{{ $existingImg }}">
                                                        <div class="img-preview-wrap show">
                                                            <button type="button"
                                                                class="btn btn-danger btn-sm btn-remove-preview shadow"><i
                                                                    class="fa-solid fa-xmark"></i></button>
                                                            <img src="{{ asset('storage/assets/newspaper-images/' . $existingImg) }}"
                                                                alt="Preview">
                                                        </div>
                                                    </div>
                                                @endforeach
                                            @endif
                                            <div class="image-item">
                                                <div class="border rounded p-1 bg-light">
                                                    <input type="file"
                                                        class="form-control baris-image border-0 shadow-none bg-transparent"
                                                        name="rows[{{ $bi }}][images][]"
                                                        accept="image/jpeg,image/png,image/webp">
                                                </div>
                                                <div class="img-preview-wrap">
                                                    <button type="button"
                                                        class="btn btn-danger btn-sm btn-remove-preview shadow"><i
                                                            class="fa-solid fa-xmark"></i></button>
                                                    <img src="" alt="Preview">
                                                </div>
                                            </div>
                                        </div>
                                        <button type="button" class="btn-tambah-gambar mt-2">
                                            <i class="fa-solid fa-plus me-1"></i> Tambah Gambar
                                        </button>
                                    </div>
                                    <div class="mb-0">
                                        <label class="form-label fw-semibold text-dark" style="font-size:.85rem;">
                                            Inti Berita <span class="text-danger">*</span>
                                        </label>
                                        <textarea class="form-control baris-news" name="rows[{{ $bi }}][news]" rows="4"
                                            placeholder="Tulis inti/ringkasan berita dari koran...">{{ $baris['news'] ?? '' }}</textarea>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
            <!-- PRATINJAU -->
            @include('dashboard.document.action.preview.p-koran')

        </div>{{-- /split-wrapper --}}
        <div class="action-bar-container">
            <button type="button" id="btnOpenModal" class="btn-save">
                <i class="fa-solid fa-floppy-disk me-2"></i> Simpan Lampiran
            </button>
        </div>
    </form>

    <!-- MODAL SIMPAN / DOWNLOAD -->
    <div class="modal fade" id="modalSimpan" tabindex="-1" aria-labelledby="modalSimpanLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow" style="border-radius:20px;overflow:hidden;">
                <div class="modal-header bg-light border-bottom-0 px-4 pt-4 pb-2">
                    <h5 class="modal-title fw-bold text-dark" id="modalSimpanLabel">
                        <i class="fa-solid fa-newspaper text-warning me-2"></i>Pilih Aksi
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body px-4 py-4 text-center">
                    <div class="mb-3">
                        <i class="fa-regular fa-circle-question text-primary opacity-75" style="font-size:4rem;"></i>
                    </div>
                    <p class="text-secondary mb-0" style="font-size:1.05rem;">
                        Pilih apakah lampiran akan <strong>disimpan</strong> ke daftar dokumen, atau langsung
                        <strong>Download PDF</strong>.
                    </p>
                </div>
                <div class="modal-footer border-top-0 d-flex justify-content-center gap-3 px-4 pb-4">
                    <button type="button" id="btnSimpanSaja" class="btn px-4 py-2 fw-bold"
                        style="border-radius:9999px;background-color:#D8E6FF;color:#001946;border:1px solid #A8C4F4;">
                        <i class="fa-solid fa-floppy-disk me-1"></i> Simpan Saja
                    </button>
                    <button type="button" id="btnCetakSurat" class="btn btn-primary px-4 py-2 fw-bold"
                        style="border-radius:9999px;background-color:#1A6EE8;border:none;">
                        <i class="fa-solid fa-file-pdf me-1"></i> Download PDF
                    </button>
                </div>
            </div>
        </div>
    </div>
@endsection
@push('scripts')
    <script>
        window.__KOBIK_INDEX_URL__ = "{{ route('documents.index') }}";
    </script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
@endpush
