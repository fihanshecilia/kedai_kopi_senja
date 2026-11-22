<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use RuntimeException;

class AutomaticCodeGenerator
{
    private const CATALOGS = [
        'bahan' => ['prefix' => 'BHN', 'table' => 'bahans'],
        'menu' => ['prefix' => 'MNU', 'table' => 'menus'],
        'resep' => ['prefix' => 'RSP', 'table' => 'reseps'],
    ];

    public function next(string $catalog): string
    {
        $definition = self::CATALOGS[$catalog] ?? throw new RuntimeException(
            "Jenis kode {$catalog} tidak dikenali."
        );

        return DB::transaction(function () use ($definition) {
            $sequence = DB::table('automatic_code_sequences')
                ->where('prefix', $definition['prefix'])
                ->lockForUpdate()
                ->first();

            if (! $sequence) {
                throw new RuntimeException(
                    "Counter kode {$definition['prefix']} belum tersedia."
                );
            }

            do {
                $number = (int) $sequence->last_number + 1;

                DB::table('automatic_code_sequences')
                    ->where('prefix', $definition['prefix'])
                    ->update(['last_number' => $number]);

                $sequence->last_number = $number;
                $code = $definition['prefix'].str_pad(
                    (string) $number,
                    3,
                    '0',
                    STR_PAD_LEFT
                );
            } while (
                DB::table($definition['table'])
                    ->where('kode', $code)
                    ->exists()
            );

            return $code;
        });
    }
}
