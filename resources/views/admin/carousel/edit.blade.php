@php
    $imgExists = ! empty($carousel->gambar) && file_exists(public_path('storage/' . $carousel->gambar));
@endphp

<x-admin-layout title="Ubah Banner Carousel">
    <div class="max-w-3xl mx-auto space-y-6" x-data="{
        imagePreview: '{{ $imgExists ? asset('storage/' . $carousel->gambar) : '' }}',
        handleUpload(e) {
            const file = e.target.files[0];
            if (file) {
                this.imagePreview = URL.createObjectURL(file);
            }
        }
    }">
        <div class="space-y-1">
            <div class="flex flex-wrap items-center gap-1.5 text-xs text-slate-500 font-medium">
                <a href="{{ route('admin.dashboard') }}" class="hover:text-slate-800">Admin Portal</a>
                <span class="material-symbols-outlined text-[14px]">chevron_right</span>
                <a href="{{ route('admin.carousel.index') }}" class="hover:text-slate-800">Kelola Carousel</a>
                <span class="material-symbols-outlined text-[14px]">chevron_right</span>
                <span class="text-[#2E7D32] font-semibold">Edit Banner</span>
            </div>
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pt-1">
                <div>
                    <h1 class="text-2xl font-bold text-slate-800 tracking-tight">Ubah Banner Carousel Beranda</h1>
                    <p class="text-sm text-slate-500 mt-0.5">Perbarui gambar slide, urutan putar, atau status penayangan.</p>
                </div>
                <a href="{{ route('admin.carousel.index') }}" class="h-10 px-4 rounded-xl border border-slate-200 bg-white text-slate-600 hover:bg-slate-50 text-xs font-semibold flex items-center gap-1.5 self-start sm:self-auto shadow-sm">
                    <span class="material-symbols-outlined text-[16px]">arrow_back</span>
                    <span>Kembali</span>
                </a>
            </div>
        </div>

        @if ($errors->any())
            <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800">
                <div class="flex items-center gap-2 font-bold text-sm">
                    <span class="material-symbols-outlined text-[20px]">error</span>
                    <span>Terdapat kesalahan pada formulir:</span>
                </div>
                <ul class="mt-2 list-disc list-inside text-xs space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="bg-white p-6 sm:p-8 rounded-2xl border border-slate-200/80 shadow-sm">
            <form action="{{ route('admin.carousel.update', $carousel) }}" method="POST" enctype="multipart/form-data" class="space-y-6">
                @csrf
                @method('PUT')

                <div>
                    <label for="gambar" class="block text-xs font-bold text-slate-700 mb-2">
                        Ganti Gambar Banner (Opsional, Maks 4MB)
                    </label>
                    <div class="rounded-2xl border-2 border-dashed border-slate-200 bg-slate-50 p-4 text-center space-y-3">
                        <template x-if="imagePreview">
                            <div class="rounded-xl overflow-hidden max-h-64 border border-slate-200 bg-white">
                                <img :src="imagePreview" alt="Preview Banner" class="w-full h-56 object-cover">
                            </div>
                        </template>
                        <template x-if="!imagePreview">
                            <div class="py-6 text-slate-400 flex flex-col items-center">
                                <span class="material-symbols-outlined text-[40px] text-slate-300">image</span>
                                <span class="text-xs mt-1 font-mono">{{ $carousel->gambar }}</span>
                            </div>
                        </template>
                        <input type="file" name="gambar" id="gambar" accept="image/*" @change="handleUpload($event)"
                               class="block w-full text-xs text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-emerald-100 file:text-[#2E7D32] hover:file:bg-emerald-200">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                    <div>
                        <label for="urutan" class="block text-xs font-bold text-slate-700 mb-1.5">
                            Urutan Slide <span class="text-rose-500">*</span>
                        </label>
                        <input type="number" name="urutan" id="urutan" min="0" value="{{ old('urutan', $carousel->urutan) }}" required
                               class="w-full h-11 px-3.5 rounded-xl border-slate-200 text-sm focus:border-[#2E7D32] focus:ring-[#2E7D32]">
                    </div>

                    <div>
                        <label for="status" class="block text-xs font-bold text-slate-700 mb-1.5">
                            Status Keaktifan <span class="text-rose-500">*</span>
                        </label>
                        <select name="status" id="status" required class="w-full h-11 px-3 rounded-xl border-slate-200 text-xs font-medium focus:border-[#2E7D32] focus:ring-[#2E7D32]">
                            <option value="aktif" {{ old('status', $carousel->status) === 'aktif' ? 'selected' : '' }}>Aktif (Tampilkan)</option>
                            <option value="nonaktif" {{ old('status', $carousel->status) === 'nonaktif' ? 'selected' : '' }}>Nonaktif (Sembunyikan)</option>
                        </select>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-100">
                    <a href="{{ route('admin.carousel.index') }}" class="px-4 py-2.5 rounded-xl border border-slate-200 text-xs font-semibold text-slate-600 hover:bg-slate-50">
                        Batal
                    </a>
                    <button type="submit" class="px-6 py-2.5 rounded-xl text-white text-xs font-bold shadow-sm hover:opacity-95 flex items-center gap-1.5" style="background-color: #2E7D32;">
                        <span class="material-symbols-outlined text-[18px]">save</span>
                        <span>Perbarui Banner</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</x-admin-layout>
