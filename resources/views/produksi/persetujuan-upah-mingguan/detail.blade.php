@extends('layouts.app')

@section('pageActive', 'PersetujuanUpahMingguanManager')

@section('content')
@php
    $badgeMap = [
        'menunggu_manager' => ['Menunggu Manager Produksi', 'bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300'],
        'menunggu_akuntan' => ['Menunggu Staf Akuntan', 'bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300'],
        'disetujui'        => ['Disetujui', 'bg-green-100 text-green-800 dark:bg-green-900/40 dark:text-green-300'],
        'ditolak'          => ['Ditolak', 'bg-red-100 text-red-800 dark:bg-red-900/40 dark:text-red-300'],
    ];
    [$statusLabel, $statusClass] = $badgeMap[$pengajuan->status] ?? [$pengajuan->status, 'bg-gray-100 text-gray-700'];

    $refLabel = function ($jenis, $id) use ($unitMap, $kawasanMap, $proyekMap) {
        if ($jenis === 'pembangunan_unit') return 'Unit: ' . ($unitMap[$id] ?? '#' . $id);
        if ($jenis === 'pembangunan_kawasan') return 'Kawasan: ' . ($kawasanMap[$id] ?? '#' . $id);
        if ($jenis === 'pembangunan_proyek') return 'Proyek: ' . ($proyekMap[$id] ?? '#' . $id);
        return $jenis . ' #' . $id;
    };
@endphp

