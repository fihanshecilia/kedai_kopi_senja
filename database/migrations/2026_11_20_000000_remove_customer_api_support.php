<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $customerAccounts = DB::table('users')->whereNotIn('role', ['manajer', 'kasir'])->count();
        $accountsWithPhone = DB::table('users')->whereNotNull('nomor_hp')->count();
        $accountsRequiringPasswordChange = DB::table('users')->where('must_change_password', true)->count();

        if ($customerAccounts > 0 || $accountsWithPhone > 0 || $accountsRequiringPasswordChange > 0) {
            throw new RuntimeException(
                'Customer account data exists; preserve or remove it explicitly before applying this migration.'
            );
        }

        Schema::dropIfExists('api_tokens');

        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['nomor_hp']);
            $table->dropColumn(['nomor_hp', 'must_change_password']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->enum('role', ['manajer', 'kasir'])->default('kasir')->change();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->enum('role', ['manajer', 'kasir', 'pelanggan'])->default('pelanggan')->change();
            $table->string('nomor_hp')->nullable()->unique()->after('username');
            $table->boolean('must_change_password')->default(false)->after('role');
        });

        Schema::create('api_tokens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->char('token_hash', 64)->unique();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
        });
    }
};
