<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Ubah kolom status pada tabel pegawais dari aktif/nonaktif menjadi asn/non_asn.
     */
    public function up(): void
    {
        Schema::table('pegawais', function (Blueprint $table) {
            $table->string('status', 20)->default('asn')->change();
        });

        DB::table('pegawais')
            ->where('status', 'aktif')
            ->update(['status' => 'asn']);

        DB::table('pegawais')
            ->where('status', 'nonaktif')
            ->update(['status' => 'non_asn']);

        DB::table('pegawais')
            ->whereNotIn('status', ['asn', 'non_asn'])
            ->update(['status' => 'non_asn']);
    }

    /**
     * Kembalikan nilai status ke aktif/nonaktif.
     */
    public function down(): void
    {
        DB::table('pegawais')
            ->where('status', 'asn')
            ->update(['status' => 'aktif']);

        DB::table('pegawais')
            ->where('status', 'non_asn')
            ->update(['status' => 'nonaktif']);

        Schema::table('pegawais', function (Blueprint $table) {
            $table->string('status', 20)->default('aktif')->change();
        });
    }
};
