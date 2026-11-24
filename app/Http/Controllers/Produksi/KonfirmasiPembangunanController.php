<?php

namespace App\Http\Controllers\Produksi;

use App\Http\Controllers\Controller;
use App\Models\PembangunanUnitQc;
use App\Models\PembangunanUnitQcTask;
use App\Models\PembangunanUnitRapBahan;
use App\Models\PembangunanUnitRapUpah;
use App\Models\PengajuanPembangunanUnit;
use App\Services\NotificationGroupService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class KonfirmasiPembangunanController extends Controller
{
    protected NotificationGroupService $notificationGroup;

    public function __construct(NotificationGroupService $notificationGroup)
    {
        $this->notificationGroup = $notificationGroup;
    }

    public function sendAcceptNotification($pembangunan)
    {
        $pembangunan->load(['unit.tahap.perumahaan', 'pengawas', 'spv']);

        $unit = $pembangunan->unit;
        $namaPerumahan = $unit->tahap->perumahaan->nama_perumahaan ?? '-';

        $groupId = env('FONNTE_ID_GROUP_PERMINTAAN_DIBANGUN');

        $messageGroup = view('notifications.whatsapp.pembangunan_unit.konfirmasi_pembangunan', [
            'namaPerumahan' => $namaPerumahan,
            'namaTahap' => $unit->tahap->nama_tahap ?? '-',
            'namaUnit' => $unit->nama_unit ?? '-',
            'namaPengawas' => $pembangunan->pengawas->nama_lengkap ?? '-',
            'namaSpv' => $pembangunan->spv->nama_lengkap ?? '-',
            'tanggal' => \Carbon\Carbon::parse($pembangunan->tanggal_mulai)->format('d/m/Y') . ' s/d ' . \Carbon\Carbon::parse($pembangunan->tanggal_selesai)->format('d/m/Y')
        ])->render();

        if ($groupId) {
            try {
                $this->notificationGroup->send($groupId, $messageGroup);
            } catch (\Exception $e) {
            }
        }
    }

    public function konfirmasi(Request $request)
    {
        $validated = $request->validate([
            'pengawas_id' => 'required|integer|exists:users,id',
            'spv_id' => 'required|integer|exists:users,id',
            'subcon' => 'required|string|max:255',
            'qc_container_id' => 'required|exists:master_qc_container,id',
            'tanggal_mulai' => 'required|date',
            'tanggal_selesai' => 'required|date|after_or_equal:tanggal_mulai',
            'pengajuan_id' => 'required|integer|exists:pengajuan_pembangunan_unit,id',
        ]);

        try {
            DB::beginTransaction();

            // Update Pengajuan
            $pengajuan = PengajuanPembangunanUnit::findOrFail($validated['pengajuan_id']);

            $pengajuan->update([
                'direspon_oleh' => Auth::user()->id,
                'status_pengajuan' => 'dibangun',
                'tanggal_direspon' => now(),
            ]);

            // Update Pembangunan
            $pembangunan = $pengajuan->pembangunanUnit;
            $pembangunan->update([
                'pengawas_id' => $validated['pengawas_id'],
                'spv_id' => $validated['spv_id'],
                'subcon' => $validated['subcon'],
                'tanggal_mulai' => $validated['tanggal_mulai'],
                'tanggal_selesai' => $validated['tanggal_selesai'],
                'qc_container_id' => $validated['qc_container_id'],
                'status_pembangunan' => 'proses',
            ]);

            // Update Unit status_pembangunan
            $unit = $pembangunan->unit;
            if ($unit) {
                $unit->update([
                    'status_pembangunan' => 'dalam pembangunan'
                ]);
            }

            $qcUrutan = $pembangunan->qcContainer->urutan;

            foreach ($qcUrutan as $key => $urutan) {
                $pembangunanUnitQc = PembangunanUnitQc::create([
                    'pembangunan_unit_id' => $pembangunan->id,
                    'master_qc_urutan_id' => $urutan->id,
                    'qc_urutan_ke' => $urutan->qc_ke,
                    'nama_qc' => $urutan->nama_qc,
                    'bobot' => $urutan->bobot ?? 0,
                    'tanggal_mulai' => $key == 0 ? now() : null,
                    'tanggal_selesai' => null,
                ]);

                foreach ($urutan->tugas as $key => $task) {
                    PembangunanUnitQcTask::create([
                        'pembangunan_unit_qc_id' => $pembangunanUnitQc->id,
                        'tugas' => $task->tugas,
                        'bobot' => $task->bobot ?? 0,
                        'selesai' => false,
                    ]);
                }

                foreach ($urutan->rapBahan as $key => $bahan) {
                    PembangunanUnitRapBahan::create([
                        'pembangunan_unit_id' => $pembangunan->id,
                        'pembangunan_unit_qc_id' => $pembangunanUnitQc->id,
                        'master_rap_bahan_id' => $bahan->id,
                        'barang_id' => $bahan->master_barang_id,
                        'nama_barang' => $bahan->barang->nama_barang,
                        'satuan_id' => $bahan->satuan->id,
                        'satuan' => $bahan->satuan->nama,
                        'jumlah_standar' => $bahan->jumlah_kebutuhan_standar,
                    ]);
                }

                foreach ($urutan->rapUpah as $key => $upah) {
                    PembangunanUnitRapUpah::create([
                        'pembangunan_unit_id' => $pembangunan->id,
                        'pembangunan_unit_qc_id' => $pembangunanUnitQc->id,
                        'master_rap_upah_id' => $upah->id,
                        'nama_upah' => $upah->masterUpah->nama_upah,
                        'nominal_standar' => $upah->nominal_standar,
                    ]);
                }
            }

            DB::commit();

            $this->sendAcceptNotification($pembangunan);

            return redirect()->route('produksi.pembangunanUnit.index')->with('success', 'Data Pengajuan Pembangunan Unit berhasil diassign!');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()
                ->withInput()
                ->with('error', 'Gagal menyimpan data: ' . $e->getMessage());
        }
    }
}
