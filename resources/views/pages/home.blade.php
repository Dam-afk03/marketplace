@extends('layouts.app')
@section('title', 'Home')
@section('content')

<section class="home-hero">
    <div class="swiper heroSwiper">
        <div class="swiper-wrapper">
            <div class="swiper-slide">
                <img src="{{ asset('images/border1.png') }}" alt="Banner Promo 1" class="home-banner">
            </div>
            <div class="swiper-slide">
                <img src="{{ asset('images/border2.png') }}" alt="Banner Promo 2" class="home-banner">
            </div>
            <div class="swiper-slide">
                <img src="{{ asset('images/border3.png') }}" alt="Banner Promo 3" class="home-banner">
            </div>
        </div>
    </div>

    <!-- Pencarian game/akun diletakkan di luar area slider agar layout stabil. -->
    <div class="search-wrapper">
        <div class="search-box">
            <input
                type="text"
                id="searchGame"
                placeholder="Cari game atau nama akun (mis. Free Fire, ML, Sultan)...">
            <button type="button" id="searchButton">
                🔍 Cari
            </button>
        </div>
    </div>
</section>

<!-- KATEGORI -->
<section class="category">
    <div class="section-title">
        <h2>Kategori Game</h2>
        <p>Pilih game favoritmu</p>
    </div>

    <div class="category-container">
        <a href="{{ route('ff') }}" class="category-card">
            <img src="{{ asset('images/ff.png') }}" alt="Free Fire">
            <div class="category-overlay">
                <span>Free Fire</span>
            </div>
        </a>

        <a href="{{ route('ml') }}" class="category-card">
            <img src="{{ asset('images/mobileLegend.png') }}" alt="Mobile Legends">
            <div class="category-overlay">
                <span>Mobile Legends</span>
            </div>
        </a>
    </div>
</section>

<section class="feature-section" id="cara-beli">
    <div class="section-titel">
        <p>KENAPA PILIH KAMI?</p>
        <h2>Market Aman &amp; Terpercaya</h2>
    </div>

    <div class="feature-container">
        <div class="feature-card">
            <div class="feature-icon">🔥</div>
            <h3>Akun Berkualitas</h3>
            <p>Semua akun dicek sebelum dijual</p>
        </div>

        <div class="feature-card">
            <div class="feature-icon">⚡</div>
            <h3>Fast Respon</h3>
            <p>Admin aktif dan siap membantu proses transaksi Anda</p>
        </div>

        <div class="feature-card">
            <div class="feature-icon">🛡️</div>
            <h3>Aman &amp; Terpercaya</h3>
            <p>Market terpercaya dengan layanan terbaik</p>
        </div>
    </div>
</section>

<section class="testimoni-section" id="testimoni">
    <div class="section-titel">
        <p>TESTIMONI CUSTOMER</p>
        <h2>Ulasan Pembeli</h2>
    </div>
    @if(isset($testimonials) && $testimonials->count())
        <div class="testimoni-container">
            @foreach($testimonials as $item)
                <article class="testimoni-card">
                    <div class="user-info">
                        <div>
                            <h4>{{ \Illuminate\Support\Str::mask($item->user->name, '*', 2) }}</h4>
                            <span>Pembeli terverifikasi</span>
                        </div>
                    </div>
                    <div class="stars">{{ str_repeat('★', $item->rating) }}{{ str_repeat('☆', 5 - $item->rating) }}</div>
                    <p class="testimoni-text">{{ $item->isi }}</p>
                    <small>{{ $item->created_at->format('d M Y') }}</small>
                </article>
            @endforeach
        </div>
        <p><a href="{{ route('testimonials') }}">Lihat semua testimoni</a></p>
    @else
        <p class="empty-state">Belum ada testimoni</p>
    @endif
</section>

<section class="feature-section">
    <div class="section-titel">
        <h2>Akun Terbaru</h2>
        <p>Pilih akun game favoritmu.</p>
    </div>
    @if(isset($products) && $products->count())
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
                        <a class="catalog-buy" href="{{ route('accounts.show', $product->slug) }}">Lihat Detail</a>
                    </div>
                </article>
            @endforeach
        </div>
        <p><a href="{{ route('accounts') }}">Lihat semua akun</a></p>
    @else
        <p class="empty-state">Belum ada akun tersedia.</p>
    @endif
</section>

@endsection

@push('scripts')
<script src="{{ asset('js/home.js') }}"></script>
@endpush
