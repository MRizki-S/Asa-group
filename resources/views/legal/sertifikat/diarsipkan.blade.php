@extends('layouts.app')

@section('pageActive', 'Legal-Sertifikat-Diarsipkan')

@section('content')
    @php
        $jenisLabels = \App\Models\LegalSertifikat::JENIS_LABELS;
        $statusSertifLabels = \App\Models\LegalSertifikat::STATUS_SERTIF_LABELS;

        $statusSertifBadge = [
            'agunan' => 'bg-amber-100 text-amber-800 border-amber-200 dark:bg-amber-900/30 dark:text-amber-300 dark:border-amber-700',
            'ready' => 'bg-emerald-100 text-emerald-800 border-emerald-200 dark:bg-emerald-900/30 dark:text-emerald-300 dark:border-emerald-700',
            'proses_bpn' => 'bg-sky-100 text-sky-800 border-sky-200 dark:bg-sky-900/30 dark:text-sky-300 dark:border-sky-700',
            'belum_proses_bpn' => 'bg-gray-100 text-gray-700 border-gray-200 dark:bg-gray-800 dark:text-gray-300 dark:border-gray-700',
        ];

        $tebusAmbilBadge = [
            'belum_ditebus' => 'bg-rose-100 text-rose-800 border-rose-200 dark:bg-rose-900/30 dark:text-rose-300 dark:border-rose-700',
            'proses_tebus' => 'bg-amber-100 text-amber-800 border-amber-200 dark:bg-amber-900/30 dark:text-amber-300 dark:border-amber-700',
            'sudah_ditebus' => 'bg-emerald-100 text-emerald-800 border-emerald-200 dark:bg-emerald-900/30 dark:text-emerald-300 dark:border-emerald-700',
            'bpn' => 'bg-sky-100 text-sky-800 border-sky-200 dark:bg-sky-900/30 dark:text-sky-300 dark:border-sky-700',
            'sudah_diterima' => 'bg-teal-100 text-teal-800 border-teal-200 dark:bg-teal-900/30 dark:text-teal-300 dark:border-teal-700',
            'belum_diambil' => 'bg-slate-100 text-slate-700 border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700',
            'sudah_diambil' => 'bg-emerald-100 text-emerald-800 border-emerald-200 dark:bg-emerald-900/30 dark:text-emerald-300 dark:border-emerald-700',
        ];
    @endphp

    <div class="w-full max-w-full space-y-5" x-init="sidebarToggle = true">
        {{-- Header Card --}}
        <div class="rounded-2xl border border-gray-200 bg-white px-5 py-4 shadow-sm dark:border-gray-800 dark:bg-white/[0.03]">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <div class="flex flex-wrap items-center gap-2.5">
                        <h1 class="text-xl font-bold tracking-tight text-gray-900 dark:text-white">
                            SERTIFIKAT DIARSIPKAN
                        </h1>
                        <span class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-700 dark:bg-slate-800 dark:text-slate-300">
                            Total: {{ number_format($sertifikats->total()) }}
                        </span>
                    </div>
                    <p class="mt-1 text-xs italic text-gray-500 dark:text-gray-400">
                        Sertifikat yang diarsipkan tidak tampil di daftar aktif maupun simulasi KPR, dan dapat dikeluarkan dari arsip kapan saja.
                    </p>
                </div>

                <a href="{{ route('legal.sertifikat.index', ['ubs_id' => $filters['ubs_id']]) }}"
                    class="inline-flex items-center gap-1.5 rounded-lg border border-gray-200 bg-white px-4 py-2 text-xs font-semibold text-gray-700 shadow-xs transition hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" />
                    </svg>
                    Kembali ke Daftar Aktif
                </a>
            </div>
        </div>

        {{-- Filter Card --}}
        <div class="rounded-2xl border border-gray-200 bg-white p-4 shadow-sm sm:p-5 dark:border-gray-800 dark:bg-white/[0.03]">
            <form method="GET" action="{{ route('legal.sertifikat.diarsipkan') }}" class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-5">
                <div>
                    <label class="mb-1 block text-xs font-medium text-gray-600 dark:text-gray-400">Perumahan</label>
                    <select name="ubs_id"
                        class="w-full rounded-lg border border-gray-200 bg-gray-50 px-3 py-2 text-sm text-gray-800 outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                        @foreach ($perumahanList as $ubs)
                            <option value="{{ $ubs->id }}" {{ (string) $filters['ubs_id'] === (string) $ubs->id ? 'selected' : '' }}>
                                {{ $ubs->nama_ubs }} ({{ $ubs->kode_ubs }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="mb-1 block text-xs font-medium text-gray-600 dark:text-gray-400">Jenis Sertifikat</label>
                    <select name="jenis_sertifikat"
                        class="w-full rounded-lg border border-gray-200 bg-gray-50 px-3 py-2 text-sm text-gray-800 outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                        <option value="">Semua Jenis</option>
                        @foreach ($jenisLabels as $key => $label)
                            <option value="{{ $key }}" {{ $filters['jenis_sertifikat'] === $key ? 'selected' : '' }}>
                                {{ $label }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="mb-1 block text-xs font-medium text-gray-600 dark:text-gray-400">Status Sertip</label>
                    <select name="status_sertif"
                        class="w-full rounded-lg border border-gray-200 bg-gray-50 px-3 py-2 text-sm text-gray-800 outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                        <option value="">Semua Status</option>
                        @foreach ($statusSertifLabels as $key => $label)
                            <option value="{{ $key }}" {{ $filters['status_sertif'] === $key ? 'selected' : '' }}>
                                {{ $label }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="mb-1 block text-xs font-medium text-gray-600 dark:text-gray-400">Cari Blok / No. HGB / Ket.</label>
                    <input type="text" name="search" value="{{ $filters['search'] }}"
                        placeholder="Ketik kata kunci..."
                        class="w-full rounded-lg border border-gray-200 bg-gray-50 px-3 py-2 text-sm text-gray-800 outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                </div>

                <div class="flex items-end gap-2">
                    <button type="submit"
                        class="rounded-lg bg-emerald-700 px-4 py-2 text-xs font-semibold text-white transition hover:bg-emerald-800">
                        Terapkan Filter
                    </button>
                    <a href="{{ route('legal.sertifikat.diarsipkan', ['ubs_id' => $filters['ubs_id']]) }}"
                        class="rounded-lg border border-gray-200 bg-gray-100 px-4 py-2 text-xs font-semibold text-gray-700 transition hover:bg-gray-200 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300">
                        Reset
                    </a>
                </div>
            </form>
        </div>

        {{-- Table Card --}}
        <div class="overflow-hidden rounded-lg border border-gray-200 bg-white shadow-sm dark:border-gray-800 dark:bg-white/[0.03]">
            <div class="max-h-[640px] overflow-auto" style="max-height: 640px;">
                <table class="min-w-full divide-y divide-gray-200 text-sm dark:divide-gray-800">
                    <thead class="sticky top-0 z-10 bg-slate-800 text-white">
                        <tr>
                            <th class="whitespace-nowrap px-3.5 py-3 text-center text-xs font-semibold uppercase tracking-wider">No</th>
                            <th class="whitespace-nowrap px-3.5 py-3 text-center text-xs font-semibold uppercase tracking-wider">Jenis</th>
                            <th class="whitespace-nowrap px-3.5 py-3 text-left text-xs font-semibold uppercase tracking-wider">Blok / Nama Sertifikat</th>
                            <th class="whitespace-nowrap px-3.5 py-3 text-left text-xs font-semibold uppercase tracking-wider">Nomor HGB / NIBEL</th>
                            <th class="whitespace-nowrap px-3.5 py-3 text-center text-xs font-semibold uppercase tracking-wider">Status Sertip</th>
                            <th class="whitespace-nowrap px-3.5 py-3 text-center text-xs font-semibold uppercase tracking-wider">Luas Bidang</th>
                            <th class="whitespace-nowrap px-3.5 py-3 text-left text-xs font-semibold uppercase tracking-wider">Status Penjualan</th>
                            <th class="whitespace-nowrap px-3.5 py-3 text-left text-xs font-semibold uppercase tracking-wider">Keterangan</th>
                            <th class="whitespace-nowrap px-3.5 py-3 text-center text-xs font-semibold uppercase tracking-wider">Status Tebus / Ambil</th>
                            <th class="whitespace-nowrap px-3.5 py-3 text-center text-xs font-semibold uppercase tracking-wider">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 bg-white dark:divide-gray-800 dark:bg-transparent">
                        @forelse ($sertifikats as $index => $item)
                            @php
                                $tebusAmbilKey = $item->status_sertif === 'ready'
                                    ? $item->status_pengambilan
                                    : ($item->status_tebus ?? $item->status_pengambilan);
                                $tebusAmbilLabel = $item->status_tebus_ambil_label;
                            @endphp
                            <tr class="transition hover:bg-slate-50/70 dark:hover:bg-white/[0.02]">
                                <td class="whitespace-nowrap px-3.5 py-3 text-center text-xs font-medium text-gray-600 dark:text-gray-400">
                                    {{ $sertifikats->firstItem() + $index }}
                                </td>

                                <td class="whitespace-nowrap px-3.5 py-3 text-center">
                                    <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium {{ $item->isBlok() ? 'bg-blue-50 text-blue-700 dark:bg-blue-900/30 dark:text-blue-300' : 'bg-purple-50 text-purple-700 dark:bg-purple-900/30 dark:text-purple-300' }}">
                                        {{ $item->jenis_label }}
                                    </span>
                                </td>

                                <td class="whitespace-nowrap px-3.5 py-3 font-semibold text-gray-900 dark:text-white">
                                    {{ $item->nama_sertifikat }}
                                </td>

                                <td class="whitespace-nowrap px-3.5 py-3 text-gray-700 dark:text-gray-300">
                                    {{ $item->nomor_hgb_nibel ?: '-' }}
                                </td>

                                <td class="whitespace-nowrap px-3.5 py-3 text-center">
                                    <span class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-semibold {{ $statusSertifBadge[$item->status_sertif] ?? 'bg-gray-100 text-gray-700' }}">
                                        {{ $item->status_sertif_label }}
                                    </span>
                                </td>

                                <td class="whitespace-nowrap px-3.5 py-3 text-center text-gray-700 dark:text-gray-300">
                                    {{ $item->luas_bidang ?: '-' }}
                                </td>

                                <td class="whitespace-nowrap px-3.5 py-3 text-gray-700 dark:text-gray-300">
                                    {{ $item->status_penjualan_label ?: '-' }}
                                </td>

                                <td class="max-w-xs truncate px-3.5 py-3 text-gray-700 dark:text-gray-300" title="{{ $item->keterangan }}">
                                    {{ $item->keterangan ?: '-' }}
                                </td>

                                <td class="whitespace-nowrap px-3.5 py-3 text-center">
                                    @if ($tebusAmbilLabel)
                                        <span class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-semibold {{ $tebusAmbilBadge[$tebusAmbilKey] ?? 'bg-gray-100 text-gray-700 border-gray-200' }}">
                                            {{ $tebusAmbilLabel }}
                                        </span>
                                    @else
                                        <span class="text-xs text-gray-400">-</span>
                                    @endif
                                </td>

                                <td class="whitespace-nowrap px-3.5 py-3 text-center">
                                    <div class="flex items-center justify-center gap-1.5">
                                        @can('legal.sertifikat.history')
                                            <a href="{{ route('legal.sertifikat.show', $item->id) }}"
                                                class="inline-flex items-center gap-1 rounded-md border border-sky-200 bg-sky-50 px-2.5 py-1 text-xs font-semibold text-sky-700 transition hover:bg-sky-100 dark:border-sky-800 dark:bg-sky-900/30 dark:text-sky-300">
                                                Riwayat ({{ $item->histories_count }})
                                            </a>
                                        @endcan

                                        @can('legal.sertifikat.aksi-arsip')
                                            <form action="{{ route('legal.sertifikat.unarchive', $item->id) }}" method="POST"
                                                class="inline unarchive-sertifikat-form">
                                                @csrf
                                                @method('PATCH')
                                                <button type="button"
                                                    data-nama="{{ $item->nama_sertifikat }}"
                                                    title="Keluarkan dari Arsip"
                                                    aria-label="Keluarkan dari Arsip"
                                                    class="btn-unarchive-sertifikat inline-flex items-center justify-center rounded-md bg-emerald-100 p-1.5 text-emerald-800 transition hover:bg-emerald-200 dark:bg-emerald-900/40 dark:text-emerald-300 dark:hover:bg-emerald-900/60">
                                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="m20.25 7.5-.625 10.632a2.25 2.25 0 0 1-2.247 2.118H6.622a2.25 2.25 0 0 1-2.247-2.118L3.75 7.5m6 4.125 2.25-2.25m0 0 2.25 2.25M12 9.375v6.75M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125Z" />
                                                    </svg>
                                                </button>
                                            </form>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10" class="px-4 py-10 text-center text-sm text-gray-500 dark:text-gray-400">
                                    Belum ada sertifikat yang diarsipkan pada perumahan ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($sertifikats->hasPages())
                <div class="border-t border-gray-200 px-4 py-3 dark:border-gray-800">
                    {{ $sertifikats->links() }}
                </div>
            @endif
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            document.querySelectorAll('.btn-unarchive-sertifikat').forEach(function(button) {
                button.addEventListener('click', function() {
                    const form = this.closest('.unarchive-sertifikat-form');
                    const nama = this.dataset.nama || 'sertifikat ini';

                    Swal.fire({
                        title: 'Keluarkan dari Arsip?',
                        text: `Sertifikat "${nama}" akan ditampilkan kembali di daftar aktif dan simulasi KPR.`,
                        icon: 'question',
                        showCancelButton: true,
                        confirmButtonColor: '#047857',
                        cancelButtonColor: '#6b7280',
                        confirmButtonText: 'Ya, Keluarkan',
                        cancelButtonText: 'Batal'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            form.submit();
                        }
                    });
                });
            });
        });
    </script>
@endpush
