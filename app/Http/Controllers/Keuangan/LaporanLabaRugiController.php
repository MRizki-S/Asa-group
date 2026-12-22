<?php

namespace App\Http\Controllers\Keuangan;

use App\Exports\LabaRugiExport;
use App\Http\Controllers\Controller;
use App\Models\AkunKeuangan;
use App\Models\JurnalDetail;
use App\Models\PeriodeKeuangan;
use App\Models\Ubs;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Maatwebsite\Excel\Facades\Excel;

class LaporanLabaRugiController extends Controller
{
    /**
     * Mengambil dan mengkalkulasi seluruh data Laba Rugi
     */
    public function getLabaRugiData(Request $request): array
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
                    'penjualanRumahRows' => collect(),
                    'totalPenjualanRumah' => 0,
                    'pendapatanEmRows' => collect(),
                    'totalPendapatanEm' => 0,
                    'pendapatanLainRows' => collect(),
                    'totalPendapatanLain' => 0,
                    'totalPendapatan' => 0,
                    'hppTanahRows' => collect(),
                    'totalHppTanah' => 0,
                    'hppRumahRows' => collect(),
                    'totalHppRumah' => 0,
                    'totalHpp' => 0,
                    'labaKotor' => 0,
                    'biayaSections' => collect(),
                    'totalBiaya' => 0,
                    'totalBeban' => 0,
                    'labaBersih' => 0,
                    'pendapatanRows' => collect(),
                    'hppRows' => collect(),
                    'bebanGrouped' => collect(),
                    'ubsName' => 'HUB (Pusat)',
                    'isHub' => true,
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

        // Query JurnalDetail dengan eager loading akun, parent, & kategori
        $details = JurnalDetail::with(['akun.parent', 'akun.kategori'])
            ->whereHas('jurnal', function ($q) use ($tanggalMulai, $tanggalSelesai, $ubsId) {
                $q->where('status', 'posted')
                    ->whereBetween('tanggal', [$tanggalMulai, $tanggalSelesai]);
                if ($ubsId && $ubsId !== 'all') {
                    $q->where('ubs_id', $ubsId);
                }
            })
            ->get();

        // Helper untuk ekstrak rows berdasarkan prefix kode_akun
        $getRowsByKodePrefix = function ($prefixes, $isCredit = true) use ($details) {
            $prefixes = (array) $prefixes;
            return $details->filter(function ($d) use ($prefixes) {
                if (!$d->akun) return false;
                foreach ($prefixes as $p) {
                    if (str_starts_with($d->akun->kode_akun, $p)) return true;
                }
                return false;
            })
            ->groupBy('akun_id')
            ->map(function ($items) use ($isCredit) {
                $akun = $items->first()->akun;
                $nominal = $isCredit 
                    ? (float) ($items->sum('kredit') - $items->sum('debit'))
                    : (float) ($items->sum('debit') - $items->sum('kredit'));
                return (object) [
                    'id' => $akun->id,
                    'kode_akun' => $akun->kode_akun,
                    'nama_akun' => $akun->nama_akun,
                    'nominal' => $nominal,
                ];
            })
            ->filter(fn($a) => $a->nominal != 0)
            ->sortBy('kode_akun')
            ->values();
        };

        // =========================================================
        // A. PENDAPATAN
        // =========================================================
        // 1. Penjualan Rumah & Tanah Kavling (4100, 4200, 4300)
        $penjualanRumahRows = $getRowsByKodePrefix(['4100', '4200', '4300', '41', '42', '43'], true);
        $totalPenjualanRumah = (float) $penjualanRumahRows->sum('nominal');

        // 2. Pendapatan Iuran EM (4500)
        $pendapatanEmRows = $getRowsByKodePrefix(['4500', '45'], true);
        $totalPendapatanEm = (float) $pendapatanEmRows->sum('nominal');

        // 3. Pendapatan Lain-lain (4400 dan akun pendapatan lainnya, kecualikan 4600 titipan)
        $capturedPendapatanIds = $penjualanRumahRows->pluck('id')->concat($pendapatanEmRows->pluck('id'))->all();
        $pendapatanLainRows = $details->filter(function ($d) use ($capturedPendapatanIds) {
            if (!$d->akun || $d->akun->kategori_akun_id != 4) return false;
            // Pos 4600 (Uang Muka / Titipan Konsumen) dikecualikan karena pos neraca kewajiban
            if (str_starts_with($d->akun->kode_akun, '46')) return false;
            return !in_array($d->akun_id, $capturedPendapatanIds);
        })
        ->groupBy('akun_id')
        ->map(function ($items) {
            $akun = $items->first()->akun;
            $nominal = (float) ($items->sum('kredit') - $items->sum('debit'));
            return (object) [
                'id' => $akun->id,
                'kode_akun' => $akun->kode_akun,
                'nama_akun' => $akun->nama_akun,
                'nominal' => $nominal,
            ];
        })
        ->filter(fn($a) => $a->nominal != 0)
        ->sortBy('kode_akun')
        ->values();

