@extends('layouts.app')
@section('title', 'Akun Mobile Legends')
@section('content')
<!-- HERO SECTION -->
    <!-- ================= HERO SECTION ================= -->

<section class="hero">
    <img src="{{ asset('images/ml.png') }}" class="hero-banner">
    <!-- OVERLAY -->
    <div class="overlay"></div>

    <!-- CONTENT -->
    <div class="hero-content">
        <p class="hero-label">MARKETPLACE AKUN MOBILE LEGENDS</p>
       
        <h1>
            TEMUKAN AKUN ML
        </h1>
        <h1>
            <span>SULTAN</span>
            IMPIANMU!
        </h1>

        <p class="hero-description">Akun berkualitas, aman,terpercaya dan harga terbaik.</p>
        <div class="hero-buttons">
            <a class="btn-secondary" href="https://wa.me/{{ config('store.whatsapp') }}?text={{ rawurlencode('Halo Admin ' . config('app.name') . ', saya ingin bertanya tentang akun game.') }}" target="_blank" rel="noopener">💬 HUBUNGI ADMIN</a>
        </div>
    </div>
</section>

<!-- Pencarian dan filter harga diproses server melalui query string. -->
<section class="search-section">
    <form method="GET" action="{{ route('ml') }}" class="search-box">
        <input type="search" name="q" value="{{ request('q') }}" placeholder="Cari Akun ...">
        <select name="price"><option value="">Semua Harga</option><option value="under100" @selected(request('price')==='under100')>Di bawah 100k</option><option value="100to500" @selected(request('price')==='100to500')>100k - 500k</option><option value="over500" @selected(request('price')==='over500')>500k+</option></select>
        <button type="submit" class="search-btn">Cari Akun</button>
    </form>
</section>
<section class="account-section" id="akun">
    <div class="section-titel"><p>MARKETPLACE ACCOUNT</p><h2>Akun Mobile Legends Pilihan</h2></div>
    @if($products->count())
    <div class="account-container catalog-grid">
    @foreach($products as $product)
      <article class="catalog-card">
        <a href="{{ route('accounts.show',$product->slug) }}" class="catalog-image"><img src="{{ $product->primaryImageUrl() }}" alt="{{ $product->nama }}"> @if($product->status==='terjual'||$product->stok<1)<span class="sold-label">TERJUAL</span>@endif</a>
        <div class="catalog-info"><h3><a href="{{ route('accounts.show',$product->slug) }}">{{ $product->nama }}</a></h3><strong>Rp{{ number_format($product->harga,0,',','.') }}</strong><p>Rank: {{ $product->rank ?: '-' }} · Level: {{ $product->level ?: '-' }}</p>@if($product->status==='tersedia'&&$product->stok>0)<a class="catalog-buy" href="{{ route('checkout',$product) }}" @guest data-auth-open="login" data-redirect="{{ route('checkout',$product) }}" @endguest>Beli Sekarang</a>@else<button type="button" class="catalog-buy" disabled>TERJUAL</button>@endif</div>
      </article>
    @endforeach
    </div><div class="catalog-pagination">{{ $products->links() }}</div>
    @else<p class="empty-state">Belum ada akun yang cocok dengan pencarian.</p>@endif
</section>

<section class="feature-section" id="cara-beli">

    <!-- TITEL -->
    <div class="section-titel">
        <p>KENAPA PILIH KAMI?</p>
        <h2>Market Aman & Terpercaya</h2>
    </div>

    <!-- FEATURE CONTAINER -->
    <div class="feature-container">
        <!-- FEATURE 1 -->
        <div class="feature-card">
            <div class="feature-icon">
                🔥
            </div>
            
            <h3>Akun Berkualitas</h3>

            <p>semua akun dicek sebelum di jual</p>
        </div>

        <div class="feature-card">
            <div class="feature-icon">
                ⚡
            </div>
            <h3>Fast Respon</h3>

            <p>Admin aktif dan siap membantu proses transaksi Anda</p>
        </div>

        <div class="feature-card">
            <div class="feature-icon">🛡️</div>
            <h3>Aman & Terpercaya</h3>
            <p>Market terpercaya dengan layanan terbaik</p>
        </div>
    </div>
</section>
@endsection
