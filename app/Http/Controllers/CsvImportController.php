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
                'kode',
                'nama_bahan',
                'stok_awal',
                'satuan',
                'harga_per_satuan',
            ],
        ],

        'menu' => [
            'table' => 'staging_menus',
            'headers' => [
                'kode',
                'nama_menu',
                'kategori',
                'harga_jual',
            ],
        ],

        'resep' => [
            'table' => 'staging_reseps',
            'headers' => [
                'kode_menu',
                'kode_bahan',
                'nama_bahan',
                'takaran',
                'satuan',
            ],

            'legacy_headers' => [
                'kode_menu',
                'nama_bahan',
                'takaran',
                'satuan',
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
        $handle = fopen($path, 'r');

        if ($handle === false) {
            throw ValidationException::withMessages([
                'file' => 'File CSV tidak dapat dibaca.',
            ]);
        }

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

            $header[0] = preg_replace(
                '/^\xEF\xBB\xBF/',
                '',
                (string) $header[0]
            );

            $header = array_map(
                fn ($value) => strtolower(trim((string) $value)),
                $header
            );

            $isLegacyRecipe = isset($config['legacy_headers'])
                && $header === $config['legacy_headers'];

            if (
                $header !== $config['headers'] &&
                ! $isLegacyRecipe
            ) {
                throw ValidationException::withMessages([
                    'file' => 'Urutan atau nama kolom tidak sesuai template. Gunakan tombol Unduh Template.',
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

                // Format lama tetap didukung.
                if ($isLegacyRecipe) {
                    $row['kode_bahan'] = '';
                    $row = [
                        'kode_menu' => $row['kode_menu'],
                        'kode_bahan' => '',
                        'nama_bahan' => $row['nama_bahan'],
                        'takaran' => $row['takaran'],
                        'satuan' => $row['satuan'],
                    ];
                }

                $rows[] = $row;
            }

            return $rows;
        } finally {
            fclose($handle);
        }
    }
}