        $totalPendapatanLain = (float) $pendapatanLainRows->sum('nominal');
        $totalPendapatan = $totalPenjualanRumah + $totalPendapatanEm + $totalPendapatanLain;

        // =========================================================
        // B. HARGA POKOK PENJUALAN (HPP)
        // =========================================================
        // 1. HPP TANAH (6200)
        $hppTanahRows = $getRowsByKodePrefix(['6200', '62'], false);
        $totalHppTanah = (float) $hppTanahRows->sum('nominal');

        // 2. HPP RUMAH (6100 dan akun HPP lainnya)
        $hppRumahRows = $details->filter(function ($d) use ($hppTanahRows) {
            if (!$d->akun || $d->akun->kategori_akun_id != 6) return false;
            return !$hppTanahRows->pluck('id')->contains($d->akun_id);
        })
        ->groupBy('akun_id')
        ->map(function ($items) {
            $akun = $items->first()->akun;
            $nominal = (float) ($items->sum('debit') - $items->sum('kredit'));
            return (object) [
                'id' => $akun->id,
                'kode_akun' => $akun->kode_akun,
                'nama_akun' => $akun->nama_akun,
                'nominal' => $nominal,
            ];
        })
        ->filter(fn($a) => $a->nominal != 0)
        ->sortBy('kode_akun')
        ->values();

        $totalHppRumah = (float) $hppRumahRows->sum('nominal');
        $totalHpp = $totalHppTanah + $totalHppRumah;
        $labaKotor = $totalPendapatan - $totalHpp;

        // =========================================================
        // C. BIAYA (17 POS SESUAI FORMAT DEVISI KEUANGAN)
        // =========================================================
        $biayaDef = [
            1 => [
                'nama' => 'BIAYA PAJAK PENJUALAN',
                'prefixes' => ['5001', '5002'],
            ],
            2 => [
                'nama' => 'BIAYA PEMASARAN',
                'prefixes' => ['5003'],
            ],
            3 => [
                'nama' => 'BIAYA OPERASIONAL KANTOR TETAP',
                'prefixes' => ['5004'],
            ],
            4 => [
                'nama' => 'BIAYA OPERASIONAL KANTOR TIDAK TETAP',
                'prefixes' => ['5005'],
            ],
            5 => [
                'nama' => 'BIAYA PEMELIHARAAN & PENYUSUTAN ASET/INVENTARIS',
                'prefixes' => ['5006', '5024'],
            ],
            6 => [
                'nama' => 'BIAYA OPERASIONAL PRODUKSI',
                'prefixes' => ['5018', '5022', '5023'],
            ],
            7 => [
                'nama' => 'BIAYA PERIJINAN & KANTOR PENGEMBANGAN',
                'prefixes' => ['5007', '5008', '5020'],
            ],
            8 => [
                'nama' => 'BIAYA LAIN-LAIN',
                'prefixes' => ['5009'],
            ],
            9 => [
                'nama' => 'BIAYA ESTATE MANAGEMENT',
                'prefixes' => ['5016'],
            ],
            10 => [
                'nama' => 'BIAYA CSR & SUMBANGAN',
                'prefixes' => ['5010'],
            ],
            11 => [
                'nama' => 'BIAYA WEB & APLIKASI',
                'prefixes' => ['5011'],
            ],
            12 => [
                'nama' => 'BIAYA KONSULTAN',
                'prefixes' => ['5012'],
            ],
            13 => [
                'nama' => 'BEBAN BUNGA BANK',
                'prefixes' => ['5013'],
            ],
            14 => [
                'nama' => 'BEBAN BUNGA KYG & PPT',
                'prefixes' => ['5014', '5019'],
            ],
            15 => [
                'nama' => 'BIAYA ADMIN & PROVISI',
                'prefixes' => ['5015'],
            ],
            16 => [
                'nama' => 'BIAYA PAJAK (PPH 23 / PPH 21)',
                'prefixes' => ['5025'],
            ],
            17 => [
                'nama' => 'BIAYA SERVIS UNIT',
                'prefixes' => ['5026'],
            ],
        ];

        $biayaSections = [];
        $totalBeban = 0;
        $capturedBiayaIds = [];

        foreach ($biayaDef as $no => $b) {
            $rows = $getRowsByKodePrefix($b['prefixes'], false);
            foreach ($rows as $r) {
                $capturedBiayaIds[] = $r->id;
            }
            $subtotal = (float) $rows->sum('nominal');
            $biayaSections[$no] = (object) [
                'no' => $no,
                'nama' => $b['nama'],
                'accounts' => $rows,
                'subtotal' => $subtotal,
            ];
            $totalBeban += $subtotal;
        }

