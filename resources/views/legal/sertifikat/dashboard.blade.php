@extends('layouts.app')

@section('pageActive', 'Legal-Sertifikat')

@section('content')
    @php
        $selectedUbs = $perumahanList->firstWhere('id', (int) $ubsId);
        $backUrl = route('legal.sertifikat.index', [
            'ubs_id' => $ubsId,
        ]);

        $sections = [
            [
                'title' => 'Proporsi Status Sertipikat',
                'subtitle' => 'Perbandingan unit berstatus Ready & Agunan',
                'col_label' => 'Status Sertipikat',
                'total_label' => 'Total Terdata',
                'chart_id' => 'chartStatusSertifikat',
                'badge_class' => 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800',
                'accent_bar' => 'bg-emerald-600',
                'bar_class' => 'bg-emerald-600',
                'data' => $rekapStatusSertif,
            ],
            [
                'title' => 'Rekap Status Penjualan',
                'subtitle' => 'Distribusi unit terjual & belum terjual',
                'col_label' => 'Status Penjualan',
                'total_label' => 'Total Unit',
                'chart_id' => 'chartStatusPenjualan',
                'badge_class' => 'bg-blue-50 text-blue-700 border-blue-200 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-800',
                'accent_bar' => 'bg-blue-600',
                'bar_class' => 'bg-blue-600',
                'data' => $rekapPenjualan,
            ],
            [
                'title' => 'Rekap Status Tebus',
                'subtitle' => 'Progres penebusan sertifikat agunan',
                'col_label' => 'Status Tebus',
                'total_label' => 'Total Unit',
                'chart_id' => 'chartStatusTebus',
                'badge_class' => 'bg-red-50 text-red-700 border-red-200 dark:bg-red-950/40 dark:text-red-300 dark:border-red-800',
                'accent_bar' => 'bg-red-600',
                'bar_class' => 'bg-red-600',
                'data' => $rekapTebus,
            ],
        ];
    @endphp

    <div class="w-full max-w-full space-y-6" x-init="sidebarToggle = true">
        {{-- Header & Filter Card --}}
        <div class="rounded-2xl border border-gray-200/80 bg-white px-5 py-4 shadow-sm dark:border-gray-800 dark:bg-white/[0.03]">
            <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                <div class="flex flex-wrap items-center gap-3">
                    <a href="{{ $backUrl }}"
                        class="inline-flex items-center gap-1.5 rounded-xl border border-gray-200 bg-gray-50 px-3.5 py-2 text-xs font-semibold text-gray-700 transition hover:bg-gray-100 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200 dark:hover:bg-gray-700">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" />
                        </svg>
                        Kembali
                    </a>

                    <div>
                        <h1 class="text-lg font-bold tracking-tight text-gray-900 sm:text-xl dark:text-white">
                            Rekapitulasi Posisi Sertifikat, Penjualan &amp; Status Tebus
                        </h1>
                        <div class="mt-1 flex flex-wrap items-center gap-2 text-xs text-gray-500 dark:text-gray-400">
                            <span class="inline-flex items-center gap-1.5 rounded-md bg-emerald-50 px-2 py-0.5 font-semibold text-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-300">
                                <span class="h-1.5 w-1.5 rounded-full bg-emerald-600"></span>
                                {{ $selectedUbs?->nama_ubs ?? '-' }} ({{ $selectedUbs?->kode_ubs ?? '-' }})
                            </span>
                            <span>•</span>
                            <span>
                                {{ $jenisFilter === 'blok' ? 'Menampilkan Sertifikat Unit (Blok)' : 'Menampilkan Semua Jenis (Blok & Lain-lain)' }}
                            </span>
                        </div>
                    </div>
                </div>

                <form method="GET" action="{{ route('legal.sertifikat.dashboard') }}" class="flex flex-wrap items-center gap-2.5">
                    <div>
                        <label class="mb-1 block text-[10px] font-semibold uppercase tracking-wider text-gray-400">Perumahan</label>
                        <select name="ubs_id" onchange="this.form.submit()"
                            class="min-w-[220px] rounded-xl border border-gray-200 bg-gray-50 py-2 pr-9 pl-3.5 text-xs font-semibold text-gray-800 outline-none transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                            @foreach ($perumahanList as $ubs)
                                <option value="{{ $ubs->id }}" {{ (string) $ubsId === (string) $ubs->id ? 'selected' : '' }}>
                                    {{ $ubs->nama_ubs }} ({{ $ubs->kode_ubs }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="mb-1 block text-[10px] font-semibold uppercase tracking-wider text-gray-400">Jenis Sertifikat</label>
                        <select name="jenis_sertifikat" onchange="this.form.submit()"
                            class="min-w-[165px] rounded-xl border border-gray-200 bg-gray-50 py-2 pr-9 pl-3.5 text-xs font-semibold text-gray-800 outline-none transition focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                            <option value="blok" {{ $jenisFilter === 'blok' ? 'selected' : '' }}>Unit (Blok)</option>
                            <option value="semua" {{ $jenisFilter === 'semua' ? 'selected' : '' }}>Semua Jenis</option>
                        </select>
                    </div>
                </form>
            </div>
        </div>

        {{-- 3 Panel Terpadu: 1 Warna Tema per Card (Hijau, Biru, Merah) --}}
        <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
            @foreach ($sections as $section)
                @php
                    $rekap = $section['data'];
                @endphp
                <div class="flex flex-col overflow-hidden rounded-2xl border border-gray-200/90 bg-white shadow-sm dark:border-gray-800 dark:bg-white/[0.03]">
                    <div class="h-1 w-full {{ $section['accent_bar'] }}"></div>

                    {{-- Panel Header --}}
                    <div class="flex items-start justify-between gap-3 border-b border-gray-100 px-5 py-4 dark:border-gray-800">
                        <div>
                            <h2 class="text-base font-bold text-gray-900 dark:text-white">
                                {{ $section['title'] }}
                            </h2>
                            <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                                {{ $section['subtitle'] }}
                            </p>
                        </div>
                        <span class="shrink-0 rounded-full border px-2.5 py-1 text-xs font-bold {{ $section['badge_class'] }}">
                            {{ number_format($rekap['total']) }} Unit
                        </span>
                    </div>

                    {{-- Tabel Rekapitulasi --}}
                    <div class="px-5 pt-4">
                        <div class="overflow-hidden rounded-xl border border-gray-100 dark:border-gray-800">
                            <table class="min-w-full divide-y divide-gray-100 text-sm dark:divide-gray-800">
                                <thead class="bg-slate-50 dark:bg-gray-800/70">
                                    <tr>
                                        <th class="px-3.5 py-2.5 text-left text-[11px] font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                                            {{ $section['col_label'] }}
                                        </th>
                                        <th class="px-3 py-2.5 text-right text-[11px] font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                                            Jumlah Unit
                                        </th>
                                        <th class="px-3.5 py-2.5 text-right text-[11px] font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                                            Persentase
                                        </th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100 bg-white dark:divide-gray-800 dark:bg-transparent">
                                    @foreach ($rekap['rows'] as $row)
                                        <tr class="transition hover:bg-slate-50/80 dark:hover:bg-white/[0.02]">
                                            <td class="px-3.5 py-2.5">
                                                <div class="flex items-center gap-2">
                                                    <span class="h-2 w-2 shrink-0 rounded-full" style="background-color: {{ $row['color'] }}"></span>
                                                    <span class="text-xs font-semibold text-gray-800 dark:text-gray-200">{{ $row['label'] }}</span>
                                                </div>
                                                <div class="mt-1.5 h-1.5 w-full overflow-hidden rounded-full bg-gray-100 dark:bg-gray-800">
                                                    <div class="h-full rounded-full transition-all duration-500 {{ $section['bar_class'] }}"
                                                        style="width: {{ min(100, $row['percent']) }}%"></div>
                                                </div>
                                            </td>
                                            <td class="whitespace-nowrap px-3 py-2.5 text-right text-sm font-bold text-gray-900 dark:text-white">
                                                {{ number_format($row['count']) }}
                                            </td>
                                            <td class="whitespace-nowrap px-3.5 py-2.5 text-right">
                                                <span class="inline-flex rounded-md bg-slate-100 px-2 py-0.5 text-xs font-semibold text-slate-700 dark:bg-gray-800 dark:text-gray-300">
                                                    {{ $row['percent_label'] }}
                                                </span>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                                <tfoot class="border-t border-gray-200 bg-slate-50/90 dark:border-gray-700 dark:bg-gray-800/50">
                                    <tr>
                                        <td class="px-3.5 py-2.5 text-xs font-bold uppercase tracking-wide text-gray-700 dark:text-gray-200">
                                            {{ $section['total_label'] }}
                                        </td>
                                        <td class="px-3 py-2.5 text-right text-sm font-extrabold text-gray-900 dark:text-white">
                                            {{ number_format($rekap['total']) }}
                                        </td>
                                        <td class="px-3.5 py-2.5 text-right text-xs font-bold text-gray-800 dark:text-gray-200">
                                            {{ $rekap['total_percent_label'] }}
                                        </td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>

                    {{-- Chart Visual --}}
                    <div class="mt-auto px-4 pt-3 pb-4">
                        <div id="{{ $section['chart_id'] }}" class="min-h-[270px]"></div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const statusSertifData = @json($rekapStatusSertif);
            const penjualanData = @json($rekapPenjualan);
            const tebusData = @json($rekapTebus);

            const isDark = document.documentElement.classList.contains('dark');
            const labelColor = isDark ? '#cbd5e1' : '#475569';
            const gridColor = isDark ? '#1f2937' : '#f1f5f9';
            const strokeColor = isDark ? '#111827' : '#ffffff';

            if (typeof window.ApexCharts === 'undefined') {
                return;
            }

            // 1. Pie Chart: Proporsi Status Sertipikat (Hijau)
            const elPie = document.querySelector('#chartStatusSertifikat');
            if (elPie) {
                if (statusSertifData.total > 0) {
                    new window.ApexCharts(elPie, {
                        chart: {
                            type: 'pie',
                            height: 270,
                            fontFamily: 'Outfit, sans-serif'
                        },
                        series: statusSertifData.rows.map(r => r.count),
                        labels: statusSertifData.rows.map(r => r.label),
                        colors: statusSertifData.rows.map(r => r.color),
                        stroke: {
                            width: 2,
                            colors: [strokeColor]
                        },
                        legend: {
                            position: 'bottom',
                            fontSize: '12px',
                            labels: {
                                colors: labelColor
                            },
                            markers: {
                                size: 7
                            }
                        },
                        dataLabels: {
                            enabled: true,
                            style: {
                                fontSize: '12px',
                                fontWeight: 700
                            },
                            dropShadow: {
                                enabled: false
                            },
                            formatter: function(val) {
                                return val.toFixed(1).replace('.', ',') + '%';
                            }
                        },
                        tooltip: {
                            y: {
                                formatter: function(val) {
                                    const pct = statusSertifData.total > 0
                                        ? ((val / statusSertifData.total) * 100).toFixed(1).replace('.', ',')
                                        : '0,0';
                                    return val + ' unit (' + pct + '%)';
                                }
                            }
                        }
                    }).render();
                } else {
                    elPie.innerHTML = '<div class="flex h-[250px] items-center justify-center text-xs text-gray-400">Belum ada data Ready atau Agunan.</div>';
                }
            }

            // Helper untuk Bar Chart (1 warna solid per card)
            const renderBarChart = (selector, dataset, barColor) => {
                const el = document.querySelector(selector);
                if (!el) return;

                new window.ApexCharts(el, {
                    chart: {
                        type: 'bar',
                        height: 270,
                        fontFamily: 'Outfit, sans-serif',
                        toolbar: {
                            show: false
                        }
                    },
                    series: [{
                        name: 'Jumlah Unit',
                        data: dataset.rows.map(r => r.count)
                    }],
                    colors: [barColor],
                    plotOptions: {
                        bar: {
                            horizontal: false,
                            columnWidth: '48%',
                            borderRadius: 6,
                            borderRadiusApplication: 'end',
                            dataLabels: {
                                position: 'top'
                            }
                        }
                    },
                    legend: {
                        show: false
                    },
                    dataLabels: {
                        enabled: true,
                        offsetY: -18,
                        style: {
                            fontSize: '11px',
                            fontWeight: 700,
                            colors: [labelColor]
                        }
                    },
                    xaxis: {
                        categories: dataset.rows.map(r => r.label),
                        labels: {
                            trim: false,
                            rotate: -12,
                            style: {
                                colors: labelColor,
                                fontSize: '11px',
                                fontWeight: 500
                            }
                        },
                        axisBorder: {
                            show: false
                        },
                        axisTicks: {
                            show: false
                        }
                    },
                    yaxis: {
                        min: 0,
                        forceNiceScale: true,
                        title: {
                            text: 'Jumlah Unit',
                            style: {
                                color: labelColor,
                                fontSize: '11px',
                                fontWeight: 600
                            }
                        },
                        labels: {
                            formatter: function(val) {
                                return Math.round(val);
                            },
                            style: {
                                colors: labelColor,
                                fontSize: '11px'
                            }
                        }
                    },
                    grid: {
                        borderColor: gridColor,
                        strokeDashArray: 4,
                        yaxis: {
                            lines: {
                                show: true
                            }
                        }
                    },
                    tooltip: {
                        y: {
                            formatter: function(val) {
                                const pct = dataset.total > 0
                                    ? ((val / dataset.total) * 100).toFixed(1).replace('.', ',')
                                    : '0,0';
                                return val + ' unit (' + pct + '%)';
                            }
                        }
                    }
                }).render();
            };

            // 2. Bar Chart: Rekap Status Penjualan (Biru)
            renderBarChart('#chartStatusPenjualan', penjualanData, '#2563eb');

            // 3. Bar Chart: Rekap Status Tebus (Merah)
            renderBarChart('#chartStatusTebus', tebusData, '#dc2626');
        });
    </script>
@endpush
