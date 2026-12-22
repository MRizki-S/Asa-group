@extends('layouts.app')

@section('pageActive', 'Legal-Sertifikat')

@section('content')
    <div class="w-full max-w-full space-y-5" x-init="sidebarToggle = true">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex items-center gap-3">
                <a href="{{ route('legal.sertifikat.index') }}"
                    class="inline-flex items-center gap-1.5 rounded-lg border border-gray-200 bg-white px-3.5 py-2 text-xs font-semibold text-gray-700 shadow-xs transition hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" />
                    </svg>
                    Kembali ke Daftar Aktif
                </a>
                <div>
                    <h1 class="text-xl font-bold text-gray-900 dark:text-white">Arsip Master Sertifikat Terhapus</h1>
                    <p class="text-xs text-gray-500 dark:text-gray-400">
                        Sertifikat yang telah dihapus dari daftar aktif tetap dapat ditelusuri riwayat perubahannya di sini.
                    </p>
                </div>
            </div>
        </div>

        <div class="rounded-2xl border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-800 dark:bg-white/[0.03]">
            <form method="GET" action="{{ route('legal.sertifikat.arsip') }}" class="flex flex-col gap-3 sm:flex-row sm:items-end">
                <div class="w-full sm:w-64">
                    <label class="mb-1 block text-xs font-medium text-gray-600 dark:text-gray-400">Perumahan</label>
                    <select name="ubs_id"
                        class="w-full rounded-lg border border-gray-200 bg-gray-50 px-3 py-2 text-sm text-gray-800 outline-none focus:border-emerald-500 dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                        <option value="">Semua Perumahan</option>
                        @foreach ($perumahanList as $ubs)
                            <option value="{{ $ubs->id }}" {{ (string) $filters['ubs_id'] === (string) $ubs->id ? 'selected' : '' }}>
                                {{ $ubs->nama_ubs }} ({{ $ubs->kode_ubs }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="flex-1">
                    <label class="mb-1 block text-xs font-medium text-gray-600 dark:text-gray-400">Cari Blok / No. HGB / Keterangan</label>
                    <input type="text" name="search" value="{{ $filters['search'] }}"
                        placeholder="Ketik kata kunci..."
                        class="w-full rounded-lg border border-gray-200 bg-gray-50 px-3 py-2 text-sm text-gray-800 outline-none focus:border-emerald-500 dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                </div>
                <div class="flex gap-2">
                    <button type="submit"
                        class="rounded-lg bg-emerald-700 px-4 py-2 text-xs font-semibold text-white transition hover:bg-emerald-800">
                        Cari
                    </button>
                    <a href="{{ route('legal.sertifikat.arsip') }}"
                        class="rounded-lg border border-gray-200 bg-gray-100 px-4 py-2 text-xs font-semibold text-gray-700 transition hover:bg-gray-200 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300">
                        Reset
                    </a>
                </div>
            </form>
        </div>

        <div class="overflow-hidden rounded-lg border border-gray-200 bg-white shadow-sm dark:border-gray-800 dark:bg-white/[0.03]">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm dark:divide-gray-800">
                    <thead class="bg-gray-800 text-white">
                        <tr>
                            <th class="px-4 py-3 text-center text-xs font-semibold uppercase">No</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase">Perumahan</th>
                            <th class="px-4 py-3 text-center text-xs font-semibold uppercase">Jenis</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase">Blok / Nama Sertifikat</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase">Nomor HGB / NIBEL</th>
                            <th class="px-4 py-3 text-center text-xs font-semibold uppercase">Status Terakhir</th>
                            <th class="px-4 py-3 text-center text-xs font-semibold uppercase">Dihapus Pada</th>
                            <th class="px-4 py-3 text-center text-xs font-semibold uppercase">Riwayat</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-gray-800">
                        @forelse ($arsipSertifikats as $idx => $item)
                            <tr class="hover:bg-gray-50 dark:hover:bg-white/[0.02]">
                                <td class="px-4 py-3 text-center text-xs text-gray-500">
                                    {{ $arsipSertifikats->firstItem() + $idx }}
                                </td>
                                <td class="px-4 py-3 text-xs font-semibold text-gray-700 dark:text-gray-300">
                                    {{ $item->ubs?->kode_ubs ?? '-' }}
                                </td>
                                <td class="px-4 py-3 text-center text-xs">{{ $item->jenis_label }}</td>
                                <td class="px-4 py-3 font-semibold text-gray-900 dark:text-white">{{ $item->nama_sertifikat }}</td>
                                <td class="px-4 py-3 text-gray-700 dark:text-gray-300">{{ $item->nomor_hgb_nibel ?: '-' }}</td>
                                <td class="px-4 py-3 text-center text-xs font-medium">{{ $item->status_sertif_label }}</td>
                                <td class="px-4 py-3 text-center text-xs text-rose-600 dark:text-rose-400">
                                    {{ $item->deleted_at?->format('d M Y H:i') }}
                                </td>
                                <td class="px-4 py-3 text-center">
                                    @can('legal.sertifikat.history')
                                        <a href="{{ route('legal.sertifikat.show', $item->id) }}"
                                            class="inline-flex items-center gap-1 rounded-md bg-emerald-100 px-3 py-1 text-xs font-semibold text-emerald-800 transition hover:bg-emerald-200 dark:bg-emerald-900/40 dark:text-emerald-300">
                                            Lihat Riwayat ({{ $item->histories_count }})
                                        </a>
                                    @else
                                        <span class="text-xs text-gray-400">{{ $item->histories_count }} log</span>
                                    @endcan
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-4 py-8 text-center text-sm text-gray-500">
                                    Tidak ada data master sertifikat yang terhapus.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($arsipSertifikats->hasPages())
                <div class="border-t border-gray-200 px-4 py-3 dark:border-gray-800">
                    {{ $arsipSertifikats->links() }}
                </div>
            @endif
        </div>
    </div>
@endsection
