@extends('layouts.app')

@section('pageActive', 'MasterQC-RAP')

@section('content')
    <link rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/@ttskch/select2-bootstrap4-theme/dist/select2-bootstrap4.min.css">
    <div class="mx-auto max-w-[--breakpoint-2xl] p-4 md:p-6" x-data="qcEditForm(
        @js(
    $container->urutan->map(
        fn($u) => [
            'qc_ke' => $u->qc_ke,
            'nama_qc' => $u->nama_qc,
            'bobot' => (float) $u->bobot,
            'tugas' => $u->tugas->map(fn($t) => [
                'tugas' => $t->tugas,
                'bobot' => (float) $t->bobot,
            ])->values()->toArray(),
        ],
    ),
),
        @js(
    $container->rapBahan->map(
        fn($b) => [
            'urutan_idx' => $container->urutan->search(fn($u) => $u->id == $b->master_qc_urutan_id),
            'barang_id' => $b->master_barang_id ?? 0,
            'jumlah_kebutuhan_standar' => (float) $b->jumlah_kebutuhan_standar,
            'satuan_id' => $b->master_satuan_id ?? 0,
        ],
    ),
),
        @js(
    $container->rapUpah->map(
        fn($up) => [
            'urutan_idx' => $container->urutan->search(fn($u) => $u->id == $up->master_qc_urutan_id),
            'master_upah_id' => $up->master_upah_id,
            'nominal_standar' => $up->nominal_standar,
        ],
    ),
)
    )">

        <div x-data="{ pageName: 'Edit Master QC & RAP' }">
            @include('partials.breadcrumb')
        </div>

        {{-- Alert Error Validasi --}}
        @if ($errors->any())
            <div class="flex p-4 mb-6 text-sm text-red-800 rounded-lg bg-red-50 dark:bg-gray-800 dark:text-red-400 shadow-sm"
                role="alert">
                <svg class="shrink-0 inline w-4 h-4 me-3 mt-[2px]" aria-hidden="true" xmlns="http://www.w3.org/2000/svg"
                    fill="currentColor" viewBox="0 0 20 20">
                    <path
                        d="M10 .5a9.5 9.5 0 1 0 9.5 9.5A9.51 9.51 0 0 0 10 .5ZM9.5 4a1.5 1.5 0 1 1 0 3 1.5 1.5 0 0 1 0-3ZM12 15H8a1 1 0 0 1 0-2h1v-3H8a1 1 0 0 1 0-2h2a1 1 0 0 1 1 1v4h1a1 1 0 0 1 0 2Z" />
                </svg>
                <div>
                    <span class="font-medium">Terjadi kesalahan validasi:</span>
                    <ul class="mt-1.5 list-disc list-inside text-xs">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        @endif

        <form action="{{ route('produksi.masterQcRap.update', $container->id) }}" method="POST" x-data="{ submitting: false }" @submit="if(submitting) { $event.preventDefault(); return; }; if (!validateForm($event)) return; submitting = true">
            @csrf
            @method('PUT')

            {{-- Card Informasi Utama --}}
            <div class="rounded-2xl border border-gray-200 bg-white dark:border-gray-700 dark:bg-gray-800 mb-6 shadow-sm">
                <div class="px-5 py-4 sm:px-6 sm:py-5">
                    <h3
                        class="text-base font-semibold text-gray-800 dark:text-white mb-5 border-b border-gray-100 dark:border-gray-700 pb-3">
                        Informasi Utama QC
                    </h3>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div class="space-y-2">
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Tipe Unit</label>
                            <select name="type_id" required id="selectTypeUnit"
                                class="w-full bg-white dark:bg-gray-700 border border-gray-300 dark:border-gray-600 text-gray-900 dark:text-white text-sm rounded-lg focus:ring-blue-500 focus:border-blue-500 block p-2.5 transition">
                                @foreach ($allType ?? [] as $item)
                                    <option value="{{ $item->id }}"
                                        {{ $container->type_id == $item->id ? 'selected' : '' }}>
                                        {{ $item->nama_type }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <script>
                            $(document).ready(function() {
                                $('#selectTypeUnit').select2({
                                    placeholder: "-- Pilih Tipe --",
                                    theme: 'bootstrap4',
                                    allowClear: true,
                                    width: '100%'
                                });
                            });
                        </script>

                        <div class="space-y-2">
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Nama Container</label>
                            <input type="text" name="nama_container" required value="{{ $container->nama_container }}"
                                class="w-full bg-white dark:bg-gray-700 border border-gray-300 dark:border-gray-600 text-gray-900 dark:text-white text-sm rounded-lg focus:ring-blue-500 focus:border-blue-500 block p-2.5 transition" />
                        </div>
                    </div>
                </div>
            </div>

            {{-- Tab Dashboard --}}
            <div class="mb-6">
                <div class="flex border-b border-gray-200 dark:border-gray-700">
                    <button type="button" @click="tab = 'qc'"
                        :class="tab === 'qc' ? 'border-blue-600 text-blue-600' :
                            'border-transparent text-gray-500 hover:text-gray-700 dark:text-gray-400'"
                        class="px-6 py-3 border-b-2 font-medium text-sm transition-all focus:outline-none">
                        1. Langkah QC
                    </button>
                    <button type="button" @click="tab = 'bahan'"
                        :class="tab === 'bahan' ? 'border-blue-600 text-blue-600' :
                            'border-transparent text-gray-500 hover:text-gray-700 dark:text-gray-400'"
                        class="px-6 py-3 border-b-2 font-medium text-sm transition-all focus:outline-none">
                        2. RAP Bahan
                    </button>
                    <button type="button" @click="tab = 'upah'"
                        :class="tab === 'upah' ? 'border-blue-600 text-blue-600' :
                            'border-transparent text-gray-500 hover:text-gray-700 dark:text-gray-400'"
                        class="px-6 py-3 border-b-2 font-medium text-sm transition-all focus:outline-none">
                        3. RAP Upah
                    </button>
                </div>

                @include('produksi.master-qc-rap.partials.tab-qc')
                @include('produksi.master-qc-rap.partials.tab-bahan')
                @include('produksi.master-qc-rap.partials.tab-upah')
            </div>

            {{-- Checkbox Sinkronisasi ke Unit Aktif --}}
            <div class="mt-6 p-4 rounded-xl border border-blue-200 bg-blue-50/70 dark:border-blue-900/50 dark:bg-blue-900/20 flex items-start gap-3">
                <input type="checkbox" name="sync_pembangunan_unit" id="sync_pembangunan_unit" value="1" checked
                    class="mt-1 w-4 h-4 text-blue-600 rounded border-gray-300 focus:ring-blue-500">
                <div>
                    <label for="sync_pembangunan_unit" class="text-sm font-bold text-gray-800 dark:text-gray-200 cursor-pointer">
                        Sinkronkan perubahan bobot ini ke pembangunan unit yang sedang berjalan (status 'proses')
                    </label>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                        Secara otomatis memperbarui nilai bobot langkah QC dan tugas pada seluruh unit aktif yang menggunakan template QC ini. Persentase progres unit akan langsung terkalkulasi ulang dengan bobot baru.
                    </p>
                </div>
            </div>

            {{-- Footer --}}
             <div class="flex flex-row gap-3 items-center justify-between mt-8 pt-6 border-t border-gray-200 dark:border-gray-700">
                <button type="button" @click="window.location.reload()"
                    class="px-4 py-2.5 text-sm font-medium text-orange-700 bg-orange-50 border border-orange-200 rounded-lg hover:bg-orange-100 transition flex items-center justify-center">
                    <svg class="w-4 h-4 me-2 hidden sm:block" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                    </svg>
                    Reset
                </button>
                <div class="flex flex-row gap-3">
                    <button type="button" onclick="window.location.href='{{ route('produksi.masterQcRap.index') }}'"
                        class="px-4 py-2.5 text-sm font-medium text-gray-700 dark:text-gray-200 bg-white dark:bg-gray-700 border border-gray-300 dark:border-gray-600 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-600 transition shadow-sm font-semibold text-center">
                        Batal
                    </button>
                    <button type="submit" :disabled="submitting" :class="submitting ? 'opacity-50 cursor-not-allowed' : ''"
                        class="px-6 py-2.5 text-sm font-bold text-white bg-blue-600 rounded-lg hover:bg-blue-700 shadow-lg text-center">
                        <span x-text="submitting ? 'Memproses...' : 'Update'"></span>
                    </button>
                </div>
            </div>
        </form>
    </div>

    <script>
        function qcEditForm(initialQc, initialBahan, initialUpah) {
            return {
                tab: 'qc',
                qcGroups: initialQc || [],
                bahanGroups: initialBahan || [],
                upahGroups: initialUpah || [],
                openAccordions: {},
                allBarang: @json($allBarang),

                getAvailableSatuan(barangId) {
                    if (!barangId || barangId == 0) return [];
                    const barang = this.allBarang.find(b => b.id == barangId);

                    if (barang && barang.satuan_konversi) {
                        return barang.satuan_konversi.map(k => ({
                            id: k.satuan_id,
                            nama: k.satuan ? k.satuan.nama : 'N/A',
                            is_default: k.is_default
                        }));
                    }
                    return [];
                },

                updateBarang(bIndex, newBarangId) {
                    this.bahanGroups[bIndex].barang_id = newBarangId;

                    const availableSatuans = this.getAvailableSatuan(newBarangId);
                    const defaultSatuan = availableSatuans.find(s => s.is_default == true || s.is_default == 1);

                    if (defaultSatuan) {
                        this.bahanGroups[bIndex].satuan_id = defaultSatuan.id;
                    } else {
                        this.bahanGroups[bIndex].satuan_id = '';
                    }

                    this.$nextTick(() => {
                        $(`select[name="bahan[${bIndex}][satuan_id]"]`).trigger('change.select2');
                    });
                },

                toggleAccordion(index) {
                    this.openAccordions[index] = !this.openAccordions[index];
                },

                addQc() {
                    const startNum = this.qcGroups.length > 0 ? parseInt(this.qcGroups[0].qc_ke) || 0 : 0;
                    const next = startNum + this.qcGroups.length;
                    this.qcGroups.push({
                        qc_ke: next,
                        nama_qc: `QC-${next}`,
                        bobot: 0,
                        tugas: [
                            { tugas: '', bobot: 100.00 }
                        ]
                    });
                    this.autoBalanceQc();
                },

                removeQc(index) {
                    Swal.fire({
                        title: 'Hapus Langkah QC?',
                        text: 'Menghapus langkah ini akan menghapus RAP Bahan & Upah terkait yang sudah dipilih!',
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonColor: '#d33',
                        cancelButtonColor: '#3085d6',
                        confirmButtonText: 'Ya, Hapus',
                        cancelButtonText: 'Batal'
                    }).then((r) => {
                        if (r.isConfirmed) {
                            this.qcGroups.splice(index, 1);
                            this.recalculateQcKe();
                            this.autoBalanceQc();
                            this.bahanGroups = this.bahanGroups.filter(b => b.urutan_idx !== index);
                            this.upahGroups = this.upahGroups.filter(u => u.urutan_idx !== index);

                            this.bahanGroups.forEach(b => {
                                if (b.urutan_idx > index) b.urutan_idx--;
                            });
                            this.upahGroups.forEach(u => {
                                if (u.urutan_idx > index) u.urutan_idx--;
                            });
                        }
                    });
                },

                recalculateQcKe() {
                    if (this.qcGroups.length === 0) return;
                    const startNum = parseInt(this.qcGroups[0].qc_ke) || 0;
                    for (let i = 1; i < this.qcGroups.length; i++) {
                        this.qcGroups[i].qc_ke = startNum + i;
                    }
                },

                addTugas(idx) {
                    this.qcGroups[idx].tugas.push({ tugas: '', bobot: 0 });
                    this.autoBalanceTasks(idx);
                },

                removeTugas(idx, tIdx) {
                    this.qcGroups[idx].tugas.splice(tIdx, 1);
                    this.autoBalanceTasks(idx);
                },

                totalQcBobot() {
                    if (!this.qcGroups || this.qcGroups.length === 0) return 0;
                    const sum = this.qcGroups.reduce((acc, q) => acc + (parseFloat(q.bobot) || 0), 0);
                    return parseFloat(sum.toFixed(2));
                },

                totalTaskBobot(qcIndex) {
                    if (!this.qcGroups[qcIndex] || !this.qcGroups[qcIndex].tugas) return 0;
                    const tasks = this.qcGroups[qcIndex].tugas;
                    const sum = tasks.reduce((acc, t) => {
                        const b = typeof t === 'object' ? t.bobot : 0;
                        return acc + (parseFloat(b) || 0);
                    }, 0);
                    return parseFloat(sum.toFixed(2));
                },

                autoBalanceQc() {
                    const n = this.qcGroups.length;
                    if (n === 0) return;
                    const each = parseFloat((100 / n).toFixed(2));
                    let sum = 0;
                    for (let i = 0; i < n; i++) {
                        if (i === n - 1) {
                            this.qcGroups[i].bobot = parseFloat((100 - sum).toFixed(2));
                        } else {
                            this.qcGroups[i].bobot = each;
                            sum += each;
                        }
                    }
                },

                autoBalanceTasks(qcIndex) {
                    if (!this.qcGroups[qcIndex] || !this.qcGroups[qcIndex].tugas) return;
                    const tasks = this.qcGroups[qcIndex].tugas;
                    const n = tasks.length;
                    if (n === 0) return;
                    const each = parseFloat((100 / n).toFixed(2));
                    let sum = 0;
                    for (let i = 0; i < n; i++) {
                        if (i === n - 1) {
                            tasks[i].bobot = parseFloat((100 - sum).toFixed(2));
                        } else {
                            tasks[i].bobot = each;
                            sum += each;
                        }
                    }
                },

                validateForm(e) {
                    if (this.qcGroups.length > 0) {
                        const totalQc = this.totalQcBobot();
                        if (Math.abs(totalQc - 100) > 0.5) {
                            e.preventDefault();
                            this.tab = 'qc';
                            Swal.fire({
                                icon: 'error',
                                title: 'Total Bobot QC Tidak 100%',
                                text: `Total bobot langkah QC saat ini adalah ${totalQc}%. Total harus tepat 100%. Silakan sesuaikan atau klik 'Bagi Rata QC'.`,
                                confirmButtonColor: '#2563eb'
                            });
                            return false;
                        }

                        for (let i = 0; i < this.qcGroups.length; i++) {
                            const qc = this.qcGroups[i];
                            if (qc.tugas && qc.tugas.length > 0) {
                                const totalTask = this.totalTaskBobot(i);
                                if (Math.abs(totalTask - 100) > 0.5) {
                                    e.preventDefault();
                                    this.tab = 'qc';
                                    const nama = qc.nama_qc || `QC-${qc.qc_ke}`;
                                    Swal.fire({
                                        icon: 'error',
                                        title: `Bobot Tugas '${nama}' Belum 100%`,
                                        text: `Total bobot tugas pada ${nama} saat ini adalah ${totalTask}%. Total harus tepat 100%. Silakan sesuaikan atau klik 'Bagi Rata Tugas'.`,
                                        confirmButtonColor: '#2563eb'
                                    });
                                    return false;
                                }
                            }
                        }
                    }
                    return true;
                },

                addBahan(indexQC) {
                    this.bahanGroups.push({
                        urutan_idx: indexQC,
                        barang_id: '0',
                        jumlah_kebutuhan_standar: 0,
                        satuan_id: '0'
                    });
                    this.openAccordions[indexQC] = true;
                },

                removeBahan(idx) {
                    this.bahanGroups.splice(idx, 1);
                },

                formatRupiah(val) {
                    if (!val) return '';
                    return val.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ".");
                },

                parseNumber(val) {
                    return val.replace(/\./g, '').replace(/[^0-9]/g, '');
                },

                addUpah(indexQC) {
                    this.upahGroups.push({
                        urutan_idx: indexQC,
                        master_upah_id: '0',
                        nominal_standar: 0
                    });
                    this.openAccordions[indexQC] = true;
                },

                removeUpah(idx) {
                    this.upahGroups.splice(idx, 1);
                }
            }
        }
    </script>

    <style>
        [x-cloak] {
            display: none !important;
        }

        select option {
            background-color: white;
            color: black;
        }

        .dark select option {
            background-color: #1f2937;
            color: white;
        }
    </style>
@endsection
