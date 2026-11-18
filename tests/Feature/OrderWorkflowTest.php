<?php

namespace Tests\Feature;

use App\Models\Bahan;
use App\Models\Menu;
use App\Models\Pesanan;
use App\Models\Resep;
use App\Models\User;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class OrderWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_combined_order_reserves_stock_until_processing(): void
    {
        [$customer, $coffee, $tea, $coffeeBeans, $milk, $teaLeaves] = $this->catalog(100, 500);

        $order = app(OrderService::class)->create($customer, [
            ['id_menu' => $coffee->id_menu, 'jumlah' => 2],
            ['id_menu' => $tea->id_menu, 'jumlah' => 1],
        ], 'qris', 4);

        $this->assertSame('baru', $order->status);
        $this->assertEquals(55000, $order->subtotal);
        $this->assertEquals(2750, $order->service);
        $this->assertEquals(5775, $order->pajak);
        $this->assertEquals(63525, $order->total_harga);
        $this->assertEquals(20000, $order->detailPesanans->first()->harga_satuan);
        $this->assertEquals(25, $coffeeBeans->fresh()->stok_direservasi);
        $this->assertEquals(200, $milk->fresh()->stok_direservasi);
        $this->assertEquals(3, $teaLeaves->fresh()->stok_direservasi);
        $this->assertEquals(100, $coffeeBeans->fresh()->stok);
        $this->assertEquals(300, $milk->fresh()->stok - $milk->fresh()->stok_direservasi);
        $coffee->update(['harga_jual' => 35000]);
        $this->assertEquals(20000, $order->fresh()->detailPesanans->first()->harga_satuan);

        app(OrderService::class)->advance($order, 'process');

        $this->assertSame('diproses', $order->fresh()->status);
        $this->assertEquals(75, $coffeeBeans->fresh()->stok);
        $this->assertEquals(300, $milk->fresh()->stok);
        $this->assertEquals(0, $milk->fresh()->stok_direservasi);
    }

    public function test_cancel_releases_reservations_and_cannot_cancel_processed_orders(): void
    {
        [$customer, $coffee, , $beans] = $this->catalog(100, 500);
        $orders = app(OrderService::class);
        $order = $orders->create($customer, [
            ['id_menu' => $coffee->id_menu, 'jumlah' => 2],
        ], 'tunai', 2);

        $orders->advance($order, 'cancel');
        $this->assertSame('dibatalkan', $order->fresh()->status);
        $this->assertEquals(0, $beans->fresh()->stok_direservasi);
        $this->assertEquals(100, $beans->fresh()->stok);

        $anotherOrder = $orders->create($customer, [
            ['id_menu' => $coffee->id_menu, 'jumlah' => 1],
        ], 'tunai', 2);
        $orders->advance($anotherOrder, 'process');

        $this->expectException(ValidationException::class);
        $orders->advance($anotherOrder, 'cancel');
    }

    public function test_combined_requirements_reject_atomically_when_stock_is_insufficient(): void
    {
        [$customer, $coffee, $tea, $beans] = $this->catalog(4, 500);

        try {
            app(OrderService::class)->create($customer, [
                ['id_menu' => $coffee->id_menu, 'jumlah' => 1],
                ['id_menu' => $tea->id_menu, 'jumlah' => 1],
            ], 'tunai', 1);
            $this->fail('The combined ingredient requirement should have failed.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('order', $exception->errors());
        }

        $this->assertSame(0, Pesanan::count());
        $this->assertEquals(0, $beans->fresh()->stok_direservasi);
        $this->assertSame('habis', $coffee->fresh()->status_ketersediaan);
        $this->assertSame('habis', $tea->fresh()->status_ketersediaan);
    }

    public function test_customer_cannot_have_two_new_orders_at_once(): void
    {
        [$customer, $coffee] = $this->catalog(100, 500);
        $orders = app(OrderService::class);
        $orders->create($customer, [
            ['id_menu' => $coffee->id_menu, 'jumlah' => 1],
        ], 'tunai', 1);

        $this->expectException(ValidationException::class);
        $orders->create($customer, [
            ['id_menu' => $coffee->id_menu, 'jumlah' => 1],
        ], 'tunai', 1);
    }

    public function test_order_status_cannot_skip_a_step_or_move_backwards(): void
    {
        [$customer, $coffee] = $this->catalog(100, 500);
        $orders = app(OrderService::class);
        $order = $orders->create($customer, [
            ['id_menu' => $coffee->id_menu, 'jumlah' => 1],
        ], 'tunai', 1);

        try {
            $orders->advance($order, 'complete');
            $this->fail('A new order cannot skip directly to completed.');
        } catch (ValidationException) {
            $this->assertSame('baru', $order->fresh()->status);
        }

        $orders->advance($order, 'process');
        $orders->advance($order, 'complete');
        $this->assertSame('selesai', $order->fresh()->status);

        $this->expectException(ValidationException::class);
        $orders->advance($order, 'process');
    }

    public function test_order_rejects_inactive_recipe_or_ingredient(): void
    {
        [$customer, $coffee, , $beans] = $this->catalog(100, 500);
        $orders = app(OrderService::class);
        $recipe = $coffee->reseps()->firstOrFail();

        $recipe->update(['status_aktif' => false]);
        $orders->refreshMenuAvailability();
        $this->assertSame('habis', $coffee->fresh()->status_ketersediaan);
        try {
            $orders->create($customer, [
                ['id_menu' => $coffee->id_menu, 'jumlah' => 1],
            ], 'tunai', 1);
            $this->fail('An incomplete recipe must not be used for an order.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('order', $exception->errors());
        }

        $recipe->update(['status_aktif' => true]);
        $beans->update(['status_aktif' => false]);
        $orders->refreshMenuAvailability();
        $this->assertSame('habis', $coffee->fresh()->status_ketersediaan);
        try {
            $orders->create($customer, [
                ['id_menu' => $coffee->id_menu, 'jumlah' => 1],
            ], 'tunai', 1);
            $this->fail('An inactive ingredient must not be used for an order.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('order', $exception->errors());
        }

        $this->assertSame(0, Pesanan::count());
        $this->assertEquals(0, $beans->fresh()->stok_direservasi);
    }

    private function catalog(float $beanStock, float $milkStock): array
    {
        $customer = User::create([
            'name' => 'Pelanggan Uji',
            'nomor_hp' => '081234567890',
            'password' => 'password-test',
            'role' => 'pelanggan',
        ]);
        $beans = $this->ingredient('Biji Kopi', $beanStock);
        $milk = $this->ingredient('Susu', $milkStock);
        $teaLeaves = $this->ingredient('Daun Teh', 100);
        $coffee = $this->menu('Kopi', 20000);
        $tea = $this->menu('Teh', 15000);

        Resep::create(['id_menu' => $coffee->id_menu, 'id_bahan' => $beans->id_bahan, 'takaran' => 10]);
        Resep::create(['id_menu' => $coffee->id_menu, 'id_bahan' => $milk->id_bahan, 'takaran' => 100]);
        Resep::create(['id_menu' => $tea->id_menu, 'id_bahan' => $beans->id_bahan, 'takaran' => 5]);
        Resep::create(['id_menu' => $tea->id_menu, 'id_bahan' => $teaLeaves->id_bahan, 'takaran' => 3]);

        return [$customer, $coffee, $tea, $beans, $milk, $teaLeaves];
    }

    private function ingredient(string $name, float $stock): Bahan
    {
        return Bahan::create([
            'nama' => $name,
            'nama_normalized' => mb_strtolower($name),
            'satuan_dasar' => 'g',
            'harga_satuan' => 100,
            'harga_tersedia' => true,
            'batas_minimum' => 1,
            'stok' => $stock,
            'stok_direservasi' => 0,
        ]);
    }

    private function menu(string $name, int $price): Menu
    {
        DB::table('menu_categories')->insertOrIgnore([
            'nama_kategori' => 'Uji',
            'nama_normalized' => 'uji',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return Menu::create([
            'nama' => $name,
            'kategori' => 'Uji',
            'harga_jual' => $price,
            'status_aktif' => true,
            'status_ketersediaan' => 'tersedia',
        ]);
    }
}
