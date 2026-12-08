@extends('dashboard.layouts.app')
@section('title', 'Rekapitulasi Pengaduan')
@push('styles')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
@endpush
@section('content')
<div class="comp-recap-index-page">
<div class="d-flex align-items-center justify-content-between mb-4">
    <div>
        <h4 class="page-title mb-1">Rekapitulasi Pengaduan</h4>
        <p class="text-secondary mb-0" style="font-size: 0.95rem;">Kelola dan pantau semua laporan rekapitulasi yang telah dibuat.</p>
    </div>
    <a href="{{ route('comp-recap.create') }}" class="btn-primary-custom d-flex align-items-center gap-2">
        <i class="fa-solid fa-file-word"></i> <span>Buat Laporan</span>
    </a>
</div>

{{-- Stat Cards --}}
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-lg-4">
        <div class="stat-card h-100 shadow-sm">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="icon-box icon-box-primary d-flex align-items-center justify-content-center flex-shrink-0 ms-1">
                    <i class="fa-solid fa-file-circle-check fa-lg"></i>
                </div>
                <div>
                    <div class="fs-4 fw-bold text-dark">{{ $totalReports }}</div>
                    <div class="text-secondary fw-medium" style="font-size: 0.85rem;">Total Laporan Dibuat</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-lg-4">
        <div class="stat-card h-100 shadow-sm">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="icon-box icon-box-success d-flex align-items-center justify-content-center flex-shrink-0 ms-1">
                    <i class="fa-solid fa-calendar-check fa-lg"></i>
                </div>
                <div>
                    <div class="fs-4 fw-bold text-dark">{{ $reportsThisMonth }}</div>
                    <div class="text-secondary fw-medium" style="font-size: 0.85rem;">Laporan Bulan Ini</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-lg-4">
        <div class="stat-card h-100 shadow-sm">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="icon-box icon-box-info d-flex align-items-center justify-content-center flex-shrink-0 ms-1">
                    <i class="fa-solid fa-calendar-days fa-lg"></i>
                </div>
                <div>
                    <div class="fs-4 fw-bold text-dark">{{ $reportsThisYear }}</div>
                    <div class="text-secondary fw-medium" style="font-size: 0.85rem;">Laporan Tahun Ini</div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Tabel Riwayat --}}
<div class="table-container shadow-sm mb-5">
    <div class="border-bottom d-flex align-items-center justify-content-between px-4 py-3 bg-white">
        <span class="fw-semibold text-dark">Riwayat Laporan</span>
        <div class="input-group search-input-group" style="max-width: 280px;">
            <span class="input-group-text border-end-0">
                <i class="fa-solid fa-magnifying-glass text-muted" id="searchIcon"></i>
                <span class="spinner-border spinner-border-sm text-primary d-none" id="searchSpinner" role="status"
                      style="width: 14px; height: 14px;"></span>
            </span>
            <input type="text" id="searchInput" class="form-control border-start-0 ps-0"
                   placeholder="Cari laporan..." autocomplete="off">
        </div>
    </div>
    <div id="reportTableWrapper" class="p-0">
        @if($reports->isEmpty())
            <div class="text-center py-5 empty-state" id="emptyState">
                <i class="fa-solid fa-folder-open mb-3 d-block" style="font-size: 3.5rem; opacity: 0.5;"></i>
                <h6 class="text-dark mb-1 fw-semibold">Belum ada laporan</h6>
                <p class="mb-0" style="font-size: 0.9rem;">Laporan yang Anda buat akan muncul di sini.</p>
                <a href="{{ route('comp-recap.create') }}" class="btn btn-sm btn-outline-primary mt-3 fw-medium"
                   style="border-radius: 6px;">
                    Buat Laporan Pertama
                </a>
            </div>
        @else
            @include('dashboard.com-recap.partials.history', ['reports' => $reports])
        @endif
    </div>
</div>
</div>
@endsection

@push('scripts')
<script>
window.__RECAP_FLASH_SUCCESS__ = @json(session('success'));
window.__RECAP_FLASH_DELETE__  = @json(session('success_delete'));
window.__RECAP_SEARCH_URL__    = "{{ route('comp-recap.search') }}";
</script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
@endpush
