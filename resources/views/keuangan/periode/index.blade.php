@extends('layouts.app')

@section('pageActive', 'PeriodeKeuangan')

@section('content')
    <!-- ===== Main Content Start ===== -->
    <div class="mx-auto max-w-[--breakpoint-2xl] p-4 md:p-6">

        <!-- Breadcrumb Start -->
        <div x-data="{ pageName: 'PeriodeKeuangan' }">
            @include('partials.breadcrumb')
        </div>
        <!-- Breadcrumb End -->

        {{-- Alert Sukses --}}
        @if (session('success'))
            <div class="flex items-center p-4 mb-4 text-sm text-green-800 rounded-xl bg-green-50 dark:bg-gray-800 dark:text-green-400 border border-green-200 dark:border-green-800"
                role="alert">
                <svg class="shrink-0 inline w-4 h-4 me-3" aria-hidden="true" xmlns="http://www.w3.org/2000/svg"
                    fill="currentColor" viewBox="0 0 20 20">
                    <path
                        d="M10 .5a9.5 9.5 0 1 0 9.5 9.5A9.51 9.51 0 0 0 10 .5ZM9.5 4a1.5 1.5 0 1 1 0 3 1.5 1.5 0 0 1 0-3ZM12 15H8a1 1 0 0 1 0-2h1v-3H8a1 1 0 0 1 0-2h2a1 1 0 0 1 1 1v4h1a1 1 0 0 1 0 2Z" />
                </svg>
                <div>
                    <span class="font-semibold">{{ session('success') }}</span>
                </div>
            </div>
        @endif

        {{-- Alert Info --}}
        @if (session('info'))
            <div class="flex items-center p-4 mb-4 text-sm text-blue-800 rounded-xl bg-blue-50 dark:bg-gray-800 dark:text-blue-400 border border-blue-200 dark:border-blue-800"
                role="alert">
                <svg class="shrink-0 inline w-4 h-4 me-3" aria-hidden="true" xmlns="http://www.w3.org/2000/svg"
                    fill="currentColor" viewBox="0 0 20 20">
                    <path
                        d="M10 .5a9.5 9.5 0 1 0 9.5 9.5A9.51 9.51 0 0 0 10 .5ZM9.5 4a1.5 1.5 0 1 1 0 3 1.5 1.5 0 0 1 0-3ZM12 15H8a1 1 0 0 1 0-2h1v-3H8a1 1 0 0 1 0-2h2a1 1 0 0 1 1 1v4h1a1 1 0 0 1 0 2Z" />
                </svg>
                <div>
                    <span class="font-semibold">{{ session('info') }}</span>
                </div>
            </div>
        @endif

        {{-- Alert Error Validasi --}}
        @if (isset($errors) && $errors->any())
            <div class="flex p-4 mb-4 text-sm text-red-800 rounded-xl bg-red-50 dark:bg-gray-800 dark:text-red-400 border border-red-200 dark:border-red-800"
                role="alert">
                <svg class="shrink-0 inline w-4 h-4 me-3 mt-[2px]" aria-hidden="true" xmlns="http://www.w3.org/2000/svg"
                    fill="currentColor" viewBox="0 0 20 20">
                    <path
                        d="M10 .5a9.5 9.5 0 1 0 9.5 9.5A9.51 9.51 0 0 0 10 .5ZM9.5 4a1.5 1.5 0 1 1 0 3 1.5 1.5 0 0 1 0-3ZM12 15H8a1 1 0 0 1 0-2h1v-3H8a1 1 0 0 1 0-2h2a1 1 0 0 1 1 1v4h1a1 1 0 0 1 0 2Z" />
                </svg>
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

                <!-- Header & Kontrol Filter / Aksi -->
                <div class="mb-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-gray-100 dark:border-gray-800">
                    <div>
                        <h3 class="text-base font-semibold text-gray-800 dark:text-white/90">
                            Daftar Periode Keuangan
                        </h3>
                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                            Menampilkan periode akuntansi Tahun {{ $selectedTahun }} (Urut dari bulan terbaru)
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2.5">
                        {{-- Filter Tahun (Lebar Proporsional, Tanpa Opsi 'Semua', Default Tahun Ini) --}}
                        <form method="GET" action="{{ route('keuangan.periodeKeuangan.index') }}" class="flex items-center gap-2">
                            <label for="filter_tahun" class="text-xs font-semibold text-gray-700 dark:text-gray-300 whitespace-nowrap">
                                Filter Tahun:
                            </label>
                            <div class="relative w-48 sm:w-56">
                                <select name="tahun" id="filter_tahun" onchange="this.form.submit()"
                                    class="w-full bg-gray-50 border border-gray-300 text-gray-800 text-xs font-medium rounded-xl focus:ring-blue-500 focus:border-blue-500 block px-3.5 py-2 dark:bg-gray-700 dark:border-gray-600 dark:text-white cursor-pointer shadow-2xs">
                                    @foreach ($availableYears as $yr)
                                        <option value="{{ $yr }}" {{ (int) $selectedTahun === (int) $yr ? 'selected' : '' }}>
                                            Tahun {{ $yr }} {{ (int) $yr === (int) now()->year ? '(Tahun Berjalan)' : '' }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </form>

                        @canany(['keuangan.periode.generate', 'keuangan.periode.create'])
                            @can('keuangan.periode.generate')
                            {{-- Button Generate Otomatis --}}
                            <button type="button" data-modal-target="modal-generate" data-modal-toggle="modal-generate"
                                class="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-semibold text-white bg-emerald-600 rounded-xl hover:bg-emerald-700 transition shadow-xs">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                                </svg>
                                Generate Periode
                            </button>
                            @endcan

                            @can('keuangan.periode.create')
                            {{-- Button Tambah Manual --}}
                            <button type="button" data-modal-target="modal-create" data-modal-toggle="modal-create"
                                class="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-semibold text-white bg-blue-600 rounded-xl hover:bg-blue-700 transition shadow-xs">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                                </svg>
                                Tambah Manual
                            </button>
                            @endcan
                        @endcanany
                    </div>
                </div>

                {{-- Tabel Periode Keuangan --}}
                <table id="table-periodeKeuangan">
                    <thead>
                        <tr class="text-center">
                            <th class="bg-gray-200 text-gray-700 dark:bg-gray-700 dark:text-gray-400 text-left pl-4">
                                Nama Periode
                            </th>
                            <th class="bg-gray-200 text-gray-700 dark:bg-gray-700 dark:text-gray-400 text-center">
                                Tanggal Mulai
                            </th>
                            <th class="bg-gray-200 text-gray-700 dark:bg-gray-700 dark:text-gray-400 text-center">
                                Tanggal Selesai
                            </th>
                            <th class="bg-gray-200 text-gray-700 dark:bg-gray-700 dark:text-gray-400 text-center">
                                Status
                            </th>
                            @canany(['keuangan.periode.delete'])
                            <th class="bg-gray-200 text-gray-700 dark:bg-gray-700 dark:text-gray-400 text-center">
                                Aksi
                            </th>
                            @endcanany
                        </tr>
                    </thead>
                    <tbody>
                        @php
                            $today = \Carbon\Carbon::today();
                        @endphp
                        @foreach ($periodeKeuangan as $item)
                            @php
                                $start = \Carbon\Carbon::parse($item->tanggal_mulai)->startOfDay();
                                $end = \Carbon\Carbon::parse($item->tanggal_selesai)->endOfDay();
                                $isActive = $today->betweenIncluded($start, $end);
                            @endphp
                            <tr class="text-center hover:bg-gray-50 dark:hover:bg-gray-800/40 transition">
                                <td class="font-medium text-gray-900 whitespace-nowrap dark:text-white text-left pl-4">
                                    <div class="flex items-center gap-2">
                                        <span class="font-semibold text-gray-800 dark:text-gray-200">{{ $item->nama_periode }}</span>
                                        @if ($isActive)
                                            <span class="px-2 py-0.5 text-[10px] font-bold rounded-full bg-blue-100 text-blue-700 dark:bg-blue-900/40 dark:text-blue-300">
                                                Aktif Sekarang
                                            </span>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-4 py-3 font-medium text-gray-700 whitespace-nowrap dark:text-gray-300 font-mono text-xs">
                                    {{ \Carbon\Carbon::parse($item->tanggal_mulai)->translatedFormat('d F Y') }}
                                </td>
                                <td class="px-4 py-3 font-medium text-gray-700 whitespace-nowrap dark:text-gray-300 font-mono text-xs">
                                    {{ \Carbon\Carbon::parse($item->tanggal_selesai)->translatedFormat('d F Y') }}
                                </td>
                                <td class="px-4 py-3 text-center whitespace-nowrap">
                                    <span class="px-2.5 py-1 text-xs font-semibold rounded-lg bg-gray-100 text-gray-700 dark:bg-gray-700 dark:text-gray-300">
                                        Tahun {{ \Carbon\Carbon::parse($item->tanggal_mulai)->format('Y') }}
                                    </span>
                                </td>
                                @canany(['keuangan.periode.delete'])
                                <td class="px-4 py-3 flex flex-wrap gap-2 justify-center">
                                    @can('keuangan.periode.delete')
                                    <form action="{{ route('keuangan.periodeKeuangan.destroy', $item->id) }}" method="POST"
                                        class="delete-form">
                                        @csrf
                                        @method('DELETE')
                                        <button type="button"
                                            class="delete-btn px-2.5 py-1 text-xs font-medium text-red-600 hover:text-white border border-red-200 hover:bg-red-600 rounded-lg transition">
                                            Hapus
                                        </button>
                                    </form>
                                    @endcan
                                </td>
                                @endcanany
                            </tr>
                        @endforeach

                    </tbody>
                </table>
            </div>
        </div>

    </div>
    <!-- ===== Main Content End ===== -->

    {{-- Modal Create Periode Manual --}}
    @can('keuangan.periode.create')
    @include('keuangan.periode.modal.modal-create-periode')
    @endcan

    {{-- Modal Generate Periode 1 Tahun Otomatis --}}
    @can('keuangan.periode.generate')
    @include('keuangan.periode.modal.modal-generate-periode')
    @endcan

    {{-- SweetAlert 2 for delete data --}}
    <script>
        document.addEventListener('click', function(e) {
            if (e.target.closest('.delete-btn')) {
                const btn = e.target.closest('.delete-btn');
                const form = btn.closest('.delete-form');

                Swal.fire({
                    title: 'Yakin hapus periode ini?',
                    text: "Apakah Anda yakin ingin menghapus data periode keuangan ini?",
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
        if (document.getElementById("table-periodeKeuangan") && typeof simpleDatatables.DataTable !== 'undefined') {
            const dataTable = new simpleDatatables.DataTable("#table-periodeKeuangan", {
                searchable: true,
                sortable: false,
                perPage: 25,
                perPageSelect: [12, 25, 50, 100]
            });
        }
    </script>
@endsection
