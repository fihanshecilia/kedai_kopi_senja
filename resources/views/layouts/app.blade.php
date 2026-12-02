<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Kedai Kopi Senja')</title>

    @vite(['resources/css/app.css'])
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
</head>
<body class="app-body">
    <div class="app-shell">

        {{-- SIDEBAR --}}
        <aside class="app-sidebar">
            <a class="brand-lockup"
               href="{{ Auth::user()->role === 'manajer' ? route('manajer.menu.index') : route('kasir.pesanan.index') }}">

                <img src="{{ asset('images/logo_kedai.png') }}"
                     alt="Logo Kedai Kopi Senja"
                     class="sidebar-logo">

                <span class="brand-text">
                    <strong>Kedai Kopi</strong>
                    <small>Senja</small>
                </span>
            </a>

            <div class="sidebar-caption">
                {{ Auth::user()->role === 'manajer' ? 'PANEL MANAJER' : 'AREA KASIR' }}
            </div>

            <nav class="sidebar-nav" aria-label="Navigasi utama">

                @if (Auth::user()->role === 'manajer')

                    <a class="sidebar-link {{ request()->routeIs('manajer.menu.*') ? 'active' : '' }}"
                       href="{{ route('manajer.menu.index') }}">
                        <i class="bi bi-grid" aria-hidden="true"></i>
                        <span>Manajemen Menu</span>
                    </a>

                    <a class="sidebar-link {{ request()->routeIs('manajer.bahan.*', 'manajer.stok-masuk.*', 'manajer.harga.*') ? 'active' : '' }}"
                       href="{{ route('manajer.bahan.index') }}">
                        <i class="bi bi-box-seam" aria-hidden="true"></i>
                        <span>Bahan &amp; Stok</span>
                    </a>

                    <a class="sidebar-link {{ request()->routeIs('manajer.resep.*') ? 'active' : '' }}"
                       href="{{ route('manajer.resep.index') }}">
                        <i class="bi bi-journal-text" aria-hidden="true"></i>
                        <span>Resep</span>
                    </a>

                    <a class="sidebar-link {{ request()->routeIs('manajer.import-csv.*') ? 'active' : '' }}"
                       href="{{ route('manajer.import-csv.index') }}">
                        <i class="bi bi-file-earmark-spreadsheet" aria-hidden="true"></i>
                        <span>Import CSV</span>
                    </a>

                    <a class="sidebar-link {{ request()->routeIs('manajer.laporan') ? 'active' : '' }}"
                       href="{{ route('manajer.laporan') }}">
                        <i class="bi bi-bar-chart-line" aria-hidden="true"></i>
                        <span>Laporan &amp; HPP</span>
                    </a>

                @elseif (Auth::user()->role === 'kasir')

                    <a class="sidebar-link {{ request()->routeIs('kasir.pesanan.*') ? 'active' : '' }}"
                       href="{{ route('kasir.pesanan.index') }}">
                        <i class="bi bi-receipt" aria-hidden="true"></i>
                        <span>Pemesanan</span>
                    </a>

                @endif
            </nav>

            <div class="sidebar-footer">

                <div class="staff-summary">
                    <span class="staff-avatar">
                        {{ mb_strtoupper(mb_substr(Auth::user()->name, 0, 1)) }}
                    </span>

                    <span class="staff-details">
                        <strong>{{ Auth::user()->name }}</strong>
                        <small>
                            {{ Auth::user()->role === 'manajer' ? 'Manajer / Admin' : 'Kasir' }}
                        </small>
                    </span>
                </div>

                <button class="btn btn-profile"
                        type="button"
                        data-bs-toggle="modal"
                        data-bs-target="#profile-modal">
                    <i class="bi bi-person-gear" aria-hidden="true"></i>
                    Profil &amp; password
                </button>

                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="btn btn-logout">
                        <i class="bi bi-box-arrow-left" aria-hidden="true"></i>
                        Keluar
                    </button>
                </form>
            </div>
        </aside>

        <main class="app-main">

            <header class="mobile-topbar">

                <a class="brand-lockup"
                   href="{{ Auth::user()->role === 'manajer' ? route('manajer.menu.index') : route('kasir.pesanan.index') }}">

                    <img src="{{ asset('images/logo_kedai.png') }}"
                         alt="Logo Kedai Kopi Senja"
                         class="sidebar-logo">
                </a>

                <div class="d-flex align-items-center gap-1">

                    <button class="btn btn-profile"
                            type="button"
                            data-bs-toggle="modal"
                            data-bs-target="#profile-modal"
                            aria-label="Buka profil">
                        <i class="bi bi-person-gear" aria-hidden="true"></i>
                    </button>

                    <form action="{{ route('logout') }}" method="POST">
                        @csrf
                        <button type="submit"
                                class="btn btn-logout"
                                aria-label="Keluar">
                            <i class="bi bi-box-arrow-left" aria-hidden="true"></i>
                        </button>
                    </form>

                </div>
            </header>

            <div class="mobile-nav">

                @if (Auth::user()->role === 'manajer')

                    <a class="{{ request()->routeIs('manajer.menu.*') ? 'active' : '' }}"
                       href="{{ route('manajer.menu.index') }}">
                        Menu
                    </a>

                    <a class="{{ request()->routeIs('manajer.bahan.*', 'manajer.stok-masuk.*', 'manajer.harga.*') ? 'active' : '' }}"
                       href="{{ route('manajer.bahan.index') }}">
                        Bahan &amp; Stok
                    </a>

                    <a class="{{ request()->routeIs('manajer.resep.*') ? 'active' : '' }}"
                       href="{{ route('manajer.resep.index') }}">
                        Resep
                    </a>

                    <a class="{{ request()->routeIs('manajer.laporan') ? 'active' : '' }}"
                       href="{{ route('manajer.laporan') }}">
                        Laporan
                    </a>

                @elseif (Auth::user()->role === 'kasir')

                    <a class="{{ request()->routeIs('kasir.pesanan.*') ? 'active' : '' }}"
                       href="{{ route('kasir.pesanan.index') }}">
                        Pemesanan
                    </a>

                @endif
            </div>

            <div class="app-content">

                @if ($errors->any())
                    <div class="alert alert-danger" role="alert">
                        <i class="bi bi-exclamation-circle me-2" aria-hidden="true"></i>
                        {{ $errors->first() }}
                    </div>
                @endif

                @if (session('success'))
                    <div class="alert alert-success" role="status">
                        <i class="bi bi-check-circle me-2" aria-hidden="true"></i>
                        {{ session('success') }}
                    </div>
                @endif

                @yield('content')

            </div>
        </main>
    </div>

    <div class="modal fade"
         id="profile-modal"
         tabindex="-1"
         aria-labelledby="profile-modal-title"
         aria-hidden="true">

        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">

                    <div class="modal-header">
                        <div>
                            <div class="eyebrow">PENGATURAN AKUN</div>
                            <h2 class="modal-title fs-5" id="profile-modal-title">
                                Ganti password
                            </h2>
                        </div>

                        <button type="button"
                                class="btn-close"
                                data-bs-dismiss="modal"
                                aria-label="Tutup">
                        </button>
                    </div>

                    <div class="modal-body">

                        <p class="text-muted">
                            Kelola email pemulihan dan password akun {{ Auth::user()->name }}.
                        </p>

                        <form action="{{ route('account.email.update') }}" method="POST">
                            @csrf
                            <div class="mb-2">
                                <label class="form-label" for="account-email">Email pemulihan</label>
                                <input id="account-email"
                                       class="form-control"
                                       type="email"
                                       name="email"
                                       value="{{ old('email', Auth::user()->email) }}"
                                       maxlength="255"
                                       autocomplete="email"
                                       required>
                                <div class="form-text">Tautan reset password dikirim melalui Mailpit lokal.</div>
                            </div>
                            <button type="submit" class="btn btn-outline-primary btn-sm">Simpan email</button>
                        </form>

                        <hr>
                        <form action="{{ route('password.update') }}" method="POST">
                            @csrf
                        <div class="mb-3">
                            <label class="form-label" for="password-old">
                                Password lama
                            </label>
                            <input id="password-old"
                                   class="form-control"
                                   type="password"
                                   name="password_lama"
                                   autocomplete="current-password"
                                   required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label" for="password-new">
                                Password baru
                            </label>
                            <input id="password-new"
                                   class="form-control"
                                   type="password"
                                   name="password_baru"
                                   minlength="8"
                                   autocomplete="new-password"
                                   required>
                        </div>

                        <div>
                            <label class="form-label" for="password-confirm">
                                Konfirmasi password baru
                            </label>
                            <input id="password-confirm"
                                   class="form-control"
                                   type="password"
                                   name="password_baru_confirmation"
                                   minlength="8"
                                   autocomplete="new-password"
                                   required>
                        </div>

                    </div>

                    <div class="modal-footer">
                        <button type="button"
                                class="btn btn-outline-secondary"
                                data-bs-dismiss="modal">
                            Batal
                        </button>

                        <button type="submit" class="btn btn-primary">
                            Simpan password
                        </button>
                    </div>
                        </form>
            </div>
        </div>
    </div>

    @vite(['resources/js/app.js'])
    @stack('scripts')

</body>
</html>
