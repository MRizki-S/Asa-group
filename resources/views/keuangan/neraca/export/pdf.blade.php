<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Laporan Neraca - {{ $ubsName }}</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 1.0cm 1.2cm;
        }

        body {
            font-family: 'Helvetica', Arial, sans-serif;
            font-size: 8pt;
            color: #1a1a1a;
            line-height: 1.35;
        }

        .header {
            text-align: center;
            border-bottom: 2pt solid #1f2937;
            padding-bottom: 6px;
            margin-bottom: 12px;
        }

        .header .company {
            font-size: 13pt;
            font-weight: bold;
            letter-spacing: 1.5px;
            color: #111;
            margin-bottom: 1px;
        }

        .header .title {
            font-size: 13pt;
            font-weight: 800;
            letter-spacing: 1px;
            color: #1e3a8a;
            margin-bottom: 3px;
        }

        .header .meta {
            font-size: 8pt;
            color: #4b5563;
        }

        /* Layout Skontro 2 Kolom via Master Table */
        .skontro-master {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }

        .skontro-master > tbody > tr > td {
            vertical-align: top;
            padding: 0;
        }

        .col-left {
            width: 49%;
        }

        .col-spacer {
            width: 2%;
        }

        .col-right {
            width: 49%;
        }

        .table-data {
            width: 100%;
            border-collapse: collapse;
            font-size: 7.5pt;
        }

        .table-data thead th {
            border-top: 1.5pt solid #111;
            border-bottom: 1.5pt solid #111;
            background-color: #f3f4f6;
            padding: 4px 5px;
            font-size: 7.5pt;
            text-transform: uppercase;
            font-weight: bold;
            color: #111;
        }

        .th-code {
            width: 18%;
            text-align: left;
        }

        .th-desc {
            width: 52%;
            text-align: left;
        }

        .th-amount {
            width: 30%;
            text-align: right;
        }

        .table-data td {
            padding: 3px 5px;
            vertical-align: middle;
        }

        .section-header td {
            font-weight: bold;
            text-transform: uppercase;
            font-size: 7.5pt;
            background-color: #f9fafb;
            color: #111;
            border-top: 0.5pt solid #d1d5db;
            border-bottom: 0.5pt solid #d1d5db;
            padding-top: 4px;
            padding-bottom: 4px;
        }

        .sub-header td {
            font-style: italic;
            font-size: 7pt;
            color: #4b5563;
            font-weight: bold;
            padding-top: 4px;
            padding-bottom: 2px;
        }

        .row-item td {
            border-bottom: 0.5pt dotted #e5e7eb;
            color: #1f2937;
        }

        .subtotal-row td {
            font-weight: bold;
            border-top: 0.8pt solid #9ca3af;
            border-bottom: 0.5pt solid #d1d5db;
            background-color: #fafafa;
        }

        .final-total-row td {
            font-weight: 800;
            font-size: 8pt;
            border-top: 1.5pt solid #111;
            border-bottom: 3.5pt double #111;
            background-color: #f3f4f6;
            padding-top: 5px;
            padding-bottom: 5px;
        }

        .font-mono {
            font-family: 'Courier New', Courier, monospace;
        }

        .text-right {
            text-align: right;
        }

        .text-left {
            text-align: left;
        }

        .text-center {
            text-align: center;
        }

        .pl-sub {
            padding-left: 10px;
        }

        /* Banner Status Keseimbangan */
        .balance-box {
            margin-top: 5px;
            margin-bottom: 10px;
            padding: 5px 8px;
            font-size: 7.5pt;
            border: 1pt solid #10b981;
            background-color: #ecfdf5;
            color: #065f46;
            font-weight: bold;
            text-align: center;
        }

        .unbalanced-box {
            margin-top: 5px;
            margin-bottom: 10px;
            padding: 5px 8px;
            font-size: 7.5pt;
            border: 1pt solid #ef4444;
            background-color: #fef2f2;
            color: #991b1b;
            font-weight: bold;
            text-align: center;
        }

        /* Note Box */
        .note-box {
            font-size: 7pt;
            color: #6b7280;
            border-top: 0.5pt solid #e5e7eb;
            padding-top: 4px;
            margin-bottom: 12px;
            line-height: 1.3;
        }

        /* Tanda Tangan */
        .signature-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 8px;
        }

        .signature-table td {
            width: 33.33%;
            text-align: center;
            vertical-align: top;
            font-size: 7.5pt;
            padding: 0 10px;
        }

        .sign-space {
            height: 48px;
        }
    </style>
