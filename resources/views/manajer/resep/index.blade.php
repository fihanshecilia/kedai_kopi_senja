@extends('layouts.app')

@section('title', 'Manajemen Resep')

@section('content')
    <h1 class="h3 mb-3">Resep menu</h1>

    <div class="card mb-4">
        <div class="card-body">
            <h2 class="h5">Tambah atau ubah takaran bahan</h2>
            <form action="{{ route('manajer.resep.store') }}" method="POST" class="row g-2">
                @csrf
                <div class="col-md-4">
                    <label class="form-label" for="recipe-menu">Menu</label>
                    <select class="form-select" id="recipe-menu" name="id_menu" required>
                        <option value="">Pilih menu</option>
                        @foreach ($menus as $menu)
                            <option value="{{ $menu->id_menu }}" @selected(old('id_menu', $selectedMenuId) == $menu->id_menu)>
                                {{ $menu->nama }}{{ $menu->status_aktif ? '' : ' (Nonaktif)' }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="recipe-ingredient">Bahan</label>
                    <select class="form-select" id="recipe-ingredient" name="id_bahan" required>
                        <option value="">Pilih bahan</option>
                        @foreach ($bahans as $bahan)
                            <option value="{{ $bahan->id_bahan }}" @selected(old('id_bahan') == $bahan->id_bahan)>
                                {{ $bahan->nama }} ({{ $bahan->satuan_dasar }}){{ $bahan->status_aktif ? '' : ' (Nonaktif)' }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label" for="recipe-amount">Takaran</label>
                    <input class="form-control" id="recipe-amount" type="number" name="takaran" step="0.01" min="0.01" value="{{ old('takaran') }}" required>
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <button class="btn btn-primary w-100">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                    <tr><th>Menu</th><th>Bahan</th><th>Takaran</th><th>Status</th><th>Aksi</th></tr>
                </thead>
                <tbody>
                    @forelse ($recipes as $recipe)
                        <tr>
                            <td>{{ $recipe->menu->nama }}</td>
                            <td>{{ $recipe->bahan->nama }} ({{ $recipe->bahan->satuan_dasar }})</td>
                            <td>{{ $recipe->takaran }}</td>
                            <td><span class="badge bg-{{ $recipe->status_aktif ? 'success' : 'secondary' }}">{{ $recipe->status_aktif ? 'Aktif' : 'Nonaktif' }}</span></td>
                            <td class="text-nowrap">
                                <form action="{{ route('manajer.resep.status', $recipe) }}" method="POST" class="d-inline">
                                    @csrf
                                    @method('PATCH')
                                    <button class="btn btn-sm btn-outline-secondary">{{ $recipe->status_aktif ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                                </form>
                                <form action="{{ route('manajer.resep.destroy', $recipe) }}" method="POST" class="d-inline" onsubmit="return confirm('Apakah Anda yakin ingin menghapus data ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center">Belum ada resep.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
