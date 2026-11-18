<?php

namespace App\Services;

use App\Models\Bahan;
use App\Models\Menu;
use App\Models\Resep;
use App\Models\StokMasuk;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

class CsvImportService
{
    public function processStaging(bool $dryRun = false): array
    {
        foreach (['staging_bahans', 'staging_menus', 'staging_reseps', 'menu_categories'] as $table) {
            if (! Schema::hasTable($table)) {
                throw new RuntimeException("Tabel {$table} belum tersedia. Jalankan migrasi staging yang baru.");
            }
        }

        return DB::transaction(function () use ($dryRun) {
            $result = [
                'bahan_baru' => 0,
                'bahan_diperbarui' => 0,
                'menu_baru' => 0,
                'menu_diperbarui' => 0,
                'resep_disimpan' => 0,
                'baris_dilewati' => 0,
                'peringatan' => [],
            ];
            $categories = DB::table('menu_categories')->pluck('nama_kategori')
                ->mapWithKeys(fn (string $name) => [$this->normalizeName($name) => $name])
                ->all();
            $ingredients = Bahan::query()->lockForUpdate()->get()
                ->keyBy(fn (Bahan $ingredient) => $this->normalizeName($ingredient->nama));
            $seenIngredientCodes = [];
            $seenIngredientNames = [];

            foreach (DB::table('staging_bahans')->whereNull('processed_at')->orderBy('id')->get() as $row) {
                $code = trim((string) $row->kode);
                $name = $this->cleanName((string) $row->nama_bahan);
                $normalizedName = $this->normalizeName($name);
                $unit = $this->baseUnit((string) $row->satuan);
                $stock = $this->number((string) $row->stok_awal);
                $price = $this->number((string) $row->harga_per_satuan);
                $error = null;

                if ($code === '' || $name === '' || ! $unit || $stock === null || $price === null || $price <= 0) {
                    $error = 'kolom wajib, satuan, stok, atau harga tidak valid.';
                } elseif (isset($seenIngredientCodes[$code]) || isset($seenIngredientNames[$normalizedName])) {
                    $error = 'baris bahan duplikat.';
                } else {
                    $seenIngredientCodes[$code] = true;
                    $seenIngredientNames[$normalizedName] = true;
                }

                if ($error !== null) {
                    $this->recordError($result, 'staging_bahans', $row, $error, $dryRun);

                    continue;
                }

                [$baseUnit, $factor] = $unit;
                $ingredient = $ingredients->get($normalizedName);
                if ($ingredient && $ingredient->satuan_dasar !== $baseUnit) {
                    $this->recordError($result, 'staging_bahans', $row, 'satuan tidak cocok dengan bahan yang sudah ada.', $dryRun);

                    continue;
                }

                if ($ingredient) {
                    if (! $dryRun) {
                        $ingredient->update([
                            'harga_satuan' => round($price / $factor, 2),
                            'harga_tersedia' => true,
                            'harga_diperbarui_pada' => now(),
                        ]);
                    }
                    $result['bahan_diperbarui']++;
                } else {
                    $attributes = [
                        'nama' => $name,
                        'nama_normalized' => $normalizedName,
                        'satuan_dasar' => $baseUnit,
                        'harga_satuan' => round($price / $factor, 2),
                        'harga_tersedia' => true,
                        'harga_diperbarui_pada' => now(),
                        'batas_minimum' => 0,
                        'stok' => round($stock * $factor, 2),
                        'stok_direservasi' => 0,
                    ];
                    if ($dryRun) {
                        $ingredient = new Bahan($attributes);
                    } else {
                        $ingredient = Bahan::create($attributes);
                        if ($attributes['stok'] > 0) {
                            StokMasuk::create([
                                'id_bahan' => $ingredient->id_bahan,
                                'tanggal' => today(),
                                'jumlah_masuk' => $attributes['stok'],
                            ]);
                        }
                    }
                    $ingredients->put($normalizedName, $ingredient);
                    $result['bahan_baru']++;
                }

                $this->markProcessed('staging_bahans', $row->id, $dryRun);
            }

            $menusByName = Menu::query()->lockForUpdate()->get()
                ->keyBy(fn (Menu $menu) => $this->normalizeName($menu->nama));
            $menusByCode = [];
            foreach (DB::table('staging_menus')->orderBy('id')->get() as $row) {
                $code = trim((string) $row->kode);
                $menu = $menusByName->get($this->normalizeName((string) $row->nama_menu));
                if ($code !== '' && $menu) {
                    $menusByCode[$code] = $menu;
                }
            }

            $seenMenuCodes = [];
            $seenMenuNames = [];
            foreach (DB::table('staging_menus')->whereNull('processed_at')->orderBy('id')->get() as $row) {
                $code = trim((string) $row->kode);
                $name = $this->cleanName((string) $row->nama_menu);
                $normalizedName = $this->normalizeName($name);
                $categoryName = $this->cleanName((string) $row->kategori);
                $category = $categories[$this->normalizeName($categoryName)] ?? null;
                $price = $this->number((string) $row->harga_jual);
                $error = null;

                if ($code === '' || $name === '' || $categoryName === '' || $price === null || $price <= 0) {
                    $error = 'kolom wajib atau harga jual tidak valid.';
                } elseif (isset($seenMenuCodes[$code]) || isset($seenMenuNames[$normalizedName])) {
                    $error = 'baris menu duplikat.';
                } elseif ($category === null) {
                    $error = "kategori {$categoryName} tidak ditemukan pada master kategori.";
                } else {
                    $seenMenuCodes[$code] = true;
                    $seenMenuNames[$normalizedName] = true;
                }

                if ($error !== null) {
                    $this->recordError($result, 'staging_menus', $row, $error, $dryRun);
                    unset($menusByCode[$code]);

                    continue;
                }

                $menu = $menusByName->get($normalizedName);
                if ($menu) {
                    if (! $dryRun) {
                        $menu->update(['kategori' => $category, 'harga_jual' => $price]);
                    }
                    $result['menu_diperbarui']++;
                } else {
                    $attributes = [
                        'nama' => $name,
                        'kategori' => $category,
                        'harga_jual' => $price,
                        'status_aktif' => true,
                        'status_ketersediaan' => 'habis',
                    ];
                    $menu = $dryRun ? new Menu($attributes) : Menu::create($attributes);
                    $menusByName->put($normalizedName, $menu);
                    $result['menu_baru']++;
                }
                $menusByCode[$code] = $menu;
                $this->markProcessed('staging_menus', $row->id, $dryRun);
            }

            $recipesByMenu = [];
            $invalidMenus = [];
            $seenRecipes = [];
            foreach (DB::table('staging_reseps')->whereNull('processed_at')->orderBy('id')->get() as $row) {
                $menuCode = trim((string) $row->kode_menu);
                $ingredientName = $this->normalizeName((string) $row->nama_bahan);
                $amount = $this->number((string) $row->takaran);
                $unit = $this->baseUnit((string) $row->satuan);
                $error = null;

                if ($menuCode === '' || $ingredientName === '' || $amount === null || $amount <= 0 || ! $unit) {
                    $error = 'kolom wajib, takaran, atau satuan tidak valid.';
                } elseif (! isset($menusByCode[$menuCode])) {
                    $error = "kode menu {$menuCode} tidak ditemukan atau belum lolos validasi.";
                } else {
                    $ingredient = $ingredients->get($ingredientName);
                    if (! $ingredient) {
                        $error = "bahan {$row->nama_bahan} tidak ditemukan.";
                    } else {
                        [$recipeUnit, $factor] = $unit;
                        if ($recipeUnit !== $ingredient->satuan_dasar) {
                            $error = "satuan {$row->satuan} tidak cocok dengan bahan {$ingredient->nama}.";
                        } else {
                            $key = $menuCode.':'.$ingredientName;
                            if (isset($seenRecipes[$key])) {
                                $this->recordError($result, 'staging_reseps', $row, 'baris resep duplikat.', $dryRun);

                                continue;
                            }
                            $seenRecipes[$key] = true;
                            $recipesByMenu[$menuCode][] = [
                                'row' => $row,
                                'menu' => $menusByCode[$menuCode],
                                'ingredient' => $ingredient,
                                'takaran' => round($amount * $factor, 2),
                            ];
                        }
                    }
                }

                if ($error !== null) {
                    if ($menuCode !== '' && isset($menusByCode[$menuCode])) {
                        $invalidMenus[$menuCode] = true;
                    }
                    $this->recordError($result, 'staging_reseps', $row, $error, $dryRun);
                }
            }

            foreach ($recipesByMenu as $menuCode => $recipes) {
                if (isset($invalidMenus[$menuCode])) {
                    foreach ($recipes as $recipe) {
                        $this->recordError(
                            $result,
                            'staging_reseps',
                            $recipe['row'],
                            'resep menu dilewati karena ada baris resep lain yang tidak valid.',
                            $dryRun,
                        );
                    }

                    continue;
                }

                foreach ($recipes as $recipe) {
                    if (! $dryRun) {
                        Resep::updateOrCreate(
                            [
                                'id_menu' => $recipe['menu']->id_menu,
                                'id_bahan' => $recipe['ingredient']->id_bahan,
                            ],
                            ['takaran' => $recipe['takaran']],
                        );
                    }
                    $result['resep_disimpan']++;
                    $this->markProcessed('staging_reseps', $recipe['row']->id, $dryRun);
                }
            }

            if (! $dryRun && $result['resep_disimpan'] > 0) {
                app(OrderService::class)->refreshMenuAvailability();
            }

            return $result;
        });
    }

