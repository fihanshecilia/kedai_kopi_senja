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
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CashierPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_cashier_can_create_search_filter_and_manage_orders_without_stock_drift(): void
    {
        $cashier = $this->cashier();
        Auth::login($cashier);
        $menu = $this->availableMenu();

        $this->get('/kasir/pesanan')
            ->assertOk()
            ->assertSee('Cari menu')
            ->assertSee('Keranjang transaksi')
            ->assertSee('pos-cart-panel')
            ->assertSee('payment-method')
            ->assertSee('Menu Kasir Uji');
        $this->get('/kasir/pesanan?q=Menu%20Kasir%20Uji&status=baru')->assertOk();
        $this->get('/kasir/pesanan?status=tidak-valid')->assertSessionHasErrors('status');

        $this->from('/kasir/pesanan')->post('/kasir/pesanan', [
            'items' => [],
            'metode_pembayaran' => 'tunai',
        ])->assertRedirect('/kasir/pesanan')->assertSessionHasErrors('items');
        $this->post('/kasir/pesanan', [
            'nama_pelanggan' => 'Pesanan Walk In',
            'items' => [['id_menu' => $menu->id_menu, 'jumlah' => 2]],
            'metode_pembayaran' => 'qris',
        ])->assertRedirect();

        $order = Pesanan::with('detailPesanans')->latest('id')->firstOrFail();
        $this->assertSame('Pesanan Walk In', $order->nama_pelanggan);
        $this->assertSame('qris', $order->metode_pembayaran);
        $this->assertEquals(20000, $order->subtotal);
        $this->assertEquals(23100, $order->total_harga);
        $this->assertEquals(20, $menu->reseps()->first()->bahan->fresh()->stok_direservasi);

        $this->get('/kasir/pesanan?status=baru&q='.$order->id)
            ->assertOk()
            ->assertSee('Pesanan Walk In');
        $this->get("/kasir/pesanan/{$order->id}")
            ->assertOk()
            ->assertSee('Cetak struk')
            ->assertSee('23.100');

        $this->patch("/kasir/pesanan/{$order->id}/status", ['action' => 'cancel'])
            ->assertRedirect();
        $this->assertSame('dibatalkan', $order->fresh()->status);
        $this->assertEquals(0, $menu->reseps()->first()->bahan->fresh()->stok_direservasi);
        $this->assertEquals(100, $menu->reseps()->first()->bahan->fresh()->stok);

        $this->post('/kasir/pesanan', [
            'items' => [['id_menu' => $menu->id_menu, 'jumlah' => 1]],
            'metode_pembayaran' => 'tunai',
        ])->assertRedirect();
        $secondOrder = Pesanan::latest('id')->firstOrFail();
        $this->patch("/kasir/pesanan/{$secondOrder->id}/status", ['action' => 'process'])
            ->assertRedirect();
        $this->assertSame('diproses', $secondOrder->fresh()->status);
        $this->assertEquals(90, $menu->reseps()->first()->bahan->fresh()->stok);
        $this->assertEquals(0, $menu->reseps()->first()->bahan->fresh()->stok_direservasi);
        $this->patch("/kasir/pesanan/{$secondOrder->id}/status", ['action' => 'complete'])
            ->assertRedirect();
        $this->assertSame('selesai', $secondOrder->fresh()->status);

        Auth::logout();
        Auth::login($this->manager());
        $this->get('/kasir/pesanan')->assertForbidden();
    }

    public function test_customer_and_api_features_are_removed(): void
    {
        Auth::login($this->cashier());

        $this->get('/kasir/pelanggan')->assertNotFound();
        $this->postJson('/api/customer/login')->assertNotFound();
        $this->assertFalse(Schema::hasTable('api_tokens'));
        $this->assertFalse(Schema::hasColumn('users', 'nomor_hp'));
        $this->assertFalse(Schema::hasColumn('users', 'must_change_password'));
        $this->assertFalse(Schema::hasColumn('pesanans', 'user_id'));
        $this->assertFalse(Schema::hasColumn('pesanans', 'nomor_meja'));
    }

    public function test_cashier_can_change_password_from_profile_and_validation_is_enforced(): void
    {
        $cashier = $this->cashier();
        Auth::login($cashier);

        $this->get('/kasir/pesanan')
            ->assertOk()
            ->assertSee('Ganti password')
            ->assertSee('password_baru_confirmation');
        $this->from('/kasir/pesanan')->post('/password', [
            'password_lama' => 'password-salah',
            'password_baru' => 'password-baru-aman',
            'password_baru_confirmation' => 'password-baru-aman',
        ])->assertRedirect('/kasir/pesanan')->assertSessionHasErrors('password_lama');
        $this->from('/kasir/pesanan')->post('/password', [
            'password_lama' => 'password-aman',
            'password_baru' => 'short',
            'password_baru_confirmation' => 'tidak-sama',
        ])->assertRedirect('/kasir/pesanan')->assertSessionHasErrors('password_baru');
        $this->post('/password', [
            'password_lama' => 'password-aman',
            'password_baru' => 'password-baru-aman',
            'password_baru_confirmation' => 'password-baru-aman',
        ])->assertRedirect()->assertSessionHas('success');

        $this->assertTrue(Hash::check('password-baru-aman', $cashier->fresh()->password));
    }

    private function cashier(): User
    {
        return User::create([
            'name' => 'Kasir Uji',
            'username' => 'kasir-pages',
            'password' => 'password-aman',
            'role' => 'kasir',
        ]);
    }

    private function manager(): User
    {
        return User::create([
            'name' => 'Manajer Uji',
            'username' => 'manajer-pages',
            'password' => 'password-aman',
            'role' => 'manajer',
        ]);
    }

    private function availableMenu(): Menu
    {
        DB::table('menu_categories')->insertOrIgnore([
            'nama_kategori' => 'Minuman',
            'nama_normalized' => 'minuman',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $ingredient = Bahan::create([
            'nama' => 'Biji Kopi Kasir',
            'nama_normalized' => 'biji kopi kasir',
            'satuan_dasar' => 'g',
            'harga_satuan' => 100,
            'harga_tersedia' => true,
            'batas_minimum' => 0,
            'stok' => 100,
            'stok_direservasi' => 0,
        ]);
        $menu = Menu::create([
            'nama' => 'Menu Kasir Uji',
            'kategori' => 'Minuman',
            'harga_jual' => 10000,
            'status_aktif' => true,
            'status_ketersediaan' => 'tersedia',
        ]);
        Resep::create([
            'id_menu' => $menu->id_menu,
            'id_bahan' => $ingredient->id_bahan,
            'takaran' => 10,
        ]);
        app(OrderService::class)->refreshMenuAvailability();

        return $menu;
    }
}
