✅ *ACC PEKERJAAN VENDOR*

Pengajuan pekerjaan vendor telah *DISETUJUI (ACC)* oleh {{ $approverRole ?? 'SPV Logistik & Pengadaan' }}:

• *No. Pengajuan:* {{ $order->nomor_pengajuan }}
• *Perumahan:* {{ $namaPerumahan }}
• *Unit:* {{ $namaUnit }}
• *QC:* {{ $namaQc }}
• *Total Nominal:* Rp {{ number_format((float) $totalNominal, 0, ',', '.') }}
• *Disetujui Oleh:* {{ $approverName }}
• *Tanggal ACC:* {{ $tanggalAcc }}
