<div x-show="tab === 'qc'" class="pt-6 space-y-4">

    {{-- Banner Kalkulasi Total Bobot QC --}}
    <div class="p-4 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 shadow-sm flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div class="flex-1">
            <div class="flex items-center justify-between mb-1.5">
                <span class="text-xs font-bold text-gray-700 dark:text-gray-300 uppercase tracking-wider flex items-center gap-1.5">
                    <svg class="w-4 h-4 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                    </svg>
                    Total Bobot Langkah QC (Target: 100%)
                </span>
                <span class="px-2.5 py-0.5 text-xs font-bold rounded-full border transition-colors"
                    :class="Math.abs(totalQcBobot() - 100) <= 0.5 ? 'bg-green-50 text-green-700 border-green-200 dark:bg-green-900/30 dark:text-green-300 dark:border-green-800' : 'bg-red-50 text-red-700 border-red-200 dark:bg-red-900/30 dark:text-red-300 dark:border-red-800'">
                    <span x-text="totalQcBobot()"></span>% / 100%
                </span>
            </div>
            <div class="w-full bg-gray-100 rounded-full h-2 dark:bg-gray-700 overflow-hidden">
                <div class="h-full rounded-full transition-all duration-300"
                    :class="Math.abs(totalQcBobot() - 100) <= 0.5 ? 'bg-green-500' : (totalQcBobot() > 100 ? 'bg-red-500' : 'bg-yellow-500')"
                    :style="`width: ${Math.min(100, Math.max(0, totalQcBobot()))}%`"></div>
            </div>
            <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-1.5" x-show="Math.abs(totalQcBobot() - 100) > 0.5">
                <span class="text-red-500 font-semibold">* Total bobot QC belum 100%.</span> Klik tombol 'Bagi Rata QC' untuk membagi otomatis atau sesuaikan manual pada masing-masing langkah.
            </p>
        </div>
        <div class="flex items-center gap-2">
            <button type="button" @click="autoBalanceQc()"
                class="px-3.5 py-2 text-xs font-semibold text-blue-700 bg-blue-50 dark:bg-blue-900/20 border border-blue-200 dark:border-blue-800 rounded-lg hover:bg-blue-100 dark:hover:bg-blue-900/40 transition flex items-center gap-1.5 shadow-sm whitespace-nowrap">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                </svg>
                Bagi Rata QC
            </button>
        </div>
    </div>

    {{-- Looping Langkah QC --}}
    <template x-for="(qc, index) in qcGroups" :key="index">
        <div class="rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 p-5 shadow-sm space-y-4">
            {{-- Header Langkah QC --}}
            <div class="flex flex-col md:flex-row md:items-end gap-3">
                <div class="w-full md:w-20">
                    <label class="block mb-1 text-[10px] font-bold text-gray-400 uppercase tracking-wider">Urutan</label>
                    <template x-if="index === 0">
                        <input type="number" :name="`qc[${index}][qc_ke]`" x-model.number="qc.qc_ke" min="0" step="1"
                            @input="recalculateQcKe()"
                            class="w-full bg-white dark:bg-gray-700 border border-blue-400 dark:border-blue-500 text-center font-bold text-blue-600 dark:text-blue-300 rounded-lg p-2.5 focus:ring-2 focus:ring-blue-500/30 text-sm" />
                    </template>
                    <template x-if="index !== 0">
                        <input type="text" :name="`qc[${index}][qc_ke]`" x-model="qc.qc_ke" readonly
                            class="w-full bg-gray-50 dark:bg-gray-700 border border-gray-200 dark:border-gray-700 text-center font-bold text-gray-600 dark:text-gray-300 rounded-lg p-2.5 cursor-not-allowed text-sm" />
                    </template>
                </div>
                <div class="flex-1">
                    <label class="block mb-1 text-[10px] font-bold text-gray-400 uppercase tracking-wider">Nama Langkah QC</label>
                    <input type="text" :name="`qc[${index}][nama_qc]`" x-model="qc.nama_qc" required
                        class="w-full bg-white dark:bg-gray-700 border border-gray-200 dark:border-gray-700 text-gray-900 dark:text-white text-sm rounded-lg p-2.5" />
                </div>
                <div class="w-full md:w-32">
                    <label class="block mb-1 text-[10px] font-bold text-gray-400 uppercase tracking-wider">Bobot QC (%)</label>
                    <div class="relative">
                        <input type="number" step="0.01" min="0" max="100" :name="`qc[${index}][bobot]`" x-model.number="qc.bobot" required
                            placeholder="0.00"
                            class="w-full bg-white dark:bg-gray-700 border border-blue-300 dark:border-blue-600 text-center font-bold text-blue-700 dark:text-blue-300 text-sm rounded-lg p-2.5 pr-7 focus:ring-2 focus:ring-blue-500" />
                        <span class="absolute right-2.5 top-1/2 -translate-y-1/2 text-xs font-bold text-gray-400 pointer-events-none">%</span>
                    </div>
                </div>
                <div class="flex gap-2 pb-0.5">
                    <button type="button" @click="addTugas(index)"
                        class="inline-flex items-center px-3.5 py-2.5 text-xs font-semibold text-blue-700 bg-blue-50 dark:bg-blue-900/20 rounded-lg hover:bg-blue-100 border border-blue-100 dark:border-blue-800 transition">
                        <svg class="w-4 h-4 me-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6" />
                        </svg>
                        Tambah Tugas
                    </button>
                    <button type="button" @click="removeQc(index)"
                        class="inline-flex items-center px-3 py-2.5 text-xs font-semibold text-red-700 bg-red-50 dark:bg-red-900/20 rounded-lg hover:bg-red-100 border border-red-100 dark:border-red-800 transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                        </svg>
                    </button>
                </div>
            </div>

            {{-- Container Daftar Tugas / Sub-Pekerjaan --}}
            <div class="bg-gray-50 dark:bg-gray-900/50 p-4 rounded-xl border border-dashed border-gray-200 dark:border-gray-700 space-y-3">
                <div class="flex items-center justify-between border-b border-gray-200/80 dark:border-gray-700/80 pb-2">
                    <div class="flex items-center gap-2">
                        <span class="text-[11px] font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                            Tugas di <span class="text-blue-600 dark:text-blue-400" x-text="qc.nama_qc || `QC-${qc.qc_ke}`"></span>
                        </span>
                        <span class="text-[10px] text-gray-400 font-medium">(Skala 100% per QC)</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="px-2 py-0.5 text-[10px] font-bold rounded-md border"
                            :class="Math.abs(totalTaskBobot(index) - 100) <= 0.5 ? 'bg-green-50 text-green-700 border-green-200 dark:bg-green-900/30 dark:text-green-300 dark:border-green-800' : 'bg-red-50 text-red-700 border-red-200 dark:bg-red-900/30 dark:text-red-300 dark:border-red-800'">
                            Total Tugas: <span x-text="totalTaskBobot(index)"></span>%
                        </span>
                        <button type="button" @click="autoBalanceTasks(index)"
                            class="px-2 py-1 text-[10px] font-medium text-blue-600 bg-white dark:bg-gray-800 border border-blue-200 dark:border-blue-700 rounded hover:bg-blue-50 dark:hover:bg-gray-700 transition">
                            Bagi Rata Tugas
                        </button>
                    </div>
                </div>

                {{-- Baris Tugas --}}
                <template x-for="(tugas, tIndex) in qc.tugas" :key="tIndex">
                    <div class="flex items-center gap-2 group">
                        <div class="flex-none text-xs text-gray-400 font-mono w-5" x-text="`${tIndex + 1}.`"></div>
                        <input type="text" :name="`qc[${index}][tugas][${tIndex}][tugas]`" x-model="tugas.tugas"
                            placeholder="Deskripsi tugas..." required
                            class="flex-1 bg-white dark:bg-gray-700 border border-gray-200 dark:border-gray-700 text-gray-900 dark:text-white text-sm rounded-lg p-2 focus:ring-1 focus:ring-blue-500" />
                        <div class="relative w-28 flex-shrink-0">
                            <input type="number" step="0.01" min="0" max="100" :name="`qc[${index}][tugas][${tIndex}][bobot]`"
                                x-model.number="tugas.bobot" placeholder="0.00" required
                                class="w-full bg-white dark:bg-gray-700 border border-gray-200 dark:border-gray-700 text-gray-900 dark:text-white text-sm text-right rounded-lg p-2 pr-6 font-semibold focus:ring-1 focus:ring-blue-500" />
                            <span class="absolute right-2 top-1/2 -translate-y-1/2 text-xs font-bold text-gray-400 pointer-events-none">%</span>
                        </div>
                        <button type="button" @click="removeTugas(index, tIndex)"
                            class="p-2 text-gray-400 hover:text-red-600 transition">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                            </svg>
                        </button>
                    </div>
                </template>
            </div>
        </div>
    </template>

    <button type="button" @click="addQc()"
        class="w-full py-3 border-2 border-dashed border-gray-300 dark:border-gray-600 rounded-xl text-gray-500 dark:text-gray-400 hover:bg-gray-50 dark:hover:bg-gray-700 transition">
        + Tambah Langkah
    </button>
</div>
