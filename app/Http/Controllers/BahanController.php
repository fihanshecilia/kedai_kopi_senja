<?php

namespace App\Http\Controllers;

use App\Models\Bahan;
use App\Models\Menu;
use App\Models\Pesanan;
use App\Models\PesananBahan;
use App\Models\Resep;
use App\Models\StokMasuk;
use App\Services\OrderService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class BahanController extends Controller
{
    public function index()
    {
        $bahans = Bahan::orderBy('nama')->paginate(10);
        $allBahans = Bahan::orderBy('nama')->get();
        $activeBahans = Bahan::where('status_aktif', true)
            ->orderBy('nama')
            ->get();

        $stockEntries = StokMasuk::with('bahan')
            ->latest('tanggal')
            ->latest('id')
            ->paginate(10, ['*'], 'stock_page')
            ->withQueryString();

        return view('manajer.bahan.index', compact(
            'bahans',
            'allBahans',
            'activeBahans',
            'stockEntries'
        ));
    }

    public function create()
    {
        return view('manajer.bahan.create');
    }

    public function store(Request $request)
    {
        $data = $this->validatedBahan($request);

        $data['nama_normalized'] = $this->normalizeName($data['nama']);
        $data['stok'] = 0;
        $data['stok_direservasi'] = 0;
        $data['harga_tersedia'] = true;
        $data['harga_diperbarui_pada'] = now();

        Bahan::create($data);

        return redirect()
            ->route('manajer.bahan.index')
            ->with('success', 'Bahan berhasil ditambahkan.');
    }

    public function edit(Bahan $bahan)
    {
        return view('manajer.bahan.edit', compact('bahan'));
    }

    public function update(
        Request $request,
        Bahan $bahan,
        OrderService $orders
    ) {
        $data = $this->validatedBahan($request, $bahan);

        if (
            $bahan->satuan_dasar !== $data['satuan_dasar']
            && (
                $bahan->reseps()->exists()
                || $bahan->stokMasuks()->exists()
                || (float) $bahan->stok > 0
                || (float) $bahan->stok_direservasi > 0
            )
        ) {
            throw ValidationException::withMessages([
                'satuan_dasar' => 'Satuan tidak dapat diubah setelah bahan dipakai pada resep atau stok tersedia.',
            ]);
        }

        $data['nama_normalized'] = $this->normalizeName($data['nama']);
        $data['harga_tersedia'] = true;
        $data['harga_diperbarui_pada'] = now();

        $bahan->update($data);

        $orders->refreshMenuAvailability();

        return redirect()
            ->route('manajer.bahan.index')
            ->with('success', 'Bahan berhasil diperbarui.');
    }

    public function destroy(Bahan $bahan)
    {
        if (
            $bahan->reseps()->exists()
            || $bahan->stokMasuks()->exists()
            || (float) $bahan->stok > 0
            || (float) $bahan->stok_direservasi > 0
            || PesananBahan::where('id_bahan', $bahan->id_bahan)->exists()
        ) {
            return back()->withErrors([
                'bahan' => 'Bahan tidak dapat dihapus karena sudah dipakai pada resep, stok masuk, atau pesanan.',
            ]);
        }

        $bahan->delete();

        return redirect()
            ->route('manajer.bahan.index')
            ->with('success', 'Bahan berhasil dihapus.');
    }

    public function toggleStatus(Bahan $bahan, OrderService $orders)
    {
        $bahan->update([
            'status_aktif' => ! $bahan->status_aktif,
        ]);

        $orders->refreshMenuAvailability();

        return back()->with('success', 'Status bahan berhasil diperbarui.');
    }

    public function stockIn(Request $request, OrderService $orders)
    {
        $data = $request->validate([
            'id_bahan' => [
                'required',
                'integer',
                Rule::exists('bahans', 'id_bahan')
                    ->where('status_aktif', true),
            ],
            'tanggal' => ['required', 'date'],
            'jumlah_masuk' => [
                'required',
                'numeric',
                'decimal:0,2',
                'gt:0',
            ],
        ]);

        DB::transaction(function () use ($data) {
            $bahan = Bahan::whereKey($data['id_bahan'])
                ->lockForUpdate()
                ->firstOrFail();

            $bahan->increment('stok', $data['jumlah_masuk']);

            StokMasuk::create($data);
        });

        $orders->refreshMenuAvailability();

        return back()->with('success', 'Stok masuk berhasil dicatat.');
    }

    public function recipes(Request $request)
    {
        $menus = Menu::orderBy('nama')->get();

        $bahans = Bahan::orderBy('nama')->get();

        $recipes = Resep::with(['menu', 'bahan'])
            ->orderBy('id_menu')
            ->get();

        $selectedMenuId = $request->query('menu_id');

        return view('manajer.resep.index', compact(
            'menus',
            'bahans',
            'recipes',
            'selectedMenuId'
        ));
    }

    

public function storeRecipe(Request $request, OrderService $orders)
{
    $isSingle = ! is_array($request->input('id_bahan'));

    if ($isSingle) {
        $data = $request->validate([
            'id_menu' => [
                'required',
                'integer',
                'exists:menus,id_menu',
            ],
            'id_bahan' => [
                'required',
                'integer',
                'exists:bahans,id_bahan',
            ],
            'takaran' => [
                'required',
                'numeric',
                'decimal:0,2',
                'gt:0',
            ],
        ]);

        $data['id_bahan'] = [$data['id_bahan']];
        $data['takaran'] = [$data['takaran']];
    } else {
        $data = $request->validate([
            'id_menu' => [
                'required',
                'integer',
                'exists:menus,id_menu',
            ],
            'id_bahan' => [
                'required',
                'array',
                'min:1',
            ],
            'id_bahan.*' => [
                'required',
                'integer',
                'distinct',
                'exists:bahans,id_bahan',
            ],
            'takaran' => [
                'required',
                'array',
                'min:1',
            ],
            'takaran.*' => [
                'required',
                'numeric',
                'decimal:0,2',
                'gt:0',
            ],
        ]);
    }

    if (count($data['id_bahan']) !== count($data['takaran'])) {
        throw ValidationException::withMessages([
            'takaran' => 'Jumlah bahan dan takaran harus sama.',
        ]);
    }

    DB::transaction(function () use ($data) {
        foreach ($data['id_bahan'] as $index => $idBahan) {
            Resep::updateOrCreate(
                [
                    'id_menu' => $data['id_menu'],
                    'id_bahan' => $idBahan,
                ],
                [
                    'takaran' => $data['takaran'][$index],
                ]
            );
        }
    });

    $orders->refreshMenuAvailability();

    return redirect()
        ->route('manajer.resep.index', [
            'menu_id' => $data['id_menu'],
        ])
        ->with('success', 'Semua bahan resep berhasil disimpan.');
}


    public function destroyRecipe(
        Resep $resep,
        OrderService $orders
    ) {
        $resep->delete();

        $orders->refreshMenuAvailability();

        return back()->with('success', 'Bahan resep berhasil dihapus.');
    }

    public function toggleRecipeStatus(
        Resep $resep,
        OrderService $orders
    ) {
        $resep->update([
            'status_aktif' => ! $resep->status_aktif,
        ]);

        $orders->refreshMenuAvailability();

        return back()->with('success', 'Status resep berhasil diperbarui.');
    }


public function toggleMenuRecipeStatus(Menu $menu, OrderService $orders)
{
    $recipes = $menu->reseps();

    if (!$recipes->exists()) {
        return back()->withErrors([
            'resep' => 'Menu belum memiliki resep.',
        ]);
    }

    $allActive = (clone $recipes)
        ->where('status_aktif', false)
        ->doesntExist();

    $recipes->update([
        'status_aktif' => !$allActive,
    ]);

    $orders->refreshMenuAvailability();

    return back()->with(
        'success',
        $allActive
            ? 'Seluruh resep menu berhasil dinonaktifkan.'
            : 'Seluruh resep menu berhasil diaktifkan.'
    );
}

public function destroyMenuRecipe(Menu $menu, OrderService $orders)
{
    $recipes = $menu->reseps();

    if (!$recipes->exists()) {
        return redirect()
            ->route('manajer.resep.index')
            ->withErrors([
                'resep' => 'Menu belum memiliki resep.',
            ]);
    }

    $recipes->delete();

    $orders->refreshMenuAvailability();

    return redirect()
        ->route('manajer.resep.index')
        ->with('success', 'Seluruh bahan resep berhasil dihapus.');
}



    public function reports(Request $request)
    {
        $period = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        $from = $period['from'] ?? now()->startOfMonth()->toDateString();
        $to = $period['to'] ?? now()->toDateString();

        $orders = Pesanan::where('status', 'selesai')
            ->whereDate('created_at', '>=', $from)
            ->whereDate('created_at', '<=', $to)
            ->with('detailPesanans')
            ->get();

        $transactionCount = $orders->count();
        $totalRevenue = $orders->sum('total_harga');

        $sales = $orders->flatMap->detailPesanans
            ->groupBy('id_menu')
            ->map(fn ($details) => [
                'nama' => $details->first()->nama_menu,
                'jumlah' => $details->sum('jumlah'),
                'penjualan' => $details->sum('subtotal'),
            ])
            ->values();

        $bahans = Bahan::all()->keyBy('id_bahan');

        $margins = Menu::with('reseps')
            ->orderBy('nama')
            ->get()
            ->map(function (Menu $menu) use ($bahans) {
                $hasPrices = $menu->reseps->isNotEmpty()
                    && $menu->reseps->every(
                        fn (Resep $recipe) => $recipe->status_aktif
                    );

                $cost = 0;

                foreach ($menu->reseps as $recipe) {
                    $bahan = $bahans->get($recipe->id_bahan);

                    if (
                        ! $bahan
                        || ! $bahan->status_aktif
                        || ! $bahan->harga_tersedia
                    ) {
                        $hasPrices = false;
                        break;
                    }

                    $cost += (float) $recipe->takaran
                        * (float) $bahan->harga_satuan;
                }

                return [
                    'menu' => $menu,
                    'hpp' => $hasPrices ? $cost : null,
                    'margin' => $hasPrices
                        ? (float) $menu->harga_jual - $cost
                        : null,
                ];
            });

        $lowStock = Bahan::orderBy('nama')
            ->get()
            ->filter(
                fn (Bahan $bahan) =>
                    (float) $bahan->stok
                    - (float) $bahan->stok_direservasi
                    <= (float) $bahan->batas_minimum
            );

        return view('manajer.laporan.index', compact(
            'from',
            'to',
            'sales',
            'margins',
            'lowStock',
            'transactionCount',
            'totalRevenue'
        ));
    }

    public function syncPrices()
    {
        $endpoint = config('services.supplier.price_endpoint');
        $apiKey = config('services.supplier.api_key');

        if (! $endpoint || ! $apiKey) {
            Log::warning(
                'Sinkronisasi harga supplier tidak dijalankan karena endpoint atau API key belum dikonfigurasi.'
            );

            return back()->with(
                'supplier_fallback',
                'SUPPLIER_PRICE_ENDPOINT dan SUPPLIER_API_KEY harus dikonfigurasi. Harga terakhir yang tersimpan tetap digunakan.'
            );
        }

        try {
            $response = Http::timeout(8)
                ->withToken((string) $apiKey)
                ->get($endpoint)
                ->throw();

            $rows = $response->json('data');

            if (! is_array($rows)) {
                throw new RuntimeException(
                    'Respons supplier harus memiliki array "data".'
                );
            }

            $seenNames = [];

            foreach ($rows as $row) {
                if (
                    ! is_array($row)
                    || ! isset($row['nama'], $row['harga_satuan'])
                    || trim((string) $row['nama']) === ''
                    || ! is_numeric($row['harga_satuan'])
                    || ! is_finite((float) $row['harga_satuan'])
                    || (float) $row['harga_satuan'] <= 0
                    || round((float) $row['harga_satuan'], 2)
                        != (float) $row['harga_satuan']
                ) {
                    throw new RuntimeException(
                        'Supplier mengembalikan format nama/harga_satuan yang tidak valid.'
                    );
                }

                $normalizedName = $this->normalizeName(
                    (string) $row['nama']
                );

                if (isset($seenNames[$normalizedName])) {
                    throw new RuntimeException(
                        'Supplier mengembalikan nama bahan duplikat.'
                    );
                }

                $seenNames[$normalizedName] = true;
            }
        } catch (
            ConnectionException
            | RequestException
            | \InvalidArgumentException
            | RuntimeException $exception
        ) {
            Log::warning(
                'Sinkronisasi harga supplier gagal; harga tersimpan tetap digunakan.',
                [
                    'exception' => $exception::class,
                    'message' => $exception->getMessage(),
                ]
            );

            return back()->with(
                'supplier_fallback',
                'Supplier tidak dapat dihubungi. Harga terakhir yang tersimpan tetap digunakan.'
            );
        }

        DB::transaction(function () use ($rows) {
            foreach ($rows as $row) {
                $bahan = Bahan::where(
                    'nama_normalized',
                    $this->normalizeName((string) $row['nama'])
                )
                    ->lockForUpdate()
                    ->first();

                if ($bahan) {
                    $bahan->update([
                        'harga_satuan' => $row['harga_satuan'],
                        'harga_tersedia' => true,
                        'harga_diperbarui_pada' => now(),
                    ]);
                }
            }
        });

        return back()->with(
            'success',
            'Harga bahan berhasil disinkronkan.'
        );
    }

    private function validatedBahan(
        Request $request,
        ?Bahan $bahan = null
    ): array {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'satuan_dasar' => ['required', 'in:g,ml,pcs'],
            'harga_satuan' => [
                'required',
                'numeric',
                'decimal:0,2',
                'gt:0',
            ],
            'batas_minimum' => [
                'required',
                'numeric',
                'decimal:0,2',
                'min:0',
            ],
        ]);

        $normalized = $this->normalizeName($data['nama']);

        $conflict = Bahan::where('nama_normalized', $normalized)
            ->when(
                $bahan,
                fn ($query) =>
                    $query->where('id_bahan', '!=', $bahan->id_bahan)
            )
            ->exists();

        if ($conflict) {
            throw ValidationException::withMessages([
                'nama' => 'Nama bahan sudah terdaftar.',
            ]);
        }

        $data['nama'] = preg_replace(
            '/\s+/',
            ' ',
            trim($data['nama'])
        );

        return $data;
    }

    private function normalizeName(string $name): string
    {
        return mb_strtolower(
            preg_replace('/\s+/', ' ', trim($name))
        );
    }
}
