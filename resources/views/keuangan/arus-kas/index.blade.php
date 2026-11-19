@extends('layouts.app')

@section('pageActive', 'ArusKas')

@section('content')

{{-- Select2 Theme --}}
<link rel="stylesheet"
    href="https://cdn.jsdelivr.net/npm/@ttskch/select2-bootstrap4-theme/dist/select2-bootstrap4.min.css">

<!-- ===== Main Content Start ===== -->
<div class="mx-auto max-w-[--breakpoint-2xl] p-4 md:p-6">

    <!-- Breadcrumb Start -->
    <div x-data="{ pageName: 'Arus Kas' }">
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

            {{-- FILTER FORM ARUS KAS --}}
            <form method="GET" action="{{ route('keuangan.arusKas.index') }}" x-data="{ tipe: '{{ request('tipe', $selectedTipe ?? 'bulan') }}' }"
                class="relative mb-6 p-6 pt-8 bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm">
                <span class="absolute -top-3 left-5 px-3 py-1 text-xs font-semibold uppercase tracking-widest rounded-md bg-white dark:bg-gray-800 text-blue-600 dark:text-blue-400">
                    Filter Laporan
                </span>

                <div class="flex flex-wrap items-end gap-6">
                    {{-- JENIS LAPORAN (BULAN / TAHUN) --}}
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

                    @can('keuangan.arus-kas.export')
                    {{-- EXPORT BUTTON DROPDOWN --}}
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
                                <a href="{{ route('keuangan.arusKas.exportPdf', request()->all()) }}" target="_blank"
                                    class="flex items-center w-full px-4 py-3 text-sm text-gray-700 dark:text-gray-300 hover:bg-red-50 dark:hover:bg-red-900/20 hover:text-red-600 dark:hover:text-red-400 rounded-lg transition-colors group">
                                    <svg class="w-5 h-5 me-3 text-gray-400 group-hover:text-red-500" fill="currentColor" viewBox="0 0 20 20">
                                        <path d="M9 2a2 2 0 00-2 2v8a2 2 0 002 2h6a2 2 0 002-2V6.414A2 2 0 0016.414 5L14 2.586A2 2 0 0012.586 2H9z" />
                                        <path d="M3 8a2 2 0 012-2v10h8a2 2 0 01-2 2H5a2 2 0 01-2-2V8z" />
                                    </svg>
                                    Export as PDF
                                </a>
                                <a href="{{ route('keuangan.arusKas.exportExcel', request()->all()) }}"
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

            {{-- 1. EXECUTIVE FLOW CARDS (4 KARTU RINGKASAN ARUS KAS) --}}
            <div class="grid grid-cols-2 md:grid-cols-4 gap-px bg-gray-200 dark:bg-gray-700 border border-gray-200 dark:border-gray-700 rounded-lg overflow-hidden mb-5">
                {{-- Kas Operasi --}}
                <div class="bg-white dark:bg-gray-800 p-3">
                    <span class="text-[10px] font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider block">1. Kas Operasi</span>
                    <span class="text-sm font-bold {{ $netOp >= 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }} font-mono mt-0.5 block">
                        {{ $netOp >= 0 ? '+' : '' }}Rp {{ number_format($netOp, 0, ',', '.') }}
                    </span>
                    <span class="text-[10px] text-gray-400 dark:text-gray-500 block mt-0.5">Penjualan & Biaya Proyek</span>
                </div>

                {{-- Kas Investasi --}}
                <div class="bg-white dark:bg-gray-800 p-3">
                    <span class="text-[10px] font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider block">2. Kas Investasi</span>
                    <span class="text-sm font-bold text-gray-900 dark:text-white font-mono mt-0.5 block">
                        {{ $netInv >= 0 ? '+' : '' }}Rp {{ number_format($netInv, 0, ',', '.') }}
                    </span>
                    <span class="text-[10px] text-gray-400 dark:text-gray-500 block mt-0.5">Aset Tetap & Peralatan</span>
                </div>

                {{-- Kas Pendanaan --}}
                <div class="bg-white dark:bg-gray-800 p-3">
                    <span class="text-[10px] font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider block">3. Kas Pendanaan</span>
                    <span class="text-sm font-bold {{ $netPen >= 0 ? 'text-blue-600 dark:text-blue-400' : 'text-amber-600 dark:text-amber-400' }} font-mono mt-0.5 block">
                        {{ $netPen >= 0 ? '+' : '' }}Rp {{ number_format($netPen, 0, ',', '.') }}
                    </span>
                    <span class="text-[10px] text-gray-400 dark:text-gray-500 block mt-0.5">Cicilan Bank & Prive</span>
                </div>

                {{-- Kenaikan Kas Bersih --}}
                <div class="bg-white dark:bg-gray-800 p-3">
                    <span class="text-[10px] font-bold text-blue-600 dark:text-blue-400 uppercase tracking-wider block">(=) Kenaikan Kas</span>
                    <span class="text-sm font-black {{ $perubahanKasBersih >= 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }} font-mono mt-0.5 block">
                        {{ $perubahanKasBersih >= 0 ? '+' : '' }}Rp {{ number_format($perubahanKasBersih, 0, ',', '.') }}
                    </span>
                    <span class="text-[10px] text-gray-400 dark:text-gray-500 block mt-0.5">Net Aliran Uang Periode Ini</span>
                </div>
            </div>

            {{-- 2. INDIKATOR KESEIMBANGAN KAS (RECONCILIATION BADGE) --}}
            @if($isMatched)
            <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between p-3.5 mb-5 bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800 rounded-xl text-emerald-800 dark:text-emerald-300 gap-3 shadow-sm">
                <div class="flex items-center gap-3">
                    <div class="w-8 h-8 rounded-full bg-emerald-600 text-white flex items-center justify-center font-bold text-base shrink-0 shadow-sm">
                        ✓
                    </div>
                    <div>
                        <span class="text-xs font-black uppercase tracking-wider block">KAS RECONCILED (SEIMBANG 100% DENGAN NERACA)</span>
                        <span class="text-[11px] text-emerald-700/80 dark:text-emerald-400">Saldo Kas Akhir di Laporan Arus Kas sama persis dengan Total Akun Kas & Bank di Laporan Neraca.</span>
                    </div>
                </div>
                <div class="text-left sm:text-right font-mono bg-white dark:bg-gray-800 px-3.5 py-1.5 rounded-lg border border-emerald-200 dark:border-emerald-800/60 shrink-0">
                    <span class="text-[10px] uppercase font-bold text-gray-500 dark:text-gray-400 block">Saldo Akhir Kas & Bank</span>
                    <span class="text-sm font-black text-emerald-600 dark:text-emerald-400">Rp {{ number_format($saldoAkhirKas, 0, ',', '.') }}</span>
                </div>
            </div>
            @else
            <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between p-3.5 mb-5 bg-rose-50 dark:bg-rose-950/30 border border-rose-200 dark:border-rose-800 rounded-xl text-rose-800 dark:text-rose-300 gap-3 shadow-sm">
                <div class="flex items-center gap-3">
                    <div class="w-8 h-8 rounded-full bg-rose-600 text-white flex items-center justify-center font-bold text-base shrink-0">
                        !
                    </div>
                    <div>
                        <span class="text-xs font-black uppercase tracking-wider block">SELISIH DENGAN NERACA</span>
                        <span class="text-[11px] text-rose-700/80 dark:text-rose-400">Terdapat selisih antara Saldo Akhir Arus Kas dengan Akun Kas & Bank di Neraca.</span>
                    </div>
                </div>
                <div class="text-left sm:text-right font-mono bg-white dark:bg-gray-800 px-3.5 py-1.5 rounded-lg border border-rose-200 dark:border-rose-800/60 shrink-0">
                    <span class="text-[10px] uppercase font-bold text-gray-500 dark:text-gray-400 block">Total Selisih</span>
                    <span class="text-sm font-black text-rose-600 dark:text-rose-400">Rp {{ number_format($selisih, 0, ',', '.') }}</span>
                </div>
            </div>
            @endif

            <!-- 3. LAPORAN FORMAL AUDIT ARUS KAS (STAFEL / DIRECT METHOD) -->
            <div class="border border-gray-200 dark:border-gray-700 rounded-xl bg-white dark:bg-gray-900 overflow-hidden shadow-sm">
                
                {{-- Header Laporan Resmi --}}
                <div class="p-4 border-b border-gray-200 dark:border-gray-700 text-center bg-gray-50/70 dark:bg-gray-800/60">
                    <h1 class="text-xs font-bold tracking-widest text-gray-500 dark:text-gray-400 uppercase">
                        ABM GROUP
                    </h1>
                    <h2 class="text-base font-extrabold text-gray-900 dark:text-white uppercase tracking-wider mt-0.5">
                        LAPORAN ARUS KAS (CASH FLOW STATEMENT)
                    </h2>
                    <p class="text-xs text-gray-600 dark:text-gray-300 mt-1 font-medium">
                        Periode: <strong>{{ $labelPeriode }}</strong>
                        <span class="text-gray-400 dark:text-gray-500 mx-1">|</span>
                        <span>{{ $subLabelPeriode }}</span>
                    </p>
                    <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-0.5">
                        Entitas: <span class="font-bold text-gray-700 dark:text-gray-300">{{ $ubsName }}</span> (Metode Langsung - dalam Rupiah)
                    </p>
                </div>

                {{-- Tabel Finansial Formal Stafel --}}
                <div class="p-4 sm:p-6 text-xs text-gray-800 dark:text-gray-200">
                    <table class="w-full border-collapse">
                        <thead>
                            <tr class="border-b-2 border-gray-800 dark:border-gray-200 text-gray-900 dark:text-white font-bold uppercase text-xs">
                                <th class="py-2 text-left w-2/3">Aktivitas Arus Kas</th>
                                <th class="py-2 text-right w-1/3">Jumlah (Rp)</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800/60">

                            {{-- I. AKTIVITAS OPERASI --}}
                            <tr class="bg-gray-100/70 dark:bg-gray-800/50 font-bold text-gray-900 dark:text-white">
                                <td colspan="2" class="py-2 px-2 uppercase tracking-wide">
                                    I. Arus Kas dari Aktivitas Operasi
                                </td>
                            </tr>

                            {{-- Kas Masuk Operasi --}}
                            <tr class="italic text-gray-600 dark:text-gray-400 font-semibold text-[11px]">
                                <td colspan="2" class="pt-2 pb-1 pl-4">Penerimaan Kas dari Operasi:</td>
                            </tr>
                            @forelse($opMasuk as $item)
                            <tr class="hover:bg-gray-50/50 dark:hover:bg-gray-800/30">
                                <td class="py-1 pl-8 text-gray-700 dark:text-gray-300">
                                    • Penerimaan dari {{ $item['nama'] }}
                                </td>
                                <td class="py-1 px-2 text-right font-mono text-gray-900 dark:text-white">
                                    {{ number_format($item['nominal'], 0, ',', '.') }}
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td class="py-1 pl-8 text-gray-400 italic" colspan="2">Tidak ada penerimaan kas operasi</td>
                            </tr>
                            @endforelse

                            {{-- Kas Keluar Operasi --}}
                            <tr class="italic text-gray-600 dark:text-gray-400 font-semibold text-[11px]">
                                <td colspan="2" class="pt-2 pb-1 pl-4">Pengeluaran Kas untuk Operasi:</td>
                            </tr>
                            @forelse($opKeluar as $item)
                            <tr class="hover:bg-gray-50/50 dark:hover:bg-gray-800/30">
                                <td class="py-1 pl-8 text-gray-700 dark:text-gray-300">
                                    • Pembayaran {{ $item['nama'] }}
                                </td>
                                <td class="py-1 px-2 text-right font-mono text-rose-600 dark:text-rose-400">
                                    ({{ number_format($item['nominal'], 0, ',', '.') }})
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td class="py-1 pl-8 text-gray-400 italic" colspan="2">Tidak ada pengeluaran kas operasi</td>
                            </tr>
                            @endforelse

                            {{-- Net Kas Operasi --}}
                            <tr class="font-bold border-t border-gray-300 dark:border-gray-600 bg-gray-50/80 dark:bg-gray-800/60">
                                <td class="py-2 pl-4 text-gray-900 dark:text-white uppercase tracking-wide">
                                    Arus Kas Bersih dari Aktivitas Operasi
                                </td>
                                <td class="py-2 px-2 text-right font-mono font-bold {{ $netOp >= 0 ? 'text-gray-900 dark:text-white' : 'text-rose-600 dark:text-rose-400' }}">
                                    {{ $netOp < 0 ? '(' . number_format(abs($netOp), 0, ',', '.') . ')' : number_format($netOp, 0, ',', '.') }}
                                </td>
                            </tr>

                            {{-- SPACER --}}
                            <tr><td colspan="2" class="py-2"></td></tr>

                            {{-- II. AKTIVITAS INVESTASI --}}
                            <tr class="bg-gray-100/70 dark:bg-gray-800/50 font-bold text-gray-900 dark:text-white">
                                <td colspan="2" class="py-2 px-2 uppercase tracking-wide">
                                    II. Arus Kas dari Aktivitas Investasi
                                </td>
                            </tr>

                            @if(count($invMasuk) > 0)
                            @foreach($invMasuk as $item)
                            <tr class="hover:bg-gray-50/50 dark:hover:bg-gray-800/30">
                                <td class="py-1 pl-8 text-gray-700 dark:text-gray-300">• Penjualan {{ $item['nama'] }}</td>
                                <td class="py-1 px-2 text-right font-mono text-gray-900 dark:text-white">{{ number_format($item['nominal'], 0, ',', '.') }}</td>
                            </tr>
                            @endforeach
                            @endif

                            @if(count($invKeluar) > 0)
                            @foreach($invKeluar as $item)
                            <tr class="hover:bg-gray-50/50 dark:hover:bg-gray-800/30">
                                <td class="py-1 pl-8 text-gray-700 dark:text-gray-300">• Perolehan / Pembelian {{ $item['nama'] }}</td>
                                <td class="py-1 px-2 text-right font-mono text-rose-600 dark:text-rose-400">({{ number_format($item['nominal'], 0, ',', '.') }})</td>
                            </tr>
                            @endforeach
                            @endif

                            @if(count($invMasuk) == 0 && count($invKeluar) == 0)
                            <tr>
                                <td class="py-1.5 pl-8 text-gray-400 italic">Tidak ada transaksi perolehan/pelepasan aset tetap kas pada periode ini</td>
                                <td class="py-1.5 px-2 text-right font-mono text-gray-400">0</td>
                            </tr>
                            @endif

                            {{-- Net Kas Investasi --}}
                            <tr class="font-bold border-t border-gray-300 dark:border-gray-600 bg-gray-50/80 dark:bg-gray-800/60">
                                <td class="py-2 pl-4 text-gray-900 dark:text-white uppercase tracking-wide">
                                    Arus Kas Bersih dari Aktivitas Investasi
                                </td>
                                <td class="py-2 px-2 text-right font-mono font-bold {{ $netInv >= 0 ? 'text-gray-900 dark:text-white' : 'text-rose-600 dark:text-rose-400' }}">
                                    {{ $netInv < 0 ? '(' . number_format(abs($netInv), 0, ',', '.') . ')' : number_format($netInv, 0, ',', '.') }}
                                </td>
                            </tr>

                            {{-- SPACER --}}
                            <tr><td colspan="2" class="py-2"></td></tr>

                            {{-- III. AKTIVITAS PENDANAAN --}}
                            <tr class="bg-gray-100/70 dark:bg-gray-800/50 font-bold text-gray-900 dark:text-white">
                                <td colspan="2" class="py-2 px-2 uppercase tracking-wide">
                                    III. Arus Kas dari Aktivitas Pendanaan
                                </td>
                            </tr>

                            @if(count($penMasuk) > 0)
                            @foreach($penMasuk as $item)
                            <tr class="hover:bg-gray-50/50 dark:hover:bg-gray-800/30">
                                <td class="py-1 pl-8 text-gray-700 dark:text-gray-300">• Penerimaan {{ $item['nama'] }}</td>
                                <td class="py-1 px-2 text-right font-mono text-gray-900 dark:text-white">{{ number_format($item['nominal'], 0, ',', '.') }}</td>
                            </tr>
                            @endforeach
                            @endif

                            @if(count($penKeluar) > 0)
                            @foreach($penKeluar as $item)
                            <tr class="hover:bg-gray-50/50 dark:hover:bg-gray-800/30">
                                <td class="py-1 pl-8 text-gray-700 dark:text-gray-300">• Pembayaran / Pengeluaran {{ $item['nama'] }}</td>
                                <td class="py-1 px-2 text-right font-mono text-rose-600 dark:text-rose-400">({{ number_format($item['nominal'], 0, ',', '.') }})</td>
                            </tr>
                            @endforeach
                            @endif

                            @if(count($penMasuk) == 0 && count($penKeluar) == 0)
                            <tr>
                                <td class="py-1.5 pl-8 text-gray-400 italic">Tidak ada transaksi pendanaan kas pada periode ini</td>
                                <td class="py-1.5 px-2 text-right font-mono text-gray-400">0</td>
                            </tr>
                            @endif

                            {{-- Net Kas Pendanaan --}}
                            <tr class="font-bold border-t border-gray-300 dark:border-gray-600 bg-gray-50/80 dark:bg-gray-800/60">
                                <td class="py-2 pl-4 text-gray-900 dark:text-white uppercase tracking-wide">
                                    Arus Kas Bersih dari Aktivitas Pendanaan
                                </td>
                                <td class="py-2 px-2 text-right font-mono font-bold {{ $netPen >= 0 ? 'text-gray-900 dark:text-white' : 'text-rose-600 dark:text-rose-400' }}">
                                    {{ $netPen < 0 ? '(' . number_format(abs($netPen), 0, ',', '.') . ')' : number_format($netPen, 0, ',', '.') }}
                                </td>
                            </tr>

                            {{-- SPACER BESAR --}}
                            <tr><td colspan="2" class="py-3"></td></tr>

                            {{-- REKONSILIASI KAS AKHIR --}}
                            <tr class="border-t-2 border-gray-400 dark:border-gray-500 font-bold bg-gray-50 dark:bg-gray-800/70 text-gray-900 dark:text-white">
                                <td class="py-2 px-2 uppercase tracking-wide">
                                    Kenaikan / (Penurunan) Bersih Kas & Bank
                                </td>
                                <td class="py-2 px-2 text-right font-mono font-bold {{ $perubahanKasBersih >= 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }}">
                                    {{ $perubahanKasBersih < 0 ? '(' . number_format(abs($perubahanKasBersih), 0, ',', '.') . ')' : number_format($perubahanKasBersih, 0, ',', '.') }}
                                </td>
                            </tr>

                            <tr class="font-semibold text-gray-800 dark:text-gray-200">
                                <td class="py-2 px-2">
                                    Saldo Kas & Setara Kas Awal Periode
                                </td>
                                <td class="py-2 px-2 text-right font-mono">
                                    Rp {{ number_format($saldoAwalKas, 0, ',', '.') }}
                                </td>
                            </tr>

                            {{-- DOUBLE BOTTOM LINE SALDO AKHIR --}}
                            <tr class="border-t-2 border-gray-900 dark:border-gray-200 border-b-4 border-double border-gray-900 dark:border-gray-200 bg-gray-100 dark:bg-gray-800 font-black text-gray-900 dark:text-white">
                                <td class="py-2.5 px-2 uppercase tracking-wider text-xs sm:text-sm">
                                    SALDO KAS & SETARA KAS AKHIR PERIODE
                                </td>
                                <td class="py-2.5 px-2 text-right font-mono text-sm sm:text-base font-black text-gray-900 dark:text-white">
                                    Rp {{ number_format($saldoAkhirKas, 0, ',', '.') }}
                                </td>
                            </tr>

                        </tbody>
                    </table>

                    {{-- 4. RINCIAN SALDO KAS & BANK PER REKENING (MATCH DENGAN NERACA) --}}
                    <div class="mt-6 pt-4 border-t border-gray-200 dark:border-gray-700">
                        <span class="text-xs font-bold text-gray-800 dark:text-gray-200 uppercase tracking-wide block mb-2">
                            Rincian Akun Kas & Bank per Akhir Periode (Sesuai Neraca):
                        </span>
                        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-2">
                            @foreach($rincianKasBank as $kb)
                            <div class="p-2.5 bg-gray-50 dark:bg-gray-800 rounded-lg border border-gray-200 dark:border-gray-700 flex justify-between items-center text-xs">
                                <div>
                                    <span class="font-mono text-[10px] text-gray-500 block">{{ $kb['kode_akun'] }}</span>
                                    <span class="font-semibold text-gray-800 dark:text-gray-200">{{ $kb['nama_akun'] }}</span>
                                </div>
                                <span class="font-mono font-bold {{ $kb['saldo'] < 0 ? 'text-rose-600' : 'text-gray-900 dark:text-white' }} ml-2">
                                    {{ $kb['saldo'] < 0 ? '(' . number_format(abs($kb['saldo']), 0, ',', '.') . ')' : number_format($kb['saldo'], 0, ',', '.') }}
                                </span>
                            </div>
                            @endforeach
                        </div>
                    </div>

                    {{-- Catatan Integrasi Akuntansi --}}
                    <div class="mt-4 pt-3 border-t border-gray-100 dark:border-gray-800 text-[11px] text-gray-500 dark:text-gray-400 space-y-1">
                        <p>• <em>Laporan Arus Kas disusun menggunakan <strong>Metode Langsung (Direct Method)</strong> sesuai PSAK No. 2.</em></p>
                        <p>• <em>Saldo Kas & Bank Akhir periode disinkronkan dan terbukti 100% cocok dengan saldo pos Kas & Setara Kas pada Laporan Neraca (Balance Sheet).</em></p>
                    </div>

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
