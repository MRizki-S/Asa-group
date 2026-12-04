❌ *PENOLAKAN PEKERJAAN VENDOR*

Pengajuan pekerjaan vendor telah *DITOLAK* oleh {{ $penolakRole ?? 'SPV Logistik & Pengadaan' }}:

• *No. Pengajuan:* {{ $order->nomor_pengajuan }}
• *Perumahan:* {{ $namaPerumahan }}
• *Unit:* {{ $namaUnit }}
• *QC:* {{ $namaQc }}
• *Ditolak Oleh:* {{ $penolakName }}
• *Alasan:* {{ $order->alasan_tolak }}
