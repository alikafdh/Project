@php
    $homeUrl = \Illuminate\Support\Facades\Route::has('public.home') ? route('public.home') : url('/');
    $postsIndexUrl = \Illuminate\Support\Facades\Route::has('public.posts.index') ? route('public.posts.index') : url('/informasi');
    $hasPostShow = \Illuminate\Support\Facades\Route::has('public.posts.show');
    $hasPostDownload = \Illuminate\Support\Facades\Route::has('public.posts.download');

    $badgeStyle = match ($post->tipe) {
        'laporan' => ['bg' => 'bg-[#ECFDF5] text-[#15803D]', 'label' => 'LAPORAN PROGRAM KERJA', 'grad' => 'from-[#003822] to-[#2E7D32]', 'icon' => 'analytics'],
        'agenda' => ['bg' => 'bg-[#FFF7ED] text-[#EA580C]', 'label' => 'AGENDA KEGIATAN', 'grad' => 'from-orange-600 to-amber-600', 'icon' => 'event'],
        default => ['bg' => 'bg-[#EFF6FF] text-[#1D4ED8]', 'label' => 'BERITA KESEHATAN', 'grad' => 'from-blue-700 to-indigo-700', 'icon' => 'newspaper'],
    };

    $wordCount = str_word_count(strip_tags($post->isi ?? ''));
    $readMinutes = max(1, (int) ceil($wordCount / 200));

    $thumbExists = ! empty($post->foto_thumbnail) && file_exists(public_path('storage/' . $post->foto_thumbnail));

    $pdfExists = ! empty($post->file_pdf) && \Illuminate\Support\Facades\Storage::disk('public')->exists($post->file_pdf);
    $pdfSizeLabel = $pdfExists
        ? number_format(\Illuminate\Support\Facades\Storage::disk('public')->size($post->file_pdf) / 1024, 0) . ' KB'
        : 'Dokumen Resmi PDF';

    $downloadUrl = $hasPostDownload
        ? route('public.posts.download', $post->slug)
        : url('/informasi/' . $post->slug . '/unduh-pdf');

    $shareUrl = urlencode(url()->current());
    $shareTitle = urlencode($post->judul);
@endphp

