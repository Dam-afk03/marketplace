<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Product extends Model
{
    public const BLOCKING_ORDER_STATUSES = [
        'menunggu',
        'menunggu_verifikasi',
        'dibayar',
        'diproses',
        'selesai',
    ];

    public const BLOCKING_PAYMENT_STATUSES = [
        'menunggu_pembayaran',
        'menunggu_verifikasi',
        'dibayar',
    ];

    protected $fillable = [
        'nama', 'slug', 'game', 'harga', 'stok', 'rank', 'level',
        'login_via', 'deskripsi', 'gambar', 'gambar2', 'gambar3',
        'status', 'is_archived', 'sold_at',
    ];

    protected function casts(): array
    {
        return [
            'harga' => 'integer',
            'stok' => 'integer',
            'level' => 'integer',
            'is_archived' => 'boolean',
            'sold_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Product $product) {
            if (blank($product->slug) && filled($product->nama)) {
                $product->slug = Str::slug($product->nama) . '-' . Str::lower(Str::random(6));
            }
        });
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function testimonials(): HasManyThrough
    {
        return $this->hasManyThrough(Testimonial::class, Order::class);
    }

    public function blockingOrders(): HasMany
    {
        return $this->orders()->where(function (Builder $query) {
            $query->whereIn('status', self::BLOCKING_ORDER_STATUSES)
                ->orWhereIn('payment_status', self::BLOCKING_PAYMENT_STATUSES);
        });
    }

    public function canBeDeleted(): bool
    {
        if ($this->status !== 'tersedia') {
            return false;
        }

        if (isset($this->blocking_orders_count)) {
            return (int) $this->blocking_orders_count === 0;
        }

        return ! $this->blockingOrders()->exists();
    }

    public function fallbackImageUrl(): string
    {
        return asset($this->game === 'ff' ? 'images/ff.png' : 'images/mobileLegend.png');
    }

    public function resolveImageUrl(?string $path): ?string
    {
        if (blank($path)) {
            return null;
        }

        $normalized = ltrim(str_replace('\\', '/', trim($path)), '/');

        if (str_starts_with($normalized, 'storage/')) {
            $normalized = substr($normalized, 8);
        }

        if (Storage::disk('public')->exists($normalized)) {
            return asset('storage/' . $normalized);
        }

        if (str_starts_with($normalized, 'images/') && is_file(public_path($normalized))) {
            return asset($normalized);
        }

        return null;
    }

    /**
     * @return array<int, string>
     */
    public function galleryImageUrls(): array
    {
        return collect([$this->gambar, $this->gambar2, $this->gambar3])
            ->map(fn ($path) => $this->resolveImageUrl($path))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    public function primaryImageUrl(): string
    {
        return $this->galleryImageUrls()[0] ?? $this->fallbackImageUrl();
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_archived', false);
    }

    public function scopeArchived(Builder $query): Builder
    {
        return $query->where('is_archived', true);
    }

    public function isSold(): bool
    {
        return $this->status !== 'tersedia' || $this->stok < 1;
    }

    public function activeOrder(): ?Order
    {
        if ($this->relationLoaded('orders')) {
            return $this->orders
                ->whereIn('status', Order::ACTIVE_STATUSES)
                ->sortByDesc('id')
                ->first();
        }

        return $this->orders()
            ->whereIn('status', Order::ACTIVE_STATUSES)
            ->latest('id')
            ->first();
    }

    public function isReservedByOther(?User $user): bool
    {
        $active = $this->activeOrder();
        if (! $active) {
            return false;
        }

        return ! $user || $active->user_id !== $user->id;
    }

    public function pendingOrderFor(?User $user): ?Order
    {
        if (! $user) {
            return null;
        }

        $active = $this->activeOrder();
        if ($active && $active->user_id === $user->id) {
            return $active;
        }

        return null;
    }
}
