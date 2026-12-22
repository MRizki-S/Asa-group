<?php

namespace App\Http\Controllers\Keuangan;

use App\Http\Controllers\Controller;
use App\Models\PeriodeKeuangan;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class PeriodeKeuanganController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $currentYear = (int) now()->year;

        // Ambil daftar tahun dari data yang ada di database
        $dbYears = PeriodeKeuangan::selectRaw('DISTINCT YEAR(tanggal_mulai) as tahun')
            ->whereNotNull('tanggal_mulai')
            ->orderByDesc('tahun')
            ->pluck('tahun')
            ->map(fn($y) => (int) $y)
            ->toArray();

        // Gabungkan tahun dari database dengan range sekarang s/d +3 tahun
        $allYears = array_unique(array_merge($dbYears, [
            $currentYear,
            $currentYear + 1,
            $currentYear + 2,
            $currentYear + 3,
        ]));
        rsort($allYears);

        // Default tahun adalah tahun saat ini (jika 2026 maka tampil 2026 dulu, tanpa opsi 'semua')
        $defaultTahun = in_array($currentYear, $allYears) ? $currentYear : ($allYears[0] ?? $currentYear);
        $selectedTahun = $request->filled('tahun') && is_numeric($request->tahun)
            ? (int) $request->tahun
            : $defaultTahun;

        // Urutkan dari bulan paling akhir (misal Desember 2026 paling atas)
        $periodeKeuangan = PeriodeKeuangan::query()
            ->where(function ($q) use ($selectedTahun) {
                $q->whereYear('tanggal_mulai', $selectedTahun)
                    ->orWhereYear('tanggal_selesai', $selectedTahun);
            })
            ->orderByDesc('tanggal_mulai')
            ->orderByDesc('tanggal_selesai')
            ->get();

        // Pilihan tahun untuk Modal Generate (+0, +1, +2, +3 dari tahun sekarang)
        $generateYears = [
            $currentYear,
            $currentYear + 1,
            $currentYear + 2,
            $currentYear + 3,
        ];

        return view('keuangan.periode.index', [
            'periodeKeuangan' => $periodeKeuangan,
            'selectedTahun'   => $selectedTahun,
            'availableYears'  => $allYears,
            'generateYears'   => $generateYears,
            'breadcrumbs'     => [
                ['label' => 'Periode Keuangan', 'url' => route('keuangan.periodeKeuangan.index')],
            ],
        ]);
    }

    /**
     * Generate 12 periode bulanan otomatis untuk satu tahun tertentu.
     * Format Nama: NAMA BULAN - TAHUN (contoh: JANUARI - 2027)
     * Periode yang sudah ada akan dilewati (skip) agar tidak duplikat.
     */
    public function generate(Request $request)
    {
        $request->validate([
            'tahun' => 'required|integer|min:2020|max:2099',
        ], [
            'tahun.required' => 'Pilih tahun yang akan di-generate.',
            'tahun.integer'  => 'Format tahun tidak valid.',
        ]);

        $tahun = (int) $request->tahun;

        $bulanNames = [
            1  => 'JANUARI',
            2  => 'FEBRUARI',
            3  => 'MARET',
            4  => 'APRIL',
            5  => 'MEI',
            6  => 'JUNI',
            7  => 'JULI',
            8  => 'AGUSTUS',
            9  => 'SEPTEMBER',
            10 => 'OKTOBER',
            11 => 'NOVEMBER',
            12 => 'DESEMBER',
        ];

        $createdCount = 0;
        $skippedCount = 0;
        $skippedMonths = [];

        DB::beginTransaction();

        try {
            for ($m = 1; $m <= 12; $m++) {
                $startDate = Carbon::create($tahun, $m, 1)->startOfDay();
                $endDate   = Carbon::create($tahun, $m, 1)->endOfMonth()->endOfDay();
                $namaBulan = $bulanNames[$m];
                $namaPeriode = $namaBulan . ' - ' . $tahun;

                // Cek apakah sudah ada periode yang mencakup bulan ini (rentang tanggal beririsan atau bulan & tahun sama)
                $exists = PeriodeKeuangan::where(function ($q) use ($startDate, $endDate, $tahun, $m) {
                    $q->where(function ($sub) use ($startDate, $endDate) {
                        $sub->whereDate('tanggal_mulai', '<=', $endDate->toDateString())
                            ->whereDate('tanggal_selesai', '>=', $startDate->toDateString());
                    })->orWhere(function ($sub) use ($tahun, $m) {
                        $sub->whereYear('tanggal_mulai', $tahun)
                            ->whereMonth('tanggal_mulai', $m);
                    });
                })->exists();

                if ($exists) {
                    $skippedCount++;
                    $skippedMonths[] = $namaBulan;
                    continue;
                }

                PeriodeKeuangan::create([
                    'nama_periode'    => $namaPeriode,
                    'tanggal_mulai'   => $startDate->toDateString(),
                    'tanggal_selesai' => $endDate->toDateString(),
                ]);

                $createdCount++;
            }

            DB::commit();

            if ($createdCount > 0) {
                $pesan = "Berhasil men-generate {$createdCount} periode bulanan untuk Tahun {$tahun}.";
                if ($skippedCount > 0) {
                    $pesan .= " ({$skippedCount} bulan dilewati karena sudah ada: " . implode(', ', $skippedMonths) . ")";
                }
                return redirect()->route('keuangan.periodeKeuangan.index', ['tahun' => $tahun])
                    ->with('success', $pesan);
            } else {
                return redirect()->route('keuangan.periodeKeuangan.index', ['tahun' => $tahun])
                    ->with('info', "Seluruh periode bulan untuk Tahun {$tahun} sudah tersedia sebelumnya ({$skippedCount} bulan dilewati).");
            }

        } catch (\Throwable $e) {
            DB::rollBack();
            report($e);
            return back()->withErrors(['error' => 'Terjadi kesalahan saat men-generate periode: ' . $e->getMessage()]);
        }
    }

    /**
     * Store a newly created resource in storage (Manual).
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama_periode'    => 'required|string|max:255',
            'tanggal_mulai'   => 'required|date',
            'tanggal_selesai' => 'required|date|after_or_equal:tanggal_mulai',
        ]);

        PeriodeKeuangan::create([
            'nama_periode'    => $validated['nama_periode'],
            'tanggal_mulai'   => $validated['tanggal_mulai'],
            'tanggal_selesai' => $validated['tanggal_selesai'],
        ]);

        return redirect()->route('keuangan.periodeKeuangan.index')
            ->with('success', 'Periode keuangan berhasil dibuat.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $periode = PeriodeKeuangan::findOrFail($id);
        $periode->delete();

        return redirect()->route('keuangan.periodeKeuangan.index')
            ->with('success', 'Periode keuangan berhasil dihapus.');
    }
}
