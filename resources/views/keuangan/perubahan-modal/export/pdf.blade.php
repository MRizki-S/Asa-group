<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Laporan Perubahan Modal - {{ $ubsName }}</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 1.2cm 1.5cm;
        }

        body {
            font-family: 'Helvetica', Arial, sans-serif;
            font-size: 8.5pt;
            color: #1a1a1a;
            line-height: 1.4;
        }

        .header {
            text-align: center;
            border-bottom: 2pt solid #333;
            padding-bottom: 8px;
            margin-bottom: 15px;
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
            margin-bottom: 15px;
        }

        thead th {
            border-top: 1.5pt solid #222;
            border-bottom: 1.5pt solid #222;
            padding: 6px 8px;
            font-size: 8pt;
            text-transform: uppercase;
            font-weight: bold;
            color: #111;
        }

        .col-kode {
            width: 15%;
            text-align: left;
        }

        .col-nama {
            width: 57%;
            text-align: left;
        }

        .col-jumlah {
            width: 28%;
            text-align: right;
        }

        td {
            padding: 5px 8px;
            vertical-align: middle;
        }

        .section-header {
            font-weight: bold;
            text-transform: uppercase;
            font-size: 8pt;
            color: #374151;
            padding-top: 8px;
            padding-bottom: 3px;
        }

        .row-item td {
            font-size: 8pt;
            color: #333;
            border-bottom: 0.5pt dotted #e5e7eb;
        }

        .row-modal-awal td {
            background-color: #f9fafb;
            font-weight: bold;
            font-size: 8.5pt;
            border-top: 0.5pt solid #d1d5db;
            border-bottom: 0.5pt solid #d1d5db;
        }

        .subtotal-row td {
            font-weight: bold;
            border-top: 1pt solid #888;
            border-bottom: 1pt solid #888;
            background-color: #f9fafb;
            font-size: 8pt;
        }

        .highlight-net td {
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
        .pl-2 { padding-left: 18px; }

        .spacer {
            height: 8px;
        }

        .note-box {
            font-size: 7.5pt;
            color: #666;
            line-height: 1.35;
            padding-top: 5px;
            border-top: 0.5pt solid #e5e7eb;
            margin-bottom: 25px;
        }

        .footer {
            margin-top: 15px;
            page-break-inside: avoid;
        }

        .signature-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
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
        <div class="title">LAPORAN PERUBAHAN MODAL</div>
        <div class="meta">
            <strong>Entitas:</strong> {{ $ubsName }}
            &nbsp;|&nbsp;
            <strong>Periode:</strong> {{ $labelPeriode }}
            @if($tanggalMulai && $tanggalSelesai)
            &nbsp;({{ \Carbon\Carbon::parse($tanggalMulai)->translatedFormat('d M Y') }} s/d {{ \Carbon\Carbon::parse($tanggalSelesai)->translatedFormat('d M Y') }})
            @endif
        </div>
    </div>

    {{-- TABEL FORMAL STAFEL --}}
    <table>
        <thead>
            <tr>
                <th class="col-kode">Kode</th>
                <th class="col-nama">Keterangan Akun Ekuitas</th>
                <th class="col-jumlah">Jumlah (Rp)</th>
            </tr>
        </thead>
        <tbody>

            {{-- 1. MODAL AWAL --}}
            <tr class="row-modal-awal">
                <td class="font-mono">3100</td>
                <td>
                    Modal Awal Pemilik 
                    @if($tanggalMulai)
                    <span style="font-weight: normal; color: #666; font-size: 8pt;">(per {{ \Carbon\Carbon::parse($tanggalMulai)->translatedFormat('d M Y') }})</span>
                    @endif
                </td>
                <td class="text-right font-mono">{{ number_format($modalAwal, 0, ',', '.') }}</td>
            </tr>

            <tr><td colspan="3" class="spacer"></td></tr>

            {{-- SEKSI: PENAMBAHAN / PENGURANGAN MODAL --}}
            <tr class="section-header">
                <td colspan="3">Penambahan / (Pengurangan) Modal:</td>
            </tr>

            {{-- Setoran Modal Tambahan --}}
            <tr class="row-item">
                <td class="font-mono pl-2" style="color: #666;">3100</td>
                <td class="pl-2">• Setoran Modal Tambahan Pemilik</td>
                <td class="text-right font-mono">{{ number_format($setoranModal, 0, ',', '.') }}</td>
            </tr>

            {{-- Laba / Rugi Bersih --}}
            <tr class="row-item">
                <td class="font-mono pl-2" style="color: #666;">-</td>
                <td class="pl-2">
                    • {{ $labaBersih >= 0 ? 'Laba Bersih Periode Berjalan' : 'Rugi Bersih Periode Berjalan' }}
                    <span style="font-size: 7.5pt; color: #1e3a8a;">(Laporan Laba Rugi)</span>
                </td>
                <td class="text-right font-mono">
                    {{ $labaBersih >= 0 ? number_format($labaBersih, 0, ',', '.') : '(' . number_format(abs($labaBersih), 0, ',', '.') . ')' }}
                </td>
            </tr>

            {{-- Penarikan Prive --}}
            <tr class="row-item">
                <td class="font-mono pl-2" style="color: #666;">3200</td>
                <td class="pl-2">• Penarikan Prive Pemilik (Keperluan Pribadi)</td>
                <td class="text-right font-mono">({{ number_format($prive, 0, ',', '.') }})</td>
            </tr>

            {{-- SUBTOTAL PERUBAHAN MODAL --}}
            <tr class="subtotal-row">
                <td colspan="2" class="pl-1">
                    {{ $perubahanModalBersih >= 0 ? 'Kenaikan Modal Bersih Periode Berjalan' : 'Penurunan Modal Bersih Periode Berjalan' }}
                </td>
                <td class="text-right font-mono">
                    {{ $perubahanModalBersih >= 0 ? number_format($perubahanModalBersih, 0, ',', '.') : '(' . number_format(abs($perubahanModalBersih), 0, ',', '.') . ')' }}
                </td>
            </tr>

            <tr><td colspan="3" class="spacer"></td></tr>

            {{-- 2. MODAL AKHIR --}}
            <tr class="highlight-net">
                <td class="font-mono">3100</td>
                <td>
                    MODAL AKHIR PEMILIK 
                    @if($tanggalSelesai)
                    <span style="font-weight: normal; color: #555; font-size: 8pt;">(per {{ \Carbon\Carbon::parse($tanggalSelesai)->translatedFormat('d M Y') }})</span>
                    @endif
                </td>
                <td class="text-right font-mono">
                    Rp {{ number_format($modalAkhir, 0, ',', '.') }}
                </td>
            </tr>

        </tbody>
    </table>

    {{-- CATATAN LAPORAN --}}
    <div class="note-box">
        • <em>Laba Bersih tersinkronisasi otomatis dari Laporan Laba Rugi periode berjalan.</em><br>
        • <em>Nilai Modal Akhir ini menjadi acuan saldo Ekuitas pada Laporan Neraca (Balance Sheet).</em>
    </div>

    {{-- FOOTER SISTEM RESMI --}}
    <div style="font-size: 7.5pt; color: #555; text-align: right; margin-top: 15px; border-top: 0.5pt solid #ddd; padding-top: 5px;">
        Dicetak pada: {{ now()->translatedFormat('d F Y H:i:s') }} | ABM GROUP Reporting System
    </div>

</body>
</html>
