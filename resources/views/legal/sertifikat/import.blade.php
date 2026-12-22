@extends('layouts.app')

@section('pageActive', 'Legal-Sertifikat')

@section('content')
    <div class="w-full max-w-full space-y-5"
        x-init="sidebarToggle = true"
        x-data="legalImportPage({
            selectedUbsId: '{{ $selectedUbsId }}',
            templateBaseUrl: '{{ route('legal.sertifikat.import.template') }}',
            previewUrl: '{{ route('legal.sertifikat.import.preview') }}',
            csrfToken: '{{ csrf_token() }}'
        })">

        {{-- Top Bar --}}
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex flex-wrap items-center gap-3">
                <a href="{{ route('legal.sertifikat.index', ['ubs_id' => $selectedUbsId]) }}"
                    class="inline-flex items-center gap-1.5 rounded-lg border border-gray-200 bg-white px-3.5 py-2 text-xs font-semibold text-gray-700 shadow-xs transition hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" />
                    </svg>
                    Kembali ke Daftar Sertifikat
                </a>
                <div>
                    <h1 class="text-xl font-bold text-gray-900 dark:text-white">
                        Import Data Sirkulasi &amp; Posisi Sertifikat
                    </h1>
                    <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                        Download template per perumahan, upload file Excel dengan drag &amp; drop, lalu validasi sebelum disimpan ke master.
                    </p>
                </div>
            </div>
        </div>

        {{-- Langkah 1 & 2 Grid --}}
        <div class="grid grid-cols-1 gap-5 lg:grid-cols-12">
            {{-- Langkah 1: Pilih Perumahan & Download Template --}}
            <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm lg:col-span-5 dark:border-gray-800 dark:bg-white/[0.03]">
                <div class="mb-3 flex items-center gap-2.5">
                    <span class="inline-flex h-7 w-7 items-center justify-center rounded-full bg-emerald-700 text-xs font-bold text-white">
                        1
                    </span>
                    <div>
                        <h2 class="text-sm font-bold text-gray-900 dark:text-white">Pilih Perumahan &amp; Download Template</h2>
                        <p class="text-xs text-gray-500 dark:text-gray-400">Template otomatis terisi ID perumahan terpilih.</p>
                    </div>
                </div>

                <div class="space-y-4">
                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-300">
                            Perumahan Tujuan <span class="text-rose-500">*</span>
                        </label>
                        <select x-model="ubsId" @change="resetPreview()"
                            class="w-full rounded-lg border border-gray-300 bg-gray-50 px-3 py-2.5 text-sm text-gray-800 outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                            @foreach ($perumahanList as $ubs)
                                <option value="{{ $ubs->id }}">
                                    {{ $ubs->nama_ubs }} ({{ $ubs->kode_ubs }}) — ID: {{ $ubs->id }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="rounded-xl border border-emerald-200 bg-emerald-50/50 p-3.5 text-xs text-emerald-900 dark:border-emerald-900/50 dark:bg-emerald-950/20 dark:text-emerald-200">
                        <div class="font-semibold">Ketentuan Template &amp; Validasi:</div>
                        <ul class="mt-1.5 list-disc space-y-1 pl-4">
                            <li>ID Perumahan sudah terisi otomatis di sel <strong>B2</strong> pada template.</li>
                            <li>Maksimal <strong>1.000 baris</strong> per file upload agar proses preview dan simpan tetap cepat.</li>
                            <li>Jenis <strong>Lain-lain</strong> boleh memiliki nama sertifikat yang sama (mis. <em>Kavling Sisa</em>, <em>Fasum</em>).</li>
                            <li><strong>Nomor HGB / NIBEL</strong> dicek unik terhadap master &amp; antar baris (kecuali kosong / <em>BELUM TERBIT...</em>).</li>
                            <li>Kolom <em>Luas Bidang</em>, <em>Status Penjualan</em>, <em>Keterangan</em>, dan <em>Status Tebus / Ambil</em> boleh dikosongkan.</li>
                        </ul>
                    </div>

                    <a :href="templateDownloadUrl"
                        class="inline-flex w-full items-center justify-center gap-2 rounded-lg bg-emerald-700 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-800">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3" />
                        </svg>
                        Download Template Excel (.xlsx)
                    </a>
                </div>
            </div>

            {{-- Langkah 2: Drag & Drop Upload File --}}
            <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm lg:col-span-7 dark:border-gray-800 dark:bg-white/[0.03]">
                <div class="mb-3 flex items-center gap-2.5">
                    <span class="inline-flex h-7 w-7 items-center justify-center rounded-full bg-sky-700 text-xs font-bold text-white">
                        2
                    </span>
                    <div>
                        <h2 class="text-sm font-bold text-gray-900 dark:text-white">Upload File Excel (.xlsx / .xls)</h2>
                        <p class="text-xs text-gray-500 dark:text-gray-400">Seret &amp; lepas file template yang sudah diisi ke kotak di bawah ini.</p>
                    </div>
                </div>

                <div
                    @dragover.prevent="isDragging = true"
                    @dragleave.prevent="isDragging = false"
                    @drop.prevent="handleDrop($event)"
                    @click="$refs.fileInput.click()"
                    :class="isDragging
                        ? 'border-emerald-500 bg-emerald-50/70 dark:bg-emerald-950/30'
                        : 'border-gray-300 bg-gray-50/70 hover:border-emerald-400 hover:bg-emerald-50/30 dark:border-gray-700 dark:bg-gray-900/40'"
                    class="flex cursor-pointer flex-col items-center justify-center rounded-2xl border-2 border-dashed px-6 py-10 text-center transition">

                    <input type="file" x-ref="fileInput" accept=".xlsx,.xls" class="hidden" @change="handleFileSelect($event)">

                    <div class="mb-3 flex h-12 w-12 items-center justify-center rounded-full bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 16.5V9.75m0 0 3 3m-3-3-3 3M6.75 19.5a4.5 4.5 0 0 1-1.41-8.775 5.25 5.25 0 0 1 10.233-2.33 3 3 0 0 1 3.758 3.848A3.752 3.752 0 0 1 18 19.5H6.75Z" />
                        </svg>
                    </div>

                    <template x-if="!selectedFile">
                        <div>
                            <p class="text-sm font-semibold text-gray-800 dark:text-white">
                                Seret &amp; lepas file Excel di sini, atau <span class="text-emerald-700 underline dark:text-emerald-400">klik untuk memilih file</span>
                            </p>
                            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                Format didukung: .xlsx, .xls (maksimal 5 MB, 1.000 baris)
                            </p>
                        </div>
                    </template>

                    <template x-if="selectedFile">
                        <div @click.stop class="flex flex-col items-center gap-2">
                            <div class="inline-flex items-center gap-2 rounded-lg border border-emerald-200 bg-white px-4 py-2 text-sm font-semibold text-emerald-800 shadow-xs dark:border-emerald-800 dark:bg-gray-800 dark:text-emerald-300">
                                <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" />
                                </svg>
                                <span x-text="selectedFile.name"></span>
                                <span class="text-xs font-normal text-gray-500" x-text="'(' + formatSize(selectedFile.size) + ')'"></span>
                            </div>
                            <button type="button" @click="clearFile()"
                                class="text-xs font-semibold text-rose-600 hover:underline dark:text-rose-400">
                                Ganti / Hapus File
                            </button>
                        </div>
                    </template>
                </div>

                <div class="mt-4 flex flex-wrap items-center justify-between gap-3">
                    <span class="text-xs text-gray-500 dark:text-gray-400">
                        File akan dibaca dan divalidasi di tabel preview terlebih dahulu sebelum masuk ke database.
                    </span>
                    <button type="button" @click="submitPreview()"
                        :disabled="!selectedFile || isLoadingPreview"
                        class="inline-flex items-center gap-2 rounded-lg bg-sky-700 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-sky-800 disabled:cursor-not-allowed disabled:opacity-50">
                        <svg x-show="!isLoadingPreview" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                        </svg>
                        <svg x-show="isLoadingPreview" class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                        </svg>
                        <span x-text="isLoadingPreview ? 'Memproses Preview...' : 'Preview & Validasi Data'"></span>
                    </button>
                </div>
            </div>
        </div>

        {{-- Langkah 3: Preview & Validasi Data --}}
        <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-800 dark:bg-white/[0.03]">
            <div class="flex flex-col gap-3 border-b border-gray-100 pb-4 lg:flex-row lg:items-center lg:justify-between dark:border-gray-800">
                <div class="flex items-center gap-2.5">
                    <span class="inline-flex h-7 w-7 items-center justify-center rounded-full bg-gray-800 text-xs font-bold text-white dark:bg-gray-700">
                        3
                    </span>
                    <div>
                        <h2 class="text-sm font-bold text-gray-900 dark:text-white">
                            Preview &amp; Hasil Validasi Import
                            <template x-if="previewUbs">
                                <span class="ml-1 font-semibold text-emerald-700 dark:text-emerald-400"
                                    x-text="'— ' + previewUbs.nama_ubs + ' (' + previewUbs.kode_ubs + ')'"></span>
                            </template>
                        </h2>
                        <p class="text-xs text-gray-500 dark:text-gray-400">
                            Pastikan seluruh baris berstatus <strong>Valid</strong> sebelum disimpan ke master.
                        </p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <span class="rounded-lg border border-gray-200 bg-gray-50 px-3 py-1.5 text-xs font-semibold text-gray-700 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300"
                        x-text="'Total Baris: ' + previewSummary.total"></span>
                    <span class="rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-700 dark:border-emerald-900/50 dark:bg-emerald-950/30 dark:text-emerald-300"
                        x-text="'Valid: ' + previewSummary.valid"></span>
                    <span class="rounded-lg border border-rose-200 bg-rose-50 px-3 py-1.5 text-xs font-semibold text-rose-700 dark:border-rose-900/50 dark:bg-rose-950/30 dark:text-rose-300"
                        x-text="'Error / Duplikat HGB: ' + previewSummary.error"></span>

                    <template x-if="previewSummary.error > 0">
                        <button type="button" @click="onlyErrors = !onlyErrors"
                            :class="onlyErrors ? 'bg-rose-600 text-white border-rose-600' : 'bg-white text-rose-700 border-rose-300 dark:bg-gray-800 dark:text-rose-300'"
                            class="rounded-lg border px-3 py-1.5 text-xs font-semibold transition">
                            <span x-text="onlyErrors ? 'Tampilkan Semua Baris' : 'Filter Error Saja (' + previewSummary.error + ')'"></span>
                        </button>
                    </template>
                </div>
            </div>

            {{-- Form Hidden Submit Import --}}
            <form x-ref="saveImportForm" action="{{ route('legal.sertifikat.import.store') }}" method="POST" class="hidden">
                @csrf
                <input type="hidden" name="import_token" :value="importToken || ''">
            </form>

            <template x-if="hasPreviewed && previewSummary.error > 0">
                <div class="mt-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs text-rose-800 dark:border-rose-900/50 dark:bg-rose-950/30 dark:text-rose-300">
                    <strong>Perhatian:</strong> Ditemukan <strong x-text="previewSummary.error"></strong> baris bermasalah
                    (termasuk <strong x-text="previewSummary.duplicate_hgb"></strong> duplikat Nomor HGB / NIBEL).
                    Harap perbaiki baris berwarna merah di file Excel Anda, lalu upload dan preview ulang agar seluruh data dapat disimpan.
                </div>
            </template>

            <div class="mt-4 max-h-[640px] overflow-auto rounded-xl border border-gray-200 dark:border-gray-800" style="max-height: 640px;">
                <table class="min-w-full divide-y divide-gray-200 text-sm dark:divide-gray-800">
                    <thead class="sticky top-0 z-10 bg-[#1b4d3e] text-white">
                        <tr>
                            <th class="whitespace-nowrap px-3 py-2.5 text-center text-xs font-semibold uppercase">Baris Excel</th>
                            <th class="whitespace-nowrap px-3 py-2.5 text-center text-xs font-semibold uppercase">Status Validasi</th>
                            <th class="whitespace-nowrap px-3 py-2.5 text-center text-xs font-semibold uppercase">Jenis</th>
                            <th class="whitespace-nowrap px-3 py-2.5 text-left text-xs font-semibold uppercase">Blok / Nama Sertifikat</th>
                            <th class="whitespace-nowrap px-3 py-2.5 text-left text-xs font-semibold uppercase">Nomor HGB / NIBEL</th>
                            <th class="whitespace-nowrap px-3 py-2.5 text-center text-xs font-semibold uppercase">Status Sertip</th>
                            <th class="whitespace-nowrap px-3 py-2.5 text-center text-xs font-semibold uppercase">Luas Bidang</th>
                            <th class="whitespace-nowrap px-3 py-2.5 text-left text-xs font-semibold uppercase">Status Penjualan</th>
                            <th class="whitespace-nowrap px-3 py-2.5 text-left text-xs font-semibold uppercase">Keterangan</th>
                            <th class="whitespace-nowrap px-3 py-2.5 text-center text-xs font-semibold uppercase">Status Tebus / Ambil</th>
                            <th class="whitespace-nowrap px-3 py-2.5 text-left text-xs font-semibold uppercase">Catatan Validasi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-gray-800">
                        <template x-if="!hasPreviewed">
                            <tr>
                                <td colspan="11" class="px-4 py-10 text-center text-sm text-gray-500 dark:text-gray-400">
                                    Belum ada file yang dipreview. Silakan download template, isi data, lalu drop file Excel di Langkah 2.
                                </td>
                            </tr>
                        </template>

                        <template x-for="row in filteredPreviewRows" :key="row.row_number">
                            <tr :class="row.is_valid
                                ? 'bg-white hover:bg-emerald-50/40 dark:bg-transparent dark:hover:bg-white/[0.02]'
                                : 'bg-rose-50/80 dark:bg-rose-950/20'">
                                <td class="whitespace-nowrap px-3 py-2.5 text-center text-xs font-semibold text-gray-600 dark:text-gray-300"
                                    x-text="row.row_number"></td>
                                <td class="whitespace-nowrap px-3 py-2.5 text-center">
                                    <template x-if="row.is_valid">
                                        <span class="inline-flex items-center rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-semibold text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300">
                                            Valid
                                        </span>
                                    </template>
                                    <template x-if="!row.is_valid">
                                        <span class="inline-flex items-center rounded-full bg-rose-100 px-2.5 py-0.5 text-xs font-semibold text-rose-800 dark:bg-rose-900/40 dark:text-rose-300"
                                            x-text="row.is_duplicate_hgb ? 'Duplikat HGB' : 'Error'"></span>
                                    </template>
                                </td>
                                <td class="whitespace-nowrap px-3 py-2.5 text-center text-xs font-medium" x-text="row.display.jenis"></td>
                                <td class="whitespace-nowrap px-3 py-2.5 text-xs font-semibold text-gray-900 dark:text-white" x-text="row.display.nama_sertifikat"></td>
                                <td class="whitespace-nowrap px-3 py-2.5 text-xs text-gray-700 dark:text-gray-300" x-text="row.display.nomor_hgb_nibel"></td>
                                <td class="whitespace-nowrap px-3 py-2.5 text-center text-xs font-medium" x-text="row.display.status_sertif"></td>
                                <td class="whitespace-nowrap px-3 py-2.5 text-center text-xs text-gray-700 dark:text-gray-300" x-text="row.display.luas_bidang"></td>
                                <td class="whitespace-nowrap px-3 py-2.5 text-xs text-gray-700 dark:text-gray-300" x-text="row.display.status_penjualan"></td>
                                <td class="max-w-xs truncate px-3 py-2.5 text-xs text-gray-700 dark:text-gray-300" :title="row.display.keterangan" x-text="row.display.keterangan"></td>
                                <td class="whitespace-nowrap px-3 py-2.5 text-center text-xs font-medium" x-text="row.display.status_tebus_ambil"></td>
                                <td class="px-3 py-2.5 text-xs">
                                    <template x-if="row.is_valid">
                                        <span class="text-emerald-700 dark:text-emerald-400">Siap diimport</span>
                                    </template>
                                    <template x-if="!row.is_valid">
                                        <ul class="list-disc space-y-0.5 pl-4 text-rose-700 dark:text-rose-300">
                                            <template x-for="(err, errIdx) in row.errors" :key="errIdx">
                                                <li x-text="err"></li>
                                            </template>
                                        </ul>
                                    </template>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>

            {{-- Footer Aksi Simpan (Terpisah di bawah tabel) --}}
            <div class="mt-4 flex flex-col gap-3 border-t border-gray-200 pt-4 sm:flex-row sm:items-center sm:justify-between dark:border-gray-800">
                <div class="text-xs text-gray-500 dark:text-gray-400">
                    <template x-if="!hasPreviewed">
                        <span>Upload dan preview file terlebih dahulu untuk mengaktifkan tombol simpan.</span>
                    </template>
                    <template x-if="hasPreviewed && previewSummary.error > 0">
                        <span class="font-medium text-rose-600 dark:text-rose-400">
                            Tombol simpan akan aktif setelah seluruh baris error diperbaiki dan di-preview ulang.
                        </span>
                    </template>
                    <template x-if="canSaveImport">
                        <span class="font-medium text-emerald-700 dark:text-emerald-400">
                            Siap menyimpan <strong x-text="previewSummary.valid"></strong> data sertifikat ke master.
                        </span>
                    </template>
                </div>

                <button type="button"
                    @click="confirmSaveImport()"
                    :disabled="!canSaveImport || isSavingImport"
                    class="inline-flex items-center justify-center gap-2 rounded-xl bg-emerald-700 px-6 py-2.5 text-sm font-bold text-white shadow-md transition hover:bg-emerald-800 disabled:cursor-not-allowed disabled:bg-gray-300 disabled:text-gray-500 disabled:shadow-none dark:disabled:bg-gray-800 dark:disabled:text-gray-500">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                    </svg>
                    <span x-text="isSavingImport ? 'Menyimpan ke Master...' : ('Simpan Semua ke Master Data (' + previewSummary.valid + ')')"></span>
                </button>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        function legalImportPage(config) {
            return {
                ubsId: config.selectedUbsId || '',
                isDragging: false,
                selectedFile: null,
                isLoadingPreview: false,
                isSavingImport: false,
                hasPreviewed: false,
                onlyErrors: false,
                importToken: null,
                previewUbs: null,
                previewSummary: {
                    total: 0,
                    valid: 0,
                    error: 0,
                    duplicate_hgb: 0
                },
                previewRows: [],

                get templateDownloadUrl() {
                    return `${config.templateBaseUrl}?ubs_id=${encodeURIComponent(this.ubsId)}`;
                },

                get canSaveImport() {
                    return this.hasPreviewed
                        && this.importToken !== null
                        && this.previewSummary.error === 0
                        && this.previewSummary.valid > 0;
                },

                get filteredPreviewRows() {
                    if (!this.onlyErrors) {
                        return this.previewRows;
                    }
                    return this.previewRows.filter(row => !row.is_valid);
                },

                handleFileSelect(event) {
                    const file = event.target.files[0];
                    if (file) {
                        this.validateAndSetFile(file);
                    }
                },

                handleDrop(event) {
                    this.isDragging = false;
                    const file = event.dataTransfer.files[0];
                    if (file) {
                        this.validateAndSetFile(file);
                    }
                },

                validateAndSetFile(file) {
                    const allowedExt = /\.(xlsx|xls)$/i;
                    if (!allowedExt.test(file.name)) {
                        Swal.fire({
                            icon: 'warning',
                            title: 'Format File Tidak Sesuai',
                            text: 'Harap pilih file Excel dengan ekstensi .xlsx atau .xls.'
                        });
                        return;
                    }
                    this.selectedFile = file;
                    this.resetPreview();
                },

                clearFile() {
                    this.selectedFile = null;
                    if (this.$refs.fileInput) {
                        this.$refs.fileInput.value = '';
                    }
                    this.resetPreview();
                },

                resetPreview() {
                    this.hasPreviewed = false;
                    this.onlyErrors = false;
                    this.importToken = null;
                    this.previewUbs = null;
                    this.previewSummary = { total: 0, valid: 0, error: 0, duplicate_hgb: 0 };
                    this.previewRows = [];
                },

                formatSize(bytes) {
                    if (!bytes) return '0 KB';
                    if (bytes < 1024 * 1024) {
                        return (bytes / 1024).toFixed(1) + ' KB';
                    }
                    return (bytes / (1024 * 1024)).toFixed(2) + ' MB';
                },

                async submitPreview() {
                    if (!this.selectedFile || this.isLoadingPreview) return;

                    this.isLoadingPreview = true;
                    this.resetPreview();

                    const formData = new FormData();
                    formData.append('file', this.selectedFile);
                    formData.append('ubs_id', this.ubsId);

                    try {
                        const response = await fetch(config.previewUrl, {
                            method: 'POST',
                            headers: {
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': config.csrfToken,
                                'X-Requested-With': 'XMLHttpRequest'
                            },
                            body: formData
                        });

                        const data = await response.json();

                        if (!response.ok) {
                            throw new Error(data.message || 'Gagal membaca dan memvalidasi file Excel.');
                        }

                        this.hasPreviewed = true;
                        this.importToken = data.token || null;
                        this.previewUbs = data.ubs || null;
                        this.previewSummary = data.summary || { total: 0, valid: 0, error: 0, duplicate_hgb: 0 };
                        this.previewRows = data.rows || [];

                        if (this.previewSummary.error > 0) {
                            Swal.fire({
                                icon: 'warning',
                                title: 'Ditemukan Data Perlu Perbaikan',
                                text: `Dari ${this.previewSummary.total} baris, ada ${this.previewSummary.error} baris bermasalah. Cek tabel preview untuk detailnya.`
                            });
                        } else {
                            Swal.fire({
                                icon: 'success',
                                title: 'Validasi Berhasil',
                                text: `${this.previewSummary.valid} baris valid dan siap disimpan ke master.`,
                                timer: 2000,
                                showConfirmButton: false
                            });
                        }
                    } catch (err) {
                        Swal.fire({
                            icon: 'error',
                            title: 'Gagal Preview Import',
                            text: err.message || 'Terjadi kesalahan saat memvalidasi file Excel.'
                        });
                    } finally {
                        this.isLoadingPreview = false;
                    }
                },

                confirmSaveImport() {
                    if (!this.canSaveImport || this.isSavingImport) return;

                    const namaUbs = this.previewUbs ? `${this.previewUbs.nama_ubs} (${this.previewUbs.kode_ubs})` : 'perumahan terpilih';

                    Swal.fire({
                        title: 'Simpan Hasil Import?',
                        text: `Sebanyak ${this.previewSummary.valid} data sertifikat akan ditambahkan ke ${namaUbs} dan dicatat sebagai riwayat awal.`,
                        icon: 'question',
                        showCancelButton: true,
                        confirmButtonColor: '#047857',
                        cancelButtonColor: '#6b7280',
                        confirmButtonText: 'Ya, Simpan Semua',
                        cancelButtonText: 'Batal'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            this.isSavingImport = true;
                            this.$refs.saveImportForm.submit();
                        }
                    });
                }
            };
        }
    </script>
@endpush
