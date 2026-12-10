@extends('layouts.app')
@section('title', 'Cara Beli')
@section('content')
<section class="feature-section">
    <div class="section-titel">
        <p>PANDUAN TRANSAKSI</p>
        <h2>Cara Membeli Akun</h2>
        <p>Ikuti langkah berikut untuk melakukan pembelian dan pembayaran langsung melalui website {{ config('app.name') }}.</p>
    </div>

    <div class="steps-grid">
        <article class="checkout-card">
            <h3>1. Pilih Akun</h3>
            <p>Buka katalog Free Fire atau Mobile Legends, pilih akun yang tersedia, lalu periksa detail dan spesifikasinya.</p>
        </article>
        <article class="checkout-card">
            <h3>2. Checkout</h3>
            <p>Masuk atau daftar akun {{ config('app.name') }}, tekan <strong>Beli Sekarang</strong>, lalu lengkapi nama dan nomor WhatsApp aktif.</p>
        </article>
        <article class="checkout-card">
            <h3>3. Pilih Metode Pembayaran</h3>
            <p>Pilih metode pembayaran manual yang aktif pada halaman checkout (seperti QRIS, e-wallet, atau transfer bank).</p>
        </article>
        <article class="checkout-card">
            <h3>4. Ikuti Instruksi di Website</h3>
            <p>Setelah pesanan dibuat, halaman pembayaran website menampilkan kode order, nominal tepat, dan tujuan pembayaran.</p>
        </article>
        <article class="checkout-card">
            <h3>5. Bayar di Aplikasi Penyedia</h3>
            <p>Lakukan pembayaran melalui aplikasi e-wallet, mobile banking, atau scan QRIS sesuai nominal yang tertera.</p>
        </article>
        <article class="checkout-card">
            <h3>6. Kembali ke Halaman Pesanan</h3>
            <p>Buka kembali halaman pembayaran atau menu <strong>Pesanan Saya</strong> di website {{ config('app.name') }}.</p>
        </article>
        <article class="checkout-card">
            <h3>7. Upload Bukti Pembayaran</h3>
            <p>Unggah foto/screenshot bukti transfer langsung pada halaman pembayaran pesanan Anda.</p>
        </article>
        <article class="checkout-card">
            <h3>8. Tunggu Verifikasi Admin</h3>
            <p>Status berubah menjadi <strong>Menunggu Verifikasi</strong>. Admin akan memeriksa bukti pembayaran secara manual.</p>
        </article>
        <article class="checkout-card">
            <h3>9. Lihat Status Pesanan</h3>
            <p>Pantau hasil verifikasi dan perkembangan pengiriman data akun langsung melalui halaman <strong>Pesanan Saya</strong>.</p>
        </article>
    </div>

    <h2 class="text-center mt-4 mb-3">FAQ</h2>
    <div class="faq-list">
        <details>
            <summary>Apakah pembayaran otomatis terverifikasi setelah upload bukti?</summary>
            <p>Tidak. Setiap bukti pembayaran diverifikasi secara manual oleh admin untuk menjaga keamanan transaksi.</p>
        </details>
        <details>
            <summary>Bagaimana jika bukti pembayaran saya ditolak?</summary>
            <p>Anda dapat melihat alasan penolakan pada halaman pembayaran pesanan dan langsung mengunggah ulang bukti transfer yang benar.</p>
        </details>
        <details>
            <summary>Kapan saya perlu menghubungi WhatsApp admin?</summary>
            <p>WhatsApp hanya digunakan sebagai kanal bantuan apabila Anda mengalami kendala transaksi atau membutuhkan bantuan lanjutan.</p>
        </details>
    </div>

    <div class="hero-buttons">
        <a class="catalog-buy" href="{{ route('accounts') }}">Lihat Katalog</a>
        @if(filled(config('store.whatsapp')))
            <a class="catalog-buy" target="_blank" rel="noopener"
               href="https://wa.me/{{ config('store.whatsapp') }}?text={{ rawurlencode('Halo Admin ' . config('app.name') . ', saya butuh bantuan terkait pembelian akun.') }}">
                Bantuan WhatsApp Admin
            </a>
        @endif
    </div>
</section>
@endsection
