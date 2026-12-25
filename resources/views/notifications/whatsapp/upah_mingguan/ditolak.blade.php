❌ *PENOLAKAN UPAH TUKANG MINGGUAN*

Pengajuan upah tukang mingguan berikut *DITOLAK* dan memerlukan perbaikan:

• *Nomor Pengajuan:* {{ $pengajuan->nomor_pengajuan }}
• *Periode:* {{ $pengajuan->periode_mulai?->translatedFormat('d M Y') ?? '-' }} s/d {{ $pengajuan->periode_selesai?->translatedFormat('d M Y') ?? '-' }}
• *Grand Total:* Rp {{ number_format($pengajuan->grand_total, 0, ',', '.') }}
• *Ditolak Oleh:* {{ $actor }} ({{ $role }})
• *Alasan Penolakan:* {{ $pengajuan->alasan_penolakan ?? '-' }}
• *Waktu:* {{ $waktu }} WIB

Mohon *Admin Produksi* untuk segera merevisi dan mengajukan kembali pengajuan ini sesuai catatan di atas. Terima kasih.

🔗 *Lihat Detail & Revisi:*
{{ $detailUrl }}
