<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\DesaBinaan;
use App\Models\Pegawai;
use App\Models\ProfilPuskesmas;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProfileController extends Controller
{
    /**
     * Tampilkan halaman default profil puskesmas (Visi, Misi & Tata Nilai).
     */
    public function index(): View
    {
        return $this->visiMisi();
    }

    /**
     * Tampilkan halaman Visi, Misi & Tata Nilai puskesmas.
     */
    public function visiMisi(): View
    {
        $profil = ProfilPuskesmas::first() ?? new ProfilPuskesmas();

        return view('public.profile.visi-misi', compact('profil'));
    }

    /**
     * Tampilkan halaman Struktur Organisasi & Tata Kerja (SOTK).
     */
    public function strukturOrganisasi(): View
    {
        $profil = ProfilPuskesmas::first() ?? new ProfilPuskesmas();
        $pegawais = Pegawai::ordered()->with('klaster')->get();

        return view('public.profile.struktur', compact('profil', 'pegawais'));
    }

    /**
     * Unduh foto bagan Struktur Organisasi & Tata Kerja (SOTK) saja.
     */
    public function downloadBagan(): StreamedResponse|BinaryFileResponse
    {
        $sotkPath = ProfilPuskesmas::first()?->strukt_organisasi;

        if (empty($sotkPath)) {
            abort(404, 'Foto bagan struktur organisasi belum tersedia.');
        }

        $extension = pathinfo($sotkPath, PATHINFO_EXTENSION) ?: 'png';
        $filename = 'bagan-struktur-organisasi-puskesmas-cilimus.' . $extension;

        if (Storage::disk('public')->exists($sotkPath)) {
            return Storage::disk('public')->download($sotkPath, $filename);
        }

        $storagePublicPath = public_path('storage/' . $sotkPath);
        if (file_exists($storagePublicPath)) {
            return response()->download($storagePublicPath, $filename);
        }

        $directPublicPath = public_path($sotkPath);
        if (file_exists($directPublicPath)) {
            return response()->download($directPublicPath, $filename);
        }

        abort(404, 'File foto bagan struktur organisasi tidak ditemukan.');
    }

    /**
     * Tampilkan halaman Wilayah Kerja & Demografi Puskesmas.
     */
    public function wilayahKerja(): View
    {
        $profil = ProfilPuskesmas::first() ?? new ProfilPuskesmas();
        $desaBinaans = DesaBinaan::ordered()->get();
        $totalPenduduk = $desaBinaans->sum('estimasi_penduduk');
        $totalDesa = $desaBinaans->count();
        $totalPosyandu = $desaBinaans->sum('posyandu_aktif');
        $keteranganWilayah = ProfilPuskesmas::formatWilayahKerjaSummary(
            $totalDesa,
            $totalPenduduk,
            $profil->luas_wilayah
        );

        return view('public.profile.wilayah', compact(
            'profil',
            'desaBinaans',
            'totalPenduduk',
            'totalDesa',
            'totalPosyandu',
            'keteranganWilayah'
        ));
    }

    /**
     * Tampilkan halaman Fasilitas & Sarana Prasarana Puskesmas.
     */
    public function fasilitas(): View
    {
        $profil = ProfilPuskesmas::first() ?? new ProfilPuskesmas();

        return view('public.profile.fasilitas', compact('profil'));
    }
}
