<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Laporan Arus Kas - {{ $ubsName }}</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 1.2cm 1.5cm;
        }

        body {
            font-family: 'Helvetica', Arial, sans-serif;
            font-size: 8.5pt;
            color: #1a1a1a;
            line-height: 1.35;
        }

        .header {
            text-align: center;
            border-bottom: 2pt solid #1e3a8a;
            padding-bottom: 8px;
            margin-bottom: 12px;
        }

        .header .company {
            font-size: 13pt;
            font-weight: bold;
            letter-spacing: 1.5px;
            color: #111;
            margin-bottom: 2px;
        }

        .header .title {
            font-size: 13.5pt;
            font-weight: 800;
            letter-spacing: 1px;
            color: #1e3a8a;
            margin-bottom: 4px;
        }

        .header .meta {
            font-size: 8.5pt;
            color: #555;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            margin-bottom: 10px;
        }

        thead th {
            border-top: 1.5pt solid #1e3a8a;
            border-bottom: 1.5pt solid #1e3a8a;
            padding: 5px 6px;
            font-size: 8pt;
            text-transform: uppercase;
            font-weight: bold;
            color: #1e3a8a;
            background-color: #f8fafc;
        }

        .col-uraian {
            width: 58%;
            text-align: left;
        }

        .col-rincian {
            width: 21%;
            text-align: right;
        }

        .col-net {
            width: 21%;
            text-align: right;
        }

        td {
            padding: 3.5px 6px;
            vertical-align: middle;
        }

        .section-header {
            background-color: #eff6ff;
            font-weight: bold;
            text-transform: uppercase;
            font-size: 8.5pt;
            color: #1e3a8a;
            border-top: 0.5pt solid #bfdbfe;
            border-bottom: 0.5pt solid #bfdbfe;
        }

        .sub-header {
            font-weight: bold;
            font-size: 8pt;
            color: #4b5563;
            padding-top: 4px;
            padding-bottom: 2px;
        }

        .row-item td {
            font-size: 8pt;
            color: #374151;
            border-bottom: 0.5pt dotted #f3f4f6;
        }

        .subtotal-row {
            font-weight: 600;
            border-top: 0.5pt solid #d1d5db;
            border-bottom: 0.5pt solid #d1d5db;
            background-color: #f9fafb;
            font-size: 8pt;
        }

        .net-section-row {
            background-color: #f3f4f6;
            font-weight: bold;
            border-top: 1pt solid #9ca3af;
            border-bottom: 1pt solid #9ca3af;
            font-size: 8.5pt;
            color: #111827;
        }

        .summary-change-row {
            background-color: #f0fdf4;
            font-weight: bold;
            border-top: 1pt solid #86efac;
            border-bottom: 1pt solid #86efac;
            font-size: 8.5pt;
        }

        .summary-row {
            font-weight: bold;
            font-size: 8.5pt;
        }

        .ending-cash-row {
            background-color: #ecfdf5;
            font-weight: 800;
            border-top: 1.5pt solid #059669;
            border-bottom: 3pt double #059669;
            font-size: 9.5pt;
            color: #065f46;
        }

        .recon-box {
            margin-top: 12px;
            border: 1pt solid #a7f3d0;
            background-color: #f0fdf4;
            border-radius: 4px;
            padding: 8px 10px;
        }

        .recon-box-unmatched {
            margin-top: 12px;
            border: 1pt solid #fecaca;
            background-color: #fef2f2;
            border-radius: 4px;
            padding: 8px 10px;
        }

        .recon-title {
            font-weight: bold;
            font-size: 8.5pt;
            color: #065f46;
            margin-bottom: 4px;
        }

        .recon-title-unmatched {
            font-weight: bold;
            font-size: 8.5pt;
            color: #991b1b;
            margin-bottom: 4px;
        }

        .recon-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 7.5pt;
            margin-top: 4px;
        }

        .recon-table td {
            padding: 2px 4px;
            border: none;
        }

        .font-mono {
            font-family: 'Courier', monospace;
        }

        .text-right {
            text-align: right;
        }

        .text-center {
            text-align: center;
        }

        .pl-1 { padding-left: 8px; }
        .pl-2 { padding-left: 18px; }
        .pl-3 { padding-left: 28px; }

        .spacer {
            height: 5px;
        }

        .system-footer {
            margin-top: 18px;
            border-top: 0.5pt solid #cbd5e1;
            padding-top: 5px;
            text-align: right;
            font-size: 7.5pt;
            color: #64748b;
        }
    </style>
