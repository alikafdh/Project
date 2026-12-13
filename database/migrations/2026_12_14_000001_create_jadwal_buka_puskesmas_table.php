<?php

use Database\Seeders\JadwalBukaSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Buat tabel jadwal_buka_puskesmas dan isi jadwal operasional default.
     */
    public function up(): void
    {
        Schema::create('jadwal_buka_puskesmas', function (Blueprint $table) {
            $table->id();
            $table->string('kategori', 30);
            $table->json('hari');
            $table->string('jam_buka', 10)->nullable();
            $table->string('jam_tutup', 10)->nullable();
            $table->boolean('is_24_jam')->default(false);
            $table->string('keterangan', 150)->nullable();
            $table->unsignedSmallInteger('urutan')->default(0);
            $table->timestamps();

            $table->index(['kategori', 'urutan']);
        });

        (new JadwalBukaSeeder())->run();
    }

    /**
     * Hapus tabel jadwal_buka_puskesmas.
     */
    public function down(): void
    {
        Schema::dropIfExists('jadwal_buka_puskesmas');
    }
};
