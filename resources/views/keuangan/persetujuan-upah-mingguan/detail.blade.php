@extends('layouts.app')

@section('pageActive', 'PersetujuanUpahMingguanKeuangan')

@section('content')
@php
    $badgeMap = [
        'menunggu_akuntan' => ['Menunggu Staf Akuntan', 'bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300'],
        'disetujui'        => ['Disetujui & Dicairkan', 'bg-green-100 text-green-800 dark:bg-green-900/40 dark:text-green-300'],
        'ditolak'          => ['Ditolak', 'bg-red-100 text-red-800 dark:bg-red-900/40 dark:text-red-300'],
    ];
    [$statusLabel, $statusClass] = $badgeMap[$pengajuan->status] ?? [$pengajuan->status, 'bg-gray-100 text-gray-700'];

    $refLabel = function ($jenis, $id) use ($unitMap, $kawasanMap, $proyekMap) {
        if ($jenis === 'pembangunan_unit') return 'Unit: ' . ($unitMap[$id] ?? '#' . $id);
        if ($jenis === 'pembangunan_kawasan') return 'Kawasan: ' . ($kawasanMap[$id] ?? '#' . $id);
        if ($jenis === 'pembangunan_proyek') return 'Proyek: ' . ($proyekMap[$id] ?? '#' . $id);
        return $jenis . ' #' . $id;
    };

    $canEditBon = $pengajuan->status === 'menunggu_akuntan' && auth()->user()?->can('keuangan.upah-mingguan.persetujuan.input-bon');
@endphp

