<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') - KOBIK</title>
    <link rel="icon" type="image/webp" href="{{ asset('logo.webp') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    @vite(['resources/css/app.css'])
    @stack('styles')
</head>

<body>

    <div id="fabBackdrop"></div>
    <div id="fabNav">
        <button class="fab-main" id="fabMainBtn" aria-label="Menu navigasi">
            <i class="fa-solid fa-bars fab-icon-open"></i>
            <i class="fa-solid fa-xmark fab-icon-close"></i>
        </button>
        <div class="fab-menu" id="fabMenu">
            {{-- Beranda --}}
            <div class="fab-item">
                <a href="{{ route('dashboard') }}"
                    class="fab-mini {{ request()->routeIs('dashboard') ? 'active' : '' }}" aria-label="Beranda">
                    <i class="fa-solid fa-house"></i>
                    <span class="fab-label">Beranda</span>
                </a>
            </div>
            <div class="fab-item">
                <a href="{{ route('documents.index') }}"
                    class="fab-mini {{ request()->routeIs('documents.*') ? 'active' : '' }}"
                    aria-label="Penerbitan Dokumen">
                    <i class="fa-solid fa-file-signature"></i>
                    <span class="fab-label">Penerbitan Dokumen</span>
                </a>
            </div>
            <div class="fab-item">
                <a href="{{ route('comp-recap.index') }}"
                    class="fab-mini {{ request()->routeIs('comp-recap.*') ? 'active' : '' }}"
                    aria-label="Rekapitulasi Pengaduan">
                    <i class="fa-solid fa-chart-column"></i>
                    <span class="fab-label">Rekapitulasi</span>
                </a>
            </div>
            @if (Auth::user()->role === 'admin')
                <div class="fab-item">
                    <a href="{{ route('staff.index') }}"
                        class="fab-mini {{ request()->routeIs('staff.*') ? 'active' : '' }}" aria-label="Akun Staff">
                        <i class="fa-solid fa-users"></i>
                        <span class="fab-label">Akun Staff</span>
                    </a>
                </div>
                <div class="fab-item">
                    <a href="{{ route('track.index') }}"
                        class="fab-mini {{ request()->routeIs('track.*') ? 'active' : '' }}"
                        aria-label="Riwayat Aktivitas">
                        <i class="fa-solid fa-clock-rotate-left"></i>
                        <span class="fab-label">Riwayat Aktivitas</span>
                    </a>
                </div>
            @endif
        </div>
    </div>
    <form action="{{ route('logout') }}" method="POST" id="formLogout" class="d-none">
        @csrf
    </form>
    <div id="page-content-wrapper">
        <header class="top-app-bar">
            <a href="{{ route('dashboard') }}" class="topbar-brand">
                <div class="topbar-brand-icon"><img src="{{ asset('logo.webp') }}" alt="KOBIK" style="width:28px;height:28px;object-fit:contain;filter:drop-shadow(0 2px 6px rgba(0,0,0,0.3)) drop-shadow(0 1px 2px rgba(0,0,0,0.2));"></div>
                <span class="topbar-brand-name d-none d-sm-inline">KOBIK</span>
            </a>
            <h1 class="top-app-bar-title">@yield('title', 'Dashboard')</h1>
            <div class="topbar-user">
                <div class="topbar-user-text d-none d-md-block">
                    <div class="topbar-user-name">{{ Auth::user()->name }}</div>
                    <div>
                        @if (Auth::user()->role === 'admin')
                            <span class="role-chip admin">Administrator</span>
                        @else
                            <span class="role-chip staff">Staff Pegawai</span>
                        @endif
                    </div>
                </div>
                <div style="position:relative;">
                    <button class="avatar-btn" id="avatarBtn" aria-label="Menu pengguna" aria-haspopup="true"
                        aria-expanded="false">
                        <i class="fa-solid fa-user"></i>
                    </button>
                    <div class="avatar-dropdown" id="avatarDropdown" role="menu">
                        <div class="avatar-dropdown-header">
                            <div class="avatar-dropdown-name">{{ Auth::user()->name }}</div>
                            <div class="avatar-dropdown-sub">{{ Auth::user()->email }}</div>
                        </div>
                        <a href="{{ route('profile.show') }}"
                            class="avatar-dropdown-item {{ request()->routeIs('profile.*') ? 'fw-semibold' : '' }}"
                            role="menuitem">
                            <i class="fa-solid fa-circle-user"></i>
                            <span>Profil Saya</span>
                        </a>
                        <button type="button" class="avatar-dropdown-item danger" id="btnLogout" role="menuitem">
                            <i class="fa-solid fa-arrow-right-from-bracket"></i>
                            <span>Keluar</span>
                        </button>
                    </div>
                </div>
            </div>
        </header>
        <main class="content-area">
            @yield('content')
        </main>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    @vite(['resources/js/app.js'])
    @stack('scripts')
</body>

</html>
