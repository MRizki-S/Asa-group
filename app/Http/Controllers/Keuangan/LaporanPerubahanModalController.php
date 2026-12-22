<?php

namespace App\Http\Controllers\Keuangan;

use App\Exports\PerubahanModalExport;
use App\Http\Controllers\Controller;
use App\Models\AkunKeuangan;
use App\Models\JurnalDetail;
use App\Models\PeriodeKeuangan;
use App\Models\Ubs;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Maatwebsite\Excel\Facades\Excel;

class LaporanPerubahanModalController extends Controller
{
    /**
     * Mengambil dan mengkalkulasi seluruh data Laporan Perubahan Modal
     */
    public function getPerubahanModalData(Request $request): array
    {
        $today = Carbon::today();
        $tipe = $request->input('tipe', 'bulan');

        $periodeAktif = PeriodeKeuangan::where('tanggal_mulai', '<=', $today)
            ->where('tanggal_selesai', '>=', $today)
            ->first();

        // Jika tidak ada periode aktif hari ini, ambil periode terbaru
        if (!$periodeAktif) {
            $periodeAktif = PeriodeKeuangan::orderByDesc('tanggal_mulai')->first();
        }

        $labelPeriode = '-';
        $tanggalMulai = null;
        $tanggalSelesai = null;
        $selectedPeriodeId = null;
        $selectedTahun = null;

        if ($tipe === 'tahun' && $request->filled('tahun')) {
            $selectedTahun = $request->tahun;
            $tanggalMulai = Carbon::create($selectedTahun, 1, 1)->startOfDay();
            $tanggalSelesai = Carbon::create($selectedTahun, 12, 31)->endOfDay();
            $labelPeriode = 'Tahun ' . $selectedTahun;
        } else {
            // Default tipe 'bulan'
            $selectedPeriodeId = $request->filled('periode_id') 
                ? $request->periode_id 
                : ($periodeAktif ? $periodeAktif->id : null);

            $periode = PeriodeKeuangan::find($selectedPeriodeId);

            if ($periode) {
                $tanggalMulai = Carbon::parse($periode->tanggal_mulai)->startOfDay();
                $tanggalSelesai = Carbon::parse($periode->tanggal_selesai)->endOfDay();
                $labelPeriode = $periode->nama_periode;
                $selectedPeriodeId = $periode->id;
            } else {
                return [
                    'hasData' => false,
                    'labelPeriode' => '-',
                    'tanggalMulai' => null,
                    'tanggalSelesai' => null,
                    'selectedPeriodeId' => null,
                    'selectedTahun' => null,
                    'selectedTipe' => $tipe,
                    'selectedUbsId' => 'all',
                    'ubsName' => 'HUB (Pusat)',
                    'isHub' => true,
                    'modalAwal' => 0,
                    'setoranModal' => 0,
                    'labaBersih' => 0,
                    'prive' => 0,
                    'perubahanModalBersih' => 0,
                    'modalAkhir' => 0,
                ];
            }
        }

        // Filter UBS
        $ubsId = $request->input('ubs_id', 'all');
        $ubsName = 'HUB (Pusat)';
        $isHub = true;

        if ($ubsId && $ubsId !== 'all') {
            $selectedUbs = Ubs::find($ubsId);
            if ($selectedUbs) {
                $ubsName = $selectedUbs->nama_ubs;
                $isHub = false;
            }
        }

        // Akun Kunci: 3100 (Modal) dan 3200 (Prive)
        $akunModal = AkunKeuangan::where('kode_akun', '3100')->first();
        $akunPrive = AkunKeuangan::where('kode_akun', '3200')->first();

        $modalId = $akunModal ? $akunModal->id : 48;
        $priveId = $akunPrive ? $akunPrive->id : 49;

        // 1. MODAL AWAL
        // Mengambil saldo akun 3100 sebelum tanggal mulai (carry over) ATAU transaksi saldo_awal periode berjalan
        $modalAwalQuery = JurnalDetail::where('akun_id', $modalId)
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
            ->selectRaw('COALESCE(SUM(kredit - debit), 0) as total')
            ->value('total');

        $modalAwal = (float) $modalAwalQuery;

        // 2. SETORAN MODAL TAMBAHAN
        // Mutasi Kredit akun 3100 dari Jurnal Umum periode berjalan
        $setoranModalQuery = JurnalDetail::where('akun_id', $modalId)
            ->whereHas('jurnal', function ($q) use ($tanggalMulai, $tanggalSelesai, $ubsId) {
                $q->where('status', 'posted')
                    ->where('jenis_jurnal', 'umum')
                    ->whereBetween('tanggal', [$tanggalMulai, $tanggalSelesai]);
                if ($ubsId && $ubsId !== 'all') {
                    $q->where('ubs_id', $ubsId);
                }
            })
            ->selectRaw('COALESCE(SUM(kredit - debit), 0) as total')
            ->value('total');

        $setoranModal = (float) $setoranModalQuery;

        // 3. LABA / (RUGI) BERSIH PERIODE BERJALAN
        // Menggunakan kalkulator Laba Rugi terintegrasi
        $lrCtrl = new LaporanLabaRugiController();
        $lrData = $lrCtrl->getLabaRugiData($request);
        $labaBersih = (float) ($lrData['labaBersih'] ?? 0);

        // 4. PENARIKAN PRIVE PEMILIK
        // Mutasi Debit akun 3200 selama periode berjalan
        $priveQuery = JurnalDetail::where('akun_id', $priveId)
            ->whereHas('jurnal', function ($q) use ($tanggalMulai, $tanggalSelesai, $ubsId) {
                $q->where('status', 'posted')
                    ->whereBetween('tanggal', [$tanggalMulai, $tanggalSelesai]);
                if ($ubsId && $ubsId !== 'all') {
                    $q->where('ubs_id', $ubsId);
                }
            })
            ->selectRaw('COALESCE(SUM(debit - kredit), 0) as total')
            ->value('total');

        $prive = (float) $priveQuery;

        // 5. PERHITUNGAN MODAL AKHIR
        $perubahanModalBersih = ($setoranModal + $labaBersih) - $prive;
        $modalAkhir = $modalAwal + $perubahanModalBersih;

        return [
            'hasData' => true,
            'labelPeriode' => $labelPeriode,
            'tanggalMulai' => $tanggalMulai,
            'tanggalSelesai' => $tanggalSelesai,
            'selectedPeriodeId' => $selectedPeriodeId,
            'selectedTahun' => $selectedTahun,
            'selectedTipe' => $tipe,
            'selectedUbsId' => $ubsId,
            'ubsName' => $ubsName,
            'isHub' => $isHub,
            'modalAwal' => $modalAwal,
            'setoranModal' => $setoranModal,
            'labaBersih' => $labaBersih,
            'prive' => $prive,
            'perubahanModalBersih' => $perubahanModalBersih,
            'modalAkhir' => $modalAkhir,
        ];
    }

