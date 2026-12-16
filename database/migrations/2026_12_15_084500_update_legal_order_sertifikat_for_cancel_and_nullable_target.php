<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::statement("ALTER TABLE `legal_order_sertifikat` MODIFY COLUMN `status` ENUM('menunggu_konfirmasi', 'diproses', 'selesai', 'dibatalkan') NOT NULL DEFAULT 'menunggu_konfirmasi'");

        Schema::table('legal_order_sertifikat', function (Blueprint $table) {
            $table->date('target_tanggal')->nullable()->change();
            $table->text('alasan_batal')->nullable()->after('keperluan');
            $table->foreignId('dibatalkan_oleh')
                ->nullable()
                ->after('diselesaikan_at')
                ->constrained('users')
                ->nullOnDelete();
            $table->dateTime('dibatalkan_at')->nullable()->after('dibatalkan_oleh');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('legal_order_sertifikat', function (Blueprint $table) {
            $table->dropConstrainedForeignId('dibatalkan_oleh');
            $table->dropColumn(['alasan_batal', 'dibatalkan_at']);
            $table->date('target_tanggal')->nullable(false)->change();
        });

        DB::statement("ALTER TABLE `legal_order_sertifikat` MODIFY COLUMN `status` ENUM('menunggu_konfirmasi', 'diproses', 'selesai') NOT NULL DEFAULT 'menunggu_konfirmasi'");
    }
};
