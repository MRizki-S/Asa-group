@extends('layouts.app')

@section('pageActive', 'PekerjaanVendor')

@section('content')
<div class="mx-auto max-w-[--breakpoint-2xl] p-4 md:p-6"
    x-data="{
        isEditTanggalOpen: false,
        editOrderId: null,
        editTanggalVal: '',
        editNomorOrder: '',
        editSubmitting: false,
        openEditTanggalModal(id, tgl, nomor) {
            this.editOrderId = id;
            this.editTanggalVal = tgl;
            this.editNomorOrder = nomor;
            this.isEditTanggalOpen = true;
        },
        isItemModalOpen: false,
        modalNomor: '',
        modalUnitLabel: '',
        modalQcLabel: '',
        modalItems: [],
        openItemModal(nomor, unitLabel, qcLabel, items) {
            this.modalNomor = nomor;
            this.modalUnitLabel = unitLabel;
            this.modalQcLabel = qcLabel;
            this.modalItems = items;
            this.isItemModalOpen = true;
        },
        formatRupiah(val) {
            let num = parseFloat(val);
            if (isNaN(num)) return 'Rp 0';
            return 'Rp ' + Math.round(num).toLocaleString('id-ID');
        },
        getTotalNominal() {
            return this.modalItems.reduce((acc, item) => acc + (parseFloat(item.nominal) || 0), 0);
        }
    }">

    <div x-data="{ pageName: '{{ $isHistory ? 'Riwayat Pekerjaan Vendor' : 'Pekerjaan Vendor' }}' }">
        @include('partials.breadcrumb')
    </div>

    <div class="space-y-5 sm:space-y-6">
        <div class="rounded-2xl border border-gray-200 px-5 py-4 sm:px-6 sm:py-5 bg-white dark:border-gray-800 dark:bg-white/[0.03]">
            <div class="mb-4 flex flex-col gap-3">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h3 class="text-base font-medium text-gray-800 dark:text-white/90">
                            {{ $titlePage }}
                        </h3>
                        <p class="text-xs text-gray-500 dark:text-gray-400">
                            Input pekerjaan vendor khusus Pembangunan Unit (Status Proses)
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        @if (!$isHistory)
                            @can('gudang.pekerjaan-vendor.create')
                                <a href="{{ route('gudang.pekerjaanVendor.create') }}"
                                    class="inline-flex w-fit items-center gap-2 rounded-lg bg-blue-600 px-4 py-2 text-sm font-bold text-white hover:bg-blue-700 transition shadow-sm">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                                    </svg>
                                    Tambah Pekerjaan Vendor
                                </a>
                            @endcan
                        @endif

                        @if ($isHistory)
                            <a href="{{ route('gudang.pekerjaanVendor.index') }}"
                                class="inline-flex w-fit items-center gap-2 rounded-lg bg-gray-200 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-300 transition dark:bg-gray-700 dark:text-gray-300 dark:hover:bg-gray-600">
                                Kembali ke Daftar Pengajuan
                            </a>
                        @else
                            @can('gudang.pekerjaan-vendor.history')
                                <a href="{{ route('gudang.pekerjaanVendor.history') }}"
                                    class="inline-flex w-fit items-center gap-2 rounded-lg bg-slate-800 px-4 py-2 text-sm font-medium text-white hover:bg-slate-900 transition dark:bg-slate-700 dark:hover:bg-slate-600">
                                    Riwayat Pekerjaan Vendor
                                </a>
                            @endcan
                        @endif
                    </div>
                </div>

                <form method="GET" action="{{ $isHistory ? route('gudang.pekerjaanVendor.history') : route('gudang.pekerjaanVendor.index') }}"
                    class="flex flex-wrap items-end gap-3 bg-gray-50 dark:bg-gray-800/50 p-4 rounded-xl border border-gray-100 dark:border-gray-800">

                    <div class="flex flex-col gap-1.5">
                        <label class="text-xs font-semibold text-gray-500 uppercase tracking-wider">Status</label>
                        <select name="status" class="rounded-lg border-gray-300 bg-white text-gray-800 text-sm focus:ring-blue-500 focus:border-blue-500 dark:bg-gray-900 dark:border-gray-700 dark:text-gray-300 min-w-[160px]">
                            <option value="all" {{ $status === 'all' ? 'selected' : '' }}>
                                {{ $isHistory ? 'Semua Riwayat' : 'Semua' }}
                            </option>
                            @foreach ($statusOptions as $value => $label)
                                <option value="{{ $value }}" {{ $status === $value ? 'selected' : '' }}>
                                    {{ $label }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="flex flex-col gap-1.5">
                        <label class="text-xs font-semibold text-gray-500 uppercase tracking-wider">Filter Tanggal (Opsional)</label>
                        <div class="relative" x-data="{ tanggal: '{{ request('tanggal') }}' }">
                            <div class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none">
                                <svg class="w-4 h-4 text-gray-500 dark:text-gray-400" fill="currentColor" viewBox="0 0 20 20">
                                    <path d="M20 4a2 2 0 0 0-2-2h-2V1a1 1 0 0 0-2 0v1h-3V1a1 1 0 0 0-2 0v1H6V1a1 1 0 0 0-2 0v1H2a2 2 0 0 0-2 2v2h20V4ZM0 18a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V8H0v10Zm5-8h10a1 1 0 0 1 0 2H5a1 1 0 0 1 0-2Z" />
                                </svg>
                            </div>
                            <input type="text" name="tanggal" x-ref="tanggal" x-init="flatpickr($refs.tanggal, {
                                    defaultDate: tanggal,
                                    dateFormat: 'Y-m-d',
                                    altInput: true,
                                    altFormat: 'd-m-Y',
                                    allowInput: true
                                })"
                                placeholder="Pilih Tanggal"
                                class="bg-white border border-gray-300 text-gray-900 text-sm rounded-lg focus:ring-blue-500 focus:border-blue-500 block w-full pl-10 p-2.5 dark:bg-gray-900 dark:border-gray-700 dark:text-white min-w-[160px]">
                        </div>
                    </div>

                    <button type="submit"
                        class="inline-flex items-center gap-2 rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-blue-700 transition focus:ring-4 focus:ring-blue-300 active:scale-95 shadow-sm">
                        Tampilkan
                    </button>

                    <a href="{{ $isHistory ? route('gudang.pekerjaanVendor.history') : route('gudang.pekerjaanVendor.index') }}"
                        class="inline-flex items-center gap-2 rounded-lg bg-gray-200 px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-300 transition dark:bg-gray-700 dark:text-gray-300 dark:hover:bg-gray-600">
                        Reset
                    </a>
                </form>

                <div class="overflow-x-auto custom-scrollbar">
                    <table id="table-pekerjaanVendor" class="min-w-full" style="min-width: 850px;">
                        <thead>
                            <tr>
                                <th class="bg-gray-200 text-gray-700 dark:bg-gray-700 dark:text-gray-400">Tanggal &amp; No Pengajuan</th>
                                <th class="bg-gray-200 text-gray-700 dark:bg-gray-700 dark:text-gray-400">Unit &amp; QC</th>
                                <th class="bg-gray-200 text-gray-700 dark:bg-gray-700 dark:text-gray-400 text-center">Pekerjaan</th>
                                <th class="bg-gray-200 text-gray-700 dark:bg-gray-700 dark:text-gray-400 text-right">Total Nominal</th>
                                <th class="bg-gray-200 text-gray-700 dark:bg-gray-700 dark:text-gray-400 text-center">Status</th>
                                <th class="bg-gray-200 text-gray-700 dark:bg-gray-700 dark:text-gray-400 text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($orders as $order)
                                @php
                                    $pembangunan = $order->pembangunanUnit;
                                    $namaUnit = $pembangunan?->unit?->nama_unit ?? '-';
                                    $subLokasi = $pembangunan?->perumahaan?->nama_perumahaan ?? $pembangunan?->tahap?->perumahaan?->nama_perumahaan ?? '-';
                                    $qcUrutan = $order->qc?->qc_urutan_ke ?? '-';
                                    $qcNama = $order->qc?->nama_qc ?? '-';
                                    $qcLabel = "QC {$qcUrutan} - {$qcNama}";

                                    $statusMap = [
                                        'diproses' => 'bg-blue-100 text-blue-700',
                                        'selesai' => 'bg-green-100 text-green-700',
                                        'ditolak' => 'bg-red-100 text-red-700',
                                    ];
                                    $statusLabels = [
                                        'diproses' => 'Diajukan',
                                        'selesai' => 'Selesai',
                                        'ditolak' => 'Ditolak',
                                    ];
                                    $statusClass = $statusMap[$order->status] ?? 'bg-gray-100 text-gray-700';
                                    $statusLabel = $statusLabels[$order->status] ?? strtoupper($order->status);

                                    $itemsData = $order->details->map(function ($d) {
                                        return [
                                            'pekerjaan' => $d->pekerjaan,
                                            'nama_vendor' => $d->nama_vendor ?? '-',
                                            'nominal' => (float) $d->nominal,
                                            'keterangan' => $d->keterangan ?? '',
                                        ];
                                    })->values();
                                @endphp
                                <tr>
                                    <td class="align-middle font-medium text-gray-900 whitespace-nowrap dark:text-white">
                                        <div>{{ $order->tanggal?->format('d-M-Y') ?? '-' }}</div>
                                        <div class="text-xs text-gray-500 font-mono mt-0.5">{{ $order->nomor_pengajuan }}</div>
                                    </td>
                                    <td class="align-middle font-medium text-gray-900 dark:text-white">
                                        <div class="font-bold">{{ $namaUnit }}</div>
                                        <div class="text-xs text-gray-500">{{ $subLokasi }}</div>
                                        <div class="mt-0.5 inline-flex items-center px-2 py-0.5 rounded text-[11px] font-semibold bg-indigo-50 text-indigo-700 dark:bg-indigo-900/30 dark:text-indigo-300">
                                            {{ $qcLabel }}
                                        </div>
                                    </td>
                                    <td class="align-middle text-center font-medium text-gray-900 dark:text-white">
                                        <button type="button"
                                            @click='openItemModal(@json($order->nomor_pengajuan), @json($namaUnit . " (" . $subLokasi . ")"), @json($qcLabel), @json($itemsData))'
                                            class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md bg-blue-50 text-blue-600 hover:bg-blue-100 hover:text-blue-700 dark:bg-blue-900/30 dark:text-blue-400 dark:hover:bg-blue-900/50 text-xs font-semibold transition border border-blue-200/60 dark:border-blue-800/50 cursor-pointer"
                                            title="Lihat Rincian Pekerjaan Vendor">
                                            <span>{{ $order->details_count }} Pekerjaan</span>
                                        </button>
                                    </td>
                                    <td class="align-middle text-right font-bold text-gray-900 dark:text-white whitespace-nowrap">
                                        Rp {{ number_format((float) ($order->total_nominal ?? 0), 0, ',', '.') }}
                                    </td>
                                    <td class="align-middle text-center">
                                        <span class="px-2 py-1 rounded-full text-xs font-semibold {{ $statusClass }}">
                                            {{ strtoupper($statusLabel) }}
                                        </span>
                                    </td>
                                    <td class="align-middle text-center">
                                        <div class="flex flex-wrap items-center justify-center gap-2">
                                            <a href="{{ route('gudang.pekerjaanVendor.show', $order->id) }}"
                                                class="inline-flex items-center gap-1 text-xs font-medium text-blue-700 bg-blue-100 hover:bg-blue-200 dark:bg-blue-800 dark:text-blue-100 dark:hover:bg-blue-700 px-2.5 py-1.5 rounded-md transition-colors duration-200 active:scale-95">
                                                Detail
                                            </a>

                                            @can('gudang.pekerjaan-vendor.edit')
                                                @if ($order->status === 'diproses')
                                                    <button type="button"
                                                        @click="openEditTanggalModal({{ $order->id }}, '{{ $order->tanggal ? $order->tanggal->format('Y-m-d') : '' }}', '{{ $order->nomor_pengajuan }}')"
                                                        class="inline-flex items-center gap-1 text-xs font-medium text-amber-700 bg-amber-100 hover:bg-amber-200 dark:bg-amber-800 dark:text-amber-100 dark:hover:bg-amber-700 px-2.5 py-1.5 rounded-md transition-colors duration-200 active:scale-95">
                                                        Edit Tanggal
                                                    </button>
                                                @endif
                                            @endcan

                                            @can('gudang.pekerjaan-vendor.delete')
                                                @if ($order->status !== 'selesai')
                                                    <form action="{{ route('gudang.pekerjaanVendor.destroy', $order->id) }}" method="POST" class="inline delete-form">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="button"
                                                            class="delete-btn inline-flex items-center gap-1 text-xs font-medium text-red-700 bg-red-100 hover:bg-red-200 dark:bg-red-800 dark:text-red-100 dark:hover:bg-red-700 px-2.5 py-1.5 rounded-md transition-colors duration-200 active:scale-95">
                                                            Hapus
                                                        </button>
                                                    </form>
                                                @endif
                                            @endcan
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    {{-- Modal Edit Tanggal --}}
    <div x-show="isEditTanggalOpen" x-cloak x-transition
        class="fixed inset-0 z-[99999] flex items-center justify-center bg-black/50 p-4">
        <div @click.away="isEditTanggalOpen = false"
            class="w-full max-w-md rounded-2xl bg-white shadow-xl border border-gray-100 overflow-hidden dark:bg-gray-800 dark:border-gray-700">
            <div class="px-5 py-4 border-b border-gray-100 dark:border-gray-700 flex items-start justify-between gap-4">
                <div>
                    <h3 class="text-base font-bold text-gray-900 dark:text-white">Edit Tanggal Pengajuan Vendor</h3>
                    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400 font-semibold" x-text="editNomorOrder"></p>
                </div>
                <button type="button" @click="isEditTanggalOpen = false" class="text-gray-400 hover:text-gray-700 dark:hover:text-gray-200">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 14 14"><path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m1 1 6 6m0 0 6 6M7 7l6-6M7 7l-6 6" /></svg>
                </button>
            </div>
            <form method="POST" :action="'/gudang/pekerjaan-vendor/' + editOrderId + '/update-tanggal'" @submit="editSubmitting = true">
                @csrf
                @method('PATCH')
                <div class="p-5 space-y-4">
                    <div>
                        <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 uppercase mb-2">Tanggal <span class="text-red-500">*</span></label>
                        <input type="date" name="tanggal" required :value="editTanggalVal"
                            class="w-full rounded-xl border-gray-300 bg-gray-50 p-3 text-sm text-gray-800 dark:bg-gray-800 dark:border-gray-700 dark:text-white focus:border-amber-500 focus:ring-amber-500">
                    </div>
                </div>
                <div class="flex justify-end gap-3 px-5 py-4 bg-gray-50 border-t border-gray-100 dark:bg-gray-900/40 dark:border-gray-700">
                    <button type="button" @click="isEditTanggalOpen = false"
                        class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-100 transition dark:bg-gray-800 dark:text-gray-200 dark:border-gray-600">Batal</button>
                    <button type="submit" :disabled="editSubmitting"
                        class="px-4 py-2 text-sm font-medium text-white bg-amber-600 rounded-lg hover:bg-amber-700 shadow-sm transition disabled:opacity-60">
                        <span x-text="editSubmitting ? 'Memproses...' : 'Simpan Tanggal'"></span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal Rincian Pekerjaan Vendor --}}
    <div x-show="isItemModalOpen" x-cloak x-transition
        class="fixed inset-0 z-[99999] flex items-center justify-center bg-black/50 p-4">
        <div @click.away="isItemModalOpen = false"
            class="w-full max-w-2xl rounded-2xl bg-white shadow-xl border border-gray-100 overflow-hidden dark:bg-gray-800 dark:border-gray-700">
            <div class="px-5 py-4 border-b border-gray-100 dark:border-gray-700 flex items-start justify-between gap-4 bg-gray-50/50 dark:bg-gray-800/50">
                <div>
                    <h3 class="text-base font-bold text-gray-900 dark:text-white">Daftar Pekerjaan Vendor</h3>
                    <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                        No: <span class="font-semibold text-gray-700 dark:text-gray-300" x-text="modalNomor"></span> |
                        <span x-text="modalUnitLabel"></span> |
                        <span class="font-semibold text-indigo-600 dark:text-indigo-400" x-text="modalQcLabel"></span>
                    </p>
                </div>
                <button type="button" @click="isItemModalOpen = false" class="text-gray-400 hover:text-gray-700 dark:hover:text-gray-200 p-1 rounded-lg">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 14 14"><path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m1 1 6 6m0 0 6 6M7 7l6-6M7 7l-6 6" /></svg>
                </button>
            </div>

            <div class="p-5 max-h-[60vh] overflow-y-auto custom-scrollbar">
                <div class="overflow-x-auto rounded-xl border border-gray-200 dark:border-gray-700">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-gray-50 dark:bg-gray-900/60 text-xs font-semibold uppercase text-gray-600 dark:text-gray-400 border-b border-gray-200 dark:border-gray-700">
                            <tr>
                                <th class="px-4 py-3 w-12 text-center">No</th>
                                <th class="px-4 py-3">Pekerjaan Vendor</th>
                                <th class="px-4 py-3">Nama Vendor</th>
                                <th class="px-4 py-3 text-right">Nominal</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-700/60 bg-white dark:bg-gray-800">
                            <template x-for="(item, index) in modalItems" :key="index">
                                <tr class="hover:bg-gray-50/80 dark:hover:bg-gray-700/40">
                                    <td class="px-4 py-3 text-center text-gray-500" x-text="index + 1"></td>
                                    <td class="px-4 py-3">
                                        <div class="font-semibold text-gray-900 dark:text-white" x-text="item.pekerjaan"></div>
                                        <template x-if="item.keterangan">
                                            <div class="text-xs text-gray-400 italic" x-text="item.keterangan"></div>
                                        </template>
                                    </td>
                                    <td class="px-4 py-3 text-gray-700 dark:text-gray-300" x-text="item.nama_vendor || '-'"></td>
                                    <td class="px-4 py-3 text-right font-bold text-gray-900 dark:text-white" x-text="formatRupiah(item.nominal)"></td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="flex flex-col sm:flex-row justify-between items-center gap-3 px-5 py-3.5 bg-gray-50 border-t border-gray-100 dark:bg-gray-900/40 dark:border-gray-700">
                <div class="text-xs text-gray-600 dark:text-gray-300">
                    Total: <strong x-text="modalItems.length"></strong> pekerjaan |
                    <span class="font-bold text-blue-600 dark:text-blue-400" x-text="formatRupiah(getTotalNominal())"></span>
                </div>
                <button type="button" @click="isItemModalOpen = false"
                    class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-100 transition dark:bg-gray-800 dark:text-gray-200 dark:border-gray-600">
                    Tutup
                </button>
            </div>
        </div>
    </div>
</div>

<script>
    if (document.getElementById("table-pekerjaanVendor") && typeof simpleDatatables.DataTable !== 'undefined') {
        new simpleDatatables.DataTable("#table-pekerjaanVendor", {
            searchable: true,
            sortable: true,
            perPageSelect: [5, 10, 20, 50],
        });
    }

    document.addEventListener('click', function(e) {
        if (e.target.closest('.delete-btn')) {
            const btn = e.target.closest('.delete-btn');
            const form = btn.closest('.delete-form');

            Swal.fire({
                title: 'Yakin hapus pengajuan vendor ini?',
                text: "Data pengajuan pekerjaan vendor akan dihapus permanen.",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Ya, hapus!',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (result.isConfirmed) {
                    form.submit();
                }
            });
        }
    });
</script>
@endsection
