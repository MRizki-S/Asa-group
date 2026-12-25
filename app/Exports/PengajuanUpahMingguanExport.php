<?php

namespace App\Exports;

use App\Models\PembangunanKawasan;
use App\Models\PembangunanProyek;
use App\Models\PembangunanUnit;
use App\Models\PengajuanUpahMingguan;
use Carbon\Carbon;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class PengajuanUpahMingguanExport implements WithEvents, WithTitle
{
    private const FONT_NAME = 'Times New Roman';
    private const CURRENCY_FORMAT = '_-"Rp"* #,##0_-;\-"Rp"* #,##0_-;_-"Rp"* "-"_-;_-@';

    // Exact colors extracted from 10. GT Okt 2026.xlsx
    private const COLOR_PERIOD_BG   = 'DBE5F1';
    private const COLOR_SECTION_BG  = 'C6D9F0';
    private const COLOR_HEADER_BG   = '8DB3E2';
    private const COLOR_GRAND_BG    = '95B3D7';
    private const COLOR_DATA_BG     = 'FFFFFF';

    protected PengajuanUpahMingguan $pengajuan;
    protected ?string $sheetTitleOverride;
    protected array $dates = [];
    protected $unitLabels;
    protected $kawasanLabels;
    protected $proyekLabels;

    // Dynamic column layout (supports 6 days = A:O, 7 days Sabtu-Jumat = A:P without dropping any day)
    protected int $dayCount = 6;
    protected string $dayStartCol = 'C';
    protected string $dayEndCol = 'H';
    protected string $jmlCol = 'I';
    protected string $upahCol = 'J';
    protected string $totalCol = 'K';
    protected string $lemburCol = 'L';
    protected string $bonCol = 'M';
    protected string $sisaCol = 'N';
    protected string $ttdCol = 'O';

    public function __construct(PengajuanUpahMingguan $pengajuan, ?string $sheetTitleOverride = null)
    {
        $this->sheetTitleOverride = $sheetTitleOverride;
        $this->pengajuan = $pengajuan->loadMissing([
            'upahHarianAbm.details.alokasi',
            'upahHarianAbm.details.tukang',
            'upahHarianAbm.rekap.tukang',
            'upahHarianMangoon.details.alokasi',
            'upahHarianMangoon.details.tukang',
            'upahHarianMangoon.rekap.tukang',
            'boronganDetails.tukang',
            'boronganDetails.pembangunanUnit.unit',
            'boronganDetails.pembangunanUnitQc',
        ]);

        $start = Carbon::parse($this->pengajuan->periode_mulai);
        $end = Carbon::parse($this->pengajuan->periode_selesai);
        for ($d = $start->copy(); $d->lte($end) && count($this->dates) < 14; $d->addDay()) {
            $this->dates[] = $d->copy();
        }

        $this->dayCount = max(6, count($this->dates));
        $lastDayIdx = 2 + $this->dayCount; // C=3, so 6 days -> 8 (H), 7 days -> 9 (I)
        $this->dayStartCol = 'C';
        $this->dayEndCol   = Coordinate::stringFromColumnIndex($lastDayIdx);
        $this->jmlCol      = Coordinate::stringFromColumnIndex($lastDayIdx + 1);
        $this->upahCol     = Coordinate::stringFromColumnIndex($lastDayIdx + 2);
        $this->totalCol    = Coordinate::stringFromColumnIndex($lastDayIdx + 3);
        $this->lemburCol   = Coordinate::stringFromColumnIndex($lastDayIdx + 4);
        $this->bonCol      = Coordinate::stringFromColumnIndex($lastDayIdx + 5);
        $this->sisaCol     = Coordinate::stringFromColumnIndex($lastDayIdx + 6);
        $this->ttdCol      = Coordinate::stringFromColumnIndex($lastDayIdx + 7);

        $this->loadLabels();
    }

    public function title(): string
    {
        if ($this->sheetTitleOverride !== null && $this->sheetTitleOverride !== '') {
            return substr($this->sheetTitleOverride, 0, 31);
        }

        $start = Carbon::parse($this->pengajuan->periode_mulai)->format('d');
        $end = Carbon::parse($this->pengajuan->periode_selesai)->format('d');

        return substr("{$start} - {$end}", 0, 31);
    }

    private function perumahanPrefix(?string $name): string
    {
        if (!$name) {
            return '';
        }
        $lower = strtolower($name);
        if ($lower === 'asa dreamland') {
            return 'ADL-';
        }
        if ($lower === 'lembah hijau residence') {
            return 'LHR-';
        }
        $abbr = '';
        foreach (explode(' ', $name) as $word) {
            $abbr .= strtoupper(substr($word, 0, 1));
        }
        return $abbr ? $abbr . '-' : '';
    }

    private function loadLabels(): void
    {
        $this->unitLabels = PembangunanUnit::with(['unit', 'perumahaan'])->get()->mapWithKeys(function ($item) {
            $short = $item->unit->nama_unit ?? ('U' . $item->id);
            return [$item->id => $short];
        });

        $this->kawasanLabels = PembangunanKawasan::with('perumahan')->get()->mapWithKeys(function ($item) {
            $prefix = $this->perumahanPrefix($item->perumahan->nama_perumahaan ?? '');
            return [$item->id => $item->nama ?? ($prefix . 'KWS#' . $item->id)];
        });

        $this->proyekLabels = PembangunanProyek::all()->mapWithKeys(function ($item) {
            return [$item->id => $item->nama ?? ('PRY#' . $item->id)];
        });
    }

    private function refShortLabel(string $jenis, $id): string
    {
        return match ($jenis) {
            'pembangunan_unit'    => (string) ($this->unitLabels[$id] ?? ('U' . $id)),
            'pembangunan_kawasan' => (string) ($this->kawasanLabels[$id] ?? ('K' . $id)),
            'pembangunan_proyek'  => (string) ($this->proyekLabels[$id] ?? ('P' . $id)),
            default               => (string) $id,
        };
    }

    private function formatBankInfo($tukang): string
    {
        if (!$tukang) {
            return '';
        }
        $parts = [];
        if (!empty($tukang->nama_bank)) {
            $parts[] = $tukang->nama_bank;
        }
        if (!empty($tukang->nomor_rekening)) {
            $parts[] = $tukang->nomor_rekening;
        }
        if (!empty($tukang->atas_nama_rekening)) {
            $parts[] = 'a/n ' . $tukang->atas_nama_rekening;
        }
        return empty($parts) ? '' : 'Tf ' . implode(' ', $parts);
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $this->buildSheet($sheet);
            },
        ];
    }

    private function buildSheet(Worksheet $sheet): void
    {
        // Column widths matching 10. GT Okt 2026.xlsx
        $sheet->getColumnDimension('A')->setWidth(4.71);
        $sheet->getColumnDimension('B')->setWidth(16.43);
        for ($i = 0; $i < $this->dayCount; $i++) {
            $col = Coordinate::stringFromColumnIndex(3 + $i);
            $sheet->getColumnDimension($col)->setWidth(14.00);
        }
        $sheet->getColumnDimension($this->jmlCol)->setWidth(9.43);
        $sheet->getColumnDimension($this->upahCol)->setWidth(16.43);
        $sheet->getColumnDimension($this->totalCol)->setWidth(16.29);
        $sheet->getColumnDimension($this->lemburCol)->setWidth(12.86);
        $sheet->getColumnDimension($this->bonCol)->setWidth(12.86);
        $sheet->getColumnDimension($this->sisaCol)->setWidth(17.86);
        $sheet->getColumnDimension($this->ttdCol)->setWidth(28.86);

        $endCol = $this->ttdCol;

        // Default font: Times New Roman 12pt
        $sheet->getParent()->getDefaultStyle()->getFont()->setName(self::FONT_NAME)->setSize(12);
        $sheet->setShowGridlines(true);
        $sheet->getSheetView()->setZoomScale(100);

        $startCarbon = Carbon::parse($this->pengajuan->periode_mulai);
        $endCarbon = Carbon::parse($this->pengajuan->periode_selesai);
        if ($startCarbon->format('Y-m') === $endCarbon->format('Y-m')) {
            $periodeStr = $startCarbon->format('d') . ' - ' . $endCarbon->translatedFormat('d F Y');
        } else {
            $periodeStr = $startCarbon->translatedFormat('d F Y') . ' - ' . $endCarbon->translatedFormat('d F Y');
        }

        // R1: Main Title
        $sheet->mergeCells("A1:{$endCol}1");
        $sheet->setCellValue('A1', 'RENCANA RINCIAN ABSEN TUKANG PT.ABM');
        $sheet->getRowDimension(1)->setRowHeight(15);
        $sheet->getStyle("A1:{$endCol}1")->applyFromArray([
            'font' => ['name' => self::FONT_NAME, 'size' => 12, 'bold' => true, 'color' => ['rgb' => '000000']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
        ]);

        // R2: Periode
        $sheet->mergeCells("A2:{$endCol}2");
        $sheet->setCellValue('A2', 'Periode : ' . $periodeStr);
        $sheet->getRowDimension(2)->setRowHeight(15);
        $sheet->getStyle("A2:{$endCol}2")->applyFromArray([
            'font' => ['name' => self::FONT_NAME, 'size' => 12, 'bold' => true, 'color' => ['rgb' => '000000']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::COLOR_PERIOD_BG]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
            'borders' => ['bottom' => ['borderStyle' => Border::BORDER_THIN]],
        ]);

        $row = 3;

        // SECTION 1: TUKANG HARIAN (ABM)
        $abmSubtotalRow = $this->renderDailySection(
            $sheet,
            $row,
            'TUKANG HARIAN',
            $this->pengajuan->upahHarianAbm,
            true,
            $periodeStr
        );

        // SECTION 2: RENCANA RINCIAN ABSEN TUKANG MANGOON + Periode
        $row = $abmSubtotalRow + 1;
        $mgnSubtotalRow = $this->renderDailySection(
            $sheet,
            $row,
            'RENCANA RINCIAN ABSEN TUKANG MANGOON',
            $this->pengajuan->upahHarianMangoon,
            false,
            $periodeStr
        );

        // SECTION 3: TUKANG BORONGAN
        $row = $mgnSubtotalRow + 1;
        $borSubtotalRow = $this->renderBoronganSection($sheet, $row, 'TUKANG BORONGAN');

        // 1 blank white spacer row before GRAND TOTAL
        $spacerRow = $borSubtotalRow + 1;
        $sheet->getRowDimension($spacerRow)->setRowHeight(15.75);

        // GRAND TOTAL row
        $row = $spacerRow + 1;
        $abmRef = "{$this->sisaCol}{$abmSubtotalRow}";
        $mgnRef = "{$this->sisaCol}{$mgnSubtotalRow}";
        $borRef = "{$this->sisaCol}{$borSubtotalRow}";

        $abmBonRef = "{$this->bonCol}{$abmSubtotalRow}";
        $mgnBonRef = "{$this->bonCol}{$mgnSubtotalRow}";
        $borBonRef = "{$this->bonCol}{$borSubtotalRow}";

        $sheet->getRowDimension($row)->setRowHeight(15.75);
        $sheet->mergeCells("A{$row}:{$this->lemburCol}{$row}");
        $sheet->setCellValue("A{$row}", 'GRAND TOTAL');
        $sheet->setCellValue("{$this->bonCol}{$row}", "={$abmBonRef}+{$mgnBonRef}+{$borBonRef}");
        $sheet->setCellValue("{$this->sisaCol}{$row}", "={$abmRef}+{$mgnRef}+{$borRef}");
        $sheet->setCellValue("{$this->ttdCol}{$row}", '');

        $sheet->getStyle("A{$row}:{$endCol}{$row}")->applyFromArray([
            'font' => ['name' => self::FONT_NAME, 'size' => 12, 'bold' => true, 'italic' => true, 'color' => ['rgb' => '000000']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::COLOR_GRAND_BG]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
        ]);
        $sheet->getStyle("{$this->bonCol}{$row}:{$this->sisaCol}{$row}")->getNumberFormat()->setFormatCode(self::CURRENCY_FORMAT);

        // 2 blank white spacer rows before GAJI ASA / GAJI MG / TOTAL GAJI
        $sheet->getRowDimension($row + 1)->setRowHeight(15.75);
        $sheet->getRowDimension($row + 2)->setRowHeight(15.75);

        $asaRow = $row + 3;
        $mgRow = $row + 4;
        $totRow = $row + 5;

        $sheet->getRowDimension($asaRow)->setRowHeight(15.75);
        $sheet->getRowDimension($mgRow)->setRowHeight(15.75);
        $sheet->getRowDimension($totRow)->setRowHeight(15.75);

        $sheet->setCellValue("{$this->sisaCol}{$asaRow}", 'GAJI ASA');
        $sheet->setCellValue("{$this->ttdCol}{$asaRow}", "={$abmRef}+{$borRef}");

        $sheet->setCellValue("{$this->sisaCol}{$mgRow}", 'GAJI MG');
        $sheet->setCellValue("{$this->ttdCol}{$mgRow}", "={$mgnRef}");

        $sheet->setCellValue("{$this->sisaCol}{$totRow}", 'TOTAL GAJI');
        $sheet->setCellValue("{$this->ttdCol}{$totRow}", "={$this->ttdCol}{$asaRow}+{$this->ttdCol}{$mgRow}");

        $sheet->getStyle("{$this->sisaCol}{$asaRow}:{$this->ttdCol}{$totRow}")->applyFromArray([
            'font' => ['name' => self::FONT_NAME, 'size' => 12, 'color' => ['rgb' => '000000']],
            'alignment' => ['vertical' => Alignment::VERTICAL_BOTTOM],
        ]);
        $sheet->getStyle("{$this->sisaCol}{$asaRow}:{$this->sisaCol}{$totRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle("{$this->ttdCol}{$asaRow}:{$this->ttdCol}{$totRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet->getStyle("{$this->ttdCol}{$asaRow}:{$this->ttdCol}{$totRow}")->getNumberFormat()->setFormatCode(self::CURRENCY_FORMAT);
        $sheet->getStyle("{$this->sisaCol}{$totRow}:{$this->ttdCol}{$totRow}")->getFont()->setBold(true);

        // Freeze Pane C6: rows 1-5 & columns A-B (No & Nama) fixed
        $sheet->freezePane('C6');

        // Landscape A4 print setup (fit 1 page wide)
        $sheet->getPageSetup()
            ->setOrientation(PageSetup::ORIENTATION_LANDSCAPE)
            ->setPaperSize(PageSetup::PAPERSIZE_A4)
            ->setFitToWidth(1)
            ->setFitToHeight(0);
    }

    private function renderDailySection(
        Worksheet $sheet,
        int $startRow,
        string $sectionTitle,
        $upahHarian,
        bool $isFirst,
        string $periodeStr
    ): int {
        $row = $startRow;
        $endCol = $this->ttdCol;

        if ($isFirst) {
            $sheet->mergeCells("A{$row}:{$endCol}{$row}");
            $sheet->setCellValue("A{$row}", $sectionTitle);
            $sheet->getRowDimension($row)->setRowHeight(15);
            $sheet->getStyle("A{$row}:{$endCol}{$row}")->applyFromArray([
                'font' => ['name' => self::FONT_NAME, 'size' => 12, 'bold' => true, 'color' => ['rgb' => '000000']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::COLOR_SECTION_BG]],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
            ]);
            $row++;
        } else {
            $sheet->mergeCells("A{$row}:{$endCol}{$row}");
            $sheet->setCellValue("A{$row}", $sectionTitle);
            $sheet->getRowDimension($row)->setRowHeight(18.75);
            $sheet->getStyle("A{$row}:{$endCol}{$row}")->applyFromArray([
                'font' => ['name' => self::FONT_NAME, 'size' => 12, 'bold' => true, 'color' => ['rgb' => '000000']],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
            ]);
            $row++;

            $sheet->mergeCells("A{$row}:{$endCol}{$row}");
            $sheet->setCellValue("A{$row}", 'Periode : ' . $periodeStr);
            $sheet->getRowDimension($row)->setRowHeight(16.5);
            $sheet->getStyle("A{$row}:{$endCol}{$row}")->applyFromArray([
                'font' => ['name' => self::FONT_NAME, 'size' => 12, 'bold' => true, 'color' => ['rgb' => '000000']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::COLOR_PERIOD_BG]],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
                'borders' => ['bottom' => ['borderStyle' => Border::BORDER_THIN]],
            ]);
            $row++;
        }

        // Header rows (2 rows merged)
        $h1 = $row;
        $h2 = $row + 1;
        $sheet->getRowDimension($h1)->setRowHeight(15.75);
        $sheet->getRowDimension($h2)->setRowHeight($isFirst ? 16.5 : 15.75);

        $headers = [
            'A' => 'No',
            'B' => 'Nama',
            $this->jmlCol    => 'Jml',
            $this->upahCol   => 'Upah/hari',
            $this->totalCol  => 'TOTAL',
            $this->lemburCol => 'Lembur',
            $this->bonCol    => 'Bon',
            $this->sisaCol   => 'Sisa Upah',
            $this->ttdCol    => 'TTD',
        ];
        foreach ($headers as $col => $label) {
            $sheet->mergeCells("{$col}{$h1}:{$col}{$h2}");
            $sheet->setCellValue("{$col}{$h1}", $label);
        }

        $sheet->mergeCells("{$this->dayStartCol}{$h1}:{$this->dayEndCol}{$h1}");
        $sheet->setCellValue("{$this->dayStartCol}{$h1}", 'Hari');

        for ($i = 0; $i < $this->dayCount; $i++) {
            $col = Coordinate::stringFromColumnIndex(3 + $i);
            $label = isset($this->dates[$i]) ? $this->dates[$i]->translatedFormat('l') : '-';
            $sheet->setCellValue("{$col}{$h2}", $label);
        }

        $sheet->getStyle("A{$h1}:{$endCol}{$h2}")->applyFromArray([
            'font' => ['name' => self::FONT_NAME, 'size' => 12, 'bold' => true, 'color' => ['rgb' => '000000']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::COLOR_HEADER_BG]],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical'   => Alignment::VERTICAL_CENTER,
                'wrapText'   => true,
            ],
            'borders' => [
                'allBorders' => ['borderStyle' => Border::BORDER_THIN],
                'top'        => ['borderStyle' => $isFirst ? Border::BORDER_THIN : Border::BORDER_MEDIUM],
            ],
        ]);
        $sheet->getStyle("A{$h1}")->getFont()->setBold(false);

        $dataStart = $h2 + 1;
        $cur = $dataStart;

        if ($upahHarian && $upahHarian->details->count() > 0) {
            $rekapMap = $upahHarian->rekap->keyBy('tukang_id');
            $grouped = $upahHarian->details->groupBy('tukang_id');
            $no = 1;

            foreach ($grouped as $tukangId => $details) {
                $first = $details->first();
                $tukang = $first->tukang;
                $rekap = $rekapMap->get($tukangId);
                $byDate = $details->keyBy(fn ($d) => $d->tanggal->format('Y-m-d'));

                $hariMasuk = 0.0;
                $totalLembur = 0.0;
                $upahHari = (float) ($first->gaji_harian_default_snapshot ?: 0);

                if ($upahHari <= 0) {
                    $sampleHadir = $details->first(fn ($d) => $d->status_kehadiran && $d->nominal_harian_final > 0);
                    if ($sampleHadir) {
                        $sAlok = (float) $sampleHadir->alokasi->where('jenis', 'normal')->sum('jam_kerja');
                        $sNorm = (float) ($sampleHadir->jam_kerja ?: $sampleHadir->jam_default_snapshot ?: 8);
                        $upahHari = ($sNorm > 0 && $sAlok > 0 && $sAlok < $sNorm)
                            ? round(((float) $sampleHadir->nominal_harian_final) * ($sNorm / $sAlok))
                            : (float) $sampleHadir->nominal_harian_final;
                    }
                }

                $sheet->getRowDimension($cur)->setRowHeight(15.75);
                $sheet->setCellValue("A{$cur}", $no++);
                $sheet->setCellValue("B{$cur}", $tukang->nama_tukang ?? '-');

                for ($i = 0; $i < $this->dayCount; $i++) {
                    $col = Coordinate::stringFromColumnIndex(3 + $i);
                    if (!isset($this->dates[$i])) {
                        $sheet->setCellValue("{$col}{$cur}", 'X');
                        continue;
                    }
                    $dateKey = $this->dates[$i]->format('Y-m-d');
                    $day = $byDate->get($dateKey);
                    if (!$day || !$day->status_kehadiran) {
                        $sheet->setCellValue("{$col}{$cur}", 'X');
                    } else {
                        $normalAlokasi = $day->alokasi->where('jenis', 'normal');
                        $jamAlok = (float) $normalAlokasi->sum('jam_kerja');
                        $jamNormal = (float) ($day->jam_kerja > 0 ? $day->jam_kerja : ($day->jam_default_snapshot ?: 8));
                        $porsiHari = ($jamNormal > 0 && $jamAlok > 0)
                            ? min(1.0, $jamAlok / $jamNormal)
                            : 0.0;

                        $hariMasuk += $porsiHari;

                        $labels = $normalAlokasi
                            ->map(fn ($al) => $this->refShortLabel($al->referensi_jenis, $al->referensi_id))
                            ->unique()
                            ->implode(' ');

                        $cellText = $labels ?: 'H';
                        if ($porsiHari > 0 && $porsiHari < 1.0) {
                            $cellText .= " ({$jamAlok}/{$jamNormal}j)";
                        }
                        $sheet->setCellValue("{$col}{$cur}", $cellText);

                        $totalLembur += (float) $day->alokasi->where('jenis', 'lembur')->sum('subtotal');
                    }
                }

                $bon = $rekap ? (float) $rekap->bon : 0.0;

                // Use exact unrounded day fraction (e.g. 1.625 instead of 1.63) so =J*I matches DB/UI exactly
                $sheet->setCellValue("{$this->jmlCol}{$cur}", $hariMasuk);
                $sheet->setCellValue("{$this->upahCol}{$cur}", $upahHari);
                $sheet->setCellValue("{$this->totalCol}{$cur}", "={$this->upahCol}{$cur}*{$this->jmlCol}{$cur}");
                $sheet->setCellValue("{$this->lemburCol}{$cur}", $totalLembur);
                $sheet->setCellValue("{$this->bonCol}{$cur}", $bon);
                $sheet->setCellValue("{$this->sisaCol}{$cur}", "={$this->totalCol}{$cur}+{$this->lemburCol}{$cur}-{$this->bonCol}{$cur}");
                $sheet->setCellValue("{$this->ttdCol}{$cur}", $this->formatBankInfo($tukang));

                $sheet->getStyle("A{$cur}:{$endCol}{$cur}")->applyFromArray([
                    'font' => ['name' => self::FONT_NAME, 'size' => 12, 'color' => ['rgb' => '000000']],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::COLOR_DATA_BG]],
                    'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
                    'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
                ]);
                $sheet->getStyle("A{$cur}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("B{$cur}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT)->setWrapText(true);
                $sheet->getStyle("{$this->dayStartCol}{$cur}:{$this->dayEndCol}{$cur}")->getFont()->setSize(10);
                $sheet->getStyle("{$this->dayStartCol}{$cur}:{$this->jmlCol}{$cur}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("{$this->jmlCol}{$cur}")->getNumberFormat()->setFormatCode('0.###');
                $sheet->getStyle("{$this->upahCol}{$cur}:{$this->sisaCol}{$cur}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("{$this->upahCol}{$cur}:{$this->sisaCol}{$cur}")->getNumberFormat()->setFormatCode(self::CURRENCY_FORMAT);
                $sheet->getStyle("{$this->ttdCol}{$cur}")->getFont()->setBold(true)->setItalic(true);
                $sheet->getStyle("{$this->ttdCol}{$cur}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);

                // Mark absent 'X' cells in red text
                for ($i = 0; $i < $this->dayCount; $i++) {
                    $col = Coordinate::stringFromColumnIndex(3 + $i);
                    if ($sheet->getCell("{$col}{$cur}")->getValue() === 'X') {
                        $sheet->getStyle("{$col}{$cur}")->getFont()->getColor()->setRGB('B91C1C');
                    }
                }

                $cur++;
            }
        } else {
            $sheet->getRowDimension($cur)->setRowHeight(15.75);
            $sheet->mergeCells("A{$cur}:{$endCol}{$cur}");
            $sheet->setCellValue("A{$cur}", '- Tidak ada data -');
            $sheet->getStyle("A{$cur}:{$endCol}{$cur}")->applyFromArray([
                'font' => ['name' => self::FONT_NAME, 'size' => 11, 'italic' => true, 'color' => ['rgb' => '666666']],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
            ]);
            $cur++;
        }

        $dataEnd = $cur - 1;
        $subRow = $cur;
        $hasNumericRows = $upahHarian && $upahHarian->details->count() > 0;

        $sheet->getRowDimension($subRow)->setRowHeight(22.5);
        $sheet->mergeCells("A{$subRow}:{$this->upahCol}{$subRow}");
        $sheet->setCellValue("A{$subRow}", '');

        if ($hasNumericRows) {
            $sheet->setCellValue("{$this->totalCol}{$subRow}", "=SUM({$this->totalCol}{$dataStart}:{$this->totalCol}{$dataEnd})");
            $sheet->setCellValue("{$this->lemburCol}{$subRow}", "=SUM({$this->lemburCol}{$dataStart}:{$this->lemburCol}{$dataEnd})");
            $sheet->setCellValue("{$this->bonCol}{$subRow}", "=SUM({$this->bonCol}{$dataStart}:{$this->bonCol}{$dataEnd})");
            $sheet->setCellValue("{$this->sisaCol}{$subRow}", "=SUM({$this->sisaCol}{$dataStart}:{$this->sisaCol}{$dataEnd})");
        } else {
            $sheet->setCellValue("{$this->totalCol}{$subRow}", 0);
            $sheet->setCellValue("{$this->lemburCol}{$subRow}", 0);
            $sheet->setCellValue("{$this->bonCol}{$subRow}", 0);
            $sheet->setCellValue("{$this->sisaCol}{$subRow}", 0);
        }

        $sheet->getStyle("A{$subRow}:{$endCol}{$subRow}")->applyFromArray([
            'font' => ['name' => self::FONT_NAME, 'size' => 12, 'bold' => true, 'color' => ['rgb' => '000000']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::COLOR_DATA_BG]],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
        ]);
        $sheet->getStyle("{$this->totalCol}{$subRow}:{$this->sisaCol}{$subRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle("{$this->totalCol}{$subRow}:{$this->sisaCol}{$subRow}")->getNumberFormat()->setFormatCode(self::CURRENCY_FORMAT);

        return $subRow;
    }

    private function renderBoronganSection(Worksheet $sheet, int $startRow, string $sectionTitle): int
    {
        $row = $startRow;
        $endCol = $this->ttdCol;

        // Calculate dynamic column spans for Pekerjaan (C..E) and Keterangan (F+1..dayEndCol)
        $blokCol = 'F';
        $ketStartCol = 'G';
        $ketEndCol = $this->dayEndCol;

        $sheet->mergeCells("A{$row}:{$endCol}{$row}");
        $sheet->setCellValue("A{$row}", $sectionTitle);
        $sheet->getRowDimension($row)->setRowHeight(15);
        $sheet->getStyle("A{$row}:{$endCol}{$row}")->applyFromArray([
            'font' => ['name' => self::FONT_NAME, 'size' => 12, 'bold' => true, 'color' => ['rgb' => '000000']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::COLOR_SECTION_BG]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
            'borders' => [
                'allBorders' => ['borderStyle' => Border::BORDER_THIN],
                'top'        => ['borderStyle' => Border::BORDER_MEDIUM],
            ],
        ]);
        $row++;

        $h = $row;
        $sheet->getRowDimension($h)->setRowHeight(27.75);
        $sheet->setCellValue("A{$h}", 'No');
        $sheet->setCellValue("B{$h}", 'Nama');
        $sheet->mergeCells("C{$h}:E{$h}");
        $sheet->setCellValue("C{$h}", 'Pekerjaan');
        $sheet->setCellValue("{$blokCol}{$h}", 'Blok');
        $sheet->mergeCells("{$ketStartCol}{$h}:{$ketEndCol}{$h}");
        $sheet->setCellValue("{$ketStartCol}{$h}", "Tambahan /\nKeterangan");
        $sheet->setCellValue("{$this->jmlCol}{$h}", 'Progres');
        $sheet->setCellValue("{$this->upahCol}{$h}", 'Nominal');
        $sheet->setCellValue("{$this->totalCol}{$h}", 'Jumlah');
        $sheet->setCellValue("{$this->lemburCol}{$h}", 'Lembur');
        $sheet->setCellValue("{$this->bonCol}{$h}", 'Kasbon');
        $sheet->setCellValue("{$this->sisaCol}{$h}", 'Sisa Upah');
        $sheet->setCellValue("{$this->ttdCol}{$h}", 'TTD + TOTAL');

        $sheet->getStyle("A{$h}:{$endCol}{$h}")->applyFromArray([
            'font' => ['name' => self::FONT_NAME, 'size' => 12, 'bold' => true, 'color' => ['rgb' => '000000']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::COLOR_HEADER_BG]],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical'   => Alignment::VERTICAL_CENTER,
                'wrapText'   => true,
            ],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
        ]);
        $sheet->getStyle("A{$h}")->getFont()->setBold(false);

        $dataStart = $h + 1;
        $cur = $dataStart;
        $borongan = $this->pengajuan->boronganDetails;

        if ($borongan->count() > 0) {
            $grouped = $borongan->groupBy('tukang_id');
            $no = 1;

            foreach ($grouped as $items) {
                $groupStart = $cur;
                $firstItem = $items->first();
                $tukang = $firstItem->tukang;
                $rowIndexInGroup = 0;

                foreach ($items as $b) {
                    $sheet->getRowDimension($cur)->setRowHeight(15.75);
                    $sheet->setCellValue("A{$cur}", $rowIndexInGroup === 0 ? $no++ : '');
                    $sheet->setCellValue("B{$cur}", $rowIndexInGroup === 0 ? ($tukang->nama_tukang ?? '-') : '');

                    $sheet->mergeCells("C{$cur}:E{$cur}");
                    $sheet->setCellValue("C{$cur}", $b->pekerjaan);

                    $sheet->setCellValue("{$blokCol}{$cur}", $b->blok);

                    $ketParts = [];
                    if ($b->pembangunanUnitQc) {
                        $ketParts[] = 'QC ' . $b->qc_urutan_ke . ' (' . $b->pembangunanUnitQc->nama_qc . ')';
                    } elseif ($b->qc_urutan_ke) {
                        $ketParts[] = 'QC ' . $b->qc_urutan_ke;
                    }
                    if (!empty($b->keterangan)) {
                        $ketParts[] = $b->keterangan;
                    }
                    $sheet->mergeCells("{$ketStartCol}{$cur}:{$ketEndCol}{$cur}");
                    $sheet->setCellValue("{$ketStartCol}{$cur}", implode(' - ', $ketParts));

                    if ($b->tipe_progres === 'persen') {
                        $sheet->setCellValue("{$this->jmlCol}{$cur}", ((float) $b->progres) / 100);
                        $sheet->getStyle("{$this->jmlCol}{$cur}")->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_PERCENTAGE);
                    } else {
                        $sheet->setCellValue("{$this->jmlCol}{$cur}", (float) $b->progres);
                        $sheet->getStyle("{$this->jmlCol}{$cur}")->getNumberFormat()->setFormatCode('#,##0.##');
                    }

                    $sheet->setCellValue("{$this->upahCol}{$cur}", (float) $b->nominal);
                    $sheet->setCellValue("{$this->totalCol}{$cur}", "={$this->upahCol}{$cur}*{$this->jmlCol}{$cur}");
                    $sheet->setCellValue("{$this->lemburCol}{$cur}", (float) $b->lembur_nominal);
                    $sheet->setCellValue("{$this->bonCol}{$cur}", (float) $b->kasbon);
                    $sheet->setCellValue("{$this->sisaCol}{$cur}", "={$this->totalCol}{$cur}+{$this->lemburCol}{$cur}-{$this->bonCol}{$cur}");

                    $sheet->getStyle("A{$cur}:{$endCol}{$cur}")->applyFromArray([
                        'font' => ['name' => self::FONT_NAME, 'size' => 12, 'color' => ['rgb' => '000000']],
                        'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::COLOR_DATA_BG]],
                        'alignment' => ['vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
                        'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
                    ]);
                    $sheet->getStyle("A{$cur}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    $sheet->getStyle("B{$cur}")->getFont()->setBold(true);
                    $sheet->getStyle("B{$cur}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
                    $sheet->getStyle("C{$cur}:E{$cur}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    $sheet->getStyle("{$blokCol}{$cur}")->getFont()->setSize(11);
                    $sheet->getStyle("{$blokCol}{$cur}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    $sheet->getStyle("{$ketStartCol}{$cur}:{$ketEndCol}{$cur}")->getFont()->setSize(11);
                    $sheet->getStyle("{$ketStartCol}{$cur}:{$ketEndCol}{$cur}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    $sheet->getStyle("{$this->jmlCol}{$cur}:{$this->sisaCol}{$cur}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    $sheet->getStyle("{$this->upahCol}{$cur}:{$this->sisaCol}{$cur}")->getNumberFormat()->setFormatCode(self::CURRENCY_FORMAT);

                    $cur++;
                    $rowIndexInGroup++;
                }

                $groupEnd = $cur - 1;
                $ttdText = $firstItem->ttd_transfer ?: $this->formatBankInfo($tukang);

                if ($groupEnd > $groupStart) {
                    $sheet->setCellValue("{$this->ttdCol}{$groupStart}", "=SUM({$this->sisaCol}{$groupStart}:{$this->sisaCol}{$groupEnd})");
                    $sheet->getStyle("{$this->ttdCol}{$groupStart}")->getFont()->setBold(true)->setItalic(true)->setSize(14);
                    $sheet->getStyle("{$this->ttdCol}{$groupStart}")->getNumberFormat()->setFormatCode(self::CURRENCY_FORMAT);
                    $sheet->getStyle("{$this->ttdCol}{$groupStart}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT)->setVertical(Alignment::VERTICAL_TOP);

                    $sheet->setCellValue("{$this->ttdCol}" . ($groupStart + 1), $ttdText);
                    $sheet->getStyle("{$this->ttdCol}" . ($groupStart + 1))->getFont()->setBold(true)->setItalic(true)->setSize(12);
                    $sheet->getStyle("{$this->ttdCol}" . ($groupStart + 1))->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT)->setVertical(Alignment::VERTICAL_TOP);

                    for ($gr = $groupStart; $gr < $groupEnd; $gr++) {
                        $sheet->getStyle("{$this->ttdCol}{$gr}")->getBorders()->getBottom()->setBorderStyle(Border::BORDER_NONE);
                        $sheet->getStyle("{$this->ttdCol}" . ($gr + 1))->getBorders()->getTop()->setBorderStyle(Border::BORDER_NONE);
                    }
                } else {
                    $sheet->setCellValue("{$this->ttdCol}{$groupStart}", $ttdText ?: "={$this->sisaCol}{$groupStart}");
                    $sheet->getStyle("{$this->ttdCol}{$groupStart}")->getFont()->setBold(true)->setItalic(true)->setSize(12);
                    $sheet->getStyle("{$this->ttdCol}{$groupStart}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT)->setVertical(Alignment::VERTICAL_TOP);
                }
            }
        } else {
            $sheet->getRowDimension($cur)->setRowHeight(15.75);
            $sheet->mergeCells("A{$cur}:{$endCol}{$cur}");
            $sheet->setCellValue("A{$cur}", '- Tidak ada data -');
            $sheet->getStyle("A{$cur}:{$endCol}{$cur}")->applyFromArray([
                'font' => ['name' => self::FONT_NAME, 'size' => 11, 'italic' => true, 'color' => ['rgb' => '666666']],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
            ]);
            $cur++;
        }

        $dataEnd = $cur - 1;
        $subRow = $cur;
        $hasRows = $borongan->count() > 0;

        $sheet->getRowDimension($subRow)->setRowHeight(15.75);
        $sheet->mergeCells("A{$subRow}:{$this->upahCol}{$subRow}");
        $sheet->setCellValue("A{$subRow}", 'TOTAL ' . $sectionTitle);

        if ($hasRows) {
            $sheet->setCellValue("{$this->totalCol}{$subRow}", "=SUM({$this->totalCol}{$dataStart}:{$this->totalCol}{$dataEnd})");
            $sheet->setCellValue("{$this->lemburCol}{$subRow}", "=SUM({$this->lemburCol}{$dataStart}:{$this->lemburCol}{$dataEnd})");
            $sheet->setCellValue("{$this->bonCol}{$subRow}", "=SUM({$this->bonCol}{$dataStart}:{$this->bonCol}{$dataEnd})");
            $sheet->setCellValue("{$this->sisaCol}{$subRow}", "=SUM({$this->sisaCol}{$dataStart}:{$this->sisaCol}{$dataEnd})");
        } else {
            $sheet->setCellValue("{$this->totalCol}{$subRow}", 0);
            $sheet->setCellValue("{$this->lemburCol}{$subRow}", 0);
            $sheet->setCellValue("{$this->bonCol}{$subRow}", 0);
            $sheet->setCellValue("{$this->sisaCol}{$subRow}", 0);
        }

        $sheet->getStyle("A{$subRow}:{$endCol}{$subRow}")->applyFromArray([
            'font' => ['name' => self::FONT_NAME, 'size' => 12, 'bold' => true, 'color' => ['rgb' => '000000']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::COLOR_GRAND_BG]],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
        ]);
        $sheet->getStyle("A{$subRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet->getStyle("{$this->totalCol}{$subRow}:{$this->sisaCol}{$subRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle("{$this->totalCol}{$subRow}:{$this->sisaCol}{$subRow}")->getNumberFormat()->setFormatCode(self::CURRENCY_FORMAT);

        return $subRow;
    }
}
