<?php

namespace App\Http\Controllers\Kasir;

use App\Http\Controllers\Controller;
use App\Models\Menu;
use App\Models\Pesanan;
use App\Services\OrderService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class PesananController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', 'in:baru,diproses,selesai,dibatalkan'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);
        $pesanans = Pesanan::with('detailPesanans')
            ->when($filters['q'] ?? null, function (Builder $query, string $search) {
                $query->where(function (Builder $query) use ($search) {
                    $query->where('nama_pelanggan', 'like', "%{$search}%")
                        ->orWhere('id', is_numeric($search) ? (int) $search : -1);
                });
            })
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status))
            ->when($filters['from'] ?? null, fn (Builder $query, string $date) => $query->whereDate('created_at', '>=', $date))
            ->when($filters['to'] ?? null, fn (Builder $query, string $date) => $query->whereDate('created_at', '<=', $date))
            ->latest()
            ->paginate(20)
            ->withQueryString();
        $menus = Menu::where('status_aktif', true)->orderBy('nama')->get();
        $time = now()->format('H:i');
        $happyHour = $time >= '14:00' && $time < '16:00';

        return view('kasir.pesanan.index', [
            'pesanans' => $pesanans,
            'menus' => $menus,
            'filters' => $filters,
            'happyHour' => $happyHour,
        ]);
    }

    public function store(Request $request, OrderService $orders)
    {
        $data = $request->validate([
            'nama_pelanggan' => ['nullable', 'string', 'max:255'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.id_menu' => ['required', 'integer', 'exists:menus,id_menu'],
            'items.*.jumlah' => ['required', 'integer', 'min:1', 'max:100'],
            'items.*.ukuran' => ['sometimes', 'in:reguler,large'],
            'metode_pembayaran' => ['required', 'in:tunai,qris'],
        ]);

        $order = $orders->create(
            $data['items'],
            $data['metode_pembayaran'],
            $data['nama_pelanggan'] ?? null,
        );

        return redirect()->route('kasir.pesanan.show', $order)->with('success', 'Pesanan berhasil dibuat.');
    }

    public function show(Pesanan $pesanan)
    {
        return view('kasir.pesanan.show', ['pesanan' => $pesanan->load('detailPesanans')]);
    }

    public function updateStatus(Request $request, Pesanan $pesanan, OrderService $orders)
    {
        $data = $request->validate(['action' => ['required', 'in:process,complete,cancel']]);
        $orders->advance($pesanan, $data['action']);

        return back()->with('success', 'Status pesanan diperbarui.');
    }
}
