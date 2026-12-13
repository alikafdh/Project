@extends('layouts.admin')

@section('content')
<div class="space-y-6">
    <div>
        <h1 class="text-xl font-bold text-slate-800">Master Layanan &amp; Poliklinik</h1>
        <p class="text-sm text-slate-500">Kelola jadwal buka puskesmas berdasarkan pilihan hari &amp; jam, serta daftar poliklinik</p>
    </div>

    @if($errors->any())
        <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs space-y-1">
            <div class="font-bold flex items-center gap-1.5">
                <span class="material-symbols-outlined text-[18px] text-rose-600">error</span>
                <span>Terdapat kesalahan pada input jadwal buka:</span>
            </div>
            <ul class="list-disc list-inside space-y-0.5 pl-1">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Card Pengaturan Jadwal Buka Puskesmas & Loket Berbasis Hari & Jam -->
    <div x-data="{
            modalOpen: false,
            deleteModalOpen: false,
            isEdit: false,
            formUrl: '{{ route('admin.layanan.jadwal-buka.store') }}',
            deleteUrl: '',
            deleteLabel: '',
            nextUrutan: {{ ($jadwalBukaList->max('urutan') ?? 0) + 1 }},
            form: {
                kategori: 'loket',
                hari: ['senin', 'selasa', 'rabu', 'kamis', 'sabtu'],
                jam_buka: '07:30',
                jam_tutup: '11:30',
                is_24_jam: false,
                keterangan: '',
                urutan: 1
            },
            openCreateModal() {
                this.isEdit = false;
                this.formUrl = '{{ route('admin.layanan.jadwal-buka.store') }}';
                this.form = {
                    kategori: 'loket',
                    hari: ['senin', 'selasa', 'rabu', 'kamis', 'sabtu'],
                    jam_buka: '07:30',
                    jam_tutup: '11:30',
                    is_24_jam: false,
                    keterangan: '',
                    urutan: this.nextUrutan
                };
                this.modalOpen = true;
            },
            openEditModal(jadwal, url) {
                this.isEdit = true;
                this.formUrl = url;
                this.form = {
                    kategori: jadwal.kategori || 'loket',
                    hari: Array.isArray(jadwal.hari) ? jadwal.hari : [],
                    jam_buka: jadwal.jam_buka || '07:30',
                    jam_tutup: jadwal.jam_tutup || '11:30',
                    is_24_jam: Boolean(jadwal.is_24_jam),
                    keterangan: jadwal.keterangan || '',
                    urutan: jadwal.urutan ?? 1
                };
                this.modalOpen = true;
            },
            openDeleteModal(url, label) {
                this.deleteUrl = url;
                this.deleteLabel = label;
                this.deleteModalOpen = true;
            },
            applyPreset(preset) {
                if (preset === 'senin_sabtu') {
                    this.form.hari = ['senin', 'selasa', 'rabu', 'kamis', 'sabtu'];
                } else if (preset === 'senin_jumat') {
                    this.form.hari = ['senin', 'selasa', 'rabu', 'kamis', 'jumat'];
                } else if (preset === 'jumat') {
                    this.form.hari = ['jumat'];
                } else if (preset === 'setiap_hari') {
                    this.form.hari = ['senin', 'selasa', 'rabu', 'kamis', 'jumat', 'sabtu', 'minggu'];
                }
            }
         }"
         class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">

        <div class="p-5 sm:p-6 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div class="flex items-start gap-3">
                <div class="w-10 h-10 rounded-xl bg-emerald-50 text-[#2E7D32] flex items-center justify-center flex-shrink-0">
                    <span class="material-symbols-outlined text-[22px]">calendar_clock</span>
                </div>
                <div>
                    <h2 class="text-base font-bold text-slate-800">Jadwal Buka Puskesmas &amp; Loket Pendaftaran</h2>
                    <p class="text-xs text-slate-500">Pilih hari apa saja puskesmas/loket buka dan atur jam bukanya. Otomatis tampil di Alur Pelayanan, Beranda, Kontak, dan Footer.</p>
                </div>
            </div>

            <button type="button"
                    @click="openCreateModal()"
                    class="h-10 px-4 rounded-xl bg-[#2E7D32] hover:bg-[#1B5E20] text-white text-xs font-semibold inline-flex items-center gap-1.5 shadow-sm transition-colors self-start sm:self-auto flex-shrink-0">
                <span class="material-symbols-outlined text-[18px]">add</span>
                <span>Tambah Jadwal Buka</span>
            </button>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 uppercase text-xs tracking-wider">
                    <tr>
                        <th class="px-5 py-3.5 font-semibold text-center w-16">Urutan</th>
                        <th class="px-5 py-3.5 font-semibold">Jenis Layanan</th>
                        <th class="px-5 py-3.5 font-semibold">Hari Buka Terpilih</th>
                        <th class="px-5 py-3.5 font-semibold">Jam Buka</th>
                        <th class="px-5 py-3.5 font-semibold">Keterangan</th>
                        <th class="px-5 py-3.5 font-semibold text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($jadwalBukaList as $jadwal)
                        @php
                            $selectedDays = is_array($jadwal->hari) ? $jadwal->hari : [];
                        @endphp
                        <tr class="hover:bg-slate-50/70 transition-colors">
                            <td class="px-5 py-3.5 text-center font-mono text-xs text-slate-400">#{{ $jadwal->urutan }}</td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-semibold {{ $jadwal->kategori === 'ugd' ? 'bg-rose-50 text-rose-700 border border-rose-200' : 'bg-emerald-50 text-[#2E7D32] border border-emerald-200' }}">
                                    {{ $jadwal->kategoriLabel() }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5">
                                <div class="text-xs font-bold text-slate-800">{{ $jadwal->formatHariLabel() }}</div>
                                <div class="flex flex-wrap gap-1 mt-1.5">
                                    @foreach(\App\Models\JadwalBukaPuskesmas::SHORT_DAYS as $dayKey => $shortLabel)
                                        @php $isSelected = in_array($dayKey, $selectedDays, true); @endphp
                                        <span class="px-1.5 py-0.5 rounded text-[10px] font-semibold {{ $isSelected ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-400' }}">
                                            {{ $shortLabel }}
                                        </span>
                                    @endforeach
                                </div>
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                @if($jadwal->is_24_jam)
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-emerald-50 text-[#2E7D32] text-xs font-bold border border-emerald-200">
                                        {{ $jadwal->formatJamLabel() }}
                                    </span>
                                @else
                                    <span class="font-mono text-xs font-semibold text-slate-800">{{ $jadwal->formatJamLabel() }}</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-xs text-slate-500">{{ $jadwal->keterangan ?: '-' }}</td>
                            <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    <button type="button"
                                            @click="openEditModal(@js([
                                                'kategori'   => $jadwal->kategori,
                                                'hari'       => $selectedDays,
                                                'jam_buka'   => $jadwal->jam_buka ? substr($jadwal->jam_buka, 0, 5) : '07:30',
                                                'jam_tutup'  => $jadwal->jam_tutup ? substr($jadwal->jam_tutup, 0, 5) : '11:30',
                                                'is_24_jam'  => $jadwal->is_24_jam,
                                                'keterangan' => $jadwal->keterangan,
                                                'urutan'     => $jadwal->urutan,
                                            ]), '{{ route('admin.layanan.jadwal-buka.update', $jadwal) }}')"
                                            class="inline-flex items-center px-2.5 py-1.5 rounded-lg border border-slate-200 text-xs font-medium text-slate-700 hover:bg-slate-100">
                                        Ubah
                                    </button>
                                    <button type="button"
                                            @click="openDeleteModal('{{ route('admin.layanan.jadwal-buka.destroy', $jadwal) }}', @js($jadwal->kategoriLabel() . ' — ' . $jadwal->formatHariLabel()))"
                                            class="inline-flex items-center px-2.5 py-1.5 rounded-lg border border-rose-200 text-xs font-medium text-rose-600 hover:bg-rose-50">
                                        Hapus
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-8 text-center text-xs text-slate-400">
                                Belum ada aturan jadwal buka puskesmas. Klik "Tambah Jadwal Buka" untuk mengatur hari dan jam buka.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Modal Tambah / Edit Jadwal Buka Puskesmas -->
        <div x-show="modalOpen"
             x-cloak
             class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm">
            <div @click.away="modalOpen = false" class="bg-white w-full max-w-lg rounded-2xl p-6 shadow-2xl border border-slate-100">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <h3 class="text-base font-bold text-slate-800" x-text="isEdit ? 'Ubah Jadwal Buka Puskesmas' : 'Tambah Jadwal Buka Puskesmas'"></h3>
                    <button type="button" @click="modalOpen = false" class="text-slate-400 hover:text-slate-600">
                        <span class="material-symbols-outlined text-[20px]">close</span>
                    </button>
                </div>

                <form :action="formUrl" method="POST" class="mt-4 space-y-4">
                    @csrf
                    <template x-if="isEdit">
                        <input type="hidden" name="_method" value="PUT">
                    </template>

                    <div class="grid grid-cols-1 sm:grid-cols-4 gap-4">
                        <div class="sm:col-span-3">
                            <label for="jadwal_kategori" class="block text-xs font-bold text-slate-700 mb-1">Jenis Layanan <span class="text-rose-500">*</span></label>
                            <select name="kategori" id="jadwal_kategori" x-model="form.kategori" required class="w-full h-10 px-3 rounded-xl border-slate-200 text-xs focus:border-emerald-500 focus:ring-emerald-500">
                                @foreach(\App\Models\JadwalBukaPuskesmas::KATEGORI_OPTIONS as $katKey => $katLabel)
                                    <option value="{{ $katKey }}">{{ $katLabel }}</option>
                                @endforeach
                            </select>
                            <p class="text-[11px] text-slate-400 mt-1">Jadwal Pendaftaran tampil di Alur Pelayanan, Beranda, Kontak &amp; Footer; UGD tampil di Alur Pelayanan, Beranda &amp; Footer.</p>
                        </div>
                        <div>
                            <label for="jadwal_urutan" class="block text-xs font-bold text-slate-700 mb-1">Urutan</label>
                            <input type="number" name="urutan" id="jadwal_urutan" min="0" x-model="form.urutan" class="w-full h-10 px-3 rounded-xl border-slate-200 text-xs focus:border-emerald-500 focus:ring-emerald-500">
                        </div>
                    </div>

                    <div>
                        <div class="flex items-center justify-between flex-wrap gap-2 mb-2">
                            <span class="text-xs font-bold text-slate-700">Pilih Hari Buka <span class="text-rose-500">*</span></span>
                            <div class="flex flex-wrap gap-1.5 text-[11px]">
                                <button type="button" @click="applyPreset('senin_sabtu')" class="px-2 py-0.5 rounded-md bg-slate-100 hover:bg-emerald-50 text-slate-600 hover:text-[#2E7D32] font-medium">Sen–Kam &amp; Sab</button>
                                <button type="button" @click="applyPreset('senin_jumat')" class="px-2 py-0.5 rounded-md bg-slate-100 hover:bg-emerald-50 text-slate-600 hover:text-[#2E7D32] font-medium">Sen–Jum</button>
                                <button type="button" @click="applyPreset('jumat')" class="px-2 py-0.5 rounded-md bg-slate-100 hover:bg-emerald-50 text-slate-600 hover:text-[#2E7D32] font-medium">Jumat</button>
                                <button type="button" @click="applyPreset('setiap_hari')" class="px-2 py-0.5 rounded-md bg-slate-100 hover:bg-emerald-50 text-slate-600 hover:text-[#2E7D32] font-medium">Setiap Hari</button>
                            </div>
                        </div>
                        <div class="grid grid-cols-4 sm:grid-cols-7 gap-2">
                            @foreach(\App\Models\JadwalBukaPuskesmas::DAYS as $dayKey => $dayLabel)
                                <label class="cursor-pointer">
                                    <input type="checkbox"
                                           name="hari[]"
                                           value="{{ $dayKey }}"
                                           x-model="form.hari"
                                           class="sr-only peer">
                                    <span class="flex items-center justify-center py-2 px-1 rounded-xl border border-slate-200 text-xs font-semibold text-slate-600 bg-slate-50 peer-checked:bg-[#2E7D32] peer-checked:text-white peer-checked:border-[#2E7D32] transition-all text-center">
                                        {{ $dayLabel }}
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80 space-y-3">
                        <label class="inline-flex items-center gap-2 cursor-pointer">
                            <input type="checkbox"
                                   name="is_24_jam"
                                   value="1"
                                   x-model="form.is_24_jam"
                                   class="rounded border-slate-300 text-[#2E7D32] focus:ring-emerald-500">
                            <span class="text-xs font-semibold text-slate-700">Buka 24 Jam Non-Stop</span>
                        </label>

                        <div x-show="!form.is_24_jam" class="grid grid-cols-2 gap-4">
                            <div>
                                <label for="jadwal_jam_buka" class="block text-xs font-bold text-slate-700 mb-1">Jam Buka <span class="text-rose-500">*</span></label>
                                <input type="time"
                                       name="jam_buka"
                                       id="jadwal_jam_buka"
                                       x-model="form.jam_buka"
                                       :required="!form.is_24_jam"
                                       :disabled="form.is_24_jam"
                                       class="w-full h-10 px-3 rounded-xl border-slate-200 bg-white text-xs focus:border-emerald-500 focus:ring-emerald-500">
                            </div>
                            <div>
                                <label for="jadwal_jam_tutup" class="block text-xs font-bold text-slate-700 mb-1">Jam Tutup <span class="text-rose-500">*</span></label>
                                <input type="time"
                                       name="jam_tutup"
                                       id="jadwal_jam_tutup"
                                       x-model="form.jam_tutup"
                                       :required="!form.is_24_jam"
                                       :disabled="form.is_24_jam"
                                       class="w-full h-10 px-3 rounded-xl border-slate-200 bg-white text-xs focus:border-emerald-500 focus:ring-emerald-500">
                            </div>
                        </div>
                    </div>

                    <div>
                        <label for="jadwal_keterangan" class="block text-xs font-bold text-slate-700 mb-1">Keterangan Singkat (Opsional)</label>
                        <input type="text" name="keterangan" id="jadwal_keterangan" x-model="form.keterangan" placeholder="Contoh: Pendaftaran Loket Rawat Jalan" class="w-full h-10 px-3 rounded-xl border-slate-200 text-xs focus:border-emerald-500 focus:ring-emerald-500">
                    </div>

                    <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2">
                        <button type="button" @click="modalOpen = false" class="px-4 py-2 rounded-xl border border-slate-200 text-xs font-semibold text-slate-600 hover:bg-slate-50">
                            Batal
                        </button>
                        <button type="submit" class="px-4 py-2 rounded-xl bg-[#2E7D32] hover:bg-[#1B5E20] text-white text-xs font-semibold shadow-sm" x-text="isEdit ? 'Simpan Perubahan' : 'Simpan Jadwal'"></button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Konfirmasi Hapus Jadwal -->
        <div x-show="deleteModalOpen"
             x-cloak
             class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm">
            <div @click.away="deleteModalOpen = false" class="bg-white w-full max-w-md rounded-2xl p-6 shadow-2xl border border-slate-100">
                <div class="flex items-start gap-4">
                    <div class="w-11 h-11 rounded-full bg-rose-100 text-rose-600 flex items-center justify-center flex-shrink-0">
                        <span class="material-symbols-outlined text-[24px]">warning</span>
                    </div>
                    <div class="min-w-0">
                        <h3 class="text-base font-bold text-slate-800">Hapus Jadwal Buka?</h3>
                        <p class="text-xs text-slate-500 mt-1 leading-relaxed">
                            Aturan jam operasional ini akan dihapus dari halaman layanan dan portal publik.
                        </p>
                        <div class="mt-3 p-3 rounded-xl bg-slate-50 border border-slate-200 text-xs font-semibold text-slate-700 truncate" x-text="deleteLabel"></div>
                    </div>
                </div>

                <div class="mt-6 flex items-center justify-end gap-3">
                    <button type="button" @click="deleteModalOpen = false" class="px-4 py-2.5 rounded-xl border border-slate-200 text-xs font-semibold text-slate-600 hover:bg-slate-50">
                        Batal
                    </button>
                    <form :action="deleteUrl" method="POST" class="inline-block">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="px-4 py-2.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold shadow-sm">
                            Ya, Hapus Jadwal
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="p-5 sm:p-6 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div class="flex items-start gap-3">
                <div class="w-10 h-10 rounded-xl bg-emerald-50 text-[#2E7D32] flex items-center justify-center flex-shrink-0">
                    <span class="material-symbols-outlined text-[22px]">medical_services</span>
                </div>
                <div>
                    <h2 class="text-base font-bold text-slate-800">Daftar Layanan &amp; Poliklinik</h2>
                    <p class="text-xs text-slate-500">Kelola data poliklinik, klaster ILP, jadwal praktik, tenaga medis penanggung jawab, dan status layanan.</p>
                </div>
            </div>

            <a href="{{ route('admin.layanan.create') }}" class="h-10 px-4 rounded-xl bg-[#2E7D32] hover:bg-[#1B5E20] text-white text-xs font-semibold inline-flex items-center gap-1.5 shadow-sm transition-colors self-start sm:self-auto flex-shrink-0">
                <span class="material-symbols-outlined text-[18px]">add</span>
                <span>Tambah Poliklinik Baru</span>
            </a>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 uppercase text-xs tracking-wider">
                    <tr>
                        <th class="px-6 py-4 font-semibold">Nama Poliklinik / Layanan</th>
                        <th class="px-6 py-4 font-semibold">Klaster Rumpun</th>
                        <th class="px-6 py-4 font-semibold">Jadwal Praktik</th>
                        <th class="px-6 py-4 font-semibold">Penanggung Jawab</th>
                        <th class="px-6 py-4 font-semibold text-center">Status</th>
                        <th class="px-6 py-4 font-semibold text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($layananList as $layanan)
                        <tr class="hover:bg-slate-50 transition-colors">
                            <td class="px-6 py-4">
                                <div class="font-bold text-slate-800">{{ $layanan->nama_poli }}</div>
                                <span class="font-mono text-xs text-slate-400">/layanan/{{ $layanan->slug }}</span>
                            </td>
                            <td class="px-6 py-4">
                                <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-100">
                                    {{ $layanan->klaster->nama ?? 'Tanpa Klaster' }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-xs text-slate-600">
                                {{ $layanan->jadwal_praktik }}
                            </td>
                            <td class="px-6 py-4 text-xs font-medium text-slate-700">
                                {{ $layanan->tenaga_medis ?? '-' }}
                            </td>
                            <td class="px-6 py-4 text-center">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold {{ $layanan->status === 'aktif' ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-600' }}">
                                    {{ ucfirst($layanan->status) }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-right space-x-2">
                                <a href="{{ route('admin.layanan.edit', $layanan) }}" class="inline-flex items-center px-2.5 py-1.5 rounded-lg border border-slate-200 text-xs font-medium text-slate-700 hover:bg-slate-100">
                                    Ubah
                                </a>
                                <form action="{{ route('admin.layanan.destroy', $layanan) }}" method="POST" class="inline-block" onsubmit="return confirm('Hapus poliklinik ini?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="inline-flex items-center px-2.5 py-1.5 rounded-lg border border-rose-200 text-xs font-medium text-rose-600 hover:bg-rose-50">
                                        Hapus
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-12 text-center text-slate-400">Belum ada data layanan poliklinik.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4 border-t border-slate-100">
            {{ $layananList->links() }}
        </div>
    </div>
</div>
@endsection
