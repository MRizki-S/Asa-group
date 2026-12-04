@extends('layouts.app')

@section('pageActive', 'PekerjaanVendor')

@section('content')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" />
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@ttskch/select2-bootstrap4-theme/dist/select2-bootstrap4.min.css">
<style>
    .select2-container--bootstrap4 .select2-selection--single {
        height: 46px !important;
        padding: 9px 12px !important;
        border-radius: 0.75rem !important;
        border-color: #d1d5db !important;
        background-color: #f9fafb !important;
        font-size: 0.875rem !important;
    }
    .dark .select2-container--bootstrap4 .select2-selection--single {
        background-color: #1f2937 !important;
        border-color: #374151 !important;
        color: #fff !important;
    }
    .select2-container--bootstrap4 .select2-selection--single .select2-selection__rendered {
        color: #1f2937 !important;
        line-height: 26px !important;
    }
    .dark .select2-container--bootstrap4 .select2-selection--single .select2-selection__rendered {
        color: #f9fafb !important;
    }
    .select2-container--bootstrap4 .select2-selection--single .select2-selection__arrow {
        height: 44px !important;
    }
</style>

<div class="mx-auto max-w-[--breakpoint-2xl] p-4 md:p-6" x-data="createVendorOrderComponent()">

    <div x-data="{ pageName: 'Tambah Pekerjaan Vendor Unit' }">
        @include('partials.breadcrumb')
    </div>

    {{-- Top Card: Unit Proses & QC --}}
    <div class="mb-6 rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-800 dark:bg-white/[0.03]">
        <div class="mb-4 flex flex-col sm:flex-row sm:items-center sm:justify-between border-b border-gray-100 dark:border-gray-800 pb-3">
            <div>
                <h3 class="text-lg font-bold text-gray-800 dark:text-white/90">{{ $titlePage }}</h3>
                <p class="text-xs text-gray-500">Pilih Pembangunan Unit (status Proses) dan QC ke berapa, lalu input daftar pekerjaan vendor.</p>
            </div>
            <a href="{{ route('gudang.pekerjaanVendor.index') }}"
                class="mt-2 sm:mt-0 inline-flex items-center gap-2 rounded-lg bg-gray-200 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-300 transition dark:bg-gray-700 dark:text-gray-300 dark:hover:bg-gray-600">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                Kembali
            </a>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            {{-- Tanggal --}}
            <div>
                <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 uppercase mb-2">
                    Tanggal <span class="text-red-500">*</span>
                </label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none">
                        <svg class="w-4 h-4 text-gray-400" fill="currentColor" viewBox="0 0 20 20">
                            <path d="M20 4a2 2 0 0 0-2-2h-2V1a1 1 0 0 0-2 0v1h-3V1a1 1 0 0 0-2 0v1H6V1a1 1 0 0 0-2 0v1H2a2 2 0 0 0-2 2v2h20V4ZM0 18a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V8H0v10Zm5-8h10a1 1 0 0 1 0 2H5a1 1 0 0 1 0-2Z" />
                        </svg>
                    </div>
                    <input type="text" x-ref="tanggalInput"
                        x-init="flatpickr($refs.tanggalInput, {
                            dateFormat: 'd-m-Y',
                            defaultDate: '{{ now()->format('d-m-Y') }}',
                            onChange: (selectedDates, dateStr, instance) => {
                                if (selectedDates[0]) {
                                    tanggalSimpan = instance.formatDate(selectedDates[0], 'Y-m-d');
                                    tanggalTampil = dateStr;
                                }
                            }
                        })"
                        class="w-full rounded-xl border border-gray-300 bg-gray-50 p-3 pl-10 text-sm text-gray-800 dark:bg-gray-800 dark:border-gray-700 dark:text-white focus:border-blue-500 focus:ring-blue-500"
                        placeholder="Pilih Tanggal">
                </div>
            </div>

            {{-- Pembangunan Unit (Hanya Proses) --}}
            <div>
                <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 uppercase mb-2">
                    Pembangunan Unit (Proses) <span class="text-red-500">*</span>
                </label>
                <select x-ref="pembangunanSelect"
                    class="w-full rounded-xl border-gray-300 bg-gray-50 p-3 text-sm text-gray-800 dark:bg-gray-800 dark:border-gray-700 dark:text-white">
                    <option value="">-- Pilih Pembangunan Unit --</option>
                </select>
            </div>

            {{-- QC Ke Berapa --}}
            <div>
                <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 uppercase mb-2">
                    QC Ke Berapa <span class="text-red-500">*</span>
                </label>
                <select x-ref="qcSelect"
                    class="w-full rounded-xl border-gray-300 bg-gray-50 p-3 text-sm text-gray-800 dark:bg-gray-800 dark:border-gray-700 dark:text-white">
                    <option value="">-- Pilih QC --</option>
                </select>
                <p x-show="loadingQc" class="mt-1 text-xs text-blue-600">Memuat daftar QC...</p>
            </div>

            <div>
                <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 uppercase mb-2">Pengawas Unit</label>
                <input type="text" disabled :value="selectedUnitInfo?.pengawas_nama || '-'"
                    class="w-full rounded-xl border border-gray-200 bg-gray-100 p-3 text-sm text-gray-700 font-semibold dark:bg-gray-800/80 dark:border-gray-700 dark:text-gray-300 cursor-not-allowed">
            </div>

            <div>
                <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 uppercase mb-2">Subcon</label>
                <input type="text" disabled :value="selectedUnitInfo?.subcon_nama || '-'"
                    class="w-full rounded-xl border border-gray-200 bg-gray-100 p-3 text-sm text-gray-700 font-semibold dark:bg-gray-800/80 dark:border-gray-700 dark:text-gray-300 cursor-not-allowed">
            </div>

            <div>
                <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 uppercase mb-2">Tipe Pembangunan</label>
                <input type="text" disabled value="PROSES (Pembangunan Unit)"
                    class="w-full rounded-xl border border-blue-200 bg-blue-50/70 p-3 text-sm text-blue-800 font-bold dark:bg-blue-900/20 dark:border-blue-800 dark:text-blue-300 cursor-not-allowed">
            </div>

            <div class="md:col-span-3">
                <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 uppercase mb-2">Catatan (Opsional)</label>
                <textarea x-model="catatan" rows="2" placeholder="Tambahkan catatan pengajuan jika ada..."
                    class="w-full rounded-xl border-gray-300 bg-gray-50 p-3 text-sm text-gray-800 dark:bg-gray-800 dark:border-gray-700 dark:text-white placeholder:text-gray-400 focus:border-blue-500 focus:ring-blue-500"></textarea>
            </div>
        </div>
    </div>

    {{-- Bottom Card: Daftar Pekerjaan Vendor --}}
    <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-800 dark:bg-white/[0.03]">
        <div class="mb-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-gray-100 dark:border-gray-800 pb-3">
            <div>
                <h4 class="text-sm font-bold text-gray-800 dark:text-white uppercase tracking-wider">
                    Daftar Pekerjaan Vendor
                </h4>
                <p class="text-xs text-gray-500">Tambahkan 1 atau lebih pekerjaan vendor untuk unit dan QC terpilih.</p>
            </div>

            <button type="button" @click="addRow()"
                class="inline-flex items-center gap-1.5 rounded-lg bg-blue-600 px-3.5 py-2 text-xs font-bold text-white hover:bg-blue-700 transition shadow-sm">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                Tambah Baris Pekerjaan
            </button>
        </div>

        <div class="overflow-x-auto custom-scrollbar">
            <table class="w-full border-collapse border border-gray-200 dark:border-gray-700" style="min-width: 780px;">
                <thead class="bg-gray-50 dark:bg-gray-800">
                    <tr>
                        <th class="border border-gray-200 dark:border-gray-700 px-3 py-2.5 text-center text-xs font-bold text-gray-600 dark:text-gray-300 uppercase w-12">No</th>
                        <th class="border border-gray-200 dark:border-gray-700 px-3 py-2.5 text-left text-xs font-bold text-gray-600 dark:text-gray-300 uppercase">Pekerjaan Vendor <span class="text-red-500">*</span></th>
                        <th class="border border-gray-200 dark:border-gray-700 px-3 py-2.5 text-left text-xs font-bold text-gray-600 dark:text-gray-300 uppercase">Nama Vendor (Opsional)</th>
                        <th class="border border-gray-200 dark:border-gray-700 px-3 py-2.5 text-right text-xs font-bold text-gray-600 dark:text-gray-300 uppercase w-48">Nominal (Rp) <span class="text-red-500">*</span></th>
                        <th class="border border-gray-200 dark:border-gray-700 px-3 py-2.5 text-left text-xs font-bold text-gray-600 dark:text-gray-300 uppercase">Keterangan</th>
                        <th class="border border-gray-200 dark:border-gray-700 px-3 py-2.5 text-center text-xs font-bold text-gray-600 dark:text-gray-300 uppercase w-16">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <template x-for="(row, index) in items" :key="index">
                        <tr class="hover:bg-gray-50/70 dark:hover:bg-gray-800/40">
                            <td class="border border-gray-200 dark:border-gray-700 px-3 py-2 text-center text-sm font-bold text-gray-600 dark:text-gray-300" x-text="index + 1"></td>
                            <td class="border border-gray-200 dark:border-gray-700 px-2.5 py-2">
                                <input type="text" x-model="row.pekerjaan"
                                    placeholder="Contoh: Vendor Listrik / Kusen"
                                    class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-800 dark:bg-gray-800 dark:border-gray-600 dark:text-white focus:border-blue-500 focus:ring-blue-500">
                            </td>
                            <td class="border border-gray-200 dark:border-gray-700 px-2.5 py-2">
                                <input type="text" x-model="row.nama_vendor"
                                    placeholder="Ketik nama vendor (opsional)"
                                    class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-800 dark:bg-gray-800 dark:border-gray-600 dark:text-white focus:border-blue-500 focus:ring-blue-500">
                            </td>
                            <td class="border border-gray-200 dark:border-gray-700 px-2.5 py-2">
                                <input type="text" x-model="row.nominal_display" @input="onNominalInput(row, $event)"
                                    placeholder="0"
                                    class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-right text-sm font-bold text-gray-900 dark:bg-gray-800 dark:border-gray-600 dark:text-white focus:border-blue-500 focus:ring-blue-500">
                            </td>
                            <td class="border border-gray-200 dark:border-gray-700 px-2.5 py-2">
                                <input type="text" x-model="row.keterangan"
                                    placeholder="Keterangan (opsional)"
                                    class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-800 dark:bg-gray-800 dark:border-gray-600 dark:text-white focus:border-blue-500 focus:ring-blue-500">
                            </td>
                            <td class="border border-gray-200 dark:border-gray-700 px-2.5 py-2 text-center">
                                <button type="button" @click="removeRow(index)" :disabled="items.length <= 1"
                                    class="inline-flex items-center justify-center rounded-lg p-2 text-red-600 hover:bg-red-50 dark:hover:bg-red-900/30 disabled:opacity-30 disabled:cursor-not-allowed transition"
                                    title="Hapus Baris">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                </button>
                            </td>
                        </tr>
                    </template>
                </tbody>
                <tfoot>
                    <tr class="bg-gray-50 dark:bg-gray-800/80">
                        <td colspan="3" class="border border-gray-200 dark:border-gray-700 px-3 py-3 text-right text-sm font-bold text-gray-700 dark:text-gray-200 uppercase">
                            Total Keseluruhan (<span x-text="items.length"></span> Pekerjaan)
                        </td>
                        <td class="border border-gray-200 dark:border-gray-700 px-3 py-3 text-right text-base font-extrabold text-blue-700 dark:text-blue-400"
                            x-text="formatRupiah(getTotalNominal())"></td>
                        <td colspan="2" class="border border-gray-200 dark:border-gray-700"></td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <div class="mt-5 flex justify-end gap-3">
            <a href="{{ route('gudang.pekerjaanVendor.index') }}"
                class="px-5 py-2.5 text-sm font-medium text-gray-700 bg-gray-100 rounded-xl hover:bg-gray-200 transition dark:bg-gray-700 dark:text-gray-200">
                Batal
            </a>
            <button type="button" @click="validateAndOpenConfirm()"
                class="inline-flex items-center gap-2 rounded-xl bg-green-600 px-6 py-2.5 text-sm font-bold text-white hover:bg-green-700 transition shadow-sm active:scale-95">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                Simpan &amp; Ajukan ke SPV
            </button>
        </div>
    </div>

    {{-- Modal Konfirmasi --}}
    <div x-show="showConfirmModal" x-cloak x-transition
        class="fixed inset-0 z-[99999] flex items-center justify-center bg-black/50 p-4">
        <div @click.away="showConfirmModal = false"
            class="w-full max-w-lg rounded-2xl bg-white shadow-xl border border-gray-100 overflow-hidden dark:bg-gray-800 dark:border-gray-700">
            <div class="px-5 py-4 border-b border-gray-100 dark:border-gray-700 flex items-start justify-between gap-4">
                <div>
                    <h3 class="text-base font-bold text-gray-900 dark:text-white">Konfirmasi Pengajuan Pekerjaan Vendor</h3>
                    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Pastikan Unit, QC, tanggal, dan nominal sudah benar sebelum dikirim ke SPV Logistik &amp; Pengadaan.</p>
                </div>
                <button type="button" @click="showConfirmModal = false" class="text-gray-400 hover:text-gray-700">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 14 14"><path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m1 1 6 6m0 0 6 6M7 7l6-6M7 7l-6 6" /></svg>
                </button>
            </div>
            <div class="p-5 space-y-3 text-sm">
                <div class="rounded-xl bg-gray-50 dark:bg-gray-900/40 p-3.5 space-y-1.5 border border-gray-100 dark:border-gray-700">
                    <div class="flex justify-between gap-2">
                        <span class="text-gray-500">Tanggal:</span>
                        <span class="font-bold text-gray-900 dark:text-white" x-text="tanggalTampil"></span>
                    </div>
                    <div class="flex justify-between gap-2">
                        <span class="text-gray-500">Unit:</span>
                        <span class="font-bold text-gray-900 dark:text-white text-right" x-text="selectedUnitInfo?.label_formatted || '-'"></span>
                    </div>
                    <div class="flex justify-between gap-2">
                        <span class="text-gray-500">QC:</span>
                        <span class="font-bold text-indigo-600 dark:text-indigo-400 text-right" x-text="selectedQcLabel"></span>
                    </div>
                    <div class="flex justify-between gap-2 border-t border-gray-200 dark:border-gray-700 pt-1.5 mt-1.5">
                        <span class="text-gray-500">Total Nominal (<span x-text="items.length"></span> item):</span>
                        <span class="font-extrabold text-green-600 dark:text-green-400" x-text="formatRupiah(getTotalNominal())"></span>
                    </div>
                </div>
            </div>
            <div class="flex justify-end gap-3 px-5 py-4 bg-gray-50 border-t border-gray-100 dark:bg-gray-900/40 dark:border-gray-700">
                <button type="button" @click="showConfirmModal = false"
                    class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-100 dark:bg-gray-800 dark:text-gray-200 dark:border-gray-600">Batal</button>
                <button type="button" :disabled="submitting" @click="submitOrder()"
                    class="px-4 py-2 text-sm font-medium text-white bg-green-600 rounded-lg hover:bg-green-700 shadow-sm disabled:opacity-60">
                    <span x-text="submitting ? 'Menyimpan...' : 'Ya, Simpan & Kirim'"></span>
                </button>
            </div>
        </div>
    </div>
