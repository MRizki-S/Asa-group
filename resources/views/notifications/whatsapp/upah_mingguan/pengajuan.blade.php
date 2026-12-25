📢 *PENGAJUAN UPAH TUKANG MINGGUAN*

Terdapat pengajuan upah tukang mingguan baru yang menunggu pemeriksaan *Manager Produksi*:

• *Nomor Pengajuan:* {{ $pengajuan->nomor_pengajuan }}
• *Tanggal Pengajuan:* {{ $pengajuan->tanggal_pengajuan?->translatedFormat('d F Y') ?? '-' }}
• *Periode:* {{ $pengajuan->periode_mulai?->translatedFormat('d M Y') ?? '-' }} s/d {{ $pengajuan->periode_selesai?->translatedFormat('d M Y') ?? '-' }}
• *Upah Harian ABM:* Rp {{ number_format($pengajuan->total_harian_abm, 0, ',', '.') }}
• *Upah Harian Mangoon:* Rp {{ number_format($pengajuan->total_harian_mangoon, 0, ',', '.') }}
• *Upah Borongan:* Rp {{ number_format($pengajuan->total_borongan, 0, ',', '.') }}
• *Grand Total:* *Rp {{ number_format($pengajuan->grand_total, 0, ',', '.') }}*
• *Diajukan Oleh:* {{ $actor }}
• *Waktu:* {{ $waktu }} WIB
@if(!empty($pengajuan->catatan))
• *Catatan:* {{ $pengajuan->catatan }}
@endif

Mohon *Manager Produksi* untuk memeriksa dan melakukan persetujuan. Terima kasih.

🔗 *Lihat Detail:*
{{ $detailUrl }}
