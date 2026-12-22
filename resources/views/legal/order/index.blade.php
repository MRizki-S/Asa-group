@extends('layouts.app')

@section('pageActive', 'Legal-Order')

@section('content')
    @php
        $orderStatusBadge = [
            'menunggu_konfirmasi' => 'bg-amber-100 text-amber-800 border-amber-200 dark:bg-amber-900/30 dark:text-amber-300 dark:border-amber-700',
            'diproses' => 'bg-sky-100 text-sky-800 border-sky-200 dark:bg-sky-900/30 dark:text-sky-300 dark:border-sky-700',
            'selesai' => 'bg-emerald-100 text-emerald-800 border-emerald-200 dark:bg-emerald-900/30 dark:text-emerald-300 dark:border-emerald-700',
            'dibatalkan' => 'bg-rose-100 text-rose-800 border-rose-200 dark:bg-rose-900/30 dark:text-rose-300 dark:border-rose-700',
        ];

        $sertifStatusBadge = [
            'agunan' => 'bg-amber-100 text-amber-800 border-amber-200 dark:bg-amber-900/30 dark:text-amber-300 dark:border-amber-700',
            'ready' => 'bg-emerald-100 text-emerald-800 border-emerald-200 dark:bg-emerald-900/30 dark:text-emerald-300 dark:border-emerald-700',
            'proses_bpn' => 'bg-sky-100 text-sky-800 border-sky-200 dark:bg-sky-900/30 dark:text-sky-300 dark:border-sky-700',
            'belum_proses_bpn' => 'bg-gray-100 text-gray-700 border-gray-200 dark:bg-gray-800 dark:text-gray-300 dark:border-gray-700',
        ];
    @endphp

    <div class="w-full max-w-full space-y-5"
        x-init="sidebarToggle = true"
        x-data="legalOrderPage({
            baseOrderUrl: '{{ url('legal/order') }}'
        })">

        {{-- Alert Validation Error --}}
        @if ($errors->any())
            <script>
                document.addEventListener('DOMContentLoaded', function() {
                    Swal.fire({
                        icon: 'error',
                        title: 'Validasi Gagal',
                        html: `<ul class="text-left list-disc list-inside text-sm space-y-1">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>`,
                        showConfirmButton: true
                    });
                });
            </script>
        @endif

        {{-- Header Card --}}
        <div class="rounded-2xl border border-gray-200 bg-white px-5 py-4 shadow-sm dark:border-gray-800 dark:bg-white/[0.03]">
            <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                <div>
                    <div class="flex flex-wrap items-center gap-2.5">
                        <h1 class="text-xl font-bold tracking-tight text-emerald-950 dark:text-white">
                            MONITORING ORDER SERTIFIKAT
                        </h1>
                        @if ($isKprMode)
                            <span class="inline-flex items-center rounded-full bg-indigo-100 px-2.5 py-0.5 text-xs font-semibold text-indigo-700 dark:bg-indigo-900/40 dark:text-indigo-300">
                                Tampilan KPR
                            </span>
                        @else
                            <span class="inline-flex items-center rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-semibold text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300">
                                Tampilan Legal
                            </span>
                        @endif
                    </div>
                    <p class="mt-1 text-xs italic text-gray-500 dark:text-gray-400">
                        Monitoring pengajuan order sertifikat dari KPR ke Staf Legal. Pengajuan order baru dilakukan melalui tombol Order pada menu Sirkulasi &amp; Posisi Sertifikat.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    @if ($canSwitchPreview)
                        <div class="inline-flex rounded-lg border border-gray-200 bg-gray-50 p-1 dark:border-gray-700 dark:bg-gray-800">
                            <a href="{{ route('legal.order.index', ['mode' => 'legal', 'ubs_id' => $filters['ubs_id'], 'status' => $filters['status']]) }}"
                                class="rounded-md px-3 py-1.5 text-xs font-semibold transition {{ !$isKprMode ? 'bg-white text-emerald-800 shadow-sm dark:bg-gray-700 dark:text-white' : 'text-gray-600 hover:text-gray-900 dark:text-gray-400' }}">
                                Mode Legal
                            </a>
                            <a href="{{ route('legal.order.index', ['mode' => 'kpr', 'ubs_id' => $filters['ubs_id'], 'status' => $filters['status']]) }}"
                                class="rounded-md px-3 py-1.5 text-xs font-semibold transition {{ $isKprMode ? 'bg-white text-indigo-700 shadow-sm dark:bg-gray-700 dark:text-white' : 'text-gray-600 hover:text-gray-900 dark:text-gray-400' }}">
                                Simulasi KPR
                            </a>
                        </div>
                    @endif

                    @can('legal.sertifikat.read')
                        <a href="{{ route('legal.sertifikat.index', array_filter(['ubs_id' => $filters['ubs_id'], 'mode' => $canSwitchPreview ? $filters['mode'] : null])) }}"
                            class="inline-flex items-center gap-1.5 rounded-lg border border-emerald-200 bg-emerald-50 px-3.5 py-2 text-xs font-semibold text-emerald-800 transition hover:bg-emerald-100 dark:border-emerald-800 dark:bg-emerald-950/30 dark:text-emerald-300">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" />
                            </svg>
                            Ke Posisi Sertifikat
                        </a>
                    @endcan
                </div>
            </div>

            {{-- Summary Counter Bar --}}
            <div class="mt-4 grid grid-cols-2 gap-3 border-t border-gray-100 pt-4 sm:grid-cols-5 dark:border-gray-800">
                <a href="{{ route('legal.order.index', array_merge($filters, ['status' => 'aktif'])) }}"
                    class="rounded-xl border px-3.5 py-2.5 transition {{ $filters['status'] === 'aktif' ? 'border-emerald-500 bg-emerald-50/70 ring-1 ring-emerald-400 dark:bg-emerald-900/30' : 'border-gray-200 bg-white hover:bg-gray-50 dark:border-gray-800 dark:bg-gray-900/40' }}">
                    <div class="text-[11px] font-medium uppercase tracking-wider text-gray-500 dark:text-gray-400">Aktif (Default)</div>
                    <div class="mt-0.5 text-xl font-bold text-gray-900 dark:text-white">{{ number_format($summary['aktif']) }}</div>
                </a>

                <a href="{{ route('legal.order.index', array_merge($filters, ['status' => 'menunggu_konfirmasi'])) }}"
                    class="rounded-xl border px-3.5 py-2.5 transition {{ $filters['status'] === 'menunggu_konfirmasi' ? 'border-amber-500 bg-amber-50 ring-1 ring-amber-400 dark:bg-amber-900/30' : 'border-amber-200 bg-amber-50/40 hover:bg-amber-50 dark:border-amber-900/50 dark:bg-amber-950/20' }}">
                    <div class="text-[11px] font-medium uppercase tracking-wider text-amber-700 dark:text-amber-400">Menunggu</div>
                    <div class="mt-0.5 text-xl font-bold text-amber-800 dark:text-amber-300">{{ number_format($summary['menunggu_konfirmasi']) }}</div>
                </a>

                <a href="{{ route('legal.order.index', array_merge($filters, ['status' => 'diproses'])) }}"
                    class="rounded-xl border px-3.5 py-2.5 transition {{ $filters['status'] === 'diproses' ? 'border-sky-500 bg-sky-50 ring-1 ring-sky-400 dark:bg-sky-900/30' : 'border-sky-200 bg-sky-50/40 hover:bg-sky-50 dark:border-sky-900/50 dark:bg-sky-950/20' }}">
                    <div class="text-[11px] font-medium uppercase tracking-wider text-sky-700 dark:text-sky-400">Diproses</div>
                    <div class="mt-0.5 text-xl font-bold text-sky-800 dark:text-sky-300">{{ number_format($summary['diproses']) }}</div>
                </a>

                <a href="{{ route('legal.order.index', array_merge($filters, ['status' => 'selesai'])) }}"
                    class="rounded-xl border px-3.5 py-2.5 transition {{ $filters['status'] === 'selesai' ? 'border-emerald-500 bg-emerald-50 ring-1 ring-emerald-400 dark:bg-emerald-900/30' : 'border-emerald-200 bg-emerald-50/40 hover:bg-emerald-50 dark:border-emerald-900/50 dark:bg-emerald-950/20' }}">
                    <div class="text-[11px] font-medium uppercase tracking-wider text-emerald-700 dark:text-emerald-400">Selesai</div>
                    <div class="mt-0.5 text-xl font-bold text-emerald-800 dark:text-emerald-300">{{ number_format($summary['selesai']) }}</div>
                </a>

                <a href="{{ route('legal.order.index', array_merge($filters, ['status' => 'semua'])) }}"
                    class="rounded-xl border px-3.5 py-2.5 transition {{ $filters['status'] === 'semua' ? 'border-slate-500 bg-slate-100 ring-1 ring-slate-400 dark:bg-slate-800' : 'border-slate-200 bg-slate-50/60 hover:bg-slate-100 dark:border-slate-800 dark:bg-slate-900/30' }}">
                    <div class="text-[11px] font-medium uppercase tracking-wider text-slate-600 dark:text-slate-400">Semua</div>
                    <div class="mt-0.5 text-xl font-bold text-slate-800 dark:text-slate-200">{{ number_format($summary['semua']) }}</div>
                </a>
            </div>
        </div>

        {{-- Filter Card --}}
        <div class="rounded-2xl border border-gray-200 bg-white p-4 shadow-sm sm:p-5 dark:border-gray-800 dark:bg-white/[0.03]">
            <form method="GET" action="{{ route('legal.order.index') }}" class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
                @if ($canSwitchPreview)
                    <input type="hidden" name="mode" value="{{ $filters['mode'] }}">
                @endif

                <div>
                    <label class="mb-1 block text-xs font-medium text-gray-600 dark:text-gray-400">Perumahan</label>
                    <select name="ubs_id"
                        class="w-full rounded-lg border border-gray-200 bg-gray-50 px-3 py-2 text-sm text-gray-800 outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                        @foreach ($perumahanList as $ubs)
                            <option value="{{ $ubs->id }}" {{ (string) $filters['ubs_id'] === (string) $ubs->id ? 'selected' : '' }}>
                                {{ $ubs->nama_ubs }} ({{ $ubs->kode_ubs }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="mb-1 block text-xs font-medium text-gray-600 dark:text-gray-400">Status Order</label>
                    <select name="status"
                        class="w-full rounded-lg border border-gray-200 bg-gray-50 px-3 py-2 text-sm text-gray-800 outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                        <option value="aktif" {{ $filters['status'] === 'aktif' ? 'selected' : '' }}>
                            Aktif (Menunggu &amp; Diproses)
                        </option>
                        @foreach (\App\Models\LegalOrderSertifikat::STATUS_LABELS as $key => $label)
                            @continue($key === \App\Models\LegalOrderSertifikat::STATUS_DIBATALKAN)
                            <option value="{{ $key }}" {{ $filters['status'] === $key ? 'selected' : '' }}>
                                {{ $label }}
                            </option>
                        @endforeach
                        <option value="semua" {{ $filters['status'] === 'semua' ? 'selected' : '' }}>
                            Semua Status
                        </option>
                    </select>
                </div>

                <div>
                    <label class="mb-1 block text-xs font-medium text-gray-600 dark:text-gray-400">Cari No. Order / Blok / Keperluan</label>
                    <input type="text" name="search" value="{{ $filters['search'] }}"
                        placeholder="Contoh: ORD-LGL, G-01, akad..."
                        class="w-full rounded-lg border border-gray-200 bg-gray-50 px-3 py-2 text-sm text-gray-800 outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                </div>

                <div class="flex items-end gap-2">
                    <button type="submit"
                        class="rounded-lg bg-emerald-700 px-4 py-2 text-xs font-semibold text-white transition hover:bg-emerald-800">
                        Terapkan Filter
                    </button>
                    <a href="{{ route('legal.order.index', array_filter(['mode' => $canSwitchPreview ? $filters['mode'] : null, 'ubs_id' => $filters['ubs_id']])) }}"
                        class="rounded-lg border border-gray-200 bg-gray-100 px-4 py-2 text-xs font-semibold text-gray-700 transition hover:bg-gray-200 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300">
                        Reset
                    </a>
                </div>
            </form>
        </div>

        {{-- Table Card --}}
        <div class="overflow-hidden rounded-lg border border-gray-200 bg-white shadow-sm dark:border-gray-800 dark:bg-white/[0.03]">
            <div class="max-h-[640px] overflow-auto" style="max-height: 640px;">
                <table class="min-w-full divide-y divide-gray-200 text-sm dark:divide-gray-800">
                    <thead class="sticky top-0 z-10 bg-[#1b4d3e] text-white">
                        <tr>
                            <th class="whitespace-nowrap px-3.5 py-3 text-center text-xs font-semibold uppercase tracking-wider">No</th>
                            <th class="whitespace-nowrap px-3.5 py-3 text-left text-xs font-semibold uppercase tracking-wider">No. Order</th>
                            <th class="whitespace-nowrap px-3.5 py-3 text-left text-xs font-semibold uppercase tracking-wider">Sertifikat</th>
                            <th class="whitespace-nowrap px-3.5 py-3 text-left text-xs font-semibold uppercase tracking-wider">Nomor HGB / NIBEL</th>
                            <th class="whitespace-nowrap px-3.5 py-3 text-center text-xs font-semibold uppercase tracking-wider">Status Sertip Saat Ini</th>
                            <th class="whitespace-nowrap px-3.5 py-3 text-center text-xs font-semibold uppercase tracking-wider">Target Tanggal</th>
                            <th class="whitespace-nowrap px-3.5 py-3 text-left text-xs font-semibold uppercase tracking-wider">Diajukan Oleh</th>
                            <th class="whitespace-nowrap px-3.5 py-3 text-center text-xs font-semibold uppercase tracking-wider">Status Order</th>
                            <th class="whitespace-nowrap px-3.5 py-3 text-center text-xs font-semibold uppercase tracking-wider">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 bg-white dark:divide-gray-800 dark:bg-transparent">
                        @forelse ($orders as $index => $order)
                            @php
                                $sertif = $order->sertifikat;
                            @endphp
                            <tr class="transition hover:bg-emerald-50/40 dark:hover:bg-white/[0.02]">
                                <td class="whitespace-nowrap px-3.5 py-3 text-center text-xs font-medium text-gray-600 dark:text-gray-400">
                                    {{ $orders->firstItem() + $index }}
                                </td>

                                <td class="whitespace-nowrap px-3.5 py-3 text-xs font-bold text-gray-900 dark:text-white">
                                    @if ($sertif)
                                        <a href="{{ route('legal.order.editSertifikat', array_filter(['order' => $order->id, 'mode' => $isKprMode ? 'kpr' : null])) }}"
                                            title="Lihat Detail Order"
                                            class="text-emerald-800 hover:underline dark:text-emerald-300">
                                            {{ $order->nomor_order }}
                                        </a>
                                    @else
                                        {{ $order->nomor_order }}
                                    @endif
                                    <div class="mt-0.5 text-[11px] font-normal text-gray-500">
                                        {{ $order->created_at?->format('d/m/Y H:i') }}
                                    </div>
                                </td>

                                <td class="whitespace-nowrap px-3.5 py-3 font-semibold text-gray-900 dark:text-white">
                                    {{ $sertif?->nama_sertifikat ?? '-' }}
                                    <span class="ml-1 text-xs font-normal text-gray-500">({{ $order->ubs?->kode_ubs ?? '-' }})</span>
                                </td>

                                <td class="whitespace-nowrap px-3.5 py-3 text-gray-700 dark:text-gray-300">
                                    {{ $sertif?->nomor_hgb_nibel ?: '-' }}
                                </td>

                                <td class="whitespace-nowrap px-3.5 py-3 text-center">
                                    @if ($sertif)
                                        <span class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-semibold {{ $sertifStatusBadge[$sertif->status_sertif] ?? 'bg-gray-100 text-gray-700' }}">
                                            {{ $sertif->status_sertif_label }}
                                        </span>
                                        @if ($sertif->status_tebus_ambil_label)
                                            <div class="mt-0.5 text-[11px] text-gray-500 dark:text-gray-400">
                                                {{ $sertif->status_tebus_ambil_label }}
                                            </div>
                                        @endif
                                    @else
                                        <span class="text-xs text-gray-400">-</span>
                                    @endif
                                </td>

                                <td class="whitespace-nowrap px-3.5 py-3 text-center text-xs text-gray-700 dark:text-gray-300">
                                    {{ $order->target_tanggal?->format('d M Y') ?: '-' }}
                                </td>

                                <td class="whitespace-nowrap px-3.5 py-3 text-xs text-gray-700 dark:text-gray-300">
                                    {{ $order->dimintaOleh?->nama_lengkap ?? '-' }}
                                </td>

                                <td class="whitespace-nowrap px-3.5 py-3 text-center">
                                    <span class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-semibold {{ $orderStatusBadge[$order->status] ?? 'bg-gray-100 text-gray-700' }}">
                                        {{ $order->status_label }}
                                    </span>
                                    @if ($order->isSelesai() && $order->diselesaikan_at)
                                        <div class="mt-0.5 text-[10px] text-gray-500">
                                            {{ $order->diselesaikan_at->format('d/m/Y H:i') }}
                                        </div>
                                    @elseif ($order->isDibatalkan() && $order->dibatalkan_at)
                                        <div class="mt-0.5 text-[10px] text-gray-500">
                                            {{ $order->dibatalkan_at->format('d/m/Y H:i') }}
                                        </div>
                                        @if ($order->alasan_batal)
                                            <div class="mt-0.5 max-w-[180px] truncate text-[10px] text-rose-600 dark:text-rose-400"
                                                title="{{ $order->alasan_batal }}">
                                                Alasan: {{ $order->alasan_batal }}
                                            </div>
                                        @endif
                                    @endif
                                </td>

                                <td class="whitespace-nowrap px-3.5 py-3 text-center">
                                    <div class="flex items-center justify-center gap-1.5">
                                        @if ($sertif)
                                            @can('legal.sertifikat.history')
                                                <a href="{{ route('legal.sertifikat.show', array_filter(['sertifikat' => $sertif->id, 'mode' => $canSwitchPreview && $isKprMode ? 'kpr' : null])) }}"
                                                    title="Detail &amp; Riwayat Sertifikat"
                                                    class="inline-flex items-center gap-1 rounded-md border border-sky-200 bg-sky-50 px-2.5 py-1 text-xs font-semibold text-sky-700 transition hover:bg-sky-100 dark:border-sky-800 dark:bg-sky-900/30 dark:text-sky-300">
                                                    Riwayat
                                                </a>
                                            @endcan
                                        @endif

                                        @if ($order->isAktif())
                                            @can('legal.order-sertifikat.edit-order')
                                                {{-- Edit Order (Keperluan / Target Tanggal) --}}
                                                <button type="button"
                                                    @click="openEditOrderModal({
                                                        id: {{ $order->id }},
                                                        nomor_order: @js($order->nomor_order),
                                                        sertifikat_label: @js(($sertif?->nama_sertifikat ?? '-') . ' (' . ($order->ubs?->kode_ubs ?? '-') . ')'),
                                                        keperluan: @js($order->keperluan),
                                                        target_tanggal: @js($order->target_tanggal?->format('Y-m-d') ?? '')
                                                    })"
                                                    title="Edit Keperluan / Target Tanggal Order"
                                                    aria-label="Edit Order"
                                                    class="inline-flex items-center justify-center rounded-md bg-amber-100 p-1.5 text-amber-800 transition hover:bg-amber-200 dark:bg-amber-900/40 dark:text-amber-300">
                                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125" />
                                                    </svg>
                                                </button>
                                            @endcan

                                            @can('legal.order-sertifikat.cancel')
                                                {{-- Batalkan Order --}}
                                                <form action="{{ route('legal.order.cancel', $order->id) }}" method="POST"
                                                    class="inline cancel-order-form">
                                                    @csrf
                                                    @method('PATCH')
                                                    <input type="hidden" name="alasan_batal" value="">
                                                    <button type="button"
                                                        data-nomor="{{ $order->nomor_order }}"
                                                        data-sertifikat="{{ $sertif?->nama_sertifikat ?? '-' }}"
                                                        title="Batalkan Order"
                                                        aria-label="Batalkan Order"
                                                        class="btn-cancel-order inline-flex items-center justify-center rounded-md bg-rose-100 p-1.5 text-rose-700 transition hover:bg-rose-200 dark:bg-rose-900/40 dark:text-rose-300">
                                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="m9.75 9.75 4.5 4.5m0-4.5-4.5 4.5M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                                                        </svg>
                                                    </button>
                                                </form>
                                            @endcan

                                            @if (!$isKprMode)
                                                @can('legal.order-sertifikat.konfirmasi-proses')
                                                    @if ($order->status === \App\Models\LegalOrderSertifikat::STATUS_MENUNGGU_KONFIRMASI)
                                                        <form action="{{ route('legal.order.process', $order->id) }}" method="POST" class="inline">
                                                            @csrf
                                                            @method('PATCH')
                                                            <button type="submit"
                                                                title="Konfirmasi / Tandai Diproses"
                                                                class="rounded-md bg-sky-600 px-2.5 py-1 text-xs font-semibold text-white transition hover:bg-sky-700">
                                                                Proses
                                                            </button>
                                                        </form>
                                                    @endif

                                                    @if ($sertif && ! $sertif->trashed())
                                                        <a href="{{ route('legal.order.editSertifikat', $order->id) }}"
                                                            title="Lihat Detail Order &amp; Edit Status / Data Sertifikat Terkait"
                                                            class="inline-flex items-center gap-1 rounded-md bg-emerald-700 px-2.5 py-1 text-xs font-semibold text-white transition hover:bg-emerald-800">
                                                            Edit Sertifikat
                                                        </a>
                                                    @endif
                                                @endcan
                                            @endif
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="px-4 py-10 text-center text-sm text-gray-500 dark:text-gray-400">
                                    Tidak ada data order sertifikat pada filter status ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($orders->hasPages())
                <div class="border-t border-gray-200 px-4 py-3 dark:border-gray-800">
                    {{ $orders->links() }}
                </div>
            @endif
        </div>

        {{-- Modal Edit Order (Keperluan & Target Tanggal) --}}
        @can('legal.order-sertifikat.edit-order')
        <div x-show="editOrderModalOpen" x-cloak
            class="fixed inset-0 z-99999 flex items-center justify-center overflow-y-auto bg-gray-900/60 p-4 backdrop-blur-xs"
            @keydown.escape.window="editOrderModalOpen = false">
            <div @click.outside="if (!$event.target.closest('.flatpickr-calendar')) editOrderModalOpen = false"
                class="w-full max-w-lg rounded-2xl border border-gray-200 bg-white shadow-xl dark:border-gray-800 dark:bg-gray-900">
                <div class="flex items-center justify-between border-b border-gray-200 px-6 py-4 dark:border-gray-800">
                    <div>
                        <h3 class="text-lg font-bold text-gray-900 dark:text-white">Edit Detail Order Sertifikat</h3>
                        <p class="text-xs text-gray-500 dark:text-gray-400"
                            x-text="orderForm.nomor_order + ' — ' + orderForm.sertifikat_label"></p>
                    </div>
                    <button type="button" @click="editOrderModalOpen = false"
                        class="rounded-lg p-1.5 text-gray-400 transition hover:bg-gray-100 hover:text-gray-700 dark:hover:bg-gray-800">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <form :action="orderUpdateAction" method="POST" class="p-6 space-y-4">
                    @csrf
                    @method('PUT')

                    <div>
                        <label class="mb-1 block text-xs font-semibold text-gray-700 dark:text-gray-300">
                            Target Tanggal <span class="font-normal text-gray-400">(Opsional)</span>
                        </label>
                        <div class="relative">
                            <div class="pointer-events-none absolute inset-y-0 left-0 z-10 flex items-center pl-3">
                                <svg class="h-4 w-4 text-gray-400" fill="currentColor" viewBox="0 0 20 20">
                                    <path
                                        d="M20 4a2 2 0 0 0-2-2h-2V1a1 1 0 0 0-2 0v1h-3V1a1 1 0 0 0-2 0v1H6V1a1 1 0 0 0-2 0v1H2a2 2 0 0 0-2 2v2h20V4ZM0 18a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V8H0v10Zm5-8h10a1 1 0 0 1 0 2H5a1 1 0 0 1 0-2Z" />
                                </svg>
                            </div>
                            <input type="text" readonly
                                x-init="orderTargetTanggalPicker = flatpickr($el, {
                                    dateFormat: 'd-m-Y',
                                    static: false,
                                    position: 'auto',
                                    disableMobile: true,
                                    onReady: (selectedDates, dateStr, instance) => {
                                        instance.calendarContainer.style.zIndex = '100000';
                                    },
                                    onChange: (selectedDates, dateStr, instance) => {
                                        orderForm.target_tanggal = selectedDates.length ? instance.formatDate(selectedDates[0], 'Y-m-d') : '';
                                    }
                                })"
                                class="w-full cursor-pointer rounded-lg border border-gray-300 bg-white py-2 pr-9 pl-10 text-sm text-gray-800 outline-none transition-all focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                                placeholder="Pilih Target Tanggal">
                            <button type="button" x-show="orderForm.target_tanggal" x-cloak
                                @click="clearOrderTargetTanggal()"
                                title="Hapus target tanggal"
                                class="absolute inset-y-0 right-0 z-10 flex items-center pr-3 text-gray-400 hover:text-rose-500">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                                </svg>
                            </button>
                            <input type="hidden" name="target_tanggal" x-model="orderForm.target_tanggal">
                        </div>
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-semibold text-gray-700 dark:text-gray-300">
                            Keperluan Order <span class="text-rose-500">*</span>
                        </label>
                        <textarea name="keperluan" x-model="orderForm.keperluan" rows="3" required
                            class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-800 outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 dark:border-gray-700 dark:bg-gray-800 dark:text-white"></textarea>
                    </div>

                    <p class="text-[11px] text-gray-500 dark:text-gray-400">
                        Perubahan order otomatis mengirimkan rincian perubahannya ke WhatsApp Staf Legal.
                    </p>

                    <div class="flex items-center justify-end gap-2 border-t border-gray-200 pt-4 dark:border-gray-800">
                        <button type="button" @click="editOrderModalOpen = false"
                            class="rounded-lg border border-gray-200 bg-gray-100 px-4 py-2 text-sm font-medium text-gray-700 transition hover:bg-gray-200 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300">
                            Batal
                        </button>
                        <button type="submit"
                            class="rounded-lg bg-amber-600 px-5 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-amber-700">
                            Simpan Perubahan Order
                        </button>
                    </div>
                </form>
            </div>
        </div>
        @endcan
    </div>
