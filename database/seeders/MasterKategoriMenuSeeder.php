<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class MasterKategoriMenuSeeder extends Seeder
{
    public function run(?string $path = null): void
    {
        $path ??= storage_path('app/csv/master_kategori_menu.csv');
        $categories = $this->readCategories($path);

        DB::transaction(function () use ($categories) {
            foreach ($categories as $category) {
                $existing = DB::table('menu_categories')
                    ->where('nama_normalized', $category['normalized'])
                    ->exists();
                if ($existing) {
                    DB::table('menu_categories')
                        ->where('nama_normalized', $category['normalized'])
                        ->update([
                            'nama_kategori' => $category['name'],
                            'updated_at' => now(),
                        ]);
                } else {
                    DB::table('menu_categories')->insert([
                        'nama_kategori' => $category['name'],
                        'nama_normalized' => $category['normalized'],
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
        });
    }

    private function readCategories(string $path): array
    {
        $handle = fopen($path, 'rb');
        if ($handle === false) {
            throw new RuntimeException("CSV master kategori tidak dapat dibaca: {$path}");
        }

        try {
            $header = fgetcsv($handle, 0, ',', '"', '');
            if (! is_array($header)) {
                throw new RuntimeException('CSV master kategori kosong.');
            }
            $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $header[0]);
            $header = array_map(fn ($value) => strtolower(trim((string) $value)), $header);
            $nameColumn = array_search('nama_kategori', $header, true);
            if ($nameColumn === false) {
                throw new RuntimeException('Header CSV master kategori wajib memuat nama_kategori.');
            }

            $categories = [];
            $line = 1;
            while (($row = fgetcsv($handle, 0, ',', '"', '')) !== false) {
                $line++;
                $name = preg_replace('/\s+/', ' ', trim((string) ($row[$nameColumn] ?? '')));
                if ($name === '') {
                    throw new RuntimeException("Nama kategori kosong pada baris {$line}.");
                }

                $normalized = mb_strtolower($name);
                $categories[$normalized] = ['name' => $name, 'normalized' => $normalized];
            }

            if ($categories === []) {
                throw new RuntimeException('CSV master kategori tidak memiliki data kategori.');
            }

            return array_values($categories);
        } finally {
            fclose($handle);
        }
    }
}
