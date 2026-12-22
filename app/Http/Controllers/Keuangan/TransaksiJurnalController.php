<?php

namespace App\Http\Controllers\Keuangan;

use App\Models\Jurnal;
use App\Models\AkunKeuangan;
use App\Models\JurnalDetail;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use App\Models\PeriodeKeuangan;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use App\Models\Ubs;

class TransaksiJurnalController extends Controller
{
    // tambah transaksi jurnal
    public function create()
    {
        $today = Carbon::today();

        $ubs = Ubs::orderBy('nama_ubs')->get();

        // Semua periode
        $periodeKeuangan = PeriodeKeuangan::orderBy('tanggal_mulai')->get();

        // Periode aktif
        $periodeAktif = PeriodeKeuangan::where('tanggal_mulai', '<=', $today)
            ->where('tanggal_selesai', '>=', $today)
            ->first();

        // Default nomor jurnal untuk jenis 'umum' (JU-)
        $defaultNomorJurnal = $this->generateNomorJurnal('umum', $today);

        // Ambil akun leaf, lalu kelompokkan berdasarkan nama akun induknya
        $akunKeuangan = AkunKeuangan::with('parent') // pastikan ada relasi 'parent' di model
            ->where('is_leaf', true)
            ->orderBy('kode_akun')
            ->get()
            ->groupBy(function ($item) {
                // Kelompokkan berdasarkan nama induk, jika tidak ada pakai 'Tanpa Kategori'
                return $item->parent ? $item->parent->nama_akun : 'Lainnya';
            });

        return view('keuangan.transaksi-jurnal.create', [
            'breadcrumbs' => [
                ['label' => 'Transaksi Jurnal', 'url' => route('keuangan.transaksiJurnal.create')],
            ],
            'periodeKeuangan' => $periodeKeuangan,
            'periodeAktif' => $periodeAktif,
            'defaultNomorJurnal' => $defaultNomorJurnal,
            'akunKeuangan' => $akunKeuangan,
            'ubs' => $ubs,
        ]);
    }

    /**
     * Generate nomor jurnal berdasarkan jenis dan tanggal.
     * Prefix:
     *   umum         → JU-
     *   saldo_awal   → SA-
     *   penyesuaian  → JP-
     */
    private function generateNomorJurnal(string $jenis, $date): string
    {
        $prefixMap = [
            'umum'        => 'JU',
            'saldo_awal'  => 'SA',
            'penyesuaian' => 'JP',
        ];

        $prefixCode = $prefixMap[$jenis] ?? 'JU';
        $prefix = $prefixCode . '-' . $date->format('Ym');

        $lastJurnal = Jurnal::where('nomor_jurnal', 'like', $prefix . '/%')
            ->orderBy('id', 'desc')
            ->first();

        $nextNumber = 1;
        if ($lastJurnal) {
            $lastSeq = (int) substr($lastJurnal->nomor_jurnal, -4);
            $nextNumber = $lastSeq + 1;
        }

        return $prefix . '/' . str_pad($nextNumber, 4, '0', STR_PAD_LEFT);
    }

    /**
     * AJAX endpoint: generate nomor jurnal berdasarkan jenis_jurnal yang dipilih user.
     * GET /keuangan/transaksi-jurnal/generate-nomor?jenis=umum
     */
    public function generateNomor(Request $request)
    {
        $jenis = $request->input('jenis', 'umum');
        $nomor = $this->generateNomorJurnal($jenis, Carbon::today());

        return response()->json(['nomor_jurnal' => $nomor]);
    }


