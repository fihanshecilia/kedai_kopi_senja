<?php

namespace Tests\Feature;

use App\Models\Bahan;
use App\Models\Menu;
use App\Models\Pesanan;
use App\Models\Resep;
use App\Models\User;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ManagerCashierIntegrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_completed_cashier_orders_are_reported_by_date_and_cancelled_orders_are_excluded(): void
    {
        $cashier = $this->staff('kasir');
        $manager = $this->staff('manajer');
        $menu = $this->menuWithIngredient('Menu Laporan', 10000, 'Biji Laporan', 100, 100, 10);
        Auth::login($cashier);

        $this->post('/kasir/pesanan', [
            'items' => [['id_menu' => $menu->id_menu, 'jumlah' => 1]],
            'metode_pembayaran' => 'tunai',
        ])->assertRedirect();
        $completed = Pesanan::latest('id')->firstOrFail();
        $this->patch("/kasir/pesanan/{$completed->id}/status", ['action' => 'process'])->assertRedirect();
        $this->patch("/kasir/pesanan/{$completed->id}/status", ['action' => 'complete'])->assertRedirect();

        $this->post('/kasir/pesanan', [
            'items' => [['id_menu' => $menu->id_menu, 'jumlah' => 1]],
            'metode_pembayaran' => 'qris',
        ])->assertRedirect();
        $cancelled = Pesanan::latest('id')->firstOrFail();
        $this->patch("/kasir/pesanan/{$cancelled->id}/status", ['action' => 'cancel'])->assertRedirect();

        Auth::logout();
        Auth::login($manager);
        $today = today()->toDateString();
        $this->get("/manajer/laporan?from={$today}&to={$today}")
            ->assertOk()
            ->assertSee('Transaksi selesai pada periode')
            ->assertSee('Total pendapatan pada periode')
            ->assertSee('>1<', false)
            ->assertSee('Rp 11.550')
            ->assertSee('Menu Laporan');
        $this->get('/manajer/laporan?from=2020-01-01&to=2020-01-02')
            ->assertOk()
            ->assertSee('Transaksi selesai pada periode')
            ->assertSee('>0<', false)
            ->assertSee('Rp 0');
        $this->get("/manajer/laporan?from={$today}&to={$today}")
            ->assertOk()
            ->assertSee('Rp 11.550');
        $this->assertSame('dibatalkan', $cancelled->fresh()->status);
    }

    public function test_supplier_price_stock_in_menu_and_recipe_updates_flow_to_cashier_and_hpp(): void
    {
        $this->addCategory();
        $manager = $this->staff('manajer');
        $cashier = $this->staff('kasir');
        $oldIngredient = $this->ingredient('Biji Lama', 'biji lama', 100, 100, 1);
        $newIngredient = $this->ingredient('Biji Baru', 'biji baru', 4, 250, 8);
        $menu = Menu::create([
            'nama' => 'Menu Integrasi',
            'kategori' => 'Minuman',
            'harga_jual' => 10000,
            'status_aktif' => true,
            'status_ketersediaan' => 'habis',
        ]);
        $oldRecipe = Resep::create([
            'id_menu' => $menu->id_menu,
            'id_bahan' => $oldIngredient->id_bahan,
            'takaran' => 10,
        ]);
        $newRecipe = Resep::create([
            'id_menu' => $menu->id_menu,
            'id_bahan' => $newIngredient->id_bahan,
            'takaran' => 10,
        ]);
        app(OrderService::class)->refreshMenuAvailability();
        $this->assertSame('habis', $menu->fresh()->status_ketersediaan);

        Auth::login($manager);
        config([
            'services.layanan.url' => 'https://supplier.invalid',
            'services.layanan.api_key' => 'integration-key',
        ]);
        Http::fake([
            'https://supplier.invalid/harga-bahan' => Http::response([
                'diperbarui' => '2026-11-01',
                'data' => [['nama' => 'Biji Baru', 'satuan_dasar' => 'g', 'harga_per_satuan' => 300]],
            ]),
        ]);
        $this->post('/manajer/sinkronisasi-harga')->assertSessionHas('success');
        $this->assertEquals(300, $newIngredient->fresh()->harga_satuan);

        $this->post('/manajer/stok-masuk', [
            'id_bahan' => $newIngredient->id_bahan,
            'tanggal' => today()->toDateString(),
            'jumlah_masuk' => 6,
        ])->assertRedirect();
        $this->assertEquals(10, $newIngredient->fresh()->stok);
        $this->assertEquals(300, $newIngredient->fresh()->harga_satuan);
        $this->assertDatabaseHas('stok_masuks', [
            'id_bahan' => $newIngredient->id_bahan,
            'jumlah_masuk' => 6,
        ]);
        $this->get('/manajer/bahan')
            ->assertOk()
            ->assertSee('Riwayat stok masuk')
            ->assertSee('Biji Baru')
            ->assertSee('6,00 g');
        $this->assertSame('tersedia', $menu->fresh()->status_ketersediaan);

        $this->put("/manajer/menu/{$menu->id_menu}", [
            'nama' => 'Menu Integrasi Baru',
            'kategori' => 'Minuman',
            'harga_jual' => 12000,
            'status_aktif' => 1,
        ])->assertRedirect('/manajer/menu');
        $this->delete("/manajer/resep/{$oldRecipe->id_resep}")->assertRedirect();
        $this->assertDatabaseHas('reseps', [
            'id_resep' => $newRecipe->id_resep,
            'id_bahan' => $newIngredient->id_bahan,
            'takaran' => 10,
        ]);

        Auth::logout();
        Auth::login($cashier);
        $this->get('/kasir/pesanan')
            ->assertOk()
            ->assertSee('Menu Integrasi Baru')
            ->assertSee('data-price="12000"', false)
            ->assertSee('Tersedia');
        $this->post('/kasir/pesanan', [
            'items' => [['id_menu' => $menu->id_menu, 'jumlah' => 1]],
            'metode_pembayaran' => 'qris',
        ])->assertRedirect();
        $order = Pesanan::latest('id')->firstOrFail();
        $this->assertEquals(12000, $order->detailPesanans()->firstOrFail()->harga_satuan);
        $this->assertEquals(10, $newIngredient->fresh()->stok_direservasi);
        $this->patch("/kasir/pesanan/{$order->id}/status", ['action' => 'process'])->assertRedirect();
        $this->assertEquals(0, $newIngredient->fresh()->stok_direservasi);
        $this->assertEquals(0, $newIngredient->fresh()->stok);

        Auth::logout();
        Auth::login($manager);
        $this->get('/manajer/laporan')
            ->assertOk()
            ->assertSee('3.000,00')
            ->assertSee('9.000,00');

        $emptyMenu = Menu::create([
            'nama' => 'Menu Tanpa Resep',
            'kategori' => 'Minuman',
            'harga_jual' => 8000,
            'status_aktif' => true,
            'status_ketersediaan' => 'tersedia',
        ]);
        app(OrderService::class)->refreshMenuAvailability();
        $this->assertSame('habis', $emptyMenu->fresh()->status_ketersediaan);
        Auth::logout();
        Auth::login($cashier);
        $this->get('/kasir/pesanan')->assertSee('Menu Tanpa Resep')->assertSee('Stok habis');
        $this->from('/kasir/pesanan')->post('/kasir/pesanan', [
            'items' => [['id_menu' => $emptyMenu->id_menu, 'jumlah' => 1]],
            'metode_pembayaran' => 'tunai',
        ])->assertRedirect('/kasir/pesanan')->assertSessionHasErrors('order');
        $this->assertSame(1, Pesanan::count());
    }

    public function test_low_stock_alert_updates_after_manager_stock_in_and_urls_are_role_protected(): void
    {
        $this->addCategory();
        $manager = $this->staff('manajer');
        $cashier = $this->staff('kasir');
        $ingredient = $this->ingredient('Biji Minimum', 'biji minimum', 4, 100, 8);
        $menu = Menu::create([
            'nama' => 'Menu Minimum',
            'kategori' => 'Minuman',
            'harga_jual' => 10000,
            'status_aktif' => true,
            'status_ketersediaan' => 'habis',
        ]);
        Resep::create([
            'id_menu' => $menu->id_menu,
            'id_bahan' => $ingredient->id_bahan,
            'takaran' => 8,
        ]);
        app(OrderService::class)->refreshMenuAvailability();

        Auth::login($manager);
        $this->get('/manajer/laporan')
            ->assertSee('Biji Minimum: tersedia 4 g (minimum 8)');
        $this->post('/manajer/stok-masuk', [
            'id_bahan' => $ingredient->id_bahan,
            'tanggal' => today()->toDateString(),
            'jumlah_masuk' => 5,
        ])->assertRedirect();
        $this->assertEquals(9, $ingredient->fresh()->stok);
        $this->get('/manajer/laporan')->assertDontSee('Biji Minimum: tersedia');
        $this->assertSame('tersedia', $menu->fresh()->status_ketersediaan);

        Auth::logout();
        Auth::login($cashier);
        $this->post('/kasir/pesanan', [
            'items' => [['id_menu' => $menu->id_menu, 'jumlah' => 1]],
            'metode_pembayaran' => 'tunai',
        ])->assertRedirect();
        $order = Pesanan::firstOrFail();
        Auth::logout();
        Auth::login($manager);
        $this->get('/kasir/pesanan')->assertForbidden();
        $this->post('/kasir/pesanan', [])->assertForbidden();
        $this->patch("/kasir/pesanan/{$order->id}/status", ['action' => 'cancel'])->assertForbidden();

        Auth::logout();
        Auth::login($cashier);
        $this->get('/manajer/laporan')->assertForbidden();
        $this->post('/manajer/stok-masuk', [])->assertForbidden();
        $this->post('/manajer/sinkronisasi-harga')->assertForbidden();

        Auth::logout();
        $this->get('/kasir/pesanan')->assertRedirect('/login');
        $this->get('/manajer/laporan')->assertRedirect('/login');
    }

    private function menuWithIngredient(
        string $menuName,
        int $price,
        string $ingredientName,
        float $stock,
        float $unitPrice,
        float $quantity,
    ): Menu {
        $this->addCategory();
        $ingredient = $this->ingredient(
            $ingredientName,
            mb_strtolower($ingredientName),
            $stock,
            $unitPrice,
            0,
        );
        $menu = Menu::create([
            'nama' => $menuName,
            'kategori' => 'Minuman',
            'harga_jual' => $price,
            'status_aktif' => true,
            'status_ketersediaan' => 'tersedia',
        ]);
        Resep::create([
            'id_menu' => $menu->id_menu,
            'id_bahan' => $ingredient->id_bahan,
            'takaran' => $quantity,
        ]);
        app(OrderService::class)->refreshMenuAvailability();

        return $menu;
    }

    private function ingredient(string $name, string $normalized, float $stock, float $price, float $minimum): Bahan
    {
        return Bahan::create([
            'nama' => $name,
            'nama_normalized' => $normalized,
            'satuan_dasar' => 'g',
            'harga_satuan' => $price,
            'harga_tersedia' => true,
            'batas_minimum' => $minimum,
            'stok' => $stock,
            'stok_direservasi' => 0,
        ]);
    }

    private function addCategory(): void
    {
        DB::table('menu_categories')->insertOrIgnore([
            'nama_kategori' => 'Minuman',
            'nama_normalized' => 'minuman',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function staff(string $role): User
    {
        return User::create([
            'name' => ucfirst($role).' Integrasi',
            'username' => $role.'-integration',
            'password' => 'password-aman',
            'role' => $role,
        ]);
    }
}
