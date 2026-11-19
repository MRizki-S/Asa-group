<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Laporan Laba Rugi - {{ $ubsName }}</title>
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
            border-bottom: 2pt solid #333;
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
            font-size: 14pt;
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
            border-top: 1.5pt solid #222;
            border-bottom: 1.5pt solid #222;
            padding: 5px 6px;
            font-size: 8pt;
            text-transform: uppercase;
            font-weight: bold;
            color: #111;
        }

        .col-kode {
            width: 18%;
            text-align: left;
        }

        .col-nama {
            width: 54%;
            text-align: left;
        }

        .col-jumlah {
            width: 28%;
            text-align: right;
        }

        td {
            padding: 3.5px 6px;
            vertical-align: middle;
        }

        .section-header {
            background-color: #f3f4f6;
            font-weight: bold;
            text-transform: uppercase;
            font-size: 8.5pt;
            border-top: 0.5pt solid #e5e7eb;
            border-bottom: 0.5pt solid #e5e7eb;
        }

        .group-header {
            font-weight: bold;
            font-size: 8pt;
            color: #374151;
            padding-top: 5px;
            padding-bottom: 2px;
        }

        .row-item td {
            font-size: 8pt;
            color: #333;
            border-bottom: 0.5pt dotted #e5e7eb;
        }

        .subtotal-row {
            font-weight: bold;
            border-top: 1pt solid #888;
            border-bottom: 1pt solid #888;
            background-color: #f9fafb;
        }

        .highlight-gross {
            background-color: #f3f4f6;
            font-weight: bold;
            border-top: 1.5pt solid #4b5563;
            border-bottom: 1.5pt solid #4b5563;
            font-size: 9pt;
        }

        .highlight-net {
            background-color: #f9fafb;
            font-weight: 800;
            border-top: 1.5pt solid #111;
            border-bottom: 3pt double #111;
            font-size: 9.5pt;
        }

        .font-mono {
            font-family: 'Courier', monospace;
        }

        .text-right {
            text-align: right;
        }

        .pl-1 { padding-left: 8px; }
        .pl-2 { padding-left: 16px; }
        .pl-3 { padding-left: 24px; }

        .spacer {
            height: 6px;
        }

        .footer {
            margin-top: 25px;
            page-break-inside: avoid;
        }

        .signature-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }

        .signature-table td {
            border: none;
            padding: 0;
            text-align: center;
            vertical-align: top;
            width: 33.33%;
            font-size: 8pt;
        }

        .sign-space {
            height: 45px;
        }
    </style>
