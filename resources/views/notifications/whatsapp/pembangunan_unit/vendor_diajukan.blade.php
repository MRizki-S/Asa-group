🛠️ *PEKERJAAN VENDOR — MENUNGGU ACC SPV LOGISTIK & PENGADAAN*

• *No. Pengajuan:* {{ $order->nomor_pengajuan }}
• *Perumahan:* {{ $namaPerumahan }}
• *Unit:* {{ $namaUnit }}
• *QC:* {{ $namaQc }}
• *Tanggal:* {{ $tanggal }}
• *Diinput Oleh:* {{ $pengaju }}

*Daftar Pekerjaan:*
@foreach($order->details as $idx => $item)
{{ $idx + 1 }}. *{{ $item->pekerjaan }}*{{ !empty($item->nama_vendor) ? ' (' . $item->nama_vendor . ')' : '' }} — Rp {{ number_format((float) $item->nominal, 0, ',', '.') }}
@endforeach

• *Total Nominal:* Rp {{ number_format((float) $totalNominal, 0, ',', '.') }}
@if(!empty($order->catatan))
• *Catatan:* {{ $order->catatan }}
@endif
