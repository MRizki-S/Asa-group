<?php

namespace App\Http\Controllers\Keuangan;

use App\Exports\PengajuanUpahBulananExport;
use App\Exports\PengajuanUpahMingguanExport;
use App\Http\Controllers\Controller;
use App\Models\PengajuanUpahMingguan;
use App\Services\PengajuanUpahMingguanService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class PersetujuanUpahMingguanKeuanganController extends Controller
{
    public function __construct(
        protected PengajuanUpahMingguanService $service
    ) {}

    public function index()
    {
        $menunggu = PengajuanUpahMingguan::with([
            'createdBy',
            'approvedManagerBy',
        ])
            ->where('status', 'menunggu_akuntan')
            ->latest()
            ->get();

        $riwayat = PengajuanUpahMingguan::with([
            'createdBy',
            'approvedManagerBy',
            'approvedAkuntanBy',
            'rejectedBy',
        ])
            ->whereIn('status', ['disetujui', 'ditolak'])
            ->latest()
            ->get();

        return view('keuangan.persetujuan-upah-mingguan.index', [
            'menunggu'    => $menunggu,
            'riwayat'     => $riwayat,
            'breadcrumbs' => [
                [
                    'label' => 'Keuangan',
                    'url'   => route('keuangan.persetujuanUpahMingguan.index'),
                ],
                [
                    'label' => 'Persetujuan Upah Mingguan (Akuntan)',
                    'url'   => route('keuangan.persetujuanUpahMingguan.index'),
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
            'upahHarianAbm.rekap.tukang',
            'upahHarianMangoon.details.alokasi',
            'upahHarianMangoon.details.tukang',
            'upahHarianMangoon.rekap.tukang',
            'boronganDetails.tukang',
            'boronganDetails.pembangunanUnit.unit',
            'boronganDetails.pembangunanUnitQc',
        ])->findOrFail($id);

        abort_if(
            in_array($pengajuan->status, ['draft', 'menunggu_manager'], true),
            403,
            'Pengajuan belum di-ACC oleh Manager Produksi.'
        );

        $unitMap = collect($this->service->pembangunanUnits())->pluck('label', 'id');
        $kawasanMap = collect($this->service->pembangunanKawasans())->pluck('label', 'id');
        $proyekMap = collect($this->service->pembangunanProyeks())->pluck('label', 'id');

        return view('keuangan.persetujuan-upah-mingguan.detail', [
            'pengajuan'   => $pengajuan,
            'abmRows'     => $this->service->buildExistingDailyData($pengajuan->upahHarianAbm, false),
            'mangoonRows' => $this->service->buildExistingDailyData($pengajuan->upahHarianMangoon, false),
            'abmRekap'    => $pengajuan->upahHarianAbm?->rekap?->keyBy('tukang_id') ?? collect(),
            'mangoonRekap'=> $pengajuan->upahHarianMangoon?->rekap?->keyBy('tukang_id') ?? collect(),
            'unitMap'     => $unitMap,
            'kawasanMap'  => $kawasanMap,
            'proyekMap'   => $proyekMap,
            'breadcrumbs' => [
                [
                    'label' => 'Persetujuan Upah Mingguan',
                    'url'   => route('keuangan.persetujuanUpahMingguan.index'),
                ],
                [
                    'label' => 'Detail: ' . $pengajuan->nomor_pengajuan,
                    'url'   => route('keuangan.persetujuanUpahMingguan.detail', $pengajuan->id),
                ],
            ],
        ]);
    }

    public function updateBon(Request $request, $id)
    {
        $validated = $request->validate([
            'upah_harian_id' => 'required|integer',
            'tukang_id'      => 'required|integer',
            'bon'            => 'required|numeric|min:0',
        ]);

        $pengajuan = PengajuanUpahMingguan::findOrFail($id);
        $result = $this->service->updateDailyBon(
            $pengajuan,
            (int) $validated['upah_harian_id'],
            (int) $validated['tukang_id'],
            (float) $validated['bon']
        );

        return response()->json([
            'success' => true,
            'data'    => $result,
        ]);
    }

    public function approve($id)
    {
        $pengajuan = PengajuanUpahMingguan::findOrFail($id);
        $updated = $this->service->approveByAkuntan($pengajuan);
        $this->service->sendWhatsappNotification($updated, 'acc_akuntan');

        return redirect()->route('keuangan.persetujuanUpahMingguan.index')
            ->with('success', "Pengajuan {$pengajuan->nomor_pengajuan} berhasil disetujui & biaya upah harian telah didistribusikan ke termin proyek.");
    }

    public function reject(Request $request, $id)
    {
        $request->validate([
            'alasan_penolakan' => 'required|string|max:1000',
        ], [
            'alasan_penolakan.required' => 'Alasan penolakan wajib diisi.',
        ]);

        $pengajuan = PengajuanUpahMingguan::findOrFail($id);
        $updated = $this->service->rejectByAkuntan($pengajuan, $request->alasan_penolakan);
        $this->service->sendWhatsappNotification($updated, 'ditolak', ['role' => 'Staf Akuntan / Keuangan']);

        return redirect()->route('keuangan.persetujuanUpahMingguan.index')
            ->with('success', "Pengajuan {$pengajuan->nomor_pengajuan} telah ditolak beserta catatan revisi.");
    }

    public function exportExcel($id)
    {
        $pengajuan = PengajuanUpahMingguan::findOrFail($id);
        $filename = 'Rekap_Upah_Mingguan_'
            . str_replace(['/', '\\', ' '], '-', $pengajuan->nomor_pengajuan)
            . '_' . $pengajuan->periode_mulai?->format('dM')
            . '-' . $pengajuan->periode_selesai?->format('dMY')
            . '.xlsx';

        return Excel::download(new PengajuanUpahMingguanExport($pengajuan), $filename);
    }

    public function exportBulanan(Request $request)
    {
        $validated = $request->validate([
            'bulan'  => 'required|integer|min:1|max:12',
            'tahun'  => 'required|integer|min:2020|max:2100',
            'status' => 'nullable|in:disetujui,semua',
        ]);

        $bulan = (int) $validated['bulan'];
        $tahun = (int) $validated['tahun'];
        $statusFilter = $validated['status'] ?? 'disetujui';

        $query = PengajuanUpahMingguan::query()
            ->whereYear('tanggal_pengajuan', $tahun)
            ->whereMonth('tanggal_pengajuan', $bulan);

        if ($statusFilter === 'disetujui') {
            $query->where('status', 'disetujui');
        } else {
            $query->where('status', '!=', 'draft');
        }

        $pengajuans = $query->orderBy('periode_mulai')->orderBy('id')->get();

        if ($pengajuans->isEmpty()) {
            $namaBulan = Carbon::createFromDate($tahun, $bulan, 1)->translatedFormat('F Y');
            $labelStatus = $statusFilter === 'disetujui' ? 'berstatus Disetujui' : 'yang sudah diajukan';

            return back()->withErrors([
                'export_bulanan' => "Tidak ada data pengajuan upah {$labelStatus} pada bulan {$namaBulan}.",
            ]);
        }

        $bulanShort = Carbon::createFromDate($tahun, $bulan, 1)->translatedFormat('M');
        $monthNum = str_pad((string) $bulan, 2, '0', STR_PAD_LEFT);
        $filename = "{$monthNum}. GT {$bulanShort} {$tahun}.xlsx";

        return Excel::download(new PengajuanUpahBulananExport($pengajuans), $filename);
    }
}
