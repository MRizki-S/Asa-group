<?php

namespace App\Http\Controllers\Legal;

use App\Exports\LegalSertifikatExport;
use App\Exports\LegalSertifikatTemplateExport;
use App\Http\Controllers\Controller;
use App\Imports\LegalSertifikatImportService;
use App\Models\LegalSertifikat;
use App\Models\LegalSertifikatHistory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class SertifikatController extends Controller
{
    public function index(Request $request): View
    {
        $context = $this->buildFilteredContext($request);
        $allowedUbsIds = $context['perumahanList']->pluck('id')->all();

        $perPageOption = $context['filters']['per_page'];
        $perPageValue = $perPageOption === 'semua'
            ? max(1, (clone $context['tableQuery'])->count())
            : (int) $perPageOption;

        $sertifikats = $context['tableQuery']
            ->with(['ubs', 'updatedBy', 'activeOrder'])
            ->withCount('histories')
            ->orderBy('ubs_id')
            ->orderBy('nama_sertifikat')
            ->orderBy('id')
            ->paginate($perPageValue)
            ->withQueryString()
            ->onEachSide(1);

        $trashedCount = LegalSertifikat::onlyTrashed()
            ->whereIn('ubs_id', $allowedUbsIds)
            ->count();

        $archivedCount = LegalSertifikat::query()
            ->onlyArchived()
            ->where('ubs_id', (int) $context['filters']['ubs_id'])
            ->count();

        return view('legal.sertifikat.index', [
            'sertifikats' => $sertifikats,
            'perumahanList' => $context['perumahanList'],
            'summary' => $context['summary'],
            'trashedCount' => $trashedCount,
            'archivedCount' => $archivedCount,
            'isKprMode' => $context['isKprMode'],
            'canSwitchPreview' => $context['canSwitchPreview'],
            'filters' => $context['filters'],
        ]);
    }

    public function dashboard(Request $request): View
    {
        $perumahanList = LegalSertifikat::perumahanUbs();
        $access = $this->resolveAccessMode($request);

        $ubsId = $this->resolveSelectedUbsId($request, $perumahanList, ! $access['hasViewAll']);

        $jenisFilter = (string) $request->input('jenis_sertifikat', LegalSertifikat::JENIS_BLOK);
        if (! in_array($jenisFilter, [LegalSertifikat::JENIS_BLOK, 'semua'], true)) {
            $jenisFilter = LegalSertifikat::JENIS_BLOK;
        }

        $baseQuery = LegalSertifikat::query()
            ->activeNotArchived()
            ->where('ubs_id', (int) $ubsId);

        if ($jenisFilter === LegalSertifikat::JENIS_BLOK) {
            $baseQuery->where('jenis_sertifikat', LegalSertifikat::JENIS_BLOK);
        }

        $buildRecap = static function (array $items): array {
            $total = array_sum(array_column($items, 'count'));

            $rows = array_map(static function (array $item) use ($total): array {
                $pct = $total > 0 ? round(($item['count'] / $total) * 100, 1) : 0.0;

                return [
                    'key' => $item['key'],
                    'label' => $item['label'],
                    'color' => $item['color'] ?? '#10b981',
                    'count' => $item['count'],
                    'percent' => $pct,
                    'percent_label' => number_format($pct, 1, ',', '.') . '%',
                ];
            }, $items);

            return [
                'rows' => $rows,
                'total' => $total,
                'total_percent_label' => $total > 0 ? '100,0%' : '0,0%',
            ];
        };

        // 1. Rekap Status Sertipikat (Ready & Agunan saja)
        $statusSertifCounts = (clone $baseQuery)
            ->whereIn('status_sertif', [LegalSertifikat::STATUS_READY, LegalSertifikat::STATUS_AGUNAN])
            ->selectRaw('status_sertif, COUNT(*) as aggregate_count')
            ->groupBy('status_sertif')
            ->pluck('aggregate_count', 'status_sertif');

        $rekapStatusSertif = $buildRecap([
            [
                'key' => LegalSertifikat::STATUS_READY,
                'label' => 'Ready',
                'color' => '#059669',
                'count' => (int) ($statusSertifCounts[LegalSertifikat::STATUS_READY] ?? 0),
            ],
            [
                'key' => LegalSertifikat::STATUS_AGUNAN,
                'label' => 'Agunan',
                'color' => '#6ee7b7',
                'count' => (int) ($statusSertifCounts[LegalSertifikat::STATUS_AGUNAN] ?? 0),
            ],
        ]);

        // 2. Rekap Status Penjualan
        $penjualanMeta = [
            LegalSertifikat::PENJUALAN_KPR => ['label' => 'Terjual (KPR)', 'color' => '#2563eb'],
            LegalSertifikat::PENJUALAN_CASH_KERAS => ['label' => 'Terjual (Cash Keras)', 'color' => '#2563eb'],
            LegalSertifikat::PENJUALAN_CASH_BERTAHAP => ['label' => 'Terjual (Cash Bertahap)', 'color' => '#2563eb'],
            LegalSertifikat::PENJUALAN_BELUM_TERJUAL => ['label' => 'Belum Terjual', 'color' => '#2563eb'],
        ];
        $penjualanCounts = (clone $baseQuery)
            ->whereIn('status_penjualan', array_keys($penjualanMeta))
            ->selectRaw('status_penjualan, COUNT(*) as aggregate_count')
            ->groupBy('status_penjualan')
            ->pluck('aggregate_count', 'status_penjualan');

        $penjualanItems = [];
        foreach ($penjualanMeta as $key => $meta) {
            $penjualanItems[] = [
                'key' => $key,
                'label' => $meta['label'],
                'color' => $meta['color'],
                'count' => (int) ($penjualanCounts[$key] ?? 0),
            ];
        }
        $rekapPenjualan = $buildRecap($penjualanItems);

        // 3. Rekap Status Tebus (3 status saja: Belum Tebus, Proses Tebus, Sudah Tebus)
        $tebusMeta = [
            LegalSertifikat::TEBUS_BELUM_DITEBUS => ['label' => 'Belum Tebus', 'color' => '#dc2626'],
            LegalSertifikat::TEBUS_PROSES_TEBUS => ['label' => 'Proses Tebus', 'color' => '#dc2626'],
            LegalSertifikat::TEBUS_SUDAH_DITEBUS => ['label' => 'Sudah Tebus', 'color' => '#dc2626'],
        ];
        $tebusCounts = (clone $baseQuery)
            ->whereIn('status_tebus', array_keys($tebusMeta))
            ->selectRaw('status_tebus, COUNT(*) as aggregate_count')
            ->groupBy('status_tebus')
            ->pluck('aggregate_count', 'status_tebus');

        $tebusItems = [];
        foreach ($tebusMeta as $key => $meta) {
            $tebusItems[] = [
                'key' => $key,
                'label' => $meta['label'],
                'color' => $meta['color'],
                'count' => (int) ($tebusCounts[$key] ?? 0),
            ];
        }
        $rekapTebus = $buildRecap($tebusItems);

        return view('legal.sertifikat.dashboard', [
            'perumahanList' => $perumahanList,
            'ubsId' => $ubsId,
            'jenisFilter' => $jenisFilter,
            'rekapStatusSertif' => $rekapStatusSertif,
            'rekapPenjualan' => $rekapPenjualan,
            'rekapTebus' => $rekapTebus,
        ]);
    }

    public function export(Request $request): BinaryFileResponse
    {
        $context = $this->buildFilteredContext($request);
        $filters = $context['filters'];
        $selectedUbs = $context['perumahanList']->firstWhere('id', (int) $filters['ubs_id'])
            ?? $context['perumahanList']->firstOrFail();

        $exportQuery = clone $context['tableQuery'];
        if ($context['isKprMode']) {
            $exportQuery->where('jenis_sertifikat', LegalSertifikat::JENIS_BLOK);
        }

        $sertifikats = $exportQuery
            ->orderBy('nama_sertifikat')
            ->orderBy('id')
            ->get();

        // Hitung summary sesuai baris yang benar-benar ter-export saat status_sertif difilter atau mode KPR aktif
        $exportSummary = ($filters['status_sertif'] === '' && ! $context['isKprMode'])
            ? $context['summary']
            : [
                'total' => $sertifikats->count(),
                'ready' => $sertifikats->where('status_sertif', LegalSertifikat::STATUS_READY)->count(),
                'agunan' => $sertifikats->where('status_sertif', LegalSertifikat::STATUS_AGUNAN)->count(),
                'proses_bpn' => $sertifikats->where('status_sertif', LegalSertifikat::STATUS_PROSES_BPN)->count(),
                'belum_proses_bpn' => $sertifikats->where('status_sertif', LegalSertifikat::STATUS_BELUM_PROSES_BPN)->count(),
            ];

        $activeFilterLabels = [];
        if ($filters['jenis_sertifikat'] !== '') {
            $activeFilterLabels['Jenis'] = LegalSertifikat::JENIS_LABELS[$filters['jenis_sertifikat']] ?? $filters['jenis_sertifikat'];
        }
        if ($filters['status_sertif'] !== '') {
            $activeFilterLabels['Status Sertip'] = LegalSertifikat::STATUS_SERTIF_LABELS[$filters['status_sertif']] ?? $filters['status_sertif'];
        }
        if ($filters['status_penjualan'] === 'kosong') {
            $activeFilterLabels['Penjualan'] = 'Belum Ada / Kosong';
        } elseif ($filters['status_penjualan'] !== '') {
            $activeFilterLabels['Penjualan'] = LegalSertifikat::PENJUALAN_LABELS[$filters['status_penjualan']] ?? $filters['status_penjualan'];
        }
        if ($filters['status_tebus_ambil'] !== '') {
            $activeFilterLabels['Tebus/Ambil'] = $filters['status_tebus_ambil'];
        }
        if ($filters['search'] !== '') {
            $activeFilterLabels['Cari'] = '"' . $filters['search'] . '"';
        }

        $filename = sprintf(
            'Sirkulasi-Sertifikat-%s-%s.xlsx',
            $selectedUbs->kode_ubs,
            now()->format('Ymd-His')
        );

        return Excel::download(
            new LegalSertifikatExport($sertifikats, $selectedUbs, $exportSummary, $activeFilterLabels),
            $filename
        );
    }

    public function importPage(Request $request): View
    {
        $perumahanList = LegalSertifikat::perumahanUbs();
        $selectedUbsId = $this->resolveSelectedUbsId($request, $perumahanList, false);

        return view('legal.sertifikat.import', [
            'perumahanList' => $perumahanList,
            'selectedUbsId' => $selectedUbsId,
        ]);
    }

    public function downloadTemplate(Request $request): BinaryFileResponse
    {
        $perumahanList = LegalSertifikat::perumahanUbs();
        $ubsId = $this->resolveSelectedUbsId($request, $perumahanList, false);
        $selectedUbs = $perumahanList->firstWhere('id', (int) $ubsId) ?? $perumahanList->firstOrFail();

        $filename = sprintf(
            'Template-Import-Sertifikat-%s.xlsx',
            $selectedUbs->kode_ubs
        );

        return Excel::download(new LegalSertifikatTemplateExport($selectedUbs), $filename);
    }

    public function importPreview(Request $request, LegalSertifikatImportService $importService): JsonResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls', 'max:5120'],
            'ubs_id' => ['nullable', 'integer'],
        ], [
            'file.required' => 'File Excel wajib dipilih.',
            'file.mimes' => 'Format file harus .xlsx atau .xls.',
            'file.max' => 'Ukuran file maksimal 5 MB.',
        ]);

        try {
            $expectedUbsId = $request->filled('ubs_id') ? (int) $request->input('ubs_id') : null;
            $result = $importService->parseAndValidate($request->file('file'), $expectedUbsId);
        } catch (RuntimeException $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 422);
        }

        $canSave = $result['summary']['error'] === 0 && $result['summary']['valid'] > 0;
        $token = null;

        if ($canSave) {
            $token = (string) Str::uuid();
            Cache::put(
                $this->importCacheKey($token),
                [
                    'user_id' => Auth::id(),
                    'ubs_id' => $result['ubs']['id'],
                    'payloads' => collect($result['rows'])->pluck('payload')->all(),
                ],
                now()->addMinutes(30)
            );
        }

        $previewRows = collect($result['rows'])->map(fn (array $row) => [
            'row_number' => $row['row_number'],
            'is_valid' => $row['is_valid'],
            'is_duplicate_hgb' => $row['is_duplicate_hgb'],
            'errors' => $row['errors'],
            'display' => $row['display'],
        ])->all();

        return response()->json([
            'token' => $token,
            'ubs' => $result['ubs'],
            'summary' => $result['summary'],
            'rows' => $previewRows,
        ]);
    }

    public function importStore(Request $request, LegalSertifikatImportService $importService): RedirectResponse
    {
        $request->validate([
            'import_token' => ['required', 'string'],
        ], [
            'import_token.required' => 'Token preview import tidak ditemukan. Silakan preview ulang file Excel Anda.',
        ]);

        $token = (string) $request->input('import_token');
        $cacheKey = $this->importCacheKey($token);
        $cached = Cache::get($cacheKey);

        if (! is_array($cached) || ($cached['user_id'] ?? null) !== Auth::id() || empty($cached['payloads'])) {
            return redirect()
                ->route('legal.sertifikat.import')
                ->with('error', 'Sesi preview import sudah kedaluwarsa atau tidak valid. Silakan upload dan preview ulang.');
        }

        $ubsId = (int) $cached['ubs_id'];
        $payloads = $cached['payloads'];

        $concurrentDuplicates = $importService->findConcurrentDuplicateHgbs($ubsId, $payloads);
        if ($concurrentDuplicates->isNotEmpty()) {
            Cache::forget($cacheKey);

            return redirect()
                ->route('legal.sertifikat.import', ['ubs_id' => $ubsId])
                ->with('error', 'Import dibatalkan karena Nomor HGB sudah terdaftar: ' . $concurrentDuplicates->take(3)->implode(', '));
        }

        $insertedCount = 0;
        $userId = Auth::id();

        DB::transaction(function () use ($payloads, $userId, &$insertedCount) {
            foreach ($payloads as $payload) {
                $sertifikat = LegalSertifikat::create([
                    'ubs_id' => $payload['ubs_id'],
                    'jenis_sertifikat' => $payload['jenis_sertifikat'],
                    'nama_sertifikat' => $payload['nama_sertifikat'],
                    'nomor_hgb_nibel' => $payload['nomor_hgb_nibel'],
                    'status_sertif' => $payload['status_sertif'],
                    'luas_bidang' => $payload['luas_bidang'],
                    'status_penjualan' => $payload['status_penjualan'],
                    'keterangan' => $payload['keterangan'],
                    'status_tebus' => $payload['status_tebus'],
                    'status_pengambilan' => $payload['status_pengambilan'],
                    'created_by' => $userId,
                    'updated_by' => $userId,
                ]);

                $sertifikat->recordHistory(LegalSertifikatHistory::AKSI_IMPORT, [], null, $userId);
                $insertedCount++;
            }
        });

        Cache::forget($cacheKey);

        return redirect()
            ->route('legal.sertifikat.index', ['ubs_id' => $ubsId])
            ->with('success', "Berhasil mengimport {$insertedCount} data sertifikat ke master dan mencatat riwayat awal.");
    }

    private function importCacheKey(string $token): string
    {
        return 'legal_sertifikat_import:' . $token;
    }

    /**
     * Membangun query filter & summary bersama untuk halaman daftar dan export Excel.
     *
     * @return array{
     *     perumahanList: \Illuminate\Database\Eloquent\Collection,
     *     tableQuery: Builder,
     *     summary: array{total: int, ready: int, agunan: int, proses_bpn: int, belum_proses_bpn: int},
     *     isKprMode: bool,
     *     canSwitchPreview: bool,
     *     filters: array<string, string>
     * }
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

    private function buildFilteredContext(Request $request): array
    {
        $perumahanList = LegalSertifikat::perumahanUbs();

        $access = $this->resolveAccessMode($request);
        $canSwitchPreview = $access['canSwitchPreview'];
        $isKprMode = $access['isKprMode'];

        // Default filter:
        // - Tidak ada opsi gabungan semua perumahan (selalu pilih 1 perumahan, default Asa Dreamland / ADL)
        // - KPR: default jenis 'blok', Legal: semua jenis di perumahan terpilih
        $ubsId = $this->resolveSelectedUbsId($request, $perumahanList, $isKprMode);
        $jenisSertifikat = $request->has('jenis_sertifikat')
            ? (string) $request->input('jenis_sertifikat', '')
            : ($isKprMode ? LegalSertifikat::JENIS_BLOK : '');

        $statusSertif = (string) $request->input('status_sertif', '');
        $statusPenjualan = (string) $request->input('status_penjualan', '');
        $statusTebusAmbil = (string) $request->input('status_tebus_ambil', '');
        $search = trim((string) $request->input('search', ''));
        $perPage = (string) $request->input('per_page', '25');
        if (! in_array($perPage, ['25', '50', '100', 'semua'], true)) {
            $perPage = '25';
        }

        $baseQuery = LegalSertifikat::query()
            ->activeNotArchived()
            ->where('ubs_id', (int) $ubsId);

        if ($jenisSertifikat !== '' && array_key_exists($jenisSertifikat, LegalSertifikat::JENIS_LABELS)) {
            $baseQuery->where('jenis_sertifikat', $jenisSertifikat);
        }

        if ($statusPenjualan === 'kosong') {
            $baseQuery->whereNull('status_penjualan');
        } elseif ($statusPenjualan !== '' && array_key_exists($statusPenjualan, LegalSertifikat::PENJUALAN_LABELS)) {
            $baseQuery->where('status_penjualan', $statusPenjualan);
        }

        $this->applyStatusTebusAmbilFilter($baseQuery, $statusTebusAmbil);

        if ($search !== '') {
            $baseQuery->where(function (Builder $q) use ($search) {
                $q->where('nama_sertifikat', 'like', "%{$search}%")
                    ->orWhere('nomor_hgb_nibel', 'like', "%{$search}%")
                    ->orWhere('keterangan', 'like', "%{$search}%")
                    ->orWhere('luas_bidang', 'like', "%{$search}%");
            });
        }

        // Summary counter dihitung sebelum filter status_sertif agar breakdown 4 status tetap terlihat
        $statusCounts = (clone $baseQuery)
            ->selectRaw('status_sertif, COUNT(*) as aggregate_count')
            ->groupBy('status_sertif')
            ->pluck('aggregate_count', 'status_sertif');

        $summary = [
            'total' => (int) $statusCounts->sum(),
            'ready' => (int) ($statusCounts[LegalSertifikat::STATUS_READY] ?? 0),
            'agunan' => (int) ($statusCounts[LegalSertifikat::STATUS_AGUNAN] ?? 0),
            'proses_bpn' => (int) ($statusCounts[LegalSertifikat::STATUS_PROSES_BPN] ?? 0),
            'belum_proses_bpn' => (int) ($statusCounts[LegalSertifikat::STATUS_BELUM_PROSES_BPN] ?? 0),
        ];

        $tableQuery = clone $baseQuery;
        if ($statusSertif !== '' && array_key_exists($statusSertif, LegalSertifikat::STATUS_SERTIF_LABELS)) {
            $tableQuery->where('status_sertif', $statusSertif);
        }

        return [
            'perumahanList' => $perumahanList,
            'tableQuery' => $tableQuery,
            'summary' => $summary,
            'isKprMode' => $isKprMode,
            'canSwitchPreview' => $canSwitchPreview,
            'filters' => [
                'mode' => $isKprMode ? 'kpr' : 'legal',
                'ubs_id' => $ubsId,
                'jenis_sertifikat' => $jenisSertifikat,
                'status_sertif' => $statusSertif,
                'status_penjualan' => $statusPenjualan,
                'status_tebus_ambil' => $statusTebusAmbil,
                'search' => $search,
                'per_page' => $perPage,
            ],
        ];
    }

    public function show(Request $request, int $id): View
    {
        $sertifikat = LegalSertifikat::withTrashed()
            ->with([
                'ubs',
                'createdBy',
                'updatedBy',
                'archivedBy',
                'histories.changedBy',
                'histories.order',
            ])
            ->findOrFail($id);

        $access = $this->resolveAccessMode($request);
        $isKprMode = $access['isKprMode'];

        $histories = $sertifikat->histories;
        $chronological = $histories->sortBy([
            ['created_at', 'asc'],
            ['id', 'asc'],
        ])->values();

        $statusFlow = [];
        foreach ($chronological as $log) {
            if ($log->jenis_aksi === LegalSertifikatHistory::AKSI_DELETE) {
                $statusFlow[] = [
                    'status_sertif' => 'deleted',
                    'status_sertif_label' => 'Dihapus dari Master',
                    'sub_status_label' => $log->status_sertif_lama_label,
                    'tanggal' => $log->created_at?->format('d M Y H:i'),
                    'is_order' => false,
                ];
                continue;
            }

            $isInitial = in_array($log->jenis_aksi, [
                LegalSertifikatHistory::AKSI_CREATE,
                LegalSertifikatHistory::AKSI_IMPORT,
            ], true);

            if ($isInitial || $log->hasStatusTransition()) {
                $subLabel = $log->status_sertif_baru === LegalSertifikat::STATUS_READY
                    ? $log->status_pengambilan_baru_label
                    : ($log->status_tebus_baru_label ?? $log->status_pengambilan_baru_label);

                $statusFlow[] = [
                    'status_sertif' => $log->status_sertif_baru,
                    'status_sertif_label' => $log->status_sertif_baru_label ?? '-',
                    'sub_status_label' => $subLabel,
                    'tanggal' => $log->created_at?->format('d M Y H:i'),
                    'is_order' => $log->order_id !== null,
                ];
            }
        }

        $ubsMap = LegalSertifikat::perumahanUbs()->pluck('nama_ubs', 'id')->all();

        $fieldLabels = [
            'ubs_id' => 'Perumahan',
            'jenis_sertifikat' => 'Jenis Sertifikat',
            'nama_sertifikat' => 'Blok / Nama Sertifikat',
            'nomor_hgb_nibel' => 'Nomor HGB / NIBEL',
            'status_sertif' => 'Status Sertip',
            'luas_bidang' => 'Luas Bidang',
            'status_penjualan' => 'Status Penjualan',
            'keterangan' => 'Keterangan',
            'status_tebus' => 'Status Tebus',
            'status_pengambilan' => 'Status Pengambilan',
        ];

        return view('legal.sertifikat.show', [
            'sertifikat' => $sertifikat,
            'histories' => $histories,
            'statusFlow' => $statusFlow,
            'ubsMap' => $ubsMap,
            'fieldLabels' => $fieldLabels,
            'isKprMode' => $isKprMode,
        ]);
    }

    public function archivedIndex(Request $request): View
    {
        $perumahanList = LegalSertifikat::perumahanUbs();
        $ubsId = $this->resolveSelectedUbsId($request, $perumahanList, false);
        $jenisSertifikat = (string) $request->input('jenis_sertifikat', '');
        $statusSertif = (string) $request->input('status_sertif', '');
        $search = trim((string) $request->input('search', ''));

        $query = LegalSertifikat::query()
            ->onlyArchived()
            ->where('ubs_id', (int) $ubsId)
            ->with(['ubs', 'archivedBy'])
            ->withCount('histories');

        if ($jenisSertifikat !== '' && array_key_exists($jenisSertifikat, LegalSertifikat::JENIS_LABELS)) {
            $query->where('jenis_sertifikat', $jenisSertifikat);
        }

        if ($statusSertif !== '' && array_key_exists($statusSertif, LegalSertifikat::STATUS_SERTIF_LABELS)) {
            $query->where('status_sertif', $statusSertif);
        }

        if ($search !== '') {
            $query->where(function (Builder $q) use ($search) {
                $q->where('nama_sertifikat', 'like', "%{$search}%")
                    ->orWhere('nomor_hgb_nibel', 'like', "%{$search}%")
                    ->orWhere('keterangan', 'like', "%{$search}%")
                    ->orWhere('luas_bidang', 'like', "%{$search}%");
            });
        }

        $sertifikats = $query
            ->orderByDesc('archived_at')
            ->orderBy('nama_sertifikat')
            ->paginate(25)
            ->withQueryString();

        return view('legal.sertifikat.diarsipkan', [
            'sertifikats' => $sertifikats,
            'perumahanList' => $perumahanList,
            'filters' => [
                'ubs_id' => $ubsId,
                'jenis_sertifikat' => $jenisSertifikat,
                'status_sertif' => $statusSertif,
                'search' => $search,
            ],
        ]);
    }

    public function archive(LegalSertifikat $sertifikat): RedirectResponse
    {
        if ($sertifikat->isArchived()) {
            return redirect()->back()->with('success', 'Sertifikat sudah berada di arsip.');
        }

        DB::transaction(function () use ($sertifikat) {
            $before = $sertifikat->only(LegalSertifikat::TRACKED_FIELDS);
            $sertifikat->update([
                'archived_at' => now(),
                'archived_by' => Auth::id(),
                'updated_by' => Auth::id(),
            ]);
            $sertifikat->recordHistory(LegalSertifikatHistory::AKSI_ARCHIVE, $before);
        });

        return redirect()->back()->with('success', "Sertifikat \"{$sertifikat->nama_sertifikat}\" berhasil diarsipkan.");
    }

    public function unarchive(LegalSertifikat $sertifikat): RedirectResponse
    {
        if (! $sertifikat->isArchived()) {
            return redirect()->back()->with('success', 'Sertifikat sudah berada di daftar aktif.');
        }

        DB::transaction(function () use ($sertifikat) {
            $before = $sertifikat->only(LegalSertifikat::TRACKED_FIELDS);
            $sertifikat->update([
                'archived_at' => null,
                'archived_by' => null,
                'updated_by' => Auth::id(),
            ]);
            $sertifikat->recordHistory(LegalSertifikatHistory::AKSI_UNARCHIVE, $before);
        });

        return redirect()->back()->with('success', "Sertifikat \"{$sertifikat->nama_sertifikat}\" berhasil dikeluarkan dari arsip.");
    }

    public function arsip(Request $request): View
    {
        $perumahanList = LegalSertifikat::perumahanUbs();
        $allowedUbsIds = $perumahanList->pluck('id')->all();

        $search = trim((string) $request->input('search', ''));
        $ubsId = (string) $request->input('ubs_id', '');

        $query = LegalSertifikat::onlyTrashed()
            ->whereIn('ubs_id', $allowedUbsIds)
            ->with(['ubs', 'updatedBy'])
            ->withCount('histories');

        if ($ubsId !== '' && in_array((int) $ubsId, $allowedUbsIds, true)) {
            $query->where('ubs_id', (int) $ubsId);
        }

        if ($search !== '') {
            $query->where(function (Builder $q) use ($search) {
                $q->where('nama_sertifikat', 'like', "%{$search}%")
                    ->orWhere('nomor_hgb_nibel', 'like', "%{$search}%")
                    ->orWhere('keterangan', 'like', "%{$search}%");
            });
        }

        $arsipSertifikats = $query->orderByDesc('deleted_at')->paginate(20)->withQueryString();

        return view('legal.sertifikat.arsip', [
            'arsipSertifikats' => $arsipSertifikats,
            'perumahanList' => $perumahanList,
            'filters' => [
                'ubs_id' => $ubsId,
                'search' => $search,
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateSertifikat($request);
        $normalizedStatus = LegalSertifikat::normalizeStatusTebusAmbil(
            $validated['status_sertif'],
            $validated['status_tebus'] ?? null,
            $validated['status_pengambilan'] ?? null
        );

        DB::transaction(function () use ($validated, $normalizedStatus) {
            $sertifikat = LegalSertifikat::create([
                'ubs_id' => $validated['ubs_id'],
                'jenis_sertifikat' => $validated['jenis_sertifikat'],
                'nama_sertifikat' => trim($validated['nama_sertifikat']),
                'nomor_hgb_nibel' => $this->nullableTrim($validated['nomor_hgb_nibel'] ?? null),
                'status_sertif' => $validated['status_sertif'],
                'luas_bidang' => $this->nullableTrim($validated['luas_bidang'] ?? null),
                'status_penjualan' => ($validated['status_penjualan'] ?? null) ?: null,
                'keterangan' => $this->nullableTrim($validated['keterangan'] ?? null),
                'status_tebus' => $normalizedStatus['status_tebus'],
                'status_pengambilan' => $normalizedStatus['status_pengambilan'],
                'created_by' => Auth::id(),
                'updated_by' => Auth::id(),
            ]);

            $sertifikat->recordHistory(LegalSertifikatHistory::AKSI_CREATE);
        });

        return redirect()->back()->with('success', 'Data sertifikat berhasil ditambahkan dan riwayat awal tercatat.');
    }

    public function edit(LegalSertifikat $sertifikat): JsonResponse
    {
        $sertifikat->load('ubs');

        return response()->json([
            'id' => $sertifikat->id,
            'ubs_id' => $sertifikat->ubs_id,
            'nama_ubs' => $sertifikat->ubs?->nama_ubs,
            'jenis_sertifikat' => $sertifikat->jenis_sertifikat,
            'nama_sertifikat' => $sertifikat->nama_sertifikat,
            'nomor_hgb_nibel' => $sertifikat->nomor_hgb_nibel,
            'status_sertif' => $sertifikat->status_sertif,
            'luas_bidang' => $sertifikat->luas_bidang,
            'status_penjualan' => $sertifikat->status_penjualan,
            'keterangan' => $sertifikat->keterangan,
            'status_tebus' => $sertifikat->status_tebus,
            'status_pengambilan' => $sertifikat->status_pengambilan,
        ]);
    }

    public function update(Request $request, LegalSertifikat $sertifikat): RedirectResponse
    {
        $validated = $this->validateSertifikat($request);
        $hasChanges = $sertifikat->applyValidatedUpdate($validated, null, Auth::id());

        $message = $hasChanges
            ? 'Data sertifikat berhasil diperbarui dan riwayat perubahan tercatat.'
            : 'Tidak ada perubahan data yang disimpan.';

        return redirect()->back()->with('success', $message);
    }

    public function destroy(LegalSertifikat $sertifikat): RedirectResponse
    {
        DB::transaction(function () use ($sertifikat) {
            $before = $sertifikat->only(LegalSertifikat::TRACKED_FIELDS);
            $sertifikat->recordHistory(LegalSertifikatHistory::AKSI_DELETE, $before);
            $sertifikat->delete();
        });

        return redirect()->back()->with('success', 'Data sertifikat berhasil dihapus. Riwayat alur tetap tersimpan.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validateSertifikat(Request $request): array
    {
        $allowedUbsIds = LegalSertifikat::perumahanUbs()->pluck('id')->all();

        return $request->validate(
            LegalSertifikat::validationRules($allowedUbsIds),
            LegalSertifikat::validationMessages()
        );
    }

    private function resolveSelectedUbsId(Request $request, $perumahanList, bool $isKprMode): string
    {
        return LegalSertifikat::resolveSelectedUbsId(
            $request->has('ubs_id') ? (string) $request->input('ubs_id', '') : null,
            $perumahanList,
            $isKprMode
        );
    }

    private function applyStatusTebusAmbilFilter(Builder $query, string $filterValue): void
    {
        if ($filterValue === '') {
            return;
        }

        if ($filterValue === 'kosong') {
            $query->whereNull('status_tebus')->whereNull('status_pengambilan');
            return;
        }

        if (str_starts_with($filterValue, 'tebus:')) {
            $status = substr($filterValue, 6);
            if (array_key_exists($status, LegalSertifikat::TEBUS_LABELS)) {
                $query->where('status_tebus', $status);
            }
            return;
        }

        if (str_starts_with($filterValue, 'ambil:')) {
            $status = substr($filterValue, 6);
            if (array_key_exists($status, LegalSertifikat::PENGAMBILAN_LABELS)) {
                $query->where('status_pengambilan', $status);
            }
        }
    }

    private function nullableTrim(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $trimmed = trim($value);

        return $trimmed === '' ? null : $trimmed;
    }
}
