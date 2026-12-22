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
        Schema::create('legal_order_sertifikat', function (Blueprint $table) {
            $table->id();
            $table->string('nomor_order', 100)->unique();
            $table->foreignId('ubs_id')
                ->constrained('ubs')
                ->restrictOnDelete();
            $table->foreignId('sertifikat_id')
                ->constrained('legal_sertifikat')
                ->restrictOnDelete();
            $table->text('keperluan');
            $table->date('target_tanggal');
            $table->enum('status', ['menunggu_konfirmasi', 'diproses', 'selesai'])
                ->default('menunggu_konfirmasi');
            $table->foreignId('diminta_oleh')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->foreignId('dikonfirmasi_oleh')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->dateTime('dikonfirmasi_at')->nullable();
            $table->foreignId('diselesaikan_oleh')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->dateTime('diselesaikan_at')->nullable();
            $table->timestamps();

            $table->index(['ubs_id', 'status'], 'idx_legal_order_ubs_status');
            $table->index('sertifikat_id', 'idx_legal_order_sertifikat');
            $table->index('target_tanggal', 'idx_legal_order_target_tgl');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('legal_order_sertifikat');
    }
};
