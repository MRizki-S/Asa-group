@extends('layouts.app')

@section('pageActive', 'Legal-Order')

@section('content')
    @php
        $orderStatusBadge = [
            'menunggu_konfirmasi' => 'bg-amber-100 text-amber-800 border-amber-200 dark:bg-amber-900/30 dark:text-amber-300 dark:border-amber-700',
            'diproses' => 'bg-sky-100 text-sky-800 border-sky-200 dark:bg-sky-900/30 dark:text-sky-300 dark:border-sky-700',
            'selesai' => 'bg-emerald-100 text-emerald-800 border-emerald-200 dark:bg-emerald-900/30 dark:text-emerald-300 dark:border-emerald-700',
            'dibatalkan' => 'bg-rose-100 text-rose-800 border-rose-200 dark:bg-rose-900/30 dark:text-rose-300 dark:border-rose-700',
        ];

        $sertifStatusBadge = [
            'agunan' => 'bg-amber-100 text-amber-800 border-amber-200 dark:bg-amber-900/30 dark:text-amber-300 dark:border-amber-700',
            'ready' => 'bg-emerald-100 text-emerald-800 border-emerald-200 dark:bg-emerald-900/30 dark:text-emerald-300 dark:border-emerald-700',
            'proses_bpn' => 'bg-sky-100 text-sky-800 border-sky-200 dark:bg-sky-900/30 dark:text-sky-300 dark:border-sky-700',
            'belum_proses_bpn' => 'bg-gray-100 text-gray-700 border-gray-200 dark:bg-gray-800 dark:text-gray-300 dark:border-gray-700',
        ];

        $backUrl = route('legal.order.index', array_filter([
            'ubs_id' => $order->ubs_id,
            'mode' => $isKprMode ? 'kpr' : null,
            'status' => $order->isAktif() ? 'aktif' : $order->status,
        ]));
    @endphp

    <div class="w-full max-w-full space-y-5" x-init="sidebarToggle = true">

        {{-- Alert Validation Error --}}
        @if ($errors->any())
            <script>
                document.addEventListener('DOMContentLoaded', function() {
                    Swal.fire({
                        icon: 'error',
                        title: 'Validasi Gagal',
                        html: `<ul class="text-left list-disc list-inside text-sm space-y-1">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>`,
                        showConfirmButton: true
                    });
                });
            </script>
        @endif

        {{-- Top Bar --}}
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex flex-wrap items-center gap-3">
                <a href="{{ $backUrl }}"
                    class="inline-flex items-center gap-1.5 rounded-lg border border-gray-200 bg-white px-3.5 py-2 text-xs font-semibold text-gray-700 shadow-xs transition hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" />
                    </svg>
                    Kembali ke Order
                </a>

                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <h1 class="text-xl font-bold text-gray-900 dark:text-white">
                            Detail Order &amp; Update Sertifikat
                        </h1>
                        <span class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-semibold {{ $orderStatusBadge[$order->status] ?? 'bg-gray-100 text-gray-700' }}">
                            {{ $order->status_label }}
                        </span>
                    </div>
                    <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                        {{ $order->nomor_order }} — {{ $sertifikat->nama_sertifikat }} ({{ $order->ubs?->kode_ubs ?? '-' }})
                    </p>
                </div>
            </div>

            @can('legal.sertifikat.history')
                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('legal.sertifikat.show', array_filter(['sertifikat' => $sertifikat->id, 'mode' => $isKprMode ? 'kpr' : null])) }}"
                        class="inline-flex items-center gap-1.5 rounded-lg border border-sky-200 bg-sky-50 px-3.5 py-2 text-xs font-semibold text-sky-700 transition hover:bg-sky-100 dark:border-sky-800 dark:bg-sky-900/30 dark:text-sky-300">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                        </svg>
                        Lihat Riwayat Sertifikat
                    </a>
                </div>
            @endcan
        </div>

        {{-- 1. Card Detail Order --}}
        <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-800 dark:bg-white/[0.03]">
            <div class="mb-4 flex flex-wrap items-center justify-between gap-2 border-b border-gray-100 pb-3 dark:border-gray-800">
                <h2 class="text-sm font-bold uppercase tracking-wider text-emerald-900 dark:text-emerald-400">
                    1. Detail Order Sertifikat
                </h2>
                <span class="text-xs font-semibold text-gray-700 dark:text-gray-300">
                    No. Order: <span class="font-bold text-emerald-800 dark:text-emerald-300">{{ $order->nomor_order }}</span>
                </span>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <div>
                    <div class="text-xs text-gray-500 dark:text-gray-400">Sertifikat &amp; Perumahan</div>
                    <div class="mt-0.5 text-sm font-semibold text-gray-900 dark:text-white">
                        {{ $sertifikat->nama_sertifikat }} ({{ $order->ubs?->kode_ubs ?? '-' }})
                    </div>
                    <div class="text-xs text-gray-500 dark:text-gray-400">
                        {{ $order->ubs?->nama_ubs ?? '-' }}
                    </div>
                </div>

                <div>
                    <div class="text-xs text-gray-500 dark:text-gray-400">Nomor HGB / NIBEL</div>
                    <div class="mt-0.5 text-sm font-semibold text-gray-900 dark:text-white">
                        {{ $sertifikat->nomor_hgb_nibel ?: '-' }}
                    </div>
                </div>

                <div>
                    <div class="text-xs text-gray-500 dark:text-gray-400">Status Sertip Saat Ini</div>
                    <div class="mt-1 flex flex-wrap items-center gap-1.5">
                        <span class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-semibold {{ $sertifStatusBadge[$sertifikat->status_sertif] ?? 'bg-gray-100 text-gray-700' }}">
                            {{ $sertifikat->status_sertif_label }}
                        </span>
                        @if ($sertifikat->status_tebus_ambil_label)
                            <span class="text-xs font-medium text-gray-600 dark:text-gray-300">
                                ({{ $sertifikat->status_tebus_ambil_label }})
                            </span>
                        @endif
                    </div>
                </div>

                <div>
                    <div class="text-xs text-gray-500 dark:text-gray-400">Target Tanggal</div>
                    <div class="mt-0.5 text-sm font-semibold text-gray-900 dark:text-white">
                        {{ $order->target_tanggal?->copy()->locale('id')->translatedFormat('d M Y') ?: '-' }}
                    </div>
                </div>

                <div>
                    <div class="text-xs text-gray-500 dark:text-gray-400">Diajukan Oleh</div>
                    <div class="mt-0.5 text-sm font-semibold text-gray-900 dark:text-white">
                        {{ $order->dimintaOleh?->nama_lengkap ?? '-' }}
                    </div>
                    <div class="text-xs text-gray-500 dark:text-gray-400">
                        {{ $order->created_at?->format('d M Y, H:i') ?? '-' }}
                    </div>
                </div>

                <div>
                    <div class="text-xs text-gray-500 dark:text-gray-400">Dikonfirmasi / Diproses Oleh</div>
                    <div class="mt-0.5 text-sm font-semibold text-gray-900 dark:text-white">
                        {{ $order->dikonfirmasiOleh?->nama_lengkap ?? '-' }}
                    </div>
                    @if ($order->dikonfirmasi_at)
                        <div class="text-xs text-gray-500 dark:text-gray-400">
                            {{ $order->dikonfirmasi_at->format('d M Y, H:i') }}
                        </div>
                    @endif
                </div>

                @if ($order->isSelesai())
                    <div>
                        <div class="text-xs text-gray-500 dark:text-gray-400">Diselesaikan Oleh</div>
                        <div class="mt-0.5 text-sm font-semibold text-emerald-700 dark:text-emerald-400">
                            {{ $order->diselesaikanOleh?->nama_lengkap ?? '-' }}
                        </div>
                        @if ($order->diselesaikan_at)
                            <div class="text-xs text-gray-500 dark:text-gray-400">
                                {{ $order->diselesaikan_at->format('d M Y, H:i') }}
                            </div>
                        @endif
                    </div>
                @elseif ($order->isDibatalkan())
                    <div>
                        <div class="text-xs text-gray-500 dark:text-gray-400">Dibatalkan Oleh</div>
                        <div class="mt-0.5 text-sm font-semibold text-rose-700 dark:text-rose-400">
                            {{ $order->dibatalkanOleh?->nama_lengkap ?? '-' }}
                        </div>
                        @if ($order->dibatalkan_at)
                            <div class="text-xs text-gray-500 dark:text-gray-400">
                                {{ $order->dibatalkan_at->format('d M Y, H:i') }}
                            </div>
                        @endif
                    </div>
                @endif
            </div>

            {{-- Keperluan Lengkap --}}
            <div class="mt-4 rounded-xl border border-indigo-200 bg-indigo-50/50 p-4 dark:border-indigo-900/50 dark:bg-indigo-950/20">
                <div class="text-xs font-bold uppercase tracking-wider text-indigo-800 dark:text-indigo-300">
                    Keperluan / Keterangan Order
                </div>
                <div class="mt-1.5 whitespace-pre-line text-sm leading-relaxed text-gray-800 dark:text-gray-200">{{ $order->keperluan }}</div>
            </div>

            @if ($order->isDibatalkan() && $order->alasan_batal)
                <div class="mt-3 rounded-xl border border-rose-200 bg-rose-50/60 p-4 dark:border-rose-900/50 dark:bg-rose-950/20">
                    <div class="text-xs font-bold uppercase tracking-wider text-rose-800 dark:text-rose-300">
                        Alasan Pembatalan
                    </div>
                    <div class="mt-1 whitespace-pre-line text-sm text-rose-900 dark:text-rose-200">{{ $order->alasan_batal }}</div>
                </div>
            @endif
        </div>

        {{-- 2. Form Edit Sertifikat (Hanya untuk Mode Legal & Order Aktif) --}}
        @if ($canEditSertifikat)
            <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-800 dark:bg-white/[0.03]"
                x-data="{
                    form: {
                        ubs_id: @js((string) old('ubs_id', $sertifikat->ubs_id)),
                        jenis_sertifikat: @js(old('jenis_sertifikat', $sertifikat->jenis_sertifikat)),
                        nama_sertifikat: @js(old('nama_sertifikat', $sertifikat->nama_sertifikat)),
                        nomor_hgb_nibel: @js(old('nomor_hgb_nibel', $sertifikat->nomor_hgb_nibel ?? '')),
                        status_sertif: @js(old('status_sertif', $sertifikat->status_sertif)),
                        luas_bidang: @js(old('luas_bidang', $sertifikat->luas_bidang ?? '')),
                        status_penjualan: @js(old('status_penjualan', $sertifikat->status_penjualan ?? '')),
                        keterangan: @js(old('keterangan', $sertifikat->keterangan ?? '')),
                        status_tebus: @js(old('status_tebus', $sertifikat->status_tebus ?? '')),
                        status_pengambilan: @js(old('status_pengambilan', $sertifikat->status_pengambilan ?? ''))
                    },
                    onStatusSertifChange() {
                        if (this.form.status_sertif === 'ready') {
                            this.form.status_tebus = '';
                            if (!this.form.status_pengambilan) {
                                this.form.status_pengambilan = 'belum_diambil';
                            }
                        } else if (this.form.status_sertif === 'agunan') {
                            this.form.status_pengambilan = '';
                            if (!this.form.status_tebus) {
                                this.form.status_tebus = 'belum_ditebus';
                            }
                        } else if (this.form.status_sertif === 'proses_bpn') {
                            this.form.status_pengambilan = '';
                        } else {
                            this.form.status_tebus = '';
                            this.form.status_pengambilan = '';
                        }
                    }
                }">
                <div class="mb-4 flex flex-wrap items-center justify-between gap-2 border-b border-gray-100 pb-3 dark:border-gray-800">
                    <div>
                        <h2 class="text-sm font-bold uppercase tracking-wider text-emerald-900 dark:text-emerald-400">
                            2. Edit Data &amp; Status Sertifikat
                        </h2>
                        <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                            Perubahan pada data sertifikat akan otomatis tercatat di riwayat permanen dan tertaut ke order {{ $order->nomor_order }}.
                        </p>
                    </div>
                </div>

                <form action="{{ route('legal.order.updateSertifikat', $order->id) }}" method="POST" class="space-y-4">
                    @csrf
                    @method('PUT')

                    @include('legal.sertifikat.partials.form-fields')

                    <div class="rounded-xl border border-emerald-200 bg-emerald-50/60 px-4 py-3 dark:border-emerald-900/50 dark:bg-emerald-950/30">
                        <label class="flex cursor-pointer items-start gap-2.5">
                            <input type="checkbox" name="tandai_selesai" value="1"
                                {{ old('tandai_selesai') ? 'checked' : '' }}
                                class="mt-0.5 h-4 w-4 rounded border-emerald-400 text-emerald-700 focus:ring-emerald-600">
                            <span class="text-xs text-emerald-900 dark:text-emerald-200">
                                <strong class="block text-sm">Tandai Order {{ $order->nomor_order }} Selesai</strong>
                                Jika tidak dicentang, perubahan sertifikat tetap tersimpan &amp; order berstatus <em>Diproses</em>.
                            </span>
                        </label>
                    </div>

                    <div class="flex items-center justify-end gap-2 border-t border-gray-200 pt-4 dark:border-gray-800">
                        <a href="{{ $backUrl }}"
                            class="rounded-lg border border-gray-200 bg-gray-100 px-4 py-2 text-sm font-medium text-gray-700 transition hover:bg-gray-200 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300">
                            Batal
                        </a>
                        <button type="submit"
                            class="rounded-lg bg-emerald-700 px-5 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-800">
                            Simpan Perubahan Sertifikat
                        </button>
                    </div>
                </form>
            </div>
        @else
            <div class="rounded-2xl border border-amber-200 bg-amber-50/70 p-4 text-sm text-amber-900 dark:border-amber-900/50 dark:bg-amber-950/20 dark:text-amber-200">
                @if ($isKprMode)
                    Form update data sertifikat hanya tersedia pada <strong>Mode Legal</strong>.
                @elseif (! auth()->user()?->can('legal.order-sertifikat.konfirmasi-proses'))
                    Anda hanya memiliki akses melihat detail order. Perubahan data sertifikat memerlukan hak akses konfirmasi proses order.
                @elseif (! $order->isAktif())
                    Order ini sudah berstatus <strong>{{ $order->status_label }}</strong>, sehingga tidak dapat diubah lagi melalui halaman order.
                @elseif ($sertifikat->trashed())
                    Data master sertifikat ini telah dihapus sehingga tidak dapat diperbarui.
                @endif
            </div>
        @endif
    </div>
@endsection
