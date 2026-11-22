<?php

namespace Tests\Feature;

use App\Models\Menu;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CsvStagingWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_staging_command_validates_dry_run_and_processes_rows_once(): void
    {
        DB::table('menu_categories')->insert([
            'nama_kategori' => 'Minuman',
            'nama_normalized' => 'minuman',
        ]);
        $this->stageRows();

        $this->artisan('csv:process-staging --dry-run')->assertExitCode(0);
        $this->assertDatabaseCount('bahans', 0);
        $this->assertDatabaseCount('menus', 0);
        $this->assertDatabaseCount('reseps', 0);
        $this->assertDatabaseHas('staging_bahans', ['id' => 1, 'processed_at' => null]);

        $this->artisan('csv:process-staging')->assertExitCode(0);
        $this->assertDatabaseHas('bahans', [
            'nama_normalized' => 'biji kopi',
            'satuan_dasar' => 'g',
            'stok' => 1000,
            'harga_satuan' => 100,
        ]);
        $this->assertDatabaseHas('menus', [
            'nama' => 'Latte',
            'kategori' => 'Minuman',
            'harga_jual' => 28000,
        ]);
        $this->assertDatabaseHas('reseps', ['takaran' => 18]);
        $this->assertNotNull(DB::table('staging_reseps')->where('id', 1)->value('processed_at'));

        $this->artisan('csv:process-staging')->assertExitCode(0);
        $this->assertDatabaseCount('bahans', 1);
        $this->assertDatabaseCount('menus', 1);
        $this->assertDatabaseCount('reseps', 1);

        $this->get('/manajer/import-csv')->assertRedirect('/login');
        $this->post('/manajer/import-csv/bahan')->assertRedirect('/login');
    }

    public function test_invalid_recipe_rows_keep_the_menu_recipe_set_atomic(): void
    {
        DB::table('menu_categories')->insert([
            'nama_kategori' => 'Minuman',
            'nama_normalized' => 'minuman',
        ]);
        DB::table('staging_bahans')->insert([
            'kode' => 'BHN-001',
            'nama_bahan' => 'Biji Kopi',
            'stok_awal' => '1',
            'satuan' => 'kg',
            'harga_per_satuan' => '100000',
        ]);
        DB::table('staging_menus')->insert([
            'kode' => 'MNU-001',
            'nama_menu' => 'Latte',
            'kategori' => 'Minuman',
            'harga_jual' => '28000',
        ]);
        DB::table('staging_reseps')->insert([
            [
                'kode_menu' => 'MNU-001',
                'nama_bahan' => 'Biji Kopi',
                'takaran' => '18',
                'satuan' => 'g',
            ],
            [
                'kode_menu' => 'MNU-001',
                'nama_bahan' => 'Bahan tidak ada',
                'takaran' => '5',
                'satuan' => 'g',
            ],
        ]);

        $this->artisan('csv:process-staging')->assertExitCode(0);

        $this->assertDatabaseCount('menus', 1);
        $this->assertDatabaseCount('reseps', 0);
        $this->assertDatabaseHas('staging_reseps', [
            'id' => 1,
            'processed_at' => null,
            'error_message' => 'resep menu dilewati karena ada baris resep lain yang tidak valid.',
        ]);
        $this->assertDatabaseHas('staging_reseps', [
            'id' => 2,
            'processed_at' => null,
            'error_message' => 'bahan Bahan tidak ada tidak ditemukan.',
        ]);
        $this->assertSame('habis', Menu::firstOrFail()->status_ketersediaan);
    }

    public function test_manager_menu_crud_uses_master_categories_and_validates_other_values(): void
    {
        Auth::login($this->manager());
        DB::table('menu_categories')->insert([
            'nama_kategori' => 'Minuman',
            'nama_normalized' => 'minuman',
        ]);

        $this->get('/manajer/menu/create')->assertOk()->assertSee('Minuman');
        $this->post('/manajer/menu', [
            'nama' => 'Menu Kategori Invalid',
            'kategori' => 'Kategori tidak terdaftar',
            'harga_jual' => 10000,
            'status_aktif' => 1,
        ])->assertSessionHasErrors('kategori');
        $this->post('/manajer/menu', [
            'nama' => 'Menu Harga Invalid',
            'kategori' => 'Minuman',
            'harga_jual' => -5,
            'status_aktif' => 1,
        ])->assertSessionHasErrors('harga_jual');
        $this->assertDatabaseCount('menus', 0);
    }

    private function stageRows(): void
    {
        DB::table('staging_bahans')->insert([
            'kode' => 'BHN-001',
            'nama_bahan' => 'Biji Kopi',
            'stok_awal' => '1',
            'satuan' => 'kg',
            'harga_per_satuan' => '100000',
        ]);
        DB::table('staging_menus')->insert([
            'kode' => 'MNU-001',
            'nama_menu' => 'Latte',
            'kategori' => 'Minuman',
            'harga_jual' => '28000',
        ]);
        DB::table('staging_reseps')->insert([
            'kode_menu' => 'MNU-001',
            'nama_bahan' => 'Biji Kopi',
            'takaran' => '18',
            'satuan' => 'g',
        ]);
    }

    private function manager(): User
    {
        return User::create([
            'name' => 'Manajer Uji',
            'username' => 'manajer-stage',
            'password' => 'password-aman',
            'role' => 'manajer',
        ]);
    }
}
