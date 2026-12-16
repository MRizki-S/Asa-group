<?php

namespace App\Exports;

use App\Models\LegalSertifikat;
use App\Models\Ubs;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithCustomStartCell;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class LegalSertifikatTemplateExport implements WithMultipleSheets
{
    public function __construct(protected Ubs $ubs) {}

    public function sheets(): array
    {
        return [
            new LegalSertifikatTemplateDataSheet($this->ubs),
            new LegalSertifikatTemplateGuideSheet(),
        ];
    }
}

class LegalSertifikatTemplateDataSheet implements
    FromArray,
    WithHeadings,
    WithStyles,
    ShouldAutoSize,
    WithCustomStartCell,
    WithTitle,
    WithEvents
{
    public function __construct(protected Ubs $ubs) {}

    public function title(): string
    {
        return 'Template Import';
    }

    public function startCell(): string
    {
        return 'A5';
    }

    public function headings(): array
    {
        return [
            'Jenis Sertifikat',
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
        return [
            [
                'Blok',
                'G-01',
                'SHGB No. 1887',
                'Agunan',
                '72 m2',
                'Belum Terjual',
                'BPR WILIS',
                'Belum Ditebus',
            ],
            [
                'Lain-lain',
                'Kavling Sisa',
                'SHGB No. 1888',
                'Ready',
                '21 m2',
                'Tidak Dijual',
                'Brangkas Resmi (Owner)',
                'Belum Diambil',
            ],
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        $sheet->mergeCells('A1:H1');
        $sheet->setCellValue('A1', 'TEMPLATE IMPORT SIRKULASI & POSISI SERTIFIKAT');

        $sheet->setCellValue('A2', 'ID Perumahan (Jangan Diubah):');
        $sheet->setCellValue('B2', $this->ubs->id);
        $sheet->setCellValue('C2', 'Perumahan:');
        $sheet->mergeCells('D2:H2');
        $sheet->setCellValue('D2', $this->ubs->nama_ubs . ' (' . $this->ubs->kode_ubs . ')');

        $sheet->mergeCells('A3:H3');
        $sheet->setCellValue(
            'A3',
            'Catatan: Baris 6-7 adalah contoh pengisian (silakan ganti/hapus). Nomor HGB / NIBEL tidak boleh duplikat.'
        );

        $sheet->getStyle('A1')->getFont()->setSize(13)->setBold(true);
        $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $sheet->getStyle('A2:H2')->getFont()->setBold(true);
        $sheet->getStyle('B2')->applyFromArray([
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'DCFCE7']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);
        $sheet->getStyle('D2')->applyFromArray([
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'DCFCE7']],
        ]);
        $sheet->getStyle('A3')->getFont()->setSize(9)->setItalic(true);

        $sheet->getStyle('A5:H5')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1B4D3E']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(5)->setRowHeight(24);

        $sheet->getStyle('A5:H7')
            ->getBorders()
            ->getAllBorders()
            ->setBorderStyle(Border::BORDER_THIN);

        return [];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();

                $this->applyDropdown($sheet, 'A', array_values(LegalSertifikat::JENIS_LABELS));
                $this->applyDropdown($sheet, 'D', array_values(LegalSertifikat::STATUS_SERTIF_LABELS));
                $this->applyDropdown($sheet, 'F', array_values(LegalSertifikat::PENJUALAN_LABELS));

                $tebusAmbilOptions = array_values(array_unique(array_merge(
                    array_values(LegalSertifikat::TEBUS_LABELS),
                    array_values(LegalSertifikat::PENGAMBILAN_LABELS)
                )));
                $this->applyDropdown($sheet, 'H', $tebusAmbilOptions);
            },
        ];
    }

    /**
     * @param  array<int, string>  $options
     */
    private function applyDropdown(Worksheet $sheet, string $column, array $options): void
    {
        $formula = '"' . implode(',', $options) . '"';

        for ($row = 6; $row <= 500; $row++) {
            $validation = $sheet->getCell("{$column}{$row}")->getDataValidation();
            $validation->setType(DataValidation::TYPE_LIST);
            $validation->setErrorStyle(DataValidation::STYLE_INFORMATION);
            $validation->setAllowBlank(true);
            $validation->setShowInputMessage(true);
            $validation->setShowErrorMessage(true);
            $validation->setShowDropDown(true);
            $validation->setFormula1($formula);
        }
    }
}

class LegalSertifikatTemplateGuideSheet implements FromArray, WithHeadings, WithStyles, ShouldAutoSize, WithTitle
{
    public function title(): string
    {
        return 'Panduan Pengisian';
    }

    public function headings(): array
    {
        return [
            'Kolom',
            'Wajib?',
            'Pilihan Nilai / Format Valid',
            'Keterangan',
        ];
    }

    public function array(): array
    {
        return [
            [
                'Jenis Sertifikat',
                'Ya',
                implode(', ', LegalSertifikat::JENIS_LABELS),
                'Pilih Blok untuk sertifikat unit/blok, atau Lain-lain untuk kavling sisa / fasum.',
            ],
            [
                'Blok / Nama Sertifikat',
                'Ya',
                'Teks bebas (mis. G-01, G-01 (2), Kavling Sisa, Fasum)',
                'Nama jenis Lain-lain diperbolehkan sama antar baris.',
            ],
            [
                'Nomor HGB / NIBEL',
                'Opsional (Unik)',
                'Teks bebas (mis. SHGB No. 1887)',
                'Jika diisi, Nomor HGB / NIBEL tidak boleh sama dengan data lain.',
            ],
            [
                'Status Sertip',
                'Ya',
                implode(', ', LegalSertifikat::STATUS_SERTIF_LABELS),
                'Status utama posisi sertifikat saat ini.',
            ],
            [
                'Luas Bidang',
                'Opsional',
                'Teks bebas (mis. 72 m2)',
                'Bisa diisi angka beserta satuan luas.',
            ],
            [
                'Status Penjualan',
                'Opsional',
                implode(', ', LegalSertifikat::PENJUALAN_LABELS),
                'Status penjualan unit/bidang (boleh dikosongkan, misalnya saat Proses BPN).',
            ],
            [
                'Keterangan',
                'Opsional',
                'Teks bebas (mis. BPR WILIS, Brangkas Resmi (Owner))',
                'Lokasi fisik / catatan tambahan.',
            ],
            [
                'Status Tebus / Ambil',
                'Opsional',
                'Untuk Agunan / Proses BPN: ' . implode(', ', LegalSertifikat::TEBUS_LABELS)
                    . ' | Untuk Ready: ' . implode(', ', LegalSertifikat::PENGAMBILAN_LABELS),
                'Sistem otomatis memetakan ke Status Tebus atau Status Pengambilan sesuai Status Sertip.',
            ],
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        $lastRow = $sheet->getHighestRow();
        $sheet->getStyle('A1:D1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1B4D3E']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);
        $sheet->getStyle("A1:D{$lastRow}")
            ->getBorders()
            ->getAllBorders()
            ->setBorderStyle(Border::BORDER_THIN);

        return [];
    }
}
