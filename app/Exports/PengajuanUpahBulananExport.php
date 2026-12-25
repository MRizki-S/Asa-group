<?php

namespace App\Exports;

use Carbon\Carbon;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class PengajuanUpahBulananExport implements WithMultipleSheets
{
    /** @var Collection<int, \App\Models\PengajuanUpahMingguan> */
    protected Collection $pengajuans;

    public function __construct(Collection $pengajuans)
    {
        $this->pengajuans = $pengajuans;
    }

    public function sheets(): array
    {
        $sheets = [];
        $usedTitles = [];

        foreach ($this->pengajuans as $pengajuan) {
            $start = Carbon::parse($pengajuan->periode_mulai)->format('d');
            $end = Carbon::parse($pengajuan->periode_selesai)->format('d');
            $baseTitle = "{$start} - {$end}";
            $title = $baseTitle;
            $counter = 2;

            while (in_array(strtolower($title), $usedTitles, true)) {
                $suffix = " ({$counter})";
                $title = substr($baseTitle, 0, 31 - strlen($suffix)) . $suffix;
                $counter++;
            }

            $usedTitles[] = strtolower($title);
            $sheets[] = new PengajuanUpahMingguanExport($pengajuan, $title);
        }

        return $sheets;
    }
}
