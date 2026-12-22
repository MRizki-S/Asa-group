<?php

namespace App\Exports;

use App\Models\LegalSertifikat;
use App\Models\Ubs;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithCustomStartCell;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class LegalSertifikatExport implements FromArray, WithHeadings, WithStyles, ShouldAutoSize, WithCustomStartCell
{
    /**
     * @param  Collection<int, LegalSertifikat>  $sertifikats
     * @param  array{total: int, ready: int, agunan: int, proses_bpn: int, belum_proses_bpn: int}  $summary
     * @param  array<string, string>  $activeFilters
     */
    public function __construct(
        protected Collection $sertifikats,
        protected Ubs $ubs,
        protected array $summary,
        protected array $activeFilters = []
    ) {}

    public function startCell(): string
    {
        return 'A6';
    }

    public function headings(): array
    {
        return [
            'No',
            'Jenis',
            'Blok / Nama Sertifikat',
            'Nomor HGB / NIBEL',
            'Status Sertip',
            'Luas Bidang',
            'Status Penjualan',
            'Keterangan',
            'Status Tebus / Ambil',
        ];
    }

    public function array(): array
    {
        $rows = [];

        foreach ($this->sertifikats as $index => $item) {
            $rows[] = [
                $index + 1,
                $item->jenis_label,
                $item->nama_sertifikat,
                $item->nomor_hgb_nibel ?: '-',
                $item->status_sertif_label,
                $item->luas_bidang ?: '-',
                $item->status_penjualan_label ?: '-',
                $item->keterangan ?: '-',
                $item->status_tebus_ambil_label ?: '-',
            ];
        }

        return $rows;
    }

    public function styles(Worksheet $sheet): array
    {
        $lastRow = max($sheet->getHighestRow(), 6);
        $lastColumn = 'I';

        // Judul & Ringkasan
        $sheet->mergeCells("A1:{$lastColumn}1");
        $sheet->mergeCells("A2:{$lastColumn}2");
        $sheet->mergeCells("A3:{$lastColumn}3");
        $sheet->mergeCells("A4:{$lastColumn}4");

        $sheet->setCellValue('A1', 'DAFTAR SIRKULASI & POSISI SERTIFIKAT');
        $sheet->setCellValue('A2', 'Perumahan: ' . $this->ubs->nama_ubs . ' (' . $this->ubs->kode_ubs . ')');
        $sheet->setCellValue(
            'A3',
            sprintf(
                'Total Data: %d | Ready: %d | Agunan: %d | Proses BPN: %d | Belum Proses BPN: %d',
                $this->summary['total'] ?? $this->sertifikats->count(),
                $this->summary['ready'] ?? 0,
                $this->summary['agunan'] ?? 0,
                $this->summary['proses_bpn'] ?? 0,
                $this->summary['belum_proses_bpn'] ?? 0
            )
        );

        $subTitle = 'Dicetak pada: ' . now()->format('d-m-Y H:i');
        if (! empty($this->activeFilters)) {
            $filterParts = [];
            foreach ($this->activeFilters as $label => $value) {
                $filterParts[] = "{$label}: {$value}";
            }
            $subTitle .= ' | Filter -> ' . implode(', ', $filterParts);
        }
        $sheet->setCellValue('A4', $subTitle);

        $sheet->getStyle('A1:A4')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle('A1')->getFont()->setSize(14)->setBold(true);
        $sheet->getStyle('A2')->getFont()->setSize(11)->setBold(true);
        $sheet->getStyle('A3')->getFont()->setSize(10)->setBold(true);
        $sheet->getStyle('A4')->getFont()->setSize(9)->setItalic(true);

        // Header Tabel
        $sheet->getStyle("A6:{$lastColumn}6")->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1B4D3E']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(6)->setRowHeight(24);

        if ($lastRow >= 7) {
            for ($row = 7; $row <= $lastRow; $row++) {
                if ($row % 2 === 0) {
                    $sheet->getStyle("A{$row}:{$lastColumn}{$row}")
                        ->getFill()
                        ->setFillType(Fill::FILL_SOLID)
                        ->getStartColor()
                        ->setRGB('F8FAFC');
                }
            }

            $statusSertifColors = [
                LegalSertifikat::STATUS_READY => ['font' => '15803D', 'fill' => 'DCFCE7'],
                LegalSertifikat::STATUS_AGUNAN => ['font' => 'B45309', 'fill' => 'FEF9C3'],
            ];

            $statusTebusColors = [
                LegalSertifikat::TEBUS_BELUM_DITEBUS => ['font' => 'B91C1C', 'fill' => 'FEE2E2'],
                LegalSertifikat::TEBUS_PROSES_TEBUS => ['font' => '1D4ED8', 'fill' => 'DBEAFE'],
                LegalSertifikat::TEBUS_SUDAH_DITEBUS => ['font' => '15803D', 'fill' => 'DCFCE7'],
            ];

            $applyBadgeStyle = static function (string $cell, array $palette) use ($sheet): void {
                $sheet->getStyle($cell)->applyFromArray([
                    'font' => [
                        'bold' => true,
                        'color' => ['rgb' => $palette['font']],
                    ],
                    'fill' => [
                        'fillType' => Fill::FILL_SOLID,
                        'startColor' => ['rgb' => $palette['fill']],
                    ],
                ]);
            };

            foreach ($this->sertifikats->values() as $index => $item) {
                $row = 7 + $index;

                if (isset($statusSertifColors[$item->status_sertif])) {
                    $applyBadgeStyle("E{$row}", $statusSertifColors[$item->status_sertif]);
                }

                if ($item->status_sertif !== LegalSertifikat::STATUS_READY && isset($statusTebusColors[$item->status_tebus])) {
                    $applyBadgeStyle("I{$row}", $statusTebusColors[$item->status_tebus]);
                }
            }

            $sheet->getStyle("A7:B{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("E7:F{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("I7:I{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        }

        $sheet->getStyle("A6:{$lastColumn}{$lastRow}")
            ->getBorders()
            ->getAllBorders()
            ->setBorderStyle(Border::BORDER_THIN);

        return [];
    }
}
