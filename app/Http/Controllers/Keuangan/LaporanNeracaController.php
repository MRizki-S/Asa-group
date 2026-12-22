<?php

namespace App\Http\Controllers\Keuangan;

use App\Exports\NeracaExport;
use App\Http\Controllers\Controller;
use App\Models\AkunKeuangan;
use App\Models\JurnalDetail;
use App\Models\KategoriAkunKeuangan;
use App\Models\PeriodeKeuangan;
use App\Models\Ubs;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Maatwebsite\Excel\Facades\Excel;

class LaporanNeracaController extends Controller
{
    /**
     * Mengambil dan mengkalkulasi seluruh data Laporan Neraca (Balance Sheet)
     */
    public function getNeracaData(Request $request): array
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
        $subLabelPeriode = '-';
        $tanggalMulai = null;
        $tanggalSelesai = null;
        $selectedPeriodeId = null;
        $selectedTahun = null;

        if ($tipe === 'tahun' && $request->filled('tahun')) {
            $selectedTahun = $request->tahun;
            $tanggalMulai = Carbon::create($selectedTahun, 1, 1)->startOfDay();
            $tanggalSelesai = Carbon::create($selectedTahun, 12, 31)->endOfDay();
            $labelPeriode = 'Per 31 Desember ' . $selectedTahun;
            $subLabelPeriode = 'Tahun Buku ' . $selectedTahun;
        } else {
            // Default tipe 'bulan'
            $selectedPeriodeId = $request->filled('periode_id')
                ? $request->periode_id
                : ($periodeAktif ? $periodeAktif->id : null);

            $periode = PeriodeKeuangan::find($selectedPeriodeId);

            if ($periode) {
                $tanggalMulai = Carbon::parse($periode->tanggal_mulai)->startOfDay();
                $tanggalSelesai = Carbon::parse($periode->tanggal_selesai)->endOfDay();
                $labelPeriode = 'Per ' . Carbon::parse($periode->tanggal_selesai)->translatedFormat('d F Y');
                $subLabelPeriode = 'Periode ' . $periode->nama_periode;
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
                    'kasBankList' => [],
                    'piutangList' => [],
                    'uangMukaList' => [],
                    'persediaanList' => [],
                    'asetLancarLainList' => [],
                    'subtotalAsetLancar' => 0,
                    'asetTetapList' => [],
                    'subtotalAsetTetap' => 0,
                    'totalAktiva' => 0,
                    'kewajibanPendekList' => [],
                    'subtotalKewajibanPendek' => 0,
                    'kewajibanPanjangList' => [],
                    'subtotalKewajibanPanjang' => 0,
                    'totalKewajiban' => 0,
                    'ekuitas' => [
                        'modalAwal' => 0,
                        'setoranModal' => 0,
                        'labaBersih' => 0,
                        'prive' => 0,
                        'perubahanModalBersih' => 0,
                        'modalAkhir' => 0,
                    ],
                    'totalEkuitas' => 0,
                    'totalPasiva' => 0,
                    'selisih' => 0,
                    'isBalanced' => true,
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

        // 1. DATA EKUITAS DARI LAPORAN PERUBAHAN MODAL
        $pmCtrl = new LaporanPerubahanModalController();
        $pmData = $pmCtrl->getPerubahanModalData($request);
        $totalEkuitas = (float) ($pmData['modalAkhir'] ?? 0);

        // 2. DATA AKUN ASET (KATEGORI 1000)
        $katAset = KategoriAkunKeuangan::where('kode', '1000')->first();
        $katAsetId = $katAset ? $katAset->id : 1;

        $akunsAset = AkunKeuangan::where('kategori_akun_id', $katAsetId)
            ->where('is_leaf', true)
            ->orderBy('kode_akun')
            ->get();

        $kasBankList = [];
        $piutangList = [];
        $uangMukaList = [];
        $persediaanList = [];
        $asetLancarLainList = [];

        $asetTetapList = [];

        $subtotalAsetLancar = 0;
        $subtotalAsetTetap = 0;

        foreach ($akunsAset as $akun) {
            $bal = (float) JurnalDetail::where('akun_id', $akun->id)
                ->whereHas('jurnal', function ($q) use ($tanggalSelesai, $ubsId) {
                    $q->where('status', 'posted')
                        ->whereDate('tanggal', '<=', $tanggalSelesai);
                    if ($ubsId && $ubsId !== 'all') {
                        $q->where('ubs_id', $ubsId);
                    }
                })
                ->selectRaw('COALESCE(SUM(debit - kredit), 0) as balance')
                ->value('balance');

            if ($bal != 0) {
                $item = [
                    'id' => $akun->id,
                    'kode_akun' => $akun->kode_akun,
                    'nama_akun' => $akun->nama_akun,
                    'saldo' => $bal,
                ];

                // Pengelompokan Aset Lancar vs Aset Tetap
                if (str_starts_with($akun->kode_akun, '1101') || str_starts_with($akun->kode_akun, '1102')) {
                    $kasBankList[] = $item;
                    $subtotalAsetLancar += $bal;
                } elseif (str_starts_with($akun->kode_akun, '1103')) {
                    $piutangList[] = $item;
                    $subtotalAsetLancar += $bal;
                } elseif (str_starts_with($akun->kode_akun, '1104')) {
                    $persediaanList[] = $item;
                    $subtotalAsetLancar += $bal;
                } elseif (str_starts_with($akun->kode_akun, '11')) {
                    $asetLancarLainList[] = $item;
                    $subtotalAsetLancar += $bal;
                } else {
                    $asetTetapList[] = $item;
                    $subtotalAsetTetap += $bal;
                }
            }
        }

        $totalAktiva = $subtotalAsetLancar + $subtotalAsetTetap;

        // 3. DATA AKUN KEWAJIBAN (KATEGORI 2000 & TITIPAN KONSUMEN 4600)
        $katKewajiban = KategoriAkunKeuangan::where('kode', '2000')->first();
        $katKewajibanId = $katKewajiban ? $katKewajiban->id : 2;

        $akunsKewajiban = AkunKeuangan::where(function ($q) use ($katKewajibanId) {
                $q->where('kategori_akun_id', $katKewajibanId)
                  ->orWhere(function ($sub) {
                      $sub->where('kode_akun', 'like', '46%')
                          ->where('is_leaf', true);
                  });
            })
            ->where('is_leaf', true)
            ->orderBy('kode_akun')
            ->get();

        $kewajibanPendekList = [];
        $kewajibanPanjangList = [];

        $subtotalKewajibanPendek = 0;
        $subtotalKewajibanPanjang = 0;

        foreach ($akunsKewajiban as $akun) {
            $bal = (float) JurnalDetail::where('akun_id', $akun->id)
                ->whereHas('jurnal', function ($q) use ($tanggalSelesai, $ubsId) {
                    $q->where('status', 'posted')
                        ->whereDate('tanggal', '<=', $tanggalSelesai);
                    if ($ubsId && $ubsId !== 'all') {
                        $q->where('ubs_id', $ubsId);
                    }
                })
                ->selectRaw('COALESCE(SUM(kredit - debit), 0) as balance')
                ->value('balance');

            if ($bal != 0) {
                $item = [
                    'id' => $akun->id,
                    'kode_akun' => $akun->kode_akun,
                    'nama_akun' => $akun->nama_akun,
                    'saldo' => $bal,
                ];

                if (str_starts_with($akun->kode_akun, '22') || str_starts_with($akun->kode_akun, '46')) {
                    $kewajibanPendekList[] = $item;
                    $subtotalKewajibanPendek += $bal;
                } else {
                    $kewajibanPanjangList[] = $item;
                    $subtotalKewajibanPanjang += $bal;
                }
            }
        }

        $totalKewajiban = $subtotalKewajibanPendek + $subtotalKewajibanPanjang;
        $totalPasiva = $totalKewajiban + $totalEkuitas;
        $selisih = $totalAktiva - $totalPasiva;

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

            // Struktur Aktiva
            'kasBankList' => $kasBankList,
            'piutangList' => $piutangList,
            'uangMukaList' => $uangMukaList,
            'persediaanList' => $persediaanList,
            'asetLancarLainList' => $asetLancarLainList,
            'subtotalAsetLancar' => $subtotalAsetLancar,

            'asetTetapList' => $asetTetapList,
            'subtotalAsetTetap' => $subtotalAsetTetap,
            'totalAktiva' => $totalAktiva,

            // Struktur Pasiva
            'kewajibanPendekList' => $kewajibanPendekList,
            'subtotalKewajibanPendek' => $subtotalKewajibanPendek,
            'kewajibanPanjangList' => $kewajibanPanjangList,
            'subtotalKewajibanPanjang' => $subtotalKewajibanPanjang,
            'totalKewajiban' => $totalKewajiban,

            // Ekuitas
            'ekuitas' => [
                'modalAwal' => (float) ($pmData['modalAwal'] ?? 0),
                'setoranModal' => (float) ($pmData['setoranModal'] ?? 0),
                'labaBersih' => (float) ($pmData['labaBersih'] ?? 0),
                'prive' => (float) ($pmData['prive'] ?? 0),
                'perubahanModalBersih' => (float) ($pmData['perubahanModalBersih'] ?? 0),
                'modalAkhir' => $totalEkuitas,
            ],
            'totalEkuitas' => $totalEkuitas,

            'totalPasiva' => $totalPasiva,
            'selisih' => $selisih,
            'isBalanced' => (abs($selisih) < 0.01),
        ];
    }

