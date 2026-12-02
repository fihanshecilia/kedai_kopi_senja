@extends('layouts.app')

@section('title', 'Laporan')

@section('content')
    <div class="eyebrow">RINGKASAN USAHA</div><h1 class="h3 mb-3">Laporan dan HPP</h1>
    <form method="GET" class="row g-2 mb-4">
        <div class="col-md-4"><label class="form-label">Dari</label><input class="form-control" type="date" name="from" value="{{ $from }}" required></div>
        <div class="col-md-4"><label class="form-label">Sampai</label><input class="form-control" type="date" name="to" value="{{ $to }}" required></div>
        <div class="col-md-4 d-flex align-items-end"><button class="btn btn-dark">Tampilkan</button></div>
    </form>
    <div class="row g-3 mb-4">
        <div class="col-md-6"><div class="card stat-card h-100"><div class="card-body d-flex align-items-center gap-3">
            <span class="stat-icon"><i class="bi bi-receipt" aria-hidden="true"></i></span><div>
            <div class="text-muted">Transaksi selesai pada periode</div>
            <div class="fs-4 fw-semibold">{{ $transactionCount }}</div></div>
        </div></div></div>
        <div class="col-md-6"><div class="card stat-card h-100"><div class="card-body d-flex align-items-center gap-3">
            <span class="stat-icon stat-icon-sage"><i class="bi bi-currency-exchange" aria-hidden="true"></i></span><div>
            <div class="text-muted">Total pendapatan pada periode</div>
            <div class="fs-4 fw-semibold">Rp {{ number_format($totalRevenue, 0, ',', '.') }}</div></div>
        </div></div></div>
    </div>
    <div class="card mb-4"><div class="card-body">
        <h2 class="h5">Penjualan per menu (pesanan selesai)</h2>
        <table class="table"><thead><tr><th>Menu</th><th>Porsi</th><th>Penjualan</th></tr></thead><tbody>
        @forelse ($sales as $sale)<tr><td>{{ $sale['nama'] }}</td><td>{{ $sale['jumlah'] }}</td><td>Rp {{ number_format($sale['penjualan'], 0, ',', '.') }}</td></tr>
        @empty<tr><td colspan="3" class="text-center">Tidak ada transaksi selesai pada periode ini.</td></tr>@endforelse
        </tbody></table>
    </div></div>
    <div class="card mb-4"><div class="card-body">
        <h2 class="h5">HPP dan margin</h2>
        <div class="table-responsive"><table class="table"><thead><tr><th>Menu</th><th>Harga Jual</th><th>HPP / porsi</th><th>Margin / porsi</th></tr></thead><tbody>
        @foreach ($margins as $row)
            <tr><td>{{ $row['menu']->nama }}</td><td>Rp {{ number_format($row['menu']->harga_jual, 0, ',', '.') }}</td>
                @if (is_null($row['hpp']))<td colspan="2" class="text-warning">Belum dapat dihitung (resep atau harga bahan belum tersedia).</td>
                @else<td>Rp {{ number_format($row['hpp'], 2, ',', '.') }}</td><td>Rp {{ number_format($row['margin'], 2, ',', '.') }}</td>@endif
            </tr>
        @endforeach
        </tbody></table></div>
    </div></div>
    <div class="card"><div class="card-body">
        <h2 class="h5">Bahan menipis</h2>
        <ul class="mb-0">@forelse ($lowStock as $bahan)<li>{{ $bahan->nama }}: tersedia {{ $bahan->stok - $bahan->stok_direservasi }} {{ $bahan->satuan_dasar }} (minimum {{ $bahan->batas_minimum }})</li>@empty<li>Tidak ada bahan menipis.</li>@endforelse</ul>
    </div></div>
    <div class="card mt-4"><div class="card-body">
        <h2 class="h5">Jam ramai</h2>
        <p class="text-muted small">Jumlah pesanan yang dibuat per jam pada rentang tanggal terpilih.</p>
        <div class="table-responsive"><table class="table align-middle">
            <thead><tr><th>Jam</th><th>Jumlah pesanan</th><th>Volume</th></tr></thead>
            <tbody>
                @foreach ($hourlyOrders as $hour)
                    <tr>
                        <td>{{ $hour['jam'] }}</td>
                        <td>{{ $hour['jumlah'] }}</td>
                        <td><div class="progress" role="progressbar" aria-label="Volume pesanan {{ $hour['jam'] }}" aria-valuenow="{{ $hour['jumlah'] }}" aria-valuemin="0" aria-valuemax="{{ max(1, $hourlyOrders->max('jumlah')) }}">
                            <div class="progress-bar bg-warning" style="width: {{ $hour['persentase'] }}%"></div>
                        </div></td>
                    </tr>
                @endforeach
            </tbody>
        </table></div>
    </div></div>
@endsection
