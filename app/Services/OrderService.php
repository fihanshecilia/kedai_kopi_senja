<?php

namespace App\Services;

use App\Models\Bahan;
use App\Models\DetailPesanan;
use App\Models\Menu;
use App\Models\Pesanan;
use App\Models\PesananBahan;
use App\Models\Resep;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderService
{
    public function create(
        ?User $actor,
        array $items,
        string $paymentMethod,
        ?int $tableNumber,
        ?string $customerName = null,
    ): Pesanan {
        $result = DB::transaction(function () use ($actor, $items, $paymentMethod, $tableNumber, $customerName) {
            if ($actor?->role === 'pelanggan') {
                User::query()->lockForUpdate()->findOrFail($actor->id);

                if (Pesanan::where('user_id', $actor->id)->where('status', 'baru')->exists()) {
                    return ['error' => 'Anda sudah memiliki pesanan yang masih berstatus Baru.'];
                }
            }

            $quantities = collect($items)->mapWithKeys(fn ($item) => [
                (int) $item['id_menu'] => (int) $item['jumlah'],
            ]);
            $menus = Menu::query()
                ->whereIn('id_menu', $quantities->keys())
                ->orderBy('id_menu')
                ->lockForUpdate()
                ->get()
                ->keyBy('id_menu');

            if ($menus->count() !== $quantities->count()) {
                return ['error' => 'Salah satu menu tidak ditemukan.'];
            }

            foreach ($menus as $menu) {
                if (! $menu->status_aktif) {
                    return ['error' => "Menu {$menu->nama} sedang nonaktif."];
                }
            }

            $recipes = Resep::query()
                ->whereIn('id_menu', $menus->keys())
                ->orderBy('id_bahan')
                ->lockForUpdate()
                ->get()
                ->groupBy('id_menu');

            foreach ($menus as $menu) {
                $menuRecipes = $recipes[$menu->id_menu] ?? collect();
                if ($menuRecipes->isEmpty()) {
                    return ['error' => "Menu {$menu->nama} belum memiliki resep."];
                }
                if ($menuRecipes->contains(fn (Resep $recipe) => ! $recipe->status_aktif)) {
                    return ['error' => "Resep menu {$menu->nama} belum lengkap atau tidak aktif."];
                }
                if ($menu->status_ketersediaan !== 'tersedia') {
                    return ['error' => "Menu {$menu->nama} sedang habis."];
                }
            }

            $requirements = [];
            foreach ($recipes as $menuId => $menuRecipes) {
                foreach ($menuRecipes as $recipe) {
                    $requirements[$recipe->id_bahan] = round(
                        ($requirements[$recipe->id_bahan] ?? 0)
                            + round((float) $recipe->takaran * $quantities[$menuId], 2),
                        2,
                    );
                }
            }
            ksort($requirements);

            $bahans = Bahan::query()
                ->whereIn('id_bahan', array_keys($requirements))
                ->orderBy('id_bahan')
                ->lockForUpdate()
                ->get()
                ->keyBy('id_bahan');

            if ($bahans->count() !== count($requirements)) {
                return ['error' => 'Resep mengacu pada bahan yang tidak tersedia.'];
            }

            foreach ($requirements as $bahanId => $required) {
                $bahan = $bahans[$bahanId];
                if (! $bahan->status_aktif) {
                    return ['error' => "Bahan {$bahan->nama} sedang nonaktif."];
                }
                if ((float) $bahan->stok - (float) $bahan->stok_direservasi < $required) {
                    $this->refreshMenuAvailability();

                    return ['error' => "Stok bahan {$bahan->nama} tidak mencukupi."];
                }
            }

            $subtotal = 0;
            foreach ($quantities as $menuId => $quantity) {
                $subtotal += (float) $menus[$menuId]->harga_jual * $quantity;
            }
            $subtotal = round($subtotal, 2);
            $service = round($subtotal * 0.05, 2);
            $tax = round(($subtotal + $service) * 0.10, 2);

            $order = Pesanan::create([
                'user_id' => $actor?->role === 'pelanggan' ? $actor->id : null,
                'nama_pelanggan' => $actor?->role === 'pelanggan'
                    ? $actor->name
                    : ($customerName ?: 'Pelanggan'),
                'total_harga' => $subtotal + $service + $tax,
                'status' => 'baru',
                'nomor_meja' => $tableNumber,
                'metode_pembayaran' => $paymentMethod,
                'subtotal' => $subtotal,
                'service' => $service,
                'pajak' => $tax,
                'sumber' => $actor?->role === 'pelanggan' ? 'pelanggan' : 'kasir',
            ]);

            foreach ($quantities as $menuId => $quantity) {
                $menu = $menus[$menuId];
                DetailPesanan::create([
                    'id_pesanan' => $order->id,
                    'id_menu' => $menuId,
                    'nama_menu' => $menu->nama,
                    'jumlah' => $quantity,
                    'harga_satuan' => $menu->harga_jual,
                    'subtotal' => (float) $menu->harga_jual * $quantity,
                ]);
            }

            foreach ($requirements as $bahanId => $required) {
                $bahan = $bahans[$bahanId];
                $bahan->increment('stok_direservasi', $required);
                PesananBahan::create([
                    'pesanan_id' => $order->id,
                    'id_bahan' => $bahanId,
                    'jumlah' => $required,
                ]);
            }

            $this->refreshMenuAvailability();

            return $order->load('detailPesanans');
        }, attempts: 3);

        if (is_array($result) && isset($result['error'])) {
            throw ValidationException::withMessages(['order' => $result['error']]);
        }

        return $result;
    }

    public function advance(Pesanan $order, string $action): Pesanan
    {
        return DB::transaction(function () use ($order, $action) {
            $order = Pesanan::query()->lockForUpdate()->findOrFail($order->id);

            if ($action === 'cancel') {
                if ($order->status !== 'baru') {
                    throw ValidationException::withMessages([
                        'status' => 'Hanya pesanan Baru yang dapat dibatalkan.',
                    ]);
                }

                foreach ($order->bahans()->orderBy('id_bahan')->lockForUpdate()->get() as $reservation) {
                    $bahan = Bahan::query()->lockForUpdate()->findOrFail($reservation->id_bahan);
                    if ((float) $bahan->stok_direservasi < (float) $reservation->jumlah) {
                        throw new \LogicException('Reservasi stok pesanan tidak konsisten.');
                    }
                    $bahan->decrement('stok_direservasi', $reservation->jumlah);
                }
                $order->update(['status' => 'dibatalkan']);
                $this->refreshMenuAvailability();

                return $order->load('detailPesanans');
            }

            $nextStatus = match ([$order->status, $action]) {
                ['baru', 'process'] => 'diproses',
                ['diproses', 'complete'] => 'selesai',
                default => null,
            };

            if ($nextStatus === null) {
                throw ValidationException::withMessages([
                    'status' => 'Perubahan status harus berurutan: Baru, Diproses, Selesai.',
                ]);
            }

            if ($nextStatus === 'diproses') {
                foreach ($order->bahans()->orderBy('id_bahan')->lockForUpdate()->get() as $reservation) {
                    $bahan = Bahan::query()->lockForUpdate()->findOrFail($reservation->id_bahan);
                    if ((float) $bahan->stok < (float) $reservation->jumlah
                        || (float) $bahan->stok_direservasi < (float) $reservation->jumlah) {
                        throw new \LogicException('Stok fisik dan reservasi pesanan tidak konsisten.');
                    }
                    $bahan->decrement('stok', $reservation->jumlah);
                    $bahan->decrement('stok_direservasi', $reservation->jumlah);
                }
            }

            $order->update(['status' => $nextStatus]);
            $this->refreshMenuAvailability();

            return $order->load('detailPesanans');
        }, attempts: 3);
    }

    public function refreshMenuAvailability(): void
    {
        $bahans = Bahan::all()->keyBy('id_bahan');

        foreach (Menu::with('reseps')->get() as $menu) {
            $available = $menu->status_aktif
                && $menu->reseps->isNotEmpty()
                && $menu->reseps->every(fn (Resep $recipe) => $recipe->status_aktif);
            foreach ($menu->reseps as $recipe) {
                $bahan = $bahans->get($recipe->id_bahan);
                if (! $bahan
                    || ! $bahan->status_aktif
                    || (float) $bahan->stok - (float) $bahan->stok_direservasi < (float) $recipe->takaran) {
                    $available = false;
                    break;
                }
            }

            $menu->update(['status_ketersediaan' => $available ? 'tersedia' : 'habis']);
        }
    }
}
