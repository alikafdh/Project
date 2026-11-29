<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WhatsAppGatewayService
{
    /**
     * Kirim pesan teks WhatsApp melalui gateway API Fonnte.
     *
     * @param string $targetPhone Nomor telepon tujuan (format E.164 atau lokal)
     * @param string $message Konten teks pesan
     * @return array{success: bool, response: array<string, mixed>}
     */
    public function sendMessage(string $targetPhone, string $message): array
    {
        $apiUrl = (string) config('services.whatsapp.api_url', 'https://api.fonnte.com/send');
        $apiKey = (string) config('services.whatsapp.api_key', '');

        if (app()->environment('testing') && $apiKey === 'demo-fonnte-token-cilimus') {
            return [
                'success'  => true,
                'response' => [
                    'status'  => true,
                    'target'  => $targetPhone,
                    'message' => 'Simulated WhatsApp transmission successful',
                ],
            ];
        }

        if (trim($apiKey) === '' || $apiKey === 'demo-fonnte-token-cilimus') {
            return [
                'success'  => false,
                'response' => [
                    'status' => false,
                    'reason' => 'Token Fonnte (WHATSAPP_API_KEY) belum dikonfigurasi pada file .env.',
                ],
            ];
        }

        try {
            $response = Http::withHeaders([
                'Authorization' => $apiKey,
            ])->timeout(10)->post($apiUrl, [
                'target'      => $targetPhone,
                'message'     => $message,
                'countryCode' => '62',
            ]);

            $json = $response->json();
            $bodyStatus = is_array($json) ? ($json['status'] ?? null) : null;
            $isGatewayAccepted = $bodyStatus === null || $bodyStatus === true || $bodyStatus === 1 || $bodyStatus === 'true';

            return [
                'success'  => $response->successful() && $isGatewayAccepted,
                'response' => is_array($json)
                    ? $json
                    : ['status' => $response->status(), 'body' => $response->body()],
            ];
        } catch (\Throwable $e) {
            Log::error('WhatsApp Gateway Error: ' . $e->getMessage(), [
                'target' => $targetPhone,
            ]);

            return [
                'success'  => false,
                'response' => [
                    'status' => false,
                    'error'  => $e->getMessage(),
                ],
            ];
        }
    }
}
