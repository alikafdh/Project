<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Pegawai;
use App\Models\ProfilPuskesmas;
use Illuminate\View\View;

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
        $pegawais = Pegawai::aktif()->with('klaster')->get();

        return view('public.profile.struktur', compact('profil', 'pegawais'));
    }

    /**
     * Tampilkan halaman Wilayah Kerja & Demografi Puskesmas.
     */
    public function wilayahKerja(): View
    {
        $profil = ProfilPuskesmas::first() ?? new ProfilPuskesmas();

        return view('public.profile.wilayah', compact('profil'));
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
