@extends('dashboard.layouts.app')

@section('title', 'Riwayat Aktivitas')

@section('content')
    <div class="d-flex align-items-center justify-content-between mb-4">
        <div>
            <h5 class="fw-bold mb-1">Riwayat Aktivitas</h5>
            <p class="text-muted mb-0" style="font-size:0.9rem;">
                Pantau semua aksi pembuatan, pengeditan, dan penghapusan dokumen oleh staff.
            </p>
        </div>
    </div>
    <div class="filter-card mb-4">
        <div class="row g-3 align-items-end">
            <div class="col-12 col-sm-6 col-lg-3">
                <div class="filter-label">Dari Tanggal</div>
                <input type="date" id="filterFrom" class="form-control" value="{{ request('from') }}">
            </div>
            <div class="col-12 col-sm-6 col-lg-3">
                <div class="filter-label">Sampai Tanggal</div>
                <input type="date" id="filterTo" class="form-control" value="{{ request('to') }}">
            </div>
            <div class="col-12 col-sm-6 col-lg-2">
                <div class="filter-label">Jenis Dokumen</div>
                <select id="filterType" class="form-select">
                    <option value="all">Semua</option>
                    <option value="rekomendasi">Surat Rekomendasi</option>
                    <option value="medsos">Media Sosial</option>
                    <option value="koran">Koran</option>
                </select>
            </div>
            <div class="col-12 col-sm-6 col-lg-2">
                <div class="filter-label">Aksi</div>
                <select id="filterAction" class="form-select">
                    <option value="all">Semua</option>
                    <option value="create">Membuat</option>
                    <option value="edit">Mengedit</option>
                    <option value="delete">Menghapus</option>
                </select>
            </div>
            <div class="col-12 col-lg-2 d-flex gap-2">
                <button class="btn-filter-apply w-100" id="btnApply">
                    <i class="fa-solid fa-magnifying-glass me-1"></i> Filter
                </button>
                <button class="btn-filter-reset" id="btnReset" title="Reset filter">
                    <i class="fa-solid fa-rotate-left"></i>
                </button>
            </div>

        </div>
    </div>
    <div class="track-wrapper">
        <div class="track-header">
            <span class="fw-semibold text-dark" style="font-size:0.95rem;">
                <i class="fa-solid fa-list-ul me-2 text-primary"></i>Daftar Aktivitas
            </span>
            <span class="text-muted" id="infoFilter" style="font-size:0.82rem;"></span>
        </div>
        <div id="listContainer">
            <div class="text-center py-5">
                <div class="spinner-border text-primary" role="status">
                    <span class="visually-hidden">Memuat...</span>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        window.__KOBIK_TRACK_LIST_URL__ = "{{ route('track.list') }}";
    </script>
@endpush