    public function store(Request $request)
    {
        $request->validate([
            // HEADER
            'periode_id' => 'required|exists:periode_keuangan,id',
            'ubs_id' => 'required|exists:ubs,id',
            'tanggal_jurnal' => 'required|date',
            'nomor_jurnal' => 'required|unique:jurnal,nomor_jurnal',
            'keterangan' => 'required|string|max:255',
            'jenis_jurnal' => 'required',
            // DETAIL
            'items' => 'required|array|min:2',
            'items.*.akun_id' => [
                'required',
                Rule::exists('akun_keuangan', 'id')->where('is_leaf', true),
            ],
            'items.*.debit' => 'nullable|numeric|min:0',
            'items.*.kredit' => 'nullable|numeric|min:0',
        ]);
        // dd($request->all());

        $totalDebit = 0;
        $totalKredit = 0;

        foreach ($request->items as $item) {
            $debit = (float) ($item['debit'] ?? 0);
            $kredit = (float) ($item['kredit'] ?? 0);

            // ❌ dua-duanya diisi
            if ($debit > 0 && $kredit > 0) {
                return back()->withErrors([
                    'items' => 'Satu baris hanya boleh debit ATAU kredit.'
                ])->withInput();
            }

            $totalDebit += $debit;
            $totalKredit += $kredit;
        }

        if ($totalDebit <= 0 || $totalDebit !== $totalKredit) {
            return back()->withErrors([
                'items' => 'Total debit dan kredit harus seimbang dan lebih dari 0.'
            ])->withInput();
        }

        // Validasi Tanggal Jurnal vs Rentang Periode Keuangan Terpilih
        $periode = PeriodeKeuangan::find($request->periode_id);
        if ($periode) {
            $tglJurnal = Carbon::parse($request->tanggal_jurnal)->startOfDay();
            $tglMulai = Carbon::parse($periode->tanggal_mulai)->startOfDay();
            $tglSelesai = Carbon::parse($periode->tanggal_selesai)->endOfDay();

            if ($tglJurnal->lt($tglMulai) || $tglJurnal->gt($tglSelesai)) {
                return back()->withErrors([
                    'tanggal_jurnal' => 'Tanggal jurnal (' . $tglJurnal->translatedFormat('d M Y') . ') harus berada di dalam rentang periode ' . $periode->nama_periode . ' (' . $tglMulai->translatedFormat('d M Y') . ' s/d ' . $tglSelesai->translatedFormat('d M Y') . ').'
                ])->withInput();
            }
        }

        DB::beginTransaction();

        try {
            //  JURNAL HEADER
            $jenis = $request->jenis_jurnal;

            $jurnal = Jurnal::create([
                'nomor_jurnal' => $request->nomor_jurnal,
                'tanggal' => $request->tanggal_jurnal,
                'periode_id' => $request->periode_id,
                'ubs_id' => $request->ubs_id,
                'jenis_jurnal' => $jenis,
                'status' => 'posted',
                'keterangan' => $request->keterangan,
                'created_by' => auth()->id(),
            ]);


            // JURNAL DETAIL
            foreach ($request->items as $item) {
                JurnalDetail::create([
                    'jurnal_id' => $jurnal->id,
                    'akun_id' => $item['akun_id'],
                    'debit' => $item['debit'] ?? 0,
                    'kredit' => $item['kredit'] ?? 0,
                ]);
            }

            DB::commit();

            return redirect()
                ->route('keuangan.transaksiJurnal.create')
                ->with('success', 'Jurnal berhasil disimpan.');
        } catch (\Throwable $e) {
            DB::rollBack();

            report($e);

            return back()->withErrors([
                'error' => 'Terjadi kesalahan saat menyimpan jurnal.'
            ])->withInput();
        }
    }

    // Edit transaksi jurnal 
    public function edit($id)
    {
        $today = Carbon::today();
        $jurnal = Jurnal::with('details')->findOrFail($id);

        $ubs = Ubs::orderBy('nama_ubs')->get();
        // Semua periode
        $periodeKeuangan = PeriodeKeuangan::orderBy('tanggal_mulai')->get();
        // Periode aktif
        $periodeAktif = PeriodeKeuangan::where('tanggal_mulai', '<=', $today)
            ->where('tanggal_selesai', '>=', $today)
            ->first();

        // Ambil akun leaf
        $akunKeuangan = AkunKeuangan::with('parent')
            ->where('is_leaf', true)
            ->orderBy('kode_akun')
            ->get()
            ->groupBy(function ($item) {
                return $item->parent ? $item->parent->nama_akun : 'Lainnya';
            });

        // Mapping Data Detail untuk Form Edit Alpine.js
        $initialDetails = $jurnal->details->map(function ($detail) {
            return [
                'akun_id' => $detail->akun_id,
                'debit' => $detail->debit,
                'kredit' => $detail->kredit,
                'display_debit' => $detail->debit > 0 ? number_format($detail->debit, 0, ',', '.') : '',
                'display_kredit' => $detail->kredit > 0 ? number_format($detail->kredit, 0, ',', '.') : '',
            ];
        });

        return view('keuangan.transaksi-jurnal.edit', [
            'breadcrumbs' => [
                ['label' => 'Laporan Jurnal', 'url' => route('keuangan.laporanJurnal.index')],
                ['label' => 'Edit Jurnal', 'url' => ''],
            ],
            'jurnal' => $jurnal,
            'periodeKeuangan' => $periodeKeuangan,
            'periodeAktif' => $periodeAktif,
            'akunKeuangan' => $akunKeuangan,
            'ubs' => $ubs,
            'initialDetails' => $initialDetails,
        ]);
    }

