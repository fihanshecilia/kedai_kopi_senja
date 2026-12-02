@extends('layouts.app')

@section('title', 'Pesanan Kasir')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h1 class="h3 mb-0">Pemesanan dan daftar pesanan</h1>
    </div>

    <div class="card mb-4 pos-form">
        <div class="card-body">
            <h2 class="h5">Buat transaksi</h2>
            @if ($happyHour)
                <div class="alert alert-info py-2">Happy Hour aktif: diskon 20% untuk setiap item kategori Minuman.</div>
            @endif
            <form action="{{ route('kasir.pesanan.store') }}" method="POST" id="order-form">
                @csrf
                <div class="row g-4 align-items-start">
                    <section class="col-lg-7" aria-labelledby="menu-selection-heading">
                        <h3 class="h6 mb-3" id="menu-selection-heading">Pilih menu</h3>
                        <label class="form-label" for="menu-search">Cari menu</label>
                        <input class="form-control mb-3" type="search" id="menu-search" placeholder="Ketik nama atau kategori menu" autocomplete="off">
                        <div class="row g-2" id="menu-list">
                            @foreach ($menus as $menu)
                                <div class="col-sm-6 col-xl-4 menu-card" data-search="{{ mb_strtolower($menu->nama.' '.$menu->kategori) }}">
                                    <div class="card h-100">
                                        <div class="card-body d-flex flex-column">
                                            <h3 class="h6">{{ $menu->nama }}</h3>
                                            <div class="text-muted small mb-2">{{ $menu->kategori }} · {{ $menu->status_ketersediaan === 'tersedia' ? 'Tersedia' : 'Habis' }}</div>
                                            <div class="fw-semibold mb-2">Rp {{ number_format($menu->harga_jual, 0, ',', '.') }}</div>
                                            @php($isDrink = mb_strtolower(trim($menu->kategori)) === 'minuman')
                                            <button
                                                class="btn btn-sm btn-outline-primary mt-auto add-menu"
                                                type="button"
                                                data-id="{{ $menu->id_menu }}"
                                                data-name="{{ $menu->nama }}"
                                                data-size="reguler"
                                                data-price="{{ $menu->harga_jual }}"
                                                data-discount="{{ $happyHour && $isDrink ? 20 : 0 }}"
                                                @disabled($menu->status_ketersediaan !== 'tersedia')
                                            >{{ $menu->status_ketersediaan === 'tersedia' ? 'Tambah Reguler' : 'Stok habis' }}</button>
                                            @if ($isDrink)
                                                <button
                                                    class="btn btn-sm btn-outline-secondary mt-2 add-menu"
                                                    type="button"
                                                    data-id="{{ $menu->id_menu }}"
                                                    data-name="{{ $menu->nama }}"
                                                    data-size="large"
                                                    data-price="{{ (float) $menu->harga_jual + 5000 }}"
                                                    data-discount="{{ $happyHour ? 20 : 0 }}"
                                                    @disabled($menu->status_ketersediaan !== 'tersedia')
                                                >Tambah Large (+Rp 5.000)</button>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                            <div class="col-12 text-muted d-none" id="no-menu-match">Menu tidak ditemukan.</div>
                        </div>
                    </section>

                    <section class="col-lg-5" aria-labelledby="cart-heading">
                        <div class="card pos-cart-panel">
                            <div class="card-body">
                                <h3 class="h5 mb-3" id="cart-heading">Keranjang transaksi</h3>
                                <div class="mb-3">
                                    <label class="form-label" for="order-name">Nama pada pesanan (opsional)</label>
                                    <input class="form-control" id="order-name" name="nama_pelanggan" maxlength="255" value="{{ old('nama_pelanggan') }}">
                                </div>
                                <div class="mb-3">
                                    <label class="form-label" for="payment-method">Metode pembayaran</label>
                                    <select class="form-select" id="payment-method" name="metode_pembayaran" required>
                                        <option value="tunai" @selected(old('metode_pembayaran', 'tunai') === 'tunai')>Tunai</option>
                                        <option value="qris" @selected(old('metode_pembayaran') === 'qris')>QRIS</option>
                                    </select>
                                </div>
                                <div class="table-responsive">
                                    <table class="table table-sm align-middle">
                                        <thead><tr><th>Menu</th><th class="quantity-column">Jumlah</th><th>Harga</th><th>Subtotal</th><th></th></tr></thead>
                                        <tbody id="cart-items"><tr id="empty-cart"><td colspan="5" class="text-center text-muted">Pilih menu untuk mulai transaksi.</td></tr></tbody>
                                    </table>
                                </div>
                                <div id="cart-hidden-fields"></div>
                                <div class="text-end my-3" aria-live="polite">
                                    <div>Subtotal sebelum diskon: <span id="cart-gross">Rp 0</span></div>
                                    <div>Diskon Happy Hour: -<span id="cart-discount">Rp 0</span></div>
                                    <div>Subtotal setelah diskon: <span id="cart-subtotal">Rp 0</span></div>
                                    <div>Service (5%): <span id="cart-service">Rp 0</span></div>
                                    <div>Pajak (10%): <span id="cart-tax">Rp 0</span></div>
                                    <div class="fs-5 fw-bold">Total: <span id="cart-total">Rp 0</span></div>
                                </div>
                                <button class="btn btn-dark w-100" id="submit-order" type="submit" disabled>Proses transaksi</button>
                            </div>
                        </div>
                    </section>
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <h2 class="h5">Daftar pesanan</h2>
            <form method="GET" action="{{ route('kasir.pesanan.index') }}" class="row g-2 mb-3">
                <div class="col-md-4">
                    <label class="form-label" for="order-search">Cari nama pada pesanan atau nomor pesanan</label>
                    <input class="form-control" id="order-search" name="q" value="{{ $filters['q'] ?? '' }}">
                </div>
                <div class="col-md-2">
                    <label class="form-label" for="order-status">Status</label>
                    <select class="form-select" id="order-status" name="status">
                        <option value="">Semua</option>
                        @foreach (['baru' => 'Baru', 'diproses' => 'Diproses', 'selesai' => 'Selesai', 'dibatalkan' => 'Dibatalkan'] as $value => $label)
                            <option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label" for="order-from">Dari tanggal</label>
                    <input class="form-control" type="date" id="order-from" name="from" value="{{ $filters['from'] ?? '' }}">
                </div>
                <div class="col-md-2">
                    <label class="form-label" for="order-to">Sampai tanggal</label>
                    <input class="form-control" type="date" id="order-to" name="to" value="{{ $filters['to'] ?? '' }}">
                </div>
                <div class="col-md-2 d-flex align-items-end gap-2">
                    <button class="btn btn-outline-dark" type="submit">Cari</button>
                    <a class="btn btn-link" href="{{ route('kasir.pesanan.index') }}">Reset</a>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table align-middle">
                    <thead><tr><th>No.</th><th>Nama pada pesanan</th><th>Waktu</th><th>Status</th><th>Total</th><th></th></tr></thead>
                    <tbody>
                        @forelse ($pesanans as $pesanan)
                            <tr>
                                <td>#{{ $pesanan->id }}</td>
                                <td>{{ $pesanan->nama_pelanggan }}</td>
                                <td>{{ $pesanan->created_at->format('d-m-Y H:i') }}</td>
                                <td>{{ ucfirst($pesanan->status) }}</td>
                                <td>Rp {{ number_format($pesanan->total_harga, 0, ',', '.') }}</td>
                                <td><a class="btn btn-sm btn-outline-primary" href="{{ route('kasir.pesanan.show', $pesanan) }}">Detail / struk</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted">Pesanan tidak ditemukan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $pesanans->links() }}
        </div>
    </div>

    <script>
        const cart = new Map();
        const money = (value) => `Rp ${new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 }).format(value)}`;
        const cartBody = document.getElementById('cart-items');
        const hiddenFields = document.getElementById('cart-hidden-fields');
        const submitOrder = document.getElementById('submit-order');

        function renderCart() {
            cartBody.replaceChildren();
            hiddenFields.replaceChildren();
            let subtotal = 0;
            let grossSubtotal = 0;
            let discount = 0;
            let index = 0;

            for (const [key, item] of cart) {
                const grossLineTotal = item.price * item.quantity;
                const lineDiscount = grossLineTotal * item.discount / 100;
                const lineTotal = grossLineTotal - lineDiscount;
                subtotal += lineTotal;
                grossSubtotal += grossLineTotal;
                discount += lineDiscount;
                const row = document.createElement('tr');
                const nameCell = document.createElement('td');
                nameCell.textContent = `${item.name} (${item.size === 'large' ? 'Large' : 'Reguler'})`;
                const quantityCell = document.createElement('td');
                const quantityInput = document.createElement('input');
                quantityInput.className = 'form-control cart-quantity';
                quantityInput.type = 'number';
                quantityInput.min = '1';
                quantityInput.max = '100';
                quantityInput.value = item.quantity;
                quantityInput.setAttribute('aria-label', `Jumlah ${item.name}`);
                quantityCell.append(quantityInput);
                quantityInput.addEventListener('change', () => {
                    item.quantity = Math.min(100, Math.max(1, Number(quantityInput.value) || 1));
                    renderCart();
                });
                const priceCell = document.createElement('td');
                priceCell.textContent = money(item.price);
                const totalCell = document.createElement('td');
                totalCell.textContent = money(lineTotal);
                const actionCell = document.createElement('td');
                const removeButton = document.createElement('button');
                removeButton.type = 'button';
                removeButton.className = 'btn btn-sm btn-outline-danger';
                removeButton.textContent = 'Hapus';
                removeButton.addEventListener('click', () => {
                    if (!window.confirm('Apakah Anda yakin ingin menghapus data ini?')) return;
                    cart.delete(key);
                    renderCart();
                });
                actionCell.append(removeButton);
                row.append(nameCell, quantityCell, priceCell, totalCell, actionCell);
                cartBody.append(row);

                for (const [field, value] of [
                    ['id_menu', item.id],
                    ['jumlah', item.quantity],
                    ['ukuran', item.size],
                ]) {
                    const input = document.createElement('input');
                    input.type = 'hidden';
                    input.name = `items[${index}][${field}]`;
                    input.value = value;
                    hiddenFields.append(input);
                }
                index++;
            }

            if (cart.size === 0) {
                const emptyRow = document.createElement('tr');
                const emptyCell = document.createElement('td');
                emptyCell.colSpan = 5;
                emptyCell.className = 'text-center text-muted';
                emptyCell.textContent = 'Pilih menu untuk mulai transaksi.';
                emptyRow.append(emptyCell);
                cartBody.append(emptyRow);
            }

            const service = Math.round(subtotal * 0.05);
            const tax = Math.round((subtotal + service) * 0.10);
            document.getElementById('cart-gross').textContent = money(grossSubtotal);
            document.getElementById('cart-subtotal').textContent = money(subtotal);
            document.getElementById('cart-discount').textContent = money(discount);
            document.getElementById('cart-service').textContent = money(service);
            document.getElementById('cart-tax').textContent = money(tax);
            document.getElementById('cart-total').textContent = money(subtotal + service + tax);
            submitOrder.disabled = cart.size === 0;
        }

        document.querySelectorAll('.add-menu').forEach((button) => {
            button.addEventListener('click', () => {
                const key = `${button.dataset.id}:${button.dataset.size}`;
                const item = cart.get(key) || {
                    id: button.dataset.id,
                    name: button.dataset.name,
                    size: button.dataset.size,
                    price: Number(button.dataset.price),
                    discount: Number(button.dataset.discount),
                    quantity: 0,
                };
                if (item.quantity < 100) item.quantity++;
                cart.set(key, item);
                renderCart();
            });
        });

        document.getElementById('menu-search').addEventListener('input', (event) => {
            const query = event.target.value.trim().toLocaleLowerCase('id-ID');
            let visible = 0;
            document.querySelectorAll('.menu-card').forEach((card) => {
                const match = card.dataset.search.includes(query);
                card.classList.toggle('d-none', !match);
                if (match) visible++;
            });
            document.getElementById('no-menu-match').classList.toggle('d-none', visible > 0);
        });
    </script>
@endsection
