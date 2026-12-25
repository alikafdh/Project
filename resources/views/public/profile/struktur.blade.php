@php
    $sotkPath = $profil->strukt_organisasi ?? null;
    $hasStorageSotk = ! empty($sotkPath)
        && (\Illuminate\Support\Facades\Storage::disk('public')->exists($sotkPath) || file_exists(public_path('storage/' . $sotkPath)));
    $hasDirectSotk = ! empty($sotkPath) && file_exists(public_path($sotkPath));
    $sotkImgUrl = $hasStorageSotk
        ? asset('storage/' . $sotkPath)
        : ($hasDirectSotk ? asset($sotkPath) : null);

    $pegawais = $pegawais ?? collect();
    $pimpinanUtama = $pegawais->where('kategori', 'pimpinan')->values();
    $pjKlaster = $pegawais->whereIn('kategori', ['klaster', 'lintas'])->values();
@endphp

<x-app-layout>
    <x-slot name="title">Struktur Organisasi (SOTK)</x-slot>

    <x-public.profile-tabs
        active="struktur"
        title="Struktur Organisasi UPTD Puskesmas Cilimus"
        subtitle="Bagan tata kelola organisasi berbasis Integrasi Layanan Primer (ILP) sesuai pedoman Kementerian Kesehatan RI."
        breadcrumb="Struktur Organisasi"
    />

    {{-- ======================================================================= --}}
    {{-- 1. DIAGRAM BAGAN SOTK                                                   --}}
    {{-- ======================================================================= --}}
    <section class="py-14 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8"
             x-data="{
                 previewOpen: false,
                 scale: 1,
                 init() {
                     this.$watch('previewOpen', value => document.body.classList.toggle('overflow-hidden', value));
                 },
                 openPreview() {
                     this.scale = 1;
                     this.previewOpen = true;
                 },
                 closePreview() {
                     this.previewOpen = false;
                     this.scale = 1;
                 },
                 zoomStep(delta) {
                     const next = Number((this.scale + delta).toFixed(2));
                     this.scale = Math.min(3, Math.max(0.5, next));
                 },
                 resetScale() {
                     this.scale = 1;
                 }
             }"
             @keydown.escape.window="closePreview()">
        <div class="mb-6">
            <div>
                <span class="text-xs font-bold uppercase tracking-wider text-[#2E7D32]">Hierarki Kemenkes RI &amp; Dinkes Kab. Kuningan</span>
                <h3 class="text-2xl sm:text-3xl font-bold text-slate-900 mt-1">Bagan Struktur Organisasi &amp; Tata Kerja (SOTK)</h3>
                <p class="text-sm text-slate-600 mt-1">
                    Pola pembagian tanggung jawab berbasis klaster siklus hidup (Klaster 1 s/d 4 serta Lintas Klaster Gawat Darurat &amp; Penunjang).
                </p>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4 sm:p-6 overflow-auto">
                @if($sotkImgUrl)
                    <button type="button"
                            @click="openPreview()"
                            aria-label="Klik untuk melihat dan memperbesar bagan struktur organisasi"
                            class="group relative block w-full cursor-zoom-in rounded-xl focus:outline-none focus:ring-2 focus:ring-[#2E7D32]">
                        <img src="{{ $sotkImgUrl }}"
                             alt="Bagan Struktur Organisasi dan Tata Kerja UPTD Puskesmas Cilimus"
                             class="w-full object-contain rounded-xl transition-opacity duration-200 group-hover:opacity-95" />
                        <span class="pointer-events-none absolute bottom-3 right-3 inline-flex items-center gap-1.5 rounded-full bg-slate-900/75 px-3 py-1.5 text-xs font-medium text-white backdrop-blur-xs opacity-90 sm:opacity-0 sm:group-hover:opacity-100 transition-opacity shadow-sm">
                            <span class="material-symbols-outlined text-[16px]">zoom_in</span>
                            <span>Klik untuk perbesar</span>
                        </span>
                    </button>
                @else
                    {{-- Fallback Diagram Hierarki Terstruktur bila gambar belum diunggah di CMS --}}
                    @php
                        $kepala = $pimpinanUtama->get(0);
                        $kasubbag = $pimpinanUtama->get(1);
                    @endphp
                    <div class="p-6 bg-slate-50 rounded-xl border border-slate-200 space-y-6">
                        <div class="max-w-md mx-auto bg-[#003822] text-white rounded-xl p-4 text-center shadow-sm">
                            <p class="text-[11px] uppercase tracking-wider text-emerald-300 font-semibold">Pimpinan Lembaga</p>
                            <p class="text-base font-bold mt-0.5">{{ $kepala->jabatan ?? 'Kepala UPTD Puskesmas Cilimus' }}</p>
                            <p class="text-xs text-emerald-100/90 mt-0.5">{{ $kepala->nama_lengkap ?? 'UPTD Puskesmas Cilimus' }}</p>
                        </div>

                        <div class="max-w-sm mx-auto bg-emerald-50 border-2 border-[#2E7D32] rounded-xl p-3.5 text-center">
                            <p class="text-[11px] uppercase tracking-wider text-[#2E7D32] font-bold">Unsur Administrasi</p>
                            <p class="text-sm font-bold text-slate-900">{{ $kasubbag->jabatan ?? 'Kepala Sub Bagian Tata Usaha' }}</p>
                            <p class="text-xs text-slate-600">{{ $kasubbag->nama_lengkap ?? 'Subbag Tata Usaha' }}</p>
                        </div>

                        @if($pjKlaster->isNotEmpty())
                            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
                                @foreach($pjKlaster->take(5) as $pj)
                                    <div class="bg-white border {{ $pj->kategori === 'lintas' ? 'border-rose-200' : 'border-slate-200' }} rounded-xl p-3.5 text-center shadow-xs">
                                        <span class="inline-block px-2 py-0.5 rounded-full {{ $pj->kategori === 'lintas' ? 'bg-rose-50 text-rose-700' : 'bg-emerald-50 text-[#2E7D32]' }} text-[10px] font-bold mb-1">
                                            {{ $pj->klaster->nama ?? ($pj->kategori === 'lintas' ? 'Lintas Klaster' : 'Klaster ILP') }}
                                        </span>
                                        <p class="text-xs font-bold text-slate-900">{{ $pj->jabatan }}</p>
                                        <p class="text-[11px] text-slate-600 mt-1">{{ $pj->nama_lengkap }}</p>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @endif
        </div>

        @if($sotkImgUrl)
            {{-- Popup Lightbox Bagan SOTK dengan Fitur Zoom --}}
            <div x-show="previewOpen"
                 x-cloak
                 x-transition.opacity.duration.200ms
                 role="dialog"
                 aria-modal="true"
                 aria-label="Pratinjau Bagan Struktur Organisasi"
                 class="fixed inset-0 z-50 flex flex-col bg-slate-950/90 backdrop-blur-xs">
                <div class="flex items-center justify-between gap-3 px-4 sm:px-6 py-3 border-b border-white/10 bg-slate-950/70 text-white">
                    <div class="min-w-0">
                        <p class="text-sm font-semibold truncate">Bagan Struktur Organisasi &amp; Tata Kerja (SOTK)</p>
                        <p class="text-[11px] text-slate-300 hidden sm:block">Gunakan tombol + / - atau gulir mouse untuk memperbesar dan memperkecil bagan</p>
                    </div>

                    <div class="flex items-center gap-1.5 flex-shrink-0">
                        <button type="button"
                                @click="zoomStep(-0.25)"
                                :disabled="scale <= 0.5"
                                title="Perkecil"
                                aria-label="Perkecil bagan"
                                class="w-9 h-9 rounded-lg bg-white/10 hover:bg-white/20 disabled:opacity-40 disabled:cursor-not-allowed flex items-center justify-center transition-colors">
                            <span class="material-symbols-outlined text-[19px]">remove</span>
                        </button>
                        <span class="min-w-[52px] text-center text-xs font-bold tabular-nums text-emerald-300" x-text="Math.round(scale * 100) + '%'">100%</span>
                        <button type="button"
                                @click="zoomStep(0.25)"
                                :disabled="scale >= 3"
                                title="Perbesar"
                                aria-label="Perbesar bagan"
                                class="w-9 h-9 rounded-lg bg-white/10 hover:bg-white/20 disabled:opacity-40 disabled:cursor-not-allowed flex items-center justify-center transition-colors">
                            <span class="material-symbols-outlined text-[19px]">add</span>
                        </button>
                        <button type="button"
                                @click="resetScale()"
                                title="Ukuran Asli"
                                aria-label="Kembalikan ukuran semula"
                                class="h-9 px-2.5 rounded-lg bg-white/10 hover:bg-white/20 text-xs font-semibold flex items-center gap-1 transition-colors">
                            <span class="material-symbols-outlined text-[17px]">restart_alt</span>
                            <span class="hidden sm:inline">Reset</span>
                        </button>
                        <button type="button"
                                @click="closePreview()"
                                title="Tutup"
                                aria-label="Tutup pratinjau bagan"
                                class="w-9 h-9 ml-1 rounded-lg bg-white/10 hover:bg-rose-500/80 flex items-center justify-center transition-colors">
                            <span class="material-symbols-outlined text-[20px]">close</span>
                        </button>
                    </div>
                </div>

                <div class="flex-1 overflow-auto p-4 sm:p-8 flex"
                     @click.self="closePreview()"
                     @wheel.prevent="zoomStep($event.deltaY < 0 ? 0.15 : -0.15)">
                    <img src="{{ $sotkImgUrl }}"
                         alt="Bagan Struktur Organisasi dan Tata Kerja UPTD Puskesmas Cilimus"
                         class="m-auto rounded-lg bg-white shadow-2xl transition-all duration-150 select-none"
                         :style="scale === 1 ? 'max-height: calc(100vh - 7.5rem); max-width: 100%; width: auto;' : `width: ${scale * 100}%; max-width: none; height: auto;`" />
                </div>
            </div>
        @endif
    </section>

    {{-- ======================================================================= --}}
    {{-- 2. TIM PIMPINAN & PENANGGUNG JAWAB KLASTER                              --}}
    {{-- ======================================================================= --}}
    <section class="bg-slate-50 py-14 border-t border-slate-200/70" x-data="{ filter: 'semua' }">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 mb-10">
                <div>
                    <span class="text-xs font-bold uppercase tracking-wider text-[#2E7D32]">Pejabat Struktural &amp; Fungsional</span>
                    <h3 class="text-2xl sm:text-3xl font-bold text-slate-900 mt-1">Tim Pimpinan &amp; Penanggung Jawab Klaster</h3>
                </div>

                {{-- Filter Kategori Jabatan --}}
                <div class="flex flex-wrap items-center gap-2">
                    <button type="button" @click="filter = 'semua'"
                            :class="filter === 'semua' ? 'bg-[#2E7D32] text-white' : 'bg-white text-slate-700 hover:bg-emerald-50 border border-slate-200'"
                            class="px-3.5 py-2 rounded-xl text-xs font-semibold transition-colors">
                        Semua Jabatan
                    </button>
                    <button type="button" @click="filter = 'pimpinan'"
                            :class="filter === 'pimpinan' ? 'bg-[#2E7D32] text-white' : 'bg-white text-slate-700 hover:bg-emerald-50 border border-slate-200'"
                            class="px-3.5 py-2 rounded-xl text-xs font-semibold transition-colors">
                        Pimpinan &amp; TU
                    </button>
                    <button type="button" @click="filter = 'klaster'"
                            :class="filter === 'klaster' ? 'bg-[#2E7D32] text-white' : 'bg-white text-slate-700 hover:bg-emerald-50 border border-slate-200'"
                            class="px-3.5 py-2 rounded-xl text-xs font-semibold transition-colors">
                        Klaster 1 s/d 4
                    </button>
                    <button type="button" @click="filter = 'lintas'"
                            :class="filter === 'lintas' ? 'bg-[#2E7D32] text-white' : 'bg-white text-slate-700 hover:bg-emerald-50 border border-slate-200'"
                            class="px-3.5 py-2 rounded-xl text-xs font-semibold transition-colors">
                        Lintas Klaster
                    </button>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                @forelse($pegawais as $pejabat)
                    @php
                        $fotoExists = ! empty($pejabat->foto) && file_exists(public_path('storage/' . $pejabat->foto));
                        $cleanName = trim(preg_replace('/^(drg?\.|Hj?\.|Ns\.|apt\.|Bd\.)\s*/i', '', $pejabat->nama_lengkap));
                        $parts = preg_split('/\s+/', $cleanName);
                        $inisial = strtoupper(substr($parts[0] ?? 'P', 0, 1) . substr($parts[1] ?? ($parts[0] ?? 'G'), 0, 1));
                        $klasterBadge = $pejabat->klaster->nama ?? match ($pejabat->kategori) {
                            'pimpinan' => 'Pimpinan & Tata Usaha',
                            'lintas'   => 'Lintas Klaster',
                            default    => 'Klaster ILP',
                        };
                        $statusBadge = $pejabat->statusBadgeClasses();
                    @endphp
                    <article x-show="filter === 'semua' || filter === '{{ $pejabat->kategori }}'"
                             x-transition
                             class="bg-white rounded-2xl p-6 border border-slate-200/90 shadow-sm hover:-translate-y-2 hover:shadow-xl transition-all duration-200 flex flex-col justify-between">
                        <div>
                            <div class="flex items-start justify-between gap-3 mb-4">
                                {{-- Foto / Avatar Lingkaran --}}
                                @if($fotoExists)
                                    <img src="{{ asset('storage/' . $pejabat->foto) }}"
                                         alt="{{ $pejabat->nama_lengkap }}"
                                         class="w-16 h-16 rounded-full object-cover ring-4 ring-emerald-50 flex-shrink-0 border border-emerald-200">
                                @else
                                    <div class="w-16 h-16 rounded-full bg-gradient-to-br from-[#003822] to-[#2E7D32] text-white font-bold text-lg flex items-center justify-center ring-4 ring-emerald-50 flex-shrink-0">
                                        {{ $inisial }}
                                    </div>
                                @endif

                                <span class="px-3 py-1 rounded-full text-[11px] font-bold uppercase tracking-wide text-right {{ $pejabat->kategori === 'lintas' ? 'bg-rose-50 text-rose-700' : 'bg-[#ECFDF5] text-[#15803D]' }}">
                                    {{ $klasterBadge }}
                                </span>
                            </div>

                            <h4 class="text-lg font-bold text-slate-900 leading-snug">
                                {{ $pejabat->nama_lengkap }}
                            </h4>
                            <p class="text-sm font-semibold text-[#2E7D32] mt-0.5">
                                {{ $pejabat->jabatan }}
                            </p>

                            <div class="mt-3 pt-3 border-t border-slate-100 space-y-1.5 text-xs text-slate-500">
                                <p><strong class="text-slate-700">NIP:</strong> {{ $pejabat->nip ?? '-' }}</p>
                                <p><strong class="text-slate-700">Gol/Pangkat:</strong> {{ $pejabat->golongan ?? '-' }}</p>
                                <p class="flex items-center gap-1.5">
                                    <strong class="text-slate-700">Status:</strong>
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-semibold border {{ $statusBadge['badge'] }}">
                                        <span class="w-1.5 h-1.5 rounded-full {{ $statusBadge['dot'] }}"></span>
                                        <span>{{ $pejabat->statusLabel() }}</span>
                                    </span>
                                </p>
                            </div>

                            @if($pejabat->tugas)
                                <p class="text-xs sm:text-sm text-slate-600 leading-relaxed mt-3">
                                    {{ $pejabat->tugas }}
                                </p>
                            @endif
                        </div>
                    </article>
                @empty
                    <div class="col-span-full bg-white rounded-2xl p-10 text-center border border-slate-200 text-slate-500 text-sm">
                        Belum ada data pejabat struktur organisasi yang terdaftar.
                    </div>
                @endforelse
            </div>
        </div>
    </section>
</x-app-layout>
