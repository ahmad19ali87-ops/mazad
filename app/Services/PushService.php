<?php

namespace App\Services;

use App\Models\AdminBroadcast;
use App\Models\DeviceToken;
use App\Models\User;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * إرسال الإشعارات إلى الهواتف عبر Firebase Cloud Messaging (HTTP v1).
 * مفتاح Service account يبقى على السيرفر فقط ولا يدخل المستودع.
 */
class PushService
{
    private const TOKEN_CACHE_KEY = 'fcm_access_token';
    private const SCOPE = 'https://www.googleapis.com/auth/firebase.messaging';
    // نفس قناة الإشعارات التي ينشئها التطبيق
    private const CHANNEL = 'mazad_syria_alerts';

    public function isConfigured(): bool
    {
        return $this->credentials() !== null;
    }

    public function sendToUser(int $userId, string $title, string $body, array $data = []): void
    {
        $this->safely(function () use ($userId, $title, $body, $data) {
            $devices = DeviceToken::query()->signedIn()->where('user_id', $userId)->get();
            $this->deliver($devices, $title, $body, $data);
        });
    }

    public function sendBroadcast(AdminBroadcast $broadcast): void
    {
        $this->safely(function () use ($broadcast) {
            $query = DeviceToken::query();

            // «الكل» يشمل الزوار، وبقية الفئات للمسجلين دخولهم فقط
            if ($broadcast->target_audience !== 'all') {
                $users = User::query()->select('id');
                match ($broadcast->target_audience) {
                    'sellers' => $users->where('role', 'seller'),
                    'buyers' => $users->where('role', 'user'),
                    'verified' => $users->whereNotNull('badge_verified_at'),
                    default => $users->whereRaw('1 = 0'),
                };
                $query->signedIn()->whereIn('user_id', $users);
            }

            $data = ['type' => 'admin_broadcast', 'action_url' => (string) $broadcast->action_url];

            $query->chunkById(100, function (Collection $devices) use ($broadcast, $data) {
                $this->deliver($devices, $broadcast->title, $broadcast->message, $data);
            });
        });
    }

    /** يحصل على رمز وصول من Google، ويرمي استثناء يشرح السبب إن فشل. */
    public function accessToken(): string
    {
        return Cache::remember(self::TOKEN_CACHE_KEY, 3000, function () {
            $credentials = $this->credentials() ?? throw new \RuntimeException('Firebase credentials file is missing or invalid.');
            $tokenUri = $credentials['token_uri'] ?? 'https://oauth2.googleapis.com/token';
            $now = time();

            $encode = fn (string $value) => rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
            $unsigned = $encode(json_encode(['alg' => 'RS256', 'typ' => 'JWT'])) . '.' . $encode(json_encode([
                'iss' => $credentials['client_email'],
                'scope' => self::SCOPE,
                'aud' => $tokenUri,
                'iat' => $now,
                'exp' => $now + 3600,
            ]));

            if (! openssl_sign($unsigned, $signature, $credentials['private_key'], OPENSSL_ALGO_SHA256)) {
                throw new \RuntimeException('Could not sign the Firebase request with the private key.');
            }

            $response = Http::asForm()->timeout(15)->post($tokenUri, [
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion' => $unsigned . '.' . $encode($signature),
            ]);

            return $response->throw()->json('access_token')
                ?? throw new \RuntimeException('Google did not return an access token.');
        });
    }

    private function deliver(Collection $devices, string $title, string $body, array $data): void
    {
        if ($devices->isEmpty()) {
            return;
        }

        $url = 'https://fcm.googleapis.com/v1/projects/' . $this->credentials()['project_id'] . '/messages:send';
        $accessToken = $this->accessToken();

        $message = [
            'notification' => ['title' => $title, 'body' => Str::limit($body, 240)],
            'android' => [
                'priority' => 'HIGH',
                'notification' => ['channel_id' => self::CHANNEL],
            ],
        ];
        $data = array_map('strval', array_filter($data, fn ($v) => $v !== null && $v !== ''));
        if ($data !== []) {
            $message['data'] = $data;
        }

        $devices = $devices->values();
        $responses = Http::pool(fn (Pool $pool) => $devices->map(
            fn (DeviceToken $device) => $pool->withToken($accessToken)->timeout(15)
                ->post($url, ['message' => ['token' => $device->token] + $message])
        )->all());

        foreach ($devices as $i => $device) {
            $response = $responses[$i] ?? null;

            if (! $response instanceof Response) {
                Log::warning('FCM: request failed for device ' . $device->id);
            } elseif ($response->status() === 404) {
                // التطبيق حُذف من الجهاز أو انتهت صلاحية الرمز
                $device->delete();
            } elseif ($response->failed()) {
                if ($response->status() === 401) {
                    Cache::forget(self::TOKEN_CACHE_KEY);
                }
                Log::warning('FCM: ' . $response->status() . ' ' . Str::limit($response->body(), 300));
            }
        }
    }

    private function credentials(): ?array
    {
        $path = config('services.fcm.credentials');
        if (! $path || ! is_readable($path)) {
            return null;
        }

        $json = json_decode((string) file_get_contents($path), true);

        return isset($json['project_id'], $json['client_email'], $json['private_key']) ? $json : null;
    }

    // فشل الإشعار لا يجوز أن يعطّل العملية التي أنشأته
    private function safely(callable $send): void
    {
        if (! $this->isConfigured()) {
            return;
        }

        try {
            $send();
        } catch (Throwable $e) {
            Log::warning('FCM send failed: ' . $e->getMessage());
        }
    }
}
