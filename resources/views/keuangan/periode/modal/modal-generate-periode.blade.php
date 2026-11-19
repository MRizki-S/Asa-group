<!-- ===== Modal Generate Periode Keuangan 1 Tahun ===== -->
<div id="modal-generate" tabindex="-1" aria-hidden="true"
    class="hidden fixed inset-0 z-50 flex items-center justify-center w-full h-full overflow-y-auto overflow-x-hidden bg-gray-900/50 backdrop-blur-xs">

    <div class="relative w-full max-w-md p-4">
        <div class="relative bg-white rounded-2xl shadow-xl dark:bg-gray-800 border border-gray-100 dark:border-gray-700 overflow-hidden">

            <!-- Header Modal -->
            <div class="flex items-center justify-between p-5 border-b border-gray-100 dark:border-gray-700 bg-gray-50/50 dark:bg-gray-800/50">
                <div class="flex items-center gap-2.5">
                    <div class="w-9 h-9 rounded-xl bg-blue-50 dark:bg-blue-900/30 flex items-center justify-center text-blue-600 dark:text-blue-400">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M13 10V3L4 14h7v7l9-11h-7z" />
                        </svg>
                    </div>
                    <div>
                        <h3 class="text-base font-semibold text-gray-900 dark:text-white">
                            Generate Periode Otomatis
                        </h3>
                        <p class="text-xs text-gray-500 dark:text-gray-400">Buat 12 periode bulanan dalam 1 tahun</p>
                    </div>
                </div>

                <button type="button"
                    class="text-gray-400 hover:text-gray-900 hover:bg-gray-100 rounded-lg w-8 h-8 flex items-center justify-center dark:hover:bg-gray-700 dark:hover:text-white transition-colors"
                    data-modal-toggle="modal-generate">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 14 14">
                        <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="m1 1 6 6m0 0 6 6M7 7l6-6M7 7l-6 6" />
                    </svg>
                    <span class="sr-only">Tutup</span>
                </button>
            </div>

            <!-- Body Modal -->
            <form action="{{ route('keuangan.periodeKeuangan.generate') }}" method="POST" class="p-5 space-y-4">
                @csrf

                {{-- Pilih Tahun --}}
                <div class="space-y-1.5">
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                        Pilih Tahun Periode <span class="text-red-500">*</span>
                    </label>
                    <div class="relative">
                        <select name="tahun" id="generate_tahun" required
                            class="bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-xl focus:ring-blue-500 focus:border-blue-500 block w-full p-2.5 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                            @foreach ($generateYears as $yr)
                                <option value="{{ $yr }}" {{ $yr == (now()->year + 1) ? 'selected' : '' }}>
                                    Tahun {{ $yr }} {{ $yr == now()->year ? '(Tahun Berjalan)' : '' }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                {{-- Kotak Info Penjelasan --}}
                <div class="rounded-xl p-3.5 bg-blue-50/70 border border-blue-100 dark:bg-blue-900/20 dark:border-blue-800/40 text-xs text-blue-800 dark:text-blue-300 space-y-1.5">
                    <div class="font-semibold flex items-center gap-1.5">
                        <svg class="w-4 h-4 text-blue-600 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"/>
                        </svg>
                        Ketentuan Generate Otomatis:
                    </div>
                    <ul class="list-disc list-inside space-y-1 pl-1 text-[11.5px] leading-relaxed text-blue-900/80 dark:text-blue-300/80">
                        <li>Sistem akan menyusun nama periode berformat: <span class="font-mono font-semibold">NAMA BULAN - TAHUN</span> (contoh: <span class="font-semibold">JANUARI - 2027</span>).</li>
                        <li>Rentang tanggal otomatis diset dari tanggal 1 hingga akhir hari bulan tersebut.</li>
                        <li><strong>Anti-Duplikasi:</strong> Bulan yang sudah dibuat sebelumnya akan <strong>dilewati secara otomatis</strong> tanpa merusak data transaksi yang ada.</li>
                    </ul>
                </div>

                {{-- Action Buttons --}}
                <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-gray-100 dark:border-gray-700">
                    <button type="button" data-modal-toggle="modal-generate"
                        class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-xl hover:bg-gray-50 focus:outline-hidden dark:bg-gray-700 dark:text-gray-300 dark:border-gray-600 dark:hover:bg-gray-600">
                        Batal
                    </button>
                    <button type="submit"
                        class="px-4 py-2 text-sm font-medium text-white bg-blue-600 rounded-xl hover:bg-blue-700 focus:outline-hidden shadow-xs hover:shadow transition-all inline-flex items-center gap-1.5">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                        </svg>
                        Proses Generate
                    </button>
                </div>
            </form>

        </div>
    </div>
</div>
