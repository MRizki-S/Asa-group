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

class LabaRugiExport implements FromArray, WithStyles, ShouldAutoSize, WithCustomStartCell
{
    protected array $data;
    protected array $specialRows = [];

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
        $currentRow = 5; // row index in excel

        // Table Header
        $rows[] = ['KODE AKUN', 'NAMA AKUN', 'JUMLAH (RP)'];
        $this->specialRows['table_header'] = $currentRow;
        $currentRow++;

        // A. PENDAPATAN
        $rows[] = ['', 'A. PENDAPATAN', ''];
        $this->specialRows['section_headers'][] = $currentRow;
        $currentRow++;

        // 1. Penjualan Rumah
        $rows[] = ['', '1. Penjualan Rumah', ''];
        $this->specialRows['group_headers'][] = $currentRow;
        $currentRow++;

        foreach ($this->data['penjualanRumahRows'] as $p) {
            $rows[] = ['  ' . $p->kode_akun, '    ' . $p->nama_akun, (float) $p->nominal];
            $currentRow++;
        }
        $rows[] = ['', '  Total Penjualan Rumah', (float) $this->data['totalPenjualanRumah']];
        $this->specialRows['subtotals'][] = $currentRow;
        $currentRow++;

        // 2. Pendapatan Iuran EM
        $rows[] = ['', '2. Pendapatan Iuran EM', (float) $this->data['totalPendapatanEm']];
        $this->specialRows['group_headers'][] = $currentRow;
        $currentRow++;

        foreach ($this->data['pendapatanEmRows'] as $p) {
            $rows[] = ['  ' . $p->kode_akun, '    ' . $p->nama_akun, (float) $p->nominal];
            $currentRow++;
        }

        // 3. Pendapatan Lain-lain
        $rows[] = ['', '3. Pendapatan Lain-lain', ''];
        $this->specialRows['group_headers'][] = $currentRow;
        $currentRow++;

        foreach ($this->data['pendapatanLainRows'] as $p) {
            $rows[] = ['  ' . $p->kode_akun, '    ' . $p->nama_akun, (float) $p->nominal];
            $currentRow++;
        }
        $rows[] = ['', '  Total Pendapatan Lain-lain', (float) $this->data['totalPendapatanLain']];
        $this->specialRows['subtotals'][] = $currentRow;
        $currentRow++;

        // TOTAL PENDAPATAN (A)
        $rows[] = ['', 'TOTAL PENDAPATAN', (float) $this->data['totalPendapatan']];
        $this->specialRows['subtotals'][] = $currentRow;
        $currentRow++;

        // Spacer
        $rows[] = ['', '', ''];
        $currentRow++;

        // B. HARGA POKOK PENJUALAN
        $rows[] = ['', 'B. HARGA POKOK PENJUALAN (HPP)', ''];
        $this->specialRows['section_headers'][] = $currentRow;
        $currentRow++;

        // 1. HPP TANAH
        $rows[] = ['', '1. HPP TANAH', (float) $this->data['totalHppTanah']];
        $this->specialRows['group_headers'][] = $currentRow;
        $currentRow++;

        foreach ($this->data['hppTanahRows'] as $h) {
            $rows[] = ['  ' . $h->kode_akun, '    ' . $h->nama_akun, (float) $h->nominal];
            $currentRow++;
        }

        // 2. HPP RUMAH
        $rows[] = ['', '2. HPP RUMAH', (float) $this->data['totalHppRumah']];
        $this->specialRows['group_headers'][] = $currentRow;
        $currentRow++;

        foreach ($this->data['hppRumahRows'] as $h) {
            $rows[] = ['  ' . $h->kode_akun, '    ' . $h->nama_akun, (float) $h->nominal];
            $currentRow++;
        }

        // Subtotal HPP
        $rows[] = ['', 'TOTAL HARGA POKOK PENJUALAN', (float) -$this->data['totalHpp']];
        $this->specialRows['subtotals'][] = $currentRow;
        $currentRow++;

        // Spacer
        $rows[] = ['', '', ''];
        $currentRow++;

        // LABA KOTOR
        $rows[] = ['', 'LABA KOTOR (GROSS PROFIT)', (float) $this->data['labaKotor']];
        $this->specialRows['gross_profit'] = $currentRow;
        $currentRow++;

        // Spacer
        $rows[] = ['', '', ''];
        $currentRow++;

        // C. BIAYA
        $rows[] = ['', 'C. BIAYA OPERASIONAL & USAHA', ''];
        $this->specialRows['section_headers'][] = $currentRow;
        $currentRow++;

        foreach ($this->data['biayaSections'] as $sec) {
            $rows[] = ['', $sec->no . '. ' . $sec->nama, (float) $sec->subtotal];
            $this->specialRows['group_headers'][] = $currentRow;
            $currentRow++;

            foreach ($sec->accounts as $acc) {
                $rows[] = ['  ' . $acc->kode_akun, '    ' . $acc->nama_akun, (float) $acc->nominal];
                $currentRow++;
            }
        }

        // Subtotal Beban
        $rows[] = ['', 'TOTAL BIAYA', (float) -$this->data['totalBeban']];
        $this->specialRows['subtotals'][] = $currentRow;
        $currentRow++;

        // Spacer
        $rows[] = ['', '', ''];
        $currentRow++;

