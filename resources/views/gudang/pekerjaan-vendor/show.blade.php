@extends('layouts.app')

@section('pageActive', 'PekerjaanVendor')

@section('content')
@php
    $pembangunan = $order->pembangunanUnit;
    $perumahaanLabel = $pembangunan?->perumahaan?->nama_perumahaan ?? $pembangunan?->tahap?->perumahaan?->nama_perumahaan ?? '-';
    $unitLabel = $pembangunan?->unit?->nama_unit ?? '-';
    $qcUrutan = $order->qc?->qc_urutan_ke ?? '-';
    $qcNama = $order->qc?->nama_qc ?? '-';
    $qcLabel = "QC {$qcUrutan} - {$qcNama}";
    $pengawasLabel = $pembangunan?->pengawas?->nama_lengkap ?? $pembangunan?->pengawas?->name ?? '-';

    $statusMap = [
        'diproses' => 'bg-blue-50 border-blue-300 text-blue-800 dark:bg-blue-900/30 dark:border-blue-600 dark:text-blue-300',
        'selesai'  => 'bg-green-50 border-green-300 text-green-800 dark:bg-green-900/30 dark:border-green-600 dark:text-green-300',
        'ditolak'  => 'bg-red-50 border-red-300 text-red-800 dark:bg-red-900/30 dark:border-red-600 dark:text-red-300',
    ];
    $statusLabels = [
        'diproses' => 'Diajukan (Menunggu ACC SPV)',
        'selesai'  => 'Selesai (Disetujui)',
        'ditolak'  => 'Ditolak',
    ];
    $statusClass = $statusMap[$order->status] ?? 'bg-gray-50 border-gray-300 text-gray-800';
    $statusLabel = $statusLabels[$order->status] ?? strtoupper($order->status);
    $totalNominal = $order->details->sum('nominal');
@endphp

