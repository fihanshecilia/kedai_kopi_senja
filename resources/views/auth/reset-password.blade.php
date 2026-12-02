<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Reset Password - Kedai Kopi Senja</title>
    @vite(['resources/css/app.css'])
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
</head>
<body class="login-body">
    <main class="login-layout">
        <section class="login-story">
            <div class="login-story-copy">
                <div class="eyebrow">KEAMANAN AKUN</div>
                <h1>Buat password baru untuk akun Anda.</h1>
            </div>
            <span class="login-footer-note">KEDAI KOPI SENJA <span>·</span> SISTEM OPERASIONAL</span>
        </section>
        <section class="login-panel">
            <div class="login-card">
                <div class="login-heading">
                    <div class="eyebrow">PASSWORD BARU</div>
                    <h2>Reset password</h2>
                </div>
                @if ($errors->any())
                    <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
                @endif
                <form action="{{ route('password.store') }}" method="POST">
                    @csrf
                    <input type="hidden" name="token" value="{{ $token }}">
                    <div class="mb-3">
                        <label for="email" class="form-label">Email</label>
                        <input id="email" class="form-control" type="email" name="email" value="{{ old('email', $email) }}" required autocomplete="email">
                    </div>
                    <div class="mb-3">
                        <label for="password" class="form-label">Password baru</label>
                        <input id="password" class="form-control" type="password" name="password" minlength="8" required autocomplete="new-password">
                    </div>
                    <div class="mb-3">
                        <label for="password_confirmation" class="form-label">Konfirmasi password</label>
                        <input id="password_confirmation" class="form-control" type="password" name="password_confirmation" minlength="8" required autocomplete="new-password">
                    </div>
                    <button class="btn btn-primary w-100" type="submit">Simpan password baru</button>
                </form>
            </div>
        </section>
    </main>
</body>
</html>
