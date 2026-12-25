<?php

namespace App\Http\Controllers\Gudang;

use App\Http\Controllers\Controller;
use App\Models\PengajuanUpahMingguan;
use App\Services\PengajuanUpahMingguanService;
use Illuminate\Http\Request;

class PengajuanUpahTukangController extends Controller
{
    public function __construct(
        protected PengajuanUpahMingguanService $service
    ) {}

    public function index()
    {
        $pengajuans = PengajuanUpahMingguan::with([
            'createdBy',
            'upahHarianAbm.details',
            'upahHarianMangoon.details',
            'boronganDetails',
        ])
            ->latest()
            ->get();

        return view('gudang.upah-tukang.daftar-pengajuan.index', [
            'pengajuans' => $pengajuans,
            'breadcrumbs' => [
                [
                    'label' => 'Upah Tukang',
                    'url' => route('gudang.upahTukang.index'),
                ],
                [
                    'label' => 'Daftar Pengajuan Upah',
                    'url' => route('gudang.upahTukang.index'),
                ],
            ],
        ]);
    }

    public function create()
    {
        return view('gudang.upah-tukang.daftar-pengajuan.create', [
            'isEdit'               => false,
            'pengajuan'            => null,
            'nomorPengajuan'       => $this->service->generateNomorPengajuan(),
            'masterTukangAbm'      => $this->service->masterTukangHarianAbm(),
            'masterTukangMangoon'  => $this->service->masterTukangHarianMangoon(),
            'masterTukangBorongan' => $this->service->masterTukangBorongan(),
            'pembangunanUnits'     => $this->service->pembangunanUnits(),
            'pembangunanKawasans'  => $this->service->pembangunanKawasans(),
            'pembangunanProyeks'   => $this->service->pembangunanProyeks(),
            'existingAbm'          => [],
            'existingMangoon'      => [],
            'existingBorongan'     => [],
            'saveDraftRoute'       => route('gudang.upahTukang.storeDraft'),
            'submitRoute'          => route('gudang.upahTukang.storeSubmit'),
            'qcListUrlTemplate'    => route('gudang.upahTukang.unitQcList', ['unitId' => '__UNIT_ID__']),
            'breadcrumbs'          => [
                [
                    'label' => 'Upah Tukang',
                    'url' => route('gudang.upahTukang.index'),
                ],
                [
                    'label' => 'Buat Pengajuan Upah Mingguan',
                    'url' => route('gudang.upahTukang.create'),
                ],
            ],
        ]);
    }

    public function storeDraft(Request $request)
    {
        $request->validate(['payload' => 'required|string']);
        $data = $this->service->decodeAndValidatePayload($request->payload, false);
        $this->service->storeNew($data, 'draft');

        return redirect()->route('gudang.upahTukang.index')
            ->with('success', 'Pengajuan upah tukang mingguan berhasil disimpan sebagai draft.');
    }

    public function storeSubmit(Request $request)
    {
        $request->validate(['payload' => 'required|string']);
        $data = $this->service->decodeAndValidatePayload($request->payload, true);
        $pengajuan = $this->service->storeNew($data, 'menunggu_manager');
        $this->service->sendWhatsappNotification($pengajuan, 'pengajuan');

        return redirect()->route('gudang.upahTukang.index')
            ->with('success', 'Pengajuan upah tukang mingguan berhasil diajukan ke Manager Produksi.');
    }

