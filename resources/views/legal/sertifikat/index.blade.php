@extends('layouts.app')

@section('pageActive', 'Legal-Sertifikat')

@section('content')
    @php
        $jenisLabels = \App\Models\LegalSertifikat::JENIS_LABELS;
        $statusSertifLabels = \App\Models\LegalSertifikat::STATUS_SERTIF_LABELS;
        $penjualanLabels = \App\Models\LegalSertifikat::PENJUALAN_LABELS;
        $tebusLabels = \App\Models\LegalSertifikat::TEBUS_LABELS;
        $pengambilanLabels = \App\Models\LegalSertifikat::PENGAMBILAN_LABELS;

        $statusSertifBadge = [
            'agunan' => 'bg-amber-100 text-amber-800 border-amber-200 dark:bg-amber-900/30 dark:text-amber-300 dark:border-amber-700',
            'ready' => 'bg-emerald-100 text-emerald-800 border-emerald-200 dark:bg-emerald-900/30 dark:text-emerald-300 dark:border-emerald-700',
            'proses_bpn' => 'bg-sky-100 text-sky-800 border-sky-200 dark:bg-sky-900/30 dark:text-sky-300 dark:border-sky-700',
            'belum_proses_bpn' => 'bg-gray-100 text-gray-700 border-gray-200 dark:bg-gray-800 dark:text-gray-300 dark:border-gray-700',
        ];

        $tebusAmbilBadge = [
            'belum_ditebus' => 'bg-rose-100 text-rose-800 border-rose-200 dark:bg-rose-900/30 dark:text-rose-300 dark:border-rose-700',
            'proses_tebus' => 'bg-amber-100 text-amber-800 border-amber-200 dark:bg-amber-900/30 dark:text-amber-300 dark:border-amber-700',
            'sudah_ditebus' => 'bg-emerald-100 text-emerald-800 border-emerald-200 dark:bg-emerald-900/30 dark:text-emerald-300 dark:border-emerald-700',
            'bpn' => 'bg-sky-100 text-sky-800 border-sky-200 dark:bg-sky-900/30 dark:text-sky-300 dark:border-sky-700',
            'sudah_diterima' => 'bg-teal-100 text-teal-800 border-teal-200 dark:bg-teal-900/30 dark:text-teal-300 dark:border-teal-700',
            'belum_diambil' => 'bg-slate-100 text-slate-700 border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700',
            'sudah_diambil' => 'bg-emerald-100 text-emerald-800 border-emerald-200 dark:bg-emerald-900/30 dark:text-emerald-300 dark:border-emerald-700',
        ];

        $defaultUbsCreate = $filters['ubs_id'] ?: ($perumahanList->first()?->id ?? '');
    @endphp

    <div class="w-full max-w-full space-y-5"
        x-init="sidebarToggle = true"
        x-data="legalSertifikatPage({
            defaultUbsId: '{{ $defaultUbsCreate }}',
            storeUrl: '{{ route('legal.sertifikat.store') }}',
            baseUpdateUrl: '{{ url('legal/sertifikat') }}'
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
                            DAFTAR SIRKULASI &amp; POSISI SERTIFIKAT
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
                        Monitoring Posisi Sertifikat (HGB / NIBEL), Status Agunan, Penjualan, dan Status Penebusan / Pengambilan
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    @if ($canSwitchPreview)
                        <div class="inline-flex rounded-lg border border-gray-200 bg-gray-50 p-1 dark:border-gray-700 dark:bg-gray-800">
                            <a href="{{ route('legal.sertifikat.index', ['mode' => 'legal', 'ubs_id' => $filters['ubs_id']]) }}"
                                class="rounded-md px-3 py-1.5 text-xs font-semibold transition {{ !$isKprMode ? 'bg-white text-emerald-800 shadow-sm dark:bg-gray-700 dark:text-white' : 'text-gray-600 hover:text-gray-900 dark:text-gray-400' }}">
                                Mode Legal
                            </a>
                            <a href="{{ route('legal.sertifikat.index', ['mode' => 'kpr', 'ubs_id' => $filters['ubs_id']]) }}"
                                class="rounded-md px-3 py-1.5 text-xs font-semibold transition {{ $isKprMode ? 'bg-white text-indigo-700 shadow-sm dark:bg-gray-700 dark:text-white' : 'text-gray-600 hover:text-gray-900 dark:text-gray-400' }}">
                                Simulasi KPR
                            </a>
                        </div>
                    @endif

                    @can('legal.sertifikat.export')
                        <a href="{{ route('legal.sertifikat.export', array_filter($filters, fn($val) => $val !== '')) }}"
                            class="inline-flex items-center gap-1.5 rounded-lg border border-emerald-200 bg-emerald-50 px-3.5 py-2 text-xs font-semibold text-emerald-800 transition hover:bg-emerald-100 dark:border-emerald-800 dark:bg-emerald-950/30 dark:text-emerald-300">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3" />
                            </svg>
                            Export Excel
                        </a>
                    @endcan

                    @if (!$isKprMode)
                        @can('legal.sertifikat.import')
                            <a href="{{ route('legal.sertifikat.import', ['ubs_id' => $filters['ubs_id']]) }}"
                                class="inline-flex items-center gap-1.5 rounded-lg border border-sky-200 bg-sky-50 px-3.5 py-2 text-xs font-semibold text-sky-800 transition hover:bg-sky-100 dark:border-sky-800 dark:bg-sky-950/30 dark:text-sky-300">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5m-13.5-9L12 3m0 0 4.5 4.5M12 3v13.5" />
                                </svg>
                                Import Excel
                            </a>
                        @endcan

                        @can('legal.sertifikat.aksi-arsip')
                            <a href="{{ route('legal.sertifikat.diarsipkan', ['ubs_id' => $filters['ubs_id']]) }}"
                                title="Lihat sertifikat yang diarsipkan pada perumahan ini ({{ $archivedCount }})"
                                class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-slate-100 px-3 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-200 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m20.25 7.5-.625 10.632a2.25 2.25 0 0 1-2.247 2.118H6.622a2.25 2.25 0 0 1-2.247-2.118L3.75 7.5m8.25 3v6.75m0 0-3-3m3 3 3-3M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125Z" />
                                </svg>
                                <span>Diarsipkan</span>
                                <span class="inline-flex items-center justify-center rounded-full bg-slate-700 px-1.5 py-0.5 text-[10px] font-bold text-white dark:bg-slate-600">
                                    {{ $archivedCount }}
                                </span>
                            </a>
                        @endcan

                        @can('legal.sertifikat.history-delete')
                            @if ($trashedCount > 0)
                                <a href="{{ route('legal.sertifikat.arsip') }}"
                                    class="inline-flex items-center gap-1.5 rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-xs font-semibold text-rose-700 transition hover:bg-rose-100 dark:border-rose-900/50 dark:bg-rose-950/30 dark:text-rose-300">
                                    Riwayat Terhapus ({{ $trashedCount }})
                                </a>
                            @endif
                        @endcan

                        @can('legal.sertifikat.create')
                            <button type="button" @click="openCreateModal()"
                                class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-700 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-800">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                                </svg>
                                Tambah Sertifikat
                            </button>
                        @endcan
                    @endif
                </div>
            </div>

            {{-- Summary Counter Bar --}}
            <div class="mt-4 grid grid-cols-2 gap-2.5 border-t border-gray-100 pt-3.5 sm:grid-cols-3 @can('legal.sertifikat.dashboard') lg:grid-cols-6 @else lg:grid-cols-5 @endcan dark:border-gray-800">
                <a href="{{ route('legal.sertifikat.index', array_merge($filters, ['status_sertif' => ''])) }}"
                    class="rounded-xl border px-3 py-2 transition {{ $filters['status_sertif'] === '' ? 'border-gray-400 bg-gray-50 ring-1 ring-gray-300 dark:border-gray-600 dark:bg-gray-800' : 'border-gray-200 bg-white hover:bg-gray-50 dark:border-gray-800 dark:bg-gray-900/40' }}">
                    <div class="text-[10px] font-medium uppercase tracking-wider text-gray-500 dark:text-gray-400">Total Data</div>
                    <div class="mt-0.5 text-lg font-bold text-gray-900 dark:text-white">{{ number_format($summary['total']) }}</div>
                </a>

                <a href="{{ route('legal.sertifikat.index', array_merge($filters, ['status_sertif' => 'ready'])) }}"
                    class="rounded-xl border px-3 py-2 transition {{ $filters['status_sertif'] === 'ready' ? 'border-emerald-500 bg-emerald-50 ring-1 ring-emerald-400 dark:bg-emerald-900/30' : 'border-emerald-200 bg-emerald-50/40 hover:bg-emerald-50 dark:border-emerald-900/50 dark:bg-emerald-950/20' }}">
                    <div class="text-[10px] font-medium uppercase tracking-wider text-emerald-700 dark:text-emerald-400">Ready</div>
                    <div class="mt-0.5 text-lg font-bold text-emerald-800 dark:text-emerald-300">{{ number_format($summary['ready']) }}</div>
                </a>

                <a href="{{ route('legal.sertifikat.index', array_merge($filters, ['status_sertif' => 'agunan'])) }}"
                    class="rounded-xl border px-3 py-2 transition {{ $filters['status_sertif'] === 'agunan' ? 'border-amber-500 bg-amber-50 ring-1 ring-amber-400 dark:bg-amber-900/30' : 'border-amber-200 bg-amber-50/40 hover:bg-amber-50 dark:border-amber-900/50 dark:bg-amber-950/20' }}">
                    <div class="text-[10px] font-medium uppercase tracking-wider text-amber-700 dark:text-amber-400">Agunan</div>
                    <div class="mt-0.5 text-lg font-bold text-amber-800 dark:text-amber-300">{{ number_format($summary['agunan']) }}</div>
                </a>

                <a href="{{ route('legal.sertifikat.index', array_merge($filters, ['status_sertif' => 'proses_bpn'])) }}"
                    class="rounded-xl border px-3 py-2 transition {{ $filters['status_sertif'] === 'proses_bpn' ? 'border-sky-500 bg-sky-50 ring-1 ring-sky-400 dark:bg-sky-900/30' : 'border-sky-200 bg-sky-50/40 hover:bg-sky-50 dark:border-sky-900/50 dark:bg-sky-950/20' }}">
                    <div class="text-[10px] font-medium uppercase tracking-wider text-sky-700 dark:text-sky-400">Proses BPN</div>
                    <div class="mt-0.5 text-lg font-bold text-sky-800 dark:text-sky-300">{{ number_format($summary['proses_bpn']) }}</div>
                </a>

                <a href="{{ route('legal.sertifikat.index', array_merge($filters, ['status_sertif' => 'belum_proses_bpn'])) }}"
                    class="rounded-xl border px-3 py-2 transition {{ $filters['status_sertif'] === 'belum_proses_bpn' ? 'border-slate-500 bg-slate-100 ring-1 ring-slate-400 dark:bg-slate-800' : 'border-slate-200 bg-slate-50/60 hover:bg-slate-100 dark:border-slate-800 dark:bg-slate-900/30' }}">
                    <div class="text-[10px] font-medium uppercase tracking-wider text-slate-600 dark:text-slate-400">Belum Proses BPN</div>
                    <div class="mt-0.5 text-lg font-bold text-slate-800 dark:text-slate-200">{{ number_format($summary['belum_proses_bpn']) }}</div>
                </a>

                @can('legal.sertifikat.dashboard')
                    <a href="{{ route('legal.sertifikat.dashboard', ['ubs_id' => $filters['ubs_id']]) }}"
                        class="group flex items-center justify-between rounded-xl border border-indigo-200 bg-indigo-50/60 px-3 py-2 transition hover:border-indigo-400 hover:bg-indigo-100/70 dark:border-indigo-800/70 dark:bg-indigo-950/30 dark:hover:bg-indigo-900/40">
                        <div>
                            <div class="text-[10px] font-medium uppercase tracking-wider text-indigo-700 dark:text-indigo-300">Ringkasan</div>
                            <div class="mt-0.5 text-sm font-bold text-indigo-900 dark:text-white">Dashboard</div>
                        </div>
                        <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-indigo-600/10 text-indigo-700 transition group-hover:bg-indigo-600 group-hover:text-white dark:bg-indigo-500/20 dark:text-indigo-300">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 0 1 3 19.875v-6.75ZM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V8.625ZM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V4.125Z" />
                            </svg>
                        </div>
                    </a>
                @endcan
            </div>
        </div>

        {{-- Filter Card --}}
        <div class="rounded-2xl border border-gray-200 bg-white p-4 shadow-sm sm:p-5 dark:border-gray-800 dark:bg-white/[0.03]">
            <form method="GET" action="{{ route('legal.sertifikat.index') }}" class="space-y-3">
                @if ($canSwitchPreview)
                    <input type="hidden" name="mode" value="{{ $filters['mode'] }}">
                @endif
                <input type="hidden" name="per_page" value="{{ $filters['per_page'] }}">

                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:flex lg:items-end lg:gap-3">
                    <div class="lg:min-w-[200px] lg:flex-[1.3]">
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

                    <div class="lg:w-[140px] lg:shrink-0">
                        <label class="mb-1 block text-xs font-medium text-gray-600 dark:text-gray-400">Jenis Sertifikat</label>
                        <select name="jenis_sertifikat"
                            class="w-full rounded-lg border border-gray-200 bg-gray-50 px-3 py-2 text-sm text-gray-800 outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                            <option value="">Semua Jenis</option>
                            @foreach ($jenisLabels as $key => $label)
                                <option value="{{ $key }}" {{ $filters['jenis_sertifikat'] === $key ? 'selected' : '' }}>
                                    {{ $label }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="lg:min-w-[145px] lg:flex-1">
                        <label class="mb-1 block text-xs font-medium text-gray-600 dark:text-gray-400">Status Sertip</label>
                        <select name="status_sertif"
                            class="w-full rounded-lg border border-gray-200 bg-gray-50 px-3 py-2 text-sm text-gray-800 outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                            <option value="">Semua Status</option>
                            @foreach ($statusSertifLabels as $key => $label)
                                <option value="{{ $key }}" {{ $filters['status_sertif'] === $key ? 'selected' : '' }}>
                                    {{ $label }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="lg:min-w-[165px] lg:flex-[1.15]">
                        <label class="mb-1 block text-xs font-medium text-gray-600 dark:text-gray-400">Status Penjualan</label>
                        <select name="status_penjualan"
                            class="w-full rounded-lg border border-gray-200 bg-gray-50 px-3 py-2 text-sm text-gray-800 outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                            <option value="">Semua Penjualan</option>
                            @foreach ($penjualanLabels as $key => $label)
                                <option value="{{ $key }}" {{ $filters['status_penjualan'] === $key ? 'selected' : '' }}>
                                    {{ $label }}
                                </option>
                            @endforeach
                            <option value="kosong" {{ $filters['status_penjualan'] === 'kosong' ? 'selected' : '' }}>
                                Belum Ada / Kosong
                            </option>
                        </select>
                    </div>

                    <div class="lg:min-w-[165px] lg:flex-[1.15]">
                        <label class="mb-1 block text-xs font-medium text-gray-600 dark:text-gray-400">Status Tebus / Ambil</label>
                        <select name="status_tebus_ambil"
                            class="w-full rounded-lg border border-gray-200 bg-gray-50 px-3 py-2 text-sm text-gray-800 outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                            <option value="">Semua Tebus / Ambil</option>
                            <optgroup label="Status Tebus (Agunan / BPN)">
                                @foreach ($tebusLabels as $key => $label)
                                    <option value="tebus:{{ $key }}" {{ $filters['status_tebus_ambil'] === 'tebus:' . $key ? 'selected' : '' }}>
                                        Tebus: {{ $label }}
                                    </option>
                                @endforeach
                            </optgroup>
                            <optgroup label="Status Pengambilan (Ready)">
                                @foreach ($pengambilanLabels as $key => $label)
                                    <option value="ambil:{{ $key }}" {{ $filters['status_tebus_ambil'] === 'ambil:' . $key ? 'selected' : '' }}>
                                        Ambil: {{ $label }}
                                    </option>
                                @endforeach
                            </optgroup>
                            <option value="kosong" {{ $filters['status_tebus_ambil'] === 'kosong' ? 'selected' : '' }}>
                                Belum Ada / Kosong
                            </option>
                        </select>
                    </div>

                    <div class="lg:min-w-[175px] lg:flex-[1.25]">
                        <label class="mb-1 block text-xs font-medium text-gray-600 dark:text-gray-400">Cari Blok / No. HGB / Ket.</label>
                        <input type="text" name="search" value="{{ $filters['search'] }}"
                            placeholder="Contoh: G-01, 1842, BPR..."
                            class="w-full rounded-lg border border-gray-200 bg-gray-50 px-3 py-2 text-sm text-gray-800 outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-2 pt-1">
                    <div class="text-xs text-gray-500 dark:text-gray-400">
                        @if ($isKprMode)
                            <span>* Pada mode KPR, baris sertifikat jenis <strong>Lain-lain</strong> ditampilkan abu-abu (<em>readonly / unavailable</em>) dan hanya bisa dilihat riwayatnya.</span>
                        @else
                            <span>Menampilkan data terbaru setiap sertifikat. Semua perubahan otomatis tercatat ke riwayat permanen.</span>
                        @endif
                    </div>
                    <div class="flex items-center gap-2">
                        <button type="submit"
                            class="rounded-lg bg-emerald-700 px-4 py-2 text-xs font-semibold text-white transition hover:bg-emerald-800">
                            Terapkan Filter
                        </button>
                        <a href="{{ route('legal.sertifikat.index', array_filter(['mode' => $canSwitchPreview ? $filters['mode'] : null, 'ubs_id' => $filters['ubs_id']])) }}"
                            class="rounded-lg border border-gray-200 bg-gray-100 px-4 py-2 text-xs font-semibold text-gray-700 transition hover:bg-gray-200 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300">
                            Reset
                        </a>
                    </div>
                </div>
            </form>
        </div>

        {{-- Table Card --}}
        <div class="overflow-hidden rounded-lg border border-gray-200 bg-white shadow-sm dark:border-gray-800 dark:bg-white/[0.03]">
            <div class="flex flex-col gap-2 border-b border-gray-200 bg-gray-50/70 px-4 py-2.5 sm:flex-row sm:items-center sm:justify-between dark:border-gray-800 dark:bg-gray-900/40">
                <div class="text-xs text-gray-600 dark:text-gray-400">
                    Menampilkan <span class="font-semibold text-gray-900 dark:text-white">{{ $sertifikats->firstItem() ?? 0 }}–{{ $sertifikats->lastItem() ?? 0 }}</span>
                    dari <span class="font-semibold text-gray-900 dark:text-white">{{ number_format($sertifikats->total()) }}</span> data
                </div>

                <form method="GET" action="{{ route('legal.sertifikat.index') }}" class="flex items-center gap-2">
                    @if ($canSwitchPreview)
                        <input type="hidden" name="mode" value="{{ $filters['mode'] }}">
                    @endif
                    <input type="hidden" name="ubs_id" value="{{ $filters['ubs_id'] }}">
                    <input type="hidden" name="jenis_sertifikat" value="{{ $filters['jenis_sertifikat'] }}">
                    <input type="hidden" name="status_sertif" value="{{ $filters['status_sertif'] }}">
                    <input type="hidden" name="status_penjualan" value="{{ $filters['status_penjualan'] }}">
                    <input type="hidden" name="status_tebus_ambil" value="{{ $filters['status_tebus_ambil'] }}">
                    <input type="hidden" name="search" value="{{ $filters['search'] }}">

                    <label for="per_page_select" class="text-xs font-medium text-gray-600 dark:text-gray-400">Tampilkan:</label>
                    <select id="per_page_select" name="per_page" onchange="this.form.submit()"
                        class="rounded-lg border border-gray-200 bg-white py-1.5 pr-8 pl-2.5 text-xs font-semibold text-gray-800 outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                        @foreach (['25' => '25', '50' => '50', '100' => '100', 'semua' => 'Semua'] as $val => $label)
                            <option value="{{ $val }}" {{ $filters['per_page'] === (string) $val ? 'selected' : '' }}>
                                {{ $label }}
                            </option>
                        @endforeach
                    </select>
                </form>
            </div>

            <div class="max-h-[640px] overflow-auto" style="max-height: 640px;">
                <table class="min-w-full divide-y divide-gray-200 text-sm dark:divide-gray-800">
                    <thead class="sticky top-0 z-10 bg-[#1b4d3e] text-white">
                        <tr>
                            <th class="whitespace-nowrap px-3.5 py-3 text-center text-xs font-semibold uppercase tracking-wider">No</th>
                            <th class="whitespace-nowrap px-3.5 py-3 text-center text-xs font-semibold uppercase tracking-wider">Jenis</th>
                            <th class="whitespace-nowrap px-3.5 py-3 text-left text-xs font-semibold uppercase tracking-wider">Blok / Nama Sertifikat</th>
                            <th class="whitespace-nowrap px-3.5 py-3 text-left text-xs font-semibold uppercase tracking-wider">Nomor HGB / NIBEL</th>
                            <th class="whitespace-nowrap px-3.5 py-3 text-center text-xs font-semibold uppercase tracking-wider">Status Sertip</th>
                            <th class="whitespace-nowrap px-3.5 py-3 text-center text-xs font-semibold uppercase tracking-wider">Luas Bidang</th>
                            <th class="whitespace-nowrap px-3.5 py-3 text-left text-xs font-semibold uppercase tracking-wider">Status Penjualan</th>
                            <th class="whitespace-nowrap px-3.5 py-3 text-left text-xs font-semibold uppercase tracking-wider">Keterangan</th>
                            <th class="whitespace-nowrap px-3.5 py-3 text-center text-xs font-semibold uppercase tracking-wider">Status Tebus / Ambil</th>
                            <th class="whitespace-nowrap px-3.5 py-3 text-center text-xs font-semibold uppercase tracking-wider">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 bg-white dark:divide-gray-800 dark:bg-transparent">
                        @forelse ($sertifikats as $index => $item)
                            @php
                                $isUnavailableKpr = $isKprMode && $item->isLainnya();
                                $tebusAmbilKey = $item->status_sertif === 'ready'
                                    ? $item->status_pengambilan
                                    : ($item->status_tebus ?? $item->status_pengambilan);
                                $tebusAmbilLabel = $item->status_tebus_ambil_label;
                            @endphp
                            <tr class="transition {{ $isUnavailableKpr
                                ? 'bg-gray-100/90 text-gray-400 dark:bg-gray-800/60 dark:text-gray-500'
                                : 'hover:bg-emerald-50/40 dark:hover:bg-white/[0.02]' }}">
                                <td class="whitespace-nowrap px-3.5 py-3 text-center text-xs font-medium {{ $isUnavailableKpr ? 'text-gray-400' : 'text-gray-600 dark:text-gray-400' }}">
                                    {{ $sertifikats->firstItem() + $index }}
                                </td>

                                <td class="whitespace-nowrap px-3.5 py-3 text-center">
                                    <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium {{ $isUnavailableKpr
                                        ? 'bg-gray-200 text-gray-500 dark:bg-gray-700 dark:text-gray-400'
                                        : ($item->isBlok()
                                            ? 'bg-blue-50 text-blue-700 dark:bg-blue-900/30 dark:text-blue-300'
                                            : 'bg-purple-50 text-purple-700 dark:bg-purple-900/30 dark:text-purple-300') }}">
                                        {{ $item->jenis_label }}
                                    </span>
                                </td>

                                <td class="whitespace-nowrap px-3.5 py-3 font-semibold {{ $isUnavailableKpr ? 'text-gray-500 dark:text-gray-400' : 'text-gray-900 dark:text-white' }}">
                                    {{ $item->nama_sertifikat }}
                                    @if ($isUnavailableKpr)
                                        <span class="ml-1 inline-flex items-center rounded bg-gray-200 px-1.5 py-0.5 text-[10px] font-medium text-gray-500 dark:bg-gray-700 dark:text-gray-400">
                                            Non-Unit
                                        </span>
                                    @elseif ($item->activeOrder)
                                        <span title="Ada order aktif: {{ $item->activeOrder->nomor_order }} ({{ $item->activeOrder->status_label }})"
                                            class="ml-1 inline-flex items-center rounded-full bg-indigo-100 px-2 py-0.5 text-[10px] font-semibold text-indigo-700 dark:bg-indigo-900/40 dark:text-indigo-300">
                                            Order Aktif
                                        </span>
                                    @endif
                                </td>

                                <td class="whitespace-nowrap px-3.5 py-3 {{ $isUnavailableKpr ? 'text-gray-400' : 'text-gray-700 dark:text-gray-300' }}">
                                    {{ $item->nomor_hgb_nibel ?: '-' }}
                                </td>

                                <td class="whitespace-nowrap px-3.5 py-3 text-center">
                                    <span class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-semibold {{ $isUnavailableKpr
                                        ? 'border-gray-300 bg-gray-200 text-gray-500 dark:border-gray-700 dark:bg-gray-700 dark:text-gray-400'
                                        : ($statusSertifBadge[$item->status_sertif] ?? 'bg-gray-100 text-gray-700') }}">
                                        {{ $item->status_sertif_label }}
                                    </span>
                                </td>

                                <td class="whitespace-nowrap px-3.5 py-3 text-center {{ $isUnavailableKpr ? 'text-gray-400' : 'text-gray-700 dark:text-gray-300' }}">
                                    {{ $item->luas_bidang ?: '-' }}
                                </td>

                                <td class="whitespace-nowrap px-3.5 py-3 {{ $isUnavailableKpr ? 'text-gray-400' : 'text-gray-700 dark:text-gray-300' }}">
                                    {{ $item->status_penjualan_label ?: '-' }}
                                </td>

                                <td class="max-w-xs truncate px-3.5 py-3 {{ $isUnavailableKpr ? 'text-gray-400' : 'text-gray-700 dark:text-gray-300' }}"
                                    title="{{ $item->keterangan }}">
                                    {{ $item->keterangan ?: '-' }}
                                </td>

                                <td class="whitespace-nowrap px-3.5 py-3 text-center">
                                    @if ($tebusAmbilLabel)
                                        <span class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-semibold {{ $isUnavailableKpr
                                            ? 'border-gray-300 bg-gray-200 text-gray-500 dark:border-gray-700 dark:bg-gray-700 dark:text-gray-400'
                                            : ($tebusAmbilBadge[$tebusAmbilKey] ?? 'bg-gray-100 text-gray-700 border-gray-200') }}">
                                            {{ $tebusAmbilLabel }}
                                        </span>
                                    @else
                                        <span class="text-xs text-gray-400">-</span>
                                    @endif
                                </td>

                                <td class="whitespace-nowrap px-3.5 py-3 text-center">
                                    <div class="flex items-center justify-center gap-1.5">
                                        @can('legal.sertifikat.history')
                                            <a href="{{ route('legal.sertifikat.show', array_filter(['sertifikat' => $item->id, 'mode' => $canSwitchPreview && $isKprMode ? 'kpr' : null])) }}"
                                                class="inline-flex items-center gap-1 rounded-md border border-sky-200 bg-sky-50 px-2.5 py-1 text-xs font-semibold text-sky-700 transition hover:bg-sky-100 dark:border-sky-800 dark:bg-sky-900/30 dark:text-sky-300"
                                                title="Lihat detail & riwayat alur sertifikat">
                                                Riwayat ({{ $item->histories_count }})
                                            </a>
                                        @endcan

                                        @if ($item->isBlok())
                                            @can('legal.order-sertifikat.create')
                                                @if ($item->activeOrder)
                                                    <button type="button" disabled
                                                        title="Order ditahan: masih ada order aktif ({{ $item->activeOrder->nomor_order }}). Edit atau batalkan di menu Order Sertifikat."
                                                        class="inline-flex cursor-not-allowed items-center gap-1 rounded-md border border-gray-200 bg-gray-100 px-2.5 py-1 text-xs font-semibold text-gray-400 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-500">
                                                        Order
                                                    </button>
                                                @else
                                                    <button type="button"
                                                        @click="openOrderModal({
                                                            id: {{ $item->id }},
                                                            nama_sertifikat: @js($item->nama_sertifikat),
                                                            kode_ubs: @js($item->ubs?->kode_ubs ?? '-'),
                                                            nomor_hgb_nibel: @js($item->nomor_hgb_nibel ?: '-'),
                                                            status_sertif_label: @js($item->status_sertif_label . ($item->status_tebus_ambil_label ? ' (' . $item->status_tebus_ambil_label . ')' : ''))
                                                        })"
                                                        title="Ajukan Order Sertifikat ke Staf Legal"
                                                        class="inline-flex items-center gap-1 rounded-md bg-indigo-100 px-2.5 py-1 text-xs font-semibold text-indigo-800 transition hover:bg-indigo-200 dark:bg-indigo-900/40 dark:text-indigo-300">
                                                        Order
                                                    </button>
                                                @endif
                                            @endcan
                                        @endif

                                        @if (!$isKprMode)
                                            @can('legal.sertifikat.edit')
                                                <button type="button" @click="openEditModal({{ $item->id }})"
                                                    title="Edit Sertifikat"
                                                    aria-label="Edit Sertifikat"
                                                    class="inline-flex items-center justify-center rounded-md bg-amber-100 p-1.5 text-amber-800 transition hover:bg-amber-200 dark:bg-amber-900/40 dark:text-amber-300 dark:hover:bg-amber-900/60">
                                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0 1 15.75 21H5.25A2.25 2.25 0 0 1 3 18.75V8.25A2.25 2.25 0 0 1 5.25 6H10" />
                                                    </svg>
                                                </button>
                                            @endcan

                                            @can('legal.sertifikat.aksi-arsip')
                                                <form action="{{ route('legal.sertifikat.archive', $item->id) }}" method="POST"
                                                    class="inline archive-sertifikat-form">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button type="button"
                                                        data-nama="{{ $item->nama_sertifikat }}"
                                                        title="Arsipkan Sertifikat"
                                                        aria-label="Arsipkan Sertifikat"
                                                        class="btn-archive-sertifikat inline-flex items-center justify-center rounded-md bg-slate-100 p-1.5 text-slate-700 transition hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700">
                                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="m20.25 7.5-.625 10.632a2.25 2.25 0 0 1-2.247 2.118H6.622a2.25 2.25 0 0 1-2.247-2.118L3.75 7.5m8.25 3v6.75m0 0-3-3m3 3 3-3M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125Z" />
                                                        </svg>
                                                    </button>
                                                </form>
                                            @endcan

                                            @can('legal.sertifikat.delete')
                                                <form action="{{ route('legal.sertifikat.destroy', $item->id) }}" method="POST"
                                                    class="inline delete-sertifikat-form">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="button"
                                                        data-nama="{{ $item->nama_sertifikat }}"
                                                        title="Hapus Sertifikat"
                                                        aria-label="Hapus Sertifikat"
                                                        class="btn-delete-sertifikat inline-flex items-center justify-center rounded-md bg-rose-100 p-1.5 text-rose-700 transition hover:bg-rose-200 dark:bg-rose-900/40 dark:text-rose-300 dark:hover:bg-rose-900/60">
                                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" />
                                                        </svg>
                                                    </button>
                                                </form>
                                            @endcan
                                        @elseif ($isUnavailableKpr)
                                            <span class="rounded-md bg-gray-200 px-2 py-1 text-[11px] font-medium text-gray-500 dark:bg-gray-700 dark:text-gray-400">
                                                Unavailable
                                            </span>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10" class="px-4 py-10 text-center text-sm text-gray-500 dark:text-gray-400">
                                    Belum ada data sertifikat yang sesuai dengan filter saat ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($sertifikats->hasPages())
                <div class="border-t border-gray-200 px-4 py-3 dark:border-gray-800">
                    {{ $sertifikats->links() }}
                </div>
            @endif
        </div>

        {{-- Modal Tambah / Edit Sertifikat (Alpine.js) --}}
        @canany(['legal.sertifikat.create', 'legal.sertifikat.edit'])
        <div x-show="modalOpen" x-cloak
            class="fixed inset-0 z-99999 flex items-center justify-center overflow-y-auto bg-gray-900/60 p-4 backdrop-blur-xs"
            @keydown.escape.window="closeModal()">
            <div @click.outside="closeModal()"
                class="w-full max-w-2xl rounded-2xl border border-gray-200 bg-white shadow-xl dark:border-gray-800 dark:bg-gray-900">
                <div class="flex items-center justify-between border-b border-gray-200 px-6 py-4 dark:border-gray-800">
                    <div>
                        <h3 class="text-lg font-bold text-gray-900 dark:text-white"
                            x-text="isEdit ? 'Update Data Sertifikat' : 'Tambah Data Sertifikat Baru'"></h3>
                        <p class="text-xs text-gray-500 dark:text-gray-400">
                            Setiap penyimpanan otomatis tercatat ke riwayat alur sertifikat.
                        </p>
                    </div>
                    <button type="button" @click="closeModal()"
                        class="rounded-lg p-1.5 text-gray-400 transition hover:bg-gray-100 hover:text-gray-700 dark:hover:bg-gray-800">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <form :action="formAction" method="POST" class="p-6">
                    @csrf
                    <template x-if="isEdit">
                        <input type="hidden" name="_method" value="PUT">
                    </template>

                    <div x-show="loadingEdit" class="py-8 text-center text-sm text-gray-500">
                        Memuat data sertifikat...
                    </div>

                    <div x-show="!loadingEdit">
                        @include('legal.sertifikat.partials.form-fields')
                    </div>

                    <div class="mt-6 flex items-center justify-end gap-2 border-t border-gray-200 pt-4 dark:border-gray-800">
                        <button type="button" @click="closeModal()"
                            class="rounded-lg border border-gray-200 bg-gray-100 px-4 py-2 text-sm font-medium text-gray-700 transition hover:bg-gray-200 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300">
                            Batal
                        </button>
                        <button type="submit" :disabled="loadingEdit"
                            class="rounded-lg bg-emerald-700 px-5 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-800 disabled:opacity-50">
                            <span x-text="isEdit ? 'Simpan Perubahan' : 'Simpan Data'"></span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
        @endcanany

        {{-- Modal Ajukan Order Sertifikat (Alpine.js) --}}
        @can('legal.order-sertifikat.create')
        <div x-show="orderModalOpen" x-cloak
            class="fixed inset-0 z-99999 flex items-center justify-center overflow-y-auto bg-gray-900/60 p-4 backdrop-blur-xs"
            @keydown.escape.window="orderModalOpen = false">
            <div @click.outside="if (!$event.target.closest('.flatpickr-calendar')) orderModalOpen = false"
                class="w-full max-w-lg rounded-2xl border border-gray-200 bg-white shadow-xl dark:border-gray-800 dark:bg-gray-900">
                <div class="flex items-center justify-between border-b border-gray-200 px-6 py-4 dark:border-gray-800">
                    <div>
                        <h3 class="text-lg font-bold text-gray-900 dark:text-white">Ajukan Order Sertifikat</h3>
                        <p class="text-xs text-gray-500 dark:text-gray-400">
                            Pengajuan akan masuk ke menu Order Sertifikat dan mengirim notifikasi WA ke Staf Legal.
                        </p>
                    </div>
                    <button type="button" @click="orderModalOpen = false"
                        class="rounded-lg p-1.5 text-gray-400 transition hover:bg-gray-100 hover:text-gray-700 dark:hover:bg-gray-800">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <form action="{{ route('legal.order.store') }}" method="POST" class="p-6 space-y-4">
                    @csrf
                    <input type="hidden" name="sertifikat_id" :value="orderTarget.id">

                    <div class="rounded-xl border border-indigo-200 bg-indigo-50/50 p-3.5 text-xs dark:border-indigo-900/50 dark:bg-indigo-950/30">
                        <div class="grid grid-cols-1 gap-1.5 sm:grid-cols-2">
                            <div>
                                <span class="text-gray-500 dark:text-gray-400">Sertifikat:</span>
                                <strong class="ml-1 text-gray-900 dark:text-white"
                                    x-text="orderTarget.nama_sertifikat + ' (' + orderTarget.kode_ubs + ')'"></strong>
                            </div>
                            <div>
                                <span class="text-gray-500 dark:text-gray-400">No. HGB / NIBEL:</span>
                                <strong class="ml-1 text-gray-900 dark:text-white" x-text="orderTarget.nomor_hgb_nibel"></strong>
                            </div>
                            <div class="sm:col-span-2">
                                <span class="text-gray-500 dark:text-gray-400">Status Sertip Saat Ini:</span>
                                <strong class="ml-1 text-indigo-800 dark:text-indigo-300" x-text="orderTarget.status_sertif_label"></strong>
                            </div>
                        </div>
                    </div>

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
                                x-init="targetTanggalPicker = flatpickr($el, {
                                    dateFormat: 'd-m-Y',
                                    static: false,
                                    position: 'auto',
                                    disableMobile: true,
                                    onReady: (selectedDates, dateStr, instance) => {
                                        instance.calendarContainer.style.zIndex = '100000';
                                    },
                                    onChange: (selectedDates, dateStr, instance) => {
                                        orderTarget.target_tanggal = selectedDates.length ? instance.formatDate(selectedDates[0], 'Y-m-d') : '';
                                    }
                                })"
                                class="w-full cursor-pointer rounded-lg border border-gray-300 bg-white py-2 pr-9 pl-10 text-sm text-gray-800 outline-none transition-all focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                                placeholder="Pilih Target Tanggal">
                            <button type="button" x-show="orderTarget.target_tanggal" x-cloak
                                @click="clearOrderTargetTanggal()"
                                title="Hapus target tanggal"
                                class="absolute inset-y-0 right-0 z-10 flex items-center pr-3 text-gray-400 hover:text-rose-500">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                                </svg>
                            </button>
                            <input type="hidden" name="target_tanggal" x-model="orderTarget.target_tanggal">
                        </div>
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-semibold text-gray-700 dark:text-gray-300">
                            Keperluan / Keterangan Order <span class="text-rose-500">*</span>
                        </label>
                        <textarea name="keperluan" x-model="orderTarget.keperluan" rows="3" required
                            placeholder="Contoh: Penebusan sertifikat untuk akad KPR konsumen a.n ..."
                            class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-800 outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 dark:border-gray-700 dark:bg-gray-800 dark:text-white"></textarea>
                    </div>

                    <div class="flex items-center justify-end gap-2 border-t border-gray-200 pt-4 dark:border-gray-800">
                        <button type="button" @click="orderModalOpen = false"
                            class="rounded-lg border border-gray-200 bg-gray-100 px-4 py-2 text-sm font-medium text-gray-700 transition hover:bg-gray-200 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300">
                            Batal
                        </button>
                        <button type="submit"
                            class="inline-flex items-center gap-2 rounded-lg bg-indigo-700 px-5 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-800">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 12 3.269 3.125A59.769 59.769 0 0 1 21.485 12 59.768 59.768 0 0 1 3.27 20.875L5.999 12Zm0 0h7.5" />
                            </svg>
                            Kirim Order ke Legal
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
        function legalSertifikatPage(config) {
            return {
                modalOpen: false,
                isEdit: false,
                loadingEdit: false,
                formAction: config.storeUrl,
                orderModalOpen: false,
                targetTanggalPicker: null,
                orderTarget: {
                    id: '',
                    nama_sertifikat: '',
                    kode_ubs: '',
                    nomor_hgb_nibel: '',
                    status_sertif_label: '',
                    target_tanggal: '',
                    keperluan: ''
                },
                form: {
                    ubs_id: config.defaultUbsId || '',
                    jenis_sertifikat: 'blok',
                    nama_sertifikat: '',
                    nomor_hgb_nibel: '',
                    status_sertif: 'agunan',
                    luas_bidang: '',
                    status_penjualan: 'belum_terjual',
                    keterangan: '',
                    status_tebus: 'belum_ditebus',
                    status_pengambilan: ''
                },

                openCreateModal() {
                    this.isEdit = false;
                    this.loadingEdit = false;
                    this.formAction = config.storeUrl;
                    this.form = {
                        ubs_id: config.defaultUbsId || '',
                        jenis_sertifikat: 'blok',
                        nama_sertifikat: '',
                        nomor_hgb_nibel: '',
                        status_sertif: 'agunan',
                        luas_bidang: '',
                        status_penjualan: 'belum_terjual',
                        keterangan: '',
                        status_tebus: 'belum_ditebus',
                        status_pengambilan: ''
                    };
                    this.modalOpen = true;
                },

                async openEditModal(id) {
                    this.isEdit = true;
                    this.loadingEdit = true;
                    this.formAction = `${config.baseUpdateUrl}/${id}`;
                    this.modalOpen = true;

                    try {
                        const response = await fetch(`${config.baseUpdateUrl}/${id}/edit`, {
                            headers: {
                                'Accept': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest'
                            }
                        });

                        if (!response.ok) {
                            throw new Error('Gagal mengambil data sertifikat.');
                        }

                        const data = await response.json();
                        this.form = {
                            ubs_id: String(data.ubs_id || ''),
                            jenis_sertifikat: data.jenis_sertifikat || 'blok',
                            nama_sertifikat: data.nama_sertifikat || '',
                            nomor_hgb_nibel: data.nomor_hgb_nibel || '',
                            status_sertif: data.status_sertif || 'agunan',
                            luas_bidang: data.luas_bidang || '',
                            status_penjualan: data.status_penjualan || '',
                            keterangan: data.keterangan || '',
                            status_tebus: data.status_tebus || '',
                            status_pengambilan: data.status_pengambilan || ''
                        };
                    } catch (err) {
                        this.closeModal();
                        Swal.fire({
                            icon: 'error',
                            title: 'Gagal Memuat Data',
                            text: err.message || 'Terjadi kesalahan saat mengambil data.'
                        });
                    } finally {
                        this.loadingEdit = false;
                    }
                },

                closeModal() {
                    this.modalOpen = false;
                },

                openOrderModal(item) {
                    this.orderTarget = {
                        id: item.id,
                        nama_sertifikat: item.nama_sertifikat,
                        kode_ubs: item.kode_ubs,
                        nomor_hgb_nibel: item.nomor_hgb_nibel || '-',
                        status_sertif_label: item.status_sertif_label,
                        target_tanggal: '',
                        keperluan: ''
                    };
                    if (this.targetTanggalPicker) {
                        this.targetTanggalPicker.clear();
                    }
                    this.orderModalOpen = true;
                },

                clearOrderTargetTanggal() {
                    this.orderTarget.target_tanggal = '';
                    if (this.targetTanggalPicker) {
                        this.targetTanggalPicker.clear();
                    }
                },

                onStatusSertifChange() {
                    if (this.form.status_sertif === 'ready') {
                        this.form.status_tebus = '';
                        if (!this.form.status_pengambilan) {
                            this.form.status_pengambilan = 'belum_diambil';
                        }
                    } else if (this.form.status_sertif === 'agunan') {
                        this.form.status_pengambilan = '';
                        if (!this.form.status_tebus) {
                            this.form.status_tebus = 'belum_ditebus';
                        }
                    } else if (this.form.status_sertif === 'proses_bpn') {
                        this.form.status_pengambilan = '';
                    } else {
                        this.form.status_tebus = '';
                        this.form.status_pengambilan = '';
                    }
                }
            };
        }

        document.addEventListener('DOMContentLoaded', function() {
            document.querySelectorAll('.btn-archive-sertifikat').forEach(function(button) {
                button.addEventListener('click', function() {
                    const form = this.closest('.archive-sertifikat-form');
                    const nama = this.dataset.nama || 'sertifikat ini';

                    Swal.fire({
                        title: 'Arsipkan Sertifikat?',
                        text: `Sertifikat "${nama}" akan dipindahkan ke menu Sertifikat Diarsipkan (tidak tampil di daftar aktif & simulasi KPR) dan dapat dikeluarkan lagi kapan saja.`,
                        icon: 'question',
                        showCancelButton: true,
                        confirmButtonColor: '#334155',
                        cancelButtonColor: '#6b7280',
                        confirmButtonText: 'Ya, Arsipkan',
                        cancelButtonText: 'Batal'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            form.submit();
                        }
                    });
                });
            });

            document.querySelectorAll('.btn-delete-sertifikat').forEach(function(button) {
                button.addEventListener('click', function() {
                    const form = this.closest('.delete-sertifikat-form');
                    const nama = this.dataset.nama || 'sertifikat ini';

                    Swal.fire({
                        title: 'Hapus Master Sertifikat?',
                        text: `Data "${nama}" akan dihapus dari daftar aktif, namun seluruh riwayat perubahan statusnya tetap tersimpan.`,
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonColor: '#e11d48',
                        cancelButtonColor: '#6b7280',
                        confirmButtonText: 'Ya, Hapus',
                        cancelButtonText: 'Batal'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            form.submit();
                        }
                    });
                });
            });
        });
    </script>
@endpush
