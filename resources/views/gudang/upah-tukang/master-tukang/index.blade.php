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
            <span class="font-medium">Terjadi kesalahan:</span>
            <ul class="mt-1.5 list-disc list-inside">
                @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    </div>
    @endif

    <div class="space-y-5 sm:space-y-6">
        <div class="rounded-2xl border border-gray-200 px-5 py-4 sm:px-6 sm:py-5 bg-white dark:border-gray-800 dark:bg-white/[0.03]">
            <div class="mb-4 flex items-center justify-between flex-wrap gap-3">
                <div>
                    <h3 class="text-base font-medium text-gray-800 dark:text-white/90">
                        Master Tukang (Harian & Borongan)
                    </h3>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                        Kelola tukang harian (ABM / Mangoon) dan kepala tukang borongan beserta informasi rekening transfer.
                    </p>
                </div>

                @can('gudang.upah-tukang.master-tukang.create')
                <a href="{{ route('gudang.upahTukang.masterTukang.create') }}"
                    class="inline-block px-4 py-2 text-sm font-medium text-white bg-blue-600 rounded-lg hover:bg-blue-700">
                    + Tambah Tukang
                </a>
                @endcan
            </div>

            <div class="overflow-x-auto">
            <table id="table-masterTukangTerpadu">
                <thead>
                    <tr>
                        <th class="bg-gray-200 text-gray-700 dark:bg-gray-700 dark:text-gray-400">Kode</th>
                        <th class="bg-gray-200 text-gray-700 dark:bg-gray-700 dark:text-gray-400">Nama Tukang / Kepala</th>
                        <th class="bg-gray-200 text-gray-700 dark:bg-gray-700 dark:text-gray-400">Jenis Tukang</th>
                        <th class="bg-gray-200 text-gray-700 dark:bg-gray-700 dark:text-gray-400">Referensi</th>
                        <th class="bg-gray-200 text-gray-700 dark:bg-gray-700 dark:text-gray-400">Gaji Harian Default</th>
                        <th class="bg-gray-200 text-gray-700 dark:bg-gray-700 dark:text-gray-400">Info Rekening</th>
                        <th class="bg-gray-200 text-gray-700 dark:bg-gray-700 dark:text-gray-400 text-center">Status</th>
                        <th class="bg-gray-200 text-gray-700 dark:bg-gray-700 dark:text-gray-400 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($masterTukang as $item)
                    <tr>
                        <td class="font-medium text-gray-900 whitespace-nowrap dark:text-white">
                            {{ $item->kode }}
                        </td>
                        <td class="font-medium text-gray-900 whitespace-nowrap dark:text-white">
                            {{ $item->nama_tukang }}
                        </td>
                        <td class="whitespace-nowrap">
                            @if ($item->jenis_tukang === 'borongan')
                                <span class="px-2.5 py-0.5 text-xs font-medium rounded-full bg-purple-100 text-purple-800 dark:bg-purple-900/40 dark:text-purple-300">
                                    Borongan
                                </span>
                            @else
                                <span class="px-2.5 py-0.5 text-xs font-medium rounded-full bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300">
                                    Harian
                                </span>
                            @endif
                        </td>
                        <td class="whitespace-nowrap">
                            @if ($item->jenis_tukang === 'borongan')
                                <span class="text-xs text-gray-400">Kepala Borongan</span>
                            @elseif ($item->jenis_referensi === 'mangoon')
                                <span class="px-2 py-0.5 text-xs font-medium rounded bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300">Mangoon</span>
                            @else
                                <span class="px-2 py-0.5 text-xs font-medium rounded bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300">ABM</span>
                            @endif
                        </td>
                        <td class="whitespace-nowrap text-gray-900 dark:text-white">
                            @if ($item->jenis_tukang === 'borongan')
                                <span class="text-xs text-gray-400">-</span>
                            @else
                                Rp {{ number_format($item->gaji_harian_default, 0, ',', '.') }}
                                <div class="text-xs text-gray-400">{{ $item->jam_kerja_default }} jam/hari</div>
                            @endif
                        </td>
                        <td class="whitespace-nowrap text-xs text-gray-700 dark:text-gray-300">
                            @if ($item->nama_bank || $item->nomor_rekening)
                                <div class="font-medium">{{ $item->nama_bank ?? '-' }} {{ $item->nomor_rekening ?? '' }}</div>
                                @if ($item->atas_nama_rekening)
                                    <div class="text-gray-400">a/n {{ $item->atas_nama_rekening }}</div>
                                @endif
                            @else
                                <span class="text-gray-400">-</span>
                            @endif
                        </td>
                        <td class="text-center whitespace-nowrap">
                            @if ($item->status)
                                <span class="px-2.5 py-0.5 text-xs font-medium rounded-full bg-green-100 text-green-800 dark:bg-green-900/40 dark:text-green-300">Aktif</span>
                            @else
                                <span class="px-2.5 py-0.5 text-xs font-medium rounded-full bg-red-100 text-red-800 dark:bg-red-900/40 dark:text-red-300">Non-Aktif</span>
                            @endif
                        </td>
                        <td class="text-center whitespace-nowrap">
                            <div class="flex items-center justify-center gap-2">
                                @can('gudang.upah-tukang.master-tukang.edit')
                                <a href="{{ route('gudang.upahTukang.masterTukang.edit', $item->id) }}"
                                    class="inline-flex items-center gap-1 px-2.5 py-1.5 text-xs font-medium text-white bg-yellow-500 rounded-lg hover:bg-yellow-600">
                                    Edit
                                </a>
                                @endcan

                                @can('gudang.upah-tukang.master-tukang.delete')
                                <form action="{{ route('gudang.upahTukang.masterTukang.destroy', $item->id) }}" method="POST" class="delete-form inline-block">
                                    @csrf
                                    @method('DELETE')
                                    <button type="button"
                                        class="delete-btn inline-flex items-center gap-1 px-2.5 py-1.5 text-xs font-medium text-white bg-red-600 rounded-lg hover:bg-red-700">
                                        Hapus
                                    </button>
                                </form>
                                @endcan
                            </div>
                        </td>
                    </tr>
                    @empty
                    @endforelse
                </tbody>
            </table>
            </div>
        </div>
    </div>
</div>

<script>
    document.addEventListener('click', function(e) {
        if (e.target.closest('.delete-btn')) {
            const btn = e.target.closest('.delete-btn');
            const form = btn.closest('.delete-form');
            Swal.fire({
                title: 'Yakin hapus data ini?',
                text: 'Data yang sudah dihapus tidak dapat dikembalikan!',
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

    if (document.getElementById('table-masterTukangTerpadu') && typeof simpleDatatables.DataTable !== 'undefined') {
        new simpleDatatables.DataTable('#table-masterTukangTerpadu', {
            searchable: true,
            sortable: true,
            perPageSelect: [10, 25, 50, 100]
        });
    }
</script>
@endsection
