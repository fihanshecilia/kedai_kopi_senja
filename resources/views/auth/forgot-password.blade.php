<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Lupa Password - Kedai Kopi Senja</title>
    @vite(['resources/css/app.css'])
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
</head>
<body class="login-body">
    <main class="login-layout">
        <section class="login-story">
            <div class="login-story-copy">
                <div class="eyebrow">BANTUAN AKUN</div>
                <h1>Atur ulang password akun staf.</h1>
            </div>
            <span class="login-footer-note">KEDAI KOPI SENJA <span>·</span> SISTEM OPERASIONAL</span>
        </section>
        <section class="login-panel">
            <div class="login-card">
                <div class="login-heading">
                    <div class="eyebrow">RESET PASSWORD</div>
                    <h2>Kirim tautan reset</h2>
                    <p>Gunakan email pemulihan yang terdaftar di profil.</p>
                </div>
                @if (session('status'))
                    <div class="alert alert-info" role="status">{{ session('status') }}</div>
                @endif
                @if ($errors->any())
                    <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
                @endif
                <form action="{{ route('password.email') }}" method="POST">
                    @csrf
                    <div class="mb-3">
                        <label for="email" class="form-label">Email</label>
                        <input id="email" class="form-control" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="email">
                    </div>
                    <button class="btn btn-primary w-100" type="submit">Kirim tautan reset</button>
                </form>
                <p class="text-center mt-3 mb-0"><a href="{{ route('login') }}">Kembali ke login</a></p>
            </div>
        </section>
    </main>
</body>
</html>
