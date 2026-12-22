<?php

namespace App\Http\Controllers\Produksi;

use App\Http\Controllers\Controller;
use App\Models\MasterBarang;
use App\Models\MasterQcContainer;
use App\Models\MasterQcTugas;
use App\Models\MasterQcUrutan;
use App\Models\MasterRapBahan;
use App\Models\MasterRapUpah;
use App\Models\MasterSatuan;
use App\Models\MasterUpah;
use App\Models\Type;
use App\Models\PembangunanUnit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class MasterQcRapController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        // Mulai query dengan relasi type & urutan
        $query = MasterQcContainer::with(['type:id,nama_type,slug', 'urutan'])->latest('created_at');

        // ===== Filter Tahap (slug) =====
        if ($request->filled('typeFil')) {
            $slugTahap = $request->input('typeFil');
            $query->whereHas('type', function ($q) use ($slugTahap) {
                $q->where('slug', $slugTahap);
            });
        }

        // Ambil data setelah filter (atau semua jika tanpa filter)
        $allQcContainer = $query->get();

        $allType = Type::all();

        $typeSlug = $request->query('typeFil');
        return view('produksi.master-qc-rap.index', [
            'allQcContainer' => $allQcContainer,
            'typeSlug' => $typeSlug,
            'allType' => $allType,
            'breadcrumbs' => [['label' => 'Master Qc Rap', 'url' => route('produksi.masterQcRap.index')]],
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $allType = Type::all();
        $allUpah = MasterUpah::all();
        $allBarang = MasterBarang::with('satuanKonversi.satuan')->get();
        $allSatuan = MasterSatuan::all();

        return view('produksi.master-qc-rap.create', [
            'breadcrumbs' => [['label' => 'Master Qc Rap', 'url' => route('produksi.masterQcRap.index')], ['label' => 'Tambah Qc Rap', 'url' => route('produksi.masterQcRap.create')]],
            'allType' => $allType,
            'allUpah' => $allUpah,
            'allBarang' => $allBarang,
            'allSatuan' => $allSatuan,
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'type_id' => 'required|exists:type,id',
            'nama_container' => 'required|string|max:255',
            'qc' => 'nullable|array',
            'qc.*.qc_ke' => 'required_with:qc|integer',
            'qc.*.nama_qc' => 'required_with:qc|string',
            'qc.*.bobot' => 'nullable|numeric|min:0|max:100',
            'qc.*.tugas' => 'nullable|array',
            'bahan' => 'nullable|array',
            'upah' => 'nullable|array',
        ]);

        $bobotError = $this->validateBobot($request);
        if ($bobotError) {
            return back()->withInput()->withErrors(['error' => $bobotError]);
        }

        try {
            DB::beginTransaction();

            $container = MasterQcContainer::create([
                'type_id' => $request->type_id,
                'nama_container' => $request->nama_container,
            ]);

            $urutanIds = [];
            if ($request->has('qc') && is_array($request->qc)) {
                $countQc = count($request->qc);
                $defaultQcBobot = $countQc > 0 ? round(100 / $countQc, 2) : 0;

                foreach ($request->qc as $index => $qcItem) {
                    $bobotQc = isset($qcItem['bobot']) && $qcItem['bobot'] !== ''
                        ? (float) $qcItem['bobot']
                        : $defaultQcBobot;

                    $urutan = MasterQcUrutan::create([
                        'master_qc_container_id' => $container->id,
                        'qc_ke' => $qcItem['qc_ke'],
                        'nama_qc' => $qcItem['nama_qc'],
                        'bobot' => $bobotQc,
                    ]);

                    if (isset($qcItem['tugas']) && is_array($qcItem['tugas'])) {
                        $tasksFiltered = [];
                        foreach ($qcItem['tugas'] as $tItem) {
                            $desc = is_array($tItem) ? ($tItem['tugas'] ?? '') : $tItem;
                            if (!empty(trim($desc))) {
                                $tasksFiltered[] = $tItem;
                            }
                        }

                        $countTasks = count($tasksFiltered);
                        $defaultTaskBobot = $countTasks > 0 ? round(100 / $countTasks, 2) : 0;

                        foreach ($tasksFiltered as $tItem) {
                            $deskripsi = is_array($tItem) ? ($tItem['tugas'] ?? '') : $tItem;
                            $bobotTask = is_array($tItem) && isset($tItem['bobot']) && $tItem['bobot'] !== ''
                                ? (float) $tItem['bobot']
                                : $defaultTaskBobot;

                            MasterQcTugas::create([
                                'master_qc_urutan_id' => $urutan->id,
                                'tugas' => $deskripsi,
                                'bobot' => $bobotTask,
                            ]);
                        }
                    }

                    $urutanIds[$index] = $urutan->id;
                }
            }

            if ($request->has('bahan')) {
                foreach ($request->bahan as $b) {
                    $targetUrutanId = $urutanIds[$b['urutan_idx']] ?? null;
                    MasterRapBahan::create([
                        'type_id' => $request->type_id,
                        'master_barang_id' => $b['barang_id'],
                        'master_qc_container_id' => $container->id,
                        'master_qc_urutan_id' => $targetUrutanId,
                        'jumlah_kebutuhan_standar' => $b['jumlah_kebutuhan_standar'],
                        'master_satuan_id' => $b['satuan_id'],
                    ]);
                }
            }

            if ($request->has('upah')) {
                foreach ($request->upah as $u) {
                    $targetUrutanId = $urutanIds[$u['urutan_idx']] ?? null;

                    MasterRapUpah::create([
                        'type_id' => $request->type_id,
                        'master_qc_container_id' => $container->id,
                        'master_qc_urutan_id' => $targetUrutanId,
                        'master_upah_id' => $u['master_upah_id'],
                        'nominal_standar' => $u['nominal_standar'],
                    ]);
                }
            }

            DB::commit();

            return redirect()->route('produksi.masterQcRap.index')->with('success', 'Data Container berhasil disimpan!');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()
                ->withInput()
                ->withErrors(['error' => 'Gagal: ' . $e->getMessage()]);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $container = MasterQcContainer::with(['type', 'urutan.tugas', 'rapBahan.urutan', 'rapBahan.barang', 'rapBahan.satuan', 'rapUpah.urutan', 'rapUpah.masterUpah'])->findOrFail($id);

        return view('produksi.master-qc-rap.detail', [
            'container' => $container,
            'breadcrumbs' => [['label' => 'Master Qc Rap', 'url' => route('produksi.masterQcRap.index')], ['label' => 'Detail', 'url' => route('produksi.masterQcRap.show', $id)]],
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        $container = MasterQcContainer::with(['urutan.tugas', 'rapBahan', 'rapUpah'])->findOrFail($id);
        $allType = Type::all();
        $allUpah = MasterUpah::all();

        $allBarang = MasterBarang::with('satuanKonversi.satuan')->get();
        $allSatuan = MasterSatuan::all();

        $breadcrumbs = [['label' => 'Master Qc Rap', 'url' => route('produksi.masterQcRap.index')], ['label' => 'Edit Qc Rap', 'url' => route('produksi.masterQcRap.edit', $id)]];

        return view('produksi.master-qc-rap.edit', compact('breadcrumbs', 'container', 'allType', 'allUpah', 'allBarang', 'allSatuan'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        $request->validate([
            'type_id' => 'required|exists:type,id',
            'nama_container' => 'required|string|max:255',
            'qc' => 'nullable|array',
            'qc.*.qc_ke' => 'required_with:qc|integer',
            'qc.*.nama_qc' => 'required_with:qc|string',
            'qc.*.bobot' => 'nullable|numeric|min:0|max:100',
            'bahan' => 'nullable|array',
            'upah' => 'nullable|array',
        ]);

        $bobotError = $this->validateBobot($request);
        if ($bobotError) {
            return back()->withInput()->withErrors(['error' => $bobotError]);
        }

        try {
            DB::beginTransaction();

            $container = MasterQcContainer::findOrFail($id);

            $container->update([
                'type_id' => $request->type_id,
                'nama_container' => $request->nama_container,
            ]);

            foreach ($container->urutan as $oldUrutan) {
                $oldUrutan->tugas()->delete();
            }
            $container->urutan()->delete();
            $container->rapBahan()->delete();
            $container->rapUpah()->delete();

            $urutanIdsMap = [];

            if ($request->has('qc') && is_array($request->qc)) {
                $countQc = count($request->qc);
                $defaultQcBobot = $countQc > 0 ? round(100 / $countQc, 2) : 0;

                foreach ($request->qc as $index => $qcItem) {
                    $bobotQc = isset($qcItem['bobot']) && $qcItem['bobot'] !== ''
                        ? (float) $qcItem['bobot']
                        : $defaultQcBobot;

                    $urutan = MasterQcUrutan::create([
                        'master_qc_container_id' => $container->id,
                        'qc_ke' => $qcItem['qc_ke'],
                        'nama_qc' => $qcItem['nama_qc'],
                        'bobot' => $bobotQc,
                    ]);

                    $urutanIdsMap[$index] = $urutan->id;

                    if (isset($qcItem['tugas']) && is_array($qcItem['tugas'])) {
                        $tasksFiltered = [];
                        foreach ($qcItem['tugas'] as $tItem) {
                            $desc = is_array($tItem) ? ($tItem['tugas'] ?? '') : $tItem;
                            if (!empty(trim($desc))) {
                                $tasksFiltered[] = $tItem;
                            }
                        }

                        $countTasks = count($tasksFiltered);
                        $defaultTaskBobot = $countTasks > 0 ? round(100 / $countTasks, 2) : 0;

                        foreach ($tasksFiltered as $tItem) {
                            $deskripsi = is_array($tItem) ? ($tItem['tugas'] ?? '') : $tItem;
                            $bobotTask = is_array($tItem) && isset($tItem['bobot']) && $tItem['bobot'] !== ''
                                ? (float) $tItem['bobot']
                                : $defaultTaskBobot;

                            MasterQcTugas::create([
                                'master_qc_urutan_id' => $urutan->id,
                                'tugas' => $deskripsi,
                                'bobot' => $bobotTask,
                            ]);
                        }
                    }
                }
            }

            if ($request->has('bahan') && is_array($request->bahan)) {
                foreach ($request->bahan as $bahanItem) {
                    $newUrutanId = $urutanIdsMap[$bahanItem['urutan_idx']] ?? null;

                    if ($newUrutanId) {
                        MasterRapBahan::create([
                            'type_id' => $request->type_id,
                            'master_qc_container_id' => $container->id,
                            'master_qc_urutan_id' => $newUrutanId,
                            'master_barang_id' => $bahanItem['barang_id'] ?? 1,
                            'jumlah_kebutuhan_standar' => $bahanItem['jumlah_kebutuhan_standar'],
                            'master_satuan_id' => $bahanItem['satuan_id'],
                        ]);
                    }
                }
            }

            if ($request->has('upah') && is_array($request->upah)) {
                foreach ($request->upah as $upahItem) {
                    $newUrutanId = $urutanIdsMap[$upahItem['urutan_idx']] ?? null;

                    if ($newUrutanId) {
                        MasterRapUpah::create([
                            'type_id' => $request->type_id,
                            'master_qc_container_id' => $container->id,
                            'master_qc_urutan_id' => $newUrutanId,
                            'master_upah_id' => $upahItem['master_upah_id'],
                            'nominal_standar' => $upahItem['nominal_standar'],
                        ]);
                    }
                }
            }

            $syncedCount = 0;
            if ($request->boolean('sync_pembangunan_unit')) {
                $syncedCount = $this->syncBobotToActiveUnits($container->id);
            }

            DB::commit();

            $msg = 'Data Master Berhasil Diperbarui!';
            if ($syncedCount > 0) {
                $msg .= " Bobot juga telah disinkronkan ke {$syncedCount} pembangunan unit yang aktif.";
            }

            return redirect()->route('produksi.masterQcRap.index')->with('success', $msg);
        } catch (\Exception $e) {
            DB::rollBack();
            return back()
                ->withInput()
                ->withErrors(['error' => 'Gagal Update: ' . $e->getMessage()]);
        }
    }

    /**
     * Sinkronkan bobot langkah QC dan tugas ke pembangunan_unit yang sedang berjalan (status 'proses')
     */
    public function syncBobot(Request $request, $id)
    {
        try {
            $count = $this->syncBobotToActiveUnits($id);
            return redirect()->back()->with('success', "Bobot QC dan Tugas berhasil disinkronkan ke {$count} pembangunan unit yang aktif!");
        } catch (\Exception $e) {
            return redirect()->back()->withErrors(['error' => 'Gagal sinkronisasi bobot: ' . $e->getMessage()]);
        }
    }

    /**
     * Helper validasi bobot QC dan Tugas
     */
    private function validateBobot(Request $request)
    {
        if ($request->has('qc') && is_array($request->qc) && count($request->qc) > 0) {
            $totalQcBobot = 0;
            $hasAnyQcBobot = false;
            foreach ($request->qc as $qcItem) {
                if (isset($qcItem['bobot']) && $qcItem['bobot'] !== '') {
                    $hasAnyQcBobot = true;
                    $totalQcBobot += (float) $qcItem['bobot'];
                }
            }

            if ($hasAnyQcBobot && (round($totalQcBobot, 1) < 99.5 || round($totalQcBobot, 1) > 100.5)) {
                return "Total bobot langkah QC harus 100% (saat ini: {$totalQcBobot}%).";
            }

            foreach ($request->qc as $idx => $qcItem) {
                if (!empty($qcItem['tugas']) && is_array($qcItem['tugas'])) {
                    $totalTaskBobot = 0;
                    $hasAnyTaskBobot = false;
                    $validTasksCount = 0;
                    foreach ($qcItem['tugas'] as $tItem) {
                        $desc = is_array($tItem) ? ($tItem['tugas'] ?? '') : $tItem;
                        if (!empty(trim($desc))) {
                            $validTasksCount++;
                            if (is_array($tItem) && isset($tItem['bobot']) && $tItem['bobot'] !== '') {
                                $hasAnyTaskBobot = true;
                                $totalTaskBobot += (float) $tItem['bobot'];
                            }
                        }
                    }

                    if ($validTasksCount > 0 && $hasAnyTaskBobot && (round($totalTaskBobot, 1) < 99.5 || round($totalTaskBobot, 1) > 100.5)) {
                        $namaQc = $qcItem['nama_qc'] ?? "QC Langkah " . ($idx + 1);
                        return "Total bobot tugas pada '{$namaQc}' harus 100% (saat ini: {$totalTaskBobot}%).";
                    }
                }
            }
        }
        return null;
    }

    /**
     * Sinkronisasi bobot dari master QC container ke unit-unit aktif
     */
    private function syncBobotToActiveUnits($containerId)
    {
        $container = MasterQcContainer::with(['urutan.tugas'])->findOrFail($containerId);

        $activePembangunans = PembangunanUnit::where('qc_container_id', $container->id)
            ->whereNotIn('status_pembangunan', ['selesai', 'selesai dengan catatan'])
            ->with(['pembangunanUnitQc.pembangunanUnitQcTask'])
            ->get();

        $count = 0;
        foreach ($activePembangunans as $pembangunan) {
            foreach ($container->urutan as $urutan) {
                // Cari QC terkait pada pembangunan unit berdasarkan master_qc_urutan_id atau qc_urutan_ke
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
            $count++;
        }

        return $count;
    }
    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $masterQc = MasterQcContainer::findOrFail($id);
        $masterQc->delete();

        return redirect()->route('produksi.masterQcRap.index')->with('success', 'Container QC berhasil dihapus.');
    }
}
