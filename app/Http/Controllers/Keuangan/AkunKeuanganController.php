<?php

namespace App\Http\Controllers\Keuangan;

use App\Models\AkunKeuangan;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Models\KategoriAkunKeuangan;
use App\Exports\AkunKeuanganExport;
use Barryvdh\DomPDF\Facade\Pdf;
use Maatwebsite\Excel\Facades\Excel;

class AkunKeuanganController extends Controller
{
    /**
     * Ambil data akun keuangan dalam struktur pohon terurut yang sudah diflatkan.
     */
    public function getFlattenedAccounts()
    {
        $all = AkunKeuangan::with(['kategori', 'parent'])->get();
        $grouped = $all->groupBy('parent_id');
        $flat = [];

        $traverse = function ($parentId, $level) use (&$traverse, &$flat, $grouped) {
            if (!$grouped->has($parentId)) {
                return;
            }
            $items = $grouped->get($parentId)->sortBy('kode_akun', SORT_NATURAL);
            foreach ($items as $acc) {
                $acc->depth = $level;
                $flat[] = $acc;
                $traverse($acc->id, $level + 1);
            }
        };

        $traverse(null, 0);

        return collect($flat);
    }

    /**
     * Export Master Akun Keuangan ke Excel.
     */
    public function exportExcel()
    {
        $accounts = $this->getFlattenedAccounts();
        $filename = 'Master_Akun_Keuangan_COA_' . date('Ymd_His') . '.xlsx';

        return Excel::download(new AkunKeuanganExport($accounts), $filename);
    }

    /**
     * Export Master Akun Keuangan ke PDF.
     */
    public function exportPdf()
    {
        $accounts = $this->getFlattenedAccounts();
        $filename = 'Master_Akun_Keuangan_COA_' . date('Ymd_His') . '.pdf';

        $pdf = Pdf::loadView('keuangan.akun-keuangan.export.pdf', [
            'accounts' => $accounts,
        ])->setPaper('a4', 'portrait');

        return $pdf->stream($filename);
    }

    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $akunKeuangan = AkunKeuangan::with(['kategori', 'children.children.children.children']) // tingkatkan sesuai kedalaman
            ->whereNull('parent_id')
            ->orderBy('kode_akun')
            ->get();


        return view('keuangan.akun-keuangan.index', [
            'akunKeuangan' => $akunKeuangan,
            'totalAkun' => AkunKeuangan::count(),
            'totalHeader' => AkunKeuangan::where('is_leaf', false)->count(),
            'totalDetail' => AkunKeuangan::where('is_leaf', true)->count(),
            'breadcrumbs' => [
                ['label' => 'Akun Keuangan', 'url' => route('keuangan.akunKeuangan.index')],
            ],
        ]);
    }


    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        // Ambil akun yang bisa dijadikan parent (is_leaf = false)
        $akunParent = AkunKeuangan::where('is_leaf', false)
            ->orderBy('kode_akun')
            ->get();

        // Ambil semua kategori akun
        $kategoriAkun = KategoriAkunKeuangan::orderBy('kode')->get();

        return view('keuangan.akun-keuangan.create', [
            'breadcrumbs' => [
                ['label' => 'Akun Keuangan', 'url' => route('keuangan.akunKeuangan.index')],
                ['label' => 'Tambah Akun Keuangan', 'url' => route('keuangan.akunKeuangan.create')],
            ],
            'akunParent' => $akunParent,
            'kategoriAkun' => $kategoriAkun,
        ]);
    }


    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        // Validasi input
        $data = $request->validate([
            'nama_akun' => 'required|string|max:255',
            'kode_akun' => 'required|string|max:50|unique:akun_keuangan,kode_akun',
            'parent_id' => 'nullable|exists:akun_keuangan,id',
            'kategori_akun_id' => 'required|exists:kategori_akun_keuangan,id',
            'akun_leaf' => 'sometimes|boolean', // checkbox dari form
        ]);

        //  Set field is_leaf dari input akun_leaf
        $data['is_leaf'] = $request->has('akun_leaf');

        AkunKeuangan::create([
            'nama_akun' => $data['nama_akun'],
            'kode_akun' => $data['kode_akun'],
            'parent_id' => $data['parent_id'] ?? null,
            'kategori_akun_id' => $data['kategori_akun_id'],
            'is_leaf' => $data['is_leaf'],
        ]);

        return redirect()->route('keuangan.akunKeuangan.index')
            ->with('success', 'Akun keuangan berhasil ditambahkan.');
    }


    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        // Ambil akun yang diedit
        $akun = AkunKeuangan::findOrFail($id);

        // Ambil akun yang bisa dijadikan parent (is_leaf = false, kecuali dirinya sendiri)
        $akunParent = AkunKeuangan::where('is_leaf', false)
            ->where('id', '!=', $akun->id) // jangan bisa jadi parent dirinya sendiri
            ->orderBy('kode_akun')
            ->get();

        // Ambil semua kategori akun
        $kategoriAkun = KategoriAkunKeuangan::orderBy('kode')->get();

        return view('keuangan.akun-keuangan.edit', [
            'breadcrumbs' => [
                ['label' => 'Akun Keuangan', 'url' => route('keuangan.akunKeuangan.index')],
                ['label' => 'Edit Akun Keuangan', 'url' => route('keuangan.akunKeuangan.edit', $id)],
            ],
            'akun' => $akun,
            'akunParent' => $akunParent,
            'kategoriAkun' => $kategoriAkun,
        ]);
    }


    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        // Validasi input
        $validated = $request->validate([
            'kode_akun' => 'required|string|max:50',
            'nama_akun' => 'required|string|max:255',
            'parent_id' => 'nullable|exists:akun_keuangan,id',
            'kategori_akun_id' => 'required|exists:kategori_akun_keuangan,id',
            'akun_leaf' => 'nullable|boolean',
        ]);

        // Ambil akun yang akan diupdate
        $akun = AkunKeuangan::findOrFail($id);

        // Jangan biarkan parent_id sama dengan id sendiri
        if ($validated['parent_id'] == $akun->id) {
            return back()->withErrors(['parent_id' => 'Parent tidak boleh sama dengan akun sendiri'])->withInput();
        }

        // Update data
        $akun->update([
            'kode_akun' => $validated['kode_akun'],
            'nama_akun' => $validated['nama_akun'],
            'parent_id' => $validated['parent_id'],
            'kategori_akun_id' => $validated['kategori_akun_id'],
            'is_leaf' => $request->has('akun_leaf') ? true : false,
        ]);

        return redirect()->route('keuangan.akunKeuangan.index')
            ->with('success', 'Akun keuangan berhasil diperbarui.');
    }


    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        // Ambil akun
        $akun = AkunKeuangan::findOrFail($id);

        // Cek apakah punya anak
        if ($akun->children()->count() > 0) {
            return redirect()->route('keuangan.akunKeuangan.index')
                ->with('error', 'Akun ini tidak bisa dihapus karena masih memiliki akun anak.');
        }

        // Hapus akun
        $akun->delete();

        return redirect()->route('keuangan.akunKeuangan.index')
            ->with('success', 'Akun keuangan berhasil dihapus.');
    }
}
