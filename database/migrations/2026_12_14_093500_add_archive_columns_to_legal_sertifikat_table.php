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
        Schema::table('legal_sertifikat', function (Blueprint $table) {
            $table->timestamp('archived_at')->nullable()->after('updated_by');
            $table->foreignId('archived_by')
                ->nullable()
                ->after('archived_at')
                ->constrained('users')
                ->nullOnDelete();

            $table->index(['ubs_id', 'archived_at'], 'idx_legal_sertif_ubs_archived');
        });

        DB::statement("ALTER TABLE `legal_sertifikat_histories` MODIFY COLUMN `jenis_aksi` ENUM('create', 'import', 'update', 'order_update', 'archive', 'unarchive', 'delete') NOT NULL");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement("ALTER TABLE `legal_sertifikat_histories` MODIFY COLUMN `jenis_aksi` ENUM('create', 'import', 'update', 'order_update', 'delete') NOT NULL");

        Schema::table('legal_sertifikat', function (Blueprint $table) {
            $table->dropIndex('idx_legal_sertif_ubs_archived');
            $table->dropConstrainedForeignId('archived_by');
            $table->dropColumn('archived_at');
        });
    }
};
