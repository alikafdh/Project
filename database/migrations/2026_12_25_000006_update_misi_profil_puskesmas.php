<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Perbarui daftar misi puskesmas pada tabel profil_puskesmas.
     */
    public function up(): void
    {
        DB::table('profil_puskesmas')->update([
            'misi' => json_encode([
                'Mewujudkan manajemen layanan kesehatan yang adil dan merata.',
                'Mewujudkan manajemen layanan kesehatan yang berkualitas dan berkelanjutan.',
                'Menciptakan sumber daya manusia Kesehatan yang Santana, Basajan, Santika dan Unggul.',
            ], JSON_UNESCAPED_UNICODE),
        ]);
    }

    /**
     * Kembalikan daftar misi puskesmas ke nilai sebelumnya.
     */
    public function down(): void
    {
        DB::table('profil_puskesmas')->update([
            'misi' => json_encode([
                'Memberikan pelayanan kesehatan tingkat pertama yang komprehensif, bermutu, dan berorientasi pada kepuasan pasien.',
                'Meningkatkan tata kelola manajemen puskesmas yang transparan, akuntabel, dan berbasis teknologi informasi.',
                'Menggerakkan pembangunan berwawasan kesehatan dan memberdayakan masyarakat di seluruh wilayah kerja binaan.',
                'Memperkuat pencegahan, penanggulangan penyakit menular, dan pengendalian faktor risiko kesehatan lingkungan.',
                'Meningkatkan mutu sumber daya manusia kesehatan yang profesional, beretika, dan melayani dengan sepenuh hati.',
                'Memperkuat integrasi pelayanan kesehatan lintas klaster siklus hidup sesuai standar ILP Kemenkes RI.',
            ], JSON_UNESCAPED_UNICODE),
        ]);
    }
};
