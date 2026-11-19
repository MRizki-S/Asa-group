<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithCustomStartCell;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Color;

class AkunKeuanganExport implements FromArray, WithStyles, ShouldAutoSize, WithCustomStartCell, WithTitle
{
    protected $accounts;
    protected array $specialRows = [
        'headers_lvl0' => [],
        'headers_lvl1' => [],
        'headers_other' => [],
    ];

    public function __construct($accounts)
    {
        $this->accounts = $accounts;
    }

    public function title(): string
    {
        return 'Chart of Accounts';
    }

    public function startCell(): string
    {
        return 'A5';
    }

    public function array(): array
    {
        $rows = [];
        $currentRow = 5; // Header row in Excel

        // 1. Table Header
        $rows[] = [
            'KODE AKUN',
            'NAMA AKUN',
            'KATEGORI',
            'TIPE AKUN',
            'SALDO NORMAL',
            'POSISI LAPORAN',
            'INDUK / PARENT',
        ];
        $currentRow++;

        $totalHeader = 0;
        $totalDetail = 0;

        // 2. Data Rows
        foreach ($this->accounts as $acc) {
            $depth = $acc->depth ?? 0;
            $prefix = '';
            if ($depth > 0) {
                $prefix = str_repeat('    ', $depth) . '├─ ';
            }

            if ($acc->is_leaf) {
                $totalDetail++;
            } else {
                $totalHeader++;
                if ($depth === 0) {
                    $this->specialRows['headers_lvl0'][] = $currentRow;
                } elseif ($depth === 1) {
                    $this->specialRows['headers_lvl1'][] = $currentRow;
                } else {
                    $this->specialRows['headers_other'][] = $currentRow;
                }
            }

            $parentName = $acc->parent ? ($acc->parent->kode_akun . ' - ' . $acc->parent->nama_akun) : '-';

            $rows[] = [
                $acc->kode_akun,
                $prefix . $acc->nama_akun,
                $acc->kategori->nama ?? '-',
                $acc->is_leaf ? 'Detail (Posting)' : 'Header (Induk)',
                strtoupper($acc->kategori->normal_balance ?? '-'),
                strtoupper(str_replace('_', ' ', $acc->kategori->laporan ?? '-')),
                $parentName,
            ];
            $currentRow++;
        }

        // 3. Spacer
        $rows[] = ['', '', '', '', '', '', ''];
        $currentRow++;

        // 4. Summary Row
        $summaryRow = $currentRow;
        $rows[] = [
            'TOTAL AKUN',
            count($this->accounts) . " Akun (Header: {$totalHeader}, Detail/Posting: {$totalDetail})",
            '',
            '',
            '',
            '',
            '',
        ];
        $this->specialRows['summary'] = $summaryRow;
        $currentRow++;

        // 5. System Footer
        $rows[] = [
            'Dicetak pada: ' . now()->translatedFormat('d F Y H:i:s') . ' | ABM GROUP Accounting System',
            '',
            '',
            '',
            '',
            '',
            '',
        ];
        $this->specialRows['footer'] = $currentRow;

        return $rows;
    }

    public function styles(Worksheet $sheet)
    {
        $lastRow = $sheet->getHighestRow();

        // 1. Title Block
        $sheet->mergeCells('A1:G1');
        $sheet->mergeCells('A2:G2');
        $sheet->mergeCells('A3:G3');

        $sheet->setCellValue('A1', 'DAFTAR AKUN KEUANGAN (CHART OF ACCOUNTS)');
        $sheet->setCellValue('A2', 'PT ALVIN BHAKTI MANDIRI / ASA GROUP');
        $sheet->setCellValue('A3', 'Data per ' . now()->translatedFormat('d F Y H:i'));

        $sheet->getStyle('A1')->getFont()->setSize(16)->setBold(true)->setColor(new Color('1E3A8A'));
        $sheet->getStyle('A2')->getFont()->setSize(12)->setBold(true)->setColor(new Color('4B5563'));
        $sheet->getStyle('A3')->getFont()->setSize(10)->setItalic(true)->setColor(new Color('6B7280'));

        $sheet->getStyle('A1:A3')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);

