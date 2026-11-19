@extends('layouts.app')

@section('pageActive', 'Neraca')

@section('content')

{{-- Select2 Theme --}}
<link rel="stylesheet"
    href="https://cdn.jsdelivr.net/npm/@ttskch/select2-bootstrap4-theme/dist/select2-bootstrap4.min.css">

<!-- ===== Main Content Start ===== -->
<div class="mx-auto max-w-[--breakpoint-2xl] p-4 md:p-6">

    <!-- Breadcrumb Start -->
    <div x-data="{ pageName: 'Neraca' }">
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

            {{-- FILTER FORM NERACA --}}
            <form method="GET" action="{{ route('keuangan.neraca.index') }}" x-data="{ tipe: '{{ request('tipe', $selectedTipe ?? 'bulan') }}' }"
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

                    @can('keuangan.neraca.export')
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
                                <a href="{{ route('keuangan.neraca.exportPdf', request()->all()) }}" target="_blank"
                                    class="flex items-center w-full px-4 py-3 text-sm text-gray-700 dark:text-gray-300 hover:bg-red-50 dark:hover:bg-red-900/20 hover:text-red-600 dark:hover:text-red-400 rounded-lg transition-colors group">
                                    <svg class="w-5 h-5 me-3 text-gray-400 group-hover:text-red-500" fill="currentColor" viewBox="0 0 20 20">
                                        <path d="M9 2a2 2 0 00-2 2v8a2 2 0 002 2h6a2 2 0 002-2V6.414A2 2 0 0016.414 5L14 2.586A2 2 0 0012.586 2H9z" />
                                        <path d="M3 8a2 2 0 012-2v10h8a2 2 0 01-2 2H5a2 2 0 01-2-2V8z" />
                                    </svg>
                                    Export as PDF
                                </a>
                                <a href="{{ route('keuangan.neraca.exportExcel', request()->all()) }}"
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

            {{-- INDIKATOR KESEIMBANGAN (BALANCE BADGE) --}}
            @if($isBalanced)
            <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between p-3.5 mb-5 bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800 rounded-xl text-emerald-800 dark:text-emerald-300 gap-3 shadow-sm">
                <div class="flex items-center gap-3">
                    <div class="w-8 h-8 rounded-full bg-emerald-600 text-white flex items-center justify-center font-bold text-base shrink-0 shadow-sm">
                        ✓
                    </div>
                    <div>
                        <span class="text-xs font-black uppercase tracking-wider block">NERACA BALANCE (SEIMBANG)</span>
                        <span class="text-[11px] text-emerald-700/80 dark:text-emerald-400">Total Aktiva (Aset) sama persis dengan Total Pasiva (Kewajiban + Ekuitas)</span>
                    </div>
                </div>
                <div class="text-left sm:text-right font-mono bg-white dark:bg-gray-800 px-3.5 py-1.5 rounded-lg border border-emerald-200 dark:border-emerald-800/60 shrink-0 shadow-xs">
                    <span class="text-[10px] uppercase font-bold text-gray-500 dark:text-gray-400 block">Selisih Aktiva & Pasiva</span>
                    <span class="text-sm font-black text-emerald-600 dark:text-emerald-400">Rp {{ number_format($selisih, 0, ',', '.') }}</span>
                </div>
            </div>
            @else
            <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between p-3.5 mb-5 bg-rose-50 dark:bg-rose-950/30 border border-rose-200 dark:border-rose-800 rounded-xl text-rose-800 dark:text-rose-300 gap-3 shadow-sm">
                <div class="flex items-center gap-3">
                    <div class="w-8 h-8 rounded-full bg-rose-600 text-white flex items-center justify-center font-bold text-base shrink-0">
                        !
                    </div>
                    <div>
                        <span class="text-xs font-black uppercase tracking-wider block">NERACA TIDAK SEIMBANG</span>
                        <span class="text-[11px] text-rose-700/80 dark:text-rose-400">Terdapat selisih antara Total Aktiva dan Total Pasiva</span>
                    </div>
                </div>
                <div class="text-left sm:text-right font-mono bg-white dark:bg-gray-800 px-3.5 py-1.5 rounded-lg border border-rose-200 dark:border-rose-800/60 shrink-0">
                    <span class="text-[10px] uppercase font-bold text-gray-500 dark:text-gray-400 block">Total Selisih</span>
                    <span class="text-sm font-black text-rose-600 dark:text-rose-400">Rp {{ number_format($selisih, 0, ',', '.') }}</span>
                </div>
            </div>
            @endif

            <!-- LAPORAN FORMAL AUDIT NERACA (FORMAT SKONTRO 2 KOLOM) -->
            <div class="border border-gray-200 dark:border-gray-700 rounded-xl bg-white dark:bg-gray-900 overflow-hidden shadow-sm">
                
                {{-- Header Laporan Resmi --}}
                <div class="p-4 border-b border-gray-200 dark:border-gray-700 text-center bg-gray-50/70 dark:bg-gray-800/60">
                    <h1 class="text-xs font-bold tracking-widest text-gray-500 dark:text-gray-400 uppercase">
                        ABM GROUP
                    </h1>
                    <h2 class="text-base font-extrabold text-gray-900 dark:text-white uppercase tracking-wider mt-0.5">
                        LAPORAN NERACA (BALANCE SHEET)
                    </h2>
                    <p class="text-xs text-gray-600 dark:text-gray-300 mt-1 font-medium">
                        {{ $labelPeriode }}
                        <span class="text-gray-400 dark:text-gray-500 mx-1">|</span>
                        {{ $subLabelPeriode }}
                    </p>
                    <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-0.5">
                        Entitas: <span class="font-bold text-gray-700 dark:text-gray-300">{{ $ubsName }}</span> (dalam Rupiah)
                    </p>
                </div>

                {{-- DUA KOLOM SKONTRO (KIRI: AKTIVA, KANAN: PASIVA) --}}
                <div class="grid grid-cols-1 lg:grid-cols-2 divide-y lg:divide-y-0 lg:divide-x divide-gray-200 dark:divide-gray-700">

                    {{-- ==================== KOLOM KIRI: AKTIVA (ASET) ==================== --}}
                    <div class="p-4 sm:p-5 flex flex-col justify-between">
                        <div>
                            {{-- Header Kolom Aktiva --}}
                            <div class="flex items-center justify-between pb-2 mb-3 border-b-2 border-gray-800 dark:border-gray-200">
                                <span class="text-xs font-black uppercase tracking-wider text-gray-900 dark:text-white">
                                    AKTIVA (ASET)
                                </span>
                                <span class="text-[11px] font-mono font-bold text-gray-500 dark:text-gray-400">
                                    (Rp)
                                </span>
                            </div>

                            <table class="w-full text-xs">
                                <tbody>
                                    {{-- 1. ASET LANCAR --}}
                                    <tr class="font-bold text-gray-900 dark:text-white bg-gray-100/70 dark:bg-gray-800/50">
                                        <td colspan="2" class="py-1.5 px-2 uppercase tracking-wide">
                                            I. Aset Lancar
                                        </td>
                                    </tr>

                                    {{-- Sub: Kas & Bank --}}
                                    @if(count($kasBankList) > 0)
                                    <tr class="text-gray-600 dark:text-gray-400 italic">
                                        <td colspan="2" class="pt-2 pb-1 px-2 font-semibold text-[11px]">
                                            Kas & Setara Kas:
                                        </td>
                                    </tr>
                                    @foreach($kasBankList as $item)
                                    <tr class="border-b border-gray-100 dark:border-gray-800/60 hover:bg-gray-50/50 dark:hover:bg-gray-800/30">
                                        <td class="py-1 pl-4 pr-2 text-gray-700 dark:text-gray-300">
                                            <span class="font-mono text-[11px] text-gray-400 dark:text-gray-500 mr-1.5">{{ $item['kode_akun'] }}</span>
                                            {{ $item['nama_akun'] }}
                                        </td>
                                        <td class="py-1 px-2 text-right font-mono {{ $item['saldo'] < 0 ? 'text-rose-600 dark:text-rose-400' : 'text-gray-900 dark:text-white' }}">
                                            @if($item['saldo'] < 0)
                                                ({{ number_format(abs($item['saldo']), 0, ',', '.') }})
                                            @else
                                                {{ number_format($item['saldo'], 0, ',', '.') }}
                                            @endif
                                        </td>
                                    </tr>
                                    @endforeach
                                    @endif

                                    {{-- Sub: Piutang --}}
                                    @if(count($piutangList) > 0)
                                    <tr class="text-gray-600 dark:text-gray-400 italic">
                                        <td colspan="2" class="pt-2 pb-1 px-2 font-semibold text-[11px]">
                                            Piutang Usaha & Operasional:
                                        </td>
                                    </tr>
                                    @foreach($piutangList as $item)
                                    <tr class="border-b border-gray-100 dark:border-gray-800/60 hover:bg-gray-50/50 dark:hover:bg-gray-800/30">
                                        <td class="py-1 pl-4 pr-2 text-gray-700 dark:text-gray-300">
                                            <span class="font-mono text-[11px] text-gray-400 dark:text-gray-500 mr-1.5">{{ $item['kode_akun'] }}</span>
                                            {{ $item['nama_akun'] }}
                                        </td>
                                        <td class="py-1 px-2 text-right font-mono {{ $item['saldo'] < 0 ? 'text-rose-600 dark:text-rose-400' : 'text-gray-900 dark:text-white' }}">
                                            @if($item['saldo'] < 0)
                                                ({{ number_format(abs($item['saldo']), 0, ',', '.') }})
                                            @else
                                                {{ number_format($item['saldo'], 0, ',', '.') }}
                                            @endif
                                        </td>
                                    </tr>
                                    @endforeach
                                    @endif

                                    {{-- Sub: Persediaan --}}
                                    @if(count($persediaanList) > 0)
                                    <tr class="text-gray-600 dark:text-gray-400 italic">
                                        <td colspan="2" class="pt-2 pb-1 px-2 font-semibold text-[11px]">
                                            Persediaan Properti & Material:
                                        </td>
                                    </tr>
                                    @foreach($persediaanList as $item)
                                    <tr class="border-b border-gray-100 dark:border-gray-800/60 hover:bg-gray-50/50 dark:hover:bg-gray-800/30">
                                        <td class="py-1 pl-4 pr-2 text-gray-700 dark:text-gray-300">
                                            <span class="font-mono text-[11px] text-gray-400 dark:text-gray-500 mr-1.5">{{ $item['kode_akun'] }}</span>
                                            {{ $item['nama_akun'] }}
                                        </td>
                                        <td class="py-1 px-2 text-right font-mono {{ $item['saldo'] < 0 ? 'text-rose-600 dark:text-rose-400' : 'text-gray-900 dark:text-white' }}">
                                            @if($item['saldo'] < 0)
                                                ({{ number_format(abs($item['saldo']), 0, ',', '.') }})
                                            @else
                                                {{ number_format($item['saldo'], 0, ',', '.') }}
                                            @endif
                                        </td>
                                    </tr>
                                    @endforeach
                                    @endif

                                    {{-- Sub: Uang Muka / Titipan jika ada --}}
                                    @if(count($uangMukaList) > 0)
                                    <tr class="text-gray-600 dark:text-gray-400 italic">
                                        <td colspan="2" class="pt-2 pb-1 px-2 font-semibold text-[11px]">
                                            Uang Muka & Biaya Dibayar Dimuka:
                                        </td>
                                    </tr>
                                    @foreach($uangMukaList as $item)
                                    <tr class="border-b border-gray-100 dark:border-gray-800/60 hover:bg-gray-50/50 dark:hover:bg-gray-800/30">
                                        <td class="py-1 pl-4 pr-2 text-gray-700 dark:text-gray-300">
                                            <span class="font-mono text-[11px] text-gray-400 dark:text-gray-500 mr-1.5">{{ $item['kode_akun'] }}</span>
                                            {{ $item['nama_akun'] }}
                                        </td>
                                        <td class="py-1 px-2 text-right font-mono {{ $item['saldo'] < 0 ? 'text-rose-600 dark:text-rose-400' : 'text-gray-900 dark:text-white' }}">
                                            @if($item['saldo'] < 0)
                                                ({{ number_format(abs($item['saldo']), 0, ',', '.') }})
                                            @else
                                                {{ number_format($item['saldo'], 0, ',', '.') }}
                                            @endif
                                        </td>
                                    </tr>
                                    @endforeach
                                    @endif

                                    {{-- Sub: Aset Lancar Lainnya jika ada --}}
                                    @if(count($asetLancarLainList) > 0)
                                    <tr class="text-gray-600 dark:text-gray-400 italic">
                                        <td colspan="2" class="pt-2 pb-1 px-2 font-semibold text-[11px]">
                                            Aset Lancar Lainnya:
                                        </td>
                                    </tr>
                                    @foreach($asetLancarLainList as $item)
                                    <tr class="border-b border-gray-100 dark:border-gray-800/60 hover:bg-gray-50/50 dark:hover:bg-gray-800/30">
                                        <td class="py-1 pl-4 pr-2 text-gray-700 dark:text-gray-300">
                                            <span class="font-mono text-[11px] text-gray-400 dark:text-gray-500 mr-1.5">{{ $item['kode_akun'] }}</span>
                                            {{ $item['nama_akun'] }}
                                        </td>
                                        <td class="py-1 px-2 text-right font-mono {{ $item['saldo'] < 0 ? 'text-rose-600 dark:text-rose-400' : 'text-gray-900 dark:text-white' }}">
                                            @if($item['saldo'] < 0)
                                                ({{ number_format(abs($item['saldo']), 0, ',', '.') }})
                                            @else
                                                {{ number_format($item['saldo'], 0, ',', '.') }}
                                            @endif
                                        </td>
                                    </tr>
                                    @endforeach
                                    @endif

                                    {{-- Subtotal Aset Lancar --}}
                                    <tr class="font-bold text-gray-900 dark:text-white border-t border-gray-300 dark:border-gray-600 bg-gray-50/60 dark:bg-gray-800/40">
                                        <td class="py-1.5 px-2 pl-3">Total Aset Lancar</td>
                                        <td class="py-1.5 px-2 text-right font-mono font-bold text-gray-900 dark:text-white">
                                            Rp {{ number_format($subtotalAsetLancar, 0, ',', '.') }}
                                        </td>
                                    </tr>

                                    {{-- SPACER --}}
                                    <tr><td colspan="2" class="py-2"></td></tr>

                                    {{-- 2. ASET TETAP --}}
                                    <tr class="font-bold text-gray-900 dark:text-white bg-gray-100/70 dark:bg-gray-800/50">
                                        <td colspan="2" class="py-1.5 px-2 uppercase tracking-wide">
                                            II. Aset Tetap & Peralatan
                                        </td>
                                    </tr>
                                    @forelse($asetTetapList as $item)
                                    <tr class="border-b border-gray-100 dark:border-gray-800/60 hover:bg-gray-50/50 dark:hover:bg-gray-800/30">
                                        <td class="py-1 pl-4 pr-2 text-gray-700 dark:text-gray-300">
                                            <span class="font-mono text-[11px] text-gray-400 dark:text-gray-500 mr-1.5">{{ $item['kode_akun'] }}</span>
                                            {{ $item['nama_akun'] }}
                                        </td>
                                        <td class="py-1 px-2 text-right font-mono {{ $item['saldo'] < 0 ? 'text-rose-600 dark:text-rose-400' : 'text-gray-900 dark:text-white' }}">
                                            @if($item['saldo'] < 0)
                                                ({{ number_format(abs($item['saldo']), 0, ',', '.') }})
                                            @else
                                                {{ number_format($item['saldo'], 0, ',', '.') }}
                                            @endif
                                        </td>
                                    </tr>
                                    @empty
                                    <tr>
                                        <td colspan="2" class="py-2 px-4 text-gray-400 italic text-center">Tidak ada saldo aset tetap</td>
                                    </tr>
                                    @endforelse

                                    {{-- Subtotal Aset Tetap --}}
                                    <tr class="font-bold text-gray-900 dark:text-white border-t border-gray-300 dark:border-gray-600 bg-gray-50/60 dark:bg-gray-800/40">
                                        <td class="py-1.5 px-2 pl-3">Total Aset Tetap</td>
                                        <td class="py-1.5 px-2 text-right font-mono font-bold text-gray-900 dark:text-white">
                                            Rp {{ number_format($subtotalAsetTetap, 0, ',', '.') }}
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        {{-- TOTAL AKTIVA (DOUBLE BOTTOM LINE) --}}
                        <div class="mt-6 pt-2">
                            <table class="w-full text-xs">
                                <tbody>
                                    <tr class="border-t-2 border-gray-800 dark:border-gray-200 border-b-4 border-double border-gray-800 dark:border-gray-200 bg-gray-50 dark:bg-gray-800/80 font-black text-gray-900 dark:text-white">
                                        <td class="py-2.5 px-2 uppercase tracking-wider text-xs sm:text-sm">
                                            TOTAL AKTIVA (ASET)
                                        </td>
                                        <td class="py-2.5 px-2 text-right font-mono text-sm sm:text-base font-black text-gray-900 dark:text-white">
                                            Rp {{ number_format($totalAktiva, 0, ',', '.') }}
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>


                    {{-- ==================== KOLOM KANAN: PASIVA (KEWAJIBAN & EKUITAS) ==================== --}}
                    <div class="p-4 sm:p-5 flex flex-col justify-between">
                        <div>
                            {{-- Header Kolom Pasiva --}}
                            <div class="flex items-center justify-between pb-2 mb-3 border-b-2 border-gray-800 dark:border-gray-200">
                                <span class="text-xs font-black uppercase tracking-wider text-gray-900 dark:text-white">
                                    PASIVA (KEWAJIBAN & EKUITAS)
                                </span>
                                <span class="text-[11px] font-mono font-bold text-gray-500 dark:text-gray-400">
                                    (Rp)
                                </span>
                            </div>

                            <table class="w-full text-xs">
                                <tbody>
                                    {{-- 1. KEWAJIBAN --}}
                                    <tr class="font-bold text-gray-900 dark:text-white bg-gray-100/70 dark:bg-gray-800/50">
                                        <td colspan="2" class="py-1.5 px-2 uppercase tracking-wide">
                                            I. Kewajiban (Liabilitas)
                                        </td>
                                    </tr>

                                    {{-- Sub: Kewajiban Jangka Pendek --}}
                                    @if(count($kewajibanPendekList) > 0)
                                    <tr class="text-gray-600 dark:text-gray-400 italic">
                                        <td colspan="2" class="pt-2 pb-1 px-2 font-semibold text-[11px]">
                                            Kewajiban Jangka Pendek:
                                        </td>
                                    </tr>
                                    @foreach($kewajibanPendekList as $item)
                                    <tr class="border-b border-gray-100 dark:border-gray-800/60 hover:bg-gray-50/50 dark:hover:bg-gray-800/30">
                                        <td class="py-1 pl-4 pr-2 text-gray-700 dark:text-gray-300">
                                            <span class="font-mono text-[11px] text-gray-400 dark:text-gray-500 mr-1.5">{{ $item['kode_akun'] }}</span>
                                            {{ $item['nama_akun'] }}
                                        </td>
                                        <td class="py-1 px-2 text-right font-mono {{ $item['saldo'] < 0 ? 'text-rose-600 dark:text-rose-400' : 'text-gray-900 dark:text-white' }}">
                                            @if($item['saldo'] < 0)
                                                ({{ number_format(abs($item['saldo']), 0, ',', '.') }})
                                            @else
                                                {{ number_format($item['saldo'], 0, ',', '.') }}
                                            @endif
                                        </td>
                                    </tr>
                                    @endforeach
                                    <tr class="text-gray-700 dark:text-gray-300 border-t border-dashed border-gray-200 dark:border-gray-700">
                                        <td class="py-1 px-2 pl-4 italic text-[11px]">Subtotal Kewajiban Pendek</td>
                                        <td class="py-1 px-2 text-right font-mono font-semibold text-gray-800 dark:text-gray-200">
                                            {{ number_format($subtotalKewajibanPendek, 0, ',', '.') }}
                                        </td>
                                    </tr>
                                    @endif

                                    {{-- Sub: Kewajiban Jangka Panjang --}}
                                    @if(count($kewajibanPanjangList) > 0)
                                    <tr class="text-gray-600 dark:text-gray-400 italic">
                                        <td colspan="2" class="pt-2 pb-1 px-2 font-semibold text-[11px]">
                                            Kewajiban Jangka Panjang:
                                        </td>
                                    </tr>
                                    @foreach($kewajibanPanjangList as $item)
                                    <tr class="border-b border-gray-100 dark:border-gray-800/60 hover:bg-gray-50/50 dark:hover:bg-gray-800/30">
                                        <td class="py-1 pl-4 pr-2 text-gray-700 dark:text-gray-300">
                                            <span class="font-mono text-[11px] text-gray-400 dark:text-gray-500 mr-1.5">{{ $item['kode_akun'] }}</span>
                                            {{ $item['nama_akun'] }}
                                        </td>
                                        <td class="py-1 px-2 text-right font-mono {{ $item['saldo'] < 0 ? 'text-rose-600 dark:text-rose-400' : 'text-gray-900 dark:text-white' }}">
                                            @if($item['saldo'] < 0)
                                                ({{ number_format(abs($item['saldo']), 0, ',', '.') }})
                                            @else
                                                {{ number_format($item['saldo'], 0, ',', '.') }}
                                            @endif
                                        </td>
                                    </tr>
                                    @endforeach
                                    <tr class="text-gray-700 dark:text-gray-300 border-t border-dashed border-gray-200 dark:border-gray-700">
                                        <td class="py-1 px-2 pl-4 italic text-[11px]">Subtotal Kewajiban Panjang</td>
                                        <td class="py-1 px-2 text-right font-mono font-semibold text-gray-800 dark:text-gray-200">
                                            {{ number_format($subtotalKewajibanPanjang, 0, ',', '.') }}
                                        </td>
                                    </tr>
                                    @endif

                                    {{-- Subtotal Total Kewajiban --}}
                                    <tr class="font-bold text-gray-900 dark:text-white border-t border-gray-300 dark:border-gray-600 bg-gray-50/60 dark:bg-gray-800/40">
                                        <td class="py-1.5 px-2 pl-3">Total Kewajiban</td>
                                        <td class="py-1.5 px-2 text-right font-mono font-bold text-gray-900 dark:text-white">
                                            Rp {{ number_format($totalKewajiban, 0, ',', '.') }}
                                        </td>
                                    </tr>

                                    {{-- SPACER --}}
                                    <tr><td colspan="2" class="py-2"></td></tr>

                                    {{-- 2. EKUITAS --}}
                                    <tr class="font-bold text-gray-900 dark:text-white bg-gray-100/70 dark:bg-gray-800/50">
                                        <td colspan="2" class="py-1.5 px-2 uppercase tracking-wide">
                                            II. Ekuitas (Modal)
                                        </td>
                                    </tr>

                                    {{-- Rincian Ekuitas Pemilik --}}
                                    <tr class="border-b border-gray-100 dark:border-gray-800/60 hover:bg-gray-50/50 dark:hover:bg-gray-800/30">
                                        <td class="py-1 pl-4 pr-2 text-gray-700 dark:text-gray-300">
                                            <span class="font-mono text-[11px] text-gray-400 dark:text-gray-500 mr-1.5">3100</span>
                                            Modal Awal Disetor
                                        </td>
                                        <td class="py-1 px-2 text-right font-mono text-gray-900 dark:text-white">
                                            {{ number_format($ekuitas['modalAwal'], 0, ',', '.') }}
                                        </td>
                                    </tr>

                                    @if($ekuitas['setoranModal'] != 0)
                                    <tr class="border-b border-gray-100 dark:border-gray-800/60 hover:bg-gray-50/50 dark:hover:bg-gray-800/30">
                                        <td class="py-1 pl-4 pr-2 text-gray-700 dark:text-gray-300">
                                            <span class="font-mono text-[11px] text-gray-400 dark:text-gray-500 mr-1.5">3100</span>
                                            Tambahan Setoran Modal
                                        </td>
                                        <td class="py-1 px-2 text-right font-mono text-gray-900 dark:text-white">
                                            {{ number_format($ekuitas['setoranModal'], 0, ',', '.') }}
                                        </td>
                                    </tr>
                                    @endif

                                    <tr class="border-b border-gray-100 dark:border-gray-800/60 hover:bg-gray-50/50 dark:hover:bg-gray-800/30">
                                        <td class="py-1 pl-4 pr-2 text-gray-700 dark:text-gray-300">
                                            <span class="font-mono text-[11px] text-blue-500 mr-1.5">L/R</span>
                                            {{ $ekuitas['labaBersih'] >= 0 ? 'Laba Bersih Periode Berjalan' : 'Rugi Bersih Periode Berjalan' }}
                                        </td>
                                        <td class="py-1 px-2 text-right font-mono {{ $ekuitas['labaBersih'] < 0 ? 'text-rose-600 dark:text-rose-400' : 'text-gray-900 dark:text-white' }}">
                                            @if($ekuitas['labaBersih'] < 0)
                                                ({{ number_format(abs($ekuitas['labaBersih']), 0, ',', '.') }})
                                            @else
                                                {{ number_format($ekuitas['labaBersih'], 0, ',', '.') }}
                                            @endif
                                        </td>
                                    </tr>

                                    @if($ekuitas['prive'] != 0)
                                    <tr class="border-b border-gray-100 dark:border-gray-800/60 hover:bg-gray-50/50 dark:hover:bg-gray-800/30">
                                        <td class="py-1 pl-4 pr-2 text-gray-700 dark:text-gray-300">
                                            <span class="font-mono text-[11px] text-gray-400 dark:text-gray-500 mr-1.5">3200</span>
                                            Prive Pemilik
                                        </td>
                                        <td class="py-1 px-2 text-right font-mono text-rose-600 dark:text-rose-400">
                                            ({{ number_format($ekuitas['prive'], 0, ',', '.') }})
                                        </td>
                                    </tr>
                                    @endif

                                    {{-- Subtotal Total Ekuitas --}}
                                    <tr class="font-bold text-gray-900 dark:text-white border-t border-gray-300 dark:border-gray-600 bg-gray-50/60 dark:bg-gray-800/40">
                                        <td class="py-1.5 px-2 pl-3">Total Ekuitas (Modal Akhir)</td>
                                        <td class="py-1.5 px-2 text-right font-mono font-bold text-gray-900 dark:text-white">
                                            Rp {{ number_format($totalEkuitas, 0, ',', '.') }}
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        {{-- TOTAL PASIVA (DOUBLE BOTTOM LINE) --}}
                        <div class="mt-6 pt-2">
                            <table class="w-full text-xs">
                                <tbody>
                                    <tr class="border-t-2 border-gray-800 dark:border-gray-200 border-b-4 border-double border-gray-800 dark:border-gray-200 bg-gray-50 dark:bg-gray-800/80 font-black text-gray-900 dark:text-white">
                                        <td class="py-2.5 px-2 uppercase tracking-wider text-xs sm:text-sm">
                                            TOTAL PASIVA (KEWAJIBAN + EKUITAS)
                                        </td>
                                        <td class="py-2.5 px-2 text-right font-mono text-sm sm:text-base font-black text-gray-900 dark:text-white">
                                            Rp {{ number_format($totalPasiva, 0, ',', '.') }}
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                </div>

                {{-- Catatan Persamaan Akuntansi Resmi --}}
                <div class="p-4 border-t border-gray-200 dark:border-gray-700 bg-gray-50/50 dark:bg-gray-800/40 text-[11px] text-gray-500 dark:text-gray-400 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-2">
                    <div>
                        <span>Persamaan Dasar Akuntansi: </span>
                        <span class="font-mono font-bold text-gray-700 dark:text-gray-300">Aktiva (Aset) = Kewajiban (Liabilitas) + Ekuitas (Modal)</span>
                    </div>
                    <div class="text-[10px] text-gray-400">
                        ABM GROUP Financial Reporting System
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
