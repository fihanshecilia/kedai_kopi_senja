<?php

namespace Tests\Feature;

use App\Models\Bahan;
use App\Models\DetailPesanan;
use App\Models\Menu;
use App\Models\Pesanan;
use App\Models\Resep;
use App\Models\StokMasuk;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ManagerWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_supplier_failure_keeps_the_last_saved_price_and_reports_fallback(): void
    {
        $manager = $this->staff('manajer');
        $bahan = $this->ingredient();
        $lastUpdatedAt = $bahan->harga_diperbarui_pada->toDateTimeString();
        Auth::login($manager);
        config([
            'services.supplier.price_endpoint' => 'https://supplier.invalid/prices',
            'services.supplier.api_key' => 'test-key',
        ]);
        Http::fake(function () {
            throw new ConnectionException('Supplier unavailable');
        });

        $this->post('/manajer/sinkronisasi-harga')
            ->assertRedirect()
            ->assertSessionHas('supplier_fallback');

        $this->assertEquals(1200, $bahan->fresh()->harga_satuan);
        $this->assertTrue($bahan->fresh()->harga_tersedia);
        $this->assertSame($lastUpdatedAt, $bahan->fresh()->harga_diperbarui_pada->toDateTimeString());
    }

    public function test_supplier_timeout_keeps_the_last_saved_price(): void
    {
        $bahan = $this->ingredient();
        $lastUpdatedAt = $bahan->harga_diperbarui_pada->toDateTimeString();
        Auth::login($this->staff('manajer'));
        config([
            'services.supplier.price_endpoint' => 'https://supplier.invalid/prices',
            'services.supplier.api_key' => 'test-key',
        ]);
        Http::fake(function () {
            throw new ConnectionException('cURL error 28: Operation timed out');
        });

        $this->post('/manajer/sinkronisasi-harga')
            ->assertRedirect()
            ->assertSessionHas('supplier_fallback');

        $this->assertEquals(1200, $bahan->fresh()->harga_satuan);
        $this->assertSame($lastUpdatedAt, $bahan->fresh()->harga_diperbarui_pada->toDateTimeString());
    }

    public function test_supplier_success_updates_only_known_ingredient_prices(): void
    {
        $manager = $this->staff('manajer');
        $bahan = $this->ingredient();
        Auth::login($manager);
        config([
            'services.supplier.price_endpoint' => 'https://supplier.invalid/prices',
            'services.supplier.api_key' => 'test-key',
        ]);
        Http::fake([
            'https://supplier.invalid/prices' => Http::response([
                'data' => [
                    ['nama' => '  BIJI   KOPI ', 'harga_satuan' => 1350],
                    ['nama' => 'Bahan yang tidak dikenal', 'harga_satuan' => 900],
                ],
            ]),
        ]);

        $this->post('/manajer/sinkronisasi-harga')
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertEquals(1350, $bahan->fresh()->harga_satuan);
        $this->assertNotNull($bahan->fresh()->harga_diperbarui_pada);
        $this->assertTrue($bahan->fresh()->harga_diperbarui_pada->isToday());
        Http::assertSent(fn ($request) => $request->hasHeader('Authorization', 'Bearer test-key'));
    }

    public function test_rejected_supplier_api_key_uses_the_saved_price(): void
    {
        $manager = $this->staff('manajer');
        $bahan = $this->ingredient();
        $lastUpdatedAt = $bahan->harga_diperbarui_pada->toDateTimeString();
        Auth::login($manager);
        config([
            'services.supplier.price_endpoint' => 'https://supplier.invalid/prices',
            'services.supplier.api_key' => 'test-key',
        ]);
        Http::fake([
            'https://supplier.invalid/prices' => Http::response(['message' => 'Unauthorized'], 401),
        ]);

        $this->post('/manajer/sinkronisasi-harga')
            ->assertRedirect()
            ->assertSessionHas('supplier_fallback');

        $this->assertEquals(1200, $bahan->fresh()->harga_satuan);
        $this->assertSame($lastUpdatedAt, $bahan->fresh()->harga_diperbarui_pada->toDateTimeString());
    }

    public function test_missing_supplier_configuration_does_not_make_a_request_or_change_prices(): void
    {
        $bahan = $this->ingredient();
        $lastUpdatedAt = $bahan->harga_diperbarui_pada->toDateTimeString();
        Auth::login($this->staff('manajer'));
        config([
            'services.supplier.price_endpoint' => null,
            'services.supplier.api_key' => null,
        ]);
        Http::fake();

        $this->post('/manajer/sinkronisasi-harga')
            ->assertRedirect()
            ->assertSessionHas('supplier_fallback');

        Http::assertNothingSent();
        $this->assertEquals(1200, $bahan->fresh()->harga_satuan);
        $this->assertSame($lastUpdatedAt, $bahan->fresh()->harga_diperbarui_pada->toDateTimeString());
    }

    public function test_invalid_supplier_response_does_not_partially_update_saved_prices(): void
    {
        $bahan = $this->ingredient();
        $lastUpdatedAt = $bahan->harga_diperbarui_pada->toDateTimeString();
        Auth::login($this->staff('manajer'));
        config([
            'services.supplier.price_endpoint' => 'https://supplier.invalid/prices',
            'services.supplier.api_key' => 'test-key',
        ]);
        Http::fake([
            'https://supplier.invalid/prices' => Http::response([
                'data' => [
                    ['nama' => 'Biji Kopi', 'harga_satuan' => 1350],
                    ['nama' => 'Harga Tidak Valid', 'harga_satuan' => -1],
                ],
            ]),
        ]);

        $this->post('/manajer/sinkronisasi-harga')
            ->assertRedirect()
            ->assertSessionHas('supplier_fallback');

        $this->assertEquals(1200, $bahan->fresh()->harga_satuan);
        $this->assertSame($lastUpdatedAt, $bahan->fresh()->harga_diperbarui_pada->toDateTimeString());
    }

    public function test_report_hpp_and_margin_use_the_latest_supplier_price(): void
    {
        $bahan = $this->ingredient();
        $this->addCategory('Kopi');
        $menu = Menu::create([
            'nama' => 'Menu Supplier',
            'kategori' => 'Kopi',
            'harga_jual' => 50000,
            'status_aktif' => true,
            'status_ketersediaan' => 'tersedia',
        ]);
        Resep::create([
            'id_menu' => $menu->id_menu,
            'id_bahan' => $bahan->id_bahan,
            'takaran' => 10,
        ]);
        Auth::login($this->staff('manajer'));
        config([
            'services.supplier.price_endpoint' => 'https://supplier.invalid/prices',
            'services.supplier.api_key' => 'test-key',
        ]);
        Http::fake([
            'https://supplier.invalid/prices' => Http::response([
                'data' => [['nama' => 'Biji Kopi', 'harga_satuan' => 1350]],
            ]),
        ]);

        $this->post('/manajer/sinkronisasi-harga')->assertSessionHas('success');
        $this->get('/manajer/laporan')
            ->assertOk()
            ->assertSee('13.500,00')
            ->assertSee('36.500,00');

        Resep::where('id_menu', $menu->id_menu)->update(['status_aktif' => false]);
        $this->get('/manajer/laporan')
            ->assertOk()
            ->assertSee('Belum dapat dihitung (resep atau harga bahan belum tersedia).');
    }

    public function test_manager_and_cashier_routes_are_separated_by_role(): void
    {
        Auth::login($this->staff('kasir'));
        $this->get('/manajer/dashboard')->assertNotFound();
        $this->get('/manajer/menu')->assertForbidden();
        $this->get('/manajer/bahan')->assertForbidden();
        $this->get('/manajer/resep')->assertForbidden();
        $this->get('/manajer/laporan')->assertForbidden();

        Auth::logout();
        Auth::login($this->staff('manajer'));
        $this->get('/kasir/dashboard')->assertNotFound();
        $this->get('/kasir/pesanan')->assertForbidden();
        $this->get('/kasir/pelanggan')->assertForbidden();
    }

    public function test_staff_pages_require_a_session_and_logout_invalidates_it(): void
    {
        $manager = $this->staff('manajer');
        $this->get('/manajer/menu')->assertRedirect('/login');
        $this->get('/kasir/pesanan')->assertRedirect('/login');

        $this->post('/login', [
            'username' => $manager->username,
            'password' => 'password-aman',
        ])->assertRedirect('/manajer/menu');
        $this->get('/manajer/menu')->assertOk();
        $this->post('/logout')->assertRedirect('/login');
        $this->get('/manajer/menu')->assertRedirect('/login');
        $this->get('/')->assertRedirect('/login');
    }

    public function test_each_staff_role_can_open_its_own_work_pages(): void
    {
        Auth::login($this->staff('manajer'));
        $this->get('/manajer/menu')->assertOk();
        $this->get('/manajer/bahan')->assertOk();
        $this->get('/manajer/resep')->assertOk();
        $this->get('/manajer/laporan')->assertOk();

        Auth::logout();
        Auth::login($this->staff('kasir'));
        $this->get('/kasir/pesanan')->assertOk();
    }

    public function test_manager_tables_use_bootstrap_pagination(): void
    {
        Auth::login($this->staff('manajer'));
        $this->addCategory('Kopi');

        for ($i = 1; $i <= 11; $i++) {
            $bahan = Bahan::create([
                'nama' => "Biji Kopi {$i}",
                'nama_normalized' => "biji kopi {$i}",
                'satuan_dasar' => 'g',
                'harga_satuan' => 1200,
                'harga_tersedia' => true,
                'batas_minimum' => 0,
                'stok' => 100,
                'stok_direservasi' => 0,
            ]);

            Menu::create([
                'nama' => "Menu {$i}",
                'kategori' => 'Kopi',
                'harga_jual' => 10000,
                'status_aktif' => true,
                'status_ketersediaan' => 'tersedia',
            ]);

            StokMasuk::create([
                'id_bahan' => $bahan->id_bahan,
                'tanggal' => today(),
                'jumlah_masuk' => 1,
            ]);
        }

        $this->get('/manajer/menu')
            ->assertOk()
            ->assertSee('class="pagination"', false)
            ->assertSee('rel="next"', false)
            ->assertSee('page=2', false);

        $this->get('/manajer/bahan')
            ->assertOk()
            ->assertSee('class="pagination"', false)
            ->assertSee('stock_page=2', false)
            ->assertSee('page=2', false);
    }

    public function test_manager_can_delete_unused_catalog_data_without_removing_history(): void
    {
        Auth::login($this->staff('manajer'));
        $this->addCategory('Kopi');
        $menu = Menu::create([
            'nama' => 'Menu Hapus',
            'kategori' => 'Kopi',
            'harga_jual' => 10000,
            'status_aktif' => true,
            'status_ketersediaan' => 'habis',
        ]);
        $this->delete("/manajer/menu/{$menu->id_menu}")
            ->assertRedirect('/manajer/menu');
        $this->assertDatabaseMissing('menus', ['id_menu' => $menu->id_menu]);

        $bahan = Bahan::create([
            'nama' => 'Bahan Kosong',
            'nama_normalized' => 'bahan kosong',
            'satuan_dasar' => 'g',
            'harga_satuan' => 0,
            'harga_tersedia' => false,
            'batas_minimum' => 0,
            'stok' => 0,
            'stok_direservasi' => 0,
        ]);
        $this->delete("/manajer/bahan/{$bahan->id_bahan}")
            ->assertRedirect('/manajer/bahan');
        $this->assertDatabaseMissing('bahans', ['id_bahan' => $bahan->id_bahan]);

        $usedMenu = Menu::create([
            'nama' => 'Menu Bersejarah',
            'kategori' => 'Kopi',
            'harga_jual' => 10000,
            'status_aktif' => true,
            'status_ketersediaan' => 'habis',
        ]);
        $order = Pesanan::create([
            'nama_pelanggan' => 'Pelanggan Uji',
            'total_harga' => 10000,
        ]);
        DetailPesanan::create([
            'id_pesanan' => $order->id,
            'id_menu' => $usedMenu->id_menu,
            'nama_menu' => $usedMenu->nama,
            'jumlah' => 1,
            'harga_satuan' => 10000,
            'subtotal' => 10000,
        ]);
        $this->delete("/manajer/menu/{$usedMenu->id_menu}")
            ->assertSessionHasErrors('menu');
        $this->assertDatabaseHas('menus', ['id_menu' => $usedMenu->id_menu]);

        $usedBahan = $this->ingredient();
        $recipeMenu = Menu::create([
            'nama' => 'Resep Terpakai',
            'kategori' => 'Kopi',
            'harga_jual' => 10000,
            'status_aktif' => true,
            'status_ketersediaan' => 'tersedia',
        ]);
        Resep::create([
            'id_menu' => $recipeMenu->id_menu,
            'id_bahan' => $usedBahan->id_bahan,
            'takaran' => 1,
        ]);
        $this->delete("/manajer/bahan/{$usedBahan->id_bahan}")
            ->assertSessionHasErrors('bahan');
        $this->assertDatabaseHas('bahans', ['id_bahan' => $usedBahan->id_bahan]);

        $stockHistory = Bahan::create([
            'nama' => 'Bahan dengan stok masuk',
            'nama_normalized' => 'bahan dengan stok masuk',
            'satuan_dasar' => 'g',
            'harga_satuan' => 100,
            'harga_tersedia' => true,
            'batas_minimum' => 0,
            'stok' => 0,
            'stok_direservasi' => 0,
        ]);
        StokMasuk::create([
            'id_bahan' => $stockHistory->id_bahan,
            'tanggal' => today(),
            'jumlah_masuk' => 1,
        ]);
        $this->delete("/manajer/bahan/{$stockHistory->id_bahan}")
            ->assertSessionHasErrors('bahan');
        $this->assertDatabaseHas('bahans', ['id_bahan' => $stockHistory->id_bahan]);
    }

    public function test_manager_can_create_read_update_and_delete_bahan_menu_and_resep(): void
    {
        Auth::login($this->staff('manajer'));
        DB::table('menu_categories')->insert([
            'nama_kategori' => 'Minuman',
            'nama_normalized' => 'minuman',
        ]);

        $this->post('/manajer/bahan', [
            'nama' => 'Bahan Unit Salah',
            'satuan_dasar' => 'liter',
            'batas_minimum' => 5,
        ])->assertSessionHasErrors('satuan_dasar');

        $this->post('/manajer/bahan', [
            'nama' => 'Biji Kopi Baru',
            'satuan_dasar' => 'g',
            'batas_minimum' => 5,
        ])->assertRedirect('/manajer/bahan');
        $bahan = Bahan::where('nama_normalized', 'biji kopi baru')->firstOrFail();
        $this->get('/manajer/bahan')->assertOk()->assertSee('Biji Kopi Baru');
        $this->put("/manajer/bahan/{$bahan->id_bahan}", [
            'nama' => 'Biji Kopi Senja',
            'satuan_dasar' => 'g',
            'batas_minimum' => 10,
        ])->assertRedirect('/manajer/bahan');
        $this->assertDatabaseHas('bahans', [
            'id_bahan' => $bahan->id_bahan,
            'nama_normalized' => 'biji kopi senja',
            'batas_minimum' => 10,
        ]);

        $this->post('/manajer/menu', [
            'nama' => 'Kopi Senja Baru',
            'kategori' => 'Minuman',
            'harga_jual' => 15000,
            'status_aktif' => 1,
        ])->assertRedirect();
        $menu = Menu::where('nama', 'Kopi Senja Baru')->firstOrFail();
        $this->get("/manajer/resep?menu_id={$menu->id_menu}")
            ->assertOk()
            ->assertSee('value="'.$menu->id_menu.'" selected', false);
        $this->get('/manajer/menu')->assertOk()->assertSee('Kopi Senja Baru');
        $this->get("/manajer/menu/{$menu->id_menu}/edit")->assertOk();
        $this->put("/manajer/menu/{$menu->id_menu}", [
            'nama' => 'Kopi Senja Spesial',
            'kategori' => 'Minuman',
            'harga_jual' => 18000,
            'status_aktif' => 0,
        ])->assertRedirect('/manajer/menu');
        $menu->refresh();
        $this->assertSame('Kopi Senja Spesial', $menu->nama);
        $this->assertEquals(18000, $menu->harga_jual);
        $this->assertFalse((bool) $menu->status_aktif);
        $this->put("/manajer/menu/{$menu->id_menu}", [
            'nama' => 'Kopi Senja Spesial',
            'kategori' => 'Minuman',
            'harga_jual' => 18000,
            'status_aktif' => 1,
        ])->assertRedirect('/manajer/menu');
        $this->assertTrue((bool) $menu->fresh()->status_aktif);

        $this->from('/manajer/resep')->post('/manajer/resep', [
            'id_menu' => $menu->id_menu,
            'id_bahan' => $bahan->id_bahan,
            'takaran' => 0,
        ])->assertRedirect('/manajer/resep')->assertSessionHasErrors('takaran');
        $this->post('/manajer/resep', [
            'id_menu' => $menu->id_menu,
            'id_bahan' => $bahan->id_bahan,
            'takaran' => 18,
        ])->assertRedirect();
        $this->post('/manajer/resep', [
            'id_menu' => $menu->id_menu,
            'id_bahan' => $bahan->id_bahan,
            'takaran' => 20,
        ])->assertRedirect();
        $recipe = Resep::where('id_menu', $menu->id_menu)->firstOrFail();
        $this->get('/manajer/resep')->assertOk()->assertSee('Kopi Senja Spesial');
        $this->assertDatabaseCount('reseps', 1);
        $this->assertEquals(20, $recipe->takaran);

        $this->delete("/manajer/resep/{$recipe->id_resep}")->assertRedirect();
        $this->delete("/manajer/menu/{$menu->id_menu}")->assertRedirect('/manajer/menu');
        $this->delete("/manajer/bahan/{$bahan->id_bahan}")->assertRedirect('/manajer/bahan');
        $this->assertDatabaseCount('reseps', 0);
        $this->assertDatabaseMissing('menus', ['id_menu' => $menu->id_menu]);
        $this->assertDatabaseMissing('bahans', ['id_bahan' => $bahan->id_bahan]);
    }

    public function test_manager_can_toggle_bahan_menu_and_recipe_statuses(): void
    {
        Auth::login($this->staff('manajer'));
        $this->addCategory('Kopi');
        $bahan = $this->ingredient();
        $menu = Menu::create([
            'nama' => 'Menu Status',
            'kategori' => 'Kopi',
            'harga_jual' => 12000,
            'status_aktif' => true,
            'status_ketersediaan' => 'habis',
        ]);
        $recipe = Resep::create([
            'id_menu' => $menu->id_menu,
            'id_bahan' => $bahan->id_bahan,
            'takaran' => 1,
        ]);
        $bahan->update(['stok' => 100]);
        app(\App\Services\OrderService::class)->refreshMenuAvailability();
        $this->assertSame('tersedia', $menu->fresh()->status_ketersediaan);

        $this->patch("/manajer/bahan/{$bahan->id_bahan}/status")->assertRedirect();
        $this->assertFalse($bahan->fresh()->status_aktif);
        $this->assertSame('habis', $menu->fresh()->status_ketersediaan);
        $this->patch("/manajer/bahan/{$bahan->id_bahan}/status")->assertRedirect();
        $this->assertTrue($bahan->fresh()->status_aktif);
        $this->assertSame('tersedia', $menu->fresh()->status_ketersediaan);

        $this->patch("/manajer/resep/{$recipe->id_resep}/status")->assertRedirect();
        $this->assertFalse($recipe->fresh()->status_aktif);
        $this->assertSame('habis', $menu->fresh()->status_ketersediaan);
        $this->patch("/manajer/resep/{$recipe->id_resep}/status")->assertRedirect();
        $this->assertTrue($recipe->fresh()->status_aktif);
        $this->assertSame('tersedia', $menu->fresh()->status_ketersediaan);

        $this->patch("/manajer/menu/{$menu->id_menu}/status")->assertRedirect();
        $this->assertFalse($menu->fresh()->status_aktif);
        $this->assertSame('habis', $menu->fresh()->status_ketersediaan);
        $this->patch("/manajer/menu/{$menu->id_menu}/status")->assertRedirect();
        $this->assertTrue($menu->fresh()->status_aktif);
        $this->assertSame('tersedia', $menu->fresh()->status_ketersediaan);

        $this->assertDatabaseHas('bahans', ['id_bahan' => $bahan->id_bahan]);
        $this->assertDatabaseHas('menus', ['id_menu' => $menu->id_menu]);
        $this->assertDatabaseHas('reseps', ['id_resep' => $recipe->id_resep]);
    }

    public function test_menu_category_foreign_key_tracks_master_renames_and_protects_used_categories(): void
    {
        $this->addCategory('Kopi');
        $menu = Menu::create([
            'nama' => 'Menu Kategori',
            'kategori' => 'Kopi',
            'harga_jual' => 10000,
            'status_aktif' => true,
            'status_ketersediaan' => 'habis',
        ]);

        DB::table('menu_categories')
            ->where('nama_kategori', 'Kopi')
            ->update(['nama_kategori' => 'Espresso', 'nama_normalized' => 'espresso']);
        $this->assertDatabaseHas('menus', ['id_menu' => $menu->id_menu, 'kategori' => 'Espresso']);

        try {
            DB::table('menu_categories')->where('nama_kategori', 'Espresso')->delete();
            $this->fail('A category referenced by a menu must not be deleted.');
        } catch (QueryException) {
            $this->assertDatabaseHas('menu_categories', ['nama_kategori' => 'Espresso']);
        }
    }

    public function test_staff_login_redirects_by_role_and_rejects_customer_accounts(): void
    {
        $manager = $this->staff('manajer');
        $cashier = $this->staff('kasir');
        $this->post('/login', [
            'username' => $manager->username,
            'password' => 'password-aman',
        ])->assertRedirect('/manajer/menu');

        $this->post('/logout')->assertRedirect('/login');
        $this->post('/login', [
            'username' => $cashier->username,
            'password' => 'password-aman',
        ])->assertRedirect('/kasir/pesanan');

        $this->post('/logout')->assertRedirect('/login');
        User::create([
            'name' => 'Pelanggan Web',
            'nomor_hp' => '081234567890',
            'password' => 'password-aman',
            'role' => 'pelanggan',
        ]);
        $this->from('/login')->post('/login', [
            'username' => '081234567890',
            'password' => 'password-aman',
        ])->assertRedirect('/login')->assertSessionHasErrors('username');
    }

    private function staff(string $role): User
    {
        return User::create([
            'name' => ucfirst($role).' Uji',
            'username' => $role.'-uji',
            'password' => 'password-aman',
            'role' => $role,
        ]);
    }

    private function ingredient(): Bahan
    {
        return Bahan::create([
            'nama' => 'Biji Kopi',
            'nama_normalized' => 'biji kopi',
            'satuan_dasar' => 'g',
            'harga_satuan' => 1200,
            'harga_tersedia' => true,
            'harga_diperbarui_pada' => now()->subDay(),
            'batas_minimum' => 0,
            'stok' => 100,
            'stok_direservasi' => 0,
        ]);
    }

    private function addCategory(string $name): void
    {
        DB::table('menu_categories')->insertOrIgnore([
            'nama_kategori' => $name,
            'nama_normalized' => mb_strtolower($name),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
