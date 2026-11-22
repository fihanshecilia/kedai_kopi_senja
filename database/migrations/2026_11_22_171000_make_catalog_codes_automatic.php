<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reseps', function (Blueprint $table) {
            $table->string('kode', 100)->nullable()->unique()->after('id_resep');
        });

        Schema::table('staging_reseps', function (Blueprint $table) {
            $table->text('nama_menu')->nullable()->after('kode_menu');
        });

        Schema::create('automatic_code_sequences', function (Blueprint $table) {
            $table->string('prefix', 3)->primary();
            $table->unsignedBigInteger('last_number')->default(0);
        });

        DB::transaction(function () {
            foreach ([
                ['table' => 'bahans', 'key' => 'id_bahan', 'prefix' => 'BHN'],
                ['table' => 'menus', 'key' => 'id_menu', 'prefix' => 'MNU'],
                ['table' => 'reseps', 'key' => 'id_resep', 'prefix' => 'RSP'],
            ] as $catalog) {
                $rows = DB::table($catalog['table'])
                    ->orderBy($catalog['key'])
                    ->get();
                $lastNumber = 0;

                foreach ($rows as $row) {
                    $existingCode = $row->kode ?? null;

                    if (
                        $existingCode !== null
                        && preg_match(
                            '/^'.$catalog['prefix'].'-?(\d+)$/i',
                            (string) $existingCode,
                            $matches
                        )
                    ) {
                        $lastNumber = max($lastNumber, (int) $matches[1]);
                    }
                }

                foreach ($rows as $row) {
                    if (isset($row->kode) && $row->kode !== null && $row->kode !== '') {
                        continue;
                    }

                    do {
                        $lastNumber++;
                        $code = $catalog['prefix'].str_pad(
                            (string) $lastNumber,
                            3,
                            '0',
                            STR_PAD_LEFT
                        );
                    } while (
                        DB::table($catalog['table'])
                            ->where('kode', $code)
                            ->exists()
                    );

                    DB::table($catalog['table'])
                        ->where($catalog['key'], $row->{$catalog['key']})
                        ->update(['kode' => $code]);
                }

                DB::table('automatic_code_sequences')->insert([
                    'prefix' => $catalog['prefix'],
                    'last_number' => $lastNumber,
                ]);
            }
        });

        Schema::table('bahans', function (Blueprint $table) {
            $table->string('kode', 100)->nullable(false)->change();
        });

        Schema::table('menus', function (Blueprint $table) {
            $table->string('kode', 100)->nullable(false)->change();
        });

        Schema::table('reseps', function (Blueprint $table) {
            $table->string('kode', 100)->nullable(false)->change();
        });
    }

    public function down(): void
    {
        Schema::table('reseps', function (Blueprint $table) {
            $table->dropUnique(['kode']);
            $table->dropColumn('kode');
        });

        Schema::table('staging_reseps', function (Blueprint $table) {
            $table->dropColumn('nama_menu');
        });

        Schema::table('bahans', function (Blueprint $table) {
            $table->string('kode', 100)->nullable()->change();
        });

        Schema::table('menus', function (Blueprint $table) {
            $table->string('kode', 100)->nullable()->change();
        });

        Schema::dropIfExists('automatic_code_sequences');
    }
};
