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
        Schema::create('pengajuan_upah_mingguan', function (Blueprint $table) {
            $table->id();

            $table->string('nomor_pengajuan')->unique();

            $table->date('tanggal_pengajuan');
            $table->date('periode_mulai');
            $table->date('periode_selesai');

            $table->enum('status', [
                'draft',
                'menunggu_manager',
                'menunggu_akuntan',
                'disetujui',
                'ditolak',
            ])->default('draft');

            $table->decimal('total_harian_abm', 15, 2)->default(0);
            $table->decimal('total_harian_mangoon', 15, 2)->default(0);
            $table->decimal('total_borongan', 15, 2)->default(0);
            $table->decimal('grand_total', 15, 2)->default(0);

            $table->text('catatan')->nullable();
            $table->text('alasan_penolakan')->nullable();

            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->foreignId('approved_manager_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_manager_at')->nullable();
            $table->foreignId('approved_akuntan_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_akuntan_at')->nullable();
            $table->foreignId('rejected_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('rejected_at')->nullable();

            $table->timestamps();

            $table->index('status');
            $table->index('tanggal_pengajuan');
            $table->index(['periode_mulai', 'periode_selesai']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pengajuan_upah_mingguan');
    }
};
