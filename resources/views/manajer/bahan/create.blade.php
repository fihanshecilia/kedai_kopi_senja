@extends('layouts.app')

@section('title', 'Tambah Bahan')

@section('content')
    <div class="card"><div class="card-body">
        <h1 class="h4">Tambah bahan</h1>
        <form action="{{ route('manajer.bahan.store') }}" method="POST">
            @csrf
            <div class="mb-3"><label class="form-label">Nama</label><input class="form-control" name="nama" value="{{ old('nama') }}" required maxlength="255"></div>
            <div class="mb-3"><label class="form-label">Satuan dasar</label>
                <select class="form-select" name="satuan_dasar" required>
                    <option value="g">g</option><option value="ml">ml</option><option value="pcs">pcs</option>
                </select>
            </div>
            <div class="mb-3"><label class="form-label">Harga satuan (Rp)</label><input class="form-control" type="number" step="0.01" min="0.01" name="harga_satuan" value="{{ old('harga_satuan') }}" required></div>
            <div class="mb-3"><label class="form-label">Batas stok minimum</label><input class="form-control" type="number" step="0.01" min="0" name="batas_minimum" value="{{ old('batas_minimum', 0) }}" required></div>
            <p class="text-muted">Stok awal dicatat melalui transaksi Stok Masuk.</p>
            <button class="btn btn-dark">Simpan</button>
            <a class="btn btn-outline-secondary" href="{{ route('manajer.bahan.index') }}">Kembali</a>
        </form>
    </div></div>
@endsection
