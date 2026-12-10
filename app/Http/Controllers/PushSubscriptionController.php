<?php

namespace App\Http\Controllers;

use App\Models\PushSubscription;
use App\Services\WebPushService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class PushSubscriptionController extends Controller
{
    public function status(Request $request, WebPushService $webPush): JsonResponse
    {
        $user = $request->user();
        $tableReady = Schema::hasTable('push_subscriptions');

        $devices = $tableReady
            ? $user->pushSubscriptions()
                ->latest('updated_at')
                ->get(['id', 'device_name', 'is_active', 'last_used_at', 'updated_at'])
            : collect();

        return response()->json([
            'configured' => $webPush->isConfigured(),
            'can_send' => $webPush->canSendInCurrentEnvironment(),
            'vapid_public_key' => $webPush->isConfigured() ? (string) config('webpush.vapid.public_key') : '',
            'devices_count' => $devices->count(),
            'active_count' => $devices->where('is_active', true)->count(),
            'devices' => $devices->values(),
        ]);
    }

    public function subscribe(Request $request): JsonResponse
    {
        if (! Schema::hasTable('push_subscriptions')) {
            return response()->json([
                'message' => 'Tabel push_subscriptions belum tersedia. Jalankan migration terlebih dahulu.',
            ], 503);
        }

        $validated = $request->validate([
            'endpoint' => ['required', 'url', 'max:1000'],
            'keys' => ['required', 'array'],
            'keys.p256dh' => ['required', 'string', 'max:512'],
            'keys.auth' => ['required', 'string', 'max:512'],
            'content_encoding' => ['nullable', 'string', 'in:aes128gcm'],
            'device_name' => ['nullable', 'string', 'max:120'],
        ]);

        $scheme = strtolower((string) parse_url($validated['endpoint'], PHP_URL_SCHEME));
        if ($scheme !== 'https') {
            return response()->json([
                'message' => 'Endpoint Web Push harus menggunakan protokol HTTPS.',
            ], 422);
        }

        $endpoint = trim($validated['endpoint']);
        $hash = hash('sha256', $endpoint);
        $userAgent = Str::limit((string) $request->userAgent(), 255, '');
        $deviceName = filled($validated['device_name'] ?? null)
            ? trim((string) $validated['device_name'])
            : $this->detectDeviceName($userAgent);

        $subscription = PushSubscription::updateOrCreate(
            ['endpoint_hash' => $hash],
            [
                'user_id' => $request->user()->id,
                'endpoint' => $endpoint,
                'p256dh_key' => $validated['keys']['p256dh'],
                'auth_token' => $validated['keys']['auth'],
                'content_encoding' => $validated['content_encoding'] ?? 'aes128gcm',
                'device_name' => $deviceName,
                'user_agent' => $userAgent,
                'is_active' => true,
            ]
        );

        return response()->json([
            'message' => 'Notifikasi push berhasil diaktifkan untuk perangkat ini.',
            'subscription_id' => $subscription->id,
            'is_active' => $subscription->is_active,
        ]);
    }

    public function unsubscribe(Request $request): JsonResponse
    {
        if (! Schema::hasTable('push_subscriptions')) {
            return response()->json(['message' => 'OK', 'deactivated' => 0]);
        }

        $validated = $request->validate([
            'endpoint' => ['nullable', 'url', 'max:1000'],
        ]);

        $query = $request->user()->pushSubscriptions();
        if (! empty($validated['endpoint'])) {
            $query->where('endpoint_hash', hash('sha256', trim($validated['endpoint'])));
        }

        $count = $query->update(['is_active' => false]);

        return response()->json([
            'message' => 'Notifikasi push dinonaktifkan.',
            'deactivated' => $count,
        ]);
    }

    public function toggle(Request $request): JsonResponse
    {
        if (! Schema::hasTable('push_subscriptions')) {
            return response()->json([
                'message' => 'Tabel push_subscriptions belum tersedia.',
            ], 503);
        }

        $validated = $request->validate([
            'subscription_id' => ['nullable', 'integer'],
            'endpoint' => ['nullable', 'url', 'max:1000'],
            'is_active' => ['required', 'boolean'],
        ]);

        $query = $request->user()->pushSubscriptions();

        if (! empty($validated['subscription_id'])) {
            $query->where('id', (int) $validated['subscription_id']);
        } elseif (! empty($validated['endpoint'])) {
            $query->where('endpoint_hash', hash('sha256', trim($validated['endpoint'])));
        }

        $updated = $query->update(['is_active' => (bool) $validated['is_active']]);

        return response()->json([
            'message' => $validated['is_active']
                ? 'Notifikasi perangkat diaktifkan.'
                : 'Notifikasi perangkat dinonaktifkan.',
            'updated' => $updated,
            'is_active' => (bool) $validated['is_active'],
        ]);
    }

    private function detectDeviceName(string $userAgent): string
    {
        $ua = strtolower($userAgent);
        $os = match (true) {
            str_contains($ua, 'android') => 'Android',
            str_contains($ua, 'iphone'), str_contains($ua, 'ipad') => 'iOS',
            str_contains($ua, 'windows') => 'Windows',
            str_contains($ua, 'mac') => 'macOS',
            str_contains($ua, 'linux') => 'Linux',
            default => 'Perangkat',
        };

        $browser = match (true) {
            str_contains($ua, 'edg') => 'Edge',
            str_contains($ua, 'chrome') => 'Chrome',
            str_contains($ua, 'firefox') => 'Firefox',
            str_contains($ua, 'safari') => 'Safari',
            default => 'Browser',
        };

        return "{$browser} ({$os})";
    }
}
