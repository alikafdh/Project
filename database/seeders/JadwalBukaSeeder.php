<?php

namespace Database\Seeders;

use App\Models\JadwalBukaPuskesmas;
use Illuminate\Database\Seeder;

class JadwalBukaSeeder extends Seeder
{
    /**
     * Isi jadwal buka default puskesmas (Jadwal Pendaftaran dan UGD) secara idempoten.
     */
    public function run(): void
    {
        if (JadwalBukaPuskesmas::count() > 0) {
            return;
        }

        $schedules = [
            [
                'kategori'   => 'loket',
                'hari'       => ['senin', 'selasa', 'rabu', 'kamis', 'sabtu'],
                'jam_buka'   => '07:30',
                'jam_tutup'  => '11:30',
                'is_24_jam'  => false,
                'keterangan' => 'Pendaftaran Loket Rawat Jalan',
                'urutan'     => 1,
            ],
            [
                'kategori'   => 'loket',
                'hari'       => ['jumat'],
                'jam_buka'   => '07:30',
                'jam_tutup'  => '10:30',
                'is_24_jam'  => false,
                'keterangan' => 'Pendaftaran Loket Rawat Jalan',
                'urutan'     => 2,
            ],
            [
                'kategori'   => 'ugd',
                'hari'       => ['senin', 'selasa', 'rabu', 'kamis', 'jumat', 'sabtu', 'minggu'],
                'jam_buka'   => null,
                'jam_tutup'  => null,
                'is_24_jam'  => true,
                'keterangan' => 'Setiap Hari Termasuk Hari Libur',
                'urutan'     => 3,
            ],
        ];

        foreach ($schedules as $schedule) {
            JadwalBukaPuskesmas::create($schedule);
        }
    }
}
