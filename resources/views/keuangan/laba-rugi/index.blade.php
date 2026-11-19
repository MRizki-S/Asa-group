@extends('layouts.app')

@section('pageActive', 'LabaRugi')

@section('content')

{{-- select 2 --}}
<link rel="stylesheet"
    href="https://cdn.jsdelivr.net/npm/@ttskch/select2-bootstrap4-theme/dist/select2-bootstrap4.min.css">

<!-- ===== Main Content Start ===== -->
<div class="mx-auto max-w-[--breakpoint-2xl] p-4 md:p-6">

    <!-- Breadcrumb Start -->
    <div x-data="{ pageName: 'Laba Rugi' }">
        @include('partials.breadcrumb')
    </div>
    <!-- Breadcrumb End -->

    {{-- Alert Pesan / Info --}}
    @if(session('info'))
    <div class="flex p-4 mb-4 text-sm text-blue-800 rounded-lg bg-blue-50 dark:bg-gray-800 dark:text-blue-400 border border-blue-200 dark:border-blue-700" role="alert">
        <svg class="shrink-0 inline w-4 h-4 me-3 mt-[2px]" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="currentColor" viewBox="0 0 20 20">
            <path d="M10 .5a9.5 9.5 0 1 0 9.5 9.5A9.51 9.51 0 0 0 10 .5ZM9.5 4a1.5 1.5 0 1 1 0 3 1.5 1.5 0 0 1 0-3ZM12 15H8a1 1 0 0 1 0-2h1v-3H8a1 1 0 0 1 0-2h2a1 1 0 0 1 1 1v4h1a1 1 0 0 1 0 2Z"/>
        </svg>
        <span>{{ session('info') }}</span>
    </div>
    @endif

    <div class="space-y-5 sm:space-y-6">
        <div class="rounded-2xl border border-gray-200 px-5 py-4 sm:px-6 sm:py-5 bg-white dark:border-gray-800 dark:bg-white/[0.03]">

            {{-- FILTER FORM LABA RUGI (SAMA DENGAN NERACA SALDO & BUKU BESAR) --}}
            <form method="GET" action="{{ route('keuangan.labaRugi.index') }}" x-data="{ tipe: '{{ request('tipe', $selectedTipe ?? 'bulan') }}' }"
                class="relative mb-6 p-6 pt-8 bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm">
                <span class="absolute -top-3 left-5 px-3 py-1 text-xs font-semibold uppercase tracking-widest rounded-md bg-white dark:bg-gray-800 text-blue-600 dark:text-blue-400">
                    Filter Laporan
                </span>

                <div class="flex flex-wrap items-end gap-6">
                    {{-- JENIS LAPORAN --}}
                    <div>
                        <label class="block mb-1.5 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">
                            Jenis Laporan
                        </label>

                        <div class="flex items-center gap-6">
                            <label class="flex items-center gap-2 text-sm cursor-pointer">
                                <input type="radio" name="tipe" value="bulan" x-model="tipe"
                                    class="text-blue-600 focus:ring-blue-500"
                                    {{ ($selectedTipe ?? 'bulan') == 'bulan' ? 'checked' : '' }}>
                                Per Bulan
                            </label>

                            <label class="flex items-center gap-2 text-sm cursor-pointer">
                                <input type="radio" name="tipe" value="tahun" x-model="tipe"
                                    class="text-blue-600 focus:ring-blue-500"
                                    {{ ($selectedTipe ?? '') == 'tahun' ? 'checked' : '' }}>
                                Per Tahun
                            </label>
                        </div>
                    </div>

                    {{-- WRAPPER UNTUK TAMPILAN PERIODE / TAHUN --}}
                    <div class="relative min-w-[250px]">

                        {{-- PILIH PERIODE (BULAN) WITH SELECT2 --}}
                        <div x-show="tipe === 'bulan'"
                            x-transition:enter="transition ease-out duration-300 transform"
                            x-transition:enter-start="opacity-0 translate-y-2"
                            x-transition:enter-end="opacity-100 translate-y-0"
                            x-transition:leave="transition ease-in duration-200 transform absolute top-0 left-0 w-full"
                            x-transition:leave-start="opacity-100 translate-y-0"
                            x-transition:leave-end="opacity-0 -translate-y-2">

                            <label class="block mb-1.5 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">
                                Pilih Periode
                            </label>

                            <select name="periode_id" :disabled="tipe !== 'bulan'"
                                class="select2-periode w-full bg-gray-50 border text-gray-900 text-sm rounded-lg p-2.5 dark:bg-gray-700 dark:text-white border-gray-300">
                                <option value="">Pilih Periode...</option>
                                @foreach ($periodes as $periode)
                                <option value="{{ $periode->id }}"
                                    {{ ($selectedPeriodeId ?? '') == $periode->id ? 'selected' : '' }}>
                                    {{ $periode->nama_periode }}
                                </option>
                                @endforeach
                            </select>
                        </div>

                        {{-- PILIH TAHUN --}}
                        <div x-show="tipe === 'tahun'"
                            x-transition:enter="transition ease-out duration-300 transform"
                            x-transition:enter-start="opacity-0 translate-y-2"
                            x-transition:enter-end="opacity-100 translate-y-0"
                            x-transition:leave="transition ease-in duration-200 transform absolute top-0 left-0 w-full"
                            x-transition:leave-start="opacity-100 translate-y-0"
                            x-transition:leave-end="opacity-0 -translate-y-2">

                            <label class="block mb-1.5 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">
                                Pilih Tahun
                            </label>

                            <select name="tahun" :disabled="tipe !== 'tahun'"
                                class="w-full bg-gray-50 border text-gray-900 text-sm rounded-lg p-2.5 dark:bg-gray-700 dark:text-white border-gray-300">
                                <option value="">Pilih Tahun...</option>
                                @for ($i = now()->year; $i >= 2024; $i--)
                                <option value="{{ $i }}" {{ ($selectedTahun ?? '') == $i ? 'selected' : '' }}>
                                    {{ $i }}
                                </option>
                                @endfor
                            </select>
                        </div>

                    </div>

                    <!-- UBS / Hub -->
                    <div class="w-full md:w-48">
                        <label class="block mb-1.5 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">
                            Pilih UBS / Hub
                        </label>

                        <select name="ubs_id" class="w-full bg-gray-50 border text-gray-900 text-sm rounded-lg p-2.5 dark:bg-gray-700 dark:text-white border-gray-300" required>
                            <option value="all" {{ ($selectedUbsId ?? 'all') == 'all' ? 'selected' : '' }}>
                                HUB (Pusat)
                            </option>
                            @foreach ($ubsData as $ubs)
                            <option value="{{ $ubs->id }}" {{ ($selectedUbsId ?? '') == $ubs->id ? 'selected' : '' }}>
                                {{ $ubs->nama_ubs }}
                            </option>
                            @endforeach
                        </select>
                    </div>

                    {{-- BUTTON TAMPILKAN --}}
                    <div>
                        <button type="submit"
                            class="inline-flex items-center px-5 py-2.5 text-sm font-semibold text-white bg-blue-600 rounded-lg hover:bg-blue-700 focus:ring-4 focus:ring-blue-300 transition-all shadow-sm shadow-blue-200 dark:shadow-none">
                            <svg class="w-4 h-4 me-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                            </svg>
                            Tampilkan
                        </button>
                    </div>

                    @can('keuangan.laba-rugi.export')
                    {{-- EXPORT --}}
                    <div class="hidden lg:block w-px h-10 bg-gray-200 dark:bg-gray-700 mx-2"></div>

                    <div class="relative inline-block text-left" x-data="{ open: false }">
                        <button @click="open = !open" @click.away="open = false" type="button"
                            class="inline-flex items-center px-5 py-2.5 text-sm font-semibold text-gray-700 dark:text-gray-200 bg-white dark:bg-gray-800 border border-gray-300 dark:border-gray-600 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition-all shadow-sm">
                            <svg class="w-4 h-4 me-2 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                            </svg>
                            Export
                            <svg class="w-4 h-4 ms-2 transition-transform" :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                            </svg>
                        </button>

                        <div x-show="open" x-transition:enter="transition ease-out duration-100"
                            x-transition:enter-start="transform opacity-0 scale-95"
                            x-transition:enter-end="transform opacity-100 scale-100"
                            class="absolute right-0 z-20 mt-2 w-48 origin-top-right bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl shadow-xl ring-1 ring-black ring-opacity-5 focus:outline-none">
                            <div class="p-1">
                                <a href="{{ route('keuangan.labaRugi.exportPdf', request()->all()) }}" target="_blank"
                                    class="flex items-center w-full px-4 py-3 text-sm text-gray-700 dark:text-gray-300 hover:bg-red-50 dark:hover:bg-red-900/20 hover:text-red-600 dark:hover:text-red-400 rounded-lg transition-colors group">
                                    <svg class="w-5 h-5 me-3 text-gray-400 group-hover:text-red-500" fill="currentColor" viewBox="0 0 20 20">
                                        <path d="M9 2a2 2 0 00-2 2v8a2 2 0 002 2h6a2 2 0 002-2V6.414A2 2 0 0016.414 5L14 2.586A2 2 0 0012.586 2H9z" />
                                        <path d="M3 8a2 2 0 012-2v10h8a2 2 0 01-2 2H5a2 2 0 01-2-2V8z" />
                                    </svg>
                                    Export as PDF
                                </a>
                                <a href="{{ route('keuangan.labaRugi.exportExcel', request()->all()) }}"
                                    class="flex items-center w-full px-4 py-3 text-sm text-gray-700 dark:text-gray-300 hover:bg-green-50 dark:hover:bg-green-900/20 hover:text-green-600 dark:hover:text-green-400 rounded-lg transition-colors group">
                                    <svg class="w-5 h-5 me-3 text-gray-400 group-hover:text-green-500" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M6 2a2 2 0 00-2 2v12a2 2 0 002 2h8a2 2 0 002-2V7.414A2 2 0 0015.414 6L12 2.586A2 2 0 0010.586 2H6zm2 10a1 1 0 10-2 0v3a1 1 0 102 0v-3zm2-3a1 1 0 011 1v5a1 1 0 11-2 0v-5a1 1 0 011-1zm4-1a1 1 0 10-2 0v7a1 1 0 102 0V8z" clip-rule="evenodd" />
                                    </svg>
                                    Export as Excel
                                </a>
                            </div>
                        </div>
                    </div>
                    @endcan
                </div>
            </form>

            @if($hasData)
            {{-- SUMMARY TOOLBAR --}}
            <div class="grid grid-cols-2 md:grid-cols-5 gap-px bg-gray-200 dark:bg-gray-700 border border-gray-200 dark:border-gray-700 rounded-lg overflow-hidden mb-5">
                <div class="bg-white dark:bg-gray-800 p-3">
                    <span class="text-[10px] font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider block">Pendapatan</span>
                    <span class="text-sm font-bold text-gray-900 dark:text-white font-mono mt-0.5 block">
                        Rp {{ number_format($totalPendapatan, 0, ',', '.') }}
                    </span>
                </div>
                <div class="bg-white dark:bg-gray-800 p-3">
                    <span class="text-[10px] font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider block">HPP</span>
                    <span class="text-sm font-bold text-gray-900 dark:text-white font-mono mt-0.5 block">
                        Rp {{ number_format($totalHpp, 0, ',', '.') }}
                    </span>
                </div>
                <div class="bg-white dark:bg-gray-800 p-3">
                    <span class="text-[10px] font-bold text-blue-600 dark:text-blue-400 uppercase tracking-wider block">Laba Kotor</span>
                    <span class="text-sm font-bold text-blue-700 dark:text-blue-300 font-mono mt-0.5 block">
                        Rp {{ number_format($labaKotor, 0, ',', '.') }}
                    </span>
                </div>
                <div class="bg-white dark:bg-gray-800 p-3">
                    <span class="text-[10px] font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider block">Beban Usaha</span>
                    <span class="text-sm font-bold text-gray-900 dark:text-white font-mono mt-0.5 block">
                        Rp {{ number_format($totalBeban, 0, ',', '.') }}
                    </span>
                </div>
                <div class="bg-white dark:bg-gray-800 p-3 col-span-2 md:col-span-1 border-t md:border-t-0 border-gray-200 dark:border-gray-700">
                    <span class="text-[10px] font-bold {{ $labaBersih >= 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-red-600 dark:text-red-400' }} uppercase tracking-wider block">
                        {{ $labaBersih >= 0 ? 'Laba Bersih' : 'Rugi Bersih' }}
                    </span>
                    <span class="text-sm font-black {{ $labaBersih >= 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-red-600 dark:text-red-400' }} font-mono mt-0.5 block">
                        Rp {{ number_format($labaBersih, 0, ',', '.') }}
                    </span>
                </div>
            </div>

            <!-- LAPORAN LABA RUGI FORMAL TABULAR -->
            <div class="border border-gray-200 dark:border-gray-700 rounded-xl bg-white dark:bg-gray-900 overflow-hidden shadow-sm">
                
                {{-- Header Laporan Resmi --}}
                <div class="p-4 border-b border-gray-200 dark:border-gray-700 text-center bg-gray-50/70 dark:bg-gray-800/60">
                    <h1 class="text-xs font-bold tracking-widest text-gray-500 dark:text-gray-400 uppercase">
                        ABM GROUP
                    </h1>
                    <h2 class="text-base font-extrabold text-gray-900 dark:text-white uppercase tracking-wider mt-0.5">
                        LAPORAN LABA RUGI
                    </h2>
                    <p class="text-xs text-gray-600 dark:text-gray-300 mt-1">
                        <span class="font-semibold">{{ $ubsName }}</span>
                        <span class="mx-1.5 text-gray-400">|</span>
                        <span>Periode: <strong>{{ $labelPeriode }}</strong></span>
                        @if($tanggalMulai && $tanggalSelesai)
                        <span class="text-gray-500 dark:text-gray-400">
                            ({{ \Carbon\Carbon::parse($tanggalMulai)->translatedFormat('d M Y') }} - {{ \Carbon\Carbon::parse($tanggalSelesai)->translatedFormat('d M Y') }})
                        </span>
                        @endif
                    </p>
                </div>

                {{-- Tabel Finansial Padat & Rapi --}}
                <div class="p-4 sm:p-6 text-xs text-gray-800 dark:text-gray-200">
                    <table class="w-full border-collapse">
                        <thead>
                            <tr class="border-b-2 border-gray-800 dark:border-gray-200 text-gray-600 dark:text-gray-400 uppercase text-[10px] tracking-wider">
                                <th class="text-left py-1.5 w-24">Kode Akun</th>
                                <th class="text-left py-1.5">Nama Akun</th>
                                <th class="text-right py-1.5 w-36 sm:w-44">Jumlah (Rp)</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800/60">
                            
                            {{-- A. PENDAPATAN --}}
                            <tr class="bg-gray-100 dark:bg-gray-800/60 border-t-2 border-b border-gray-300 dark:border-gray-600">
                                <td colspan="3" class="py-2 font-bold uppercase tracking-wider text-gray-900 dark:text-white text-xs">
                                    A. Pendapatan
                                </td>
                            </tr>

                            {{-- 1. Penjualan Rumah --}}
                            <tr class="font-semibold text-gray-700 dark:text-gray-300 bg-gray-50/30">
                                <td colspan="2" class="pt-2 pb-1 pl-3 text-[11px] uppercase tracking-wider">
                                    1. Penjualan Rumah
                                </td>
                                <td class="pt-2 pb-1 text-right font-mono text-[11px] font-semibold"></td>
                            </tr>
                            @forelse($penjualanRumahRows as $item)
                            <tr class="hover:bg-gray-50/50 dark:hover:bg-gray-800/30">
                                <td class="py-0.5 font-mono text-[10px] text-gray-400 dark:text-gray-500 pl-6">{{ $item->kode_akun }}</td>
                                <td class="py-0.5 pl-4 text-gray-700 dark:text-gray-300">{{ $item->nama_akun }}</td>
                                <td class="py-0.5 text-right font-mono text-gray-900 dark:text-white">
                                    {{ number_format($item->nominal, 0, ',', '.') }}
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="3" class="py-0.5 text-gray-400 italic pl-6 text-[11px]">Tidak ada transaksi penjualan rumah</td>
                            </tr>
                            @endforelse
                            <tr class="font-semibold text-gray-800 dark:text-gray-200 bg-gray-50/20">
                                <td colspan="2" class="py-1 text-[11px] pl-6 italic">Total Penjualan Rumah</td>
                                <td class="py-1 text-right font-mono text-[11px] font-bold text-gray-900 dark:text-white">
                                    {{ number_format($totalPenjualanRumah, 0, ',', '.') }}
                                </td>
                            </tr>

                            {{-- 2. Pendapatan Iuran EM --}}
                            <tr class="font-semibold text-gray-700 dark:text-gray-300 bg-gray-50/30">
                                <td colspan="2" class="pt-2 pb-1 pl-3 text-[11px] uppercase tracking-wider">
                                    2. Pendapatan Iuran EM
                                </td>
                                <td class="pt-2 pb-1 text-right font-mono text-[11px] font-bold text-gray-900 dark:text-white">
                                    {{ number_format($totalPendapatanEm, 0, ',', '.') }}
                                </td>
                            </tr>
                            @foreach($pendapatanEmRows as $item)
                            <tr class="hover:bg-gray-50/50 dark:hover:bg-gray-800/30">
                                <td class="py-0.5 font-mono text-[10px] text-gray-400 dark:text-gray-500 pl-6">{{ $item->kode_akun }}</td>
                                <td class="py-0.5 pl-4 text-gray-700 dark:text-gray-300">{{ $item->nama_akun }}</td>
                                <td class="py-0.5 text-right font-mono text-gray-900 dark:text-white">
                                    {{ number_format($item->nominal, 0, ',', '.') }}
                                </td>
                            </tr>
                            @endforeach

                            {{-- 3. Pendapatan Lain-lain --}}
                            <tr class="font-semibold text-gray-700 dark:text-gray-300 bg-gray-50/30">
                                <td colspan="2" class="pt-2 pb-1 pl-3 text-[11px] uppercase tracking-wider">
                                    3. Pendapatan Lain-lain
                                </td>
                                <td class="pt-2 pb-1 text-right font-mono text-[11px] font-semibold"></td>
                            </tr>
                            @forelse($pendapatanLainRows as $item)
                            <tr class="hover:bg-gray-50/50 dark:hover:bg-gray-800/30">
                                <td class="py-0.5 font-mono text-[10px] text-gray-400 dark:text-gray-500 pl-6">{{ $item->kode_akun }}</td>
                                <td class="py-0.5 pl-4 text-gray-700 dark:text-gray-300">{{ $item->nama_akun }}</td>
                                <td class="py-0.5 text-right font-mono text-gray-900 dark:text-white">
                                    {{ number_format($item->nominal, 0, ',', '.') }}
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="3" class="py-0.5 text-gray-400 italic pl-6 text-[11px]">Tidak ada pendapatan lain-lain</td>
                            </tr>
                            @endforelse
                            <tr class="font-semibold text-gray-800 dark:text-gray-200 bg-gray-50/20">
                                <td colspan="2" class="py-1 text-[11px] pl-6 italic">Total Pendapatan Lain-lain</td>
                                <td class="py-1 text-right font-mono text-[11px] font-bold text-gray-900 dark:text-white">
                                    {{ number_format($totalPendapatanLain, 0, ',', '.') }}
                                </td>
                            </tr>

                            {{-- TOTAL PENDAPATAN (A) --}}
                            <tr class="border-t-2 border-b-2 border-gray-400 dark:border-gray-500 font-extrabold bg-blue-50/40 dark:bg-blue-900/10">
                                <td colspan="2" class="py-2 uppercase text-gray-900 dark:text-white pl-2">
                                    TOTAL PENDAPATAN
                                </td>
                                <td class="py-2 text-right font-mono text-sm font-black text-gray-900 dark:text-white">
                                    Rp {{ number_format($totalPendapatan, 0, ',', '.') }}
                                </td>
                            </tr>

                            {{-- SPACER ROW --}}
                            <tr><td colspan="3" class="py-1.5"></td></tr>

                            {{-- B. HPP --}}
                            <tr class="bg-gray-100 dark:bg-gray-800/60 border-t-2 border-b border-gray-300 dark:border-gray-600">
                                <td colspan="3" class="py-2 font-bold uppercase tracking-wider text-gray-900 dark:text-white text-xs">
                                    B. Harga Pokok Penjualan (HPP)
                                </td>
                            </tr>
                            {{-- 1. HPP TANAH --}}
                            <tr class="font-semibold text-gray-700 dark:text-gray-300 bg-gray-50/30">
                                <td colspan="2" class="py-1.5 pl-3 text-[11px] uppercase tracking-wider">
                                    1. HPP TANAH
                                </td>
                                <td class="py-1.5 text-right font-mono text-[11px] font-bold text-gray-900 dark:text-white">
                                    {{ number_format($totalHppTanah, 0, ',', '.') }}
                                </td>
                            </tr>
                            @foreach($hppTanahRows as $item)
                            <tr class="hover:bg-gray-50/50 dark:hover:bg-gray-800/30">
                                <td class="py-0.5 font-mono text-[10px] text-gray-400 dark:text-gray-500 pl-6">{{ $item->kode_akun }}</td>
                                <td class="py-0.5 pl-4 text-gray-700 dark:text-gray-300">{{ $item->nama_akun }}</td>
                                <td class="py-0.5 text-right font-mono text-gray-900 dark:text-white">
                                    {{ number_format($item->nominal, 0, ',', '.') }}
                                </td>
                            </tr>
                            @endforeach

                            {{-- 2. HPP RUMAH --}}
                            <tr class="font-semibold text-gray-700 dark:text-gray-300 bg-gray-50/30">
                                <td colspan="2" class="py-1.5 pl-3 text-[11px] uppercase tracking-wider">
                                    2. HPP RUMAH
                                </td>
                                <td class="py-1.5 text-right font-mono text-[11px] font-bold text-gray-900 dark:text-white">
                                    {{ number_format($totalHppRumah, 0, ',', '.') }}
                                </td>
                            </tr>
                            @foreach($hppRumahRows as $item)
                            <tr class="hover:bg-gray-50/50 dark:hover:bg-gray-800/30">
                                <td class="py-0.5 font-mono text-[10px] text-gray-400 dark:text-gray-500 pl-6">{{ $item->kode_akun }}</td>
                                <td class="py-0.5 pl-4 text-gray-700 dark:text-gray-300">{{ $item->nama_akun }}</td>
                                <td class="py-0.5 text-right font-mono text-gray-900 dark:text-white">
                                    {{ number_format($item->nominal, 0, ',', '.') }}
                                </td>
                            </tr>
                            @endforeach

                            {{-- TOTAL HPP (B) --}}
                            <tr class="border-t-2 border-b-2 border-gray-400 dark:border-gray-500 font-extrabold bg-blue-50/40 dark:bg-blue-900/10">
                                <td colspan="2" class="py-2 uppercase text-gray-900 dark:text-white pl-2">
                                    TOTAL HARGA POKOK PENJUALAN
                                </td>
                                <td class="py-2 text-right font-mono text-sm font-black text-gray-900 dark:text-white">
                                    ({{ number_format($totalHpp, 0, ',', '.') }})
                                </td>
                            </tr>

                            {{-- BARIS TEGAS: LABA KOTOR --}}
                            <tr class="border-t-2 border-b-2 border-blue-600 bg-blue-50 dark:bg-blue-900/30 font-black text-blue-900 dark:text-blue-200">
                                <td colspan="2" class="py-2.5 uppercase tracking-wide text-xs">
                                    LABA KOTOR (GROSS PROFIT)
                                </td>
                                <td class="py-2.5 text-right font-mono text-base font-black">
                                    Rp {{ number_format($labaKotor, 0, ',', '.') }}
                                </td>
                            </tr>

                            {{-- SPACER ROW --}}
                            <tr><td colspan="3" class="py-1.5"></td></tr>

                            {{-- C. BIAYA (1-17) --}}
                            <tr class="bg-gray-100 dark:bg-gray-800/60 border-t-2 border-b border-gray-300 dark:border-gray-600">
                                <td colspan="3" class="py-2 font-bold uppercase tracking-wider text-gray-900 dark:text-white text-xs">
                                    C. Biaya Operasional & Usaha
                                </td>
                            </tr>
                            @forelse($biayaSections as $sec)
                            {{-- Header Pos Biaya --}}
                            <tr class="font-semibold text-gray-800 dark:text-gray-200 bg-gray-50/40 dark:bg-gray-800/20 border-t border-gray-100 dark:border-gray-800">
                                <td colspan="2" class="pt-2 pb-1 pl-3 text-[11px] uppercase tracking-wider">
                                    {{ $sec->no }}. {{ $sec->nama }}
                                </td>
                                <td class="pt-2 pb-1 text-right font-mono text-[11px] font-bold text-gray-900 dark:text-white">
                                    {{ number_format($sec->subtotal, 0, ',', '.') }}
                                </td>
                            </tr>
                            {{-- Rincian Akun --}}
                            @foreach($sec->accounts as $acc)
                            <tr class="hover:bg-gray-50/50 dark:hover:bg-gray-800/30">
                                <td class="py-0.5 font-mono text-[10px] text-gray-400 dark:text-gray-500 pl-6">{{ $acc->kode_akun }}</td>
                                <td class="py-0.5 pl-4 text-gray-700 dark:text-gray-300">{{ $acc->nama_akun }}</td>
                                <td class="py-0.5 text-right font-mono text-gray-600 dark:text-gray-400">
                                    {{ number_format($acc->nominal, 0, ',', '.') }}
                                </td>
                            </tr>
                            @endforeach
                            @empty
                            <tr>
                                <td colspan="3" class="py-1 text-gray-400 italic pl-4">Tidak ada biaya operasional</td>
                            </tr>
                            @endforelse

                            {{-- TOTAL BIAYA (C) --}}
                            <tr class="border-t-2 border-b-2 border-gray-400 dark:border-gray-500 font-extrabold bg-blue-50/40 dark:bg-blue-900/10">
                                <td colspan="2" class="py-2 uppercase text-gray-900 dark:text-white pl-2">
                                    TOTAL BIAYA
                                </td>
                                <td class="py-2 text-right font-mono text-sm font-black text-gray-900 dark:text-white">
                                    ({{ number_format($totalBiaya, 0, ',', '.') }})
                                </td>
                            </tr>

                            {{-- SPACER ROW --}}
                            <tr><td colspan="3" class="py-2"></td></tr>

                            {{-- BARIS FINISH FORMAL AKUNTANSI: LABA BERSIH (DOUBLE BOTTOM LINE) --}}
                            <tr class="border-t-2 border-gray-800 dark:border-gray-200 border-b-4 border-double border-gray-800 dark:border-gray-200 bg-gray-50 dark:bg-gray-800/80 font-black text-gray-900 dark:text-white">
                                <td colspan="2" class="py-2.5 uppercase tracking-wider text-xs sm:text-sm">
                                    {{ $labaBersih >= 0 ? 'LABA BERSIH PERIODE BERJALAN' : 'RUGI BERSIH PERIODE BERJALAN' }}
                                </td>
                                <td class="py-2.5 text-right font-mono text-sm sm:text-base font-black {{ $labaBersih >= 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-red-600 dark:text-red-400' }}">
                                    Rp {{ number_format($labaBersih, 0, ',', '.') }}
                                </td>
                            </tr>

                        </tbody>
                    </table>
                </div>

            </div>
            @else
            {{-- EMPTY STATE --}}
            <div class="border border-gray-200 dark:border-gray-700 p-8 text-center bg-white dark:bg-gray-900 rounded-lg">
                <p class="text-sm font-semibold text-gray-700 dark:text-gray-300">Pilih Periode & Tampilkan Laporan</p>
                <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">
                    Silakan tentukan jenis laporan dan entitas UBS di atas, kemudian klik <strong>Tampilkan</strong>.
                </p>
            </div>
            @endif

        </div>
    </div>
</div>
<!-- ===== Main Content End ===== -->

<script>
    $(document).ready(function() {
        $('.select2-periode').select2({
            placeholder: "Pilih Periode",
            theme: 'bootstrap4',
            allowClear: true,
            width: '100%'
        });
    });
</script>

@endsection
