💵 *PERSETUJUAN & PENCAIRAN UPAH TUKANG MINGGUAN*

Pengajuan upah tukang mingguan berikut telah *DISETUJUI & DICAIRKAN oleh Staf Akuntan / Keuangan*:

• *Nomor Pengajuan:* {{ $pengajuan->nomor_pengajuan }}
• *Periode:* {{ $pengajuan->periode_mulai?->translatedFormat('d M Y') ?? '-' }} s/d {{ $pengajuan->periode_selesai?->translatedFormat('d M Y') ?? '-' }}
• *Upah Harian ABM (Bersih):* Rp {{ number_format($pengajuan->total_harian_abm, 0, ',', '.') }}
• *Upah Harian Mangoon (Bersih):* Rp {{ number_format($pengajuan->total_harian_mangoon, 0, ',', '.') }}
• *Upah Borongan (Bersih):* Rp {{ number_format($pengajuan->total_borongan, 0, ',', '.') }}
• *Grand Total Pencairan:* *Rp {{ number_format($pengajuan->grand_total, 0, ',', '.') }}*
• *Disetujui Oleh:* {{ $actor }} (Staf Akuntan / Keuangan)
• *Waktu ACC:* {{ $waktu }} WIB

Biaya upah harian telah otomatis didistribusikan ke termin pembangunan terkait. Terima kasih.

🔗 *Lihat Detail:*
{{ $detailUrl }}
