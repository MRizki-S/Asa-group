{{-- Modal Panduan & Cara Kerja Rumus KPI --}}
<div x-show="showModalPanduan"
    x-cloak
    class="fixed inset-0 z-[99999] flex items-center justify-center bg-black/60 backdrop-blur-sm p-4 overflow-y-auto"
    @click.away="showModalPanduan = false"
    @keydown.escape.window="showModalPanduan = false">

    <div class="bg-white dark:bg-gray-900 rounded-3xl shadow-2xl w-full max-w-3xl overflow-hidden border border-gray-200 dark:border-gray-800 my-8 transition-all"
        @click.stop>
        {{-- Header Modal --}}
        <div class="px-6 py-5 border-b border-gray-200 dark:border-gray-800 flex items-center justify-between bg-gradient-to-r from-blue-50 to-indigo-50 dark:from-blue-950/20 dark:to-indigo-950/20">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-blue-600 text-white flex items-center justify-center shadow-md shadow-blue-500/20">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z" />
                    </svg>
                </div>
                <div>
                    <h3 class="text-base font-bold text-gray-900 dark:text-white">
                        Panduan & Cara Kerja Rumus KPI
                    </h3>
                    <p class="text-xs text-gray-500 dark:text-gray-400">
                        Penjelasan rumus perhitungan, pembobotan, dan mekanisme review nilai
                    </p>
                </div>
            </div>
            <button type="button" @click="showModalPanduan = false"
                class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-300 p-1.5 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-800 transition">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        {{-- Navigasi Tab Tipe Perhitungan --}}
        <div class="flex border-b border-gray-200 dark:border-gray-800 bg-gray-50/50 dark:bg-gray-900/50 px-6 pt-3 gap-2 overflow-x-auto">
            <button type="button"
                @click="activeTabPanduan = 'proporsional'"
                :class="activeTabPanduan === 'proporsional' 
                    ? 'border-blue-600 text-blue-600 dark:border-blue-400 dark:text-blue-400 font-bold bg-white dark:bg-gray-900' 
                    : 'border-transparent text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200'"
                class="px-4 py-2.5 text-xs rounded-t-xl border-b-2 transition flex items-center gap-1.5 whitespace-nowrap">
                <span>Proporsional</span>
                <span class="px-1.5 py-0.5 rounded-full text-[9px] bg-green-100 text-green-700 dark:bg-green-900/40 dark:text-green-300 font-bold">Skema Baru</span>
            </button>

            <button type="button"
                @click="activeTabPanduan = 'kepatuhan'"
                :class="activeTabPanduan === 'kepatuhan' 
                    ? 'border-blue-600 text-blue-600 dark:border-blue-400 dark:text-blue-400 font-bold bg-white dark:bg-gray-900' 
                    : 'border-transparent text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200'"
                class="px-4 py-2.5 text-xs rounded-t-xl border-b-2 transition flex items-center gap-1.5 whitespace-nowrap">
                <span>Kepatuhan</span>
                <span class="px-1.5 py-0.5 rounded-full text-[9px] bg-gray-200 text-gray-600 dark:bg-gray-800 dark:text-gray-400 font-medium">Skema Lama</span>
            </button>

            <button type="button"
                @click="activeTabPanduan = 'deviasi_budget'"
                :class="activeTabPanduan === 'deviasi_budget' 
                    ? 'border-blue-600 text-blue-600 dark:border-blue-400 dark:text-blue-400 font-bold bg-white dark:bg-gray-900' 
                    : 'border-transparent text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200'"
                class="px-4 py-2.5 text-xs rounded-t-xl border-b-2 transition flex items-center gap-1.5 whitespace-nowrap">
                <span>Deviasi Budget</span>
                <span class="px-1.5 py-0.5 rounded-full text-[9px] bg-blue-100 text-blue-700 dark:bg-blue-900/40 dark:text-blue-300 font-medium">Anggaran</span>
            </button>
        </div>

        {{-- Konten Modal --}}
        <div class="p-6 max-h-[65vh] overflow-y-auto space-y-4 text-xs text-gray-700 dark:text-gray-300 custom-scrollbar">

            {{-- 1. TAB PROPORSIONAL (SKEMA BARU) --}}
            <div x-show="activeTabPanduan === 'proporsional'" class="space-y-4">
                <div class="p-3.5 rounded-xl bg-blue-50/70 dark:bg-blue-950/30 border border-blue-200 dark:border-blue-900/50">
                    <p class="font-bold text-blue-900 dark:text-blue-300 mb-1">Karakteristik Tipe PROPORSIONAL (Skema Baru):</p>
                    <p class="leading-relaxed text-blue-800/90 dark:text-blue-200/90">
                        Skema perhitungan linier kuantitatif tanpa hukuman nilai 0 jika di bawah 90%. Berapapun realisasi yang dicapai oleh karyawan, nilai akan dihitung secara adil dan proporsional sesuai bobotnya.
                    </p>
                </div>

                {{-- Rumus Box --}}
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    <div class="p-4 rounded-xl bg-gray-50 dark:bg-gray-800/50 border border-gray-200 dark:border-gray-800">
                        <span class="text-[10px] font-bold uppercase text-gray-400 block mb-1">Rumus Capaian / Skor:</span>
                        <div class="font-mono text-xs font-bold text-blue-600 dark:text-blue-400 bg-white dark:bg-gray-900 p-2.5 rounded-lg border border-gray-200 dark:border-gray-700 mb-2">
                            Capaian (%) = (Total Realisasi ÷ Total Target) × 100
                        </div>
                        <p class="text-[11px] text-gray-500 italic">
                            *<strong>Capping Maksimal 100%:</strong> Jika realisasi melebihi target (contoh: 6 dari target 5 = 120%), capaian tetap dibatasi maksimal <strong>100%</strong>.
                        </p>
                    </div>

                    <div class="p-4 rounded-xl bg-gray-50 dark:bg-gray-800/50 border border-gray-200 dark:border-gray-800">
                        <span class="text-[10px] font-bold uppercase text-gray-400 block mb-1">Rumus Nilai Akhir Komponen:</span>
                        <div class="font-mono text-xs font-bold text-orange-600 dark:text-orange-400 bg-white dark:bg-gray-900 p-2.5 rounded-lg border border-gray-200 dark:border-gray-700 mb-2">
                            Nilai = (Bobot ÷ 100) × Skor Capaian
                        </div>
                        <p class="text-[11px] text-gray-500 italic">
                            Formula ini sama dengan: <code class="text-gray-700 dark:text-gray-300 font-bold">Realisasi × (Bobot ÷ Target)</code>.
                        </p>
                    </div>
                </div>

                {{-- Contoh Kasus Nyata --}}
                <div class="p-4 rounded-xl bg-emerald-50/50 dark:bg-emerald-950/20 border border-emerald-200 dark:border-emerald-900/40">
                    <p class="font-bold text-emerald-900 dark:text-emerald-300 mb-2 flex items-center gap-1.5">
                        <svg class="w-4 h-4 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                        </svg>
                        Contoh Studi Kasus:
                    </p>
                    <p class="mb-2 text-emerald-950 dark:text-emerald-200">
                        Komponen dengan <strong>Target: 140 berkas</strong> dan <strong>Bobot: 30%</strong> (artinya 1 realisasi bernilai 30 ÷ 140 = 0,214 poin):
                    </p>
                    <ul class="space-y-1.5 list-disc list-inside text-emerald-900 dark:text-emerald-300">
                        <li><strong>Realisasi 140:</strong> Capaian 100% $\rightarrow$ Skor 100 $\rightarrow$ <strong>Nilai Penuh: 30 poin</strong>.</li>
                        <li><strong>Realisasi 70:</strong> Capaian 50% $\rightarrow$ Skor 50 $\rightarrow$ <strong>Nilai: 15 poin</strong>.</li>
                        <li><strong>Realisasi 160:</strong> Capaian dihitung 100% (capping) $\rightarrow$ <strong>Nilai Maksimal: 30 poin</strong>.</li>
                    </ul>
                </div>

                {{-- Opsi Nihil Kejadian = 100% --}}
                <div class="p-4 rounded-xl bg-sky-50/70 dark:bg-sky-950/20 border border-sky-200 dark:border-sky-900/40">
                    <p class="font-bold text-sky-900 dark:text-sky-300 mb-1.5">
                        Khusus Opsi "Nihil Kejadian = 100%" (Label Terjadi | Terlapor):
                    </p>
                    <p class="mb-2 text-sky-900/90 dark:text-sky-200/90">
                        Digunakan untuk komponen insidental seperti <em>"Pembelian material di luar rencana yang seizin Pengawas / PM"</em>:
                    </p>
                    <ul class="space-y-1 list-disc list-inside text-sky-900 dark:text-sky-300">
                        <li><strong>Terjadi 0 | Terlapor 0:</strong> Nihil kejadian → Capaian otomatis <strong>100%</strong>.</li>
                        <li><strong>Terjadi 2 | Terlapor 0:</strong> Ada kejadian namun tidak terlapor → 0 ÷ 2 = <strong>0%</strong>.</li>
                        <li><strong>Terjadi 2 | Terlapor 1:</strong> Terlapor sebagian → 1 ÷ 2 = <strong>50%</strong>.</li>
                        <li><strong>Terjadi 2 | Terlapor 2:</strong> Semua kejadian terlapor/izin → 2 ÷ 2 = <strong>100%</strong>.</li>
                    </ul>
                </div>

                {{-- Ketentuan Review Manajer --}}
                <div class="p-3.5 rounded-xl bg-gray-100 dark:bg-gray-800 border border-gray-200 dark:border-gray-700">
                    <p class="font-bold text-gray-800 dark:text-white mb-1">Mekanisme Review Manajer (Skema Baru):</p>
                    <ul class="list-disc list-inside space-y-1 text-gray-600 dark:text-gray-300">
                        <li><strong>Tidak ada Override Skor:</strong> Skor murni otomatis dari sistem.</li>
                        <li><strong>Aksi Manajer:</strong> Manajer hanya memilih <strong>"Setujui & Finalisasi (ACC)"</strong> jika data sudah benar, atau <strong>"Kembalikan (Minta Revisi)"</strong> jika ada data target/tercapai yang salah diinput oleh Admin.</li>
                    </ul>
                </div>
            </div>

            {{-- 2. TAB KEPATUHAN (SKEMA LAMA) --}}
            <div x-show="activeTabPanduan === 'kepatuhan'" class="space-y-4">
                <div class="p-3.5 rounded-xl bg-amber-50/70 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-900/50">
                    <p class="font-bold text-amber-900 dark:text-amber-300 mb-1">Karakteristik Tipe KEPATUHAN (Skema Lama):</p>
                    <p class="leading-relaxed text-amber-800/90 dark:text-amber-200/90">
                        Menggunakan sistem ambang batas (*threshold range*). Jika persentase kepatuhan berada di bawah 90%, sistem secara otomatis memberikan <strong>skor 0</strong>.
                    </p>
                </div>

                <div class="rounded-xl border border-gray-200 dark:border-gray-800 overflow-hidden">
                    <table class="w-full text-left border-collapse">
                        <thead class="bg-gray-50 dark:bg-gray-800 text-gray-600 dark:text-gray-400 text-[11px] uppercase font-bold">
                            <tr>
                                <th class="py-2.5 px-4 border-b border-gray-200 dark:border-gray-700">Persentase Kepatuhan</th>
                                <th class="py-2.5 px-4 border-b border-gray-200 dark:border-gray-700 text-center">Skor Diberikan</th>
                                <th class="py-2.5 px-4 border-b border-gray-200 dark:border-gray-700">Keterangan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-gray-800 text-xs">
                            <tr>
                                <td class="py-2 px-4 font-bold text-green-600">100%</td>
                                <td class="py-2 px-4 text-center font-bold text-green-600">100</td>
                                <td class="py-2 px-4 text-gray-500">Target tercapai sempurna</td>
                            </tr>
                            <tr>
                                <td class="py-2 px-4 font-medium text-blue-600">95% – 99%</td>
                                <td class="py-2 px-4 text-center font-bold text-blue-600">85</td>
                                <td class="py-2 px-4 text-gray-500">Tercapai sangat baik</td>
                            </tr>
                            <tr>
                                <td class="py-2 px-4 font-medium text-yellow-600">90% – 94%</td>
                                <td class="py-2 px-4 text-center font-bold text-yellow-600">70</td>
                                <td class="py-2 px-4 text-gray-500">Batas minimum kepatuhan (cukup)</td>
                            </tr>
                            <tr class="bg-red-50/50 dark:bg-red-950/20">
                                <td class="py-2 px-4 font-bold text-red-600">&lt; 90% (0% – 89%)</td>
                                <td class="py-2 px-4 text-center font-bold text-red-600">0</td>
                                <td class="py-2 px-4 text-red-600 font-medium">Di bawah standar (Skor Zonk)</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    <div class="p-3.5 rounded-xl bg-gray-50 dark:bg-gray-800/50 border border-gray-200 dark:border-gray-700">
                        <span class="font-bold text-gray-800 dark:text-white block mb-1">Badge &lt; 90% & Review Khusus:</span>
                        <p class="text-gray-600 dark:text-gray-300 leading-relaxed text-[11px]">
                            Jika capaian &lt;90%, kotak komponen bertanda merah. Admin dapat mencentang <em>"Ajukan Review Khusus"</em> dan menulis alasan bila kendala disebabkan oleh faktor eksternal / sistem.
                        </p>
                    </div>

                    <div class="p-3.5 rounded-xl bg-gray-50 dark:bg-gray-800/50 border border-gray-200 dark:border-gray-700">
                        <span class="font-bold text-gray-800 dark:text-white block mb-1">Override Skor (Manajer):</span>
                        <p class="text-gray-600 dark:text-gray-300 leading-relaxed text-[11px]">
                            Khusus tipe ini, Manajer dapat memilih skor override manual: <strong>0 (Nol)</strong>, <strong>70 (Cukup)</strong>, atau <strong>100 (Penuh)</strong> sebagai kebijakan pimpinan.
                        </p>
                    </div>
                </div>
            </div>

            {{-- 3. TAB DEVIASI BUDGET --}}
            <div x-show="activeTabPanduan === 'deviasi_budget'" class="space-y-4">
                <div class="p-3.5 rounded-xl bg-indigo-50/70 dark:bg-indigo-950/30 border border-indigo-200 dark:border-indigo-900/50">
                    <p class="font-bold text-indigo-900 dark:text-indigo-300 mb-1">Karakteristik Tipe DEVIASI BUDGET:</p>
                    <p class="leading-relaxed text-indigo-800/90 dark:text-indigo-200/90">
                        Digunakan khusus untuk mengukur efisiensi anggaran pengeluaran. Semakin boros atau melewati plafon anggaran yang ditentukan, skor akan semakin berkurang.
                    </p>
                </div>

                <div class="rounded-xl border border-gray-200 dark:border-gray-800 overflow-hidden">
                    <table class="w-full text-left border-collapse">
                        <thead class="bg-gray-50 dark:bg-gray-800 text-gray-600 dark:text-gray-400 text-[11px] uppercase font-bold">
                            <tr>
                                <th class="py-2.5 px-4 border-b border-gray-200 dark:border-gray-700">Realisasi Pengeluaran vs Budget</th>
                                <th class="py-2.5 px-4 border-b border-gray-200 dark:border-gray-700 text-center">Skor</th>
                                <th class="py-2.5 px-4 border-b border-gray-200 dark:border-gray-700">Keterangan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-gray-800 text-xs">
                            <tr>
                                <td class="py-2 px-4 font-bold text-green-600">&le; 100%</td>
                                <td class="py-2 px-4 text-center font-bold text-green-600">100</td>
                                <td class="py-2 px-4 text-gray-500">Sesuai atau hemat dari budget</td>
                            </tr>
                            <tr>
                                <td class="py-2 px-4 font-medium text-blue-600">101% – 103%</td>
                                <td class="py-2 px-4 text-center font-bold text-blue-600">90</td>
                                <td class="py-2 px-4 text-gray-500">Overbudget tipis (Toleransi 1)</td>
                            </tr>
                            <tr>
                                <td class="py-2 px-4 font-medium text-yellow-600">104% – 105%</td>
                                <td class="py-2 px-4 text-center font-bold text-yellow-600">80</td>
                                <td class="py-2 px-4 text-gray-500">Overbudget sedang (Toleransi 2)</td>
                            </tr>
                            <tr>
                                <td class="py-2 px-4 font-medium text-orange-600">106% – 110%</td>
                                <td class="py-2 px-4 text-center font-bold text-orange-600">70</td>
                                <td class="py-2 px-4 text-gray-500">Overbudget cukup tinggi</td>
                            </tr>
                            <tr class="bg-red-50/50 dark:bg-red-950/20">
                                <td class="py-2 px-4 font-bold text-red-600">&gt; 110%</td>
                                <td class="py-2 px-4 text-center font-bold text-red-600">60</td>
                                <td class="py-2 px-4 text-red-600 font-medium">Overbudget parah (&gt;10% dari plafon)</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

        </div>

        {{-- Footer Modal --}}
        <div class="px-6 py-4 bg-gray-50 dark:bg-gray-800/50 border-t border-gray-200 dark:border-gray-800 flex justify-end">
            <button type="button" @click="showModalPanduan = false"
                class="px-5 py-2 text-xs font-bold text-gray-700 dark:text-gray-300 bg-gray-200 dark:bg-gray-700 rounded-xl hover:bg-gray-300 dark:hover:bg-gray-600 transition shadow-sm">
                Tutup Panduan
            </button>
        </div>
    </div>
</div>
