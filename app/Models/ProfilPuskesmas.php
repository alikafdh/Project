<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProfilPuskesmas extends Model
{
    use HasFactory;

    protected $table = 'profil_puskesmas';

    protected $fillable = [
        'visi',
        'misi',
        'wilayah_kerja',
        'luas_wilayah',
        'logo',
        'foto_fasilitas',
        'strukt_organisasi',
        'no_telepon',
        'alamat',
        'email',
        'koordinat_peta',
        'wa_number',
    ];

    protected $casts = [
        'misi' => 'array',
    ];

    /**
     * Susun ringkasan keterangan cakupan wilayah kerja secara dinamis dari database.
     */
    public static function formatWilayahKerjaSummary(int $jumlahDesa, int $jumlahPenduduk, ?string $luasWilayah = null): string
    {
        $luas = trim((string) $luasWilayah) !== '' ? trim((string) $luasWilayah) : '14,77 km²';
        $pendudukFormatted = number_format($jumlahPenduduk, 0, ',', '.');

        return "UPTD Puskesmas Kecamatan Cilimus terdiri dari {$jumlahDesa} desa binaan dengan cakupan luas wilayah {$luas} dan jumlah penduduk sasaran {$pendudukFormatted} jiwa.";
    }
}
