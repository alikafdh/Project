<?php

namespace Database\Seeders;

use App\Models\DesaBinaan;
use Illuminate\Database\Seeder;

class DesaBinaanSeeder extends Seeder
{
    /**
     * Isi data awal 12 desa binaan Kecamatan Cilimus secara idempoten.
     */
    public function run(): void
    {
        if (DesaBinaan::count() > 0) {
            return;
        }

        $daftarDesa = [
            ['nama_desa' => 'Desa Cilimus', 'estimasi_penduduk' => 6840, 'posyandu_aktif' => 6, 'posbindu_ptm' => 2, 'bidan_pembina' => 'Bd. Siti Nurhaliza, A.Md.Keb', 'status' => 'Siaga Aktif', 'urutan' => 1],
            ['nama_desa' => 'Desa Bandorasa Wetan', 'estimasi_penduduk' => 4920, 'posyandu_aktif' => 5, 'posbindu_ptm' => 1, 'bidan_pembina' => 'Bd. Rina Marlina, A.Md.Keb', 'status' => 'Siaga Aktif', 'urutan' => 2],
            ['nama_desa' => 'Desa Bandorasa Kulon', 'estimasi_penduduk' => 4310, 'posyandu_aktif' => 4, 'posbindu_ptm' => 1, 'bidan_pembina' => 'Bd. Dewi Anggraini, A.Md.Keb', 'status' => 'Siaga Aktif', 'urutan' => 3],
            ['nama_desa' => 'Desa Bojong', 'estimasi_penduduk' => 5180, 'posyandu_aktif' => 5, 'posbindu_ptm' => 2, 'bidan_pembina' => 'Bd. Yanti Susanti, S.Tr.Keb', 'status' => 'Siaga Aktif', 'urutan' => 4],
            ['nama_desa' => 'Desa Linggarjati', 'estimasi_penduduk' => 4460, 'posyandu_aktif' => 4, 'posbindu_ptm' => 1, 'bidan_pembina' => 'Bd. Nani Suryani, A.Md.Keb', 'status' => 'Siaga Aktif', 'urutan' => 5],
            ['nama_desa' => 'Desa Linggamekar', 'estimasi_penduduk' => 3750, 'posyandu_aktif' => 3, 'posbindu_ptm' => 1, 'bidan_pembina' => 'Bd. Fitriani, A.Md.Keb', 'status' => 'Siaga Aktif', 'urutan' => 6],
            ['nama_desa' => 'Desa Setianagara', 'estimasi_penduduk' => 3620, 'posyandu_aktif' => 3, 'posbindu_ptm' => 1, 'bidan_pembina' => 'Bd. Lilis Kurnia, A.Md.Keb', 'status' => 'Siaga Aktif', 'urutan' => 7],
            ['nama_desa' => 'Desa Caracas', 'estimasi_penduduk' => 4890, 'posyandu_aktif' => 4, 'posbindu_ptm' => 1, 'bidan_pembina' => 'Bd. Eka Lestari, S.Tr.Keb', 'status' => 'Siaga Aktif', 'urutan' => 8],
            ['nama_desa' => 'Desa Sampora', 'estimasi_penduduk' => 4210, 'posyandu_aktif' => 4, 'posbindu_ptm' => 1, 'bidan_pembina' => 'Bd. Tuti Alawiyah, A.Md.Keb', 'status' => 'Siaga Aktif', 'urutan' => 9],
            ['nama_desa' => 'Desa Kaliaren', 'estimasi_penduduk' => 3480, 'posyandu_aktif' => 3, 'posbindu_ptm' => 1, 'bidan_pembina' => 'Bd. Maya Puspita, A.Md.Keb', 'status' => 'Siaga Aktif', 'urutan' => 10],
            ['nama_desa' => 'Desa Cibeureum', 'estimasi_penduduk' => 3590, 'posyandu_aktif' => 4, 'posbindu_ptm' => 1, 'bidan_pembina' => 'Bd. Irma Rahmawati, A.Md.Keb', 'status' => 'Siaga Aktif', 'urutan' => 11],
            ['nama_desa' => 'Desa Pakembangan', 'estimasi_penduduk' => 3150, 'posyandu_aktif' => 3, 'posbindu_ptm' => 1, 'bidan_pembina' => 'Bd. Wulan Sari, A.Md.Keb', 'status' => 'Siaga Aktif', 'urutan' => 12],
        ];

        foreach ($daftarDesa as $desa) {
            DesaBinaan::create($desa);
        }
    }
}
