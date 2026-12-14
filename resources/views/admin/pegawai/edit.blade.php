@php
    $fotoExists = ! empty($pegawai->foto) && file_exists(public_path('storage/' . $pegawai->foto));
@endphp

<x-admin-layout title="Ubah Data Pegawai">
    <div class="max-w-4xl mx-auto space-y-6" x-data="{
        photoPreview: '{{ $fotoExists ? asset('storage/' . $pegawai->foto) : '' }}',
        handlePhotoUpload(e) {
            const file = e.target.files[0];
            if (file) {
                this.photoPreview = URL.createObjectURL(file);
            }
        }
    }">
        <!-- Breadcrumb & Header -->
        <div class="space-y-1">
            <div class="flex flex-wrap items-center gap-1.5 text-xs text-slate-500 font-medium">
                <a href="{{ route('admin.dashboard') }}" class="hover:text-slate-800">Admin Portal</a>
                <span class="material-symbols-outlined text-[14px]">chevron_right</span>
                <a href="{{ route('admin.pegawai.index') }}" class="hover:text-slate-800">Kelola Pegawai &amp; SOTK</a>
                <span class="material-symbols-outlined text-[14px]">chevron_right</span>
                <span class="text-[#2E7D32] font-semibold">Edit Pegawai</span>
            </div>
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pt-1">
                <div>
                    <h1 class="text-2xl font-bold text-slate-800 tracking-tight">Ubah Data Pegawai / Pejabat SOTK</h1>
                    <p class="text-sm text-slate-500 mt-0.5">Perbarui jabatan, golongan, urutan tampil, atau foto profil pegawai.</p>
                </div>
                <a href="{{ route('admin.pegawai.index') }}" class="h-10 px-4 rounded-xl border border-slate-200 bg-white text-slate-600 hover:bg-slate-50 text-xs font-semibold flex items-center gap-1.5 self-start sm:self-auto shadow-sm">
                    <span class="material-symbols-outlined text-[16px]">arrow_back</span>
                    <span>Kembali</span>
                </a>
            </div>
        </div>

        @if ($errors->any())
            <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800">
                <div class="flex items-center gap-2 font-bold text-sm">
                    <span class="material-symbols-outlined text-[20px]">error</span>
                    <span>Terdapat beberapa kesalahan pengisian formulir:</span>
                </div>
                <ul class="mt-2 list-disc list-inside text-xs space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="bg-white p-6 sm:p-8 rounded-2xl border border-slate-200/80 shadow-sm">
            <form action="{{ route('admin.pegawai.update', $pegawai) }}" method="POST" enctype="multipart/form-data" class="space-y-6">
                @csrf
                @method('PUT')

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                    <div>
                        <label for="nama_lengkap" class="block text-xs font-bold text-slate-700 mb-1.5">
                            Nama Lengkap &amp; Gelar <span class="text-rose-500">*</span>
                        </label>
                        <input type="text" name="nama_lengkap" id="nama_lengkap" value="{{ old('nama_lengkap', $pegawai->nama_lengkap) }}" required
                               class="w-full h-11 px-3.5 rounded-xl border-slate-200 text-sm focus:border-[#2E7D32] focus:ring-[#2E7D32]">
                    </div>

                    <div>
                        <label for="nip" class="block text-xs font-bold text-slate-700 mb-1.5">
                            NIP (Opsional untuk Non-ASN)
                        </label>
                        <input type="text" name="nip" id="nip" value="{{ old('nip', $pegawai->nip) }}"
                               class="w-full h-11 px-3.5 rounded-xl border-slate-200 text-sm font-mono focus:border-[#2E7D32] focus:ring-[#2E7D32]">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                    <div>
                        <label for="jabatan" class="block text-xs font-bold text-slate-700 mb-1.5">
                            Jabatan Struktural / Fungsional <span class="text-rose-500">*</span>
                        </label>
                        <input type="text" name="jabatan" id="jabatan" value="{{ old('jabatan', $pegawai->jabatan) }}" required
                               class="w-full h-11 px-3.5 rounded-xl border-slate-200 text-sm focus:border-[#2E7D32] focus:ring-[#2E7D32]">
                    </div>

                    <div>
                        <label for="golongan" class="block text-xs font-bold text-slate-700 mb-1.5">
                            Pangkat / Golongan
                        </label>
                        <input type="text" name="golongan" id="golongan" value="{{ old('golongan', $pegawai->golongan) }}"
                               class="w-full h-11 px-3.5 rounded-xl border-slate-200 text-sm focus:border-[#2E7D32] focus:ring-[#2E7D32]">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
                    <div>
                        <label for="kategori" class="block text-xs font-bold text-slate-700 mb-1.5">
                            Kategori Filter Publik <span class="text-rose-500">*</span>
                        </label>
                        <select name="kategori" id="kategori" required class="w-full h-11 px-3 rounded-xl border-slate-200 text-xs font-medium focus:border-[#2E7D32] focus:ring-[#2E7D32]">
                            <option value="pimpinan" {{ old('kategori', $pegawai->kategori) === 'pimpinan' ? 'selected' : '' }}>Pimpinan &amp; TU</option>
                            <option value="klaster" {{ old('kategori', $pegawai->kategori) === 'klaster' ? 'selected' : '' }}>Klaster 1 s/d 4</option>
                            <option value="lintas" {{ old('kategori', $pegawai->kategori) === 'lintas' ? 'selected' : '' }}>Lintas Klaster</option>
                        </select>
                    </div>

                    <div>
                        <label for="klaster_id" class="block text-xs font-bold text-slate-700 mb-1.5">
                            Klaster ILP (Opsional)
                        </label>
                        <select name="klaster_id" id="klaster_id" class="w-full h-11 px-3 rounded-xl border-slate-200 text-xs font-medium focus:border-[#2E7D32] focus:ring-[#2E7D32]">
                            <option value="">-- Tidak Terikat Klaster --</option>
                            @foreach($klasters as $klaster)
                                <option value="{{ $klaster->id }}" {{ (string) old('klaster_id', $pegawai->klaster_id) === (string) $klaster->id ? 'selected' : '' }}>
                                    {{ $klaster->nama }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="urutan" class="block text-xs font-bold text-slate-700 mb-1.5">
                            Urutan Tampil <span class="text-rose-500">*</span>
                        </label>
                        <input type="number" name="urutan" id="urutan" min="0" value="{{ old('urutan', $pegawai->urutan) }}" required
                               class="w-full h-11 px-3.5 rounded-xl border-slate-200 text-sm focus:border-[#2E7D32] focus:ring-[#2E7D32]">
                    </div>

                    <div>
                        <label for="status" class="block text-xs font-bold text-slate-700 mb-1.5">
                            Status Kepegawaian <span class="text-rose-500">*</span>
                        </label>
                        <select name="status" id="status" required class="w-full h-11 px-3 rounded-xl border-slate-200 text-xs font-medium focus:border-[#2E7D32] focus:ring-[#2E7D32]">
                            @foreach(\App\Models\Pegawai::STATUS_OPTIONS as $statusKey => $statusLabel)
                                <option value="{{ $statusKey }}" {{ old('status', $pegawai->status) === $statusKey ? 'selected' : '' }}>{{ $statusLabel }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div>
                    <label for="tugas" class="block text-xs font-bold text-slate-700 mb-1.5">
                        Uraian Tugas / Tupoksi
                    </label>
                    <textarea name="tugas" id="tugas" rows="3"
                              class="w-full p-3.5 rounded-xl border-slate-200 text-sm focus:border-[#2E7D32] focus:ring-[#2E7D32]">{{ old('tugas', $pegawai->tugas) }}</textarea>
                </div>

                <div class="p-4 rounded-xl border border-slate-200 bg-slate-50 flex flex-col sm:flex-row sm:items-center gap-4">
                    <div class="w-16 h-16 rounded-full bg-emerald-100 text-[#2E7D32] flex items-center justify-center overflow-hidden border border-emerald-200 flex-shrink-0">
                        <template x-if="photoPreview">
                            <img :src="photoPreview" alt="Preview Foto" class="w-full h-full object-cover">
                        </template>
                        <template x-if="!photoPreview">
                            <span class="material-symbols-outlined text-[28px]">person</span>
                        </template>
                    </div>
                    <div class="flex-1 space-y-1">
                        <label for="foto" class="block text-xs font-bold text-slate-700">Unggah Foto Baru (Opsional, Maks 2MB)</label>
                        @if($pegawai->foto)
                            <p class="text-[11px] font-mono text-slate-500 truncate">Berkas tersimpan: {{ $pegawai->foto }}</p>
                        @endif
                        <input type="file" name="foto" id="foto" accept="image/*" @change="handlePhotoUpload($event)"
                               class="block w-full text-xs text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-emerald-100 file:text-[#2E7D32] hover:file:bg-emerald-200">
                    </div>
                </div>

                <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-100">
                    <a href="{{ route('admin.pegawai.index') }}" class="px-4 py-2.5 rounded-xl border border-slate-200 text-xs font-semibold text-slate-600 hover:bg-slate-50">
                        Batal
                    </a>
                    <button type="submit" class="px-6 py-2.5 rounded-xl text-white text-xs font-bold shadow-sm hover:opacity-95 flex items-center gap-1.5" style="background-color: #2E7D32;">
                        <span class="material-symbols-outlined text-[18px]">save</span>
                        <span>Perbarui Pegawai</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</x-admin-layout>
