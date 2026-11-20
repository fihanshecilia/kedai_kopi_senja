<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $ordersWithUsers = DB::table('pesanans')->whereNotNull('user_id')->count();
        $ordersWithTableNumbers = DB::table('pesanans')->whereNotNull('nomor_meja')->count();

        if ($ordersWithUsers > 0 || $ordersWithTableNumbers > 0) {
            throw new RuntimeException(
                'Customer order metadata exists; preserve or remove it explicitly before applying this migration.'
            );
        }

        Schema::table('pesanans', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->dropColumn(['user_id', 'nomor_meja']);
        });
    }

    public function down(): void
    {
        Schema::table('pesanans', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedTinyInteger('nomor_meja')->nullable();
        });
    }
};
