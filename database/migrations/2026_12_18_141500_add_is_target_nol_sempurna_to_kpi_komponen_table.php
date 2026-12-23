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
        Schema::table('kpi_komponen', function (Blueprint $table) {
            $table->boolean('is_target_nol_sempurna')->default(false)->after('tipe_perhitungan');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('kpi_komponen', function (Blueprint $table) {
            $table->dropColumn('is_target_nol_sempurna');
        });
    }
};
