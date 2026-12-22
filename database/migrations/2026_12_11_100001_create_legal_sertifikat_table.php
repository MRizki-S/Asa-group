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
        Schema::create('legal_sertifikat', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ubs_id')
                ->constrained('ubs')
                ->restrictOnDelete();
            $table->enum('jenis_sertifikat', ['blok', 'lainnya'])->default('blok');
            $table->string('nama_sertifikat', 255);
            $table->string('nomor_hgb_nibel', 255)->nullable();
            $table->enum('status_sertif', ['agunan', 'ready', 'proses_bpn', 'belum_proses_bpn']);
            $table->string('luas_bidang', 100)->nullable();
            $table->enum('status_penjualan', [
                'belum_terjual',
                'tidak_dijual',
                'terjual_cash_bertahap',
                'terjual_cash_keras',
                'terjual_kpr',
            ])->default('belum_terjual');
            $table->text('keterangan')->nullable();
            $table->enum('status_tebus', [
                'belum_ditebus',
                'proses_tebus',
                'sudah_ditebus',
                'bpn',
                'sudah_diterima',
            ])->nullable();
            $table->enum('status_pengambilan', [
                'belum_diambil',
                'sudah_diambil',
                'sudah_diterima',
            ])->nullable();
            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->foreignId('updated_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['ubs_id', 'jenis_sertifikat'], 'idx_legal_sertif_ubs_jenis');
            $table->index('status_sertif', 'idx_legal_sertif_status');
            $table->index('status_penjualan', 'idx_legal_sertif_penjualan');
            $table->index('nama_sertifikat', 'idx_legal_sertif_nama');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('legal_sertifikat');
    }
};
