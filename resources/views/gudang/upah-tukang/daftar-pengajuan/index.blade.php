@extends('layouts.app')

@section('pageActive', 'DaftarPengajuanUpahTukangTerpadu')

@section('content')
<div class="mx-auto max-w-[--breakpoint-2xl] p-4 md:p-6">

    <div x-data="{ pageName: 'DaftarPengajuanUpahTukangTerpadu' }">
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
                        Daftar Pengajuan Upah Tukang Mingguan
                    </h3>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                        Pengajuan satu pintu setiap hari Jumat (Upah Harian ABM, Upah Harian Mangoon, dan Upah Borongan).
                    </p>
                </div>

                @can('gudang.upah-tukang.pengajuan.create')
                <a href="{{ route('gudang.upahTukang.create') }}"
                    class="inline-block px-4 py-2 text-sm font-medium text-white bg-blue-600 rounded-lg hover:bg-blue-700">
                    + Buat Pengajuan Mingguan
                </a>
                @endcan
            </div>

            <div class="overflow-x-auto">
            <table id="table-pengajuanUpahTerpadu">
                <thead>
                    <tr>
                        <th class="bg-gray-200 text-gray-700 dark:bg-gray-700 dark:text-gray-400">Nomor Pengajuan</th>
                        <th class="bg-gray-200 text-gray-700 dark:bg-gray-700 dark:text-gray-400">Tgl Pengajuan</th>
                        <th class="bg-gray-200 text-gray-700 dark:bg-gray-700 dark:text-gray-400">Periode</th>
                        <th class="bg-gray-200 text-gray-700 dark:bg-gray-700 dark:text-gray-400 text-right">Harian ABM</th>
                        <th class="bg-gray-200 text-gray-700 dark:bg-gray-700 dark:text-gray-400 text-right">Harian Mangoon</th>
                        <th class="bg-gray-200 text-gray-700 dark:bg-gray-700 dark:text-gray-400 text-right">Borongan</th>
                        <th class="bg-gray-200 text-gray-700 dark:bg-gray-700 dark:text-gray-400 text-right">Grand Total</th>
                        <th class="bg-gray-200 text-gray-700 dark:bg-gray-700 dark:text-gray-400 text-center">Status</th>
                        <th class="bg-gray-200 text-gray-700 dark:bg-gray-700 dark:text-gray-400 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($pengajuans as $item)
                    @php
                        $badgeMap = [
                            'draft'            => ['Draft', 'bg-gray-100 text-gray-700 dark:bg-gray-700 dark:text-gray-300'],
                            'menunggu_manager' => ['Menunggu Manager', 'bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300'],
                            'menunggu_akuntan' => ['Menunggu Akuntan', 'bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300'],
                            'disetujui'        => ['Disetujui', 'bg-green-100 text-green-800 dark:bg-green-900/40 dark:text-green-300'],
                            'ditolak'          => ['Ditolak', 'bg-red-100 text-red-800 dark:bg-red-900/40 dark:text-red-300'],
                        ];
                        [$statusLabel, $statusClass] = $badgeMap[$item->status] ?? [$item->status, 'bg-gray-100 text-gray-700'];

                        $mulai = $item->periode_mulai;
                        $selesai = $item->periode_selesai;
                        $periode = ($mulai && $selesai)
                            ? $mulai->translatedFormat('d M Y') . ' - ' . $selesai->translatedFormat('d M Y')
                            : '-';
                    @endphp
                    <tr>
                        <td class="font-medium text-gray-900 whitespace-nowrap dark:text-white">
                            {{ $item->nomor_pengajuan }}
                            <div class="text-xs text-gray-400">{{ $item->createdBy->nama_lengkap ?? $item->createdBy->username ?? '-' }}</div>
                        </td>
                        <td class="whitespace-nowrap text-gray-700 dark:text-gray-300">
                            {{ $item->tanggal_pengajuan ? $item->tanggal_pengajuan->translatedFormat('d M Y') : '-' }}
                        </td>
                        <td class="whitespace-nowrap text-gray-700 dark:text-gray-300 text-xs">
                            {{ $periode }}
                        </td>
                        <td class="text-right whitespace-nowrap text-gray-800 dark:text-gray-200">
                            Rp {{ number_format($item->total_harian_abm, 0, ',', '.') }}
                        </td>
                        <td class="text-right whitespace-nowrap text-gray-800 dark:text-gray-200">
                            Rp {{ number_format($item->total_harian_mangoon, 0, ',', '.') }}
                        </td>
                        <td class="text-right whitespace-nowrap text-gray-800 dark:text-gray-200">
                            Rp {{ number_format($item->total_borongan, 0, ',', '.') }}
                        </td>
                        <td class="text-right whitespace-nowrap font-semibold text-blue-600 dark:text-blue-400">
                            Rp {{ number_format($item->grand_total, 0, ',', '.') }}
                        </td>
                        <td class="text-center whitespace-nowrap">
                            <span class="px-2.5 py-0.5 text-xs font-medium rounded-full {{ $statusClass }}">
                                {{ $statusLabel }}
                            </span>
                        </td>
                        <td class="text-center whitespace-nowrap">
                            <div class="flex items-center justify-center gap-1.5">
                                @can('gudang.upah-tukang.pengajuan.detail')
                                <a href="{{ route('gudang.upahTukang.detail', $item->id) }}"
                                    class="px-2.5 py-1.5 text-xs font-medium text-white bg-blue-600 rounded-lg hover:bg-blue-700">
                                    Detail
                                </a>
                                @endcan

                                @if (in_array($item->status, ['draft', 'ditolak'], true))
                                    @can('gudang.upah-tukang.pengajuan.edit')
                                    <a href="{{ route('gudang.upahTukang.edit', $item->id) }}"
                                        class="px-2.5 py-1.5 text-xs font-medium text-white rounded-lg {{ $item->status === 'ditolak' ? 'bg-amber-600 hover:bg-amber-700' : 'bg-yellow-500 hover:bg-yellow-600' }}">
                                        {{ $item->status === 'ditolak' ? 'Revisi' : 'Edit' }}
                                    </a>
                                    @endcan
                                @endif

                                @if ($item->status === 'draft')
                                    @can('gudang.upah-tukang.pengajuan.delete')
                                    <form action="{{ route('gudang.upahTukang.destroy', $item->id) }}" method="POST" class="delete-form inline-block">
                                        @csrf
                                        @method('DELETE')
                                        <button type="button"
                                            class="delete-btn px-2.5 py-1.5 text-xs font-medium text-white bg-red-600 rounded-lg hover:bg-red-700">
                                            Hapus
                                        </button>
                                    </form>
                                    @endcan
                                @endif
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
                title: 'Hapus draft ini?',
                text: 'Draft pengajuan beserta rincian di ketiga tab akan dihapus.',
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

    if (document.getElementById('table-pengajuanUpahTerpadu') && typeof simpleDatatables.DataTable !== 'undefined') {
        new simpleDatatables.DataTable('#table-pengajuanUpahTerpadu', {
            searchable: true,
            sortable: true,
            perPageSelect: [10, 25, 50, 100]
        });
    }
</script>
@endsection
