<?php

namespace App\Services;

use App\Models\FcmToken;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/** Kirim push ke app Android (Capacitor) lewat FCM HTTP v1. */
class FcmService
{
    protected ?array $account = null;

    public function __construct()
    {
        $path = config('services.fcm.credentials');
        if ($path && is_file($path)) {
            $this->account = json_decode(file_get_contents($path), true) ?: null;
        }
    }

    public function isConfigured(): bool
    {
        return $this->account !== null;
    }

    protected function accessToken(): ?string
    {
        return Cache::remember('fcm_access_token', 3000, function () {
            $b64 = fn ($d) => rtrim(strtr(base64_encode($d), '+/', '-_'), '=');
            $now = time();
            $unsigned = $b64(json_encode(['alg' => 'RS256', 'typ' => 'JWT'])) . '.' . $b64(json_encode([
                'iss' => $this->account['client_email'],
                'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
                'aud' => 'https://oauth2.googleapis.com/token',
                'iat' => $now,
                'exp' => $now + 3600,
            ]));
            openssl_sign($unsigned, $sig, $this->account['private_key'], OPENSSL_ALGO_SHA256);
            $res = Http::asForm()->post('https://oauth2.googleapis.com/token', [
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion' => $unsigned . '.' . $b64($sig),
            ]);
            if (!$res->successful()) {
                Log::error('FCM token error: ' . $res->body());
                return null;
            }
            return $res->json('access_token');
        });
    }

    public function sendToToken(FcmToken $t, array $payload): bool
    {
        if (!$this->isConfigured() || !($access = $this->accessToken())) {
            return false;
        }

        $urgent = !empty($payload['urgent']);
        $data = [
            'url' => (string) ($payload['url'] ?? ''),
            'urgent' => $urgent ? '1' : '0',
            'alert_id' => (string) ($payload['alert_id'] ?? ''),
            'title' => (string) ($payload['title'] ?? 'SIAP PL'),
            'body' => (string) ($payload['body'] ?? ''),
        ];

        // Mode alarm native: pesan data-only agar FirebaseMessagingService APK jalan walau app ditutup.
        // Aktifkan FCM_PANIC_DATA_ONLY=true di .env HANYA setelah APK baru (dengan service alarm) terpasang.
        if ($urgent && config('services.fcm.panic_data_only')) {
            $message = [
                'token' => $t->token,
                'data' => $data,
                'android' => ['priority' => 'HIGH', 'ttl' => '0s'],
            ];
        } else {
            $message = [
                'token' => $t->token,
                'notification' => ['title' => $data['title'], 'body' => $data['body']],
                'data' => $data,
                'android' => array_filter([
                    'priority' => 'HIGH',
                    'notification' => $urgent
                        ? ['channel_id' => 'panic_alarm', 'sound' => 'default', 'notification_priority' => 'PRIORITY_MAX', 'visibility' => 'PUBLIC', 'sticky' => true]
                        : null,
                ]),
            ];
        }

        $res = Http::withToken($access)->post(
            "https://fcm.googleapis.com/v1/projects/{$this->account['project_id']}/messages:send",
            ['message' => $message]
        );

        if ($res->successful()) {
            return true;
        }
        Log::warning('FCM gagal: ' . $res->body());
        if (in_array($res->json('error.status'), ['NOT_FOUND', 'UNREGISTERED', 'INVALID_ARGUMENT'], true)) {
            $t->delete();
        }
        return false;
    }
}
