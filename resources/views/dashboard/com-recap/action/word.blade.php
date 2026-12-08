@extends('dashboard.layouts.app')
@section('title', isset($report) ? 'Edit Laporan Word' : 'Buat Laporan Word')
@push('styles')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
@endpush
@section('content')

<div class="d-flex align-items-center justify-content-between mb-4">
    <div>
        <h4 class="page-title mb-1">{{ isset($report) ? 'Edit Laporan Word' : 'Buat Laporan Word' }}</h4>
        <p class="text-secondary mb-0" style="font-size:0.95rem;">
            Unggah data pengaduan dan rekapitulasi Tangkar &amp; SP4N LAPOR! (.xlsx, periode yang sama). Sistem menghitung jumlah instansi, urutan, dan jumlah pengaduan secara otomatis, lalu pratinjau sebelum mengunduh.
        </p>
    </div>
    <a href="{{ route('comp-recap.index') }}" class="word-btn-back d-flex align-items-center gap-2">
        <i class="fa-solid fa-arrow-left"></i> <span>Kembali</span>
    </a>
</div>

<div class="word-split-wrapper">

    {{-- =================== PANEL KIRI: UPLOAD =================== --}}
    <div class="word-panel word-panel-left">

        <div class="word-panel-header">
            <i class="fa-solid fa-file-arrow-up text-primary me-2"></i>
            <span class="fw-semibold">Import &amp; Konfigurasi</span>
        </div>

        <div class="word-panel-body">

            @if(isset($report) && empty($editData['hasSavedData']))
                <div class="alert alert-info py-2 px-3 mb-3" style="font-size:0.8rem;border-radius:10px;">
                    <i class="fa-solid fa-circle-info me-1"></i>
                    Riwayat laporan ini belum memiliki periode dan empat file Excel tersimpan. Pilih periode dan unggah keempat file Excel sekali untuk melengkapi laporan ini.
                </div>
            @endif

            {{-- SEKSI 1: INFO LAPORAN --}}
            <div class="word-section-label">
                <i class="fa-solid fa-circle-info"></i> Informasi Laporan
            </div>

            <div class="mb-3">
                <label class="word-field-label" for="inputNamaLaporan">Nama Laporan <span class="text-danger">*</span></label>
                <input type="text" id="inputNamaLaporan"
                       class="form-control form-control-sm"
                       placeholder="cth. Laporan Pengaduan Agustus 2025"
                       maxlength="120"
                       value="{{ $editData['namaLaporan'] ?? '' }}">
            </div>

            <div class="mb-4">
                <label class="word-field-label" for="selectBulan">Periode Laporan <span class="text-danger">*</span></label>
                <select id="selectBulan" class="form-select form-select-sm">
                    <option value="">-- Pilih Bulan --</option>
                    @php
                        $bulanList = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
                        $selectedBulan = $editData['bulan'] ?? null;
                    @endphp
                    @foreach($bulanList as $i => $bln)
                        <option value="{{ $i+1 }}" @selected((int) $selectedBulan === ($i + 1))>{{ $bln }}</option>
                    @endforeach
                </select>
                <div class="word-hint-format mt-1">
                    <i class="fa-solid fa-circle-info" style="font-size:.72rem;"></i>
                    Data dihitung dari Januari sampai bulan yang dipilih. Tahun mengikuti data Excel.
                </div>
            </div>

            {{-- SEKSI 2: DATA MENTAH --}}
            <div class="word-section-label">
                <span class="word-badge-tangkar">TANGKAR</span> Data Mentah Tangkar
            </div>
            <div class="mb-4">
                <label class="word-field-label">
                    File pengaduan Tangkar <span class="text-danger">*</span>
                    <span class="word-field-hint">1 file, ribuan–puluhan ribu baris</span>
                </label>
                <div class="word-upload-zone" id="dropZoneTangkar">
                    <input type="file" id="fileTangkar" accept=".xlsx" class="d-none">
                    <div class="word-upload-icon"><i class="fa-solid fa-cloud-arrow-up"></i></div>
                    <div class="word-upload-text">Seret atau <span class="word-upload-link">pilih file</span></div>
                    <div class="word-upload-hint">.xlsx — maks. 256 MB</div>
                    <div class="word-upload-name d-none" id="nameTangkar"></div>
                </div>
                <div class="word-hint-format mt-1">
                    <i class="fa-solid fa-circle-info" style="font-size:.72rem;"></i>
                    Kolom wajib: Tanggal Pengaduan | Kategori | Unit Organisasi | Status
                </div>
            </div>

            <div class="mb-4">
                <label class="word-field-label">
                    Rekapitulasi Tangkar <span class="text-danger">*</span>
                    <span class="word-field-hint">periode sama dengan file pengaduan</span>
                </label>
                <div class="word-upload-zone" id="dropZoneRekapTangkar">
                    <input type="file" id="fileRekapTangkar" accept=".xlsx" class="d-none">
                    <div class="word-upload-icon"><i class="fa-solid fa-table-list"></i></div>
                    <div class="word-upload-text">Seret atau <span class="word-upload-link">pilih file</span></div>
                    <div class="word-upload-hint">.xlsx — No | OPD | Total | Menunggu | Proses | Selesai</div>
                    <div class="word-upload-name d-none" id="nameRekapTangkar"></div>
                </div>
                <div class="word-hint-format mt-1">
                    <i class="fa-solid fa-circle-info" style="font-size:.72rem;"></i>
                    Urutan instansi di daftar isi, BAB III, dan lampiran mengikuti urutan file ini.
                </div>
            </div>

            {{-- SEKSI 3: LAPOR --}}
            <div class="word-section-label">
                <span class="word-badge-lapor">LAPOR!</span> Data Mentah SP4N LAPOR!
            </div>
            <div class="mb-3">
                <label class="word-field-label">
                    File pengaduan LAPOR! <span class="text-danger">*</span>
                    <span class="word-field-hint">1 file</span>
                </label>
                <div class="word-upload-zone" id="dropZoneLapor">
                    <input type="file" id="fileLapor" accept=".xlsx" class="d-none">
                    <div class="word-upload-icon"><i class="fa-solid fa-cloud-arrow-up"></i></div>
                    <div class="word-upload-text">Seret atau <span class="word-upload-link">pilih file</span></div>
                    <div class="word-upload-hint">.xlsx — maks. 256 MB</div>
                    <div class="word-upload-name d-none" id="nameLapor"></div>
                </div>
                <div class="word-hint-format mt-1">
                    <i class="fa-solid fa-circle-info" style="font-size:.72rem;"></i>
                    Kolom wajib: Tanggal Laporan Masuk | Kategori Laporan | Status Detail | Instansi Terdisposisi
                </div>
            </div>
            <div class="mb-3">
                <label class="word-field-label">
                    Rekapitulasi LAPOR! <span class="text-danger">*</span>
                    <span class="word-field-hint">periode sama dengan file pengaduan</span>
                </label>
                <div class="word-upload-zone" id="dropZoneRekap">
                    <input type="file" id="fileRekapLapor" accept=".xlsx" class="d-none">
                    <div class="word-upload-icon"><i class="fa-solid fa-table-list"></i></div>
                    <div class="word-upload-text">Seret atau <span class="word-upload-link">pilih file</span></div>
                    <div class="word-upload-hint">.xlsx — No | Unit Kerja | Total | Belum | Proses | Selesai</div>
                    <div class="word-upload-name d-none" id="nameRekap"></div>
                </div>
            </div>
            {{-- SEKSI 4: PENANDATANGAN --}}
            <div class="word-section-label">
                <i class="fa-solid fa-signature"></i> Penandatangan
            </div>

            <div class="mb-3">
                <label class="word-field-label" for="inputNamaTtd">Nama Kepala Dinas</label>
                <input type="text" id="inputNamaTtd" class="form-control form-control-sm"
                       placeholder="cth. POLTAK S.M.L. TORUAN S.STP., MM"
                       value="{{ $editData['namaTtd'] ?? 'POLTAK S.M.L. TORUAN S.STP., MM' }}">
            </div>
            <div class="mb-3">
                <label class="word-field-label" for="inputNipTtd">NIP</label>
                <input type="text" id="inputNipTtd" class="form-control form-control-sm"
                       placeholder="cth. 19760726 199603 1 003"
                       value="{{ $editData['nipTtd'] ?? '19760726 199603 1 003' }}">
            </div>
            <div class="mb-4">
                <label class="word-field-label" for="inputPangkat">Pangkat / Golongan</label>
                <input type="text" id="inputPangkat" class="form-control form-control-sm"
                       placeholder="cth. Pembina Tingkat I"
                       value="{{ $editData['pangkat'] ?? 'Pembina Tingkat I' }}">
            </div>
            <div class="mb-4">
                <label class="word-field-label" for="inputBulanTtd">Bulan &amp; Tahun Penandatanganan</label>
                <input type="text" id="inputBulanTtd" class="form-control form-control-sm"
                       placeholder="cth. {{ \App\Services\CompRecap\TextHelper::BULAN[(int) date('n')] }} {{ date('Y') }}"
                       value="{{ $editData['bulanTtd'] ?? (\App\Services\CompRecap\TextHelper::BULAN[(int) date('n')] . ' ' . date('Y')) }}">
            </div>

            {{-- ERROR --}}
            <div id="parseError" class="word-alert-error d-none">
                <i class="fa-solid fa-triangle-exclamation me-2"></i>
                <span id="parseErrorMsg"></span>
            </div>

            {{-- TOMBOL --}}
            <div class="d-flex flex-column gap-2 mt-auto pt-3">
                <button type="button" id="btnPreview"
                        class="word-btn-preview w-100 d-flex align-items-center justify-content-center gap-2"
                        disabled>
                    <i class="fa-solid fa-eye"></i> Analisis &amp; Pratinjau
                </button>
                <button type="button" id="btnDownloadWord"
                        class="word-btn-download w-100 d-flex align-items-center justify-content-center gap-2 d-none">
                    <i class="fa-solid fa-file-word"></i>
                    <span id="btnDownloadWordLabel">{{ isset($report) ? 'Simpan Perubahan & Unduh Word' : 'Unduh Laporan Word (.docx)' }}</span>
                </button>
            </div>

        </div>{{-- end word-panel-body --}}
    </div>{{-- end word-panel-left --}}

    {{-- =================== PANEL KANAN: PRATINJAU =================== --}}
    <div class="word-panel word-panel-right">
        <div class="word-panel-header">
            <i class="fa-solid fa-file-word text-primary me-2"></i>
            <span class="fw-semibold">Pratinjau Laporan</span>
            <span class="ms-auto text-muted" style="font-size:0.78rem;" id="previewStatus">Belum ada data</span>
        </div>

        {{-- Placeholder (sebelum ada data) --}}
        <div class="word-preview-placeholder" id="previewPlaceholder">
            <i class="fa-solid fa-file-word" style="font-size:3rem;opacity:0.25;color:#1a6ee8;"></i>
            <p class="mt-3 mb-0" style="font-size:0.9rem;color:#94a3b8;">
                Lengkapi form dan klik <strong>Pratinjau Laporan</strong><br>untuk melihat hasil di sini.
            </p>
        </div>

        {{-- Ringkasan, peringatan & pemetaan instansi (muncul setelah analisis) --}}
        <div class="wd-notes d-none" id="analysisNotes"></div>
        <div class="wd-mapping d-none" id="mappingPanel"></div>

        {{-- Pratinjau isi laporan --}}
        <div class="word-paper-wrap d-none" id="wordPaperWrap">
            <div id="wordPreviewPages" class="wd-doc"></div>
        </div>
    </div>

</div>{{-- end word-split-wrapper --}}

{{-- Spinner overlay --}}
<div id="loadingOverlay" class="word-loading-overlay d-none">
    <div class="word-loading-box">
        <div class="spinner-border text-primary mb-3" style="width:2.5rem;height:2.5rem;"></div>
        <div class="fw-medium text-dark" id="loadingMsg">Memproses file Excel…</div>
    </div>
</div>

@endsection

@push('scripts')
<script>
window.__COMP_CSRF__             = "{{ csrf_token() }}";
window.__COMP_DOWNLOAD_WORD_URL__= "{{ route('comp-recap.download-word') }}";
window.__COMP_ANALYZE_URL__      = "{{ route('comp-recap.analyze') }}";
window.__COMP_PREVIEW_URL__      = "{{ route('comp-recap.preview') }}";
window.__COMP_EDIT_DATA__        = @json($editData ?? null);
</script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
@endpush
