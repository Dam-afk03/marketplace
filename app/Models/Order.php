<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Storage;

class Order extends Model
{
    public const ACTIVE_STATUSES = [
        'menunggu',
        'menunggu_verifikasi',
        'dibayar',
        'diproses',
    ];

    public const STATUS_LABELS = [
        'menunggu' => 'Menunggu Pembayaran',
        'menunggu_verifikasi' => 'Menunggu Verifikasi',
        'dibayar' => 'Dibayar',
        'diproses' => 'Diproses',
        'selesai' => 'Selesai',
        'batal' => 'Dibatalkan',
    ];

    public const PAYMENT_STATUS_LABELS = [
        'menunggu_pembayaran' => 'Menunggu Pembayaran',
        'menunggu_verifikasi' => 'Menunggu Verifikasi',
        'dibayar' => 'Dibayar',
        'ditolak' => 'Bukti Ditolak (Upload Ulang)',
        'dibatalkan' => 'Dibatalkan',
    ];

    public const PAYMENT_METHOD_LABELS = [
        'whatsapp_manual' => 'Transfer Manual & Konfirmasi WhatsApp Admin',
    ];

    protected $fillable = [
        'user_id',
        'product_id',
        'product_name',
        'product_game',
        'buyer_name',
        'buyer_email',
        'buyer_whatsapp',
        'kode_order',
        'harga',
        'payment_method',
        'payment_status',
        'status',
        'catatan',
    ];

    protected function casts(): array
    {
        return [
            'harga' => 'integer',
            'payment_proof_uploaded_at' => 'datetime',
            'payment_proof_notified_at' => 'datetime',
            'payment_verified_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function testimonial(): HasOne
    {
        return $this->hasOne(Testimonial::class);
    }

    public function verifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status] ?? ucfirst(str_replace('_', ' ', (string) $this->status));
    }

    public function paymentStatusLabel(): string
    {
        $key = $this->payment_status ?: 'menunggu_pembayaran';

        return self::PAYMENT_STATUS_LABELS[$key] ?? ucfirst(str_replace('_', ' ', $key));
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public static function isPaymentMethodConfigured(array $method): bool
    {
        if (! (bool) ($method['enabled'] ?? false)) {
            return false;
        }

        if (($method['type'] ?? '') === 'qris') {
            $hasQrisImage = filled(self::resolveQrisImageUrl($method['qris_image'] ?? null));
            $hasMerchantInfo = filled($method['account_number'] ?? null) && filled($method['account_name'] ?? null);

            return $hasQrisImage || $hasMerchantInfo;
        }

        return filled($method['account_number'] ?? null) && filled($method['account_name'] ?? null);
    }

    public static function resolveQrisImageUrl(?string $path): ?string
    {
        if (blank($path)) {
            return null;
        }

        $trimmed = trim($path);
        if (str_contains($trimmed, '://') || str_contains($trimmed, '..')) {
            return null;
        }

        $normalized = ltrim(str_replace('\\', '/', $trimmed), '/');
        $ext = strtolower(pathinfo($normalized, PATHINFO_EXTENSION));
        if (! in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            return null;
        }

        $publicFile = public_path($normalized);
        if (is_file($publicFile) && @getimagesize($publicFile) !== false) {
            return asset($normalized);
        }

        $storagePath = str_starts_with($normalized, 'storage/')
            ? substr($normalized, 8)
            : $normalized;

        if (Storage::disk('public')->exists($storagePath)) {
            $diskPath = Storage::disk('public')->path($storagePath);
            if (is_file($diskPath) && @getimagesize($diskPath) !== false) {
                return asset('storage/' . $storagePath);
            }
        }

        return null;
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public static function configuredPaymentMethods(): array
    {
        return collect(self::availablePaymentMethods())
            ->filter(fn (array $method) => self::isPaymentMethodConfigured($method))
            ->all();
    }

    public function canUploadPaymentProof(): bool
    {
        if ($this->status === 'batal' || $this->payment_status === 'dibatalkan') {
            return false;
        }

        if ($this->payment_status === 'dibayar' || $this->status === 'selesai') {
            return false;
        }

        return in_array($this->payment_status ?: 'menunggu_pembayaran', [
            'menunggu_pembayaran',
            'menunggu_verifikasi',
            'ditolak',
        ], true);
    }

    public function qrisImageUrl(): ?string
    {
        $details = $this->paymentMethodDetails();

        return $details ? self::resolveQrisImageUrl($details['qris_image'] ?? null) : null;
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public static function availablePaymentMethods(): array
    {
        return collect(config('store.payment_methods', []))
            ->filter(fn (array $method) => (bool) ($method['enabled'] ?? false))
            ->all();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function paymentMethodDetails(): ?array
    {
        $key = (string) ($this->payment_method ?: 'whatsapp_manual');
        $methods = config('store.payment_methods', []);

        return $methods[$key] ?? null;
    }

    public function paymentMethodLabel(): string
    {
        $key = $this->payment_method ?: 'whatsapp_manual';
        $details = $this->paymentMethodDetails();

        if ($details && ! empty($details['label'])) {
            return (string) $details['label'];
        }

        return self::PAYMENT_METHOD_LABELS[$key] ?? 'Konfirmasi Manual Admin';
    }

    public function productName(): string
    {
        return $this->product?->nama ?? (filled($this->product_name) ? (string) $this->product_name : 'Akun Game');
    }

    public function productGame(): ?string
    {
        return $this->product?->game ?? (filled($this->product_game) ? (string) $this->product_game : null);
    }
}
