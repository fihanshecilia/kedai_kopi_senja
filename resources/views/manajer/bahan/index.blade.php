@extends('layouts.app')

@section('title', 'Data Bahan Baku')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div><div class="eyebrow">INVENTARIS KEDAI</div><h1 class="h3 mb-0">Bahan baku &amp; stok</h1></div>
        <a href="{{ route('manajer.bahan.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i> Tambah bahan</a>
    </div>

    @if (session('supplier_fallback'))
        <div class="alert alert-warning">{{ session('supplier_fallback') }}</div>
    @endif
    @if (session('temporary_password'))
        <div class="alert alert-info">Password sementara: <strong>{{ session('temporary_password') }}</strong></div>
    @endif

    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-3"><div class="card stat-card h-100"><div class="card-body d-flex align-items-center gap-3">
            <span class="stat-icon"><i class="bi bi-box-seam" aria-hidden="true"></i></span>
            <div><div class="text-muted small">Bahan terdaftar</div><div class="fs-4 fw-semibold">{{ $bahans->total() }}</div></div>
        </div></div></div>
        <div class="col-sm-6 col-xl-3"><div class="card stat-card h-100"><div class="card-body d-flex align-items-center gap-3">
            <span class="stat-icon stat-icon-warning"><i class="bi bi-exclamation-triangle" aria-hidden="true"></i></span>
            <div><div class="text-muted small">Perlu diperiksa</div><div class="fs-4 fw-semibold">{{ $allBahans->filter(fn ($item) => $item->stok - $item->stok_direservasi <= $item->batas_minimum)->count() }}</div></div>
        </div></div></div>
        <div class="col-xl-6"><div class="card supplier-card h-100"><div class="card-body d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div><div class="d-flex align-items-center gap-2"><h2 class="h6 mb-0">Harga Supplier</h2>
                @if (config('services.layanan.url') && config('services.layanan.api_key'))
                    <span class="badge text-bg-success">Konfigurasi tersedia</span>
                @else
                    <span class="badge text-bg-warning">Belum dikonfigurasi</span>
                @endif
            </div><p class="text-muted small mb-0 mt-2">
            <form action="{{ route('manajer.harga.sync') }}" method="POST">
                @csrf
                <button class="btn btn-outline-primary"><i class="bi bi-arrow-repeat me-1" aria-hidden="true"></i> Sinkronkan</button>
            </form>
        </div></div></div>
    </div>

    <div class="card mb-4"><div class="card-body">
        <div class="section-heading"><span class="stat-icon"><i class="bi bi-box-arrow-in-down" aria-hidden="true"></i></span><div><h2 class="h5 mb-1">Catat stok masuk</h2><p class="text-muted small mb-0">Masukkan jumlah stok baru yang diterima.</p></div></div>
        <form action="{{ route('manajer.stok-masuk.store') }}" method="POST" class="row g-2">
            @csrf
            <div class="col-md-5">
                <select class="form-select" name="id_bahan" required>
                    <option value="">Pilih bahan</option>
                    @foreach ($activeBahans as $bahan)
                        <option value="{{ $bahan->id_bahan }}">{{ $bahan->nama }} ({{ $bahan->satuan_dasar }})</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3"><input class="form-control" type="date" name="tanggal" value="{{ today()->toDateString() }}" required></div>
            <div class="col-md-2"><input class="form-control" type="number" step="0.01" min="0.01" name="jumlah_masuk" placeholder="Jumlah" required></div>
            <div class="col-md-2"><button class="btn btn-primary w-100">Tambah stok</button></div>
        </form>
    </div></div>

    <div class="card mb-4">
        <div class="card-body">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <div><h2 class="h5 mb-1">Riwayat stok masuk</h2><p class="text-muted small mb-0">Catatan penerimaan stok terbaru.</p></div>
    </div></div>

    <div class="card mb-4"><div class="card-body">
                <div class="section-heading"><span class="stat-icon stat-icon-warning"><i class="bi bi-sliders" aria-hidden="true"></i></span><div><h2 class="h5 mb-1">Penyesuaian stok</h2><p class="text-muted small mb-0">Catat bahan rusak atau hasil opname. Pengurangan tidak dapat memakai stok yang sudah direservasi pesanan.</p></div></div>
                <form action="{{ route('manajer.penyesuaian-stok.store') }}" method="POST" class="row g-2 mb-4">
                    @csrf
                    <div class="col-md-4">
                        <label class="form-label" for="adjustment-ingredient">Bahan</label>
                        <select class="form-select" id="adjustment-ingredient" name="id_bahan" required>
                            <option value="">Pilih bahan</option>
                            @foreach ($activeBahans as $bahan)
                                <option value="{{ $bahan->id_bahan }}">{{ $bahan->nama }} ({{ $bahan->satuan_dasar }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label" for="adjustment-type">Jenis</label>
                        <select class="form-select" id="adjustment-type" name="jenis" required>
                            <option value="penambahan">Tambah</option>
                            <option value="pengurangan">Kurangi</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label" for="adjustment-quantity">Jumlah</label>
                        <input class="form-control" id="adjustment-quantity" type="number" step="0.01" min="0.01" name="jumlah" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="adjustment-reason">Alasan (wajib)</label>
                        <input class="form-control" id="adjustment-reason" name="alasan" maxlength="500" required>
                    </div>
                    <div class="col-12"><button class="btn btn-outline-primary">Simpan penyesuaian</button></div>
                </form>

                <h3 class="h6">Riwayat penyesuaian</h3>
                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead><tr><th>Waktu</th><th>Bahan</th><th>Jenis</th><th>Jumlah</th><th>Alasan</th><th>Dicatat oleh</th></tr></thead>
                        <tbody>
                            @forelse ($stockAdjustments as $adjustment)
                                <tr>
                                    <td>{{ $adjustment->created_at->format('d-m-Y H:i') }}</td>
                                    <td>{{ $adjustment->bahan?->nama ?? 'Bahan tidak tersedia' }}</td>
                                    <td>{{ ucfirst($adjustment->jenis) }}</td>
                                    <td>{{ number_format($adjustment->jumlah, 2, ',', '.') }} {{ $adjustment->bahan?->satuan_dasar }}</td>
                                    <td>{{ $adjustment->alasan }}</td>
                                    <td>{{ $adjustment->user?->name ?? 'Akun tidak tersedia' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="text-center text-muted py-3">Belum ada penyesuaian stok.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="table-pagination">{{ $stockAdjustments->onEachSide(1)->links('pagination::bootstrap-5') }}</div>
                <span class="badge text-bg-light">{{ $stockEntries->total() }} catatan</span>
            </div>
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead><tr><th>Tanggal stok</th><th>Bahan</th><th>Jumlah masuk</th><th>Waktu dicatat</th></tr></thead>
                    <tbody>
                        @forelse ($stockEntries as $entry)
                            <tr>
                                <td>{{ $entry->tanggal?->format('d-m-Y') ?? $entry->created_at->format('d-m-Y') }}</td>
                                <td class="fw-semibold">{{ $entry->bahan?->nama ?? 'Bahan tidak tersedia' }}</td>
                                <td>{{ number_format($entry->jumlah_masuk, 2, ',', '.') }} {{ $entry->bahan?->satuan_dasar }}</td>
                                <td>{{ $entry->created_at->format('d-m-Y H:i') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center text-muted py-4">Belum ada catatan stok masuk.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="table-pagination">
                {{ $stockEntries->onEachSide(1)->links('pagination::bootstrap-5') }}
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body">
            <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead class="table-dark">
                    <tr>
                        <th>Kode Bahan</th>
                        <th>Nama Bahan</th>
                        <th>Satuan Dasar</th>
                        <th>Harga Satuan</th>
                        <th>Stok Saat Ini</th>
                        <th>Batas Minimum</th>
                        <th>Status Bahan</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($bahans as $bahan)
                        <tr>
                        <td>{{ $bahan->kode }}</td>
                            <td class="fw-semibold">{{ $bahan->nama }}</td>
                            <td>{{ $bahan->satuan_dasar }}</td>
                            <td>
                                @if ($bahan->harga_tersedia)
                                    Rp {{ number_format($bahan->harga_satuan, 2, ',', '.') }}
                                    <div class="small text-muted">Diperbarui: {{ $bahan->harga_diperbarui_pada?->format('d-m-Y H:i') ?? 'belum diketahui' }}</div>
                                @else
                                    <span class="text-warning">Harga belum tersedia</span>
                                @endif
                            </td>
                            <td>{{ number_format($bahan->stok - $bahan->stok_direservasi, 2, ',', '.') }} tersedia / {{ number_format($bahan->stok, 2, ',', '.') }} fisik</td>
                            <td>{{ $bahan->batas_minimum }}</td>
                            <td>
                                <span class="badge bg-{{ $bahan->status_aktif ? 'success' : 'secondary' }}">
                                    {{ $bahan->status_aktif ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td>
                                @if (($bahan->stok - $bahan->stok_direservasi) <= $bahan->batas_minimum)
                                    <span class="badge bg-danger">Menipis</span>
                                @else
                                    <span class="badge bg-success">Aman</span>
                                @endif
                            </td>
                            <td class="text-nowrap">
                                <a class="btn btn-sm btn-outline-primary" href="{{ route('manajer.bahan.edit', $bahan) }}">Edit</a>
                                <form action="{{ route('manajer.bahan.status', $bahan) }}" method="POST" class="d-inline">
                                    @csrf
                                    @method('PATCH')
                                    <button class="btn btn-sm btn-outline-secondary">{{ $bahan->status_aktif ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                                </form>
                                <form action="{{ route('manajer.bahan.destroy', $bahan) }}" method="POST" class="d-inline" onsubmit="return confirm('Apakah Anda yakin ingin menghapus data ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="text-center text-muted py-3">Belum ada data bahan baku.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
                </div>
            <div class="table-pagination">
                {{ $bahans->onEachSide(1)->links('pagination::bootstrap-5') }}
            </div>
        </div>
    </div>
@endsection