@endsection

@push('scripts')
    <script>
        function legalOrderPage(config) {
            return {
                editOrderModalOpen: false,
                orderTargetTanggalPicker: null,
                orderUpdateAction: '',
                orderForm: {
                    nomor_order: '',
                    sertifikat_label: '',
                    keperluan: '',
                    target_tanggal: ''
                },

                openEditOrderModal(data) {
                    this.orderUpdateAction = `${config.baseOrderUrl}/${data.id}`;
                    this.orderForm = {
                        nomor_order: data.nomor_order,
                        sertifikat_label: data.sertifikat_label,
                        keperluan: data.keperluan || '',
                        target_tanggal: data.target_tanggal || ''
                    };
                    if (this.orderTargetTanggalPicker) {
                        if (data.target_tanggal) {
                            this.orderTargetTanggalPicker.setDate(data.target_tanggal, false, 'Y-m-d');
                        } else {
                            this.orderTargetTanggalPicker.clear();
                        }
                    }
                    this.editOrderModalOpen = true;
                },

                clearOrderTargetTanggal() {
                    this.orderForm.target_tanggal = '';
                    if (this.orderTargetTanggalPicker) {
                        this.orderTargetTanggalPicker.clear();
                    }
                }
            };
        }

        document.addEventListener('DOMContentLoaded', function() {
            document.querySelectorAll('.btn-cancel-order').forEach(function(button) {
                button.addEventListener('click', function() {
                    const form = this.closest('.cancel-order-form');
                    const nomor = this.dataset.nomor || '';
                    const sertifikat = this.dataset.sertifikat || '';

                    Swal.fire({
                        title: `Batalkan Order ${nomor}?`,
                        text: `Order untuk sertifikat "${sertifikat}" akan dibatalkan dan dikirim notifikasi ke WA Staf Legal.`,
                        input: 'textarea',
                        inputLabel: 'Alasan Pembatalan (Opsional)',
                        inputPlaceholder: 'Contoh: Salah pilih blok, jadwal akad mundur...',
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonColor: '#e11d48',
                        cancelButtonColor: '#6b7280',
                        confirmButtonText: 'Ya, Batalkan Order',
                        cancelButtonText: 'Kembali'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            form.querySelector('input[name="alasan_batal"]').value = result.value || '';
                            form.submit();
                        }
                    });
                });
            });
        });
    </script>
@endpush
