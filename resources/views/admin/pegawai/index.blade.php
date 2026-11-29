@php
    $sotkPath = $profil->strukt_organisasi ?? null;
    $sotkExists = ! empty($sotkPath) && file_exists(public_path('storage/' . $sotkPath));
@endphp

<x-admin-layout title="Kelola Pegawai &amp; SOTK">
    <div class="space-y-6 min-w-0 w-full" x-data="{
        deleteModalOpen: false,
        deleteUrl: '',
        deleteName: '',
        baganPreview: '{{ $sotkExists ? asset('storage/' . $sotkPath) : '' }}',
        openDeleteModal(url, name) {
            this.deleteUrl = url;
            this.deleteName = name;
            this.deleteModalOpen = true;
        },
        handleBaganUpload(e) {
            const file = e.target.files[0];
            if (file) {
                this.baganPreview = URL.createObjectURL(file);
            }
        }
    }">
        <!-- Header & Breadcrumb -->
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div class="space-y-1 min-w-0">
                <div class="flex flex-wrap items-center gap-1.5 text-xs text-slate-500 font-medium">
                    <a href="{{ route('admin.dashboard') }}" class="hover:text-slate-800">Admin Portal</a>
                    <span class="material-symbols-outlined text-[14px]">chevron_right</span>
                    <span>UPTD Puskesmas Cilimus</span>
                    <span class="material-symbols-outlined text-[14px]">chevron_right</span>
                    <span class="text-[#2E7D32] font-semibold">Kelola Pegawai &amp; SOTK</span>
                </div>
                <h1 class="text-2xl font-bold text-slate-800 tracking-tight">Kelola Pegawai &amp; Struktur Organisasi</h1>
                <p class="text-sm text-slate-500 max-w-2xl leading-relaxed">
                    Manajemen data pejabat struktural, penanggung jawab klaster ILP, dan tenaga koordinator yang tampil pada halaman Struktur Organisasi publik.
                </p>
            </div>
            <div class="flex items-center gap-3 self-start lg:self-auto flex-shrink-0">
                <a href="{{ route('admin.pegawai.create') }}"
                   class="h-11 px-5 rounded-xl text-white text-sm font-bold flex items-center gap-2 shadow-sm transition-all hover:opacity-95 whitespace-nowrap"
                   style="background-color: #2E7D32;">
                    <span class="material-symbols-outlined text-[20px]">person_add</span>
                    <span>Tambah Pegawai</span>
                </a>
            </div>
        </div>

        <!-- 4 Summary Metric Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
            <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm flex items-center justify-between gap-3">
                <div class="min-w-0">
                    <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Total Pegawai</span>
                    <h3 class="text-2xl font-bold text-slate-800 mt-1">{{ $totalPegawai }}</h3>
                    <p class="text-xs text-slate-500 mt-0.5 truncate">Terdaftar di direktori SOTK</p>
                </div>
                <div class="w-12 h-12 rounded-xl bg-slate-100 flex items-center justify-center text-slate-700 flex-shrink-0">
                    <span class="material-symbols-outlined text-[24px]">groups</span>
                </div>
            </div>

            <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm flex items-center justify-between gap-3">
                <div class="min-w-0">
                    <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Status Aktif</span>
                    <h3 class="text-2xl font-bold text-emerald-700 mt-1">{{ $aktifCount }}</h3>
                    <p class="text-xs text-emerald-600 font-medium mt-0.5 truncate">Ditampilkan di portal publik</p>
                </div>
                <div class="w-12 h-12 rounded-xl bg-emerald-50 flex items-center justify-center text-emerald-600 flex-shrink-0">
                    <span class="material-symbols-outlined text-[24px]">check_circle</span>
                </div>
            </div>

            <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm flex items-center justify-between gap-3">
                <div class="min-w-0">
                    <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Pimpinan &amp; TU</span>
                    <h3 class="text-2xl font-bold text-[#2E7D32] mt-1">{{ $pimpinanCount }}</h3>
                    <p class="text-xs text-slate-500 mt-0.5 truncate">Pimpinan &amp; Kepala Subbag</p>
                </div>
                <div class="w-12 h-12 rounded-xl bg-emerald-50 flex items-center justify-center text-[#2E7D32] flex-shrink-0">
                    <span class="material-symbols-outlined text-[24px]">account_tree</span>
                </div>
            </div>

            <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm flex items-center justify-between gap-3">
                <div class="min-w-0">
                    <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Nonaktif</span>
                    <h3 class="text-2xl font-bold text-slate-600 mt-1">{{ $nonaktifCount }}</h3>
                    <p class="text-xs text-slate-400 mt-0.5 truncate">Disembunyikan dari publik</p>
                </div>
                <div class="w-12 h-12 rounded-xl bg-slate-100 flex items-center justify-center text-slate-500 flex-shrink-0">
                    <span class="material-symbols-outlined text-[24px]">visibility_off</span>
                </div>
            </div>
        </div>

        <!-- Card Upload Bagan Struktur Organisasi (SOTK) -->
        <div class="bg-white p-5 sm:p-6 rounded-2xl border border-slate-200/80 shadow-sm space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 border-b border-slate-100 pb-3">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-emerald-50 text-[#2E7D32] flex items-center justify-center flex-shrink-0">
                        <span class="material-symbols-outlined text-[22px]">account_tree</span>
                    </div>
                    <div>
                        <h2 class="text-base font-bold text-slate-800">Bagan Struktur Organisasi &amp; Tata Kerja (SOTK)</h2>
                        <p class="text-xs text-slate-500">Unggah gambar bagan SOTK resmi yang ditampilkan pada halaman Struktur Organisasi publik. Jika kosong, sistem menampilkan diagram hierarki otomatis.</p>
                    </div>
                </div>
                @if($sotkExists)
                    <form action="{{ route('admin.pegawai.bagan.destroy') }}" method="POST" onsubmit="return confirm('Hapus gambar bagan SOTK ini?');" class="flex-shrink-0">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="h-9 px-3 rounded-xl border border-rose-200 text-xs font-semibold text-rose-600 hover:bg-rose-50 inline-flex items-center gap-1.5 transition-colors">
                            <span class="material-symbols-outlined text-[16px]">delete</span>
                            <span>Hapus Bagan</span>
                        </button>
                    </form>
                @endif
            </div>

            @error('strukt_organisasi')
                <div class="p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs font-medium">
                    {{ $message }}
                </div>
            @enderror

            <form action="{{ route('admin.pegawai.bagan.update') }}" method="POST" enctype="multipart/form-data" class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-center">
                @csrf
                @method('PUT')

                <div class="lg:col-span-5">
                    <div class="h-32 rounded-xl border border-slate-200 bg-slate-50 flex items-center justify-center overflow-hidden p-2">
                        <template x-if="baganPreview">
                            <img :src="baganPreview" alt="Preview Bagan SOTK" class="max-h-28 w-auto object-contain rounded-lg">
                        </template>
                        <template x-if="!baganPreview">
                            <div class="text-center text-slate-400 text-xs flex flex-col items-center gap-1">
                                <span class="material-symbols-outlined text-[28px] text-slate-300">image</span>
                                <span>Belum ada file gambar bagan SOTK</span>
                            </div>
                        </template>
                    </div>
                </div>

                <div class="lg:col-span-7 space-y-3">
                    <div>
                        <label for="strukt_organisasi" class="block text-xs font-bold text-slate-700 mb-1">
                            Pilih Gambar Bagan SOTK (PNG/JPG/WEBP, Maks 4MB)
                        </label>
                        @if($sotkPath)
                            <p class="text-[11px] font-mono text-slate-400 mb-1.5 truncate">Path tersimpan: {{ $sotkPath }}</p>
                        @endif
                        <input type="file"
                               name="strukt_organisasi"
                               id="strukt_organisasi"
                               accept="image/*"
                               required
                               @change="handleBaganUpload($event)"
                               class="block w-full text-xs text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-emerald-100 file:text-[#2E7D32] hover:file:bg-emerald-200">
                    </div>

                    <div class="flex justify-end">
                        <button type="submit"
                                class="h-10 px-5 rounded-xl text-white text-xs font-bold shadow-sm hover:opacity-95 inline-flex items-center gap-1.5"
                                style="background-color: #2E7D32;">
                            <span class="material-symbols-outlined text-[17px]">upload</span>
                            <span>Simpan Bagan SOTK</span>
                        </button>
                    </div>
                </div>
            </form>
        </div>

        <!-- Filter & Search Toolbar -->
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-sm">
            <form method="GET" action="{{ route('admin.pegawai.index') }}" class="flex flex-col xl:flex-row items-stretch xl:items-center justify-between gap-3">
                <div class="relative flex-1 min-w-0">
                    <span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-[20px]">search</span>
                    <input type="text"
                           name="search"
                           value="{{ request('search') }}"
                           placeholder="Cari nama pegawai, NIP, atau jabatan..."
                           class="w-full h-11 pl-10 pr-4 rounded-xl bg-slate-50 border border-slate-200 text-sm text-slate-800 placeholder:text-slate-400 focus:bg-white focus:border-[#2E7D32] focus:ring-[#2E7D32]">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:flex lg:flex-wrap items-center gap-2.5">
                    <div class="w-full lg:w-44">
                        <select name="kategori" class="w-full h-11 px-3 rounded-xl bg-slate-50 border border-slate-200 text-xs font-medium text-slate-700 focus:bg-white focus:border-[#2E7D32] focus:ring-[#2E7D32]">
                            <option value="">Semua Kategori</option>
                            <option value="pimpinan" {{ request('kategori') === 'pimpinan' ? 'selected' : '' }}>Pimpinan &amp; TU</option>
                            <option value="klaster" {{ request('kategori') === 'klaster' ? 'selected' : '' }}>Klaster 1 s/d 4</option>
                            <option value="lintas" {{ request('kategori') === 'lintas' ? 'selected' : '' }}>Lintas Klaster</option>
                        </select>
                    </div>

                    <div class="w-full lg:w-52">
                        <select name="klaster_id" class="w-full h-11 px-3 rounded-xl bg-slate-50 border border-slate-200 text-xs font-medium text-slate-700 focus:bg-white focus:border-[#2E7D32] focus:ring-[#2E7D32]">
                            <option value="">Semua Klaster ILP</option>
                            @foreach($klasters as $klaster)
                                <option value="{{ $klaster->id }}" {{ (string) request('klaster_id') === (string) $klaster->id ? 'selected' : '' }}>
                                    {{ $klaster->nama }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="w-full lg:w-36">
                        <select name="status" class="w-full h-11 px-3 rounded-xl bg-slate-50 border border-slate-200 text-xs font-medium text-slate-700 focus:bg-white focus:border-[#2E7D32] focus:ring-[#2E7D32]">
                            <option value="">Semua Status</option>
                            <option value="aktif" {{ request('status') === 'aktif' ? 'selected' : '' }}>Aktif</option>
                            <option value="nonaktif" {{ request('status') === 'nonaktif' ? 'selected' : '' }}>Nonaktif</option>
                        </select>
                    </div>

                    <div class="flex items-center gap-2 flex-shrink-0">
                        <button type="submit" class="h-11 px-4 rounded-xl bg-slate-800 text-white text-xs font-semibold hover:bg-slate-900 transition-colors flex items-center gap-1.5 shadow-sm">
                            <span class="material-symbols-outlined text-[16px]">filter_list</span>
                            <span>Filter</span>
                        </button>
                        @if(request()->anyFilled(['search', 'kategori', 'klaster_id', 'status']))
                            <a href="{{ route('admin.pegawai.index') }}" class="h-11 px-3 rounded-xl border border-slate-200 text-xs font-medium text-slate-500 hover:text-slate-800 hover:bg-slate-50 flex items-center">
                                Reset
                            </a>
                        @endif
                    </div>
                </div>
            </form>
        </div>

        <!-- Tabel Pegawai -->
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden flex flex-col min-w-0">
            <div class="overflow-x-auto w-full">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-slate-50/80 border-b border-slate-200 text-slate-500 text-xs uppercase tracking-wider font-semibold">
                            <th class="py-4 px-4 w-16 text-center">Urutan</th>
                            <th class="py-4 px-4 min-w-[240px]">Pegawai &amp; NIP</th>
                            <th class="py-4 px-3 min-w-[200px]">Jabatan &amp; Golongan</th>
                            <th class="py-4 px-3 whitespace-nowrap">Kategori</th>
                            <th class="py-4 px-3 whitespace-nowrap">Klaster ILP</th>
                            <th class="py-4 px-3 text-center whitespace-nowrap">Status</th>
                            <th class="py-4 px-4 text-right whitespace-nowrap">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-sm">
                        @forelse($pegawais as $pegawai)
                            @php
                                $fotoExists = ! empty($pegawai->foto) && file_exists(public_path('storage/' . $pegawai->foto));
                                $parts = preg_split('/\s+/', trim(preg_replace('/^(drg?\.|Hj?\.|Ns\.|apt\.|Bd\.)\s*/i', '', $pegawai->nama_lengkap)));
                                $inisial = strtoupper(substr($parts[0] ?? 'P', 0, 1) . substr($parts[1] ?? ($parts[0] ?? 'G'), 0, 1));
                                $kategoriBadge = match ($pegawai->kategori) {
                                    'pimpinan' => ['label' => 'Pimpinan & TU', 'class' => 'bg-amber-50 text-amber-800 border-amber-200'],
                                    'lintas'   => ['label' => 'Lintas Klaster', 'class' => 'bg-rose-50 text-rose-700 border-rose-200'],
                                    default    => ['label' => 'Klaster 1–4', 'class' => 'bg-emerald-50 text-[#2E7D32] border-emerald-200'],
                                };
                            @endphp
                            <tr class="hover:bg-slate-50/70 transition-colors">
                                <td class="py-4 px-4 text-center">
                                    <span class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-slate-100 text-slate-700 font-mono text-xs font-bold">
                                        {{ $pegawai->urutan }}
                                    </span>
                                </td>
                                <td class="py-4 px-4">
                                    <div class="flex items-center gap-3">
                                        @if($fotoExists)
                                            <img src="{{ asset('storage/' . $pegawai->foto) }}"
                                                 alt="{{ $pegawai->nama_lengkap }}"
                                                 class="w-10 h-10 rounded-full object-cover border border-emerald-200 flex-shrink-0">
                                        @else
                                            <div class="w-10 h-10 rounded-full bg-gradient-to-br from-[#003822] to-[#2E7D32] text-white font-bold text-xs flex items-center justify-center flex-shrink-0">
                                                {{ $inisial }}
                                            </div>
                                        @endif
                                        <div class="min-w-0">
                                            <div class="font-bold text-slate-800 truncate">{{ $pegawai->nama_lengkap }}</div>
                                            <div class="text-xs font-mono text-slate-400">
                                                {{ $pegawai->nip ? 'NIP: ' . $pegawai->nip : 'Non-ASN / Tanpa NIP' }}
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td class="py-4 px-3">
                                    <div class="font-semibold text-slate-800 text-xs sm:text-sm">{{ $pegawai->jabatan }}</div>
                                    <div class="text-xs text-slate-400 mt-0.5">{{ $pegawai->golongan ?? '-' }}</div>
                                </td>
                                <td class="py-4 px-3 whitespace-nowrap">
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold border {{ $kategoriBadge['class'] }}">
                                        {{ $kategoriBadge['label'] }}
                                    </span>
                                </td>
                                <td class="py-4 px-3 whitespace-nowrap">
                                    @if($pegawai->klaster)
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-slate-100 text-slate-700 border border-slate-200">
                                            {{ $pegawai->klaster->nama }}
                                        </span>
                                    @else
                                        <span class="text-xs text-slate-400">-</span>
                                    @endif
                                </td>
                                <td class="py-4 px-3 text-center whitespace-nowrap">
                                    @if($pegawai->status === 'aktif')
                                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-600"></span>
                                            Aktif
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-slate-100 text-slate-600 border border-slate-200">
                                            Nonaktif
                                        </span>
                                    @endif
                                </td>
                                <td class="py-4 px-4 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1">
                                        <a href="{{ route('admin.pegawai.edit', $pegawai) }}"
                                           class="p-2 rounded-lg text-slate-500 hover:text-[#2E7D32] hover:bg-emerald-50 transition-colors"
                                           title="Edit Data Pegawai">
                                            <span class="material-symbols-outlined text-[18px]">edit</span>
                                        </a>
                                        <button type="button"
                                                @click="openDeleteModal('{{ route('admin.pegawai.destroy', $pegawai) }}', '{{ addslashes($pegawai->nama_lengkap) }}')"
                                                class="p-2 rounded-lg text-slate-500 hover:text-rose-600 hover:bg-rose-50 transition-colors"
                                                title="Hapus Data Pegawai">
                                            <span class="material-symbols-outlined text-[18px]">delete</span>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-12 px-6 text-center text-slate-400">
                                    Belum ada data pegawai atau pejabat struktur organisasi.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($pegawais->hasPages())
                <div class="p-4 border-t border-slate-100 bg-slate-50/50">
                    {{ $pegawais->links() }}
                </div>
            @endif
        </div>

        <!-- Modal Konfirmasi Hapus -->
        <div x-show="deleteModalOpen"
             x-cloak
             class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm">
            <div @click.away="deleteModalOpen = false" class="bg-white w-full max-w-md rounded-2xl p-6 shadow-2xl border border-slate-100">
                <div class="flex items-start gap-4">
                    <div class="w-11 h-11 rounded-full bg-rose-100 text-rose-600 flex items-center justify-center flex-shrink-0">
                        <span class="material-symbols-outlined text-[24px]">warning</span>
                    </div>
                    <div class="min-w-0">
                        <h3 class="text-base font-bold text-slate-800">Hapus Data Pegawai?</h3>
                        <p class="text-xs text-slate-500 mt-1 leading-relaxed">
                            Data dan foto profil terkait akan dihapus dari direktori struktur organisasi.
                        </p>
                        <div class="mt-3 p-3 rounded-xl bg-slate-50 border border-slate-200 text-xs font-semibold text-slate-700 truncate" x-text="deleteName"></div>
                    </div>
                </div>

                <div class="mt-6 flex items-center justify-end gap-3">
                    <button type="button" @click="deleteModalOpen = false" class="px-4 py-2.5 rounded-xl border border-slate-200 text-xs font-semibold text-slate-600 hover:bg-slate-50">
                        Batal
                    </button>
                    <form :action="deleteUrl" method="POST" class="inline-block">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="px-4 py-2.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold shadow-sm flex items-center gap-1.5">
                            <span class="material-symbols-outlined text-[16px]">delete</span>
                            <span>Ya, Hapus Pegawai</span>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-admin-layout>
