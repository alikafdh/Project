<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\KlasterILP;
use App\Models\Pegawai;
use App\Models\ProfilPuskesmas;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PegawaiController extends Controller
{
    /**
     * Tampilkan daftar pegawai dan pejabat struktur organisasi.
     */
    public function index(Request $request): View
    {
        $query = Pegawai::with('klaster')
            ->orderBy('urutan', 'asc')
            ->orderBy('id', 'asc');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('nama_lengkap', 'like', "%{$search}%")
                    ->orWhere('nip', 'like', "%{$search}%")
                    ->orWhere('jabatan', 'like', "%{$search}%");
            });
        }

        if ($request->filled('kategori')) {
            $query->where('kategori', $request->kategori);
        }

        if ($request->filled('klaster_id')) {
            $query->where('klaster_id', $request->klaster_id);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $pegawais = $query->paginate(10)->withQueryString();
        $klasters = KlasterILP::orderBy('id')->get();
        $profil = ProfilPuskesmas::first() ?? new ProfilPuskesmas();

        $totalPegawai = Pegawai::count();
        $aktifCount = Pegawai::where('status', 'aktif')->count();
        $nonaktifCount = Pegawai::where('status', 'nonaktif')->count();
        $pimpinanCount = Pegawai::where('kategori', 'pimpinan')->count();

        return view('admin.pegawai.index', compact(
            'pegawais',
            'klasters',
            'profil',
            'totalPegawai',
            'aktifCount',
            'nonaktifCount',
            'pimpinanCount'
        ));
    }

    /**
     * Tampilkan formulir penambahan data pegawai baru.
     */
    public function create(): View
    {
        $klasters = KlasterILP::orderBy('id')->get();
        $nextUrutan = ((int) Pegawai::max('urutan')) + 1;

        return view('admin.pegawai.create', compact('klasters', 'nextUrutan'));
    }

    /**
     * Simpan data pegawai baru ke basis data.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama_lengkap' => ['required', 'string', 'max:150'],
            'nip'          => ['nullable', 'string', 'max:30', 'unique:pegawais,nip'],
            'jabatan'      => ['required', 'string', 'max:150'],
            'golongan'     => ['nullable', 'string', 'max:50'],
            'kategori'     => ['required', 'in:pimpinan,klaster,lintas'],
            'tugas'        => ['nullable', 'string', 'max:2000'],
            'klaster_id'   => ['nullable', 'exists:klaster_ilp,id'],
            'urutan'       => ['required', 'integer', 'min:0', 'max:65535'],
            'status'       => ['required', 'in:aktif,nonaktif'],
            'foto'         => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
        ]);

        if ($request->hasFile('foto')) {
            $validated['foto'] = $request->file('foto')->store('uploads/pegawai', 'public');
        }

        Pegawai::create($validated);

        return redirect()->route('admin.pegawai.index')->with('success', 'Data pegawai dan struktur organisasi berhasil ditambahkan.');
    }

    /**
     * Alihkan tampilan detail ke halaman ubah pegawai.
     */
    public function show(Pegawai $pegawai): RedirectResponse
    {
        return redirect()->route('admin.pegawai.edit', $pegawai);
    }

    /**
     * Tampilkan formulir ubah data pegawai.
     */
    public function edit(Pegawai $pegawai): View
    {
        $klasters = KlasterILP::orderBy('id')->get();

        return view('admin.pegawai.edit', compact('pegawai', 'klasters'));
    }

    /**
     * Perbarui data pegawai pada basis data.
     */
    public function update(Request $request, Pegawai $pegawai): RedirectResponse
    {
        $validated = $request->validate([
            'nama_lengkap' => ['required', 'string', 'max:150'],
            'nip'          => ['nullable', 'string', 'max:30', Rule::unique('pegawais', 'nip')->ignore($pegawai->id)],
            'jabatan'      => ['required', 'string', 'max:150'],
            'golongan'     => ['nullable', 'string', 'max:50'],
            'kategori'     => ['required', 'in:pimpinan,klaster,lintas'],
            'tugas'        => ['nullable', 'string', 'max:2000'],
            'klaster_id'   => ['nullable', 'exists:klaster_ilp,id'],
            'urutan'       => ['required', 'integer', 'min:0', 'max:65535'],
            'status'       => ['required', 'in:aktif,nonaktif'],
            'foto'         => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
        ]);

        if ($request->hasFile('foto')) {
            if ($pegawai->foto && Storage::disk('public')->exists($pegawai->foto)) {
                Storage::disk('public')->delete($pegawai->foto);
            }
            $validated['foto'] = $request->file('foto')->store('uploads/pegawai', 'public');
        }

        $pegawai->update($validated);

        return redirect()->route('admin.pegawai.index')->with('success', 'Data pegawai berhasil diperbarui.');
    }

    /**
     * Hapus data pegawai beserta berkas foto terkait.
     */
    public function destroy(Pegawai $pegawai): RedirectResponse
    {
        if ($pegawai->foto && Storage::disk('public')->exists($pegawai->foto)) {
            Storage::disk('public')->delete($pegawai->foto);
        }

        $pegawai->delete();

        return redirect()->route('admin.pegawai.index')->with('success', 'Data pegawai berhasil dihapus.');
    }

    /**
     * Unggah atau perbarui gambar Bagan Struktur Organisasi (SOTK).
     */
    public function updateBagan(Request $request): RedirectResponse
    {
        $request->validate([
            'strukt_organisasi' => ['required', 'image', 'mimes:png,jpg,jpeg,webp', 'max:4096'],
        ]);

        $profil = ProfilPuskesmas::first();

        if (! $profil) {
            $profil = new ProfilPuskesmas([
                'visi' => 'UPTD Puskesmas Cilimus',
                'misi' => [],
            ]);
        }

        if ($profil->strukt_organisasi && Storage::disk('public')->exists($profil->strukt_organisasi)) {
            Storage::disk('public')->delete($profil->strukt_organisasi);
        }

        $profil->strukt_organisasi = $request->file('strukt_organisasi')->store('uploads/profil', 'public');
        $profil->save();

        return redirect()->route('admin.pegawai.index')->with('success', 'Bagan Struktur Organisasi (SOTK) berhasil diperbarui.');
    }

    /**
     * Hapus gambar Bagan Struktur Organisasi (SOTK).
     */
    public function destroyBagan(): RedirectResponse
    {
        $profil = ProfilPuskesmas::first();

        if ($profil) {
            if ($profil->strukt_organisasi && Storage::disk('public')->exists($profil->strukt_organisasi)) {
                Storage::disk('public')->delete($profil->strukt_organisasi);
            }
            $profil->strukt_organisasi = null;
            $profil->save();
        }

        return redirect()->route('admin.pegawai.index')->with('success', 'Bagan Struktur Organisasi (SOTK) berhasil dihapus.');
    }
}
