<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Carousel extends Model
{
    use HasFactory;

    protected $table = 'carousels';

    protected $fillable = [
        'gambar',
        'urutan',
        'status',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'urutan' => 'integer',
        ];
    }

    /**
     * Scope gambar carousel aktif terurut ascending berdasarkan urutan slide.
     */
    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('status', 'aktif')->orderBy('urutan', 'asc');
    }
}