    /**
     * Tampilan Utama Halaman Perubahan Modal
     */
    public function index(Request $request)
    {
        $data = $this->getPerubahanModalData($request);

        $periodes = PeriodeKeuangan::orderByDesc('tanggal_mulai')->get();
        $ubsData = Ubs::orderBy('nama_ubs')->get();

        return view('keuangan.perubahan-modal.index', array_merge($data, [
            'breadcrumbs' => [
                ['label' => 'Laporan Finansial', 'url' => '#'],
                ['label' => 'Perubahan Modal', 'url' => route('keuangan.perubahanModal.index')],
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
        $data = $this->getPerubahanModalData($request);

        $ubsFileName = 'HUB';
        if ($request->filled('ubs_id') && $request->ubs_id !== 'all') {
            $selectedUbs = Ubs::find($request->ubs_id);
            if ($selectedUbs) {
                $ubsFileName = str_replace(' ', '_', $selectedUbs->kode_ubs);
            }
        }

        $namaPeriode = str_replace([' ', '/', '\\'], '_', $data['labelPeriode']);
        $filename = 'Perubahan_Modal_' . $ubsFileName . '_' . $namaPeriode . '.xlsx';

        return Excel::download(new PerubahanModalExport($data), $filename);
    }

    /**
     * Export PDF
     */
    public function exportPdf(Request $request)
    {
        $data = $this->getPerubahanModalData($request);

        $ubsFileName = 'HUB';
        if ($request->filled('ubs_id') && $request->ubs_id !== 'all') {
            $selectedUbs = Ubs::find($request->ubs_id);
            if ($selectedUbs) {
                $ubsFileName = str_replace(' ', '_', $selectedUbs->kode_ubs);
            }
        }

        $namaPeriode = str_replace([' ', '/', '\\'], '_', $data['labelPeriode']);
        $filename = 'Perubahan_Modal_' . $ubsFileName . '_' . $namaPeriode . '.pdf';

        $pdf = Pdf::loadView('keuangan.perubahan-modal.export.pdf', $data)->setPaper('a4', 'portrait');

        return $pdf->stream($filename);
    }
}
