@extends('layouts.app')

@section('title', 'Manajemen Menu')

@section('content')
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
            <div><div class="eyebrow">KATALOG PRODUK</div><h1 class="h3 mb-0">Manajemen Menu</h1></div>
            <a href="{{ route('manajer.menu.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i> Tambah Menu</a>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-sm-6 col-xl-4"><div class="card stat-card h-100"><div class="card-body d-flex align-items-center gap-3">
                <span class="stat-icon"><i class="bi bi-grid" aria-hidden="true"></i></span>
                <div><div class="text-muted small">Menu terdaftar</div><div class="fs-4 fw-semibold">{{ $menus->total() }}</div></div>
            </div></div></div>
            <div class="col-sm-6 col-xl-8"><div class="card note-card h-100"><div class="card-body d-flex align-items-center">
                <div><div class="text-muted small">Katalog kedai</div><div class="fw-semibold">Perubahan menu akan langsung tersedia pada pemesanan Kasir.</div></div>
            </div></div></div>
        </div>

        <div class="card shadow-sm border-0">
            <div class="card-body">
                <div class="table-responsive">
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
                                <form action="{{ route('manajer.menu.status', $menu) }}" method="POST" class="d-inline">
                                    @csrf
                                    @method('PATCH')
                                    <button class="btn btn-sm btn-outline-secondary">{{ $menu->status_aktif ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                                </form>
                                <form action="{{ route('manajer.menu.destroy', $menu) }}" method="POST" class="d-inline" onsubmit="return confirm('Apakah Anda yakin ingin menghapus data ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger">Hapus</button>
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
                </div>
                <div class="table-pagination">
                    {{ $menus->onEachSide(1)->links('pagination::bootstrap-5') }}
                </div>
            </div>
        </div>
@endsection