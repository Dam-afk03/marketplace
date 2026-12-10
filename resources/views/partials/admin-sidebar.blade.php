@php
    $unreadCount = \Illuminate\Support\Facades\Schema::hasTable('notifications')
        ? (auth()->user()?->unreadNotifications()->count() ?? 0)
        : 0;
    $verifyCount = \Illuminate\Support\Facades\Schema::hasColumn('orders', 'payment_status')
        ? \App\Models\Order::where('payment_status', 'menunggu_verifikasi')->where('status', '!=', 'batal')->count()
        : \App\Models\Order::where('status', 'menunggu_verifikasi')->count();
@endphp
<aside class="admin-sidebar" aria-label="Menu Admin">
    <div class="admin-brand-row">
        <a class="admin-brand" href="{{ route('admin.dashboard') }}">
            <img src="{{ asset('images/logo.png') }}" alt="{{ config('app.name') }}" class="admin-brand-logo">
            <span class="admin-brand-text">
                <strong>{{ config('app.name') }}</strong>
                <small>ADMIN PANEL</small>
            </span>
        </a>
    </div>

    <nav class="admin-sidebar-nav">
        <a href="{{ route('admin.dashboard') }}"
           class="admin-nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
            <i class="fa-solid fa-chart-line"></i>
            <span class="admin-nav-label">Dashboard</span>
        </a>

        <a href="{{ route('admin.products.index') }}"
           class="admin-nav-link {{ request()->routeIs('admin.products.*') ? 'active' : '' }}">
            <i class="fa-solid fa-gamepad"></i>
            <span class="admin-nav-label">Manajemen Akun</span>
        </a>

        <a href="{{ route('admin.orders.index') }}"
           class="admin-nav-link {{ request()->routeIs('admin.orders.*') && request('payment_status') !== 'menunggu_verifikasi' ? 'active' : '' }}">
            <i class="fa-solid fa-receipt"></i>
            <span class="admin-nav-label">Transaksi</span>
        </a>

        <a href="{{ route('admin.orders.index', ['payment_status' => 'menunggu_verifikasi']) }}"
           class="admin-nav-link {{ request()->routeIs('admin.orders.index') && request('payment_status') === 'menunggu_verifikasi' ? 'active' : '' }}">
            <i class="fa-solid fa-shield-halved"></i>
            <span class="admin-nav-label">Verifikasi Bayar</span>
            @if($verifyCount > 0)
                <span class="admin-nav-badge">{{ $verifyCount }}</span>
            @endif
        </a>

        <a href="{{ route('admin.notifications.index') }}"
           class="admin-nav-link {{ request()->routeIs('admin.notifications.*') ? 'active' : '' }}">
            <i class="fa-regular fa-bell"></i>
            <span class="admin-nav-label">Notifikasi</span>
            @if($unreadCount > 0)
                <span class="admin-nav-badge">{{ $unreadCount }}</span>
            @endif
        </a>

        <a href="{{ route('admin.testimonials.index') }}"
           class="admin-nav-link {{ request()->routeIs('admin.testimonials.*') ? 'active' : '' }}">
            <i class="fa-regular fa-star"></i>
            <span class="admin-nav-label">Testimoni</span>
        </a>

        <a href="{{ route('admin.messages.index') }}"
           class="admin-nav-link {{ request()->routeIs('admin.messages.*') ? 'active' : '' }}">
            <i class="fa-regular fa-envelope"></i>
            <span class="admin-nav-label">Pesan Kontak</span>
        </a>

        <a href="{{ route('admin.users.index') }}"
           class="admin-nav-link {{ request()->routeIs('admin.users.*') ? 'active' : '' }}">
            <i class="fa-solid fa-users"></i>
            <span class="admin-nav-label">Pengguna</span>
        </a>
    </nav>

    <div class="admin-sidebar-footer">
        <a href="{{ route('home') }}" class="admin-nav-link">
            <i class="fa-solid fa-store"></i>
            <span class="admin-nav-label">Lihat Toko</span>
        </a>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="admin-nav-link admin-logout-btn">
                <i class="fa-solid fa-right-from-bracket"></i>
                <span class="admin-nav-label">Logout</span>
            </button>
        </form>
    </div>
</aside>
