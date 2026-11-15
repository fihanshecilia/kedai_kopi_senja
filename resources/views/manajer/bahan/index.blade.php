@extends('layouts.app')

@section('title', 'Data Bahan Baku')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4>Data Bahan Baku & Stok</h4>
    </div>

    @if (session('success'))
        <div class="alert alert-success py-2">{{ session('success') }}</div>
    @endif

    <div class="card border-0 shadow-sm">
        <div class="card-body">
            <table class="table table-hover align-middle">
                <thead class="table-dark">
                    <tr>
                        <th>Nama Bahan</th>
                        <th>Satuan Dasar</th>
                        <th>Harga Satuan</th>
                        <th>Stok Saat Ini</th>
                        <th>Batas Minimum</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($bahans as $bahan)
                        <tr>
                            <td class="fw-semibold">{{ $bahan->nama }}</td>
                            <td>{{ $bahan->satuan_dasar }}</td>
                            <td>Rp {{ number_format($bahan->harga_satuan, 0, ',', '.') }}</td>
                            <td>{{ $bahan->stok }}</td>
                            <td>{{ $bahan->batas_minimum }}</td>
                            <td>
                                @if ($bahan->stok <= $bahan->batas_minimum)
                                    <span class="badge bg-danger">Menipis</span>
                                @else
                                    <span class="badge bg-success">Aman</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted py-3">Belum ada data bahan baku.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
            {{ $bahans->links() }}
        </div>
    </div>
@endsection