<div class="mx-auto max-w-[--breakpoint-2xl] p-4 md:p-6"
    x-data="{
        openAccModal: false,
        accSubmitting: false,
        openTolakModal: false,
        tolakSubmitting: false,
        openResubmitModal: false,
        resubmitSubmitting: false,
        openEditTanggalModal: false,
        editTanggalSubmitting: false
    }">

    <div x-data="{ pageName: 'Detail Pekerjaan Vendor' }">
        @include('partials.breadcrumb')
    </div>

    {{-- Header Info --}}
    <div class="rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03] mb-6">
        <div class="px-5 py-4 sm:px-6 sm:py-5">
            <h3 class="text-base font-medium text-gray-800 dark:text-white/90 mb-4 border-b border-gray-100 dark:border-gray-800 pb-3">
                Detail Pengajuan Pekerjaan Vendor
            </h3>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-4">
                <div>
                    <label class="block mb-2 text-sm font-medium text-gray-900 dark:text-white">No Pengajuan</label>
                    <div class="w-full bg-gray-100 border border-gray-300 text-gray-700 text-sm rounded-lg p-2.5 dark:bg-gray-700 dark:text-gray-200 font-semibold font-mono">
                        {{ $order->nomor_pengajuan }}
                    </div>
                </div>

                <div>
                    <div class="flex items-center justify-between mb-2">
                        <label class="block text-sm font-medium text-gray-900 dark:text-white">Tanggal</label>
                        @if ($order->status === 'diproses')
                            @can('gudang.pekerjaan-vendor.edit')
                                <button type="button" @click="openEditTanggalModal = true"
                                    class="text-xs font-semibold text-amber-600 hover:text-amber-700 dark:text-amber-400 flex items-center gap-1">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg>
                                    Edit Tanggal
                                </button>
                            @endcan
                        @endif
                    </div>
                    <div class="w-full bg-gray-100 border border-gray-300 text-gray-700 text-sm rounded-lg p-2.5 dark:bg-gray-700 dark:text-gray-200">
                        {{ $order->tanggal?->format('d-m-Y') ?? '-' }}
                    </div>
                </div>

                <div>
                    <label class="block mb-2 text-sm font-medium text-gray-900 dark:text-white">Status</label>
                    <div class="w-full border text-sm font-bold rounded-lg p-2.5 text-center uppercase {{ $statusClass }}">
                        {{ $statusLabel }}
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-4">
                <div>
                    <label class="block mb-2 text-sm font-medium text-gray-900 dark:text-white">Perumahan</label>
                    <div class="w-full bg-gray-50 border border-gray-300 text-gray-800 text-sm rounded-lg p-2.5 dark:bg-gray-700/50 dark:text-gray-200">
                        {{ $perumahaanLabel }}
                    </div>
                </div>

                <div>
                    <label class="block mb-2 text-sm font-medium text-gray-900 dark:text-white">Pembangunan Unit</label>
                    <div class="w-full bg-gray-50 border border-gray-300 text-gray-800 text-sm rounded-lg p-2.5 dark:bg-gray-700/50 dark:text-gray-200 font-semibold">
                        {{ $unitLabel }}
                    </div>
                </div>

                <div>
                    <label class="block mb-2 text-sm font-medium text-gray-900 dark:text-white">QC Ke Berapa</label>
                    <div class="w-full bg-indigo-50 border border-indigo-200 text-indigo-800 text-sm rounded-lg p-2.5 dark:bg-indigo-900/20 dark:border-indigo-800 dark:text-indigo-200 font-semibold">
                        {{ $qcLabel }}
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block mb-2 text-sm font-medium text-gray-900 dark:text-white">Pengawas Lapangan</label>
                    <div class="w-full bg-gray-50 border border-gray-300 text-gray-800 text-sm rounded-lg p-2.5 dark:bg-gray-700/50 dark:text-gray-200">
                        {{ $pengawasLabel }}
                    </div>
                </div>
                <div>
                    <label class="block mb-2 text-sm font-medium text-gray-900 dark:text-white">Diinput Oleh</label>
                    <div class="w-full bg-gray-50 border border-gray-300 text-gray-800 text-sm rounded-lg p-2.5 dark:bg-gray-700/50 dark:text-gray-200">
                        {{ $order->createdBy?->nama_lengkap ?? $order->createdBy?->name ?? '-' }}
                        <span class="text-xs text-gray-500">({{ $order->created_at?->format('d/m/Y H:i') }})</span>
                    </div>
                </div>
            </div>

            @if ($order->catatan)
                <div class="mt-4">
                    <label class="block mb-2 text-sm font-medium text-gray-900 dark:text-white">Catatan</label>
                    <div class="w-full bg-yellow-50 border border-yellow-200 text-yellow-900 text-sm rounded-lg p-3 dark:bg-yellow-900/20 dark:border-yellow-700 dark:text-yellow-200 font-medium">
                        {{ $order->catatan }}
                    </div>
                </div>
            @endif

            @if ($order->acc_by)
                @php
                    $approverRoleName = $order->accBy?->getRoleNames()->first() ?? 'SPV Logistik & Pengadaan';
                @endphp
                <div class="mt-4 border-t border-gray-100 dark:border-gray-800 pt-4">
                    <div class="rounded-xl border border-green-100 bg-green-50/50 p-3 dark:bg-green-900/20 dark:border-green-800 max-w-md">
                        <span class="text-xs font-semibold text-green-700 dark:text-green-300">Disetujui Oleh ({{ $approverRoleName }}):</span>
                        <p class="text-sm font-bold text-gray-800 dark:text-white mt-0.5">{{ $order->accBy?->nama_lengkap ?? $order->accBy?->username ?? '-' }}</p>
                        <p class="text-xs text-gray-500 dark:text-gray-400">{{ $order->tanggal_acc?->format('d/m/Y H:i') ?? '-' }}</p>
                    </div>
                </div>
            @endif

            @if ($order->status === 'ditolak' && $order->alasan_tolak)
                <div class="mt-4">
                    <label class="block mb-2 text-sm font-medium text-red-600 dark:text-red-400">Alasan Penolakan</label>
                    <div class="w-full bg-red-50 border border-red-200 text-red-900 text-sm rounded-lg p-3 dark:bg-red-900/20 dark:border-red-700 dark:text-red-200 font-semibold">
                        {{ $order->alasan_tolak }}
                    </div>
                </div>
            @endif
        </div>
    </div>

    {{-- Tabel Rincian Pekerjaan Vendor --}}
    <div class="rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03] mb-6">
        <div class="px-5 py-4 sm:px-6 sm:py-5">
            <h3 class="text-base font-medium text-gray-800 dark:text-white/90 mb-4 border-b border-gray-100 dark:border-gray-800 pb-3">
                Rincian Pekerjaan Vendor
            </h3>

            <div class="overflow-x-auto custom-scrollbar">
                <table class="w-full border-collapse border border-gray-300 dark:border-gray-700" style="min-width: 650px;">
                    <thead class="bg-gray-100 dark:bg-gray-800">
                        <tr>
                            <th class="border border-gray-300 dark:border-gray-700 px-3 py-2 text-center text-sm font-semibold text-gray-700 dark:text-gray-200 w-14">No</th>
                            <th class="border border-gray-300 dark:border-gray-700 px-3 py-2 text-left text-sm font-semibold text-gray-700 dark:text-gray-200">Pekerjaan Vendor</th>
                            <th class="border border-gray-300 dark:border-gray-700 px-3 py-2 text-left text-sm font-semibold text-gray-700 dark:text-gray-200">Nama Vendor</th>
                            <th class="border border-gray-300 dark:border-gray-700 px-3 py-2 text-left text-sm font-semibold text-gray-700 dark:text-gray-200">Keterangan</th>
                            <th class="border border-gray-300 dark:border-gray-700 px-3 py-2 text-right text-sm font-semibold text-gray-700 dark:text-gray-200">Nominal</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($order->details as $idx => $detail)
                            <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/50">
                                <td class="border border-gray-300 dark:border-gray-700 px-3 py-2.5 text-center text-sm text-gray-600 dark:text-gray-300">{{ $idx + 1 }}</td>
                                <td class="border border-gray-300 dark:border-gray-700 px-3 py-2.5 text-sm font-semibold text-gray-900 dark:text-white">{{ $detail->pekerjaan }}</td>
                                <td class="border border-gray-300 dark:border-gray-700 px-3 py-2.5 text-sm text-gray-700 dark:text-gray-300">{{ $detail->nama_vendor ?? '-' }}</td>
                                <td class="border border-gray-300 dark:border-gray-700 px-3 py-2.5 text-sm text-gray-600 dark:text-gray-400">{{ $detail->keterangan ?? '-' }}</td>
                                <td class="border border-gray-300 dark:border-gray-700 px-3 py-2.5 text-right text-sm font-bold text-gray-900 dark:text-white">
                                    Rp {{ number_format((float) $detail->nominal, 0, ',', '.') }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr class="bg-gray-50 dark:bg-gray-800/80">
                            <td colspan="4" class="border border-gray-300 dark:border-gray-700 px-3 py-3 text-right text-sm font-bold text-gray-800 dark:text-white uppercase">
                                Total Nominal
                            </td>
                            <td class="border border-gray-300 dark:border-gray-700 px-3 py-3 text-right text-base font-extrabold text-blue-700 dark:text-blue-400">
                                Rp {{ number_format((float) $totalNominal, 0, ',', '.') }}
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>

    {{-- Action Footer --}}
    <div class="flex flex-wrap items-center justify-between gap-4 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-2xl p-5 shadow-sm">
        <a href="{{ route('gudang.pekerjaanVendor.index') }}"
            class="inline-flex items-center gap-2 px-6 py-2.5 text-sm font-medium text-gray-700 bg-gray-100 rounded-lg hover:bg-gray-200 transition-all dark:text-white dark:bg-gray-700 dark:hover:bg-gray-600">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
            </svg>
            Kembali ke Daftar
        </a>

        @if ($order->status === 'diproses')
            <div class="flex flex-wrap gap-2">
                @can('gudang.pekerjaan-vendor.edit')
                    <button type="button" @click="openEditTanggalModal = true"
                        class="inline-flex items-center gap-2 px-5 py-2.5 text-sm font-medium text-amber-800 bg-amber-100 rounded-lg hover:bg-amber-200 transition-all dark:bg-amber-900/40 dark:text-amber-300">
                        Edit Tanggal
                    </button>
                @endcan

                @can('gudang.pekerjaan-vendor.aksi')
                    <button type="button" @click="openTolakModal = true"
                        class="inline-flex items-center gap-2 px-5 py-2.5 text-sm font-medium text-white bg-red-600 rounded-lg hover:bg-red-700 transition-all">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                        Tolak
                    </button>

                    <button type="button" @click="openAccModal = true"
                        class="inline-flex items-center gap-2 px-6 py-2.5 text-sm font-medium text-white bg-green-600 rounded-lg hover:bg-green-700 transition-all shadow-sm">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                        ACC Pekerjaan Vendor
                    </button>
                @endcan
            </div>
        @endif

        @if ($order->status === 'ditolak')
            <div class="flex flex-wrap gap-2">
                @can('gudang.pekerjaan-vendor.edit')
                    <a href="{{ route('gudang.pekerjaanVendor.edit', $order->id) }}"
                        class="inline-flex items-center gap-2 px-5 py-2.5 text-sm font-medium text-white bg-amber-600 rounded-lg hover:bg-amber-700 transition-all">
                        Edit Pengajuan
                    </a>

                    <button type="button" @click="openResubmitModal = true"
                        class="inline-flex items-center gap-2 px-6 py-2.5 text-sm font-medium text-white bg-blue-600 rounded-lg hover:bg-blue-700 transition-all">
                        Ajukan Ulang
                    </button>
                @endcan
            </div>
        @endif
    </div>

    {{-- Modal ACC --}}
    @if ($order->status === 'diproses')
        @can('gudang.pekerjaan-vendor.aksi')
        <div x-show="openAccModal" x-cloak x-transition
            class="fixed inset-0 z-[99999] flex items-center justify-center bg-black/50 p-4">
            <div @click.away="openAccModal = false"
                class="w-full max-w-md rounded-2xl bg-white shadow-xl border border-gray-100 overflow-hidden dark:bg-gray-800 dark:border-gray-700">
                <div class="px-5 py-4 border-b border-gray-100 dark:border-gray-700 flex items-start justify-between gap-4">
                    <div>
                        <h3 class="text-base font-bold text-gray-900 dark:text-white">Konfirmasi ACC Pekerjaan Vendor</h3>
                        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400 font-semibold">{{ $order->nomor_pengajuan }}</p>
                    </div>
                    <button type="button" @click="openAccModal = false" class="text-gray-400 hover:text-gray-700 dark:hover:text-gray-200">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 14 14"><path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m1 1 6 6m0 0 6 6M7 7l6-6M7 7l-6 6" /></svg>
                    </button>
                </div>
                <form method="POST" action="{{ route('gudang.pekerjaanVendor.acc', $order->id) }}" @submit="accSubmitting = true">
                    @csrf
                    @method('PATCH')
                    <div class="p-5 space-y-4">
                        <div class="rounded-xl border border-green-100 bg-green-50 p-4 dark:bg-green-900/20 dark:border-green-800">
                            <p class="text-sm font-semibold text-green-800 dark:text-green-300">
                                ACC akan menyetujui seluruh pekerjaan vendor ini dan langsung mencatat biayanya ke Unit <strong>{{ $unitLabel }}</strong> ({{ $qcLabel }}).
                            </p>
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div class="rounded-lg border border-gray-200 p-3 dark:border-gray-700">
                                <p class="text-[10px] font-black uppercase tracking-wider text-gray-400">Jumlah Pekerjaan</p>
                                <p class="mt-1 text-lg font-bold text-gray-900 dark:text-white">{{ $order->details->count() }}</p>
                            </div>
                            <div class="rounded-lg border border-gray-200 p-3 dark:border-gray-700">
                                <p class="text-[10px] font-black uppercase tracking-wider text-gray-400">Total Nominal</p>
                                <p class="mt-1 text-sm font-bold text-green-600 dark:text-green-400">Rp {{ number_format((float) $totalNominal, 0, ',', '.') }}</p>
                            </div>
                        </div>
                    </div>
                    <div class="flex justify-end gap-3 px-5 py-4 bg-gray-50 border-t border-gray-100 dark:bg-gray-900/40 dark:border-gray-700">
                        <button type="button" @click="openAccModal = false"
                            class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-100 transition dark:bg-gray-800 dark:text-gray-200 dark:border-gray-600">Batal</button>
                        <button type="submit" :disabled="accSubmitting"
                            class="px-4 py-2 text-sm font-medium text-white bg-green-600 rounded-lg hover:bg-green-700 shadow-sm transition disabled:opacity-60">
                            <span x-text="accSubmitting ? 'Memproses...' : 'Ya, Setujui & Catat'"></span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Modal Tolak --}}
        <div x-show="openTolakModal" x-cloak x-transition
            class="fixed inset-0 z-[99999] flex items-center justify-center bg-black/50 p-4">
            <div @click.away="openTolakModal = false"
                class="w-full max-w-md rounded-2xl bg-white shadow-xl border border-gray-100 overflow-hidden dark:bg-gray-800 dark:border-gray-700">
                <div class="px-5 py-4 border-b border-gray-100 dark:border-gray-700 flex items-start justify-between gap-4">
                    <div>
                        <h3 class="text-base font-bold text-gray-900 dark:text-white">Tolak Pengajuan Pekerjaan Vendor</h3>
                        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400 font-semibold">{{ $order->nomor_pengajuan }}</p>
                    </div>
                    <button type="button" @click="openTolakModal = false" class="text-gray-400 hover:text-gray-700 dark:hover:text-gray-200">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 14 14"><path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m1 1 6 6m0 0 6 6M7 7l6-6M7 7l-6 6" /></svg>
                    </button>
                </div>
                <form method="POST" action="{{ route('gudang.pekerjaanVendor.tolak', $order->id) }}" @submit="tolakSubmitting = true">
                    @csrf
                    @method('PATCH')
                    <div class="p-5 space-y-4">
                        <div class="rounded-xl border border-red-100 bg-red-50 p-4 dark:bg-red-900/20 dark:border-red-800">
                            <p class="text-sm font-semibold text-red-800 dark:text-red-300">Pengajuan akan ditolak dan admin gudang dapat mengedit lalu mengajukan kembali.</p>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 uppercase mb-2">Alasan Penolakan <span class="text-red-500">*</span></label>
                            <textarea name="alasan_tolak" rows="3" required placeholder="Masukkan alasan penolakan..."
                                class="w-full rounded-xl border-gray-300 bg-gray-50 p-3 text-sm text-gray-800 dark:bg-gray-800 dark:border-gray-700 dark:text-white focus:border-red-500 focus:ring-red-500">{{ $order->alasan_tolak }}</textarea>
                        </div>
                    </div>
                    <div class="flex justify-end gap-3 px-5 py-4 bg-gray-50 border-t border-gray-100 dark:bg-gray-900/40 dark:border-gray-700">
                        <button type="button" @click="openTolakModal = false"
                            class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-100 transition dark:bg-gray-800 dark:text-gray-200 dark:border-gray-600">Batal</button>
                        <button type="submit" :disabled="tolakSubmitting"
                            class="px-4 py-2 text-sm font-medium text-white bg-red-600 rounded-lg hover:bg-red-700 shadow-sm transition disabled:opacity-60">
                            <span x-text="tolakSubmitting ? 'Memproses...' : 'Ya, Tolak'"></span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
        @endcan

        @can('gudang.pekerjaan-vendor.edit')
        <div x-show="openEditTanggalModal" x-cloak x-transition
            class="fixed inset-0 z-[99999] flex items-center justify-center bg-black/50 p-4">
            <div @click.away="openEditTanggalModal = false"
                class="w-full max-w-md rounded-2xl bg-white shadow-xl border border-gray-100 overflow-hidden dark:bg-gray-800 dark:border-gray-700">
                <div class="px-5 py-4 border-b border-gray-100 dark:border-gray-700 flex items-start justify-between gap-4">
                    <div>
                        <h3 class="text-base font-bold text-gray-900 dark:text-white">Edit Tanggal Pengajuan</h3>
                        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400 font-semibold">{{ $order->nomor_pengajuan }}</p>
                    </div>
                    <button type="button" @click="openEditTanggalModal = false" class="text-gray-400 hover:text-gray-700 dark:hover:text-gray-200">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 14 14"><path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m1 1 6 6m0 0 6 6M7 7l6-6M7 7l-6 6" /></svg>
                    </button>
                </div>
                <form method="POST" action="{{ route('gudang.pekerjaanVendor.updateTanggal', $order->id) }}" @submit="editTanggalSubmitting = true">
                    @csrf
                    @method('PATCH')
                    <div class="p-5 space-y-4">
                        <div>
                            <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 uppercase mb-2">Tanggal <span class="text-red-500">*</span></label>
                            <input type="date" name="tanggal" required
                                value="{{ $order->tanggal ? $order->tanggal->format('Y-m-d') : date('Y-m-d') }}"
                                class="w-full rounded-xl border-gray-300 bg-gray-50 p-3 text-sm text-gray-800 dark:bg-gray-800 dark:border-gray-700 dark:text-white">
                        </div>
                    </div>
                    <div class="flex justify-end gap-3 px-5 py-4 bg-gray-50 border-t border-gray-100 dark:bg-gray-900/40 dark:border-gray-700">
                        <button type="button" @click="openEditTanggalModal = false"
                            class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-100 transition dark:bg-gray-800 dark:text-gray-200 dark:border-gray-600">Batal</button>
                        <button type="submit" :disabled="editTanggalSubmitting"
                            class="px-4 py-2 text-sm font-medium text-white bg-amber-600 rounded-lg hover:bg-amber-700 shadow-sm transition disabled:opacity-60">
                            <span x-text="editTanggalSubmitting ? 'Memproses...' : 'Simpan Tanggal'"></span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
        @endcan
    @endif

    @if ($order->status === 'ditolak')
        @can('gudang.pekerjaan-vendor.edit')
        <div x-show="openResubmitModal" x-cloak x-transition
            class="fixed inset-0 z-[99999] flex items-center justify-center bg-black/50 p-4">
            <div @click.away="openResubmitModal = false"
                class="w-full max-w-md rounded-2xl bg-white shadow-xl border border-gray-100 overflow-hidden dark:bg-gray-800 dark:border-gray-700">
                <div class="px-5 py-4 border-b border-gray-100 dark:border-gray-700 flex items-start justify-between gap-4">
                    <div>
                        <h3 class="text-base font-bold text-gray-900 dark:text-white">Ajukan Ulang Pekerjaan Vendor</h3>
                        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400 font-semibold">{{ $order->nomor_pengajuan }}</p>
                    </div>
                    <button type="button" @click="openResubmitModal = false" class="text-gray-400 hover:text-gray-700 dark:hover:text-gray-200">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 14 14"><path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m1 1 6 6m0 0 6 6M7 7l6-6M7 7l-6 6" /></svg>
                    </button>
                </div>
                <form method="POST" action="{{ route('gudang.pekerjaanVendor.resubmit', $order->id) }}" @submit="resubmitSubmitting = true">
                    @csrf
                    @method('PATCH')
                    <div class="p-5 space-y-4">
                        <div class="rounded-xl border border-blue-100 bg-blue-50 p-4 dark:bg-blue-900/20 dark:border-blue-800">
                            <p class="text-sm font-semibold text-blue-800 dark:text-blue-300">Pengajuan akan dikirim kembali ke SPV Logistik & Pengadaan untuk ditinjau.</p>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 uppercase mb-2">Catatan (Opsional)</label>
                            <textarea name="catatan" rows="3" placeholder="Tambahkan catatan jika perlu..."
                                class="w-full rounded-xl border-gray-300 bg-gray-50 p-3 text-sm text-gray-800 dark:bg-gray-800 dark:border-gray-700 dark:text-white">{{ $order->catatan }}</textarea>
                        </div>
                    </div>
                    <div class="flex justify-end gap-3 px-5 py-4 bg-gray-50 border-t border-gray-100 dark:bg-gray-900/40 dark:border-gray-700">
                        <button type="button" @click="openResubmitModal = false"
                            class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-100 transition dark:bg-gray-800 dark:text-gray-200 dark:border-gray-600">Batal</button>
                        <button type="submit" :disabled="resubmitSubmitting"
                            class="px-4 py-2 text-sm font-medium text-white bg-blue-600 rounded-lg hover:bg-blue-700 shadow-sm transition disabled:opacity-60">
                            <span x-text="resubmitSubmitting ? 'Memproses...' : 'Ya, Ajukan Ulang'"></span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
        @endcan
    @endif
</div>
@endsection
