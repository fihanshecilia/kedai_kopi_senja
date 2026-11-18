<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $kategoriTanpaMaster = DB::table('menus as menu')
            ->leftJoin('menu_categories as kategori', 'menu.kategori', '=', 'kategori.nama_kategori')
            ->whereNull('kategori.id')
            ->value('menu.kategori');
        if ($kategoriTanpaMaster !== null) {
            throw new \RuntimeException("Kategori menu \"{$kategoriTanpaMaster}\" belum tercatat pada master kategori.");
        }

        Schema::table('bahans', function (Blueprint $table) {
            $table->boolean('status_aktif')->default(true)->after('nama_normalized');
        });

        Schema::table('reseps', function (Blueprint $table) {
            $table->boolean('status_aktif')->default(true)->after('takaran');
        });

        Schema::table('reseps', function (Blueprint $table) {
            $table->dropForeign(['id_bahan']);
            $table->foreign('id_bahan')->references('id_bahan')->on('bahans')->restrictOnDelete();
        });

        Schema::table('stok_masuks', function (Blueprint $table) {
            $table->dropForeign(['id_bahan']);
            $table->foreign('id_bahan')->references('id_bahan')->on('bahans')->restrictOnDelete();
        });

        Schema::table('detail_pesanans', function (Blueprint $table) {
            $table->dropForeign(['id_menu']);
            $table->foreign('id_menu')->references('id_menu')->on('menus')->restrictOnDelete();
        });

        Schema::table('menus', function (Blueprint $table) {
            $table->foreign('kategori')
                ->references('nama_kategori')
                ->on('menu_categories')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('menus', function (Blueprint $table) {
            $table->dropForeign(['kategori']);
        });

        Schema::table('detail_pesanans', function (Blueprint $table) {
            $table->dropForeign(['id_menu']);
            $table->foreign('id_menu')->references('id_menu')->on('menus')->cascadeOnDelete();
        });

        Schema::table('stok_masuks', function (Blueprint $table) {
            $table->dropForeign(['id_bahan']);
            $table->foreign('id_bahan')->references('id_bahan')->on('bahans')->cascadeOnDelete();
        });

        Schema::table('reseps', function (Blueprint $table) {
            $table->dropForeign(['id_bahan']);
            $table->foreign('id_bahan')->references('id_bahan')->on('bahans')->cascadeOnDelete();
        });

        Schema::table('reseps', function (Blueprint $table) {
            $table->dropColumn('status_aktif');
        });

        Schema::table('bahans', function (Blueprint $table) {
            $table->dropColumn('status_aktif');
        });
    }
};
