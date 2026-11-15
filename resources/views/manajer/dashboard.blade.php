<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dashboard Manajer - Kedai Kopi Senja</title>
    @vite(['resources/css/app.css'])
</head>
<body class="bg-light">
    <nav class="navbar navbar-dark bg-dark px-4 shadow-sm">
        <span class="navbar-brand fw-bold">Kedai Kopi Senja - Manajer Area</span>
        <form action="{{ route('logout') }}" method="POST" class="d-inline">
            @csrf
            <button type="submit" class="btn btn-outline-light btn-sm">Logout</button>
        </form>
    </nav>

    <div class="container mt-4">
        <div class="alert alert-success">
            Selamat datang, <strong>{{ Auth::user()->name }}</strong>! Anda login sebagai <strong>Manajer</strong>.
        </div>
        <p class="text-muted">Di sini tempat Manajer mengelola Menu, Bahan Baku, Resep, dan Laporan.</p>
    </div>
</body>
</html>