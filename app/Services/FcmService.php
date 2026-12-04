<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Dependency-free Firebase Cloud Messaging (HTTP v1) sender.
 *
 * Authenticates with the service-account JSON by minting a RS256 JWT and
 * exchanging it for a short-lived OAuth2 access token (cached), then posts
 * messages to https://fcm.googleapis.com/v1/projects/{project}/messages:send
 *
 * The message `data` payload always carries `action_url` so a notification
 * tap can deep-link to the right page (web, WebView, or native app).
 */
class FcmService
{
    private ?array $credentials = null;

    private function credentials(): array
    {
        if ($this->credentials !== null) {
            return $this->credentials;
        }

        $path = config('firebase.credentials');

        if (!is_readable($path)) {
            throw new RuntimeException("Firebase credentials not readable at: {$path}");
        }

        $json = json_decode((string) file_get_contents($path), true);

        if (!is_array($json) || empty($json['private_key'])) {
            throw new RuntimeException('Invalid Firebase service-account JSON.');
        }

        return $this->credentials = $json;
    }

    private function projectId(): string
    {
        $id = config('firebase.project_id');

        if (!empty($id)) {
            return $id;
        }

        return $this->credentials()['project_id'];
    }

    private function base64Url(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    /**
     * Get (and cache) an OAuth2 access token for FCM.
     */
    private function accessToken(): string
    {
        return Cache::remember('firebase_fcm_access_token', 3000, function () {
            $cred = $this->credentials();
            $now = time();

            $header = ['alg' => 'RS256', 'typ' => 'JWT'];
            $claim = [
                'iss' => $cred['client_email'],
                'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
                'aud' => $cred['token_uri'],
                'exp' => $now + 3600,
                'iat' => $now,
            ];

            $segments = [
                $this->base64Url((string) json_encode($header)),
                $this->base64Url((string) json_encode($claim)),
            ];

            $signingInput = implode('.', $segments);
            $signature = '';
            $ok = openssl_sign($signingInput, $signature, $cred['private_key'], 'sha256');

            if (!$ok) {
                throw new RuntimeException('Failed to sign Firebase JWT.');
            }

            $segments[] = $this->base64Url($signature);
            $jwt = implode('.', $segments);

            $response = Http::asForm()->timeout(15)->post($cred['token_uri'], [
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion' => $jwt,
            ]);

            if (!$response->successful()) {
                throw new RuntimeException('Firebase auth failed: ' . $response->body());
            }

            return $response->json('access_token');
        });
    }

    /**
     * Send one message to a single device token.
     *
     * @param array $notification ['title' => ..., 'body' => ...]
     * @param array $data         flat string map (action_url, notification_id, type, ...)
     */
    public function sendToToken(string $token, array $notification, array $data = []): bool
    {
        return $this->send([$token], $notification, $data)['success'] > 0;
    }

    /**
     * Send the same message to many device tokens (looped; each token is one
     * FCM v1 request). Returns ['success' => int, 'failure' => int].
     */
    public function send(array $tokens, array $notification, array $data = []): array
    {
        $tokens = array_values(array_unique(array_filter($tokens)));

        if (empty($tokens)) {
            return ['success' => 0, 'failure' => 0];
        }

        try {
            $access = $this->accessToken();
            $url = 'https://fcm.googleapis.com/v1/projects/' . $this->projectId() . '/messages:send';
        } catch (\Throwable $e) {
            Log::warning('[FCM] Not sending: ' . $e->getMessage());

            return ['success' => 0, 'failure' => count($tokens)];
        }

        // FCM data values must be strings.
        $data = array_map('strval', $data);

        $success = 0;
        $failure = 0;

        foreach ($tokens as $token) {
            $payload = [
                'message' => [
                    'token' => $token,
                    'notification' => [
                        'title' => (string) ($notification['title'] ?? ''),
                        'body' => (string) ($notification['body'] ?? ''),
                    ],
                    'data' => $data,
                    'android' => [
                        'priority' => 'high',
                        'notification' => ['channel_id' => 'pratibha_default'],
                    ],
                    'apns' => [
                        'headers' => ['apns-priority' => '10'],
                        'payload' => ['aps' => ['sound' => 'default']],
                    ],
                ],
            ];

            try {
                $response = Http::withToken($access)->timeout(15)->post($url, $payload);

                if ($response->successful()) {
                    $success++;
                } else {
                    $failure++;
                    Log::warning('[FCM] Send failed (' . $response->status() . '): ' . $response->body());
                }
            } catch (\Throwable $e) {
                $failure++;
                Log::warning('[FCM] Send exception: ' . $e->getMessage());
            }
        }

        return ['success' => $success, 'failure' => $failure];
    }
}