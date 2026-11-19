<?php

namespace App\Http\Controllers\Keuangan;

use App\Exports\ArusKasExport;
use App\Http\Controllers\Controller;
use App\Models\AkunKeuangan;
use App\Models\JurnalDetail;
use App\Models\PeriodeKeuangan;
use App\Models\Ubs;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Maatwebsite\Excel\Facades\Excel;

class LaporanArusKasController extends Controller
{
    /**
     * Mengambil dan mengkalkulasi seluruh data Laporan Arus Kas (Metode Langsung)
     */
    public function getArusKasData(Request $request): array
    {
        $today = Carbon::today();
        $tipe = $request->input('tipe', 'bulan');

        $periodeAktif = PeriodeKeuangan::where('tanggal_mulai', '<=', $today)
            ->where('tanggal_selesai', '>=', $today)
            ->first();

        if (!$periodeAktif) {
            $periodeAktif = PeriodeKeuangan::orderByDesc('tanggal_mulai')->first();
        }

        $labelPeriode = '-';
        $subLabelPeriode = '-';
        $tanggalMulai = null;
        $tanggalSelesai = null;
        $selectedPeriodeId = null;
        $selectedTahun = null;

        if ($tipe === 'tahun' && $request->filled('tahun')) {
            $selectedTahun = $request->tahun;
            $tanggalMulai = Carbon::create($selectedTahun, 1, 1)->startOfDay();
            $tanggalSelesai = Carbon::create($selectedTahun, 12, 31)->endOfDay();
            $labelPeriode = 'Tahun ' . $selectedTahun;
            $subLabelPeriode = '1 Januari s/d 31 Desember ' . $selectedTahun;
        } else {
            $selectedPeriodeId = $request->filled('periode_id')
                ? $request->periode_id
                : ($periodeAktif ? $periodeAktif->id : null);

            $periode = PeriodeKeuangan::find($selectedPeriodeId);

            if ($periode) {
                $tanggalMulai = Carbon::parse($periode->tanggal_mulai)->startOfDay();
                $tanggalSelesai = Carbon::parse($periode->tanggal_selesai)->endOfDay();
                $labelPeriode = $periode->nama_periode;
                $subLabelPeriode = Carbon::parse($periode->tanggal_mulai)->translatedFormat('d M Y') . ' - ' . Carbon::parse($periode->tanggal_selesai)->translatedFormat('d M Y');
                $selectedPeriodeId = $periode->id;
            } else {
                return [
                    'hasData' => false,
                    'labelPeriode' => '-',
                    'subLabelPeriode' => '-',
                    'tanggalMulai' => null,
                    'tanggalSelesai' => null,
                    'selectedPeriodeId' => null,
                    'selectedTahun' => null,
                    'selectedTipe' => $tipe,
                    'selectedUbsId' => 'all',
                    'ubsName' => 'HUB (Konsolidasi / Semua UBS)',
                    'isHub' => true,
                    'opMasuk' => [],
                    'totOpM' => 0,
                    'opKeluar' => [],
                    'totOpK' => 0,
                    'netOp' => 0,
                    'invMasuk' => [],
                    'totInvM' => 0,
                    'invKeluar' => [],
                    'totInvK' => 0,
                    'netInv' => 0,
                    'penMasuk' => [],
                    'totPenM' => 0,
                    'penKeluar' => [],
                    'totPenK' => 0,
                    'netPen' => 0,
                    'perubahanKasBersih' => 0,
                    'saldoAwalKas' => 0,
                    'saldoAkhirKas' => 0,
                    'saldoNeraca' => 0,
                    'selisih' => 0,
                    'isMatched' => true,
                    'rincianKasBank' => [],
                ];
            }
        }

        // Filter UBS
        $ubsId = $request->input('ubs_id', 'all');
        $ubsName = 'HUB (Konsolidasi / Semua UBS)';
        $isHub = true;

        if ($ubsId && $ubsId !== 'all') {
            $selectedUbs = Ubs::find($ubsId);
            if ($selectedUbs) {
                $ubsName = $selectedUbs->nama_ubs;
                $isHub = false;
            }
        }

        // Akun Kas & Bank (1101 & 1102)
        $kasBankAccounts = AkunKeuangan::where('is_leaf', true)
            ->where(function ($q) {
                $q->where('kode_akun', 'like', '1101%')
                    ->orWhere('kode_akun', 'like', '1102%');
            })
            ->orderBy('kode_akun')
            ->get();

        $kasBankIds = $kasBankAccounts->pluck('id')->toArray();

        // 1. Saldo Awal Kas & Bank (Carry Over sebelum periode atau Jurnal Saldo Awal periode ini)
        $saDebit = JurnalDetail::whereIn('akun_id', $kasBankIds)
            ->whereHas('jurnal', function ($q) use ($tanggalMulai, $tanggalSelesai, $ubsId) {
                $q->where('status', 'posted')
                    ->where(function ($sub) use ($tanggalMulai, $tanggalSelesai) {
                        $sub->whereDate('tanggal', '<', $tanggalMulai)
                            ->orWhere(function ($sa) use ($tanggalMulai, $tanggalSelesai) {
                                $sa->where('jenis_jurnal', 'saldo_awal')
                                    ->whereBetween('tanggal', [$tanggalMulai, $tanggalSelesai]);
                            });
                    });
                if ($ubsId && $ubsId !== 'all') {
                    $q->where('ubs_id', $ubsId);
                }
            })
            ->sum('debit');

        $saKredit = JurnalDetail::whereIn('akun_id', $kasBankIds)
            ->whereHas('jurnal', function ($q) use ($tanggalMulai, $tanggalSelesai, $ubsId) {
                $q->where('status', 'posted')
                    ->where(function ($sub) use ($tanggalMulai, $tanggalSelesai) {
                        $sub->whereDate('tanggal', '<', $tanggalMulai)
                            ->orWhere(function ($sa) use ($tanggalMulai, $tanggalSelesai) {
                                $sa->where('jenis_jurnal', 'saldo_awal')
                                    ->whereBetween('tanggal', [$tanggalMulai, $tanggalSelesai]);
                            });
                    });
                if ($ubsId && $ubsId !== 'all') {
                    $q->where('ubs_id', $ubsId);
                }
            })
            ->sum('kredit');

        $saldoAwalKas = (float) ($saDebit - $saKredit);

        // 2. Ambil semua detail mutasi kas periode berjalan
        $details = JurnalDetail::whereIn('akun_id', $kasBankIds)
            ->whereHas('jurnal', function ($q) use ($tanggalMulai, $tanggalSelesai, $ubsId) {
                $q->where('status', 'posted')
                    ->whereIn('jenis_jurnal', ['umum', 'penyesuaian'])
                    ->whereBetween('tanggal', [$tanggalMulai, $tanggalSelesai]);
                if ($ubsId && $ubsId !== 'all') {
                    $q->where('ubs_id', $ubsId);
                }
            })
            ->with(['jurnal.details.akun'])
            ->get();

        $opMasukRaw = [];
        $opKeluarRaw = [];
        $invMasukRaw = [];
        $invKeluarRaw = [];
        $penMasukRaw = [];
        $penKeluarRaw = [];

        foreach ($details as $cd) {
            $jurnal = $cd->jurnal;
            $isDebit = (float) $cd->debit > 0;
            $amount = $isDebit ? (float) $cd->debit : (float) $cd->kredit;

            // Cari detail lawan non-kas dalam jurnal yang sama
            $otherDetails = $jurnal->details->filter(function ($d) use ($kasBankIds, $isDebit) {
                return !in_array($d->akun_id, $kasBankIds) && ($isDebit ? (float) $d->kredit > 0 : (float) $d->debit > 0);
            });

            $totalOther = $otherDetails->sum(function ($d) use ($isDebit) {
                return $isDebit ? (float) $d->kredit : (float) $d->debit;
            });

            foreach ($otherDetails as $od) {
                $odAmt = $isDebit ? (float) $od->kredit : (float) $od->debit;
                $portion = $totalOther > 0 ? ($odAmt / $totalOther) * $amount : $odAmt;
                $kode = $od->akun->kode_akun;
                $nama = $od->akun->nama_akun;

                if ($isDebit) {
                    // KAS MASUK
                    if (str_starts_with($kode, '21') || str_starts_with($kode, '31')) {
                        $penMasukRaw[$nama] = ($penMasukRaw[$nama] ?? 0) + $portion;
                    } elseif (str_starts_with($kode, '1202') || str_starts_with($kode, '1203') || str_starts_with($kode, '1204') || str_starts_with($kode, '1205')) {
                        $invMasukRaw[$nama] = ($invMasukRaw[$nama] ?? 0) + $portion;
                    } else {
                        $opMasukRaw[$nama] = ($opMasukRaw[$nama] ?? 0) + $portion;
                    }
                } else {
                    // KAS KELUAR
                    if (str_starts_with($kode, '21') || str_starts_with($kode, '32')) {
                        $penKeluarRaw[$nama] = ($penKeluarRaw[$nama] ?? 0) + $portion;
                    } elseif (str_starts_with($kode, '1202') || str_starts_with($kode, '1203') || str_starts_with($kode, '1204') || str_starts_with($kode, '1205')) {
                        $invKeluarRaw[$nama] = ($invKeluarRaw[$nama] ?? 0) + $portion;
                    } else {
                        $opKeluarRaw[$nama] = ($opKeluarRaw[$nama] ?? 0) + $portion;
                    }
                }
            }
        }

        // Susun Array Bersih
        $opMasuk = [];
        foreach ($opMasukRaw as $nama => $nom) {
            if ($nom > 0) $opMasuk[] = ['nama' => $nama, 'nominal' => (float)$nom];
        }

        $opKeluar = [];
        foreach ($opKeluarRaw as $nama => $nom) {
            if ($nom > 0) $opKeluar[] = ['nama' => $nama, 'nominal' => (float)$nom];
        }

        $invMasuk = [];
        foreach ($invMasukRaw as $nama => $nom) {
            if ($nom > 0) $invMasuk[] = ['nama' => $nama, 'nominal' => (float)$nom];
        }

        $invKeluar = [];
        foreach ($invKeluarRaw as $nama => $nom) {
            if ($nom > 0) $invKeluar[] = ['nama' => $nama, 'nominal' => (float)$nom];
        }

        $penMasuk = [];
        foreach ($penMasukRaw as $nama => $nom) {
            if ($nom > 0) $penMasuk[] = ['nama' => $nama, 'nominal' => (float)$nom];
        }

        $penKeluar = [];
        foreach ($penKeluarRaw as $nama => $nom) {
            if ($nom > 0) $penKeluar[] = ['nama' => $nama, 'nominal' => (float)$nom];
        }

        $totOpM = array_sum(array_column($opMasuk, 'nominal'));
        $totOpK = array_sum(array_column($opKeluar, 'nominal'));
        $netOp = $totOpM - $totOpK;

        $totInvM = array_sum(array_column($invMasuk, 'nominal'));
        $totInvK = array_sum(array_column($invKeluar, 'nominal'));
        $netInv = $totInvM - $totInvK;

        $totPenM = array_sum(array_column($penMasuk, 'nominal'));
        $totPenK = array_sum(array_column($penKeluar, 'nominal'));
        $netPen = $totPenM - $totPenK;

        $perubahanKasBersih = $netOp + $netInv + $netPen;
        $saldoAkhirKas = $saldoAwalKas + $perubahanKasBersih;

        // Saldo Akhir Kas & Bank di Neraca
        $saldoNeraca = (float) JurnalDetail::whereIn('akun_id', $kasBankIds)
            ->whereHas('jurnal', function ($q) use ($tanggalSelesai, $ubsId) {
                $q->where('status', 'posted')->whereDate('tanggal', '<=', $tanggalSelesai);
                if ($ubsId && $ubsId !== 'all') {
                    $q->where('ubs_id', $ubsId);
                }
            })
            ->selectRaw('COALESCE(SUM(debit - kredit), 0) as total')
            ->value('total');

        $selisih = $saldoAkhirKas - $saldoNeraca;

        // Rincian Saldo Kas & Bank per Akun
        $rincianKasBank = [];
        foreach ($kasBankAccounts as $a) {
            $sal = (float) JurnalDetail::where('akun_id', $a->id)
                ->whereHas('jurnal', function ($q) use ($tanggalSelesai, $ubsId) {
                    $q->where('status', 'posted')->whereDate('tanggal', '<=', $tanggalSelesai);
                    if ($ubsId && $ubsId !== 'all') {
                        $q->where('ubs_id', $ubsId);
                    }
                })
                ->selectRaw('COALESCE(SUM(debit - kredit), 0) as total')
                ->value('total');

            if ($sal != 0) {
                $rincianKasBank[] = [
                    'kode_akun' => $a->kode_akun,
                    'nama_akun' => $a->nama_akun,
                    'saldo' => $sal,
                ];
            }
        }

        return [
            'hasData' => true,
            'labelPeriode' => $labelPeriode,
            'subLabelPeriode' => $subLabelPeriode,
            'tanggalMulai' => $tanggalMulai,
            'tanggalSelesai' => $tanggalSelesai,
            'selectedPeriodeId' => $selectedPeriodeId,
            'selectedTahun' => $selectedTahun,
            'selectedTipe' => $tipe,
            'selectedUbsId' => $ubsId,
            'ubsName' => $ubsName,
            'isHub' => $isHub,

            // Aktivitas Operasi
            'opMasuk' => $opMasuk,
            'totOpM' => $totOpM,
            'opKeluar' => $opKeluar,
            'totOpK' => $totOpK,
            'netOp' => $netOp,

            // Aktivitas Investasi
            'invMasuk' => $invMasuk,
            'totInvM' => $totInvM,
            'invKeluar' => $invKeluar,
            'totInvK' => $totInvK,
            'netInv' => $netInv,

            // Aktivitas Pendanaan
            'penMasuk' => $penMasuk,
            'totPenM' => $totPenM,
            'penKeluar' => $penKeluar,
            'totPenK' => $totPenK,
            'netPen' => $netPen,

            // Rekonsiliasi & Keseimbangan Kas
            'perubahanKasBersih' => $perubahanKasBersih,
            'saldoAwalKas' => $saldoAwalKas,
            'saldoAkhirKas' => $saldoAkhirKas,
            'saldoNeraca' => $saldoNeraca,
            'selisih' => $selisih,
            'isMatched' => (abs($selisih) < 0.01),

            // Rincian Akun Kas & Bank
            'rincianKasBank' => $rincianKasBank,
        ];
    }

