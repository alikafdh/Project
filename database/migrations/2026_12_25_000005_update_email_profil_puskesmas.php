<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Perbarui email resmi puskesmas menjadi puskesmascilimusceria@gmail.com.
     */
    public function up(): void
    {
        DB::table('profil_puskesmas')->update([
            'email' => 'puskesmascilimusceria@gmail.com',
        ]);
    }

    /**
     * Kembalikan email resmi puskesmas ke nilai sebelumnya.
     */
    public function down(): void
    {
        DB::table('profil_puskesmas')->update([
            'email' => 'puskesmascilimus@kuningankab.go.id',
        ]);
    }
};
