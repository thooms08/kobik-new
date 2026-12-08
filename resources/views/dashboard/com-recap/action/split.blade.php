@extends('dashboard.layouts.app')
@section('title', 'Buat Laporan PDF')
@push('styles')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
@endpush
@section('content')
<div class="comp-recap-split-page">

<div class="d-flex align-items-center justify-content-between mb-4">
    <div>
        <h4 class="page-title mb-1">Buat Laporan PDF</h4>
        <p class="text-secondary mb-0" style="font-size:0.95rem;">
            Import file Excel rekapitulasi &amp; pengaduan Tangkar dan SP4N LAPOR!, lalu pratinjau sebelum mengunduh PDF.
        </p>
    </div>
    <a href="{{ route('comp-recap.index') }}" class="btn-back-custom d-flex align-items-center gap-2">
        <i class="fa-solid fa-arrow-left"></i> <span>Kembali</span>
    </a>
</div>

<div class="split-panel-wrapper comp-recap-split">

    {{-- =================== PANEL KIRI: UPLOAD =================== --}}
    <div class="split-panel split-panel-left">

        <div class="split-panel-header">
            <i class="fa-solid fa-file-arrow-up text-primary me-2"></i>
            <span class="fw-semibold">Import &amp; Konfigurasi</span>
        </div>

        <div class="split-panel-body">

            {{-- SEKSI 1: INFO LAPORAN --}}
            <div class="section-divider-label">
                <i class="fa-solid fa-circle-info"></i> Informasi Laporan
            </div>

            <div class="field-group mb-3">
                <label class="field-label" for="inputNamaLaporan">Nama Laporan <span class="text-danger">*</span></label>
                <input type="text" id="inputNamaLaporan" class="form-control form-control-sm field-input"
                       placeholder="cth. Laporan Pengaduan Agustus 2025" maxlength="120">
            </div>

            {{-- Jenis Periode --}}
            <div class="field-group mb-3">
                <label class="field-label" for="selectJenis">Jenis Laporan <span class="text-danger">*</span></label>
                <select id="selectJenis" class="form-select form-select-sm field-select">
                    <option value="">-- Pilih Jenis --</option>
                    <option value="bulanan">Bulanan</option>
                    <option value="semester1">Semester I (Januari – Juni)</option>
                    <option value="semester2">Semester II (Juli – Desember)</option>
                    <option value="tahunan">Tahunan</option>
                </select>
            </div>

            {{-- Bulanan: bulan + tahun --}}
            <div id="periodeBulanan" class="field-group mb-4 d-none">
                <label class="field-label">Bulan &amp; Tahun <span class="text-danger">*</span></label>
                <div class="d-flex gap-2">
                    <select id="selectBulan" class="form-select form-select-sm field-select">
                        <option value="">-- Bulan --</option>
                        @php $bulanList = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember']; @endphp
                        @foreach($bulanList as $i => $bln)
                            <option value="{{ $i+1 }}" data-label="{{ $bln }}">{{ $bln }}</option>
                        @endforeach
                    </select>
                    <input type="number" id="inputTahunBulanan" class="form-control form-control-sm field-input"
                           placeholder="Tahun" min="2020" max="2099" value="{{ date('Y') }}" style="max-width:100px;">
                </div>
            </div>

            {{-- Semester: hanya tahun --}}
            <div id="periodeSemester" class="field-group mb-4 d-none">
                <label class="field-label">Tahun <span class="text-danger">*</span></label>
                <div class="d-flex align-items-center gap-3">
                    <input type="number" id="inputTahunSemester" class="form-control form-control-sm field-input"
                           placeholder="Tahun" min="2020" max="2099" value="{{ date('Y') }}" style="max-width:100px;">
                    <span id="labelRentangSemester" class="periode-rentang-badge"></span>
                </div>
            </div>

            {{-- Tahunan: hanya tahun --}}
            <div id="periodeTahunan" class="field-group mb-4 d-none">
                <label class="field-label">Tahun <span class="text-danger">*</span></label>
                <div class="d-flex align-items-center gap-3">
                    <input type="number" id="inputTahunTahunan" class="form-control form-control-sm field-input"
                           placeholder="Tahun" min="2020" max="2099" value="{{ date('Y') }}" style="max-width:100px;">
                    <span class="periode-rentang-badge">Januari – Desember</span>
                </div>
            </div>

            {{-- SEKSI 2: FILE TANGKAR --}}
            <div class="section-divider-label">
                <span class="badge-source tangkar me-1">TANGKAR</span> File Tangkar
            </div>

            <div class="field-group mb-3">
                <label class="field-label">
                    Rekapitulasi Tangkar <span class="text-danger">*</span>
                    <span class="field-hint">1 file</span>
                </label>
                <div class="upload-zone" id="dropZoneTangkar">
                    <input type="file" id="fileTangkar" accept=".xlsx,.xls" class="d-none">
                    <div class="upload-zone-icon"><i class="fa-solid fa-cloud-arrow-up"></i></div>
                    <div class="upload-zone-text">Seret atau <span class="upload-link">pilih file</span></div>
                    <div class="upload-zone-hint">.xlsx / .xls — maks. 5 MB</div>
                    <div class="upload-zone-filename d-none" id="nameTangkar"></div>
                </div>
                <div class="upload-hint-format mt-1">
                    <i class="fa-solid fa-circle-info" style="font-size:.72rem;"></i>
                    Header: No | OPD | Total | Menunggu | Proses | Selesai | %
                </div>
            </div>

            <div class="field-group mb-4">
                <label class="field-label">
                    Pengaduan per Instansi (Tangkar)
                    <span class="field-hint">bisa lebih dari 1</span>
                </label>
                <div id="multiDropTangkar" class="multi-upload-zone"></div>
                <button type="button" class="btn-add-file" id="btnAddTangkarDetail">
                    <i class="fa-solid fa-plus"></i> Tambah File Pengaduan Tangkar
                    <input type="file" id="fileTangkarDetail" accept=".xlsx,.xls" class="d-none" multiple>
                </button>
                <div class="upload-hint-format mt-1">
                    <i class="fa-solid fa-circle-info" style="font-size:.72rem;"></i>
                    Tiap file = 1 instansi. Header: Kategori | Jumlah
                </div>
            </div>

            {{-- SEKSI 3: FILE LAPOR --}}
            <div class="section-divider-label">
                <span class="badge-source lapor me-1">LAPOR!</span> File SP4N LAPOR!
            </div>

            <div class="field-group mb-3">
                <label class="field-label">
                    Rekapitulasi SP4N LAPOR! <span class="text-danger">*</span>
                    <span class="field-hint">1 file</span>
                </label>
                <div class="upload-zone" id="dropZoneLapor">
                    <input type="file" id="fileLapor" accept=".xlsx,.xls" class="d-none">
                    <div class="upload-zone-icon"><i class="fa-solid fa-cloud-arrow-up"></i></div>
                    <div class="upload-zone-text">Seret atau <span class="upload-link">pilih file</span></div>
                    <div class="upload-zone-hint">.xlsx / .xls — maks. 5 MB</div>
                    <div class="upload-zone-filename d-none" id="nameLapor"></div>
                </div>
                <div class="upload-hint-format mt-1">
                    <i class="fa-solid fa-circle-info" style="font-size:.72rem;"></i>
                    Header: No | Unit Kerja | Total | Belum | Proses | Selesai | %
                </div>
            </div>

            <div class="field-group mb-4">
                <label class="field-label">
                    Pengaduan per Instansi (SP4N LAPOR!)
                    <span class="field-hint">bisa lebih dari 1</span>
                </label>
                <div id="multiDropLapor" class="multi-upload-zone"></div>
                <button type="button" class="btn-add-file" id="btnAddLaporDetail">
                    <i class="fa-solid fa-plus"></i> Tambah File Pengaduan LAPOR!
                    <input type="file" id="fileLaporDetail" accept=".xlsx,.xls" class="d-none" multiple>
                </button>
                <div class="upload-hint-format mt-1">
                    <i class="fa-solid fa-circle-info" style="font-size:.72rem;"></i>
                    Tiap file = 1 instansi. Header: Kategori | Jumlah
                </div>
            </div>

            {{-- SEKSI 4: PENANDATANGAN --}}
            <div class="section-divider-label">
                <i class="fa-solid fa-signature"></i> Penandatangan
            </div>

            <div class="field-group mb-3">
                <label class="field-label" for="inputNamaTtd">Nama Kepala Dinas</label>
                <input type="text" id="inputNamaTtd" class="form-control form-control-sm field-input"
                       placeholder="cth. POLTAK S.M.L. TORUAN S.STP., MM"
                       value="POLTAK S.M.L. TORUAN S.STP., MM">
            </div>
            <div class="field-group mb-3">
                <label class="field-label" for="inputNipTtd">NIP</label>
                <input type="text" id="inputNipTtd" class="form-control form-control-sm field-input"
                       placeholder="cth. 19760726 199603 1 003"
                       value="19760726 199603 1 003">
            </div>
            <div class="field-group mb-4">
                <label class="field-label" for="inputPangkat">Pangkat / Golongan</label>
                <input type="text" id="inputPangkat" class="form-control form-control-sm field-input"
                       placeholder="cth. Pembina Tingkat I"
                       value="Pembina Tingkat I">
            </div>

            {{-- ERROR --}}
            <div id="parseError" class="alert-parse d-none">
                <i class="fa-solid fa-triangle-exclamation me-2"></i>
                <span id="parseErrorMsg"></span>
            </div>

            {{-- TOMBOL --}}
            <div class="d-flex flex-column gap-2 mt-auto pt-3">
                <button type="button" id="btnPreview"
                        class="btn-primary-custom w-100 d-flex align-items-center justify-content-center gap-2"
                        disabled>
                    <i class="fa-solid fa-eye"></i> Pratinjau Laporan
                </button>
                <button type="button" id="btnDownloadPdf"
                        class="btn-danger-custom w-100 d-flex align-items-center justify-content-center gap-2 d-none">
                    <i class="fa-solid fa-file-pdf"></i> Unduh Laporan PDF
                </button>
            </div>

        </div>{{-- end panel-body --}}
    </div>{{-- end panel-left --}}

    {{-- =================== PANEL KANAN: PRATINJAU =================== --}}
    <div class="split-panel split-panel-right">
        <div class="split-panel-header">
            <i class="fa-solid fa-file-lines text-danger me-2"></i>
            <span class="fw-semibold">Pratinjau Laporan PDF</span>
            <span class="ms-auto text-muted" style="font-size:0.78rem;" id="previewStatus">Belum ada data</span>
        </div>
        <div class="split-panel-body preview-area" id="previewArea">
            <div class="preview-placeholder" id="previewPlaceholder">
                <i class="fa-solid fa-file-pdf" style="font-size:3rem;opacity:0.25;color:#dc2626;"></i>
                <p class="mt-3 mb-0" style="font-size:0.9rem;color:#94a3b8;">
                    Lengkapi form dan klik <strong>Pratinjau Laporan</strong><br>untuk melihat hasil di sini.
                </p>
            </div>
            <div id="previewContent" class="split-preview-doc d-none"></div>
        </div>
    </div>

</div>{{-- end split-wrapper --}}

{{-- Spinner overlay --}}
<div id="loadingOverlay" class="loading-overlay d-none">
    <div class="loading-box">
        <div class="spinner-border text-danger mb-3" style="width:2.5rem;height:2.5rem;"></div>
        <div class="fw-medium text-dark" id="loadingMsg">Memproses file Excel…</div>
    </div>
</div>

</div>{{-- end comp-recap-split-page --}}
@endsection

@push('scripts')
<script>
window.__COMP_CSRF__            = "{{ csrf_token() }}";
window.__COMP_DOWNLOAD_PDF_URL__= "{{ route('comp-recap.download-pdf') }}";
</script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
@endpush
