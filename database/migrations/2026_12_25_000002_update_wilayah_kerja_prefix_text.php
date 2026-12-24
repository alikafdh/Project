<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Perbarui redaksi ringkasan wilayah kerja menjadi UPTD Puskesmas Kecamatan Cilimus.
     */
    public function up(): void
    {
        DB::table('profil_puskesmas')->update([
            'wilayah_kerja' => 'UPTD Puskesmas Kecamatan Cilimus terdiri dari 7 desa binaan dengan cakupan luas wilayah 14,77 km² dan jumlah penduduk sasaran 39.011 jiwa.',
        ]);
    }

    /**
     * Kembalikan redaksi ringkasan wilayah kerja ke teks sebelumnya.
     */
    public function down(): void
    {
        DB::table('profil_puskesmas')->update([
            'wilayah_kerja' => 'Kecamatan Cilimus terdiri dari 7 desa binaan dengan cakupan luas wilayah 14,77 km² dan jumlah penduduk sasaran 39.011 jiwa.',
        ]);
    }
};