    private function recordError(array &$result, string $table, object $row, string $message, bool $dryRun): void
    {
        $result['baris_dilewati']++;
        $result['peringatan'][] = "{$table} #{$row->id}: {$message}";
        if (! $dryRun) {
            DB::table($table)->where('id', $row->id)->update(['error_message' => $message]);
        }
    }

    private function markProcessed(string $table, int $id, bool $dryRun): void
    {
        if (! $dryRun) {
            DB::table($table)->where('id', $id)->update([
                'processed_at' => now(),
                'error_message' => null,
            ]);
        }
    }

    private function cleanName(string $name): string
    {
        return preg_replace('/\s+/', ' ', trim($name));
    }

    private function normalizeName(string $name): string
    {
        return mb_strtolower($this->cleanName($name));
    }

    private function baseUnit(string $unit): ?array
    {
        return match (strtolower(trim($unit))) {
            'kg' => ['g', 1000],
            'g' => ['g', 1],
            'liter', 'litre', 'l' => ['ml', 1000],
            'ml' => ['ml', 1],
            'pc', 'pcs', 'buah' => ['pcs', 1],
            default => null,
        };
    }

    private function number(string $value): ?float
    {
        if (! is_numeric($value)) {
            return null;
        }
        $number = (float) $value;

        return is_finite($number) && $number >= 0 ? $number : null;
    }
}
