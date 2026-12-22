@extends('layouts.app')

@section('pageActive', 'MasterQC-RAP')

@section('content')
    <link rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/@ttskch/select2-bootstrap4-theme/dist/select2-bootstrap4.min.css">
    <!-- ===== Main Content Start ===== -->
    <div class="mx-auto max-w-[--breakpoint-2xl] p-4 md:p-6">

        <!-- Breadcrumb Start -->
        <div x-data="{ pageName: 'Master QC RAP' }">
            @include('partials.breadcrumb')
        </div>
        <!-- Breadcrumb End -->

        {{-- Alert Error Validasi --}}
        @if ($errors->any())
            <div class="flex p-4 mb-4 text-sm text-red-800 rounded-lg bg-red-50 dark:bg-gray-800 dark:text-red-400"
                role="alert">
                <svg class="shrink-0 inline w-4 h-4 me-3 mt-[2px]" aria-hidden="true" xmlns="http://www.w3.org/2000/svg"
                    fill="currentColor" viewBox="0 0 20 20">
                    <path
                        d="M10 .5a9.5 9.5 0 1 0 9.5 9.5A9.51 9.51 0 0 0 10 .5ZM9.5 4a1.5 1.5 0 1 1 0 3 1.5 1.5 0 0 1 0-3ZM12 15H8a1 1 0 0 1 0-2h1v-3H8a1 1 0 0 1 0-2h2a1 1 0 0 1 1 1v4h1a1 1 0 0 1 0 2Z" />
                </svg>
                <span class="sr-only">Danger</span>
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

        <div class="space-y-5 sm:space-y-6">
            <div
                class="rounded-2xl border border-gray-200 px-5 py-4 sm:px-6 sm:py-5 bg-white dark:border-gray-800 dark:bg-white/[0.03]">
                {{-- tambah data --}}
                <div class="mb-4 flex items-center justify-between">
                    <h3 class="text-base font-medium text-gray-800 dark:text-white/90">
                        List Master QC & RAP
                    </h3>

                    @can('produksi.properti.master-qc-rap.create')
                        <a href="{{ route('produksi.masterQcRap.create') }}"
                            class="inline-block px-4 py-2 text-sm font-medium text-white bg-blue-600 rounded-lg hover:bg-blue-700">
                            + Tambah
                        </a>
                    @endcan
                </div>

                <form method="GET" action="{{ route('produksi.masterQcRap.index') }}"
                    class="mb-4 flex flex-wrap items-center gap-3">
                    <h3 class="text-sm text-gray-500 dark:text-white/90">Filter -</h3>
 
                    <!-- Select Type -->
                    <div class="w-full sm:w-64">
                        <select name="typeFil" id="selectType"
                            class="w-full bg-gray-50 border text-gray-900 text-sm rounded-lg p-2.5
                            dark:bg-gray-600 dark:text-white">
                            <option value="">Semua Tipe</option>
                            @foreach ($allType as $item)
                                <option value="{{ $item->slug }}" {{ $item->slug === $typeSlug ? 'selected' : '' }}>
                                    {{ $item->nama_type }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <script>
                        $(document).ready(function() {
                            $('#selectType').select2({
                                placeholder: "Semua Tipe",
                                theme: 'bootstrap4',
                                allowClear: true,
                                width: '100%'
                            });
                        });
                    </script>

                    <div class="flex gap-2 w-full sm:w-auto">
                        <button type="submit" class="flex-grow sm:flex-none px-4 py-2 text-sm text-white bg-blue-600 rounded-lg hover:bg-blue-700 text-center">
                            Terapkan
                        </button>
                        <a href="{{ route('produksi.masterQcRap.index') }}"
                            class="flex-grow sm:flex-none px-4 py-2 text-sm bg-gray-200 rounded-lg hover:bg-gray-300 text-center">
                            Reset
                        </a>
                    </div>
                </form>
                <!-- Desktop Table View -->
                <div class="hidden md:block overflow-x-auto">
                    <table id="table-qc" class="w-full">
                        <thead>
                            <tr>
                                <th class="bg-gray-200 text-gray-700 dark:bg-gray-700 dark:text-gray-400">
                                    Tipe Unit
                                </th>
                                <th class="bg-gray-200 text-gray-700 dark:bg-gray-700 dark:text-gray-400 text-center">
                                    Nama
                                </th>
                                <th class="bg-gray-200 text-gray-700 dark:bg-gray-700 dark:text-gray-400 text-center">
                                    Jumlah Langkah QC
                                </th>
                                <th class="bg-gray-200 text-gray-700 dark:bg-gray-700 dark:text-gray-400 text-center">
                                    Dibuat Pada
                                </th>
                                <th class="bg-gray-200 text-gray-700 dark:bg-gray-700 dark:text-gray-400 text-center">
                                    Aksi
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($allQcContainer as $item)
                                <tr>
                                    <td class="font-medium text-gray-900 whitespace-nowrap dark:text-white text-center">
                                        {{ $item->type->nama_type }}</td>
                                    <td class="font-medium text-gray-900 whitespace-nowrap dark:text-white text-center">
                                        {{ $item->nama_container }}</td>
                                    <td class="font-medium text-gray-900 whitespace-nowrap dark:text-white text-center">
                                        {{ $item->urutan->count() }}</td>
                                    <td class="font-medium text-gray-900 whitespace-nowrap dark:text-white text-center">
                                        {{ $item->created_at->format('d M Y H:i:s') }}</td>
                                    <td class="px-6 py-4 flex flex-wrap gap-2 justify-center">
                                        @can('produksi.properti.master-qc-rap.detail')
                                        <a href="{{ route('produksi.masterQcRap.show', $item->id) }}"
                                            class="btn-edit inline-flex items-center gap-1
                                        text-xs font-medium text-blue-700 bg-blue-100 hover:bg-blue-200
                                        dark:bg-blue-800 dark:text-blue-100 dark:hover:bg-blue-700
                                        px-2.5 py-1.5 rounded-md transition-colors duration-200
                                        focus:outline-none focus:ring-2 focus:ring-blue-400 focus:ring-offset-1
                                        active:scale-95">
                                            Detail
                                        </a>
                                        @endcan
                                        @can('produksi.properti.master-qc-rap.edit')
                                        <form action="{{ route('produksi.masterQcRap.syncBobot', $item->id) }}" method="POST"
                                            onsubmit="return confirm('Sinkronkan bobot template QC ini ke seluruh unit aktif yang sedang dalam proses pembangunan?');"
                                            class="inline">
                                            @csrf
                                            <button type="submit" title="Sinkronkan bobot ke seluruh pembangunan unit aktif"
                                                class="inline-flex items-center gap-1
                                            text-xs font-medium text-emerald-700 bg-emerald-100 hover:bg-emerald-200
                                            dark:bg-emerald-800 dark:text-emerald-100 dark:hover:bg-emerald-700
                                            px-2.5 py-1.5 rounded-md transition-colors duration-200
                                            focus:outline-none focus:ring-2 focus:ring-emerald-400 focus:ring-offset-1
                                            active:scale-95">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                                                Sync Bobot
                                            </button>
                                        </form>
                                        <a href="{{ route('produksi.masterQcRap.edit', $item) }}"
                                            class="btn-edit inline-flex items-center gap-1
                                        text-xs font-medium text-yellow-700 bg-yellow-100 hover:bg-yellow-200
                                        dark:bg-yellow-800 dark:text-yellow-100 dark:hover:bg-yellow-700
                                        px-2.5 py-1.5 rounded-md transition-colors duration-200
                                        focus:outline-none focus:ring-2 focus:ring-yellow-400 focus:ring-offset-1
                                        active:scale-95">
                                            Edit
                                        </a>
                                        @endcan
                                        @can('produksi.properti.master-qc-rap.delete')
                                        <form action="{{ route('produksi.masterQcRap.destroy', $item->id) }}" method="POST"
                                            class="delete-form">
                                            @csrf
                                            @method('DELETE')
                                            <button type="button"
                                                class="delete-btn px-3 py-1.5 text-xs font-medium text-white bg-red-600 hover:bg-red-700 rounded-md transition-colors duration-200">
                                                Delete
                                            </button>
                                        </form>
                                        @endcan
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <!-- Mobile Card View -->
                <div class="block md:hidden space-y-4">
                    @forelse ($allQcContainer as $item)
                        <div class="flex flex-col justify-between h-full bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 p-5 shadow-sm hover:shadow-md transition-shadow">
                            <div>
                                <div class="flex items-center justify-between gap-3 mb-3">
                                    <span class="px-2.5 py-1 text-[10px] font-bold uppercase rounded bg-blue-100 text-blue-600 dark:bg-blue-900/30 dark:text-blue-400">
                                        Type {{ $item->type->nama_type }}
                                    </span>
                                </div>
                                <h4 class="text-base font-bold text-gray-800 dark:text-white mb-4">
                                    {{ $item->nama_container }}
                                </h4>
                                <div class="space-y-2 text-xs mb-4">
                                    <div class="flex justify-between border-b border-gray-100 dark:border-gray-700/50 pb-1.5">
                                        <span class="text-gray-400">Jumlah Langkah:</span>
                                        <span class="text-gray-700 dark:text-gray-300 font-medium">{{ $item->urutan->count() }} Langkah</span>
                                    </div>
                                    <div class="flex justify-between">
                                        <span class="text-gray-400">Dibuat Pada:</span>
                                        <span class="text-gray-700 dark:text-gray-300 font-medium">{{ $item->created_at->format('d M Y H:i') }}</span>
                                    </div>
                                </div>
                            </div>
                            <div class="pt-4 border-t border-gray-100 dark:border-gray-700 flex flex-wrap gap-2">
                                @can('produksi.properti.master-qc-rap.detail')
                                <a href="{{ route('produksi.masterQcRap.show', $item->id) }}"
                                    class="flex-grow text-center text-xs font-semibold text-blue-700 bg-blue-100 hover:bg-blue-200 dark:bg-blue-800 dark:text-blue-100 px-2.5 py-2.5 rounded-lg transition-colors border border-blue-100 dark:border-blue-800 shadow-sm">
                                    Detail
                                </a>
                                @endcan
                                @can('produksi.properti.master-qc-rap.edit')
                                <form action="{{ route('produksi.masterQcRap.syncBobot', $item->id) }}" method="POST"
                                    onsubmit="return confirm('Sinkronkan bobot template QC ini ke seluruh unit aktif yang sedang dalam proses pembangunan?');"
                                    class="flex-grow">
                                    @csrf
                                    <button type="submit"
                                        class="w-full text-center text-xs font-semibold text-emerald-700 bg-emerald-100 hover:bg-emerald-200 dark:bg-emerald-800 dark:text-emerald-100 px-2.5 py-2.5 rounded-lg transition-colors border border-emerald-100 dark:border-emerald-800 shadow-sm flex items-center justify-center gap-1">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                                        Sync Bobot
                                    </button>
                                </form>
                                <a href="{{ route('produksi.masterQcRap.edit', $item) }}"
                                    class="flex-grow text-center text-xs font-semibold text-yellow-700 bg-yellow-100 hover:bg-yellow-200 dark:bg-yellow-800 dark:text-yellow-100 px-2.5 py-2.5 rounded-lg transition-colors border border-yellow-100 dark:border-yellow-800 shadow-sm">
                                    Edit
                                </a>
                                @endcan
                                @can('produksi.properti.master-qc-rap.delete')
                                <form action="{{ route('produksi.masterQcRap.destroy', $item->id) }}" method="POST"
                                    class="delete-form flex-grow">
                                    @csrf
                                    @method('DELETE')
                                    <button type="button"
                                        class="delete-btn w-full text-center text-xs font-semibold text-white bg-red-600 hover:bg-red-750 px-2.5 py-2.5 rounded-lg transition-colors">
                                        Delete
                                    </button>
                                </form>
                                @endcan
                            </div>
                        </div>
                    @empty
                        <div class="py-8 text-center text-gray-400 text-sm">
                            Tidak ada data Master QC & RAP.
                        </div>
                    @endforelse
                </div>
            </div>
        </div>

    </div>
    <!-- ===== Main Content End ===== -->


    {{-- @include('Etalase.kualifikasi-blok.modal.modal-create-Blok') --}}

    <script>
        document.addEventListener('click', function(e) {
            if (e.target.closest('.delete-btn')) {
                const btn = e.target.closest('.delete-btn');
                const form = btn.closest('.delete-form');

                Swal.fire({
                    title: 'Yakin hapus data ini?',
                    text: "Apakah anda yakin menghapus qc ini? Semua data yang terkait dengan qc akan ikut terhapus.",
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


    <script>
        if (document.getElementById("table-qc") && typeof simpleDatatables.DataTable !== 'undefined') {
            const dataTable = new simpleDatatables.DataTable("#table-qc", {
                searchable: true,
                sortable: false
            });
        }
    </script>
@endsection
