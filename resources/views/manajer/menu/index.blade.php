<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Manajemen Menu</title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <div class="container mt-5">
        <h2 class="mb-4">Daftar Menu - Kedai Kopi Senja</h2>
        <div class="card shadow-sm">
            <div class="card-body">
                <table class="table table-bordered table-striped">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Nama Menu</th>
                            <th>Kategori</th>
                            <th>Harga Jual</th>
                            <th>Status Aktif</th>
                            <th>Status Ketersediaan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($menus as $menu)
                        <tr>
                            <td>{{ $loop->iteration + ($menus->currentPage() -  1) * $menus->perPage() }}</td>
                        <td>{{ $menu->nama }}</td>
                        <td>{{ $menu->kategori }}</td>
                        <td>Rp {{ number_format($menu->harga_jual, 0, ',', '.') }}</td>
                        <td>
                            <span class="badge bg-{{ $menu->status_ketersediaan == 'tersedia' ? 'success' : 'secondary' }}">
                                {{ $menu->status_ketersediaan }}
                            </span>
                        </td>
                        <td>
                            <a href="#" class="btn btn-sm btn-warning">Edit</a>

                            <form action="#" method="POST" class="d-inline" onsubmit="return confirm('Hapus menu ini?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-danger">Hapus</button>
                            </form>
                        </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" class="text-center">Menu belum tersedia.</td>
                        </tr>
                        @endforelse 
                    </tbody>
                </table>
                <div class="d-flex justify-content-end">
                    {{ $menus->links() }}
                </div>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>