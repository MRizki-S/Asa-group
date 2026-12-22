<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Tambah kolom bobot pada master_qc_urutan
        if (Schema::hasTable('master_qc_urutan') && !Schema::hasColumn('master_qc_urutan', 'bobot')) {
            Schema::table('master_qc_urutan', function (Blueprint $table) {
                $table->decimal('bobot', 5, 2)->default(0.00)->after('nama_qc');
            });
        }

        // 2. Tambah kolom bobot pada master_qc_tugas
        if (Schema::hasTable('master_qc_tugas') && !Schema::hasColumn('master_qc_tugas', 'bobot')) {
            Schema::table('master_qc_tugas', function (Blueprint $table) {
                $table->decimal('bobot', 5, 2)->default(0.00)->after('tugas');
            });
        }

        // 3. Tambah kolom bobot pada pembangunan_unit_qc
        if (Schema::hasTable('pembangunan_unit_qc') && !Schema::hasColumn('pembangunan_unit_qc', 'bobot')) {
            Schema::table('pembangunan_unit_qc', function (Blueprint $table) {
                $table->decimal('bobot', 5, 2)->default(0.00)->after('nama_qc');
            });
        }

        // 4. Tambah kolom bobot pada pembangunan_unit_qc_task
        if (Schema::hasTable('pembangunan_unit_qc_task') && !Schema::hasColumn('pembangunan_unit_qc_task', 'bobot')) {
            Schema::table('pembangunan_unit_qc_task', function (Blueprint $table) {
                $table->decimal('bobot', 5, 2)->default(0.00)->after('tugas');
            });
        }

        // 5. Isi data bobot awal (default bagi rata) untuk data yang sudah ada
        // A. master_qc_urutan
        $containers = DB::table('master_qc_container')->pluck('id')->all();
        foreach ($containers as $cId) {
            $urutans = DB::table('master_qc_urutan')->where('master_qc_container_id', $cId)->get();
            $count = $urutans->count();
            if ($count > 0) {
                $defaultBobot = round(100 / $count, 2);
                DB::table('master_qc_urutan')
                    ->where('master_qc_container_id', $cId)
                    ->update(['bobot' => $defaultBobot]);
            }

            // B. master_qc_tugas
            foreach ($urutans as $u) {
                $taskCount = DB::table('master_qc_tugas')->where('master_qc_urutan_id', $u->id)->count();
                if ($taskCount > 0) {
                    $defaultTaskBobot = round(100 / $taskCount, 2);
                    DB::table('master_qc_tugas')
                        ->where('master_qc_urutan_id', $u->id)
                        ->update(['bobot' => $defaultTaskBobot]);
                }
            }
        }

        // C. pembangunan_unit_qc
        $pembangunans = DB::table('pembangunan_unit')->pluck('id')->all();
        foreach ($pembangunans as $pId) {
            $qcs = DB::table('pembangunan_unit_qc')
                ->where('pembangunan_unit_id', $pId)
                ->where('is_servis', 0)
                ->get();
            $qcCount = $qcs->count();
            if ($qcCount > 0) {
                $defaultQcBobot = round(100 / $qcCount, 2);
                DB::table('pembangunan_unit_qc')
                    ->where('pembangunan_unit_id', $pId)
                    ->where('is_servis', 0)
                    ->update(['bobot' => $defaultQcBobot]);
            }

            // D. pembangunan_unit_qc_task
            foreach ($qcs as $q) {
                $tCount = DB::table('pembangunan_unit_qc_task')->where('pembangunan_unit_qc_id', $q->id)->count();
                if ($tCount > 0) {
                    $defaultTTaskBobot = round(100 / $tCount, 2);
                    DB::table('pembangunan_unit_qc_task')
                        ->where('pembangunan_unit_qc_id', $q->id)
                        ->update(['bobot' => $defaultTTaskBobot]);
                }
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('pembangunan_unit_qc_task') && Schema::hasColumn('pembangunan_unit_qc_task', 'bobot')) {
            Schema::table('pembangunan_unit_qc_task', function (Blueprint $table) {
                $table->dropColumn('bobot');
            });
        }

        if (Schema::hasTable('pembangunan_unit_qc') && Schema::hasColumn('pembangunan_unit_qc', 'bobot')) {
            Schema::table('pembangunan_unit_qc', function (Blueprint $table) {
                $table->dropColumn('bobot');
            });
        }

        if (Schema::hasTable('master_qc_tugas') && Schema::hasColumn('master_qc_tugas', 'bobot')) {
            Schema::table('master_qc_tugas', function (Blueprint $table) {
                $table->dropColumn('bobot');
            });
        }

        if (Schema::hasTable('master_qc_urutan') && Schema::hasColumn('master_qc_urutan', 'bobot')) {
            Schema::table('master_qc_urutan', function (Blueprint $table) {
                $table->dropColumn('bobot');
            });
        }
    }
};
