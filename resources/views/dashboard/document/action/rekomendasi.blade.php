@extends('dashboard.layouts.app')

@section('title', 'Surat Rekomendasi')

@section('content')
    @php
        $isEdit = isset($recomendation);
        $currentBundleUuid = $bundleUuid ?? null;

        $hasKoran = isset($bundleNewspaper) && $bundleNewspaper !== null;
        $koranLabel = $hasKoran ? 'EDIT LAMPIRAN KORAN' : 'BUAT LAMPIRAN KORAN';
        $koranUrl = $hasKoran
            ? route('documents.newspaper.edit', $bundleNewspaper->uuid)
            : ($currentBundleUuid
                ? route('documents.newspaper', ['bundle_uuid' => $currentBundleUuid])
                : route('documents.newspaper'));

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
            <h4 class="page-title mb-1">{{ $isEdit ? 'Edit Surat Rekomendasi' : 'Buat Surat Rekomendasi' }}</h4>
            <p class="text-secondary mb-0" style="font-size:.95rem;">Isi formulir di sebelah kiri. Pratinjau diperbarui secara
                langsung di sebelah kanan.</p>
        </div>
        @if ($currentBundleUuid || $isEdit)
            <div class="d-flex gap-2 flex-wrap" style="padding-top:.25rem;">
                <a href="{{ $koranUrl }}" class="btn btn-sm fw-semibold px-3"
                    style="border-radius:8px;background:#FEF3C7;color:#92400E;border:1px solid #FCD34D;font-size:.8rem;white-space:nowrap;">
                    <i class="fa-solid fa-newspaper me-1"></i>{{ $koranLabel }}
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
    <form id="formRekomendasi"
        action="{{ $isEdit ? route('documents.recommendation.update', $recomendation->uuid) : route('documents.recommendation.store') }}"
        method="POST">
        @csrf
        @if ($isEdit)
            @method('PUT')
        @endif
        <input type="hidden" name="_action" id="formAction" value="save">
        <input type="hidden" name="bundle_uuid" value="{{ $currentBundleUuid ?? '' }}">
        <div class="split-wrapper">

            <!-- FORM INPUT -->
            <div class="split-form">
                <div class="form-section-card">
                    <div class="form-section-header">
                        <div class="d-flex align-items-center gap-3">
                            <span class="step-badge">1</span>
                            <span class="fw-semibold text-dark">Data Utama Surat</span>
                        </div>
                    </div>
                    <div class="card-body p-4">
                        <div class="mb-4">
                            <label for="reference_number" class="form-label fw-semibold text-dark">
                                Nomor Surat <span class="text-danger">*</span>
                            </label>
                            <input type="text" class="form-control @error('reference_number') is-invalid @enderror"
                                id="reference_number" name="reference_number"
                                value="{{ old('reference_number', $isEdit ? $recomendation->reference_number : '') }}"
                                placeholder="Contoh: 005/123/DISKOMINFO/IX/2026">
                            @error('reference_number')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="mb-4">
                            <label for="letter_date" class="form-label fw-semibold text-dark">
                                Tanggal Surat <span class="text-danger">*</span>
                            </label>
                            <input type="date" class="form-control @error('letter_date') is-invalid @enderror"
                                id="letter_date" name="letter_date"
                                value="{{ old('letter_date', $isEdit ? optional($recomendation->letter_date)->format('Y-m-d') : now()->format('Y-m-d')) }}">
                            @error('letter_date')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="mb-4">
                            <label
                                class="form-label fw-semibold text-dark d-flex align-items-center justify-content-between">
                                <span>Yang Terhormat <span class="text-danger">*</span></span>
                                <button type="button" class="btn btn-sm btn-soft-primary px-3" id="btnTambahDear">
                                    <i class="fa-solid fa-plus me-1"></i> Tambah
                                </button>
                            </label>
                            <p class="text-secondary mb-3" style="font-size:.88rem;">Tambahkan nama penerima surat sesuai
                                urutan.</p>
                            <div id="dearContainer">
                                @php
                                    $dearList = old('dears')
                                        ? old('dears')
                                        : ($isEdit
                                            ? $recomendation->dears->pluck('name')->toArray()
                                            : ['']);
                                @endphp
                                @foreach ($dearList as $di => $dearName)
                                    <div class="item-card dear-item">
                                        <label class="form-label fw-semibold text-dark" style="font-size:.88rem;">Penerima
                                            ke-{{ $di + 1 }}</label>
                                        <input type="text" class="form-control dear-input" name="dears[]"
                                            value="{{ $dearName }}"
                                            placeholder="Contoh: Kepala Dinas Kominfo Karawang">
                                        <button type="button"
                                            class="btn btn-sm btn-outline-danger border-0 btn-remove-item {{ count($dearList) <= 1 ? 'd-none' : '' }}">
                                            <i class="fa-solid fa-xmark fs-6"></i>
                                        </button>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                        <div class="mb-0">
                            <label for="domination" class="form-label fw-semibold text-dark">
                                Di Dominasikan <span class="text-danger">*</span>
                            </label>
                            <textarea class="form-control @error('domination') is-invalid @enderror" id="domination" name="domination"
                                rows="5" placeholder="Contoh: isu yang berkembang didominasi oleh Kepegawaian, Lalu Lintas dan Kekeringan...">{{ old('domination', $isEdit ? $recomendation->domination : '') }}</textarea>
                            @error('domination')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                </div>
                <div class="form-section-card">
                    <div class="form-section-header">
                        <div class="d-flex align-items-center gap-3">
                            <span class="step-badge">2</span>
                            <span class="fw-semibold text-dark">Data Isu dan Aduan</span>
                        </div>
                        <button type="button" class="btn btn-sm btn-soft-primary px-3" id="btnTambahIsu">
                            <i class="fa-solid fa-plus me-1"></i> Tambah Isu
                        </button>
                    </div>
                    <div class="card-body p-4">
                        <p class="text-secondary mb-3" style="font-size:.88rem;">Setiap isu dapat memiliki lebih dari satu
                            instansi, judul berita, dan rekomendasi komunikasi.</p>
                        <div id="isuContainer">
                            @php
                                $sources = ['instagram', 'tiktok', 'facebook', 'x', 'youtube', 'threads', 'other'];
                                $slabels = [
                                    'Instagram',
                                    'TikTok',
                                    'Facebook',
                                    'X (Twitter)',
                                    'YouTube',
                                    'Threads',
                                    'Lainnya',
                                ];
                                $isuList = old('issues')
                                    ? old('issues')
                                    : ($isEdit
                                        ? $recomendation->issues
                                            ->map(
                                                fn($isu) => [
                                                    'category' => $isu->category,
                                                    'number_of_complaints' => $isu->number_of_complaints,
                                                    'r_instations' => $isu->r_instations->pluck('name')->toArray(),
                                                    'r_tittles' => $isu->r_tittles
                                                        ->map(
                                                            fn($t) => [
                                                                'tanggal' => optional($t->tanggal)->format('Y-m-d'),
                                                                'long_tittle' => $t->long_tittle,
                                                                'url' => $t->source,
                                                                'source' => $t->r_source?->source ?? 'instagram',
                                                                'other_name' => $t->r_source?->other_name ?? '',
                                                            ],
                                                        )
                                                        ->toArray(),
                                                    'comunications' => $isu->comunications->pluck('content')->toArray(),
                                                ],
                                            )
                                            ->toArray()
                                        : [
                                            [
                                                'category' => '',
                                                'number_of_complaints' => 1,
                                                'r_instations' => [''],
                                                'r_tittles' => [
                                                    [
                                                        'tanggal' => '',
                                                        'long_tittle' => '',
                                                        'url' => '',
                                                        'source' => 'instagram',
                                                        'other_name' => '',
                                                    ],
                                                ],
                                                'comunications' => [''],
                                            ],
                                        ]);
                            @endphp
                            @foreach ($isuList as $ii => $isu)
                                <div class="item-card isu-item">
                                    <div class="d-flex align-items-center justify-content-between mb-3 border-bottom pb-2">
                                        <span class="fw-bold text-dark" style="font-size:.95rem;">Isu
                                            ke-{{ $ii + 1 }}</span>
                                        <button type="button"
                                            class="btn btn-sm btn-outline-danger border-0 btn-remove-isu {{ count($isuList) <= 1 ? 'd-none' : '' }}">
                                            <i class="fa-solid fa-xmark fs-6"></i>
                                        </button>
                                    </div>
                                    <div class="row g-3 mb-3">
                                        <div class="col-12">
                                            <label class="form-label fw-semibold text-dark"
                                                style="font-size:.85rem;">Kategori Isu <span
                                                    class="text-danger">*</span></label>
                                            <input type="text" class="form-control isu-category"
                                                name="issues[{{ $ii }}][category]"
                                                value="{{ $isu['category'] ?? '' }}" placeholder="Contoh: Infrastruktur">
                                        </div>
                                        <div class="col-12">
                                            <label class="form-label fw-semibold text-dark"
                                                style="font-size:.85rem;">Jumlah Aduan <span
                                                    class="text-danger">*</span></label>
                                            <input type="number" class="form-control isu-complaints"
                                                name="issues[{{ $ii }}][number_of_complaints]"
                                                value="{{ $isu['number_of_complaints'] ?? 1 }}" min="1">
                                        </div>
                                    </div>

                                    {{-- Sub-section: Instansi Terkait --}}
                                    <div class="mt-2 p-3 bg-white rounded-3 border mb-3">
                                        <div class="d-flex align-items-center justify-content-between mb-2">
                                            <label class="form-label fw-semibold text-dark mb-0"
                                                style="font-size:.85rem;">
                                                Instansi Terkait <span class="text-danger">*</span>
                                            </label>
                                            <button type="button"
                                                class="btn btn-outline-secondary btn-sm btn-tambah-instansi">
                                                <i class="fa-solid fa-plus"></i> Instansi
                                            </button>
                                        </div>
                                        <div class="instansi-container">
                                            @php $agencyList = $isu['r_instations'] ?? ['']; @endphp
                                            @foreach ($agencyList as $ai => $agencyName)
                                                <div class="d-flex gap-2 mb-2 instansi-item">
                                                    <input type="text" class="form-control instansi-input"
                                                        name="issues[{{ $ii }}][r_instations][]"
                                                        value="{{ $agencyName }}" placeholder="Nama instansi terkait">
                                                    <button type="button"
                                                        class="btn btn-outline-danger btn-remove-instansi {{ count($agencyList) <= 1 ? 'd-none' : '' }}"
                                                        style="flex-shrink:0;">
                                                        <i class="fa-solid fa-xmark"></i>
                                                    </button>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>

                                    {{-- Sub-section: Berita Terkait (r_tittles) --}}
                                    <div class="mt-2 p-3 bg-white rounded-3 border mb-3">
                                        <div class="d-flex align-items-center justify-content-between mb-2">
                                            <label class="form-label fw-semibold text-dark mb-0"
                                                style="font-size:.85rem;">
                                                Berita Terkait
                                            </label>
                                            <button type="button"
                                                class="btn btn-outline-secondary btn-sm btn-tambah-tittle">
                                                <i class="fa-solid fa-plus"></i> Berita
                                            </button>
                                        </div>
                                        <p class="text-secondary mb-2" style="font-size:.8rem;">Setiap baris mewakili satu
                                            judul berita beserta tautan sumbernya.</p>
                                        <div class="tittle-container">
                                            @php $tittleList = $isu['r_tittles'] ?? [['tanggal'=>'','long_tittle'=>'','url'=>'','source'=>'instagram','other_name'=>'']]; @endphp
                                            @foreach ($tittleList as $ti => $tittle)
                                                <div class="tittle-item border rounded p-3 mb-2 position-relative"
                                                    style="background:#f9fafb;">
                                                    <button type="button"
                                                        class="btn btn-sm btn-outline-danger border-0 btn-remove-tittle position-absolute {{ count($tittleList) <= 1 ? 'd-none' : '' }}"
                                                        style="top:6px;right:6px;">
                                                        <i class="fa-solid fa-xmark"></i>
                                                    </button>
                                                    <div class="row g-2">
                                                        <div class="col-sm-5">
                                                            <label class="form-label text-dark mb-1"
                                                                style="font-size:.8rem;">Tanggal Berita</label>
                                                            <input type="date"
                                                                class="form-control form-control-sm tittle-tanggal"
                                                                name="issues[{{ $ii }}][r_tittles][{{ $ti }}][tanggal]"
                                                                value="{{ $tittle['tanggal'] ?? '' }}">
                                                        </div>
                                                        <div class="col-sm-7">
                                                            <label class="form-label text-dark mb-1"
                                                                style="font-size:.8rem;">Sumber Platform <span
                                                                    class="text-danger">*</span></label>
                                                            <select class="form-select form-select-sm tittle-platform"
                                                                name="issues[{{ $ii }}][r_tittles][{{ $ti }}][source]"
                                                                onchange="toggleOtherName(this)">
                                                                @foreach ($sources as $si => $sv)
                                                                    <option value="{{ $sv }}"
                                                                        {{ ($tittle['source'] ?? 'instagram') === $sv ? 'selected' : '' }}>
                                                                        {{ $slabels[$si] }}
                                                                    </option>
                                                                @endforeach
                                                            </select>
                                                        </div>
                                                        <div class="col-12 tittle-other-wrap"
                                                            style="{{ ($tittle['source'] ?? '') === 'other' ? '' : 'display:none;' }}">
                                                            <label class="form-label text-dark mb-1"
                                                                style="font-size:.8rem;">Nama Platform Lainnya <span
                                                                    class="text-danger">*</span></label>
                                                            <input type="text"
                                                                class="form-control form-control-sm tittle-other-name"
                                                                name="issues[{{ $ii }}][r_tittles][{{ $ti }}][other_name]"
                                                                value="{{ $tittle['other_name'] ?? '' }}"
                                                                placeholder="Contoh: Radar Karawang, Kompas, Blog...">
                                                        </div>
                                                        <div class="col-12">
                                                            <label class="form-label text-dark mb-1"
                                                                style="font-size:.8rem;">Judul Berita</label>
                                                            <input type="text"
                                                                class="form-control form-control-sm tittle-judul"
                                                                name="issues[{{ $ii }}][r_tittles][{{ $ti }}][long_tittle]"
                                                                value="{{ $tittle['long_tittle'] ?? '' }}"
                                                                placeholder="Contoh: Jalan Tuparev macet parah akibat proyek...">
                                                        </div>
                                                        <div class="col-12">
                                                            <label class="form-label text-dark mb-1"
                                                                style="font-size:.8rem;">URL Tautan Sumber</label>
                                                            <input type="url"
                                                                class="form-control form-control-sm tittle-source"
                                                                name="issues[{{ $ii }}][r_tittles][{{ $ti }}][url]"
                                                                value="{{ $tittle['url'] ?? '' }}"
                                                                placeholder="https://...">
                                                        </div>
                                                    </div>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>

                                    {{-- Sub-section: Rekomendasi Komunikasi --}}
                                    <div class="mt-2 p-3 bg-white rounded-3 border">
                                        <div class="d-flex align-items-center justify-content-between mb-2">
                                            <label class="form-label fw-semibold text-dark mb-0"
                                                style="font-size:.85rem;">
                                                Rekomendasi Komunikasi <span class="text-danger">*</span>
                                            </label>
                                            <button type="button"
                                                class="btn btn-outline-secondary btn-sm btn-tambah-rekkom">
                                                <i class="fa-solid fa-plus"></i> Rekkom
                                            </button>
                                        </div>
                                        <div class="rekkom-container">
                                            @php $rekkomList = $isu['comunications'] ?? ['']; @endphp
                                            @foreach ($rekkomList as $ri => $rekkomContent)
                                                <div class="d-flex gap-2 mb-2 rekkom-item">
                                                    <textarea class="form-control form-control-sm rekkom-input" name="issues[{{ $ii }}][comunications][]"
                                                        rows="3" placeholder="Isi rekomendasi komunikasi...">{{ $rekkomContent }}</textarea>
                                                    <button type="button"
                                                        class="btn btn-outline-danger btn-remove-rekkom {{ count($rekkomList) <= 1 ? 'd-none' : '' }}"
                                                        style="flex-shrink:0; align-self:flex-start;">
                                                        <i class="fa-solid fa-xmark"></i>
                                                    </button>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
                <div class="form-section-card">
                    <div class="form-section-header">
                        <div class="d-flex align-items-center gap-3">
                            <span class="step-badge">3</span>
                            <span class="fw-semibold text-dark">Kesimpulan dan Penutup</span>
                        </div>
                    </div>
                    <div class="card-body p-4">
                        <textarea class="form-control @error('conclusion') is-invalid @enderror" id="conclusion" name="conclusion"
                            rows="6" placeholder="Masukkan kesimpulan dan penutup surat...">{{ old('conclusion', $isEdit ? $recomendation->conclusion : '') }}</textarea>
                        @error('conclusion')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>
            </div>

            <!-- KANAN: PRATINJAU-->
            @include('dashboard.document.action.preview.p-rekomendasi')
        </div>{{-- /split-wrapper --}}
        <div class="action-bar-container">
            <button type="button" id="btnOpenModal" class="btn-save">
                <i class="fa-solid fa-floppy-disk me-2"></i> Simpan Surat
            </button>
        </div>
    </form>

    <!-- MODAL SIMPAN/DOWNLOAD -->
    <div class="modal fade" id="modalSimpan" tabindex="-1" aria-labelledby="modalSimpanLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow" style="border-radius: 20px; overflow: hidden;">
                <div class="modal-header bg-light border-bottom-0 px-4 pt-4 pb-2">
                    <h5 class="modal-title fw-bold text-dark" id="modalSimpanLabel">
                        <i class="fa-solid fa-file-signature text-primary me-2"></i>Pilih Aksi
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body px-4 py-4 text-center">
                    <div class="mb-3">
                        <i class="fa-regular fa-circle-question text-primary opacity-75" style="font-size: 4rem;"></i>
                    </div>
                    <p class="text-secondary mb-0" style="font-size: 1.05rem;">
                        Pilih apakah surat akan <strong>disimpan</strong> ke daftar dokumen, atau langsung <strong>Download
                            PDF</strong>.
                    </p>
                </div>
                <div class="modal-footer border-top-0 d-flex justify-content-center gap-3 px-4 pb-4">
                    <button type="button" id="btnSimpanSaja" class="btn btn-outline-primary px-4 py-2 fw-bold"
                        style="border-radius: 8px;">
                        <i class="fa-solid fa-floppy-disk me-1"></i> Simpan Saja
                    </button>
                    <button type="button" id="btnCetakSurat" class="btn btn-primary px-4 py-2 fw-bold"
                        style="border-radius: 8px; background: linear-gradient(135deg, #2563eb, #1e3a8a); border: none; box-shadow: 0 4px 12px rgba(37,99,235,0.3);">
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
    <script>
        function toggleOtherName(selectEl) {
            var wrap = selectEl.closest('.tittle-item').querySelector('.tittle-other-wrap');
            if (!wrap) return;
            wrap.style.display = selectEl.value === 'other' ? '' : 'none';
            var input = wrap.querySelector('.tittle-other-name');
            if (input && selectEl.value !== 'other') input.value = '';
        }
    </script>
@endpush
