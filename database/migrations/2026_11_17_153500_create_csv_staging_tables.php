<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('menu_categories', function (Blueprint $table) {
            $table->id();
            $table->string('nama_kategori')->unique();
            $table->string('nama_normalized')->unique();
            $table->timestamps();
        });

        foreach (DB::table('menus')->whereNotNull('kategori')->distinct()->pluck('kategori') as $category) {
            $name = trim($category);
            if ($name !== '') {
                DB::table('menu_categories')->insertOrIgnore([
                    'nama_kategori' => $name,
                    'nama_normalized' => mb_strtolower(preg_replace('/\s+/', ' ', $name)),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        Schema::create('staging_bahans', function (Blueprint $table) {
            $table->id();
            $table->text('kode')->nullable();
            $table->text('nama_bahan')->nullable();
            $table->text('stok_awal')->nullable();
            $table->text('satuan')->nullable();
            $table->text('harga_per_satuan')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamp('processed_at')->nullable()->index();
            $table->timestamps();
        });

        Schema::create('staging_menus', function (Blueprint $table) {
            $table->id();
            $table->text('kode')->nullable();
            $table->text('nama_menu')->nullable();
            $table->text('kategori')->nullable();
            $table->text('harga_jual')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamp('processed_at')->nullable()->index();
            $table->timestamps();
        });

        Schema::create('staging_reseps', function (Blueprint $table) {
            $table->id();
            $table->text('kode_menu')->nullable();
            $table->text('nama_bahan')->nullable();
            $table->text('takaran')->nullable();
            $table->text('satuan')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamp('processed_at')->nullable()->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('staging_reseps');
        Schema::dropIfExists('staging_menus');
        Schema::dropIfExists('staging_bahans');
        Schema::dropIfExists('menu_categories');
    }
};
