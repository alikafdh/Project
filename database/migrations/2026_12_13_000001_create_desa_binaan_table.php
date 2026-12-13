<?php

use Database\Seeders\DesaBinaanSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Buat tabel desa_binaan dan isi data awal 12 desa Kecamatan Cilimus.
     */
    public function up(): void
    {
        Schema::create('desa_binaan', function (Blueprint $table) {
            $table->id();
            $table->string('nama_desa', 100);
            $table->unsignedInteger('estimasi_penduduk')->default(0);
            $table->unsignedSmallInteger('posyandu_aktif')->default(0);
            $table->unsignedSmallInteger('posbindu_ptm')->default(0);
            $table->string('bidan_pembina', 120)->nullable();
            $table->string('status', 50)->default('Siaga Aktif');
            $table->unsignedSmallInteger('urutan')->default(0);
            $table->timestamps();

            $table->index(['urutan', 'id']);
        });

        (new DesaBinaanSeeder())->run();
    }

    /**
     * Hapus tabel desa_binaan.
     */
    public function down(): void
    {
        Schema::dropIfExists('desa_binaan');
    }
};
