<?php

namespace App\Http\Controllers\Produksi;

use App\Http\Controllers\Controller;
use App\Models\PengajuanUpahMingguan;
use App\Services\PengajuanUpahMingguanService;
use Illuminate\Http\Request;

class PersetujuanUpahMingguanController extends Controller
{
    public function __construct(
        protected PengajuanUpahMingguanService $service
    ) {}

    public function index()
    {
        $menunggu = PengajuanUpahMingguan::with([
            'createdBy',
            'upahHarianAbm.details',
            'upahHarianMangoon.details',
            'boronganDetails',
        ])
            ->where('status', 'menunggu_manager')
            ->latest()
            ->get();

        $riwayat = PengajuanUpahMingguan::with([
            'createdBy',
            'approvedManagerBy',
            'approvedAkuntanBy',
            'rejectedBy',
        ])
            ->whereIn('status', ['menunggu_akuntan', 'disetujui', 'ditolak'])
            ->latest()
            ->get();

        return view('produksi.persetujuan-upah-mingguan.index', [
            'menunggu'    => $menunggu,
            'riwayat'     => $riwayat,
            'breadcrumbs' => [
                [
                    'label' => 'Manajemen Upah',
                    'url'   => route('produksi.persetujuanUpahMingguan.index'),
                ],
                [
                    'label' => 'Persetujuan Upah Mingguan (Manager)',
                    'url'   => route('produksi.persetujuanUpahMingguan.index'),
                ],
            ],
        ]);
    }

    public function detail($id)
    {
        $pengajuan = PengajuanUpahMingguan::with([
            'createdBy',
            'approvedManagerBy',
            'approvedAkuntanBy',
            'rejectedBy',
            'upahHarianAbm.details.alokasi',
            'upahHarianAbm.details.tukang',
            'upahHarianMangoon.details.alokasi',
            'upahHarianMangoon.details.tukang',
            'boronganDetails.tukang',
            'boronganDetails.pembangunanUnit.unit',
            'boronganDetails.pembangunanUnitQc',
        ])->findOrFail($id);

        abort_if($pengajuan->status === 'draft', 403, 'Pengajuan masih berstatus draft dan belum diajukan.');

        $unitMap = collect($this->service->pembangunanUnits())->pluck('label', 'id');
        $kawasanMap = collect($this->service->pembangunanKawasans())->pluck('label', 'id');
        $proyekMap = collect($this->service->pembangunanProyeks())->pluck('label', 'id');

        return view('produksi.persetujuan-upah-mingguan.detail', [
            'pengajuan'   => $pengajuan,
            'abmRows'     => $this->service->buildExistingDailyData($pengajuan->upahHarianAbm, false),
            'mangoonRows' => $this->service->buildExistingDailyData($pengajuan->upahHarianMangoon, false),
            'unitMap'     => $unitMap,
            'kawasanMap'  => $kawasanMap,
            'proyekMap'   => $proyekMap,
            'breadcrumbs' => [
                [
                    'label' => 'Persetujuan Upah Mingguan',
                    'url'   => route('produksi.persetujuanUpahMingguan.index'),
                ],
                [
                    'label' => 'Detail: ' . $pengajuan->nomor_pengajuan,
                    'url'   => route('produksi.persetujuanUpahMingguan.detail', $pengajuan->id),
                ],
            ],
        ]);
    }

    public function approve($id)
    {
        $pengajuan = PengajuanUpahMingguan::findOrFail($id);
        $updated = $this->service->approveByManager($pengajuan);
        $this->service->sendWhatsappNotification($updated, 'acc_manager');

        return redirect()->route('produksi.persetujuanUpahMingguan.index')
            ->with('success', "Pengajuan {$pengajuan->nomor_pengajuan} berhasil di-ACC dan diteruskan ke Staf Akuntan.");
    }

    public function reject(Request $request, $id)
    {
        $request->validate([
            'alasan_penolakan' => 'required|string|max:1000',
        ], [
            'alasan_penolakan.required' => 'Alasan penolakan wajib diisi.',
        ]);

        $pengajuan = PengajuanUpahMingguan::findOrFail($id);
        $updated = $this->service->rejectByManager($pengajuan, $request->alasan_penolakan);
        $this->service->sendWhatsappNotification($updated, 'ditolak', ['role' => 'Manager Produksi']);

        return redirect()->route('produksi.persetujuanUpahMingguan.index')
            ->with('success', "Pengajuan {$pengajuan->nomor_pengajuan} telah ditolak beserta catatan revisi.");
    }
}
