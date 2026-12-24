<x-app-layout>
    <x-slot name="title">Wilayah Kerja</x-slot>

    @php
        $desaList = $desaBinaans ?? collect();
        $jumlahDesa = $totalDesa ?? $desaList->count();
        $jumlahPenduduk = $totalPenduduk ?? $desaList->sum('estimasi_penduduk');
        $jumlahPosyandu = $totalPosyandu ?? $desaList->sum('posyandu_aktif');
    @endphp

    <x-public.profile-tabs
        active="wilayah"
        title="Wilayah Kerja &amp; Demografi Sasaran"
        subtitle="Cakupan geografis, distribusi penduduk sasaran, jaringan posyandu aktif, dan {{ $jumlahDesa }} desa binaan UPTD Puskesmas Cilimus."
        breadcrumb="Wilayah Kerja"
    />

    {{-- ======================================================================= --}}
    {{-- 1. STATISTIK DEMOGRAFI & DESKRIPSI WILAYAH KERJA                        --}}
    {{-- ======================================================================= --}}
    <section class="py-14 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">
        @php
            $ringkasanWilayah = $keteranganWilayah
                ?? \App\Models\ProfilPuskesmas::formatWilayahKerjaSummary($jumlahDesa, $jumlahPenduduk, $profil->luas_wilayah);
        @endphp

        <div class="bg-emerald-50 border border-emerald-200 rounded-2xl p-6 flex items-start gap-4">
            <div class="w-10 h-10 rounded-xl bg-[#2E7D32] text-white flex items-center justify-center flex-shrink-0">
                <span class="material-symbols-outlined text-[22px]">public</span>
            </div>
            <div>
                <h3 class="text-base font-bold text-emerald-950">Keterangan Cakupan Wilayah Kerja</h3>
                <p class="text-sm text-emerald-900/90 mt-1 leading-relaxed">{{ $ringkasanWilayah }}</p>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
            <div class="bg-white rounded-2xl p-6 border border-slate-200/90 shadow-xs">
                <div class="w-11 h-11 rounded-xl bg-emerald-50 text-[#2E7D32] flex items-center justify-center mb-3">
                    <span class="material-symbols-outlined text-[24px]">groups</span>
                </div>
                <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Penduduk Sasaran</p>
                <p class="text-3xl font-extrabold text-slate-900 mt-1">{{ number_format($jumlahPenduduk, 0, ',', '.') }}</p>
                <p class="text-xs text-slate-600 mt-1">Jiwa di wilayah kerja Kecamatan Cilimus</p>
            </div>

            <div class="bg-white rounded-2xl p-6 border border-slate-200/90 shadow-xs">
                <div class="w-11 h-11 rounded-xl bg-emerald-50 text-[#2E7D32] flex items-center justify-center mb-3">
                    <span class="material-symbols-outlined text-[24px]">holiday_village</span>
                </div>
                <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Desa Binaan</p>
                <p class="text-3xl font-extrabold text-slate-900 mt-1">{{ $jumlahDesa }} Desa</p>
                <p class="text-xs text-slate-600 mt-1">Terintegrasi jejaring Pustu &amp; Poskesdes</p>
            </div>

            <div class="bg-white rounded-2xl p-6 border border-slate-200/90 shadow-xs">
                <div class="w-11 h-11 rounded-xl bg-emerald-50 text-[#2E7D32] flex items-center justify-center mb-3">
                    <span class="material-symbols-outlined text-[24px]">child_care</span>
                </div>
                <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Posyandu Aktif</p>
                <p class="text-3xl font-extrabold text-slate-900 mt-1">{{ $jumlahPosyandu }} Unit</p>
                <p class="text-xs text-slate-600 mt-1">Posyandu Balita, Remaja &amp; Terintegrasi ILP</p>
            </div>

            <div class="bg-white rounded-2xl p-6 border border-slate-200/90 shadow-xs">
                <div class="w-11 h-11 rounded-xl bg-emerald-50 text-[#2E7D32] flex items-center justify-center mb-3">
                    <span class="material-symbols-outlined text-[24px]">straighten</span>
                </div>
                <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Luas Wilayah</p>
                <p class="text-3xl font-extrabold text-slate-900 mt-1">{{ $profil->luas_wilayah ?: '14,77 km²' }}</p>
                <p class="text-xs text-slate-600 mt-1">Kawasan kaki Gunung Ciremai, Kuningan</p>
            </div>
        </div>
    </section>

    {{-- ======================================================================= --}}
    {{-- 2. TABEL DESA BINAAN KECAMATAN CILIMUS                                  --}}
    {{-- ======================================================================= --}}
    <section class="bg-slate-50 py-14 border-t border-slate-200/70">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="mb-6">
                <span class="text-xs font-bold uppercase tracking-wider text-[#2E7D32]">Jejaring Pelayanan Primer</span>
                <h3 class="text-2xl font-bold text-slate-900 mt-1">Daftar {{ $jumlahDesa }} Desa Binaan Kecamatan Cilimus</h3>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50">
                            <tr>
                                <th scope="col" class="px-6 py-3.5 text-left text-xs font-bold uppercase tracking-wider text-slate-600">No</th>
                                <th scope="col" class="px-6 py-3.5 text-left text-xs font-bold uppercase tracking-wider text-slate-600">Nama Desa Binaan</th>
                                <th scope="col" class="px-6 py-3.5 text-left text-xs font-bold uppercase tracking-wider text-slate-600">Est. Penduduk</th>
                                <th scope="col" class="px-6 py-3.5 text-center text-xs font-bold uppercase tracking-wider text-slate-600">Posyandu Aktif</th>
                                <th scope="col" class="px-6 py-3.5 text-center text-xs font-bold uppercase tracking-wider text-slate-600">Posbindu PTM</th>
                                <th scope="col" class="px-6 py-3.5 text-left text-xs font-bold uppercase tracking-wider text-slate-600">Bidan Pembina Desa</th>
                                <th scope="col" class="px-6 py-3.5 text-left text-xs font-bold uppercase tracking-wider text-slate-600">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            @forelse($desaList as $index => $desa)
                                @php
                                    $statusClasses = \App\Models\DesaBinaan::badgeClassesForStatus($desa->status);
                                @endphp
                                <tr class="hover:bg-emerald-50/40 transition-colors">
                                    <td class="px-6 py-4 text-slate-500 font-medium">{{ $index + 1 }}</td>
                                    <td class="px-6 py-4 font-bold text-slate-900">{{ $desa->nama_desa }}</td>
                                    <td class="px-6 py-4 text-slate-700">{{ number_format($desa->estimasi_penduduk, 0, ',', '.') }} jiwa</td>
                                    <td class="px-6 py-4 text-center font-semibold text-[#2E7D32]">{{ $desa->posyandu_aktif }}</td>
                                    <td class="px-6 py-4 text-center font-semibold text-slate-700">{{ $desa->posbindu_ptm }}</td>
                                    <td class="px-6 py-4 text-slate-700">{{ $desa->bidan_pembina ?: '-' }}</td>
                                    <td class="px-6 py-4">
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full {{ $statusClasses['badge'] }} text-xs font-semibold whitespace-nowrap">
                                            <span class="w-1.5 h-1.5 rounded-full {{ $statusClasses['dot'] }}"></span>
                                            <span>{{ $desa->status }}</span>
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="px-6 py-10 text-center text-sm text-slate-500">
                                        Belum ada data desa binaan wilayah kerja yang terdaftar.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </section>
</x-app-layout>
