<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('pegawais', function (Blueprint $table) {
            $table->id();
            $table->string('nama_lengkap', 150);
            $table->string('nip', 30)->nullable()->unique();
            $table->string('jabatan', 150);
            $table->string('golongan', 50)->nullable();
            $table->enum('kategori', ['pimpinan', 'klaster', 'lintas'])->default('klaster');
            $table->text('tugas')->nullable();
            $table->string('foto')->nullable();
            $table->foreignId('klaster_id')->nullable()->constrained('klaster_ilp')->onDelete('set null');
            $table->unsignedSmallInteger('urutan')->default(0);
            $table->enum('status', ['aktif', 'nonaktif'])->default('aktif');
            $table->timestamps();

            $table->index(['status', 'urutan']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pegawais');
    }
};
