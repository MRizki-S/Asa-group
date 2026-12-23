@extends('layouts.app')

@section('pageActive', 'Master-KPI')

@section('content')
    <div class="mx-auto max-w-[--breakpoint-2xl] p-4 md:p-6">
        <div x-data="{ pageName: 'Edit Master KPI' }">
            @include('partials.breadcrumb')
        </div>

        <form action="{{ route('kpi.komponen.update', $komponen->id) }}" method="POST"
            x-data="{
                submitting: false,
                showModalPanduan: false,
                activeTabPanduan: 'proporsional',
                tipePerhitungan: '{{ old('tipe_perhitungan', $komponen->tipe_perhitungan) }}',
                isTargetNolSempurna: {{ old('is_target_nol_sempurna', $komponen->is_target_nol_sempurna) ? 'true' : 'false' }}
            }"
            @submit="if(submitting) { $event.preventDefault(); return; }; submitting = true">
            @csrf
            @method('PUT')
            <div class="grid grid-cols-1 gap-6">

                {{-- Informasi Komponen --}}
                <div class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03]">
                    <h3 class="mb-5 text-lg font-semibold text-gray-800 dark:text-white/90">Informasi Komponen</h3>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="mb-2.5 block text-sm font-medium text-gray-800 dark:text-white/90">Role</label>
                            <select name="role_id" id="selectRole" required
                                class="w-full rounded-lg border border-gray-300 bg-white dark:bg-gray-900 py-2 px-3 outline-none focus:border-blue-600 dark:border-gray-700 text-gray-700 dark:text-white/80 transition">
                                @foreach ($allRoles as $role)
                                    <option value="{{ $role->id }}"
                                        {{ old('role_id', $komponen->role_id) == $role->id ? 'selected' : '' }}
                                        class="bg-white dark:bg-gray-900 text-gray-700 dark:text-white">
                                        {{ $role->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="mb-2.5 block text-sm font-medium text-gray-800 dark:text-white/90">Nama
                                Komponen</label>
                            <input type="text" name="nama_komponen"
                                value="{{ old('nama_komponen', $komponen->nama_komponen) }}"
                                class="w-full rounded-lg border border-gray-300 bg-white dark:bg-gray-900 py-2 px-3 outline-none focus:border-blue-600 dark:border-gray-700 text-gray-700 dark:text-white/80 transition">
                        </div>

                        <div>
                            <div class="flex items-center justify-between mb-2.5">
                                <label class="block text-sm font-medium text-gray-800 dark:text-white/90">Tipe Perhitungan</label>
                                <button type="button" @click="showModalPanduan = true"
                                    class="inline-flex items-center gap-1 text-xs font-semibold text-blue-600 hover:text-blue-700 dark:text-blue-400 dark:hover:text-blue-300 transition">
                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                    Panduan Rumus
                                </button>
                            </div>
                            <select name="tipe_perhitungan" x-model="tipePerhitungan"
                                class="w-full rounded-lg border border-gray-300 bg-white dark:bg-gray-900 py-2 px-3 outline-none focus:border-blue-600 dark:border-gray-700 text-gray-700 dark:text-white/80 transition">
                                @foreach ($tipePerhitungan as $tipe)
                                    <option value="{{ $tipe }}"
                                        {{ old('tipe_perhitungan', $komponen->tipe_perhitungan) == $tipe ? 'selected' : '' }}
                                        class="bg-white dark:bg-gray-900 text-gray-700 dark:text-white">
                                        {{ str_replace('_', ' ', $tipe) }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="flex items-center mt-8">
                            <label class="relative inline-flex items-center cursor-pointer">
                                <input type="checkbox" name="is_active" value="1" class="sr-only peer"
                                    {{ $komponen->is_active ? 'checked' : '' }}>
                                <div
                                    class="w-11 h-6 bg-gray-200 peer-focus:outline-none rounded-full peer dark:bg-gray-700 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all dark:border-gray-600 peer-checked:bg-blue-600">
                                </div>
                                <span class="ml-3 text-sm font-medium text-gray-800 dark:text-white/90">Status Aktif</span>
                            </label>
                        </div>
                    </div>

                    {{-- Opsi Nihil Kejadian = 100% (Khusus PROPORSIONAL) --}}
                    <div x-show="tipePerhitungan === 'PROPORSIONAL'" x-cloak
                        class="mt-5 p-4 rounded-xl bg-blue-50/70 dark:bg-blue-950/30 border border-blue-200 dark:border-blue-900/50">
                        <label class="inline-flex items-start gap-3 cursor-pointer select-none">
                            <input type="checkbox" name="is_target_nol_sempurna" value="1"
                                x-model="isTargetNolSempurna"
                                class="mt-0.5 rounded border-blue-300 text-blue-600 focus:ring-blue-500 w-4 h-4">
                            <div>
                                <span class="block text-sm font-semibold text-blue-900 dark:text-blue-200">
                                    Nihil Kejadian = 100% (Jika Target 0 &amp; Realisasi 0, nilai otomatis 100%)
                                </span>
                                <span class="block text-xs text-blue-700/80 dark:text-blue-300/80 mt-0.5">
                                    Aktifkan untuk komponen insidental seperti <em>"Pembelian material di luar rencana yang seizin Pengawas / PM"</em>. Jika terjadi &gt; 0 namun realisasi 0 (misal 2 | 0), nilai tetap 0%. Label kolom dapat disesuaikan manual di bawah ini (misalnya <strong>Terjadi | Terlapor</strong>).
                                </span>
                            </div>
                        </label>
                    </div>

                    <hr class="my-6 border-gray-200 dark:border-gray-700">

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div>
                            <label class="mb-2.5 block text-sm font-medium text-gray-500 dark:text-gray-400">Label
                                Total</label>
                            <input type="text" name="label_total"
                                value="{{ old('label_total', $komponen->label_total) }}"
                                class="w-full rounded-lg border border-gray-300 bg-white dark:bg-gray-900 py-2.5 px-4 outline-none focus:border-blue-600 dark:border-gray-700 text-gray-700 dark:text-white/80 transition">
                        </div>
                        <div>
                            <label class="mb-2.5 block text-sm font-medium text-green-600 dark:text-green-500">Label
                                Tercapai</label>
                            <input type="text" name="label_tercapai"
                                value="{{ old('label_tercapai', $komponen->label_tercapai) }}"
                                class="w-full rounded-lg border border-gray-300 bg-white dark:bg-gray-900 py-2.5 px-4 outline-none focus:border-green-600 dark:border-gray-700 text-gray-700 dark:text-white/80 transition">
                        </div>
                        <div>
                            <label class="mb-2.5 block text-sm font-medium text-red-600 dark:text-red-500">Label Tidak
                                Tercapai</label>
                            <input type="text" name="label_tidak_tercapai"
                                value="{{ old('label_tidak_tercapai', $komponen->label_tidak_tercapai) }}"
                                class="w-full rounded-lg border border-gray-300 bg-white dark:bg-gray-900 py-2.5 px-4 outline-none focus:border-red-600 dark:border-gray-700 text-gray-700 dark:text-white/80 transition">
                        </div>
                    </div>
                </div>

                {{-- Daftar Task --}}
                <div class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03]">
                    <div class="mb-4 flex items-center justify-between">
                        <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">Daftar Task KPI</h3>
                        <button type="button" id="add-task-btn"
                            class="px-4 py-2 text-sm font-medium text-blue-600 border border-blue-600 rounded-lg hover:bg-blue-50 dark:border-blue-500/50 dark:text-blue-500 dark:hover:bg-blue-500/10 transition">
                            + Tambah Baris Task
                        </button>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse" id="task-table">
                            <thead>
                                <tr class="border-b border-gray-200 dark:border-gray-700 text-gray-500 dark:text-gray-400">
                                    <th class="py-3 px-4 font-medium text-sm w-16">No</th>
                                    <th class="py-3 px-4 font-medium text-sm">Nama Task</th>
                                    <th class="py-3 px-4 font-medium text-sm w-20 text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody id="task-container">
                                @foreach ($komponen->tasks as $index => $task)
                                    <tr
                                        class="task-row border-b border-gray-100 dark:border-gray-800 transition hover:bg-gray-50/50 dark:hover:bg-white/[0.01]">
                                        <td class="py-4 px-4 text-sm text-gray-500 dark:text-gray-400 row-number">
                                            {{ $index + 1 }}</td>
                                        <td class="py-2 px-2">
                                            <input type="text" name="tasks[]" value="{{ $task->nama_task }}" required
                                                placeholder="Masukkan deskripsi task..."
                                                class="w-full border-b border-transparent focus:border-blue-500 focus:ring-0 bg-gray-100/50 dark:bg-transparent text-sm text-gray-800 dark:text-white/80 placeholder-gray-400 dark:placeholder-gray-500 py-2 px-3 rounded-md transition-all">
                                        </td>
                                        <td class="py-4 px-4 text-center">
                                            <button type="button"
                                                class="remove-task-btn text-gray-400 hover:text-red-600 dark:text-gray-600 dark:hover:text-red-500 transition">
                                                <svg class="w-5 h-5" fill="none" stroke="currentColor"
                                                    viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                        d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                                </svg>
                                            </button>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="flex flex-col-reverse md:flex-row justify-end gap-3 mt-4">
                    <a href="{{ route('kpi.komponen.index') }}"
                        class="px-6 py-2 w-full md:w-fit text-sm text-center font-medium text-gray-700 bg-gray-100 rounded-lg hover:bg-gray-200 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700 transition">
                        Batal
                    </a>
                    <button type="submit" :disabled="submitting" :class="submitting ? 'opacity-50 cursor-not-allowed' : ''"
                        class="px-6 py-2 w-full md:w-fit text-sm text-center font-medium text-white bg-blue-600 rounded-lg hover:bg-blue-700">
                        <span x-text="submitting ? 'Memproses...' : 'Perbarui Master KPI'"></span>
                    </button>
                </div>
            </div>

            {{-- Include Modal Panduan Rumus --}}
            @include('kpi.partials.modal-panduan-rumus')
        </form>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const taskContainer = document.getElementById('task-container');
            const addTaskBtn = document.getElementById('add-task-btn');

            function updateRowNumbers() {
                document.querySelectorAll('.row-number').forEach((td, index) => {
                    td.innerText = index + 1;
                });
            }

            addTaskBtn.addEventListener('click', function() {
                const newRow = `
                <tr class="task-row border-b border-gray-100 dark:border-gray-800 transition hover:bg-gray-50/50 dark:hover:bg-white/[0.01]">
                    <td class="py-4 px-4 text-sm text-gray-500 dark:text-gray-400 row-number"></td>
                    <td class="py-2 px-2">
                        <input type="text" name="tasks[]" required placeholder="Masukkan deskripsi task..."
                            class="w-full border-b border-transparent focus:border-blue-500 focus:ring-0 bg-gray-100/50 dark:bg-transparent text-sm text-gray-800 dark:text-white/80 placeholder-gray-400 dark:placeholder-gray-500 py-2 px-3 rounded-md transition-all">
                    </td>
                    <td class="py-4 px-4 text-center">
                        <button type="button" class="remove-task-btn text-gray-400 hover:text-red-600 dark:text-gray-600 dark:hover:text-red-500 transition">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg>
                        </button>
                    </td>
                </tr>`;
                taskContainer.insertAdjacentHTML('beforeend', newRow);
                updateRowNumbers();
            });

            taskContainer.addEventListener('click', function(e) {
                if (e.target.closest('.remove-task-btn')) {
                    const rows = document.querySelectorAll('.task-row');
                    if (rows.length > 1) {
                        e.target.closest('.task-row').remove();
                        updateRowNumbers();
                    } else {
                        alert('Minimal harus ada 1 task.');
                    }
                }
            });
        });

        $(document).ready(function() {
            $('#selectRole').select2({
                placeholder: "Pilih Role",
                theme: 'bootstrap4',
                allowClear: true,
                width: '100%'
            });
        });
    </script>
@endsection
