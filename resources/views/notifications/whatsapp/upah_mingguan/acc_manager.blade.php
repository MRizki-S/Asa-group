✅ *ACC MANAGER PRODUKSI — UPAH TUKANG MINGGUAN*

Pengajuan upah tukang mingguan berikut telah *disetujui oleh Manager Produksi* dan diteruskan ke *Staf Akuntan / Keuangan*:

• *Nomor Pengajuan:* {{ $pengajuan->nomor_pengajuan }}
• *Periode:* {{ $pengajuan->periode_mulai?->translatedFormat('d M Y') ?? '-' }} s/d {{ $pengajuan->periode_selesai?->translatedFormat('d M Y') ?? '-' }}
• *Upah Harian ABM:* Rp {{ number_format($pengajuan->total_harian_abm, 0, ',', '.') }}
• *Upah Harian Mangoon:* Rp {{ number_format($pengajuan->total_harian_mangoon, 0, ',', '.') }}
• *Upah Borongan:* Rp {{ number_format($pengajuan->total_borongan, 0, ',', '.') }}
• *Grand Total:* *Rp {{ number_format($pengajuan->grand_total, 0, ',', '.') }}*
• *Disetujui Oleh:* {{ $actor }} (Manager Produksi)
• *Waktu ACC:* {{ $waktu }} WIB

Mohon *Staf Akuntan / Keuangan* untuk melakukan pemeriksaan akhir, potongan bon (bila ada), dan proses pencairan. Terima kasih.

🔗 *Lihat Detail:*
{{ $detailUrl }}
