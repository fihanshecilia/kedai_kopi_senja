
@extends('layouts.app')

@section('title', 'Import CSV | Kedai Kopi Senja')

@section('content')
<div class="container-fluid py-3">

    {{-- Header --}}
    <div class="mb-4">
        <h2 class="fw-bold mb-1">Import Data CSV</h2>
        <p class="text-muted mb-0">
            Import data menu, bahan baku, dan resep ke dalam sistem.
        </p>
    </div>

    {{-- Notifikasi berhasil --}}
    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    {{-- Notifikasi error --}}
    @if ($errors->any())
        <div class="alert alert-danger">
            <strong>Import gagal:</strong>
            <ul class="mb-0 mt-2">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Peringatan import --}}
    @if (session('import_warnings'))
        <div class="alert alert-warning">
            <strong>Perlu diperhatikan:</strong>
            <ul class="mb-0 mt-2">
                @foreach (session('import_warnings') as $warning)
                    <li>{{ $warning }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="row g-4">

        {{-- IMPORT MENU --}}
        <div class="col-12 col-lg-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body p-4">

                    <div class="d-flex align-items-center mb-3">
                        <div class="bg-light text-primary rounded-3 p-3 me-3">
                            <i class="bi bi-cup-hot fs-3"></i>
                        </div>
                        <div>
                            <h5 class="fw-bold mb-1">Data Menu</h5>
                            <small class="text-muted">
                                {{ $summary['menu'] }} baris menunggu diproses
                            </small>
                        </div>
                    </div>

                    <p class="text-muted small">
                        Import nama menu, kategori, dan harga jual. Kode menu dibuat otomatis.
                    </p>

                    <a href="{{ route('manajer.import-csv.template', 'menu') }}"
                       class="btn btn-outline-primary w-100 mb-3">
                        <i class="bi bi-download me-1"></i>
                        Unduh Template Menu
                    </a>

                    <form action="{{ route('manajer.import-csv.upload', 'menu') }}"
                          method="POST"
                          enctype="multipart/form-data">
                        @csrf

                        <label class="form-label fw-semibold">Pilih File CSV</label>
                        <input type="file"
                               name="file"
                               class="form-control mb-3"
                               accept=".csv"
                               required>

                        <button type="submit" class="btn btn-primary w-100">
                            <i class="bi bi-upload me-1"></i>
                            Import Menu
                        </button>
                    </form>

                </div>
            </div>
        </div>

        {{-- IMPORT BAHAN --}}
        <div class="col-12 col-lg-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body p-4">

                    <div class="d-flex align-items-center mb-3">
                        <div class="bg-light text-success rounded-3 p-3 me-3">
                            <i class="bi bi-box-seam fs-3"></i>
                        </div>
                        <div>
                            <h5 class="fw-bold mb-1">Data Bahan</h5>
                            <small class="text-muted">
                                {{ $summary['bahan'] }} baris menunggu diproses
                            </small>
                        </div>
                    </div>

                    <p class="text-muted small">
                        Import nama bahan, stok awal, satuan, dan harga per satuan. Kode bahan dibuat otomatis.
                    </p>

                    <a href="{{ route('manajer.import-csv.template', 'bahan') }}"
                       class="btn btn-outline-success w-100 mb-3">
                        <i class="bi bi-download me-1"></i>
                        Unduh Template Bahan
                    </a>

                    <form action="{{ route('manajer.import-csv.upload', 'bahan') }}"
                          method="POST"
                          enctype="multipart/form-data">
                        @csrf

                        <label class="form-label fw-semibold">Pilih File CSV</label>
                        <input type="file"
                               name="file"
                               class="form-control mb-3"
                               accept=".csv"
                               required>

                        <button type="submit" class="btn btn-success w-100">
                            <i class="bi bi-upload me-1"></i>
                            Import Bahan
                        </button>
                    </form>

                </div>
            </div>
        </div>

        {{-- IMPORT RESEP --}}
        <div class="col-12 col-lg-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body p-4">

                    <div class="d-flex align-items-center mb-3">
                        <div class="bg-light text-warning rounded-3 p-3 me-3">
                            <i class="bi bi-journal-text fs-3"></i>
                        </div>
                        <div>
                            <h5 class="fw-bold mb-1">Data Resep</h5>
                            <small class="text-muted">
                                {{ $summary['resep'] }} baris menunggu diproses
                            </small>
                        </div>
                    </div>

                    <p class="text-muted small">
                        Import nama menu, nama bahan, takaran, dan satuan. Kode dibuat otomatis.
                    </p>

                    <a href="{{ route('manajer.import-csv.template', 'resep') }}"
                       class="btn btn-outline-warning w-100 mb-3">
                        <i class="bi bi-download me-1"></i>
                        Unduh Template Resep
                    </a>

                    <form action="{{ route('manajer.import-csv.upload', 'resep') }}"
                          method="POST"
                          enctype="multipart/form-data">
                        @csrf

                        <label class="form-label fw-semibold">Pilih File CSV</label>
                        <input type="file"
                               name="file"
                               class="form-control mb-3"
                               accept=".csv"
                               required>

                        <button type="submit" class="btn btn-warning w-100">
                            <i class="bi bi-upload me-1"></i>
                            Import Resep
                        </button>
                    </form>

                </div>
            </div>
        </div>

    </div>

    {{-- PETUNJUK --}}
    <div class="card border-0 shadow-sm mt-4">
        <div class="card-body p-4">

            <h5 class="fw-bold mb-3">
                <i class="bi bi-info-circle text-primary me-2"></i>
                Petunjuk Import Data
            </h5>

            <ol class="text-muted mb-0">
                <li class="mb-2">
                    Unduh template CSV sesuai jenis data.
                </li>
                <li class="mb-2">
                    Isi data sesuai kolom yang tersedia. Urutan kolom boleh diubah, tetapi nama menu dan bahan harus cocok dengan data yang tersimpan.
                </li>
                <li class="mb-2">
                    Simpan file dalam format CSV.
                </li>
                <li class="mb-2">
                    Jika data menu atau bahan sudah ada, sistem akan memperbarui data lama.
                </li>
                <li class="mb-2">
                    Stok bahan lama tetap dipertahankan ketika data bahan diperbarui.
                </li>
                <li class="mb-2">
                    Pastikan kategori menu sudah tersedia di database.
                </li>
                <li>
                    Import menu dan bahan terlebih dahulu sebelum mengimport resep.
                </li>
            </ol>

            <div class="alert alert-warning mt-3 mb-0">
                <i class="bi bi-exclamation-triangle me-1"></i>
                Maksimal 5 MB dan 5.000 baris data untuk setiap file CSV.
            </div>

        </div>
    </div>

</div>
@endsection
