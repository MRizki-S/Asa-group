@extends('layouts.app')

@section('pageActive', 'PersetujuanUpahMingguanKeuangan')

@section('content')
<div class="mx-auto max-w-[--breakpoint-2xl] p-4 md:p-6" x-data="{ tab: 'menunggu', exportModalOpen: false }">

    <div class="flex flex-wrap items-center justify-between gap-3 mb-2">
        <div x-data="{ pageName: 'PersetujuanUpahMingguanKeuangan' }" class="flex-1">
            @include('partials.breadcrumb')
        </div>

        @can('keuangan.upah-mingguan.persetujuan.export-excel')
        <button type="button" @click="exportModalOpen = true"
            class="inline-flex items-center gap-1.5 px-4 py-2 text-xs font-semibold text-white bg-emerald-600 rounded-lg hover:bg-emerald-700 transition-colors">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
            </svg>
            Export Bulanan (Excel)
        </button>
        @endcan
    </div>

    @if ($errors->any())
    <div class="flex p-4 mb-4 text-sm text-red-800 rounded-lg bg-red-50 dark:bg-gray-800 dark:text-red-400" role="alert">
        <div>
            <span class="font-medium">Terjadi kesalahan:</span>
            <ul class="mt-1.5 list-disc list-inside">
                @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    </div>
    @endif

    <div class="rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03] overflow-hidden">
        {{-- Flush 2-tab Header --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 border-b border-gray-200 dark:border-gray-700">
            <button type="button" @click="tab = 'menunggu'"
                :class="tab === 'menunggu'
                    ? 'bg-blue-50/80 text-blue-700 border-b-2 border-b-blue-600 dark:bg-blue-900/20 dark:text-blue-300'
                    : 'bg-gray-50 text-gray-600 border-b-2 border-b-transparent hover:bg-gray-100 dark:bg-gray-800 dark:text-gray-300'"
                class="w-full px-4 py-3.5 text-sm font-semibold flex items-center justify-center gap-2 sm:border-r border-gray-200 dark:border-gray-700 -mb-px">
                <span>Menunggu Persetujuan Akuntan</span>
                <span class="px-2 py-0.5 text-xs rounded-full font-bold bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300">
                    {{ $menunggu->count() }}
                </span>
            </button>
            <button type="button" @click="tab = 'riwayat'"
                :class="tab === 'riwayat'
                    ? 'bg-blue-50/80 text-blue-700 border-b-2 border-b-blue-600 dark:bg-blue-900/20 dark:text-blue-300'
                    : 'bg-gray-50 text-gray-600 border-b-2 border-b-transparent hover:bg-gray-100 dark:bg-gray-800 dark:text-gray-300'"
                class="w-full px-4 py-3.5 text-sm font-semibold flex items-center justify-center gap-2 -mb-px">
                <span>Riwayat Pencairan</span>
                <span class="px-2 py-0.5 text-xs rounded-full font-bold bg-gray-200 text-gray-700 dark:bg-gray-700 dark:text-gray-200">
                    {{ $riwayat->count() }}
                </span>
            </button>
        </div>

        <div class="p-5 sm:p-6">
            {{-- Tab Menunggu Akuntan --}}
            <div x-show="tab === 'menunggu'">
                <div class="mb-4">
                    <h3 class="text-base font-medium text-gray-800 dark:text-white/90">
                        Pengajuan Menunggu Verifikasi & Pencairan Staf Akuntan
                    </h3>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                        Berkas di bawah telah di-ACC Manager Produksi. Anda dapat mengatur potongan kasbon harian sebelum melakukan ACC akhir.
                    </p>
                </div>

                <div class="overflow-x-auto rounded-lg border border-gray-200 dark:border-gray-700">
                    <table class="w-full text-sm text-left text-gray-700 dark:text-gray-300">
                        <thead class="bg-gray-100 dark:bg-gray-700 text-xs uppercase text-gray-700 dark:text-gray-300">
                            <tr>
                                <th class="px-4 py-3">Nomor Pengajuan</th>
                                <th class="px-4 py-3">Periode</th>
                                <th class="px-4 py-3">Di-ACC Manager</th>
                                <th class="px-4 py-3 text-right">Harian ABM</th>
                                <th class="px-4 py-3 text-right">Harian Mangoon</th>
                                <th class="px-4 py-3 text-right">Borongan</th>
                                <th class="px-4 py-3 text-right">Grand Total</th>
                                <th class="px-4 py-3 text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                            @forelse ($menunggu as $item)
                            <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/50">
                                <td class="px-4 py-3 font-medium text-gray-900 dark:text-white whitespace-nowrap">
                                    {{ $item->nomor_pengajuan }}
                                    <div class="text-xs text-gray-500">{{ $item->tanggal_pengajuan?->translatedFormat('d M Y') }}</div>
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap text-xs">
                                    {{ $item->periode_mulai?->translatedFormat('d M Y') }} - {{ $item->periode_selesai?->translatedFormat('d M Y') }}
                                </td>
                                <td class="px-4 py-3 text-xs">
                                    <div>{{ $item->approvedManagerBy->nama_lengkap ?? $item->approvedManagerBy->username ?? '-' }}</div>
                                    <div class="text-gray-400">{{ $item->approved_manager_at?->translatedFormat('d M Y H:i') }}</div>
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap">Rp {{ number_format($item->total_harian_abm, 0, ',', '.') }}</td>
                                <td class="px-4 py-3 text-right whitespace-nowrap">Rp {{ number_format($item->total_harian_mangoon, 0, ',', '.') }}</td>
                                <td class="px-4 py-3 text-right whitespace-nowrap">Rp {{ number_format($item->total_borongan, 0, ',', '.') }}</td>
                                <td class="px-4 py-3 text-right whitespace-nowrap font-semibold text-blue-600 dark:text-blue-400">
                                    Rp {{ number_format($item->grand_total, 0, ',', '.') }}
                                </td>
                                <td class="px-4 py-3 text-center whitespace-nowrap">
                                    <a href="{{ route('keuangan.persetujuanUpahMingguan.detail', $item->id) }}"
                                        class="inline-flex items-center gap-1 px-3 py-1.5 text-xs font-medium text-white bg-blue-600 rounded-lg hover:bg-blue-700">
                                        Periksa & Cairkan
                                    </a>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="8" class="px-4 py-10 text-center text-gray-500 dark:text-gray-400">
                                    Tidak ada pengajuan yang menunggu persetujuan Staf Akuntan.
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Tab Riwayat --}}
            <div x-show="tab === 'riwayat'">
                <div class="mb-4">
                    <h3 class="text-base font-medium text-gray-800 dark:text-white/90">
                        Riwayat Pencairan & Penolakan Akuntan
                    </h3>
                </div>

                <div class="overflow-x-auto rounded-lg border border-gray-200 dark:border-gray-700">
                    <table class="w-full text-sm text-left text-gray-700 dark:text-gray-300">
                        <thead class="bg-gray-100 dark:bg-gray-700 text-xs uppercase text-gray-700 dark:text-gray-300">
                            <tr>
                                <th class="px-4 py-3">Nomor Pengajuan</th>
                                <th class="px-4 py-3">Periode</th>
                                <th class="px-4 py-3 text-right">Grand Total</th>
                                <th class="px-4 py-3 text-center">Status</th>
                                <th class="px-4 py-3">Diproses Oleh</th>
                                <th class="px-4 py-3 text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                            @forelse ($riwayat as $item)
                            @php
                                $badgeMap = [
                                    'disetujui' => ['Disetujui & Dicairkan', 'bg-green-100 text-green-800 dark:bg-green-900/40 dark:text-green-300'],
                                    'ditolak'   => ['Ditolak', 'bg-red-100 text-red-800 dark:bg-red-900/40 dark:text-red-300'],
                                ];
                                [$statusLabel, $statusClass] = $badgeMap[$item->status] ?? [$item->status, 'bg-gray-100 text-gray-700'];
                            @endphp
                            <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/50">
                                <td class="px-4 py-3 font-medium text-gray-900 dark:text-white whitespace-nowrap">
                                    {{ $item->nomor_pengajuan }}
                                    <div class="text-xs text-gray-500">{{ $item->tanggal_pengajuan?->translatedFormat('d M Y') }}</div>
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap text-xs">
                                    {{ $item->periode_mulai?->translatedFormat('d M Y') }} - {{ $item->periode_selesai?->translatedFormat('d M Y') }}
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap font-semibold text-gray-900 dark:text-white">
                                    Rp {{ number_format($item->grand_total, 0, ',', '.') }}
                                </td>
                                <td class="px-4 py-3 text-center whitespace-nowrap">
                                    <span class="px-2.5 py-0.5 text-xs font-medium rounded-full {{ $statusClass }}">
                                        {{ $statusLabel }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-xs">
                                    @if ($item->status === 'ditolak')
                                        <div>{{ $item->rejectedBy->nama_lengkap ?? $item->rejectedBy->username ?? '-' }}</div>
                                        <div class="text-gray-400">{{ $item->rejected_at?->translatedFormat('d M Y H:i') }}</div>
                                    @else
                                        <div>{{ $item->approvedAkuntanBy->nama_lengkap ?? $item->approvedAkuntanBy->username ?? '-' }}</div>
                                        <div class="text-gray-400">{{ $item->approved_akuntan_at?->translatedFormat('d M Y H:i') }}</div>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-center whitespace-nowrap">
                                    <a href="{{ route('keuangan.persetujuanUpahMingguan.detail', $item->id) }}"
                                        class="px-3 py-1.5 text-xs font-medium text-gray-700 bg-gray-100 border border-gray-300 rounded-lg hover:bg-gray-200 dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200">
                                        Lihat Detail
                                    </a>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="6" class="px-4 py-10 text-center text-gray-500 dark:text-gray-400">
                                    Belum ada riwayat pencairan upah mingguan.
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    {{-- Modal Export Excel Bulanan (Multi-Sheet) --}}
    @can('keuangan.upah-mingguan.persetujuan.export-excel')
    <div x-show="exportModalOpen" x-cloak
        class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 backdrop-blur-sm"
        @click.self="exportModalOpen = false">
        <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-2xl w-full max-w-md" @click.stop>
            <div class="flex items-center justify-between px-6 py-4 border-b border-gray-200 dark:border-gray-700">
                <div>
                    <h3 class="text-base font-semibold text-gray-900 dark:text-white">Export Rekap Bulanan</h3>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Menggabungkan pengajuan mingguan menjadi 1 file Excel multi-sheet.</p>
                </div>
                <button type="button" @click="exportModalOpen = false" class="text-gray-400 hover:text-gray-600 text-xl">&times;</button>
            </div>
            <form action="{{ route('keuangan.persetujuanUpahMingguan.exportBulanan') }}" method="GET">
                <div class="p-6 space-y-4">
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="export_bulan" class="block mb-1.5 text-xs font-medium text-gray-700 dark:text-gray-300">Bulan</label>
                            <select id="export_bulan" name="bulan" required
                                class="w-full bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg p-2.5 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                                @foreach ([
                                    1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
                                    5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
                                    9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
                                ] as $num => $label)
                                    <option value="{{ $num }}" {{ $num === (int) now()->month ? 'selected' : '' }}>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="export_tahun" class="block mb-1.5 text-xs font-medium text-gray-700 dark:text-gray-300">Tahun</label>
                            <select id="export_tahun" name="tahun" required
                                class="w-full bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg p-2.5 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                                @for ($y = now()->year - 2; $y <= now()->year + 2; $y++)
                                    <option value="{{ $y }}" {{ $y === (int) now()->year ? 'selected' : '' }}>{{ $y }}</option>
                                @endfor
                            </select>
                        </div>
                    </div>

                    <div>
                        <label for="export_status" class="block mb-1.5 text-xs font-medium text-gray-700 dark:text-gray-300">Filter Status</label>
                        <select id="export_status" name="status"
                            class="w-full bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg p-2.5 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                            <option value="disetujui">Hanya Disetujui & Dicairkan</option>
                            <option value="semua">Semua Status (kecuali Draft)</option>
                        </select>
                    </div>
                </div>
                <div class="px-6 py-4 border-t border-gray-200 dark:border-gray-700 flex justify-end gap-2">
                    <button type="button" @click="exportModalOpen = false"
                        class="px-4 py-2 text-xs font-medium text-gray-700 bg-gray-100 rounded-lg hover:bg-gray-200 dark:bg-gray-700 dark:text-gray-200">
                        Batal
                    </button>
                    <button type="submit" @click="exportModalOpen = false"
                        class="px-4 py-2 text-xs font-semibold text-white bg-emerald-600 rounded-lg hover:bg-emerald-700">
                        Download Excel
                    </button>
                </div>
            </form>
        </div>
    </div>
    @endcan
</div>
@endsection
