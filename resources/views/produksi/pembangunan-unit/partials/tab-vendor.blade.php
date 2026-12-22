<div x-show="tab === 'vendor'" class="space-y-4">
    @php
        $vendorOrders = $qc->vendorOrders ?? collect();
        $approvedVendorOrders = $vendorOrders->where('status', 'selesai');
        $totalVendorDisetujui = $approvedVendorOrders->sum(fn($vo) => $vo->details->sum('nominal'));
    @endphp

    {{-- Ringkasan Total Biaya Vendor Disetujui --}}
    <div class="rounded-xl border border-indigo-100 bg-indigo-50/60 dark:bg-indigo-950/20 dark:border-indigo-900/40 p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
        <div>
            <p class="text-[10px] font-bold text-indigo-600 dark:text-indigo-400 uppercase tracking-wider">Total Realisasi Pekerjaan Vendor (Disetujui)</p>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">{{ $approvedVendorOrders->count() }} pengajuan disetujui pada QC ini</p>
        </div>
        <div class="text-lg font-black text-indigo-700 dark:text-indigo-300 font-mono">
            Rp {{ number_format((float) $totalVendorDisetujui, 0, ',', '.') }}
        </div>
    </div>

    {{-- Header Daftar --}}
    <div class="flex flex-col sm:flex-row justify-between sm:items-center gap-3 px-1 pt-1">
        <div class="flex items-center gap-3">
            <h4 class="text-[10px] font-black text-gray-400 uppercase tracking-[0.2em]">Daftar Pekerjaan Vendor</h4>
            <span class="bg-blue-100 text-blue-600 text-[9px] font-bold px-2 py-0.5 rounded-full">
                {{ $vendorOrders->count() }} Total
            </span>
        </div>

        @can('gudang.pekerjaan-vendor.create')
            @if ($data->status_pembangunan === 'proses')
                <a href="{{ route('gudang.pekerjaanVendor.create') }}"
                    class="inline-flex items-center gap-1.5 px-3.5 py-1.5 bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold rounded-xl shadow-sm transition-all">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                    <span>Input Vendor</span>
                </a>
            @endif
        @endcan
    </div>

    {{-- Tabel Pekerjaan Vendor --}}
    @if ($vendorOrders->count() > 0)
        <div class="overflow-x-auto border border-gray-200 dark:border-gray-700 rounded-xl shadow-sm bg-white dark:bg-gray-800/40">
            <table class="w-full text-left border-collapse">
                <thead class="bg-gray-50 dark:bg-gray-800/50">
                    <tr>
                        <th class="w-10 px-4 py-3"></th>
                        <th class="px-4 py-3 text-[10px] font-bold text-gray-500 uppercase tracking-wider">Tanggal &amp; No Pengajuan</th>
                        <th class="px-4 py-3 text-[10px] font-bold text-gray-500 uppercase tracking-wider text-center">Pekerjaan</th>
                        <th class="px-4 py-3 text-[10px] font-bold text-gray-500 uppercase tracking-wider text-right">Total Nominal</th>
                        <th class="w-36 px-4 py-3 text-[10px] font-bold text-gray-500 uppercase text-center tracking-wider">Status</th>
                    </tr>
                </thead>

                @foreach ($vendorOrders as $vOrder)
                    @php
                        $vStatusMap = [
                            'diproses' => 'bg-blue-50 text-blue-600 border-blue-100',
                            'selesai' => 'bg-emerald-50 text-emerald-600 border-emerald-100',
                            'ditolak' => 'bg-red-50 text-red-600 border-red-100',
                        ];
                        $vStatusLabels = [
                            'diproses' => 'Diajukan',
                            'selesai' => 'Selesai',
                            'ditolak' => 'Ditolak',
                        ];
                        $vStyle = $vStatusMap[$vOrder->status] ?? 'bg-gray-50 text-gray-500 border-gray-100';
                        $vLabel = $vStatusLabels[$vOrder->status] ?? strtoupper($vOrder->status);
                    @endphp
                    <tbody x-data="{ open: false }" class="border-t border-gray-100 dark:border-gray-800">
                        <tr @click="open = !open" class="hover:bg-gray-50 dark:hover:bg-white/5 transition-colors cursor-pointer">
                            <td class="px-4 py-3.5 text-center">
                                <svg xmlns="http://www.w3.org/2000/svg"
                                    class="w-3 h-3 text-gray-400 transition-transform duration-300 mx-auto"
                                    :class="open ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M19 9l-7 7-7-7" />
                                </svg>
                            </td>
                            <td class="px-4 py-3.5">
                                <p class="text-[9px] text-gray-400 font-medium uppercase tracking-wider mb-0.5">
                                    {{ $vOrder->tanggal?->translatedFormat('d M Y') ?? '-' }}
                                </p>
                                <p class="text-xs font-bold text-gray-700 dark:text-gray-200 font-mono">
                                    {{ $vOrder->nomor_pengajuan }}
                                </p>
                            </td>
                            <td class="px-4 py-3.5 text-center text-xs font-semibold text-gray-600 dark:text-gray-300">
                                {{ $vOrder->details->count() }} Item
                            </td>
                            <td class="px-4 py-3.5 text-right text-xs font-black text-gray-900 dark:text-white font-mono">
                                Rp {{ number_format((float) $vOrder->details->sum('nominal'), 0, ',', '.') }}
                            </td>
                            <td class="px-4 py-3.5 text-center">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[9px] font-black uppercase border {{ $vStyle }}">
                                    {{ $vLabel }}
                                </span>
                            </td>
                        </tr>

                        <tr x-show="open" x-cloak>
                            <td colspan="5" class="p-0 border-none bg-gray-50/50 dark:bg-gray-900/40">
                                <div x-show="open" x-collapse class="px-6 py-4 border-t border-gray-100 dark:border-gray-800 space-y-3">
                                    <div class="overflow-x-auto rounded-lg border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800">
                                        <table class="w-full text-left text-xs border-collapse">
                                            <thead class="bg-gray-50 dark:bg-gray-900/50 text-[10px] font-bold text-gray-500 uppercase">
                                                <tr>
                                                    <th class="p-2.5 w-10 text-center">No</th>
                                                    <th class="p-2.5">Pekerjaan Vendor</th>
                                                    <th class="p-2.5">Nama Vendor</th>
                                                    <th class="p-2.5">Keterangan</th>
                                                    <th class="p-2.5 text-right">Nominal</th>
                                                </tr>
                                            </thead>
                                            <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                                                @foreach ($vOrder->details as $dIdx => $det)
                                                    <tr>
                                                        <td class="p-2.5 text-center text-gray-500">{{ $dIdx + 1 }}</td>
                                                        <td class="p-2.5 font-semibold text-gray-800 dark:text-gray-200">{{ $det->pekerjaan }}</td>
                                                        <td class="p-2.5 text-gray-600 dark:text-gray-300">{{ $det->nama_vendor ?? '-' }}</td>
                                                        <td class="p-2.5 text-gray-500 dark:text-gray-400">{{ $det->keterangan ?? '-' }}</td>
                                                        <td class="p-2.5 text-right font-bold text-gray-900 dark:text-white font-mono">
                                                            Rp {{ number_format((float) $det->nominal, 0, ',', '.') }}
                                                        </td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>

                                    <div class="flex flex-wrap items-center justify-between gap-2 text-[11px] text-gray-500 dark:text-gray-400">
                                        <div>
                                            Diinput oleh: <strong class="text-gray-700 dark:text-gray-200">{{ $vOrder->createdBy?->nama_lengkap ?? $vOrder->createdBy?->name ?? '-' }}</strong>
                                            @if ($vOrder->accBy)
                                                | Di-ACC oleh: <strong class="text-emerald-600 dark:text-emerald-400">{{ $vOrder->accBy?->nama_lengkap ?? $vOrder->accBy?->name ?? '-' }}</strong>
                                                ({{ $vOrder->tanggal_acc?->format('d/m/Y H:i') }})
                                            @endif
                                        </div>
                                        @can('gudang.pekerjaan-vendor.read')
                                            <a href="{{ route('gudang.pekerjaanVendor.show', $vOrder->id) }}"
                                                class="text-blue-600 hover:underline font-semibold">
                                                Lihat Detail Pengajuan &rarr;
                                            </a>
                                        @endcan
                                    </div>

                                    @if ($vOrder->catatan)
                                        <div class="text-[11px] text-gray-600 dark:text-gray-300 bg-yellow-50/70 dark:bg-yellow-900/20 border border-yellow-200/70 dark:border-yellow-800/40 rounded-lg px-3 py-2">
                                            <span class="font-semibold">Catatan:</span> {{ $vOrder->catatan }}
                                        </div>
                                    @endif

                                    @if ($vOrder->status === 'ditolak' && $vOrder->alasan_tolak)
                                        <div class="text-[11px] text-red-700 dark:text-red-300 bg-red-50/70 dark:bg-red-900/20 border border-red-200/70 dark:border-red-800/40 rounded-lg px-3 py-2">
                                            <span class="font-semibold">Alasan Penolakan:</span> {{ $vOrder->alasan_tolak }}
                                        </div>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    </tbody>
                @endforeach
            </table>
        </div>
    @else
        <div class="rounded-xl border border-dashed border-gray-200 dark:border-gray-700 p-6 text-center text-xs text-gray-500 dark:text-gray-400">
            Belum ada pengajuan pekerjaan vendor pada QC ini.
        </div>
    @endif
</div>
