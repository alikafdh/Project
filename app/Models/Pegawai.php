<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Pegawai extends Model
{
    use HasFactory;

    protected $table = 'pegawais';

    protected $fillable = [
        'nama_lengkap',
        'nip',
        'jabatan',
        'golongan',
        'kategori',
        'tugas',
        'foto',
        'klaster_id',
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
     * Relasi ke Klaster ILP (opsional).
     */
    public function klaster(): BelongsTo
    {
        return $this->belongsTo(KlasterILP::class, 'klaster_id');
    }

    /**
     * Scope pegawai aktif terurut ascending berdasarkan urutan tampilan.
     */
    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('status', 'aktif')->orderBy('urutan', 'asc');
    }
}
