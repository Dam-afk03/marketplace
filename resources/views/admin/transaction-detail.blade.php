@extends('layouts.admin')
@section('title', 'Detail Pesanan — ' . $order->kode_order)
@section('heading', 'Detail Pesanan ' . $order->kode_order)
@section('content')
<div class="admin-toolbar">
    <a href="{{ route('admin.orders.index') }}" class="admin-btn-link">
        <i class="fa-solid fa-arrow-left"></i> Kembali ke Daftar Transaksi
    </a>
</div>

<div class="admin-detail-grid">
    <div class="admin-panel mb-0">
        <div class="admin-panel-head">
            <h2>Informasi Pesanan, Pembeli &amp; Produk</h2>
        </div>

        <div class="admin-kv-list">
            <div><span>Kode Pesanan</span><strong>{{ $order->kode_order }}</strong></div>
            <div><span>Waktu Transaksi</span><strong>{{ $order->created_at->format('d M Y, H:i') }}</strong></div>
            <div><span>Produk</span><strong>{{ $order->productName() }}</strong></div>
            <div><span>Harga</span><strong style="color: var(--ks-pink);">Rp{{ number_format($order->harga, 0, ',', '.') }}</strong></div>
            <div><span>Metode Pembayaran</span><strong>{{ $order->paymentMethodLabel() }}</strong></div>
            <div><span>Status Pesanan</span><strong>{{ $order->statusLabel() }}</strong></div>
            <div><span>Status Pembayaran</span><strong>{{ $order->paymentStatusLabel() }}</strong></div>
            <div><span>Nama Pembeli</span><strong>{{ $order->buyer_name ?: $order->user?->name }}</strong></div>
            <div><span>Email</span><strong>{{ $order->buyer_email ?: $order->user?->email }}</strong></div>
            <div><span>WhatsApp</span><strong>{{ $order->buyer_whatsapp ?: ($order->user?->phone ?: '-') }}</strong></div>
            @if(filled($order->catatan))
                <div><span>Catatan Pembeli</span><strong>{{ $order->catatan }}</strong></div>
            @endif
            @if(! empty($order->payment_verified_at))
                <div><span>Riwayat Verifikasi</span><strong>{{ $order->payment_verified_at->format('d M Y, H:i') }} oleh {{ $order->verifiedBy?->name ?? 'Admin' }}</strong></div>
            @endif
            @if(! empty($order->payment_rejection_reason))
                <div><span>Alasan Penolakan Terakhir</span><strong class="text-danger">{{ $order->payment_rejection_reason }}</strong></div>
            @endif
        </div>
    </div>

    <div class="admin-panel mb-0">
        <div class="admin-panel-head">
            <h2>Bukti Pembayaran &amp; Verifikasi</h2>
        </div>

        @if($hasProof)
            <div class="proof-preview-card mb-3">
                <a href="{{ route('orders.proof.show', $order) }}" target="_blank" rel="noopener">
                    <img src="{{ route('orders.proof.show', $order) }}" alt="Bukti bayar {{ $order->kode_order }}" class="proof-preview-img">
                </a>
                @if(! empty($order->payment_proof_uploaded_at))
                    <div class="admin-meta-note mt-2">Diunggah pada {{ $order->payment_proof_uploaded_at->format('d M Y, H:i') }} (klik gambar untuk ukuran penuh)</div>
                @endif
            </div>
        @else
            <p class="empty-state mb-3">Pembeli belum mengunggah file bukti pembayaran.</p>
        @endif

        @if(! in_array($order->status, ['batal', 'selesai'], true) && $order->payment_status !== 'dibayar')
            <div class="d-flex flex-column gap-3 mb-3">
                <form method="POST" action="{{ route('admin.orders.approve', $order) }}"
                      onsubmit="return confirm('Setujui pembayaran pesanan {{ $order->kode_order }}?')">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="btn-ks-primary w-100 py-2">
                        <i class="fa-solid fa-check"></i> Setujui Pembayaran
                    </button>
                </form>

                <form method="POST" action="{{ route('admin.orders.reject', $order) }}" class="admin-reject-form"
                      onsubmit="return confirm('Tolak bukti pembayaran pesanan {{ $order->kode_order }}? Pembeli dapat mengunggah ulang bukti baru.')">
                    @csrf
                    @method('PATCH')
                    <label for="rejectReason" class="form-label fw-semibold small mb-1">Alasan Penolakan (wajib diisi jika ditolak)</label>
                    <textarea id="rejectReason" name="reason" rows="2" required minlength="5" maxlength="500"
                              placeholder="Mis. Nominal transfer tidak sesuai atau gambar bukti buram">{{ old('reason') }}</textarea>
                    <button type="submit" class="btn-danger-soft mt-2 w-100 py-2 rounded-3">
                        <i class="fa-solid fa-xmark"></i> Tolak Pembayaran
                    </button>
                </form>
            </div>
        @endif

        <hr>

        <form method="POST" action="{{ route('admin.orders.update', $order) }}" class="d-flex flex-column gap-2">
            @csrf
            @method('PATCH')
            <label class="form-label fw-semibold small mb-0">Perbarui Status Pesanan</label>
            <select name="status" class="form-select">
                @foreach(\App\Models\Order::STATUS_LABELS as $statusKey => $statusLabel)
                    <option value="{{ $statusKey }}" @selected($order->status === $statusKey)>{{ $statusLabel }}</option>
                @endforeach
            </select>
            <button type="submit" class="admin-action mt-1">Simpan Status Pesanan</button>
        </form>
    </div>
</div>
@endsection
