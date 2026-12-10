@extends('layouts.app')
@section('title', 'Pesanan Saya')
@section('content')
<section class="feature-section">
    <div class="section-titel">
        <h2>Pesanan Saya</h2>
        <p>Riwayat dan status pesanan Anda.</p>
    </div>

    @include('partials.webpush-widget')

    @if(session('success'))
        <div class="notice success">{{ session('success') }}</div>
    @endif

    @if($errors->any())
        <div class="notice error">
            @foreach($errors->all() as $error)
                <p class="mb-1">{{ $error }}</p>
            @endforeach
        </div>
    @endif

    @if($orders->count())
        @foreach($orders as $order)
            <article class="order-card">
                <div>
                    <small>{{ $order->kode_order }}</small>
                    <h3>{{ $order->productName() }}</h3>
                    <p>
                        Rp{{ number_format($order->harga, 0, ',', '.') }}
                        · Metode: <strong>{{ $order->paymentMethodLabel() }}</strong>
                    </p>
                    <p>
                        Status Pesanan: <strong>{{ $order->statusLabel() }}</strong>
                        · Pembayaran: <strong>{{ $order->paymentStatusLabel() }}</strong>
                    </p>
                    <p>Dibuat {{ $order->created_at->format('d-m-Y H:i') }}</p>
                </div>
                <div>
                    @if($order->status === 'menunggu' || $order->payment_status === 'ditolak')
                        <a class="catalog-buy" href="{{ route('orders.payment', $order) }}">Instruksi &amp; Upload Bukti</a>
                    @elseif($order->status === 'menunggu_verifikasi')
                        <a class="catalog-buy" href="{{ route('orders.payment', $order) }}">Lihat Status / Bukti</a>
                    @elseif(in_array($order->status, ['dibayar', 'diproses', 'selesai'], true))
                        <a class="catalog-buy" href="{{ route('orders.success', $order) }}">Konfirmasi &amp; Detail</a>
                    @endif
                </div>

                @if($order->status === 'selesai')
                    <div class="order-testimonial">
                        @if($order->testimonial)
                            <p>Testimoni Anda: {{ $order->testimonial->rating }}/5 — {{ $order->testimonial->isi }}</p>
                        @else
                            <form method="POST" action="{{ route('orders.testimonial', $order) }}">
                                @csrf
                                <label>Rating</label>
                                <select name="rating" required>
                                    <option value="">Pilih bintang</option>
                                    @for($i = 5; $i >= 1; $i--)
                                        <option value="{{ $i }}" @selected(old('rating') == $i)>{{ $i }} bintang</option>
                                    @endfor
                                </select>
                                <label>Testimoni</label>
                                <textarea name="isi" minlength="5" maxlength="1500" required>{{ old('isi') }}</textarea>
                                <button type="submit">Kirim Testimoni</button>
                            </form>
                        @endif
                    </div>
                @endif
            </article>
        @endforeach
        <div class="catalog-pagination">{{ $orders->links() }}</div>
    @else
        <p class="empty-state">Anda belum memiliki pesanan.</p>
        <p><a href="{{ route('accounts') }}">Jelajahi katalog</a></p>
    @endif
</section>
@endsection