</head>
<body>

    {{-- KOP RESMI LAPORAN --}}
    <div class="header">
        <div class="company">ABM GROUP</div>
        <div class="title">LAPORAN NERACA (BALANCE SHEET)</div>
        <div class="meta">
            {{ $labelPeriode }} &nbsp;|&nbsp; {{ $subLabelPeriode }}<br>
            Entitas: <strong>{{ $ubsName }}</strong> &nbsp;|&nbsp; Mata Uang: IDR (Rupiah)
        </div>
    </div>

    {{-- MASTER SKONTRO DUA KOLOM --}}
    <table class="skontro-master">
        <tr>
            {{-- ==================== SISI KIRI: AKTIVA (ASET) ==================== --}}
            <td class="col-left">
                <table class="table-data">
                    <thead>
                        <tr>
                            <th class="th-code">KODE</th>
                            <th class="th-desc">AKTIVA (ASET)</th>
                            <th class="th-amount">JUMLAH (RP)</th>
                        </tr>
                    </thead>
                    <tbody>
                        {{-- 1. ASET LANCAR --}}
                        <tr class="section-header">
                            <td colspan="3">I. ASET LANCAR</td>
                        </tr>

                        {{-- Kas & Bank --}}
                        @if(count($kasBankList) > 0)
                        <tr class="sub-header">
                            <td colspan="3">Kas & Setara Kas:</td>
                        </tr>
                        @foreach($kasBankList as $item)
                        <tr class="row-item">
                            <td class="font-mono">{{ $item['kode_akun'] }}</td>
                            <td class="pl-sub">{{ $item['nama_akun'] }}</td>
                            <td class="text-right font-mono">
                                {{ $item['saldo'] < 0 ? '(' . number_format(abs($item['saldo']), 0, ',', '.') . ')' : number_format($item['saldo'], 0, ',', '.') }}
                            </td>
                        </tr>
                        @endforeach
                        @endif

                        {{-- Piutang --}}
                        @if(count($piutangList) > 0)
                        <tr class="sub-header">
                            <td colspan="3">Piutang Usaha:</td>
                        </tr>
                        @foreach($piutangList as $item)
                        <tr class="row-item">
                            <td class="font-mono">{{ $item['kode_akun'] }}</td>
                            <td class="pl-sub">{{ $item['nama_akun'] }}</td>
                            <td class="text-right font-mono">
                                {{ $item['saldo'] < 0 ? '(' . number_format(abs($item['saldo']), 0, ',', '.') . ')' : number_format($item['saldo'], 0, ',', '.') }}
                            </td>
                        </tr>
                        @endforeach
                        @endif

                        {{-- Persediaan --}}
                        @if(count($persediaanList) > 0)
                        <tr class="sub-header">
                            <td colspan="3">Persediaan Properti & Material:</td>
                        </tr>
                        @foreach($persediaanList as $item)
                        <tr class="row-item">
                            <td class="font-mono">{{ $item['kode_akun'] }}</td>
                            <td class="pl-sub">{{ $item['nama_akun'] }}</td>
                            <td class="text-right font-mono">
                                {{ $item['saldo'] < 0 ? '(' . number_format(abs($item['saldo']), 0, ',', '.') . ')' : number_format($item['saldo'], 0, ',', '.') }}
                            </td>
                        </tr>
                        @endforeach
                        @endif

                        {{-- Uang Muka --}}
                        @if(count($uangMukaList) > 0)
                        <tr class="sub-header">
                            <td colspan="3">Uang Muka & Biaya Dibayar Dimuka:</td>
                        </tr>
                        @foreach($uangMukaList as $item)
                        <tr class="row-item">
                            <td class="font-mono">{{ $item['kode_akun'] }}</td>
                            <td class="pl-sub">{{ $item['nama_akun'] }}</td>
                            <td class="text-right font-mono">
                                {{ $item['saldo'] < 0 ? '(' . number_format(abs($item['saldo']), 0, ',', '.') . ')' : number_format($item['saldo'], 0, ',', '.') }}
                            </td>
                        </tr>
                        @endforeach
                        @endif

                        {{-- Aset Lancar Lain --}}
                        @if(count($asetLancarLainList) > 0)
                        <tr class="sub-header">
                            <td colspan="3">Aset Lancar Lainnya:</td>
                        </tr>
                        @foreach($asetLancarLainList as $item)
                        <tr class="row-item">
                            <td class="font-mono">{{ $item['kode_akun'] }}</td>
                            <td class="pl-sub">{{ $item['nama_akun'] }}</td>
                            <td class="text-right font-mono">
                                {{ $item['saldo'] < 0 ? '(' . number_format(abs($item['saldo']), 0, ',', '.') . ')' : number_format($item['saldo'], 0, ',', '.') }}
                            </td>
                        </tr>
                        @endforeach
                        @endif

                        {{-- Subtotal Aset Lancar --}}
                        <tr class="subtotal-row">
                            <td></td>
                            <td>Total Aset Lancar</td>
                            <td class="text-right font-mono">Rp {{ number_format($subtotalAsetLancar, 0, ',', '.') }}</td>
                        </tr>

                        {{-- 2. ASET TETAP --}}
                        <tr class="section-header">
                            <td colspan="3">II. ASET TETAP & PERALATAN</td>
                        </tr>
                        @forelse($asetTetapList as $item)
                        <tr class="row-item">
                            <td class="font-mono">{{ $item['kode_akun'] }}</td>
                            <td class="pl-sub">{{ $item['nama_akun'] }}</td>
                            <td class="text-right font-mono">
                                {{ $item['saldo'] < 0 ? '(' . number_format(abs($item['saldo']), 0, ',', '.') . ')' : number_format($item['saldo'], 0, ',', '.') }}
                            </td>
                        </tr>
                        @empty
                        <tr class="row-item">
                            <td colspan="3" class="text-center" style="color: #999; font-style: italic;">Tidak ada saldo aset tetap</td>
                        </tr>
                        @endforelse

                        {{-- Subtotal Aset Tetap --}}
                        <tr class="subtotal-row">
                            <td></td>
                            <td>Total Aset Tetap</td>
                            <td class="text-right font-mono">Rp {{ number_format($subtotalAsetTetap, 0, ',', '.') }}</td>
                        </tr>

                        {{-- TOTAL AKTIVA (DOUBLE BOTTOM LINE) --}}
                        <tr class="final-total-row">
                            <td></td>
                            <td>TOTAL AKTIVA (ASET)</td>
                            <td class="text-right font-mono">Rp {{ number_format($totalAktiva, 0, ',', '.') }}</td>
                        </tr>
                    </tbody>
                </table>
            </td>

            {{-- SPACER TENGAH --}}
            <td class="col-spacer"></td>

            {{-- ==================== SISI KANAN: PASIVA (KEWAJIBAN & EKUITAS) ==================== --}}
            <td class="col-right">
                <table class="table-data">
                    <thead>
                        <tr>
                            <th class="th-code">KODE</th>
                            <th class="th-desc">PASIVA (KEWAJIBAN & EKUITAS)</th>
                            <th class="th-amount">JUMLAH (RP)</th>
                        </tr>
                    </thead>
                    <tbody>
                        {{-- 1. KEWAJIBAN --}}
                        <tr class="section-header">
                            <td colspan="3">I. KEWAJIBAN (LIABILITAS)</td>
                        </tr>

                        {{-- Kewajiban Pendek --}}
                        @if(count($kewajibanPendekList) > 0)
                        <tr class="sub-header">
                            <td colspan="3">Kewajiban Jangka Pendek:</td>
                        </tr>
                        @foreach($kewajibanPendekList as $item)
                        <tr class="row-item">
                            <td class="font-mono">{{ $item['kode_akun'] }}</td>
                            <td class="pl-sub">{{ $item['nama_akun'] }}</td>
                            <td class="text-right font-mono">
                                {{ $item['saldo'] < 0 ? '(' . number_format(abs($item['saldo']), 0, ',', '.') . ')' : number_format($item['saldo'], 0, ',', '.') }}
                            </td>
                        </tr>
                        @endforeach
                        <tr class="row-item" style="font-style: italic; color: #555;">
                            <td></td>
                            <td class="pl-sub">Subtotal Kewajiban Pendek</td>
                            <td class="text-right font-mono">{{ number_format($subtotalKewajibanPendek, 0, ',', '.') }}</td>
                        </tr>
                        @endif

                        {{-- Kewajiban Panjang --}}
                        @if(count($kewajibanPanjangList) > 0)
                        <tr class="sub-header">
                            <td colspan="3">Kewajiban Jangka Panjang:</td>
                        </tr>
                        @foreach($kewajibanPanjangList as $item)
                        <tr class="row-item">
                            <td class="font-mono">{{ $item['kode_akun'] }}</td>
                            <td class="pl-sub">{{ $item['nama_akun'] }}</td>
                            <td class="text-right font-mono">
                                {{ $item['saldo'] < 0 ? '(' . number_format(abs($item['saldo']), 0, ',', '.') . ')' : number_format($item['saldo'], 0, ',', '.') }}
                            </td>
                        </tr>
                        @endforeach
                        <tr class="row-item" style="font-style: italic; color: #555;">
                            <td></td>
                            <td class="pl-sub">Subtotal Kewajiban Panjang</td>
                            <td class="text-right font-mono">{{ number_format($subtotalKewajibanPanjang, 0, ',', '.') }}</td>
                        </tr>
                        @endif

                        {{-- Total Kewajiban --}}
                        <tr class="subtotal-row">
                            <td></td>
                            <td>Total Kewajiban</td>
                            <td class="text-right font-mono">Rp {{ number_format($totalKewajiban, 0, ',', '.') }}</td>
                        </tr>

                        {{-- 2. EKUITAS --}}
                        <tr class="section-header">
                            <td colspan="3">II. EKUITAS (MODAL)</td>
                        </tr>
                        <tr class="row-item">
                            <td class="font-mono">3100</td>
                            <td class="pl-sub">Modal Awal Disetor</td>
                            <td class="text-right font-mono">{{ number_format($ekuitas['modalAwal'], 0, ',', '.') }}</td>
                        </tr>
                        @if($ekuitas['setoranModal'] != 0)
                        <tr class="row-item">
                            <td class="font-mono">3100</td>
                            <td class="pl-sub">Tambahan Setoran Modal</td>
                            <td class="text-right font-mono">{{ number_format($ekuitas['setoranModal'], 0, ',', '.') }}</td>
                        </tr>
                        @endif
                        <tr class="row-item">
                            <td class="font-mono">L/R</td>
                            <td class="pl-sub">{{ $ekuitas['labaBersih'] >= 0 ? 'Laba Bersih Periode Berjalan' : 'Rugi Bersih Periode Berjalan' }}</td>
                            <td class="text-right font-mono">
                                {{ $ekuitas['labaBersih'] < 0 ? '(' . number_format(abs($ekuitas['labaBersih']), 0, ',', '.') . ')' : number_format($ekuitas['labaBersih'], 0, ',', '.') }}
                            </td>
                        </tr>
                        @if($ekuitas['prive'] != 0)
                        <tr class="row-item">
                            <td class="font-mono">3200</td>
                            <td class="pl-sub">Prive Pemilik</td>
                            <td class="text-right font-mono">({{ number_format($ekuitas['prive'], 0, ',', '.') }})</td>
                        </tr>
                        @endif

                        {{-- Total Ekuitas --}}
                        <tr class="subtotal-row">
                            <td></td>
                            <td>Total Ekuitas (Modal Akhir)</td>
                            <td class="text-right font-mono">Rp {{ number_format($totalEkuitas, 0, ',', '.') }}</td>
                        </tr>

                        {{-- TOTAL PASIVA (DOUBLE BOTTOM LINE) --}}
                        <tr class="final-total-row">
                            <td></td>
                            <td>TOTAL PASIVA (KEWAJIBAN + EKUITAS)</td>
                            <td class="text-right font-mono">Rp {{ number_format($totalPasiva, 0, ',', '.') }}</td>
                        </tr>
                    </tbody>
                </table>
            </td>
        </tr>
    </table>

    {{-- INDIKATOR KESEIMBANGAN --}}
    @if($isBalanced)
    <div class="balance-box">
        [ ✓ BALANCE / SEIMBANG ] &nbsp; TOTAL AKTIVA: Rp {{ number_format($totalAktiva, 0, ',', '.') }} &nbsp;|&nbsp; TOTAL PASIVA: Rp {{ number_format($totalPasiva, 0, ',', '.') }} &nbsp;|&nbsp; SELISIH: Rp 0
    </div>
    @else
    <div class="unbalanced-box">
        [ ! NERACA TIDAK SEIMBANG ] &nbsp; TOTAL AKTIVA: Rp {{ number_format($totalAktiva, 0, ',', '.') }} &nbsp;|&nbsp; TOTAL PASIVA: Rp {{ number_format($totalPasiva, 0, ',', '.') }} &nbsp;|&nbsp; SELISIH: Rp {{ number_format($selisih, 0, ',', '.') }}
    </div>
    @endif

    {{-- CATATAN LAPORAN --}}
    <div class="note-box">
        • <em>Persamaan Dasar Akuntansi: Aktiva (Aset) = Kewajiban (Liabilitas) + Ekuitas (Modal).</em><br>
        • <em>Saldo Laba Bersih disinkronkan otomatis dari Laporan Laba Rugi dan Modal Akhir dari Laporan Perubahan Modal.</em>
    </div>

    {{-- FOOTER SISTEM RESMI --}}
    <div style="font-size: 7.5pt; color: #555; text-align: right; margin-top: 15px; border-top: 0.5pt solid #ddd; padding-top: 5px;">
        Dicetak pada: {{ now()->translatedFormat('d F Y H:i:s') }} | ABM GROUP Reporting System
    </div>

</body>
</html>
