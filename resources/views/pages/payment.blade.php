@extends('layouts.app')
@section('title', 'Pembayaran — ' . $order->kode_order)
@section('content')
@php
    $product = $order->product;
    $gameCode = $order->productGame();
    $thumb = $product
        ? $product->primaryImageUrl()
        : asset($gameCode === 'ff' ? 'images/ff.png' : 'images/mobileLegend.png');

    $accountNumber = trim((string) ($methodDetails['account_number'] ?? ''));
    $accountName = trim((string) ($methodDetails['account_name'] ?? ''));
    $instructions = trim((string) ($methodDetails['instructions'] ?? config('store.payment_instructions')));

    $waMessage = rawurlencode(
        'Halo Admin ' . config('app.name')
        . ', saya ingin konfirmasi pembayaran pesanan ' . $order->kode_order
        . ' (' . $order->productName() . ')'
        . ' via ' . $order->paymentMethodLabel()
        . ' sebesar Rp' . number_format($order->harga, 0, ',', '.') . '.'
    );
@endphp

<section class="checkout-section">
    <div class="checkout-wrap">
        <div class="checkout-header">
            <p class="checkout-kicker">PEMBAYARAN PESANAN</p>
            <h2>Selesaikan Pembayaran</h2>
            <p class="checkout-subtitle">Lakukan transfer sesuai instruksi metode pembayaran, lalu unggah bukti pembayaran Anda.</p>
        </div>

        @if(session('success'))
            <div class="notice success">{{ session('success') }}</div>
        @endif

        @if($errors->any())
            <div class="notice error">
                <ul class="mb-0">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="checkout-grid">
            <div class="checkout-main">
                <!-- Info Pesanan & Produk -->
                <div class="checkout-panel">
                    <div class="payment-top-meta">
                        <div>
                            <span class="checkout-label mb-1">Nomor Pesanan</span>
                            <div class="order-code-row">
                                <strong id="orderCodeText" class="order-code-lg">{{ $order->kode_order }}</strong>
                                <button type="button" class="copy-code-btn" data-copy-target="orderCodeText">Salin</button>
                            </div>
                        </div>
                        <div class="status-badge-group">
                            <span class="status-pill is-warning">{{ $order->statusLabel() }}</span>
                            <span class="status-pill {{ $order->payment_status === 'ditolak' ? 'is-danger' : 'is-neutral' }}">
                                Pembayaran: {{ $order->paymentStatusLabel() }}
                            </span>
                        </div>
                    </div>

                    <hr class="summary-divider">

                    <div class="checkout-product-row">
                        <img src="{{ $thumb }}" alt="{{ $order->productName() }}" class="checkout-product-img">
                        <div class="checkout-product-meta">
                            <span class="game-pill">{{ strtoupper($gameCode ?? '-') }}</span>
                            <h4>{{ $order->productName() }}</h4>
                            <p>Pembeli: {{ $order->buyer_name ?: $order->user?->name }} · WhatsApp: {{ $order->buyer_whatsapp ?: ($order->user?->phone ?: '-') }}</p>
                            <strong class="checkout-price">Total: Rp{{ number_format($order->harga, 0, ',', '.') }}</strong>
                        </div>
                    </div>
                </div>

                <!-- Instruksi Metode Pembayaran -->
                <div class="checkout-panel">
                    <h3>Instruksi Pembayaran</h3>
                    <p class="mb-3"><strong>Metode Dipilih:</strong> {{ $order->paymentMethodLabel() }}</p>

                    @if($accountNumber !== '' || $accountName !== '')
                        <div class="payment-target-box mb-3">
                            @if($accountName !== '')
                                <div class="payment-target-row">
                                    <span>Nama Penerima</span>
                                    <strong>{{ $accountName }}</strong>
                                </div>
                            @endif
                            @if($accountNumber !== '')
                                <div class="payment-target-row">
                                    <span>Nomor Rekening / Akun</span>
                                    <div class="order-code-row">
                                        <strong id="paymentAccountNumber" class="text-pink">{{ $accountNumber }}</strong>
                                        <button type="button" class="copy-code-btn" data-copy-target="paymentAccountNumber">Salin</button>
                                    </div>
                                </div>
                            @endif
                        </div>
                    @endif

                    @if($qrisImageUrl)
                        <div class="qris-box mb-3">
                            <p class="checkout-label mb-2">Scan QRIS Resmi Toko</p>
                            <img src="{{ $qrisImageUrl }}" alt="QRIS Pembayaran {{ config('app.name') }}" class="qris-preview-img">
                        </div>
                    @endif

                    <div class="payment-instruction-box">
                        {{ $instructions }}
                    </div>

                    <p class="checkout-hint mt-3 mb-0">
                        Pastikan nominal transfer sama persis dengan total pembayaran. Pembayaran hanya diverifikasi oleh admin setelah bukti dikirim.
                    </p>
                </div>

                <!-- Upload Bukti Pembayaran -->
                <div class="checkout-panel">
                    <h3>Upload Bukti Pembayaran</h3>

                    @if($order->payment_status === 'menunggu_verifikasi')
                        <div class="notice success mt-0 mb-3">
                            <strong>Menunggu Verifikasi Admin:</strong> Bukti pembayaran Anda telah diterima dan sedang diperiksa oleh admin. Status akan diperbarui otomatis setelah diverifikasi.
                        </div>
                    @endif

                    @if($order->payment_status === 'ditolak' && filled($order->payment_rejection_reason))
                        <div class="notice error mt-0 mb-3">
                            <strong>Bukti Sebelumnya Ditolak:</strong> {{ $order->payment_rejection_reason }}
                        </div>
                    @endif

                    @if($hasProof)
                        <div class="proof-preview-card mb-3">
                            <p class="checkout-label mb-2">Bukti Pembayaran Terunggah</p>
                            <a href="{{ route('orders.proof.show', $order) }}" target="_blank" rel="noopener">
                                <img src="{{ route('orders.proof.show', $order) }}" alt="Bukti pembayaran {{ $order->kode_order }}" class="proof-preview-img">
                            </a>
                            @if($order->payment_proof_uploaded_at)
                                <small class="checkout-hint mt-2">Diunggah pada {{ $order->payment_proof_uploaded_at->format('d-m-Y H:i') }}</small>
                            @endif
                        </div>
                    @endif

                    @if($order->canUploadPaymentProof())
                        <form method="POST" action="{{ route('orders.proof.upload', $order) }}" enctype="multipart/form-data" id="proofUploadForm">
                            @csrf
                            <label for="paymentProofInput" class="checkout-label">
                                {{ $hasProof ? 'Unggah Ulang Bukti Pembayaran' : 'Pilih File Bukti Pembayaran' }} (JPG, JPEG, PNG, WEBP — Maks. 3 MB)
                            </label>
                            <input id="paymentProofInput" name="payment_proof" type="file" accept=".jpg,.jpeg,.png,.webp" required class="mb-3">
                            <button type="submit" id="proofSubmitBtn" class="checkout-submit-btn">
                                {{ $hasProof ? 'Kirim Ulang Bukti Pembayaran' : 'Upload Bukti Pembayaran' }}
                            </button>
                        </form>
                    @else
                        <p class="checkout-hint mb-0">Pesanan ini tidak memerlukan pengunggahan bukti pembayaran baru.</p>
                    @endif
                </div>
            </div>

            <aside class="checkout-sidebar">
                <div class="checkout-panel checkout-summary-sticky">
                    <h3>Ringkasan &amp; Bantuan</h3>
                    <div class="summary-line">
                        <span>Total Pembayaran</span>
                        <strong class="checkout-price">Rp{{ number_format($order->harga, 0, ',', '.') }}</strong>
                    </div>
                    <div class="summary-line">
                        <span>Status Pembayaran</span>
                        <span>{{ $order->paymentStatusLabel() }}</span>
                    </div>

                    @if($order->status !== 'menunggu')
                        <a href="{{ route('orders.success', $order) }}" class="checkout-submit-btn text-center text-decoration-none mt-2">
                            Lihat Ringkasan Konfirmasi
                        </a>
                    @endif

                    @if(filled(config('store.whatsapp')))
                        <a class="checkout-secondary-btn text-center text-decoration-none mt-2" target="_blank" rel="noopener"
                           href="https://wa.me/{{ config('store.whatsapp') }}?text={{ $waMessage }}">
                            💬 Bantuan Admin via WhatsApp
                        </a>
                    @endif

                    <a href="{{ route('orders.index') }}" class="checkout-back-link">
                        ← Kembali ke Pesanan Saya
                    </a>
                </div>
            </aside>
        </div>
    </div>
</section>
@endsection

@push('scripts')
<script>
document.querySelectorAll('[data-copy-target]').forEach(btn => {
    btn.addEventListener('click', async () => {
        const target = document.getElementById(btn.dataset.copyTarget);
        const text = target?.textContent?.trim();
        if (!text) return;
        try {
            await navigator.clipboard.writeText(text);
            const old = btn.textContent;
            btn.textContent = 'Tersalin!';
            setTimeout(() => { btn.textContent = old; }, 2000);
        } catch (_) {}
    });
});

document.getElementById('proofUploadForm')?.addEventListener('submit', () => {
    const btn = document.getElementById('proofSubmitBtn');
    if (!btn || btn.disabled) return;
    btn.disabled = true;
    btn.textContent = 'Mengunggah bukti...';
});
</script>
@endpush
