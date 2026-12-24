<?php

namespace Database\Seeders;

use App\Models\JadwalBukaPuskesmas;
use Illuminate\Database\Seeder;

class JadwalBukaSeeder extends Seeder
{
    /**
     * Daftar jadwal operasional default Puskesmas (Jadwal Pendaftaran dan UGD).
     *
     * @return array<int, array<string, mixed>>
     */
    public static function defaultSchedules(): array
    {
        return [
            [
                'kategori'   => 'loket',
                'hari'       => ['senin', 'selasa', 'rabu', 'kamis'],
                'jam_buka'   => '07:30',
                'jam_tutup'  => '11:00',
                'is_24_jam'  => false,
                'keterangan' => 'Pendaftaran Loket Rawat Jalan',
                'urutan'     => 1,
            ],
            [
                'kategori'   => 'loket',
                'hari'       => ['jumat', 'sabtu'],
                'jam_buka'   => '07:30',
                'jam_tutup'  => '10:00',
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
    }

    /**
     * Isi jadwal buka default puskesmas (Jadwal Pendaftaran dan UGD) secara idempoten.
     */
    public function run(): void
    {
        if (JadwalBukaPuskesmas::count() > 0) {
            return;
        }

        foreach (self::defaultSchedules() as $schedule) {
            JadwalBukaPuskesmas::create($schedule);
        }
    }
}