    /**
     * Tampilan Utama Halaman Arus Kas
     */
    public function index(Request $request)
    {
        $data = $this->getArusKasData($request);

        $periodes = PeriodeKeuangan::orderByDesc('tanggal_mulai')->get();
        $ubsData = Ubs::orderBy('nama_ubs')->get();

        return view('keuangan.arus-kas.index', array_merge($data, [
            'breadcrumbs' => [
                ['label' => 'Laporan Finansial', 'url' => '#'],
                ['label' => 'Arus Kas', 'url' => route('keuangan.arusKas.index')],
            ],
            'periodes' => $periodes,
            'ubsData' => $ubsData,
        ]));
    }

    /**
     * Export Excel
     */
    public function exportExcel(Request $request)
    {
        $data = $this->getArusKasData($request);

        $ubsFileName = 'HUB';
        if ($request->filled('ubs_id') && $request->ubs_id !== 'all') {
            $selectedUbs = Ubs::find($request->ubs_id);
            if ($selectedUbs) {
                $ubsFileName = str_replace(' ', '_', $selectedUbs->kode_ubs);
            }
        }

        $namaPeriode = str_replace([' ', '/', '\\'], '_', $data['labelPeriode']);
        $filename = 'Arus_Kas_' . $ubsFileName . '_' . $namaPeriode . '.xlsx';

        return Excel::download(new ArusKasExport($data), $filename);
    }

    /**
     * Export PDF
     */
    public function exportPdf(Request $request)
    {
        $data = $this->getArusKasData($request);

        $ubsFileName = 'HUB';
        if ($request->filled('ubs_id') && $request->ubs_id !== 'all') {
            $selectedUbs = Ubs::find($request->ubs_id);
            if ($selectedUbs) {
                $ubsFileName = str_replace(' ', '_', $selectedUbs->kode_ubs);
            }
        }

        $namaPeriode = str_replace([' ', '/', '\\'], '_', $data['labelPeriode']);
        $filename = 'Arus_Kas_' . $ubsFileName . '_' . $namaPeriode . '.pdf';

        $pdf = Pdf::loadView('keuangan.arus-kas.export.pdf', $data)->setPaper('a4', 'portrait');

        return $pdf->stream($filename);
    }
}
