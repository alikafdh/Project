@extends('layouts.admin')

@section('content')
<div class="max-w-6xl mx-auto space-y-6">
    <div class="flex items-center justify-between flex-wrap gap-3">
        <div>
            <h1 class="text-xl font-bold text-slate-800">Profil Instansi Puskesmas</h1>
            <p class="text-sm text-slate-500">Kelola visi, misi, cakupan wilayah kerja, daftar desa binaan, kontak resmi, logo, dan foto fasilitas</p>
        </div>
        <a href="{{ route('public.profile.wilayah') }}" target="_blank" class="h-10 px-4 rounded-xl border border-slate-200 bg-white text-slate-700 hover:bg-slate-50 text-xs font-semibold inline-flex items-center gap-1.5 shadow-sm">
            <span class="material-symbols-outlined text-[16px]">open_in_new</span>
            <span>Lihat Halaman Wilayah Kerja</span>
        </a>
    </div>

    @if($errors->any())
        <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs space-y-1">
            <div class="font-bold flex items-center gap-1.5">
                <span class="material-symbols-outlined text-[18px] text-rose-600">error</span>
                <span>Terdapat kesalahan input:</span>
            </div>
            <ul class="list-disc list-inside space-y-0.5 pl-1">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="bg-white p-6 sm:p-8 rounded-2xl border border-slate-200 shadow-sm">
        <form action="{{ route('admin.profil.update') }}" method="POST" enctype="multipart/form-data" class="space-y-8">
            @csrf
            @method('PUT')

            <!-- Bagian Visi & Misi -->
            <div class="space-y-4">
                <h2 class="text-base font-bold text-emerald-900 border-b border-emerald-100 pb-2">Visi, Misi &amp; Wilayah Kerja</h2>

                <div>
                    <label for="visi" class="block text-sm font-semibold text-slate-700">Visi Puskesmas <span class="text-rose-500">*</span></label>
                    <textarea name="visi" id="visi" rows="3" required class="mt-1.5 block w-full rounded-xl border-slate-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 text-sm">{{ old('visi', $profil->visi) }}</textarea>
                </div>

                <div>
                    <label for="misi_text" class="block text-sm font-semibold text-slate-700">Poin-poin Misi (Pisahkan per baris) <span class="text-rose-500">*</span></label>
                    @php
                        $misiVal = is_array($profil->misi) ? implode("\n", $profil->misi) : '';
                    @endphp
                    <textarea name="misi_text" id="misi_text" rows="6" required placeholder="Tuliskan setiap poin misi pada baris baru..." class="mt-1.5 block w-full rounded-xl border-slate-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 text-sm">{{ old('misi_text', $misiVal) }}</textarea>
                    <p class="text-xs text-slate-400 mt-1">Setiap baris teks baru otomatis tersimpan sebagai satu poin butir misi.</p>
                </div>

                <div class="max-w-xs">
                    <label for="luas_wilayah" class="block text-sm font-semibold text-slate-700">Luas Wilayah</label>
                    <input type="text" name="luas_wilayah" id="luas_wilayah" value="{{ old('luas_wilayah', $profil->luas_wilayah ?? '24,5 km²') }}" placeholder="24,5 km²" class="mt-1.5 block w-full rounded-xl border-slate-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 text-sm">
                    <p class="text-xs text-slate-400 mt-1">Ditampilkan pada kartu statistik Luas Wilayah.</p>
                </div>
            </div>

            <!-- Bagian Kontak & Lokasi -->
            <div class="space-y-4">
                <h2 class="text-base font-bold text-emerald-900 border-b border-emerald-100 pb-2">Kontak Resmi &amp; Alamat</h2>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-6">
                    <div>
                        <label for="no_telepon" class="block text-sm font-semibold text-slate-700">Nomor Telepon Kantor <span class="text-rose-500">*</span></label>
                        <input type="text" name="no_telepon" id="no_telepon" value="{{ old('no_telepon', $profil->no_telepon) }}" required class="mt-1.5 block w-full rounded-xl border-slate-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 text-sm">
                    </div>

                    <div>
                        <label for="wa_number" class="block text-sm font-semibold text-slate-700">Nomor WhatsApp Resmi <span class="text-rose-500">*</span></label>
                        <input type="text" name="wa_number" id="wa_number" value="{{ old('wa_number', $profil->wa_number) }}" placeholder="6281123456789" required class="mt-1.5 block w-full rounded-xl border-slate-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 text-sm">
                    </div>

                    <div>
                        <label for="email" class="block text-sm font-semibold text-slate-700">Email Resmi Puskesmas <span class="text-rose-500">*</span></label>
                        <input type="email" name="email" id="email" value="{{ old('email', $profil->email) }}" required class="mt-1.5 block w-full rounded-xl border-slate-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 text-sm">
                    </div>
                </div>

                <div>
                    <label for="alamat" class="block text-sm font-semibold text-slate-700">Alamat Lengkap <span class="text-rose-500">*</span></label>
                    <input type="text" name="alamat" id="alamat" value="{{ old('alamat', $profil->alamat) }}" required class="mt-1.5 block w-full rounded-xl border-slate-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 text-sm">
                    <p class="text-xs text-slate-400 mt-1.5">Lokasi peta Google Maps pada portal publik diatur secara statis untuk UPTD Puskesmas Cilimus.</p>
                </div>
            </div>

            <!-- Bagian Unggah Berkas & Gambar -->
            <div class="space-y-4">
                <h2 class="text-base font-bold text-emerald-900 border-b border-emerald-100 pb-2">Berkas Visual &amp; Identitas</h2>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                    <!-- Logo -->
                    <div class="p-4 rounded-xl border border-slate-200 bg-slate-50">
                        <label for="logo" class="block text-xs font-bold text-slate-700 uppercase">Logo Puskesmas</label>
                        @if($profil->logo)
                            <div class="my-2 p-2 bg-white rounded border border-slate-200 flex items-center justify-center h-20">
                                <img src="{{ asset('storage/' . $profil->logo) }}" alt="Logo" class="max-h-16 object-contain">
                            </div>
                        @endif
                        <input type="file" name="logo" id="logo" accept="image/*" class="mt-2 block w-full text-xs text-slate-500 file:mr-2 file:py-1 file:px-2.5 file:rounded-lg file:border-0 file:text-xs file:bg-emerald-100 file:text-emerald-800">
                    </div>

                    <!-- Foto Fasilitas -->
                    <div class="p-4 rounded-xl border border-slate-200 bg-slate-50">
                        <label for="foto_fasilitas" class="block text-xs font-bold text-slate-700 uppercase">Foto Gedung Fasilitas</label>
                        @if($profil->foto_fasilitas)
                            <div class="my-2 p-2 bg-white rounded border border-slate-200 flex items-center justify-center h-20">
                                <img src="{{ asset('storage/' . $profil->foto_fasilitas) }}" alt="Fasilitas" class="max-h-16 object-cover rounded">
                            </div>
                        @endif
                        <input type="file" name="foto_fasilitas" id="foto_fasilitas" accept="image/*" class="mt-2 block w-full text-xs text-slate-500 file:mr-2 file:py-1 file:px-2.5 file:rounded-lg file:border-0 file:text-xs file:bg-emerald-100 file:text-emerald-800">
                    </div>
                </div>
            </div>

            <div class="flex items-center justify-end pt-4 border-t border-slate-100">
                <button type="submit" class="px-6 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-semibold text-sm shadow-sm shadow-emerald-700/30">
                    Simpan Perubahan Profil
                </button>
            </div>
        </form>
    </div>

    <!-- Bagian Kelola Daftar Desa Binaan Wilayah Kerja -->
    <div id="desa-binaan-section"
         x-data="{
            createModalOpen: false,
            editModalOpen: false,
            deleteModalOpen: false,
            editUrl: '',
            deleteUrl: '',
            deleteName: '',
            editForm: {
                nama_desa: '',
                estimasi_penduduk: 0,
                posyandu_aktif: 0,
                posbindu_ptm: 0,
                bidan_pembina: '',
                status: 'Siaga Aktif',
                urutan: 1
            },
            openEditModal(desa, url) {
                this.editForm = {
                    nama_desa: desa.nama_desa || '',
                    estimasi_penduduk: desa.estimasi_penduduk ?? 0,
                    posyandu_aktif: desa.posyandu_aktif ?? 0,
                    posbindu_ptm: desa.posbindu_ptm ?? 0,
                    bidan_pembina: desa.bidan_pembina || '',
                    status: desa.status || 'Siaga Aktif',
                    urutan: desa.urutan ?? 1
                };
                this.editUrl = url;
                this.editModalOpen = true;
            },
            openDeleteModal(url, nama) {
                this.deleteUrl = url;
                this.deleteName = nama;
                this.deleteModalOpen = true;
            }
         }"
         class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">

        <div class="p-6 sm:p-8 border-b border-slate-100 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div class="space-y-1">
                <div class="flex items-center gap-2.5 flex-wrap">
                    <h2 class="text-base font-bold text-slate-800">Daftar Desa Binaan Kecamatan Cilimus</h2>
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-emerald-50 text-[#2E7D32] text-xs font-semibold border border-emerald-200">
                        {{ $desaBinaans->count() }} Desa Terdaftar
                    </span>
                </div>
                <p class="text-xs text-slate-500">
                    Total Penduduk Sasaran, Jumlah Desa Binaan, dan Total Posyandu Aktif pada halaman publik dihitung otomatis dari tabel ini.
                </p>
                <div class="flex flex-wrap items-center gap-3 pt-1 text-xs">
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-slate-50 border border-slate-200 text-slate-700 font-medium">
                        <span class="material-symbols-outlined text-[15px] text-[#2E7D32]">groups</span>
                        <span>Total Penduduk: <strong>{{ number_format($totalPenduduk, 0, ',', '.') }}</strong> jiwa</span>
                    </span>
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-slate-50 border border-slate-200 text-slate-700 font-medium">
                        <span class="material-symbols-outlined text-[15px] text-[#2E7D32]">child_care</span>
                        <span>Total Posyandu Aktif: <strong>{{ $totalPosyandu }}</strong> unit</span>
                    </span>
                </div>
            </div>

            <button type="button"
                    @click="createModalOpen = true"
                    class="h-10 px-4 rounded-xl bg-[#2E7D32] hover:bg-[#1B5E20] text-white font-semibold text-xs inline-flex items-center gap-1.5 shadow-sm transition-all self-start lg:self-auto flex-shrink-0">
                <span class="material-symbols-outlined text-[18px]">add</span>
                <span>Tambah Desa Binaan</span>
            </button>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50/90 text-xs uppercase tracking-wider text-slate-500 font-semibold">
                    <tr>
                        <th class="px-5 py-3.5 text-center w-16">Urutan</th>
                        <th class="px-5 py-3.5 text-left">Nama Desa Binaan</th>
                        <th class="px-5 py-3.5 text-left">Est. Penduduk</th>
                        <th class="px-5 py-3.5 text-center">Posyandu</th>
                        <th class="px-5 py-3.5 text-center">Posbindu</th>
                        <th class="px-5 py-3.5 text-left">Bidan Pembina</th>
                        <th class="px-5 py-3.5 text-left">Status</th>
                        <th class="px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @forelse($desaBinaans as $desa)
                        @php
                            $statusClasses = \App\Models\DesaBinaan::badgeClassesForStatus($desa->status);
                        @endphp
                        <tr class="hover:bg-slate-50/70 transition-colors">
                            <td class="px-5 py-3.5 text-center font-mono text-xs text-slate-500">#{{ $desa->urutan }}</td>
                            <td class="px-5 py-3.5 font-bold text-slate-800 whitespace-nowrap">{{ $desa->nama_desa }}</td>
                            <td class="px-5 py-3.5 text-slate-700 whitespace-nowrap">{{ number_format($desa->estimasi_penduduk, 0, ',', '.') }} jiwa</td>
                            <td class="px-5 py-3.5 text-center font-semibold text-[#2E7D32]">{{ $desa->posyandu_aktif }}</td>
                            <td class="px-5 py-3.5 text-center font-semibold text-slate-700">{{ $desa->posbindu_ptm }}</td>
                            <td class="px-5 py-3.5 text-slate-600">{{ $desa->bidan_pembina ?: '-' }}</td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full {{ $statusClasses['badge'] }} text-xs font-semibold">
                                    <span class="w-1.5 h-1.5 rounded-full {{ $statusClasses['dot'] }}"></span>
                                    <span>{{ $desa->status }}</span>
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    <button type="button"
                                            @click="openEditModal(@js([
                                                'nama_desa'         => $desa->nama_desa,
                                                'estimasi_penduduk' => $desa->estimasi_penduduk,
                                                'posyandu_aktif'    => $desa->posyandu_aktif,
                                                'posbindu_ptm'      => $desa->posbindu_ptm,
                                                'bidan_pembina'     => $desa->bidan_pembina,
                                                'status'            => $desa->status,
                                                'urutan'            => $desa->urutan,
                                            ]), '{{ route('admin.desa-binaan.update', $desa) }}')"
                                            class="h-8 px-2.5 rounded-lg border border-slate-200 text-xs font-semibold text-slate-700 hover:bg-emerald-50 hover:text-[#2E7D32] hover:border-emerald-200 inline-flex items-center gap-1 transition-colors">
                                        <span class="material-symbols-outlined text-[15px]">edit</span>
                                        <span>Edit</span>
                                    </button>
                                    <button type="button"
                                            @click="openDeleteModal('{{ route('admin.desa-binaan.destroy', $desa) }}', @js($desa->nama_desa))"
                                            class="h-8 px-2.5 rounded-lg border border-rose-200 text-xs font-semibold text-rose-600 hover:bg-rose-50 inline-flex items-center gap-1 transition-colors">
                                        <span class="material-symbols-outlined text-[15px]">delete</span>
                                        <span>Hapus</span>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-6 py-10 text-center text-sm text-slate-400">
                                Belum ada data desa binaan. Klik "Tambah Desa Binaan" untuk menambahkan data.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Modal Tambah Desa Binaan -->
        <div x-show="createModalOpen"
             x-cloak
             class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm">
            <div @click.away="createModalOpen = false" class="bg-white w-full max-w-lg rounded-2xl p-6 shadow-2xl border border-slate-100">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <h3 class="text-base font-bold text-slate-800">Tambah Desa Binaan Baru</h3>
                    <button type="button" @click="createModalOpen = false" class="text-slate-400 hover:text-slate-600">
                        <span class="material-symbols-outlined text-[20px]">close</span>
                    </button>
                </div>

                <form action="{{ route('admin.desa-binaan.store') }}" method="POST" class="mt-4 space-y-4">
                    @csrf
                    <div class="grid grid-cols-1 sm:grid-cols-4 gap-4">
                        <div class="sm:col-span-3">
                            <label for="create_nama_desa" class="block text-xs font-bold text-slate-700 mb-1">Nama Desa Binaan <span class="text-rose-500">*</span></label>
                            <input type="text" name="nama_desa" id="create_nama_desa" required placeholder="Contoh: Desa Cilimus" class="w-full h-10 px-3 rounded-xl border-slate-200 text-xs focus:border-emerald-500 focus:ring-emerald-500">
                        </div>
                        <div>
                            <label for="create_urutan" class="block text-xs font-bold text-slate-700 mb-1">Urutan</label>
                            <input type="number" name="urutan" id="create_urutan" min="0" value="{{ ($desaBinaans->max('urutan') ?? 0) + 1 }}" class="w-full h-10 px-3 rounded-xl border-slate-200 text-xs focus:border-emerald-500 focus:ring-emerald-500">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label for="create_estimasi_penduduk" class="block text-xs font-bold text-slate-700 mb-1">Est. Penduduk <span class="text-rose-500">*</span></label>
                            <input type="number" name="estimasi_penduduk" id="create_estimasi_penduduk" min="0" required placeholder="5000" class="w-full h-10 px-3 rounded-xl border-slate-200 text-xs focus:border-emerald-500 focus:ring-emerald-500">
                        </div>
                        <div>
                            <label for="create_posyandu_aktif" class="block text-xs font-bold text-slate-700 mb-1">Posyandu Aktif <span class="text-rose-500">*</span></label>
                            <input type="number" name="posyandu_aktif" id="create_posyandu_aktif" min="0" required value="0" class="w-full h-10 px-3 rounded-xl border-slate-200 text-xs focus:border-emerald-500 focus:ring-emerald-500">
                        </div>
                        <div>
                            <label for="create_posbindu_ptm" class="block text-xs font-bold text-slate-700 mb-1">Posbindu PTM <span class="text-rose-500">*</span></label>
                            <input type="number" name="posbindu_ptm" id="create_posbindu_ptm" min="0" required value="0" class="w-full h-10 px-3 rounded-xl border-slate-200 text-xs focus:border-emerald-500 focus:ring-emerald-500">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="create_bidan_pembina" class="block text-xs font-bold text-slate-700 mb-1">Bidan Pembina Desa</label>
                            <input type="text" name="bidan_pembina" id="create_bidan_pembina" placeholder="Bd. Nama Lengkap, A.Md.Keb" class="w-full h-10 px-3 rounded-xl border-slate-200 text-xs focus:border-emerald-500 focus:ring-emerald-500">
                        </div>
                        <div>
                            <label for="create_status" class="block text-xs font-bold text-slate-700 mb-1">Status <span class="text-rose-500">*</span></label>
                            <select name="status" id="create_status" required class="w-full h-10 px-3 rounded-xl border-slate-200 text-xs focus:border-emerald-500 focus:ring-emerald-500">
                                @foreach(\App\Models\DesaBinaan::STATUS_OPTIONS as $statusOption)
                                    <option value="{{ $statusOption }}">{{ $statusOption }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2">
                        <button type="button" @click="createModalOpen = false" class="px-4 py-2 rounded-xl border border-slate-200 text-xs font-semibold text-slate-600 hover:bg-slate-50">
                            Batal
                        </button>
                        <button type="submit" class="px-4 py-2 rounded-xl bg-[#2E7D32] hover:bg-[#1B5E20] text-white text-xs font-semibold shadow-sm">
                            Simpan Desa Binaan
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Edit Desa Binaan -->
        <div x-show="editModalOpen"
             x-cloak
             class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm">
            <div @click.away="editModalOpen = false" class="bg-white w-full max-w-lg rounded-2xl p-6 shadow-2xl border border-slate-100">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <h3 class="text-base font-bold text-slate-800">Ubah Data Desa Binaan</h3>
                    <button type="button" @click="editModalOpen = false" class="text-slate-400 hover:text-slate-600">
                        <span class="material-symbols-outlined text-[20px]">close</span>
                    </button>
                </div>

                <form :action="editUrl" method="POST" class="mt-4 space-y-4">
                    @csrf
                    @method('PUT')
                    <div class="grid grid-cols-1 sm:grid-cols-4 gap-4">
                        <div class="sm:col-span-3">
                            <label for="edit_nama_desa" class="block text-xs font-bold text-slate-700 mb-1">Nama Desa Binaan <span class="text-rose-500">*</span></label>
                            <input type="text" name="nama_desa" id="edit_nama_desa" x-model="editForm.nama_desa" required class="w-full h-10 px-3 rounded-xl border-slate-200 text-xs focus:border-emerald-500 focus:ring-emerald-500">
                        </div>
                        <div>
                            <label for="edit_urutan" class="block text-xs font-bold text-slate-700 mb-1">Urutan</label>
                            <input type="number" name="urutan" id="edit_urutan" min="0" x-model="editForm.urutan" class="w-full h-10 px-3 rounded-xl border-slate-200 text-xs focus:border-emerald-500 focus:ring-emerald-500">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label for="edit_estimasi_penduduk" class="block text-xs font-bold text-slate-700 mb-1">Est. Penduduk <span class="text-rose-500">*</span></label>
                            <input type="number" name="estimasi_penduduk" id="edit_estimasi_penduduk" min="0" x-model="editForm.estimasi_penduduk" required class="w-full h-10 px-3 rounded-xl border-slate-200 text-xs focus:border-emerald-500 focus:ring-emerald-500">
                        </div>
                        <div>
                            <label for="edit_posyandu_aktif" class="block text-xs font-bold text-slate-700 mb-1">Posyandu Aktif <span class="text-rose-500">*</span></label>
                            <input type="number" name="posyandu_aktif" id="edit_posyandu_aktif" min="0" x-model="editForm.posyandu_aktif" required class="w-full h-10 px-3 rounded-xl border-slate-200 text-xs focus:border-emerald-500 focus:ring-emerald-500">
                        </div>
                        <div>
                            <label for="edit_posbindu_ptm" class="block text-xs font-bold text-slate-700 mb-1">Posbindu PTM <span class="text-rose-500">*</span></label>
                            <input type="number" name="posbindu_ptm" id="edit_posbindu_ptm" min="0" x-model="editForm.posbindu_ptm" required class="w-full h-10 px-3 rounded-xl border-slate-200 text-xs focus:border-emerald-500 focus:ring-emerald-500">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="edit_bidan_pembina" class="block text-xs font-bold text-slate-700 mb-1">Bidan Pembina Desa</label>
                            <input type="text" name="bidan_pembina" id="edit_bidan_pembina" x-model="editForm.bidan_pembina" class="w-full h-10 px-3 rounded-xl border-slate-200 text-xs focus:border-emerald-500 focus:ring-emerald-500">
                        </div>
                        <div>
                            <label for="edit_status" class="block text-xs font-bold text-slate-700 mb-1">Status <span class="text-rose-500">*</span></label>
                            <select name="status" id="edit_status" x-model="editForm.status" required class="w-full h-10 px-3 rounded-xl border-slate-200 text-xs focus:border-emerald-500 focus:ring-emerald-500">
                                @foreach(\App\Models\DesaBinaan::STATUS_OPTIONS as $statusOption)
                                    <option value="{{ $statusOption }}">{{ $statusOption }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2">
                        <button type="button" @click="editModalOpen = false" class="px-4 py-2 rounded-xl border border-slate-200 text-xs font-semibold text-slate-600 hover:bg-slate-50">
                            Batal
                        </button>
                        <button type="submit" class="px-4 py-2 rounded-xl bg-[#2E7D32] hover:bg-[#1B5E20] text-white text-xs font-semibold shadow-sm">
                            Simpan Perubahan
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Konfirmasi Hapus Desa Binaan -->
        <div x-show="deleteModalOpen"
             x-cloak
             class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm">
            <div @click.away="deleteModalOpen = false" class="bg-white w-full max-w-md rounded-2xl p-6 shadow-2xl border border-slate-100">
                <div class="flex items-start gap-4">
                    <div class="w-11 h-11 rounded-full bg-rose-100 text-rose-600 flex items-center justify-center flex-shrink-0">
                        <span class="material-symbols-outlined text-[24px]">warning</span>
                    </div>
                    <div class="min-w-0">
                        <h3 class="text-base font-bold text-slate-800">Hapus Desa Binaan?</h3>
                        <p class="text-xs text-slate-500 mt-1 leading-relaxed">
                            Data desa ini akan dihapus dari daftar desa binaan dan total statistik wilayah kerja publik otomatis diperbarui.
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
                            <span>Ya, Hapus Desa</span>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
