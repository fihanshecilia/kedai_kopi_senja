@extends('layouts.app')

@section('title', 'Detail Pelanggan')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div><div class="eyebrow">MANAJEMEN PELANGGAN</div><h1 class="h3 mb-0">Detail pelanggan</h1></div>
        <a class="btn btn-outline-dark" href="{{ route('kasir.pelanggan.index') }}">Kembali ke daftar</a>
    </div>

    @if (session('temporary_password'))
        <div class="alert alert-info">Password sementara: <strong>{{ session('temporary_password') }}</strong>. Berikan langsung kepada pelanggan dan minta agar segera diganti.</div>
    @endif

    <div class="row g-3 mb-4">
        <div class="col-xl-7">
            <section class="card customer-profile-card h-100">
                <div class="card-body d-flex flex-wrap align-items-center gap-3">
                    <span class="customer-avatar">{{ mb_strtoupper(mb_substr($pelanggan->name, 0, 1)) }}</span>
                    <div class="customer-profile-info">
                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <h2 class="h5 mb-0">{{ $pelanggan->name }}</h2>
                            @if ($pelanggan->must_change_password)
                                <span class="badge text-bg-warning">Wajib ganti password</span>
                            @else
                                <span class="badge text-bg-success">Aktif</span>
                            @endif
                        </div>
                        <div class="text-muted mt-2"><i class="bi bi-telephone me-1" aria-hidden="true"></i>{{ $pelanggan->nomor_hp }}</div>
                        <div class="text-muted small mt-1">Terdaftar {{ $pelanggan->created_at->format('d-m-Y H:i') }}</div>
                    </div>
                </div>
            </section>
        </div>

        <div class="col-xl-5">
            <section class="card reset-password-card h-100">
                <div class="card-body">
                    <div class="section-heading mb-3"><span class="stat-icon stat-icon-warning"><i class="bi bi-shield-lock" aria-hidden="true"></i></span><div><h2 class="h5 mb-1">Reset password</h2><p class="text-muted small mb-0">Akses API pelanggan akan dicabut.</p></div></div>
                    <p class="text-muted small">Password sementara meminta pelanggan menggantinya saat masuk kembali.</p>
                    <form action="{{ route('kasir.pelanggan.password.reset') }}" method="POST" onsubmit="return confirm('Reset password pelanggan ini?')">
                        @csrf
                        <input type="hidden" name="nomor_hp" value="{{ $pelanggan->nomor_hp }}">
                        <button class="btn btn-outline-danger" type="submit"><i class="bi bi-arrow-counterclockwise me-1" aria-hidden="true"></i> Reset password pelanggan</button>
                    </form>
                </div>
            </section>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <div><h2 class="h5 mb-1">Pesanan terbaru</h2><p class="text-muted small mb-0">Riwayat sepuluh pesanan terakhir pelanggan.</p></div>
                <span class="badge text-bg-light">{{ $pelanggan->pesanans->count() }} pesanan ditampilkan</span>
            </div>
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead><tr><th>No.</th><th>Waktu</th><th>Status</th><th>Total</th><th></th></tr></thead>
                    <tbody>
                        @forelse ($pelanggan->pesanans as $pesanan)
                            <tr>
                                <td>#{{ $pesanan->id }}</td>
                                <td>{{ $pesanan->created_at->format('d-m-Y H:i') }}</td>
                                <td>{{ ucfirst($pesanan->status) }}</td>
                                <td>Rp {{ number_format($pesanan->total_harga, 0, ',', '.') }}</td>
                                <td><a class="btn btn-sm btn-outline-primary" href="{{ route('kasir.pesanan.show', $pesanan) }}">Detail / struk</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted">Pelanggan belum memiliki pesanan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
