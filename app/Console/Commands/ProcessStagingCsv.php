<?php

namespace App\Console\Commands;

use App\Services\CsvImportService;
use Illuminate\Console\Command;

class ProcessStagingCsv extends Command
{
    protected $signature = 'csv:process-staging {--dry-run : Validate rows without changing data}';

    protected $description = 'Validate staging CSV rows and move valid data to the main tables';

    public function handle(CsvImportService $importer): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $result = $importer->processStaging($dryRun);

        $this->info($dryRun ? 'Validasi selesai (dry-run; tidak ada data yang diubah).' : 'Pemrosesan staging selesai.');
        foreach ([
            'bahan_baru' => 'Bahan baru',
            'bahan_diperbarui' => 'Bahan diperbarui',
            'menu_baru' => 'Menu baru',
            'menu_diperbarui' => 'Menu diperbarui',
            'resep_disimpan' => 'Resep disimpan',
            'baris_dilewati' => 'Baris perlu diperbaiki',
        ] as $key => $label) {
            $this->line("{$label}: {$result[$key]}");
        }

        foreach ($result['peringatan'] as $warning) {
            $this->warn($warning);
        }

        return self::SUCCESS;
    }
}
