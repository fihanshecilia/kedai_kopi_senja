@extends('layouts.app')

@section('title', 'Struk Pesanan')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3 no-print">
        <h1 class="h3">Detail / struk pesanan #{{ $pesanan->id }}</h1>
        <button class="btn btn-outline-secondary" type="button" onclick="window.print()">Cetak struk</button>
    </div>
    <div class="card receipt-card"><div class="card-body">
        <p><strong>Nama pada pesanan:</strong> {{ $pesanan->nama_pelanggan }}</p>
        <p><strong>Waktu:</strong> {{ $pesanan->created_at->format('d-m-Y H:i') }}</p>
        <p><strong>Status:</strong> {{ ucfirst($pesanan->status) }}</p>
        <p><strong>Pembayaran:</strong> {{ strtoupper($pesanan->metode_pembayaran) }}</p>
        <table class="table"><thead><tr><th>Menu</th><th>Ukuran</th><th>Jumlah</th><th>Harga</th><th>Diskon</th><th>Subtotal</th></tr></thead><tbody>
            @foreach ($pesanan->detailPesanans as $item)
                <tr><td>{{ $item->nama_menu }}</td><td>{{ ucfirst($item->ukuran) }}</td><td>{{ $item->jumlah }}</td><td>Rp {{ number_format($item->harga_satuan, 0, ',', '.') }}</td><td>{{ number_format($item->diskon_persen, 0, ',', '.') }}%</td><td>Rp {{ number_format($item->subtotal, 0, ',', '.') }}</td></tr>
            @endforeach
        </tbody></table>
        <div class="text-end">
            <div>Subtotal sebelum diskon: Rp {{ number_format($pesanan->subtotal + $pesanan->diskon, 0, ',', '.') }}</div>
            @if ($pesanan->diskon > 0)<div>Diskon: -Rp {{ number_format($pesanan->diskon, 0, ',', '.') }}</div>@endif
            <div>Subtotal setelah diskon: Rp {{ number_format($pesanan->subtotal, 0, ',', '.') }}</div>
            <div>Service (5%): Rp {{ number_format($pesanan->service, 0, ',', '.') }}</div>
            <div>Pajak (10%): Rp {{ number_format($pesanan->pajak, 0, ',', '.') }}</div>
            <strong>Total: Rp {{ number_format($pesanan->total_harga, 0, ',', '.') }}</strong>
        </div>
        <div class="no-print">
        @if ($pesanan->status === 'baru')
            <form class="mt-4" action="{{ route('kasir.pesanan.status', $pesanan) }}" method="POST">
                @csrf @method('PATCH')<input type="hidden" name="action" value="process">
                <button class="btn btn-primary">Proses pesanan</button>
            </form>
            <form class="mt-2" action="{{ route('kasir.pesanan.status', $pesanan) }}" method="POST" onsubmit="return confirm('Batalkan pesanan ini?')">
                @csrf @method('PATCH')<input type="hidden" name="action" value="cancel">
                <button class="btn btn-outline-danger">Batalkan pesanan</button>
            </form>
        @elseif ($pesanan->status === 'diproses')
            <form class="mt-4" action="{{ route('kasir.pesanan.status', $pesanan) }}" method="POST">
                @csrf @method('PATCH')<input type="hidden" name="action" value="complete">
                <button class="btn btn-success">Tandai selesai</button>
            </form>
        @endif
        <a class="btn btn-link mt-3" href="{{ route('kasir.pesanan.index') }}">Kembali ke daftar</a>
        </div>
    </div></div>
@endsection
