<?php

namespace App\Http\Controllers;

use App\Services\CsvImportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class CsvImportController extends Controller
{
    private const CONFIG = [
        'bahan' => [
            'table' => 'staging_bahans',
            'headers' => [
                'nama_bahan',
                'stok_awal',
                'satuan',
                'harga_per_satuan',
            ],
            'legacy_headers' => [[
                'kode',
                'nama_bahan',
                'stok_awal',
                'satuan',
                'harga_per_satuan',
            ]],
        ],

        'menu' => [
            'table' => 'staging_menus',
            'headers' => [
                'nama_menu',
                'kategori',
                'harga_jual',
            ],
            'legacy_headers' => [[
                'kode',
                'nama_menu',
                'kategori',
                'harga_jual',
            ]],
        ],

        'resep' => [
            'table' => 'staging_reseps',
            'headers' => [
                'nama_menu',
                'nama_bahan',
                'takaran',
                'satuan',
            ],
            'legacy_headers' => [
                [
                    'kode_menu',
                    'nama_bahan',
                    'takaran',
                    'satuan',
                ],
                [
                    'kode_menu',
                    'kode_bahan',
                    'nama_bahan',
                    'takaran',
                    'satuan',
                ],
            ],
        ],
    ];

    public function index()
    {
        foreach ([
            'staging_bahans',
            'staging_menus',
            'staging_reseps',
            'menu_categories',
        ] as $table) {
            if (! Schema::hasTable($table)) {
                abort(
                    500,
                    "Tabel {$table} belum tersedia. Jalankan migrasi database terlebih dahulu."
                );
            }
        }

        $summary = [
            'bahan' => DB::table('staging_bahans')
                ->whereNull('processed_at')
                ->count(),

            'menu' => DB::table('staging_menus')
                ->whereNull('processed_at')
                ->count(),

            'resep' => DB::table('staging_reseps')
                ->whereNull('processed_at')
                ->count(),
        ];

        return view('manajer.import-csv.index', compact('summary'));
    }

    public function template(string $type)
    {
        $config = self::CONFIG[$type] ?? abort(404);

        return response()->streamDownload(function () use ($config) {
            $output = fopen('php://output', 'w');

            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, $config['headers']);

            fclose($output);
        }, "template-{$type}-kedai-kopi-senja.csv", [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function upload(
        Request $request,
        string $type,
        CsvImportService $importer
    ) {
        $config = self::CONFIG[$type] ?? abort(404);

        $request->validate([
            'file' => [
                'required',
                'file',
                'mimes:csv,txt',
                'max:5120',
            ],
        ], [
            'file.required' => 'Pilih file CSV terlebih dahulu.',
            'file.mimes' => 'File harus berformat CSV.',
            'file.max' => 'Ukuran file maksimal 5 MB.',
        ]);

        $rows = $this->readCsv(
            $request->file('file')->getRealPath(),
            $config
        );

        if ($rows === []) {
            throw ValidationException::withMessages([
                'file' => 'File CSV tidak memiliki baris data.',
            ]);
        }

        if (count($rows) > 5000) {
            throw ValidationException::withMessages([
                'file' => 'Maksimal 5.000 baris data dalam satu file.',
            ]);
        }

        $insertedIds = DB::transaction(function () use ($config, $rows) {
            $ids = [];

            foreach ($rows as $row) {
                $now = now();

                $ids[] = DB::table($config['table'])->insertGetId(
                    $row + [
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]
                );
            }

            return $ids;
        });

        try {
            $result = $importer->processStaging(
                false,
                [$config['table'] => $insertedIds]
            );
        } catch (RuntimeException $exception) {
            throw ValidationException::withMessages([
                'file' => $exception->getMessage(),
            ]);
        }

        $message = sprintf(
            'Import selesai. Bahan baru: %d, diperbarui: %d. Menu baru: %d, diperbarui: %d. Resep disimpan: %d. Baris dilewati: %d.',
            $result['bahan_baru'],
            $result['bahan_diperbarui'],
            $result['menu_baru'],
            $result['menu_diperbarui'],
            $result['resep_disimpan'],
            $result['baris_dilewati']
        );

        return redirect()
            ->route('manajer.import-csv.index')
            ->with('success', $message)
            ->with('import_warnings', $result['peringatan']);
    }

    private function readCsv(string $path, array $config): array
    {
        $contents = file_get_contents($path);

        if ($contents === false) {
            throw ValidationException::withMessages([
                'file' => 'File CSV tidak dapat dibaca.',
            ]);
        }

        if (str_starts_with($contents, "\xFF\xFE")) {
            $contents = mb_convert_encoding(
                substr($contents, 2),
                'UTF-8',
                'UTF-16LE'
            );
        } elseif (str_starts_with($contents, "\xFE\xFF")) {
            $contents = mb_convert_encoding(
                substr($contents, 2),
                'UTF-8',
                'UTF-16BE'
            );
        } elseif (! mb_check_encoding($contents, 'UTF-8')) {
            $contents = mb_convert_encoding(
                $contents,
                'UTF-8',
                'Windows-1252'
            );
        }

        $handle = fopen('php://temp', 'r+');

        if ($handle === false || fwrite($handle, $contents) === false) {
            if (is_resource($handle)) {
                fclose($handle);
            }

            throw ValidationException::withMessages([
                'file' => 'Encoding file CSV tidak dapat diproses.',
            ]);
        }

        rewind($handle);

        try {
            $firstLine = fgets($handle);

            if ($firstLine === false) {
                return [];
            }

            $delimiter = substr_count($firstLine, ';') >
                substr_count($firstLine, ',') ? ';' : ',';

            rewind($handle);

            $header = fgetcsv($handle, 0, $delimiter);

            if (! is_array($header)) {
                throw ValidationException::withMessages([
                    'file' => 'Header CSV tidak valid.',
                ]);
            }

            $header = array_map(
                fn ($value) => $this->canonicalHeader(
                    (string) $value,
                    $config
                ),
                $header
            );

            $expectedHeaders = $config['headers'];
            sort($expectedHeaders);
            $providedHeaders = $header;
            sort($providedHeaders);

            $isKnownHeaderSet = $providedHeaders === $expectedHeaders;

            foreach ($config['legacy_headers'] ?? [] as $legacyHeaders) {
                sort($legacyHeaders);
                $isKnownHeaderSet = $isKnownHeaderSet
                    || $providedHeaders === $legacyHeaders;
            }

            if (! $isKnownHeaderSet) {
                throw ValidationException::withMessages([
                    'file' => 'Nama kolom CSV tidak sesuai. Periksa kembali kolom atau gunakan tombol Unduh Template.',
                ]);
            }

            $rows = [];
            $line = 1;

            while (($values = fgetcsv($handle, 0, $delimiter)) !== false) {
                $line++;

                if (
                    $values === [null] ||
                    (
                        count($values) === 1 &&
                        trim((string) $values[0]) === ''
                    )
                ) {
                    continue;
                }

                if (count($values) !== count($header)) {
                    throw ValidationException::withMessages([
                        'file' => "Jumlah kolom pada baris {$line} tidak sesuai template.",
                    ]);
                }

                $row = [];

                foreach ($header as $index => $column) {
                    $row[$column] = trim((string) ($values[$index] ?? ''));
                }

                if ($config['table'] === 'staging_reseps') {
                    $row = [
                        'kode_menu' => $row['kode_menu'] ?? '',
                        'nama_menu' => $row['nama_menu'] ?? '',
                        'kode_bahan' => $row['kode_bahan'] ?? '',
                        'nama_bahan' => $row['nama_bahan'] ?? '',
                        'takaran' => $row['takaran'] ?? '',
                        'satuan' => $row['satuan'] ?? '',
                    ];
                }

                $rows[] = $row;
            }

            return $rows;
        } finally {
            fclose($handle);
        }
    }

    private function canonicalHeader(string $header, array $config): string
    {
        $header = preg_replace('/^\xEF\xBB\xBF/', '', $header);
        $header = mb_strtolower(trim($header));
        $header = trim(
            preg_replace('/[^a-z0-9]+/u', '_', $header) ?? '',
            '_'
        );

        $aliases = match ($config['table']) {
            'staging_bahans' => [
                'code' => 'kode',
                'kode_bahan' => 'kode',
                'nama' => 'nama_bahan',
                'name' => 'nama_bahan',
                'bahan' => 'nama_bahan',
                'nama_bahan_baku' => 'nama_bahan',
                'ingredient' => 'nama_bahan',
                'ingredient_name' => 'nama_bahan',
                'stok' => 'stok_awal',
                'stock' => 'stok_awal',
                'initial_stock' => 'stok_awal',
                'stock_awal' => 'stok_awal',
                'unit' => 'satuan',
                'satuan_dasar' => 'satuan',
                'harga_satuan' => 'harga_per_satuan',
                'harga' => 'harga_per_satuan',
                'unit_price' => 'harga_per_satuan',
                'price' => 'harga_per_satuan',
                'harga_per_unit' => 'harga_per_satuan',
            ],
            'staging_menus' => [
                'code' => 'kode',
                'kode_menu' => 'kode',
                'nama' => 'nama_menu',
                'name' => 'nama_menu',
                'menu' => 'nama_menu',
                'menu_name' => 'nama_menu',
                'category' => 'kategori',
                'category_name' => 'kategori',
                'harga' => 'harga_jual',
                'price' => 'harga_jual',
                'selling_price' => 'harga_jual',
            ],
            'staging_reseps' => [
                'menu_code' => 'kode_menu',
                'ingredient_code' => 'kode_bahan',
                'menu' => 'nama_menu',
                'menu_name' => 'nama_menu',
                'nama' => 'nama_bahan',
                'name' => 'nama_bahan',
                'bahan' => 'nama_bahan',
                'ingredient' => 'nama_bahan',
                'ingredient_name' => 'nama_bahan',
                'jumlah' => 'takaran',
                'quantity' => 'takaran',
                'qty' => 'takaran',
                'unit' => 'satuan',
            ],
            default => [],
        };

        return $aliases[$header] ?? $header;
    }
}
