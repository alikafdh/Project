<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Perbarui nomor hotline/telepon resmi puskesmas menjadi (0232) 614403.
     */
    public function up(): void
    {
        DB::table('profil_puskesmas')->update([
            'no_telepon' => '(0232) 614403',
        ]);
    }

    /**
     * Kembalikan nomor hotline/telepon ke nilai sebelumnya.
     */
    public function down(): void
    {
        DB::table('profil_puskesmas')->update([
            'no_telepon' => '(0232) 8611118',
        ]);
    }
};
