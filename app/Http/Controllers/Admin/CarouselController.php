<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Carousel;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class CarouselController extends Controller
{
    /**
     * Tampilkan daftar gambar banner carousel beranda.
     */
    public function index(Request $request): View
    {
        $query = Carousel::query()
            ->orderBy('urutan', 'asc')
            ->orderBy('id', 'asc');

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $carousels = $query->paginate(10)->withQueryString();

        $totalCarousels = Carousel::count();
        $aktifCount = Carousel::where('status', 'aktif')->count();
        $nonaktifCount = Carousel::where('status', 'nonaktif')->count();

        return view('admin.carousel.index', compact(
            'carousels',
            'totalCarousels',
            'aktifCount',
            'nonaktifCount'
        ));
    }

    /**
     * Tampilkan formulir unggah banner carousel baru.
     */
    public function create(): View
    {
        $nextUrutan = ((int) Carousel::max('urutan')) + 1;

        return view('admin.carousel.create', compact('nextUrutan'));
    }

    /**
     * Simpan gambar banner carousel baru ke basis data.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'gambar' => ['required', 'image', 'mimes:jpeg,png,jpg,webp', 'max:4096'],
            'urutan' => ['required', 'integer', 'min:0', 'max:65535'],
            'status' => ['required', 'in:aktif,nonaktif'],
        ]);

        $validated['gambar'] = $request->file('gambar')->store('uploads/carousel', 'public');

        Carousel::create($validated);

        return redirect()->route('admin.carousel.index')->with('success', 'Banner carousel beranda berhasil ditambahkan.');
    }

    /**
     * Alihkan tampilan detail ke halaman ubah banner carousel.
     */
    public function show(Carousel $carousel): RedirectResponse
    {
        return redirect()->route('admin.carousel.edit', $carousel);
    }

    /**
     * Tampilkan formulir ubah banner carousel.
     */
    public function edit(Carousel $carousel): View
    {
        return view('admin.carousel.edit', compact('carousel'));
    }

    /**
     * Perbarui gambar, urutan, atau status banner carousel.
     */
    public function update(Request $request, Carousel $carousel): RedirectResponse
    {
        $validated = $request->validate([
            'gambar' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:4096'],
            'urutan' => ['required', 'integer', 'min:0', 'max:65535'],
            'status' => ['required', 'in:aktif,nonaktif'],
        ]);

        if ($request->hasFile('gambar')) {
            if ($carousel->gambar && Storage::disk('public')->exists($carousel->gambar)) {
                Storage::disk('public')->delete($carousel->gambar);
            }
            $validated['gambar'] = $request->file('gambar')->store('uploads/carousel', 'public');
        }

        $carousel->update($validated);

        return redirect()->route('admin.carousel.index')->with('success', 'Banner carousel beranda berhasil diperbarui.');
    }

    /**
     * Hapus data banner carousel beserta berkas gambarnya.
     */
    public function destroy(Carousel $carousel): RedirectResponse
    {
        if ($carousel->gambar && Storage::disk('public')->exists($carousel->gambar)) {
            Storage::disk('public')->delete($carousel->gambar);
        }

        $carousel->delete();

        return redirect()->route('admin.carousel.index')->with('success', 'Banner carousel beranda berhasil dihapus.');
    }
}
