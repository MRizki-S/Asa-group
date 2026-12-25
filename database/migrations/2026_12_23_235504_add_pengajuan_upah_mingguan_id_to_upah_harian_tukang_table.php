<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('upah_harian_tukang') && !Schema::hasColumn('upah_harian_tukang', 'pengajuan_upah_mingguan_id')) {
            Schema::table('upah_harian_tukang', function (Blueprint $table) {
                $table->foreignId('pengajuan_upah_mingguan_id')
                    ->nullable()
                    ->after('id')
                    ->constrained('pengajuan_upah_mingguan')
                    ->nullOnDelete();

                $table->index('pengajuan_upah_mingguan_id');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('upah_harian_tukang') && Schema::hasColumn('upah_harian_tukang', 'pengajuan_upah_mingguan_id')) {
            Schema::table('upah_harian_tukang', function (Blueprint $table) {
                $table->dropConstrainedForeignId('pengajuan_upah_mingguan_id');
            });
        }
    }
};