</head>
<body>

    {{-- KOP LAPORAN RESMI --}}
    <div class="header">
        <div class="company">ABM GROUP</div>
        <div class="title">LAPORAN LABA RUGI</div>
        <div class="meta">
            <strong>Entitas:</strong> {{ $ubsName }}
            &nbsp;|&nbsp;
            <strong>Periode:</strong> {{ $labelPeriode }}
            @if($tanggalMulai && $tanggalSelesai)
            &nbsp;({{ \Carbon\Carbon::parse($tanggalMulai)->translatedFormat('d M Y') }} s/d {{ \Carbon\Carbon::parse($tanggalSelesai)->translatedFormat('d M Y') }})
            @endif
        </div>
    </div>

    {{-- TABEL LAPORAN --}}
    <table>
        <thead>
            <tr>
                <th class="col-kode">Kode Akun</th>
                <th class="col-nama">Nama Akun</th>
                <th class="col-jumlah">Jumlah (Rp)</th>
            </tr>
        </thead>
        <tbody>

            {{-- A. PENDAPATAN --}}
            <tr class="section-header">
                <td colspan="3">A. Pendapatan</td>
            </tr>
            {{-- 1. Penjualan Rumah --}}
            <tr class="group-header">
                <td colspan="2" class="pl-1">1. Penjualan Rumah</td>
                <td class="text-right font-mono"></td>
            </tr>
            @foreach($penjualanRumahRows as $item)
            <tr class="row-item">
                <td class="font-mono pl-2" style="font-size: 7.5pt; color: #666;">{{ $item->kode_akun }}</td>
                <td class="pl-2" style="font-size: 7.5pt;">{{ $item->nama_akun }}</td>
                <td class="text-right font-mono" style="font-size: 7.5pt;">{{ number_format($item->nominal, 0, ',', '.') }}</td>
            </tr>
            @endforeach
            <tr style="font-weight: bold; font-size: 7.5pt; background-color: #fafafa;">
                <td colspan="2" class="pl-2" style="font-style: italic;">Total Penjualan Rumah</td>
                <td class="text-right font-mono">{{ number_format($totalPenjualanRumah, 0, ',', '.') }}</td>
            </tr>

            {{-- 2. Pendapatan Iuran EM --}}
            <tr class="group-header">
                <td colspan="2" class="pl-1">2. Pendapatan Iuran EM</td>
                <td class="text-right font-mono">{{ number_format($totalPendapatanEm, 0, ',', '.') }}</td>
            </tr>
            @foreach($pendapatanEmRows as $item)
            <tr class="row-item">
                <td class="font-mono pl-2" style="font-size: 7.5pt; color: #666;">{{ $item->kode_akun }}</td>
                <td class="pl-2" style="font-size: 7.5pt;">{{ $item->nama_akun }}</td>
                <td class="text-right font-mono" style="font-size: 7.5pt;">{{ number_format($item->nominal, 0, ',', '.') }}</td>
            </tr>
            @endforeach

            {{-- 3. Pendapatan Lain-lain --}}
            <tr class="group-header">
                <td colspan="2" class="pl-1">3. Pendapatan Lain-lain</td>
                <td class="text-right font-mono"></td>
            </tr>
            @foreach($pendapatanLainRows as $item)
            <tr class="row-item">
                <td class="font-mono pl-2" style="font-size: 7.5pt; color: #666;">{{ $item->kode_akun }}</td>
                <td class="pl-2" style="font-size: 7.5pt;">{{ $item->nama_akun }}</td>
                <td class="text-right font-mono" style="font-size: 7.5pt;">{{ number_format($item->nominal, 0, ',', '.') }}</td>
            </tr>
            @endforeach
            <tr style="font-weight: bold; font-size: 7.5pt; background-color: #fafafa;">
                <td colspan="2" class="pl-2" style="font-style: italic;">Total Pendapatan Lain-lain</td>
                <td class="text-right font-mono">{{ number_format($totalPendapatanLain, 0, ',', '.') }}</td>
            </tr>

            {{-- TOTAL PENDAPATAN (A) --}}
            <tr class="subtotal-row">
                <td colspan="2" class="pl-1" style="font-weight: bold;">TOTAL PENDAPATAN</td>
                <td class="text-right font-mono" style="font-weight: bold;">{{ number_format($totalPendapatan, 0, ',', '.') }}</td>
            </tr>

            <tr><td colspan="3" class="spacer"></td></tr>

            {{-- B. HARGA POKOK PENJUALAN --}}
            <tr class="section-header">
                <td colspan="3">B. Harga Pokok Penjualan (HPP)</td>
            </tr>
            <tr class="group-header">
                <td colspan="2" class="pl-1">1. HPP TANAH</td>
                <td class="text-right font-mono">{{ number_format($totalHppTanah, 0, ',', '.') }}</td>
            </tr>
            @foreach($hppTanahRows as $item)
            <tr class="row-item">
                <td class="font-mono pl-2" style="font-size: 7.5pt; color: #666;">{{ $item->kode_akun }}</td>
                <td class="pl-2" style="font-size: 7.5pt;">{{ $item->nama_akun }}</td>
                <td class="text-right font-mono" style="font-size: 7.5pt;">{{ number_format($item->nominal, 0, ',', '.') }}</td>
            </tr>
            @endforeach

            <tr class="group-header">
                <td colspan="2" class="pl-1">2. HPP RUMAH</td>
                <td class="text-right font-mono">{{ number_format($totalHppRumah, 0, ',', '.') }}</td>
            </tr>
            @foreach($hppRumahRows as $item)
            <tr class="row-item">
                <td class="font-mono pl-2" style="font-size: 7.5pt; color: #666;">{{ $item->kode_akun }}</td>
                <td class="pl-2" style="font-size: 7.5pt;">{{ $item->nama_akun }}</td>
                <td class="text-right font-mono" style="font-size: 7.5pt;">{{ number_format($item->nominal, 0, ',', '.') }}</td>
            </tr>
            @endforeach

            <tr class="subtotal-row">
                <td colspan="2" class="pl-1" style="font-weight: bold;">TOTAL HARGA POKOK PENJUALAN</td>
                <td class="text-right font-mono" style="font-weight: bold;">({{ number_format($totalHpp, 0, ',', '.') }})</td>
            </tr>

            <tr><td colspan="3" class="spacer"></td></tr>

            {{-- LABA KOTOR --}}
            <tr class="highlight-gross">
                <td colspan="2" class="pl-1">LABA KOTOR (GROSS PROFIT)</td>
                <td class="text-right font-mono">Rp {{ number_format($labaKotor, 0, ',', '.') }}</td>
            </tr>

            <tr><td colspan="3" class="spacer"></td></tr>

            {{-- C. BIAYA (1-17) --}}
            <tr class="section-header">
                <td colspan="3">C. Biaya Operasional & Usaha</td>
            </tr>
            @foreach($biayaSections as $sec)
            <tr class="group-header">
                <td colspan="2" class="pl-1">{{ $sec->no }}. {{ $sec->nama }}</td>
                <td class="text-right font-mono">{{ number_format($sec->subtotal, 0, ',', '.') }}</td>
            </tr>
            @foreach($sec->accounts as $acc)
            <tr class="row-item">
                <td class="font-mono pl-2" style="font-size: 7.5pt; color: #666;">{{ $acc->kode_akun }}</td>
                <td class="pl-2" style="font-size: 7.5pt;">{{ $acc->nama_akun }}</td>
                <td class="text-right font-mono" style="font-size: 7.5pt;">{{ number_format($acc->nominal, 0, ',', '.') }}</td>
            </tr>
            @endforeach
            @endforeach

            <tr class="subtotal-row">
                <td colspan="2" class="pl-1" style="font-weight: bold;">TOTAL BIAYA</td>
                <td class="text-right font-mono" style="font-weight: bold;">({{ number_format($totalBiaya, 0, ',', '.') }})</td>
            </tr>

            <tr><td colspan="3" class="spacer"></td></tr>

            {{-- LABA / RUGI BERSIH --}}
            <tr class="highlight-net">
                <td colspan="2" class="pl-1">
                    {{ $labaBersih >= 0 ? 'LABA BERSIH PERIODE BERJALAN' : 'RUGI BERSIH PERIODE BERJALAN' }}
                </td>
                <td class="text-right font-mono">
                    Rp {{ number_format($labaBersih, 0, ',', '.') }}
                </td>
            </tr>

        </tbody>
    </table>

    {{-- FOOTER SISTEM RESMI --}}
    <div style="font-size: 7.5pt; color: #555; text-align: right; margin-top: 15px; border-top: 0.5pt solid #ddd; padding-top: 5px;">
        Dicetak pada: {{ now()->translatedFormat('d F Y H:i:s') }} | ABM GROUP Reporting System
    </div>

</body>
</html>
