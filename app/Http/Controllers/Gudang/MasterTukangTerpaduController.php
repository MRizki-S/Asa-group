<?php

namespace App\Http\Controllers\Gudang;

use App\Http\Controllers\Controller;
use App\Models\MasterTukang;
use Illuminate\Http\Request;

class MasterTukangTerpaduController extends Controller
{
    public function index()
    {
        $masterTukang = MasterTukang::latest()->get();

        return view('gudang.upah-tukang.master-tukang.index', [
            'masterTukang' => $masterTukang,
            'breadcrumbs' => [
                [
                    'label' => 'Upah Tukang',
                    'url' => route('gudang.upahTukang.index'),
                ],
                [
                    'label' => 'Master Tukang',
                    'url' => route('gudang.upahTukang.masterTukang.index'),
                ],
            ],
        ]);
    }

    public function create()
    {
        return view('gudang.upah-tukang.master-tukang.create', [
            'breadcrumbs' => [
                [
                    'label' => 'Upah Tukang',
                    'url' => route('gudang.upahTukang.index'),
                ],
                [
                    'label' => 'Master Tukang',
                    'url' => route('gudang.upahTukang.masterTukang.index'),
                ],
                [
                    'label' => 'Tambah Tukang',
                    'url' => route('gudang.upahTukang.masterTukang.create'),
                ],
            ],
        ]);
    }

    public function store(Request $request)
    {
        $jenisTukang = $request->input('jenis_tukang', 'harian');

        $rules = [
            'nama_tukang'        => 'required|string|max:255|unique:master_tukang,nama_tukang',
            'jenis_tukang'       => 'required|in:harian,borongan',
            'jenis_referensi'    => $jenisTukang === 'harian' ? 'required|in:perumahan,mangoon' : 'nullable|in:perumahan,mangoon',
            'gaji_harian_default'=> $jenisTukang === 'harian' ? 'required|numeric|min:0' : 'nullable|numeric|min:0',
            'jam_kerja_default'  => $jenisTukang === 'harian' ? 'required|integer|min:1|max:24' : 'nullable|integer|min:1|max:24',
            'nama_bank'          => 'nullable|string|max:100',
            'nomor_rekening'     => 'nullable|string|max:100',
            'atas_nama_rekening' => 'nullable|string|max:255',
            'status'             => 'nullable|string',
        ];

        $validated = $request->validate($rules);

        $lastTukang = MasterTukang::orderBy('id', 'desc')->first();
        if ($lastTukang) {
            $lastId = intval(str_replace('TKG-', '', $lastTukang->kode));
            $newKode = 'TKG-' . str_pad($lastId + 1, 4, '0', STR_PAD_LEFT);
        } else {
            $newKode = 'TKG-0001';
        }

        MasterTukang::create([
            'kode'                => $newKode,
            'nama_tukang'         => $validated['nama_tukang'],
            'jenis_tukang'        => $validated['jenis_tukang'],
            'jenis_referensi'     => $validated['jenis_tukang'] === 'borongan'
                ? ($validated['jenis_referensi'] ?? 'perumahan')
                : $validated['jenis_referensi'],
            'gaji_harian_default' => $validated['jenis_tukang'] === 'borongan'
                ? 0
                : ($validated['gaji_harian_default'] ?? 0),
            'jam_kerja_default'   => $validated['jenis_tukang'] === 'borongan'
                ? ($validated['jam_kerja_default'] ?? 8)
                : $validated['jam_kerja_default'],
            'nama_bank'           => $validated['nama_bank'] ?? null,
            'nomor_rekening'      => $validated['nomor_rekening'] ?? null,
            'atas_nama_rekening'  => $validated['atas_nama_rekening'] ?? null,
            'status'              => isset($request->status) && ($request->status === 'active' || $request->status === 'on' || $request->status == 1),
        ]);

        return redirect()->route('gudang.upahTukang.masterTukang.index')
            ->with('success', 'Data Master Tukang berhasil ditambahkan.');
    }

    public function edit($id)
    {
        $tukang = MasterTukang::findOrFail($id);

        return view('gudang.upah-tukang.master-tukang.edit', [
            'tukang' => $tukang,
            'breadcrumbs' => [
                [
                    'label' => 'Upah Tukang',
                    'url' => route('gudang.upahTukang.index'),
                ],
                [
                    'label' => 'Master Tukang',
                    'url' => route('gudang.upahTukang.masterTukang.index'),
                ],
                [
                    'label' => 'Edit Tukang',
                    'url' => route('gudang.upahTukang.masterTukang.edit', $id),
                ],
            ],
        ]);
    }

    public function update(Request $request, $id)
    {
        $tukang = MasterTukang::findOrFail($id);
        $jenisTukang = $request->input('jenis_tukang', $tukang->jenis_tukang);

        $rules = [
            'nama_tukang'        => 'required|string|max:255|unique:master_tukang,nama_tukang,' . $id,
            'jenis_tukang'       => 'required|in:harian,borongan',
            'jenis_referensi'    => $jenisTukang === 'harian' ? 'required|in:perumahan,mangoon' : 'nullable|in:perumahan,mangoon',
            'gaji_harian_default'=> $jenisTukang === 'harian' ? 'required|numeric|min:0' : 'nullable|numeric|min:0',
            'jam_kerja_default'  => $jenisTukang === 'harian' ? 'required|integer|min:1|max:24' : 'nullable|integer|min:1|max:24',
            'nama_bank'          => 'nullable|string|max:100',
            'nomor_rekening'     => 'nullable|string|max:100',
            'atas_nama_rekening' => 'nullable|string|max:255',
            'status'             => 'nullable|string',
        ];

        $validated = $request->validate($rules);

        $tukang->update([
            'nama_tukang'         => $validated['nama_tukang'],
            'jenis_tukang'        => $validated['jenis_tukang'],
            'jenis_referensi'     => $validated['jenis_tukang'] === 'borongan'
                ? ($validated['jenis_referensi'] ?? 'perumahan')
                : $validated['jenis_referensi'],
            'gaji_harian_default' => $validated['jenis_tukang'] === 'borongan'
                ? 0
                : ($validated['gaji_harian_default'] ?? 0),
            'jam_kerja_default'   => $validated['jenis_tukang'] === 'borongan'
                ? ($validated['jam_kerja_default'] ?? 8)
                : $validated['jam_kerja_default'],
            'nama_bank'           => $validated['nama_bank'] ?? null,
            'nomor_rekening'      => $validated['nomor_rekening'] ?? null,
            'atas_nama_rekening'  => $validated['atas_nama_rekening'] ?? null,
            'status'              => isset($request->status) && ($request->status === 'active' || $request->status === 'on' || $request->status == 1),
        ]);

        return redirect()->route('gudang.upahTukang.masterTukang.index')
            ->with('success', 'Data Master Tukang berhasil diperbarui.');
    }

    public function destroy($id)
    {
        $tukang = MasterTukang::findOrFail($id);

        try {
            $tukang->delete();
        } catch (\Throwable $e) {
            return redirect()->route('gudang.upahTukang.masterTukang.index')
                ->withErrors(['error' => 'Data tukang tidak dapat dihapus karena sudah digunakan pada transaksi pengajuan upah.']);
        }

        return redirect()->route('gudang.upahTukang.masterTukang.index')
            ->with('success', 'Data Master Tukang berhasil dihapus.');
    }
}
