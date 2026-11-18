<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Menu;
use App\Models\Pesanan;
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CustomerOrderController extends Controller
{
    public function menus(): JsonResponse
    {
        return response()->json([
            'data' => Menu::query()
                ->where('status_aktif', true)
                ->orderBy('kategori')
                ->orderBy('nama')
                ->get(['id_menu', 'nama', 'kategori', 'harga_jual', 'status_ketersediaan']),
        ]);
    }

    public function store(Request $request, OrderService $orders): JsonResponse
    {
        $data = $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*.id_menu' => ['required', 'integer', 'distinct', 'exists:menus,id_menu'],
            'items.*.jumlah' => ['required', 'integer', 'min:1', 'max:100'],
            'nomor_meja' => ['required', 'integer', 'between:1,10'],
            'metode_pembayaran' => ['required', 'in:tunai,qris'],
        ]);

        $order = $orders->create(
            $request->user(),
            $data['items'],
            $data['metode_pembayaran'],
            $data['nomor_meja'],
        );

        return response()->json(['data' => $this->receiptData($order)], 201);
    }

    public function index(Request $request): JsonResponse
    {
        $orders = Pesanan::where('user_id', $request->user()->id)
            ->with('detailPesanans')
            ->latest()
            ->paginate(20);

        return response()->json($orders);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $order = Pesanan::where('user_id', $request->user()->id)
            ->with('detailPesanans')
            ->findOrFail($id);

        return response()->json(['data' => $this->receiptData($order)]);
    }

    public function receipt(Request $request, int $id): JsonResponse
    {
        return $this->show($request, $id);
    }

    private function receiptData(Pesanan $order): array
    {
        return [
            'id' => $order->id,
            'status' => $order->status,
            'nomor_meja' => $order->nomor_meja,
            'metode_pembayaran' => $order->metode_pembayaran,
            'items' => $order->detailPesanans->map(fn ($item) => [
                'nama_menu' => $item->nama_menu,
                'jumlah' => $item->jumlah,
                'harga_satuan' => $item->harga_satuan,
                'subtotal' => $item->subtotal,
            ]),
            'subtotal' => $order->subtotal,
            'service' => $order->service,
            'pajak' => $order->pajak,
            'total' => $order->total_harga,
            'created_at' => $order->created_at,
        ];
    }
}
