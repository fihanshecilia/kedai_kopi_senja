<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dashboard Kasir - Kedai Kopi Senja</title>
    @vite(['resources/css/app.css'])
</head>
<body class="bg-light">
    <nav class="navbar navbar-dark bg-secondary px-4 shadow-sm">
        <span class="navbar-brand fw-bold">Kedai Kopi Senja - Kasir Area</span>
        <form action="{{ route('logout') }}" method="POST" class="d-inline">
            @csrf
            <button type="submit" class="btn btn-outline-light btn-sm">Logout</button>
        </form>
    </nav>

    <div class="container mt-4">
        <div class="alert alert-info">
            Selamat datang, <strong>{{ Auth::user()->name }}</strong>! Anda login sebagai <strong>Kasir</strong>.
        </div>
        <p class="text-muted">Di sini tempat Kasir memproses Pesanan pelanggan</p>
    </div>
</body>
</html>