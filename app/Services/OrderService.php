<?php

namespace App\Services;

use App\Models\Bahan;
use App\Models\DetailPesanan;
use App\Models\Menu;
use App\Models\Pesanan;
use App\Models\PesananBahan;
use App\Models\Resep;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderService
{
    public function create(
        array $items,
        string $paymentMethod,
        ?string $orderName = null,
    ): Pesanan {
        $result = DB::transaction(function () use ($items, $paymentMethod, $orderName) {
            $lines = collect($items)
                ->map(fn ($item) => [
                    'id_menu' => (int) $item['id_menu'],
                    'jumlah' => (int) $item['jumlah'],
                    'ukuran' => $item['ukuran'] ?? 'reguler',
                ])
                ->groupBy(fn ($item) => $item['id_menu'].'-'.$item['ukuran'])
                ->map(fn ($group) => [
                    ...$group->first(),
                    'jumlah' => $group->sum('jumlah'),
                ])
                ->values();
            $quantities = $lines->groupBy('id_menu')
                ->map(fn ($group) => $group->sum('jumlah'));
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

            foreach ($lines as $line) {
                if (! in_array($line['ukuran'], ['reguler', 'large'], true)) {
                    return ['error' => 'Ukuran menu tidak valid.'];
                }
                if ($line['ukuran'] === 'large'
                    && mb_strtolower(trim($menus[$line['id_menu']]->kategori)) !== 'minuman') {
                    return ['error' => 'Ukuran Large hanya tersedia untuk kategori Minuman.'];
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

            $ingredientIds = $recipes->flatten(1)->pluck('id_bahan')->unique()->sort()->values();
            $bahans = Bahan::query()
                ->whereIn('id_bahan', $ingredientIds)
                ->orderBy('id_bahan')
                ->lockForUpdate()
                ->get()
                ->keyBy('id_bahan');

            if ($bahans->count() !== $ingredientIds->count()) {
                return ['error' => 'Resep mengacu pada bahan yang tidak tersedia.'];
            }

            $requirements = [];
            foreach ($lines as $line) {
                foreach ($recipes[$line['id_menu']] as $recipe) {
                    $multiplier = $line['ukuran'] === 'large'
                        && in_array($bahans[$recipe->id_bahan]->satuan_dasar, ['g', 'ml'], true)
                            ? 1.5
                            : 1;
                    $requirements[$recipe->id_bahan] = round(
                        ($requirements[$recipe->id_bahan] ?? 0)
                            + round((float) $recipe->takaran * $line['jumlah'] * $multiplier, 2),
                        2,
                    );
                }
            }
            ksort($requirements);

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

            $orderTime = now()->format('H:i');
            $happyHour = $orderTime >= '14:00' && $orderTime < '16:00';
            $subtotal = 0;
            $discount = 0;
            $pricedLines = [];
            foreach ($lines as $line) {
                $menu = $menus[$line['id_menu']];
                $unitPrice = (float) $menu->harga_jual
                    + ($line['ukuran'] === 'large' ? 5000 : 0);
                $discountPercent = $happyHour
                    && mb_strtolower(trim($menu->kategori)) === 'minuman'
                        ? 20
                        : 0;
                $grossLineTotal = round($unitPrice * $line['jumlah'], 2);
                $lineDiscount = round($grossLineTotal * $discountPercent / 100, 2);
                $subtotal += $grossLineTotal - $lineDiscount;
                $discount += $lineDiscount;
                $pricedLines[] = [
                    ...$line,
                    'harga_satuan' => $unitPrice,
                    'diskon_persen' => $discountPercent,
                    'subtotal' => $grossLineTotal - $lineDiscount,
                ];
            }
            $subtotal = round($subtotal, 2);
            $discount = round($discount, 2);
            $service = round($subtotal * 0.05, 2);
            $tax = round(($subtotal + $service) * 0.10, 2);

            $order = Pesanan::create([
                'nama_pelanggan' => $orderName ?: 'Pesanan Kasir',
                'total_harga' => $subtotal + $service + $tax,
                'status' => 'baru',
                'metode_pembayaran' => $paymentMethod,
                'subtotal' => $subtotal,
                'diskon' => $discount,
                'service' => $service,
                'pajak' => $tax,
                'sumber' => 'kasir',
            ]);

            foreach ($pricedLines as $line) {
                $menu = $menus[$line['id_menu']];
                DetailPesanan::create([
                    'id_pesanan' => $order->id,
                    'id_menu' => $line['id_menu'],
                    'nama_menu' => $menu->nama,
                    'ukuran' => $line['ukuran'],
                    'jumlah' => $line['jumlah'],
                    'harga_satuan' => $line['harga_satuan'],
                    'diskon_persen' => $line['diskon_persen'],
                    'subtotal' => $line['subtotal'],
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
