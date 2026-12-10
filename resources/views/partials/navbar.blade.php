<nav class="navbar">
    <a class="logo" href="{{ route('home') }}" aria-label="{{ config('app.name') }} - Beranda">
        <div class="logo-c">
            <img src="{{ asset('images/logo.png') }}" alt="Logo {{ config('app.name') }}" class="logo-image">
        </div>
        <div class="brand-text">
            <h1 class="main-title">{{ strtoupper(config('app.name')) }}</h1>
            <p class="sub-titel">JUAL AKUN</p>
        </div>
    </a>

    <ul class="nav-links" id="navLinks">
        <li><a href="{{ route('home') }}" class="{{ request()->routeIs('home') ? 'active' : '' }}">BERANDA</a></li>
        <li><a href="{{ route('accounts') }}" class="{{ request()->routeIs('accounts', 'ff', 'ml', 'accounts.show') ? 'active' : '' }}">AKUN</a></li>
        <li><a href="{{ route('how-to-buy') }}" class="{{ request()->routeIs('how-to-buy') ? 'active' : '' }}">CARA BELI</a></li>
        <li><a href="{{ route('testimonials') }}" class="{{ request()->routeIs('testimonials') ? 'active' : '' }}">TESTIMONI</a></li>
        <li><a href="{{ route('contact') }}" class="{{ request()->routeIs('contact') ? 'active' : '' }}">KONTAK</a></li>
    </ul>

    <div class="auth-buttons">
        @auth
            <a href="{{ auth()->user()->isAdmin() ? route('admin.dashboard') : route('orders.index') }}" class="btn-login nav-username">{{ auth()->user()->name }}</a>
            @if(auth()->user()->isAdmin())
                <a href="{{ route('admin.dashboard') }}" class="btn-regist">Admin</a>
            @else
                <a href="{{ route('orders.index') }}" class="btn-regist">Akun Saya</a>
            @endif
            <form action="{{ route('logout') }}" method="POST" class="nav-logout-form">
                @csrf
                <button type="submit" class="btn-login">Logout</button>
            </form>
        @else
            <button type="button" class="btn-login" data-auth-open="login">Masuk</button>
            <button type="button" class="btn-regist" data-auth-open="register">Daftar</button>
        @endauth
    </div>

    <button class="menu-toggle" type="button" aria-label="Buka menu" aria-controls="navLinks" aria-expanded="false">☰</button>
</nav>
