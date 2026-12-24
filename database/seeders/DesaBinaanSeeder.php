<?php

namespace Database\Seeders;

use App\Models\DesaBinaan;
use Illuminate\Database\Seeder;

class DesaBinaanSeeder extends Seeder
{
    /**
     * Daftar resmi 7 desa binaan UPTD Puskesmas Cilimus berdasarkan Profil Kesehatan 2025.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function officialData2025(): array
    {
        return [
            ['nama_desa' => 'Desa Cilimus', 'estimasi_penduduk' => 7914, 'posyandu_aktif' => 11, 'posbindu_ptm' => 11, 'bidan_pembina' => null, 'status' => 'Siaga Aktif', 'urutan' => 1],
            ['nama_desa' => 'Desa Caracas', 'estimasi_penduduk' => 5713, 'posyandu_aktif' => 7, 'posbindu_ptm' => 7, 'bidan_pembina' => null, 'status' => 'Siaga Aktif', 'urutan' => 2],
            ['nama_desa' => 'Desa Sampora', 'estimasi_penduduk' => 6141, 'posyandu_aktif' => 5, 'posbindu_ptm' => 5, 'bidan_pembina' => null, 'status' => 'Siaga Aktif', 'urutan' => 3],
            ['nama_desa' => 'Desa Bojong', 'estimasi_penduduk' => 6441, 'posyandu_aktif' => 5, 'posbindu_ptm' => 5, 'bidan_pembina' => null, 'status' => 'Siaga Aktif', 'urutan' => 4],
            ['nama_desa' => 'Desa Bandorasa Wetan', 'estimasi_penduduk' => 4191, 'posyandu_aktif' => 5, 'posbindu_ptm' => 5, 'bidan_pembina' => null, 'status' => 'Siaga Aktif', 'urutan' => 5],
            ['nama_desa' => 'Desa Bandorasa Kulon', 'estimasi_penduduk' => 5472, 'posyandu_aktif' => 5, 'posbindu_ptm' => 5, 'bidan_pembina' => null, 'status' => 'Siaga Aktif', 'urutan' => 6],
            ['nama_desa' => 'Desa Kaliaren', 'estimasi_penduduk' => 3139, 'posyandu_aktif' => 5, 'posbindu_ptm' => 5, 'bidan_pembina' => null, 'status' => 'Siaga Aktif', 'urutan' => 7],
        ];
    }

    /**
     * Isi data awal 7 desa binaan UPTD Puskesmas Cilimus secara idempoten.
     */
    public function run(): void
    {
        if (DesaBinaan::count() > 0) {
            return;
        }

        foreach (self::officialData2025() as $desa) {
            DesaBinaan::create($desa);
        }
    }
}
