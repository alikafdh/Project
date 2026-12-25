<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Perbarui Visi puskesmas pada profil_puskesmas menjadi KUNINGAN "MELESAT".
     */
    public function up(): void
    {
        DB::table('profil_puskesmas')->update([
            'visi' => "KUNINGAN “MELESAT”\n(Maju, Empowering, LEStari, Agamis, Tangguh)",
        ]);
    }

    /**
     * Kembalikan Visi ke nilai sebelumnya.
     */
    public function down(): void
    {
        DB::table('profil_puskesmas')->update([
            'visi' => 'Terwujudnya Pelayanan Kesehatan yang Bermutu, Adil, Merata, dan Terjangkau Menuju Masyarakat Cilimus Sehat dan Mandiri.',
        ]);
    }
};
