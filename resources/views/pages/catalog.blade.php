@extends('layouts.app')
@section('title', $game === 'ff' ? 'Akun Free Fire' : ($game === 'ml' ? 'Akun Mobile Legends' : 'Semua Akun'))
@section('content')
@php
    $heroImage = $game === 'ml' ? 'images/ml.png' : 'images/hero.png';
    $heroLabel = $game === 'ff' ? 'MARKETPLACE AKUN FREE FIRE' : ($game === 'ml' ? 'MARKETPLACE AKUN MOBILE LEGENDS' : 'MARKETPLACE AKUN GAME');
    $heroLine1 = $game === 'ff' ? 'TEMUKAN AKUN FF' : ($game === 'ml' ? 'TEMUKAN AKUN ML' : 'TEMUKAN AKUN GAME');
    $heroLine2 = $game === 'ff' ? 'SULTAN' : ($game === 'ml' ? 'MYTHIC' : 'TERBAIK');
    $pageUrl = $game === 'ff' ? route('ff') : ($game === 'ml' ? route('ml') : route('accounts'));
    $hasActiveFilter = request()->filled('q') || request()->filled('price') || (! $game && request()->filled('game'));
@endphp

<!-- HERO -->
<section class="catalog-hero">
    <img src="{{ asset($heroImage) }}" alt="{{ $heroLabel }}" class="catalog-hero-img">
    <div class="catalog-hero-overlay"></div>
    <div class="catalog-hero-content">
        <p class="catalog-hero-label">{{ $heroLabel }}</p>
        <h1>{{ $heroLine1 }}<br><span>{{ $heroLine2 }}</span> IMPIANMU!</h1>
        <p class="catalog-hero-desc">Akun berkualitas, aman, terpercaya dan harga terbaik.</p>
        <a class="btn-secondary" href="https://wa.me/{{ config('store.whatsapp') }}?text={{ rawurlencode('Halo Admin ' . config('app.name') . ', saya ingin bertanya tentang akun game.') }}" target="_blank" rel="noopener">💬 HUBUNGI ADMIN</a>
    </div>
</section>

<!-- DAFTAR AKUN -->
<section class="catalog-section">
    <div class="catalog-inner">
        <div class="section-titel">
            <p>{{ strtoupper(config('app.name')) }} MARKETPLACE</p>
            <h2>{{ $game === 'ff' ? 'Akun Free Fire' : ($game === 'ml' ? 'Akun Mobile Legends' : 'Semua Akun Game') }}</h2>
            <p class="catalog-subtitle">Pilih akun yang sesuai dengan kebutuhanmu.</p>
        </div>

        <form method="GET" action="{{ $pageUrl }}" class="catalog-filters">
            <input type="search" name="q" value="{{ is_string(request('q')) ? request('q') : '' }}" placeholder="Cari nama atau rank akun...">
            @if(! $game)
                <select name="game" aria-label="Filter game">
                    <option value="">Semua Game</option>
                    <option value="ff" @selected(request('game') === 'ff')>Free Fire</option>
                    <option value="ml" @selected(request('game') === 'ml')>Mobile Legends</option>
                </select>
            @endif
            <select name="price" aria-label="Filter harga">
                <option value="">Semua harga</option>
                <option value="under100" @selected(request('price') === 'under100')>Di bawah Rp100.000</option>
                <option value="100to500" @selected(request('price') === '100to500')>Rp100.000–Rp500.000</option>
                <option value="over500" @selected(request('price') === 'over500')>Di atas Rp500.000</option>
            </select>
            <button type="submit">Cari / Filter</button>
            <a href="{{ $pageUrl }}" class="catalog-reset {{ $hasActiveFilter ? '' : 'is-idle' }}">Reset</a>
        </form>

        @if($products->count())
            <div class="catalog-grid">
                @foreach($products as $product)
                    @php
                        $isSold = $product->isSold();
                        $pendingMine = $product->pendingOrderFor(auth()->user());
                        $reservedByOther = $product->isReservedByOther(auth()->user());
                    @endphp
                    <article class="catalog-card">
                        <a href="{{ route('accounts.show', $product->slug) }}" class="catalog-image">
                            <img src="{{ $product->primaryImageUrl() }}" alt="{{ $product->nama }}">
                            @if($isSold)
                                <span class="sold-label">TERJUAL</span>
                            @elseif($reservedByOther)
                                <span class="sold-label is-reserved">DIPESAN</span>
                            @endif
                        </a>
                        <div class="catalog-info">
                            <small>{{ $product->game === 'ff' ? 'FREE FIRE' : 'MOBILE LEGENDS' }}</small>
                            <h3><a href="{{ route('accounts.show', $product->slug) }}">{{ $product->nama }}</a></h3>
                            <strong>Rp{{ number_format($product->harga, 0, ',', '.') }}</strong>
                            <p>Rank: {{ $product->rank ?: '-' }} · Level: {{ $product->level ?: '-' }}</p>
                            <p>Status: {{ $isSold ? 'Terjual' : ($reservedByOther ? 'Sedang Dipesan' : ($pendingMine ? 'Menunggu Pembayaran Anda' : 'Tersedia')) }}</p>
                            @if($pendingMine)
                                <a class="catalog-buy" href="{{ route('orders.payment', $pendingMine) }}">Lanjutkan Pembayaran</a>
                            @elseif($isSold)
                                <button type="button" class="catalog-buy" disabled>Sudah Terjual</button>
                            @elseif($reservedByOther)
                                <button type="button" class="catalog-buy" disabled>Sedang Dipesan</button>
                            @else
                                <a class="catalog-buy" href="{{ route('checkout', $product) }}" @guest data-auth-open="login" data-redirect="{{ route('checkout', $product) }}" @endguest>Beli Sekarang</a>
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>
            <div class="catalog-pagination">{{ $products->links() }}</div>
        @else
            <p class="empty-state">Belum ada akun yang cocok dengan pencarian.</p>
        @endif
    </div>
</section>
@endsection
