<?php

namespace Database\Seeders;

use App\Models\Bahan;
use App\Models\Menu;
use App\Models\Resep;
use App\Models\StokMasuk;
use App\Services\OrderService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $ingredients = [
            'Kopi Senja Demo' => ['g', 0.15, 1000],
            'Susu Senja Demo' => ['ml', 0.02, 2000],
            'Teh Senja Demo' => ['g', 0.08, 500],
            'Roti Senja Demo' => ['pcs', 1800, 40],
        ];

        foreach ($ingredients as $name => [$unit, $price, $initialStock]) {
            $normalized = mb_strtolower($name);
            $bahan = Bahan::firstOrCreate(
                ['nama_normalized' => $normalized],
                [
                    'nama' => $name,
                    'satuan_dasar' => $unit,
                    'harga_satuan' => $price,
                    'harga_tersedia' => true,
                    'harga_diperbarui_pada' => now(),
                    'batas_minimum' => 100,
                    'stok' => 0,
                    'stok_direservasi' => 0,
                ],
            );

            if ($bahan->wasRecentlyCreated) {
                $bahan->update(['stok' => $initialStock]);
                StokMasuk::create([
                    'id_bahan' => $bahan->id_bahan,
                    'tanggal' => today(),
                    'jumlah_masuk' => $initialStock,
                ]);
            }
        }

        $menus = [
            'Kopi Susu Senja Demo' => [
                'kategori' => 'Kopi',
                'harga_jual' => 24000,
                'recipes' => ['Kopi Senja Demo' => 18, 'Susu Senja Demo' => 150],
            ],
            'Teh Susu Senja Demo' => [
                'kategori' => 'Non Kopi',
                'harga_jual' => 18000,
                'recipes' => ['Teh Senja Demo' => 3, 'Susu Senja Demo' => 200],
            ],
            'Roti Bakar Senja Demo' => [
                'kategori' => 'Makanan',
                'harga_jual' => 20000,
                'recipes' => ['Roti Senja Demo' => 2],
            ],
        ];

        foreach (array_unique(array_column($menus, 'kategori')) as $category) {
            DB::table('menu_categories')->insertOrIgnore([
                'nama_kategori' => $category,
                'nama_normalized' => mb_strtolower($category),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        foreach ($menus as $name => $attributes) {
            $menu = Menu::firstOrCreate(
                ['nama' => $name],
                [
                    'kategori' => $attributes['kategori'],
                    'harga_jual' => $attributes['harga_jual'],
                    'status_aktif' => true,
                    'status_ketersediaan' => 'tersedia',
                ],
            );

            foreach ($attributes['recipes'] as $ingredientName => $amount) {
                $bahan = Bahan::where('nama_normalized', mb_strtolower($ingredientName))->firstOrFail();
                Resep::firstOrCreate(
                    ['id_menu' => $menu->id_menu, 'id_bahan' => $bahan->id_bahan],
                    ['takaran' => $amount],
                );
            }
        }

        app(OrderService::class)->refreshMenuAvailability();
    }
}
