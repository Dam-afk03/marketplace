@extends('layouts.app')
@section('title', 'Koneksi Terputus — ' . config('app.name'))
@section('content')
<section class="checkout-section">
    <div class="checkout-wrap" style="max-width: 680px;">
        <div class="checkout-panel text-center" style="padding: 2.5rem 1.75rem;">
            <div style="width: 68px; height: 68px; margin: 0 auto 1.25rem; border-radius: 50%; background: rgba(255, 20, 147, 0.14); border: 1px solid rgba(255, 20, 147, 0.35); display: flex; align-items: center; justify-content: center; color: #ff1493; font-size: 1.75rem;">
                <i class="fa-solid fa-wifi" aria-hidden="true"></i>
            </div>
            <p class="checkout-kicker">MODE OFFLINE</p>
            <h2 class="mb-2">Koneksi Internet Terputus</h2>
            <p class="checkout-subtitle mb-4" style="max-width: 480px; margin-inline: auto;">
                Anda sedang offline. Halaman publik yang pernah dibuka masih dapat dilihat, tetapi proses
                <strong>login, checkout, pembayaran, dan unggah bukti</strong> tetap membutuhkan koneksi internet aktif.
            </p>
            <div class="d-flex flex-wrap justify-content-center gap-2">
                <button type="button" class="checkout-submit-btn" style="width: auto; padding-inline: 1.5rem;" onclick="window.location.reload()">
                    Coba Muat Ulang
                </button>
                <a href="{{ route('home') }}" class="checkout-secondary-btn text-decoration-none" style="width: auto; padding-inline: 1.5rem;">
                    Kembali ke Beranda
                </a>
            </div>
        </div>
    </div>
</section>
@endsection
