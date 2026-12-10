@extends('layouts.admin')
@section('title', 'Dashboard Admin')
@section('heading', 'Dashboard')
@section('content')
<!-- Statistik Utama -->
<div class="admin-stats">
    <div class="stat-card">
        <div class="stat-card-top">
            <span>Total Produk</span>
            <span class="stat-card-icon"><i class="fa-solid fa-gamepad"></i></span>
        </div>
        <strong>{{ $totalProducts }}</strong>
    </div>

    <div class="stat-card">
        <div class="stat-card-top">
            <span>Total Pesanan</span>
            <span class="stat-card-icon"><i class="fa-solid fa-receipt"></i></span>
        </div>
        <strong>{{ $totalOrders }}</strong>
    </div>

    <div class="stat-card">
        <div class="stat-card-top">
            <span>Menunggu Pembayaran</span>
            <span class="stat-card-icon"><i class="fa-regular fa-clock"></i></span>
        </div>
        <strong>{{ $awaitingPaymentOrders }}</strong>
    </div>

    <div class="stat-card">
        <div class="stat-card-top">
            <span>Menunggu Verifikasi</span>
            <span class="stat-card-icon"><i class="fa-solid fa-shield-halved"></i></span>
        </div>
        <strong>{{ $awaitingVerificationOrders }}</strong>
    </div>

    <div class="stat-card">
        <div class="stat-card-top">
            <span>Transaksi Berhasil</span>
            <span class="stat-card-icon"><i class="fa-solid fa-circle-check"></i></span>
        </div>
        <strong>{{ $completedOrders }}</strong>
    </div>

    <div class="stat-card is-accent">
        <div class="stat-card-top">
            <span>Total Pendapatan</span>
            <span class="stat-card-icon"><i class="fa-solid fa-wallet"></i></span>
        </div>
        <strong>Rp{{ number_format($revenue, 0, ',', '.') }}</strong>
    </div>
</div>

<!-- Grafik & Ringkasan Penjualan 7 Hari -->
<section class="admin-panel">
    <div class="admin-panel-head">
        <h2>Grafik Transaksi (7 Hari Terakhir)</h2>
        <a href="{{ route('admin.orders.index') }}" class="admin-btn-link">Lihat Semua Transaksi</a>
    </div>

    @if($hasSalesData)
        <div class="admin-chart-bars" role="img" aria-label="Grafik jumlah transaksi 7 hari terakhir">
            @foreach($salesChart as $bar)
                @php($heightPct = $bar['count'] > 0 ? max(10, (int) round(($bar['count'] / $maxDayCount) * 100)) : 4)
                <div class="admin-chart-col" title="{{ $bar['label'] }}: {{ $bar['count'] }} transaksi (Rp{{ number_format($bar['revenue'], 0, ',', '.') }})">
                    <span class="admin-chart-value">{{ $bar['count'] }}</span>
                    <div class="admin-chart-track">
                        <div class="admin-chart-fill" style="height: {{ $heightPct }}%"></div>
                    </div>
                    <span class="admin-chart-label">{{ $bar['label'] }}</span>
                </div>
            @endforeach
        </div>
    @else
        <p class="empty-state mb-0">Belum ada data transaksi dalam 7 hari terakhir untuk ditampilkan pada grafik.</p>
    @endif
</section>

<!-- Aktivitas Terbaru -->
<div class="admin-dashboard-grid">
    <section class="admin-panel mb-0">
        <div class="admin-panel-head">
            <h2>Pesanan Terbaru</h2>
            <a href="{{ route('admin.orders.index') }}" class="admin-btn-link">Semua</a>
        </div>
        @if($recentOrders->count())
            <ul class="admin-activity-list">
                @foreach($recentOrders as $order)
                    <li class="admin-activity-item">
                        <div>
                            <a href="{{ route('admin.orders.show', $order) }}">{{ $order->kode_order }}</a>
                            <div class="admin-meta-note">{{ $order->productName() }} · {{ $order->buyer_name ?: $order->user?->name }}</div>
                        </div>
                        <div class="text-end">
                            <span class="status-badge is-pink">{{ $order->statusLabel() }}</span>
                            <div class="admin-meta-note">Rp{{ number_format($order->harga, 0, ',', '.') }}</div>
                        </div>
                    </li>
                @endforeach
            </ul>
        @else
            <p class="empty-state mb-0">Belum ada pesanan terbaru.</p>
        @endif
    </section>

    <section class="admin-panel mb-0">
        <div class="admin-panel-head">
            <h2>Pembayaran Terbaru</h2>
            <a href="{{ route('admin.orders.index', ['payment_status' => 'menunggu_verifikasi']) }}" class="admin-btn-link">Verifikasi</a>
        </div>
        @if($recentPayments->count())
            <ul class="admin-activity-list">
                @foreach($recentPayments as $pay)
                    <li class="admin-activity-item">
                        <div>
                            <a href="{{ route('admin.orders.show', $pay) }}">{{ $pay->kode_order }}</a>
                            <div class="admin-meta-note">{{ $pay->paymentMethodLabel() }}</div>
                        </div>
                        <div class="text-end">
                            <span class="status-badge {{ $pay->payment_status === 'dibayar' ? 'is-success' : 'is-warning' }}">
                                {{ $pay->paymentStatusLabel() }}
                            </span>
                            <div class="admin-meta-note">Rp{{ number_format($pay->harga, 0, ',', '.') }}</div>
                        </div>
                    </li>
                @endforeach
            </ul>
        @else
            <p class="empty-state mb-0">Belum ada aktivitas pembayaran terbaru.</p>
        @endif
    </section>

    <section class="admin-panel mb-0">
        <div class="admin-panel-head">
            <h2>Aktivitas Verifikasi Admin</h2>
            <a href="{{ route('admin.notifications.index') }}" class="admin-btn-link">Notifikasi ({{ $unreadNotificationsCount }})</a>
        </div>
        @if($recentVerifications->count())
            <ul class="admin-activity-list">
                @foreach($recentVerifications as $ver)
                    <li class="admin-activity-item">
                        <div>
                            <a href="{{ route('admin.orders.show', $ver) }}">{{ $ver->kode_order }}</a>
                            <div class="admin-meta-note">Oleh {{ $ver->verifiedBy?->name ?? 'Admin' }}</div>
                        </div>
                        <div class="text-end">
                            <span class="status-badge is-success">Terverifikasi</span>
                            <div class="admin-meta-note">{{ $ver->payment_verified_at?->format('d/m H:i') }}</div>
                        </div>
                    </li>
                @endforeach
            </ul>
        @else
            <p class="empty-state mb-0">Belum ada riwayat verifikasi pembayaran oleh admin.</p>
        @endif
    </section>
</div>
@endsection
