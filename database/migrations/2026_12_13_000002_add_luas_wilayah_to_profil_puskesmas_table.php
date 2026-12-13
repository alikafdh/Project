<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tambahkan kolom luas_wilayah pada tabel profil_puskesmas.
     */
    public function up(): void
    {
        Schema::table('profil_puskesmas', function (Blueprint $table) {
            $table->string('luas_wilayah', 50)->nullable()->default('24,5 km²')->after('wilayah_kerja');
        });

        DB::table('profil_puskesmas')
            ->whereNull('luas_wilayah')
            ->update(['luas_wilayah' => '24,5 km²']);
    }

    /**
     * Hapus kolom luas_wilayah dari tabel profil_puskesmas.
     */
    public function down(): void
    {
        Schema::table('profil_puskesmas', function (Blueprint $table) {
            $table->dropColumn('luas_wilayah');
        });
    }
};
