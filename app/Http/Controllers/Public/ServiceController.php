<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\JadwalBukaPuskesmas;
use App\Models\KlasterILP;
use App\Models\Layanan;
use App\Models\ProfilPuskesmas;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ServiceController extends Controller
{
    /**
     * Tampilkan katalog layanan kesehatan beserta filter klaster ILP.
     */
    public function index(Request $request): View
    {
        $klasters = KlasterILP::withCount([
            'layanan' => fn ($query) => $query->where('status', 'aktif'),
        ])->get();

        $layanan = Layanan::with('klaster')->where('status', 'aktif');

        if ($request->filled('klaster')) {
            $layanan->whereHas('klaster', fn ($q) => $q->where('slug', $request->klaster));
        }

        $layananList = $layanan->get();
        $profil = ProfilPuskesmas::first() ?? new ProfilPuskesmas();

        return view('public.services.index', compact('klasters', 'layananList', 'profil'));
    }

    /**
     * Tampilkan detail informasi poliklinik / layanan kesehatan.
     */
    public function show(string $slug): View
    {
        $layanan = Layanan::with('klaster')
            ->where('slug', $slug)
            ->firstOrFail();

        $layananLainnya = Layanan::with('klaster')
            ->where('status', 'aktif')
            ->where('id', '!=', $layanan->id)
            ->take(3)
            ->get();

        return view('public.services.show', compact('layanan', 'layananLainnya'));
    }

    /**
     * Data persyaratan berkas & rincian tarif pelayanan umum untuk alur pelayanan dan dokumen panduan PDF.
     *
     * @return array<string, mixed>
     */
    public static function panduanAlurData(): array
    {
        return [
            'bpjsRequirements' => [
                ['title' => 'KTP Elektronik Asli', 'desc' => ' / Kartu Identitas Anak (KIA) atau Kartu Keluarga (KK).'],
                ['title' => 'Kartu Indonesia Sehat (KIS)', 'desc' => ' fisik atau Kartu Digital aktif di aplikasi Mobile JKN.'],
                ['title' => 'Buku KIA', 'desc' => ' khusus pemeriksaan kehamilan, persalinan, imunisasi, dan balita.'],
            ],
            'umumRequirements' => [
                ['title' => 'KTP Asli / Kartu Keluarga (KK)', 'desc' => ' yang masih berlaku untuk registrasi rekam medis.'],
            ],
            'tarifPelayananUmum' => [
                [
                    'no'       => 1,
                    'kategori' => 'Pelayanan Umum',
                    'uraian'   => 'Rawat Jalan Luar Wilayah Kabupaten Kuningan',
                    'tarif'    => 'Rp15.000',
                ],
                [
                    'no'       => 2,
                    'kategori' => 'Pelayanan Umum',
                    'uraian'   => 'Rawat Jalan Kasus Emergensi',
                    'tarif'    => 'Rp15.000',
                ],
                [
                    'no'       => 3,
                    'kategori' => 'Pelayanan Kesehatan Lainnya',
                    'uraian'   => 'Layanan Pemeriksaan KIR Dokter / Surat Sehat',
                    'tarif'    => 'Rp20.000',
                ],
                [
                    'no'       => 4,
                    'kategori' => 'Pelayanan Kesehatan Lainnya',
                    'uraian'   => 'Layanan Pemeriksaan Buta Warna',
                    'tarif'    => 'Rp20.000',
                ],
            ],
        ];
    }

    /**
     * Tampilkan halaman Standar Operasional Prosedur (SOP) Alur Pelayanan Pasien.
     */
    public function alurPelayanan(): View
    {
        $profil = ProfilPuskesmas::first() ?? new ProfilPuskesmas();
        $jadwalBukaList = JadwalBukaPuskesmas::ordered()->get();

        return view('public.services.alur', array_merge(
            compact('profil', 'jadwalBukaList'),
            self::panduanAlurData()
        ));
    }

    /**
     * Tampilkan dokumen resmi Alur Pelayanan Pasien siap cetak / unduh PDF (A4).
     */
    public function panduanAlur(): View
    {
        $profil = ProfilPuskesmas::first() ?? new ProfilPuskesmas();
        $jadwalBukaList = JadwalBukaPuskesmas::ordered()
            ->whereIn('kategori', ['loket', 'ugd'])
            ->get();

        return view('public.services.alur-panduan', array_merge(
            compact('profil', 'jadwalBukaList'),
            self::panduanAlurData()
        ));
    }
}
