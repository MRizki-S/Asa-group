<?php

namespace App\Console\Commands;

use App\Models\MasterBarang;
use App\Models\MasterQcUrutan;
use App\Models\MasterRapBahan;
use App\Models\PembangunanUnit;
use App\Models\PembangunanUnitQc;
use App\Models\PembangunanUnitRapBahan;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SyncTriplekRapCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'rap:sync-triplek-8mm {--qty=2.00 : Jumlah kebutuhan standar baru}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Update RAP Triplek 8mm (BRG-0223) di Master QC dan sinkronkan ke unit pembangunan berstatus proses';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $newQty = (float) $this->option('qty');
        $this->info("=== Memulai Sinkronisasi RAP Triplek 8mm (Qty Target: {$newQty} lembar) ===");

        // 1. Cari Master Barang BRG-0223
        $barang = MasterBarang::where('kode_barang', 'BRG-0223')->first();
        if (!$barang) {
            $barang = MasterBarang::where('nama_barang', 'like', '%Triplek 8mm%')->first();
        }

        if (!$barang) {
            $this->error("Master Barang Triplek 8mm (BRG-0223) tidak ditemukan!");
            return 1;
        }

        $this->line("Ditemukan Barang: [{$barang->kode_barang}] {$barang->nama_barang} (ID: {$barang->id})");

        // 2. Cari Master QC Urutan "Pekerjaan dinding & struktur"
        $qcUrutan = MasterQcUrutan::where('nama_qc', 'like', '%dinding%')->first();
        if (!$qcUrutan) {
            $this->error("Master QC Urutan 'Pekerjaan dinding & struktur' tidak ditemukan!");
            return 1;
        }

        $this->line("Ditemukan Master QC: {$qcUrutan->nama_qc} (ID: {$qcUrutan->id})");

        DB::beginTransaction();
        try {
            // 3. Update MasterRapBahan
            $masterRaps = MasterRapBahan::where('master_barang_id', $barang->id)
                ->where('master_qc_urutan_id', $qcUrutan->id)
                ->get();

            if ($masterRaps->isEmpty()) {
                $this->warn("MasterRapBahan tidak ditemukan, membuat data baru...");
                $masterRap = MasterRapBahan::create([
                    'type_id' => 1,
                    'master_qc_container_id' => $qcUrutan->master_qc_container_id,
                    'master_qc_urutan_id' => $qcUrutan->id,
                    'master_barang_id' => $barang->id,
                    'master_satuan_id' => $barang->base_unit_id ?? 5,
                    'jumlah_kebutuhan_standar' => $newQty,
                ]);
                $this->info("✓ MasterRapBahan ID {$masterRap->id} dibuat dengan Qty: {$newQty}");
            } else {
                foreach ($masterRaps as $mRap) {
                    $oldQty = $mRap->jumlah_kebutuhan_standar;
                    $mRap->update(['jumlah_kebutuhan_standar' => $newQty]);
                    $this->info("✓ MasterRapBahan ID {$mRap->id} diupdate dari {$oldQty} -> {$newQty}");
                }
                $masterRap = $masterRaps->first();
            }

            // 4. Sinkronkan ke PembangunanUnit berstatus 'proses'
            $activeUnits = PembangunanUnit::with(['unit', 'pembangunanUnitQc'])
                ->where('status_pembangunan', 'proses')
                ->get();

            $this->line("\nMemproses {$activeUnits->count()} Pembangunan Unit berstatus 'proses'...");
            $updatedCount = 0;

            foreach ($activeUnits as $pu) {
                // Temukan QC dinding & struktur pada unit ini
                $targetQc = $pu->pembangunanUnitQc->first(function ($qc) use ($qcUrutan) {
                    return $qc->master_qc_urutan_id == $qcUrutan->id
                        || str_contains(strtolower($qc->nama_qc), 'dinding');
                });

                if (!$targetQc) {
                    $this->warn("  - Unit {$pu->unit?->nama_unit} (ID: {$pu->id}) tidak memiliki QC dinding, lewati.");
                    continue;
                }

                $puRap = PembangunanUnitRapBahan::where('pembangunan_unit_id', $pu->id)
                    ->where('pembangunan_unit_qc_id', $targetQc->id)
                    ->where('barang_id', $barang->id)
                    ->first();

                if ($puRap) {
                    $oldQty = $puRap->jumlah_standar;
                    $puRap->update([
                        'jumlah_standar' => $newQty,
                        'master_rap_bahan_id' => $masterRap->id,
                    ]);
                    $this->line("  ✓ Unit {$pu->unit?->nama_unit} (QC: {$targetQc->nama_qc}): RAP diupdate {$oldQty} -> {$newQty}");
                } else {
                    PembangunanUnitRapBahan::create([
                        'pembangunan_unit_id' => $pu->id,
                        'pembangunan_unit_qc_id' => $targetQc->id,
                        'master_rap_bahan_id' => $masterRap->id,
                        'barang_id' => $barang->id,
                        'nama_barang' => $barang->nama_barang,
                        'satuan_id' => $barang->base_unit_id ?? 5,
                        'satuan' => $barang->baseUnit?->nama ?? 'Lembar',
                        'jumlah_standar' => $newQty,
                    ]);
                    $this->line("  ✓ Unit {$pu->unit?->nama_unit} (QC: {$targetQc->nama_qc}): RAP ditambahkan dengan {$newQty}");
                }

                $updatedCount++;
            }

            DB::commit();
            $this->info("\n=== Selesai! Sebanyak {$updatedCount} unit proses berhasil disinkronkan ke {$newQty} lembar. ===");
            return 0;
        } catch (\Exception $e) {
            DB::rollBack();
            $this->error("Terjadi error: " . $e->getMessage());
            return 1;
        }
    }
}