        // LABA BERSIH
        $labaLabel = $this->data['labaBersih'] >= 0 ? 'LABA BERSIH PERIODE BERJALAN' : 'RUGI BERSIH PERIODE BERJALAN';
        $rows[] = ['', $labaLabel, (float) $this->data['labaBersih']];
        $this->specialRows['net_profit'] = $currentRow;
        $currentRow++;

        // Spacer
        $rows[] = ['', '', ''];
        $currentRow++;

        // System Footer
        $rows[] = ['Dicetak pada: ' . now()->translatedFormat('d F Y H:i:s') . ' | ABM GROUP Reporting System', '', ''];
        $this->specialRows['system_footer'] = $currentRow;

        return $rows;
    }

    public function styles(Worksheet $sheet)
    {
        $lastRow = $sheet->getHighestRow();

        // 1. KOP RESMI LAPORAN
        $sheet->mergeCells('A1:C1');
        $sheet->mergeCells('A2:C2');
        $sheet->mergeCells('A3:C3');

        $sheet->setCellValue('A1', 'ABM GROUP');
        $sheet->setCellValue('A2', 'LAPORAN LABA RUGI');

        $metaText = 'Entitas: ' . $this->data['ubsName'] . ' | Periode: ' . ($this->data['labelPeriode'] ?? '-');
        if (!empty($this->data['tanggalMulai']) && !empty($this->data['tanggalSelesai'])) {
            $metaText .= ' (' . \Carbon\Carbon::parse($this->data['tanggalMulai'])->format('d M Y') . ' s/d ' . \Carbon\Carbon::parse($this->data['tanggalSelesai'])->format('d M Y') . ')';
        }
        $sheet->setCellValue('A3', $metaText);

        $sheet->getStyle('A1:C3')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle('A1')->getFont()->setSize(12)->setBold(true)->setColor(new Color('555555'));
        $sheet->getStyle('A2')->getFont()->setSize(14)->setBold(true)->setColor(new Color('1E3A8A'));
        $sheet->getStyle('A3')->getFont()->setSize(9)->setItalic(true);

        // 2. HEADER TABEL (Row 5)
        $headerRow = $this->specialRows['table_header'] ?? 5;
        $sheet->getStyle("A{$headerRow}:C{$headerRow}")->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 10],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1E3A8A']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);

        // 3. NUMBER FORMATTING UNTUK KOLOM C (Nominal)
        $sheet->getStyle("C6:C{$lastRow}")->getNumberFormat()->setFormatCode('#,##0;(#,##0);"-"');
        $sheet->getStyle("C6:C{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet->getStyle("A6:A{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);

        // 4. SECTION HEADERS (I, II, III)
        foreach ($this->specialRows['section_headers'] ?? [] as $row) {
            $sheet->getStyle("A{$row}:C{$row}")->applyFromArray([
                'font' => ['bold' => true, 'size' => 10],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F3F4F6']],
            ]);
        }

        // 5. GROUP HEADERS (Sub-Kategori Biaya)
        foreach ($this->specialRows['group_headers'] ?? [] as $row) {
            $sheet->getStyle("A{$row}:C{$row}")->applyFromArray([
                'font' => ['bold' => true, 'color' => ['rgb' => '374151']],
            ]);
        }

        // 6. SUBTOTALS
        foreach ($this->specialRows['subtotals'] ?? [] as $row) {
            $sheet->getStyle("A{$row}:C{$row}")->applyFromArray([
                'font' => ['bold' => true],
                'borders' => [
                    'top' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '9CA3AF']],
                    'bottom' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '9CA3AF']],
                ],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F9FAFB']],
            ]);
        }

        // 7. LABA KOTOR
        if (isset($this->specialRows['gross_profit'])) {
            $gpRow = $this->specialRows['gross_profit'];
            $sheet->getStyle("A{$gpRow}:C{$gpRow}")->applyFromArray([
                'font' => ['bold' => true, 'size' => 10],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E5E7EB']],
                'borders' => [
                    'top' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => '4B5563']],
                    'bottom' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => '4B5563']],
                ],
            ]);
        }

        // 8. LABA BERSIH (Double bottom line standar akuntansi)
        if (isset($this->specialRows['net_profit'])) {
            $npRow = $this->specialRows['net_profit'];
            $sheet->getStyle("A{$npRow}:C{$npRow}")->applyFromArray([
                'font' => ['bold' => true, 'size' => 11],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F3F4F6']],
                'borders' => [
                    'top' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => '111827']],
                    'bottom' => ['borderStyle' => Border::BORDER_DOUBLE, 'color' => ['rgb' => '111827']],
                ],
            ]);
        }

        // 9. SYSTEM FOOTER
        if (isset($this->specialRows['system_footer'])) {
            $sfRow = $this->specialRows['system_footer'];
            $sheet->mergeCells("A{$sfRow}:C{$sfRow}");
            $sheet->getStyle("A{$sfRow}:C{$sfRow}")->applyFromArray([
                'font' => ['italic' => true, 'size' => 8, 'color' => ['rgb' => '6B7280']],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_RIGHT],
            ]);
        }

        // Format lebar kolom minimum
        $sheet->getColumnDimension('A')->setWidth(18);
        $sheet->getColumnDimension('B')->setWidth(45);
        $sheet->getColumnDimension('C')->setWidth(25);
    }
}
