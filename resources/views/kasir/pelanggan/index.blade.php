@extends('layouts.app')

@section('title', 'Data Pelanggan')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h1 class="h3 mb-0">Data pelanggan</h1>
        <a class="btn btn-outline-dark" href="{{ route('kasir.pesanan.index') }}">Kembali ke pesanan</a>
    </div>

    @if (session('temporary_password'))
        <div class="alert alert-info">Password sementara: <strong>{{ session('temporary_password') }}</strong>. Minta pelanggan menggantinya saat masuk kembali.</div>
    @endif

    <div class="card">
        <div class="card-body">
            <form method="GET" action="{{ route('kasir.pelanggan.index') }}" class="row g-2 mb-3">
                <div class="col-md-9">
                    <label class="form-label" for="customer-search">Cari nama atau nomor HP</label>
                    <input class="form-control" id="customer-search" name="q" value="{{ $filters['q'] ?? '' }}">
                </div>
                <div class="col-md-3 d-flex align-items-end gap-2">
                    <button class="btn btn-outline-dark" type="submit">Cari</button>
                    <a class="btn btn-link" href="{{ route('kasir.pelanggan.index') }}">Reset</a>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table align-middle">
                    <thead><tr><th>Nama pelanggan</th><th>Nomor HP</th><th>Jumlah pesanan</th><th></th></tr></thead>
                    <tbody>
                        @forelse ($pelanggans as $pelanggan)
                            <tr>
                                <td>{{ $pelanggan->name }}</td>
                                <td>{{ $pelanggan->nomor_hp }}</td>
                                <td>{{ $pelanggan->pesanans_count }}</td>
                                <td><a class="btn btn-sm btn-outline-primary" href="{{ route('kasir.pelanggan.show', $pelanggan) }}">Detail pelanggan</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center text-muted">Pelanggan tidak ditemukan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $pelanggans->links() }}
        </div>
    </div>
@endsection
