<?php

namespace App\Http\Controllers\Gudang;

use App\Http\Controllers\Controller;
use App\Models\PembangunanUnit;
use App\Models\PembangunanUnitQc;
use App\Models\PembangunanUnitVendorOrder;
use App\Models\PembangunanUnitVendorOrderDetail;
use App\Services\NotificationGroupService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PembangunanUnitVendorController extends Controller
{
    protected NotificationGroupService $notificationGroup;

    public function __construct(NotificationGroupService $notificationGroup)
    {
        $this->notificationGroup = $notificationGroup;
    }

    private function sendVendorGroupNotification(PembangunanUnitVendorOrder $order, string $view, array $extra = []): void
    {
        $groupId = env('FONNTE_ID_ORDER_BARANG_ABM')
            ?: (env('FONNTE_ID_ORDER_BARANG_UNIT') ?: env('FONNTE_ID_GROUP_ORDER_BARANG_UNIT'));

        if (empty($groupId)) {
            return;
        }

        try {
            $order->loadMissing([
                'details',
                'pembangunanUnit.perumahaan',
                'pembangunanUnit.unit.tahap.perumahaan',
                'qc',
            ]);

            $pu = $order->pembangunanUnit;
            $namaPerumahan = $pu?->perumahaan?->nama_perumahaan
                ?? $pu?->unit?->tahap?->perumahaan?->nama_perumahaan
                ?? '-';
            $namaUnit = $pu?->unit?->nama_unit ?? '-';
            $qcUrutan = $order->qc?->qc_urutan_ke ?? '-';
            $qcNama = $order->qc?->nama_qc ?? '-';
            $namaQc = "QC {$qcUrutan} - {$qcNama}";

            $message = view($view, array_merge([
                'order' => $order,
                'namaPerumahan' => $namaPerumahan,
                'namaUnit' => $namaUnit,
                'namaQc' => $namaQc,
                'totalNominal' => $order->details->sum('nominal'),
                'tanggal' => $order->tanggal?->format('d/m/Y') ?? '-',
            ], $extra))->render();

            $this->notificationGroup->send($groupId, $message);
        } catch (\Throwable $e) {
            Log::error('WA Pekerjaan Vendor Error: ' . $e->getMessage());
        }
    }
    protected function currentPerumahaanId()
    {
        $user = Auth::user();
        return $user->is_global ? session('current_perumahaan_id', null) : $user->perumahaan_id;
    }

    private function baseQuery()
    {
        return PembangunanUnitVendorOrder::with([
            'details',
            'pembangunanUnit.unit.blok',
            'pembangunanUnit.unit.type',
            'pembangunanUnit.tahap.perumahaan',
            'pembangunanUnit.pengawas',
            'qc',
            'createdBy',
            'accBy',
        ])
            ->withCount('details')
            ->withSum('details as total_nominal', 'nominal')
            ->latest('tanggal')
            ->latest('id');
    }

    private function statusOptions(bool $includeDiproses = true): array
    {
        $options = [
            'selesai' => 'Selesai',
            'ditolak' => 'Ditolak',
        ];

        return $includeDiproses
            ? [
                'diproses_ditolak' => 'Diajukan & Ditolak',
                'diproses' => 'Diajukan',
            ] + $options
            : $options;
    }

    private function getProsesUnits(?int $perumahaanId = null)
    {
        $query = PembangunanUnit::with([
            'perumahaan',
            'unit.tahap.perumahaan',
            'pengawas',
        ])->where('status_pembangunan', 'proses');

        if ($perumahaanId) {
            $query->where('perumahaan_id', $perumahaanId);
        }

        return $query->get()->map(function ($pu) {
            $namaPerumahan = $pu->perumahaan->nama_perumahaan ?? $pu->unit->tahap->perumahaan->nama_perumahaan ?? '-';
            $namaUnit = $pu->unit->nama_unit ?? '-';
            $pu->label_formatted = "{$namaPerumahan} - {$namaUnit}";
            $pu->pengawas_nama = $pu->pengawas->nama_lengkap ?? $pu->pengawas->name ?? '-';
            $pu->subcon_nama = $pu->subcon ?? '-';
            return $pu;
        })->sortBy('label_formatted')->values();
    }

    public function index(Request $request)
    {
        $user = Auth::user();
        $defaultStatus = ($user && !$user->hasRole('Superadmin') && !$user->can('gudang.pekerjaan-vendor.aksi') && ($user->can('gudang.pekerjaan-vendor.create') || $user->can('gudang.pekerjaan-vendor.edit')))
            ? 'diproses_ditolak'
            : 'diproses';

        $status = $request->get('status', $defaultStatus);
        $query = $this->baseQuery();

        if ($status === 'diproses_ditolak') {
            $query->whereIn('status', ['diproses', 'ditolak']);
        } elseif ($status !== 'all') {
            $query->where('status', $status);
        }

        if ($request->filled('tanggal')) {
            $query->whereDate('tanggal', $request->tanggal);
        }

        $orders = $query->get();

        return view('gudang.pekerjaan-vendor.index', [
            'orders' => $orders,
            'status' => $status,
            'tanggal' => $request->get('tanggal'),
            'statusOptions' => $this->statusOptions(true),
            'isHistory' => false,
            'titlePage' => 'Pekerjaan Vendor (Pembangunan Unit)',
            'breadcrumbs' => [
                [
                    'label' => 'Pekerjaan Vendor',
                    'url' => route('gudang.pekerjaanVendor.index'),
                ],
            ],
        ]);
    }

    public function history(Request $request)
    {
        $status = $request->get('status', 'all');
        $query = $this->baseQuery()->whereIn('status', ['selesai', 'ditolak']);

        if ($status !== 'all' && in_array($status, ['selesai', 'ditolak'])) {
            $query->where('status', $status);
        }

        if ($request->filled('tanggal')) {
            $query->whereDate('tanggal', $request->tanggal);
        }

        $orders = $query->get();

        return view('gudang.pekerjaan-vendor.index', [
            'orders' => $orders,
            'status' => $status,
            'tanggal' => $request->get('tanggal'),
            'statusOptions' => $this->statusOptions(false),
            'isHistory' => true,
            'titlePage' => 'Riwayat Pekerjaan Vendor',
            'breadcrumbs' => [
                [
                    'label' => 'Pekerjaan Vendor',
                    'url' => route('gudang.pekerjaanVendor.index'),
                ],
                [
                    'label' => 'Riwayat',
                    'url' => route('gudang.pekerjaanVendor.history'),
                ],
            ],
        ]);
    }

    public function create()
    {
        $perumahaanId = $this->currentPerumahaanId();
        $pembangunanUnits = $this->getProsesUnits($perumahaanId);

        return view('gudang.pekerjaan-vendor.create', [
            'titlePage' => 'Tambah Pekerjaan Vendor Unit',
            'pembangunanUnits' => $pembangunanUnits,
            'breadcrumbs' => [
                [
                    'label' => 'Pekerjaan Vendor',
                    'url' => route('gudang.pekerjaanVendor.index'),
                ],
                [
                    'label' => 'Tambah Pekerjaan Vendor',
                    'url' => route('gudang.pekerjaanVendor.create'),
                ],
            ],
        ]);
    }

    public function getQcList($pembangunanUnitId)
    {
        $pembangunanUnit = PembangunanUnit::with([
            'pembangunanUnitQc' => function ($q) {
                $q->where('is_servis', false)
                    ->orderBy('qc_urutan_ke', 'asc')
                    ->orderBy('id', 'asc');
            },
            'pembangunanUnitQc.masterQc',
        ])
            ->where('status_pembangunan', 'proses')
            ->findOrFail($pembangunanUnitId);

        $qcs = $pembangunanUnit->pembangunanUnitQc->map(function ($qc, $index) {
            $urutan = $qc->qc_urutan_ke ?? ($index + 1);
            $namaQc = $qc->nama_qc ?: ($qc->masterQc->nama_qc ?? $qc->masterQc->nama ?? ('QC Ke-' . $urutan));

            return [
                'id' => $qc->id,
                'qc_urutan_ke' => $urutan,
                'nama_qc' => $namaQc,
                'label' => "QC {$urutan} - {$namaQc}",
            ];
        })->values();

        return response()->json([
            'success' => true,
            'qcs' => $qcs,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'pembangunan_unit_id' => 'required|exists:pembangunan_unit,id',
            'pembangunan_unit_qc_id' => 'required|exists:pembangunan_unit_qc,id',
            'tanggal' => 'required|date',
            'catatan' => 'nullable|string|max:1000',
            'items' => 'required|array|min:1',
            'items.*.pekerjaan' => 'required|string|max:255',
            'items.*.nama_vendor' => 'nullable|string|max:255',
            'items.*.nominal' => 'required|numeric|min:1',
            'items.*.keterangan' => 'nullable|string|max:500',
        ], [
            'pembangunan_unit_id.required' => 'Pembangunan Unit wajib dipilih.',
            'pembangunan_unit_qc_id.required' => 'QC Pembangunan Unit wajib dipilih.',
            'tanggal.required' => 'Tanggal wajib diisi.',
            'items.required' => 'Minimal harus ada 1 baris pekerjaan vendor.',
            'items.min' => 'Minimal harus ada 1 baris pekerjaan vendor.',
            'items.*.pekerjaan.required' => 'Nama pekerjaan vendor wajib diisi.',
            'items.*.nominal.required' => 'Nominal wajib diisi.',
            'items.*.nominal.min' => 'Nominal minimal Rp 1.',
        ]);

        try {
            $order = DB::transaction(function () use ($validated) {
                $pembangunanUnit = PembangunanUnit::findOrFail($validated['pembangunan_unit_id']);

                if ($pembangunanUnit->status_pembangunan !== 'proses') {
                    throw new \Exception('Hanya Pembangunan Unit dengan status proses yang diperbolehkan untuk input pekerjaan vendor.');
                }

                $qc = PembangunanUnitQc::where('id', $validated['pembangunan_unit_qc_id'])
                    ->where('pembangunan_unit_id', $pembangunanUnit->id)
                    ->first();

                if (!$qc) {
                    throw new \Exception('QC yang dipilih tidak sesuai dengan Pembangunan Unit.');
                }

                if ($qc->is_servis) {
                    throw new \Exception('Input pekerjaan vendor tidak diperbolehkan untuk QC Servis.');
                }

                $datePrefix = 'VND-UNT-' . now()->format('Ymd') . '-';
                $lastOrder = PembangunanUnitVendorOrder::where('nomor_pengajuan', 'like', $datePrefix . '%')
                    ->orderBy('nomor_pengajuan', 'desc')
                    ->lockForUpdate()
                    ->first();

                $nextSeq = 1;
                if ($lastOrder) {
                    $lastSeq = (int) substr($lastOrder->nomor_pengajuan, strlen($datePrefix));
                    $nextSeq = $lastSeq + 1;
                }
                $nomorPengajuan = $datePrefix . str_pad($nextSeq, 4, '0', STR_PAD_LEFT);

                $order = PembangunanUnitVendorOrder::create([
                    'nomor_pengajuan' => $nomorPengajuan,
                    'pembangunan_unit_id' => $pembangunanUnit->id,
                    'pembangunan_unit_qc_id' => $qc->id,
                    'tanggal' => $validated['tanggal'],
                    'status' => 'diproses',
                    'catatan' => $validated['catatan'] ?? null,
                    'created_by' => Auth::id(),
                ]);

                foreach ($validated['items'] as $item) {
                    $order->details()->create([
                        'pekerjaan' => trim($item['pekerjaan']),
                        'nama_vendor' => isset($item['nama_vendor']) && trim($item['nama_vendor']) !== '' ? trim($item['nama_vendor']) : null,
                        'nominal' => round((float) $item['nominal'], 2),
                        'keterangan' => isset($item['keterangan']) && trim($item['keterangan']) !== '' ? trim($item['keterangan']) : null,
                    ]);
                }

                return $order;
            });

            $pengaju = Auth::user()->nama_lengkap ?? Auth::user()->name ?? Auth::user()->username ?? 'Admin Gudang';
            $this->sendVendorGroupNotification(
                $order,
                'notifications.whatsapp.pembangunan_unit.vendor_diajukan',
                ['pengaju' => $pengaju]
            );

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Pengajuan pekerjaan vendor berhasil dikirim ke SPV Logistik & Pengadaan.',
                    'order_id' => $order->id,
                    'redirect_url' => route('gudang.pekerjaanVendor.index'),
                ]);
            }

            return redirect()
                ->route('gudang.pekerjaanVendor.index')
                ->with('success', 'Pengajuan pekerjaan vendor berhasil dikirim.');
        } catch (\Exception $e) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $e->getMessage(),
                ], 422);
            }

            return back()
                ->withInput()
                ->with('error', 'Gagal menyimpan pengajuan pekerjaan vendor: ' . $e->getMessage());
        }
    }

    public function show($id)
    {
        $order = PembangunanUnitVendorOrder::with([
            'details',
            'pembangunanUnit.unit.blok',
            'pembangunanUnit.unit.type',
            'pembangunanUnit.tahap.perumahaan',
            'pembangunanUnit.pengawas',
            'qc',
            'createdBy',
            'accBy',
        ])->findOrFail($id);

        return view('gudang.pekerjaan-vendor.show', [
            'order' => $order,
            'breadcrumbs' => [
                [
                    'label' => 'Pekerjaan Vendor',
                    'url' => route('gudang.pekerjaanVendor.index'),
                ],
                [
                    'label' => 'Detail - ' . $order->nomor_pengajuan,
                    'url' => route('gudang.pekerjaanVendor.show', $order->id),
                ],
            ],
        ]);
    }

    public function edit($id)
    {
        $order = PembangunanUnitVendorOrder::with([
            'details',
            'pembangunanUnit.unit.tahap.perumahaan',
            'pembangunanUnit.pengawas',
            'qc',
        ])->findOrFail($id);

        if ($order->status !== 'ditolak') {
            return redirect()
                ->route('gudang.pekerjaanVendor.show', $order->id)
                ->with('error', 'Hanya pengajuan dengan status ditolak yang dapat diedit.');
        }

        $qcs = PembangunanUnitQc::where('pembangunan_unit_id', $order->pembangunan_unit_id)
            ->where('is_servis', false)
            ->orderBy('qc_urutan_ke', 'asc')
            ->orderBy('id', 'asc')
            ->get()
            ->map(function ($qc, $index) {
                $urutan = $qc->qc_urutan_ke ?? ($index + 1);
                $namaQc = $qc->nama_qc ?: ('QC Ke-' . $urutan);
                return [
                    'id' => $qc->id,
                    'qc_urutan_ke' => $urutan,
                    'nama_qc' => $namaQc,
                    'label' => "QC {$urutan} - {$namaQc}",
                ];
            })->values();

        return view('gudang.pekerjaan-vendor.edit', [
            'order' => $order,
            'qcs' => $qcs,
            'titlePage' => 'Edit Pengajuan Pekerjaan Vendor',
            'breadcrumbs' => [
                [
                    'label' => 'Pekerjaan Vendor',
                    'url' => route('gudang.pekerjaanVendor.index'),
                ],
                [
                    'label' => 'Detail - ' . $order->nomor_pengajuan,
                    'url' => route('gudang.pekerjaanVendor.show', $order->id),
                ],
                [
                    'label' => 'Edit Pengajuan',
                    'url' => route('gudang.pekerjaanVendor.edit', $order->id),
                ],
            ],
        ]);
    }

    public function update(Request $request, $id)
    {
        $order = PembangunanUnitVendorOrder::with(['details', 'pembangunanUnit'])->findOrFail($id);

        if ($order->status !== 'ditolak') {
            $msg = 'Hanya pengajuan dengan status ditolak yang dapat diedit.';
            return $request->expectsJson()
                ? response()->json(['message' => $msg], 422)
                : back()->with('error', $msg);
        }

        $validated = $request->validate([
            'pembangunan_unit_qc_id' => 'required|exists:pembangunan_unit_qc,id',
            'tanggal' => 'required|date',
            'catatan' => 'nullable|string|max:1000',
            'items' => 'required|array|min:1',
            'items.*.pekerjaan' => 'required|string|max:255',
            'items.*.nama_vendor' => 'nullable|string|max:255',
            'items.*.nominal' => 'required|numeric|min:1',
            'items.*.keterangan' => 'nullable|string|max:500',
        ]);

        try {
            DB::transaction(function () use ($order, $validated) {
                $pembangunanUnit = $order->pembangunanUnit;
                if (!$pembangunanUnit || $pembangunanUnit->status_pembangunan !== 'proses') {
                    throw new \Exception('Pembangunan Unit sudah tidak berstatus proses.');
                }

                $qc = PembangunanUnitQc::where('id', $validated['pembangunan_unit_qc_id'])
                    ->where('pembangunan_unit_id', $pembangunanUnit->id)
                    ->first();

                if (!$qc || $qc->is_servis) {
                    throw new \Exception('QC tidak valid atau merupakan QC Servis.');
                }

                $order->update([
                    'pembangunan_unit_qc_id' => $qc->id,
                    'tanggal' => $validated['tanggal'],
                    'catatan' => $validated['catatan'] ?? null,
                ]);

                $order->details()->delete();

                foreach ($validated['items'] as $item) {
                    $order->details()->create([
                        'pekerjaan' => trim($item['pekerjaan']),
                        'nama_vendor' => isset($item['nama_vendor']) && trim($item['nama_vendor']) !== '' ? trim($item['nama_vendor']) : null,
                        'nominal' => round((float) $item['nominal'], 2),
                        'keterangan' => isset($item['keterangan']) && trim($item['keterangan']) !== '' ? trim($item['keterangan']) : null,
                    ]);
                }
            });

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Perubahan pengajuan pekerjaan vendor berhasil disimpan.',
                    'redirect_url' => route('gudang.pekerjaanVendor.show', $order->id),
                ]);
            }

            return redirect()
                ->route('gudang.pekerjaanVendor.show', $order->id)
                ->with('success', 'Perubahan pengajuan pekerjaan vendor berhasil disimpan.');
        } catch (\Exception $e) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $e->getMessage()], 422);
            }

            return back()
                ->withInput()
                ->with('error', 'Gagal memperbarui pengajuan: ' . $e->getMessage());
        }
    }

    public function updateTanggal(Request $request, $id)
    {
        $request->validate([
            'tanggal' => 'required|date',
        ]);

        $order = PembangunanUnitVendorOrder::findOrFail($id);

        if ($order->status !== 'diproses') {
            return back()->with('error', 'Hanya pengajuan dengan status diajukan yang dapat diubah tanggalnya.');
        }

        $order->update([
            'tanggal' => $request->tanggal,
        ]);

        return back()->with('success', 'Tanggal pengajuan pekerjaan vendor berhasil diperbarui.');
    }

    public function acc(Request $request, $id)
    {
        try {
            $order = DB::transaction(function () use ($id) {
                $order = PembangunanUnitVendorOrder::with('pembangunanUnit')
                    ->lockForUpdate()
                    ->findOrFail($id);

                if ($order->status !== 'diproses') {
                    throw new \Exception('Pengajuan pekerjaan vendor ini sudah tidak dalam status menunggu ACC.');
                }

                $order->update([
                    'status' => 'selesai',
                    'acc_by' => Auth::id(),
                    'tanggal_acc' => now(),
                    'alasan_tolak' => null,
                ]);

                return $order;
            });

            $approver = Auth::user();
            $this->sendVendorGroupNotification(
                $order,
                'notifications.whatsapp.pembangunan_unit.vendor_acc',
                [
                    'approverName' => $approver->nama_lengkap ?? $approver->name ?? $approver->username ?? 'SPV Logistik & Pengadaan',
                    'approverRole' => $approver->getRoleNames()->first() ?? 'SPV Logistik & Pengadaan',
                    'tanggalAcc' => now()->format('d/m/Y H:i') . ' WIB',
                ]
            );

            return redirect()
                ->route('gudang.pekerjaanVendor.show', $id)
                ->with('success', 'Pengajuan pekerjaan vendor berhasil di-ACC dan dicatat ke Pembangunan Unit.');
        } catch (\Exception $e) {
            return back()->with('error', 'Gagal memproses ACC: ' . $e->getMessage());
        }
    }

    public function tolak(Request $request, $id)
    {
        $request->validate([
            'alasan_tolak' => 'required|string|max:1000',
        ], [
            'alasan_tolak.required' => 'Alasan penolakan wajib diisi.',
        ]);

        $order = PembangunanUnitVendorOrder::findOrFail($id);

        if ($order->status !== 'diproses') {
            return back()->with('error', 'Pengajuan pekerjaan vendor ini sudah tidak dalam status menunggu ACC.');
        }

        $order->update([
            'status' => 'ditolak',
            'alasan_tolak' => $request->alasan_tolak,
        ]);

        $penolak = Auth::user();
        $this->sendVendorGroupNotification(
            $order,
            'notifications.whatsapp.pembangunan_unit.vendor_tolak',
            [
                'penolakName' => $penolak->nama_lengkap ?? $penolak->name ?? $penolak->username ?? 'SPV Logistik & Pengadaan',
                'penolakRole' => $penolak->getRoleNames()->first() ?? 'SPV Logistik & Pengadaan',
            ]
        );

        return redirect()
            ->route('gudang.pekerjaanVendor.show', $order->id)
            ->with('success', 'Pengajuan pekerjaan vendor berhasil ditolak.');
    }

    public function resubmit(Request $request, $id)
    {
        $request->validate([
            'catatan' => 'nullable|string|max:1000',
        ]);

        $order = PembangunanUnitVendorOrder::findOrFail($id);

        if ($order->status !== 'ditolak') {
            return back()->with('error', 'Hanya pengajuan yang ditolak yang dapat diajukan ulang.');
        }

        $order->update([
            'status' => 'diproses',
            'catatan' => $request->filled('catatan') ? $request->catatan : $order->catatan,
            'alasan_tolak' => null,
        ]);

        $pengaju = Auth::user()->nama_lengkap ?? Auth::user()->name ?? Auth::user()->username ?? 'Admin Gudang';
        $this->sendVendorGroupNotification(
            $order,
            'notifications.whatsapp.pembangunan_unit.vendor_resubmit',
            ['pengaju' => $pengaju]
        );

        return redirect()
            ->route('gudang.pekerjaanVendor.show', $order->id)
            ->with('success', 'Pengajuan pekerjaan vendor berhasil diajukan ulang.');
    }

    public function destroy($id)
    {
        $order = PembangunanUnitVendorOrder::findOrFail($id);

        if ($order->status === 'selesai') {
            return back()->with('error', 'Pengajuan pekerjaan vendor yang sudah di-ACC (Selesai) tidak dapat dihapus.');
        }

        DB::transaction(function () use ($order) {
            $order->details()->delete();
            $order->delete();
        });

        return redirect()
            ->route('gudang.pekerjaanVendor.index')
            ->with('success', 'Pengajuan pekerjaan vendor berhasil dihapus.');
    }
}