    /**
     * Tampilan Utama Halaman Neraca (Balance Sheet)
     */
    public function index(Request $request)
    {
        $data = $this->getNeracaData($request);

        $periodes = PeriodeKeuangan::orderByDesc('tanggal_mulai')->get();
        $ubsData = Ubs::orderBy('nama_ubs')->get();

        return view('keuangan.neraca.index', array_merge($data, [
            'breadcrumbs' => [
                ['label' => 'Laporan Finansial', 'url' => '#'],
                ['label' => 'Neraca', 'url' => route('keuangan.neraca.index')],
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
        $data = $this->getNeracaData($request);

        $ubsFileName = 'HUB';
        if ($request->filled('ubs_id') && $request->ubs_id !== 'all') {
            $selectedUbs = Ubs::find($request->ubs_id);
            if ($selectedUbs) {
                $ubsFileName = str_replace(' ', '_', $selectedUbs->kode_ubs);
            }
        }

        $namaPeriode = str_replace([' ', '/', '\\'], '_', $data['labelPeriode']);
        $filename = 'Neraca_' . $ubsFileName . '_' . $namaPeriode . '.xlsx';

        return Excel::download(new NeracaExport($data), $filename);
    }

    /**
     * Export PDF
     */
    public function exportPdf(Request $request)
    {
        $data = $this->getNeracaData($request);

        $ubsFileName = 'HUB';
        if ($request->filled('ubs_id') && $request->ubs_id !== 'all') {
            $selectedUbs = Ubs::find($request->ubs_id);
            if ($selectedUbs) {
                $ubsFileName = str_replace(' ', '_', $selectedUbs->kode_ubs);
            }
        }

        $namaPeriode = str_replace([' ', '/', '\\'], '_', $data['labelPeriode']);
        $filename = 'Neraca_' . $ubsFileName . '_' . $namaPeriode . '.pdf';

        $pdf = Pdf::loadView('keuangan.neraca.export.pdf', $data)->setPaper('a4', 'portrait');

        return $pdf->stream($filename);
    }
}
