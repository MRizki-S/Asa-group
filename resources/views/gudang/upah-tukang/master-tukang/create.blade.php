@extends('layouts.app')

@section('pageActive', 'MasterTukangTerpadu')

@section('content')
<div class="mx-auto max-w-[--breakpoint-2xl] p-4 md:p-6">

    <div x-data="{ pageName: 'MasterTukangTerpadu' }">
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

    <form action="{{ route('gudang.upahTukang.masterTukang.store') }}" method="POST" x-data="masterTukangTerpaduForm()">
        @csrf

        <div class="rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03] mb-6">
            <div class="px-5 py-4 sm:px-6 sm:py-5">
                <h3 class="text-base font-medium text-gray-800 dark:text-white/90 mb-4 border-b border-gray-100 dark:border-gray-800 pb-2">
                    Tambah Master Tukang
                </h3>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    {{-- Jenis Tukang --}}
                    <div>
                        <label for="jenis_tukang" class="block mb-2 text-sm font-medium text-gray-900 dark:text-white">
                            Jenis Tukang <span class="text-red-500">*</span>
                        </label>
                        <select id="jenis_tukang" name="jenis_tukang" x-model="jenis_tukang" required
                            class="w-full bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg p-2.5 dark:bg-gray-700 dark:border-gray-600 dark:text-white focus:ring-blue-500 focus:border-blue-500">
                            <option value="harian">Tukang Harian</option>
                            <option value="borongan">Kepala Borongan / Kepala Tukang</option>
                        </select>
                    </div>

                    {{-- Nama Tukang / Kepala Borongan --}}
                    <div>
                        <label for="nama_tukang" class="block mb-2 text-sm font-medium text-gray-900 dark:text-white">
                            <span x-text="jenis_tukang === 'borongan' ? 'Nama Kepala Borongan / Kepala Tukang' : 'Nama Tukang'"></span>
                            <span class="text-red-500">*</span>
                        </label>
                        <input type="text" id="nama_tukang" name="nama_tukang" value="{{ old('nama_tukang') }}" required
                            :placeholder="jenis_tukang === 'borongan' ? 'Contoh: Pak Slamet' : 'Masukkan nama tukang'"
                            class="w-full bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg p-2.5 dark:bg-gray-700 dark:border-gray-600 dark:text-white focus:ring-blue-500 focus:border-blue-500">
                    </div>

                    {{-- Referensi (khusus harian) --}}
                    <div x-show="jenis_tukang === 'harian'">
                        <label for="jenis_referensi" class="block mb-2 text-sm font-medium text-gray-900 dark:text-white">
                            Kategori Harian <span class="text-red-500">*</span>
                        </label>
                        <select id="jenis_referensi" name="jenis_referensi" x-model="jenis_referensi"
                            :required="jenis_tukang === 'harian'"
                            class="w-full bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg p-2.5 dark:bg-gray-700 dark:border-gray-600 dark:text-white focus:ring-blue-500 focus:border-blue-500">
                            <option value="perumahan">ABM (Perumahan)</option>
                            <option value="mangoon">Mangoon (Kontraktor)</option>
                        </select>
                    </div>

                    {{-- Gaji Harian Default (khusus harian) --}}
                    <div x-show="jenis_tukang === 'harian'">
                        <label for="gaji_display" class="block mb-2 text-sm font-medium text-gray-900 dark:text-white">
                            Gaji Harian Default <span class="text-red-500">*</span>
                        </label>
                        <div class="flex">
                            <span class="inline-flex items-center rounded-l-lg border border-r-0 border-gray-300 bg-gray-100 px-3 text-sm text-gray-500 dark:bg-gray-700 dark:border-gray-600 dark:text-gray-400">
                                Rp
                            </span>
                            <input type="text" id="gaji_display" x-model="gaji_display" @input="formatGaji($event)"
                                :required="jenis_tukang === 'harian'" placeholder="Masukkan nominal gaji"
                                class="w-full rounded-r-lg bg-gray-50 border border-gray-300 text-gray-900 text-sm p-2.5 dark:bg-gray-700 dark:border-gray-600 dark:text-white focus:ring-blue-500 focus:border-blue-500">
                        </div>
                        <input type="hidden" name="gaji_harian_default" :value="jenis_tukang === 'borongan' ? 0 : gaji_raw">
                    </div>

                    {{-- Jam Kerja Default (khusus harian) --}}
                    <div x-show="jenis_tukang === 'harian'">
                        <label for="jam_kerja_default" class="block mb-2 text-sm font-medium text-gray-900 dark:text-white">
                            Jam Kerja Default <span class="text-red-500">*</span>
                        </label>
                        <div class="flex">
                            <input type="number" id="jam_kerja_default" name="jam_kerja_default" x-model.number="jam_kerja_default"
                                :required="jenis_tukang === 'harian'" min="1" max="24"
                                class="w-full rounded-l-lg bg-gray-50 border border-gray-300 text-gray-900 text-sm p-2.5 dark:bg-gray-700 dark:border-gray-600 dark:text-white focus:ring-blue-500 focus:border-blue-500">
                            <span class="inline-flex items-center rounded-r-lg border border-l-0 border-gray-300 bg-gray-100 px-3 text-sm text-gray-500 dark:bg-gray-700 dark:border-gray-600 dark:text-gray-400">
                                Jam / Hari
                            </span>
                        </div>
                    </div>

                    {{-- Status Aktif --}}
                    <div>
                        <label class="block mb-2 text-sm font-medium text-gray-900 dark:text-white font-semibold">
                            Status Aktif
                        </label>
                        <div class="mt-3">
                            <label class="relative inline-flex items-center cursor-pointer">
                                <input type="checkbox" name="status" value="active" x-model="status" class="sr-only peer">
                                <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none rounded-full peer dark:bg-gray-700 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:start-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-blue-600"></div>
                                <span class="ms-3 text-sm font-medium text-gray-900 dark:text-gray-300" x-text="status ? 'Aktif' : 'Non-Aktif'"></span>
                            </label>
                        </div>
                    </div>
                </div>

                {{-- Info Rekening Bank (Opsional) --}}
                <div class="mt-6 pt-5 border-t border-gray-100 dark:border-gray-800">
                    <h4 class="text-sm font-semibold text-gray-800 dark:text-white/90 mb-3">
                        Informasi Rekening Bank (Opsional)
                    </h4>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mb-4">
                        Digunakan untuk auto-fill tujuan transfer pada Tab Upah Borongan.
                    </p>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                        <div>
                            <label for="nama_bank" class="block mb-2 text-sm font-medium text-gray-900 dark:text-white">Nama Bank</label>
                            <input type="text" id="nama_bank" name="nama_bank" value="{{ old('nama_bank') }}" placeholder="Contoh: BCA / Mandiri / BRI"
                                class="w-full bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg p-2.5 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                        </div>
                        <div>
                            <label for="nomor_rekening" class="block mb-2 text-sm font-medium text-gray-900 dark:text-white">Nomor Rekening</label>
                            <input type="text" id="nomor_rekening" name="nomor_rekening" value="{{ old('nomor_rekening') }}" placeholder="Contoh: 0891234567"
                                class="w-full bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg p-2.5 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                        </div>
                        <div>
                            <label for="atas_nama_rekening" class="block mb-2 text-sm font-medium text-gray-900 dark:text-white">Atas Nama Rekening</label>
                            <input type="text" id="atas_nama_rekening" name="atas_nama_rekening" value="{{ old('atas_nama_rekening') }}" placeholder="Contoh: Slamet Riyadi"
                                class="w-full bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg p-2.5 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="flex justify-end gap-2">
            <a href="{{ route('gudang.upahTukang.masterTukang.index') }}"
                class="px-5 py-2.5 text-sm font-medium text-gray-700 bg-gray-200 rounded-lg hover:bg-gray-300 dark:bg-gray-700 dark:text-white">
                Batal
            </a>
            <button type="submit"
                class="px-6 py-2.5 text-sm font-medium text-white bg-blue-600 rounded-lg hover:bg-blue-700">
                Simpan Master Tukang
            </button>
        </div>
    </form>
</div>

<script>
    function masterTukangTerpaduForm() {
        const oldGaji = '{{ old('gaji_harian_default', '') }}';
        return {
            jenis_tukang: '{{ old('jenis_tukang', 'harian') }}',
            jenis_referensi: '{{ old('jenis_referensi', 'perumahan') }}',
            gaji_raw: oldGaji,
            gaji_display: oldGaji ? Number(oldGaji).toLocaleString('id-ID') : '',
            jam_kerja_default: {{ old('jam_kerja_default', 8) }},
            status: true,
            formatGaji(e) {
                const digits = e.target.value.replace(/\D/g, '');
                this.gaji_raw = digits;
                this.gaji_display = digits ? Number(digits).toLocaleString('id-ID') : '';
            }
        }
    }
</script>
@endsection
