@extends('layouts.app')
@section('title', 'Konfirmasi Pesanan — ' . $order->kode_order)
@section('content')
@php
    $statusGuide = match ($order->status) {
        'menunggu_verifikasi' => [
            'badge' => 'is-warning',
            'title' => 'Menunggu Verifikasi Admin',
            'desc' => 'Konfirmasi pembayaran Anda telah diterima. Admin sedang memverifikasi pembayaran dan akan memproses akun melalui WhatsApp.',
        ],
        'dibayar' => [
            'badge' => 'is-info',
            'title' => 'Pembayaran Terkonfirmasi',
            'desc' => 'Pembayaran Anda telah diverifikasi. Admin sedang menyiapkan data akun untuk dikirimkan kepada Anda.',
        ],
        'diproses' => [
            'badge' => 'is-info',
            'title' => 'Pesanan Sedang Diproses',
            'desc' => 'Admin sedang memproses serah terima data akun kepada Anda melalui WhatsApp.',
        ],
        'selesai' => [
            'badge' => 'is-ready',
            'title' => 'Pesanan Selesai',
            'desc' => 'Transaksi telah selesai. Anda dapat memberikan testimoni melalui halaman Pesanan Saya.',
        ],
        default => [
            'badge' => 'is-neutral',
            'title' => $order->statusLabel(),
            'desc' => 'Pantau perkembangan pesanan Anda melalui halaman Pesanan Saya.',
        ],
    };

    $waText = rawurlencode('Halo Admin ' . config('app.name') . ', saya ingin menanyakan status pesanan ' . $order->kode_order . '.');
@endphp

<section class="checkout-section">
    <div class="checkout-wrap">
        <div class="checkout-panel confirm-card">
            <span class="status-pill {{ $statusGuide['badge'] }}">{{ $order->statusLabel() }}</span>
            <h2 class="mt-3 mb-2">{{ $statusGuide['title'] }}</h2>
            <p class="checkout-subtitle mb-4">{{ $statusGuide['desc'] }}</p>

            <div class="confirm-details-grid">
                <div class="info-item">
                    <span>Nomor Pesanan</span>
                    <strong>{{ $order->kode_order }}</strong>
                </div>
                <div class="info-item">
                    <span>Produk Dibeli</span>
                    <strong>{{ $order->productName() }}</strong>
                </div>
                <div class="info-item">
                    <span>Total Pembayaran</span>
                    <strong class="text-pink">Rp{{ number_format($order->harga, 0, ',', '.') }}</strong>
                </div>
                <div class="info-item">
                    <span>Status Pembayaran</span>
                    <strong>{{ $order->paymentStatusLabel() }}</strong>
                </div>
                <div class="info-item">
                    <span>Metode Pembayaran</span>
                    <strong>{{ $order->paymentMethodLabel() }}</strong>
                </div>
                <div class="info-item">
                    <span>WhatsApp Pembeli</span>
                    <strong>{{ $order->buyer_whatsapp ?: ($order->user?->phone ?: '-') }}</strong>
                </div>
            </div>

            <div class="confirm-actions">
                <a class="checkout-submit-btn text-decoration-none text-center" href="{{ route('orders.index') }}">
                    Lihat Pesanan Saya
                </a>
                <a class="checkout-secondary-btn text-decoration-none text-center" target="_blank" rel="noopener"
                   href="https://wa.me/{{ config('store.whatsapp') }}?text={{ $waText }}">
                    💬 Hubungi Admin WhatsApp
                </a>
            </div>
        </div>
    </div>
</section>
@endsection
