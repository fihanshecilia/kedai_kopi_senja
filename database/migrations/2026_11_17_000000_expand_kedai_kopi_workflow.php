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
            $table->string('nama_normalized')->nullable()->after('nama');
            $table->decimal('stok_direservasi', 10, 2)->default(0)->after('stok');
            $table->boolean('harga_tersedia')->default(false)->after('harga_satuan');
            $table->string('satuan_dasar')->change();
        });

        $canonicalNames = [];
        foreach (DB::table('bahans')->select('id_bahan', 'nama')->get() as $bahan) {
            $canonical = mb_strtolower(preg_replace('/\s+/', ' ', trim($bahan->nama)));
            if (isset($canonicalNames[$canonical])) {
                throw new RuntimeException("Nama bahan duplikat setelah normalisasi: {$bahan->nama}");
            }

            $canonicalNames[$canonical] = true;
            DB::table('bahans')->where('id_bahan', $bahan->id_bahan)->update([
                'nama_normalized' => $canonical,
            ]);
        }

        Schema::table('bahans', function (Blueprint $table) {
            $table->unique('nama_normalized');
        });
        DB::table('bahans')->where('harga_satuan', '>', 0)->update(['harga_tersedia' => true]);

        Schema::table('reseps', function (Blueprint $table) {
            $table->unique(['id_menu', 'id_bahan']);
        });

        Schema::table('pesanans', function (Blueprint $table) {
            $table->string('status')->default('baru')->after('total_harga');
            $table->unsignedTinyInteger('nomor_meja')->nullable()->after('status');
            $table->string('metode_pembayaran')->nullable()->after('nomor_meja');
            $table->decimal('subtotal', 10, 2)->default(0)->after('metode_pembayaran');
            $table->decimal('service', 10, 2)->default(0)->after('subtotal');
            $table->decimal('pajak', 10, 2)->default(0)->after('service');
            $table->string('sumber')->default('kasir')->after('pajak');
        });

        Schema::table('detail_pesanans', function (Blueprint $table) {
            $table->string('nama_menu')->nullable()->after('id_menu');
            $table->decimal('harga_satuan', 10, 2)->default(0)->after('jumlah');
        });

        Schema::table('stok_masuks', function (Blueprint $table) {
            $table->date('tanggal')->nullable()->after('id_bahan');
        });

        Schema::create('pesanan_bahans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pesanan_id')->constrained('pesanans')->cascadeOnDelete();
            $table->unsignedBigInteger('id_bahan');
            $table->decimal('jumlah', 10, 2);
            $table->timestamps();
            $table->foreign('id_bahan')->references('id_bahan')->on('bahans')->restrictOnDelete();
            $table->unique(['pesanan_id', 'id_bahan']);
        });

        Schema::create('api_tokens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->char('token_hash', 64)->unique();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
        });

        foreach (DB::table('menus')->get() as $menu) {
            $recipes = DB::table('reseps')->where('id_menu', $menu->id_menu)->get();
            $available = (bool) $menu->status_aktif && $recipes->isNotEmpty();
            foreach ($recipes as $recipe) {
                $bahan = DB::table('bahans')->where('id_bahan', $recipe->id_bahan)->first();
                if (! $bahan || (float) $bahan->stok - (float) $bahan->stok_direservasi < (float) $recipe->takaran) {
                    $available = false;
                    break;
                }
            }
            DB::table('menus')->where('id_menu', $menu->id_menu)->update([
                'status_ketersediaan' => $available ? 'tersedia' : 'habis',
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('api_tokens');
        Schema::dropIfExists('pesanan_bahans');

        Schema::table('stok_masuks', function (Blueprint $table) {
            $table->dropColumn('tanggal');
        });

        Schema::table('detail_pesanans', function (Blueprint $table) {
            $table->dropColumn(['nama_menu', 'harga_satuan']);
        });

        Schema::table('pesanans', function (Blueprint $table) {
            $table->dropColumn([
                'status', 'nomor_meja', 'metode_pembayaran', 'subtotal',
                'service', 'pajak', 'sumber',
            ]);
        });

        Schema::table('reseps', function (Blueprint $table) {
            $table->dropUnique(['id_menu', 'id_bahan']);
        });

        Schema::table('bahans', function (Blueprint $table) {
            $table->dropUnique(['nama_normalized']);
            $table->dropColumn(['nama_normalized', 'stok_direservasi', 'harga_tersedia']);
            $table->enum('satuan_dasar', ['pcs', 'kg', 'g'])->change();
        });
    }
};
