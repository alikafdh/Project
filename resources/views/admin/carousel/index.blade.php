<x-admin-layout title="Kelola Carousel Beranda">
    <div class="space-y-6 min-w-0 w-full" x-data="{
        deleteModalOpen: false,
        deleteUrl: '',
        deleteLabel: '',
        openDeleteModal(url, label) {
            this.deleteUrl = url;
            this.deleteLabel = label;
            this.deleteModalOpen = true;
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
                    <span class="text-[#2E7D32] font-semibold">Kelola Carousel</span>
                </div>
                <h1 class="text-2xl font-bold text-slate-800 tracking-tight">Kelola Banner Carousel Beranda</h1>
                <p class="text-sm text-slate-500 max-w-2xl leading-relaxed">
                    Kelola gambar latar slide pada seksi Hero halaman Beranda publik sesuai urutan tampil dan status keaktifan.
                </p>
            </div>
            <div class="flex items-center gap-3 self-start lg:self-auto flex-shrink-0">
                <a href="{{ route('admin.carousel.create') }}"
                   class="h-11 px-5 rounded-xl text-white text-sm font-bold flex items-center gap-2 shadow-sm transition-all hover:opacity-95 whitespace-nowrap"
                   style="background-color: #2E7D32;">
                    <span class="material-symbols-outlined text-[20px]">add_photo_alternate</span>
                    <span>Tambah Banner</span>
                </a>
            </div>
        </div>

        <!-- 3 Summary Metric Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm flex items-center justify-between gap-3">
                <div>
                    <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Total Banner</span>
                    <h3 class="text-2xl font-bold text-slate-800 mt-1">{{ $totalCarousels }}</h3>
                    <p class="text-xs text-slate-500 mt-0.5">Gambar terdaftar di sistem</p>
                </div>
                <div class="w-12 h-12 rounded-xl bg-slate-100 flex items-center justify-center text-slate-700">
                    <span class="material-symbols-outlined text-[24px]">view_carousel</span>
                </div>
            </div>

            <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm flex items-center justify-between gap-3">
                <div>
                    <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Slide Aktif</span>
                    <h3 class="text-2xl font-bold text-emerald-700 mt-1">{{ $aktifCount }}</h3>
                    <p class="text-xs text-emerald-600 font-medium mt-0.5">Tampil berputar di Beranda</p>
                </div>
                <div class="w-12 h-12 rounded-xl bg-emerald-50 flex items-center justify-center text-emerald-600">
                    <span class="material-symbols-outlined text-[24px]">check_circle</span>
                </div>
            </div>

            <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm flex items-center justify-between gap-3">
                <div>
                    <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Nonaktif</span>
                    <h3 class="text-2xl font-bold text-slate-600 mt-1">{{ $nonaktifCount }}</h3>
                    <p class="text-xs text-slate-400 mt-0.5">Disembunyikan sementara</p>
                </div>
                <div class="w-12 h-12 rounded-xl bg-slate-100 flex items-center justify-center text-slate-500">
                    <span class="material-symbols-outlined text-[24px]">pause_circle</span>
                </div>
            </div>
        </div>

        <!-- Filter Status -->
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-sm">
            <form method="GET" action="{{ route('admin.carousel.index') }}" class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-2.5">
                    <select name="status" class="h-10 px-3 rounded-xl bg-slate-50 border border-slate-200 text-xs font-medium text-slate-700 focus:bg-white focus:border-[#2E7D32] focus:ring-[#2E7D32]">
                        <option value="">Semua Status</option>
                        <option value="aktif" {{ request('status') === 'aktif' ? 'selected' : '' }}>Aktif</option>
                        <option value="nonaktif" {{ request('status') === 'nonaktif' ? 'selected' : '' }}>Nonaktif</option>
                    </select>
                    <button type="submit" class="h-10 px-4 rounded-xl bg-slate-800 text-white text-xs font-semibold hover:bg-slate-900 transition-colors flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-[16px]">filter_list</span>
                        <span>Filter</span>
                    </button>
                    @if(request()->filled('status'))
                        <a href="{{ route('admin.carousel.index') }}" class="h-10 px-3 rounded-xl border border-slate-200 text-xs font-medium text-slate-500 hover:text-slate-800 flex items-center">
                            Reset
                        </a>
                    @endif
                </div>
                <p class="text-xs text-slate-400">Rekomendasi rasio landscape resolusi tinggi (mis. 1920×720 px, maks 4MB).</p>
            </form>
        </div>

        <!-- Tabel Carousel -->
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
            <div class="overflow-x-auto w-full">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-slate-50/80 border-b border-slate-200 text-slate-500 text-xs uppercase tracking-wider font-semibold">
                            <th class="py-4 px-4 w-20 text-center">Urutan</th>
                            <th class="py-4 px-4 w-56">Pratinjau Banner</th>
                            <th class="py-4 px-4">Path Berkas</th>
                            <th class="py-4 px-3 text-center">Status</th>
                            <th class="py-4 px-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-sm">
                        @forelse($carousels as $carousel)
                            @php
                                $imgExists = ! empty($carousel->gambar) && file_exists(public_path('storage/' . $carousel->gambar));
                            @endphp
                            <tr class="hover:bg-slate-50/70 transition-colors">
                                <td class="py-4 px-4 text-center">
                                    <span class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-slate-100 text-slate-700 font-mono text-xs font-bold">
                                        {{ $carousel->urutan }}
                                    </span>
                                </td>
                                <td class="py-4 px-4">
                                    <div class="w-48 h-24 rounded-xl overflow-hidden bg-slate-100 border border-slate-200 flex items-center justify-center">
                                        @if($imgExists)
                                            <img src="{{ asset('storage/' . $carousel->gambar) }}"
                                                 alt="Banner Urutan {{ $carousel->urutan }}"
                                                 class="w-full h-full object-cover">
                                        @else
                                            <div class="flex flex-col items-center text-slate-400 text-[11px] px-2 text-center">
                                                <span class="material-symbols-outlined text-[24px]">image</span>
                                                <span>Belum ada file fisik</span>
                                            </div>
                                        @endif
                                    </div>
                                </td>
                                <td class="py-4 px-4 font-mono text-xs text-slate-600">
                                    {{ $carousel->gambar }}
                                </td>
                                <td class="py-4 px-3 text-center whitespace-nowrap">
                                    @if($carousel->status === 'aktif')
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
                                        <a href="{{ route('admin.carousel.edit', $carousel) }}"
                                           class="p-2 rounded-lg text-slate-500 hover:text-[#2E7D32] hover:bg-emerald-50 transition-colors"
                                           title="Edit Banner">
                                            <span class="material-symbols-outlined text-[18px]">edit</span>
                                        </a>
                                        <button type="button"
                                                @click="openDeleteModal('{{ route('admin.carousel.destroy', $carousel) }}', 'Slide #{{ $carousel->urutan }} ({{ addslashes(basename($carousel->gambar)) }})')"
                                                class="p-2 rounded-lg text-slate-500 hover:text-rose-600 hover:bg-rose-50 transition-colors"
                                                title="Hapus Banner">
                                            <span class="material-symbols-outlined text-[18px]">delete</span>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-12 px-6 text-center text-slate-400">
                                    Belum ada gambar banner carousel terdaftar.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($carousels->hasPages())
                <div class="p-4 border-t border-slate-100 bg-slate-50/50">
                    {{ $carousels->links() }}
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
                        <h3 class="text-base font-bold text-slate-800">Hapus Banner Carousel?</h3>
                        <p class="text-xs text-slate-500 mt-1 leading-relaxed">
                            Berkas gambar banner akan dihapus permanen dari server.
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
                        <button type="submit" class="px-4 py-2.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold shadow-sm flex items-center gap-1.5">
                            <span class="material-symbols-outlined text-[16px]">delete</span>
                            <span>Ya, Hapus Banner</span>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-admin-layout>
