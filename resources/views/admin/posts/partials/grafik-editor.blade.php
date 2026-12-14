@php
    $initialGrafik = $post->grafik_data ?? null;
    $initialBadge = old('grafik_badge', $initialGrafik['badge'] ?? 'Grafik Pencapaian Kerja');
    $initialJudul = old('grafik_judul', $initialGrafik['judul'] ?? '');
    $initialTipe = old('grafik_tipe', $initialGrafik['tipe'] ?? 'bar');
    $initialSatuan = old('grafik_satuan', $initialGrafik['satuan'] ?? '%');
    $initialModeNilai = old('grafik_mode_nilai', $initialGrafik['mode_nilai'] ?? ($initialSatuan === '%' ? 'persen' : 'jumlah'));
    $initialSeri = (int) old('grafik_seri', $initialGrafik['seri'] ?? 2);
    $initialLabelIndikator = old('grafik_label_indikator', $initialGrafik['label_indikator'] ?? 'Indikator Program');
    $initialLabelTarget = old('grafik_label_target', $initialGrafik['label_target'] ?? 'Target');
    $initialLabelRealisasi = old('grafik_label_realisasi', $initialGrafik['label_realisasi'] ?? 'Realisasi');
    $initialItems = old('grafik_items', $initialGrafik['items'] ?? []);

    if (! is_array($initialItems)) {
        $initialItems = [];
    }
@endphp

