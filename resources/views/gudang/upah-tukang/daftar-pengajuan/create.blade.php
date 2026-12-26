@extends('layouts.app')

@section('pageActive', 'DaftarPengajuanUpahTukangTerpadu')

@section('content')
<div class="mx-auto max-w-[--breakpoint-2xl] p-4 md:p-6" x-data="pengajuanUpahMingguanForm()" x-init="init()">

    <div x-data="{ pageName: 'DaftarPengajuanUpahTukangTerpadu' }">
        @include('partials.breadcrumb')
    </div>

    @if ($errors->any())
    <div class="flex p-4 mb-4 text-sm text-red-800 rounded-lg bg-red-50 dark:bg-gray-800 dark:text-red-400" role="alert">
        <div>
            <span class="font-medium">Terjadi kesalahan validasi:</span>
            <ul class="mt-1.5 list-disc list-inside">
                @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    </div>
    @endif

    @if (($isRevision ?? false) && !empty($pengajuan?->alasan_penolakan))
    <div class="flex p-4 mb-4 text-sm text-red-800 rounded-lg bg-red-50 border border-red-200 dark:bg-red-900/20 dark:border-red-800 dark:text-red-300" role="alert">
        <div>
            <span class="font-semibold">Pengajuan Ditolak — Alasan / Catatan Revisi:</span>
            <p class="mt-1">{{ $pengajuan->alasan_penolakan }}</p>
            <p class="mt-1 text-xs opacity-80">Silakan perbaiki data di bawah, lalu klik <strong>Ajukan Ulang ke Manager Produksi</strong> (atau <strong>Simpan Draft</strong> bila belum selesai).</p>
        </div>
    </div>
    @endif

    {{-- Header Dokumen Pengajuan Jumat --}}
    <div class="rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03] mb-5">
        <div class="px-5 py-4 sm:px-6 border-b border-gray-100 dark:border-gray-800 flex flex-wrap items-center justify-between gap-2">
            <div>
                <h3 class="text-base font-semibold text-gray-800 dark:text-white">
                    {{ ($isRevision ?? false) ? 'Revisi Pengajuan Upah Mingguan' : ($isEdit ? 'Edit Draft Pengajuan Upah Mingguan' : 'Buat Pengajuan Upah Tukang Mingguan') }}
                </h3>
                <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                    Satu berkas pengajuan hari Jumat mencakup Upah Harian ABM, Upah Harian Mangoon, dan Upah Borongan.
                </p>
            </div>
            @if ($isRevision ?? false)
                <span class="px-3 py-1 text-xs font-semibold rounded-full bg-red-100 text-red-700 dark:bg-red-900/40 dark:text-red-300">
                    Status: Ditolak (Revisi)
                </span>
            @else
                <span class="px-3 py-1 text-xs font-semibold rounded-full bg-gray-100 text-gray-700 dark:bg-gray-700 dark:text-gray-300">
                    Status: Draft
                </span>
            @endif
        </div>

        <div class="p-5 sm:p-6 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            {{-- Nomor Pengajuan --}}
            <div>
                <label class="block mb-1.5 text-xs font-medium text-gray-700 dark:text-gray-300">Nomor Pengajuan</label>
                <input type="text" :value="nomorPengajuan" readonly
                    class="w-full bg-gray-100 border border-gray-200 text-gray-700 text-sm rounded-lg p-2.5 cursor-not-allowed dark:bg-gray-700 dark:border-gray-600 dark:text-gray-300">
            </div>

            {{-- Tanggal Pengajuan (Flatpickr) --}}
            <div>
                <label class="block mb-1.5 text-xs font-medium text-gray-700 dark:text-gray-300">
                    Tanggal Pengajuan (Jumat) <span class="text-red-500">*</span>
                </label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none">
                        <svg class="w-4 h-4 text-gray-500 dark:text-gray-400" fill="currentColor" viewBox="0 0 20 20">
                            <path d="M20 4a2 2 0 0 0-2-2h-2V1a1 1 0 0 0-2 0v1h-3V1a1 1 0 0 0-2 0v1H6V1a1 1 0 0 0-2 0v1H2a2 2 0 0 0-2 2v2h20V4ZM0 18a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V8H0v10Zm5-8h10a1 1 0 0 1 0 2H5a1 1 0 0 1 0-2Z" />
                        </svg>
                    </div>
                    <input type="text" readonly x-init="flatpickr($el, {
                        dateFormat: 'd-m-Y',
                        defaultDate: formatToDmy(tanggalPengajuan),
                        onChange: (selectedDates, dateStr, instance) => {
                            if (selectedDates[0]) {
                                tanggalPengajuan = instance.formatDate(selectedDates[0], 'Y-m-d');
                            }
                        }
                    })"
                        placeholder="Pilih tanggal..."
                        class="w-full pl-9 bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg p-2.5 cursor-pointer dark:bg-gray-700 dark:border-gray-600 dark:text-white focus:ring-blue-500 focus:border-blue-500">
                </div>
            </div>

            {{-- Periode Mulai (Flatpickr) --}}
            <div>
                <label class="block mb-1.5 text-xs font-medium text-gray-700 dark:text-gray-300">
                    Periode Mulai <span class="text-red-500">*</span>
                </label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none">
                        <svg class="w-4 h-4 text-gray-500 dark:text-gray-400" fill="currentColor" viewBox="0 0 20 20">
                            <path d="M20 4a2 2 0 0 0-2-2h-2V1a1 1 0 0 0-2 0v1h-3V1a1 1 0 0 0-2 0v1H6V1a1 1 0 0 0-2 0v1H2a2 2 0 0 0-2 2v2h20V4ZM0 18a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V8H0v10Zm5-8h10a1 1 0 0 1 0 2H5a1 1 0 0 1 0-2Z" />
                        </svg>
                    </div>
                    <input type="text" readonly x-init="flatpickr($el, {
                        dateFormat: 'd-m-Y',
                        defaultDate: formatToDmy(periodeMulai),
                        onChange: (selectedDates, dateStr, instance) => {
                            if (selectedDates[0]) {
                                periodeMulai = instance.formatDate(selectedDates[0], 'Y-m-d');
                                rebuildAllDailyDates();
                            }
                        }
                    })"
                        placeholder="Pilih tanggal mulai..."
                        class="w-full pl-9 bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg p-2.5 cursor-pointer dark:bg-gray-700 dark:border-gray-600 dark:text-white focus:ring-blue-500 focus:border-blue-500">
                </div>
            </div>

            {{-- Periode Selesai (Flatpickr) --}}
            <div>
                <label class="block mb-1.5 text-xs font-medium text-gray-700 dark:text-gray-300">
                    Periode Selesai <span class="text-red-500">*</span>
                </label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none">
                        <svg class="w-4 h-4 text-gray-500 dark:text-gray-400" fill="currentColor" viewBox="0 0 20 20">
                            <path d="M20 4a2 2 0 0 0-2-2h-2V1a1 1 0 0 0-2 0v1h-3V1a1 1 0 0 0-2 0v1H6V1a1 1 0 0 0-2 0v1H2a2 2 0 0 0-2 2v2h20V4ZM0 18a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V8H0v10Zm5-8h10a1 1 0 0 1 0 2H5a1 1 0 0 1 0-2Z" />
                        </svg>
                    </div>
                    <input type="text" readonly x-init="flatpickr($el, {
                        dateFormat: 'd-m-Y',
                        defaultDate: formatToDmy(periodeSelesai),
                        onChange: (selectedDates, dateStr, instance) => {
                            if (selectedDates[0]) {
                                periodeSelesai = instance.formatDate(selectedDates[0], 'Y-m-d');
                                rebuildAllDailyDates();
                            }
                        }
                    })"
                        placeholder="Pilih tanggal selesai..."
                        class="w-full pl-9 bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg p-2.5 cursor-pointer dark:bg-gray-700 dark:border-gray-600 dark:text-white focus:ring-blue-500 focus:border-blue-500">
                </div>
            </div>

            <div class="sm:col-span-2 lg:col-span-4">
                <label class="block mb-1.5 text-xs font-medium text-gray-700 dark:text-gray-300">Catatan Umum (Opsional)</label>
                <input type="text" x-model="catatan" placeholder="Catatan pengajuan minggu ini..."
                    class="w-full bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg p-2.5 dark:bg-gray-700 dark:border-gray-600 dark:text-white focus:ring-blue-500 focus:border-blue-500">
            </div>
        </div>
    </div>

    {{-- 3-Tab Container (Flush full-width header split 3 evenly) --}}
    <div class="rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03] overflow-hidden mb-5">
        <div class="grid grid-cols-1 sm:grid-cols-3 border-b border-gray-200 dark:border-gray-700">
            <button type="button" @click="activeTab = 'abm'"
                :class="activeTab === 'abm'
                    ? 'bg-blue-50/80 text-blue-700 border-b-2 border-b-blue-600 dark:bg-blue-900/20 dark:text-blue-300 dark:border-b-blue-500'
                    : 'bg-gray-50 text-gray-600 border-b-2 border-b-transparent hover:bg-gray-100 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700'"
                class="w-full px-4 py-3.5 text-sm font-semibold transition-colors flex items-center justify-center gap-2 sm:border-r border-gray-200 dark:border-gray-700 -mb-px">
                <span>1. Upah Harian ABM</span>
                <span class="px-2 py-0.5 text-xs rounded-full font-bold"
                    :class="activeTab === 'abm' ? 'bg-blue-100 text-blue-700 dark:bg-blue-800/60 dark:text-blue-200' : 'bg-gray-200 text-gray-700 dark:bg-gray-700 dark:text-gray-200'"
                    x-text="dailyState.abm.rows.length"></span>
            </button>

            <button type="button" @click="activeTab = 'mangoon'"
                :class="activeTab === 'mangoon'
                    ? 'bg-blue-50/80 text-blue-700 border-b-2 border-b-blue-600 dark:bg-blue-900/20 dark:text-blue-300 dark:border-b-blue-500'
                    : 'bg-gray-50 text-gray-600 border-b-2 border-b-transparent hover:bg-gray-100 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700'"
                class="w-full px-4 py-3.5 text-sm font-semibold transition-colors flex items-center justify-center gap-2 sm:border-r border-gray-200 dark:border-gray-700 -mb-px">
                <span>2. Upah Harian Mangoon</span>
                <span class="px-2 py-0.5 text-xs rounded-full font-bold"
                    :class="activeTab === 'mangoon' ? 'bg-blue-100 text-blue-700 dark:bg-blue-800/60 dark:text-blue-200' : 'bg-gray-200 text-gray-700 dark:bg-gray-700 dark:text-gray-200'"
                    x-text="dailyState.mangoon.rows.length"></span>
            </button>

            <button type="button" @click="activeTab = 'borongan'"
                :class="activeTab === 'borongan'
                    ? 'bg-blue-50/80 text-blue-700 border-b-2 border-b-blue-600 dark:bg-blue-900/20 dark:text-blue-300 dark:border-b-blue-500'
                    : 'bg-gray-50 text-gray-600 border-b-2 border-b-transparent hover:bg-gray-100 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700'"
                class="w-full px-4 py-3.5 text-sm font-semibold transition-colors flex items-center justify-center gap-2 -mb-px">
                <span>3. Upah Borongan</span>
                <span class="px-2 py-0.5 text-xs rounded-full font-bold"
                    :class="activeTab === 'borongan' ? 'bg-blue-100 text-blue-700 dark:bg-blue-800/60 dark:text-blue-200' : 'bg-gray-200 text-gray-700 dark:bg-gray-700 dark:text-gray-200'"
                    x-text="boronganRows.length"></span>
            </button>
        </div>

        <div class="p-4 sm:p-6">
            {{-- Tab 1: Upah Harian ABM --}}
            <div x-show="activeTab === 'abm'">
                @include('gudang.upah-tukang.daftar-pengajuan.partials.tab-harian', [
                    'tabKey'   => 'abm',
                    'tabTitle' => 'Upah Harian ABM',
                ])
            </div>

            {{-- Tab 2: Upah Harian Mangoon --}}
            <div x-show="activeTab === 'mangoon'">
                @include('gudang.upah-tukang.daftar-pengajuan.partials.tab-harian', [
                    'tabKey'   => 'mangoon',
                    'tabTitle' => 'Upah Harian Mangoon',
                ])
            </div>

            {{-- Tab 3: Upah Borongan (Blue theme + Accordion per row) --}}
            <div x-show="activeTab === 'borongan'" class="space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h4 class="text-sm font-semibold text-gray-800 dark:text-white">Upah Borongan (Format Baru + Tahapan QC)</h4>
                        <p class="text-xs text-gray-600 dark:text-gray-400">
                            Untuk tipe <strong>Persen (%)</strong>, isi <strong>kenaikan progres minggu ini saja (delta)</strong>. Pilih Unit untuk menampilkan daftar <strong>QC Ke Berapa</strong> otomatis (kosongkan untuk pekerjaan kawasan/non-unit).
                        </p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <template x-if="boronganRows.length > 0">
                            <button type="button" @click="toggleAccordionMode()"
                                class="inline-flex items-center gap-1.5 px-3 py-2 text-xs font-medium rounded-lg border transition-colors"
                                :class="singleAccordionMode
                                    ? 'bg-blue-50 border-blue-200 text-blue-700 hover:bg-blue-100 dark:bg-blue-900/30 dark:border-blue-700 dark:text-blue-300'
                                    : 'bg-gray-100 border-gray-300 text-gray-700 hover:bg-gray-200 dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200'">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                                </svg>
                                <span x-text="singleAccordionMode ? 'Mode: 1 Terbuka' : 'Mode: Multi Terbuka'"></span>
                            </button>
                        </template>
                        <template x-if="boronganRows.length > 0">
                            <button type="button" @click="closeAllBoronganAccordions()"
                                class="inline-flex items-center gap-1 px-3 py-2 text-xs font-medium rounded-lg border border-gray-300 bg-white text-gray-700 hover:bg-gray-100 dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200 dark:hover:bg-gray-600 transition-colors">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 15l7-7 7 7" />
                                </svg>
                                Tutup Semua
                            </button>
                        </template>
                        <button type="button" @click="addBoronganRow()"
                            class="px-3.5 py-2 text-xs font-semibold text-white bg-blue-600 rounded-lg hover:bg-blue-700 transition-colors">
                            + Tambah Baris Borongan
                        </button>
                    </div>
                </div>

                <div x-show="boronganRows.length === 0" class="border border-dashed border-gray-300 dark:border-gray-700 rounded-xl p-8 text-center text-sm text-gray-500 dark:text-gray-400">
                    Belum ada baris pekerjaan borongan. Klik <strong>+ Tambah Baris Borongan</strong> untuk menambahkan.
                </div>

                <div class="space-y-3">
                    <template x-for="(row, idx) in boronganRows" :key="idx">
                        <div class="border border-gray-200 dark:border-gray-700 rounded-xl overflow-hidden">
                            {{-- Accordion Header --}}
                            <div class="flex flex-wrap items-center justify-between gap-2 px-5 py-3.5 bg-gray-50 dark:bg-gray-800 hover:bg-gray-100 dark:hover:bg-gray-700 cursor-pointer transition-colors"
                                @click="toggleBoronganAccordion(idx)">
                                <div class="flex flex-wrap items-center gap-2.5">
                                    <span class="text-xs font-bold uppercase text-blue-700 dark:text-blue-300" x-text="'#' + (idx + 1)"></span>
                                    <span class="text-sm font-semibold text-gray-900 dark:text-white"
                                        x-text="getBoronganTukangName(row.tukang_id) || 'Pilih Kepala Tukang'"></span>
                                    <span class="text-xs text-gray-600 dark:text-gray-300" x-show="row.pekerjaan" x-text="'— ' + row.pekerjaan"></span>
                                    <span class="px-2 py-0.5 text-xs font-medium rounded-full bg-blue-100 text-blue-700 dark:bg-blue-900/40 dark:text-blue-300"
                                        x-show="row.blok" x-text="row.blok"></span>
                                    <span class="px-2 py-0.5 text-xs font-medium rounded-full bg-gray-200 text-gray-700 dark:bg-gray-700 dark:text-gray-300"
                                        x-show="row.qc_urutan_ke" x-text="'QC ' + row.qc_urutan_ke"></span>
                                </div>

                                <div class="flex items-center gap-3">
                                    <span class="text-xs font-bold text-blue-700 dark:text-blue-300"
                                        x-text="'Rp ' + formatRupiah(row.sisa_upah)"></span>
                                    <button type="button" @click.stop="removeBoronganRow(idx)"
                                        class="text-xs text-red-600 hover:text-red-700 font-medium px-2 py-1 rounded hover:bg-red-50 dark:hover:bg-red-900/20">
                                        Hapus
                                    </button>
                                    <svg class="w-4 h-4 text-gray-500 transition-transform duration-200"
                                        :class="row._open ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                    </svg>
                                </div>
                            </div>

                            {{-- Accordion Body --}}
                            <div x-show="row._open" class="p-4 sm:p-5 bg-white dark:bg-transparent border-t border-gray-200 dark:border-gray-700">
                                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5">
                                    {{-- Kepala Tukang --}}
                                    <div class="col-select2-container">
                                        <label class="block mb-1 text-xs font-medium text-gray-700 dark:text-gray-300">Kepala Tukang <span class="text-red-500">*</span></label>
                                        <select x-model="row.tukang_id"
                                            x-init="initSelect2Borongan($el, row, 'tukang_id', '-- Pilih Kepala Tukang --', () => onBoronganTukangChange(row))"
                                            class="w-full bg-gray-50 border border-gray-300 text-gray-900 text-xs rounded-lg p-2.5 dark:bg-gray-700 dark:border-gray-600 dark:text-white focus:ring-blue-500 focus:border-blue-500">
                                            <option value="">-- Pilih Kepala Tukang --</option>
                                            <template x-for="t in masterTukangBorongan" :key="t.id">
                                                <option :value="String(t.id)" x-text="t.nama_tukang + ' (' + t.kode + ')'"></option>
                                            </template>
                                        </select>
                                    </div>

                                    {{-- Pekerjaan --}}
                                    <div>
                                        <label class="block mb-1 text-xs font-medium text-gray-700 dark:text-gray-300">Pekerjaan <span class="text-red-500">*</span></label>
                                        <input type="text" x-model="row.pekerjaan" placeholder="Misal: Struktur Beton / Plafond"
                                            class="w-full bg-gray-50 border border-gray-300 text-gray-900 text-xs rounded-lg p-2.5 dark:bg-gray-700 dark:border-gray-600 dark:text-white focus:ring-blue-500 focus:border-blue-500">
                                    </div>

                                    {{-- Unit (Opsional, auto-query QC) --}}
                                    <div class="col-select2-container">
                                        <label class="block mb-1 text-xs font-medium text-gray-700 dark:text-gray-300">Pilih Unit (Opsional)</label>
                                        <select x-model="row.pembangunan_unit_id"
                                            x-init="initSelect2Borongan($el, row, 'pembangunan_unit_id', '-- Non-Unit / Kawasan --', () => onBoronganUnitChange(row))"
                                            class="w-full bg-gray-50 border border-gray-300 text-gray-900 text-xs rounded-lg p-2.5 dark:bg-gray-700 dark:border-gray-600 dark:text-white focus:ring-blue-500 focus:border-blue-500">
                                            <option value="">-- Non-Unit / Kawasan --</option>
                                            <template x-for="u in pembangunanUnits" :key="u.id">
                                                <option :value="String(u.id)" x-text="u.label"></option>
                                            </template>
                                        </select>
                                    </div>

                                    {{-- QC Ke Berapa --}}
                                    <div class="col-select2-container">
                                        <label class="block mb-1 text-xs font-medium text-gray-700 dark:text-gray-300">QC Ke Berapa</label>
                                        <select :id="'select-borongan-qc-' + idx"
                                            x-model="row.pembangunan_unit_qc_id"
                                            x-effect="row.qc_options; $nextTick(() => { $el.value = row.pembangunan_unit_qc_id ? String(row.pembangunan_unit_qc_id) : ''; })"
                                            :disabled="!row.pembangunan_unit_id || row._loadingQc"
                                            @change="onBoronganQcChange(row)"
                                            class="w-full bg-gray-50 border border-gray-300 text-gray-900 text-xs rounded-lg p-2.5 disabled:bg-gray-100 disabled:text-gray-400 dark:bg-gray-700 dark:border-gray-600 dark:text-white focus:ring-blue-500 focus:border-blue-500">
                                            <option value="" x-text="row._loadingQc ? 'Memuat daftar QC...' : (row.pembangunan_unit_id ? '-- Pilih Tahapan QC --' : '- (Non-QC Unit)')"></option>
                                            <template x-for="qc in row.qc_options" :key="qc.id">
                                                <option :value="String(qc.id)"
                                                    :selected="String(qc.id) === String(row.pembangunan_unit_qc_id)"
                                                    x-text="qc.label"></option>
                                            </template>
                                        </select>
                                    </div>

                                    {{-- Blok / Lokasi --}}
                                    <div>
                                        <label class="block mb-1 text-xs font-medium text-gray-700 dark:text-gray-300">Blok / Lokasi <span class="text-red-500">*</span></label>
                                        <input type="text" x-model="row.blok" placeholder="Misal: BC-2A atau Kawasan Timur"
                                            class="w-full bg-gray-50 border border-gray-300 text-gray-900 text-xs rounded-lg p-2.5 dark:bg-gray-700 dark:border-gray-600 dark:text-white focus:ring-blue-500 focus:border-blue-500">
                                    </div>

                                    {{-- Keterangan --}}
                                    <div>
                                        <label class="block mb-1 text-xs font-medium text-gray-700 dark:text-gray-300">Keterangan (Opsional)</label>
                                        <input type="text" x-model="row.keterangan" placeholder="Misal: Lantai 1 & teras depan"
                                            class="w-full bg-gray-50 border border-gray-300 text-gray-900 text-xs rounded-lg p-2.5 dark:bg-gray-700 dark:border-gray-600 dark:text-white focus:ring-blue-500 focus:border-blue-500">
                                    </div>

                                    {{-- Tipe Progres --}}
                                    <div>
                                        <label class="block mb-1 text-xs font-medium text-gray-700 dark:text-gray-300">Tipe Progres</label>
                                        <select x-model="row.tipe_progres" @change="recalcBoronganRow(row)"
                                            class="w-full bg-gray-50 border border-gray-300 text-gray-900 text-xs rounded-lg p-2.5 dark:bg-gray-700 dark:border-gray-600 dark:text-white focus:ring-blue-500 focus:border-blue-500">
                                            <option value="persen">Persen (%) — Delta Minggu Ini</option>
                                            <option value="angka_biasa">Angka Biasa (Satuan / Qty)</option>
                                        </select>
                                    </div>

                                    {{-- Progres --}}
                                    <div>
                                        <label class="block mb-1 text-xs font-medium text-gray-700 dark:text-gray-300">
                                            <span x-text="row.tipe_progres === 'persen' ? 'Progres Minggu Ini (%)' : 'Progres / Qty'"></span>
                                        </label>
                                        <input type="number" step="0.01" min="0" x-model.number="row.progres" @input="recalcBoronganRow(row)"
                                            class="w-full bg-gray-50 border border-gray-300 text-gray-900 text-xs rounded-lg p-2.5 dark:bg-gray-700 dark:border-gray-600 dark:text-white focus:ring-blue-500 focus:border-blue-500">
                                    </div>

                                    {{-- Nominal SPK / Tarif --}}
                                    <div>
                                        <label class="block mb-1 text-xs font-medium text-gray-700 dark:text-gray-300">
                                            <span x-text="row.tipe_progres === 'persen' ? 'Nominal SPK (100%)' : 'Tarif Satuan (Rp)'"></span>
                                        </label>
                                        <div class="flex">
                                            <span class="inline-flex items-center rounded-l-lg border border-r-0 border-gray-300 bg-gray-100 px-2.5 text-xs text-gray-500 dark:bg-gray-700 dark:border-gray-600 dark:text-gray-400">Rp</span>
                                            <input type="text"
                                                :value="formatRupiah(row.nominal)"
                                                @input="onBoronganMoneyInput($event, row, 'nominal')"
                                                placeholder="0"
                                                class="w-full rounded-r-lg bg-gray-50 border border-gray-300 text-gray-900 text-xs p-2.5 dark:bg-gray-700 dark:border-gray-600 dark:text-white focus:ring-blue-500 focus:border-blue-500">
                                        </div>
                                    </div>

                                    {{-- Jumlah (Auto) --}}
                                    <div>
                                        <label class="block mb-1 text-xs font-medium text-gray-700 dark:text-gray-300">Jumlah (Otomatis)</label>
                                        <input type="text" :value="'Rp ' + formatRupiah(row.jumlah)" readonly
                                            class="w-full bg-gray-100 border border-gray-200 text-xs font-semibold text-gray-900 rounded-lg p-2.5 cursor-not-allowed dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                                    </div>

                                    {{-- Lembur Blok --}}
                                    <div>
                                        <label class="block mb-1 text-xs font-medium text-gray-700 dark:text-gray-300">Blok Lembur (Opsional)</label>
                                        <input type="text" x-model="row.lembur_blok" placeholder="Misal: BC-2A"
                                            class="w-full bg-gray-50 border border-gray-300 text-gray-900 text-xs rounded-lg p-2.5 dark:bg-gray-700 dark:border-gray-600 dark:text-white focus:ring-blue-500 focus:border-blue-500">
                                    </div>

                                    {{-- Lembur Nominal --}}
                                    <div>
                                        <label class="block mb-1 text-xs font-medium text-gray-700 dark:text-gray-300">Nominal Lembur (Rp)</label>
                                        <div class="flex">
                                            <span class="inline-flex items-center rounded-l-lg border border-r-0 border-gray-300 bg-gray-100 px-2.5 text-xs text-gray-500 dark:bg-gray-700 dark:border-gray-600 dark:text-gray-400">Rp</span>
                                            <input type="text"
                                                :value="formatRupiah(row.lembur_nominal)"
                                                @input="onBoronganMoneyInput($event, row, 'lembur_nominal')"
                                                placeholder="0"
                                                class="w-full rounded-r-lg bg-gray-50 border border-gray-300 text-gray-900 text-xs p-2.5 dark:bg-gray-700 dark:border-gray-600 dark:text-white focus:ring-blue-500 focus:border-blue-500">
                                        </div>
                                    </div>

                                    {{-- Kasbon --}}
                                    <div>
                                        <label class="block mb-1 text-xs font-medium text-gray-700 dark:text-gray-300">Potongan Kasbon / Bon (Rp)</label>
                                        <div class="flex">
                                            <span class="inline-flex items-center rounded-l-lg border border-r-0 border-gray-300 bg-gray-100 px-2.5 text-xs text-gray-500 dark:bg-gray-700 dark:border-gray-600 dark:text-gray-400">Rp</span>
                                            <input type="text"
                                                :value="formatRupiah(row.kasbon)"
                                                @input="onBoronganMoneyInput($event, row, 'kasbon')"
                                                placeholder="0"
                                                class="w-full rounded-r-lg bg-gray-50 border border-gray-300 text-gray-900 text-xs p-2.5 dark:bg-gray-700 dark:border-gray-600 dark:text-white focus:ring-blue-500 focus:border-blue-500">
                                        </div>
                                    </div>

                                    {{-- Sisa Upah (Auto) --}}
                                    <div>
                                        <label class="block mb-1 text-xs font-medium text-blue-700 dark:text-blue-300">Sisa Upah / Bersih (Otomatis)</label>
                                        <input type="text" :value="'Rp ' + formatRupiah(row.sisa_upah)" readonly
                                            class="w-full bg-blue-50 border border-blue-200 text-xs font-bold text-blue-700 rounded-lg p-2.5 cursor-not-allowed dark:bg-blue-900/30 dark:border-blue-800 dark:text-blue-200">
                                    </div>

                                    {{-- TTD / Info Transfer --}}
                                    <div class="sm:col-span-2">
                                        <label class="block mb-1 text-xs font-medium text-gray-700 dark:text-gray-300">TTD / Keterangan Transfer</label>
                                        <input type="text" x-model="row.ttd_transfer" placeholder="Contoh: TF BCA 089123 a/n Slamet atau Cash"
                                            class="w-full bg-gray-50 border border-gray-300 text-gray-900 text-xs rounded-lg p-2.5 dark:bg-gray-700 dark:border-gray-600 dark:text-white focus:ring-blue-500 focus:border-blue-500">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </template>
                </div>

                <div class="p-3.5 rounded-xl bg-blue-50 dark:bg-blue-900/20 border border-blue-200 dark:border-blue-800 flex justify-between items-center text-sm">
                    <span class="text-blue-700 dark:text-blue-300 font-medium">Subtotal Upah Borongan (Sisa Bersih)</span>
                    <span class="font-bold text-blue-700 dark:text-blue-200 text-base" x-text="'Rp ' + formatRupiah(boronganGrandTotal())"></span>
                </div>
            </div>
        </div>
    </div>

    {{-- Summary Footer & Submit Controls --}}
    <div class="rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03] p-5 sm:p-6">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-5">
            <div class="p-3.5 rounded-xl bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700">
                <div class="text-xs text-gray-600 dark:text-gray-400">Total Harian ABM</div>
                <div class="text-base font-bold text-gray-900 dark:text-white mt-0.5" x-text="'Rp ' + formatRupiah(dailyGrandTotal('abm'))"></div>
            </div>
            <div class="p-3.5 rounded-xl bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700">
                <div class="text-xs text-gray-600 dark:text-gray-400">Total Harian Mangoon</div>
                <div class="text-base font-bold text-gray-900 dark:text-white mt-0.5" x-text="'Rp ' + formatRupiah(dailyGrandTotal('mangoon'))"></div>
            </div>
            <div class="p-3.5 rounded-xl bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700">
                <div class="text-xs text-gray-600 dark:text-gray-400">Total Borongan</div>
                <div class="text-base font-bold text-gray-900 dark:text-white mt-0.5" x-text="'Rp ' + formatRupiah(boronganGrandTotal())"></div>
            </div>
            <div class="p-3.5 rounded-xl bg-blue-50 dark:bg-blue-900/20 border border-blue-200 dark:border-blue-800">
                <div class="text-xs text-blue-700 dark:text-blue-300 font-medium">Grand Total Pengajuan</div>
                <div class="text-lg font-bold text-blue-700 dark:text-blue-200 mt-0.5" x-text="'Rp ' + formatRupiah(grandTotalAll())"></div>
            </div>
        </div>

        <p x-show="formError" class="mb-3 text-sm text-red-600 font-medium" x-text="formError"></p>

        <div class="flex flex-wrap justify-between items-center gap-3">
            <a href="{{ route('gudang.upahTukang.index') }}"
                class="px-5 py-2.5 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50 dark:bg-gray-800 dark:border-gray-600 dark:text-gray-200 dark:hover:bg-gray-700 transition-colors">
                Batal
            </a>

            <div class="flex flex-wrap gap-2">
                <button type="button" @click="submitForm('draft')"
                    class="px-5 py-2.5 text-sm font-semibold text-gray-800 bg-gray-200 rounded-lg hover:bg-gray-300 dark:bg-gray-700 dark:text-gray-100 dark:hover:bg-gray-600 transition-colors">
                    Simpan Draft
                </button>
                @can('gudang.upah-tukang.pengajuan.submit')
                <button type="button" @click="submitForm('submit')"
                    class="px-6 py-2.5 text-sm font-semibold text-white bg-blue-600 rounded-lg hover:bg-blue-700 transition-colors">
                    {{ ($isRevision ?? false) ? 'Ajukan Ulang ke Manager Produksi' : 'Ajukan ke Manager Produksi' }}
                </button>
                @endcan
            </div>
        </div>
    </div>

    {{-- Hidden Form Draft --}}
    <form x-ref="draftForm" action="{{ $saveDraftRoute }}" method="POST" class="hidden">
        @csrf
        @if($isEdit) @method('PUT') @endif
        <input type="hidden" name="payload" :value="payloadJson">
    </form>

    {{-- Hidden Form Submit --}}
    <form x-ref="submitFormEl" action="{{ $submitRoute }}" method="POST" class="hidden">
        @csrf
        @if($isEdit) @method('PUT') @endif
        <input type="hidden" name="payload" :value="payloadJson">
    </form>

    {{-- ==================== MODAL: AKTIVITAS NORMAL (Exact legacy match) ==================== --}}
    <div x-show="modalAktivitas.open" x-cloak x-transition.opacity
        class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 backdrop-blur-sm"
        @click.self="modalAktivitas.open = false">
        <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-2xl w-full max-w-3xl max-h-[90vh] flex flex-col" @click.stop>
            {{-- Header --}}
            <div class="flex items-start justify-between px-6 py-4 border-b border-gray-200 dark:border-gray-700">
                <div>
                    <h3 class="text-base font-semibold text-gray-900 dark:text-white">Aktivitas Normal</h3>
                    <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5"
                        x-text="modalAktivitas.tukangName + ' — ' + formatTanggalLong(modalAktivitas.tanggal)"></p>
                </div>
                <button type="button" @click="modalAktivitas.open = false"
                    class="text-gray-400 hover:text-gray-600 p-1 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            {{-- Body --}}
            <div class="px-6 py-4 overflow-y-auto flex-1">
                {{-- Tambah Aktivitas Card --}}
                <div class="mb-4 p-4 bg-gray-50 dark:bg-gray-700 rounded-xl">
                    <h4 class="text-sm font-medium text-gray-700 dark:text-gray-200 mb-3">Tambah Aktivitas</h4>
                    <div class="grid grid-cols-1 sm:grid-cols-12 gap-3">
                        <div class="sm:col-span-4">
                            <label class="block text-xs font-medium text-gray-600 dark:text-gray-300 mb-1">Referensi</label>
                            <select x-model="newAktivitas.referensi_jenis" @change="onAktivitasJenisChange()"
                                class="w-full bg-white border border-gray-300 text-gray-900 text-sm rounded-lg p-2.5 dark:bg-gray-800 dark:border-gray-600 dark:text-white">
                                <option value="">-- Pilih --</option>
                                <template x-if="modalAktivitas.tabKey === 'abm'">
                                    <option value="pembangunan_unit">Pembangunan Unit</option>
                                </template>
                                <template x-if="modalAktivitas.tabKey === 'abm'">
                                    <option value="pembangunan_kawasan">Pembangunan Kawasan</option>
                                </template>
                                <template x-if="modalAktivitas.tabKey === 'mangoon'">
                                    <option value="pembangunan_proyek">Pembangunan Proyek</option>
                                </template>
                            </select>
                        </div>
                        <div class="sm:col-span-5 relative col-select2-container">
                            <label class="block text-xs font-medium text-gray-600 dark:text-gray-300 mb-1">Target</label>
                            <select id="select-aktivitas-target" :disabled="!newAktivitas.referensi_jenis"
                                class="w-full bg-white border border-gray-300 text-gray-900 text-sm rounded-lg p-2.5 disabled:bg-gray-100 disabled:text-gray-400 dark:bg-gray-800 dark:border-gray-600 dark:text-white">
                                <option value="">-- Pilih --</option>
                            </select>
                        </div>
                        <div class="sm:col-span-3">
                            <label class="block text-xs font-medium text-gray-600 dark:text-gray-300 mb-1">Jam Kerja</label>
                            <input type="number" x-model.number="newAktivitas.jam" min="1" max="24" placeholder="0"
                                class="w-full bg-white border border-gray-300 text-gray-900 text-sm rounded-lg p-2.5 dark:bg-gray-800 dark:border-gray-600 dark:text-white">
                        </div>
                    </div>
                    <div class="mt-3 flex justify-end">
                        <button type="button" @click="addAktivitasItem()"
                            class="px-4 py-2 text-sm font-medium text-white bg-blue-600 rounded-lg hover:bg-blue-700 flex items-center gap-2">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                            </svg>
                            Tambah Aktivitas
                        </button>
                    </div>
                </div>

                {{-- List Aktivitas --}}
                <div x-show="modalAktivitas.items.length > 0" class="overflow-x-auto rounded-lg border border-gray-200 dark:border-gray-700">
                    <table class="w-full text-sm">
                        <thead class="bg-gray-100 dark:bg-gray-700">
                            <tr>
                                <th class="px-3 py-2 text-left text-xs font-semibold text-gray-700 dark:text-gray-300">Referensi</th>
                                <th class="px-3 py-2 text-left text-xs font-semibold text-gray-700 dark:text-gray-300">Nama</th>
                                <th class="px-3 py-2 text-center text-xs font-semibold text-gray-700 dark:text-gray-300">Jam</th>
                                <th class="px-3 py-2 text-center text-xs font-semibold text-gray-700 dark:text-gray-300">Hapus</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                            <template x-for="(alok, aIdx) in modalAktivitas.items" :key="aIdx">
                                <tr>
                                    <td class="px-3 py-2 text-xs text-gray-600 dark:text-gray-400"
                                        x-text="alok.referensi_jenis === 'pembangunan_unit' ? 'Unit' : (alok.referensi_jenis === 'pembangunan_kawasan' ? 'Kawasan' : 'Proyek')"></td>
                                    <td class="px-3 py-2 text-sm font-medium text-gray-900 dark:text-white"
                                        x-text="getReferensiLabel(alok.referensi_jenis, alok.referensi_id)"></td>
                                    <td class="px-3 py-2 text-center text-gray-900 dark:text-white" x-text="alok.jam + ' Jam'"></td>
                                    <td class="px-3 py-2 text-center">
                                        <button type="button" @click="modalAktivitas.items.splice(aIdx, 1)" class="text-red-500 hover:text-red-700">
                                            <svg class="w-4 h-4 mx-auto" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                    d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                            </svg>
                                        </button>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
                <p x-show="modalAktivitas.items.length === 0" class="text-center text-sm text-gray-500 dark:text-gray-400 py-4">
                    Belum ada aktivitas ditambahkan
                </p>

                {{-- Totals --}}
                <div class="mt-4 p-3 bg-gray-50 dark:bg-gray-700 rounded-xl flex flex-wrap justify-between items-center gap-2">
                    <div class="text-sm">
                        <span class="text-gray-600 dark:text-gray-300">Total Jam Dialokasikan:</span>
                        <span class="font-bold ml-1"
                            :class="getModalAktivitasSisa() === 0 ? 'text-green-600' : (getModalAktivitasSisa() > 0 ? 'text-amber-600' : 'text-red-600')"
                            x-text="getModalAktivitasTotal() + ' Jam'"></span>
                    </div>
                    <div class="text-sm">
                        <span class="text-gray-600 dark:text-gray-300">Sisa:</span>
                        <span class="font-bold ml-1"
                            :class="getModalAktivitasSisa() === 0 ? 'text-green-600' : (getModalAktivitasSisa() > 0 ? 'text-amber-600' : 'text-red-600')"
                            x-text="getModalAktivitasSisa() + ' Jam'"></span>
                    </div>
                    <div class="text-sm">
                        <span class="text-gray-600 dark:text-gray-300">Jam Normal:</span>
                        <span class="font-semibold ml-1 text-gray-900 dark:text-white" x-text="modalAktivitas.jamNormal + ' Jam'"></span>
                    </div>
                </div>
                <p x-show="getModalAktivitasSisa() > 0" class="text-xs text-amber-600 dark:text-amber-400 mt-2 text-center">
                    ℹ Total jam aktivitas kurang dari jam kerja normal (sisa: <span x-text="getModalAktivitasSisa()"></span> jam). Tetap dapat disimpan.
                </p>
                <p x-show="getModalAktivitasSisa() < 0" class="text-xs text-red-500 mt-2 text-center">
                    ⚠ Total jam aktivitas melebihi jam kerja normal (kelebihan: <span x-text="Math.abs(getModalAktivitasSisa())"></span> jam).
                </p>
            </div>

            {{-- Footer --}}
            <div class="px-6 py-4 border-t border-gray-200 dark:border-gray-700 flex justify-end gap-3">
                <button type="button" @click="modalAktivitas.open = false"
                    class="px-4 py-2 text-sm font-medium text-gray-700 bg-gray-100 rounded-lg hover:bg-gray-200 dark:bg-gray-700 dark:text-gray-200">
                    Tutup
                </button>
                <button type="button" @click="saveAktivitasModal()"
                    :disabled="getModalAktivitasSisa() < 0"
                    class="px-4 py-2 text-sm font-semibold text-white bg-blue-600 rounded-lg hover:bg-blue-700 disabled:opacity-50 disabled:cursor-not-allowed">
                    Simpan Aktivitas
                </button>
            </div>
        </div>
    </div>

    {{-- ==================== MODAL: LEMBUR (Exact legacy match) ==================== --}}
    <div x-show="modalLembur.open" x-cloak x-transition.opacity
        class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 backdrop-blur-sm"
        @click.self="modalLembur.open = false">
        <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-2xl w-full max-w-3xl max-h-[90vh] flex flex-col" @click.stop>
            {{-- Header --}}
            <div class="flex items-start justify-between px-6 py-4 border-b border-gray-200 dark:border-gray-700">
                <div>
                    <h3 class="text-base font-semibold text-gray-900 dark:text-white">Input Lembur</h3>
                    <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5"
                        x-text="modalLembur.tukangName + ' — ' + formatTanggalLong(modalLembur.tanggal)"></p>
                </div>
                <button type="button" @click="modalLembur.open = false"
                    class="text-gray-400 hover:text-gray-600 p-1 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            {{-- Body --}}
            <div class="px-6 py-4 overflow-y-auto flex-1">
                {{-- Tambah Baris Lembur --}}
                <div class="mb-4 p-4 bg-gray-50 dark:bg-gray-700 rounded-xl">
                    <h4 class="text-sm font-medium text-gray-700 dark:text-gray-200 mb-3">Tambah Lembur</h4>
                    <div class="grid grid-cols-1 sm:grid-cols-12 gap-3">
                        <div class="sm:col-span-3">
                            <label class="block text-xs font-medium text-gray-600 dark:text-gray-300 mb-1">Referensi</label>
                            <select x-model="newLembur.referensi_jenis" @change="onLemburJenisChange()"
                                class="w-full bg-white border border-gray-300 text-gray-900 text-sm rounded-lg p-2.5 dark:bg-gray-800 dark:border-gray-600 dark:text-white">
                                <option value="">-- Pilih --</option>
                                <template x-if="modalLembur.tabKey === 'abm'">
                                    <option value="pembangunan_unit">Pembangunan Unit</option>
                                </template>
                                <template x-if="modalLembur.tabKey === 'abm'">
                                    <option value="pembangunan_kawasan">Pembangunan Kawasan</option>
                                </template>
                                <template x-if="modalLembur.tabKey === 'mangoon'">
                                    <option value="pembangunan_proyek">Pembangunan Proyek</option>
                                </template>
                            </select>
                        </div>
                        <div class="sm:col-span-3 relative col-select2-container">
                            <label class="block text-xs font-medium text-gray-600 dark:text-gray-300 mb-1">Target</label>
                            <select id="select-lembur-target" :disabled="!newLembur.referensi_jenis"
                                class="w-full bg-white border border-gray-300 text-gray-900 text-sm rounded-lg p-2.5 disabled:bg-gray-100 disabled:text-gray-400 dark:bg-gray-800 dark:border-gray-600 dark:text-white">
                                <option value="">-- Pilih --</option>
                            </select>
                        </div>
                        <div class="sm:col-span-3">
                            <label class="block text-xs font-medium text-gray-600 dark:text-gray-300 mb-1">Jam Lembur</label>
                            <input type="number" x-model.number="newLembur.jam" min="1" placeholder="0"
                                class="w-full bg-white border border-gray-300 text-gray-900 text-sm rounded-lg p-2.5 dark:bg-gray-800 dark:border-gray-600 dark:text-white">
                        </div>
                        <div class="sm:col-span-3">
                            <label class="block text-xs font-medium text-gray-600 dark:text-gray-300 mb-1">Tarif/Jam (Rp)</label>
                            <input type="text"
                                :value="formatRupiah(newLembur.tarif)"
                                @input="onNewLemburTarifInput($event)"
                                placeholder="0"
                                class="w-full bg-white border border-gray-300 text-gray-900 text-sm rounded-lg p-2.5 dark:bg-gray-800 dark:border-gray-600 dark:text-white">
                        </div>
                    </div>
                    <div class="mt-3 flex justify-end">
                        <button type="button" @click="addLemburItem()"
                            class="px-4 py-2 text-sm font-medium text-white bg-orange-500 rounded-lg hover:bg-orange-600 flex items-center gap-2">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                            </svg>
                            Tambah Lembur
                        </button>
                    </div>
                </div>

                {{-- List Lembur --}}
                <div x-show="modalLembur.items.length > 0" class="overflow-x-auto rounded-lg border border-gray-200 dark:border-gray-700">
                    <table class="w-full text-sm">
                        <thead class="bg-gray-100 dark:bg-gray-700">
                            <tr>
                                <th class="px-3 py-2 text-left text-xs font-semibold text-gray-700 dark:text-gray-300">Referensi</th>
                                <th class="px-3 py-2 text-left text-xs font-semibold text-gray-700 dark:text-gray-300">Nama</th>
                                <th class="px-3 py-2 text-center text-xs font-semibold text-gray-700 dark:text-gray-300">Jam</th>
                                <th class="px-3 py-2 text-center text-xs font-semibold text-gray-700 dark:text-gray-300">Tarif/Jam</th>
                                <th class="px-3 py-2 text-right text-xs font-semibold text-gray-700 dark:text-gray-300">Subtotal</th>
                                <th class="px-3 py-2 text-center text-xs font-semibold text-gray-700 dark:text-gray-300">Hapus</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                            <template x-for="(lem, lIdx) in modalLembur.items" :key="lIdx">
                                <tr>
                                    <td class="px-3 py-2 text-xs text-gray-600 dark:text-gray-400"
                                        x-text="lem.referensi_jenis === 'pembangunan_unit' ? 'Unit' : (lem.referensi_jenis === 'pembangunan_kawasan' ? 'Kawasan' : 'Proyek')"></td>
                                    <td class="px-3 py-2 text-sm font-medium text-gray-900 dark:text-white"
                                        x-text="getReferensiLabel(lem.referensi_jenis, lem.referensi_id)"></td>
                                    <td class="px-3 py-2 text-center text-gray-900 dark:text-white" x-text="lem.jam + ' Jam'"></td>
                                    <td class="px-3 py-2 text-center text-xs text-gray-800 dark:text-gray-200" x-text="'Rp ' + formatRupiah(lem.tarif)"></td>
                                    <td class="px-3 py-2 text-right font-semibold text-orange-600" x-text="'Rp ' + formatRupiah(lem.jam * lem.tarif)"></td>
                                    <td class="px-3 py-2 text-center">
                                        <button type="button" @click="modalLembur.items.splice(lIdx, 1)" class="text-red-500 hover:text-red-700">
                                            <svg class="w-4 h-4 mx-auto" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                    d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                            </svg>
                                        </button>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
                <p x-show="modalLembur.items.length === 0" class="text-center text-sm text-gray-500 dark:text-gray-400 py-4">
                    Belum ada lembur ditambahkan
                </p>

                {{-- Totals Lembur --}}
                <div class="mt-4 p-3 bg-orange-50 dark:bg-orange-900/20 rounded-xl flex flex-wrap justify-between items-center gap-2">
                    <div class="text-sm">
                        <span class="text-gray-600 dark:text-gray-300">Total Jam Lembur:</span>
                        <span class="font-bold text-orange-600 ml-1" x-text="getModalLemburTotalJam() + ' Jam'"></span>
                    </div>
                    <div class="text-sm">
                        <span class="text-gray-600 dark:text-gray-300">Total Nominal Lembur:</span>
                        <span class="font-bold text-orange-600 ml-1" x-text="'Rp ' + formatRupiah(getModalLemburTotalNominal())"></span>
                    </div>
                </div>
            </div>

            {{-- Footer --}}
            <div class="px-6 py-4 border-t border-gray-200 dark:border-gray-700 flex justify-end gap-3">
                <button type="button" @click="modalLembur.open = false"
                    class="px-4 py-2 text-sm font-medium text-gray-700 bg-gray-100 rounded-lg hover:bg-gray-200 dark:bg-gray-700 dark:text-gray-200">
                    Tutup
                </button>
                <button type="button" @click="saveLemburModal()"
                    class="px-4 py-2 text-sm font-semibold text-white bg-orange-500 rounded-lg hover:bg-orange-600">
                    Simpan Lembur
                </button>
            </div>
        </div>
    </div>
</div>

@php
    $defaultJumat = now()->isFriday() ? now() : now()->next(\Carbon\Carbon::FRIDAY);
    $defaultSabtu = $defaultJumat->copy()->subDays(6);
@endphp
<script>
function pengajuanUpahMingguanForm() {
    const qcUrlTemplate = @json($qcListUrlTemplate);

    return {
        activeTab: 'abm',
        singleAccordionMode: true,
        nomorPengajuan: @json($nomorPengajuan),
        tanggalPengajuan: @json($pengajuan?->tanggal_pengajuan?->format('Y-m-d') ?? $defaultJumat->format('Y-m-d')),
        periodeMulai: @json($pengajuan?->periode_mulai?->format('Y-m-d') ?? $defaultSabtu->format('Y-m-d')),
        periodeSelesai: @json($pengajuan?->periode_selesai?->format('Y-m-d') ?? $defaultJumat->format('Y-m-d')),
        catatan: @json($pengajuan?->catatan ?? ''),
        payloadJson: '',
        formError: '',

        masterTukang: {
            abm: @json($masterTukangAbm),
            mangoon: @json($masterTukangMangoon),
        },
        masterTukangBorongan: @json($masterTukangBorongan),
        pembangunanUnits: @json($pembangunanUnits),
        pembangunanKawasans: @json($pembangunanKawasans),
        pembangunanProyeks: @json($pembangunanProyeks),

        dailyState: {
            abm: { search: '', selectedIds: [], rows: [] },
            mangoon: { search: '', selectedIds: [], rows: [] },
        },

        boronganRows: [],

        modalAktivitas: { open: false, tabKey: 'abm', tIdx: 0, dIdx: 0, tukangName: '', tanggal: '', jamNormal: 8, items: [] },
        newAktivitas: { referensi_jenis: '', referensi_id: '', jam: 8 },

        modalLembur: { open: false, tabKey: 'abm', tIdx: 0, dIdx: 0, tukangName: '', tanggal: '', items: [] },
        newLembur: { referensi_jenis: '', referensi_id: '', jam: 2, tarif: 25000 },

        init() {
            const existingAbm = @json($existingAbm);
            const existingMangoon = @json($existingMangoon);
            const existingBorongan = @json($existingBorongan);

            if (Array.isArray(existingAbm) && existingAbm.length > 0) {
                this.dailyState.abm.rows = existingAbm.map((r, i) => ({ ...r, _open: i === 0 }));
                this.dailyState.abm.selectedIds = existingAbm.map(r => r.id);
            }
            if (Array.isArray(existingMangoon) && existingMangoon.length > 0) {
                this.dailyState.mangoon.rows = existingMangoon.map((r, i) => ({ ...r, _open: i === 0 }));
                this.dailyState.mangoon.selectedIds = existingMangoon.map(r => r.id);
            }
            if (Array.isArray(existingBorongan) && existingBorongan.length > 0) {
                this.boronganRows = existingBorongan.map((r, i) => ({ ...r, _loadingQc: false, _open: i === 0 }));
            }
        },

        formatToDmy(ymd) {
            if (!ymd) return '';
            const parts = ymd.split('-');
            if (parts.length !== 3) return ymd;
            return `${parts[2]}-${parts[1]}-${parts[0]}`;
        },

        toggleAccordionMode() {
            this.singleAccordionMode = !this.singleAccordionMode;
            if (this.singleAccordionMode) {
                ['abm', 'mangoon'].forEach(tabKey => {
                    let foundOpen = false;
                    this.dailyState[tabKey].rows.forEach(r => {
                        if (r._open && !foundOpen) {
                            foundOpen = true;
                        } else {
                            r._open = false;
                        }
                    });
                });
                let foundB = false;
                this.boronganRows.forEach(r => {
                    if (r._open && !foundB) {
                        foundB = true;
                    } else {
                        r._open = false;
                    }
                });
            }
        },

        toggleDailyAccordion(tabKey, tIdx) {
            const rows = this.dailyState[tabKey].rows;
            const willOpen = !rows[tIdx]._open;
            if (this.singleAccordionMode && willOpen) {
                rows.forEach((r, i) => r._open = (i === tIdx));
            } else {
                rows[tIdx]._open = willOpen;
            }
        },

        closeAllAccordions(tabKey) {
            this.dailyState[tabKey].rows.forEach(r => r._open = false);
        },

        toggleBoronganAccordion(idx) {
            const willOpen = !this.boronganRows[idx]._open;
            if (this.singleAccordionMode && willOpen) {
                this.boronganRows.forEach((r, i) => r._open = (i === idx));
            } else {
                this.boronganRows[idx]._open = willOpen;
            }
        },

        closeAllBoronganAccordions() {
            this.boronganRows.forEach(r => r._open = false);
        },

        generateDateRange() {
            const dates = [];
            if (!this.periodeMulai || !this.periodeSelesai || this.periodeSelesai < this.periodeMulai) return dates;
            let cur = new Date(this.periodeMulai + 'T00:00:00');
            const end = new Date(this.periodeSelesai + 'T00:00:00');
            let guard = 0;
            while (cur <= end && guard < 31) {
                const y = cur.getFullYear();
                const m = String(cur.getMonth() + 1).padStart(2, '0');
                const d = String(cur.getDate()).padStart(2, '0');
                dates.push(`${y}-${m}-${d}`);
                cur.setDate(cur.getDate() + 1);
                guard++;
            }
            return dates;
        },

        rebuildAllDailyDates() {
            const dates = this.generateDateRange();
            ['abm', 'mangoon'].forEach(tabKey => {
                this.dailyState[tabKey].rows.forEach(tRow => {
                    const existingMap = {};
                    (tRow.details || []).forEach(d => existingMap[d.tanggal] = d);
                    tRow.details = dates.map(dt => existingMap[dt] || {
                        tanggal: dt,
                        hadir: true,
                        nominal: Number(tRow.gaji_harian_default || 0),
                        jam_normal: Number(tRow.jam_kerja_default || 8),
                        alokasi_normal: [],
                        alokasi_lembur: [],
                    });
                });
            });
        },

        filteredDailyTukang(tabKey) {
            const q = (this.dailyState[tabKey].search || '').toLowerCase();
            return (this.masterTukang[tabKey] || []).filter(t =>
                !q || t.nama_tukang.toLowerCase().includes(q) || t.kode.toLowerCase().includes(q)
            );
        },

        isAllDailySelected(tabKey) {
            const filtered = this.filteredDailyTukang(tabKey);
            if (filtered.length === 0) return false;
            return filtered.every(t => this.dailyState[tabKey].selectedIds.includes(t.id));
        },

        toggleAllDailyTukang(tabKey, event) {
            const checked = event.target.checked;
            const filtered = this.filteredDailyTukang(tabKey);
            const state = this.dailyState[tabKey];

            if (checked) {
                filtered.forEach(t => {
                    if (!state.selectedIds.includes(t.id)) {
                        this.addDailyTukangRow(tabKey, t, false);
                    }
                });
                if (this.singleAccordionMode && state.rows.length > 0) {
                    state.rows.forEach((r, i) => r._open = (i === 0));
                }
            } else {
                const filteredIds = filtered.map(t => t.id);
                state.selectedIds = state.selectedIds.filter(id => !filteredIds.includes(id));
                state.rows = state.rows.filter(r => !filteredIds.includes(r.id));
            }
        },

        addDailyTukangRow(tabKey, tukang, openThis = true) {
            const state = this.dailyState[tabKey];
            state.selectedIds.push(tukang.id);
            const dates = this.generateDateRange();
            if (this.singleAccordionMode && openThis) {
                state.rows.forEach(r => r._open = false);
            }
            state.rows.push({
                id: tukang.id,
                kode: tukang.kode,
                nama_tukang: tukang.nama_tukang,
                gaji_harian_default: Number(tukang.gaji_harian_default || 0),
                jam_kerja_default: Number(tukang.jam_kerja_default || 8),
                _open: openThis,
                details: dates.map(dt => ({
                    tanggal: dt,
                    hadir: true,
                    nominal: Number(tukang.gaji_harian_default || 0),
                    jam_normal: Number(tukang.jam_kerja_default || 8),
                    alokasi_normal: [],
                    alokasi_lembur: [],
                })),
            });
        },

        toggleDailyTukang(tabKey, tukang) {
            const state = this.dailyState[tabKey];
            const idx = state.selectedIds.indexOf(tukang.id);
            if (idx > -1) {
                state.selectedIds.splice(idx, 1);
                state.rows = state.rows.filter(r => r.id !== tukang.id);
            } else {
                this.addDailyTukangRow(tabKey, tukang, true);
            }
        },

        onDailyNominalInput(event, day) {
            const digits = event.target.value.replace(/\D/g, '');
            day.nominal = parseInt(digits, 10) || 0;
            event.target.value = this.formatRupiah(day.nominal);
        },

        getDailyAlokasiWarning(tRow) {
            return (tRow.details || []).some(d => {
                if (!d.hadir) return false;
                return this.sumJam(d.alokasi_normal) !== Number(d.jam_normal || 0);
            });
        },

        referensiOptions(jenis) {
            if (jenis === 'pembangunan_kawasan') return this.pembangunanKawasans;
            if (jenis === 'pembangunan_proyek') return this.pembangunanProyeks;
            if (jenis === 'pembangunan_unit') return this.pembangunanUnits;
            return [];
        },

        getReferensiLabel(jenis, id) {
            const list = this.referensiOptions(jenis);
            const found = list.find(i => String(i.id) === String(id));
            return found ? found.label : ('#' + id);
        },

        initSelect2Borongan(el, row, field, placeholder, onChangeCb) {
            this.$nextTick(() => {
                if (typeof $ === 'undefined' || !$.fn.select2) return;
                const selectEl = $(el);
                if (selectEl.hasClass('select2-hidden-accessible')) {
                    selectEl.select2('destroy');
                }
                selectEl.select2({
                    dropdownParent: $(document.body),
                    placeholder: placeholder,
                    allowClear: true,
                    width: '100%'
                }).off('change.borongan').on('change.borongan', (e) => {
                    row[field] = e.target.value || '';
                    if (typeof onChangeCb === 'function') onChangeCb();
                });
                selectEl.val(row[field] || '').trigger('change.select2');
            });
        },

        onAktivitasJenisChange() {
            this.newAktivitas.referensi_id = '';
            const options = this.referensiOptions(this.newAktivitas.referensi_jenis);
            this.$nextTick(() => {
                if (typeof $ === 'undefined' || !$.fn.select2) return;
                const selectEl = $('#select-aktivitas-target');
                if (selectEl.hasClass('select2-hidden-accessible')) {
                    selectEl.select2('destroy');
                }
                selectEl.empty().append('<option value="">-- Pilih --</option>');
                options.forEach(item => {
                    selectEl.append(new Option(item.label, String(item.id), false, false));
                });
                selectEl.prop('disabled', !this.newAktivitas.referensi_jenis);
                selectEl.select2({
                    dropdownParent: selectEl.parent(),
                    placeholder: '-- Pilih --',
                    allowClear: true,
                    width: '100%'
                }).off('change.aktivitas').on('change.aktivitas', (e) => {
                    this.newAktivitas.referensi_id = e.target.value || '';
                });
                selectEl.val('').trigger('change.select2');
            });
        },

        openAktivitasModal(tabKey, tIdx, dIdx) {
            const tRow = this.dailyState[tabKey].rows[tIdx];
            const day = tRow.details[dIdx];
            const defaultJenis = tabKey === 'mangoon' ? 'pembangunan_proyek' : 'pembangunan_unit';
            this.newAktivitas = {
                referensi_jenis: defaultJenis,
                referensi_id: '',
                jam: Number(day.jam_normal || 8) - this.sumJam(day.alokasi_normal),
            };
            if (this.newAktivitas.jam < 1) this.newAktivitas.jam = 1;
            this.modalAktivitas = {
                open: true,
                tabKey,
                tIdx,
                dIdx,
                tukangName: tRow.nama_tukang,
                tanggal: day.tanggal,
                jamNormal: Number(day.jam_normal || 0),
                items: JSON.parse(JSON.stringify(day.alokasi_normal || [])),
            };
            this.onAktivitasJenisChange();
        },

        addAktivitasItem() {
            if (!this.newAktivitas.referensi_jenis || !this.newAktivitas.referensi_id || Number(this.newAktivitas.jam) < 1) {
                return;
            }
            this.modalAktivitas.items.push({
                referensi_jenis: this.newAktivitas.referensi_jenis,
                referensi_id: String(this.newAktivitas.referensi_id),
                jam: Number(this.newAktivitas.jam),
            });
            this.newAktivitas.referensi_id = '';
            if (typeof $ !== 'undefined' && $('#select-aktivitas-target').hasClass('select2-hidden-accessible')) {
                $('#select-aktivitas-target').val('').trigger('change.select2');
            }
            const sisa = this.getModalAktivitasSisa();
            this.newAktivitas.jam = sisa > 0 ? sisa : 1;
        },

        getModalAktivitasTotal() {
            return (this.modalAktivitas.items || []).reduce((s, a) => s + Number(a.jam || 0), 0);
        },

        getModalAktivitasSisa() {
            return Number(this.modalAktivitas.jamNormal || 0) - this.getModalAktivitasTotal();
        },

        saveAktivitasModal() {
            const { tabKey, tIdx, dIdx, items } = this.modalAktivitas;
            this.dailyState[tabKey].rows[tIdx].details[dIdx].alokasi_normal = items;
            this.modalAktivitas.open = false;
        },

        onLemburJenisChange() {
            this.newLembur.referensi_id = '';
            const options = this.referensiOptions(this.newLembur.referensi_jenis);
            this.$nextTick(() => {
                if (typeof $ === 'undefined' || !$.fn.select2) return;
                const selectEl = $('#select-lembur-target');
                if (selectEl.hasClass('select2-hidden-accessible')) {
                    selectEl.select2('destroy');
                }
                selectEl.empty().append('<option value="">-- Pilih --</option>');
                options.forEach(item => {
                    selectEl.append(new Option(item.label, String(item.id), false, false));
                });
                selectEl.prop('disabled', !this.newLembur.referensi_jenis);
                selectEl.select2({
                    dropdownParent: selectEl.parent(),
                    placeholder: '-- Pilih --',
                    allowClear: true,
                    width: '100%'
                }).off('change.lembur').on('change.lembur', (e) => {
                    this.newLembur.referensi_id = e.target.value || '';
                });
                selectEl.val('').trigger('change.select2');
            });
        },

        openLemburModal(tabKey, tIdx, dIdx) {
            const tRow = this.dailyState[tabKey].rows[tIdx];
            const day = tRow.details[dIdx];
            this.newLembur = {
                referensi_jenis: tabKey === 'mangoon' ? 'pembangunan_proyek' : 'pembangunan_unit',
                referensi_id: '',
                jam: 2,
                tarif: 25000,
            };
            this.modalLembur = {
                open: true,
                tabKey,
                tIdx,
                dIdx,
                tukangName: tRow.nama_tukang,
                tanggal: day.tanggal,
                items: JSON.parse(JSON.stringify(day.alokasi_lembur || [])),
            };
            this.onLemburJenisChange();
        },

        onNewLemburTarifInput(event) {
            const digits = event.target.value.replace(/\D/g, '');
            this.newLembur.tarif = parseInt(digits, 10) || 0;
            event.target.value = this.formatRupiah(this.newLembur.tarif);
        },

        addLemburItem() {
            if (!this.newLembur.referensi_jenis || !this.newLembur.referensi_id || Number(this.newLembur.jam) < 1) {
                return;
            }
            this.modalLembur.items.push({
                referensi_jenis: this.newLembur.referensi_jenis,
                referensi_id: String(this.newLembur.referensi_id),
                jam: Number(this.newLembur.jam),
                tarif: Number(this.newLembur.tarif || 0),
            });
            this.newLembur.referensi_id = '';
            if (typeof $ !== 'undefined' && $('#select-lembur-target').hasClass('select2-hidden-accessible')) {
                $('#select-lembur-target').val('').trigger('change.select2');
            }
        },

        getModalLemburTotalJam() {
            return (this.modalLembur.items || []).reduce((s, a) => s + Number(a.jam || 0), 0);
        },

        getModalLemburTotalNominal() {
            return (this.modalLembur.items || []).reduce((s, a) => s + (Number(a.jam || 0) * Number(a.tarif || 0)), 0);
        },

        saveLemburModal() {
            const { tabKey, tIdx, dIdx, items } = this.modalLembur;
            this.dailyState[tabKey].rows[tIdx].details[dIdx].alokasi_lembur = items;
            this.modalLembur.open = false;
        },

        sumJam(list) {
            return (list || []).reduce((s, a) => s + Number(a.jam || 0), 0);
        },

        dailyHariMasuk(tRow) {
            return (tRow.details || []).filter(d => d.hadir).length;
        },

        dailyNominalEfektif(day) {
            if (!day.hadir) return 0;
            const base = Number(day.nominal || 0);
            const jamNormal = Number(day.jam_normal || 0);
            const jamAlok = this.sumJam(day.alokasi_normal);
            if (jamNormal <= 0 || jamAlok <= 0) return 0;
            if (jamAlok < jamNormal) {
                return Math.round(base * (jamAlok / jamNormal));
            }
            return base;
        },

        dailyUpahNormal(tRow) {
            return (tRow.details || []).reduce((sum, d) => sum + this.dailyNominalEfektif(d), 0);
        },

        dailyTotalLembur(tRow) {
            return (tRow.details || []).reduce((sum, d) => {
                if (!d.hadir) return sum;
                return sum + (d.alokasi_lembur || []).reduce((ls, a) => ls + (Number(a.jam || 0) * Number(a.tarif || 0)), 0);
            }, 0);
        },

        dailyTotalTukang(tRow) {
            return this.dailyUpahNormal(tRow) + this.dailyTotalLembur(tRow);
        },

        dailyGrandTotal(tabKey) {
            return (this.dailyState[tabKey].rows || []).reduce((sum, r) => sum + this.dailyTotalTukang(r), 0);
        },

        getBoronganTukangName(tukangId) {
            if (!tukangId) return '';
            const t = this.masterTukangBorongan.find(item => String(item.id) === String(tukangId));
            return t ? t.nama_tukang : '';
        },

        addBoronganRow() {
            if (this.singleAccordionMode) {
                this.boronganRows.forEach(r => r._open = false);
            }
            this.boronganRows.push({
                tukang_id: '',
                pembangunan_unit_id: '',
                pembangunan_unit_qc_id: '',
                qc_urutan_ke: null,
                qc_options: [],
                _loadingQc: false,
                _open: true,
                pekerjaan: '',
                blok: '',
                keterangan: '',
                tipe_progres: 'persen',
                progres: 0,
                nominal: 0,
                jumlah: 0,
                lembur_blok: '',
                lembur_nominal: 0,
                kasbon: 0,
                sisa_upah: 0,
                ttd_transfer: '',
            });
        },

        removeBoronganRow(idx) {
            const row = this.boronganRows[idx];
            const tukangName = this.getBoronganTukangName(row?.tukang_id) || 'Baris #' + (idx + 1);
            Swal.fire({
                title: 'Hapus baris borongan?',
                text: `Baris pekerjaan untuk "${tukangName}" akan dihapus dari pengajuan ini.`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#6b7280',
                confirmButtonText: 'Ya, hapus!',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (result.isConfirmed) {
                    this.boronganRows.splice(idx, 1);
                }
            });
        },

        onBoronganTukangChange(row) {
            const tukang = this.masterTukangBorongan.find(t => String(t.id) === String(row.tukang_id));
            if (tukang && !row.ttd_transfer) {
                const parts = [];
                if (tukang.nama_bank) parts.push(tukang.nama_bank);
                if (tukang.nomor_rekening) parts.push(tukang.nomor_rekening);
                if (tukang.atas_nama_rekening) parts.push('a/n ' + tukang.atas_nama_rekening);
                if (parts.length > 0) row.ttd_transfer = 'TF ' + parts.join(' ');
            }
        },

        async onBoronganUnitChange(row) {
            row.pembangunan_unit_qc_id = '';
            row.qc_urutan_ke = null;
            row.qc_options = [];

            if (!row.pembangunan_unit_id) return;

            const unitObj = this.pembangunanUnits.find(u => String(u.id) === String(row.pembangunan_unit_id));
            if (unitObj) {
                row.blok = unitObj.label;
            }

            row._loadingQc = true;
            try {
                const url = qcUrlTemplate.replace('__UNIT_ID__', row.pembangunan_unit_id);
                const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
                const json = await res.json();
                if (json && json.success && Array.isArray(json.data)) {
                    row.qc_options = json.data;
                }
            } catch (e) {
                console.error('Gagal mengambil daftar QC:', e);
            } finally {
                row._loadingQc = false;
            }
        },

        onBoronganQcChange(row) {
            const qc = (row.qc_options || []).find(q => String(q.id) === String(row.pembangunan_unit_qc_id));
            row.qc_urutan_ke = qc ? qc.qc_urutan_ke : null;
        },

        onBoronganMoneyInput(event, row, field) {
            const digits = event.target.value.replace(/\D/g, '');
            row[field] = parseInt(digits, 10) || 0;
            event.target.value = this.formatRupiah(row[field]);
            this.recalcBoronganRow(row);
        },

        recalcBoronganRow(row) {
            const progres = Number(row.progres || 0);
            const nominal = Number(row.nominal || 0);
            const jumlah = row.tipe_progres === 'persen'
                ? Math.round(((progres / 100) * nominal) * 100) / 100
                : Math.round((progres * nominal) * 100) / 100;
            row.jumlah = jumlah;
            const lembur = Number(row.lembur_nominal || 0);
            const kasbon = Number(row.kasbon || 0);
            row.sisa_upah = Math.round(((jumlah + lembur) - kasbon) * 100) / 100;
        },

        boronganGrandTotal() {
            return (this.boronganRows || []).reduce((sum, r) => sum + Number(r.sisa_upah || 0), 0);
        },

        grandTotalAll() {
            return this.dailyGrandTotal('abm') + this.dailyGrandTotal('mangoon') + this.boronganGrandTotal();
        },

        buildDailyPayload(tabKey) {
            return (this.dailyState[tabKey].rows || []).map(tRow => ({
                tukang_id: tRow.id,
                gaji_harian_default_snapshot: tRow.gaji_harian_default,
                jam_default_snapshot: tRow.jam_kerja_default,
                details: (tRow.details || []).map(d => ({
                    tanggal: d.tanggal,
                    status_kehadiran: !!d.hadir,
                    nominal_harian_final: d.hadir ? Number(d.nominal || 0) : 0,
                    jam_kerja: d.hadir ? Number(d.jam_normal || 0) : 0,
                    alokasi_normal: d.hadir ? (d.alokasi_normal || []) : [],
                    alokasi_lembur: d.hadir ? (d.alokasi_lembur || []) : [],
                })),
            }));
        },

        submitForm(mode) {
            this.formError = '';

            if (!this.periodeMulai || !this.periodeSelesai || this.periodeSelesai < this.periodeMulai) {
                this.formError = 'Periode mulai dan selesai tidak valid.';
                return;
            }

            if (mode === 'submit' && this.dailyState.abm.rows.length === 0 && this.dailyState.mangoon.rows.length === 0 && this.boronganRows.length === 0) {
                this.formError = 'Minimal harus mengisi satu data pada Tab ABM, Mangoon, atau Borongan sebelum diajukan.';
                return;
            }

            // Validasi aktivitas normal harian: tidak boleh 0 jam selama toggle Hadir aktif
            for (const tabKey of ['abm', 'mangoon']) {
                const labelTab = tabKey === 'abm' ? 'Upah Harian ABM' : 'Upah Harian Mangoon';
                const rows = this.dailyState[tabKey].rows || [];
                for (let tIdx = 0; tIdx < rows.length; tIdx++) {
                    const tRow = rows[tIdx];
                    for (const d of (tRow.details || [])) {
                        if (!d.hadir) continue;
                        const totalJam = this.sumJam(d.alokasi_normal);
                        if (totalJam <= 0) {
                            this.activeTab = tabKey;
                            rows.forEach((r, i) => r._open = (i === tIdx));
                            const msg = `${labelTab} — ${tRow.nama_tukang} (${this.formatDateShort(d.tanggal)}): aktivitas normal masih 0 jam. Isi aktivitas atau matikan toggle Hadir.`;
                            this.formError = msg;
                            Swal.fire({
                                title: 'Aktivitas Belum Diisi',
                                text: msg,
                                icon: 'warning',
                                confirmButtonColor: '#2563eb',
                                confirmButtonText: 'Periksa'
                            });
                            return;
                        }
                        if (Number(d.jam_normal || 0) > 0 && totalJam > Number(d.jam_normal)) {
                            this.activeTab = tabKey;
                            rows.forEach((r, i) => r._open = (i === tIdx));
                            const msg = `${labelTab} — ${tRow.nama_tukang} (${this.formatDateShort(d.tanggal)}): total jam aktivitas (${totalJam} jam) melebihi jam normal (${d.jam_normal} jam).`;
                            this.formError = msg;
                            Swal.fire({
                                title: 'Jam Aktivitas Melebihi Batas',
                                text: msg,
                                icon: 'warning',
                                confirmButtonColor: '#2563eb',
                                confirmButtonText: 'Periksa'
                            });
                            return;
                        }
                    }
                }
            }

            const payload = {
                tanggal_pengajuan: this.tanggalPengajuan,
                periode_mulai: this.periodeMulai,
                periode_selesai: this.periodeSelesai,
                catatan: this.catatan,
                harian_abm: this.buildDailyPayload('abm'),
                harian_mangoon: this.buildDailyPayload('mangoon'),
                borongan: this.boronganRows.map(r => ({
                    tukang_id: r.tukang_id,
                    pembangunan_unit_id: r.pembangunan_unit_id || null,
                    pembangunan_unit_qc_id: r.pembangunan_unit_qc_id || null,
                    qc_urutan_ke: r.qc_urutan_ke,
                    pekerjaan: r.pekerjaan,
                    blok: r.blok,
                    keterangan: r.keterangan,
                    tipe_progres: r.tipe_progres,
                    progres: Number(r.progres || 0),
                    nominal: Number(r.nominal || 0),
                    lembur_blok: r.lembur_blok,
                    lembur_nominal: Number(r.lembur_nominal || 0),
                    kasbon: Number(r.kasbon || 0),
                    ttd_transfer: r.ttd_transfer,
                })),
            };

            const isSubmit = mode === 'submit';
            Swal.fire({
                title: isSubmit ? 'Ajukan ke Manager Produksi?' : 'Simpan sebagai draft?',
                text: isSubmit
                    ? 'Pengajuan akan dikunci dan dikirim ke Manager Produksi untuk diperiksa.'
                    : 'Data pengajuan akan disimpan sementara sebagai draft dan dapat diedit kembali.',
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: isSubmit ? '#2563eb' : '#4b5563',
                cancelButtonColor: '#6b7280',
                confirmButtonText: isSubmit ? 'Ya, Ajukan!' : 'Ya, Simpan Draft!',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (!result.isConfirmed) return;
                this.payloadJson = JSON.stringify(payload);
                this.$nextTick(() => {
                    if (isSubmit) {
                        this.$refs.submitFormEl.submit();
                    } else {
                        this.$refs.draftForm.submit();
                    }
                });
            });
        },

        formatRupiah(val) {
            return Number(val || 0).toLocaleString('id-ID');
        },

        formatDateShort(dateStr) {
            if (!dateStr) return '-';
            const d = new Date(dateStr + 'T00:00:00');
            return d.toLocaleDateString('id-ID', { weekday: 'short', day: '2-digit', month: 'short', year: 'numeric' });
        },

        formatTanggalLong(dateStr) {
            if (!dateStr) return '-';
            const d = new Date(dateStr + 'T00:00:00');
            return d.toLocaleDateString('id-ID', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
        },
    };
}
</script>
@endsection
