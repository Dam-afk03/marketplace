@extends('layouts.app')
@section('title', 'Checkout — ' . $product->nama)
@section('content')
@php
    $thumb = $product->primaryImageUrl();
    $gameName = $product->game === 'ff' ? 'Free Fire' : 'Mobile Legends';
@endphp

<section class="checkout-section">
    <div class="checkout-wrap">
        <div class="checkout-header">
            <p class="checkout-kicker">CHECKOUT AKUN</p>
            <h2>Selesaikan Pesanan Anda</h2>
            <p class="checkout-subtitle">Periksa detail akun dan lengkapi informasi pembeli sebelum membuat pesanan.</p>
        </div>

        @if($errors->any())
            <div class="notice error">
                <ul class="mb-0">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('checkout.store', $product) }}" id="checkoutForm" class="checkout-grid">
            @csrf

            <div class="checkout-main">
                <!-- A. Informasi Produk -->
                <div class="checkout-panel">
                    <div class="checkout-panel-head">
                        <span class="step-badge">1</span>
                        <h3>Informasi Produk</h3>
                    </div>

                    <div class="checkout-product-row">
                        <img src="{{ $thumb }}" alt="{{ $product->nama }}" class="checkout-product-img">
                        <div class="checkout-product-meta">
                            <span class="game-pill">{{ strtoupper($gameName) }}</span>
                            <h4>{{ $product->nama }}</h4>
                            <p>Rank: {{ $product->rank ?: '-' }} · Level: {{ $product->level ?: '-' }} · Login: {{ $product->login_via ?: '-' }}</p>
                            <div class="checkout-product-bottom">
                                <strong class="checkout-price">Rp{{ number_format($product->harga, 0, ',', '.') }}</strong>
                                <span class="status-pill is-ready">Tersedia (Stok: {{ $product->stok }})</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- B. Informasi Pembeli -->
                <div class="checkout-panel">
                    <div class="checkout-panel-head">
                        <span class="step-badge">2</span>
                        <h3>Informasi Pembeli</h3>
                    </div>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="buyerName" class="checkout-label">Nama Lengkap</label>
                            <input id="buyerName" name="buyer_name" type="text" required maxlength="100"
                                   value="{{ old('buyer_name', $buyer->name) }}"
                                   placeholder="Nama penerima akun">
                        </div>
                        <div class="col-md-6">
                            <label for="buyerEmail" class="checkout-label">Email Akun</label>
                            <input id="buyerEmail" type="email" value="{{ $buyer->email }}" readonly class="is-readonly">
                        </div>
                        <div class="col-12">
                            <label for="buyerWhatsapp" class="checkout-label">Nomor WhatsApp Aktif</label>
                            <input id="buyerWhatsapp" name="buyer_whatsapp" type="tel" required
                                   value="{{ old('buyer_whatsapp', $buyer->phone) }}"
                                   placeholder="Contoh: 081234567890">
                            <small class="checkout-hint">Admin akan menghubungi atau mengonfirmasi data akun melalui nomor WhatsApp ini.</small>
                        </div>
                        <div class="col-12">
                            <label for="buyerNotes" class="checkout-label">Catatan untuk Admin <span class="text-muted">(opsional)</span></label>
                            <textarea id="buyerNotes" name="catatan" rows="3" maxlength="500"
                                      placeholder="Tambahkan catatan jika diperlukan...">{{ old('catatan') }}</textarea>
                        </div>
                    </div>
                </div>

                <!-- D. Metode Pembayaran -->
                <div class="checkout-panel">
                    <div class="checkout-panel-head">
                        <span class="step-badge">3</span>
                        <h3>Metode Pembayaran</h3>
                    </div>

                    @if(! empty($paymentMethods))
                        <div class="payment-methods-list">
                            @foreach($paymentMethods as $code => $method)
                                @php($isChecked = old('payment_method', array_key_first($paymentMethods)) === $code)
                                <label class="payment-method-option {{ $isChecked ? 'is-selected' : '' }}">
                                    <input type="radio" name="payment_method" value="{{ $code }}" @checked($isChecked) required>
                                    <div class="payment-method-body">
                                        <div class="payment-method-title-row">
                                            <strong>{{ $method['name'] }}</strong>
                                            <span class="payment-type-badge">{{ strtoupper($method['type']) }}</span>
                                        </div>
                                        <p>{{ $method['label'] }}</p>
                                    </div>
                                </label>
                            @endforeach
                        </div>
                        <small class="checkout-hint mt-2">Instruksi lengkap dan nomor tujuan pembayaran ditampilkan pada halaman pembayaran setelah pesanan dibuat.</small>
                    @else
                        <div class="notice error mb-0">
                            <strong>Checkout belum tersedia:</strong> Admin belum mengaktifkan metode pembayaran. Silakan coba lagi nanti atau hubungi admin untuk bantuan.
                        </div>
                        @if(filled(config('store.whatsapp')))
                            <a class="checkout-secondary-btn text-center text-decoration-none mt-3" target="_blank" rel="noopener"
                               href="https://wa.me/{{ config('store.whatsapp') }}?text={{ rawurlencode('Halo Admin ' . config('app.name') . ', saya ingin menanyakan metode pembayaran untuk akun ' . $product->nama . '.') }}">
                                💬 Bantuan Admin via WhatsApp
                            </a>
                        @endif
                    @endif
                </div>
            </div>

            <!-- C & E. Ringkasan Pembayaran & Konfirmasi -->
            <aside class="checkout-sidebar">
                <div class="checkout-panel checkout-summary-sticky">
                    <h3>Ringkasan Pembayaran</h3>

                    <div class="summary-line">
                        <span>Harga Akun</span>
                        <span>Rp{{ number_format($product->harga, 0, ',', '.') }}</span>
                    </div>
                    <div class="summary-line">
                        <span>Biaya Layanan</span>
                        <span>Rp0</span>
                    </div>
                    <hr class="summary-divider">
                    <div class="summary-total">
                        <span>Total Pembayaran</span>
                        <strong>Rp{{ number_format($product->harga, 0, ',', '.') }}</strong>
                    </div>

                    <p class="summary-note">
                        Harga dikunci dari server. Pesanan dibuat dengan status <strong>Menunggu Pembayaran</strong> sampai Anda melakukan konfirmasi pembayaran.
                    </p>

                    <button type="submit" id="checkoutSubmitBtn" class="checkout-submit-btn"
                            {{ $product->isSold() || empty($paymentMethods) ? 'disabled' : '' }}>
                        Buat Pesanan
                    </button>

                    <a href="{{ route('accounts.show', $product->slug) }}" class="checkout-back-link">
                        ← Kembali ke Detail Akun
                    </a>
                </div>
            </aside>
        </form>
    </div>
</section>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('checkoutForm');
    const btn = document.getElementById('checkoutSubmitBtn');
    if (!form || !btn) return;

    form.addEventListener('submit', () => {
        if (btn.disabled) return;
        btn.disabled = true;
        btn.textContent = 'Memproses pesanan...';
    });
});
</script>
@endpush
