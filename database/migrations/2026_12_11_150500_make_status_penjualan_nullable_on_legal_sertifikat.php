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
        Schema::table('legal_sertifikat', function (Blueprint $table) {
            $table->enum('status_penjualan', [
                'belum_terjual',
                'tidak_dijual',
                'terjual_cash_bertahap',
                'terjual_cash_keras',
                'terjual_kpr',
            ])->nullable()->default(null)->change();
        });

        Schema::table('legal_sertifikat_histories', function (Blueprint $table) {
            $table->string('status_penjualan', 50)->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('legal_sertifikat', function (Blueprint $table) {
            $table->enum('status_penjualan', [
                'belum_terjual',
                'tidak_dijual',
                'terjual_cash_bertahap',
                'terjual_cash_keras',
                'terjual_kpr',
            ])->default('belum_terjual')->change();
        });

        Schema::table('legal_sertifikat_histories', function (Blueprint $table) {
            $table->string('status_penjualan', 50)->nullable(false)->change();
        });
    }
};