<div class="mx-auto max-w-[--breakpoint-2xl] p-4 md:p-6" x-data="{
    activeTab: 'abm',
    rejectModalOpen: false,
    totals: {
        abm: {{ (float) $pengajuan->total_harian_abm }},
        mangoon: {{ (float) $pengajuan->total_harian_mangoon }},
        borongan: {{ (float) $pengajuan->total_borongan }},
        grand: {{ (float) $pengajuan->grand_total }},
    },
    formatRupiah(val) {
        return Number(val || 0).toLocaleString('id-ID');
    },
    async saveBon(upahHarianId, tukangId, inputEl, outputEl) {
        const digits = (inputEl.value || '').replace(/\D/g, '');
        const bon = parseInt(digits, 10) || 0;
        inputEl.value = this.formatRupiah(bon);

        try {
            const res = await fetch('{{ route('keuangan.persetujuanUpahMingguan.updateBon', $pengajuan->id) }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                },
                body: JSON.stringify({
                    upah_harian_id: upahHarianId,
                    tukang_id: tukangId,
                    bon: bon,
                }),
            });
            const json = await res.json();
            if (json && json.success) {
                outputEl.textContent = 'Rp ' + this.formatRupiah(json.data.total_diterima);
                this.totals.abm = json.data.total_harian_abm;
                this.totals.mangoon = json.data.total_harian_mangoon;
                this.totals.borongan = json.data.total_borongan;
                this.totals.grand = json.data.grand_total;
            }
        } catch (e) {
            console.error('Gagal menyimpan potongan bon:', e);
        }
    }
}">

    <div x-data="{ pageName: 'PersetujuanUpahMingguanKeuangan' }">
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
                    Diajukan: {{ $pengajuan->createdBy->nama_lengkap ?? $pengajuan->createdBy->username ?? '-' }}
                    &bull; ACC Manager: {{ $pengajuan->approvedManagerBy->nama_lengkap ?? $pengajuan->approvedManagerBy->username ?? '-' }} ({{ $pengajuan->approved_manager_at?->translatedFormat('d M Y H:i') ?? '-' }})
                    @if ($pengajuan->approved_akuntan_at)
                        &bull; ACC Akuntan: {{ $pengajuan->approvedAkuntanBy->nama_lengkap ?? $pengajuan->approvedAkuntanBy->username ?? '-' }} ({{ $pengajuan->approved_akuntan_at->translatedFormat('d M Y H:i') }})
                    @endif
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                @can('keuangan.upah-mingguan.persetujuan.export-excel')
                <a href="{{ route('keuangan.persetujuanUpahMingguan.exportExcel', $pengajuan->id) }}"
                    class="inline-flex items-center gap-1.5 px-4 py-2 text-xs font-semibold text-white bg-emerald-600 rounded-lg hover:bg-emerald-700">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                    Export Excel
                </a>
                @endcan

                <a href="{{ route('keuangan.persetujuanUpahMingguan.index') }}"
                    class="px-4 py-2 text-xs font-medium text-gray-700 bg-gray-100 border border-gray-300 rounded-lg hover:bg-gray-200 dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200">
                    Kembali
                </a>

                @if ($pengajuan->status === 'menunggu_akuntan')
                    @can('keuangan.upah-mingguan.persetujuan.aksi')
                    <button type="button" @click="rejectModalOpen = true"
                        class="px-4 py-2 text-xs font-semibold text-white bg-red-600 rounded-lg hover:bg-red-700">
                        Tolak & Beri Catatan
                    </button>

                    <form id="form-approve-akuntan" action="{{ route('keuangan.persetujuanUpahMingguan.approve', $pengajuan->id) }}" method="POST" class="inline-block">
                        @csrf
                        @method('PATCH')
                        <button type="button" onclick="confirmApproveAkuntan()"
                            class="px-4 py-2 text-xs font-semibold text-white bg-green-600 rounded-lg hover:bg-green-700">
                            ✓ Setujui & Cairkan
                        </button>
                    </form>
                    @endcan
                @endif
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="rounded-xl border border-gray-200 dark:border-gray-700 p-4">
                <div class="text-xs text-gray-500 dark:text-gray-400">Upah Harian ABM (Bersih)</div>
                <div class="text-lg font-bold text-gray-900 dark:text-white mt-1" x-text="'Rp ' + formatRupiah(totals.abm)"></div>
            </div>
            <div class="rounded-xl border border-gray-200 dark:border-gray-700 p-4">
                <div class="text-xs text-gray-500 dark:text-gray-400">Upah Harian Mangoon (Bersih)</div>
                <div class="text-lg font-bold text-gray-900 dark:text-white mt-1" x-text="'Rp ' + formatRupiah(totals.mangoon)"></div>
            </div>
            <div class="rounded-xl border border-gray-200 dark:border-gray-700 p-4">
                <div class="text-xs text-gray-500 dark:text-gray-400">Upah Borongan (Sisa Bersih)</div>
                <div class="text-lg font-bold text-gray-900 dark:text-white mt-1" x-text="'Rp ' + formatRupiah(totals.borongan)"></div>
            </div>
            <div class="rounded-xl border border-blue-200 bg-blue-50 dark:border-blue-800 dark:bg-blue-900/20 p-4">
                <div class="text-xs text-blue-700 dark:text-blue-300 font-medium">Grand Total Pencairan</div>
                <div class="text-lg font-bold text-blue-700 dark:text-blue-200 mt-1" x-text="'Rp ' + formatRupiah(totals.grand)"></div>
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

    {{-- 3-Tab Detail Container --}}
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
                @if ($pengajuan->upahHarianAbm && $abmRekap->count() > 0)
                <div class="overflow-x-auto rounded-lg border border-gray-200 dark:border-gray-700">
                    <table class="w-full text-sm text-left text-gray-700 dark:text-gray-300">
                        <thead class="bg-gray-100 dark:bg-gray-700 text-xs uppercase text-gray-700 dark:text-gray-300">
                            <tr>
                                <th class="px-4 py-2.5">Tukang</th>
                                <th class="px-4 py-2.5 text-right">Upah Normal</th>
                                <th class="px-4 py-2.5 text-right">Upah Lembur</th>
                                <th class="px-4 py-2.5 text-right">Total Upah</th>
                                <th class="px-4 py-2.5 text-right w-48">Potongan Bon / Kasbon</th>
                                <th class="px-4 py-2.5 text-right">Total Diterima</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                            @foreach ($abmRekap as $rekap)
                            <tr>
                                <td class="px-4 py-2.5 font-medium text-gray-900 dark:text-white whitespace-nowrap">
                                    {{ $rekap->tukang->nama_tukang ?? '-' }}
                                    <div class="text-xs text-gray-400 font-mono">{{ $rekap->tukang->kode ?? '' }}</div>
                                </td>
                                <td class="px-4 py-2.5 text-right whitespace-nowrap">Rp {{ number_format($rekap->total_upah_normal, 0, ',', '.') }}</td>
                                <td class="px-4 py-2.5 text-right whitespace-nowrap">Rp {{ number_format($rekap->total_upah_lembur, 0, ',', '.') }}</td>
                                <td class="px-4 py-2.5 text-right whitespace-nowrap font-medium">Rp {{ number_format($rekap->total_upah, 0, ',', '.') }}</td>
                                <td class="px-4 py-2.5 text-right">
                                    @if ($canEditBon)
                                        <div class="flex justify-end">
                                            <span class="inline-flex items-center rounded-l-lg border border-r-0 border-gray-300 bg-gray-100 px-2 text-xs text-gray-500 dark:bg-gray-700 dark:border-gray-600">Rp</span>
                                            <input type="text"
                                                value="{{ number_format($rekap->bon, 0, ',', '.') }}"
                                                @change="saveBon({{ $pengajuan->upahHarianAbm->id }}, {{ $rekap->tukang_id }}, $el, $refs['diterima_abm_{{ $rekap->tukang_id }}'])"
                                                @blur="saveBon({{ $pengajuan->upahHarianAbm->id }}, {{ $rekap->tukang_id }}, $el, $refs['diterima_abm_{{ $rekap->tukang_id }}'])"
                                                class="w-28 rounded-r-lg bg-gray-50 border border-gray-300 text-gray-900 text-xs p-1.5 text-right dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                                        </div>
                                    @else
                                        <span class="text-red-600">Rp {{ number_format($rekap->bon, 0, ',', '.') }}</span>
                                    @endif
                                </td>
                                <td class="px-4 py-2.5 text-right whitespace-nowrap font-bold text-blue-600 dark:text-blue-400"
                                    x-ref="diterima_abm_{{ $rekap->tukang_id }}">
                                    Rp {{ number_format($rekap->total_diterima, 0, ',', '.') }}
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @if ($canEditBon)
                    <p class="text-xs text-gray-500">* Ubah nilai potongan bon lalu klik di luar kolom input untuk menyimpan otomatis.</p>
                @endif
                @else
                    <div class="text-center py-8 text-sm text-gray-500">Tidak ada data Upah Harian ABM pada pengajuan ini.</div>
                @endif
            </div>

            {{-- Tab 2: Mangoon --}}
            <div x-show="activeTab === 'mangoon'" class="space-y-4">
                @if ($pengajuan->upahHarianMangoon && $mangoonRekap->count() > 0)
                <div class="overflow-x-auto rounded-lg border border-gray-200 dark:border-gray-700">
                    <table class="w-full text-sm text-left text-gray-700 dark:text-gray-300">
                        <thead class="bg-gray-100 dark:bg-gray-700 text-xs uppercase text-gray-700 dark:text-gray-300">
                            <tr>
                                <th class="px-4 py-2.5">Tukang</th>
                                <th class="px-4 py-2.5 text-right">Upah Normal</th>
                                <th class="px-4 py-2.5 text-right">Upah Lembur</th>
                                <th class="px-4 py-2.5 text-right">Total Upah</th>
                                <th class="px-4 py-2.5 text-right w-48">Potongan Bon / Kasbon</th>
                                <th class="px-4 py-2.5 text-right">Total Diterima</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                            @foreach ($mangoonRekap as $rekap)
                            <tr>
                                <td class="px-4 py-2.5 font-medium text-gray-900 dark:text-white whitespace-nowrap">
                                    {{ $rekap->tukang->nama_tukang ?? '-' }}
                                    <div class="text-xs text-gray-400 font-mono">{{ $rekap->tukang->kode ?? '' }}</div>
                                </td>
                                <td class="px-4 py-2.5 text-right whitespace-nowrap">Rp {{ number_format($rekap->total_upah_normal, 0, ',', '.') }}</td>
                                <td class="px-4 py-2.5 text-right whitespace-nowrap">Rp {{ number_format($rekap->total_upah_lembur, 0, ',', '.') }}</td>
                                <td class="px-4 py-2.5 text-right whitespace-nowrap font-medium">Rp {{ number_format($rekap->total_upah, 0, ',', '.') }}</td>
                                <td class="px-4 py-2.5 text-right">
                                    @if ($canEditBon)
                                        <div class="flex justify-end">
                                            <span class="inline-flex items-center rounded-l-lg border border-r-0 border-gray-300 bg-gray-100 px-2 text-xs text-gray-500 dark:bg-gray-700 dark:border-gray-600">Rp</span>
                                            <input type="text"
                                                value="{{ number_format($rekap->bon, 0, ',', '.') }}"
                                                @change="saveBon({{ $pengajuan->upahHarianMangoon->id }}, {{ $rekap->tukang_id }}, $el, $refs['diterima_mgn_{{ $rekap->tukang_id }}'])"
                                                @blur="saveBon({{ $pengajuan->upahHarianMangoon->id }}, {{ $rekap->tukang_id }}, $el, $refs['diterima_mgn_{{ $rekap->tukang_id }}'])"
                                                class="w-28 rounded-r-lg bg-gray-50 border border-gray-300 text-gray-900 text-xs p-1.5 text-right dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                                        </div>
                                    @else
                                        <span class="text-red-600">Rp {{ number_format($rekap->bon, 0, ',', '.') }}</span>
                                    @endif
                                </td>
                                <td class="px-4 py-2.5 text-right whitespace-nowrap font-bold text-blue-600 dark:text-blue-400"
                                    x-ref="diterima_mgn_{{ $rekap->tukang_id }}">
                                    Rp {{ number_format($rekap->total_diterima, 0, ',', '.') }}
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @if ($canEditBon)
                    <p class="text-xs text-gray-500">* Ubah nilai potongan bon lalu klik di luar kolom input untuk menyimpan otomatis.</p>
                @endif
                @else
                    <div class="text-center py-8 text-sm text-gray-500">Tidak ada data Upah Harian Mangoon pada pengajuan ini.</div>
                @endif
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
            <form action="{{ route('keuangan.persetujuanUpahMingguan.reject', $pengajuan->id) }}" method="POST">
                @csrf
                @method('PATCH')
                <div class="p-6">
                    <label for="alasan_penolakan" class="block mb-2 text-sm font-medium text-gray-900 dark:text-white">
                        Alasan Penolakan / Catatan Revisi <span class="text-red-500">*</span>
                    </label>
                    <textarea id="alasan_penolakan" name="alasan_penolakan" rows="4" required
                        placeholder="Contoh: Selisih kasbon atau nomor rekening belum sesuai..."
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
    function confirmApproveAkuntan() {
        Swal.fire({
            title: 'Setujui & Cairkan pengajuan ini?',
            text: 'Status akan menjadi Disetujui dan biaya upah harian otomatis didistribusikan ke tabel termin pembangunan.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#16a34a',
            cancelButtonColor: '#6b7280',
            confirmButtonText: 'Ya, Setujui & Cairkan!',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                document.getElementById('form-approve-akuntan').submit();
            }
        });
    }
</script>
@endsection
