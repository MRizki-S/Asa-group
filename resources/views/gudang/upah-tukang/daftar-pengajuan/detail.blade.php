@extends('layouts.app')

@section('pageActive', 'DaftarPengajuanUpahTukangTerpadu')

@section('content')
@php
    $badgeMap = [
        'draft'            => ['Draft', 'bg-gray-100 text-gray-700 dark:bg-gray-700 dark:text-gray-300'],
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

<div class="mx-auto max-w-[--breakpoint-2xl] p-4 md:p-6" x-data="{ activeTab: 'abm' }">

    <div x-data="{ pageName: 'DaftarPengajuanUpahTukangTerpadu' }">
        @include('partials.breadcrumb')
    </div>

    {{-- Header Summary Card --}}
    <div class="rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03] p-5 sm:p-6 mb-5">
        <div class="flex flex-wrap items-start justify-between gap-4 mb-5">
            <div>
                <h3 class="text-lg font-semibold text-gray-900 dark:text-white">
                    {{ $pengajuan->nomor_pengajuan }}
                </h3>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">
                    Tanggal Pengajuan: {{ $pengajuan->tanggal_pengajuan?->translatedFormat('d F Y') ?? '-' }}
                    &bull; Periode: {{ $pengajuan->periode_mulai?->translatedFormat('d M Y') }} s/d {{ $pengajuan->periode_selesai?->translatedFormat('d M Y') }}
                </p>
                <p class="text-xs text-gray-400 mt-1">
                    Dibuat oleh: {{ $pengajuan->createdBy->nama_lengkap ?? $pengajuan->createdBy->username ?? '-' }}
                </p>
            </div>
            <div class="flex items-center gap-2">
                <span class="px-3 py-1 text-xs font-semibold rounded-full {{ $statusClass }}">
                    {{ $statusLabel }}
                </span>
                @if (in_array($pengajuan->status, ['draft', 'ditolak'], true))
                @can('gudang.upah-tukang.pengajuan.edit')
                <a href="{{ route('gudang.upahTukang.edit', $pengajuan->id) }}"
                    class="px-3.5 py-1.5 text-xs font-medium text-white rounded-lg {{ $pengajuan->status === 'ditolak' ? 'bg-amber-600 hover:bg-amber-700' : 'bg-yellow-500 hover:bg-yellow-600' }}">
                    {{ $pengajuan->status === 'ditolak' ? 'Revisi & Ajukan Ulang' : 'Edit Draft' }}
                </a>
                @endcan
                @endif
                <a href="{{ route('gudang.upahTukang.index') }}"
                    class="px-3.5 py-1.5 text-xs font-medium text-gray-700 bg-gray-200 rounded-lg hover:bg-gray-300 dark:bg-gray-700 dark:text-white">
                    Kembali
                </a>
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
                <div class="text-xs text-blue-600 dark:text-blue-300 font-medium">Grand Total</div>
                <div class="text-lg font-bold text-blue-700 dark:text-blue-200 mt-1">
                    Rp {{ number_format($pengajuan->grand_total, 0, ',', '.') }}
                </div>
            </div>
        </div>

        @if ($pengajuan->catatan)
        <div class="mt-4 p-3 rounded-lg bg-gray-50 dark:bg-gray-800 text-sm text-gray-700 dark:text-gray-300">
            <span class="font-medium">Catatan:</span> {{ $pengajuan->catatan }}
        </div>
        @endif

        @if ($pengajuan->alasan_penolakan)
        <div class="mt-4 p-3 rounded-lg bg-red-50 dark:bg-red-900/20 text-sm text-red-700 dark:text-red-300">
            <span class="font-medium">Alasan Penolakan:</span> {{ $pengajuan->alasan_penolakan }}
        </div>
        @endif
    </div>

    {{-- Tabs --}}
    <div class="rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03] overflow-hidden">
        <div class="grid grid-cols-1 sm:grid-cols-3 border-b border-gray-200 dark:border-gray-700">
            <button type="button" @click="activeTab = 'abm'"
                :class="activeTab === 'abm'
                    ? 'bg-blue-50/80 text-blue-700 border-b-2 border-b-blue-600 dark:bg-blue-900/20 dark:text-blue-300 dark:border-b-blue-500'
                    : 'bg-gray-50 text-gray-600 border-b-2 border-b-transparent hover:bg-gray-100 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700'"
                class="w-full px-4 py-3.5 text-sm font-semibold flex items-center justify-center gap-2 sm:border-r border-gray-200 dark:border-gray-700 -mb-px">
                <span>1. Upah Harian ABM ({{ count($abmRows) }})</span>
            </button>
            <button type="button" @click="activeTab = 'mangoon'"
                :class="activeTab === 'mangoon'
                    ? 'bg-blue-50/80 text-blue-700 border-b-2 border-b-blue-600 dark:bg-blue-900/20 dark:text-blue-300 dark:border-b-blue-500'
                    : 'bg-gray-50 text-gray-600 border-b-2 border-b-transparent hover:bg-gray-100 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700'"
                class="w-full px-4 py-3.5 text-sm font-semibold flex items-center justify-center gap-2 sm:border-r border-gray-200 dark:border-gray-700 -mb-px">
                <span>2. Upah Harian Mangoon ({{ count($mangoonRows) }})</span>
            </button>
            <button type="button" @click="activeTab = 'borongan'"
                :class="activeTab === 'borongan'
                    ? 'bg-blue-50/80 text-blue-700 border-b-2 border-b-blue-600 dark:bg-blue-900/20 dark:text-blue-300 dark:border-b-blue-500'
                    : 'bg-gray-50 text-gray-600 border-b-2 border-b-transparent hover:bg-gray-100 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700'"
                class="w-full px-4 py-3.5 text-sm font-semibold flex items-center justify-center gap-2 -mb-px">
                <span>3. Upah Borongan ({{ $pengajuan->boronganDetails->count() }})</span>
            </button>
        </div>

        <div class="p-5 sm:p-6">
            {{-- Tab 1: ABM --}}
            <div x-show="activeTab === 'abm'" class="space-y-4">
                @forelse ($abmRows as $tukang)
                    <div class="border border-gray-200 dark:border-gray-700 rounded-xl overflow-hidden">
                        <div class="px-4 py-3 bg-gray-50 dark:bg-gray-800 flex justify-between items-center">
                            <div class="font-semibold text-gray-900 dark:text-white">{{ $tukang['nama_tukang'] }} <span class="text-xs font-mono text-gray-400">({{ $tukang['kode'] }})</span></div>
                            <div class="text-xs text-gray-500 dark:text-gray-300">Gaji default: Rp {{ number_format($tukang['gaji_harian_default'], 0, ',', '.') }} / {{ $tukang['jam_kerja_default'] }} jam</div>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="w-full text-sm text-left text-gray-700 dark:text-gray-200">
                                <thead class="bg-gray-100 dark:bg-gray-700 text-xs uppercase text-gray-600 dark:text-gray-300">
                                    <tr>
                                        <th class="px-4 py-2">Tanggal</th>
                                        <th class="px-4 py-2 text-center">Hadir</th>
                                        <th class="px-4 py-2 text-right">Nominal</th>
                                        <th class="px-4 py-2 text-center">Jam</th>
                                        <th class="px-4 py-2">Alokasi Normal</th>
                                        <th class="px-4 py-2">Alokasi Lembur</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                                    @foreach ($tukang['details'] as $d)
                                    <tr>
                                        <td class="px-4 py-2 whitespace-nowrap">{{ $d['tanggal'] }}</td>
                                        <td class="px-4 py-2 text-center">
                                            @if ($d['hadir'])
                                                <span class="px-2 py-0.5 text-xs rounded-full bg-green-100 text-green-700">Hadir</span>
                                            @else
                                                <span class="px-2 py-0.5 text-xs rounded-full bg-gray-100 text-gray-500">Tidak</span>
                                            @endif
                                        </td>
                                        <td class="px-4 py-2 text-right whitespace-nowrap">Rp {{ number_format($d['nominal'], 0, ',', '.') }}</td>
                                        <td class="px-4 py-2 text-center">{{ $d['jam_normal'] }} jam</td>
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
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @empty
                    <div class="text-center py-8 text-sm text-gray-400">Tidak ada data Upah Harian ABM pada pengajuan ini.</div>
                @endforelse
            </div>

            {{-- Tab 2: Mangoon --}}
            <div x-show="activeTab === 'mangoon'" class="space-y-4">
                @forelse ($mangoonRows as $tukang)
                    <div class="border border-gray-200 dark:border-gray-700 rounded-xl overflow-hidden">
                        <div class="px-4 py-3 bg-gray-50 dark:bg-gray-800 flex justify-between items-center">
                            <div class="font-semibold text-gray-900 dark:text-white">{{ $tukang['nama_tukang'] }} <span class="text-xs font-mono text-gray-400">({{ $tukang['kode'] }})</span></div>
                            <div class="text-xs text-gray-500 dark:text-gray-300">Gaji default: Rp {{ number_format($tukang['gaji_harian_default'], 0, ',', '.') }} / {{ $tukang['jam_kerja_default'] }} jam</div>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="w-full text-sm text-left text-gray-700 dark:text-gray-200">
                                <thead class="bg-gray-100 dark:bg-gray-700 text-xs uppercase text-gray-600 dark:text-gray-300">
                                    <tr>
                                        <th class="px-4 py-2">Tanggal</th>
                                        <th class="px-4 py-2 text-center">Hadir</th>
                                        <th class="px-4 py-2 text-right">Nominal</th>
                                        <th class="px-4 py-2 text-center">Jam</th>
                                        <th class="px-4 py-2">Alokasi Normal</th>
                                        <th class="px-4 py-2">Alokasi Lembur</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                                    @foreach ($tukang['details'] as $d)
                                    <tr>
                                        <td class="px-4 py-2 whitespace-nowrap">{{ $d['tanggal'] }}</td>
                                        <td class="px-4 py-2 text-center">
                                            @if ($d['hadir'])
                                                <span class="px-2 py-0.5 text-xs rounded-full bg-green-100 text-green-700">Hadir</span>
                                            @else
                                                <span class="px-2 py-0.5 text-xs rounded-full bg-gray-100 text-gray-500">Tidak</span>
                                            @endif
                                        </td>
                                        <td class="px-4 py-2 text-right whitespace-nowrap">Rp {{ number_format($d['nominal'], 0, ',', '.') }}</td>
                                        <td class="px-4 py-2 text-center">{{ $d['jam_normal'] }} jam</td>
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
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @empty
                    <div class="text-center py-8 text-sm text-gray-400">Tidak ada data Upah Harian Mangoon pada pengajuan ini.</div>
                @endforelse
            </div>

            {{-- Tab 3: Borongan --}}
            <div x-show="activeTab === 'borongan'">
                @if ($pengajuan->boronganDetails->count() > 0)
                <div class="overflow-x-auto rounded-lg border border-gray-200 dark:border-gray-700">
                    <table class="w-full text-sm text-left text-gray-700 dark:text-gray-200">
                        <thead class="bg-gray-100 dark:bg-gray-700 text-xs uppercase text-gray-600 dark:text-gray-300">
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
                                        <div class="text-xs text-gray-400">{{ $b->keterangan }}</div>
                                    @endif
                                </td>
                                <td class="px-3 py-2.5 whitespace-nowrap">{{ $b->blok }}</td>
                                <td class="px-3 py-2.5 whitespace-nowrap text-xs">
                                    @if ($b->pembangunanUnitQc)
                                        <span class="px-2 py-0.5 rounded bg-indigo-100 text-indigo-800 dark:bg-indigo-900/40 dark:text-indigo-300">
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
                                        <div class="text-xs text-gray-400">{{ $b->lembur_blok }}</div>
                                    @endif
                                </td>
                                <td class="px-3 py-2.5 text-right whitespace-nowrap text-red-600">Rp {{ number_format($b->kasbon, 0, ',', '.') }}</td>
                                <td class="px-3 py-2.5 text-right whitespace-nowrap font-bold text-blue-600">Rp {{ number_format($b->sisa_upah, 0, ',', '.') }}</td>
                                <td class="px-3 py-2.5 text-xs">{{ $b->ttd_transfer ?? '-' }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @else
                    <div class="text-center py-8 text-sm text-gray-400">Tidak ada data Upah Borongan pada pengajuan ini.</div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
