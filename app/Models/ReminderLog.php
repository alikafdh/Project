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

    /**
     * Ringkas respon teknis gateway WhatsApp menjadi keterangan sederhana berbahasa Indonesia.
     */
    public static function summarizeGatewayResponse(mixed $response, bool $isSuccess, string $fallback = ''): string
    {
        $raw = is_array($response) ? $response : trim((string) ($response ?? ''));

        if (is_string($raw) && $raw !== '' && str_starts_with($raw, '{')) {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                $raw = $decoded;
            }
        }

        if (is_array($raw)) {
            $detail = trim((string) ($raw['detail'] ?? $raw['message'] ?? ''));
            $reason = trim((string) ($raw['reason'] ?? $raw['error'] ?? ''));

            if ($isSuccess) {
                if (stripos($detail, 'queue') !== false || stripos($detail, 'simulated') !== false || $detail === '') {
                    return 'Terkirim ke antrean WhatsApp';
                }

                return mb_strimwidth($detail, 0, 120, '...');
            }

            return self::formatFailureReason($reason !== '' ? $reason : $detail);
        }

        if ($raw === '') {
            return $isSuccess ? 'Terkirim ke antrean WhatsApp' : ($fallback !== '' ? $fallback : 'Pengiriman gagal');
        }

        if ($isSuccess) {
            if (
                stripos($raw, 'success! message in queue') !== false
                || stripos($raw, 'Simulated WhatsApp transmission successful') !== false
                || stripos($raw, '200 OK') !== false
            ) {
                return 'Terkirim ke antrean WhatsApp';
            }

            return mb_strimwidth($raw, 0, 120, '...');
        }

        if (preg_match('/"(?:reason|error|detail)"\s*:\s*"([^"]+)"/i', $raw, $matches)) {
            return self::formatFailureReason($matches[1]);
        }

        return self::formatFailureReason($raw);
    }

    /**
     * Ubah alasan kegagalan teknis menjadi pesan singkat yang mudah dipahami petugas.
     */
    private static function formatFailureReason(string $reason): string
    {
        $clean = trim($reason);

        if ($clean === '') {
            return 'Gagal mengirim pesan';
        }

        if (stripos($clean, 'invalid token') !== false) {
            return 'Token Fonnte tidak valid';
        }

        if (stripos($clean, 'belum dikonfigurasi') !== false) {
            return 'Token Fonnte belum diatur';
        }

        if (stripos($clean, 'invalid target') !== false || stripos($clean, 'not registered') !== false) {
            return 'Nomor WhatsApp tujuan tidak valid';
        }

        if (stripos($clean, 'disconnect') !== false || stripos($clean, 'device') !== false) {
            return 'Perangkat WhatsApp Fonnte terputus';
        }

        if (stripos($clean, 'cURL error') !== false || stripos($clean, 'timed out') !== false) {
            return 'Gagal terhubung ke server Fonnte';
        }

        return mb_strimwidth($clean, 0, 120, '...');
    }

    /**
     * Format kolom keterangan pada tampilan log agar ringkas dan ramah dibaca.
     */
    public function formattedKeterangan(): string
    {
        $raw = trim((string) ($this->keterangan ?? ''));

        if ($raw === '') {
            return '-';
        }

        $isSuccess = $this->status === 'berhasil';

        if (str_starts_with($raw, self::MANUAL_TEST_PREFIX)) {
            $body = trim(substr($raw, strlen(self::MANUAL_TEST_PREFIX)));

            return 'Uji Manual: ' . self::summarizeGatewayResponse($body, $isSuccess);
        }

        if (str_starts_with($raw, 'Retry:')) {
            $body = trim(substr($raw, strlen('Retry:')));

            return 'Kirim Ulang: ' . self::summarizeGatewayResponse($body, $isSuccess);
        }

        return self::summarizeGatewayResponse($raw, $isSuccess);
    }
}
