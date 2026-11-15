<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Edit Menu</title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    </head>
<body class="bg-light">
    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <div class="card shadow-sm border-0">
                    <div class="card-body">
                        <h4 class="mb-3">Edit Menu - Kedai Kopi Senja</h4>

                        @if ($errors->any())
                            <div class="alert alert-danger py-2">
                                <ul class="mb-0 ps-3">
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <form action="{{ route('manajer.menu.update', $menu->id_menu) }}" method="POST">
                            @csrf
                            @method('PUT')

                            <div class="mb-3">
                                <label class="form-label">Nama Menu</label>
                                <input type="text" name="nama" class="form-control" required value="{{ old('nama', $menu->nama) }}">
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Kategori</label>
                                <input type="text" name="kategori" class="form-control" required value="{{ old('kategori', $menu->kategori) }}">
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Harga Jual</label>
                                <input type="number" name="harga_jual" class="form-control" required value="{{ old('harga_jual', $menu->harga_jual) }}">
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Status Aktif</label>
                                <select name="status_aktif" class="form-select" required>
                                    <option value="1" {{ old('status_aktif', $menu->status_aktif) == 1 ? 'selected' : '' }}>Aktif</option>
                                    <option value="0" {{ old('status_aktif', $menu->status_aktif) == 0 ? 'selected' : '' }}>Nonaktif</option>
                                </select>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Status Ketersediaan</label>
                                <select name="status_ketersediaan" class="form-select" required>
                                    <option value="tersedia" {{ old('status_ketersediaan', $menu->status_ketersediaan) == 'tersedia' ? 'selected' : '' }}>Tersedia</option>
                                    <option value="habis" {{ old('status_ketersediaan', $menu->status_ketersediaan) == 'habis' ? 'selected' : '' }}>Habis</option>
                                </select>
                            </div>

                            <div class="d-flex justify-content-between">
                                <a href="{{ route('manajer.menu.index') }}" class="btn btn-secondary">Kembali</a>
                                <button type="submit" class="btn btn-dark">Perbarui Menu</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>