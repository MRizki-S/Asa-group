@extends('layouts.app')

@section('pageActive', 'Legal-Sertifikat')

@section('content')
    @php
        $statusSertifBadge = [
            'agunan' => 'bg-amber-100 text-amber-800 border-amber-200 dark:bg-amber-900/30 dark:text-amber-300 dark:border-amber-700',
            'ready' => 'bg-emerald-100 text-emerald-800 border-emerald-200 dark:bg-emerald-900/30 dark:text-emerald-300 dark:border-emerald-700',
            'proses_bpn' => 'bg-sky-100 text-sky-800 border-sky-200 dark:bg-sky-900/30 dark:text-sky-300 dark:border-sky-700',
            'belum_proses_bpn' => 'bg-gray-100 text-gray-700 border-gray-200 dark:bg-gray-800 dark:text-gray-300 dark:border-gray-700',
            'deleted' => 'bg-rose-100 text-rose-800 border-rose-200 dark:bg-rose-900/30 dark:text-rose-300 dark:border-rose-700',
        ];

        $aksiBadge = [
            'create' => 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300',
            'import' => 'bg-indigo-100 text-indigo-800 dark:bg-indigo-900/40 dark:text-indigo-300',
            'update' => 'bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300',
            'order_update' => 'bg-sky-100 text-sky-800 dark:bg-sky-900/40 dark:text-sky-300',
            'archive' => 'bg-slate-200 text-slate-800 dark:bg-slate-800 dark:text-slate-300',
            'unarchive' => 'bg-teal-100 text-teal-800 dark:bg-teal-900/40 dark:text-teal-300',
            'delete' => 'bg-rose-100 text-rose-800 dark:bg-rose-900/40 dark:text-rose-300',
        ];

        $formatFieldValue = function (string $field, $value) use ($ubsMap) {
            if ($value === null || $value === '') {
                return '-';
            }

            return match ($field) {
                'ubs_id' => $ubsMap[$value] ?? (string) $value,
                'jenis_sertifikat' => \App\Models\LegalSertifikat::JENIS_LABELS[$value] ?? (string) $value,
                'status_sertif' => \App\Models\LegalSertifikat::STATUS_SERTIF_LABELS[$value] ?? (string) $value,
                'status_penjualan' => \App\Models\LegalSertifikat::PENJUALAN_LABELS[$value] ?? (string) $value,
                'status_tebus' => \App\Models\LegalSertifikat::TEBUS_LABELS[$value] ?? (string) $value,
                'status_pengambilan' => \App\Models\LegalSertifikat::PENGAMBILAN_LABELS[$value] ?? (string) $value,
                default => (string) $value,
            };
        };

        $backUrl = $sertifikat->trashed() && ! $isKprMode
            ? route('legal.sertifikat.arsip')
            : ($sertifikat->isArchived() && ! $isKprMode
                ? route('legal.sertifikat.diarsipkan', ['ubs_id' => $sertifikat->ubs_id])
                : route('legal.sertifikat.index', array_filter(['mode' => $isKprMode ? 'kpr' : null, 'ubs_id' => $sertifikat->ubs_id])));
    @endphp

    <div class="w-full max-w-full space-y-5" x-init="sidebarToggle = true">

        {{-- Top Bar --}}
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex flex-wrap items-center gap-3">
                <a href="{{ $backUrl }}"
                    class="inline-flex items-center gap-1.5 rounded-lg border border-gray-200 bg-white px-3.5 py-2 text-xs font-semibold text-gray-700 shadow-xs transition hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" />
                    </svg>
                    Kembali
                </a>

                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <h1 class="text-xl font-bold text-gray-900 dark:text-white">
                            Detail &amp; Riwayat Sertifikat: {{ $sertifikat->nama_sertifikat }}
                        </h1>
                        <span class="inline-flex items-center rounded-md bg-slate-100 px-2 py-0.5 text-xs font-semibold text-slate-700 dark:bg-slate-800 dark:text-slate-300">
                            {{ $sertifikat->ubs?->nama_ubs ?? '-' }}
                        </span>
                        <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium {{ $sertifikat->isBlok() ? 'bg-blue-50 text-blue-700 dark:bg-blue-900/30 dark:text-blue-300' : 'bg-purple-50 text-purple-700 dark:bg-purple-900/30 dark:text-purple-300' }}">
                            {{ $sertifikat->jenis_label }}
                        </span>
                    </div>
                    <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                        Jejak alur status dan histori perubahan data bersifat permanen (tidak dapat diubah atau dihapus).
                    </p>
                </div>
            </div>

            <div class="text-xs text-gray-500 dark:text-gray-400">
                Total Catatan Riwayat: <span class="font-bold text-gray-900 dark:text-white">{{ $histories->count() }}</span>
            </div>
        </div>

        {{-- Banner jika sudah di-soft-delete atau diarsipkan --}}
        @if ($sertifikat->trashed())
            <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800 dark:border-rose-900/50 dark:bg-rose-950/30 dark:text-rose-300">
                <strong>Catatan Terhapus:</strong> Data master sertifikat ini telah dihapus pada
                <strong>{{ $sertifikat->deleted_at?->format('d M Y H:i') }}</strong>, namun seluruh riwayat perubahan statusnya tetap tersimpan permanen.
            </div>
        @elseif ($sertifikat->isArchived())
            <div class="rounded-xl border border-slate-300 bg-slate-100 px-4 py-3 text-sm text-slate-800 dark:border-slate-700 dark:bg-slate-800/70 dark:text-slate-200">
                <strong>Status Diarsipkan:</strong> Sertifikat ini diarsipkan pada
                <strong>{{ $sertifikat->archived_at?->format('d M Y H:i') }}</strong>
                @if ($sertifikat->archivedBy)
                    oleh <strong>{{ $sertifikat->archivedBy->nama_lengkap }}</strong>
                @endif
                dan disembunyikan dari daftar aktif maupun simulasi KPR.
            </div>
        @endif

        {{-- Card 1: Posisi & Data Terbaru --}}
        <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-800 dark:bg-white/[0.03]">
            <div class="mb-4 flex items-center justify-between border-b border-gray-100 pb-3 dark:border-gray-800">
                <h2 class="text-sm font-bold uppercase tracking-wider text-emerald-900 dark:text-emerald-400">
                    Posisi &amp; Data Terbaru
                </h2>
                <span class="text-xs text-gray-500 dark:text-gray-400">
                    Update terakhir: {{ $sertifikat->updated_at?->format('d M Y H:i') ?? '-' }}
                    @if ($sertifikat->updatedBy)
                        oleh <strong class="text-gray-700 dark:text-gray-300">{{ $sertifikat->updatedBy->nama_lengkap }}</strong>
                    @endif
                </span>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <div>
                    <div class="text-xs text-gray-500 dark:text-gray-400">Perumahan</div>
                    <div class="mt-0.5 text-sm font-semibold text-gray-900 dark:text-white">
                        {{ $sertifikat->ubs?->nama_ubs ?? '-' }} ({{ $sertifikat->ubs?->kode_ubs ?? '-' }})
                    </div>
                </div>

                <div>
                    <div class="text-xs text-gray-500 dark:text-gray-400">Blok / Nama Sertifikat</div>
                    <div class="mt-0.5 text-sm font-semibold text-gray-900 dark:text-white">
                        {{ $sertifikat->nama_sertifikat }}
                    </div>
                </div>

                <div>
                    <div class="text-xs text-gray-500 dark:text-gray-400">Nomor HGB / NIBEL</div>
                    <div class="mt-0.5 text-sm font-semibold text-gray-900 dark:text-white">
                        {{ $sertifikat->nomor_hgb_nibel ?: '-' }}
                    </div>
                </div>

                <div>
                    <div class="text-xs text-gray-500 dark:text-gray-400">Luas Bidang</div>
                    <div class="mt-0.5 text-sm font-semibold text-gray-900 dark:text-white">
                        {{ $sertifikat->luas_bidang ?: '-' }}
                    </div>
                </div>

                <div>
                    <div class="text-xs text-gray-500 dark:text-gray-400">Status Sertip</div>
                    <div class="mt-1">
                        <span class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-semibold {{ $statusSertifBadge[$sertifikat->status_sertif] ?? 'bg-gray-100 text-gray-700' }}">
                            {{ $sertifikat->status_sertif_label }}
                        </span>
                    </div>
                </div>

                <div>
                    <div class="text-xs text-gray-500 dark:text-gray-400">Status Tebus / Pengambilan</div>
                    <div class="mt-1 text-sm font-semibold text-gray-900 dark:text-white">
                        {{ $sertifikat->status_tebus_ambil_label ?: '-' }}
                    </div>
                </div>

                <div>
                    <div class="text-xs text-gray-500 dark:text-gray-400">Status Penjualan</div>
                    <div class="mt-0.5 text-sm font-semibold text-gray-900 dark:text-white">
                        {{ $sertifikat->status_penjualan_label ?: '-' }}
                    </div>
                </div>

                <div>
                    <div class="text-xs text-gray-500 dark:text-gray-400">Keterangan</div>
                    <div class="mt-0.5 text-sm text-gray-800 dark:text-gray-200">
                        {{ $sertifikat->keterangan ?: '-' }}
                    </div>
                </div>
            </div>
        </div>

        {{-- Card 2: Ringkasan Jejak Alur Status --}}
        <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-800 dark:bg-white/[0.03]">
            <h2 class="mb-3 text-sm font-bold uppercase tracking-wider text-emerald-900 dark:text-emerald-400">
                Ringkasan Alur Perpindahan Status
            </h2>

            @if (!empty($statusFlow))
                <div class="flex flex-wrap items-center gap-2">
                    @foreach ($statusFlow as $stepIndex => $step)
                        @if ($stepIndex > 0)
                            <svg class="h-4 w-4 shrink-0 text-gray-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" />
                            </svg>
                        @endif

                        <div class="rounded-xl border px-3 py-2 {{ $statusSertifBadge[$step['status_sertif']] ?? 'border-gray-200 bg-gray-50 text-gray-700' }}">
                            <div class="flex items-center gap-1.5 text-xs font-bold">
                                <span>{{ $stepIndex + 1 }}. {{ $step['status_sertif_label'] }}</span>
                                @if ($step['is_order'])
                                    <span class="rounded bg-white/70 px-1 py-0.5 text-[10px] font-semibold text-sky-700">Order KPR</span>
                                @endif
                            </div>
                            @if ($step['sub_status_label'])
                                <div class="mt-0.5 text-[11px] opacity-90">{{ $step['sub_status_label'] }}</div>
                            @endif
                            <div class="mt-0.5 text-[10px] opacity-75">{{ $step['tanggal'] }}</div>
                        </div>
                    @endforeach
                </div>
            @else
                <p class="text-xs text-gray-500">Belum ada jejak transisi status.</p>
            @endif
        </div>

        {{-- Card 3: Timeline Detail Riwayat Permanen --}}
        <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-800 dark:bg-white/[0.03]">
            <div class="mb-4 flex items-center justify-between border-b border-gray-100 pb-3 dark:border-gray-800">
                <h2 class="text-sm font-bold uppercase tracking-wider text-emerald-900 dark:text-emerald-400">
                    Log Riwayat Lengkap (Terbaru di Atas)
                </h2>
                <span class="text-xs text-gray-400">Permanen / Append-Only</span>
            </div>

            @if ($histories->isEmpty())
                <div class="py-8 text-center text-sm text-gray-500">Belum ada catatan riwayat untuk sertifikat ini.</div>
            @else
                <div class="space-y-4">
                    @foreach ($histories as $idx => $log)
                        @php
                            $stepNumber = $histories->count() - $idx;
                            $otherChanges = collect($log->changed_fields ?? [])->except([
                                'status_sertif',
                                'status_tebus',
                                'status_pengambilan',
                            ]);
                        @endphp

                        <div class="rounded-xl border border-gray-200 bg-gray-50/50 p-4 dark:border-gray-800 dark:bg-gray-900/40">
                            <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="inline-flex h-6 w-6 items-center justify-center rounded-full bg-emerald-800 text-xs font-bold text-white">
                                        {{ $stepNumber }}
                                    </span>
                                    <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $aksiBadge[$log->jenis_aksi] ?? 'bg-gray-100 text-gray-700' }}">
                                        {{ $log->jenis_aksi_label }}
                                    </span>
                                    @if ($log->order)
                                        <span class="inline-flex items-center rounded-md border border-sky-200 bg-sky-50 px-2 py-0.5 text-xs font-semibold text-sky-700 dark:border-sky-800 dark:bg-sky-900/30 dark:text-sky-300">
                                            Order: {{ $log->order->nomor_order }}
                                        </span>
                                    @endif
                                </div>

                                <div class="text-xs text-gray-500 dark:text-gray-400">
                                    <span>{{ $log->created_at?->format('d M Y, H:i:s') }}</span>
                                    <span class="mx-1">•</span>
                                    <span class="font-semibold text-gray-700 dark:text-gray-300">
                                        {{ $log->changedBy?->nama_lengkap ?? 'Sistem' }}
                                    </span>
                                </div>
                            </div>

                            {{-- Highlight Status Utama (Acuan Riwayat) --}}
                            <div class="mt-3 grid grid-cols-1 gap-2.5 sm:grid-cols-3">
                                <div class="rounded-lg border border-gray-200 bg-white px-3 py-2 dark:border-gray-700 dark:bg-gray-800">
                                    <div class="text-[11px] font-medium text-gray-500 dark:text-gray-400">Status Sertip</div>
                                    <div class="mt-0.5 text-xs font-semibold text-gray-900 dark:text-white">
                                        @if ($log->status_sertif_lama && $log->status_sertif_baru)
                                            @if ($log->status_sertif_lama !== $log->status_sertif_baru)
                                                <span class="text-gray-500 line-through">{{ $log->status_sertif_lama_label }}</span>
                                                <span class="mx-1 text-emerald-600">→</span>
                                                <span class="text-emerald-700 dark:text-emerald-400">{{ $log->status_sertif_baru_label }}</span>
                                            @else
                                                <span>{{ $log->status_sertif_baru_label }}</span>
                                            @endif
                                        @elseif ($log->status_sertif_baru)
                                            <span class="text-emerald-700 dark:text-emerald-400">{{ $log->status_sertif_baru_label }}</span>
                                        @elseif ($log->status_sertif_lama)
                                            <span class="text-rose-700 dark:text-rose-400">{{ $log->status_sertif_lama_label }} → Dihapus</span>
                                        @else
                                            -
                                        @endif
                                    </div>
                                </div>

                                <div class="rounded-lg border border-gray-200 bg-white px-3 py-2 dark:border-gray-700 dark:bg-gray-800">
                                    <div class="text-[11px] font-medium text-gray-500 dark:text-gray-400">Status Tebus</div>
                                    <div class="mt-0.5 text-xs font-semibold text-gray-900 dark:text-white">
                                        @if ($log->status_tebus_lama !== $log->status_tebus_baru)
                                            <span class="text-gray-500">{{ $log->status_tebus_lama_label ?: '-' }}</span>
                                            <span class="mx-1 text-amber-600">→</span>
                                            <span class="text-amber-700 dark:text-amber-400">{{ $log->status_tebus_baru_label ?: '-' }}</span>
                                        @else
                                            <span>{{ $log->status_tebus_baru_label ?: ($log->status_tebus_lama_label ?: '-') }}</span>
                                        @endif
                                    </div>
                                </div>

                                <div class="rounded-lg border border-gray-200 bg-white px-3 py-2 dark:border-gray-700 dark:bg-gray-800">
                                    <div class="text-[11px] font-medium text-gray-500 dark:text-gray-400">Status Pengambilan</div>
                                    <div class="mt-0.5 text-xs font-semibold text-gray-900 dark:text-white">
                                        @if ($log->status_pengambilan_lama !== $log->status_pengambilan_baru)
                                            <span class="text-gray-500">{{ $log->status_pengambilan_lama_label ?: '-' }}</span>
                                            <span class="mx-1 text-emerald-600">→</span>
                                            <span class="text-emerald-700 dark:text-emerald-400">{{ $log->status_pengambilan_baru_label ?: '-' }}</span>
                                        @else
                                            <span>{{ $log->status_pengambilan_baru_label ?: ($log->status_pengambilan_lama_label ?: '-') }}</span>
                                        @endif
                                    </div>
                                </div>
                            </div>

                            {{-- Perubahan Field Lainnya --}}
                            @if ($otherChanges->isNotEmpty())
                                <div class="mt-3 rounded-lg border border-amber-200/70 bg-amber-50/50 px-3 py-2 dark:border-amber-900/40 dark:bg-amber-950/20">
                                    <div class="mb-1 text-[11px] font-semibold text-amber-800 dark:text-amber-300">
                                        Perubahan Data Lainnya:
                                    </div>
                                    <ul class="space-y-0.5 text-xs text-gray-700 dark:text-gray-300">
                                        @foreach ($otherChanges as $field => $diff)
                                            <li>
                                                <span class="font-medium">{{ $fieldLabels[$field] ?? $field }}:</span>
                                                <span class="text-gray-500">{{ $formatFieldValue($field, $diff['old'] ?? null) }}</span>
                                                <span class="mx-1 text-amber-600">→</span>
                                                <span class="font-semibold text-gray-900 dark:text-white">{{ $formatFieldValue($field, $diff['new'] ?? null) }}</span>
                                            </li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endif

                            {{-- Snapshot Lengkap Saat Kejadian --}}
                            <div class="mt-3 flex flex-wrap gap-x-5 gap-y-1 border-t border-gray-200/80 pt-2.5 text-xs text-gray-600 dark:border-gray-800 dark:text-gray-400">
                                <span><strong>Blok/Nama:</strong> {{ $log->nama_sertifikat }}</span>
                                <span><strong>No. HGB/NIBEL:</strong> {{ $log->nomor_hgb_nibel ?: '-' }}</span>
                                <span><strong>Luas:</strong> {{ $log->luas_bidang ?: '-' }}</span>
                                <span><strong>Penjualan:</strong> {{ $log->status_penjualan_label ?: '-' }}</span>
                                <span><strong>Keterangan:</strong> {{ $log->keterangan ?: '-' }}</span>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
@endsection
