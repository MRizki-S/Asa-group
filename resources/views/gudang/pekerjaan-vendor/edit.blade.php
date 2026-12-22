@extends('layouts.app')

@section('pageActive', 'PekerjaanVendor')

@section('content')
@php
    $pembangunan = $order->pembangunanUnit;
    $perumahaanLabel = $pembangunan?->perumahaan?->nama_perumahaan ?? $pembangunan?->tahap?->perumahaan?->nama_perumahaan ?? '-';
    $unitLabel = $pembangunan?->unit?->nama_unit ?? '-';
    $existingItems = $order->details->map(function ($d) {
        $nom = (int) round((float) $d->nominal);
        return [
            'pekerjaan' => $d->pekerjaan,
            'nama_vendor' => $d->nama_vendor ?? '',
            'nominal' => $nom,
            'nominal_display' => $nom > 0 ? number_format($nom, 0, ',', '.') : '',
            'keterangan' => $d->keterangan ?? '',
        ];
    })->values();
@endphp

<div class="mx-auto max-w-[--breakpoint-2xl] p-4 md:p-6" x-data="editVendorOrderComponent()">

    <div x-data="{ pageName: 'Edit Pengajuan Pekerjaan Vendor' }">
        @include('partials.breadcrumb')
    </div>

    @if ($order->alasan_tolak)
        <div class="mb-6 rounded-xl border border-red-200 bg-red-50 p-4 dark:border-red-800/50 dark:bg-red-950/20">
            <h5 class="text-sm font-semibold text-red-800 dark:text-red-300">Alasan Penolakan Sebelumnya:</h5>
            <p class="text-sm text-red-700 dark:text-red-400 mt-1">{{ $order->alasan_tolak }}</p>
        </div>
    @endif

    <div class="mb-6 rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-800 dark:bg-white/[0.03]">
        <div class="mb-4 flex flex-col sm:flex-row sm:items-center sm:justify-between border-b border-gray-100 dark:border-gray-800 pb-3">
            <div>
                <h3 class="text-lg font-bold text-gray-800 dark:text-white/90">{{ $titlePage }}</h3>
                <p class="text-xs text-gray-500 font-mono">No. Pengajuan: {{ $order->nomor_pengajuan }}</p>
            </div>
            <a href="{{ route('gudang.pekerjaanVendor.show', $order->id) }}"
                class="mt-2 sm:mt-0 inline-flex items-center gap-2 rounded-lg bg-gray-200 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-300 transition dark:bg-gray-700 dark:text-gray-300">
                Kembali ke Detail
            </a>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 uppercase mb-2">
                    Tanggal <span class="text-red-500">*</span>
                </label>
                <input type="date" x-model="tanggal"
                    class="w-full rounded-xl border border-gray-300 bg-gray-50 p-3 text-sm text-gray-800 dark:bg-gray-800 dark:border-gray-700 dark:text-white">
            </div>

            <div>
                <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 uppercase mb-2">
                    Pembangunan Unit (Proses)
                </label>
                <input type="text" disabled value="{{ $perumahaanLabel }} - {{ $unitLabel }}"
                    class="w-full rounded-xl border border-gray-200 bg-gray-100 p-3 text-sm text-gray-700 font-semibold dark:bg-gray-800/80 dark:border-gray-700 dark:text-gray-300 cursor-not-allowed">
            </div>

            <div>
                <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 uppercase mb-2">
                    QC Ke Berapa <span class="text-red-500">*</span>
                </label>
                <select x-model="qcId"
                    class="w-full rounded-xl border-gray-300 bg-gray-50 p-3 text-sm text-gray-800 dark:bg-gray-800 dark:border-gray-700 dark:text-white">
                    @foreach ($qcs as $qcItem)
                        <option value="{{ $qcItem['id'] }}">{{ $qcItem['label'] }}</option>
                    @endforeach
                </select>
            </div>

            <div class="md:col-span-3">
                <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 uppercase mb-2">Catatan (Opsional)</label>
                <textarea x-model="catatan" rows="2"
                    class="w-full rounded-xl border-gray-300 bg-gray-50 p-3 text-sm text-gray-800 dark:bg-gray-800 dark:border-gray-700 dark:text-white"></textarea>
            </div>
        </div>
    </div>

    <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-800 dark:bg-white/[0.03]">
        <div class="mb-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-gray-100 dark:border-gray-800 pb-3">
            <h4 class="text-sm font-bold text-gray-800 dark:text-white uppercase tracking-wider">Daftar Pekerjaan Vendor</h4>
            <button type="button" @click="addRow()"
                class="inline-flex items-center gap-1.5 rounded-lg bg-blue-600 px-3.5 py-2 text-xs font-bold text-white hover:bg-blue-700 transition">
                + Tambah Baris Pekerjaan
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
                        <tr>
                            <td class="border border-gray-200 dark:border-gray-700 px-3 py-2 text-center text-sm font-bold" x-text="index + 1"></td>
                            <td class="border border-gray-200 dark:border-gray-700 px-2.5 py-2">
                                <input type="text" x-model="row.pekerjaan"
                                    class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-800 dark:bg-gray-800 dark:border-gray-600 dark:text-white">
                            </td>
                            <td class="border border-gray-200 dark:border-gray-700 px-2.5 py-2">
                                <input type="text" x-model="row.nama_vendor"
                                    class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-800 dark:bg-gray-800 dark:border-gray-600 dark:text-white">
                            </td>
                            <td class="border border-gray-200 dark:border-gray-700 px-2.5 py-2">
                                <input type="text" x-model="row.nominal_display" @input="onNominalInput(row, $event)"
                                    class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-right text-sm font-bold text-gray-900 dark:bg-gray-800 dark:border-gray-600 dark:text-white">
                            </td>
                            <td class="border border-gray-200 dark:border-gray-700 px-2.5 py-2">
                                <input type="text" x-model="row.keterangan"
                                    class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-800 dark:bg-gray-800 dark:border-gray-600 dark:text-white">
                            </td>
                            <td class="border border-gray-200 dark:border-gray-700 px-2.5 py-2 text-center">
                                <button type="button" @click="removeRow(index)" :disabled="items.length <= 1"
                                    class="inline-flex items-center justify-center rounded-lg p-2 text-red-600 hover:bg-red-50 dark:hover:bg-red-900/30 disabled:opacity-30 disabled:cursor-not-allowed transition">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                </button>
                            </td>
                        </tr>
                    </template>
                </tbody>
                <tfoot>
                    <tr class="bg-gray-50 dark:bg-gray-800/80">
                        <td colspan="3" class="border border-gray-200 dark:border-gray-700 px-3 py-3 text-right text-sm font-bold uppercase">
                            Total Keseluruhan
                        </td>
                        <td class="border border-gray-200 dark:border-gray-700 px-3 py-3 text-right text-base font-extrabold text-blue-700 dark:text-blue-400"
                            x-text="formatRupiah(getTotalNominal())"></td>
                        <td colspan="2" class="border border-gray-200 dark:border-gray-700"></td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <div class="mt-5 flex justify-end gap-3">
            <a href="{{ route('gudang.pekerjaanVendor.show', $order->id) }}"
                class="px-5 py-2.5 text-sm font-medium text-gray-700 bg-gray-100 rounded-xl hover:bg-gray-200 transition dark:bg-gray-700 dark:text-gray-200 dark:hover:bg-gray-600">Batal</a>
            <button type="button" :disabled="submitting" @click="submitUpdate()"
                class="inline-flex items-center gap-2 rounded-xl bg-amber-600 px-6 py-2.5 text-sm font-bold text-white hover:bg-amber-700 transition shadow-sm disabled:opacity-60">
                <span x-text="submitting ? 'Menyimpan...' : 'Simpan Perubahan'"></span>
            </button>
        </div>
    </div>
