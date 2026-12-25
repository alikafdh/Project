<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\KlasterILP;
use App\Models\Post;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PostManageController extends Controller
{
    /**
     * Tampilkan daftar informasi / publikasi dengan filter dan pencarian.
     */
    public function index(Request $request): View
    {
        $query = Post::with(['klaster', 'author'])->latest();

        if ($request->filled('tipe')) {
            $query->where('tipe', $request->tipe);
        }

        if ($request->filled('klaster_id')) {
            $query->where('klaster_id', $request->klaster_id);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('search')) {
            $query->where('judul', 'like', '%' . $request->search . '%');
        }

        $posts = $query->paginate(10)->withQueryString();

        // Data statistik ringkas untuk kartu metrik atas
        $totalPosts = Post::count();
        $publishedPosts = Post::where('status', 'published')->count();
        $draftPosts = Post::where('status', 'draft')->count();
        $totalViews = Post::sum('views');

        $klasters = KlasterILP::all();

        return view('admin.posts.index', compact(
            'posts',
            'klasters',
            'totalPosts',
            'publishedPosts',
            'draftPosts',
            'totalViews'
        ));
    }

    /**
     * Tampilkan formulir pembuatan konten baru.
     */
    public function create(): View
    {
        $klasters = KlasterILP::all();

        return view('admin.posts.create', compact('klasters'));
    }

    /**
     * Simpan konten baru ke basis data.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate($this->buildValidationRules($request));

        // Auto-slug dari judul dengan penanganan benturan unik
        $baseSlug = Str::slug($request->judul);
        $slug = $baseSlug;
        $counter = 1;
        while (Post::where('slug', $slug)->exists()) {
            $slug = $baseSlug . '-' . $counter;
            $counter++;
        }
        $validated['slug'] = $slug;

        // Sanitasi dasar HTML untuk konten teks kaya
        $validated['isi'] = Post::sanitizeRichText($validated['isi']);

        // Handle upload foto_thumbnail (disimpan di storage/app/public/thumbnails)
        if ($request->hasFile('foto_thumbnail')) {
            $validated['foto_thumbnail'] = $request->file('foto_thumbnail')->store('thumbnails', 'public');
        }

        // Handle khusus tipe laporan (PDF disimpan di storage/app/public/laporan)
        if ($request->tipe === 'laporan') {
            if ($request->hasFile('file_pdf')) {
                $validated['file_pdf'] = $request->file('file_pdf')->store('laporan', 'public');
            }
            $validated['grafik_data'] = $this->extractGrafikData($request);
            // Bersihkan field agenda
            $validated['waktu_kegiatan'] = null;
            $validated['lokasi_kegiatan'] = null;
            $validated['sasaran_peserta'] = null;
        } elseif ($request->tipe === 'agenda') {
            // Bersihkan field laporan
            $validated['file_pdf'] = null;
            $validated['periode_bulan'] = null;
            $validated['periode_tahun'] = null;
            $validated['grafik_data'] = null;
        } else {
            // Berita: bersihkan field laporan dan agenda
            $validated['file_pdf'] = null;
            $validated['periode_bulan'] = null;
            $validated['periode_tahun'] = null;
            $validated['grafik_data'] = null;
            $validated['waktu_kegiatan'] = null;
            $validated['lokasi_kegiatan'] = null;
            $validated['sasaran_peserta'] = null;
        }

        // Simpan admin_id = auth()->id()
        $validated['admin_id'] = auth()->id();

        Post::create($validated);

        return redirect()->route('admin.posts.index')->with('success', 'Konten publikasi baru berhasil disimpan.');
    }

    /**
     * Tampilkan formulir edit konten.
     */
    public function edit(Post $post): View
    {
        $klasters = KlasterILP::all();

        return view('admin.posts.edit', compact('post', 'klasters'));
    }

    /**
     * Perbarui data konten yang ada.
     */
    public function update(Request $request, Post $post): RedirectResponse
    {
        $validated = $request->validate($this->buildValidationRules($request));

        // Jika judul berubah, perbarui slug secara aman
        if ($post->judul !== $request->judul) {
            $baseSlug = Str::slug($request->judul);
            $slug = $baseSlug;
            $counter = 1;
            while (Post::where('slug', $slug)->where('id', '!=', $post->id)->exists()) {
                $slug = $baseSlug . '-' . $counter;
                $counter++;
            }
            $validated['slug'] = $slug;
        }

        $validated['isi'] = Post::sanitizeRichText($validated['isi']);

        // Upload foto thumbnail baru jika ada
        if ($request->hasFile('foto_thumbnail')) {
            if ($post->foto_thumbnail && Storage::disk('public')->exists($post->foto_thumbnail)) {
                Storage::disk('public')->delete($post->foto_thumbnail);
            }
            $validated['foto_thumbnail'] = $request->file('foto_thumbnail')->store('thumbnails', 'public');
        }

        // Upload dokumen PDF baru jika ada
        if ($request->tipe === 'laporan') {
            if ($request->hasFile('file_pdf')) {
                if ($post->file_pdf && Storage::disk('public')->exists($post->file_pdf)) {
                    Storage::disk('public')->delete($post->file_pdf);
                }
                $validated['file_pdf'] = $request->file('file_pdf')->store('laporan', 'public');
            }
            $validated['grafik_data'] = $this->extractGrafikData($request);
            $validated['waktu_kegiatan'] = null;
            $validated['lokasi_kegiatan'] = null;
            $validated['sasaran_peserta'] = null;
        } elseif ($request->tipe === 'agenda') {
            $validated['file_pdf'] = null;
            $validated['periode_bulan'] = null;
            $validated['periode_tahun'] = null;
            $validated['grafik_data'] = null;
        } else {
            $validated['file_pdf'] = null;
            $validated['periode_bulan'] = null;
            $validated['periode_tahun'] = null;
            $validated['grafik_data'] = null;
            $validated['waktu_kegiatan'] = null;
            $validated['lokasi_kegiatan'] = null;
            $validated['sasaran_peserta'] = null;
        }

        $post->update($validated);

        return redirect()->route('admin.posts.index')->with('success', 'Konten publikasi berhasil diperbarui.');
    }

    /**
     * Unggah gambar sisipan di dalam editor teks kaya Trix pada form post.
     */
    public function uploadAttachment(Request $request): JsonResponse
    {
        $request->validate([
            'file' => ['required', 'image', 'mimes:jpeg,jpg,png,webp,gif', 'max:5120'],
        ]);

        $path = $request->file('file')->store('uploads/posts', 'public');
        $url = asset('storage/' . $path);

        return response()->json([
            'url'  => $url,
            'href' => $url,
        ]);
    }

    /**
     * Susun aturan validasi pembuatan dan pembaruan konten publikasi.
     *
     * @return array<string, array<int, string>>
     */
    private function buildValidationRules(Request $request): array
    {
        $rules = [
            'judul'          => ['required', 'string', 'max:255'],
            'tipe'           => ['required', 'in:laporan,berita,agenda'],
            'status'         => ['required', 'in:draft,published'],
            'isi'            => ['required', 'string'],
            'klaster_id'     => ['nullable', 'exists:klaster_ilp,id'],
            'foto_thumbnail' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
        ];

        if ($request->tipe === 'laporan') {
            $rules['file_pdf']                 = ['nullable', 'mimes:pdf', 'max:10240'];
            $rules['periode_bulan']            = ['nullable', 'string', 'max:20'];
            $rules['periode_tahun']            = ['nullable', 'integer', 'min:2020', 'max:2099'];
            $rules['grafik_badge']             = ['nullable', 'string', 'max:60'];
            $rules['grafik_judul']             = ['nullable', 'string', 'max:150'];
            $rules['grafik_tipe']              = ['nullable', 'in:bar,horizontal,line,doughnut'];
            $rules['grafik_mode_nilai']        = ['nullable', 'in:persen,jumlah'];
            $rules['grafik_seri']              = ['nullable', 'in:1,2'];
            $rules['grafik_satuan']            = ['nullable', 'string', 'max:20'];
            $rules['grafik_label_indikator']   = ['nullable', 'string', 'max:60'];
            $rules['grafik_label_target']      = ['nullable', 'string', 'max:40'];
            $rules['grafik_label_realisasi']   = ['nullable', 'string', 'max:40'];
            $rules['grafik_items']             = ['nullable', 'array', 'max:12'];
            $rules['grafik_items.*.label']     = ['nullable', 'string', 'max:80'];
            $rules['grafik_items.*.target']    = ['nullable', 'numeric', 'min:0'];
            $rules['grafik_items.*.realisasi'] = ['nullable', 'numeric', 'min:0'];
        } elseif ($request->tipe === 'agenda') {
            $rules['waktu_kegiatan']  = ['nullable', 'date'];
            $rules['lokasi_kegiatan'] = ['nullable', 'string', 'max:255'];
            $rules['sasaran_peserta'] = ['nullable', 'string', 'max:255'];
        }

        return $rules;
    }

    /**
     * Susun payload JSON grafik pencapaian kerja dari input form laporan.
     *
     * @return array{
     *     badge: string,
     *     judul: string,
     *     tipe: string,
     *     mode_nilai: string,
     *     seri: int,
     *     satuan: string,
     *     label_indikator: string,
     *     label_target: string,
     *     label_realisasi: string,
     *     items: array<int, array{label: string, target: float, realisasi: float}>
     * }|null
     */
    private function extractGrafikData(Request $request): ?array
    {
        $rawItems = $request->input('grafik_items', []);
        if (! is_array($rawItems)) {
            return null;
        }

        $items = [];
        foreach ($rawItems as $row) {
            $label = trim((string) ($row['label'] ?? ''));
            if ($label === '') {
                continue;
            }

            $items[] = [
                'label'     => $label,
                'target'    => (float) ($row['target'] ?? 0),
                'realisasi' => (float) ($row['realisasi'] ?? 0),
            ];
        }

        if ($items === []) {
            return null;
        }

        $badge = trim((string) $request->input('grafik_badge', ''));
        $judul = trim((string) $request->input('grafik_judul', ''));
        $tipe = (string) $request->input('grafik_tipe', 'bar');
        $modeNilai = (string) $request->input('grafik_mode_nilai', 'persen');
        $seri = (int) $request->input('grafik_seri', 2);
        $satuan = trim((string) $request->input('grafik_satuan', ''));
        $labelIndikator = trim((string) $request->input('grafik_label_indikator', ''));
        $labelTarget = trim((string) $request->input('grafik_label_target', ''));
        $labelRealisasi = trim((string) $request->input('grafik_label_realisasi', ''));

        if (! in_array($tipe, ['bar', 'horizontal', 'line', 'doughnut'], true)) {
            $tipe = 'bar';
        }

        if (! in_array($modeNilai, ['persen', 'jumlah'], true)) {
            $modeNilai = $satuan === '%' ? 'persen' : 'jumlah';
        }

        if ($modeNilai === 'persen') {
            $satuan = '%';
        }

        if (! in_array($seri, [1, 2], true)) {
            $seri = 2;
        }

        return [
            'badge'           => $badge !== '' ? $badge : 'Grafik Pencapaian Kerja',
            'judul'           => $judul !== '' ? $judul : 'Grafik Pencapaian Program Kerja',
            'tipe'            => $tipe,
            'mode_nilai'      => $modeNilai,
            'seri'            => $seri,
            'satuan'          => $satuan,
            'label_indikator' => $labelIndikator !== '' ? $labelIndikator : 'Indikator Program',
            'label_target'    => $labelTarget !== '' ? $labelTarget : 'Target',
            'label_realisasi' => $labelRealisasi !== '' ? $labelRealisasi : ($seri === 1 ? 'Jumlah' : 'Realisasi'),
            'items'           => $items,
        ];
    }

    /**
     * Hapus konten beserta berkas yang terkait.
     */
    public function destroy(Post $post): RedirectResponse
    {
        if ($post->foto_thumbnail && Storage::disk('public')->exists($post->foto_thumbnail)) {
            Storage::disk('public')->delete($post->foto_thumbnail);
        }

        if ($post->file_pdf && Storage::disk('public')->exists($post->file_pdf)) {
            Storage::disk('public')->delete($post->file_pdf);
        }

        $post->delete();

        return redirect()->route('admin.posts.index')->with('success', 'Konten berhasil dihapus.');
    }
}
