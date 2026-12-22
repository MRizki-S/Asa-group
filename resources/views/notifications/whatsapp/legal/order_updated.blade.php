✏️ *PERUBAHAN DETAIL ORDER SERTIFIKAT*

• *No. Order:* {{ $order->nomor_order }}
• *Sertifikat:* {{ $namaSertifikat }} ({{ $kodeUbs }})
• *Nomor HGB / NIBEL:* {{ $nomorHgb }}
• *Status Order:* {{ $order->status_label }}
• *Diubah Oleh:* {{ $pengubah }}
• *Waktu Perubahan:* {{ $waktuUbah }}

*Rincian Perubahan:*
• *Target Tanggal:* @if($targetTanggalBerubah){{ $targetTanggalLama }} → *{{ $targetTanggalBaru }}*@else{{ $targetTanggalBaru }}@endif

• *Keperluan:* @if($keperluanBerubah){{ $keperluanLama }} → *{{ $keperluanBaru }}*@else{{ $keperluanBaru }}@endif
