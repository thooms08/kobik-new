@extends('dashboard.layouts.app')

@section('title', 'Beranda')

@section('content')
    <div class="row justify-content-center">
        <div class="col-12 col-xl-10">
            <div class="welcome-card mb-4">
                <div class="welcome-icon-wrap">
                    <img src="{{ asset('logo.webp') }}" alt="KOBIK"
                         style="display:block;width:72px;height:72px;object-fit:contain;margin:0 auto 1.25rem;filter:drop-shadow(0 4px 12px rgba(0,0,0,0.25)) drop-shadow(0 2px 4px rgba(0,0,0,0.15));">
                </div>
                @if (Auth::user()->role === 'admin')
                    <h2 class="welcome-title">Selamat Datang, Admin!</h2>
                    <p class="welcome-body">
                        Anda memiliki kendali penuh atas sistem KOBIK ini. Kelola dokumen, akun staff, dan pantau seluruh
                        riwayat aktivitas secara menyeluruh.
                    </p>
                @else
                    <h2 class="welcome-title">Selamat Datang, {{ Auth::user()->name }}!</h2>
                    <p class="welcome-body">
                        Silakan lanjutkan tugas pelayanan publik Anda hari ini. Pastikan seluruh dokumen yang dibuat sesuai
                        dengan Standar Operasional Prosedur (SOP).
                    </p>
                @endif
                <div class="welcome-divider"></div>
                <div class="welcome-meta">
                    <div class="welcome-meta-item">
                        <i class="fa-regular fa-clock"></i>
                        <span>{{ now()->format('H:i') }} WIB</span>
                    </div>
                    <div class="welcome-meta-item">
                        <i class="fa-regular fa-calendar-days"></i>
                        <span>{{ now()->translatedFormat('l, d F Y') }}</span>
                    </div>
                </div>
            </div>
            @if (Auth::user()->role === 'admin')
                <div class="row g-3">
                    <div class="col-12 col-md-4">
                        <div class="stat-card primary">
                            <div class="stat-card-text">
                                <h6>Total Penerbitan Dokumen</h6>
                                <h3>{{ $totalDokumen }}</h3>
                            </div>
                            <i class="fa-solid fa-file-contract stat-card-icon"></i>
                        </div>
                    </div>
                    <div class="col-12 col-md-4">
                        <div class="stat-card secondary-green">
                            <div class="stat-card-text">
                                <h6>Total Akun Staff</h6>
                                <h3>{{ $totalStaff }}</h3>
                            </div>
                            <i class="fa-solid fa-user-check stat-card-icon"></i>
                        </div>
                    </div>
                    <div class="col-12 col-md-4">
                        <div class="stat-card tertiary">
                            <div class="stat-card-text">
                                <h6>Total Aktivitas Penerbitan</h6>
                                <h3>{{ $totalAktivitas }}</h3>
                            </div>
                            <i class="fa-solid fa-chart-line stat-card-icon"></i>
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </div>
@endsection
