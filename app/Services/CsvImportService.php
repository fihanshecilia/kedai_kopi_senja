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
    private const INGREDIENT_ALIASES = [
        'biji kopi arabica' => 'biji kopi arabika',
    ];

    public function processStaging(
        bool $dryRun = false,
        array $onlyIds = []
    ): array {
        foreach ([
            'staging_bahans',
            'staging_menus',
            'staging_reseps',
            'menu_categories',
        ] as $table) {
            if (! Schema::hasTable($table)) {
                throw new RuntimeException(
                    "Tabel {$table} belum tersedia. Jalankan migrasi terlebih dahulu."
                );
            }
        }

        if (! Schema::hasColumn('staging_reseps', 'kode_bahan')) {
            throw new RuntimeException(
                'Kolom kode_bahan belum tersedia pada staging_reseps.'
            );
        }

        return DB::transaction(function () use ($dryRun, $onlyIds) {
            $result = [
                'bahan_baru' => 0,
                'bahan_diperbarui' => 0,
                'menu_baru' => 0,
                'menu_diperbarui' => 0,
                'resep_disimpan' => 0,
                'baris_dilewati' => 0,
                'peringatan' => [],
            ];

            $seenCodes = [];
            $seenNames = [];

            foreach ($this->stagingRows('staging_bahans', $onlyIds) as $row) {
                $code = $this->normalizeCode($row->kode ?? '');
                $name = $this->cleanName($row->nama_bahan ?? '');
                $normalizedName = $this->normalizeName($name);
                $unit = $this->baseUnit($row->satuan ?? '');
                $stock = $this->number($row->stok_awal ?? '');
                $price = $this->number($row->harga_per_satuan ?? '');

                $error = null;

                if (
                    $code === '' ||
                    $name === '' ||
                    ! $unit ||
                    $stock === null ||
                    $price === null ||
                    $price <= 0
                ) {
                    $error = 'Kode, nama, satuan, stok, atau harga tidak valid.';
                } elseif (
                    isset($seenCodes[$code]) ||
                    isset($seenNames[$normalizedName])
                ) {
                    $error = 'Kode atau nama bahan duplikat dalam file.';
                }

                if ($error !== null) {
                    $this->recordError(
                        $result,
                        'staging_bahans',
                        $row,
                        $error,
                        $dryRun
                    );
                    continue;
                }

                $seenCodes[$code] = true;
                $seenNames[$normalizedName] = true;

                [$baseUnit, $factor] = $unit;

                $ingredient = Bahan::query()
                    ->where('kode', $code)
                    ->lockForUpdate()
                    ->first();

                if (! $ingredient) {
                    $ingredient = Bahan::query()
                        ->where('nama_normalized', $normalizedName)
                        ->lockForUpdate()
                        ->first();

                    if ($ingredient) {
                        $oldCode = $this->normalizeCode($ingredient->kode ?? '');

                        if (
                            $oldCode !== $code &&
                            ! $this->isGeneratedCode(
                                $oldCode,
                                'BHN',
                                $ingredient->id_bahan
                            )
                        ) {
                            $this->recordError(
                                $result,
                                'staging_bahans',
                                $row,
                                "Nama bahan sudah dimiliki kode {$oldCode}. Periksa kode CSV.",
                                $dryRun
                            );
                            continue;
                        }
                    }
                }

                if ($ingredient) {
                    if ($ingredient->satuan_dasar !== $baseUnit) {
                        $this->recordError(
                            $result,
                            'staging_bahans',
                            $row,
                            "Satuan bahan {$name} tidak cocok dengan satuan yang sudah tersimpan.",
                            $dryRun
                        );
                        continue;
                    }

                    $nameOwner = Bahan::query()
                        ->where('nama_normalized', $normalizedName)
                        ->where('id_bahan', '!=', $ingredient->id_bahan)
                        ->exists();

                    if ($nameOwner) {
                        $this->recordError(
                            $result,
                            'staging_bahans',
                            $row,
                            "Nama {$name} sudah digunakan bahan lain.",
                            $dryRun
                        );
                        continue;
                    }

                    if (! $dryRun) {
                        $ingredient->update([
                            'kode' => $code,
                            'nama' => $name,
                            'nama_normalized' => $normalizedName,
                            'harga_satuan' => round($price / $factor, 2),
                            'harga_tersedia' => true,
                            'harga_diperbarui_pada' => now(),
                        ]);
                    }

                    $result['bahan_diperbarui']++;
                } else {
                    $codeOwner = Bahan::query()
                        ->where('kode', $code)
                        ->exists();

                    if ($codeOwner) {
                        $this->recordError(
                            $result,
                            'staging_bahans',
                            $row,
                            "Kode bahan {$code} sudah digunakan.",
                            $dryRun
                        );
                        continue;
                    }

                    $attributes = [
                        'kode' => $code,
                        'nama' => $name,
                        'nama_normalized' => $normalizedName,
                        'satuan_dasar' => $baseUnit,
                        'harga_satuan' => round($price / $factor, 2),
                        'harga_tersedia' => true,
                        'harga_diperbarui_pada' => now(),
                        'batas_minimum' => 0,
                        'stok' => round($stock * $factor, 2),
                        'stok_direservasi' => 0,
                        'status_aktif' => true,
                    ];

                    if (! $dryRun) {
                        $ingredient = Bahan::create($attributes);

                        if ($attributes['stok'] > 0) {
                            StokMasuk::create([
                                'id_bahan' => $ingredient->id_bahan,
                                'tanggal' => today(),
                                'jumlah_masuk' => $attributes['stok'],
                            ]);
                        }
                    }

                    $result['bahan_baru']++;
                }

                $this->markProcessed(
                    'staging_bahans',
                    $row->id,
                    $dryRun
                );
            }

            $seenMenuCodes = [];
            $seenMenuNames = [];

            foreach ($this->stagingRows('staging_menus', $onlyIds) as $row) {
                $code = $this->normalizeCode($row->kode ?? '');
                $name = $this->cleanName($row->nama_menu ?? '');
                $normalizedName = $this->normalizeName($name);
                $categoryName = $this->cleanName($row->kategori ?? '');
                $normalizedCategory = $this->normalizeName($categoryName);
                $price = $this->number($row->harga_jual ?? '');

                $error = null;

                if (
                    $code === '' ||
                    $name === '' ||
                    $categoryName === '' ||
                    $price === null ||
                    $price <= 0
                ) {
                    $error = 'Kode, nama, kategori, atau harga jual tidak valid.';
                } elseif (
                    isset($seenMenuCodes[$code]) ||
                    isset($seenMenuNames[$normalizedName])
                ) {
                    $error = 'Kode atau nama menu duplikat dalam file.';
                }

                if ($error !== null) {
                    $this->recordError(
                        $result,
                        'staging_menus',
                        $row,
                        $error,
                        $dryRun
                    );
                    continue;
                }

                $seenMenuCodes[$code] = true;
                $seenMenuNames[$normalizedName] = true;

                $category = DB::table('menu_categories')
                    ->where('nama_normalized', $normalizedCategory)
                    ->value('nama_kategori');

                if (! $category) {
                    if (! $dryRun) {
                        DB::table('menu_categories')->insertOrIgnore([
                            'nama_kategori' => $categoryName,
                            'nama_normalized' => $normalizedCategory,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);

                        $category = DB::table('menu_categories')
                            ->where('nama_normalized', $normalizedCategory)
                            ->value('nama_kategori');
                    } else {
                        $category = $categoryName;
                    }
                }

                if (! $category) {
                    $this->recordError(
                        $result,
                        'staging_menus',
                        $row,
                        "Kategori {$categoryName} gagal dibuat.",
                        $dryRun
                    );
                    continue;
                }

                $menu = Menu::query()
                    ->where('kode', $code)
                    ->lockForUpdate()
                    ->first();

                if (! $menu) {
                    $menu = Menu::query()
                        ->whereRaw('LOWER(TRIM(nama)) = ?', [$normalizedName])
                        ->lockForUpdate()
                        ->first();

                    if ($menu) {
                        $oldCode = $this->normalizeCode($menu->kode ?? '');

                        if (
                            $oldCode !== $code &&
                            ! $this->isGeneratedCode(
                                $oldCode,
                                'MNU',
                                $menu->id_menu
                            )
                        ) {
                            $this->recordError(
                                $result,
                                'staging_menus',
                                $row,
                                "Nama menu sudah dimiliki kode {$oldCode}. Periksa kode CSV.",
                                $dryRun
                            );
                            continue;
                        }
                    }
                }

                $nameOwner = Menu::query()
                    ->whereRaw('LOWER(TRIM(nama)) = ?', [$normalizedName])
                    ->when(
                        $menu,
                        fn ($query) => $query->where(
                            'id_menu',
                            '!=',
                            $menu->id_menu
                        )
                    )
                    ->exists();

                if ($nameOwner) {
                    $this->recordError(
                        $result,
                        'staging_menus',
                        $row,
                        "Nama menu {$name} sudah digunakan menu lain.",
                        $dryRun
                    );
                    continue;
                }

                if ($menu) {
                    if (! $dryRun) {
                        $menu->update([
                            'kode' => $code,
                            'nama' => $name,
                            'kategori' => $category,
                            'harga_jual' => $price,
                        ]);
                    }

                    $result['menu_diperbarui']++;
                } else {
                    $codeOwner = Menu::query()
                        ->where('kode', $code)
                        ->exists();

                    if ($codeOwner) {
                        $this->recordError(
                            $result,
                            'staging_menus',
                            $row,
                            "Kode menu {$code} sudah digunakan.",
                            $dryRun
                        );
                        continue;
                    }

                    if (! $dryRun) {
                        Menu::create([
                            'kode' => $code,
                            'nama' => $name,
                            'kategori' => $category,
                            'harga_jual' => $price,
                            'status_aktif' => true,
                            'status_ketersediaan' => 'habis',
                        ]);
                    }

                    $result['menu_baru']++;
                }

                $this->markProcessed(
                    'staging_menus',
                    $row->id,
                    $dryRun
                );
            }

            $menusByCode = Menu::query()
                ->get()
                ->keyBy(fn (Menu $menu) =>
                    $this->normalizeCode($menu->kode ?? '')
                );

            $ingredientsByCode = Bahan::query()
                ->get()
                ->keyBy(fn (Bahan $bahan) =>
                    $this->normalizeCode($bahan->kode ?? '')
                );

            $ingredientsByName = Bahan::query()
                ->get()
                ->keyBy(fn (Bahan $bahan) =>
                    $this->normalizeName($bahan->nama)
                );

            $recipeRows = $this->stagingRows('staging_reseps', $onlyIds);

            $recipeGroups = $recipeRows->groupBy(function ($row) {
                $code = $this->normalizeCode($row->kode_menu ?? '');

                return $code !== '' ? $code : '__invalid_' . $row->id;
            });

            foreach ($recipeGroups as $menuCode => $rows) {
                $menu = $menusByCode->get($menuCode);
                $validatedRecipes = [];
                $rowErrors = [];
                $seenIngredients = [];

                foreach ($rows as $row) {
                    $ingredientCode = $this->normalizeCode(
                        $row->kode_bahan ?? ''
                    );

                    $rawName = $this->normalizeName(
                        $row->nama_bahan ?? ''
                    );

                    $ingredientName =
                        self::INGREDIENT_ALIASES[$rawName] ?? $rawName;

                    $amount = $this->number($row->takaran ?? '');
                    $unit = $this->baseUnit($row->satuan ?? '');

                    if (
                        $menuCode === '' ||
                        $amount === null ||
                        $amount <= 0 ||
                        ! $unit ||
                        ($ingredientCode === '' && $ingredientName === '')
                    ) {
                        $rowErrors[$row->id] =
                            'Kode menu, identitas bahan, takaran, atau satuan tidak valid.';
                        continue;
                    }

                    if (! $menu) {
                        $rowErrors[$row->id] =
                            "Kode menu {$menuCode} tidak ditemukan. Import menu terlebih dahulu.";
                        continue;
                    }

                    $ingredient = $ingredientCode !== ''
                        ? $ingredientsByCode->get($ingredientCode)
                        : $ingredientsByName->get($ingredientName);

                    if (! $ingredient) {
                        $rowErrors[$row->id] = $ingredientCode !== ''
                            ? "Kode bahan {$ingredientCode} tidak ditemukan."
                            : "bahan {$row->nama_bahan} tidak ditemukan.";

                        continue;
                    }

                    [$recipeUnit, $factor] = $unit;

                    if ($recipeUnit !== $ingredient->satuan_dasar) {
                        $rowErrors[$row->id] =
                            "Satuan resep tidak cocok dengan bahan {$ingredient->nama}.";
                        continue;
                    }

                    $ingredientKey = $ingredient->id_bahan;

                    if (isset($seenIngredients[$ingredientKey])) {
                        $rowErrors[$row->id] =
                            'Bahan yang sama tercantum lebih dari sekali pada resep menu ini.';
                        continue;
                    }

                    $seenIngredients[$ingredientKey] = true;

                    $validatedRecipes[] = [
                        'row' => $row,
                        'id_menu' => $menu->id_menu,
                        'id_bahan' => $ingredient->id_bahan,
                        'takaran' => round($amount * $factor, 2),
                    ];
                }

                if ($rowErrors !== []) {
                    foreach ($rows as $row) {
                        $message = $rowErrors[$row->id]
                            ?? 'resep menu dilewati karena ada baris resep lain yang tidak valid.';

                        $result['baris_dilewati']++;
                        $result['peringatan'][] =
                            "staging_reseps #{$row->id}: {$message}";

                        if (! $dryRun) {
                            DB::table('staging_reseps')
                                ->where('id', $row->id)
                                ->update([
                                    'error_message' => $message,
                                    'processed_at' => null,
                                ]);
                        }
                    }

                    continue;
                }

                foreach ($validatedRecipes as $recipe) {
                    if (! $dryRun) {
                        Resep::updateOrCreate(
                            [
                                'id_menu' => $recipe['id_menu'],
                                'id_bahan' => $recipe['id_bahan'],
                            ],
                            [
                                'takaran' => $recipe['takaran'],
                            ]
                        );
                    }

                    $result['resep_disimpan']++;

                    $this->markProcessed(
                        'staging_reseps',
                        $recipe['row']->id,
                        $dryRun
                    );
                }
            }

            if (! $dryRun && $result['resep_disimpan'] > 0) {
                app(OrderService::class)->refreshMenuAvailability();
            }

            return $result;
        });
    }

    private function stagingRows(string $table, array $onlyIds)
    {
        $query = DB::table($table)
            ->whereNull('processed_at')
            ->orderBy('id');

        if ($onlyIds === []) {
            return $query->get();
        }

        if (! isset($onlyIds[$table]) || empty($onlyIds[$table])) {
            return collect();
        }

        return $query->whereIn('id', $onlyIds[$table])->get();
    }

    private function recordError(
        array &$result,
        string $table,
        object $row,
        string $message,
        bool $dryRun
    ): void {
        $result['baris_dilewati']++;
        $result['peringatan'][] = "{$table} #{$row->id}: {$message}";

        if (! $dryRun) {
            DB::table($table)
                ->where('id', $row->id)
                ->update([
                    'error_message' => $message,
                    'processed_at' => now(),
                ]);
        }
    }

    private function markProcessed(
        string $table,
        int $id,
        bool $dryRun
    ): void {
        if (! $dryRun) {
            DB::table($table)
                ->where('id', $id)
                ->update([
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

    private function normalizeCode(string $code): string
    {
        return strtoupper(trim($code));
    }

    private function isGeneratedCode(
        string $code,
        string $prefix,
        int $id
    ): bool {
        return $code === $prefix . '-' . str_pad(
            (string) $id,
            6,
            '0',
            STR_PAD_LEFT
        );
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
        $value = trim($value);

        if ($value === '' || ! is_numeric($value)) {
            return null;
        }

        $number = (float) $value;

        return is_finite($number) && $number >= 0
            ? $number
            : null;
    }
}