</div>

<script>
function editVendorOrderComponent() {
    return {
        tanggal: '{{ $order->tanggal ? $order->tanggal->format('Y-m-d') : date('Y-m-d') }}',
        qcId: '{{ $order->pembangunan_unit_qc_id }}',
        catatan: @json($order->catatan ?? ''),
        items: @json($existingItems),
        submitting: false,

        addRow() {
            this.items.push({ pekerjaan: '', nama_vendor: '', nominal: 0, nominal_display: '', keterangan: '' });
        },
        removeRow(index) {
            if (this.items.length > 1) this.items.splice(index, 1);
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
            return 'Rp ' + Math.round(parseFloat(val) || 0).toLocaleString('id-ID');
        },
        getTotalNominal() {
            return this.items.reduce((sum, item) => sum + (parseFloat(item.nominal) || 0), 0);
        },
        async submitUpdate() {
            if (!this.tanggal || !this.qcId) {
                Swal.fire('Peringatan', 'Tanggal dan QC wajib diisi!', 'warning');
                return;
            }
            for (let i = 0; i < this.items.length; i++) {
                if (!this.items[i].pekerjaan || !this.items[i].pekerjaan.trim()) {
                    Swal.fire('Peringatan', `Baris ke-${i + 1}: Nama pekerjaan vendor wajib diisi!`, 'warning');
                    return;
                }
                if (!this.items[i].nominal || this.items[i].nominal <= 0) {
                    Swal.fire('Peringatan', `Baris ke-${i + 1}: Nominal harus lebih dari Rp 0!`, 'warning');
                    return;
                }
            }

            this.submitting = true;
            try {
                const res = await fetch("{{ route('gudang.pekerjaanVendor.update', $order->id) }}", {
                    method: 'PUT',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({
                        pembangunan_unit_qc_id: this.qcId,
                        tanggal: this.tanggal,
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

                if (res.ok) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Berhasil!',
                        text: data.message || 'Perubahan berhasil disimpan.',
                        timer: 1500,
                        showConfirmButton: false
                    }).then(() => {
                        window.location.href = data.redirect_url || "{{ route('gudang.pekerjaanVendor.show', $order->id) }}";
                    });
                } else {
                    Swal.fire('Gagal', data.message || 'Terjadi kesalahan.', 'error');
                }
            } catch (e) {
                this.submitting = false;
                Swal.fire('Error', 'Terjadi kesalahan server.', 'error');
            }
        }
    };
}
</script>
@endsection
