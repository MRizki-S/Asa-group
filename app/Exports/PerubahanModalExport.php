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

class PerubahanModalExport implements FromArray, WithStyles, ShouldAutoSize, WithCustomStartCell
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
        $rows[] = ['KODE', 'KETERANGAN AKUN EKUITAS', 'JUMLAH (RP)'];
        $this->specialRows['table_header'] = $currentRow;
        $currentRow++;

        // Modal Awal
        $labelAwal = 'Modal Awal Pemilik';
        if (!empty($this->data['tanggalMulai'])) {
            $labelAwal .= ' (per ' . \Carbon\Carbon::parse($this->data['tanggalMulai'])->format('d M Y') . ')';
        }
        $rows[] = ['3100', $labelAwal, (float) $this->data['modalAwal']];
        $this->specialRows['modal_awal'] = $currentRow;
        $currentRow++;

        // Spacer
        $rows[] = ['', '', ''];
        $currentRow++;

        // Section: Penambahan / (Pengurangan) Modal
        $rows[] = ['', 'Penambahan / (Pengurangan) Modal:', ''];
        $this->specialRows['section_header'] = $currentRow;
        $currentRow++;

        // 1. Setoran Modal
        $rows[] = ['3100', '   • Setoran Modal Tambahan Pemilik', (float) $this->data['setoranModal']];
        $currentRow++;

        // 2. Laba / Rugi Bersih
        $labelLaba = $this->data['labaBersih'] >= 0 ? '   • Laba Bersih Periode Berjalan' : '   • Rugi Bersih Periode Berjalan';
        $rows[] = ['-', $labelLaba, (float) $this->data['labaBersih']];
        $currentRow++;

        // 3. Penarikan Prive
        $rows[] = ['3200', '   • Penarikan Prive Pemilik (Keperluan Pribadi)', (float) -$this->data['prive']];
        $currentRow++;

        // Subtotal: Perubahan Modal Bersih
        $labelSubtotal = $this->data['perubahanModalBersih'] >= 0 
            ? 'Kenaikan Modal Bersih Periode Berjalan' 
            : 'Penurunan Modal Bersih Periode Berjalan';
        $rows[] = ['', $labelSubtotal, (float) $this->data['perubahanModalBersih']];
        $this->specialRows['subtotal'] = $currentRow;
        $currentRow++;

        // Spacer
        $rows[] = ['', '', ''];
        $currentRow++;

        // Modal Akhir
        $labelAkhir = 'MODAL AKHIR PEMILIK';
        if (!empty($this->data['tanggalSelesai'])) {
            $labelAkhir .= ' (per ' . \Carbon\Carbon::parse($this->data['tanggalSelesai'])->format('d M Y') . ')';
        }
        $rows[] = ['3100', $labelAkhir, (float) $this->data['modalAkhir']];
        $this->specialRows['modal_akhir'] = $currentRow;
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

        // 1. KOP RESMI LAPORAN (Rows 1-3)
        $sheet->mergeCells('A1:C1');
        $sheet->mergeCells('A2:C2');
        $sheet->mergeCells('A3:C3');

        $sheet->setCellValue('A1', 'ABM GROUP');
        $sheet->setCellValue('A2', 'LAPORAN PERUBAHAN MODAL');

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

        // 4. MODAL AWAL ROW
        if (isset($this->specialRows['modal_awal'])) {
            $maRow = $this->specialRows['modal_awal'];
            $sheet->getStyle("A{$maRow}:C{$maRow}")->applyFromArray([
                'font' => ['bold' => true, 'size' => 10],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F9FAFB']],
                'borders' => [
                    'top' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'D1D5DB']],
                    'bottom' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'D1D5DB']],
                ],
            ]);
        }

        // 5. SECTION HEADER
        if (isset($this->specialRows['section_header'])) {
            $shRow = $this->specialRows['section_header'];
            $sheet->getStyle("A{$shRow}:C{$shRow}")->applyFromArray([
                'font' => ['bold' => true, 'color' => ['rgb' => '374151']],
            ]);
        }

        // 6. SUBTOTAL
        if (isset($this->specialRows['subtotal'])) {
            $subRow = $this->specialRows['subtotal'];
            $sheet->getStyle("A{$subRow}:C{$subRow}")->applyFromArray([
                'font' => ['bold' => true],
                'borders' => [
                    'top' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '9CA3AF']],
                    'bottom' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '9CA3AF']],
                ],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F9FAFB']],
            ]);
        }

        // 7. MODAL AKHIR ROW (Double bottom line standar akuntansi)
        if (isset($this->specialRows['modal_akhir'])) {
            $makRow = $this->specialRows['modal_akhir'];
            $sheet->getStyle("A{$makRow}:C{$makRow}")->applyFromArray([
                'font' => ['bold' => true, 'size' => 11],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F3F4F6']],
                'borders' => [
                    'top' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => '111827']],
                    'bottom' => ['borderStyle' => Border::BORDER_DOUBLE, 'color' => ['rgb' => '111827']],
                ],
            ]);
        }

        // 8. SYSTEM FOOTER
        if (isset($this->specialRows['system_footer'])) {
            $sfRow = $this->specialRows['system_footer'];
            $sheet->mergeCells("A{$sfRow}:C{$sfRow}");
            $sheet->getStyle("A{$sfRow}:C{$sfRow}")->applyFromArray([
                'font' => ['italic' => true, 'size' => 8, 'color' => ['rgb' => '6B7280']],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_RIGHT],
            ]);
        }

        // Format lebar kolom
        $sheet->getColumnDimension('A')->setWidth(15);
        $sheet->getColumnDimension('B')->setWidth(50);
        $sheet->getColumnDimension('C')->setWidth(25);
    }
}