<div class="mx-auto max-w-[--breakpoint-2xl] p-4 md:p-6" x-data="{
    activeTab: 'abm',
    rejectModalOpen: false,
    singleAccordionMode: false,
    abmOpen: @json(array_fill(0, count($abmRows), true)),
    mangoonOpen: @json(array_fill(0, count($mangoonRows), true)),
    toggleMode() {
        this.singleAccordionMode = !this.singleAccordionMode;
        if (this.singleAccordionMode) {
            ['abmOpen', 'mangoonOpen'].forEach(key => {
                let found = false;
                this[key] = this[key].map(v => {
                    if (v && !found) { found = true; return true; }
                    return false;
                });
            });
        }
    },
    toggleAccordion(key, idx) {
        const willOpen = !this[key][idx];
        if (this.singleAccordionMode && willOpen) {
            this[key] = this[key].map((_, i) => i === idx);
        } else {
            this[key][idx] = willOpen;
        }
    },
    closeAll(key) {
        this[key] = this[key].map(() => false);
    }
}">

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

    {{-- Header Summary Card --}}
    <div class="rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03] p-5 sm:p-6 mb-5">
        <div class="flex flex-wrap items-start justify-between gap-4 mb-5">
            <div>
                <div class="flex flex-wrap items-center gap-2.5">
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-white">
                        {{ $pengajuan->nomor_pengajuan }}
                    </h3>
                    <span class="px-3 py-1 text-xs font-semibold rounded-full {{ $statusClass }}">
                        {{ $statusLabel }}
                    </span>
                </div>
                <p class="text-sm text-gray-600 dark:text-gray-400 mt-1">
                    Tanggal Pengajuan: {{ $pengajuan->tanggal_pengajuan?->translatedFormat('d F Y') ?? '-' }}
                    &bull; Periode: {{ $pengajuan->periode_mulai?->translatedFormat('d M Y') }} s/d {{ $pengajuan->periode_selesai?->translatedFormat('d M Y') }}
                </p>
                <p class="text-xs text-gray-500 mt-1">
                    Diajukan oleh: {{ $pengajuan->createdBy->nama_lengkap ?? $pengajuan->createdBy->username ?? '-' }}
                    @if ($pengajuan->approved_manager_at)
                        &bull; Di-ACC Manager: {{ $pengajuan->approvedManagerBy->nama_lengkap ?? $pengajuan->approvedManagerBy->username ?? '-' }} ({{ $pengajuan->approved_manager_at->translatedFormat('d M Y H:i') }})
                    @endif
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('produksi.persetujuanUpahMingguan.index') }}"
                    class="px-4 py-2 text-xs font-medium text-gray-700 bg-gray-100 border border-gray-300 rounded-lg hover:bg-gray-200 dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200">
                    Kembali
                </a>

                @if ($pengajuan->status === 'menunggu_manager')
                    @can('produksi.upah-mingguan.persetujuan.aksi')
                    <button type="button" @click="rejectModalOpen = true"
                        class="px-4 py-2 text-xs font-semibold text-white bg-red-600 rounded-lg hover:bg-red-700">
                        Tolak & Beri Catatan
                    </button>

                    <form id="form-approve-manager" action="{{ route('produksi.persetujuanUpahMingguan.approve', $pengajuan->id) }}" method="POST" class="inline-block">
                        @csrf
                        @method('PATCH')
                        <button type="button" onclick="confirmApproveManager()"
                            class="px-4 py-2 text-xs font-semibold text-white bg-green-600 rounded-lg hover:bg-green-700">
                            ✓ ACC / Setujui ke Akuntan
                        </button>
                    </form>
                    @endcan
                @endif
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="rounded-xl border border-gray-200 dark:border-gray-700 p-4">
                <div class="text-xs text-gray-500 dark:text-gray-400">Upah Harian ABM</div>
                <div class="text-lg font-bold text-gray-900 dark:text-white mt-1">
                    Rp {{ number_format($pengajuan->total_harian_abm, 0, ',', '.') }}
                </div>
            </div>
            <div class="rounded-xl border border-gray-200 dark:border-gray-700 p-4">
                <div class="text-xs text-gray-500 dark:text-gray-400">Upah Harian Mangoon</div>
                <div class="text-lg font-bold text-gray-900 dark:text-white mt-1">
                    Rp {{ number_format($pengajuan->total_harian_mangoon, 0, ',', '.') }}
                </div>
            </div>
            <div class="rounded-xl border border-gray-200 dark:border-gray-700 p-4">
                <div class="text-xs text-gray-500 dark:text-gray-400">Upah Borongan</div>
                <div class="text-lg font-bold text-gray-900 dark:text-white mt-1">
                    Rp {{ number_format($pengajuan->total_borongan, 0, ',', '.') }}
                </div>
            </div>
            <div class="rounded-xl border border-blue-200 bg-blue-50 dark:border-blue-800 dark:bg-blue-900/20 p-4">
                <div class="text-xs text-blue-700 dark:text-blue-300 font-medium">Grand Total</div>
                <div class="text-lg font-bold text-blue-700 dark:text-blue-200 mt-1">
                    Rp {{ number_format($pengajuan->grand_total, 0, ',', '.') }}
                </div>
            </div>
        </div>

        @if ($pengajuan->catatan)
        <div class="mt-4 p-3 rounded-lg bg-gray-50 dark:bg-gray-800 text-sm text-gray-700 dark:text-gray-300">
            <span class="font-medium">Catatan Admin:</span> {{ $pengajuan->catatan }}
        </div>
        @endif

        @if ($pengajuan->alasan_penolakan)
        <div class="mt-4 p-3 rounded-lg bg-red-50 dark:bg-red-900/20 text-sm text-red-700 dark:text-red-300 border border-red-200 dark:border-red-800">
            <span class="font-semibold">Alasan Penolakan:</span> {{ $pengajuan->alasan_penolakan }}
        </div>
        @endif
    </div>

    {{-- 3-Tab Detail Container (Flush full-width header) --}}
    <div class="rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03] overflow-hidden">
        <div class="grid grid-cols-1 sm:grid-cols-3 border-b border-gray-200 dark:border-gray-700">
            <button type="button" @click="activeTab = 'abm'"
                :class="activeTab === 'abm'
                    ? 'bg-blue-50/80 text-blue-700 border-b-2 border-b-blue-600 dark:bg-blue-900/20 dark:text-blue-300'
                    : 'bg-gray-50 text-gray-600 border-b-2 border-b-transparent hover:bg-gray-100 dark:bg-gray-800 dark:text-gray-300'"
                class="w-full px-4 py-3.5 text-sm font-semibold flex items-center justify-center gap-2 sm:border-r border-gray-200 dark:border-gray-700 -mb-px">
                <span>1. Upah Harian ABM</span>
                <span class="px-2 py-0.5 text-xs rounded-full font-bold bg-gray-200 text-gray-700 dark:bg-gray-700 dark:text-gray-200">{{ count($abmRows) }}</span>
            </button>
            <button type="button" @click="activeTab = 'mangoon'"
                :class="activeTab === 'mangoon'
                    ? 'bg-blue-50/80 text-blue-700 border-b-2 border-b-blue-600 dark:bg-blue-900/20 dark:text-blue-300'
                    : 'bg-gray-50 text-gray-600 border-b-2 border-b-transparent hover:bg-gray-100 dark:bg-gray-800 dark:text-gray-300'"
                class="w-full px-4 py-3.5 text-sm font-semibold flex items-center justify-center gap-2 sm:border-r border-gray-200 dark:border-gray-700 -mb-px">
                <span>2. Upah Harian Mangoon</span>
                <span class="px-2 py-0.5 text-xs rounded-full font-bold bg-gray-200 text-gray-700 dark:bg-gray-700 dark:text-gray-200">{{ count($mangoonRows) }}</span>
            </button>
            <button type="button" @click="activeTab = 'borongan'"
                :class="activeTab === 'borongan'
                    ? 'bg-blue-50/80 text-blue-700 border-b-2 border-b-blue-600 dark:bg-blue-900/20 dark:text-blue-300'
                    : 'bg-gray-50 text-gray-600 border-b-2 border-b-transparent hover:bg-gray-100 dark:bg-gray-800 dark:text-gray-300'"
                class="w-full px-4 py-3.5 text-sm font-semibold flex items-center justify-center gap-2 -mb-px">
                <span>3. Upah Borongan</span>
                <span class="px-2 py-0.5 text-xs rounded-full font-bold bg-gray-200 text-gray-700 dark:bg-gray-700 dark:text-gray-200">{{ $pengajuan->boronganDetails->count() }}</span>
            </button>
        </div>

        <div class="p-5 sm:p-6">
            {{-- Tab 1: ABM --}}
            <div x-show="activeTab === 'abm'" class="space-y-4">
                @if (count($abmRows) > 0)
                <div class="flex flex-wrap items-center justify-end gap-2">
                    <button type="button" @click="toggleMode()"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-medium rounded-lg border transition-colors"
                        :class="singleAccordionMode
                            ? 'bg-blue-50 border-blue-200 text-blue-700 hover:bg-blue-100 dark:bg-blue-900/30 dark:border-blue-700 dark:text-blue-300'
                            : 'bg-gray-100 border-gray-300 text-gray-700 hover:bg-gray-200 dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200'">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                        <span x-text="singleAccordionMode ? 'Mode: 1 Terbuka' : 'Mode: Multi Terbuka'"></span>
                    </button>
                    <button type="button" @click="closeAll('abmOpen')"
                        class="inline-flex items-center gap-1 px-3 py-1.5 text-xs font-medium rounded-lg border border-gray-300 bg-white text-gray-700 hover:bg-gray-100 dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200 dark:hover:bg-gray-600 transition-colors">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 15l7-7 7 7" />
                        </svg>
                        Tutup Semua
                    </button>
                </div>
                @endif
                @forelse ($abmRows as $tIdx => $tukang)
                    <div class="border border-gray-200 dark:border-gray-700 rounded-xl overflow-hidden">
                        <button type="button" @click="toggleAccordion('abmOpen', {{ $tIdx }})"
                            class="w-full px-4 py-3 bg-gray-50 dark:bg-gray-800 hover:bg-gray-100 dark:hover:bg-gray-700 flex flex-wrap justify-between items-center gap-2 text-left transition-colors">
                            <div class="font-semibold text-gray-900 dark:text-white">{{ $tukang['nama_tukang'] }} <span class="text-xs font-mono text-gray-500">({{ $tukang['kode'] }})</span></div>
                            <div class="flex items-center gap-3">
                                <div class="text-xs text-gray-600 dark:text-gray-300">Gaji default: Rp {{ number_format($tukang['gaji_harian_default'], 0, ',', '.') }} / {{ $tukang['jam_kerja_default'] }} jam</div>
                                <svg class="w-4 h-4 text-gray-500" :class="abmOpen[{{ $tIdx }}] ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                </svg>
                            </div>
                        </button>
                        <div class="overflow-x-auto" x-show="abmOpen[{{ $tIdx }}]">
                            <table class="w-full text-sm text-left text-gray-700 dark:text-gray-300">
                                <thead class="bg-gray-100 dark:bg-gray-700 text-xs uppercase text-gray-700 dark:text-gray-300">
                                    <tr>
                                        <th class="px-4 py-2">Tanggal</th>
                                        <th class="px-4 py-2 text-center">Hadir</th>
                                        <th class="px-4 py-2 text-right">Nominal</th>
                                        <th class="px-4 py-2 text-center">Jam</th>
                                        <th class="px-4 py-2">Alokasi Normal</th>
                                        <th class="px-4 py-2">Alokasi Lembur</th>
                                        <th class="px-4 py-2 text-right">Subtotal</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                                    @php
                                        $totalTukangNormal = 0;
                                        $totalTukangLembur = 0;
                                    @endphp
                                    @foreach ($tukang['details'] as $d)
                                    @php
                                        $jamAlok = collect($d['alokasi_normal'] ?? [])->sum(fn ($a) => (int) ($a['jam'] ?? 0));
                                        $jamNormal = (int) ($d['jam_normal'] ?? 0);
                                        $lemburHari = collect($d['alokasi_lembur'] ?? [])->sum(fn ($a) => ((float) ($a['jam'] ?? 0)) * ((float) ($a['tarif'] ?? 0)));
                                        $nominalHari = $d['hadir'] ? (float) ($d['nominal'] ?? 0) : 0;
                                        $subtotalHari = $d['hadir'] ? ($nominalHari + $lemburHari) : 0;
                                        $isDipotong = $d['hadir'] && $jamNormal > 0 && $jamAlok > 0 && $jamAlok < $jamNormal;
                                        $totalTukangNormal += $nominalHari;
                                        $totalTukangLembur += $d['hadir'] ? $lemburHari : 0;
                                    @endphp
                                    <tr>
                                        <td class="px-4 py-2 whitespace-nowrap">{{ $d['tanggal'] }}</td>
                                        <td class="px-4 py-2 text-center">
                                            @if ($d['hadir'])
                                                <span class="px-2 py-0.5 text-xs rounded-full bg-green-100 text-green-700">Hadir</span>
                                            @else
                                                <span class="px-2 py-0.5 text-xs rounded-full bg-gray-100 text-gray-600">Tidak</span>
                                            @endif
                                        </td>
                                        <td class="px-4 py-2 text-right whitespace-nowrap">
                                            <div>Rp {{ number_format($nominalHari, 0, ',', '.') }}</div>
                                            @if ($isDipotong)
                                                <div class="text-[11px] text-amber-600 dark:text-amber-400">Dipotong ({{ $jamAlok }}/{{ $jamNormal }}j)</div>
                                            @endif
                                        </td>
                                        <td class="px-4 py-2 text-center whitespace-nowrap">
                                            @if ($d['hadir'])
                                                <span>{{ $jamAlok }} jam</span>
                                                @if ($isDipotong)
                                                    <div class="text-[11px] text-gray-400">/ {{ $jamNormal }} jam</div>
                                                @endif
                                            @else
                                                <span class="text-gray-400">-</span>
                                            @endif
                                        </td>
                                        <td class="px-4 py-2 text-xs">
                                            @forelse ($d['alokasi_normal'] as $al)
                                                <div>{{ $refLabel($al['referensi_jenis'], $al['referensi_id']) }} ({{ $al['jam'] }}j)</div>
                                            @empty
                                                <span class="text-gray-400">-</span>
                                            @endforelse
                                        </td>
                                        <td class="px-4 py-2 text-xs">
                                            @forelse ($d['alokasi_lembur'] as $al)
                                                <div>{{ $refLabel($al['referensi_jenis'], $al['referensi_id']) }} ({{ $al['jam'] }}j × Rp {{ number_format($al['tarif'], 0, ',', '.') }})</div>
                                            @empty
                                                <span class="text-gray-400">-</span>
                                            @endforelse
                                        </td>
                                        <td class="px-4 py-2 text-right whitespace-nowrap font-semibold text-blue-600 dark:text-blue-400">
                                            Rp {{ number_format($subtotalHari, 0, ',', '.') }}
                                        </td>
                                    </tr>
                                    @endforeach
                                </tbody>
                                <tfoot class="bg-gray-50 dark:bg-gray-800 border-t border-gray-200 dark:border-gray-700 font-semibold">
                                    <tr>
                                        <td colspan="2" class="px-4 py-2.5 text-right text-xs uppercase text-gray-600 dark:text-gray-300">Total Tukang</td>
                                        <td class="px-4 py-2.5 text-right whitespace-nowrap text-gray-900 dark:text-white">Rp {{ number_format($totalTukangNormal, 0, ',', '.') }}</td>
                                        <td colspan="2" class="px-4 py-2.5 text-xs text-right text-gray-500 dark:text-gray-400">Lembur:</td>
                                        <td class="px-4 py-2.5 text-xs whitespace-nowrap text-orange-600 dark:text-orange-400">Rp {{ number_format($totalTukangLembur, 0, ',', '.') }}</td>
                                        <td class="px-4 py-2.5 text-right whitespace-nowrap font-bold text-blue-700 dark:text-blue-300">Rp {{ number_format($totalTukangNormal + $totalTukangLembur, 0, ',', '.') }}</td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                @empty
                    <div class="text-center py-8 text-sm text-gray-500">Tidak ada data Upah Harian ABM pada pengajuan ini.</div>
                @endforelse
            </div>

            {{-- Tab 2: Mangoon --}}
            <div x-show="activeTab === 'mangoon'" class="space-y-4">
                @if (count($mangoonRows) > 0)
                <div class="flex flex-wrap items-center justify-end gap-2">
                    <button type="button" @click="toggleMode()"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-medium rounded-lg border transition-colors"
                        :class="singleAccordionMode
                            ? 'bg-blue-50 border-blue-200 text-blue-700 hover:bg-blue-100 dark:bg-blue-900/30 dark:border-blue-700 dark:text-blue-300'
                            : 'bg-gray-100 border-gray-300 text-gray-700 hover:bg-gray-200 dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200'">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                        <span x-text="singleAccordionMode ? 'Mode: 1 Terbuka' : 'Mode: Multi Terbuka'"></span>
                    </button>
                    <button type="button" @click="closeAll('mangoonOpen')"
                        class="inline-flex items-center gap-1 px-3 py-1.5 text-xs font-medium rounded-lg border border-gray-300 bg-white text-gray-700 hover:bg-gray-100 dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200 dark:hover:bg-gray-600 transition-colors">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 15l7-7 7 7" />
                        </svg>
                        Tutup Semua
                    </button>
                </div>
                @endif
                @forelse ($mangoonRows as $tIdx => $tukang)
                    <div class="border border-gray-200 dark:border-gray-700 rounded-xl overflow-hidden">
                        <button type="button" @click="toggleAccordion('mangoonOpen', {{ $tIdx }})"
                            class="w-full px-4 py-3 bg-gray-50 dark:bg-gray-800 hover:bg-gray-100 dark:hover:bg-gray-700 flex flex-wrap justify-between items-center gap-2 text-left transition-colors">
                            <div class="font-semibold text-gray-900 dark:text-white">{{ $tukang['nama_tukang'] }} <span class="text-xs font-mono text-gray-500">({{ $tukang['kode'] }})</span></div>
                            <div class="flex items-center gap-3">
                                <div class="text-xs text-gray-600 dark:text-gray-300">Gaji default: Rp {{ number_format($tukang['gaji_harian_default'], 0, ',', '.') }} / {{ $tukang['jam_kerja_default'] }} jam</div>
                                <svg class="w-4 h-4 text-gray-500" :class="mangoonOpen[{{ $tIdx }}] ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                </svg>
                            </div>
                        </button>
                        <div class="overflow-x-auto" x-show="mangoonOpen[{{ $tIdx }}]">
                            <table class="w-full text-sm text-left text-gray-700 dark:text-gray-300">
                                <thead class="bg-gray-100 dark:bg-gray-700 text-xs uppercase text-gray-700 dark:text-gray-300">
                                    <tr>
                                        <th class="px-4 py-2">Tanggal</th>
                                        <th class="px-4 py-2 text-center">Hadir</th>
                                        <th class="px-4 py-2 text-right">Nominal</th>
                                        <th class="px-4 py-2 text-center">Jam</th>
                                        <th class="px-4 py-2">Alokasi Normal</th>
                                        <th class="px-4 py-2">Alokasi Lembur</th>
                                        <th class="px-4 py-2 text-right">Subtotal</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                                    @php
                                        $totalTukangNormal = 0;
                                        $totalTukangLembur = 0;
                                    @endphp
                                    @foreach ($tukang['details'] as $d)
                                    @php
                                        $jamAlok = collect($d['alokasi_normal'] ?? [])->sum(fn ($a) => (int) ($a['jam'] ?? 0));
                                        $jamNormal = (int) ($d['jam_normal'] ?? 0);
                                        $lemburHari = collect($d['alokasi_lembur'] ?? [])->sum(fn ($a) => ((float) ($a['jam'] ?? 0)) * ((float) ($a['tarif'] ?? 0)));
                                        $nominalHari = $d['hadir'] ? (float) ($d['nominal'] ?? 0) : 0;
                                        $subtotalHari = $d['hadir'] ? ($nominalHari + $lemburHari) : 0;
                                        $isDipotong = $d['hadir'] && $jamNormal > 0 && $jamAlok > 0 && $jamAlok < $jamNormal;
                                        $totalTukangNormal += $nominalHari;
                                        $totalTukangLembur += $d['hadir'] ? $lemburHari : 0;
                                    @endphp
                                    <tr>
                                        <td class="px-4 py-2 whitespace-nowrap">{{ $d['tanggal'] }}</td>
                                        <td class="px-4 py-2 text-center">
                                            @if ($d['hadir'])
                                                <span class="px-2 py-0.5 text-xs rounded-full bg-green-100 text-green-700">Hadir</span>
                                            @else
                                                <span class="px-2 py-0.5 text-xs rounded-full bg-gray-100 text-gray-600">Tidak</span>
                                            @endif
                                        </td>
                                        <td class="px-4 py-2 text-right whitespace-nowrap">
                                            <div>Rp {{ number_format($nominalHari, 0, ',', '.') }}</div>
                                            @if ($isDipotong)
                                                <div class="text-[11px] text-amber-600 dark:text-amber-400">Dipotong ({{ $jamAlok }}/{{ $jamNormal }}j)</div>
                                            @endif
                                        </td>
                                        <td class="px-4 py-2 text-center whitespace-nowrap">
                                            @if ($d['hadir'])
                                                <span>{{ $jamAlok }} jam</span>
                                                @if ($isDipotong)
                                                    <div class="text-[11px] text-gray-400">/ {{ $jamNormal }} jam</div>
                                                @endif
                                            @else
                                                <span class="text-gray-400">-</span>
                                            @endif
                                        </td>
                                        <td class="px-4 py-2 text-xs">
                                            @forelse ($d['alokasi_normal'] as $al)
                                                <div>{{ $refLabel($al['referensi_jenis'], $al['referensi_id']) }} ({{ $al['jam'] }}j)</div>
                                            @empty
                                                <span class="text-gray-400">-</span>
                                            @endforelse
                                        </td>
                                        <td class="px-4 py-2 text-xs">
                                            @forelse ($d['alokasi_lembur'] as $al)
                                                <div>{{ $refLabel($al['referensi_jenis'], $al['referensi_id']) }} ({{ $al['jam'] }}j × Rp {{ number_format($al['tarif'], 0, ',', '.') }})</div>
                                            @empty
                                                <span class="text-gray-400">-</span>
                                            @endforelse
                                        </td>
                                        <td class="px-4 py-2 text-right whitespace-nowrap font-semibold text-blue-600 dark:text-blue-400">
                                            Rp {{ number_format($subtotalHari, 0, ',', '.') }}
                                        </td>
                                    </tr>
                                    @endforeach
                                </tbody>
                                <tfoot class="bg-gray-50 dark:bg-gray-800 border-t border-gray-200 dark:border-gray-700 font-semibold">
                                    <tr>
                                        <td colspan="2" class="px-4 py-2.5 text-right text-xs uppercase text-gray-600 dark:text-gray-300">Total Tukang</td>
                                        <td class="px-4 py-2.5 text-right whitespace-nowrap text-gray-900 dark:text-white">Rp {{ number_format($totalTukangNormal, 0, ',', '.') }}</td>
                                        <td colspan="2" class="px-4 py-2.5 text-xs text-right text-gray-500 dark:text-gray-400">Lembur:</td>
                                        <td class="px-4 py-2.5 text-xs whitespace-nowrap text-orange-600 dark:text-orange-400">Rp {{ number_format($totalTukangLembur, 0, ',', '.') }}</td>
                                        <td class="px-4 py-2.5 text-right whitespace-nowrap font-bold text-blue-700 dark:text-blue-300">Rp {{ number_format($totalTukangNormal + $totalTukangLembur, 0, ',', '.') }}</td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                @empty
                    <div class="text-center py-8 text-sm text-gray-500">Tidak ada data Upah Harian Mangoon pada pengajuan ini.</div>
                @endforelse
            </div>

            {{-- Tab 3: Borongan --}}
            <div x-show="activeTab === 'borongan'">
                @if ($pengajuan->boronganDetails->count() > 0)
                <div class="overflow-x-auto rounded-lg border border-gray-200 dark:border-gray-700">
                    <table class="w-full text-sm text-left text-gray-700 dark:text-gray-300">
                        <thead class="bg-gray-100 dark:bg-gray-700 text-xs uppercase text-gray-700 dark:text-gray-300">
                            <tr>
                                <th class="px-3 py-2.5">Kepala Tukang</th>
                                <th class="px-3 py-2.5">Pekerjaan</th>
                                <th class="px-3 py-2.5">Blok / Unit</th>
                                <th class="px-3 py-2.5">QC Ke</th>
                                <th class="px-3 py-2.5 text-center">Tipe</th>
                                <th class="px-3 py-2.5 text-right">Progres</th>
                                <th class="px-3 py-2.5 text-right">Nominal</th>
                                <th class="px-3 py-2.5 text-right">Jumlah</th>
                                <th class="px-3 py-2.5 text-right">Lembur</th>
                                <th class="px-3 py-2.5 text-right">Kasbon</th>
                                <th class="px-3 py-2.5 text-right">Sisa Upah</th>
                                <th class="px-3 py-2.5">TTD / Info TF</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                            @foreach ($pengajuan->boronganDetails as $b)
                            <tr>
                                <td class="px-3 py-2.5 font-medium text-gray-900 dark:text-white whitespace-nowrap">{{ $b->tukang->nama_tukang ?? '-' }}</td>
                                <td class="px-3 py-2.5">
                                    {{ $b->pekerjaan }}
                                    @if ($b->keterangan)
                                        <div class="text-xs text-gray-500">{{ $b->keterangan }}</div>
                                    @endif
                                </td>
                                <td class="px-3 py-2.5 whitespace-nowrap">{{ $b->blok }}</td>
                                <td class="px-3 py-2.5 whitespace-nowrap text-xs">
                                    @if ($b->pembangunanUnitQc)
                                        <span class="px-2 py-0.5 rounded bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300">
                                            QC {{ $b->qc_urutan_ke }} - {{ $b->pembangunanUnitQc->nama_qc }}
                                        </span>
                                    @elseif ($b->qc_urutan_ke)
                                        QC {{ $b->qc_urutan_ke }}
                                    @else
                                        <span class="text-gray-400">- (Non-QC)</span>
                                    @endif
                                </td>
                                <td class="px-3 py-2.5 text-center text-xs">
                                    {{ $b->tipe_progres === 'persen' ? 'Persen (%)' : 'Biasa' }}
                                </td>
                                <td class="px-3 py-2.5 text-right whitespace-nowrap">
                                    {{ number_format($b->progres, 2, ',', '.') }}{{ $b->tipe_progres === 'persen' ? '%' : '' }}
                                </td>
                                <td class="px-3 py-2.5 text-right whitespace-nowrap">Rp {{ number_format($b->nominal, 0, ',', '.') }}</td>
                                <td class="px-3 py-2.5 text-right whitespace-nowrap font-medium">Rp {{ number_format($b->jumlah, 0, ',', '.') }}</td>
                                <td class="px-3 py-2.5 text-right whitespace-nowrap">
                                    Rp {{ number_format($b->lembur_nominal, 0, ',', '.') }}
                                    @if ($b->lembur_blok)
                                        <div class="text-xs text-gray-500">{{ $b->lembur_blok }}</div>
                                    @endif
                                </td>
                                <td class="px-3 py-2.5 text-right whitespace-nowrap text-red-600">Rp {{ number_format($b->kasbon, 0, ',', '.') }}</td>
                                <td class="px-3 py-2.5 text-right whitespace-nowrap font-bold text-blue-600 dark:text-blue-400">Rp {{ number_format($b->sisa_upah, 0, ',', '.') }}</td>
                                <td class="px-3 py-2.5 text-xs">{{ $b->ttd_transfer ?? '-' }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @else
                    <div class="text-center py-8 text-sm text-gray-500">Tidak ada data Upah Borongan pada pengajuan ini.</div>
                @endif
            </div>
        </div>
    </div>

    {{-- Modal Tolak --}}
    <div x-show="rejectModalOpen" x-cloak
        class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 backdrop-blur-sm"
        @click.self="rejectModalOpen = false">
        <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-2xl w-full max-w-lg" @click.stop>
            <div class="flex items-center justify-between px-6 py-4 border-b border-gray-200 dark:border-gray-700">
                <h3 class="text-base font-semibold text-gray-900 dark:text-white">Tolak Pengajuan Upah</h3>
                <button type="button" @click="rejectModalOpen = false" class="text-gray-400 hover:text-gray-600">&times;</button>
            </div>
            <form action="{{ route('produksi.persetujuanUpahMingguan.reject', $pengajuan->id) }}" method="POST">
                @csrf
                @method('PATCH')
                <div class="p-6">
                    <label for="alasan_penolakan" class="block mb-2 text-sm font-medium text-gray-900 dark:text-white">
                        Alasan Penolakan / Catatan Revisi <span class="text-red-500">*</span>
                    </label>
                    <textarea id="alasan_penolakan" name="alasan_penolakan" rows="4" required
                        placeholder="Tuliskan bagian mana yang perlu diperbaiki oleh Admin Produksi..."
                        class="w-full bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg p-3 dark:bg-gray-700 dark:border-gray-600 dark:text-white focus:ring-red-500 focus:border-red-500"></textarea>
                </div>
                <div class="px-6 py-4 border-t border-gray-200 dark:border-gray-700 flex justify-end gap-2">
                    <button type="button" @click="rejectModalOpen = false"
                        class="px-4 py-2 text-sm font-medium text-gray-700 bg-gray-100 rounded-lg hover:bg-gray-200 dark:bg-gray-700 dark:text-gray-200">
                        Batal
                    </button>
                    <button type="submit"
                        class="px-4 py-2 text-sm font-semibold text-white bg-red-600 rounded-lg hover:bg-red-700">
                        Tolak Pengajuan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    function confirmApproveManager() {
        Swal.fire({
            title: 'ACC pengajuan ini?',
            text: 'Pengajuan akan diteruskan ke meja Staf Akuntan / Keuangan untuk pemeriksaan akhir & pencairan.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#16a34a',
            cancelButtonColor: '#6b7280',
            confirmButtonText: 'Ya, ACC & Teruskan!',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                document.getElementById('form-approve-manager').submit();
            }
        });
    }
</script>
@endsection
