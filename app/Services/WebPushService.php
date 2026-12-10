<?php

namespace App\Services;

use App\Models\PushSubscription;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class WebPushService
{
    public function isConfigured(): bool
    {
        return filled(config('webpush.vapid.public_key'))
            && filled(config('webpush.vapid.private_key'))
            && filled(config('webpush.vapid.subject'));
    }

    public function canSendInCurrentEnvironment(): bool
    {
        if (! $this->isConfigured()) {
            return false;
        }

        if (app()->isProduction() && config('webpush.require_https_in_production', true)) {
            $appUrl = strtolower((string) config('app.url'));
            if (! str_starts_with($appUrl, 'https://')) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param array<string, mixed> $payload
     */
    public function sendToUser(User $user, array $payload): int
    {
        if (! Schema::hasTable('push_subscriptions') || ! $this->canSendInCurrentEnvironment()) {
            return 0;
        }

        $subscriptions = $user->pushSubscriptions()
            ->where('is_active', true)
            ->get();

        return $this->sendToSubscriptions($subscriptions, $payload);
    }

    /**
     * @param array<string, mixed> $payload
     */
    public function sendToAdmins(array $payload): int
    {
        if (! Schema::hasTable('push_subscriptions') || ! $this->canSendInCurrentEnvironment()) {
            return 0;
        }

        $subscriptions = PushSubscription::query()
            ->where('is_active', true)
            ->whereHas('user', fn ($q) => $q->where('role', 'admin'))
            ->get();

        return $this->sendToSubscriptions($subscriptions, $payload);
    }

    /**
     * @param Collection<int, PushSubscription> $subscriptions
     * @param array<string, mixed> $payload
     */
    public function sendToSubscriptions(Collection $subscriptions, array $payload): int
    {
        if ($subscriptions->isEmpty() || ! $this->canSendInCurrentEnvironment()) {
            return 0;
        }

        $safePayload = $this->sanitizeLockScreenPayload($payload);
        $jsonPayload = json_encode($safePayload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if (! is_string($jsonPayload)) {
            return 0;
        }

        $sentCount = 0;

        foreach ($subscriptions as $subscription) {
            if ($this->sendSingle($subscription, $jsonPayload)) {
                $sentCount++;
            }
        }

        return $sentCount;
    }

    public function sendSingle(PushSubscription $subscription, string $jsonPayload): bool
    {
        $endpoint = trim((string) $subscription->endpoint);

        if (! filter_var($endpoint, FILTER_VALIDATE_URL)) {
            return false;
        }

        $scheme = strtolower((string) parse_url($endpoint, PHP_URL_SCHEME));
        if ($scheme !== 'https') {
            return false;
        }

        try {
            $jwt = $this->createVapidJwt($endpoint);
            $encryptedBody = $this->encryptPayload(
                $jsonPayload,
                (string) $subscription->p256dh_key,
                (string) $subscription->auth_token
            );

            $publicKey = (string) config('webpush.vapid.public_key');
            $ttl = max(60, (int) config('webpush.ttl', 86400));

            $response = Http::timeout(8)
                ->withHeaders([
                    'Authorization' => "vapid t={$jwt}, k={$publicKey}",
                    'Content-Encoding' => 'aes128gcm',
                    'TTL' => (string) $ttl,
                    'Urgency' => 'normal',
                ])
                ->withBody($encryptedBody, 'application/octet-stream')
                ->post($endpoint);

            if (in_array($response->status(), [404, 410], true)) {
                $subscription->update(['is_active' => false]);
                return false;
            }

            if ($response->successful()) {
                $subscription->update(['last_used_at' => now()]);
                return true;
            }

            Log::warning('Web Push delivery returned non-success status.', [
                'status' => $response->status(),
                'subscription_id' => $subscription->id,
            ]);

            return false;
        } catch (\Throwable $e) {
            Log::warning('Web Push delivery failed safely.', [
                'subscription_id' => $subscription->id,
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }

    public static function sanitizeReason(?string $reason): string
    {
        $clean = trim(preg_replace('/\s+/', ' ', strip_tags((string) $reason)) ?? '');

        return $clean !== '' ? Str::limit($clean, 120) : 'Bukti belum sesuai, silakan unggah ulang.';
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    private function sanitizeLockScreenPayload(array $payload): array
    {
        return [
            'title' => Str::limit(trim(strip_tags((string) ($payload['title'] ?? config('app.name')))), 80),
            'body' => Str::limit(trim(strip_tags((string) ($payload['body'] ?? 'Ada pembaruan status pesanan.'))), 180),
            'url' => (string) ($payload['url'] ?? '/'),
            'tag' => (string) ($payload['tag'] ?? 'kuronestore-notif'),
            'icon' => '/icons/icon-192x192.png',
            'badge' => '/icons/icon-192x192.png',
        ];
    }

    private function createVapidJwt(string $endpoint): string
    {
        $parts = parse_url($endpoint);
        $audience = ($parts['scheme'] ?? 'https') . '://' . ($parts['host'] ?? '');
        if (! empty($parts['port'])) {
            $audience .= ':' . $parts['port'];
        }

        $header = $this->base64UrlEncode((string) json_encode(['typ' => 'JWT', 'alg' => 'ES256']));
        $claims = $this->base64UrlEncode((string) json_encode([
            'aud' => $audience,
            'exp' => time() + 43200,
            'sub' => (string) config('webpush.vapid.subject'),
        ], JSON_UNESCAPED_SLASHES));

        $signingInput = $header . '.' . $claims;

        $privatePem = $this->buildVapidPrivatePem(
            (string) config('webpush.vapid.private_key'),
            (string) config('webpush.vapid.public_key')
        );

        $pkey = openssl_pkey_get_private($privatePem);
        if (! $pkey) {
            throw new \RuntimeException('VAPID private key tidak valid.');
        }

        $derSignature = '';
        if (! openssl_sign($signingInput, $derSignature, $pkey, OPENSSL_ALGO_SHA256)) {
            throw new \RuntimeException('Gagal menandatangani token VAPID.');
        }

        $rawSignature = $this->derToRawEcdsaSignature($derSignature);

        return $signingInput . '.' . $this->base64UrlEncode($rawSignature);
    }

    private function encryptPayload(string $plaintext, string $p256dhBase64Url, string $authBase64Url): string
    {
        $uaPublicRaw = $this->base64UrlDecode($p256dhBase64Url);
        $authSecret = $this->base64UrlDecode($authBase64Url);

        if (strlen($uaPublicRaw) !== 65 || strlen($authSecret) !== 16) {
            throw new \RuntimeException('Kunci subscriber Web Push tidak valid.');
        }

        $ephemeralKey = openssl_pkey_new(self::ecKeyOptions());

        if (! $ephemeralKey) {
            throw new \RuntimeException('Gagal membuat kunci ephemeral ECDH.');
        }

        $details = openssl_pkey_get_details($ephemeralKey);
        if (! $details || empty($details['ec']['x']) || empty($details['ec']['y'])) {
            throw new \RuntimeException('Detail kunci ephemeral ECDH tidak tersedia.');
        }

        $asPublicRaw = "\x04"
            . str_pad($details['ec']['x'], 32, "\x00", STR_PAD_LEFT)
            . str_pad($details['ec']['y'], 32, "\x00", STR_PAD_LEFT);

        $uaSpkiPem = $this->rawPublicToSpkiPem($uaPublicRaw);
        $uaPublicKey = openssl_pkey_get_public($uaSpkiPem);
        if (! $uaPublicKey) {
            throw new \RuntimeException('Gagal memuat kunci publik subscriber.');
        }

        $sharedSecret = openssl_pkey_derive($uaPublicKey, $ephemeralKey, 32);
        if (! is_string($sharedSecret) || strlen($sharedSecret) !== 32) {
            throw new \RuntimeException('Gagal menurunkan shared secret ECDH.');
        }

        $salt = random_bytes(16);
        $ikm = hash_hkdf('sha256', $sharedSecret, 32, "WebPush: info\x00" . $uaPublicRaw . $asPublicRaw, $authSecret);
        $cek = hash_hkdf('sha256', $ikm, 16, "Content-Encoding: aes128gcm\x00", $salt);
        $nonce = hash_hkdf('sha256', $ikm, 12, "Content-Encoding: nonce\x00", $salt);

        $tag = '';
        $ciphertext = openssl_encrypt(
            $plaintext . "\x02",
            'aes-128-gcm',
            $cek,
            OPENSSL_RAW_DATA,
            $nonce,
            $tag,
            '',
            16
        );

        if (! is_string($ciphertext) || strlen($tag) !== 16) {
            throw new \RuntimeException('Gagal mengenkripsi payload Web Push.');
        }

        return $salt . pack('N', 4096) . chr(strlen($asPublicRaw)) . $asPublicRaw . $ciphertext . $tag;
    }

    private function buildVapidPrivatePem(string $privateKeyInput, string $publicKeyInput): string
    {
        if (str_contains($privateKeyInput, 'BEGIN EC PRIVATE KEY') || str_contains($privateKeyInput, 'BEGIN PRIVATE KEY')) {
            return $privateKeyInput;
        }

        $d = $this->base64UrlDecode($privateKeyInput);
        $pub = $this->base64UrlDecode($publicKeyInput);

        if (strlen($d) !== 32 || strlen($pub) !== 65) {
            throw new \RuntimeException('Format kunci VAPID harus base64url P-256 (32 byte private, 65 byte public).');
        }

        // SEC1 ECPrivateKey DER untuk prime256v1 (OID 1.2.840.10045.3.1.7)
        $der = hex2bin('30770201010420')
            . $d
            . hex2bin('a00a06082a8648ce3d030107a144034200')
            . $pub;

        return "-----BEGIN EC PRIVATE KEY-----\n"
            . chunk_split(base64_encode($der), 64, "\n")
            . "-----END EC PRIVATE KEY-----\n";
    }

    private function rawPublicToSpkiPem(string $raw65): string
    {
        $der = hex2bin('3059301306072a8648ce3d020106082a8648ce3d030107034200') . $raw65;

        return "-----BEGIN PUBLIC KEY-----\n"
            . chunk_split(base64_encode($der), 64, "\n")
            . "-----END PUBLIC KEY-----\n";
    }

    private function derToRawEcdsaSignature(string $der): string
    {
        $offset = 2;
        if (ord($der[1]) & 0x80) {
            $offset += (ord($der[1]) & 0x7f);
        }

        if (ord($der[$offset]) !== 0x02) {
            throw new \RuntimeException('Signature DER ECDSA tidak valid (R).');
        }
        $rLen = ord($der[$offset + 1]);
        $r = substr($der, $offset + 2, $rLen);
        $offset += 2 + $rLen;

        if (ord($der[$offset]) !== 0x02) {
            throw new \RuntimeException('Signature DER ECDSA tidak valid (S).');
        }
        $sLen = ord($der[$offset + 1]);
        $s = substr($der, $offset + 2, $sLen);

        $r = str_pad(ltrim($r, "\x00"), 32, "\x00", STR_PAD_LEFT);
        $s = str_pad(ltrim($s, "\x00"), 32, "\x00", STR_PAD_LEFT);

        return substr($r, -32) . substr($s, -32);
    }

    /**
     * @return array<string, mixed>
     */
    public static function ecKeyOptions(): array
    {
        $options = [
            'curve_name' => 'prime256v1',
            'private_key_type' => OPENSSL_KEYTYPE_EC,
        ];

        $candidates = array_filter([
            getenv('OPENSSL_CONF') ?: null,
            dirname(PHP_BINARY) . DIRECTORY_SEPARATOR . 'extras' . DIRECTORY_SEPARATOR . 'ssl' . DIRECTORY_SEPARATOR . 'openssl.cnf',
            dirname(PHP_BINARY) . DIRECTORY_SEPARATOR . 'openssl.cnf',
        ]);

        foreach ($candidates as $path) {
            if (is_file($path)) {
                $options['config'] = $path;
                break;
            }
        }

        return $options;
    }

    private function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    private function base64UrlDecode(string $data): string
    {
        $padded = strtr($data, '-_', '+/') . str_repeat('=', (4 - strlen($data) % 4) % 4);
        $decoded = base64_decode($padded, true);

        return is_string($decoded) ? $decoded : '';
    }
}
