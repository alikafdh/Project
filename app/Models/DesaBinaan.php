<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DesaBinaan extends Model
{
    use HasFactory;

    /**
     * Daftar pilihan status pembinaan desa yang valid.
     *
     * @var array<int, string>
     */
    public const STATUS_OPTIONS = [
        'Siaga Aktif',
        'Siaga',
        'Dalam Pembinaan',
        'Nonaktif',
    ];

    protected $table = 'desa_binaan';

    protected $fillable = [
        'nama_desa',
        'estimasi_penduduk',
        'posyandu_aktif',
        'posbindu_ptm',
        'bidan_pembina',
        'status',
        'urutan',
    ];

    /**
     * Atribut yang dikonversi tipe datanya.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'estimasi_penduduk' => 'integer',
            'posyandu_aktif'    => 'integer',
            'posbindu_ptm'      => 'integer',
            'urutan'            => 'integer',
        ];
    }

    /**
     * Scope desa binaan terurut berdasarkan urutan tampilan lalu ID.
     */
    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('urutan', 'asc')->orderBy('id', 'asc');
    }

    /**
     * Ambil kelas badge Tailwind berdasarkan status pembinaan desa.
     *
     * @return array{badge: string, dot: string}
     */
    public static function badgeClassesForStatus(string $status): array
    {
        return match ($status) {
            'Siaga Aktif' => [
                'badge' => 'bg-[#ECFDF5] text-[#15803D]',
                'dot'   => 'bg-[#2E7D32]',
            ],
            'Siaga' => [
                'badge' => 'bg-sky-50 text-sky-700',
                'dot'   => 'bg-sky-500',
            ],
            'Dalam Pembinaan' => [
                'badge' => 'bg-amber-50 text-amber-700',
                'dot'   => 'bg-amber-500',
            ],
            default => [
                'badge' => 'bg-slate-100 text-slate-600',
                'dot'   => 'bg-slate-400',
            ],
        };
    }
}