<x-app-layout>
    <x-slot name="title">{{ $post->judul }}</x-slot>

    <section class="py-10 lg:py-14 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-10">
            {{-- ================================================================= --}}
            {{-- KOLOM UTAMA (70% -> lg:col-span-8)                                --}}
            {{-- ================================================================= --}}
            <article class="lg:col-span-8 space-y-6">
                {{-- Breadcrumb Hierarkis --}}
                <nav aria-label="Breadcrumb" class="flex flex-wrap items-center gap-2 text-xs text-slate-500 font-medium">
                    <a href="{{ $homeUrl }}" class="hover:text-[#2E7D32] transition-colors inline-flex items-center gap-1">
                        <span class="material-symbols-outlined text-[15px]">home</span>
                        <span>Beranda</span>
                    </a>
                    <span>/</span>
                    <a href="{{ $postsIndexUrl }}" class="hover:text-[#2E7D32] transition-colors">Informasi &amp; Publikasi</a>
                    <span>/</span>
                    <a href="{{ $postsIndexUrl . '?tipe=' . $post->tipe }}" class="hover:text-[#2E7D32] transition-colors capitalize">{{ $post->tipe }}</a>
                    <span>/</span>
                    <span class="text-slate-800 font-semibold truncate max-w-xs">{{ $post->judul }}</span>
                </nav>

                {{-- Badge Tipe + Badge Klaster --}}
                <div class="flex flex-wrap items-center gap-2">
                    <span class="px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider {{ $badgeStyle['bg'] }}">
                        {{ $badgeStyle['label'] }}
                    </span>
                    @if($post->klaster)
                        <span class="px-3 py-1 rounded-full bg-slate-100 text-slate-700 text-xs font-semibold">
                            {{ $post->klaster->nama }}
                        </span>
                    @endif
                </div>

                {{-- Judul H1 Besar dan Tebal --}}
                <h1 class="text-2xl sm:text-3xl lg:text-4xl font-extrabold text-slate-900 leading-tight tracking-tight">
                    {{ $post->judul }}
                </h1>

                {{-- Meta Row --}}
                <div class="flex flex-wrap items-center gap-x-5 gap-y-2 py-3 border-y border-slate-200 text-xs sm:text-sm text-slate-600">
                    <span class="inline-flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-[17px] text-[#2E7D32]">calendar_today</span>
                        <span>{{ $post->created_at->translatedFormat('d F Y') }}</span>
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-[17px] text-[#2E7D32]">person</span>
                        <span>{{ $post->author->nama_lengkap ?? 'Humas Puskesmas' }}</span>
                    </span>
                    @if($post->klaster)
                        <span class="inline-flex items-center gap-1.5">
                            <span class="material-symbols-outlined text-[17px] text-[#2E7D32]">hub</span>
                            <span>{{ $post->klaster->nama }}</span>
                        </span>
                    @endif
                    <span class="inline-flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-[17px] text-[#2E7D32]">schedule</span>
                        <span>{{ $readMinutes }} menit baca</span>
                    </span>
                </div>

                {{-- Foto Utama Resolusi Tinggi --}}
                <figure class="overflow-hidden rounded-2xl shadow-sm border border-slate-200 bg-gradient-to-br {{ $badgeStyle['grad'] }}">
                    @if($thumbExists)
                        <img src="{{ asset('storage/' . $post->foto_thumbnail) }}"
                             alt="{{ $post->judul }}"
                             class="aspect-video w-full object-cover rounded-2xl">
                    @else
                        <div class="aspect-video w-full flex flex-col items-center justify-center text-white/90 p-6">
                            <span class="material-symbols-outlined text-[56px]">{{ $badgeStyle['icon'] }}</span>
                            <span class="text-xs font-bold uppercase tracking-wider mt-2">{{ $badgeStyle['label'] }}</span>
                        </div>
                    @endif
                </figure>

                {{-- KHUSUS TIPE LAPORAN --}}
                @if($post->tipe === 'laporan')
                    <div class="space-y-4">
                        <div class="bg-[#ECFDF5] border border-emerald-200 rounded-2xl p-6 space-y-2">
                            <div class="flex items-center gap-2 text-[#15803D] text-xs font-bold uppercase tracking-wider">
                                <span class="material-symbols-outlined text-[18px]">verified</span>
                                <span>Laporan Akuntabilitas Kinerja</span>
                            </div>
                            <p class="text-sm sm:text-base text-emerald-950 font-semibold">
                                Periode Pelaksanaan: {{ $post->periode_bulan }} {{ $post->periode_tahun }}
                            </p>
                            <p class="text-xs sm:text-sm text-emerald-900/80">
                                Dokumen publikasi resmi UPTD Puskesmas Cilimus sebagai bentuk transparansi capaian program kerja kesehatan masyarakat.
                            </p>
                        </div>

                        @if($post->file_pdf)
                            <div class="bg-white border border-slate-200 rounded-2xl p-5 shadow-xs flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                                <div class="flex items-center gap-4 min-w-0">
                                    <div class="w-12 h-12 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center flex-shrink-0">
                                        <span class="material-symbols-outlined text-[28px]">picture_as_pdf</span>
                                    </div>
                                    <div class="min-w-0">
                                        <p class="text-sm font-bold text-slate-900 truncate">{{ basename($post->file_pdf) }}</p>
                                        <p class="text-xs text-slate-500 mt-0.5">Format PDF • {{ $pdfSizeLabel }}</p>
                                    </div>
                                </div>

                                <a href="{{ $downloadUrl }}"
                                   class="inline-flex items-center justify-center gap-2 bg-[#2E7D32] hover:bg-[#1B5E20] text-white font-semibold px-5 py-2.5 rounded-xl text-sm flex-shrink-0 transition-colors">
                                    <span class="material-symbols-outlined text-[18px]">download</span>
                                    <span>Unduh Laporan Lengkap</span>
                                </a>
                            </div>
                        @endif
                    </div>
                @endif

                {{-- KHUSUS TIPE AGENDA --}}
                @if($post->tipe === 'agenda')
                    <div class="bg-[#FFF7ED] border border-orange-200 rounded-2xl p-6 space-y-4">
                        <div class="flex items-center gap-2 text-[#EA580C] text-xs font-bold uppercase tracking-wider">
                            <span class="material-symbols-outlined text-[18px]">event_available</span>
                            <span>Informasi Jadwal Kegiatan</span>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 text-sm">
                            <div class="bg-white/80 rounded-xl p-3.5 border border-orange-200/70">
                                <p class="text-xs font-bold text-[#EA580C] uppercase">Tanggal &amp; Waktu</p>
                                <p class="font-semibold text-slate-900 mt-1">
                                    {{ $post->waktu_kegiatan ? $post->waktu_kegiatan->translatedFormat('d F Y, H:i') . ' WIB' : '-' }}
                                </p>
                            </div>
                            <div class="bg-white/80 rounded-xl p-3.5 border border-orange-200/70">
                                <p class="text-xs font-bold text-[#EA580C] uppercase">Lokasi</p>
                                <p class="font-semibold text-slate-900 mt-1">{{ $post->lokasi_kegiatan ?? 'UPTD Puskesmas Cilimus' }}</p>
                            </div>
                            <div class="bg-white/80 rounded-xl p-3.5 border border-orange-200/70">
                                <p class="text-xs font-bold text-[#EA580C] uppercase">Sasaran</p>
                                <p class="font-semibold text-slate-900 mt-1">{{ $post->sasaran_peserta ?? 'Masyarakat Umum' }}</p>
                            </div>
                        </div>
                    </div>
                @endif

                {{-- Badan Artikel (Narasi HTML WYSIWYG + Grafik Pencapaian di Dalam Isi Laporan) --}}
                <div class="bg-white rounded-2xl p-6 sm:p-8 border border-slate-200/90 shadow-xs space-y-8">
                    <div class="space-y-4 text-slate-700 text-base leading-relaxed [&_h2]:text-xl [&_h2]:font-bold [&_h2]:text-slate-900 [&_h3]:text-lg [&_h3]:font-bold [&_h3]:text-slate-900 [&_ul]:list-disc [&_ul]:pl-5 [&_ol]:list-decimal [&_ol]:pl-5 [&_blockquote]:border-l-4 [&_blockquote]:border-[#2E7D32] [&_blockquote]:pl-4 [&_blockquote]:italic [&_a]:text-[#2E7D32] [&_a]:underline [&_figure]:my-4 [&_img]:rounded-xl [&_img]:max-w-full [&_img]:h-auto [&_img]:mx-auto [&_img]:shadow-xs [&_figcaption]:text-center [&_figcaption]:text-xs [&_figcaption]:text-slate-500 [&_figcaption]:mt-2">
                        {!! $post->isi !!}
                    </div>

                    @if($post->tipe === 'laporan' && ! empty($post->grafik_data['items']))
                        @php
                            $grafikBadge = $post->grafik_data['badge'] ?? 'Grafik Pencapaian Kerja';
                            $grafikJudul = $post->grafik_data['judul'] ?? 'Grafik Pencapaian Program Kerja';
                            $grafikTipe = $post->grafik_data['tipe'] ?? 'bar';
                            $grafikSeri = (int) ($post->grafik_data['seri'] ?? 2);
                            $grafikSatuan = (string) ($post->grafik_data['satuan'] ?? '%');
                            $grafikModeNilai = $post->grafik_data['mode_nilai'] ?? ($grafikSatuan === '%' ? 'persen' : 'jumlah');
                            $labelIndikator = $post->grafik_data['label_indikator'] ?? 'Indikator Program';
                            $labelTarget = $post->grafik_data['label_target'] ?? 'Target';
                            $labelRealisasi = $post->grafik_data['label_realisasi'] ?? ($grafikSeri === 1 ? 'Jumlah' : 'Realisasi');

                            if (! in_array($grafikTipe, ['bar', 'horizontal', 'line', 'doughnut'], true)) {
                                $grafikTipe = 'bar';
                            }

                            if (! in_array($grafikSeri, [1, 2], true)) {
                                $grafikSeri = 2;
                            }

                            $unitSuffix = $grafikSatuan === '' ? '' : ($grafikSatuan === '%' ? '%' : ' ' . $grafikSatuan);
                            $fmtNum = function (float $n): string {
                                $isInt = abs($n - round($n)) < 0.00001;
                                return number_format($n, $isInt ? 0 : 1, ',', '.');
                            };

                            $grafikItems = collect($post->grafik_data['items']);
                            $totalTarget = $grafikItems->sum(fn ($i) => (float) ($i['target'] ?? 0));
                            $totalRealisasi = $grafikItems->sum(fn ($i) => (float) ($i['realisasi'] ?? 0));
                            $rataTarget = (float) ($grafikItems->avg('target') ?? 0);
                            $rataRealisasi = (float) ($grafikItems->avg('realisasi') ?? 0);
                            $jumlahTercapai = $grafikItems->filter(fn ($i) => (float) ($i['realisasi'] ?? 0) >= (float) ($i['target'] ?? 0))->count();
                        @endphp

                        <div class="pt-6 border-t border-slate-200 space-y-5">
                            <div class="space-y-1">
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-[#ECFDF5] text-[#15803D] text-[11px] font-bold uppercase tracking-wider">
                                    <span class="material-symbols-outlined text-[14px]">bar_chart</span>
                                    <span>{{ $grafikBadge }}</span>
                                </span>
                                <h2 class="text-lg sm:text-xl font-bold text-slate-900">{{ $grafikJudul }}</h2>
                            </div>

                            {{-- Ringkasan Cepat --}}
                            <div class="flex flex-wrap items-center gap-2 text-xs">
                                @if($grafikModeNilai === 'persen')
                                    @if($grafikSeri === 2)
                                        <span class="px-3 py-1.5 rounded-xl bg-slate-100 text-slate-700 font-semibold">
                                            Rata-rata {{ $labelTarget }}: {{ $fmtNum($rataTarget) }}{{ $unitSuffix }}
                                        </span>
                                    @endif
                                    <span class="px-3 py-1.5 rounded-xl bg-emerald-50 text-[#003822] font-bold">
                                        Rata-rata {{ $labelRealisasi }}: {{ $fmtNum($rataRealisasi) }}{{ $unitSuffix }}
                                    </span>
                                @else
                                    @if($grafikSeri === 2)
                                        <span class="px-3 py-1.5 rounded-xl bg-slate-100 text-slate-700 font-semibold">
                                            Total {{ $labelTarget }}: {{ $fmtNum($totalTarget) }}{{ $unitSuffix }}
                                        </span>
                                    @endif
                                    <span class="px-3 py-1.5 rounded-xl bg-emerald-50 text-[#003822] font-bold">
                                        Total {{ $labelRealisasi }}: {{ $fmtNum($totalRealisasi) }}{{ $unitSuffix }}
                                    </span>
                                    <span class="px-3 py-1.5 rounded-xl bg-slate-100 text-slate-700 font-semibold">
                                        Rata-rata {{ $labelRealisasi }}: {{ $fmtNum($rataRealisasi) }}{{ $unitSuffix }}
                                    </span>
                                @endif
                                @if($grafikSeri === 2)
                                    <span class="px-3 py-1.5 rounded-xl bg-[#ECFDF5] text-[#15803D] font-bold">
                                        {{ $jumlahTercapai }}/{{ $grafikItems->count() }} ≥ {{ $labelTarget }}
                                    </span>
                                @endif
                            </div>

                            {{-- Canvas Grafik Interaktif Multi-Mode --}}
                            <div class="rounded-2xl border border-slate-200 bg-slate-50/60 p-4 sm:p-5 space-y-3">
                                <div class="w-full overflow-x-auto">
                                    <div class="min-w-[480px] relative">
                                        <canvas id="laporanGrafikCanvas" class="w-full block"></canvas>
                                        <div id="laporanGrafikTooltip"
                                             class="pointer-events-none hidden absolute z-20 px-3 py-2 rounded-xl bg-white border border-slate-200 shadow-md text-xs space-y-0.5">
                                        </div>
                                    </div>
                                </div>

                                <div class="flex flex-wrap items-center justify-between gap-3 pt-2 border-t border-slate-200/80 text-xs text-slate-600">
                                    <div id="laporanGrafikLegend" class="flex flex-wrap items-center gap-4"></div>
                                    <span class="text-[11px] text-slate-500">Arahkan kursor ke grafik untuk detail angka</span>
                                </div>
                            </div>

                            {{-- Tabel Rincian Angka (Kolom Mengikuti Nama Seri dengan Garis Tabel Rapi) --}}
                            <div class="overflow-x-auto rounded-xl border border-slate-300 shadow-xs">
                                <table class="w-full text-left border-collapse text-xs sm:text-sm">
                                    <thead class="bg-slate-100/90 text-slate-700 text-xs border-b border-slate-300">
                                        <tr class="divide-x divide-slate-200">
                                            <th class="py-2.5 px-3 font-bold text-center w-12">No</th>
                                            <th class="py-2.5 px-4 font-bold">{{ $labelIndikator }}</th>
                                            @if($grafikSeri === 2)
                                                <th class="py-2.5 px-4 font-bold text-right whitespace-nowrap">{{ $labelTarget }}</th>
                                            @endif
                                            <th class="py-2.5 px-4 font-bold text-right whitespace-nowrap">{{ $labelRealisasi }}</th>
                                            @if($grafikSeri === 2)
                                                <th class="py-2.5 px-4 font-bold text-center whitespace-nowrap">Status</th>
                                            @endif
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-200 bg-white">
                                        @foreach($grafikItems as $item)
                                            @php
                                                $target = (float) ($item['target'] ?? 0);
                                                $realisasi = (float) ($item['realisasi'] ?? 0);
                                                $tercapai = $realisasi >= $target;
                                            @endphp
                                            <tr class="divide-x divide-slate-200 hover:bg-slate-50/70 transition-colors">
                                                <td class="py-2.5 px-3 text-center text-slate-500 font-medium tabular-nums">{{ $loop->iteration }}</td>
                                                <td class="py-2.5 px-4 font-semibold text-slate-800">{{ $item['label'] }}</td>
                                                @if($grafikSeri === 2)
                                                    <td class="py-2.5 px-4 text-right text-slate-600 tabular-nums whitespace-nowrap">{{ $fmtNum($target) }}{{ $unitSuffix }}</td>
                                                @endif
                                                <td class="py-2.5 px-4 text-right font-bold text-slate-900 tabular-nums whitespace-nowrap">{{ $fmtNum($realisasi) }}{{ $unitSuffix }}</td>
                                                @if($grafikSeri === 2)
                                                    <td class="py-2.5 px-4 text-center whitespace-nowrap">
                                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold {{ $tercapai ? 'bg-[#ECFDF5] text-[#15803D]' : 'bg-amber-50 text-amber-700' }}">
                                                            {{ $tercapai ? '≥ ' . $labelTarget : '< ' . $labelTarget }}
                                                        </span>
                                                    </td>
                                                @endif
                                            </tr>
                                        @endforeach
                                    </tbody>
                                    <tfoot class="bg-slate-50 border-t-2 border-slate-300 text-xs sm:text-sm">
                                        <tr class="divide-x divide-slate-200">
                                            <td colspan="2" class="py-2.5 px-4 font-bold text-slate-900">
                                                {{ $grafikModeNilai === 'persen' ? 'Rata-rata Capaian' : 'Total Jumlah' }} ({{ $grafikItems->count() }} Item)
                                            </td>
                                            @if($grafikSeri === 2)
                                                <td class="py-2.5 px-4 text-right font-semibold text-slate-700 tabular-nums whitespace-nowrap">
                                                    {{ $fmtNum($grafikModeNilai === 'persen' ? $rataTarget : $totalTarget) }}{{ $unitSuffix }}
                                                </td>
                                            @endif
                                            <td class="py-2.5 px-4 text-right font-extrabold text-[#2E7D32] tabular-nums whitespace-nowrap">
                                                {{ $fmtNum($grafikModeNilai === 'persen' ? $rataRealisasi : $totalRealisasi) }}{{ $unitSuffix }}
                                            </td>
                                            @if($grafikSeri === 2)
                                                <td class="py-2.5 px-4 text-center font-semibold text-slate-600 whitespace-nowrap">
                                                    {{ $jumlahTercapai }}/{{ $grafikItems->count() }} Tercapai
                                                </td>
                                            @endif
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                        </div>

                        @push('scripts')
                            <script>
                                document.addEventListener('DOMContentLoaded', function () {
                                    const canvas = document.getElementById('laporanGrafikCanvas');
                                    const tooltip = document.getElementById('laporanGrafikTooltip');
                                    const legendBox = document.getElementById('laporanGrafikLegend');
                                    if (!canvas) return;

                                    const ctx = canvas.getContext('2d');
                                    const items = @json($grafikItems->values());
                                    const satuan = @json($grafikSatuan);
                                    const unitSuffix = @json($unitSuffix);
                                    const modeNilai = @json($grafikModeNilai);
                                    const seriCount = @json($grafikSeri);
                                    const labelTarget = @json($labelTarget);
                                    const labelRealisasi = @json($labelRealisasi);
                                    const currentMode = @json($grafikTipe);
                                    let hitRegions = [];

                                    const palette = ['#2E7D32', '#1D4ED8', '#EA580C', '#0D9488', '#7C3AED', '#D97706', '#059669', '#0284C7'];
                                    const valPool = seriCount === 2
                                        ? items.flatMap(i => [Number(i.target || 0), Number(i.realisasi || 0)])
                                        : items.map(i => Number(i.realisasi || 0));
                                    const maxRaw = Math.max(1, ...valPool);

                                    const numFormatter = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 1 });
                                    const fmtNumOnly = (v) => {
                                        const n = Number(v || 0);
                                        return numFormatter.format(Math.abs(n - Math.round(n)) < 0.00001 ? Math.round(n) : Number(n.toFixed(1)));
                                    };
                                    const fmtVal = (v) => fmtNumOnly(v) + unitSuffix;

                                    function computeNiceAxis(rawMax, isPercent) {
                                        if (isPercent && rawMax <= 100) {
                                            return { step: 25, maxY: 100, ticks: [0, 25, 50, 75, 100] };
                                        }
                                        const targetMax = Math.max(4, rawMax * 1.15);
                                        const rawStep = targetMax / 4;
                                        const mag = Math.pow(10, Math.floor(Math.log10(rawStep)));
                                        const norm = rawStep / mag;
                                        let niceNorm = 10;
                                        if (norm <= 1) niceNorm = 1;
                                        else if (norm <= 2) niceNorm = 2;
                                        else if (norm <= 2.5) niceNorm = 2.5;
                                        else if (norm <= 5) niceNorm = 5;

                                        let step = Math.max(1, niceNorm * mag);
                                        if (step * 4 < rawMax * 1.08) {
                                            step = niceNorm === 2.5 ? 5 * mag : (niceNorm === 2 ? 2.5 * mag : (niceNorm === 1 ? 2 * mag : 10 * mag));
                                            step = Math.max(1, Math.ceil(step));
                                        }
                                        const ticks = [0, step, step * 2, step * 3, step * 4];
                                        return { step, maxY: step * 4, ticks };
                                    }

                                    const axis = computeNiceAxis(maxRaw, modeNilai === 'persen');
                                    const maxY = axis.maxY;

                                    function drawLabelHalo(text, x, y, fill, font, align = 'center', baseline = 'middle', haloColor = '#f8fafc') {
                                        ctx.save();
                                        ctx.font = font;
                                        ctx.textAlign = align;
                                        ctx.textBaseline = baseline;
                                        ctx.strokeStyle = haloColor;
                                        ctx.lineWidth = 4;
                                        ctx.lineJoin = 'round';
                                        ctx.strokeText(text, x, y);
                                        ctx.fillStyle = fill;
                                        ctx.fillText(text, x, y);
                                        ctx.restore();
                                    }

                                    function updateLegend() {
                                        if (!legendBox) return;
                                        if (currentMode === 'doughnut') {
                                            legendBox.innerHTML = items.map((item, idx) => `
                                                <span class="inline-flex items-center gap-1.5">
                                                    <span class="w-3 h-3 rounded-full inline-block" style="background:${palette[idx % palette.length]}"></span>
                                                    <span>${item.label}: <strong>${fmtVal(item.realisasi)}</strong></span>
                                                </span>
                                            `).join('');
                                        } else if (currentMode === 'line') {
                                            if (seriCount === 1) {
                                                legendBox.innerHTML = `
                                                    <span class="inline-flex items-center gap-1.5">
                                                        <span class="w-4 h-0.5 bg-[#2E7D32] inline-block rounded-full"></span>
                                                        <span>${labelRealisasi}</span>
                                                    </span>
                                                `;
                                            } else {
                                                legendBox.innerHTML = `
                                                    <span class="inline-flex items-center gap-1.5">
                                                        <span class="w-4 h-0.5 bg-[#2E7D32] inline-block rounded-full"></span>
                                                        <span>${labelRealisasi}</span>
                                                    </span>
                                                    <span class="inline-flex items-center gap-1.5">
                                                        <span class="w-4 border-t-2 border-dashed border-[#94A3B8] inline-block"></span>
                                                        <span>${labelTarget}</span>
                                                    </span>
                                                `;
                                            }
                                        } else if (seriCount === 1) {
                                            legendBox.innerHTML = `
                                                <span class="inline-flex items-center gap-1.5">
                                                    <span class="w-3 h-3 rounded-sm bg-[#2E7D32] inline-block"></span>
                                                    <span>${labelRealisasi}</span>
                                                </span>
                                            `;
                                        } else {
                                            legendBox.innerHTML = `
                                                <span class="inline-flex items-center gap-1.5">
                                                    <span class="w-3 h-3 rounded-sm bg-[#2E7D32] inline-block"></span>
                                                    <span>${labelRealisasi} (≥ ${labelTarget})</span>
                                                </span>
                                                <span class="inline-flex items-center gap-1.5">
                                                    <span class="w-3 h-3 rounded-sm bg-[#D97706] inline-block"></span>
                                                    <span>${labelRealisasi} (&lt; ${labelTarget})</span>
                                                </span>
                                                <span class="inline-flex items-center gap-1.5">
                                                    <span class="w-3 h-3 rounded-sm bg-[#94A3B8] inline-block"></span>
                                                    <span>${labelTarget}</span>
                                                </span>
                                            `;
                                        }
                                    }

                                    function draw() {
                                        const dpr = window.devicePixelRatio || 1;
                                        const w = Math.max(480, canvas.parentElement.clientWidth);
                                        const h = currentMode === 'horizontal' ? Math.max(260, items.length * 48 + 54) : 290;

                                        canvas.width = w * dpr;
                                        canvas.height = h * dpr;
                                        canvas.style.width = w + 'px';
                                        canvas.style.height = h + 'px';

                                        ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
                                        ctx.clearRect(0, 0, w, h);
                                        hitRegions = [];
                                        updateLegend();

                                        if (currentMode === 'doughnut') {
                                            const total = items.reduce((s, i) => s + Math.max(0, Number(i.realisasi || 0)), 0) || 1;
                                            const cx = w / 2;
                                            const cy = h / 2;
                                            const outerR = Math.min(w, h) * 0.38;
                                            const innerR = outerR * 0.58;
                                            let startAngle = -Math.PI / 2;

                                            items.forEach((item, idx) => {
                                                const val = Math.max(0, Number(item.realisasi || 0));
                                                const slice = (val / total) * Math.PI * 2;
                                                const endAngle = startAngle + slice;
                                                const color = palette[idx % palette.length];

                                                ctx.fillStyle = color;
                                                ctx.beginPath();
                                                ctx.arc(cx, cy, outerR, startAngle, endAngle);
                                                ctx.arc(cx, cy, innerR, endAngle, startAngle, true);
                                                ctx.closePath();
                                                ctx.fill();

                                                ctx.strokeStyle = '#ffffff';
                                                ctx.lineWidth = 2;
                                                ctx.stroke();

                                                const mid = (startAngle + endAngle) / 2;
                                                if (slice >= 0.28) {
                                                    const lx = cx + Math.cos(mid) * ((innerR + outerR) / 2);
                                                    const ly = cy + Math.sin(mid) * ((innerR + outerR) / 2);
                                                    ctx.fillStyle = '#ffffff';
                                                    ctx.font = 'bold 11px Inter, system-ui, sans-serif';
                                                    ctx.textAlign = 'center';
                                                    ctx.textBaseline = 'middle';
                                                    ctx.fillText(fmtVal(val), lx, ly);
                                                }

                                                hitRegions.push({
                                                    type: 'arc',
                                                    cx, cy, innerR, outerR, startAngle, endAngle,
                                                    tx: cx + Math.cos(mid) * (outerR * 0.78),
                                                    ty: cy + Math.sin(mid) * (outerR * 0.78),
                                                    title: String(item.label || ''),
                                                    detail: `${labelRealisasi}: ${fmtVal(val)} (${((val / total) * 100).toFixed(1)}%)`
                                                });

                                                startAngle = endAngle;
                                            });

                                            ctx.fillStyle = '#0f172a';
                                            ctx.font = 'bold 15px Inter, system-ui, sans-serif';
                                            ctx.textAlign = 'center';
                                            ctx.textBaseline = 'middle';
                                            ctx.fillText(fmtVal(total), cx, cy - 8);
                                            ctx.fillStyle = '#64748b';
                                            ctx.font = '11px Inter, system-ui, sans-serif';
                                            ctx.fillText(`Total ${labelRealisasi}`, cx, cy + 10);
                                            return;
                                        }

                                        if (currentMode === 'horizontal') {
                                            ctx.font = 'bold 11px Inter, system-ui, sans-serif';
                                            const maxValLabelW = Math.ceil(ctx.measureText(fmtVal(maxY)).width);
                                            ctx.font = '600 11px Inter, system-ui, sans-serif';
                                            const maxItemLabelW = Math.max(80, ...items.map(i => {
                                                const lbl = String(i.label || '');
                                                const s = lbl.length > 20 ? lbl.slice(0, 19) + '…' : lbl;
                                                return ctx.measureText(s).width;
                                            }));

                                            const pad = {
                                                top: 18,
                                                right: Math.max(76, maxValLabelW + 20),
                                                bottom: 36,
                                                left: Math.min(185, Math.max(120, Math.ceil(maxItemLabelW) + 18))
                                            };
                                            const pw = w - pad.left - pad.right;
                                            const ph = h - pad.top - pad.bottom;

                                            ctx.font = '11px Inter, system-ui, sans-serif';
                                            axis.ticks.forEach((val) => {
                                                const x = pad.left + (val / maxY) * pw;
                                                ctx.strokeStyle = val === 0 ? '#cbd5e1' : '#e2e8f0';
                                                ctx.lineWidth = val === 0 ? 1.5 : 1;
                                                ctx.beginPath();
                                                ctx.moveTo(x, pad.top);
                                                ctx.lineTo(x, pad.top + ph);
                                                ctx.stroke();

                                                ctx.fillStyle = '#64748b';
                                                ctx.textAlign = 'center';
                                                ctx.textBaseline = 'top';
                                                ctx.fillText(fmtVal(val), x, pad.top + ph + 8);
                                            });

                                            ctx.strokeStyle = '#cbd5e1';
                                            ctx.lineWidth = 1.5;
                                            ctx.beginPath();
                                            ctx.moveTo(pad.left, pad.top + ph);
                                            ctx.lineTo(pad.left + pw, pad.top + ph);
                                            ctx.stroke();

                                            const rowH = ph / items.length;
                                            const barH = seriCount === 2 ? Math.min(15, Math.max(8, rowH * 0.28)) : Math.min(22, Math.max(12, rowH * 0.45));

                                            items.forEach((item, idx) => {
                                                const target = Number(item.target || 0);
                                                const realisasi = Number(item.realisasi || 0);
                                                const cy = pad.top + rowH * idx + rowH / 2;

                                                const label = String(item.label || '');
                                                const shortLabel = label.length > 20 ? label.slice(0, 19) + '…' : label;
                                                ctx.fillStyle = '#334155';
                                                ctx.font = '600 11px Inter, system-ui, sans-serif';
                                                ctx.textAlign = 'right';
                                                ctx.textBaseline = 'middle';
                                                ctx.fillText(shortLabel, pad.left - 10, cy);

                                                const wr = (realisasi / maxY) * pw;
                                                if (seriCount === 2) {
                                                    const wt = (target / maxY) * pw;
                                                    ctx.fillStyle = '#94a3b8';
                                                    ctx.beginPath();
                                                    ctx.roundRect(pad.left, cy - barH - 2, wt, barH, [0, 4, 4, 0]);
                                                    ctx.fill();

                                                    ctx.fillStyle = '#64748b';
                                                    ctx.font = '600 10px Inter, system-ui, sans-serif';
                                                    ctx.textAlign = 'left';
                                                    ctx.textBaseline = 'middle';
                                                    ctx.fillText(fmtVal(target), pad.left + wt + 6, cy - barH / 2 - 2);

                                                    ctx.fillStyle = realisasi >= target ? '#2E7D32' : '#d97706';
                                                    ctx.beginPath();
                                                    ctx.roundRect(pad.left, cy + 2, wr, barH, [0, 4, 4, 0]);
                                                    ctx.fill();

                                                    ctx.fillStyle = '#0f172a';
                                                    ctx.font = 'bold 11px Inter, system-ui, sans-serif';
                                                    ctx.textAlign = 'left';
                                                    ctx.textBaseline = 'middle';
                                                    ctx.fillText(fmtVal(realisasi), pad.left + wr + 6, cy + 2 + barH / 2);

                                                    hitRegions.push({
                                                        type: 'rect',
                                                        x: pad.left, y: cy - rowH / 2, w: pw, h: rowH,
                                                        tx: pad.left + Math.max(wt, wr) * 0.6, ty: cy,
                                                        title: label,
                                                        detail: `${labelRealisasi}: ${fmtVal(realisasi)} | ${labelTarget}: ${fmtVal(target)}`
                                                    });
                                                } else {
                                                    ctx.fillStyle = '#2E7D32';
                                                    ctx.beginPath();
                                                    ctx.roundRect(pad.left, cy - barH / 2, wr, barH, [0, 4, 4, 0]);
                                                    ctx.fill();

                                                    ctx.fillStyle = '#0f172a';
                                                    ctx.font = 'bold 11px Inter, system-ui, sans-serif';
                                                    ctx.textAlign = 'left';
                                                    ctx.textBaseline = 'middle';
                                                    ctx.fillText(fmtVal(realisasi), pad.left + wr + 6, cy);

                                                    hitRegions.push({
                                                        type: 'rect',
                                                        x: pad.left, y: cy - rowH / 2, w: pw, h: rowH,
                                                        tx: pad.left + wr * 0.6, ty: cy,
                                                        title: label,
                                                        detail: `${labelRealisasi}: ${fmtVal(realisasi)}`
                                                    });
                                                }
                                            });
                                            return;
                                        }

                                        // Vertical Bar & Line: measure Y-axis label width so numbers never clip
                                        ctx.font = '12px Inter, system-ui, sans-serif';
                                        const maxYLabelW = Math.max(...axis.ticks.map(t => ctx.measureText(fmtVal(t)).width));
                                        const pad = {
                                            top: 32,
                                            right: 24,
                                            bottom: 44,
                                            left: Math.max(60, Math.ceil(maxYLabelW) + 16)
                                        };
                                        const pw = w - pad.left - pad.right;
                                        const ph = h - pad.top - pad.bottom;

                                        axis.ticks.forEach((val) => {
                                            const y = pad.top + ph - (val / maxY) * ph;
                                            ctx.strokeStyle = val === 0 ? '#cbd5e1' : '#e2e8f0';
                                            ctx.lineWidth = val === 0 ? 1.5 : 1;
                                            ctx.beginPath();
                                            ctx.moveTo(pad.left, y);
                                            ctx.lineTo(pad.left + pw, y);
                                            ctx.stroke();

                                            ctx.fillStyle = '#64748b';
                                            ctx.font = '11px Inter, system-ui, sans-serif';
                                            ctx.textAlign = 'right';
                                            ctx.textBaseline = 'middle';
                                            ctx.fillText(fmtVal(val), pad.left - 8, y);
                                        });

                                        // Y-axis vertical line
                                        ctx.strokeStyle = '#cbd5e1';
                                        ctx.lineWidth = 1.5;
                                        ctx.beginPath();
                                        ctx.moveTo(pad.left, pad.top);
                                        ctx.lineTo(pad.left, pad.top + ph);
                                        ctx.stroke();

                                        if (currentMode === 'line') {
                                            const xInset = items.length > 1 ? Math.max(36, Math.min(64, pw * 0.12)) : pw / 2;
                                            const innerW = Math.max(1, pw - xInset * 2);
                                            const stepX = items.length > 1 ? innerW / (items.length - 1) : 0;

                                            const ptsTarget = items.map((item, idx) => ({
                                                x: items.length > 1 ? pad.left + xInset + stepX * idx : pad.left + pw / 2,
                                                y: pad.top + ph - (Number(item.target || 0) / maxY) * ph,
                                                val: Number(item.target || 0)
                                            }));
                                            const ptsReal = items.map((item, idx) => ({
                                                x: items.length > 1 ? pad.left + xInset + stepX * idx : pad.left + pw / 2,
                                                y: pad.top + ph - (Number(item.realisasi || 0) / maxY) * ph,
                                                val: Number(item.realisasi || 0),
                                                label: String(item.label || '')
                                            }));

                                            if (seriCount === 2) {
                                                ctx.save();
                                                ctx.setLineDash([5, 4]);
                                                ctx.strokeStyle = '#94a3b8';
                                                ctx.lineWidth = 2;
                                                ctx.beginPath();
                                                ptsTarget.forEach((p, i) => i === 0 ? ctx.moveTo(p.x, p.y) : ctx.lineTo(p.x, p.y));
                                                ctx.stroke();
                                                ctx.restore();
                                            }

                                            ctx.strokeStyle = '#2E7D32';
                                            ctx.lineWidth = 3;
                                            ctx.beginPath();
                                            ptsReal.forEach((p, i) => i === 0 ? ctx.moveTo(p.x, p.y) : ctx.lineTo(p.x, p.y));
                                            ctx.stroke();

                                            ptsReal.forEach((p, idx) => {
                                                const pt = ptsTarget[idx];
                                                if (seriCount === 2) {
                                                    ctx.fillStyle = '#94a3b8';
                                                    ctx.beginPath();
                                                    ctx.arc(pt.x, pt.y, 4.5, 0, Math.PI * 2);
                                                    ctx.fill();
                                                }

                                                ctx.fillStyle = '#2E7D32';
                                                ctx.beginPath();
                                                ctx.arc(p.x, p.y, 5, 0, Math.PI * 2);
                                                ctx.fill();

                                                // Position point numbers smartly so higher dot label stays above & lower dot label stays below
                                                if (seriCount === 2) {
                                                    const realHigher = p.y <= pt.y;
                                                    const yRealLbl = realHigher ? Math.max(pad.top + 8, p.y - 14) : Math.min(pad.top + ph - 10, p.y + 15);
                                                    let yTargetLbl = realHigher ? Math.min(pad.top + ph - 10, pt.y + 15) : Math.max(pad.top + 8, pt.y - 14);
                                                    if (Math.abs(yRealLbl - yTargetLbl) < 14) {
                                                        yTargetLbl = realHigher ? Math.min(pad.top + ph - 10, yRealLbl + 16) : Math.max(pad.top + 8, yRealLbl - 16);
                                                    }
                                                    drawLabelHalo(fmtVal(pt.val), pt.x, yTargetLbl, '#475569', '600 10px Inter, system-ui, sans-serif');
                                                    drawLabelHalo(fmtVal(p.val), p.x, yRealLbl, '#0f172a', 'bold 11px Inter, system-ui, sans-serif');
                                                } else {
                                                    const yRealLbl = Math.max(pad.top + 8, p.y - 14);
                                                    drawLabelHalo(fmtVal(p.val), p.x, yRealLbl, '#0f172a', 'bold 11px Inter, system-ui, sans-serif');
                                                }

                                                ctx.fillStyle = '#475569';
                                                ctx.font = '11px Inter, system-ui, sans-serif';
                                                ctx.textAlign = 'center';
                                                ctx.textBaseline = 'top';
                                                const shortLabel = p.label.length > 14 ? p.label.slice(0, 13) + '…' : p.label;
                                                ctx.fillText(shortLabel, p.x, pad.top + ph + 10);

                                                const bandW = items.length > 1 ? stepX : pw;
                                                hitRegions.push({
                                                    type: 'rect',
                                                    x: p.x - bandW / 2, y: pad.top, w: bandW, h: ph,
                                                    tx: p.x, ty: seriCount === 2 ? Math.min(p.y, pt.y) : p.y,
                                                    title: p.label,
                                                    detail: seriCount === 2
                                                        ? `${labelRealisasi}: ${fmtVal(p.val)} | ${labelTarget}: ${fmtVal(pt.val)}`
                                                        : `${labelRealisasi}: ${fmtVal(p.val)}`
                                                });
                                            });
                                            return;
                                        }

                                        // Default: Batang Vertikal ('bar')
                                        const gw = pw / items.length;
                                        const bw = seriCount === 2 ? Math.min(44, Math.max(16, gw * 0.24)) : Math.min(52, Math.max(22, gw * 0.42));
                                        const gap = seriCount === 2 ? Math.min(20, Math.max(6, gw * 0.08)) : 0;

                                        items.forEach((item, idx) => {
                                            const target = Number(item.target || 0);
                                            const realisasi = Number(item.realisasi || 0);
                                            const cx = pad.left + gw * idx + gw / 2;
                                            const hr = (realisasi / maxY) * ph;
                                            const yr = pad.top + ph - hr;

                                            if (seriCount === 2) {
                                                const ht = (target / maxY) * ph;
                                                const yt = pad.top + ph - ht;
                                                const xTarget = cx - bw / 2 - gap / 2;
                                                const xReal = cx + gap / 2 + bw / 2;

                                                ctx.fillStyle = '#94a3b8';
                                                ctx.beginPath();
                                                ctx.roundRect(cx - bw - gap / 2, yt, bw, ht, [4, 4, 0, 0]);
                                                ctx.fill();

                                                ctx.fillStyle = realisasi >= target ? '#2E7D32' : '#d97706';
                                                ctx.beginPath();
                                                ctx.roundRect(cx + gap / 2, yr, bw, hr, [4, 4, 0, 0]);
                                                ctx.fill();

                                                const txtTarget = fmtVal(target);
                                                const txtReal = fmtVal(realisasi);
                                                ctx.font = 'bold 11px Inter, system-ui, sans-serif';
                                                const minCenterDist = (ctx.measureText(txtTarget).width + ctx.measureText(txtReal).width) / 2 + 8;

                                                let yTargetLbl = yt - 8;
                                                const yRealLbl = yr - 8;
                                                if ((xReal - xTarget) < minCenterDist && Math.abs(yTargetLbl - yRealLbl) < 15) {
                                                    yTargetLbl = Math.max(pad.top + 8, Math.min(yt, yr) - 22);
                                                }

                                                ctx.fillStyle = '#64748b';
                                                ctx.font = '600 10px Inter, system-ui, sans-serif';
                                                ctx.textAlign = 'center';
                                                ctx.textBaseline = 'bottom';
                                                ctx.fillText(txtTarget, xTarget, yTargetLbl);

                                                ctx.fillStyle = '#0f172a';
                                                ctx.font = 'bold 11px Inter, system-ui, sans-serif';
                                                ctx.textAlign = 'center';
                                                ctx.textBaseline = 'bottom';
                                                ctx.fillText(txtReal, xReal, yRealLbl);

                                                hitRegions.push({
                                                    type: 'rect',
                                                    x: cx - gw / 2, y: pad.top, w: gw, h: ph,
                                                    tx: cx, ty: Math.min(yr, yt),
                                                    title: String(item.label || ''),
                                                    detail: `${labelRealisasi}: ${fmtVal(realisasi)} | ${labelTarget}: ${fmtVal(target)}`
                                                });
                                            } else {
                                                ctx.fillStyle = '#2E7D32';
                                                ctx.beginPath();
                                                ctx.roundRect(cx - bw / 2, yr, bw, hr, [4, 4, 0, 0]);
                                                ctx.fill();

                                                ctx.fillStyle = '#0f172a';
                                                ctx.font = 'bold 11px Inter, system-ui, sans-serif';
                                                ctx.textAlign = 'center';
                                                ctx.textBaseline = 'bottom';
                                                ctx.fillText(fmtVal(realisasi), cx, yr - 8);

                                                hitRegions.push({
                                                    type: 'rect',
                                                    x: cx - gw / 2, y: pad.top, w: gw, h: ph,
                                                    tx: cx, ty: yr,
                                                    title: String(item.label || ''),
                                                    detail: `${labelRealisasi}: ${fmtVal(realisasi)}`
                                                });
                                            }

                                            ctx.fillStyle = '#475569';
                                            ctx.font = '11px Inter, system-ui, sans-serif';
                                            ctx.textAlign = 'center';
                                            ctx.textBaseline = 'top';
                                            const label = String(item.label || '');
                                            const shortLabel = label.length > 14 ? label.slice(0, 13) + '…' : label;
                                            ctx.fillText(shortLabel, cx, pad.top + ph + 10);
                                        });
                                    }

                                    canvas.addEventListener('mousemove', function (e) {
                                        const rect = canvas.getBoundingClientRect();
                                        const mx = e.clientX - rect.left;
                                        const my = e.clientY - rect.top;

                                        const hit = hitRegions.find(r => {
                                            if (r.type === 'arc') {
                                                const dx = mx - r.cx;
                                                const dy = my - r.cy;
                                                const dist = Math.hypot(dx, dy);
                                                if (dist < r.innerR || dist > r.outerR) return false;
                                                let ang = Math.atan2(dy, dx);
                                                if (ang < -Math.PI / 2) ang += Math.PI * 2;
                                                return ang >= r.startAngle && ang <= r.endAngle;
                                            }
                                            return mx >= r.x && mx <= r.x + r.w && my >= r.y && my <= r.y + r.h;
                                        });

                                        if (hit) {
                                            tooltip.innerHTML = `<div class="font-bold text-slate-900">${hit.title}</div><div class="text-slate-600">${hit.detail}</div>`;
                                            tooltip.classList.remove('hidden');
                                            tooltip.style.left = Math.min(rect.width - 210, Math.max(8, hit.tx - 80)) + 'px';
                                            tooltip.style.top = Math.max(4, hit.ty - 48) + 'px';
                                        } else {
                                            tooltip.classList.add('hidden');
                                        }
                                    });

                                    canvas.addEventListener('mouseleave', () => tooltip.classList.add('hidden'));
                                    window.addEventListener('resize', draw);
                                    draw();
                                });
                            </script>
                        @endpush
                    @endif
                </div>

                {{-- Tombol Bagikan (Share) --}}
                <div class="bg-white rounded-2xl p-5 border border-slate-200/90 flex flex-wrap items-center justify-between gap-4">
                    <span class="text-sm font-bold text-slate-800">Bagikan informasi ini:</span>
                    <div class="flex flex-wrap items-center gap-3">
                        <a href="https://wa.me/?text={{ $shareTitle }}%20{{ $shareUrl }}"
                           target="_blank"
                           rel="noopener noreferrer"
                           class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-[#25D366] hover:bg-[#1ebe5d] text-white text-xs sm:text-sm font-semibold transition-colors">
                            <span>WhatsApp</span>
                        </a>
                        <a href="https://www.facebook.com/sharer/sharer.php?u={{ $shareUrl }}"
                           target="_blank"
                           rel="noopener noreferrer"
                           class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-[#1877F2] hover:bg-[#1565d8] text-white text-xs sm:text-sm font-semibold transition-colors">
                            <span>Facebook</span>
                        </a>
                    </div>
                </div>
            </article>

            {{-- ================================================================= --}}
            {{-- SIDEBAR STICKY (30% -> lg:col-span-4)                             --}}
            {{-- ================================================================= --}}
            <aside class="lg:col-span-4 lg:sticky lg:top-28 space-y-6 self-start">
                {{-- Widget 1: Kategori Informasi --}}
                <div class="bg-white rounded-2xl p-6 border border-slate-200/90 shadow-xs space-y-4">
                    <h2 class="text-base font-bold text-slate-900 flex items-center gap-2">
                        <span class="material-symbols-outlined text-[20px] text-[#2E7D32]">category</span>
                        <span>Kategori Informasi</span>
                    </h2>
                    <ul class="space-y-2 text-sm">
                        <li>
                            <a href="{{ $postsIndexUrl . '?tipe=laporan' }}"
                               class="flex items-center justify-between px-3.5 py-2.5 rounded-xl bg-[#ECFDF5] text-[#15803D] font-semibold hover:bg-emerald-100 transition-colors">
                                <span>Laporan Program Kerja</span>
                                <span class="material-symbols-outlined text-[18px]">chevron_right</span>
                            </a>
                        </li>
                        <li>
                            <a href="{{ $postsIndexUrl . '?tipe=berita' }}"
                               class="flex items-center justify-between px-3.5 py-2.5 rounded-xl bg-[#EFF6FF] text-[#1D4ED8] font-semibold hover:bg-blue-100 transition-colors">
                                <span>Berita Kesehatan</span>
                                <span class="material-symbols-outlined text-[18px]">chevron_right</span>
                            </a>
                        </li>
                        <li>
                            <a href="{{ $postsIndexUrl . '?tipe=agenda' }}"
                               class="flex items-center justify-between px-3.5 py-2.5 rounded-xl bg-[#FFF7ED] text-[#EA580C] font-semibold hover:bg-orange-100 transition-colors">
                                <span>Agenda Kegiatan</span>
                                <span class="material-symbols-outlined text-[18px]">chevron_right</span>
                            </a>
                        </li>
                    </ul>
                </div>

                {{-- Widget 2: 5 Artikel & Publikasi Terbaru --}}
                <div class="bg-white rounded-2xl p-6 border border-slate-200/90 shadow-xs space-y-4">
                    <h2 class="text-base font-bold text-slate-900 flex items-center gap-2">
                        <span class="material-symbols-outlined text-[20px] text-[#2E7D32]">newspaper</span>
                        <span>Artikel &amp; Publikasi Terbaru</span>
                    </h2>

                    <div class="space-y-3">
                        @forelse($artikelTerbaru as $item)
                            @php
                                $itemThumbExists = ! empty($item->foto_thumbnail) && file_exists(public_path('storage/' . $item->foto_thumbnail));
                                $itemUrl = $hasPostShow ? route('public.posts.show', $item->slug) : url('/informasi/' . $item->slug);
                            @endphp
                            <a href="{{ $itemUrl }}"
                               class="group flex items-start gap-3 p-2 rounded-xl hover:bg-slate-50 transition-colors">
                                <div class="w-16 h-12 rounded-lg bg-emerald-700 overflow-hidden flex-shrink-0 flex items-center justify-center text-white">
                                    @if($itemThumbExists)
                                        <img src="{{ asset('storage/' . $item->foto_thumbnail) }}"
                                             alt="{{ $item->judul }}"
                                             class="w-full h-full object-cover">
                                    @else
                                        <span class="material-symbols-outlined text-[20px]">article</span>
                                    @endif
                                </div>
                                <div class="min-w-0 flex-1">
                                    <p class="text-xs font-bold text-slate-900 group-hover:text-[#2E7D32] line-clamp-2 leading-snug">
                                        {{ $item->judul }}
                                    </p>
                                    <p class="text-[11px] text-slate-500 mt-1">
                                        {{ $item->created_at->format('d M Y') }}
                                    </p>
                                </div>
                            </a>
                        @empty
                            <p class="text-xs text-slate-500">Belum ada publikasi lainnya.</p>
                        @endforelse
                    </div>
                </div>

                {{-- Widget 3: Tautan 5 Klaster ILP Puskesmas --}}
                <div class="bg-white rounded-2xl p-6 border border-slate-200/90 shadow-xs space-y-4">
                    <h2 class="text-base font-bold text-slate-900 flex items-center gap-2">
                        <span class="material-symbols-outlined text-[20px] text-[#2E7D32]">hub</span>
                        <span>Klaster ILP Puskesmas</span>
                    </h2>

                    <ul class="space-y-2 text-sm">
                        @foreach($klasters as $k)
                            <li>
                                <a href="{{ $postsIndexUrl . '?klaster=' . $k->slug }}"
                                   class="flex items-center justify-between gap-2 px-3 py-2 rounded-xl border border-slate-200/70 hover:border-[#2E7D32] hover:bg-emerald-50/50 text-slate-700 hover:text-[#003822] transition-all">
                                    <span class="text-xs font-semibold truncate">{{ $k->nama }}</span>
                                    <span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 text-[11px] font-bold">
                                        {{ $k->posts_count ?? 0 }}
                                    </span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </aside>
        </div>
    </section>
</x-app-layout>
