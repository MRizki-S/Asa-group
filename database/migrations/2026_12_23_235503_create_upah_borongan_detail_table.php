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
        Schema::create('upah_borongan_detail', function (Blueprint $table) {
            $table->id();

            $table->foreignId('pengajuan_upah_id')
                ->constrained('pengajuan_upah_mingguan')
                ->cascadeOnDelete();

            $table->foreignId('tukang_id')
                ->constrained('master_tukang')
                ->restrictOnDelete();

            $table->foreignId('pembangunan_unit_id')
                ->nullable()
                ->constrained('pembangunan_unit')
                ->nullOnDelete();

            $table->foreignId('pembangunan_unit_qc_id')
                ->nullable()
                ->constrained('pembangunan_unit_qc')
                ->nullOnDelete();

            $table->unsignedInteger('qc_urutan_ke')->nullable();

            $table->string('pekerjaan');
            $table->string('blok');
            $table->text('keterangan')->nullable();

            $table->enum('tipe_progres', ['persen', 'angka_biasa'])->default('persen');
            $table->decimal('progres', 10, 2);
            $table->decimal('nominal', 15, 2);
            $table->decimal('jumlah', 15, 2);

            $table->string('lembur_blok')->nullable();
            $table->decimal('lembur_nominal', 15, 2)->default(0);

            $table->decimal('kasbon', 15, 2)->default(0);

            $table->decimal('sisa_upah', 15, 2);

            $table->text('ttd_transfer')->nullable();

            $table->timestamps();

            $table->index('pengajuan_upah_id');
            $table->index('tukang_id');
            $table->index('pembangunan_unit_id');
            $table->index('pembangunan_unit_qc_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('upah_borongan_detail');
    }
};
