<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithCustomStartCell;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class LaporanJurnalExport implements FromArray, WithHeadings, WithStyles, ShouldAutoSize, WithCustomStartCell
{
    protected $rows, $totalDebit, $totalKredit, $filters, $periode, $ubsName;

    public function __construct($rows, $totalDebit, $totalKredit, $filters, $periode, $ubsName = 'HUB')
    {
        $this->rows = $rows;
        $this->totalDebit = $totalDebit;
        $this->totalKredit = $totalKredit;
        $this->filters = $filters;
        $this->periode = $periode;
        $this->ubsName = $ubsName;
    }

    public function startCell(): string
    {
        return 'A4'; // Data dimulai dari baris 4, baris 1-3 untuk judul
    }

    public function headings(): array
    {
        return ['Tanggal', 'No. Jurnal', 'Tipe', 'Kode Akun', 'Nama Akun', 'Debit', 'Kredit', 'Keterangan'];
    }

    public function array(): array
    {
        $data = [];
        $lastJurnalId = null;
        $isHub = $this->ubsName === 'HUB';

        foreach ($this->rows as $row) {
            $tanggalVal = '';
            $noJurnalVal = '';
            $jenisVal = '';
            if ($row->jurnal_id !== $lastJurnalId) {
                $tanggalVal = $row->tanggal->format('d-m-Y');
                if ($isHub) {
                    $tanggalVal .= "\n/ " . $row->ubs_abbr;
                }
                
                $noJurnalVal = $row->nomor_jurnal;
                $jenisVal = ucfirst($row->jenis_jurnal);
            }

            $data[] = [
                $tanggalVal,
                $noJurnalVal,
                $jenisVal,
                $row->kode_akun,
                $row->nama_akun,
                $row->debit > 0 ? $row->debit : 0,
                $row->kredit > 0 ? $row->kredit : 0,
                $row->jurnal_id !== $lastJurnalId ? $row->keterangan : '',
            ];
            $lastJurnalId = $row->jurnal_id;
        }

        $data[] = ['', '', '', '', 'TOTAL', $this->totalDebit, $this->totalKredit, $this->totalDebit == $this->totalKredit ? 'SEIMBANG' : 'TIDAK SEIMBANG'];
        $data[] = ['', '', '', '', '', '', '', ''];
        $data[] = ['Dicetak pada: ' . now()->translatedFormat('d F Y H:i:s') . ' | ABM GROUP Reporting System', '', '', '', '', '', '', ''];
        return $data;
    }

    public function styles(Worksheet $sheet)
    {
        // 1. Tambahkan Judul Laporan
        $sheet->mergeCells('A1:H1');
        $sheet->setCellValue('A1', 'LAPORAN JURNAL (' . $this->ubsName . ')');

        // 2. Tambahkan Info Periode/Filter
        $sheet->mergeCells('A2:H2');
        $subTitle = "Periode: " . ($this->periode->nama_periode ?? '-');
        if (!empty($this->filters['tanggalStart'])) {
            $subTitle = "Tanggal: " . $this->filters['tanggalStart'] . " s/d " . ($this->filters['tanggalEnd'] ?? 'Sekarang');
        }
        if (!empty($this->filters['jenis_jurnal']) && $this->filters['jenis_jurnal'] !== 'all') {
            $jenisMap = [
                'umum' => 'Jurnal Umum (JU)',
                'penyesuaian' => 'Jurnal Penyesuaian (JP)',
                'saldo_awal' => 'Saldo Awal (SA)',
            ];
            $subTitle .= " | Jenis: " . ($jenisMap[$this->filters['jenis_jurnal']] ?? ucfirst($this->filters['jenis_jurnal']));
        }
        $sheet->setCellValue('A2', $subTitle);

        $lastRow = $sheet->getHighestRow();
        $totalRow = $lastRow - 2;
        $footerRow = $lastRow;

        // Styling Judul
        $sheet->getStyle('A1')->getFont()->setSize(16)->setBold(true);
        $sheet->getStyle('A1:A2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        // Styling Header Tabel (Baris 4)
        $sheet->getStyle('A4:H4')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '4F81BD']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER]
        ]);

        // Format Angka & Border untuk isi tabel
        $sheet->getStyle('A4:H' . $totalRow)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
        $sheet->getStyle('F5:G' . $totalRow)->getNumberFormat()->setFormatCode('#,##0');

        // Styling Baris Total
        $sheet->getStyle('A' . $totalRow . ':H' . $totalRow)->applyFromArray([
            'font' => ['bold' => true],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E9ECEF']]
        ]);

        // Wrap text untk Tanggal yang ada unitnya biar rapi
        if ($this->ubsName === 'HUB') {
            $sheet->getStyle('A4:A' . $totalRow)->getAlignment()->setWrapText(true);
        }

        // Mengatur kolom D dari baris 4 sampai baris terakhir agar rata kiri (Kode Akun)
        $sheet->getStyle('D4:D' . $totalRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
        $sheet->getStyle('D5:D' . $totalRow)->getNumberFormat()->setFormatCode(\PhpOffice\PhpSpreadsheet\Style\NumberFormat::FORMAT_TEXT);

        // No Jurnal & Tipe rata tengah
        $sheet->getStyle('B4:C' . $totalRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        // System Footer
        $sheet->mergeCells("A{$footerRow}:H{$footerRow}");
        $sheet->getStyle("A{$footerRow}:H{$footerRow}")->applyFromArray([
            'font' => ['italic' => true, 'size' => 8, 'color' => ['rgb' => '6B7280']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_RIGHT],
        ]);

        return [];
    }
}
