<?php

namespace Tests\Feature;

use App\Models\ApiToken;
use App\Models\Bahan;
use App\Models\Menu;
use App\Models\Pesanan;
use App\Models\Resep;
use App\Models\User;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CustomerApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_validates_phone_and_password_and_issues_a_token(): void
    {
        $this->postJson('/api/customer/register', [
            'nomor_hp' => '08123ab',
            'password' => 'short',
        ])->assertUnprocessable();

        $response = $this->postJson('/api/customer/register', [
            'nomor_hp' => '081234567890',
            'password' => 'password-aman',
        ])->assertCreated()
            ->assertJsonPath('customer.nomor_hp', '081234567890');

        $this->assertDatabaseHas('users', [
            'nomor_hp' => '081234567890',
            'role' => 'pelanggan',
        ]);
        $this->assertDatabaseHas('api_tokens', [
            'user_id' => User::where('nomor_hp', '081234567890')->value('id'),
        ]);

        $this->postJson('/api/customer/register', [
            'nomor_hp' => '081234567890',
            'password' => 'password-aman',
        ])->assertUnprocessable();
    }

    public function test_customer_can_only_access_own_order_receipts(): void
    {
        $owner = $this->customer('081234567890');
        $other = $this->customer('081234567891');
        $this->addCategory();
        $menu = Menu::create([
            'nama' => 'Kopi API',
            'kategori' => 'Kopi',
            'harga_jual' => 10000,
            'status_aktif' => true,
            'status_ketersediaan' => 'tersedia',
        ]);
        $this->ingredientAndRecipe($menu);
        $order = app(OrderService::class)->create($owner, [
            ['id_menu' => $menu->id_menu, 'jumlah' => 1],
        ], 'qris', 3);

        $ownerToken = $this->tokenFor($owner);
        $otherToken = $this->tokenFor($other);
        $this->withToken($ownerToken)->getJson("/api/customer/orders/{$order->id}/receipt")
            ->assertOk()
            ->assertJsonPath('data.id', $order->id);
        $this->withToken($ownerToken)->getJson("/api/customer/orders/{$order->id}")
            ->assertOk()
            ->assertJsonPath('data.status', 'baru');
        $this->withToken($ownerToken)->getJson('/api/customer/orders')
            ->assertOk()
            ->assertJsonCount(1, 'data');
        $this->withToken($otherToken)->getJson("/api/customer/orders/{$order->id}/receipt")
            ->assertNotFound();
        $this->withToken($otherToken)->getJson("/api/customer/orders/{$order->id}")
            ->assertNotFound();
        $this->withToken($otherToken)->getJson('/api/customer/orders')
            ->assertOk()
            ->assertJsonCount(0, 'data');

        Pesanan::whereKey($order->id)->update(['status' => 'diproses']);
        $this->withToken($ownerToken)->getJson("/api/customer/orders/{$order->id}")
            ->assertOk()
            ->assertJsonPath('data.status', 'diproses');
    }

    public function test_customer_api_supports_login_menu_order_receipt_and_logout(): void
    {
        $customer = $this->customer('081234567890');
        $this->addCategory();
        $menu = Menu::create([
            'nama' => 'Kopi API',
            'kategori' => 'Kopi',
            'harga_jual' => 12000,
            'status_aktif' => true,
            'status_ketersediaan' => 'tersedia',
        ]);
        $this->ingredientAndRecipe($menu);
        app(OrderService::class)->refreshMenuAvailability();

        $token = $this->postJson('/api/customer/login', [
            'nomor_hp' => $customer->nomor_hp,
            'password' => 'password-aman',
        ])->assertOk()->json('access_token');

        $this->withToken($token)->getJson('/api/customer/menus')
            ->assertOk()
            ->assertJsonPath('data.0.nama', 'Kopi API');
        $orderId = $this->withToken($token)->postJson('/api/customer/orders', [
            'items' => [['id_menu' => $menu->id_menu, 'jumlah' => 2]],
            'nomor_meja' => 4,
            'metode_pembayaran' => 'qris',
        ])->assertCreated()
            ->assertJsonPath('data.nomor_meja', 4)
            ->assertJsonPath('data.status', 'baru')
            ->json('data.id');

        $this->withToken($token)->getJson('/api/customer/orders')
            ->assertOk()
            ->assertJsonPath('data.0.id', $orderId);
        $this->withToken($token)->getJson("/api/customer/orders/{$orderId}/receipt")
            ->assertOk()
            ->assertJsonPath('data.items.0.nama_menu', 'Kopi API');
        $this->withToken($token)->postJson('/api/customer/logout')->assertOk();
        $this->withToken($token)->getJson('/api/customer/menus')->assertUnauthorized();

        $this->assertDatabaseHas('pesanans', [
            'id' => $orderId,
            'user_id' => $customer->id,
            'status' => 'baru',
        ]);
    }

    public function test_temporary_password_requires_change_before_accessing_customer_features(): void
    {
        $cashier = User::create([
            'name' => 'Kasir',
            'username' => 'kasir-uji',
            'password' => 'password-lama',
            'role' => 'kasir',
        ]);
        $customer = $this->customer('081234567890');
        Auth::login($cashier);

        $this->post('/kasir/reset-password-pelanggan', ['nomor_hp' => $customer->nomor_hp])
            ->assertRedirect();
        $temporaryPassword = session('temporary_password');
        $this->assertNotEmpty($temporaryPassword);
        $this->assertTrue($customer->fresh()->must_change_password);

        $token = $this->postJson('/api/customer/login', [
            'nomor_hp' => $customer->nomor_hp,
            'password' => $temporaryPassword,
        ])->assertOk()->assertJsonPath('password_change_required', true)->json('access_token');

        $this->withToken($token)->getJson('/api/customer/menus')
            ->assertForbidden()
            ->assertJsonPath('password_change_required', true);
        $this->withToken($token)->postJson('/api/customer/password', [
            'password_lama' => $temporaryPassword,
            'password_baru' => 'password-baru-aman',
            'password_baru_confirmation' => 'password-baru-aman',
        ])->assertOk();
        $this->withToken($token)->getJson('/api/customer/menus')->assertOk();
    }

    private function customer(string $phone): User
    {
        return User::create([
            'name' => 'Pelanggan '.$phone,
            'nomor_hp' => $phone,
            'password' => 'password-aman',
            'role' => 'pelanggan',
        ]);
    }

    private function addCategory(): void
    {
        DB::table('menu_categories')->insertOrIgnore([
            'nama_kategori' => 'Kopi',
            'nama_normalized' => 'kopi',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function tokenFor(User $user): string
    {
        $token = bin2hex(random_bytes(32));
        ApiToken::create([
            'user_id' => $user->id,
            'token_hash' => hash('sha256', $token),
            'expires_at' => now()->addDay(),
        ]);

        return $token;
    }

    private function ingredientAndRecipe(Menu $menu): void
    {
        $bahan = Bahan::create([
            'nama' => 'Biji Kopi',
            'nama_normalized' => 'biji kopi',
            'satuan_dasar' => 'g',
            'harga_satuan' => 100,
            'harga_tersedia' => true,
            'batas_minimum' => 0,
            'stok' => 100,
            'stok_direservasi' => 0,
        ]);

        Resep::create([
            'id_menu' => $menu->id_menu,
            'id_bahan' => $bahan->id_bahan,
            'takaran' => 10,
        ]);
    }
}
