<?php

namespace App\Http\Controllers\Legal;

use App\Http\Controllers\Controller;
use App\Models\LegalOrderSertifikat;
use App\Models\LegalSertifikat;
use App\Services\NotificationPribadiService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class OrderSertifikatController extends Controller
{
    public function __construct(
        protected NotificationPribadiService $notification
    ) {}

    public function index(Request $request): View
    {
        $perumahanList = LegalSertifikat::perumahanUbs();
        $access = $this->resolveAccessMode($request);
        $canSwitchPreview = $access['canSwitchPreview'];
        $isKprMode = $access['isKprMode'];

        $ubsId = LegalSertifikat::resolveSelectedUbsId(
            $request->has('ubs_id') ? (string) $request->input('ubs_id', '') : null,
            $perumahanList,
            $isKprMode
        );

        // Default status filter: hanya menampilkan Menunggu Konfirmasi & Diproses (order aktif)
        $statusFilter = (string) $request->input('status', 'aktif');
        $allowedStatusFilters = [
            'aktif',
            'semua',
            LegalOrderSertifikat::STATUS_MENUNGGU_KONFIRMASI,
            LegalOrderSertifikat::STATUS_DIPROSES,
            LegalOrderSertifikat::STATUS_SELESAI,
        ];
        if (! in_array($statusFilter, $allowedStatusFilters, true)) {
            $statusFilter = 'aktif';
        }

        $search = trim((string) $request->input('search', ''));

        $baseQuery = LegalOrderSertifikat::query()
            ->where('ubs_id', (int) $ubsId);

        if ($search !== '') {
            $baseQuery->where(function (Builder $q) use ($search) {
                $q->where('nomor_order', 'like', "%{$search}%")
                    ->orWhere('keperluan', 'like', "%{$search}%")
                    ->orWhereHas('sertifikat', function (Builder $sq) use ($search) {
                        $sq->withTrashed()
                            ->where('nama_sertifikat', 'like', "%{$search}%")
                            ->orWhere('nomor_hgb_nibel', 'like', "%{$search}%");
                    });
            });
        }

        $statusCounts = (clone $baseQuery)
            ->selectRaw('status, COUNT(*) as aggregate_count')
            ->groupBy('status')
            ->pluck('aggregate_count', 'status');

        $summary = [
            'menunggu_konfirmasi' => (int) ($statusCounts[LegalOrderSertifikat::STATUS_MENUNGGU_KONFIRMASI] ?? 0),
            'diproses' => (int) ($statusCounts[LegalOrderSertifikat::STATUS_DIPROSES] ?? 0),
            'selesai' => (int) ($statusCounts[LegalOrderSertifikat::STATUS_SELESAI] ?? 0),
        ];
        $summary['aktif'] = $summary['menunggu_konfirmasi'] + $summary['diproses'];
        $summary['semua'] = $summary['aktif'] + $summary['selesai'];

        $tableQuery = clone $baseQuery;
        if ($statusFilter === 'aktif') {
            $tableQuery->whereIn('status', LegalOrderSertifikat::ACTIVE_STATUSES);
        } elseif ($statusFilter === 'semua') {
            $tableQuery->where('status', '!=', LegalOrderSertifikat::STATUS_DIBATALKAN);
        } else {
            $tableQuery->where('status', $statusFilter);
        }

        $orders = $tableQuery
            ->with([
                'ubs',
                'sertifikat',
                'dimintaOleh',
                'dikonfirmasiOleh',
                'diselesaikanOleh',
                'dibatalkanOleh',
            ])
            ->orderByRaw("CASE status WHEN 'menunggu_konfirmasi' THEN 1 WHEN 'diproses' THEN 2 WHEN 'selesai' THEN 3 ELSE 4 END")
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        return view('legal.order.index', [
            'orders' => $orders,
            'perumahanList' => $perumahanList,
            'summary' => $summary,
            'isKprMode' => $isKprMode,
            'canSwitchPreview' => $canSwitchPreview,
            'filters' => [
                'mode' => $isKprMode ? 'kpr' : 'legal',
                'ubs_id' => $ubsId,
                'status' => $statusFilter,
                'search' => $search,
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'sertifikat_id' => ['required', 'integer', 'exists:legal_sertifikat,id'],
            'keperluan' => ['required', 'string', 'max:2000'],
            'target_tanggal' => ['nullable', 'date'],
        ], [
            'sertifikat_id.required' => 'Sertifikat wajib dipilih.',
            'keperluan.required' => 'Keperluan order wajib diisi.',
            'target_tanggal.date' => 'Format target tanggal tidak valid.',
        ]);

        $sertifikat = LegalSertifikat::with('ubs')->findOrFail((int) $validated['sertifikat_id']);

        if (! $sertifikat->isBlok()) {
            return redirect()->back()->with('error', 'Pengajuan order hanya diperbolehkan untuk sertifikat berjenis Blok.');
        }

        if ($sertifikat->isArchived()) {
            return redirect()->back()->with('error', 'Sertifikat yang sedang diarsipkan tidak dapat di-order.');
        }

        $hasActiveOrder = LegalOrderSertifikat::where('sertifikat_id', $sertifikat->id)
            ->aktif()
            ->exists();

        if ($hasActiveOrder) {
            return redirect()->back()->with('error', "Sertifikat {$sertifikat->nama_sertifikat} masih memiliki order aktif. Silakan edit atau batalkan di menu Order Sertifikat.");
        }

        $order = DB::transaction(function () use ($sertifikat, $validated) {
            return LegalOrderSertifikat::create([
                'nomor_order' => LegalOrderSertifikat::generateNomorOrder(),
                'ubs_id' => $sertifikat->ubs_id,
                'sertifikat_id' => $sertifikat->id,
                'keperluan' => trim($validated['keperluan']),
                'target_tanggal' => ($validated['target_tanggal'] ?? null) ?: null,
                'status' => LegalOrderSertifikat::STATUS_MENUNGGU_KONFIRMASI,
                'diminta_oleh' => Auth::id(),
            ]);
        });

        $order->load(['ubs', 'sertifikat', 'dimintaOleh']);
        $this->notifyLegalStaff('notifications.whatsapp.legal.order_created', [
            'order' => $order,
            'namaSertifikat' => $sertifikat->nama_sertifikat,
            'kodeUbs' => $sertifikat->ubs?->kode_ubs ?? '-',
            'nomorHgb' => $sertifikat->nomor_hgb_nibel ?: '-',
            'statusSertifSaatIni' => $this->formatStatusSertifLengkap($sertifikat),
            'targetTanggal' => $this->formatTanggalIndo($order->target_tanggal),
            'pengaju' => $order->dimintaOleh?->nama_lengkap ?? Auth::user()?->nama_lengkap ?? '-',
            'tanggalDiajukan' => $order->created_at?->format('d/m/Y H:i') ?? now()->format('d/m/Y H:i'),
        ]);

        return redirect()->back()->with(
            'success',
            "Order {$order->nomor_order} untuk sertifikat {$sertifikat->nama_sertifikat} berhasil diajukan ke Staf Legal."
        );
    }

    public function update(Request $request, LegalOrderSertifikat $order): RedirectResponse
    {
        if (! $order->isAktif()) {
            return redirect()->back()->with('error', 'Order yang sudah selesai atau dibatalkan tidak dapat diubah.');
        }

        $validated = $request->validate([
            'keperluan' => ['required', 'string', 'max:2000'],
            'target_tanggal' => ['nullable', 'date'],
        ], [
            'keperluan.required' => 'Keperluan order wajib diisi.',
            'target_tanggal.date' => 'Format target tanggal tidak valid.',
        ]);

        $newKeperluan = trim($validated['keperluan']);
        $newTargetTanggal = ($validated['target_tanggal'] ?? null) ?: null;

        $oldKeperluan = $order->keperluan;
        $oldTargetRaw = $order->target_tanggal?->format('Y-m-d');

        $keperluanBerubah = $oldKeperluan !== $newKeperluan;
        $targetTanggalBerubah = $oldTargetRaw !== $newTargetTanggal;

        if (! $keperluanBerubah && ! $targetTanggalBerubah) {
            return redirect()->back()->with('success', 'Tidak ada perubahan pada detail order.');
        }

        $oldTargetLabel = $this->formatTanggalIndo($order->target_tanggal);

        $order->update([
            'keperluan' => $newKeperluan,
            'target_tanggal' => $newTargetTanggal,
        ]);

        $order->refresh();
        $order->load(['ubs', 'sertifikat']);
        $sertifikat = $order->sertifikat;

        $this->notifyLegalStaff('notifications.whatsapp.legal.order_updated', [
            'order' => $order,
            'namaSertifikat' => $sertifikat?->nama_sertifikat ?? '-',
            'kodeUbs' => $order->ubs?->kode_ubs ?? '-',
            'nomorHgb' => $sertifikat?->nomor_hgb_nibel ?: '-',
            'pengubah' => Auth::user()?->nama_lengkap ?? '-',
            'waktuUbah' => now()->format('d/m/Y H:i'),
            'targetTanggalBerubah' => $targetTanggalBerubah,
            'targetTanggalLama' => $oldTargetLabel,
            'targetTanggalBaru' => $this->formatTanggalIndo($order->target_tanggal),
            'keperluanBerubah' => $keperluanBerubah,
            'keperluanLama' => $oldKeperluan,
            'keperluanBaru' => $order->keperluan,
        ]);

        return redirect()->back()->with('success', "Detail order {$order->nomor_order} berhasil diperbarui.");
    }

    public function cancel(Request $request, LegalOrderSertifikat $order): RedirectResponse
    {
        if (! $order->isAktif()) {
            return redirect()->back()->with('error', 'Order yang sudah selesai atau dibatalkan tidak dapat dibatalkan.');
        }

        $validated = $request->validate([
            'alasan_batal' => ['nullable', 'string', 'max:1000'],
        ]);

        $alasanBatal = trim((string) ($validated['alasan_batal'] ?? ''));
        $statusSebelumnya = $order->status_label;

        $order->update([
            'status' => LegalOrderSertifikat::STATUS_DIBATALKAN,
            'alasan_batal' => $alasanBatal !== '' ? $alasanBatal : null,
            'dibatalkan_oleh' => Auth::id(),
            'dibatalkan_at' => now(),
        ]);

        $order->load(['ubs', 'sertifikat', 'dibatalkanOleh']);
        $sertifikat = $order->sertifikat;

        $this->notifyLegalStaff('notifications.whatsapp.legal.order_cancelled', [
            'order' => $order,
            'namaSertifikat' => $sertifikat?->nama_sertifikat ?? '-',
            'kodeUbs' => $order->ubs?->kode_ubs ?? '-',
            'nomorHgb' => $sertifikat?->nomor_hgb_nibel ?: '-',
            'statusSebelumnya' => $statusSebelumnya,
            'targetTanggal' => $this->formatTanggalIndo($order->target_tanggal),
            'alasanBatal' => $order->alasan_batal ?: '-',
            'pembatal' => $order->dibatalkanOleh?->nama_lengkap ?? Auth::user()?->nama_lengkap ?? '-',
            'waktuBatal' => $order->dibatalkan_at?->format('d/m/Y H:i') ?? now()->format('d/m/Y H:i'),
        ]);

        return redirect()->back()->with('success', "Order {$order->nomor_order} telah dibatalkan.");
    }

    public function process(LegalOrderSertifikat $order): RedirectResponse
    {
        if ($order->status !== LegalOrderSertifikat::STATUS_MENUNGGU_KONFIRMASI) {
            return redirect()->back()->with('error', 'Hanya order berstatus Menunggu Konfirmasi yang dapat diproses.');
        }

        $order->update([
            'status' => LegalOrderSertifikat::STATUS_DIPROSES,
            'dikonfirmasi_oleh' => Auth::id(),
            'dikonfirmasi_at' => now(),
        ]);

        return redirect()->back()->with('success', "Order {$order->nomor_order} telah dikonfirmasi (Diproses).");
    }

    public function editSertifikat(Request $request, LegalOrderSertifikat $order): View|RedirectResponse
    {
        $order->load([
            'ubs',
            'sertifikat.ubs',
            'dimintaOleh',
            'dikonfirmasiOleh',
            'diselesaikanOleh',
            'dibatalkanOleh',
        ]);

        $sertifikat = $order->sertifikat;
        if (! $sertifikat) {
            return redirect()
                ->route('legal.order.index', ['ubs_id' => $order->ubs_id])
                ->with('error', 'Data sertifikat untuk order ini tidak ditemukan.');
        }

        $access = $this->resolveAccessMode($request);
        $isKprMode = $access['isKprMode'];
        $user = Auth::user();

        return view('legal.order.edit-sertifikat', [
            'order' => $order,
            'sertifikat' => $sertifikat,
            'perumahanList' => LegalSertifikat::perumahanUbs(),
            'isKprMode' => $isKprMode,
            'canEditSertifikat' => ! $isKprMode
                && $user !== null
                && $user->can('legal.order-sertifikat.konfirmasi-proses')
                && $order->isAktif()
                && ! $sertifikat->trashed(),
        ]);
    }

    public function updateSertifikat(Request $request, LegalOrderSertifikat $order): RedirectResponse
    {
        if (! $order->isAktif()) {
            return redirect()->back()->with('error', 'Order sudah tidak aktif.');
        }

        $sertifikat = LegalSertifikat::findOrFail($order->sertifikat_id);
        $allowedUbsIds = LegalSertifikat::perumahanUbs()->pluck('id')->all();

        $validated = $request->validate(
            LegalSertifikat::validationRules($allowedUbsIds),
            LegalSertifikat::validationMessages()
        );

        $tandaiSelesai = $request->boolean('tandai_selesai');

        $hasChanges = DB::transaction(function () use ($sertifikat, $validated, $order, $tandaiSelesai) {
            $changed = $sertifikat->applyValidatedUpdate($validated, $order->id, Auth::id());

            if ($tandaiSelesai) {
                $order->update([
                    'status' => LegalOrderSertifikat::STATUS_SELESAI,
                    'dikonfirmasi_oleh' => $order->dikonfirmasi_oleh ?? Auth::id(),
                    'dikonfirmasi_at' => $order->dikonfirmasi_at ?? now(),
                    'diselesaikan_oleh' => Auth::id(),
                    'diselesaikan_at' => now(),
                ]);
            } elseif ($order->status === LegalOrderSertifikat::STATUS_MENUNGGU_KONFIRMASI) {
                $order->update([
                    'status' => LegalOrderSertifikat::STATUS_DIPROSES,
                    'dikonfirmasi_oleh' => Auth::id(),
                    'dikonfirmasi_at' => now(),
                ]);
            }

            return $changed;
        });

        if ($tandaiSelesai) {
            $msg = "Sertifikat {$sertifikat->nama_sertifikat} diperbarui dan order {$order->nomor_order} ditandai Selesai.";
        } elseif ($hasChanges) {
            $msg = "Sertifikat {$sertifikat->nama_sertifikat} diperbarui (riwayat tercatat terkait order {$order->nomor_order}).";
        } else {
            $msg = "Order {$order->nomor_order} diperbarui menjadi Diproses.";
        }

        return redirect()
            ->route('legal.order.index', ['ubs_id' => $order->ubs_id])
            ->with('success', $msg);
    }

    /**
     * @return array{hasViewAll: bool, canSwitchPreview: bool, isKprMode: bool}
     */
    private function resolveAccessMode(Request $request): array
    {
        $user = Auth::user();
        $hasViewAll = $user !== null && $user->can('legal.sertifikat.view-all');
        $canSwitchPreview = $user !== null && $user->hasRole('Superadmin');
        $isKprMode = ! $hasViewAll || ($canSwitchPreview && $request->input('mode') === 'kpr');

        return [
            'hasViewAll' => $hasViewAll,
            'canSwitchPreview' => $canSwitchPreview,
            'isKprMode' => $isKprMode,
        ];
    }

    private function formatTanggalIndo($date): string
    {
        return $date ? $date->copy()->locale('id')->translatedFormat('d M Y') : '-';
    }

    private function formatStatusSertifLengkap(LegalSertifikat $sertifikat): string
    {
        $label = $sertifikat->status_sertif_label;
        $sub = $sertifikat->status_tebus_ambil_label;

        return $sub ? "{$label} ({$sub})" : $label;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function notifyLegalStaff(string $view, array $data): void
    {
        $noHp = trim((string) env('FONNTE_NO_STAF_LEGAL', ''));
        if ($noHp === '') {
            Log::warning('FONNTE_NO_STAF_LEGAL belum diisi di .env; notifikasi WA order legal dilewati.');
            return;
        }

        try {
            $message = view($view, $data)->render();
            $this->notification->sendWhatsApp($noHp, $message);
        } catch (\Throwable $e) {
            Log::error('Gagal kirim notifikasi WA Order Sertifikat Legal: ' . $e->getMessage());
        }
    }
}
