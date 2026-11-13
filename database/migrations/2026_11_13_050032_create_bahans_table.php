<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('bahans', function (Blueprint $table) {
            $table->id('id_bahan');
            $table->string('nama');
            $table->enum('satuan_dasar', ['pcs', 'kg', 'g']);
            $table->decimal('harga_satuan', 10, 2)->default(0);
            $table->decimal('batas_minimum', 10, 2)->default(0);
            $table->decimal('stok', 10, 2)->default(0);
            $table->timestamp('harga_diperbarui_pada')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bahans');
    }
};
