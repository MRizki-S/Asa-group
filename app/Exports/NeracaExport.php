<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithCustomStartCell;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Color;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;

class NeracaExport implements FromArray, WithStyles, ShouldAutoSize, WithCustomStartCell
{
    protected array $data;
    protected array $specialRows = [
        'subtotals' => [],
        'sections' => [],
        'final_total' => 0,
        'balance_banner' => 0,
        'system_footer' => 0,
    ];

    public function __construct(array $data)
    {
        $this->data = $data;
    }

    public function startCell(): string
    {
        return 'A5';
    }

    public function array(): array
    {
        $rows = [];
        $currentRow = 5; // table header starts at row 5

        // Table Header
        $rows[] = ['KODE', 'AKTIVA (ASET)', 'JUMLAH (RP)', '', 'KODE', 'PASIVA (KEWAJIBAN & EKUITAS)', 'JUMLAH (RP)'];
        $currentRow++;

        // 1. Prepare Left Rows (Aktiva)
        $leftRows = [];
        $leftRows[] = ['type' => 'section', 'code' => '', 'name' => 'I. ASET LANCAR', 'amount' => ''];

        if (count($this->data['kasBankList']) > 0) {
            $leftRows[] = ['type' => 'subtitle', 'code' => '', 'name' => '  Kas & Setara Kas:', 'amount' => ''];
            foreach ($this->data['kasBankList'] as $item) {
                $leftRows[] = ['type' => 'item', 'code' => $item['kode_akun'], 'name' => '    ' . $item['nama_akun'], 'amount' => (float)$item['saldo']];
            }
        }

        if (count($this->data['piutangList']) > 0) {
            $leftRows[] = ['type' => 'subtitle', 'code' => '', 'name' => '  Piutang Usaha:', 'amount' => ''];
            foreach ($this->data['piutangList'] as $item) {
                $leftRows[] = ['type' => 'item', 'code' => $item['kode_akun'], 'name' => '    ' . $item['nama_akun'], 'amount' => (float)$item['saldo']];
            }
        }

        if (count($this->data['persediaanList']) > 0) {
            $leftRows[] = ['type' => 'subtitle', 'code' => '', 'name' => '  Persediaan Properti & Material:', 'amount' => ''];
            foreach ($this->data['persediaanList'] as $item) {
                $leftRows[] = ['type' => 'item', 'code' => $item['kode_akun'], 'name' => '    ' . $item['nama_akun'], 'amount' => (float)$item['saldo']];
            }
        }

        if (count($this->data['uangMukaList']) > 0) {
            $leftRows[] = ['type' => 'subtitle', 'code' => '', 'name' => '  Uang Muka & Titipan:', 'amount' => ''];
            foreach ($this->data['uangMukaList'] as $item) {
                $leftRows[] = ['type' => 'item', 'code' => $item['kode_akun'], 'name' => '    ' . $item['nama_akun'], 'amount' => (float)$item['saldo']];
            }
        }

        if (count($this->data['asetLancarLainList']) > 0) {
            $leftRows[] = ['type' => 'subtitle', 'code' => '', 'name' => '  Aset Lancar Lainnya:', 'amount' => ''];
            foreach ($this->data['asetLancarLainList'] as $item) {
                $leftRows[] = ['type' => 'item', 'code' => $item['kode_akun'], 'name' => '    ' . $item['nama_akun'], 'amount' => (float)$item['saldo']];
            }
        }

        $leftRows[] = ['type' => 'subtotal', 'code' => '', 'name' => 'Total Aset Lancar', 'amount' => (float)$this->data['subtotalAsetLancar']];
        $leftRows[] = ['type' => 'spacer', 'code' => '', 'name' => '', 'amount' => ''];

        $leftRows[] = ['type' => 'section', 'code' => '', 'name' => 'II. ASET TETAP', 'amount' => ''];
        foreach ($this->data['asetTetapList'] as $item) {
            $leftRows[] = ['type' => 'item', 'code' => $item['kode_akun'], 'name' => '  ' . $item['nama_akun'], 'amount' => (float)$item['saldo']];
        }
        $leftRows[] = ['type' => 'subtotal', 'code' => '', 'name' => 'Total Aset Tetap', 'amount' => (float)$this->data['subtotalAsetTetap']];

        // 2. Prepare Right Rows (Pasiva)
        $rightRows = [];
        $rightRows[] = ['type' => 'section', 'code' => '', 'name' => 'I. KEWAJIBAN (LIABILITAS)', 'amount' => ''];

        if (count($this->data['kewajibanPendekList']) > 0) {
            $rightRows[] = ['type' => 'subtitle', 'code' => '', 'name' => '  Kewajiban Jangka Pendek:', 'amount' => ''];
            foreach ($this->data['kewajibanPendekList'] as $item) {
                $rightRows[] = ['type' => 'item', 'code' => $item['kode_akun'], 'name' => '    ' . $item['nama_akun'], 'amount' => (float)$item['saldo']];
            }
            $rightRows[] = ['type' => 'subtotal_item', 'code' => '', 'name' => '  Subtotal Kewajiban Pendek', 'amount' => (float)$this->data['subtotalKewajibanPendek']];
        }

        if (count($this->data['kewajibanPanjangList']) > 0) {
            $rightRows[] = ['type' => 'subtitle', 'code' => '', 'name' => '  Kewajiban Jangka Panjang:', 'amount' => ''];
            foreach ($this->data['kewajibanPanjangList'] as $item) {
                $rightRows[] = ['type' => 'item', 'code' => $item['kode_akun'], 'name' => '    ' . $item['nama_akun'], 'amount' => (float)$item['saldo']];
            }
            $rightRows[] = ['type' => 'subtotal_item', 'code' => '', 'name' => '  Subtotal Kewajiban Panjang', 'amount' => (float)$this->data['subtotalKewajibanPanjang']];
        }

        $rightRows[] = ['type' => 'subtotal', 'code' => '', 'name' => 'Total Kewajiban', 'amount' => (float)$this->data['totalKewajiban']];
        $rightRows[] = ['type' => 'spacer', 'code' => '', 'name' => '', 'amount' => ''];

        $rightRows[] = ['type' => 'section', 'code' => '', 'name' => 'II. EKUITAS (MODAL)', 'amount' => ''];
        $rightRows[] = ['type' => 'item', 'code' => '3100', 'name' => '  Modal Awal Disetor', 'amount' => (float)$this->data['ekuitas']['modalAwal']];
        if ($this->data['ekuitas']['setoranModal'] != 0) {
            $rightRows[] = ['type' => 'item', 'code' => '3100', 'name' => '  Tambahan Setoran Modal', 'amount' => (float)$this->data['ekuitas']['setoranModal']];
        }
        $labelLaba = $this->data['ekuitas']['labaBersih'] >= 0 ? '  Laba Bersih Periode Berjalan' : '  Rugi Bersih Periode Berjalan';
        $rightRows[] = ['type' => 'item', 'code' => 'L/R', 'name' => $labelLaba, 'amount' => (float)$this->data['ekuitas']['labaBersih']];
        if ($this->data['ekuitas']['prive'] != 0) {
            $rightRows[] = ['type' => 'item', 'code' => '3200', 'name' => '  Prive Pemilik', 'amount' => (float)-$this->data['ekuitas']['prive']];
        }
        $rightRows[] = ['type' => 'subtotal', 'code' => '', 'name' => 'Total Ekuitas (Modal Akhir)', 'amount' => (float)$this->data['totalEkuitas']];

        // 3. Combine Rows Side by Side
        $maxRows = max(count($leftRows), count($rightRows));

        for ($i = 0; $i < $maxRows; $i++) {
            $l = $leftRows[$i] ?? ['type' => 'blank', 'code' => '', 'name' => '', 'amount' => ''];
            $r = $rightRows[$i] ?? ['type' => 'blank', 'code' => '', 'name' => '', 'amount' => ''];

            $rows[] = [
                $l['code'],
                $l['name'],
                $l['amount'],
                '', // spacer col D
                $r['code'],
                $r['name'],
                $r['amount'],
            ];

            if ($l['type'] === 'section' || $r['type'] === 'section') {
                $this->specialRows['sections'][] = $currentRow;
            }
            if ($l['type'] === 'subtotal' || $r['type'] === 'subtotal') {
                $this->specialRows['subtotals'][] = $currentRow;
            }

            $currentRow++;
        }

        // 4. Baris Penutup Akhir: TOTAL AKTIVA & TOTAL PASIVA
        $rows[] = [
            '',
            'TOTAL AKTIVA (ASET)',
            (float) $this->data['totalAktiva'],
            '',
            '',
            'TOTAL PASIVA (KEWAJIBAN + EKUITAS)',
            (float) $this->data['totalPasiva'],
        ];
        $this->specialRows['final_total'] = $currentRow;
        $currentRow++;

        // Spacer
        $rows[] = ['', '', '', '', '', '', ''];
        $currentRow++;

        // 5. Balance Indicator Banner
        $statusBalance = $this->data['isBalanced'] ? '[ ✓ BALANCE / SEIMBANG ] ' : '[ ! TIDAK SEIMBANG ] ';
        $statusBalance .= 'TOTAL AKTIVA: Rp ' . number_format($this->data['totalAktiva'], 0, ',', '.') . 
                          '  |  TOTAL PASIVA: Rp ' . number_format($this->data['totalPasiva'], 0, ',', '.') . 
                          '  |  SELISIH: Rp ' . number_format($this->data['selisih'], 0, ',', '.');
        $rows[] = [$statusBalance, '', '', '', '', '', ''];
        $this->specialRows['balance_banner'] = $currentRow;
        $currentRow++;

        // Spacer
        $rows[] = ['', '', '', '', '', '', ''];
        $currentRow++;

        // 6. System Print Footer
        $rows[] = ['Dicetak pada: ' . now()->translatedFormat('d F Y H:i:s') . ' | ABM GROUP Reporting System', '', '', '', '', '', ''];
        $this->specialRows['system_footer'] = $currentRow;

        return $rows;
    }

