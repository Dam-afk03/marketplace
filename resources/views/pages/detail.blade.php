@extends('layouts.app')
@section('title', $product->nama)
@section('content')
@php
    $images = collect($product->galleryImageUrls());
    $mainImage = $images->first() ?? $product->fallbackImageUrl();

    $isSold = $product->isSold();
    $pendingMine = $product->pendingOrderFor(auth()->user());
    $reservedByOther = $product->isReservedByOther(auth()->user());
    $available = ! $isSold && ! $reservedByOther;

    $statusText = $isSold
        ? 'Terjual'
        : ($reservedByOther ? 'Sedang Dipesan' : ($pendingMine ? 'Menunggu Pembayaran Anda' : 'Tersedia'));

    $gameName = $product->game === 'ff' ? 'Free Fire' : 'Mobile Legends';
    $gameUrl = $product->game === 'ff' ? route('ff') : route('ml');
    $checkoutUrl = route('checkout', $product);
    $specLines = collect(preg_split('/\r\n|\r|\n/', (string) $product->deskripsi))
        ->map(fn ($line) => trim(preg_replace('/^[\-\*•]\s*/u', '', trim($line))))
        ->filter()
        ->values();
    $waText = 'Halo Admin ' . config('app.name') . ', saya ingin bertanya tentang akun ' . $product->nama . '.';
@endphp

<section class="detail-page">
    <nav class="detail-breadcrumb" aria-label="Breadcrumb">
        <a href="{{ route('home') }}">Beranda</a> /
        <a href="{{ route('accounts') }}">Katalog</a> /
        <a href="{{ $gameUrl }}">{{ $gameName }}</a> /
        <span>{{ $product->nama }}</span>
    </nav>

    @if($errors->any())
        <div class="notice error">
            @foreach($errors->all() as $error)
                <p class="mb-0">{{ $error }}</p>
            @endforeach
        </div>
    @endif

    <div class="detail-container">
        <!-- GALERI -->
        <div class="detail-gallery">
            <div class="main-image">
                <img id="detailImage" src="{{ $mainImage }}" alt="{{ $product->nama }}">
            </div>
            @if($images->count() > 1)
                <div class="thumbnail-list">
                    @foreach($images as $i => $url)
                        <img src="{{ $url }}" data-full="{{ $url }}" class="thumb {{ $i === 0 ? 'active' : '' }}" alt="Foto {{ $i + 1 }} {{ $product->nama }}">
                    @endforeach
                </div>
            @endif
        </div>

        <!-- INFO AKUN -->
        <aside class="detail-info">
            <span class="badge {{ $available ? ($pendingMine ? 'badge-reserved' : '') : 'badge-sold' }}">{{ $statusText }}</span>
            <small class="detail-game">{{ strtoupper($gameName) }}</small>
            <h1>{{ $product->nama }}</h1>
            <h2>Rp{{ number_format($product->harga, 0, ',', '.') }}</h2>

            <div class="info-grid">
                <div class="info-item"><span>Game</span><strong>{{ $gameName }}</strong></div>
                <div class="info-item"><span>Rank</span><strong>{{ $product->rank ?: '-' }}</strong></div>
                <div class="info-item"><span>Level</span><strong>{{ $product->level ?: '-' }}</strong></div>
                <div class="info-item"><span>Login Via</span><strong>{{ $product->login_via ?: '-' }}</strong></div>
                <div class="info-item"><span>Status</span><strong class="{{ $available ? 'ready' : 'sold' }}">{{ $statusText }}</strong></div>
                <div class="info-item"><span>Stok</span><strong>{{ $product->stok }}</strong></div>
            </div>

            @if($pendingMine)
                <a class="detail-buy" href="{{ route('orders.payment', $pendingMine) }}">Lanjutkan Pembayaran ({{ $pendingMine->kode_order }})</a>
            @elseif($isSold)
                <button type="button" class="detail-buy" disabled>Sudah Terjual</button>
            @elseif($reservedByOther)
                <button type="button" class="detail-buy" disabled>Sedang Dipesan Pembeli Lain</button>
            @else
                <a class="detail-buy" href="{{ $checkoutUrl }}" @guest data-auth-open="login" data-redirect="{{ $checkoutUrl }}" @endguest>Beli Sekarang</a>
            @endif

            <a class="detail-wa" href="https://wa.me/{{ config('store.whatsapp') }}?text={{ rawurlencode($waText) }}" target="_blank" rel="noopener">💬 Tanya Admin via WhatsApp</a>
        </aside>
    </div>
</section>

<!-- SPESIFIKASI & DESKRIPSI -->
<section class="description-section">
    <div class="description-card">
        <h2>Spesifikasi &amp; Deskripsi</h2>
        @if($specLines->count() > 1)
            <ul class="spec-list">
                @foreach($specLines as $line)
                    <li>{{ $line }}</li>
                @endforeach
            </ul>
        @elseif($specLines->count() === 1)
            <p class="spec-text">{{ $specLines->first() }}</p>
        @else
            <p class="spec-text">Belum ada spesifikasi tambahan. Hubungi admin untuk detail akun.</p>
        @endif
    </div>
</section>

<!-- AKUN TERKAIT -->
@if($related->count())
<section class="related">
    <h2>Akun {{ $gameName }} Lainnya</h2>
    <div class="related-container">
        @foreach($related as $item)
            <article class="related-card">
                <a href="{{ route('accounts.show', $item->slug) }}">
                    <img src="{{ $item->primaryImageUrl() }}" alt="{{ $item->nama }}">
                </a>
                <div class="related-body">
                    <h3>{{ $item->nama }}</h3>
                    <p>Rp{{ number_format($item->harga, 0, ',', '.') }}</p>
                    <a href="{{ route('accounts.show', $item->slug) }}">Lihat Detail</a>
                </div>
            </article>
        @endforeach
    </div>
</section>
@endif
@endsection

@push('scripts')
<script src="{{ asset('js/detail.js') }}"></script>
@endpush
