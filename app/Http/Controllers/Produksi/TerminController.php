<?php

namespace App\Http\Controllers\Produksi;

use App\Http\Controllers\Controller;
use App\Models\PembangunanUnit;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class TerminController extends Controller
{
    public function laporanUpah(string $id, ?string $qcId = null)
    {
        $unit = PembangunanUnit::with(['unit', 'pembangunanUnitQc', 'pembangunanUnitRapUpah', 'pembangunanUnitUpah'])->findOrFail($id);

        $targetQc = $qcId ? $unit->pembangunanUnitQc->where('master_qc_urutan_id', $qcId) : $unit->pembangunanUnitQc;

        $laporan = $targetQc
            ->map(function ($qc) use ($unit) {
                $rap = $unit->pembangunanUnitRapUpah->where('pembangunan_unit_qc_id', $qc->id);
                $real = $unit->pembangunanUnitUpah->where('pembangunan_unit_qc_id', $qc->id);

                return [
                    'nama_qc' => $qc->nama_qc,
                    'total_rap' => $rap->sum('nominal_standar'),
                    'total_real' => $real->sum('total_nominal'),
                    'details' => $rap
                        ->map(function ($r) use ($real) {
                            $totalRealPerItem = $real->where('nama_upah', $r->nama_upah)->sum('total_nominal');

                            return [
                                'nama_upah' => $r->nama_upah,
                                'nominal_rap' => $r->nominal_standar,
                                'nominal_real' => $totalRealPerItem,
                            ];
                        })
                        ->values(),
                ];
            })
            ->values();

        return view('produksi.pembangunan-unit.laporan.upah', compact('unit', 'laporan'));
    }

    public function laporanBahan(string $id, ?string $qcId = null)
    {
        $unit = \App\Models\PembangunanUnit::with(['unit', 'pembangunanUnitQc', 'pembangunanUnitRapBahan.barang.baseUnit', 'pembangunanUnitBahan'])->findOrFail($id);

        $targetQc = $qcId ? $unit->pembangunanUnitQc->where('master_qc_urutan_id', $qcId) : $unit->pembangunanUnitQc;

        $laporan = $targetQc
            ->map(function ($qc) use ($unit) {
                $rap = $unit->pembangunanUnitRapBahan->where('pembangunan_unit_qc_id', $qc->id);
                $real = $unit->pembangunanUnitBahan->where('pembangunan_unit_qc_id', $qc->id);

                $allBarangIds = $rap->pluck('barang_id')->merge($real->pluck('barang_id'))->unique();

                return [
                    'nama_qc' => $qc->nama_qc,
                    'total_harga_real' => $real->sum('harga_total_snapshot'),
                    'details' => $allBarangIds
                        ->map(function ($barangId) use ($rap, $real) {
                            $rapItems = $rap->where('barang_id', $barangId);
                            $realItems = $real->where('barang_id', $barangId);

                            $firstRap = $rapItems->first();
                            $firstReal = $realItems->first();

                            $namaBarang = $firstReal ? $firstReal->nama_barang : ($firstRap ? $firstRap->nama_barang : 'Tidak Diketahui');

                            $baseUnitName = $firstRap && $firstRap->barang && $firstRap->barang->baseUnit 
                                ? $firstRap->barang->baseUnit->nama 
                                : ($firstRap ? $firstRap->satuan : ($firstReal ? $firstReal->satuan : '-'));

                            return [
                                'barang_id' => $barangId,
                                'nama_barang' => $namaBarang,
                                'nama_barang_rap' => $firstRap ? $firstRap->nama_barang : '-',
                                'nama_barang_real' => $firstReal ? $firstReal->nama_barang : '-',
                                'qty_rap' => $rapItems->map(fn($r) => (float)$r->jumlah_standar * (float)$r->faktor_konversi)->sum(),
                                'satuan_rap' => $baseUnitName,
                                'qty_real' => $realItems->sum('jumlah_pakai'),
                                'satuan_real' => $firstReal ? $firstReal->satuan : $baseUnitName,
                                'harga_real' => $realItems->sum('harga_total_snapshot'),
                            ];
                        })
                        ->values(),
                ];
            })
            ->values();

        return view('produksi.pembangunan-unit.laporan.bahan', compact('unit', 'laporan'));
    }

    public function exportLaporanTermin(string $id)
    {
        // 1. Load Data Unit beserta nested relation dikelompokkan per QC
        $unit = \App\Models\PembangunanUnit::with([
            'unit.tahap.perumahaan',
            'pembangunanUnitQc' => function ($query) {
                $query->orderBy('qc_urutan_ke', 'asc');
            },
            'pembangunanUnitQc.pembangunanUnitRapUpah',
            'pembangunanUnitQc.pembangunanUnitUpah',
            'pembangunanUnitQc.pembangunanUnitRapBahan.barang.baseUnit',
            'pembangunanUnitQc.pembangunanUnitBahan.barang',
            'pembangunanUnitQc.vendorOrders' => function ($query) {
                $query->where('status', 'selesai')->with('details')->orderBy('tanggal', 'asc');
            },
            'terminUpahHarian.alokasi.detail.pengajuan',
            'terminUpahHarian.tukang',
        ])->findOrFail($id);

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Laporan Termin');

        // Font dasar Arial
        $sheet->getParent()->getDefaultStyle()->getFont()->setName('Arial')->setSize(10);

        // Styling definitions
        $styleHeaderMain = [
            'font' => ['bold' => true, 'size' => 14, 'color' => ['argb' => 'FF1E293B']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT],
        ];

        // Solid black borders
        $borderBlackColor = 'FF000000'; // Black (#000000)

        $styleQcHeader = [
            'font' => ['bold' => true, 'size' => 11, 'color' => ['argb' => 'FFFFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FF1E3A8A']], // Dark Blue
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => $borderBlackColor]]],
        ];

        $styleCategoryHeader = [
            'font' => ['bold' => true, 'size' => 10, 'color' => ['argb' => 'FF000000']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FFFFFF00']], // Pure Yellow #FFFF00
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => $borderBlackColor]]],
        ];

        $styleTableHeader = [
            'font' => ['bold' => true, 'size' => 9, 'color' => ['argb' => 'FF334155']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FFF1F5F9']], // Very Light Gray
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => $borderBlackColor]]],
        ];

        $styleBorderThin = [
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => $borderBlackColor]]],
        ];

        $styleSubtotal = [
            'font' => ['bold' => true, 'size' => 10, 'color' => ['argb' => 'FF0F172A']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FFFEF3C7']], // Light Amber
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => $borderBlackColor]]],
        ];

        $currencyFormat = '"Rp "' . '#,##0';

        // --- BAGIAN HEADER PERUMAHAN & UNIT ---
        $namaPerumahan = $unit->unit->tahap->perumahaan->nama_perumahaan ?? '-';
        $namaUnit = $unit->unit->nama_unit ?? '-';

        $sheet->setCellValue('A1', 'LAPORAN TERMIN PEMBANGUNAN UNIT');
        $sheet->getStyle('A1')->applyFromArray($styleHeaderMain);

        $sheet->setCellValue('A2', "Perumahan: {$namaPerumahan} | Unit: {$namaUnit}");
        $sheet->getStyle('A2')->getFont()->setBold(true)->setSize(11)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('FF475569'));

        $sheet->setCellValue('A3', 'Tanggal Export: ' . date('d F Y H:i') . ' WIB');
        $sheet->getStyle('A3')->getFont()->setItalic(true)->setSize(9)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('FF64748B'));

        $row = 5;
        $grandTotalUpah = 0;
        $grandTotalBahan = 0;
        $grandTotalVendor = 0;

        // Pisahkan QC Reguler dan QC Servis
        $regularQcs = $unit->pembangunanUnitQc->where('is_servis', false)->values();
        $servisQcs = $unit->pembangunanUnitQc->where('is_servis', true)->values();

        // Subtle background fill for table body rows
        $bodyFill = [
            'fillType' => Fill::FILL_SOLID,
            'startColor' => ['argb' => 'FFFAFAFA'] // Clean ultra-light background
        ];

        // Soft Light Red Fill untuk SEL JUMLAH REAL jika melebihi RAB
        $redFill = [
            'fillType' => Fill::FILL_SOLID,
            'startColor' => ['argb' => 'FFFEE2E2'] // Soft Light Red (#FEE2E2)
        ];

        // =========================================================================
        // 1. LOOPING QC REGULER
        // =========================================================================
        foreach ($regularQcs as $indexQc => $qc) {
            $qcTitle = ' QC ' . ($indexQc + 1) . ': ' . strtoupper($qc->nama_qc);

            // --- BARIS QC HEADER ---
            $sheet->mergeCells("A{$row}:E{$row}");
            $sheet->setCellValue("A{$row}", $qcTitle);
            $sheet->getStyle("A{$row}:E{$row}")->applyFromArray($styleQcHeader);
            $sheet->getRowDimension($row)->setRowHeight(24);
            $row++;

            $totalQcBahan = 0;
            $totalQcUpah = 0;
            $totalQcVendor = 0;

            // ==========================================
            // 1. BAHAN RAP
            // ==========================================
            $sheet->mergeCells("A{$row}:E{$row}");
            $sheet->setCellValue("A{$row}", '   1. BAHAN RAP');
            $sheet->getStyle("A{$row}:E{$row}")->applyFromArray($styleCategoryHeader);
            $row++;

            $sheet->setCellValue("A{$row}", 'NO');
            $sheet->setCellValue("B{$row}", 'NAMA BAHAN');
            $sheet->setCellValue("C{$row}", 'JUMLAH RAB');
            $sheet->setCellValue("D{$row}", 'JUMLAH REAL');
            $sheet->setCellValue("E{$row}", 'HARGA REAL');
            $sheet->getStyle("A{$row}:E{$row}")->applyFromArray($styleTableHeader);
            $row++;

            $rapBahanGroup = $qc->pembangunanUnitRapBahan->groupBy('barang_id');
            $realBahanGroup = $qc->pembangunanUnitBahan->groupBy('barang_id');
            $rapBarangIds = $rapBahanGroup->keys();

            $noBahan = 1;
            foreach ($rapBarangIds as $barangId) {
                $rGroup = $rapBahanGroup->get($barangId);
                $rlGroup = $realBahanGroup->get($barangId);

                $firstRap = $rGroup ? $rGroup->first() : null;
                $firstReal = $rlGroup ? $rlGroup->first() : null;

                $namaBarang = $firstRap ? $firstRap->nama_barang : ($firstReal ? $firstReal->nama_barang : '-');
                $baseUnitName = $firstRap && $firstRap->barang && $firstRap->barang->baseUnit 
                    ? $firstRap->barang->baseUnit->nama 
                    : ($firstRap ? $firstRap->satuan : ($firstReal ? $firstReal->satuan : '-'));

                $qtyRap = $rGroup ? $rGroup->map(fn($r) => (float)$r->jumlah_standar * (float)$r->faktor_konversi)->sum() : 0;
                $qtyReal = $rlGroup ? $rlGroup->sum('jumlah_pakai') : 0;
                $hargaReal = $rlGroup ? $rlGroup->sum('harga_total_snapshot') : 0;

                $totalQcBahan += $hargaReal;

                $sheet->setCellValue("A{$row}", $noBahan++);
                $sheet->setCellValue("B{$row}", $namaBarang);
                $sheet->setCellValue("C{$row}", $qtyRap > 0 ? (float)$qtyRap . ' ' . $baseUnitName : '-');
                $sheet->setCellValue("D{$row}", $qtyReal > 0 ? (float)$qtyReal . ' ' . ($firstReal ? $firstReal->satuan : $baseUnitName) : '-');
                $sheet->setCellValue("E{$row}", $hargaReal);

                $sheet->getStyle("A{$row}:E{$row}")->applyFromArray($styleBorderThin);
                $sheet->getStyle("A{$row}:E{$row}")->getFill()->applyFromArray($bodyFill);
                
                // Highlight HANYA KOLOM JUMLAH REAL (D) jika real > RAB
                if ($qtyReal > $qtyRap && $qtyRap > 0) {
                    $sheet->getStyle("D{$row}")->getFill()->applyFromArray($redFill);
                }

                $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("C{$row}:D{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("E{$row}")->getNumberFormat()->setFormatCode($currencyFormat);
                $sheet->getStyle("E{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
                $row++;
            }
            if ($rapBarangIds->isEmpty()) {
                $sheet->mergeCells("A{$row}:E{$row}");
                $sheet->setCellValue("A{$row}", 'Tidak ada data bahan RAP.');
                $sheet->getStyle("A{$row}:E{$row}")->applyFromArray($styleBorderThin)->getFont()->setItalic(true);
                $sheet->getStyle("A{$row}:E{$row}")->getFill()->applyFromArray($bodyFill);
                $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $row++;
            }

            // ==========================================
            // 2. BAHAN DILUAR RAP
            // ==========================================
            $sheet->mergeCells("A{$row}:E{$row}");
            $sheet->setCellValue("A{$row}", '   2. BAHAN DILUAR RAP');
            $sheet->getStyle("A{$row}:E{$row}")->applyFromArray($styleCategoryHeader);
            $row++;

            $sheet->setCellValue("A{$row}", 'NO');
            $sheet->setCellValue("B{$row}", 'NAMA BAHAN');
            $sheet->setCellValue("C{$row}", 'JUMLAH RAB');
            $sheet->setCellValue("D{$row}", 'JUMLAH REAL');
            $sheet->setCellValue("E{$row}", 'HARGA REAL');
            $sheet->getStyle("A{$row}:E{$row}")->applyFromArray($styleTableHeader);
            $row++;

            $diluarRabBarangIds = $realBahanGroup->keys()->diff($rapBarangIds);
            $noExtraBahan = 1;

            foreach ($diluarRabBarangIds as $barangId) {
                $rlGroup = $realBahanGroup->get($barangId);
                $firstReal = $rlGroup ? $rlGroup->first() : null;

                $namaBarang = $firstReal ? $firstReal->nama_barang : '-';
                $qtyReal = $rlGroup ? $rlGroup->sum('jumlah_pakai') : 0;
                $hargaReal = $rlGroup ? $rlGroup->sum('harga_total_snapshot') : 0;

                $totalQcBahan += $hargaReal;

                $sheet->setCellValue("A{$row}", $noExtraBahan++);
                $sheet->setCellValue("B{$row}", $namaBarang);
                $sheet->setCellValue("C{$row}", '-');
                $sheet->setCellValue("D{$row}", $qtyReal > 0 ? (float)$qtyReal . ' ' . ($firstReal ? $firstReal->satuan : '') : '-');
                $sheet->setCellValue("E{$row}", $hargaReal);

                $sheet->getStyle("A{$row}:E{$row}")->applyFromArray($styleBorderThin);
                $sheet->getStyle("A{$row}:E{$row}")->getFill()->applyFromArray($bodyFill);
                $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("C{$row}:D{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("E{$row}")->getNumberFormat()->setFormatCode($currencyFormat);
                $sheet->getStyle("E{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
                $row++;
            }
            if ($diluarRabBarangIds->isEmpty()) {
                $sheet->mergeCells("A{$row}:E{$row}");
                $sheet->setCellValue("A{$row}", 'Tidak ada data bahan diluar RAP.');
                $sheet->getStyle("A{$row}:E{$row}")->applyFromArray($styleBorderThin)->getFont()->setItalic(true);
                $sheet->getStyle("A{$row}:E{$row}")->getFill()->applyFromArray($bodyFill);
                $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $row++;
            }

            // ==========================================
            // 3. UPAH BORONGAN
            // ==========================================
            $sheet->mergeCells("A{$row}:E{$row}");
            $sheet->setCellValue("A{$row}", '   3. UPAH BORONGAN');
            $sheet->getStyle("A{$row}:E{$row}")->applyFromArray($styleCategoryHeader);
            $row++;

            $sheet->setCellValue("A{$row}", 'NO');
            $sheet->setCellValue("B{$row}", 'NAMA UPAH BORONGAN');
            $sheet->setCellValue("C{$row}", 'NOMINAL RAB');
            $sheet->setCellValue("D{$row}", '');
            $sheet->setCellValue("E{$row}", 'NOMINAL REAL');
            $sheet->getStyle("A{$row}:E{$row}")->applyFromArray($styleTableHeader);
            $row++;

            $rapUpah = $qc->pembangunanUnitRapUpah;
            $realUpah = $qc->pembangunanUnitUpah;

            $noUpah = 1;
            $boronganNames = $rapUpah->pluck('nama_upah')->merge($realUpah->pluck('nama_upah'))->unique();

            foreach ($boronganNames as $uName) {
                $nomRab = $rapUpah->where('nama_upah', $uName)->sum('nominal_standar');
                $nomReal = $realUpah->where('nama_upah', $uName)->sum('total_nominal');
                $totalQcUpah += $nomReal;

                $sheet->setCellValue("A{$row}", $noUpah++);
                $sheet->setCellValue("B{$row}", $uName);
                $sheet->setCellValue("C{$row}", $nomRab > 0 ? $nomRab : 0);
                $sheet->setCellValue("D{$row}", '');
                $sheet->setCellValue("E{$row}", $nomReal);

                $sheet->getStyle("A{$row}:E{$row}")->applyFromArray($styleBorderThin);
                $sheet->getStyle("A{$row}:E{$row}")->getFill()->applyFromArray($bodyFill);
                
                // Highlight HANYA KOLOM NOMINAL REAL (E) jika nominal real > RAB
                if ($nomReal > $nomRab && $nomRab > 0) {
                    $sheet->getStyle("E{$row}")->getFill()->applyFromArray($redFill);
                }

                $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("D{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("C{$row}:E{$row}")->getNumberFormat()->setFormatCode($currencyFormat);
                $sheet->getStyle("C{$row}:E{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
                $row++;
            }

            if ($boronganNames->isEmpty()) {
                $sheet->mergeCells("A{$row}:E{$row}");
                $sheet->setCellValue("A{$row}", 'Tidak ada data upah borongan.');
                $sheet->getStyle("A{$row}:E{$row}")->applyFromArray($styleBorderThin)->getFont()->setItalic(true);
                $sheet->getStyle("A{$row}:E{$row}")->getFill()->applyFromArray($bodyFill);
                $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $row++;
            }

            // ==========================================
            // 4. PEKERJAAN VENDOR
            // ==========================================
            $sheet->mergeCells("A{$row}:E{$row}");
            $sheet->setCellValue("A{$row}", '   4. PEKERJAAN VENDOR');
            $sheet->getStyle("A{$row}:E{$row}")->applyFromArray($styleCategoryHeader);
            $row++;

            $sheet->setCellValue("A{$row}", 'NO');
            $sheet->setCellValue("B{$row}", 'PEKERJAAN VENDOR');
            $sheet->setCellValue("C{$row}", 'NAMA VENDOR');
            $sheet->setCellValue("D{$row}", 'TANGGAL');
            $sheet->setCellValue("E{$row}", 'NOMINAL REAL');
            $sheet->getStyle("A{$row}:E{$row}")->applyFromArray($styleTableHeader);
            $row++;

            $approvedVendorOrders = $qc->vendorOrders->where('status', 'selesai');
            $noVendor = 1;
            foreach ($approvedVendorOrders as $vOrder) {
                $tglVendor = $vOrder->tanggal ? $vOrder->tanggal->format('d M Y') : '-';
                foreach ($vOrder->details as $vDetail) {
                    $nomVendor = (float) $vDetail->nominal;
                    $totalQcVendor += $nomVendor;

                    $sheet->setCellValue("A{$row}", $noVendor++);
                    $sheet->setCellValue("B{$row}", $vDetail->pekerjaan);
                    $sheet->setCellValue("C{$row}", $vDetail->nama_vendor ?: '-');
                    $sheet->setCellValue("D{$row}", $tglVendor);
                    $sheet->setCellValue("E{$row}", $nomVendor);

                    $sheet->getStyle("A{$row}:E{$row}")->applyFromArray($styleBorderThin);
                    $sheet->getStyle("A{$row}:E{$row}")->getFill()->applyFromArray($bodyFill);
                    $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    $sheet->getStyle("D{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    $sheet->getStyle("E{$row}")->getNumberFormat()->setFormatCode($currencyFormat);
                    $sheet->getStyle("E{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
                    $row++;
                }
            }

            if ($noVendor === 1) {
                $sheet->mergeCells("A{$row}:E{$row}");
                $sheet->setCellValue("A{$row}", 'Tidak ada data pekerjaan vendor.');
                $sheet->getStyle("A{$row}:E{$row}")->applyFromArray($styleBorderThin)->getFont()->setItalic(true);
                $sheet->getStyle("A{$row}:E{$row}")->getFill()->applyFromArray($bodyFill);
                $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $row++;
            }

            // ==========================================
            // SUBTOTAL PER QC
            // ==========================================
            $totalQcOverall = $totalQcBahan + $totalQcUpah + $totalQcVendor;
            $grandTotalBahan += $totalQcBahan;
            $grandTotalUpah += $totalQcUpah;
            $grandTotalVendor += $totalQcVendor;

            $sheet->mergeCells("A{$row}:D{$row}");
            $sheet->setCellValue("A{$row}", 'SUBTOTAL REALISASI QC ' . ($indexQc + 1));
            $sheet->setCellValue("E{$row}", $totalQcOverall);
            $sheet->getStyle("A{$row}:E{$row}")->applyFromArray($styleSubtotal);
            $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            $sheet->getStyle("E{$row}")->getNumberFormat()->setFormatCode($currencyFormat);
            $sheet->getStyle("E{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

            $row += 3;
        }

        // =========================================================================
        // 2. TABEL AKUMULASI UPAH HARIAN TUKANG (PERSIS UPAHHARIAN.PNG)
        // =========================================================================
        $sheet->mergeCells("A{$row}:E{$row}");
        $sheet->setCellValue("A{$row}", 'AKUMULASI UPAH HARIAN TUKANG');
        $sheet->getStyle("A{$row}:E{$row}")->applyFromArray($styleQcHeader);
        $sheet->getRowDimension($row)->setRowHeight(24);
        $row++;

        $sheet->setCellValue("A{$row}", 'NO');
        $sheet->setCellValue("B{$row}", 'Nomor Upah Harian');
        $sheet->setCellValue("C{$row}", 'Periode');
        $sheet->setCellValue("D{$row}", 'Nominal Upah');
        $sheet->setCellValue("E{$row}", 'HARGA REAL');
        $sheet->getStyle("A{$row}:E{$row}")->applyFromArray($styleTableHeader);
        $row++;

        $upahHarianList = $unit->terminUpahHarian;
        $totalUpahHarian = 0;
        $noUpahHarian = 1;

        // Kelompokkan berdasarkan pengajuan induk upah harian
        $groupedUpahHarian = $upahHarianList->groupBy(function ($item) {
            return $item->alokasi->detail->pengajuan->id ?? ('item_' . $item->id);
        });

        foreach ($groupedUpahHarian as $group) {
            $first = $group->first();
            $pengajuan = $first->alokasi->detail->pengajuan ?? null;

            $noPengajuan = $pengajuan->nomor_upah_harian ?? '-';
            $tglMulai = $pengajuan->tanggal_mulai ? $pengajuan->tanggal_mulai->format('d M Y') : ($first->tanggal ? \Carbon\Carbon::parse($first->tanggal)->format('d M Y') : '-');
            $tglSelesai = $pengajuan->tanggal_selesai ? $pengajuan->tanggal_selesai->format('d M Y') : ($first->tanggal ? \Carbon\Carbon::parse($first->tanggal)->format('d M Y') : '-');
            $periodeText = ($tglMulai === $tglSelesai) ? $tglMulai : "{$tglMulai} s/d {$tglSelesai}";

            $sumNominal = $group->sum('nominal');
            $totalUpahHarian += $sumNominal;

            $sheet->setCellValue("A{$row}", $noUpahHarian++);
            $sheet->setCellValue("B{$row}", $noPengajuan);
            $sheet->setCellValue("C{$row}", $periodeText);
            $sheet->setCellValue("D{$row}", $sumNominal);
            $sheet->setCellValue("E{$row}", $sumNominal);

            $sheet->getStyle("A{$row}:E{$row}")->applyFromArray($styleBorderThin);
            $sheet->getStyle("A{$row}:E{$row}")->getFill()->applyFromArray($bodyFill);
            $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("B{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
            $sheet->getStyle("C{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("D{$row}:E{$row}")->getNumberFormat()->setFormatCode($currencyFormat);
            $sheet->getStyle("D{$row}:E{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            $row++;
        }

        if ($groupedUpahHarian->isEmpty()) {
            $sheet->mergeCells("A{$row}:E{$row}");
            $sheet->setCellValue("A{$row}", 'Tidak ada data upah harian.');
            $sheet->getStyle("A{$row}:E{$row}")->applyFromArray($styleBorderThin)->getFont()->setItalic(true);
            $sheet->getStyle("A{$row}:E{$row}")->getFill()->applyFromArray($bodyFill);
            $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $row++;
        }

        $grandTotalUpah += $totalUpahHarian;

        $sheet->mergeCells("A{$row}:D{$row}");
        $sheet->setCellValue("A{$row}", 'SUBTOTAL REALISASI UPAH HARIAN TUKANG');
        $sheet->setCellValue("E{$row}", $totalUpahHarian);
        $sheet->getStyle("A{$row}:E{$row}")->applyFromArray($styleSubtotal);
        $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet->getStyle("E{$row}")->getNumberFormat()->setFormatCode($currencyFormat);
        $sheet->getStyle("E{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $row += 3;

        // =========================================================================
        // 3. BLOK TOTAL BIAYA KESELURUHAN (BAHAN + UPAH) PERTAMA
        // =========================================================================
        $sheet->mergeCells("A{$row}:D{$row}");
        $sheet->setCellValue("A{$row}", 'GRAND TOTAL REALISASI BAHAN');
        $sheet->setCellValue("E{$row}", $grandTotalBahan);
        $sheet->getStyle("A{$row}:E{$row}")->applyFromArray($styleSubtotal);
        $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet->getStyle("E{$row}")->getNumberFormat()->setFormatCode($currencyFormat);
        $row++;

        $sheet->mergeCells("A{$row}:D{$row}");
        $sheet->setCellValue("A{$row}", 'GRAND TOTAL REALISASI UPAH');
        $sheet->setCellValue("E{$row}", $grandTotalUpah);
        $sheet->getStyle("A{$row}:E{$row}")->applyFromArray($styleSubtotal);
        $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet->getStyle("E{$row}")->getNumberFormat()->setFormatCode($currencyFormat);
        $row++;

        $sheet->mergeCells("A{$row}:D{$row}");
        $sheet->setCellValue("A{$row}", 'GRAND TOTAL REALISASI VENDOR');
        $sheet->setCellValue("E{$row}", $grandTotalVendor);
        $sheet->getStyle("A{$row}:E{$row}")->applyFromArray($styleSubtotal);
        $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet->getStyle("E{$row}")->getNumberFormat()->setFormatCode($currencyFormat);
        $row++;

        $grandTotalFinalStyle = [
            'font' => ['bold' => true, 'size' => 11, 'color' => ['argb' => 'FFFFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FF15803D']], // Dark Emerald Green
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => 'FF15803D']]],
        ];

        $sheet->mergeCells("A{$row}:D{$row}");
        $sheet->setCellValue("A{$row}", 'TOTAL BIAYA KESELURUHAN (BAHAN + UPAH + VENDOR)');
        $sheet->setCellValue("E{$row}", $grandTotalBahan + $grandTotalUpah + $grandTotalVendor);
        $sheet->getStyle("A{$row}:E{$row}")->applyFromArray($grandTotalFinalStyle);
        $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet->getStyle("E{$row}")->getNumberFormat()->setFormatCode($currencyFormat);
        $sheet->getStyle("E{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet->getRowDimension($row)->setRowHeight(24);
        $row += 4;

        // =========================================================================
        // 4. TABEL SERVIS (SERVIS UNIT)
        // =========================================================================
        $totalServisBahan = 0;
        foreach ($servisQcs as $qc) {
            $sheet->mergeCells("A{$row}:E{$row}");
            $sheet->setCellValue("A{$row}", 'SERVIS');
            $sheet->getStyle("A{$row}:E{$row}")->applyFromArray($styleQcHeader);
            $sheet->getRowDimension($row)->setRowHeight(24);
            $row++;

            $sheet->mergeCells("A{$row}:E{$row}");
            $sheet->setCellValue("A{$row}", '   RINCIAN ORDER BAHAN SERVIS');
            $sheet->getStyle("A{$row}:E{$row}")->applyFromArray($styleCategoryHeader);
            $row++;

            $sheet->setCellValue("A{$row}", 'NO');
            $sheet->setCellValue("B{$row}", 'NAMA BAHAN');
            $sheet->setCellValue("C{$row}", 'JUMLAH RAB');
            $sheet->setCellValue("D{$row}", 'JUMLAH REAL');
            $sheet->setCellValue("E{$row}", 'HARGA REAL');
            $sheet->getStyle("A{$row}:E{$row}")->applyFromArray($styleTableHeader);
            $row++;

            $realBahanGroup = $qc->pembangunanUnitBahan->groupBy('barang_id');
            $noServisBahan = 1;

            foreach ($realBahanGroup as $barangId => $rlGroup) {
                $firstReal = $rlGroup->first();
                $namaBarang = $firstReal ? $firstReal->nama_barang : '-';
                $qtyReal = $rlGroup->sum('jumlah_pakai');
                $hargaReal = $rlGroup->sum('harga_total_snapshot');
                $totalServisBahan += $hargaReal;

                $sheet->setCellValue("A{$row}", $noServisBahan++);
                $sheet->setCellValue("B{$row}", $namaBarang);
                $sheet->setCellValue("C{$row}", '-');
                $sheet->setCellValue("D{$row}", $qtyReal > 0 ? (float)$qtyReal . ' ' . ($firstReal ? $firstReal->satuan : '') : '-');
                $sheet->setCellValue("E{$row}", $hargaReal);

                $sheet->getStyle("A{$row}:E{$row}")->applyFromArray($styleBorderThin);
                $sheet->getStyle("A{$row}:E{$row}")->getFill()->applyFromArray($bodyFill);
                $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("C{$row}:D{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("E{$row}")->getNumberFormat()->setFormatCode($currencyFormat);
                $sheet->getStyle("E{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
                $row++;
            }

            if ($realBahanGroup->isEmpty()) {
                $sheet->mergeCells("A{$row}:E{$row}");
                $sheet->setCellValue("A{$row}", 'Belum ada order bahan servis.');
                $sheet->getStyle("A{$row}:E{$row}")->applyFromArray($styleBorderThin)->getFont()->setItalic(true);
                $sheet->getStyle("A{$row}:E{$row}")->getFill()->applyFromArray($bodyFill);
                $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $row++;
            }

            $sheet->mergeCells("A{$row}:D{$row}");
            $sheet->setCellValue("A{$row}", 'SUBTOTAL REALISASI SERVIS');
            $sheet->setCellValue("E{$row}", $totalServisBahan);
            $sheet->getStyle("A{$row}:E{$row}")->applyFromArray($styleSubtotal);
            $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            $sheet->getStyle("E{$row}")->getNumberFormat()->setFormatCode($currencyFormat);
            $sheet->getStyle("E{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            $row += 3;
        }

        // =========================================================================
        // 5. BLOK TOTAL BIAYA KESELURUHAN + SERVIS UNIT (PALING BAWAH)
        // =========================================================================
        $grandTotalBahanWithServis = $grandTotalBahan + $totalServisBahan;

        $sheet->mergeCells("A{$row}:D{$row}");
        $sheet->setCellValue("A{$row}", 'GRAND TOTAL REALISASI BAHAN');
        $sheet->setCellValue("E{$row}", $grandTotalBahanWithServis);
        $sheet->getStyle("A{$row}:E{$row}")->applyFromArray($styleSubtotal);
        $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet->getStyle("E{$row}")->getNumberFormat()->setFormatCode($currencyFormat);
        $row++;

        $sheet->mergeCells("A{$row}:D{$row}");
        $sheet->setCellValue("A{$row}", 'GRAND TOTAL REALISASI UPAH');
        $sheet->setCellValue("E{$row}", $grandTotalUpah);
        $sheet->getStyle("A{$row}:E{$row}")->applyFromArray($styleSubtotal);
        $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet->getStyle("E{$row}")->getNumberFormat()->setFormatCode($currencyFormat);
        $row++;

        $sheet->mergeCells("A{$row}:D{$row}");
        $sheet->setCellValue("A{$row}", 'GRAND TOTAL REALISASI VENDOR');
        $sheet->setCellValue("E{$row}", $grandTotalVendor);
        $sheet->getStyle("A{$row}:E{$row}")->applyFromArray($styleSubtotal);
        $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet->getStyle("E{$row}")->getNumberFormat()->setFormatCode($currencyFormat);
        $row++;

        $sheet->mergeCells("A{$row}:D{$row}");
        $sheet->setCellValue("A{$row}", 'TOTAL BIAYA KESELURUHAN (BAHAN + UPAH + VENDOR) + Servis Unit');
        $sheet->setCellValue("E{$row}", $grandTotalBahanWithServis + $grandTotalUpah + $grandTotalVendor);
        $sheet->getStyle("A{$row}:E{$row}")->applyFromArray($grandTotalFinalStyle);
        $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet->getStyle("E{$row}")->getNumberFormat()->setFormatCode($currencyFormat);
        $sheet->getStyle("E{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet->getRowDimension($row)->setRowHeight(24);

        // Pengaturan lebar kolom presisi (Fit & Rapi)
        $sheet->getColumnDimension('A')->setAutoSize(false)->setWidth(6);  // Kolom NO ringkas & fit
        $sheet->getColumnDimension('B')->setAutoSize(false)->setWidth(38); // Nama Bahan / Nomor Upah Harian
        $sheet->getColumnDimension('C')->setAutoSize(false)->setWidth(30); // Periode (Fit untuk "04 Aug 2026 s/d 10 Aug 2026")
        $sheet->getColumnDimension('D')->setAutoSize(false)->setWidth(25); // Nominal Upah / Jumlah Real
        $sheet->getColumnDimension('E')->setAutoSize(false)->setWidth(28); // Harga Real / Nominal Final

        $namaUnitClean = preg_replace('/[^A-Za-z0-9\-]/', '_', $unit->unit->nama_unit ?? 'Unit');
        $filename = "Laporan_Termin_Per_QC_{$namaUnitClean}.xlsx";

        $writer = new Xlsx($spreadsheet);

        return response()->streamDownload(
            function () use ($writer) {
                $writer->save('php://output');
            },
            $filename,
            [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Content-Disposition' => 'attachment; filename="' . $filename . '"',
                'Cache-Control' => 'max-age=0',
            ],
        );
    }

    /**
     * Export Laporan Termin Per Barang untuk Pembangunan Unit (Material Stock, Direct, Vendor, Borongan, Harian, dan Servis).
     */
    public function exportLaporanTerminPerBarang(string $id)
    {
        $unit = PembangunanUnit::with([
            'unit.tahap.perumahaan',
            'pembangunanUnitQc' => function ($query) {
                $query->orderBy('qc_urutan_ke', 'asc');
            },
            'pembangunanUnitQc.pembangunanUnitUpah',
            'pembangunanUnitQc.pembangunanUnitBahan.barang.baseUnit',
            'pembangunanUnitQc.vendorOrders' => function ($query) {
                $query->where('status', 'selesai')->with('details')->orderBy('tanggal', 'asc');
            },
            'terminUpahHarian.alokasi.detail.pengajuan',
            'terminUpahHarian.tukang',
        ])->findOrFail($id);

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Laporan Termin Per Barang');
        $sheet->getParent()->getDefaultStyle()->getFont()->setName('Arial')->setSize(10);

        $styles = $this->getTerminExcelStyles();

        $namaPerumahan = $unit->unit->tahap->perumahaan->nama_perumahaan ?? '-';
        $namaUnit = $unit->unit->nama_unit ?? '-';

        $sheet->setCellValue('A1', 'LAPORAN TERMIN PER BARANG PEMBANGUNAN UNIT');
        $sheet->getStyle('A1')->applyFromArray($styles['headerMain']);

        $sheet->setCellValue('A2', "Perumahan: {$namaPerumahan} | Unit: {$namaUnit}");
        $sheet->getStyle('A2')->getFont()->setBold(true)->setSize(11)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('FF475569'));

        $sheet->setCellValue('A3', 'Tanggal Export: ' . date('d F Y H:i') . ' WIB');
        $sheet->getStyle('A3')->getFont()->setItalic(true)->setSize(9)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('FF64748B'));

        $regularQcs = $unit->pembangunanUnitQc->where('is_servis', false)->values();
        $servisQcs = $unit->pembangunanUnitQc->where('is_servis', true)->values();

        $row = 5;

        // =========================================================================
        // 1. RINCIAN BIAYA PEMBANGUNAN UNIT (PER BARANG)
        // =========================================================================
        $sheet->mergeCells("A{$row}:E{$row}");
        $sheet->setCellValue("A{$row}", ' RINCIAN BIAYA PEMBANGUNAN UNIT (PER BARANG)');
        $sheet->getStyle("A{$row}:E{$row}")->applyFromArray($styles['sectionBanner']);
        $sheet->getRowDimension($row)->setRowHeight(24);
        $row++;

        // 1. Material Stock
        $materialStockItems = $this->groupUnitBahanByStockType($regularQcs, true);
        $totalMaterialStock = $this->writePerBarangMaterialSection(
            $sheet,
            $row,
            '   1. MATERIAL STOCK',
            $materialStockItems,
            'SUBTOTAL MATERIAL STOCK',
            'Tidak ada data material stock.',
            $styles
        );

        // 2. Material Direct
        $materialDirectItems = $this->groupUnitBahanByStockType($regularQcs, false);
        $totalMaterialDirect = $this->writePerBarangMaterialSection(
            $sheet,
            $row,
            '   2. MATERIAL DIRECT',
            $materialDirectItems,
            'SUBTOTAL MATERIAL DIRECT',
            'Tidak ada data material direct.',
            $styles
        );

        // 3. Pekerjaan Vendor
        $totalVendor = $this->writePerBarangVendorSection($sheet, $row, $regularQcs, $styles);

        // 4. Gaji Tukang Borongan
        $totalUpahBorongan = $this->writePerBarangBoronganSection($sheet, $row, $regularQcs, $styles);

        // 5. Gaji Tukang Harian
        $totalUpahHarian = $this->writePerBarangUpahHarianSection(
            $sheet,
            $row,
            '   5. GAJI TUKANG HARIAN',
            $unit->terminUpahHarian,
            'SUBTOTAL GAJI TUKANG HARIAN',
            'Tidak ada data gaji tukang harian.',
            $styles
        );

        $row += 2;

        // =========================================================================
        // 2. TOTAL BIAYA PEMBANGUNAN UNIT (SEBELUM SERVIS)
        // =========================================================================
        $totalPembangunan = $totalMaterialStock + $totalMaterialDirect + $totalVendor + $totalUpahBorongan + $totalUpahHarian;

        $this->writeSummaryRow($sheet, $row, 'GRAND TOTAL MATERIAL STOCK', $totalMaterialStock, $styles['subtotal'], $styles['currencyFormat']);
        $this->writeSummaryRow($sheet, $row, 'GRAND TOTAL MATERIAL DIRECT', $totalMaterialDirect, $styles['subtotal'], $styles['currencyFormat']);
        $this->writeSummaryRow($sheet, $row, 'GRAND TOTAL PEKERJAAN VENDOR', $totalVendor, $styles['subtotal'], $styles['currencyFormat']);
        $this->writeSummaryRow($sheet, $row, 'GRAND TOTAL GAJI TUKANG BORONGAN', $totalUpahBorongan, $styles['subtotal'], $styles['currencyFormat']);
        $this->writeSummaryRow($sheet, $row, 'GRAND TOTAL GAJI TUKANG HARIAN', $totalUpahHarian, $styles['subtotal'], $styles['currencyFormat']);
        $this->writeSummaryRow($sheet, $row, 'TOTAL BIAYA KESELURUHAN (MATERIAL + VENDOR + GAJI)', $totalPembangunan, $styles['grandTotalFinal'], $styles['currencyFormat'], 24);

        $row += 3;

        // =========================================================================
        // 3. BAGIAN SERVIS UNIT (JIKA ADA)
        // =========================================================================
        $totalServisStock = 0.0;
        $totalServisDirect = 0.0;
        $totalServisGajiHarian = 0.0;

        if ($servisQcs->isNotEmpty()) {
            $sheet->mergeCells("A{$row}:E{$row}");
            $sheet->setCellValue("A{$row}", ' SERVIS');
            $sheet->getStyle("A{$row}:E{$row}")->applyFromArray($styles['sectionBanner']);
            $sheet->getRowDimension($row)->setRowHeight(24);
            $row++;

            $servisStockItems = $this->groupUnitBahanByStockType($servisQcs, true);
            $totalServisStock = $this->writePerBarangMaterialSection(
                $sheet,
                $row,
                '   1. MATERIAL BARANG STOCK (SERVIS)',
                $servisStockItems,
                'SUBTOTAL MATERIAL BARANG STOCK SERVIS',
                'Belum ada order material barang stock servis.',
                $styles
            );

            $servisDirectItems = $this->groupUnitBahanByStockType($servisQcs, false);
            $totalServisDirect = $this->writePerBarangMaterialSection(
                $sheet,
                $row,
                '   2. MATERIAL BARANG DIRECT (SERVIS)',
                $servisDirectItems,
                'SUBTOTAL MATERIAL BARANG DIRECT SERVIS',
                'Belum ada order material barang direct servis.',
                $styles
            );

            // Saat ini pengajuan upah harian tidak memiliki pemisahan/flag servis di database
            $totalServisGajiHarian = $this->writePerBarangUpahHarianSection(
                $sheet,
                $row,
                '   3. GAJI HARIAN (SERVIS)',
                collect(),
                'SUBTOTAL GAJI HARIAN SERVIS',
                'Tidak ada data gaji harian servis.',
                $styles
            );

            $totalServisOverall = $totalServisStock + $totalServisDirect + $totalServisGajiHarian;
            $this->writeSummaryRow($sheet, $row, 'SUBTOTAL REALISASI SERVIS', $totalServisOverall, $styles['subtotal'], $styles['currencyFormat']);
            $row += 3;

            // =========================================================================
            // 4. GRAND TOTAL KESELURUHAN + SERVIS UNIT
            // =========================================================================
            $grandTotalAllMaterialStock = $totalMaterialStock + $totalServisStock;
            $grandTotalAllMaterialDirect = $totalMaterialDirect + $totalServisDirect;
            $grandTotalAllUpahHarian = $totalUpahHarian + $totalServisGajiHarian;
            $grandTotalOverall = $totalPembangunan + $totalServisOverall;

            $this->writeSummaryRow($sheet, $row, 'GRAND TOTAL MATERIAL STOCK (+ SERVIS)', $grandTotalAllMaterialStock, $styles['subtotal'], $styles['currencyFormat']);
            $this->writeSummaryRow($sheet, $row, 'GRAND TOTAL MATERIAL DIRECT (+ SERVIS)', $grandTotalAllMaterialDirect, $styles['subtotal'], $styles['currencyFormat']);
            $this->writeSummaryRow($sheet, $row, 'GRAND TOTAL PEKERJAAN VENDOR', $totalVendor, $styles['subtotal'], $styles['currencyFormat']);
            $this->writeSummaryRow($sheet, $row, 'GRAND TOTAL GAJI TUKANG BORONGAN', $totalUpahBorongan, $styles['subtotal'], $styles['currencyFormat']);
            $this->writeSummaryRow($sheet, $row, 'GRAND TOTAL GAJI TUKANG HARIAN (+ SERVIS)', $grandTotalAllUpahHarian, $styles['subtotal'], $styles['currencyFormat']);
            $this->writeSummaryRow($sheet, $row, 'TOTAL BIAYA KESELURUHAN (MATERIAL + VENDOR + GAJI) + Servis Unit', $grandTotalOverall, $styles['grandTotalFinal'], $styles['currencyFormat'], 24);
        }

        $sheet->getColumnDimension('A')->setAutoSize(false)->setWidth(6);
        $sheet->getColumnDimension('B')->setAutoSize(false)->setWidth(38);
        $sheet->getColumnDimension('C')->setAutoSize(false)->setWidth(30);
        $sheet->getColumnDimension('D')->setAutoSize(false)->setWidth(25);
        $sheet->getColumnDimension('E')->setAutoSize(false)->setWidth(28);

        $namaUnitClean = preg_replace('/[^A-Za-z0-9\-]/', '_', $unit->unit->nama_unit ?? 'Unit');
        $filename = "Laporan_Termin_Per_Barang_{$namaUnitClean}.xlsx";

        $writer = new Xlsx($spreadsheet);

        return response()->streamDownload(
            function () use ($writer) {
                $writer->save('php://output');
            },
            $filename,
            [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Content-Disposition' => 'attachment; filename="' . $filename . '"',
                'Cache-Control' => 'max-age=0',
            ],
        );
    }

    private function getTerminExcelStyles(): array
    {
        $borderBlackColor = 'FF000000';

        return [
            'headerMain' => [
                'font' => ['bold' => true, 'size' => 14, 'color' => ['argb' => 'FF1E293B']],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT],
            ],
            'sectionBanner' => [
                'font' => ['bold' => true, 'size' => 11, 'color' => ['argb' => 'FFFFFFFF']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FF1E3A8A']],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT, 'vertical' => Alignment::VERTICAL_CENTER],
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => $borderBlackColor]]],
            ],
            'categoryHeader' => [
                'font' => ['bold' => true, 'size' => 10, 'color' => ['argb' => 'FF000000']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FFFFFF00']],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT, 'vertical' => Alignment::VERTICAL_CENTER],
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => $borderBlackColor]]],
            ],
            'tableHeader' => [
                'font' => ['bold' => true, 'size' => 9, 'color' => ['argb' => 'FF334155']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FFF1F5F9']],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => $borderBlackColor]]],
            ],
            'borderThin' => [
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => $borderBlackColor]]],
            ],
            'bodyFill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['argb' => 'FFFAFAFA'],
            ],
            'subtotal' => [
                'font' => ['bold' => true, 'size' => 10, 'color' => ['argb' => 'FF0F172A']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FFFEF3C7']],
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => $borderBlackColor]]],
            ],
            'grandTotalFinal' => [
                'font' => ['bold' => true, 'size' => 11, 'color' => ['argb' => 'FFFFFFFF']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FF15803D']],
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => 'FF15803D']]],
            ],
            'currencyFormat' => '"Rp "' . '#,##0',
        ];
    }

    private function groupUnitBahanByStockType($qcs, bool $isStock)
    {
        return $qcs->flatMap->pembangunanUnitBahan
            ->filter(fn($item) => (bool) ($item->barang?->is_stock ?? false) === $isStock)
            ->groupBy(fn($item) => $item->barang_id ? ('id_' . $item->barang_id) : ('name_' . $item->nama_barang . '_' . $item->satuan))
            ->map(function ($group) {
                $first = $group->first();
                $jumlah = round((float) $group->sum('jumlah_pakai'), 3);
                $totalHarga = round((float) $group->sum('harga_total_snapshot'), 2);
                $namaBarang = $first->nama_barang ?: ($first->barang?->nama_barang ?? '-');
                $satuan = $first->satuan ?: ($first->barang?->baseUnit?->nama ?? '');

                return [
                    'nama_barang' => $namaBarang,
                    'satuan' => $satuan,
                    'jumlah' => $jumlah,
                    'total_harga' => $totalHarga,
                ];
            })
            ->filter(fn($row) => $row['jumlah'] > 0 || $row['total_harga'] > 0)
            ->sortBy('nama_barang', SORT_NATURAL | SORT_FLAG_CASE)
            ->values();
    }

    private function writePerBarangMaterialSection($sheet, int &$row, string $sectionTitle, $items, string $subtotalLabel, string $emptyMessage, array $styles): float
    {
        $sheet->mergeCells("A{$row}:E{$row}");
        $sheet->setCellValue("A{$row}", $sectionTitle);
        $sheet->getStyle("A{$row}:E{$row}")->applyFromArray($styles['categoryHeader']);
        $row++;

        $sheet->setCellValue("A{$row}", 'NO');
        $sheet->mergeCells("B{$row}:C{$row}");
        $sheet->setCellValue("B{$row}", 'NAMA BARANG');
        $sheet->setCellValue("D{$row}", 'JUMLAH BARANG');
        $sheet->setCellValue("E{$row}", 'TOTAL HARGA');
        $sheet->getStyle("A{$row}:E{$row}")->applyFromArray($styles['tableHeader']);
        $row++;

        $subtotal = 0.0;
        $no = 1;

        foreach ($items as $item) {
            $subtotal += $item['total_harga'];
            $qtyDisplay = $item['jumlah'] > 0 ? trim((float) $item['jumlah'] . ' ' . $item['satuan']) : '-';

            $sheet->setCellValue("A{$row}", $no++);
            $sheet->mergeCells("B{$row}:C{$row}");
            $sheet->setCellValue("B{$row}", $item['nama_barang']);
            $sheet->setCellValue("D{$row}", $qtyDisplay);
            $sheet->setCellValue("E{$row}", $item['total_harga']);

            $sheet->getStyle("A{$row}:E{$row}")->applyFromArray($styles['borderThin']);
            $sheet->getStyle("A{$row}:E{$row}")->getFill()->applyFromArray($styles['bodyFill']);
            $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("B{$row}:C{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
            $sheet->getStyle("D{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("E{$row}")->getNumberFormat()->setFormatCode($styles['currencyFormat']);
            $sheet->getStyle("E{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            $row++;
        }

        if ($items->isEmpty()) {
            $sheet->mergeCells("A{$row}:E{$row}");
            $sheet->setCellValue("A{$row}", $emptyMessage);
            $sheet->getStyle("A{$row}:E{$row}")->applyFromArray($styles['borderThin'])->getFont()->setItalic(true);
            $sheet->getStyle("A{$row}:E{$row}")->getFill()->applyFromArray($styles['bodyFill']);
            $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $row++;
        }

        $this->writeSummaryRow($sheet, $row, $subtotalLabel, $subtotal, $styles['subtotal'], $styles['currencyFormat']);
        $row++;

        return $subtotal;
    }

    private function writePerBarangVendorSection($sheet, int &$row, $regularQcs, array $styles): float
    {
        $sheet->mergeCells("A{$row}:E{$row}");
        $sheet->setCellValue("A{$row}", '   3. PEKERJAAN VENDOR');
        $sheet->getStyle("A{$row}:E{$row}")->applyFromArray($styles['categoryHeader']);
        $row++;

        $sheet->setCellValue("A{$row}", 'NO');
        $sheet->setCellValue("B{$row}", 'PEKERJAAN VENDOR');
        $sheet->setCellValue("C{$row}", 'NAMA VENDOR');
        $sheet->setCellValue("D{$row}", 'TANGGAL');
        $sheet->setCellValue("E{$row}", 'NOMINAL REAL');
        $sheet->getStyle("A{$row}:E{$row}")->applyFromArray($styles['tableHeader']);
        $row++;

        $vendorOrders = $regularQcs->flatMap(fn($qc) => $qc->vendorOrders->where('status', 'selesai'))
            ->sortBy('tanggal')
            ->values();

        $totalVendor = 0.0;
        $noVendor = 1;

        foreach ($vendorOrders as $vOrder) {
            $tglVendor = $vOrder->tanggal ? $vOrder->tanggal->format('d M Y') : '-';
            foreach ($vOrder->details as $vDetail) {
                $nomVendor = (float) $vDetail->nominal;
                $totalVendor += $nomVendor;

                $sheet->setCellValue("A{$row}", $noVendor++);
                $sheet->setCellValue("B{$row}", $vDetail->pekerjaan);
                $sheet->setCellValue("C{$row}", $vDetail->nama_vendor ?: '-');
                $sheet->setCellValue("D{$row}", $tglVendor);
                $sheet->setCellValue("E{$row}", $nomVendor);

                $sheet->getStyle("A{$row}:E{$row}")->applyFromArray($styles['borderThin']);
                $sheet->getStyle("A{$row}:E{$row}")->getFill()->applyFromArray($styles['bodyFill']);
                $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("D{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("E{$row}")->getNumberFormat()->setFormatCode($styles['currencyFormat']);
                $sheet->getStyle("E{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
                $row++;
            }
        }

        if ($noVendor === 1) {
            $sheet->mergeCells("A{$row}:E{$row}");
            $sheet->setCellValue("A{$row}", 'Tidak ada data pekerjaan vendor.');
            $sheet->getStyle("A{$row}:E{$row}")->applyFromArray($styles['borderThin'])->getFont()->setItalic(true);
            $sheet->getStyle("A{$row}:E{$row}")->getFill()->applyFromArray($styles['bodyFill']);
            $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $row++;
        }

        $this->writeSummaryRow($sheet, $row, 'SUBTOTAL PEKERJAAN VENDOR', $totalVendor, $styles['subtotal'], $styles['currencyFormat']);
        $row++;

        return $totalVendor;
    }

    private function writePerBarangBoronganSection($sheet, int &$row, $regularQcs, array $styles): float
    {
        $sheet->mergeCells("A{$row}:E{$row}");
        $sheet->setCellValue("A{$row}", '   4. GAJI TUKANG BORONGAN');
        $sheet->getStyle("A{$row}:E{$row}")->applyFromArray($styles['categoryHeader']);
        $row++;

        $sheet->setCellValue("A{$row}", 'NO');
        $sheet->mergeCells("B{$row}:D{$row}");
        $sheet->setCellValue("B{$row}", 'NAMA UPAH BORONGAN');
        $sheet->setCellValue("E{$row}", 'NOMINAL REAL');
        $sheet->getStyle("A{$row}:E{$row}")->applyFromArray($styles['tableHeader']);
        $row++;

        $boronganGroups = $regularQcs->flatMap->pembangunanUnitUpah
            ->groupBy('nama_upah')
            ->map(fn($group, $namaUpah) => [
                'nama_upah' => $namaUpah ?: '-',
                'nominal' => (float) $group->sum('total_nominal'),
            ])
            ->filter(fn($item) => $item['nominal'] > 0)
            ->values();

        $totalBorongan = 0.0;
        $noBorongan = 1;

        foreach ($boronganGroups as $item) {
            $totalBorongan += $item['nominal'];

            $sheet->setCellValue("A{$row}", $noBorongan++);
            $sheet->mergeCells("B{$row}:D{$row}");
            $sheet->setCellValue("B{$row}", $item['nama_upah']);
            $sheet->setCellValue("E{$row}", $item['nominal']);

            $sheet->getStyle("A{$row}:E{$row}")->applyFromArray($styles['borderThin']);
            $sheet->getStyle("A{$row}:E{$row}")->getFill()->applyFromArray($styles['bodyFill']);
            $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("B{$row}:D{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
            $sheet->getStyle("E{$row}")->getNumberFormat()->setFormatCode($styles['currencyFormat']);
            $sheet->getStyle("E{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            $row++;
        }

        if ($boronganGroups->isEmpty()) {
            $sheet->mergeCells("A{$row}:E{$row}");
            $sheet->setCellValue("A{$row}", 'Tidak ada data gaji tukang borongan.');
            $sheet->getStyle("A{$row}:E{$row}")->applyFromArray($styles['borderThin'])->getFont()->setItalic(true);
            $sheet->getStyle("A{$row}:E{$row}")->getFill()->applyFromArray($styles['bodyFill']);
            $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $row++;
        }

        $this->writeSummaryRow($sheet, $row, 'SUBTOTAL GAJI TUKANG BORONGAN', $totalBorongan, $styles['subtotal'], $styles['currencyFormat']);
        $row++;

        return $totalBorongan;
    }

    private function writePerBarangUpahHarianSection($sheet, int &$row, string $sectionTitle, $upahHarianList, string $subtotalLabel, string $emptyMessage, array $styles): float
    {
        $sheet->mergeCells("A{$row}:E{$row}");
        $sheet->setCellValue("A{$row}", $sectionTitle);
        $sheet->getStyle("A{$row}:E{$row}")->applyFromArray($styles['categoryHeader']);
        $row++;

        $sheet->setCellValue("A{$row}", 'NO');
        $sheet->setCellValue("B{$row}", 'Nomor Upah Harian');
        $sheet->setCellValue("C{$row}", 'Periode');
        $sheet->setCellValue("D{$row}", 'Nominal Upah');
        $sheet->setCellValue("E{$row}", 'HARGA REAL');
        $sheet->getStyle("A{$row}:E{$row}")->applyFromArray($styles['tableHeader']);
        $row++;

        $groupedUpahHarian = $upahHarianList->groupBy(function ($item) {
            return $item->alokasi->detail->pengajuan->id ?? ('item_' . $item->id);
        });

        $totalUpahHarian = 0.0;
        $noUpahHarian = 1;

        foreach ($groupedUpahHarian as $group) {
            $first = $group->first();
            $pengajuan = $first->alokasi->detail->pengajuan ?? null;

            $noPengajuan = $pengajuan->nomor_upah_harian ?? '-';
            $tglMulai = $pengajuan && $pengajuan->tanggal_mulai
                ? $pengajuan->tanggal_mulai->format('d M Y')
                : ($first->tanggal ? \Carbon\Carbon::parse($first->tanggal)->format('d M Y') : '-');
            $tglSelesai = $pengajuan && $pengajuan->tanggal_selesai
                ? $pengajuan->tanggal_selesai->format('d M Y')
                : ($first->tanggal ? \Carbon\Carbon::parse($first->tanggal)->format('d M Y') : '-');
            $periodeText = ($tglMulai === $tglSelesai) ? $tglMulai : "{$tglMulai} s/d {$tglSelesai}";

            $sumNominal = (float) $group->sum('nominal');
            $totalUpahHarian += $sumNominal;

            $sheet->setCellValue("A{$row}", $noUpahHarian++);
            $sheet->setCellValue("B{$row}", $noPengajuan);
            $sheet->setCellValue("C{$row}", $periodeText);
            $sheet->setCellValue("D{$row}", $sumNominal);
            $sheet->setCellValue("E{$row}", $sumNominal);

            $sheet->getStyle("A{$row}:E{$row}")->applyFromArray($styles['borderThin']);
            $sheet->getStyle("A{$row}:E{$row}")->getFill()->applyFromArray($styles['bodyFill']);
            $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("B{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
            $sheet->getStyle("C{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("D{$row}:E{$row}")->getNumberFormat()->setFormatCode($styles['currencyFormat']);
            $sheet->getStyle("D{$row}:E{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            $row++;
        }

        if ($groupedUpahHarian->isEmpty()) {
            $sheet->mergeCells("A{$row}:E{$row}");
            $sheet->setCellValue("A{$row}", $emptyMessage);
            $sheet->getStyle("A{$row}:E{$row}")->applyFromArray($styles['borderThin'])->getFont()->setItalic(true);
            $sheet->getStyle("A{$row}:E{$row}")->getFill()->applyFromArray($styles['bodyFill']);
            $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $row++;
        }

        $this->writeSummaryRow($sheet, $row, $subtotalLabel, $totalUpahHarian, $styles['subtotal'], $styles['currencyFormat']);
        $row++;

        return $totalUpahHarian;
    }

    private function writeSummaryRow($sheet, int &$row, string $label, float $amount, array $style, string $currencyFormat, ?int $rowHeight = null): void
    {
        $sheet->mergeCells("A{$row}:D{$row}");
        $sheet->setCellValue("A{$row}", $label);
        $sheet->setCellValue("E{$row}", $amount);
        $sheet->getStyle("A{$row}:E{$row}")->applyFromArray($style);
        $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet->getStyle("E{$row}")->getNumberFormat()->setFormatCode($currencyFormat);
        $sheet->getStyle("E{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        if ($rowHeight !== null) {
            $sheet->getRowDimension($row)->setRowHeight($rowHeight);
        }
        $row++;
    }



    public function exportLaporanTerminProyek(string $id)
    {
        $proyek = \App\Models\PembangunanProyek::with([
            'pengawas',
            'pembangunanProyekBahan',
            'terminUpahHarian.alokasi.detail.pengajuan',
            'terminUpahHarian.tukang',
        ])->findOrFail($id);

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Laporan Termin Proyek');

        // Font dasar Arial 10
        $sheet->getParent()->getDefaultStyle()->getFont()->setName('Arial')->setSize(10);

        // Styling Definitions
        $styleHeaderMain = [
            'font' => ['bold' => true, 'size' => 14, 'color' => ['argb' => 'FF1E293B']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT],
        ];

        // Solid black borders
        $borderBlackColor = 'FF000000';

        // Header Proyek: Biru Dongker (#1E3A8A)
        $styleProyekHeader = [
            'font' => ['bold' => true, 'size' => 11, 'color' => ['argb' => 'FFFFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FF1E3A8A']], // Dark Blue #1E3A8A
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => $borderBlackColor]]],
        ];

        $styleCategoryHeader = [
            'font' => ['bold' => true, 'size' => 10, 'color' => ['argb' => 'FF000000']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FFFFFF00']], // Pure Yellow #FFFF00
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => $borderBlackColor]]],
        ];

        $styleTableHeader = [
            'font' => ['bold' => true, 'size' => 9, 'color' => ['argb' => 'FF334155']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FFF1F5F9']], // Very Light Gray
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => $borderBlackColor]]],
        ];

        $styleBorderThin = [
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => $borderBlackColor]]],
        ];

        $styleSubtotal = [
            'font' => ['bold' => true, 'size' => 10, 'color' => ['argb' => 'FF0F172A']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FFFEF3C7']], // Light Amber
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => $borderBlackColor]]],
        ];

        $bodyFill = [
            'fillType' => Fill::FILL_SOLID,
            'startColor' => ['argb' => 'FFFAFAFA'] // Ultra-light background
        ];

        $currencyFormat = '"Rp "' . '#,##0';

        // Header Informasi
        $namaProyek = $proyek->nama ?? '-';
        $namaPengawas = $proyek->pengawas->nama_lengkap ?? $proyek->pengawas->name ?? '-';

        $sheet->setCellValue('A1', 'LAPORAN TERMIN PEMBANGUNAN PROYEK (KONTRAKTOR)');
        $sheet->getStyle('A1')->applyFromArray($styleHeaderMain);

        $sheet->setCellValue('A2', "Nama Proyek: {$namaProyek} | Pengawas: {$namaPengawas}");
        $sheet->getStyle('A2')->getFont()->setBold(true)->setSize(11)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('FF475569'));

        $sheet->setCellValue('A3', 'Tanggal Export: ' . date('d F Y H:i') . ' WIB');
        $sheet->getStyle('A3')->getFont()->setItalic(true)->setSize(9)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('FF64748B'));

        $row = 5;
        $totalBahan = 0;
        $totalUpah = 0;

        // --- BARIS HEADER PROYEK (WARNA BIRU DONGKER) ---
        $sheet->mergeCells("A{$row}:E{$row}");
        $sheet->setCellValue("A{$row}", ' PROYEK: ' . strtoupper($namaProyek));
        $sheet->getStyle("A{$row}:E{$row}")->applyFromArray($styleProyekHeader);
        $sheet->getRowDimension($row)->setRowHeight(24);
        $row++;

        // ==========================================
        // 1. PEMAKAIAN BAHAN
        // ==========================================
        $sheet->mergeCells("A{$row}:E{$row}");
        $sheet->setCellValue("A{$row}", '   1. PEMAKAIAN BAHAN');
        $sheet->getStyle("A{$row}:E{$row}")->applyFromArray($styleCategoryHeader);
        $row++;

        $sheet->setCellValue("A{$row}", 'NO');
        $sheet->setCellValue("B{$row}", 'NAMA BAHAN');
        $sheet->setCellValue("C{$row}", 'JUMLAH REAL');
        $sheet->setCellValue("D{$row}", '');
        $sheet->setCellValue("E{$row}", 'HARGA REAL');
        $sheet->getStyle("A{$row}:E{$row}")->applyFromArray($styleTableHeader);
        $row++;

        $realBahan = $proyek->pembangunanProyekBahan;
        $realBahanGroup = $realBahan->groupBy('barang_id');
        $noBahan = 1;

        foreach ($realBahanGroup as $barangId => $rlGroup) {
            $firstReal = $rlGroup->first();
            $namaBarang = $firstReal ? $firstReal->nama_barang : '-';
            $qtyReal = $rlGroup->sum('jumlah_pakai');
            $hargaReal = $rlGroup->sum('harga_total_snapshot');

            $totalBahan += $hargaReal;

            $sheet->setCellValue("A{$row}", $noBahan++);
            $sheet->setCellValue("B{$row}", $namaBarang);
            $sheet->setCellValue("C{$row}", $qtyReal > 0 ? (float)$qtyReal . ' ' . ($firstReal ? $firstReal->satuan : '') : '-');
            $sheet->setCellValue("D{$row}", '');
            $sheet->setCellValue("E{$row}", $hargaReal);

            $sheet->getStyle("A{$row}:E{$row}")->applyFromArray($styleBorderThin);
            $sheet->getStyle("A{$row}:E{$row}")->getFill()->applyFromArray($bodyFill);
            $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("C{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("E{$row}")->getNumberFormat()->setFormatCode($currencyFormat);
            $sheet->getStyle("E{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            $row++;
        }

        if ($realBahanGroup->isEmpty()) {
            $sheet->mergeCells("A{$row}:E{$row}");
            $sheet->setCellValue("A{$row}", 'Tidak ada data pemakaian bahan.');
            $sheet->getStyle("A{$row}:E{$row}")->applyFromArray($styleBorderThin)->getFont()->setItalic(true);
            $sheet->getStyle("A{$row}:E{$row}")->getFill()->applyFromArray($bodyFill);
            $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $row++;
        }

        $row += 2;

        // =========================================================================
        // 2. TABEL AKUMULASI UPAH HARIAN TUKANG (STANDALONE DI ATAS GRAND TOTAL)
        // =========================================================================
        $sheet->mergeCells("A{$row}:E{$row}");
        $sheet->setCellValue("A{$row}", 'AKUMULASI UPAH HARIAN TUKANG');
        $sheet->getStyle("A{$row}:E{$row}")->applyFromArray($styleProyekHeader);
        $sheet->getRowDimension($row)->setRowHeight(24);
        $row++;

        $sheet->setCellValue("A{$row}", 'NO');
        $sheet->setCellValue("B{$row}", 'Nomor Upah Harian');
        $sheet->setCellValue("C{$row}", 'Periode');
        $sheet->setCellValue("D{$row}", 'Nominal Upah');
        $sheet->setCellValue("E{$row}", 'HARGA REAL');
        $sheet->getStyle("A{$row}:E{$row}")->applyFromArray($styleTableHeader);
        $row++;

        $upahHarianList = $proyek->terminUpahHarian;
        $totalUpahHarian = 0;
        $noUpahHarian = 1;

        $groupedUpahHarian = $upahHarianList->groupBy(function ($item) {
            return $item->alokasi->detail->pengajuan->id ?? ('item_' . $item->id);
        });

        foreach ($groupedUpahHarian as $group) {
            $first = $group->first();
            $pengajuan = $first->alokasi->detail->pengajuan ?? null;

            $noPengajuan = $pengajuan->nomor_upah_harian ?? '-';
            $tglMulai = $pengajuan->tanggal_mulai ? $pengajuan->tanggal_mulai->format('d M Y') : ($first->tanggal ? \Carbon\Carbon::parse($first->tanggal)->format('d M Y') : '-');
            $tglSelesai = $pengajuan->tanggal_selesai ? $pengajuan->tanggal_selesai->format('d M Y') : ($first->tanggal ? \Carbon\Carbon::parse($first->tanggal)->format('d M Y') : '-');
            $periodeText = ($tglMulai === $tglSelesai) ? $tglMulai : "{$tglMulai} s/d {$tglSelesai}";

            $sumNominal = $group->sum('nominal');
            $totalUpahHarian += $sumNominal;

            $sheet->setCellValue("A{$row}", $noUpahHarian++);
            $sheet->setCellValue("B{$row}", $noPengajuan);
            $sheet->setCellValue("C{$row}", $periodeText);
            $sheet->setCellValue("D{$row}", $sumNominal);
            $sheet->setCellValue("E{$row}", $sumNominal);

            $sheet->getStyle("A{$row}:E{$row}")->applyFromArray($styleBorderThin);
            $sheet->getStyle("A{$row}:E{$row}")->getFill()->applyFromArray($bodyFill);
            $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("B{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
            $sheet->getStyle("C{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("D{$row}:E{$row}")->getNumberFormat()->setFormatCode($currencyFormat);
            $sheet->getStyle("D{$row}:E{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            $row++;
        }

        if ($groupedUpahHarian->isEmpty()) {
            $sheet->mergeCells("A{$row}:E{$row}");
            $sheet->setCellValue("A{$row}", 'Tidak ada data upah harian.');
            $sheet->getStyle("A{$row}:E{$row}")->applyFromArray($styleBorderThin)->getFont()->setItalic(true);
            $sheet->getStyle("A{$row}:E{$row}")->getFill()->applyFromArray($bodyFill);
            $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $row++;
        }

        $totalUpah += $totalUpahHarian;

        $sheet->mergeCells("A{$row}:D{$row}");
        $sheet->setCellValue("A{$row}", 'SUBTOTAL REALISASI UPAH HARIAN TUKANG');
        $sheet->setCellValue("E{$row}", $totalUpahHarian);
        $sheet->getStyle("A{$row}:E{$row}")->applyFromArray($styleSubtotal);
        $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet->getStyle("E{$row}")->getNumberFormat()->setFormatCode($currencyFormat);
        $sheet->getStyle("E{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $row += 3;

        // ==========================================
        // GRAND TOTAL KESELURUHAN PROYEK
        // ==========================================
        $sheet->mergeCells("A{$row}:D{$row}");
        $sheet->setCellValue("A{$row}", 'GRAND TOTAL REALISASI BAHAN');
        $sheet->setCellValue("E{$row}", $totalBahan);
        $sheet->getStyle("A{$row}:E{$row}")->applyFromArray($styleSubtotal);
        $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet->getStyle("E{$row}")->getNumberFormat()->setFormatCode($currencyFormat);
        $row++;

        $sheet->mergeCells("A{$row}:D{$row}");
        $sheet->setCellValue("A{$row}", 'GRAND TOTAL REALISASI UPAH');
        $sheet->setCellValue("E{$row}", $totalUpah);
        $sheet->getStyle("A{$row}:E{$row}")->applyFromArray($styleSubtotal);
        $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet->getStyle("E{$row}")->getNumberFormat()->setFormatCode($currencyFormat);
        $row++;

        $grandTotalFinalStyle = [
            'font' => ['bold' => true, 'size' => 11, 'color' => ['argb' => 'FFFFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FF15803D']], // Dark Emerald Green
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => 'FF15803D']]],
        ];

        $sheet->mergeCells("A{$row}:D{$row}");
        $sheet->setCellValue("A{$row}", 'TOTAL BIAYA KESELURUHAN (BAHAN + UPAH)');
        $sheet->setCellValue("E{$row}", $totalBahan + $totalUpah);
        $sheet->getStyle("A{$row}:E{$row}")->applyFromArray($grandTotalFinalStyle);
        $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet->getStyle("E{$row}")->getNumberFormat()->setFormatCode($currencyFormat);
        $sheet->getStyle("E{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet->getRowDimension($row)->setRowHeight(24);

        // Pengaturan lebar kolom presisi (5 Kolom: A, B, C, D, E)
        $sheet->getColumnDimension('A')->setAutoSize(false)->setWidth(6);  // NO
        $sheet->getColumnDimension('B')->setAutoSize(false)->setWidth(38); // Nama Bahan / Nomor Upah Harian
        $sheet->getColumnDimension('C')->setAutoSize(false)->setWidth(30); // Periode (Fit untuk rentang tanggal "04 Aug 2026 s/d 10 Aug 2026")
        $sheet->getColumnDimension('D')->setAutoSize(false)->setWidth(25); // Nominal Upah
        $sheet->getColumnDimension('E')->setAutoSize(false)->setWidth(28); // HARGA REAL (Diperlebar agar tidak ###)

        $namaProyekClean = preg_replace('/[^A-Za-z0-9\-]/', '_', $proyek->nama ?? 'Proyek');
        $filename = "Laporan_Termin_Proyek_{$namaProyekClean}.xlsx";

        $writer = new Xlsx($spreadsheet);
        return response()->streamDownload(
            function () use ($writer) {
                $writer->save('php://output');
            },
            $filename,
            [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Content-Disposition' => 'attachment; filename="' . $filename . '"',
                'Cache-Control' => 'max-age=0',
            ]
        );
    }

    public function exportLaporanTerminKawasan(string $id)
    {
        $kawasan = \App\Models\PembangunanKawasan::with([
            'perumahan',
            'pengawas',
            'periodes',
            'pembangunanKawasanBahan',
            'terminUpahHarian.alokasi.detail.pengajuan',
            'terminUpahHarian.tukang',
        ])->findOrFail($id);

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Laporan Termin Kawasan');

        // Font dasar Arial 10
        $sheet->getParent()->getDefaultStyle()->getFont()->setName('Arial')->setSize(10);

        // Styling Definitions
        $styleHeaderMain = [
            'font' => ['bold' => true, 'size' => 14, 'color' => ['argb' => 'FF1E293B']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT],
        ];

        // Solid black borders
        $borderBlackColor = 'FF000000';

        $stylePeriodeHeader = [
            'font' => ['bold' => true, 'size' => 11, 'color' => ['argb' => 'FFFFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FF1E3A8A']], // Dark Blue
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => $borderBlackColor]]],
        ];

        $styleCategoryHeader = [
            'font' => ['bold' => true, 'size' => 10, 'color' => ['argb' => 'FF000000']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FFFFFF00']], // Pure Yellow #FFFF00
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => $borderBlackColor]]],
        ];

        $styleTableHeader = [
            'font' => ['bold' => true, 'size' => 9, 'color' => ['argb' => 'FF334155']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FFF1F5F9']], // Very Light Gray
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => $borderBlackColor]]],
        ];

        $styleBorderThin = [
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => $borderBlackColor]]],
        ];

        $styleSubtotal = [
            'font' => ['bold' => true, 'size' => 10, 'color' => ['argb' => 'FF0F172A']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FFFEF3C7']], // Light Amber
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => $borderBlackColor]]],
        ];

        $bodyFill = [
            'fillType' => Fill::FILL_SOLID,
            'startColor' => ['argb' => 'FFFAFAFA'] // Ultra-light background
        ];

        $currencyFormat = '"Rp "' . '#,##0';

        // Header Informasi
        $namaPerumahan = $kawasan->perumahan->nama_perumahaan ?? '-';
        $namaKawasan = $kawasan->nama ?? '-';

        $sheet->setCellValue('A1', 'LAPORAN TERMIN PEMBANGUNAN KAWASAN');
        $sheet->getStyle('A1')->applyFromArray($styleHeaderMain);

        $sheet->setCellValue('A2', "Perumahan: {$namaPerumahan} | Kawasan: {$namaKawasan}");
        $sheet->getStyle('A2')->getFont()->setBold(true)->setSize(11)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('FF475569'));

        $sheet->setCellValue('A3', 'Tanggal Export: ' . date('d F Y H:i') . ' WIB');
        $sheet->getStyle('A3')->getFont()->setItalic(true)->setSize(9)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('FF64748B'));

        $row = 5;
        $grandTotalBahan = 0;
        $grandTotalUpah = 0;

        $periodes = $kawasan->periodes->sortBy('created_at')->values();

        // Loop Per Periode
        foreach ($periodes as $indexPeriode => $periode) {
            $tglMulai = $periode->tanggal_mulai ? \Carbon\Carbon::parse($periode->tanggal_mulai)->format('d M Y') : '-';
            $tglSelesai = $periode->tanggal_selesai ? \Carbon\Carbon::parse($periode->tanggal_selesai)->format('d M Y') : 'Sekarang';
            $periodeTitle = " {$tglMulai} s/d {$tglSelesai}";

            // Header Banner Periode
            $sheet->mergeCells("A{$row}:E{$row}");
            $sheet->setCellValue("A{$row}", $periodeTitle);
            $sheet->getStyle("A{$row}:E{$row}")->applyFromArray($stylePeriodeHeader);
            $sheet->getRowDimension($row)->setRowHeight(24);
            $row++;

            $totalPeriodeBahan = 0;
            $totalPeriodeUpah = 0;

            // ==========================================
            // 1. PEMAKAIAN BAHAN
            // ==========================================
            $sheet->mergeCells("A{$row}:E{$row}");
            $sheet->setCellValue("A{$row}", '   1. PEMAKAIAN BAHAN');
            $sheet->getStyle("A{$row}:E{$row}")->applyFromArray($styleCategoryHeader);
            $row++;

            $sheet->setCellValue("A{$row}", 'NO');
            $sheet->setCellValue("B{$row}", 'NAMA BAHAN');
            $sheet->setCellValue("C{$row}", 'JUMLAH REAL');
            $sheet->setCellValue("D{$row}", '');
            $sheet->setCellValue("E{$row}", 'HARGA REAL');
            $sheet->getStyle("A{$row}:E{$row}")->applyFromArray($styleTableHeader);
            $row++;

            // Filter bahan kawasan sesuai periode_id (atau tanggal jika periode_id null)
            $bahanPeriode = $kawasan->pembangunanKawasanBahan->filter(function($item) use ($periode) {
                if (isset($item->pembangunan_kawasan_periode_id) && $item->pembangunan_kawasan_periode_id) {
                    return $item->pembangunan_kawasan_periode_id == $periode->id;
                }
                $created = \Carbon\Carbon::parse($item->created_at);
                $pMulai = \Carbon\Carbon::parse($periode->tanggal_mulai);
                $pSelesai = $periode->tanggal_selesai ? \Carbon\Carbon::parse($periode->tanggal_selesai)->endOfDay() : \Carbon\Carbon::now();
                return $created->gte($pMulai) && $created->lte($pSelesai);
            });

            $realBahanGroup = $bahanPeriode->groupBy('barang_id');
            $noBahan = 1;

            foreach ($realBahanGroup as $barangId => $rlGroup) {
                $firstReal = $rlGroup->first();
                $namaBarang = $firstReal ? $firstReal->nama_barang : '-';
                $qtyReal = $rlGroup->sum('jumlah_pakai');
                $hargaReal = $rlGroup->sum('harga_total_snapshot');

                $totalPeriodeBahan += $hargaReal;

                $sheet->setCellValue("A{$row}", $noBahan++);
                $sheet->setCellValue("B{$row}", $namaBarang);
                $sheet->setCellValue("C{$row}", $qtyReal > 0 ? (float)$qtyReal . ' ' . ($firstReal ? $firstReal->satuan : '') : '-');
                $sheet->setCellValue("D{$row}", '');
                $sheet->setCellValue("E{$row}", $hargaReal);

                $sheet->getStyle("A{$row}:E{$row}")->applyFromArray($styleBorderThin);
                $sheet->getStyle("A{$row}:E{$row}")->getFill()->applyFromArray($bodyFill);
                $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("C{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("E{$row}")->getNumberFormat()->setFormatCode($currencyFormat);
                $sheet->getStyle("E{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
                $row++;
            }

            if ($realBahanGroup->isEmpty()) {
                $sheet->mergeCells("A{$row}:E{$row}");
                $sheet->setCellValue("A{$row}", 'Tidak ada data pemakaian bahan pada periode ini.');
                $sheet->getStyle("A{$row}:E{$row}")->applyFromArray($styleBorderThin)->getFont()->setItalic(true);
                $sheet->getStyle("A{$row}:E{$row}")->getFill()->applyFromArray($bodyFill);
                $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $row++;
            }

            // ==========================================
            // 2. UPAH HARIAN TUKANG PERIODE
            // ==========================================
            $sheet->mergeCells("A{$row}:E{$row}");
            $sheet->setCellValue("A{$row}", '   2. UPAH HARIAN TUKANG');
            $sheet->getStyle("A{$row}:E{$row}")->applyFromArray($styleCategoryHeader);
            $row++;

            $sheet->setCellValue("A{$row}", 'NO');
            $sheet->setCellValue("B{$row}", 'Nomor Upah Harian');
            $sheet->setCellValue("C{$row}", 'Periode');
            $sheet->setCellValue("D{$row}", 'Nominal Upah');
            $sheet->setCellValue("E{$row}", 'HARGA REAL');
            $sheet->getStyle("A{$row}:E{$row}")->applyFromArray($styleTableHeader);
            $row++;

            // Filter upah harian kawasan sesuai periode tanggal
            $upahPeriode = $kawasan->terminUpahHarian->filter(function($item) use ($periode) {
                $itemDate = \Carbon\Carbon::parse($item->tanggal);
                $pMulai = \Carbon\Carbon::parse($periode->tanggal_mulai);
                $pSelesai = $periode->tanggal_selesai ? \Carbon\Carbon::parse($periode->tanggal_selesai)->endOfDay() : \Carbon\Carbon::now();
                return $itemDate->gte($pMulai) && $itemDate->lte($pSelesai);
            });

            $groupedUpahPeriode = $upahPeriode->groupBy(function ($item) {
                return $item->alokasi->detail->pengajuan->id ?? ('item_' . $item->id);
            });

            $noUpahPeriode = 1;
            foreach ($groupedUpahPeriode as $group) {
                $first = $group->first();
                $pengajuan = $first->alokasi->detail->pengajuan ?? null;

                $noPengajuan = $pengajuan->nomor_upah_harian ?? '-';
                $tMulai = $pengajuan->tanggal_mulai ? $pengajuan->tanggal_mulai->format('d M Y') : ($first->tanggal ? \Carbon\Carbon::parse($first->tanggal)->format('d M Y') : '-');
                $tSelesai = $pengajuan->tanggal_selesai ? $pengajuan->tanggal_selesai->format('d M Y') : ($first->tanggal ? \Carbon\Carbon::parse($first->tanggal)->format('d M Y') : '-');
                $periodeText = ($tMulai === $tSelesai) ? $tMulai : "{$tMulai} s/d {$tSelesai}";

                $sumNominal = $group->sum('nominal');
                $totalPeriodeUpah += $sumNominal;

                $sheet->setCellValue("A{$row}", $noUpahPeriode++);
                $sheet->setCellValue("B{$row}", $noPengajuan);
                $sheet->setCellValue("C{$row}", $periodeText);
                $sheet->setCellValue("D{$row}", $sumNominal);
                $sheet->setCellValue("E{$row}", $sumNominal);

                $sheet->getStyle("A{$row}:E{$row}")->applyFromArray($styleBorderThin);
                $sheet->getStyle("A{$row}:E{$row}")->getFill()->applyFromArray($bodyFill);
                $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("B{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
                $sheet->getStyle("C{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("D{$row}:E{$row}")->getNumberFormat()->setFormatCode($currencyFormat);
                $sheet->getStyle("D{$row}:E{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
                $row++;
            }

            if ($groupedUpahPeriode->isEmpty()) {
                $sheet->mergeCells("A{$row}:E{$row}");
                $sheet->setCellValue("A{$row}", 'Tidak ada data upah harian pada periode ini.');
                $sheet->getStyle("A{$row}:E{$row}")->applyFromArray($styleBorderThin)->getFont()->setItalic(true);
                $sheet->getStyle("A{$row}:E{$row}")->getFill()->applyFromArray($bodyFill);
                $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $row++;
            }

            // ==========================================
            // SUBTOTAL PER PERIODE
            // ==========================================
            $totalPeriodeOverall = $totalPeriodeBahan + $totalPeriodeUpah;
            $grandTotalBahan += $totalPeriodeBahan;
            $grandTotalUpah += $totalPeriodeUpah;

            $sheet->mergeCells("A{$row}:D{$row}");
            $sheet->setCellValue("A{$row}", 'SUBTOTAL REALISASI PERIODE (' . $tglMulai . ' s/d ' . $tglSelesai . ')');
            $sheet->setCellValue("E{$row}", $totalPeriodeOverall);
            $sheet->getStyle("A{$row}:E{$row}")->applyFromArray($styleSubtotal);
            $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            $sheet->getStyle("E{$row}")->getNumberFormat()->setFormatCode($currencyFormat);
            $sheet->getStyle("E{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

            $row += 3; // Spasi antar blok Periode
        }

        if ($periodes->isEmpty()) {
            $sheet->mergeCells("A{$row}:D{$row}");
            $sheet->setCellValue("A{$row}", 'Belum ada riwayat periode pembangunan kawasan.');
            $sheet->getStyle("A{$row}:D{$row}")->applyFromArray($styleBorderThin)->getFont()->setItalic(true);
            $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $row += 3;
        }

        // ==========================================
        // GRAND TOTAL KESELURUHAN KAWASAN
        // ==========================================
        $sheet->mergeCells("A{$row}:D{$row}");
        $sheet->setCellValue("A{$row}", 'GRAND TOTAL REALISASI BAHAN');
        $sheet->setCellValue("E{$row}", $grandTotalBahan);
        $sheet->getStyle("A{$row}:E{$row}")->applyFromArray($styleSubtotal);
        $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet->getStyle("E{$row}")->getNumberFormat()->setFormatCode($currencyFormat);
        $row++;

        $sheet->mergeCells("A{$row}:D{$row}");
        $sheet->setCellValue("A{$row}", 'GRAND TOTAL REALISASI UPAH');
        $sheet->setCellValue("E{$row}", $grandTotalUpah);
        $sheet->getStyle("A{$row}:E{$row}")->applyFromArray($styleSubtotal);
        $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet->getStyle("E{$row}")->getNumberFormat()->setFormatCode($currencyFormat);
        $row++;

        $grandTotalFinalStyle = [
            'font' => ['bold' => true, 'size' => 11, 'color' => ['argb' => 'FFFFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FF15803D']], // Dark Emerald Green
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => 'FF15803D']]],
        ];

        $sheet->mergeCells("A{$row}:D{$row}");
        $sheet->setCellValue("A{$row}", 'TOTAL BIAYA KESELURUHAN (BAHAN + UPAH)');
        $sheet->setCellValue("E{$row}", $grandTotalBahan + $grandTotalUpah);
        $sheet->getStyle("A{$row}:E{$row}")->applyFromArray($grandTotalFinalStyle);
        $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet->getStyle("E{$row}")->getNumberFormat()->setFormatCode($currencyFormat);
        $sheet->getStyle("E{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet->getRowDimension($row)->setRowHeight(24);

        // Pengaturan lebar kolom presisi (5 Kolom: A, B, C, D, E)
        $sheet->getColumnDimension('A')->setAutoSize(false)->setWidth(6);  // NO
        $sheet->getColumnDimension('B')->setAutoSize(false)->setWidth(38); // Nama Bahan / Nomor Upah Harian
        $sheet->getColumnDimension('C')->setAutoSize(false)->setWidth(30); // Periode (Fit untuk rentang tanggal "04 Aug 2026 s/d 10 Aug 2026")
        $sheet->getColumnDimension('D')->setAutoSize(false)->setWidth(25); // Nominal Upah
        $sheet->getColumnDimension('E')->setAutoSize(false)->setWidth(28); // HARGA REAL (Diperlebar agar tidak ###)

        $namaKawasanClean = preg_replace('/[^A-Za-z0-9\-]/', '_', $kawasan->nama ?? 'Kawasan');
        $filename = "Laporan_Termin_Kawasan_{$namaKawasanClean}.xlsx";

        $writer = new Xlsx($spreadsheet);
        return response()->streamDownload(
            function () use ($writer) {
                $writer->save('php://output');
            },
            $filename,
            [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Content-Disposition' => 'attachment; filename="' . $filename . '"',
                'Cache-Control' => 'max-age=0',
            ]
        );
    }
}
