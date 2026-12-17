<?php

namespace App\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class FcmPushService
{
    /**
     * Send push notifications to a collection of Users with fcm_token set.
     */
    public function sendToUsers($users, string $title, string $body, array $data = []): int
    {
        $tokens = collect($users)
            ->pluck('fcm_token')
            ->filter(fn ($t) => is_string($t) && trim($t) !== '')
            ->unique()
            ->values();

        if ($tokens->isEmpty()) {
            return 0;
        }

        $sent = 0;
        foreach ($tokens as $token) {
            if ($this->sendToToken($token, $title, $body, $data)) {
                $sent++;
            }
        }

        return $sent;
    }

    public function sendToToken(string $token, string $title, string $body, array $data = []): bool
    {
        $credentialsPath = env('FIREBASE_CREDENTIALS') ?: storage_path('app/firebase/service-account.json');
        if ($credentialsPath && file_exists($credentialsPath)) {
            return $this->sendViaHttpV1($credentialsPath, $token, $title, $body, $data);
        }

        $serverKey = env('FCM_SERVER_KEY');
        if ($serverKey) {
            return $this->sendViaLegacy($serverKey, $token, $title, $body, $data);
        }

        Log::info('FCM push skipped: neither FIREBASE_CREDENTIALS nor FCM_SERVER_KEY is configured.');
        return false;
    }

    protected function sendViaLegacy(string $serverKey, string $token, string $title, string $body, array $data = []): bool
    {
        try {
            $response = Http::withHeaders([
                'Authorization' => 'key=' . $serverKey,
                'Content-Type' => 'application/json',
            ])->timeout(10)->post('https://fcm.googleapis.com/fcm/send', [
                'to' => $token,
                'notification' => [
                    'title' => $title,
                    'body' => $body,
                    'sound' => 'default',
                ],
                'data' => array_map('strval', $data),
            ]);

            if (!$response->successful()) {
                Log::warning('FCM legacy push failed', ['status' => $response->status(), 'body' => $response->body()]);
                return false;
            }
            return true;
        } catch (\Throwable $e) {
            Log::error('FCM legacy push exception: ' . $e->getMessage());
            return false;
        }
    }

    protected function sendViaHttpV1(string $credentialsPath, string $token, string $title, string $body, array $data = []): bool
    {
        try {
            $creds = json_decode(file_get_contents($credentialsPath), true);
            $projectId = $creds['project_id'] ?? null;
            $accessToken = $this->getGoogleAccessToken($creds);
            if (!$projectId || !$accessToken) {
                return false;
            }

            $response = Http::withToken($accessToken)
                ->timeout(10)
                ->post("https://fcm.googleapis.com/v1/projects/{$projectId}/messages:send", [
                    'message' => [
                        'token' => $token,
                        'notification' => [
                            'title' => $title,
                            'body' => $body,
                        ],
                        'data' => array_map('strval', $data),
                    ],
                ]);

            if (!$response->successful()) {
                Log::warning('FCM HTTP v1 push failed', ['status' => $response->status(), 'body' => $response->body()]);
                return false;
            }
            return true;
        } catch (\Throwable $e) {
            Log::error('FCM HTTP v1 push exception: ' . $e->getMessage());
            return false;
        }
    }

    protected function getGoogleAccessToken(?array $creds): ?string
    {
        if (empty($creds['client_email']) || empty($creds['private_key'])) {
            return null;
        }

        $now = time();
        $header = rtrim(strtr(base64_encode(json_encode(['alg' => 'RS256', 'typ' => 'JWT'])), '+/', '-_'), '=');
        $claims = rtrim(strtr(base64_encode(json_encode([
            'iss' => $creds['client_email'],
            'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
            'aud' => 'https://oauth2.googleapis.com/token',
            'iat' => $now,
            'exp' => $now + 3600,
        ])), '+/', '-_'), '=');

        $signatureInput = $header . '.' . $claims;
        openssl_sign($signatureInput, $signature, $creds['private_key'], OPENSSL_ALGO_SHA256);
        $jwt = $signatureInput . '.' . rtrim(strtr(base64_encode($signature), '+/', '-_'), '=');

        $response = Http::asForm()->timeout(10)->post('https://oauth2.googleapis.com/token', [
            'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
            'assertion' => $jwt,
        ]);

        return $response->successful() ? ($response->json()['access_token'] ?? null) : null;
    }
}
