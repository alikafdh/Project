<?php

use App\Models\JadwalBukaPuskesmas;
use Database\Seeders\JadwalBukaSeeder;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Perbarui jadwal buka pendaftaran sesuai ketentuan jam operasional terbaru.
     */
    public function up(): void
    {
        JadwalBukaPuskesmas::where('kategori', 'loket')->delete();

        foreach (JadwalBukaSeeder::defaultSchedules() as $schedule) {
            if ($schedule['kategori'] === 'loket') {
                JadwalBukaPuskesmas::create($schedule);
            }
        }
    }

    /**
     * Kembalikan jadwal buka pendaftaran ke konfigurasi awal.
     */
    public function down(): void
    {
        JadwalBukaPuskesmas::where('kategori', 'loket')->delete();

        JadwalBukaPuskesmas::create([
            'kategori'   => 'loket',
            'hari'       => ['senin', 'selasa', 'rabu', 'kamis', 'sabtu'],
            'jam_buka'   => '07:30',
            'jam_tutup'  => '11:30',
            'is_24_jam'  => false,
            'keterangan' => 'Pendaftaran Loket Rawat Jalan',
            'urutan'     => 1,
        ]);

        JadwalBukaPuskesmas::create([
            'kategori'   => 'loket',
            'hari'       => ['jumat'],
            'jam_buka'   => '07:30',
            'jam_tutup'  => '10:30',
            'is_24_jam'  => false,
            'keterangan' => 'Pendaftaran Loket Rawat Jalan',
            'urutan'     => 2,
        ]);
    }
};
