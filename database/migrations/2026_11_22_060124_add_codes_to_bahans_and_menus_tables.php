
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bahans', function (Blueprint $table) {
            $table->string('kode', 100)->nullable()->unique()->after('id_bahan');
        });

        Schema::table('menus', function (Blueprint $table) {
            $table->string('kode', 100)->nullable()->unique()->after('id_menu');
        });

        DB::transaction(function () {
            foreach (DB::table('bahans')->orderBy('id_bahan')->get() as $bahan) {
                DB::table('bahans')
                    ->where('id_bahan', $bahan->id_bahan)
                    ->update([
                        'kode' => 'BHN-' . str_pad(
                            (string) $bahan->id_bahan,
                            6,
                            '0',
                            STR_PAD_LEFT
                        ),
                    ]);
            }

            foreach (DB::table('menus')->orderBy('id_menu')->get() as $menu) {
                DB::table('menus')
                    ->where('id_menu', $menu->id_menu)
                    ->update([
                        'kode' => 'MNU-' . str_pad(
                            (string) $menu->id_menu,
                            6,
                            '0',
                            STR_PAD_LEFT
                        ),
                    ]);
            }
        });
    }

    public function down(): void
    {
        Schema::table('bahans', function (Blueprint $table) {
            $table->dropUnique(['kode']);
            $table->dropColumn('kode');
        });

        Schema::table('menus', function (Blueprint $table) {
            $table->dropUnique(['kode']);
            $table->dropColumn('kode');
        });
    }
};
