@extends('layouts.admin')
@section('title', 'Transaksi & Pesanan')
@section('heading', 'Transaksi & Pesanan')
@section('content')
<div class="admin-panel">
    <form method="GET" action="{{ route('admin.orders.index') }}" class="admin-search-form">
        <input type="search" name="q" value="{{ $search }}" placeholder="Cari kode pesanan, nama pembeli, email, atau produk...">
        <select name="status" aria-label="Filter status pesanan">
            <option value="">Semua Status Pesanan</option>
            @foreach(\App\Models\Order::STATUS_LABELS as $statusKey => $statusLabel)
                <option value="{{ $statusKey }}" @selected($statusFilter === $statusKey)>{{ $statusLabel }}</option>
            @endforeach
        </select>
        <select name="payment_status" aria-label="Filter status pembayaran">
            <option value="">Semua Status Pembayaran</option>
            @foreach(\App\Models\Order::PAYMENT_STATUS_LABELS as $payKey => $payLabel)
                <option value="{{ $payKey }}" @selected($paymentFilter === $payKey)>{{ $payLabel }}</option>
            @endforeach
        </select>
        <button type="submit" class="btn-ks-primary">Filter</button>
        @if($search !== '' || $statusFilter !== '' || $paymentFilter !== '')
            <a href="{{ route('admin.orders.index') }}" class="admin-btn-link">Reset</a>
        @endif
    </form>
</div>

<div class="admin-table-wrap">
    <table class="admin-table">
        <thead>
            <tr>
                <th>Kode Pesanan</th>
                <th>Pembeli</th>
                <th>Produk</th>
                <th>Harga</th>
                <th>Metode</th>
                <th>Status Pesanan</th>
                <th>Status Pembayaran</th>
                <th>Waktu</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse($orders as $order)
                @php
                    $orderBadgeClass = match ($order->status) {
                        'selesai' => 'is-success',
                        'dibayar', 'diproses' => 'is-info',
                        'menunggu_verifikasi' => 'is-warning',
                        'batal' => 'is-danger',
                        default => 'is-muted',
                    };
                    $payBadgeClass = match ($order->payment_status) {
                        'dibayar' => 'is-success',
                        'menunggu_verifikasi' => 'is-warning',
                        'ditolak', 'dibatalkan' => 'is-danger',
                        default => 'is-muted',
                    };
                @endphp
                <tr>
                    <td><strong><a href="{{ route('admin.orders.show', $order) }}">{{ $order->kode_order }}</a></strong></td>
                    <td>
                        <strong>{{ $order->buyer_name ?: $order->user?->name }}</strong>
                        <div class="admin-meta-note">{{ $order->buyer_email ?: $order->user?->email }}</div>
                    </td>
                    <td>{{ $order->productName() }}</td>
                    <td><strong>Rp{{ number_format($order->harga, 0, ',', '.') }}</strong></td>
                    <td>{{ $order->paymentMethodLabel() }}</td>
                    <td><span class="status-badge {{ $orderBadgeClass }}">{{ $order->statusLabel() }}</span></td>
                    <td><span class="status-badge {{ $payBadgeClass }}">{{ $order->paymentStatusLabel() }}</span></td>
                    <td>{{ $order->created_at->format('d/m/Y H:i') }}</td>
                    <td>
                        <a href="{{ route('admin.orders.show', $order) }}" class="admin-btn-link">Detail</a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="9" class="empty-state">Tidak ada transaksi yang cocok dengan filter saat ini.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-3">{{ $orders->links() }}</div>
@endsection
