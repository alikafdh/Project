<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Pegawai extends Model
{
    use HasFactory;

    public const STATUS_ASN = 'asn';
    public const STATUS_NON_ASN = 'non_asn';

    /**
     * Pilihan status kepegawaian pegawai puskesmas.
     *
     * @var array<string, string>
     */
    public const STATUS_OPTIONS = [
        self::STATUS_ASN     => 'ASN',
        self::STATUS_NON_ASN => 'Non-ASN',
    ];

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
     * Scope seluruh pegawai terurut ascending berdasarkan urutan tampilan dan ID.
     */
    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('urutan', 'asc')->orderBy('id', 'asc');
    }

    /**
     * Label status kepegawaian yang tampil di admin dan halaman struktur publik.
     */
    public function statusLabel(): string
    {
        return self::STATUS_OPTIONS[$this->status] ?? 'Non-ASN';
    }

    /**
     * Kelas badge Tailwind untuk status kepegawaian ASN atau Non-ASN.
     *
     * @return array{badge: string, dot: string}
     */
    public function statusBadgeClasses(): array
    {
        if ($this->status === self::STATUS_ASN) {
            return [
                'badge' => 'bg-emerald-50 text-[#15803D] border-emerald-200',
                'dot'   => 'bg-[#2E7D32]',
            ];
        }

        return [
            'badge' => 'bg-sky-50 text-sky-700 border-sky-200',
            'dot'   => 'bg-sky-600',
        ];
    }
}