        // Fallback pengaman: Jika ada akun Biaya (kategori 5) yang belum tertampung, masukkan ke Pos 8 (Biaya Lain-Lain)
        $unmatchedBiaya = $details->filter(function ($d) use ($capturedBiayaIds) {
            return $d->akun && $d->akun->kategori_akun_id == 5 && !in_array($d->akun_id, $capturedBiayaIds);
        })
        ->groupBy('akun_id')
        ->map(function ($items) {
            $akun = $items->first()->akun;
            $nominal = (float) ($items->sum('debit') - $items->sum('kredit'));
            return (object) [
                'id' => $akun->id,
                'kode_akun' => $akun->kode_akun,
                'nama_akun' => $akun->nama_akun,
                'nominal' => $nominal,
            ];
        })
        ->filter(fn($a) => $a->nominal != 0)
        ->sortBy('kode_akun')
        ->values();

        if ($unmatchedBiaya->isNotEmpty()) {
            $extra = (float) $unmatchedBiaya->sum('nominal');
            $biayaSections[8]->accounts = $biayaSections[8]->accounts->concat($unmatchedBiaya);
            $biayaSections[8]->subtotal += $extra;
            $totalBeban += $extra;
        }

        // LABA BERSIH
        $labaBersih = $labaKotor - $totalBeban;

        // Backward-compatibility collections
        $pendapatanRows = $penjualanRumahRows->concat($pendapatanEmRows)->concat($pendapatanLainRows);
        $hppRows = $hppTanahRows->concat($hppRumahRows);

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

            // A. PENDAPATAN
            'penjualanRumahRows' => $penjualanRumahRows,
            'totalPenjualanRumah' => $totalPenjualanRumah,
            'pendapatanEmRows' => $pendapatanEmRows,
            'totalPendapatanEm' => $totalPendapatanEm,
            'pendapatanLainRows' => $pendapatanLainRows,
            'totalPendapatanLain' => $totalPendapatanLain,
            'totalPendapatan' => $totalPendapatan,

            // B. HPP
            'hppTanahRows' => $hppTanahRows,
            'totalHppTanah' => $totalHppTanah,
            'hppRumahRows' => $hppRumahRows,
            'totalHppRumah' => $totalHppRumah,
            'totalHpp' => $totalHpp,
            'labaKotor' => $labaKotor,

            // C. BIAYA
            'biayaSections' => collect($biayaSections),
            'totalBeban' => $totalBeban,
            'totalBiaya' => $totalBeban,

            // LABA BERSIH
            'labaBersih' => $labaBersih,

            // Compatibility
            'pendapatanRows' => $pendapatanRows,
            'hppRows' => $hppRows,
            'bebanGrouped' => collect($biayaSections),
        ];
    }

    /**
     * Tampilan Utama Halaman Laba Rugi
     */
    public function index(Request $request)
    {
        $data = $this->getLabaRugiData($request);

        $periodes = PeriodeKeuangan::orderByDesc('tanggal_mulai')->get();
        $ubsData = Ubs::orderBy('nama_ubs')->get();

        return view('keuangan.laba-rugi.index', array_merge($data, [
            'breadcrumbs' => [
                ['label' => 'Laporan Finansial', 'url' => '#'],
                ['label' => 'Laba Rugi', 'url' => route('keuangan.labaRugi.index')],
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
        $data = $this->getLabaRugiData($request);

        $ubsFileName = 'HUB';
        if ($request->filled('ubs_id') && $request->ubs_id !== 'all') {
            $selectedUbs = Ubs::find($request->ubs_id);
            if ($selectedUbs) {
                $ubsFileName = str_replace(' ', '_', $selectedUbs->kode_ubs);
            }
        }

        $namaPeriode = str_replace([' ', '/', '\\'], '_', $data['labelPeriode']);
        $filename = 'Laba_Rugi_' . $ubsFileName . '_' . $namaPeriode . '.xlsx';

        return Excel::download(new LabaRugiExport($data), $filename);
    }

    /**
     * Export PDF
     */
    public function exportPdf(Request $request)
    {
        $data = $this->getLabaRugiData($request);

        $ubsFileName = 'HUB';
        if ($request->filled('ubs_id') && $request->ubs_id !== 'all') {
            $selectedUbs = Ubs::find($request->ubs_id);
            if ($selectedUbs) {
                $ubsFileName = str_replace(' ', '_', $selectedUbs->kode_ubs);
            }
        }

        $namaPeriode = str_replace([' ', '/', '\\'], '_', $data['labelPeriode']);
        $filename = 'Laba_Rugi_' . $ubsFileName . '_' . $namaPeriode . '.pdf';

        $pdf = Pdf::loadView('keuangan.laba-rugi.export.pdf', $data)->setPaper('a4', 'portrait');

        return $pdf->stream($filename);
    }
}
