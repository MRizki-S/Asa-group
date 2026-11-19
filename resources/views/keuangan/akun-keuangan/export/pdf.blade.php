<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
    <title>Daftar Akun Keuangan (Chart of Accounts)</title>
    <style>
        @page {
            margin: 25px 30px;
        }

        body {
            font-family: 'Helvetica', 'Arial', sans-serif;
            font-size: 8pt;
            color: #1f2937;
            line-height: 1.3;
        }

        /* Header / Kop */
        .header-container {
            border-bottom: 2px solid #1e3a8a;
            padding-bottom: 10px;
            margin-bottom: 15px;
        }

        .header-table {
            width: 100%;
            border-collapse: collapse;
        }

        .company-name {
            font-size: 13pt;
            font-weight: bold;
            color: #1e3a8a;
            margin: 0;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .report-title {
            font-size: 10pt;
            font-weight: bold;
            color: #374151;
            margin: 3px 0 0 0;
        }

        .meta-text {
            font-size: 7.5pt;
            color: #6b7280;
            text-align: right;
        }

        /* Summary Badges */
        .summary-box {
            background-color: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 4px;
            padding: 6px 12px;
            margin-bottom: 12px;
            font-size: 8pt;
        }

        .summary-badge {
            display: inline-block;
            margin-right: 20px;
        }

        .summary-label {
            color: #64748b;
        }

        .summary-value {
            font-weight: bold;
            color: #0f172a;
        }

        /* Table */
        table.data-table {
            width: 100%;
            border-collapse: collapse;
        }

        table.data-table th {
            background-color: #1e3a8a;
            color: #ffffff;
            font-size: 7.5pt;
            font-weight: bold;
            text-transform: uppercase;
            padding: 6px 4px;
            border: 1px solid #1e3a8a;
            text-align: left;
        }

        table.data-table th.text-center {
            text-align: center;
        }

        table.data-table td {
            padding: 4px 5px;
            border-bottom: 1px solid #e5e7eb;
            font-size: 7.5pt;
            vertical-align: middle;
        }

        /* Row Types */
        tr.lvl-0 {
            background-color: #dbeafe;
            font-weight: bold;
            color: #1e3a8a;
        }

        tr.lvl-0 td {
            border-top: 1.5px solid #93c5fd;
            border-bottom: 1.5px solid #93c5fd;
            font-size: 8pt;
        }

        tr.lvl-1 {
            background-color: #f3f4f6;
            font-weight: bold;
            color: #111827;
        }

        tr.lvl-2 {
            font-weight: bold;
            color: #1f2937;
        }

        /* Badges */
        .badge {
            display: inline-block;
            padding: 2px 6px;
            border-radius: 3px;
            font-size: 6.5pt;
            font-weight: bold;
            text-transform: uppercase;
        }

        .badge-header {
            background-color: #e0e7ff;
            color: #3730a3;
        }

        .badge-detail {
            background-color: #ecfdf5;
            color: #065f46;
        }

        .badge-debit {
            background-color: #fef3c7;
            color: #92400e;
        }

        .badge-kredit {
            background-color: #fce7f3;
            color: #9d174d;
        }

        .text-center {
            text-align: center;
        }

        .footer {
            margin-top: 15px;
            border-top: 1px solid #e5e7eb;
            padding-top: 6px;
            font-size: 7pt;
            color: #9ca3af;
            text-align: center;
        }
    </style>
</head>

<body>
    {{-- Header --}}
    <div class="header-container">
        <table class="header-table">
            <tr>
                <td>
                    <div class="company-name">PT ALVIN BHAKTI MANDIRI / ASA GROUP</div>
                    <div class="report-title">DAFTAR AKUN KEUANGAN (CHART OF ACCOUNTS)</div>
                </td>
                <td class="meta-text" style="vertical-align: bottom;">
                    <div>Tanggal Cetak: <strong>{{ now()->translatedFormat('d F Y H:i') }}</strong></div>
                    <div>Sistem Akuntansi Terpadu</div>
                </td>
            </tr>
        </table>
    </div>

    {{-- Summary Box --}}
    @php
        $totalAkun = count($accounts);
        $totalHeader = $accounts->where('is_leaf', false)->count();
        $totalDetail = $accounts->where('is_leaf', true)->count();
    @endphp
    <div class="summary-box">
        <span class="summary-badge">
            <span class="summary-label">Total Akun:</span>
            <span class="summary-value">{{ $totalAkun }} Akun</span>
        </span>
        <span class="summary-badge">
            <span class="summary-label">Akun Induk (Header):</span>
            <span class="summary-value">{{ $totalHeader }} Akun</span>
        </span>
        <span class="summary-badge">
            <span class="summary-label">Akun Transaksi (Detail):</span>
            <span class="summary-value">{{ $totalDetail }} Akun</span>
        </span>
    </div>

    {{-- Table Data --}}
    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 13%;" class="text-center">Kode Akun</th>
                <th style="width: 41%;">Nama Akun</th>
                <th style="width: 17%;">Kategori</th>
                <th style="width: 10%;" class="text-center">Tipe</th>
                <th style="width: 9%;" class="text-center">Saldo</th>
                <th style="width: 10%;" class="text-center">Laporan</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($accounts as $acc)
                @php
                    $depth = $acc->depth ?? 0;
                    $rowClass = '';
                    if (!$acc->is_leaf) {
                        if ($depth === 0) {
                            $rowClass = 'lvl-0';
                        } elseif ($depth === 1) {
                            $rowClass = 'lvl-1';
                        } elseif ($depth === 2) {
                            $rowClass = 'lvl-2';
                        }
                    }
                    $paddingLeft = $depth * 12;
                @endphp
                <tr class="{{ $rowClass }}">
                    <td class="text-center" style="font-family: monospace; font-size: 7.5pt;">
                        {{ $acc->kode_akun }}
                    </td>
                    <td style="padding-left: {{ $paddingLeft + 6 }}px;">
                        @if ($depth > 0)
                            <span style="color: #9ca3af; margin-right: 3px;">├─</span>
                        @endif
                        {{ $acc->nama_akun }}
                    </td>
                    <td>
                        {{ $acc->kategori->nama ?? '-' }}
                    </td>
                    <td class="text-center">
                        @if ($acc->is_leaf)
                            <span class="badge badge-detail">Detail</span>
                        @else
                            <span class="badge badge-header">Header</span>
                        @endif
                    </td>
                    <td class="text-center">
                        @php $bal = strtolower($acc->kategori->normal_balance ?? ''); @endphp
                        @if ($bal === 'debit')
                            <span class="badge badge-debit">Debit</span>
                        @elseif ($bal === 'kredit')
                            <span class="badge badge-kredit">Kredit</span>
                        @else
                            -
                        @endif
                    </td>
                    <td class="text-center" style="font-size: 7pt;">
                        {{ strtoupper(str_replace('_', ' ', $acc->kategori->laporan ?? '-')) }}
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="footer">
        Dicetak otomatis dari Sistem Keuangan ASA Group | Dokumen Internal Resmi
    </div>
</body>

</html>
