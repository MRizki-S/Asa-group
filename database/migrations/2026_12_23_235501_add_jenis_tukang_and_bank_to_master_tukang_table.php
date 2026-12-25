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
        if (Schema::hasTable('master_tukang')) {
            Schema::table('master_tukang', function (Blueprint $table) {
                if (!Schema::hasColumn('master_tukang', 'jenis_tukang')) {
                    $table->enum('jenis_tukang', ['harian', 'borongan'])
                        ->default('harian')
                        ->after('nama_tukang');
                    $table->index('jenis_tukang');
                }

                if (!Schema::hasColumn('master_tukang', 'nama_bank')) {
                    $table->string('nama_bank')->nullable()->after('jam_kerja_default');
                }

                if (!Schema::hasColumn('master_tukang', 'nomor_rekening')) {
                    $table->string('nomor_rekening')->nullable()->after('nama_bank');
                }

                if (!Schema::hasColumn('master_tukang', 'atas_nama_rekening')) {
                    $table->string('atas_nama_rekening')->nullable()->after('nomor_rekening');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('master_tukang')) {
            Schema::table('master_tukang', function (Blueprint $table) {
                if (Schema::hasColumn('master_tukang', 'jenis_tukang')) {
                    $table->dropIndex(['jenis_tukang']);
                    $table->dropColumn('jenis_tukang');
                }

                $cols = array_filter([
                    Schema::hasColumn('master_tukang', 'nama_bank') ? 'nama_bank' : null,
                    Schema::hasColumn('master_tukang', 'nomor_rekening') ? 'nomor_rekening' : null,
                    Schema::hasColumn('master_tukang', 'atas_nama_rekening') ? 'atas_nama_rekening' : null,
                ]);

                if (!empty($cols)) {
                    $table->dropColumn($cols);
                }
            });
        }
    }
};
