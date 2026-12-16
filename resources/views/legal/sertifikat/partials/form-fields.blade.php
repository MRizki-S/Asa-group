@php
    $jenisLabels = \App\Models\LegalSertifikat::JENIS_LABELS;
    $statusSertifLabels = \App\Models\LegalSertifikat::STATUS_SERTIF_LABELS;
    $penjualanLabels = \App\Models\LegalSertifikat::PENJUALAN_LABELS;
    $tebusLabels = \App\Models\LegalSertifikat::TEBUS_LABELS;
    $pengambilanLabels = \App\Models\LegalSertifikat::PENGAMBILAN_LABELS;
@endphp

<div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
    <div>
        <label class="mb-1 block text-xs font-semibold text-gray-700 dark:text-gray-300">
            Perumahan <span class="text-rose-500">*</span>
        </label>
        <select name="ubs_id" x-model="form.ubs_id" required
            class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-800 outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 dark:border-gray-700 dark:bg-gray-800 dark:text-white">
            <option value="">-- Pilih Perumahan --</option>
            @foreach ($perumahanList as $ubs)
                <option value="{{ $ubs->id }}">{{ $ubs->nama_ubs }} ({{ $ubs->kode_ubs }})</option>
            @endforeach
        </select>
    </div>

    <div>
        <label class="mb-1 block text-xs font-semibold text-gray-700 dark:text-gray-300">
            Jenis Sertifikat <span class="text-rose-500">*</span>
        </label>
        <select name="jenis_sertifikat" x-model="form.jenis_sertifikat" required
            class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-800 outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 dark:border-gray-700 dark:bg-gray-800 dark:text-white">
            @foreach ($jenisLabels as $key => $label)
                <option value="{{ $key }}">{{ $label }}</option>
            @endforeach
        </select>
    </div>

    <div>
        <label class="mb-1 block text-xs font-semibold text-gray-700 dark:text-gray-300">
            Blok / Nama Sertifikat <span class="text-rose-500">*</span>
        </label>
        <input type="text" name="nama_sertifikat" x-model="form.nama_sertifikat" required
            placeholder="Contoh: G-01, G-01 (2), Fasum Jalan"
            class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-800 outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 dark:border-gray-700 dark:bg-gray-800 dark:text-white">
    </div>

    <div>
        <label class="mb-1 block text-xs font-semibold text-gray-700 dark:text-gray-300">
            Nomor HGB / NIBEL
        </label>
        <input type="text" name="nomor_hgb_nibel" x-model="form.nomor_hgb_nibel"
            placeholder="Contoh: SHGB No. 1842"
            class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-800 outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 dark:border-gray-700 dark:bg-gray-800 dark:text-white">
    </div>

    <div>
        <label class="mb-1 block text-xs font-semibold text-gray-700 dark:text-gray-300">
            Luas Bidang
        </label>
        <input type="text" name="luas_bidang" x-model="form.luas_bidang"
            placeholder="Contoh: 72 m2"
            class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-800 outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 dark:border-gray-700 dark:bg-gray-800 dark:text-white">
    </div>

    <div>
        <label class="mb-1 block text-xs font-semibold text-gray-700 dark:text-gray-300">
            Status Penjualan <span class="font-normal text-gray-400">(Opsional)</span>
        </label>
        <select name="status_penjualan" x-model="form.status_penjualan"
            class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-800 outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 dark:border-gray-700 dark:bg-gray-800 dark:text-white">
            <option value="">-- Kosong / Belum Dipilih --</option>
            @foreach ($penjualanLabels as $key => $label)
                <option value="{{ $key }}">{{ $label }}</option>
            @endforeach
        </select>
    </div>

    <div>
        <label class="mb-1 block text-xs font-semibold text-gray-700 dark:text-gray-300">
            Status Sertip <span class="text-rose-500">*</span>
        </label>
        <select name="status_sertif" x-model="form.status_sertif" @change="onStatusSertifChange()" required
            class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-800 outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 dark:border-gray-700 dark:bg-gray-800 dark:text-white">
            @foreach ($statusSertifLabels as $key => $label)
                <option value="{{ $key }}">{{ $label }}</option>
            @endforeach
        </select>
    </div>

    {{-- Dynamic Status Tebus / Status Pengambilan --}}
    <div>
        <template x-if="form.status_sertif === 'ready'">
            <div>
                <label class="mb-1 block text-xs font-semibold text-emerald-700 dark:text-emerald-400">
                    Status Pengambilan
                </label>
                <select name="status_pengambilan" x-model="form.status_pengambilan"
                    class="w-full rounded-lg border border-emerald-300 bg-emerald-50/40 px-3 py-2 text-sm text-gray-800 outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 dark:border-emerald-700 dark:bg-gray-800 dark:text-white">
                    <option value="">-- Pilih Status Pengambilan --</option>
                    @foreach ($pengambilanLabels as $key => $label)
                        <option value="{{ $key }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>
        </template>

        <template x-if="form.status_sertif === 'agunan' || form.status_sertif === 'proses_bpn'">
            <div>
                <label class="mb-1 block text-xs font-semibold text-amber-700 dark:text-amber-400">
                    Status Tebus
                    <span x-show="form.status_sertif === 'proses_bpn'" class="font-normal text-gray-400">(Opsional)</span>
                </label>
                <select name="status_tebus" x-model="form.status_tebus"
                    class="w-full rounded-lg border border-amber-300 bg-amber-50/40 px-3 py-2 text-sm text-gray-800 outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 dark:border-amber-700 dark:bg-gray-800 dark:text-white">
                    <option value="">-- Kosong / Belum Dipilih --</option>
                    @foreach ($tebusLabels as $key => $label)
                        <option value="{{ $key }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>
        </template>

        <template x-if="form.status_sertif === 'belum_proses_bpn'">
            <div>
                <label class="mb-1 block text-xs font-semibold text-gray-500 dark:text-gray-400">
                    Status Tebus / Pengambilan
                </label>
                <div class="rounded-lg border border-dashed border-gray-300 bg-gray-50 px-3 py-2 text-xs text-gray-500 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-400">
                    Kosong untuk status Belum Proses BPN
                </div>
            </div>
        </template>
    </div>

    <div class="sm:col-span-2">
        <label class="mb-1 block text-xs font-semibold text-gray-700 dark:text-gray-300">
            Keterangan <span class="font-normal text-gray-400">(Opsional)</span>
        </label>
        <textarea name="keterangan" x-model="form.keterangan" rows="3"
            placeholder="Contoh: BPR WILIS, Brangkas Resmi (Owner), atau catatan alur"
            class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-800 outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 dark:border-gray-700 dark:bg-gray-800 dark:text-white"></textarea>
    </div>
</div>
