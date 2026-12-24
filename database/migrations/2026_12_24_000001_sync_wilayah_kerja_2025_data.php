<?php

use App\Models\DesaBinaan;
use Database\Seeders\DesaBinaanSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Sinkronkan data luas wilayah dan 7 desa binaan sesuai Profil Kesehatan Tahun 2025.
     */
    public function up(): void
    {
        DB::table('profil_puskesmas')->update([
            'luas_wilayah'  => '14,77 km²',
            'wilayah_kerja' => 'Kecamatan Cilimus terdiri dari 7 desa binaan dengan cakupan luas wilayah 14,77 km² dan jumlah penduduk sasaran 39.011 jiwa.',
        ]);

        DesaBinaan::query()->delete();

        foreach (DesaBinaanSeeder::officialData2025() as $desa) {
            DesaBinaan::create($desa);
        }
    }

    /**
     * Kembalikan data wilayah kerja ke nilai awal sebelum sinkronisasi 2025.
     */
    public function down(): void
    {
        DB::table('profil_puskesmas')->update([
            'luas_wilayah'  => '24,5 km²',
            'wilayah_kerja' => 'Kecamatan Cilimus terdiri dari 12 desa binaan dengan cakupan luas wilayah 24.5 km² dan jumlah penduduk sasaran 52.400 jiwa.',
        ]);
    }
};
