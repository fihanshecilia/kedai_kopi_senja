
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('staging_reseps', function (Blueprint $table) {
            $table->string('kode_bahan', 100)->nullable()->after('nama_bahan');
        });
    }

    public function down(): void
    {
        Schema::table('staging_reseps', function (Blueprint $table) {
            $table->dropColumn('kode_bahan');
        });
    }
};
