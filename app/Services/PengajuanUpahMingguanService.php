<?php

namespace App\Services;

use App\Models\MasterTukang;
use App\Models\PembangunanUnit;
use App\Models\PembangunanUnitQc;
use App\Models\PengajuanUpahMingguan;
use App\Models\UpahBoronganDetail;
use App\Models\UpahHarianTukang;
use App\Models\UpahHarianTukangAlokasi;
use App\Models\UpahHarianTukangDetail;
use App\Models\UpahHarianTukangRekap;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PengajuanUpahMingguanService
{
    public function __construct(
        protected PengajuanUpahHarianTukangService $harianService
    ) {}

    public function generateNomorPengajuan(): string
    {
        $today = now()->format('ymd');
        $prefix = 'UPH-' . $today . '-';
        $lastRecord = PengajuanUpahMingguan::where('nomor_pengajuan', 'like', $prefix . '%')
            ->orderBy('nomor_pengajuan', 'desc')
            ->first();

        $nextSeq = '0001';
        if ($lastRecord) {
            $lastSeq = (int) substr($lastRecord->nomor_pengajuan, -4);
            $nextSeq = str_pad($lastSeq + 1, 4, '0', STR_PAD_LEFT);
        }

        return $prefix . $nextSeq;
    }

    public function masterTukangHarianAbm()
    {
        return MasterTukang::where('status', true)
            ->where('jenis_tukang', 'harian')
            ->where('jenis_referensi', 'perumahan')
            ->orderBy('kode')
            ->get();
    }

    public function masterTukangHarianMangoon()
    {
        return MasterTukang::where('status', true)
            ->where('jenis_tukang', 'harian')
            ->where('jenis_referensi', 'mangoon')
            ->orderBy('kode')
            ->get();
    }

    public function masterTukangBorongan()
    {
        return MasterTukang::where('status', true)
            ->where('jenis_tukang', 'borongan')
            ->orderBy('kode')
            ->get();
    }

    public function pembangunanUnits()
    {
        return $this->harianService->pembangunanUnits();
    }

    public function pembangunanKawasans()
    {
        return $this->harianService->pembangunanKawasans();
    }

    public function pembangunanProyeks()
    {
        return $this->harianService->pembangunanProyeks();
    }

    public function getQcByUnit(int $pembangunanUnitId): array
    {
        $qcList = PembangunanUnitQc::where('pembangunan_unit_id', $pembangunanUnitId)
            ->orderBy('is_servis', 'asc')
            ->orderBy('qc_urutan_ke', 'asc')
            ->get(['id', 'master_qc_urutan_id', 'qc_urutan_ke', 'nama_qc', 'is_servis']);

        return $qcList->map(function ($item) {
            $prefix = $item->is_servis ? 'QC Servis ' : 'QC ';

            return [
                'id'           => $item->id,
                'qc_urutan_ke' => $item->qc_urutan_ke,
                'nama_qc'      => $item->nama_qc,
                'is_servis'    => (bool) $item->is_servis,
                'label'        => $prefix . $item->qc_urutan_ke . ' - ' . $item->nama_qc,
            ];
        })->values()->all();
    }

    public function decodeAndValidatePayload(string $payloadJson, bool $isSubmit = false): array
    {
        $data = json_decode($payloadJson, true);

        if (!is_array($data)) {
            throw ValidationException::withMessages([
                'payload' => 'Payload data tidak valid.',
            ]);
        }

        $periodeMulai = $data['periode_mulai'] ?? null;
        $periodeSelesai = $data['periode_selesai'] ?? null;
        $tanggalPengajuan = $data['tanggal_pengajuan'] ?? now()->format('Y-m-d');

        if (!$periodeMulai || !$periodeSelesai) {
            throw ValidationException::withMessages([
                'payload' => 'Periode mulai dan selesai wajib diisi.',
            ]);
        }

        if ($periodeSelesai < $periodeMulai) {
            throw ValidationException::withMessages([
                'payload' => 'Periode selesai tidak boleh lebih awal dari periode mulai.',
            ]);
        }

        $abmDetails = is_array($data['harian_abm'] ?? null) ? $data['harian_abm'] : [];
        $mangoonDetails = is_array($data['harian_mangoon'] ?? null) ? $data['harian_mangoon'] : [];
        $boronganRows = is_array($data['borongan'] ?? null) ? $data['borongan'] : [];

        if ($isSubmit && empty($abmDetails) && empty($mangoonDetails) && empty($boronganRows)) {
            throw ValidationException::withMessages([
                'payload' => 'Minimal harus mengisi satu data pada tab Upah Harian ABM, Mangoon, atau Borongan sebelum diajukan.',
            ]);
        }

        $this->validateDailyTukangList($abmDetails, 'perumahan');
        $this->validateDailyTukangList($mangoonDetails, 'mangoon');
        $this->validateBoronganRows($boronganRows);

        return [
            'tanggal_pengajuan' => $tanggalPengajuan,
            'periode_mulai'     => $periodeMulai,
            'periode_selesai'   => $periodeSelesai,
            'catatan'           => $data['catatan'] ?? null,
            'harian_abm'        => $abmDetails,
            'harian_mangoon'    => $mangoonDetails,
            'borongan'          => $boronganRows,
        ];
    }

    private function validateDailyTukangList(array $tukangDetails, string $jenisReferensi): void
    {
        if (empty($tukangDetails)) {
            return;
        }

        $tukangIds = collect($tukangDetails)
            ->pluck('tukang_id')
            ->filter()
            ->unique()
            ->values();

        if ($tukangIds->isEmpty()) {
            throw ValidationException::withMessages([
                'payload' => 'Payload tukang harian tidak valid.',
            ]);
        }

        $tukangs = MasterTukang::whereIn('id', $tukangIds)
            ->where('jenis_tukang', 'harian')
            ->pluck('jenis_referensi', 'id');

        if ($tukangs->count() !== $tukangIds->count()) {
            $label = $jenisReferensi === 'mangoon' ? 'Mangoon' : 'ABM';
            throw ValidationException::withMessages([
                'payload' => "Ada tukang harian {$label} yang tidak ditemukan atau bukan tukang harian.",
            ]);
        }

        if ($tukangs->filter(fn ($j) => $j !== $jenisReferensi)->isNotEmpty()) {
            $label = $jenisReferensi === 'mangoon' ? 'Mangoon' : 'ABM';
            throw ValidationException::withMessages([
                'payload' => "Ada tukang yang tidak sesuai dengan kategori Harian {$label}.",
            ]);
        }

        $label = $jenisReferensi === 'mangoon' ? 'Mangoon' : 'ABM';
        $namaMap = MasterTukang::whereIn('id', $tukangIds)->pluck('nama_tukang', 'id');

        foreach ($tukangDetails as $tukangPayload) {
            $tukangId = $tukangPayload['tukang_id'] ?? null;
            $namaTukang = $namaMap[$tukangId] ?? 'Tukang';

            foreach ($tukangPayload['details'] ?? [] as $dayPayload) {
                $hadir = (bool) ($dayPayload['status_kehadiran'] ?? false);
                if (!$hadir) {
                    continue;
                }

                $tanggal = $dayPayload['tanggal'] ?? '-';
                $jamNormal = (int) ($dayPayload['jam_kerja'] ?? 0);
                $totalJamAlokasi = collect($dayPayload['alokasi_normal'] ?? [])
                    ->filter(fn ($a) => !empty($a['referensi_id']) && (int) ($a['jam'] ?? 0) > 0)
                    ->sum(fn ($a) => (int) ($a['jam'] ?? 0));

                if ($totalJamAlokasi <= 0) {
                    throw ValidationException::withMessages([
                        'payload' => "Harian {$label} — {$namaTukang} pada tanggal {$tanggal}: aktivitas normal masih 0 jam. Silakan isi aktivitas atau matikan toggle Hadir.",
                    ]);
                }

                if ($jamNormal > 0 && $totalJamAlokasi > $jamNormal) {
                    throw ValidationException::withMessages([
                        'payload' => "Harian {$label} — {$namaTukang} pada tanggal {$tanggal}: total jam aktivitas ({$totalJamAlokasi} jam) melebihi jam normal ({$jamNormal} jam).",
                    ]);
                }
            }
        }
    }

    private function validateBoronganRows(array $rows): void
    {
        if (empty($rows)) {
            return;
        }

        $tukangIds = collect($rows)->pluck('tukang_id')->filter()->unique()->values();
        if ($tukangIds->count() !== count(array_filter(array_column($rows, 'tukang_id')))) {
            // duplicate tukang_id is allowed across rows, just validate each exists and is borongan
        }

        foreach ($rows as $index => $row) {
            $rowNum = $index + 1;
            if (empty($row['tukang_id'])) {
                throw ValidationException::withMessages([
                    'payload' => "Baris borongan #{$rowNum}: Nama Kepala Tukang wajib dipilih.",
                ]);
            }
            if (trim((string) ($row['pekerjaan'] ?? '')) === '') {
                throw ValidationException::withMessages([
                    'payload' => "Baris borongan #{$rowNum}: Pekerjaan wajib diisi.",
                ]);
            }
            if (trim((string) ($row['blok'] ?? '')) === '') {
                throw ValidationException::withMessages([
                    'payload' => "Baris borongan #{$rowNum}: Blok / Unit wajib diisi.",
                ]);
            }
            $tipe = $row['tipe_progres'] ?? 'persen';
            if (!in_array($tipe, ['persen', 'angka_biasa'], true)) {
                throw ValidationException::withMessages([
                    'payload' => "Baris borongan #{$rowNum}: Tipe progres tidak valid.",
                ]);
            }
        }

        if ($tukangIds->isNotEmpty()) {
            $validCount = MasterTukang::whereIn('id', $tukangIds)
                ->where('jenis_tukang', 'borongan')
                ->count();

            if ($validCount !== $tukangIds->count()) {
                throw ValidationException::withMessages([
                    'payload' => 'Ada kepala tukang pada tab Borongan yang tidak valid atau bukan jenis borongan.',
                ]);
            }
        }
    }

    public function storeNew(array $data, string $status = 'draft'): PengajuanUpahMingguan
    {
        return DB::transaction(function () use ($data, $status) {
            $pengajuan = PengajuanUpahMingguan::create([
                'nomor_pengajuan'   => $this->generateNomorPengajuan(),
                'tanggal_pengajuan' => $data['tanggal_pengajuan'],
                'periode_mulai'     => $data['periode_mulai'],
                'periode_selesai'   => $data['periode_selesai'],
                'status'            => $status,
                'catatan'           => $data['catatan'],
                'created_by'        => Auth::id(),
            ]);

            $this->syncAllTabs($pengajuan, $data, $status === 'menunggu_manager');

            return $pengajuan->fresh();
        });
    }

    public function updateExisting(PengajuanUpahMingguan $pengajuan, array $data, bool $submit = false): PengajuanUpahMingguan
    {
        abort_if(
            !in_array($pengajuan->status, ['draft', 'ditolak'], true),
            403,
            'Hanya pengajuan berstatus draft atau ditolak yang dapat diubah.'
        );

        return DB::transaction(function () use ($pengajuan, $data, $submit) {
            $newStatus = $submit ? 'menunggu_manager' : 'draft';

            $attributes = [
                'tanggal_pengajuan' => $data['tanggal_pengajuan'],
                'periode_mulai'     => $data['periode_mulai'],
                'periode_selesai'   => $data['periode_selesai'],
                'status'            => $newStatus,
                'catatan'           => $data['catatan'],
            ];

            if ($submit) {
                $attributes['alasan_penolakan']    = null;
                $attributes['rejected_by']         = null;
                $attributes['rejected_at']         = null;
                $attributes['approved_manager_by'] = null;
                $attributes['approved_manager_at'] = null;
                $attributes['approved_akuntan_by'] = null;
                $attributes['approved_akuntan_at'] = null;
            }

            $pengajuan->update($attributes);

            $this->syncAllTabs($pengajuan, $data, $submit);

            return $pengajuan->fresh();
        });
    }

    public function deleteDraft(PengajuanUpahMingguan $pengajuan): void
    {
        abort_if($pengajuan->status !== 'draft', 403, 'Hanya pengajuan berstatus draft yang dapat dihapus.');

        DB::transaction(function () use ($pengajuan) {
            UpahHarianTukang::where('pengajuan_upah_mingguan_id', $pengajuan->id)->delete();
            $pengajuan->boronganDetails()->delete();
            $pengajuan->delete();
        });
    }

    /**
     * Tahap 1: Persetujuan Manager Produksi -> status menjadi menunggu_akuntan.
     */
    public function approveByManager(PengajuanUpahMingguan $pengajuan): PengajuanUpahMingguan
    {
        abort_if(
            $pengajuan->status !== 'menunggu_manager',
            403,
            'Hanya pengajuan berstatus Menunggu Manager yang dapat disetujui.'
        );

        return DB::transaction(function () use ($pengajuan) {
            $pengajuan->update([
                'status'              => 'menunggu_akuntan',
                'approved_manager_by' => Auth::id(),
                'approved_manager_at' => now(),
                'alasan_penolakan'    => null,
            ]);

            return $pengajuan->fresh();
        });
    }

    /**
     * Tahap 1: Penolakan Manager Produksi -> status menjadi ditolak dengan alasan wajib.
     */
    public function rejectByManager(PengajuanUpahMingguan $pengajuan, string $alasanPenolakan): PengajuanUpahMingguan
    {
        abort_if(
            $pengajuan->status !== 'menunggu_manager',
            403,
            'Hanya pengajuan berstatus Menunggu Manager yang dapat ditolak.'
        );

        return DB::transaction(function () use ($pengajuan, $alasanPenolakan) {
            $pengajuan->update([
                'status'           => 'ditolak',
                'alasan_penolakan' => trim($alasanPenolakan),
                'rejected_by'      => Auth::id(),
                'rejected_at'      => now(),
            ]);

            UpahHarianTukang::where('pengajuan_upah_mingguan_id', $pengajuan->id)->update([
                'status'           => 'ditolak',
                'alasan_penolakan' => trim($alasanPenolakan),
            ]);

            return $pengajuan->fresh();
        });
    }

    /**
     * Tahap 2: Update potongan bon / kasbon per tukang harian oleh Staf Akuntan.
     */
    public function updateDailyBon(PengajuanUpahMingguan $pengajuan, int $upahHarianId, int $tukangId, float $bon): array
    {
        abort_if(
            $pengajuan->status !== 'menunggu_akuntan',
            403,
            'Potongan bon hanya dapat diubah saat status Menunggu Akuntan.'
        );

        return DB::transaction(function () use ($pengajuan, $upahHarianId, $tukangId, $bon) {
            $harian = UpahHarianTukang::where('id', $upahHarianId)
                ->where('pengajuan_upah_mingguan_id', $pengajuan->id)
                ->firstOrFail();

            $rekap = UpahHarianTukangRekap::where('upah_harian_tukang_id', $harian->id)
                ->where('tukang_id', $tukangId)
                ->firstOrFail();

            $totalDiterima = round((float) $rekap->total_upah - $bon, 2);

            $rekap->update([
                'bon'            => round($bon, 2),
                'total_diterima' => $totalDiterima,
            ]);

            $this->recalculateHeaderTotalsFromRekap($pengajuan);
            $pengajuan->refresh();

            return [
                'bon'                  => round($bon, 2),
                'total_diterima'       => $totalDiterima,
                'total_harian_abm'     => (float) $pengajuan->total_harian_abm,
                'total_harian_mangoon' => (float) $pengajuan->total_harian_mangoon,
                'total_borongan'       => (float) $pengajuan->total_borongan,
                'grand_total'          => (float) $pengajuan->grand_total,
            ];
        });
    }

    /**
     * Hitung ulang total harian ABM/Mangoon & grand total berdasarkan rekap (setelah potongan bon).
     */
    private function recalculateHeaderTotalsFromRekap(PengajuanUpahMingguan $pengajuan): void
    {
        $harianAbm = UpahHarianTukang::where('pengajuan_upah_mingguan_id', $pengajuan->id)
            ->where('jenis_referensi', 'perumahan')
            ->first();
        $harianMangoon = UpahHarianTukang::where('pengajuan_upah_mingguan_id', $pengajuan->id)
            ->where('jenis_referensi', 'mangoon')
            ->first();

        $totalAbm = $harianAbm
            ? (float) UpahHarianTukangRekap::where('upah_harian_tukang_id', $harianAbm->id)->sum('total_diterima')
            : 0.0;
        $totalMangoon = $harianMangoon
            ? (float) UpahHarianTukangRekap::where('upah_harian_tukang_id', $harianMangoon->id)->sum('total_diterima')
            : 0.0;
        $totalBorongan = (float) $pengajuan->boronganDetails()->sum('sisa_upah');

        $pengajuan->update([
            'total_harian_abm'     => round($totalAbm, 2),
            'total_harian_mangoon' => round($totalMangoon, 2),
            'total_borongan'       => round($totalBorongan, 2),
            'grand_total'          => round($totalAbm + $totalMangoon + $totalBorongan, 2),
        ]);
    }

    /**
     * Tahap 2: Persetujuan akhir Staf Akuntan/Keuangan -> status disetujui + distribusi termin upah harian.
     */
    public function approveByAkuntan(PengajuanUpahMingguan $pengajuan): PengajuanUpahMingguan
    {
        abort_if(
            $pengajuan->status !== 'menunggu_akuntan',
            403,
            'Hanya pengajuan berstatus Menunggu Akuntan yang dapat disetujui.'
        );

        return DB::transaction(function () use ($pengajuan) {
            $pengajuan->update([
                'status'              => 'disetujui',
                'approved_akuntan_by' => Auth::id(),
                'approved_akuntan_at' => now(),
                'alasan_penolakan'    => null,
            ]);

            $harians = UpahHarianTukang::where('pengajuan_upah_mingguan_id', $pengajuan->id)
                ->with(['details.alokasi'])
                ->get();

            foreach ($harians as $harian) {
                $harian->update([
                    'status'      => 'disetujui',
                    'approved_by' => Auth::id(),
                    'approved_at' => now(),
                ]);

                foreach ($harian->details as $detail) {
                    if (!$detail->status_kehadiran) {
                        continue;
                    }

                    $totalJamAlokasiNormal = (float) $detail->alokasi
                        ->where('jenis', 'normal')
                        ->sum('jam_kerja');

                    foreach ($detail->alokasi as $alokasi) {
                        if (empty($alokasi->referensi_jenis) || empty($alokasi->referensi_id) || $alokasi->jam_kerja <= 0) {
                            continue;
                        }

                        if ($alokasi->jenis === 'normal') {
                            // detail->nominal_harian_final sudah diprorata sesuai jam_alokasi / jam_normal
                            $nominal = $totalJamAlokasiNormal > 0
                                ? round((float) $detail->nominal_harian_final * ($alokasi->jam_kerja / $totalJamAlokasiNormal), 2)
                                : 0.0;
                        } else {
                            $nominal = round((float) $alokasi->subtotal, 2);
                        }

                        $model = match ($alokasi->referensi_jenis) {
                            'pembangunan_unit'    => \App\Models\PembangunanUnitTerminUpahHarian::class,
                            'pembangunan_kawasan' => \App\Models\PembangunanKawasanTerminUpahHarian::class,
                            'pembangunan_proyek'  => \App\Models\PembangunanProyekTerminUpahHarian::class,
                            default               => null,
                        };

                        if (!$model) {
                            continue;
                        }

                        $foreignKey = match ($alokasi->referensi_jenis) {
                            'pembangunan_unit'    => 'pembangunan_unit_id',
                            'pembangunan_kawasan' => 'pembangunan_kawasan_id',
                            'pembangunan_proyek'  => 'pembangunan_proyek_id',
                        };

                        if (!$model::where('upah_harian_tukang_alokasi_id', $alokasi->id)->exists()) {
                            $model::create([
                                $foreignKey                     => $alokasi->referensi_id,
                                'upah_harian_tukang_alokasi_id' => $alokasi->id,
                                'tanggal'                       => $detail->tanggal,
                                'tukang_id'                     => $detail->tukang_id,
                                'jenis'                         => $alokasi->jenis,
                                'jam_kerja'                     => $alokasi->jam_kerja,
                                'nominal'                       => $nominal,
                            ]);
                        }
                    }
                }
            }

            return $pengajuan->fresh();
        });
    }

    /**
     * Tahap 2: Penolakan Staf Akuntan/Keuangan -> status ditolak dengan alasan wajib.
     */
    public function rejectByAkuntan(PengajuanUpahMingguan $pengajuan, string $alasanPenolakan): PengajuanUpahMingguan
    {
        abort_if(
            $pengajuan->status !== 'menunggu_akuntan',
            403,
            'Hanya pengajuan berstatus Menunggu Akuntan yang dapat ditolak.'
        );

        return DB::transaction(function () use ($pengajuan, $alasanPenolakan) {
            $pengajuan->update([
                'status'           => 'ditolak',
                'alasan_penolakan' => trim($alasanPenolakan),
                'rejected_by'      => Auth::id(),
                'rejected_at'      => now(),
            ]);

            UpahHarianTukang::where('pengajuan_upah_mingguan_id', $pengajuan->id)->update([
                'status'           => 'ditolak',
                'alasan_penolakan' => trim($alasanPenolakan),
            ]);

            return $pengajuan->fresh();
        });
    }

    /**
     * Mengirim notifikasi WhatsApp grup menggunakan template Blade di luar DB transaction.
     */
    public function sendWhatsappNotification(PengajuanUpahMingguan $pengajuan, string $template, array $extra = []): void
    {
        $groupId = (string) env('FONNTE_ID_GROUP_UPAH_MINGGUAN', '');
        if ($groupId === '') {
            \Illuminate\Support\Facades\Log::warning('FONNTE_ID_GROUP_UPAH_MINGGUAN belum diisi di .env. Notifikasi WA dilewati.', [
                'nomor_pengajuan' => $pengajuan->nomor_pengajuan,
                'template'        => $template,
            ]);
            return;
        }

        try {
            $user = Auth::user();
            $actor = $user?->nama_lengkap ?? $user?->username ?? 'Sistem';
            $detailUrl = match ($template) {
                'pengajuan', 'resubmit' => route('produksi.persetujuanUpahMingguan.detail', $pengajuan->id),
                'acc_manager', 'acc_akuntan' => route('keuangan.persetujuanUpahMingguan.detail', $pengajuan->id),
                'ditolak' => route('gudang.upahTukang.detail', $pengajuan->id),
                default => route('gudang.upahTukang.detail', $pengajuan->id),
            };
            $message = view("notifications.whatsapp.upah_mingguan.{$template}", array_merge([
                'pengajuan' => $pengajuan,
                'actor'     => $actor,
                'waktu'     => now()->translatedFormat('d F Y H:i'),
                'detailUrl' => $detailUrl,
            ], $extra))->render();

            app(NotificationGroupService::class)->send($groupId, $message);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Gagal mengirim notifikasi WA Upah Mingguan: ' . $e->getMessage(), [
                'nomor_pengajuan' => $pengajuan->nomor_pengajuan,
                'template'        => $template,
            ]);
        }
    }

    private function syncAllTabs(PengajuanUpahMingguan $pengajuan, array $data, bool $generateRekap): void
    {
        $totalAbm = $this->syncDailyTab(
            $pengajuan,
            'perumahan',
            $data['harian_abm'],
            $data['periode_mulai'],
            $data['periode_selesai'],
            $generateRekap
        );

        $totalMangoon = $this->syncDailyTab(
            $pengajuan,
            'mangoon',
            $data['harian_mangoon'],
            $data['periode_mulai'],
            $data['periode_selesai'],
            $generateRekap
        );

        $totalBorongan = $this->syncBoronganTab($pengajuan, $data['borongan']);

        $pengajuan->update([
            'total_harian_abm'     => $totalAbm,
            'total_harian_mangoon' => $totalMangoon,
            'total_borongan'       => $totalBorongan,
            'grand_total'          => $totalAbm + $totalMangoon + $totalBorongan,
        ]);
    }

    private function syncDailyTab(
        PengajuanUpahMingguan $pengajuan,
        string $jenisReferensi,
        array $tukangDetails,
        string $periodeMulai,
        string $periodeSelesai,
        bool $generateRekap
    ): float {
        $existing = UpahHarianTukang::where('pengajuan_upah_mingguan_id', $pengajuan->id)
            ->where('jenis_referensi', $jenisReferensi)
            ->first();

        if (empty($tukangDetails)) {
            if ($existing) {
                $existing->delete();
            }
            return 0.0;
        }

        $dailyStatus = $generateRekap ? 'diajukan' : 'draft';

        if (!$existing) {
            $suffix = $jenisReferensi === 'mangoon' ? '-MGN' : '-ABM';
            $nomor = 'UHT-' . substr($pengajuan->nomor_pengajuan, 4) . $suffix;
            $existing = UpahHarianTukang::create([
                'pengajuan_upah_mingguan_id' => $pengajuan->id,
                'nomor_upah_harian'          => $nomor,
                'jenis_referensi'            => $jenisReferensi,
                'tanggal_mulai'              => $periodeMulai,
                'tanggal_selesai'            => $periodeSelesai,
                'status'                     => $dailyStatus,
                'created_by'                 => Auth::id(),
            ]);
        } else {
            $existing->update([
                'tanggal_mulai'   => $periodeMulai,
                'tanggal_selesai' => $periodeSelesai,
                'status'          => $dailyStatus,
            ]);
            $existing->details()->delete();
            UpahHarianTukangRekap::where('upah_harian_tukang_id', $existing->id)->delete();
        }

        $totalNormalAll = 0.0;
        $totalLemburAll = 0.0;

        foreach ($tukangDetails as $tukangPayload) {
            $tukangId = $tukangPayload['tukang_id'];
            $gajiSnap = (float) ($tukangPayload['gaji_harian_default_snapshot'] ?? 0);
            $jamSnap = (int) ($tukangPayload['jam_default_snapshot'] ?? 8);

            $tukangNormal = 0.0;
            $tukangLembur = 0.0;

            foreach ($tukangPayload['details'] ?? [] as $dayPayload) {
                $hadir = (bool) ($dayPayload['status_kehadiran'] ?? false);
                $nominalBase = $hadir ? (float) ($dayPayload['nominal_harian_final'] ?? 0) : 0.0;
                $jamKerja = $hadir ? (int) ($dayPayload['jam_kerja'] ?? 0) : 0;

                $alokasiNormalValid = $hadir
                    ? collect($dayPayload['alokasi_normal'] ?? [])
                        ->filter(fn ($alloc) => !empty($alloc['referensi_id']) && (int) ($alloc['jam'] ?? 0) > 0)
                        ->values()
                    : collect();

                $jamAlokasiNormal = (int) $alokasiNormalValid->sum(fn ($alloc) => (int) ($alloc['jam'] ?? 0));

                // Prorata upah harian jika jam aktivitas < jam kerja normal
                if (!$hadir || $jamKerja <= 0 || $jamAlokasiNormal <= 0) {
                    $nominalFinal = 0.0;
                } elseif ($jamAlokasiNormal < $jamKerja) {
                    $nominalFinal = round($nominalBase * ($jamAlokasiNormal / $jamKerja), 2);
                } else {
                    $nominalFinal = $nominalBase;
                }

                $detail = UpahHarianTukangDetail::create([
                    'upah_harian_tukang_id'        => $existing->id,
                    'tukang_id'                    => $tukangId,
                    'tanggal'                      => $dayPayload['tanggal'],
                    'status_kehadiran'             => $hadir,
                    'gaji_harian_default_snapshot' => $gajiSnap,
                    'jam_default_snapshot'         => $jamSnap,
                    'nominal_harian_final'         => $nominalFinal,
                    'jam_kerja'                    => $jamKerja,
                    'keterangan'                   => $dayPayload['keterangan'] ?? null,
                ]);

                if ($hadir) {
                    $tukangNormal += $nominalFinal;

                    foreach ($alokasiNormalValid as $alloc) {
                        UpahHarianTukangAlokasi::create([
                            'upah_harian_tukang_detail_id' => $detail->id,
                            'referensi_jenis'              => $alloc['referensi_jenis'],
                            'referensi_id'                 => $alloc['referensi_id'],
                            'jenis'                        => 'normal',
                            'jam_kerja'                    => (int) ($alloc['jam'] ?? 0),
                            'tarif_per_jam'                => 0,
                            'subtotal'                     => 0,
                            'keterangan'                   => null,
                        ]);
                    }

                    foreach ($dayPayload['alokasi_lembur'] ?? [] as $alloc) {
                        if (empty($alloc['referensi_id'])) {
                            continue;
                        }
                        $jam = (int) ($alloc['jam'] ?? 0);
                        $tarif = (float) ($alloc['tarif'] ?? 0);
                        $subtotal = $jam * $tarif;
                        $tukangLembur += $subtotal;

                        UpahHarianTukangAlokasi::create([
                            'upah_harian_tukang_detail_id' => $detail->id,
                            'referensi_jenis'              => $alloc['referensi_jenis'],
                            'referensi_id'                 => $alloc['referensi_id'],
                            'jenis'                        => 'lembur',
                            'jam_kerja'                    => $jam,
                            'tarif_per_jam'                => $tarif,
                            'subtotal'                     => $subtotal,
                            'keterangan'                   => null,
                        ]);
                    }
                }
            }

            $totalNormalAll += $tukangNormal;
            $totalLemburAll += $tukangLembur;

            if ($generateRekap) {
                $totalUpah = $tukangNormal + $tukangLembur;
                UpahHarianTukangRekap::create([
                    'upah_harian_tukang_id' => $existing->id,
                    'tukang_id'             => $tukangId,
                    'total_upah_normal'     => $tukangNormal,
                    'total_upah_lembur'     => $tukangLembur,
                    'total_upah'            => $totalUpah,
                    'bon'                   => 0,
                    'total_diterima'        => $totalUpah,
                ]);
            }
        }

        return round($totalNormalAll + $totalLemburAll, 2);
    }

    private function syncBoronganTab(PengajuanUpahMingguan $pengajuan, array $rows): float
    {
        $pengajuan->boronganDetails()->delete();

        if (empty($rows)) {
            return 0.0;
        }

        $totalSisa = 0.0;

        foreach ($rows as $row) {
            $unitId = !empty($row['pembangunan_unit_id']) ? (int) $row['pembangunan_unit_id'] : null;
            $qcId = !empty($row['pembangunan_unit_qc_id']) ? (int) $row['pembangunan_unit_qc_id'] : null;
            $qcUrutan = null;

            if ($qcId) {
                $qc = PembangunanUnitQc::find($qcId);
                if ($qc) {
                    $qcUrutan = $qc->qc_urutan_ke;
                    if (!$unitId) {
                        $unitId = $qc->pembangunan_unit_id;
                    }
                } else {
                    $qcId = null;
                }
            }

            $tipeProgres = $row['tipe_progres'] ?? 'persen';
            $progres = (float) ($row['progres'] ?? 0);
            $nominal = (float) ($row['nominal'] ?? 0);
            $jumlah = $tipeProgres === 'persen'
                ? round(($progres / 100) * $nominal, 2)
                : round($progres * $nominal, 2);

            $lemburNominal = (float) ($row['lembur_nominal'] ?? 0);
            $kasbon = (float) ($row['kasbon'] ?? 0);
            $sisaUpah = round(($jumlah + $lemburNominal) - $kasbon, 2);

            $totalSisa += $sisaUpah;

            UpahBoronganDetail::create([
                'pengajuan_upah_id'      => $pengajuan->id,
                'tukang_id'              => (int) $row['tukang_id'],
                'pembangunan_unit_id'    => $unitId,
                'pembangunan_unit_qc_id' => $qcId,
                'qc_urutan_ke'           => $qcUrutan,
                'pekerjaan'              => trim((string) $row['pekerjaan']),
                'blok'                   => trim((string) $row['blok']),
                'keterangan'             => !empty($row['keterangan']) ? trim((string) $row['keterangan']) : null,
                'tipe_progres'           => $tipeProgres,
                'progres'                => $progres,
                'nominal'                => $nominal,
                'jumlah'                 => $jumlah,
                'lembur_blok'            => !empty($row['lembur_blok']) ? trim((string) $row['lembur_blok']) : null,
                'lembur_nominal'         => $lemburNominal,
                'kasbon'                 => $kasbon,
                'sisa_upah'              => $sisaUpah,
                'ttd_transfer'           => !empty($row['ttd_transfer']) ? trim((string) $row['ttd_transfer']) : null,
            ]);
        }

        return round($totalSisa, 2);
    }

    public function buildExistingDailyData(?UpahHarianTukang $harian, bool $restoreBaseNominal = true): array
    {
        if (!$harian) {
            return [];
        }

        $harian->loadMissing(['details.alokasi', 'details.tukang']);

        $rows = $this->harianService->buildExistingData($harian);

        if ($restoreBaseNominal) {
            // Kembalikan nominal harian ke tarif dasar penuh saat dibuka di form Edit/Revisi
            // agar tidak terjadi pemotongan prorata ganda ketika disimpan kembali.
            foreach ($rows as &$tRow) {
                foreach ($tRow['details'] as &$d) {
                    if (!$d['hadir']) {
                        continue;
                    }
                    $jamNormal = (int) ($d['jam_normal'] ?? 0);
                    $jamAlokasi = collect($d['alokasi_normal'] ?? [])->sum(fn ($a) => (int) ($a['jam'] ?? 0));
                    if ($jamNormal > 0 && $jamAlokasi > 0 && $jamAlokasi < $jamNormal) {
                        $d['nominal'] = round(((float) $d['nominal']) * ($jamNormal / $jamAlokasi));
                    }
                }
                unset($d);
            }
            unset($tRow);
        }

        return $rows;
    }

    public function buildExistingBoronganData(PengajuanUpahMingguan $pengajuan): array
    {
        $pengajuan->loadMissing(['boronganDetails.tukang', 'boronganDetails.pembangunanUnit.unit', 'boronganDetails.pembangunanUnitQc']);

        return $pengajuan->boronganDetails->map(function ($item) {
            $qcList = $item->pembangunan_unit_id
                ? $this->getQcByUnit($item->pembangunan_unit_id)
                : [];

            return [
                'tukang_id'              => (string) $item->tukang_id,
                'pembangunan_unit_id'    => $item->pembangunan_unit_id ? (string) $item->pembangunan_unit_id : '',
                'pembangunan_unit_qc_id' => $item->pembangunan_unit_qc_id ? (string) $item->pembangunan_unit_qc_id : '',
                'qc_urutan_ke'           => $item->qc_urutan_ke,
                'qc_options'             => $qcList,
                'pekerjaan'              => $item->pekerjaan,
                'blok'                   => $item->blok,
                'keterangan'             => $item->keterangan ?? '',
                'tipe_progres'           => $item->tipe_progres,
                'progres'                => (float) $item->progres,
                'nominal'                => (float) $item->nominal,
                'jumlah'                 => (float) $item->jumlah,
                'lembur_blok'            => $item->lembur_blok ?? '',
                'lembur_nominal'         => (float) $item->lembur_nominal,
                'kasbon'                 => (float) $item->kasbon,
                'sisa_upah'              => (float) $item->sisa_upah,
                'ttd_transfer'           => $item->ttd_transfer ?? '',
            ];
        })->values()->all();
    }
}
