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
        Schema::create('pembangunan_unit_vendor_orders', function (Blueprint $table) {
            $table->id();
            $table->string('nomor_pengajuan', 100)->unique();
            $table->foreignId('pembangunan_unit_id')
                ->constrained('pembangunan_unit')
                ->cascadeOnDelete();
            $table->foreignId('pembangunan_unit_qc_id')
                ->constrained('pembangunan_unit_qc')
                ->cascadeOnDelete();
            $table->date('tanggal');
            $table->enum('status', ['diproses', 'selesai', 'ditolak'])->default('diproses');
            $table->text('catatan')->nullable();
            $table->text('alasan_tolak')->nullable();
            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->foreignId('acc_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->dateTime('tanggal_acc')->nullable();
            $table->timestamps();

            $table->index(['pembangunan_unit_id', 'pembangunan_unit_qc_id'], 'idx_pu_vendor_unit_qc');
            $table->index('status');
            $table->index('tanggal');
        });

        Schema::create('pembangunan_unit_vendor_order_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vendor_order_id')
                ->constrained('pembangunan_unit_vendor_orders')
                ->cascadeOnDelete();
            $table->string('pekerjaan', 255);
            $table->string('nama_vendor', 255)->nullable();
            $table->decimal('nominal', 18, 2)->default(0);
            $table->string('keterangan', 500)->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pembangunan_unit_vendor_order_details');
        Schema::dropIfExists('pembangunan_unit_vendor_orders');
    }
};
