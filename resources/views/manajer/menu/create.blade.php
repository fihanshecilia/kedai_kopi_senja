@extends('layouts.app')

@section('title', 'Tambah Menu')

@section('content')
    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <h4 class="mb-3">Tambah Menu Baru</h4>

                    <form action="{{ route('manajer.menu.store') }}" method="POST">
                        @csrf
                        <div class="mb-3">
                            <label class="form-label">Nama Menu</label>
                            <input type="text" name="nama" class="form-control" required value="{{ old('nama') }}">
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Kategori</label>
                            <select name="kategori" class="form-select" required>
                                <option value="">Pilih Kategori...</option>
                                <option value="Kopi">Kopi</option>
                                <option value="Non Kopi">Non Kopi</option>
                                <option value="Makanan">Makanan</option>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Harga Jual</label>
                            <input type="number" name="harga_jual" class="form-control" required value="{{ old('harga_jual') }}">
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Status Aktif</label>
                            <select name="status_aktif" class="form-select" required>
                                <option value="1">Aktif</option>
                                <option value="0">Nonaktif</option>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Ketersediaan</label>
                            <select name="status_ketersediaan" class="form-select" required>
                                <option value="tersedia">Tersedia</option>
                                <option value="habis">Habis</option>
                            </select>
                        </div>

                        <button type="submit" class="btn btn-dark w-100">Simpan Menu</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection