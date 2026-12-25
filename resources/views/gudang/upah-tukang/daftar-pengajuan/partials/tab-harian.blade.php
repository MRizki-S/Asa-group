{{-- Daily wage tab partial matching existing Upah Harian Tukang UI --}}
<div class="space-y-5">
    {{-- Card: Pilih Tukang --}}
    <div class="rounded-xl border border-gray-200 bg-white dark:border-gray-700 dark:bg-white/[0.03] overflow-hidden">
        <div class="px-5 py-3.5 border-b border-gray-100 dark:border-gray-700 flex flex-wrap items-center justify-between gap-2">
            <h4 class="text-sm font-semibold text-gray-800 dark:text-white">Daftar Tukang {{ $tabKey === 'abm' ? 'ABM' : 'Mangoon' }}</h4>
            <span class="text-sm text-gray-600 dark:text-gray-400">
                Total Dipilih:
                <span class="font-semibold text-blue-600 dark:text-blue-400" x-text="dailyState['{{ $tabKey }}'].selectedIds.length + ' Orang'"></span>
            </span>
        </div>

        <div class="px-5 py-4">
            {{-- Search --}}
            <div class="mb-4 relative">
                <div class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none">
                    <svg class="w-4 h-4 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                </div>
                <input type="text" x-model="dailyState['{{ $tabKey }}'].search" placeholder="Cari nama atau kode tukang..."
                    class="w-full pl-10 pr-4 py-2.5 bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg dark:bg-gray-700 dark:border-gray-600 dark:text-white focus:ring-blue-500 focus:border-blue-500">
            </div>

            {{-- Table Tukang --}}
            <div class="overflow-x-auto rounded-lg border border-gray-200 dark:border-gray-700">
                <table class="w-full text-sm text-left text-gray-700 dark:text-gray-300">
                    <thead class="bg-gray-100 dark:bg-gray-700 text-xs uppercase text-gray-700 dark:text-gray-300">
                        <tr>
                            <th class="px-4 py-3 w-12">
                                <input type="checkbox"
                                    @change="toggleAllDailyTukang('{{ $tabKey }}', $event)"
                                    :checked="isAllDailySelected('{{ $tabKey }}')"
                                    title="Pilih / Batal Pilih Semua"
                                    class="w-4 h-4 text-blue-600 rounded border-gray-300 focus:ring-blue-500 cursor-pointer">
                            </th>
                            <th class="px-4 py-3">Kode</th>
                            <th class="px-4 py-3">Nama Tukang</th>
                            <th class="px-4 py-3">Gaji Default</th>
                            <th class="px-4 py-3">Jam Default</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                        <template x-for="tukang in filteredDailyTukang('{{ $tabKey }}')" :key="tukang.id">
                            <tr @click="toggleDailyTukang('{{ $tabKey }}', tukang)"
                                :class="dailyState['{{ $tabKey }}'].selectedIds.includes(tukang.id) ? 'bg-blue-50 dark:bg-blue-900/20' : 'bg-white dark:bg-transparent'"
                                class="hover:bg-gray-50 dark:hover:bg-gray-700/50 cursor-pointer transition-colors select-none">
                                <td class="px-4 py-3">
                                    <input type="checkbox"
                                        :checked="dailyState['{{ $tabKey }}'].selectedIds.includes(tukang.id)"
                                        @click.stop="toggleDailyTukang('{{ $tabKey }}', tukang)"
                                        class="w-4 h-4 text-blue-600 rounded border-gray-300 focus:ring-blue-500 cursor-pointer">
                                </td>
                                <td class="px-4 py-3 font-mono text-xs text-gray-600 dark:text-gray-400" x-text="tukang.kode"></td>
                                <td class="px-4 py-3 font-medium text-gray-900 dark:text-white" x-text="tukang.nama_tukang"></td>
                                <td class="px-4 py-3 text-gray-800 dark:text-gray-200" x-text="'Rp ' + formatRupiah(tukang.gaji_harian_default)"></td>
                                <td class="px-4 py-3 text-gray-800 dark:text-gray-200" x-text="tukang.jam_kerja_default + ' Jam'"></td>
                            </tr>
                        </template>
                        <tr x-show="filteredDailyTukang('{{ $tabKey }}').length === 0">
                            <td colspan="5" class="px-4 py-8 text-center text-gray-500 dark:text-gray-400">Tidak ada data tukang aktif.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- Card: Detail Aktivitas Tukang --}}
    <div x-show="dailyState['{{ $tabKey }}'].rows.length > 0"
        class="rounded-xl border border-gray-200 bg-white dark:border-gray-700 dark:bg-white/[0.03] overflow-hidden">
        <div class="px-5 py-3.5 border-b border-gray-100 dark:border-gray-700 flex flex-wrap items-center justify-between gap-2">
            <h4 class="text-sm font-semibold text-gray-800 dark:text-white">Detail Aktivitas Tukang</h4>
            {{-- Accordion Controls --}}
            <div class="flex flex-wrap items-center gap-2">
                <button type="button" @click="toggleAccordionMode()"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-medium rounded-lg border transition-colors"
                    :class="singleAccordionMode
                        ? 'bg-blue-50 border-blue-200 text-blue-700 hover:bg-blue-100 dark:bg-blue-900/30 dark:border-blue-700 dark:text-blue-300'
                        : 'bg-gray-100 border-gray-300 text-gray-700 hover:bg-gray-200 dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200'">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M4 6h16M4 12h16M4 18h16" />
                    </svg>
                    <span x-text="singleAccordionMode ? 'Mode: 1 Terbuka' : 'Mode: Multi Terbuka'"></span>
                </button>
                <button type="button" @click="closeAllAccordions('{{ $tabKey }}')"
                    class="inline-flex items-center gap-1 px-3 py-1.5 text-xs font-medium rounded-lg border border-gray-300 bg-white text-gray-700 hover:bg-gray-100 dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200 dark:hover:bg-gray-600 transition-colors">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 15l7-7 7 7" />
                    </svg>
                    Tutup Semua
                </button>
            </div>
        </div>

        <div class="p-4 sm:p-5 space-y-3">
            <template x-for="(tRow, tIdx) in dailyState['{{ $tabKey }}'].rows" :key="tRow.id">
                <div class="border border-gray-200 dark:border-gray-700 rounded-xl overflow-hidden">
                    {{-- Accordion Header --}}
                    <button type="button" @click="toggleDailyAccordion('{{ $tabKey }}', tIdx)"
                        class="w-full flex flex-wrap items-center justify-between gap-2 px-5 py-3.5 bg-gray-50 dark:bg-gray-800 hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors text-left">
                        <div class="flex flex-wrap items-center gap-2.5">
                            <span class="text-sm font-semibold text-gray-900 dark:text-white" x-text="tRow.nama_tukang"></span>
                            <span class="text-xs text-gray-500 dark:text-gray-400 font-mono" x-text="tRow.kode"></span>
                            <span class="inline-flex items-center gap-1 text-xs font-medium px-2 py-0.5 rounded-full"
                                :class="getDailyAlokasiWarning(tRow) ? 'bg-red-100 text-red-700 dark:bg-red-900/40 dark:text-red-300' : 'bg-green-100 text-green-700 dark:bg-green-900/40 dark:text-green-300'">
                                <span x-text="getDailyAlokasiWarning(tRow) ? '⚠ Ada alokasi belum lengkap' : '✓ Siap'"></span>
                            </span>
                        </div>
                        <div class="flex items-center gap-4">
                            <div class="text-right text-xs text-gray-600 dark:text-gray-300 hidden sm:block">
                                <span x-text="dailyHariMasuk(tRow) + ' hari masuk'"></span> ·
                                <span class="font-semibold text-blue-600 dark:text-blue-400" x-text="'Rp ' + formatRupiah(dailyTotalTukang(tRow))"></span>
                            </div>
                            <svg class="w-4 h-4 text-gray-500 transition-transform duration-200"
                                :class="tRow._open ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                            </svg>
                        </div>
                    </button>

                    {{-- Accordion Body --}}
                    <div x-show="tRow._open">
                        <div class="overflow-x-auto bg-white dark:bg-transparent">
                            <table class="w-full text-sm text-left">
                                <thead class="bg-gray-50 dark:bg-gray-800 border-b border-gray-200 dark:border-gray-700">
                                    <tr>
                                        <th class="px-4 py-2.5 text-xs font-semibold text-gray-700 dark:text-gray-300 whitespace-nowrap">Tanggal</th>
                                        <th class="px-4 py-2.5 text-xs font-semibold text-gray-700 dark:text-gray-300 text-center">Hadir</th>
                                        <th class="px-4 py-2.5 text-xs font-semibold text-gray-700 dark:text-gray-300">Nominal Harian</th>
                                        <th class="px-4 py-2.5 text-xs font-semibold text-gray-700 dark:text-gray-300 text-center">Jam Normal</th>
                                        <th class="px-4 py-2.5 text-xs font-semibold text-gray-700 dark:text-gray-300 text-center">Aktivitas Normal</th>
                                        <th class="px-4 py-2.5 text-xs font-semibold text-gray-700 dark:text-gray-300 text-center">Lembur</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                                    <template x-for="(day, dIdx) in tRow.details" :key="day.tanggal">
                                        <tr class="hover:bg-gray-50/60 dark:hover:bg-gray-800/50">
                                            <td class="px-4 py-2.5 whitespace-nowrap text-sm font-medium text-gray-900 dark:text-white"
                                                x-text="formatDateShort(day.tanggal)"></td>
                                            <td class="px-4 py-2.5 text-center">
                                                <label class="relative inline-flex items-center cursor-pointer">
                                                    <input type="checkbox" x-model="day.hadir" class="sr-only peer">
                                                    <div class="w-9 h-5 bg-gray-200 peer-focus:outline-none rounded-full peer dark:bg-gray-700 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:start-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-blue-600"></div>
                                                </label>
                                            </td>
                                            <td class="px-4 py-2.5">
                                                <div class="flex items-center gap-1 min-w-[130px]">
                                                    <span class="text-xs text-gray-500">Rp</span>
                                                    <input type="text"
                                                        :value="formatRupiah(day.nominal)"
                                                        @input="onDailyNominalInput($event, day)"
                                                        :disabled="!day.hadir"
                                                        class="w-full bg-gray-50 border border-gray-300 text-gray-900 text-xs rounded p-1.5 disabled:bg-gray-100 disabled:text-gray-400 disabled:cursor-not-allowed dark:bg-gray-700 dark:border-gray-600 dark:text-white focus:ring-blue-500 focus:border-blue-500">
                                                </div>
                                                <p x-show="day.hadir && sumJam(day.alokasi_normal) > 0 && sumJam(day.alokasi_normal) < Number(day.jam_normal || 0)"
                                                    class="mt-1 text-[11px] font-medium text-amber-600 dark:text-amber-400 whitespace-nowrap"
                                                    x-text="'Dipotong: Rp ' + formatRupiah(dailyNominalEfektif(day)) + ' (' + sumJam(day.alokasi_normal) + '/' + day.jam_normal + 'j)'"></p>
                                                <p x-show="day.hadir && sumJam(day.alokasi_normal) === 0"
                                                    class="mt-1 text-[11px] font-medium text-red-600 dark:text-red-400 whitespace-nowrap">
                                                    Wajib isi aktivitas / matikan hadir
                                                </p>
                                            </td>
                                            <td class="px-4 py-2.5 text-center">
                                                <input type="number" min="0" max="24" x-model.number="day.jam_normal" :disabled="!day.hadir"
                                                    class="w-16 bg-gray-50 border border-gray-300 text-gray-900 text-xs rounded p-1.5 text-center disabled:bg-gray-100 disabled:text-gray-400 disabled:cursor-not-allowed dark:bg-gray-700 dark:border-gray-600 dark:text-white focus:ring-blue-500 focus:border-blue-500">
                                            </td>
                                            <td class="px-4 py-2.5 text-center">
                                                <button type="button" @click="openAktivitasModal('{{ $tabKey }}', tIdx, dIdx)" :disabled="!day.hadir"
                                                    class="inline-flex items-center gap-1 text-xs font-medium px-2.5 py-1 rounded-md transition-colors disabled:opacity-40 disabled:cursor-not-allowed"
                                                    :class="day.alokasi_normal.length > 0
                                                        ? (sumJam(day.alokasi_normal) === Number(day.jam_normal) ? 'bg-green-100 text-green-700 hover:bg-green-200' : 'bg-red-100 text-red-700 hover:bg-red-200')
                                                        : 'bg-blue-100 text-blue-700 hover:bg-blue-200'">
                                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                            d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                                                    </svg>
                                                    <span x-text="day.alokasi_normal.length > 0 ? sumJam(day.alokasi_normal) + '/' + day.jam_normal + ' Jam' : 'Detail Aktivitas'"></span>
                                                </button>
                                            </td>
                                            <td class="px-4 py-2.5 text-center">
                                                <button type="button" @click="openLemburModal('{{ $tabKey }}', tIdx, dIdx)" :disabled="!day.hadir"
                                                    class="inline-flex items-center gap-1 text-xs font-medium px-2.5 py-1 rounded-md transition-colors disabled:opacity-40 disabled:cursor-not-allowed"
                                                    :class="day.alokasi_lembur.length > 0 ? 'bg-orange-100 text-orange-700 hover:bg-orange-200' : 'bg-gray-100 text-gray-700 hover:bg-gray-200 dark:bg-gray-700 dark:text-gray-300'">
                                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                            d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                                    </svg>
                                                    <span x-text="day.alokasi_lembur.length > 0 ? sumJam(day.alokasi_lembur) + ' Jam Lembur' : 'Tambah Lembur'"></span>
                                                </button>
                                            </td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                        </div>

                        {{-- Ringkasan Tukang --}}
                        <div class="px-5 py-3 bg-gray-50 dark:bg-gray-800 border-t border-gray-200 dark:border-gray-700">
                            <div class="flex flex-wrap gap-6 text-sm">
                                <div>
                                    <span class="text-gray-600 dark:text-gray-400">Hari Masuk:</span>
                                    <span class="font-semibold text-gray-900 dark:text-white ml-1" x-text="dailyHariMasuk(tRow) + ' Hari'"></span>
                                </div>
                                <div>
                                    <span class="text-gray-600 dark:text-gray-400">Upah Normal:</span>
                                    <span class="font-semibold text-gray-900 dark:text-white ml-1" x-text="'Rp ' + formatRupiah(dailyUpahNormal(tRow))"></span>
                                </div>
                                <div>
                                    <span class="text-gray-600 dark:text-gray-400">Total Lembur:</span>
                                    <span class="font-semibold text-orange-600 ml-1" x-text="'Rp ' + formatRupiah(dailyTotalLembur(tRow))"></span>
                                </div>
                                <div class="ml-auto">
                                    <span class="text-gray-600 dark:text-gray-400">Total:</span>
                                    <span class="font-bold text-blue-600 dark:text-blue-400 text-base ml-1" x-text="'Rp ' + formatRupiah(dailyTotalTukang(tRow))"></span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </template>
        </div>
    </div>

    <div class="p-3.5 rounded-xl bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 flex justify-between items-center text-sm">
        <span class="text-gray-700 dark:text-gray-300 font-medium">Subtotal {{ $tabTitle }}</span>
        <span class="font-bold text-blue-600 dark:text-blue-400 text-base" x-text="'Rp ' + formatRupiah(dailyGrandTotal('{{ $tabKey }}'))"></span>
    </div>
</div>
