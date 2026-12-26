@extends('layouts.app')

@section('pageActive', 'PersetujuanUpahMingguanManager')

@section('content')
<div class="mx-auto max-w-[--breakpoint-2xl] p-4 md:p-6" x-data="{ tab: 'menunggu' }">

    <div x-data="{ pageName: 'PersetujuanUpahMingguanManager' }">
        @include('partials.breadcrumb')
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
                <span>Menunggu Persetujuan</span>
                <span class="px-2 py-0.5 text-xs rounded-full font-bold bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300">
                    {{ $menunggu->count() }}
                </span>
            </button>
            <button type="button" @click="tab = 'riwayat'"
                :class="tab === 'riwayat'
                    ? 'bg-blue-50/80 text-blue-700 border-b-2 border-b-blue-600 dark:bg-blue-900/20 dark:text-blue-300'
                    : 'bg-gray-50 text-gray-600 border-b-2 border-b-transparent hover:bg-gray-100 dark:bg-gray-800 dark:text-gray-300'"
                class="w-full px-4 py-3.5 text-sm font-semibold flex items-center justify-center gap-2 -mb-px">
                <span>Riwayat Diproses</span>
                <span class="px-2 py-0.5 text-xs rounded-full font-bold bg-gray-200 text-gray-700 dark:bg-gray-700 dark:text-gray-200">
                    {{ $riwayat->count() }}
                </span>
            </button>
        </div>

        <div class="p-5 sm:p-6">
            {{-- Tab Menunggu Manager --}}
            <div x-show="tab === 'menunggu'">
                <div class="mb-4">
                    <h3 class="text-base font-medium text-gray-800 dark:text-white/90">
                        Pengajuan Menunggu ACC Manager Produksi
                    </h3>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                        Periksa kesesuaian presensi harian, lembur, dan progres borongan terhadap tahapan QC sebelum meneruskan ke Staf Akuntan.
                    </p>
                </div>

                <div class="overflow-x-auto rounded-lg border border-gray-200 dark:border-gray-700">
                    <table class="w-full text-sm text-left text-gray-700 dark:text-gray-300">
                        <thead class="bg-gray-100 dark:bg-gray-700 text-xs uppercase text-gray-700 dark:text-gray-300">
                            <tr>
                                <th class="px-4 py-3">Nomor Pengajuan</th>
                                <th class="px-4 py-3">Tanggal Pengajuan</th>
                                <th class="px-4 py-3">Periode</th>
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
                                    <div class="text-xs text-gray-500">Oleh: {{ $item->createdBy->nama_lengkap ?? $item->createdBy->username ?? '-' }}</div>
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    {{ $item->tanggal_pengajuan?->translatedFormat('d M Y') ?? '-' }}
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap text-xs">
                                    {{ $item->periode_mulai?->translatedFormat('d M Y') }} - {{ $item->periode_selesai?->translatedFormat('d M Y') }}
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap">Rp {{ number_format($item->total_harian_abm, 0, ',', '.') }}</td>
                                <td class="px-4 py-3 text-right whitespace-nowrap">Rp {{ number_format($item->total_harian_mangoon, 0, ',', '.') }}</td>
                                <td class="px-4 py-3 text-right whitespace-nowrap">Rp {{ number_format($item->total_borongan, 0, ',', '.') }}</td>
                                <td class="px-4 py-3 text-right whitespace-nowrap font-semibold text-blue-600 dark:text-blue-400">
                                    Rp {{ number_format($item->grand_total, 0, ',', '.') }}
                                </td>
                                <td class="px-4 py-3 text-center whitespace-nowrap">
                                    <a href="{{ route('produksi.persetujuanUpahMingguan.detail', $item->id) }}"
                                        class="inline-flex items-center gap-1 px-3 py-1.5 text-xs font-medium text-white bg-blue-600 rounded-lg hover:bg-blue-700">
                                        Periksa & Proses
                                    </a>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="8" class="px-4 py-10 text-center text-gray-500 dark:text-gray-400">
                                    Tidak ada pengajuan yang menunggu persetujuan Manager Produksi.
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
                        Riwayat Persetujuan / Penolakan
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
                                    'menunggu_akuntan' => ['Menunggu Akuntan', 'bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300'],
                                    'disetujui'        => ['Disetujui', 'bg-green-100 text-green-800 dark:bg-green-900/40 dark:text-green-300'],
                                    'ditolak'          => ['Ditolak', 'bg-red-100 text-red-800 dark:bg-red-900/40 dark:text-red-300'],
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
                                        <div>{{ $item->approvedManagerBy->nama_lengkap ?? $item->approvedManagerBy->username ?? '-' }}</div>
                                        <div class="text-gray-400">{{ $item->approved_manager_at?->translatedFormat('d M Y H:i') }}</div>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-center whitespace-nowrap">
                                    <a href="{{ route('produksi.persetujuanUpahMingguan.detail', $item->id) }}"
                                        class="px-3 py-1.5 text-xs font-medium text-gray-700 bg-gray-100 border border-gray-300 rounded-lg hover:bg-gray-200 dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200">
                                        Lihat Detail
                                    </a>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="6" class="px-4 py-10 text-center text-gray-500 dark:text-gray-400">
                                    Belum ada riwayat pengajuan yang diproses.
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
