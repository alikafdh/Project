<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReminderLog extends Model
{
    use HasFactory;

    public const MANUAL_TEST_PREFIX = 'Uji Transmisi Manual:';

    protected $fillable = [
        'reminder_id',
        'waktu_kirim',
        'pesan_terkirim',
        'status',
        'keterangan',
    ];

    protected $casts = [
        'waktu_kirim' => 'datetime',
    ];

    public function reminder(): BelongsTo
    {
        return $this->belongsTo(Reminder::class, 'reminder_id');
    }
}
