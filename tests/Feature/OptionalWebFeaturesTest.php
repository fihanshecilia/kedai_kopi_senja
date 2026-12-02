<?php

namespace Tests\Feature;

use App\Models\Bahan;
use App\Models\Menu;
use App\Models\Pesanan;
use App\Models\Resep;
use App\Models\StokPenyesuaian;
use App\Models\User;
use App\Services\OrderService;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class OptionalWebFeaturesTest extends TestCase
{
    use RefreshDatabase;

    public function test_large_and_happy_hour_prices_adjust_recipes_and_calculate_fees_after_discount(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-02 15:00:00', 'Asia/Jakarta'));

        try {
            $grams = $this->ingredient('Biji Kopi', 'g', 100);
            $milliliters = $this->ingredient('Susu', 'ml', 200);
            $pieces = $this->ingredient('Gelas', 'pcs', 10);
            $drink = $this->menu('Minuman', 'Kopi Susu', 10000);
            Resep::create(['id_menu' => $drink->id_menu, 'id_bahan' => $grams->id_bahan, 'takaran' => 10]);
            Resep::create(['id_menu' => $drink->id_menu, 'id_bahan' => $milliliters->id_bahan, 'takaran' => 30]);
            Resep::create(['id_menu' => $drink->id_menu, 'id_bahan' => $pieces->id_bahan, 'takaran' => 1]);
            app(OrderService::class)->refreshMenuAvailability();

            $order = app(OrderService::class)->create([
                ['id_menu' => $drink->id_menu, 'jumlah' => 1, 'ukuran' => 'reguler'],
                ['id_menu' => $drink->id_menu, 'jumlah' => 1, 'ukuran' => 'large'],
            ], 'tunai');

            $this->assertEquals(20000, $order->subtotal);
            $this->assertEquals(5000, $order->diskon);
            $this->assertEquals(1000, $order->service);
            $this->assertEquals(2100, $order->pajak);
            $this->assertEquals(23100, $order->total_harga);
            $this->assertSame(['reguler', 'large'], $order->detailPesanans->pluck('ukuran')->all());
            $this->assertEquals(10000, $order->detailPesanans[0]->harga_satuan);
            $this->assertEquals(15000, $order->detailPesanans[1]->harga_satuan);
            $this->assertEquals(25, $grams->fresh()->stok_direservasi);
            $this->assertEquals(75, $milliliters->fresh()->stok_direservasi);
            $this->assertEquals(2, $pieces->fresh()->stok_direservasi);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_happy_hour_ends_at_1600_and_large_is_restricted_to_drinks(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-02 16:00:00', 'Asia/Jakarta'));

        try {
            $ingredient = $this->ingredient('Biji Kopi', 'g', 100);
            $drink = $this->menu('Minuman', 'Kopi', 10000);
            Resep::create(['id_menu' => $drink->id_menu, 'id_bahan' => $ingredient->id_bahan, 'takaran' => 10]);
            app(OrderService::class)->refreshMenuAvailability();
            $order = app(OrderService::class)->create([
                ['id_menu' => $drink->id_menu, 'jumlah' => 1, 'ukuran' => 'reguler'],
            ], 'tunai');
            $this->assertEquals(0, $order->diskon);

            $food = $this->menu('Makanan', 'Roti', 8000);
            Resep::create(['id_menu' => $food->id_menu, 'id_bahan' => $ingredient->id_bahan, 'takaran' => 1]);
            app(OrderService::class)->refreshMenuAvailability();

            try {
                app(OrderService::class)->create([
                    ['id_menu' => $food->id_menu, 'jumlah' => 1, 'ukuran' => 'large'],
                ], 'tunai');
                $this->fail('Large size should only be available for drinks.');
            } catch (ValidationException $exception) {
                $this->assertArrayHasKey('order', $exception->errors());
            }
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_manager_stock_adjustments_require_a_reason_respect_reservations_and_keep_history(): void
    {
        $manager = $this->staff('manajer');
        $cashier = $this->staff('kasir');
        $ingredient = $this->ingredient('Biji Opname', 'g', 10);
        $ingredient->update(['stok_direservasi' => 4]);

        Auth::login($cashier);
        $this->post('/manajer/penyesuaian-stok', [
            'id_bahan' => $ingredient->id_bahan,
            'jenis' => 'pengurangan',
            'jumlah' => 1,
            'alasan' => 'Rusak',
        ])->assertForbidden();

        Auth::logout();
        Auth::login($manager);
        $this->from('/manajer/bahan')->post('/manajer/penyesuaian-stok', [
            'id_bahan' => $ingredient->id_bahan,
            'jenis' => 'pengurangan',
            'jumlah' => 1,
            'alasan' => '',
        ])->assertRedirect('/manajer/bahan')->assertSessionHasErrors('alasan');

        $this->from('/manajer/bahan')->post('/manajer/penyesuaian-stok', [
            'id_bahan' => $ingredient->id_bahan,
            'jenis' => 'pengurangan',
            'jumlah' => 7,
            'alasan' => 'Bahan rusak',
        ])->assertRedirect('/manajer/bahan')->assertSessionHasErrors('jumlah');
        $this->assertEquals(10, $ingredient->fresh()->stok);
        $this->assertSame(0, StokPenyesuaian::count());

        $this->post('/manajer/penyesuaian-stok', [
            'id_bahan' => $ingredient->id_bahan,
            'jenis' => 'pengurangan',
            'jumlah' => 5,
            'alasan' => 'Bahan rusak',
        ])->assertSessionHas('success');
        $this->assertEquals(5, $ingredient->fresh()->stok);
        $this->assertDatabaseHas('stok_penyesuaians', [
            'id_bahan' => $ingredient->id_bahan,
            'user_id' => $manager->id,
            'jenis' => 'pengurangan',
            'jumlah' => 5,
            'alasan' => 'Bahan rusak',
        ]);
        $this->get('/manajer/bahan')->assertSee('Riwayat penyesuaian')->assertSee('Bahan rusak');
    }

    public function test_manager_peak_hour_report_counts_orders_by_creation_hour(): void
    {
        $manager = $this->staff('manajer');
        foreach ([
            ['baru', '2026-12-02 09:10:00'],
            ['selesai', '2026-12-02 09:45:00'],
            ['dibatalkan', '2026-12-02 10:15:00'],
        ] as [$status, $createdAt]) {
            $order = Pesanan::create([
                'nama_pelanggan' => 'Pesanan Uji',
                'total_harga' => 10000,
                'status' => $status,
                'metode_pembayaran' => 'tunai',
                'subtotal' => 10000,
                'service' => 500,
                'pajak' => 1050,
                'sumber' => 'kasir',
            ]);
            $order->created_at = Carbon::parse($createdAt, 'Asia/Jakarta');
            $order->save();
        }

        Auth::login($manager);
        $response = $this->get('/manajer/laporan?from=2026-12-02&to=2026-12-02')->assertOk();
        $hours = $response->viewData('hourlyOrders');
        $this->assertSame(2, $hours->firstWhere('jam', '09:00–10:00')['jumlah']);
        $this->assertSame(1, $hours->firstWhere('jam', '10:00–11:00')['jumlah']);
        $this->assertSame(24, $hours->count());

        Auth::logout();
        Auth::login($this->staff('kasir'));
        $this->get('/manajer/laporan')->assertForbidden();
    }

    public function test_staff_can_reset_password_from_mailpit_notification(): void
    {
        Notification::fake();
        $manager = $this->staff('manajer');
        Auth::login($manager);

        $this->post('/account/email', ['email' => 'manager@kedai.test'])
            ->assertRedirect()
            ->assertSessionHas('success');
        $this->assertSame('manager@kedai.test', $manager->fresh()->email);

        Auth::logout();
        $this->get('/forgot-password')->assertOk();
        $this->post('/forgot-password', ['email' => $manager->email])
            ->assertRedirect()
            ->assertSessionHas('status');
        Notification::assertSentTo($manager, ResetPassword::class);
        $notification = Notification::sent($manager, ResetPassword::class)->first();

        $this->get(route('password.reset', [
            'token' => $notification->token,
            'email' => $manager->email,
        ]))->assertOk()->assertSee('Reset password');

        $this->post('/reset-password', [
            'token' => $notification->token,
            'email' => $manager->email,
            'password' => 'password-baru-aman',
            'password_confirmation' => 'password-baru-aman',
        ])->assertRedirect('/login')->assertSessionHas('status');

        $this->post('/login', [
            'username' => $manager->username,
            'password' => 'password-baru-aman',
        ])->assertRedirect('/manajer/menu');
    }

    private function ingredient(string $name, string $unit, float $stock): Bahan
    {
        return Bahan::create([
            'nama' => $name,
            'nama_normalized' => mb_strtolower($name),
            'satuan_dasar' => $unit,
            'harga_satuan' => 100,
            'harga_tersedia' => true,
            'batas_minimum' => 0,
            'stok' => $stock,
            'stok_direservasi' => 0,
            'status_aktif' => true,
        ]);
    }

    private function menu(string $category, string $name, int $price): Menu
    {
        DB::table('menu_categories')->insertOrIgnore([
            'nama_kategori' => $category,
            'nama_normalized' => mb_strtolower($category),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return Menu::create([
            'nama' => $name,
            'kategori' => $category,
            'harga_jual' => $price,
            'status_aktif' => true,
            'status_ketersediaan' => 'tersedia',
        ]);
    }

    private function staff(string $role): User
    {
        return User::create([
            'name' => ucfirst($role).' Uji',
            'username' => $role.'-opsional',
            'password' => 'password-aman',
            'role' => $role,
        ]);
    }
}
