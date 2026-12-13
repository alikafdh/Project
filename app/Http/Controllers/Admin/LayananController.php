<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\JadwalBukaPuskesmas;
use App\Models\KlasterILP;
use App\Models\Layanan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class LayananController extends Controller
{
    /**
     * Validasi payload tambah/ubah layanan poliklinik.
     *
     * @return array<string, mixed>
     */
    private function validateLayanan(Request $request): array
    {
        return $request->validate([
            'nama_poli'      => ['required', 'string', 'max:100'],
            'klaster_id'     => ['required', 'exists:klaster_ilp,id'],
            'jadwal_praktik' => ['required', 'string', 'max:255'],
            'tenaga_medis'   => ['nullable', 'string', 'max:150'],
            'deskripsi'      => ['nullable', 'string'],
            'status'         => ['required', 'in:aktif,nonaktif'],
        ]);
    }

    /**
     * Tampilkan daftar jadwal buka puskesmas serta daftar layanan dan poliklinik.
     */
    public function index(): View
    {
        $layananList = Layanan::with('klaster')->latest()->paginate(10);
        $jadwalBukaList = JadwalBukaPuskesmas::ordered()->get();

        return view('admin.layanan.index', compact('layananList', 'jadwalBukaList'));
    }

    /**
     * Tampilkan form tambah layanan poliklinik baru.
     */
    public function create(): View
    {
        $klasters = KlasterILP::all();

        return view('admin.layanan.create', compact('klasters'));
    }

    /**
     * Simpan data layanan poliklinik baru.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateLayanan($request);
        $validated['slug'] = Str::slug($validated['nama_poli']) . '-' . Str::random(4);

        Layanan::create($validated);

        return redirect()->route('admin.layanan.index')->with('success', 'Layanan poliklinik baru berhasil ditambahkan.');
    }

    /**
     * Tampilkan form ubah data layanan poliklinik.
     */
    public function edit(Layanan $layanan): View
    {
        $klasters = KlasterILP::all();

        return view('admin.layanan.edit', compact('layanan', 'klasters'));
    }

    /**
     * Perbarui data layanan poliklinik.
     */
    public function update(Request $request, Layanan $layanan): RedirectResponse
    {
        $validated = $this->validateLayanan($request);
        $layanan->update($validated);

        return redirect()->route('admin.layanan.index')->with('success', 'Data layanan poliklinik berhasil diperbarui.');
    }

    /**
     * Hapus layanan poliklinik.
     */
    public function destroy(Layanan $layanan): RedirectResponse
    {
        $layanan->delete();

        return redirect()->route('admin.layanan.index')->with('success', 'Layanan poliklinik berhasil dihapus.');
    }
}
