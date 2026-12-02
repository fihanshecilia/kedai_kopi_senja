<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('email')->nullable()->unique()->after('username');
            $table->timestamp('email_verified_at')->nullable()->after('email');
        });

        Schema::table('pesanans', function (Blueprint $table) {
            $table->decimal('diskon', 10, 2)->default(0)->after('subtotal');
        });

        Schema::table('detail_pesanans', function (Blueprint $table) {
            $table->string('ukuran')->default('reguler')->after('nama_menu');
            $table->decimal('diskon_persen', 5, 2)->default(0)->after('harga_satuan');
        });

        Schema::create('stok_penyesuaians', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_bahan');
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->enum('jenis', ['penambahan', 'pengurangan']);
            $table->decimal('jumlah', 10, 2);
            $table->string('alasan', 500);
            $table->timestamps();
            $table->foreign('id_bahan')->references('id_bahan')->on('bahans')->restrictOnDelete();
            $table->index(['created_at', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stok_penyesuaians');

        Schema::table('detail_pesanans', function (Blueprint $table) {
            $table->dropColumn(['ukuran', 'diskon_persen']);
        });

        Schema::table('pesanans', function (Blueprint $table) {
            $table->dropColumn('diskon');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['email']);
            $table->dropColumn(['email', 'email_verified_at']);
        });
    }
};