<div x-data='{
        modeNilai: @json($initialModeNilai),
        seri: @json($initialSeri),
        satuan: @json($initialSatuan),
        labelTarget: @json($initialLabelTarget),
        labelRealisasi: @json($initialLabelRealisasi),
        items: @json(array_values($initialItems)),
        setMode(mode) {
            this.modeNilai = mode;
            if (mode === "persen") {
                this.satuan = "%";
            } else if (this.satuan === "%") {
                this.satuan = "Pasien";
            }
        },
        setSeri(count) {
            this.seri = Number(count);
            if (this.seri === 1 && (this.labelRealisasi === "Realisasi" || this.labelRealisasi === "")) {
                this.labelRealisasi = "Jumlah";
            } else if (this.seri === 2 && this.labelRealisasi === "Jumlah") {
                this.labelRealisasi = "Realisasi";
            }
        },
        addRow() {
            if (this.items.length < 12) {
                this.items.push({ label: "", target: "", realisasi: "" });
            }
        },
        removeRow(index) {
            this.items.splice(index, 1);
        }
     }'
     class="pt-4 mt-2 border-t border-emerald-100 space-y-3">
    <div class="flex items-center justify-between gap-2">
        <div>
            <p class="text-xs font-bold text-slate-800">Grafik &amp; Visualisasi Laporan (Opsional)</p>
            <p class="text-[11px] text-slate-500">Mendukung persentase (%) maupun jumlah angka/unit.</p>
        </div>
        <button type="button"
                @click="addRow()"
                class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-[#2E7D32] hover:bg-[#1B5E20] text-white text-[11px] font-semibold transition-colors">
            <span class="material-symbols-outlined text-[14px]">add</span>
            <span>Data</span>
        </button>
    </div>

    <!-- Nama Kategori Badge & Nama / Judul Grafik -->
    <div class="space-y-2">
        <div>
            <label for="grafik_badge" class="text-[11px] font-semibold text-slate-700 block mb-1">Label Kategori Grafik</label>
            <input type="text"
                   name="grafik_badge"
                   id="grafik_badge"
                   value="{{ $initialBadge }}"
                   placeholder="Misal: Grafik Pencapaian Kerja / Data Kunjungan"
                   maxlength="60"
                   class="w-full h-9 px-2.5 rounded-xl border-slate-200 text-xs focus:border-[#2E7D32] focus:ring-[#2E7D32]">
        </div>

        <div>
            <label for="grafik_judul" class="text-[11px] font-semibold text-slate-700 block mb-1">Nama / Judul Grafik</label>
            <input type="text"
                   name="grafik_judul"
                   id="grafik_judul"
                   value="{{ $initialJudul }}"
                   placeholder="Misal: Jumlah Pasien Posyandu / Capaian SPM"
                   maxlength="150"
                   class="w-full h-9 px-2.5 rounded-xl border-slate-200 text-xs focus:border-[#2E7D32] focus:ring-[#2E7D32]">
        </div>
    </div>

    <!-- Format Nilai (Persen vs Jumlah) & Mode Seri (1 atau 2 Kolom Angka) -->
    <div class="grid grid-cols-2 gap-2">
        <div>
            <label for="grafik_mode_nilai" class="text-[11px] font-semibold text-slate-700 block mb-1">Format Isi Nilai</label>
            <select name="grafik_mode_nilai"
                    id="grafik_mode_nilai"
                    x-model="modeNilai"
                    @change="setMode($event.target.value)"
                    class="w-full h-9 px-2.5 rounded-xl border-slate-200 text-xs focus:border-[#2E7D32] focus:ring-[#2E7D32]">
                <option value="persen">Persentase (%)</option>
                <option value="jumlah">Jumlah (Angka / Unit)</option>
            </select>
        </div>
        <div>
            <label for="grafik_seri" class="text-[11px] font-semibold text-slate-700 block mb-1">Jumlah Garis / Seri Data</label>
            <select name="grafik_seri"
                    id="grafik_seri"
                    x-model.number="seri"
                    @change="setSeri($event.target.value)"
                    class="w-full h-9 px-2.5 rounded-xl border-slate-200 text-xs focus:border-[#2E7D32] focus:ring-[#2E7D32]">
                <option value="2" {{ $initialSeri === 2 ? 'selected' : '' }}>2 Garis / Seri (Perbandingan)</option>
                <option value="1" {{ $initialSeri === 1 ? 'selected' : '' }}>1 Garis / Seri (Tunggal)</option>
            </select>
        </div>
    </div>

    <!-- Jenis Grafik & Satuan -->
    <div class="grid grid-cols-3 gap-2">
        <div class="col-span-2">
            <label for="grafik_tipe" class="text-[11px] font-semibold text-slate-700 block mb-1">Jenis Grafik Utama</label>
            <select name="grafik_tipe"
                    id="grafik_tipe"
                    class="w-full h-9 px-2.5 rounded-xl border-slate-200 text-xs focus:border-[#2E7D32] focus:ring-[#2E7D32]">
                <option value="bar" {{ $initialTipe === 'bar' ? 'selected' : '' }}>Batang Vertikal</option>
                <option value="horizontal" {{ $initialTipe === 'horizontal' ? 'selected' : '' }}>Batang Horizontal</option>
                <option value="line" {{ $initialTipe === 'line' ? 'selected' : '' }}>Garis (Tren)</option>
                <option value="doughnut" {{ $initialTipe === 'doughnut' ? 'selected' : '' }}>Lingkaran / Donat</option>
            </select>
        </div>
        <div>
            <label for="grafik_satuan" class="text-[11px] font-semibold text-slate-700 block mb-1">Satuan</label>
            <input type="text"
                   name="grafik_satuan"
                   id="grafik_satuan"
                   x-model="satuan"
                   :readonly="modeNilai === 'persen'"
                   :class="modeNilai === 'persen' ? 'bg-slate-100 text-slate-500' : 'bg-white'"
                   placeholder="Pasien / kosong"
                   maxlength="20"
                   class="w-full h-9 px-2.5 rounded-xl border-slate-200 text-xs focus:border-[#2E7D32] focus:ring-[#2E7D32]">
        </div>
    </div>

    <!-- Pilihan Cepat Satuan saat Mode Jumlah -->
    <div x-show="modeNilai === 'jumlah'" x-cloak class="flex flex-wrap items-center gap-1.5">
        <span class="text-[10px] font-semibold text-slate-500">Satuan cepat:</span>
        @foreach(['' => 'Angka saja', 'Orang' => 'Orang', 'Pasien' => 'Pasien', 'Balita' => 'Balita', 'Kasus' => 'Kasus', 'Kali' => 'Kali'] as $val => $lbl)
            <button type="button"
                    @click="satuan = @js($val)"
                    :class="satuan === @js($val) ? 'bg-[#2E7D32] text-white border-[#2E7D32]' : 'bg-white text-slate-600 border-slate-200 hover:bg-emerald-50'"
                    class="px-2 py-0.5 rounded-md border text-[10px] font-semibold transition-colors">
                {{ $lbl }}
            </button>
        @endforeach
    </div>

    <!-- Nama Kolom / Seri (Dapat Diubah) -->
    <div class="grid gap-2" :class="seri === 2 ? 'grid-cols-3' : 'grid-cols-2'">
        <div>
            <label for="grafik_label_indikator" class="text-[10px] font-semibold text-slate-600 block mb-1">Nama Kolom Item</label>
            <input type="text"
                   name="grafik_label_indikator"
                   id="grafik_label_indikator"
                   value="{{ $initialLabelIndikator }}"
                   placeholder="Indikator / Desa"
                   maxlength="60"
                   class="w-full h-8 px-2 rounded-lg border-slate-200 text-[11px] focus:border-[#2E7D32] focus:ring-[#2E7D32]">
        </div>
        <div x-show="seri === 2">
            <label for="grafik_label_target" class="text-[10px] font-semibold text-slate-600 block mb-1">Nama Seri 1</label>
            <input type="text"
                   name="grafik_label_target"
                   id="grafik_label_target"
                   x-model="labelTarget"
                   placeholder="Target"
                   maxlength="40"
                   class="w-full h-8 px-2 rounded-lg border-slate-200 text-[11px] focus:border-[#2E7D32] focus:ring-[#2E7D32]">
        </div>
        <div>
            <label for="grafik_label_realisasi" class="text-[10px] font-semibold text-slate-600 block mb-1" x-text="seri === 1 ? 'Nama Kolom Jumlah' : 'Nama Seri 2'"></label>
            <input type="text"
                   name="grafik_label_realisasi"
                   id="grafik_label_realisasi"
                   x-model="labelRealisasi"
                   :placeholder="seri === 1 ? 'Jumlah' : 'Realisasi'"
                   maxlength="40"
                   class="w-full h-8 px-2 rounded-lg border-slate-200 text-[11px] focus:border-[#2E7D32] focus:ring-[#2E7D32]">
        </div>
    </div>

    <!-- Baris Data Grafik -->
    <div class="space-y-2">
        <template x-for="(item, index) in items" :key="index">
            <div class="p-2.5 rounded-xl bg-white border border-emerald-200/80 space-y-2">
                <div class="flex items-center justify-between gap-2">
                    <input type="text"
                           :name="`grafik_items[${index}][label]`"
                           x-model="item.label"
                           placeholder="Nama item / indikator / desa"
                           class="w-full h-8 px-2.5 rounded-lg border-slate-200 text-xs focus:border-[#2E7D32] focus:ring-[#2E7D32]">
                    <button type="button"
                            @click="removeRow(index)"
                            title="Hapus baris"
                            class="p-1.5 rounded-lg text-rose-500 hover:bg-rose-50 transition-colors flex-shrink-0">
                        <span class="material-symbols-outlined text-[16px]">delete</span>
                    </button>
                </div>
                <div class="grid gap-2" :class="seri === 2 ? 'grid-cols-2' : 'grid-cols-1'">
                    <div x-show="seri === 2">
                        <label class="text-[10px] font-semibold text-slate-500 block mb-0.5" x-text="labelTarget || 'Target'"></label>
                        <input type="number"
                               step="any"
                               min="0"
                               :name="`grafik_items[${index}][target]`"
                               x-model="item.target"
                               placeholder="0"
                               class="w-full h-8 px-2.5 rounded-lg border-slate-200 text-xs focus:border-[#2E7D32] focus:ring-[#2E7D32]">
                    </div>
                    <div>
                        <label class="text-[10px] font-semibold text-slate-500 block mb-0.5" x-text="seri === 1 ? (labelRealisasi || 'Jumlah') : (labelRealisasi || 'Realisasi')"></label>
                        <input type="number"
                               step="any"
                               min="0"
                               :name="`grafik_items[${index}][realisasi]`"
                               x-model="item.realisasi"
                               placeholder="0"
                               class="w-full h-8 px-2.5 rounded-lg border-slate-200 text-xs focus:border-[#2E7D32] focus:ring-[#2E7D32]">
                    </div>
                </div>
            </div>
        </template>

        <p x-show="items.length === 0" class="text-[11px] text-slate-400 italic">
            Klik "+ Data" jika laporan ini memiliki visualisasi grafik.
        </p>
    </div>
</div>
