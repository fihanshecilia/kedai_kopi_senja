<?php

namespace Tests\Feature;

use App\Models\Bahan;
use App\Models\Menu;
use App\Models\Resep;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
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
            'kode' => 'BHN001',
            'nama_normalized' => 'biji kopi',
            'satuan_dasar' => 'g',
            'stok' => 1000,
            'harga_satuan' => 100,
        ]);
        $this->assertDatabaseHas('menus', [
            'kode' => 'MNU001',
            'nama' => 'Latte',
            'kategori' => 'Minuman',
            'harga_jual' => 28000,
        ]);
        $this->assertDatabaseHas('reseps', [
            'kode' => 'RSP001',
            'takaran' => 18,
        ]);
        $this->assertNotNull(DB::table('staging_reseps')->where('id', 1)->value('processed_at'));

        $this->artisan('csv:process-staging')->assertExitCode(0);
        $this->assertDatabaseCount('bahans', 1);
        $this->assertDatabaseCount('menus', 1);
        $this->assertDatabaseCount('reseps', 1);

        $this->get('/manajer/import-csv')->assertRedirect('/login');
        $this->post('/manajer/import-csv/bahan')->assertRedirect('/login');
    }

    public function test_csv_upload_accepts_reordered_and_common_header_names(): void
    {
        Auth::login($this->manager());
        $template = $this->get('/manajer/import-csv/template/resep')
            ->assertOk()
            ->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $template);
        $this->assertStringContainsString(
            'nama_menu,nama_bahan,takaran,satuan',
            $template
        );

        DB::table('menu_categories')->insert([
            'nama_kategori' => 'Minuman',
            'nama_normalized' => 'minuman',
        ]);

        $this->post('/manajer/import-csv/bahan', [
            'file' => UploadedFile::fake()->createWithContent(
                'bahan.csv',
                "\xEF\xBB\xBFHarga Satuan;Satuan;Nama Bahan;Stok Awal\n125;g;Biji Kopi;1000\n"
            ),
        ])->assertRedirect('/manajer/import-csv')
            ->assertSessionHas('success');

        $this->assertDatabaseHas('bahans', [
            'kode' => 'BHN001',
            'nama_normalized' => 'biji kopi',
            'stok' => 1000,
            'harga_satuan' => 125,
        ]);

        $this->post('/manajer/import-csv/menu', [
            'file' => UploadedFile::fake()->createWithContent(
                'menu.csv',
                "\xFF\xFE".mb_convert_encoding(
                    "Harga Jual;Kategori;Nama Menu\n28000;Minuman;Latte\n",
                    'UTF-16LE',
                    'UTF-8'
                )
            ),
        ])->assertRedirect('/manajer/import-csv')
            ->assertSessionHas('success');

        $this->post('/manajer/import-csv/resep', [
            'file' => UploadedFile::fake()->createWithContent(
                'resep.csv',
                "Satuan;Nama Bahan;Takaran;Nama Menu\n g;Biji Kopi;18;Latte\n"
            ),
        ])->assertRedirect('/manajer/import-csv')
            ->assertSessionHas('success');

        $menu = Menu::where('nama', 'Latte')->firstOrFail();
        $bahan = Bahan::where('nama', 'Biji Kopi')->firstOrFail();
        $recipe = Resep::where('id_menu', $menu->id_menu)
            ->where('id_bahan', $bahan->id_bahan)
            ->firstOrFail();
        $this->assertSame('MNU001', $menu->kode);
        $this->assertSame('RSP001', $recipe->kode);
        $this->assertDatabaseHas('reseps', [
            'id_menu' => $menu->id_menu,
            'id_bahan' => $bahan->id_bahan,
            'takaran' => 18,
        ]);
    }

    public function test_invalid_recipe_rows_keep_the_menu_recipe_set_atomic(): void
    {
        DB::table('menu_categories')->insert([
            'nama_kategori' => 'Minuman',
            'nama_normalized' => 'minuman',
        ]);
        DB::table('staging_bahans')->insert([
            'nama_bahan' => 'Biji Kopi',
            'stok_awal' => '1',
            'satuan' => 'kg',
            'harga_per_satuan' => '100000',
        ]);
        DB::table('staging_menus')->insert([
            'nama_menu' => 'Latte',
            'kategori' => 'Minuman',
            'harga_jual' => '28000',
        ]);
        DB::table('staging_reseps')->insert([
            [
                'nama_menu' => 'Latte',
                'nama_bahan' => 'Biji Kopi',
                'takaran' => '18',
                'satuan' => 'g',
            ],
            [
                'nama_menu' => 'Latte',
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

    public function test_legacy_recipe_codes_still_resolve_to_generated_catalog_codes(): void
    {
        Auth::login($this->manager());
        DB::table('menu_categories')->insert([
            'nama_kategori' => 'Minuman',
            'nama_normalized' => 'minuman',
        ]);
        $bahan = Bahan::create([
            'nama' => 'Biji Kopi',
            'nama_normalized' => 'biji kopi',
            'satuan_dasar' => 'g',
            'harga_satuan' => 100,
            'batas_minimum' => 0,
            'stok' => 100,
            'stok_direservasi' => 0,
        ]);
        $menu = Menu::create([
            'nama' => 'Latte',
            'kategori' => 'Minuman',
            'harga_jual' => 28000,
            'status_aktif' => true,
            'status_ketersediaan' => 'habis',
        ]);

        $this->post('/manajer/import-csv/resep', [
            'file' => UploadedFile::fake()->createWithContent(
                'resep-lama.csv',
                "kode_menu,kode_bahan,nama_bahan,takaran,satuan\nMNU-001,BHN-001,Biji Kopi,18,g\n"
            ),
        ])->assertRedirect('/manajer/import-csv')
            ->assertSessionHas('success');

        $this->assertDatabaseHas('reseps', [
            'kode' => 'RSP001',
            'id_menu' => $menu->id_menu,
            'id_bahan' => $bahan->id_bahan,
        ]);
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
            'nama_bahan' => 'Biji Kopi',
            'stok_awal' => '1',
            'satuan' => 'kg',
            'harga_per_satuan' => '100000',
        ]);
        DB::table('staging_menus')->insert([
            'nama_menu' => 'Latte',
            'kategori' => 'Minuman',
            'harga_jual' => '28000',
        ]);
        DB::table('staging_reseps')->insert([
            'nama_menu' => 'Latte',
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
