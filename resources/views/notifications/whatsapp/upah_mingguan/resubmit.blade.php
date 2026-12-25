🔄 *PENGAJUAN ULANG (REVISI) UPAH TUKANG MINGGUAN*

Pengajuan upah tukang mingguan yang sebelumnya *DITOLAK* telah *direvisi dan diajukan kembali* untuk diperiksa oleh *Manager Produksi*:

• *Nomor Pengajuan:* {{ $pengajuan->nomor_pengajuan }}
• *Tanggal Pengajuan:* {{ $pengajuan->tanggal_pengajuan?->translatedFormat('d F Y') ?? '-' }}
• *Periode:* {{ $pengajuan->periode_mulai?->translatedFormat('d M Y') ?? '-' }} s/d {{ $pengajuan->periode_selesai?->translatedFormat('d M Y') ?? '-' }}
• *Upah Harian ABM:* Rp {{ number_format($pengajuan->total_harian_abm, 0, ',', '.') }}
• *Upah Harian Mangoon:* Rp {{ number_format($pengajuan->total_harian_mangoon, 0, ',', '.') }}
• *Upah Borongan:* Rp {{ number_format($pengajuan->total_borongan, 0, ',', '.') }}
• *Grand Total:* *Rp {{ number_format($pengajuan->grand_total, 0, ',', '.') }}*
• *Direvisi & Diajukan Oleh:* {{ $actor }}
• *Waktu:* {{ $waktu }} WIB
@if(!empty($pengajuan->catatan))
• *Catatan:* {{ $pengajuan->catatan }}
@endif

Mohon *Manager Produksi* untuk memeriksa kembali hasil revisi dan melakukan persetujuan. Terima kasih.

🔗 *Lihat Detail:*
{{ $detailUrl }}