        // 2. Table Header (Row 5)
        $sheet->getStyle('A5:G5')->applyFromArray([
            'font' => [
                'bold' => true,
                'color' => ['rgb' => 'FFFFFF'],
                'size' => 10,
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '1E3A8A'], // Deep Blue Navy
            ],
            'alignment' => [
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
        ]);
        $sheet->getStyle('A5')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle('C5:G5')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        // Set row height for header
        $sheet->getRowDimension(5)->setRowHeight(26);

        // 3. Highlight Special Rows
        // Level 0 Headers (1000, 2000, 3000, 4000, 5000, 6000)
        foreach ($this->specialRows['headers_lvl0'] as $r) {
            $sheet->getStyle("A{$r}:G{$r}")->applyFromArray([
                'font' => [
                    'bold' => true,
                    'color' => ['rgb' => '1E3A8A'],
                ],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => 'DBEAFE'], // Soft blue accent
                ],
            ]);
        }

        // Level 1 Headers (1100, 1200, 2100, 2200, etc.)
        foreach ($this->specialRows['headers_lvl1'] as $r) {
            $sheet->getStyle("A{$r}:G{$r}")->applyFromArray([
                'font' => [
                    'bold' => true,
                    'color' => ['rgb' => '1F2937'],
                ],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => 'F3F4F6'], // Soft gray
                ],
            ]);
        }

        // Sub Headers (1101, 1102, etc.)
        foreach ($this->specialRows['headers_other'] as $r) {
            $sheet->getStyle("A{$r}:G{$r}")->applyFromArray([
                'font' => [
                    'bold' => true,
                ],
            ]);
        }

        // Alignments for data rows (A6:G{lastRow - 2})
        $dataEndRow = isset($this->specialRows['summary']) ? ($this->specialRows['summary'] - 2) : ($lastRow - 2);
        if ($dataEndRow >= 6) {
            $sheet->getStyle("A6:A{$dataEndRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("C6:F{$dataEndRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

            // Thin border for entire table
            $sheet->getStyle("A5:G{$dataEndRow}")->applyFromArray([
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                        'color' => ['rgb' => 'E5E7EB'],
                    ],
                    'outline' => [
                        'borderStyle' => Border::BORDER_MEDIUM,
                        'color' => ['rgb' => '1E3A8A'],
                    ],
                ],
            ]);
        }

        // Summary Row
        if (isset($this->specialRows['summary'])) {
            $sr = $this->specialRows['summary'];
            $sheet->mergeCells("B{$sr}:G{$sr}");
            $sheet->getStyle("A{$sr}:G{$sr}")->applyFromArray([
                'font' => [
                    'bold' => true,
                    'color' => ['rgb' => '111827'],
                ],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => 'E5E7EB'],
                ],
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                        'color' => ['rgb' => '9CA3AF'],
                    ],
                ],
            ]);
        }

        // Footer
        if (isset($this->specialRows['footer'])) {
            $fr = $this->specialRows['footer'];
            $sheet->mergeCells("A{$fr}:G{$fr}");
            $sheet->getStyle("A{$fr}")->applyFromArray([
                'font' => [
                    'italic' => true,
                    'size' => 9,
                    'color' => ['rgb' => '9CA3AF'],
                ],
            ]);
        }

        // Column width hints
        $sheet->getColumnDimension('A')->setWidth(16);
        $sheet->getColumnDimension('B')->setWidth(46);
        $sheet->getColumnDimension('C')->setWidth(24);
        $sheet->getColumnDimension('D')->setWidth(18);
        $sheet->getColumnDimension('E')->setWidth(16);
        $sheet->getColumnDimension('F')->setWidth(18);
        $sheet->getColumnDimension('G')->setWidth(35);

        return [];
    }
}
