<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Reminder extends Model
{
    use HasFactory;

    protected $fillable = [
        'nama_pasien',
        'nomor_wa',
        'klaster_id',
        'tipe_interval',
        'hari_ke',
        'tanggal_spesifik',
        'jam_kirim',
        'next_run_at',
        'jadwal',
        'template_pesan',
        'status',
    ];

    protected $casts = [
        'next_run_at'      => 'datetime',
        'tanggal_spesifik' => 'date',
        'hari_ke'          => 'integer',
    ];

    public function klaster(): BelongsTo
    {
        return $this->belongsTo(KlasterILP::class, 'klaster_id');
    }

    public function logs(): HasMany
    {
        return $this->hasMany(ReminderLog::class, 'reminder_id');
    }

    /**
     * Render isi template pesan reminder dengan mengganti placeholder standar.
     */
    public function renderTemplateMessage(?Carbon $date = null): string
    {
        $targetDate = ($date ?? now())->translatedFormat('d F Y');
        $template = $this->template_pesan
            ?: 'Yth. Pasien Puskesmas Cilimus, ini adalah pesan pengingat jadwal pemeriksaan Anda.';

        return str_replace(
            ['{nama_pasien}', '{tanggal}', '{nama_puskesmas}'],
            [$this->nama_pasien, $targetDate, 'UPTD Puskesmas Cilimus'],
            $template
        );
    }
}
