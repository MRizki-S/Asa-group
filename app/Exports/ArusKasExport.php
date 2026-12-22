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

class ArusKasExport implements FromArray, WithStyles, ShouldAutoSize, WithCustomStartCell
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
        $rows[] = ['URAIAN ARUS KAS (METODE LANGSUNG)', 'RINCIAN (RP)', 'ARUS KAS BERSIH (RP)'];
        $this->specialRows['table_header'] = $currentRow;
        $currentRow++;

        // ==========================================
        // 1. AKTIVITAS OPERASIONAL
        // ==========================================
        $rows[] = ['I. ARUS KAS DARI AKTIVITAS OPERASIONAL', '', ''];
        $this->specialRows['section_headers'][] = $currentRow;
        $currentRow++;

        // A. Penerimaan Kas Operasi
        $rows[] = ['  Arus Kas Masuk (Penerimaan):', '', ''];
        $this->specialRows['sub_headers'][] = $currentRow;
        $currentRow++;

        if (!empty($this->data['opMasuk'])) {
            foreach ($this->data['opMasuk'] as $m) {
                $rows[] = ['    • ' . $m['nama'], (float) $m['nominal'], ''];
                $currentRow++;
            }
        } else {
            $rows[] = ['    (Tidak ada arus kas masuk)', 0, ''];
            $currentRow++;
        }

        $rows[] = ['  Total Penerimaan Kas Operasi', (float) $this->data['totOpM'], ''];
        $this->specialRows['sub_totals'][] = $currentRow;
        $currentRow++;

        // B. Pengeluaran Kas Operasi
        $rows[] = ['  Arus Kas Keluar (Pengeluaran):', '', ''];
        $this->specialRows['sub_headers'][] = $currentRow;
        $currentRow++;

        if (!empty($this->data['opKeluar'])) {
            foreach ($this->data['opKeluar'] as $k) {
                $rows[] = ['    • ' . $k['nama'], (float) -$k['nominal'], ''];
                $currentRow++;
            }
        } else {
            $rows[] = ['    (Tidak ada arus kas keluar)', 0, ''];
            $currentRow++;
        }

        $rows[] = ['  Total Pengeluaran Kas Operasi', (float) -$this->data['totOpK'], ''];
        $this->specialRows['sub_totals'][] = $currentRow;
        $currentRow++;

        // Net Operasi
        $rows[] = ['ARUS KAS BERSIH DARI AKTIVITAS OPERASIONAL', '', (float) $this->data['netOp']];
        $this->specialRows['net_sections'][] = $currentRow;
        $currentRow++;

        // Spacer
        $rows[] = ['', '', ''];
        $currentRow++;

        // ==========================================
        // 2. AKTIVITAS INVESTASI
        // ==========================================
        $rows[] = ['II. ARUS KAS DARI AKTIVITAS INVESTASI', '', ''];
        $this->specialRows['section_headers'][] = $currentRow;
        $currentRow++;

        // Penerimaan
        if (!empty($this->data['invMasuk'])) {
            $rows[] = ['  Arus Kas Masuk (Penerimaan):', '', ''];
            $this->specialRows['sub_headers'][] = $currentRow;
            $currentRow++;
            foreach ($this->data['invMasuk'] as $m) {
                $rows[] = ['    • ' . $m['nama'], (float) $m['nominal'], ''];
                $currentRow++;
            }
        }

        // Pengeluaran
        if (!empty($this->data['invKeluar'])) {
            $rows[] = ['  Arus Kas Keluar (Pengeluaran):', '', ''];
            $this->specialRows['sub_headers'][] = $currentRow;
            $currentRow++;
            foreach ($this->data['invKeluar'] as $k) {
                $rows[] = ['    • ' . $k['nama'], (float) -$k['nominal'], ''];
                $currentRow++;
            }
        }

        if (empty($this->data['invMasuk']) && empty($this->data['invKeluar'])) {
            $rows[] = ['  (Tidak ada mutasi kas untuk aset tetap/investasi)', 0, ''];
            $currentRow++;
        }

        // Net Investasi
        $rows[] = ['ARUS KAS BERSIH DARI AKTIVITAS INVESTASI', '', (float) $this->data['netInv']];
        $this->specialRows['net_sections'][] = $currentRow;
        $currentRow++;

        // Spacer
        $rows[] = ['', '', ''];
        $currentRow++;

        // ==========================================
        // 3. AKTIVITAS PENDANAAN
        // ==========================================
        $rows[] = ['III. ARUS KAS DARI AKTIVITAS PENDANAAN', '', ''];
        $this->specialRows['section_headers'][] = $currentRow;
        $currentRow++;

        // Penerimaan
        if (!empty($this->data['penMasuk'])) {
            $rows[] = ['  Arus Kas Masuk (Penerimaan Modal/Pinjaman):', '', ''];
            $this->specialRows['sub_headers'][] = $currentRow;
            $currentRow++;
            foreach ($this->data['penMasuk'] as $m) {
                $rows[] = ['    • ' . $m['nama'], (float) $m['nominal'], ''];
                $currentRow++;
            }
        }

        // Pengeluaran
        if (!empty($this->data['penKeluar'])) {
            $rows[] = ['  Arus Kas Keluar (Cicilan Pinjaman / Prive):', '', ''];
            $this->specialRows['sub_headers'][] = $currentRow;
            $currentRow++;
            foreach ($this->data['penKeluar'] as $k) {
                $rows[] = ['    • ' . $k['nama'], (float) -$k['nominal'], ''];
                $currentRow++;
            }
        }

        if (empty($this->data['penMasuk']) && empty($this->data['penKeluar'])) {
            $rows[] = ['  (Tidak ada mutasi kas pendanaan)', 0, ''];
            $currentRow++;
        }

        // Net Pendanaan
        $rows[] = ['ARUS KAS BERSIH DARI AKTIVITAS PENDANAAN', '', (float) $this->data['netPen']];
        $this->specialRows['net_sections'][] = $currentRow;
        $currentRow++;

        // Spacer
        $rows[] = ['', '', ''];
        $currentRow++;

        // ==========================================
        // 4. SUMMARY KAS
        // ==========================================
        $kenaikanLabel = $this->data['perubahanKasBersih'] >= 0
            ? 'KENAIKAN BERSIH KAS & SETARA KAS'
            : 'PENURUNAN BERSIH KAS & SETARA KAS';
        $rows[] = [$kenaikanLabel, '', (float) $this->data['perubahanKasBersih']];
        $this->specialRows['net_change'] = $currentRow;
        $currentRow++;

        $rows[] = ['SALDO AWAL KAS & SETARA KAS', '', (float) $this->data['saldoAwalKas']];
        $this->specialRows['beginning_cash'] = $currentRow;
        $currentRow++;

        $rows[] = ['SALDO AKHIR KAS & SETARA KAS (PERIODE BERJALAN)', '', (float) $this->data['saldoAkhirKas']];
        $this->specialRows['ending_cash'] = $currentRow;
        $currentRow++;

        // Spacer
        $rows[] = ['', '', ''];
        $currentRow++;

        // ==========================================
        // 5. REKONSILIASI DENGAN NERACA
        // ==========================================
        $statusRekon = $this->data['isMatched']
            ? '[ ✓ RECONCILED ] SALDO KAS SESUAI 100% DENGAN LAPORAN NERACA (SELISIH RP 0)'
            : '[ ! UNRECONCILED ] SELISIH DENGAN NERACA SEBESAR RP ' . number_format(abs($this->data['selisih']), 0, ',', '.');
        $rows[] = [$statusRekon, '', ''];
        $this->specialRows['recon_badge'] = $currentRow;
        $currentRow++;

        $rows[] = ['Rincian Kas & Bank di Laporan Neraca Saldo Akhir:', '', ''];
        $this->specialRows['sub_headers'][] = $currentRow;
        $currentRow++;

        foreach ($this->data['rincianKasBank'] as $kb) {
            $rows[] = ['  • ' . $kb['kode_akun'] . ' - ' . $kb['nama_akun'], (float) $kb['saldo'], ''];
            $currentRow++;
        }

        $rows[] = ['Total Kas & Bank di Neraca', '', (float) $this->data['saldoNeraca']];
        $this->specialRows['sub_totals'][] = $currentRow;
        $currentRow++;

        $rows[] = ['Selisih Arus Kas vs Neraca', '', (float) $this->data['selisih']];
        $this->specialRows['diff_row'] = $currentRow;
        $currentRow++;

        // Spacer
        $rows[] = ['', '', ''];
        $currentRow++;

        // ==========================================
        // 6. SYSTEM FOOTER (NO SIGNATURES)
        // ==========================================
        $rows[] = ['Dicetak pada: ' . now()->translatedFormat('d F Y H:i:s') . ' | ABM GROUP Reporting System', '', ''];
        $this->specialRows['system_footer'] = $currentRow;

        return $rows;
    }

    public function styles(Worksheet $sheet)
    {
        $lastRow = $sheet->getHighestRow();

        // 1. KOP LAPORAN RESMI
        $sheet->mergeCells('A1:C1');
        $sheet->mergeCells('A2:C2');
        $sheet->mergeCells('A3:C3');

        $sheet->setCellValue('A1', 'ABM GROUP');
        $sheet->setCellValue('A2', 'LAPORAN ARUS KAS (CASH FLOW STATEMENT)');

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

        // 3. NUMBER FORMATTING UNTUK KOLOM B & C
        $sheet->getStyle("B6:C{$lastRow}")->getNumberFormat()->setFormatCode('#,##0;(#,##0);"-"');
        $sheet->getStyle("B6:C{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet->getStyle("A6:A{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);

        // 4. SECTION HEADERS (I, II, III)
        foreach ($this->specialRows['section_headers'] ?? [] as $row) {
            $sheet->getStyle("A{$row}:C{$row}")->applyFromArray([
                'font' => ['bold' => true, 'size' => 10, 'color' => ['rgb' => '1E3A8A']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'EEF2FF']],
            ]);
        }

        // 5. SUB HEADERS
        foreach ($this->specialRows['sub_headers'] ?? [] as $row) {
            $sheet->getStyle("A{$row}:C{$row}")->applyFromArray([
                'font' => ['bold' => true, 'color' => ['rgb' => '4B5563'], 'size' => 9],
            ]);
        }

        // 6. SUB TOTALS
        foreach ($this->specialRows['sub_totals'] ?? [] as $row) {
            $sheet->getStyle("A{$row}:C{$row}")->applyFromArray([
                'font' => ['bold' => true, 'size' => 9.5],
                'borders' => [
                    'top' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'D1D5DB']],
                    'bottom' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'D1D5DB']],
                ],
            ]);
        }

        // 7. NET SECTIONS (Operasi, Investasi, Pendanaan)
        foreach ($this->specialRows['net_sections'] ?? [] as $row) {
            $sheet->getStyle("A{$row}:C{$row}")->applyFromArray([
                'font' => ['bold' => true, 'size' => 10],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F3F4F6']],
                'borders' => [
                    'top' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => '6B7280']],
                    'bottom' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => '6B7280']],
                ],
            ]);
        }

        // 8. SUMMARY KAS (Kenaikan Kas, Saldo Awal, Saldo Akhir)
        if (isset($this->specialRows['net_change'])) {
            $r = $this->specialRows['net_change'];
            $sheet->getStyle("A{$r}:C{$r}")->applyFromArray([
                'font' => ['bold' => true, 'size' => 10],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E0F2FE']],
            ]);
        }

        if (isset($this->specialRows['beginning_cash'])) {
            $r = $this->specialRows['beginning_cash'];
            $sheet->getStyle("A{$r}:C{$r}")->applyFromArray([
                'font' => ['bold' => true, 'size' => 10],
            ]);
        }

        // SALDO AKHIR KAS (Double bottom line standar akuntansi)
        if (isset($this->specialRows['ending_cash'])) {
            $r = $this->specialRows['ending_cash'];
            $sheet->getStyle("A{$r}:C{$r}")->applyFromArray([
                'font' => ['bold' => true, 'size' => 11, 'color' => ['rgb' => '065F46']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'D1FAE5']],
                'borders' => [
                    'top' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => '059669']],
                    'bottom' => ['borderStyle' => Border::BORDER_DOUBLE, 'color' => ['rgb' => '059669']],
                ],
            ]);
        }

        // 9. RECONCILIATION BADGE
        if (isset($this->specialRows['recon_badge'])) {
            $r = $this->specialRows['recon_badge'];
            $sheet->mergeCells("A{$r}:C{$r}");
            $sheet->getStyle("A{$r}:C{$r}")->applyFromArray([
                'font' => ['bold' => true, 'size' => 9.5, 'color' => $this->data['isMatched'] ? ['rgb' => '065F46'] : ['rgb' => '991B1B']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => $this->data['isMatched'] ? ['rgb' => 'ECFDF5'] : ['rgb' => 'FEF2F2']],
                'borders' => [
                    'outline' => ['borderStyle' => Border::BORDER_THIN, 'color' => $this->data['isMatched'] ? ['rgb' => 'A7F3D0'] : ['rgb' => 'FECACA']],
                ],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            ]);
        }

        // 10. SYSTEM FOOTER
        if (isset($this->specialRows['system_footer'])) {
            $sfRow = $this->specialRows['system_footer'];
            $sheet->mergeCells("A{$sfRow}:C{$sfRow}");
            $sheet->getStyle("A{$sfRow}:C{$sfRow}")->applyFromArray([
                'font' => ['italic' => true, 'size' => 8, 'color' => ['rgb' => '6B7280']],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_RIGHT],
            ]);
        }

        // Format lebar kolom
        $sheet->getColumnDimension('A')->setWidth(50);
        $sheet->getColumnDimension('B')->setWidth(22);
        $sheet->getColumnDimension('C')->setWidth(26);
    }
}
