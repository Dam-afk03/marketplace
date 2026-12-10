@extends('layouts.admin')
@section('title', 'Notifikasi Admin')
@section('heading', 'Notifikasi Pembayaran')
@section('content')
@include('partials.webpush-widget')

@if(! $tableReady)
    <div class="notice error">
        Tabel <code>notifications</code> belum tersedia di database karena migration belum dijalankan.
    </div>
@else
    <div class="admin-toolbar">
        <p class="mb-0 text-muted">Pemberitahuan bukti pembayaran yang diunggah oleh pembeli.</p>
        <form method="POST" action="{{ route('admin.notifications.readAll') }}">
            @csrf
            @method('PATCH')
            <button type="submit" class="admin-action">Tandai Semua Dibaca</button>
        </form>
    </div>

    <div class="admin-table-wrap">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Waktu</th>
                    <th>Pesanan</th>
                    <th>Pembeli</th>
                    <th>Nominal &amp; Metode</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($notifications as $notif)
                    @php($data = $notif->data)
                    <tr class="{{ $notif->read_at ? '' : 'admin-notif-unread' }}">
                        <td>
                            <strong>{{ $notif->created_at->diffForHumans() }}</strong>
                            <div class="admin-meta-note">{{ $notif->created_at->format('d/m/Y H:i') }}</div>
                        </td>
                        <td>
                            <strong>{{ $data['kode_order'] ?? '-' }}</strong>
                            <div class="admin-meta-note">{{ $data['product_name'] ?? '-' }}</div>
                        </td>
                        <td>{{ $data['buyer_name'] ?? '-' }}</td>
                        <td>
                            <strong>Rp{{ number_format((int) ($data['harga'] ?? 0), 0, ',', '.') }}</strong>
                            <div class="admin-meta-note">{{ $data['payment_method'] ?? '-' }}</div>
                        </td>
                        <td>
                            @if($notif->read_at)
                                <span class="status-badge is-muted">Dibaca</span>
                            @else
                                <span class="status-badge is-pink">Baru</span>
                            @endif
                        </td>
                        <td>
                            <form method="POST" action="{{ route('admin.notifications.read', $notif->id) }}">
                                @csrf
                                @method('PATCH')
                                <button type="submit">Buka Detail</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="empty-state">Belum ada notifikasi pembayaran.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if(method_exists($notifications, 'links'))
        <div class="mt-3">{{ $notifications->links() }}</div>
    @endif
@endif
@endsection
