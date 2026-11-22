@extends('layouts.app')

@section('title', 'Ubah Bahan')

@section('content')
    <div class="card"><div class="card-body">
        <h1 class="h4">Ubah bahan</h1>
        <form action="{{ route('manajer.bahan.update', $bahan) }}" method="POST">
            @csrf
            @method('PUT')
            <div class="mb-3"><label class="form-label">Nama</label><input class="form-control" name="nama" value="{{ old('nama', $bahan->nama) }}" required maxlength="255"></div>
            <div class="mb-3"><label class="form-label">Satuan dasar</label>
                <select class="form-select" name="satuan_dasar" required>
                    @foreach (['g', 'ml', 'pcs'] as $unit)
                        <option value="{{ $unit }}" @selected(old('satuan_dasar', $bahan->satuan_dasar) === $unit)>{{ $unit }}</option>
                    @endforeach
                </select>
            </div>
            <div class="mb-3"><label class="form-label">Harga satuan (Rp)</label><input class="form-control" type="number" step="0.01" min="0.01" name="harga_satuan" value="{{ old('harga_satuan', $bahan->harga_satuan) }}" required></div>
            <div class="mb-3"><label class="form-label">Batas stok minimum</label><input class="form-control" type="number" step="0.01" min="0" name="batas_minimum" value="{{ old('batas_minimum', $bahan->batas_minimum) }}" required></div>
            <p class="text-muted">Harga dapat diubah di sini atau disinkronkan dari supplier. Stok fisik diperbarui melalui Stok Masuk.</p>
            <button class="btn btn-dark">Simpan perubahan</button>
        </form>
    </div></div>
@endsection