    public function styles(Worksheet $sheet)
    {
        $lastRow = $sheet->getHighestRow();

        // 1. KOP RESMI LAPORAN (Rows 1-3)
        $sheet->mergeCells('A1:G1');
        $sheet->mergeCells('A2:G2');
        $sheet->mergeCells('A3:G3');

        $sheet->setCellValue('A1', 'ABM GROUP');
        $sheet->setCellValue('A2', 'LAPORAN NERACA (BALANCE SHEET)');
        
        $metaText = 'Periode: ' . $this->data['labelPeriode'] . ' (' . $this->data['subLabelPeriode'] . ')  |  Entitas: ' . $this->data['ubsName'] . '  |  Mata Uang: IDR (Rupiah)';
        $sheet->setCellValue('A3', $metaText);

        $sheet->getStyle('A1')->applyFromArray([
            'font' => ['bold' => true, 'size' => 14, 'color' => ['rgb' => '111827']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);

        $sheet->getStyle('A2')->applyFromArray([
            'font' => ['bold' => true, 'size' => 12, 'color' => ['rgb' => '1E3A8A']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);

        $sheet->getStyle('A3')->applyFromArray([
            'font' => ['italic' => true, 'size' => 9, 'color' => ['rgb' => '4B5563']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);

        // 2. TABLE HEADER (Row 5)
        $sheet->getStyle('A5:C5')->applyFromArray([
            'font' => ['bold' => true, 'size' => 9, 'color' => ['rgb' => '111827']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E5E7EB']],
            'borders' => [
                'top' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => '374151']],
                'bottom' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => '374151']],
            ],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
        ]);

        $sheet->getStyle('E5:G5')->applyFromArray([
            'font' => ['bold' => true, 'size' => 9, 'color' => ['rgb' => '111827']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E5E7EB']],
            'borders' => [
                'top' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => '374151']],
                'bottom' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => '374151']],
            ],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
        ]);

        // Column D separator width
        $sheet->getColumnDimension('D')->setWidth(4);

        // Alignments
        $sheet->getStyle('A5:A' . $lastRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
        $sheet->getStyle('E5:E' . $lastRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
        $sheet->getStyle('C5:C' . $lastRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet->getStyle('G5:G' . $lastRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

        // Number Formatting for numeric columns C and G
        $sheet->getStyle('C6:C' . $lastRow)->getNumberFormat()->setFormatCode('#,##0;(#,##0);"-"');
        $sheet->getStyle('G6:G' . $lastRow)->getNumberFormat()->setFormatCode('#,##0;(#,##0);"-"');

        // Section Headers
        foreach ($this->specialRows['sections'] as $row) {
            $sheet->getStyle("A{$row}:C{$row}")->getFont()->setBold(true);
            $sheet->getStyle("E{$row}:G{$row}")->getFont()->setBold(true);
        }

        // Subtotals
        foreach ($this->specialRows['subtotals'] as $row) {
            $sheet->getStyle("A{$row}:C{$row}")->applyFromArray([
                'font' => ['bold' => true],
                'borders' => ['top' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '9CA3AF']]],
            ]);
            $sheet->getStyle("E{$row}:G{$row}")->applyFromArray([
                'font' => ['bold' => true],
                'borders' => ['top' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '9CA3AF']]],
            ]);
        }

        // Final Total Row (DOUBLE BOTTOM LINE)
        if (!empty($this->specialRows['final_total'])) {
            $fRow = $this->specialRows['final_total'];
            $sheet->getStyle("A{$fRow}:C{$fRow}")->applyFromArray([
                'font' => ['bold' => true, 'size' => 10],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E5E7EB']],
                'borders' => [
                    'top' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => '111827']],
                    'bottom' => ['borderStyle' => Border::BORDER_DOUBLE, 'color' => ['rgb' => '111827']],
                ],
            ]);
            $sheet->getStyle("E{$fRow}:G{$fRow}")->applyFromArray([
                'font' => ['bold' => true, 'size' => 10],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E5E7EB']],
                'borders' => [
                    'top' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => '111827']],
                    'bottom' => ['borderStyle' => Border::BORDER_DOUBLE, 'color' => ['rgb' => '111827']],
                ],
            ]);
        }

        // Balance Banner
        if (!empty($this->specialRows['balance_banner'])) {
            $bRow = $this->specialRows['balance_banner'];
            $sheet->mergeCells("A{$bRow}:G{$bRow}");
            $isBal = $this->data['isBalanced'];
            $sheet->getStyle("A{$bRow}:G{$bRow}")->applyFromArray([
                'font' => ['bold' => true, 'size' => 9, 'color' => ['rgb' => $isBal ? '065F46' : '991B1B']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $isBal ? 'ECFDF5' : 'FEF2F2']],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
                'borders' => [
                    'top' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => $isBal ? 'A7F3D0' : 'FECACA']],
                    'bottom' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => $isBal ? 'A7F3D0' : 'FECACA']],
                ],
            ]);
        }

        // 5. System Footer Row
        if (!empty($this->specialRows['system_footer'])) {
            $sfRow = $this->specialRows['system_footer'];
            $sheet->mergeCells("A{$sfRow}:G{$sfRow}");
            $sheet->getStyle("A{$sfRow}:G{$sfRow}")->applyFromArray([
                'font' => ['italic' => true, 'size' => 8, 'color' => ['rgb' => '6B7280']],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_RIGHT],
            ]);
        }

        return [];
    }
}
