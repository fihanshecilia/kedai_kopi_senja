<?php

namespace Database\Seeders;

use App\Models\Bahan;
use App\Models\PesananBahan;
use App\Models\StokMasuk;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class DemoStockSeeder extends Seeder
{
    public function run(?string $path = null): void
    {
        $path ??= storage_path('app/csv/seed_stok_demo.csv');
        $stocks = $this->readStocks($path);
        $milk = $stocks['susu uht'] ?? null;
        if ($milk === null || $milk['unit'] !== 'ml' || $milk['quantity'] !== 300.0) {
            throw new RuntimeException('seed_stok_demo.csv harus memuat Susu UHT sebanyak 0,3 liter.');
        }

        DB::transaction(function () use ($stocks) {
            $ingredients = Bahan::query()
                ->whereIn('nama_normalized', array_keys($stocks))
                ->lockForUpdate()
                ->get()
                ->keyBy('nama_normalized');

            foreach ($stocks as $name => $stock) {
                $ingredient = $ingredients->get($name);
                if (! $ingredient) {
                    throw new RuntimeException("Bahan {$stock['name']} tidak ditemukan. Proses Data_Awal terlebih dahulu.");
                }
                if ($ingredient->satuan_dasar !== $stock['unit']) {
                    throw new RuntimeException("Satuan bahan {$stock['name']} tidak cocok dengan CSV stok demo.");
                }
                if (PesananBahan::where('id_bahan', $ingredient->id_bahan)->exists()) {
                    throw new RuntimeException("Stok {$stock['name']} tidak diubah karena sudah dipakai pada pesanan.");
                }
            }

            foreach ($stocks as $name => $stock) {
                $ingredient = $ingredients->get($name);
                $ingredient->update(['stok' => $stock['quantity']]);

                if (! $ingredient->stokMasuks()->exists()) {
                    StokMasuk::create([
                        'id_bahan' => $ingredient->id_bahan,
                        'tanggal' => today(),
                        'jumlah_masuk' => $stock['quantity'],
                    ]);
                }
            }
        });
    }

    private function readStocks(string $path): array
    {
        $handle = fopen($path, 'rb');
        if ($handle === false) {
            throw new RuntimeException("CSV stok demo tidak dapat dibaca: {$path}");
        }

        try {
            $header = fgetcsv($handle, 0, ',', '"', '');
            if (! is_array($header)) {
                throw new RuntimeException('CSV stok demo kosong.');
            }
            $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $header[0]);
            $header = array_map(fn ($value) => strtolower(trim((string) $value)), $header);
            if (array_diff(['nama_bahan', 'jumlah', 'satuan'], $header) !== []) {
                throw new RuntimeException('Header CSV stok demo wajib memuat nama_bahan, jumlah, dan satuan.');
            }

            $stocks = [];
            $line = 1;
            while (($values = fgetcsv($handle, 0, ',', '"', '')) !== false) {
                $line++;
                if (count($values) !== count($header)) {
                    throw new RuntimeException("Jumlah kolom tidak sesuai pada baris {$line} CSV stok demo.");
                }
                $row = array_combine($header, array_map(fn ($value) => trim((string) $value), $values));
                $name = preg_replace('/\s+/', ' ', $row['nama_bahan']);
                $quantity = is_numeric($row['jumlah']) ? (float) $row['jumlah'] : null;
                $unit = $this->baseUnit($row['satuan']);
                $normalized = mb_strtolower($name);

                if ($name === '' || $quantity === null || ! is_finite($quantity) || $quantity < 0 || ! $unit) {
                    throw new RuntimeException("Nama bahan, jumlah, atau satuan tidak valid pada baris {$line} CSV stok demo.");
                }
                if (isset($stocks[$normalized])) {
                    throw new RuntimeException("Bahan duplikat pada baris {$line} CSV stok demo.");
                }

                [$baseUnit, $factor] = $unit;
                $stocks[$normalized] = [
                    'name' => $name,
                    'quantity' => round($quantity * $factor, 2),
                    'unit' => $baseUnit,
                ];
            }

            if ($stocks === []) {
                throw new RuntimeException('CSV stok demo tidak memiliki data stok.');
            }

            return $stocks;
        } finally {
            fclose($handle);
        }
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
}
