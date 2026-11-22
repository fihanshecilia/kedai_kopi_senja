@extends('layouts.app')

@section('title', 'Manajemen Resep')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-1">Manajemen Resep</h1>
            <p class="text-muted mb-0">Atur seluruh bahan dan takaran untuk setiap menu.</p>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-body">
            <h2 class="h5 mb-3">Tambah Resep Menu</h2>

            <form action="{{ route('manajer.resep.store') }}" method="POST">
                @csrf

                <div class="mb-3">
                    <label class="form-label" for="recipe-menu">Pilih Menu</label>
                    <select class="form-select" id="recipe-menu" name="id_menu" required>
                        <option value="">Pilih menu</option>

                        @foreach ($menus as $menu)
                            <option value="{{ $menu->id_menu }}" {{ (string) old('id_menu', $selectedMenuId ?? '') === (string) $menu->id_menu ? 'selected' : '' }}>
                                {{ $menu->nama }}{{ $menu->status_aktif ? '' : ' (Nonaktif)' }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="d-flex justify-content-between align-items-center mb-2">
                    <h3 class="h6 mb-0">Daftar Bahan</h3>

                    <button type="button" class="btn btn-sm btn-outline-primary" id="add-ingredient">
                        + Tambah Bahan
                    </button>
                </div>

                <div id="ingredient-container">
                    <div class="row g-2 mb-2 ingredient-row">
                        <div class="col-md-6">
                            <label class="form-label">Bahan</label>

                            <select name="id_bahan[]" class="form-select" required>
                                <option value="">Pilih bahan</option>

                                @foreach ($bahans as $bahan)
                                    <option value="{{ $bahan->id_bahan }}">
                                        {{ $bahan->nama }} ({{ $bahan->satuan_dasar }}){{ $bahan->status_aktif ? '' : ' (Nonaktif)' }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label">Takaran</label>

                            <input
                                type="number"
                                name="takaran[]"
                                class="form-control"
                                step="0.01"
                                min="0.01"
                                placeholder="Masukkan takaran"
                                required
                            >
                        </div>

                        <div class="col-md-2 d-flex align-items-end">
                            <button
                                type="button"
                                class="btn btn-outline-danger w-100 remove-ingredient"
                                disabled
                            >
                                Hapus
                            </button>
                        </div>
                    </div>
                </div>

                <div class="mt-3">
                    <button type="submit" class="btn btn-primary">
                        Simpan Resep
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <h2 class="h5 mb-3">Daftar Bahan Resep</h2>

            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>Menu</th>
                            <th>Kode Resep</th>
                            <th>Bahan</th>
                            <th>Takaran</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse ($recipes->groupBy('id_menu') as $menuRecipes)
                            @php
                                $firstRecipe = $menuRecipes->first();

                                $allActive = $menuRecipes->every(
                                    fn ($recipe) => $recipe->status_aktif
                                );

                                $allInactive = $menuRecipes->every(
                                    fn ($recipe) => !$recipe->status_aktif
                                );
                            @endphp

                            <tr>
                                <td class="fw-semibold">
                                    {{ $firstRecipe->menu->nama }}
                                </td>

                                <td>
                                    @foreach ($menuRecipes as $recipe)
                                        <div class="py-2 {{ !$loop->last ? 'border-bottom' : '' }}">
                                            {{ $recipe->kode }}
                                        </div>
                                    @endforeach
                                </td>

                                <td>
                                    @foreach ($menuRecipes as $recipe)
                                        <div class="py-2 {{ !$loop->last ? 'border-bottom' : '' }}">
                                            {{ $recipe->bahan->nama }}

                                            <span class="text-muted">
                                                ({{ $recipe->bahan->satuan_dasar }})
                                            </span>
                                        </div>
                                    @endforeach
                                </td>

                                <td>
                                    @foreach ($menuRecipes as $recipe)
                                        <div class="py-2 {{ !$loop->last ? 'border-bottom' : '' }}">
                                            {{ number_format($recipe->takaran, 2) }}
                                        </div>
                                    @endforeach
                                </td>

                                <td>
                                    @if ($allActive)
                                        <span class="badge bg-success">Aktif</span>
                                    @elseif ($allInactive)
                                        <span class="badge bg-secondary">Nonaktif</span>
                                    @else
                                        <span class="badge bg-warning text-dark">
                                            Sebagian Aktif
                                        </span>
                                    @endif
                                </td>

                                <td>
                                    <div class="d-flex flex-column gap-2">
                                        <form
                                            action="{{ route('manajer.resep.menu.status', $firstRecipe->id_menu) }}"
                                            method="POST"
                                        >
                                            @csrf
                                            @method('PATCH')

                                            <button
                                                type="submit"
                                                class="btn btn-sm btn-outline-secondary w-100"
                                            >
                                                {{ $allActive ? 'Nonaktifkan' : 'Aktifkan' }}
                                            </button>
                                        </form>

                                        <form
                                            action="{{ route('manajer.resep.menu.destroy', $firstRecipe->id_menu) }}"
                                            method="POST"
                                            onsubmit="return confirm('Yakin ingin menghapus seluruh resep menu {{ $firstRecipe->menu->nama }}?')"
                                        >
                                            @csrf
                                            @method('DELETE')

                                            <button
                                                type="submit"
                                                class="btn btn-sm btn-outline-danger w-100"
                                            >
                                                Hapus
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center text-muted py-4">
                                    Belum ada resep.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const container = document.getElementById('ingredient-container');
            const addButton = document.getElementById('add-ingredient');

            if (!container || !addButton) {
                return;
            }

            addButton.addEventListener('click', function () {
                const firstRow = container.querySelector('.ingredient-row');

                if (!firstRow) {
                    return;
                }

                const newRow = firstRow.cloneNode(true);

                newRow.querySelector('select').value = '';
                newRow.querySelector('input').value = '';
                newRow.querySelector('.remove-ingredient').disabled = false;

                container.appendChild(newRow);
                updateRemoveButtons();
            });

            container.addEventListener('click', function (event) {
                if (event.target.classList.contains('remove-ingredient')) {
                    event.target.closest('.ingredient-row').remove();
                    updateRemoveButtons();
                }
            });

            function updateRemoveButtons() {
                const rows = container.querySelectorAll('.ingredient-row');

                rows.forEach(function (row) {
                    row.querySelector('.remove-ingredient').disabled = rows.length === 1;
                });
            }
        });
    </script>
@endpush