    // Update transaksi jurnal
    public function update(Request $request, $id)
    {
        $request->validate([
            // HEADER
            'periode_id' => 'required|exists:periode_keuangan,id',
            'ubs_id' => 'required|exists:ubs,id',
            'tanggal_jurnal' => 'required|date',
            'nomor_jurnal' => "required|unique:jurnal,nomor_jurnal,{$id}",
            'keterangan' => 'required|string|max:255',
            'jenis_jurnal' => 'required',
            // DETAIL
            'items' => 'required|array|min:2',
            'items.*.akun_id' => [
                'required',
                Rule::exists('akun_keuangan', 'id')->where('is_leaf', true),
            ],
            'items.*.debit' => 'nullable|numeric|min:0',
            'items.*.kredit' => 'nullable|numeric|min:0',
        ]);

        $totalDebit = 0;
        $totalKredit = 0;

        foreach ($request->items as $item) {
            $debit = (float) ($item['debit'] ?? 0);
            $kredit = (float) ($item['kredit'] ?? 0);

            //  dua-duanya diisi
            if ($debit > 0 && $kredit > 0) {
                return back()->withErrors([
                    'items' => 'Satu baris hanya boleh debit ATAU kredit.'
                ])->withInput();
            }

            $totalDebit += $debit;
            $totalKredit += $kredit;
        }

        if ($totalDebit <= 0 || $totalDebit !== $totalKredit) {
            return back()->withErrors([
                'items' => 'Total debit dan kredit harus seimbang dan lebih dari 0.'
            ])->withInput();
        }

        // Validasi Tanggal Jurnal vs Rentang Periode Keuangan Terpilih
        $periode = PeriodeKeuangan::find($request->periode_id);
        if ($periode) {
            $tglJurnal = Carbon::parse($request->tanggal_jurnal)->startOfDay();
            $tglMulai = Carbon::parse($periode->tanggal_mulai)->startOfDay();
            $tglSelesai = Carbon::parse($periode->tanggal_selesai)->endOfDay();

            if ($tglJurnal->lt($tglMulai) || $tglJurnal->gt($tglSelesai)) {
                return back()->withErrors([
                    'tanggal_jurnal' => 'Tanggal jurnal (' . $tglJurnal->translatedFormat('d M Y') . ') harus berada di dalam rentang periode ' . $periode->nama_periode . ' (' . $tglMulai->translatedFormat('d M Y') . ' s/d ' . $tglSelesai->translatedFormat('d M Y') . ').'
                ])->withInput();
            }
        }

        DB::beginTransaction();

        try {
            $jurnal = Jurnal::findOrFail($id);

            // JURNAL HEADER
            $jurnal->update([
                'nomor_jurnal' => $request->nomor_jurnal,
                'tanggal' => $request->tanggal_jurnal,
                'periode_id' => $request->periode_id,
                'ubs_id' => $request->ubs_id,
                'jenis_jurnal' => $request->jenis_jurnal,
                'keterangan' => $request->keterangan,
            ]);

            // JURNAL DETAIL (Hapus yang lama, simpan ulang)
            $jurnal->details()->delete();

            foreach ($request->items as $item) {
                JurnalDetail::create([
                    'jurnal_id' => $jurnal->id,
                    'akun_id' => $item['akun_id'],
                    'debit' => $item['debit'] ?? 0,
                    'kredit' => $item['kredit'] ?? 0,
                ]);
            }

            DB::commit();

            return redirect()
                ->route('keuangan.laporanJurnal.index')
                ->with('success', 'Transaksi Jurnal berhasil diperbarui.');
        } catch (\Throwable $e) {
            DB::rollBack();
            report($e);
            return back()->withErrors([
                'error' => 'Terjadi kesalahan saat memperbarui jurnal.'
            ])->withInput();
        }
    }

    // delete transaksi jurnal 
    public function destroy($id)
    {
        DB::beginTransaction();
        try {
            $jurnal = Jurnal::findOrFail($id);
            $jurnal->details()->delete();
            $jurnal->delete();
            DB::commit();

            return redirect()->route('keuangan.laporanJurnal.index')->with('success', 'Transaksi Jurnal berhasil dihapus.');
        } catch (\Throwable $e) {
            DB::rollBack();
            report($e);
            return back()->with('error', 'Terjadi kesalahan saat menghapus transaksi jurnal.');
        }
    }
}
