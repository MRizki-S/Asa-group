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
        Schema::create('legal_sertifikat_histories', function (Blueprint $table) {
            $table->id();
            // Sengaja tanpa foreign key cascade delete agar riwayat tetap permanen
            // meskipun master sertifikat dihapus (soft delete).
            $table->unsignedBigInteger('sertifikat_id')->index('idx_legal_hist_sertif');
            $table->unsignedBigInteger('order_id')->nullable()->index('idx_legal_hist_order');
            $table->enum('jenis_aksi', ['create', 'import', 'update', 'order_update', 'delete']);

            $table->string('status_sertif_lama', 50)->nullable();
            $table->string('status_sertif_baru', 50)->nullable();
            $table->string('status_tebus_lama', 50)->nullable();
            $table->string('status_tebus_baru', 50)->nullable();
            $table->string('status_pengambilan_lama', 50)->nullable();
            $table->string('status_pengambilan_baru', 50)->nullable();

            $table->string('jenis_sertifikat', 50);
            $table->string('nama_sertifikat', 255);
            $table->string('nomor_hgb_nibel', 255)->nullable();
            $table->string('luas_bidang', 100)->nullable();
            $table->string('status_penjualan', 50);
            $table->text('keterangan')->nullable();
            $table->json('changed_fields')->nullable();

            $table->foreignId('changed_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['sertifikat_id', 'created_at'], 'idx_legal_hist_sertif_created');
            $table->index('jenis_aksi', 'idx_legal_hist_aksi');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('legal_sertifikat_histories');
    }
};