    public function edit($id)
    {
        $pengajuan = PengajuanUpahMingguan::with([
            'upahHarianAbm.details.alokasi',
            'upahHarianAbm.details.tukang',
            'upahHarianMangoon.details.alokasi',
            'upahHarianMangoon.details.tukang',
            'boronganDetails.tukang',
            'boronganDetails.pembangunanUnit.unit',
            'boronganDetails.pembangunanUnitQc',
        ])->findOrFail($id);

        abort_if(
            !in_array($pengajuan->status, ['draft', 'ditolak'], true),
            403,
            'Hanya pengajuan berstatus draft atau ditolak yang dapat diedit.'
        );

        $isRevision = $pengajuan->status === 'ditolak';

        return view('gudang.upah-tukang.daftar-pengajuan.create', [
            'isEdit'               => true,
            'isRevision'           => $isRevision,
            'pengajuan'            => $pengajuan,
            'nomorPengajuan'       => $pengajuan->nomor_pengajuan,
            'masterTukangAbm'      => $this->service->masterTukangHarianAbm(),
            'masterTukangMangoon'  => $this->service->masterTukangHarianMangoon(),
            'masterTukangBorongan' => $this->service->masterTukangBorongan(),
            'pembangunanUnits'     => $this->service->pembangunanUnits(),
            'pembangunanKawasans'  => $this->service->pembangunanKawasans(),
            'pembangunanProyeks'   => $this->service->pembangunanProyeks(),
            'existingAbm'          => $this->service->buildExistingDailyData($pengajuan->upahHarianAbm),
            'existingMangoon'      => $this->service->buildExistingDailyData($pengajuan->upahHarianMangoon),
            'existingBorongan'     => $this->service->buildExistingBoronganData($pengajuan),
            'saveDraftRoute'       => route('gudang.upahTukang.updateDraft', $pengajuan->id),
            'submitRoute'          => route('gudang.upahTukang.submit', $pengajuan->id),
            'qcListUrlTemplate'    => route('gudang.upahTukang.unitQcList', ['unitId' => '__UNIT_ID__']),
            'breadcrumbs'          => [
                [
                    'label' => 'Upah Tukang',
                    'url' => route('gudang.upahTukang.index'),
                ],
                [
                    'label' => ($isRevision ? 'Revisi: ' : 'Edit Draft: ') . $pengajuan->nomor_pengajuan,
                    'url' => route('gudang.upahTukang.edit', $pengajuan->id),
                ],
            ],
        ]);
    }

    public function updateDraft(Request $request, $id)
    {
        $pengajuan = PengajuanUpahMingguan::findOrFail($id);
        $request->validate(['payload' => 'required|string']);
        $data = $this->service->decodeAndValidatePayload($request->payload, false);
        $this->service->updateExisting($pengajuan, $data, false);

        return redirect()->route('gudang.upahTukang.index')
            ->with('success', 'Draft pengajuan upah tukang mingguan berhasil diperbarui.');
    }

    public function submit(Request $request, $id)
    {
        $pengajuan = PengajuanUpahMingguan::findOrFail($id);
        $wasRejected = $pengajuan->status === 'ditolak';
        $request->validate(['payload' => 'required|string']);
        $data = $this->service->decodeAndValidatePayload($request->payload, true);
        $updated = $this->service->updateExisting($pengajuan, $data, true);
        $this->service->sendWhatsappNotification($updated, $wasRejected ? 'resubmit' : 'pengajuan');

        $msg = $wasRejected
            ? "Revisi pengajuan {$updated->nomor_pengajuan} berhasil diajukan kembali ke Manager Produksi."
            : 'Pengajuan upah tukang mingguan berhasil diajukan ke Manager Produksi.';

        return redirect()->route('gudang.upahTukang.index')
            ->with('success', $msg);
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

        $unitMap = collect($this->service->pembangunanUnits())->pluck('label', 'id');
        $kawasanMap = collect($this->service->pembangunanKawasans())->pluck('label', 'id');
        $proyekMap = collect($this->service->pembangunanProyeks())->pluck('label', 'id');

        return view('gudang.upah-tukang.daftar-pengajuan.detail', [
            'pengajuan'   => $pengajuan,
            'abmRows'     => $this->service->buildExistingDailyData($pengajuan->upahHarianAbm, false),
            'mangoonRows' => $this->service->buildExistingDailyData($pengajuan->upahHarianMangoon, false),
            'unitMap'     => $unitMap,
            'kawasanMap'  => $kawasanMap,
            'proyekMap'   => $proyekMap,
            'breadcrumbs' => [
                [
                    'label' => 'Upah Tukang',
                    'url' => route('gudang.upahTukang.index'),
                ],
                [
                    'label' => 'Detail: ' . $pengajuan->nomor_pengajuan,
                    'url' => route('gudang.upahTukang.detail', $pengajuan->id),
                ],
            ],
        ]);
    }

    public function destroy($id)
    {
        $pengajuan = PengajuanUpahMingguan::findOrFail($id);
        $this->service->deleteDraft($pengajuan);

        return redirect()->route('gudang.upahTukang.index')
            ->with('success', 'Draft pengajuan upah tukang mingguan berhasil dihapus.');
    }

    public function getQcByUnit($unitId)
    {
        $data = $this->service->getQcByUnit((int) $unitId);

        return response()->json([
            'success' => true,
            'data'    => $data,
        ]);
    }
}
