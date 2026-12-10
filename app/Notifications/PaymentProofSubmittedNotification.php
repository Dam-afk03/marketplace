<?php

namespace App\Notifications;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class PaymentProofSubmittedNotification extends Notification
{
    use Queueable;

    public function __construct(public readonly Order $order)
    {
    }

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'order_id' => $this->order->id,
            'kode_order' => $this->order->kode_order,
            'buyer_name' => $this->order->buyer_name ?: $this->order->user?->name,
            'product_name' => $this->order->productName(),
            'harga' => $this->order->harga,
            'payment_method' => $this->order->paymentMethodLabel(),
            'uploaded_at' => optional($this->order->payment_proof_uploaded_at)->toIso8601String(),
            'url' => route('admin.orders.show', $this->order),
        ];
    }
}