</div>

<script>
function createVendorOrderComponent() {
    return {
        tanggalTampil: '{{ now()->format('d-m-Y') }}',
        tanggalSimpan: '{{ now()->format('Y-m-d') }}',
        pembangunanUnitId: '',
        qcId: '',
        catatan: '',
        qcs: [],
        allPembangunanUnits: {!! $pembangunanUnits->toJson() !!},
        loadingQc: false,
        submitting: false,
        showConfirmModal: false,
        items: [
            { pekerjaan: '', nama_vendor: '', nominal: 0, nominal_display: '', keterangan: '' }
        ],

        get selectedUnitInfo() {
            if (!this.pembangunanUnitId) return null;
            return this.allPembangunanUnits.find(pu => pu.id == this.pembangunanUnitId) || null;
        },

        get selectedQcLabel() {
            const q = this.qcs.find(item => item.id == this.qcId);
            return q ? q.label : '-';
        },

        init() {
            this.$nextTick(() => {
                const pemSelectEl = $(this.$refs.pembangunanSelect);
                pemSelectEl.empty().append('<option value="">-- Pilih Pembangunan Unit --</option>');
                this.allPembangunanUnits.forEach(pu => {
                    pemSelectEl.append(new Option(pu.label_formatted, pu.id, false, false));
                });

                pemSelectEl.select2({
                    theme: 'bootstrap4',
                    placeholder: '-- Pilih Pembangunan Unit --',
                    allowClear: true,
                    width: '100%'
                }).on('change', (e) => {
                    this.pembangunanUnitId = e.target.value;
                    this.onPembangunanChange();
                });

                const qcSelectEl = $(this.$refs.qcSelect);
                qcSelectEl.select2({
                    theme: 'bootstrap4',
                    placeholder: '-- Pilih QC --',
                    allowClear: true,
                    width: '100%'
                }).on('change.vendorQc', (e) => {
                    this.qcId = e.target.value;
                });
            });
        },

        async onPembangunanChange() {
            this.qcId = '';
            this.qcs = [];
            const qcSelectEl = $(this.$refs.qcSelect);
            qcSelectEl.val('').empty().append('<option value="">-- Pilih QC --</option>').trigger('change.select2');

            if (!this.pembangunanUnitId) return;

            this.loadingQc = true;
            try {
                const url = `{{ route('gudang.pekerjaanVendor.qcList', ['pembangunanUnitId' => '___ID___']) }}`.replace('___ID___', this.pembangunanUnitId);
                const res = await fetch(url);
                if (res.ok) {
                    const data = await res.json();
                    this.qcs = data.qcs || [];
                    this.$nextTick(() => {
                        qcSelectEl.empty().append('<option value="">-- Pilih QC --</option>');
                        this.qcs.forEach(q => {
                            qcSelectEl.append(new Option(q.label, q.id, false, false));
                        });
                        qcSelectEl.trigger('change.select2');
                    });
                }
            } catch (e) {
                console.error(e);
            }
            this.loadingQc = false;
        },

        addRow() {
            this.items.push({ pekerjaan: '', nama_vendor: '', nominal: 0, nominal_display: '', keterangan: '' });
        },

        removeRow(index) {
            if (this.items.length > 1) {
                this.items.splice(index, 1);
            }
        },

        onNominalInput(row, event) {
            const clean = String(event.target.value || '').replace(/[^0-9]/g, '');
            const num = parseInt(clean, 10);
            if (isNaN(num) || num <= 0) {
                row.nominal = 0;
                row.nominal_display = '';
            } else {
                row.nominal = num;
                row.nominal_display = num.toLocaleString('id-ID');
            }
        },

        formatRupiah(val) {
            const num = parseFloat(val) || 0;
            return 'Rp ' + Math.round(num).toLocaleString('id-ID');
        },

        getTotalNominal() {
            return this.items.reduce((sum, item) => sum + (parseFloat(item.nominal) || 0), 0);
        },

        validateAndOpenConfirm() {
            if (!this.tanggalSimpan) {
                Swal.fire('Peringatan', 'Tanggal wajib diisi!', 'warning');
                return;
            }
            if (!this.pembangunanUnitId) {
                Swal.fire('Peringatan', 'Silakan pilih Pembangunan Unit (Proses) terlebih dahulu!', 'warning');
                return;
            }
            if (!this.qcId) {
                Swal.fire('Peringatan', 'Silakan pilih QC ke berapa terlebih dahulu!', 'warning');
                return;
            }
            if (this.items.length === 0) {
                Swal.fire('Peringatan', 'Minimal harus ada 1 baris pekerjaan vendor!', 'warning');
                return;
            }

            for (let i = 0; i < this.items.length; i++) {
                const row = this.items[i];
                if (!row.pekerjaan || !row.pekerjaan.trim()) {
                    Swal.fire('Peringatan', `Baris ke-${i + 1}: Nama pekerjaan vendor wajib diisi!`, 'warning');
                    return;
                }
                if (!row.nominal || row.nominal <= 0) {
                    Swal.fire('Peringatan', `Baris ke-${i + 1}: Nominal harus lebih dari Rp 0!`, 'warning');
                    return;
                }
            }

            this.showConfirmModal = true;
        },

        async submitOrder() {
            this.submitting = true;
            try {
                const res = await fetch("{{ route('gudang.pekerjaanVendor.store') }}", {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({
                        pembangunan_unit_id: this.pembangunanUnitId,
                        pembangunan_unit_qc_id: this.qcId,
                        tanggal: this.tanggalSimpan,
                        catatan: this.catatan,
                        items: this.items.map(r => ({
                            pekerjaan: r.pekerjaan.trim(),
                            nama_vendor: r.nama_vendor ? r.nama_vendor.trim() : null,
                            nominal: r.nominal,
                            keterangan: r.keterangan ? r.keterangan.trim() : null
                        }))
                    })
                });
                const data = await res.json();
                this.submitting = false;
                this.showConfirmModal = false;

                if (res.ok) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Berhasil!',
                        text: data.message || 'Pengajuan pekerjaan vendor berhasil dikirim.',
                        timer: 1800,
                        showConfirmButton: false
                    }).then(() => {
                        window.location.href = data.redirect_url || "{{ route('gudang.pekerjaanVendor.index') }}";
                    });
                } else {
                    Swal.fire('Gagal', data.message || 'Terjadi kesalahan validasi.', 'error');
                }
            } catch (e) {
                this.submitting = false;
                this.showConfirmModal = false;
                Swal.fire('Error', 'Terjadi kesalahan server saat menyimpan pengajuan.', 'error');
            }
        }
    };
}
</script>
@endsection