</head>
<body>

    {{-- KOP LAPORAN RESMI --}}
    <div class="header">
        <div class="company">ABM GROUP</div>
        <div class="title">LAPORAN ARUS KAS (CASH FLOW STATEMENT)</div>
        <div class="meta">
            <strong>Entitas:</strong> {{ $ubsName }}
            &nbsp;|&nbsp;
            <strong>Periode:</strong> {{ $labelPeriode }}
            @if($tanggalMulai && $tanggalSelesai)
            &nbsp;({{ \Carbon\Carbon::parse($tanggalMulai)->translatedFormat('d M Y') }} s/d {{ \Carbon\Carbon::parse($tanggalSelesai)->translatedFormat('d M Y') }})
            @endif
        </div>
    </div>

    {{-- TABEL ARUS KAS --}}
    <table>
        <thead>
            <tr>
                <th class="col-uraian">Uraian Arus Kas (Metode Langsung)</th>
                <th class="col-rincian">Rincian (Rp)</th>
                <th class="col-net">Arus Kas Bersih (Rp)</th>
            </tr>
        </thead>
        <tbody>

            {{-- ======================================================== --}}
            {{-- I. AKTIVITAS OPERASIONAL --}}
            {{-- ======================================================== --}}
            <tr class="section-header">
                <td colspan="3">I. Arus Kas dari Aktivitas Operasional</td>
            </tr>

            {{-- Arus Kas Masuk --}}
            <tr class="sub-header">
                <td colspan="3" class="pl-1">Arus Kas Masuk (Penerimaan Operasional):</td>
            </tr>
            @forelse($opMasuk as $item)
            <tr class="row-item">
                <td class="pl-2">• {{ $item['nama'] }}</td>
                <td class="text-right font-mono">{{ number_format($item['nominal'], 0, ',', '.') }}</td>
                <td></td>
            </tr>
            @empty
            <tr class="row-item">
                <td class="pl-2" style="font-style: italic; color: #9ca3af;">(Tidak ada penerimaan kas operasional)</td>
                <td class="text-right font-mono">0</td>
                <td></td>
            </tr>
            @endforelse
            <tr class="subtotal-row">
                <td class="pl-2">Total Penerimaan Kas Operasi</td>
                <td class="text-right font-mono">{{ number_format($totOpM, 0, ',', '.') }}</td>
                <td></td>
            </tr>

            {{-- Arus Kas Keluar --}}
            <tr class="sub-header">
                <td colspan="3" class="pl-1">Arus Kas Keluar (Pengeluaran Operasional):</td>
            </tr>
            @forelse($opKeluar as $item)
            <tr class="row-item">
                <td class="pl-2">• {{ $item['nama'] }}</td>
                <td class="text-right font-mono">({{ number_format($item['nominal'], 0, ',', '.') }})</td>
                <td></td>
            </tr>
            @empty
            <tr class="row-item">
                <td class="pl-2" style="font-style: italic; color: #9ca3af;">(Tidak ada pengeluaran kas operasional)</td>
                <td class="text-right font-mono">0</td>
                <td></td>
            </tr>
            @endforelse
            <tr class="subtotal-row">
                <td class="pl-2">Total Pengeluaran Kas Operasi</td>
                <td class="text-right font-mono">({{ number_format($totOpK, 0, ',', '.') }})</td>
                <td></td>
            </tr>

            {{-- Net Operasi --}}
            <tr class="net-section-row">
                <td colspan="2" class="pl-1">Arus Kas Bersih dari Aktivitas Operasional</td>
                <td class="text-right font-mono {{ $netOp < 0 ? 'text-red' : '' }}">
                    {{ $netOp < 0 ? '(' . number_format(abs($netOp), 0, ',', '.') . ')' : number_format($netOp, 0, ',', '.') }}
                </td>
            </tr>

            <tr><td colspan="3" class="spacer"></td></tr>

            {{-- ======================================================== --}}
            {{-- II. AKTIVITAS INVESTASI --}}
            {{-- ======================================================== --}}
            <tr class="section-header">
                <td colspan="3">II. Arus Kas dari Aktivitas Investasi</td>
            </tr>

            @if(empty($invMasuk) && empty($invKeluar))
            <tr class="row-item">
                <td colspan="2" class="pl-2" style="font-style: italic; color: #9ca3af;">(Tidak ada mutasi kas untuk aset tetap / investasi pada periode ini)</td>
                <td class="text-right font-mono">0</td>
            </tr>
            @else
                @if(!empty($invMasuk))
                <tr class="sub-header"><td colspan="3" class="pl-1">Arus Kas Masuk:</td></tr>
                @foreach($invMasuk as $item)
                <tr class="row-item">
                    <td class="pl-2">• {{ $item['nama'] }}</td>
                    <td class="text-right font-mono">{{ number_format($item['nominal'], 0, ',', '.') }}</td>
                    <td></td>
                </tr>
                @endforeach
                @endif

                @if(!empty($invKeluar))
                <tr class="sub-header"><td colspan="3" class="pl-1">Arus Kas Keluar:</td></tr>
                @foreach($invKeluar as $item)
                <tr class="row-item">
                    <td class="pl-2">• {{ $item['nama'] }}</td>
                    <td class="text-right font-mono">({{ number_format($item['nominal'], 0, ',', '.') }})</td>
                    <td></td>
                </tr>
                @endforeach
                @endif
            @endif

            <tr class="net-section-row">
                <td colspan="2" class="pl-1">Arus Kas Bersih dari Aktivitas Investasi</td>
                <td class="text-right font-mono {{ $netInv < 0 ? 'text-red' : '' }}">
                    {{ $netInv < 0 ? '(' . number_format(abs($netInv), 0, ',', '.') . ')' : number_format($netInv, 0, ',', '.') }}
                </td>
            </tr>

            <tr><td colspan="3" class="spacer"></td></tr>

            {{-- ======================================================== --}}
            {{-- III. AKTIVITAS PENDANAAN --}}
            {{-- ======================================================== --}}
            <tr class="section-header">
                <td colspan="3">III. Arus Kas dari Aktivitas Pendanaan</td>
            </tr>

            @if(empty($penMasuk) && empty($penKeluar))
            <tr class="row-item">
                <td colspan="2" class="pl-2" style="font-style: italic; color: #9ca3af;">(Tidak ada mutasi kas pendanaan / permodalan pada periode ini)</td>
                <td class="text-right font-mono">0</td>
            </tr>
            @else
                @if(!empty($penMasuk))
                <tr class="sub-header"><td colspan="3" class="pl-1">Arus Kas Masuk (Penerimaan Modal / Pinjaman):</td></tr>
                @foreach($penMasuk as $item)
                <tr class="row-item">
                    <td class="pl-2">• {{ $item['nama'] }}</td>
                    <td class="text-right font-mono">{{ number_format($item['nominal'], 0, ',', '.') }}</td>
                    <td></td>
                </tr>
                @endforeach
                @endif

                @if(!empty($penKeluar))
                <tr class="sub-header"><td colspan="3" class="pl-1">Arus Kas Keluar (Cicilan Pinjaman / Prive Modal):</td></tr>
                @foreach($penKeluar as $item)
                <tr class="row-item">
                    <td class="pl-2">• {{ $item['nama'] }}</td>
                    <td class="text-right font-mono">({{ number_format($item['nominal'], 0, ',', '.') }})</td>
                    <td></td>
                </tr>
                @endforeach
                @endif
            @endif

            <tr class="net-section-row">
                <td colspan="2" class="pl-1">Arus Kas Bersih dari Aktivitas Pendanaan</td>
                <td class="text-right font-mono {{ $netPen < 0 ? 'text-red' : '' }}">
                    {{ $netPen < 0 ? '(' . number_format(abs($netPen), 0, ',', '.') . ')' : number_format($netPen, 0, ',', '.') }}
                </td>
            </tr>

            <tr><td colspan="3" class="spacer"></td></tr>

            {{-- ======================================================== --}}
            {{-- RINGKASAN SALDO KAS --}}
            {{-- ======================================================== --}}
            <tr class="summary-change-row">
                <td colspan="2" class="pl-1">
                    {{ $perubahanKasBersih >= 0 ? 'KENAIKAN BERSIH KAS & SETARA KAS' : 'PENURUNAN BERSIH KAS & SETARA KAS' }}
                </td>
                <td class="text-right font-mono">
                    {{ $perubahanKasBersih < 0 ? '(' . number_format(abs($perubahanKasBersih), 0, ',', '.') . ')' : number_format($perubahanKasBersih, 0, ',', '.') }}
                </td>
            </tr>

            <tr class="summary-row">
                <td colspan="2" class="pl-1">SALDO AWAL KAS & SETARA KAS</td>
                <td class="text-right font-mono">{{ number_format($saldoAwalKas, 0, ',', '.') }}</td>
            </tr>

            <tr class="ending-cash-row">
                <td colspan="2" class="pl-1">SALDO AKHIR KAS & SETARA KAS (PERIODE BERJALAN)</td>
                <td class="text-right font-mono">Rp {{ number_format($saldoAkhirKas, 0, ',', '.') }}</td>
            </tr>

        </tbody>
    </table>

    {{-- ======================================================== --}}
    {{-- REKONSILIASI KAS DENGAN LAPORAN NERACA --}}
    {{-- ======================================================== --}}
    <div class="{{ $isMatched ? 'recon-box' : 'recon-box-unmatched' }}">
        <div class="{{ $isMatched ? 'recon-title' : 'recon-title-unmatched' }}">
            @if($isMatched)
                ✓ REKONSILIASI KAS: SEIMBANG 100% DENGAN LAPORAN NERACA (SELISIH: RP 0)
            @else
                ! REKONSILIASI KAS: TERDAPAT SELISIH SEBESAR RP {{ number_format(abs($selisih), 0, ',', '.') }}
            @endif
        </div>
        <table class="recon-table">
            <tr>
                <td style="width: 50%; vertical-align: top;">
                    <strong>Rincian Kas & Bank di Neraca Akhir:</strong>
                    @foreach($rincianKasBank as $kb)
                    <div>• {{ $kb['kode_akun'] }} - {{ $kb['nama_akun'] }}: <span class="font-mono">Rp {{ number_format($kb['saldo'], 0, ',', '.') }}</span></div>
                    @endforeach
                </td>
                <td style="width: 50%; vertical-align: top; text-align: right;">
                    <div>Total Kas & Bank di Neraca: <strong class="font-mono">Rp {{ number_format($saldoNeraca, 0, ',', '.') }}</strong></div>
                    <div>Saldo Akhir Laporan Arus Kas: <strong class="font-mono">Rp {{ number_format($saldoAkhirKas, 0, ',', '.') }}</strong></div>
                    <div style="font-weight: bold; margin-top: 3px; color: {{ $isMatched ? '#059669' : '#dc2626' }}">
                        Selisih Arus Kas vs Neraca: Rp {{ number_format($selisih, 0, ',', '.') }}
                    </div>
                </td>
            </tr>
        </table>
    </div>

    {{-- FOOTER SISTEM RESMI (TANPA TANDA TANGAN MANUAL) --}}
    <div class="system-footer">
        Dicetak pada: {{ now()->translatedFormat('d F Y H:i:s') }} | ABM GROUP Reporting System
    </div>

</body>
</html>
