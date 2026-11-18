@extends('layouts.app')

@section('title', 'Edit Menu')

@section('content')
    <div class="row justify-content-center mt-4">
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
                            <select name="kategori" class="form-select" required>
                                @foreach ($categories as $category)
                                    <option value="{{ $category }}" @selected(old('kategori', $menu->kategori) === $category)>{{ $category }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Harga Jual</label>
                            <input type="number" name="harga_jual" min="1" step="0.01" class="form-control" required value="{{ old('harga_jual', $menu->harga_jual) }}">
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Status Aktif</label>
                            <select name="status_aktif" class="form-select" required>
                                <option value="1" {{ old('status_aktif', $menu->status_aktif) == 1 ? 'selected' : '' }}>Aktif</option>
                                <option value="0" {{ old('status_aktif', $menu->status_aktif) == 0 ? 'selected' : '' }}>Nonaktif</option>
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
@endsection