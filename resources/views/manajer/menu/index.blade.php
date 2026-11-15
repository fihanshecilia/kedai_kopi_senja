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
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2>Daftar Menu - Kedai Kopi Senja</h2>
            <a href="{{ route('manajer.menu.create') }}" class="btn btn-dark btn-sm">+ Tambah Menu</a>
        </div>

        @if (session('success'))
            <div class="alert alert-success py-2">{{ session('success') }}</div>
        @endif

        <div class="card shadow-sm border-0">
            <div class="card-body">
                <table class="table table-bordered table-striped align-middle">
                    <thead class="table-dark">
                        <tr>
                            <th>No</th>
                            <th>Nama Menu</th>
                            <th>Kategori</th>
                            <th>Harga Jual</th>
                            <th>Status Aktif</th>
                            <th>Ketersediaan</th>
                            <th class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($menus as $menu)
                        <tr>
                            <td>{{ $loop->iteration + ($menus->currentPage() - 1) * $menus->perPage() }}</td>
                            <td>{{ $menu->nama }}</td>
                            <td>{{ $menu->kategori }}</td>
                            <td>Rp {{ number_format($menu->harga_jual, 0, ',', '.') }}</td>
                            <td>
                                <span class="badge bg-{{ $menu->status_aktif ? 'success' : 'secondary' }}">
                                    {{ $menu->status_aktif ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td>
                                <span class="badge bg-{{ $menu->status_ketersediaan == 'tersedia' ? 'primary' : 'danger' }}">
                                    {{ ucfirst($menu->status_ketersediaan) }}
                                </span>
                            </td>
                            <td class="text-center">
                                <a href="{{ route('manajer.menu.edit', $menu->id_menu) }}" class="btn btn-sm btn-warning">Edit</a>

                                <form action="{{ route('manajer.menu.destroy', $menu->id_menu) }}" method="POST" class="d-inline" onsubmit="return confirm('Yakin ingin menghapus menu ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-danger">Hapus</button>
                                </form>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="7" class="text-center text-muted py-3">Menu belum tersedia.</td>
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
</html>