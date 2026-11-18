<?php

namespace Tests\Feature;

use App\Models\Bahan;
use App\Models\StokMasuk;
use Database\Seeders\DemoStockSeeder;
use Database\Seeders\MasterKategoriMenuSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\TestCase;

class CsvSeederWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_master_category_seeder_upserts_without_removing_existing_categories(): void
    {
        DB::table('menu_categories')->insert([
            'nama_kategori' => 'Kategori Lama',
            'nama_normalized' => 'kategori lama',
        ]);
        $path = $this->temporaryCsv("kode_kategori,nama_kategori\nDRINK,Minuman\nFOOD,Makanan\n");

        try {
            $seeder = new MasterKategoriMenuSeeder;
            $seeder->run($path);
            $seeder->run($path);
        } finally {
            unlink($path);
        }

        $this->assertDatabaseCount('menu_categories', 3);
        $this->assertDatabaseHas('menu_categories', ['nama_normalized' => 'minuman']);
        $this->assertDatabaseHas('menu_categories', ['nama_normalized' => 'kategori lama']);
    }

    public function test_demo_stock_seeder_is_repeatable_and_sets_milk_to_300_ml(): void
    {
        $milk = $this->ingredient('Susu UHT', 'susu uht', 'ml', 20000);
        StokMasuk::create([
            'id_bahan' => $milk->id_bahan,
            'tanggal' => today(),
            'jumlah_masuk' => 20000,
        ]);
        $other = $this->ingredient('Gula pasir', 'gula pasir', 'g', 5000);
        $path = $this->temporaryCsv("nama_bahan,jumlah,satuan\nSusu UHT,0.3,liter\nGula pasir,5,kg\n");

        try {
            $seeder = new DemoStockSeeder;
            $seeder->run($path);
            $seeder->run($path);
        } finally {
            unlink($path);
        }

        $this->assertEquals(300, (float) $milk->fresh()->stok);
        $this->assertEquals(5000, (float) $other->fresh()->stok);
        $this->assertDatabaseCount('stok_masuks', 2);
        $this->assertDatabaseCount('bahans', 2);
    }

    public function test_demo_stock_seeder_refuses_to_change_stock_with_order_history(): void
    {
        $milk = $this->ingredient('Susu UHT', 'susu uht', 'ml', 20000);
        DB::table('pesanans')->insert([
            'nama_pelanggan' => 'Pelanggan Uji',
            'total_harga' => 10000,
            'status' => 'baru',
            'subtotal' => 10000,
            'service' => 500,
            'pajak' => 1050,
            'sumber' => 'kasir',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('pesanan_bahans')->insert([
            'pesanan_id' => 1,
            'id_bahan' => $milk->id_bahan,
            'jumlah' => 10,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $path = $this->temporaryCsv("nama_bahan,jumlah,satuan\nSusu UHT,0.3,liter\n");

        try {
            try {
                (new DemoStockSeeder)->run($path);
                $this->fail('Seeder must refuse to overwrite stock used by an order.');
            } catch (RuntimeException $exception) {
                $this->assertStringContainsString('sudah dipakai pada pesanan', $exception->getMessage());
            }
        } finally {
            unlink($path);
        }

        $this->assertEquals(20000, (float) $milk->fresh()->stok);
    }

    private function ingredient(string $name, string $normalized, string $unit, float $stock): Bahan
    {
        return Bahan::create([
            'nama' => $name,
            'nama_normalized' => $normalized,
            'satuan_dasar' => $unit,
            'harga_satuan' => 100,
            'harga_tersedia' => true,
            'batas_minimum' => 0,
            'stok' => $stock,
            'stok_direservasi' => 0,
        ]);
    }

    private function temporaryCsv(string $contents): string
    {
        $path = tempnam(sys_get_temp_dir(), 'kedai-csv-');
        file_put_contents($path, $contents);

        return $path;
    }
}
