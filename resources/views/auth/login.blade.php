<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login Staf - Kedai Kopi Senja</title>
    @vite(['resources/css/app.css'])
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
</head>
<body class="login-body">
    <main class="login-layout">
        <section class="login-story">

            <div class="login-story-copy">
                <div class="eyebrow">SENJA DIMULAI DARI SINI</div>
                <h1>Ruang kerja yang hangat, pelayanan yang berkesan.</h1>
                <div class="login-role-list">
                </div>
            </div>

            <span class="login-footer-note">
                KEDAI KOPI SENJA <span>·</span> SISTEM OPERASIONAL
            </span>
        </section>

        <section class="login-panel">
            <div class="login-card">
                <div class="login-heading">
                    <div class="eyebrow">SELAMAT DATANG</div>
                    <h2>Masuk ke akun</h2>
                    <p>Gunakan username dan password yang terdaftar.</p>
                </div>

                @if ($errors->any())
                    <div class="alert alert-danger py-2 small" role="alert">
                        <ul class="mb-0 ps-3">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form action="{{ route('login') }}" method="POST">
                    @csrf

                    <div class="mb-3">
                        <label for="username" class="form-label">Username</label>
                        <div class="input-icon-wrap">
                            <i class="bi bi-person" aria-hidden="true"></i>
                            <input
                                type="text"
                                class="form-control"
                                id="username"
                                name="username"
                                value="{{ old('username') }}"
                                required
                                autofocus
                                autocomplete="username"
                                placeholder="Masukkan username..."
                            >
                        </div>
                    </div>

                    <div class="mb-4">
                        <label for="password" class="form-label">Password</label>
                        <div class="input-icon-wrap">
                            <i class="bi bi-lock" aria-hidden="true"></i>
                            <input
                                type="password"
                                class="form-control"
                                id="password"
                                name="password"
                                required
                                autocomplete="current-password"
                                placeholder="Masukkan password..."
                            >
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary w-100 py-3">
                        <span>Masuk</span>
                        <i class="bi bi-arrow-right ms-2" aria-hidden="true"></i>
                    </button>
                </form>

                <p class="text-center mt-3 mb-0">
                    <a href="{{ route('password.request') }}">Lupa password?</a>
                </p>

                <p class="login-help">
                    <i class="bi bi-shield-lock" aria-hidden="true"></i>
                    Hanya akun Manajer dan Kasir yang dapat masuk.
                </p>
            </div>
        </section>
    </main>
</body>
</html>
