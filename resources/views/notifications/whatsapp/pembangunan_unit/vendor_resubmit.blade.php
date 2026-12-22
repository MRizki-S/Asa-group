🔄 *PENGAJUAN ULANG PEKERJAAN VENDOR — MENUNGGU ACC SPV LOGISTIK & PENGADAAN*

• *No. Pengajuan:* {{ $order->nomor_pengajuan }}
• *Perumahan:* {{ $namaPerumahan }}
• *Unit:* {{ $namaUnit }}
• *QC:* {{ $namaQc }}
• *Total Nominal:* Rp {{ number_format((float) $totalNominal, 0, ',', '.') }}
• *Diajukan Ulang Oleh:* {{ $pengaju }}
@if(!empty($order->catatan))
• *Catatan:* {{ $order->catatan }}
@endif
