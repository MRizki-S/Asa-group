<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\MasterQcContainer;
use App\Models\PembangunanUnit;

class SyncQcBobotCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'qc:sync-bobot {container_id? : ID of the Master QC Container to sync (optional)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Sinkronkan bobot langkah QC dan tugas dari Master QC ke pembangunan unit aktif (status proses)';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $containerId = $this->argument('container_id');

        $query = MasterQcContainer::with(['urutan.tugas']);
        if ($containerId) {
            $query->where('id', $containerId);
        }

        $containers = $query->get();

        if ($containers->isEmpty()) {
            $this->error("Tidak ditemukan Master QC Container" . ($containerId ? " dengan ID {$containerId}." : "."));
            return 1;
        }

        $this->info("Memulai sinkronisasi bobot untuk {$containers->count()} Master QC Container...");

        $totalUnitsSynced = 0;

        foreach ($containers as $container) {
            $activePembangunans = PembangunanUnit::where('qc_container_id', $container->id)
                ->whereNotIn('status_pembangunan', ['selesai', 'selesai dengan catatan'])
                ->with(['pembangunanUnitQc.pembangunanUnitQcTask', 'unit'])
                ->get();

            $this->line("Container [{$container->id}] {$container->nama_container}: {$activePembangunans->count()} unit aktif ditemukan.");

            foreach ($activePembangunans as $pembangunan) {
                foreach ($container->urutan as $urutan) {
                    $unitQc = $pembangunan->pembangunanUnitQc
                        ->where('is_servis', false)
                        ->first(function ($q) use ($urutan) {
                            return $q->master_qc_urutan_id == $urutan->id || $q->qc_urutan_ke == $urutan->qc_ke;
                        });

                    if ($unitQc) {
                        $unitQc->update([
                            'bobot' => $urutan->bobot,
                            'master_qc_urutan_id' => $urutan->id,
                        ]);

                        $unitTasks = $unitQc->pembangunanUnitQcTask;
                        $usedUnitTaskIds = [];
                        $matchedMasterIds = [];

                        // 1. Pass pertama: cocokkan berdasarkan nama tugas yang persis
                        foreach ($urutan->tugas as $tugasMaster) {
                            $matched = $unitTasks->first(function ($ut) use ($tugasMaster, $usedUnitTaskIds) {
                                return !in_array($ut->id, $usedUnitTaskIds) && strcasecmp(trim($ut->tugas), trim($tugasMaster->tugas)) === 0;
                            });

                            if ($matched) {
                                $matched->update(['bobot' => $tugasMaster->bobot]);
                                $usedUnitTaskIds[] = $matched->id;
                                $matchedMasterIds[] = $tugasMaster->id;
                            }
                        }

                        // 2. Pass kedua: untuk task unit yang belum cocok nama, pasangkan berurutan dengan master task yang tersisa
                        $remainingMasterTasks = $urutan->tugas->whereNotIn('id', $matchedMasterIds)->values();
                        $remainingUnitTasks = $unitTasks->whereNotIn('id', $usedUnitTaskIds)->values();

                        foreach ($remainingUnitTasks as $k => $remUnitTask) {
                            if (isset($remainingMasterTasks[$k])) {
                                $remUnitTask->update(['bobot' => $remainingMasterTasks[$k]->bobot]);
                                $usedUnitTaskIds[] = $remUnitTask->id;
                            }
                        }
                    }
                }

                $pembangunan->refresh();
                $unitNama = $pembangunan->unit->nama_unit ?? "ID {$pembangunan->id}";
                $this->line("  ✓ Unit {$unitNama} disinkronkan. Total progres baru: {$pembangunan->total_progres}%");
                $totalUnitsSynced++;
            }
        }

        $this->info("Sinkronisasi selesai! Total {$totalUnitsSynced} pembangunan unit aktif telah diperbarui.");
        return 0;
    }
}
