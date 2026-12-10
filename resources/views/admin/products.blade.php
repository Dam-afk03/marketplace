@extends('layouts.admin')
@section('title', 'Produk')
@section('heading', 'Produk')
@section('content')
<div class="admin-toolbar">
    <a class="admin-action" href="{{ route('admin.products.create') }}">+ Tambah Produk</a>

    <div class="admin-filter-tabs" role="tablist" aria-label="Filter status arsip produk">
        <a href="{{ route('admin.products.index', ['status' => 'all']) }}"
           class="admin-filter-tab {{ $filter === 'all' ? 'active' : '' }}">
            Semua ({{ $totalCount }})
        </a>
        <a href="{{ route('admin.products.index', ['status' => 'active']) }}"
           class="admin-filter-tab {{ $filter === 'active' ? 'active' : '' }}">
            Aktif ({{ $activeCount }})
        </a>
        <a href="{{ route('admin.products.index', ['status' => 'archived']) }}"
           class="admin-filter-tab {{ $filter === 'archived' ? 'active' : '' }}">
            Diarsipkan ({{ $archivedCount }})
        </a>
    </div>
</div>

<div class="admin-table-wrap">
    <table class="admin-table">
        <thead>
            <tr>
                <th>Nama</th>
                <th>Game</th>
                <th>Harga</th>
                <th>Stok</th>
                <th>Status</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse($products as $product)
                <tr>
                    <td>
                        <div class="admin-product-cell">
                            <img src="{{ $product->primaryImageUrl() }}" alt="{{ $product->nama }}" class="admin-product-thumb">
                            <div>
                                <strong>{{ $product->nama }}</strong>
                                @if($product->orders_count > 0)
                                    <div class="admin-meta-note">{{ $product->orders_count }} riwayat pesanan</div>
                                @endif
                            </div>
                        </div>
                    </td>
                    <td>{{ strtoupper($product->game) }}</td>
                    <td>Rp{{ number_format($product->harga, 0, ',', '.') }}</td>
                    <td>{{ $product->stok }}</td>
                    <td>
                        <div class="admin-badges">
                            @if($product->is_archived)
                                <span class="admin-badge is-archived">Diarsipkan</span>
                            @else
                                <span class="admin-badge is-active">Aktif</span>
                            @endif

                            @if($product->status === 'terjual' || $product->stok < 1)
                                <span class="admin-badge is-sold">Terjual</span>
                            @else
                                <span class="admin-badge is-ready">Tersedia</span>
                            @endif
                        </div>
                    </td>
                    <td>
                        <div class="admin-row-actions">
                            <a href="{{ route('admin.products.edit', $product) }}" class="admin-btn-link">Edit</a>

                            @if($product->is_archived)
                                <form method="POST" action="{{ route('admin.products.restore', $product) }}" class="inline-form"
                                      onsubmit="return confirm('Aktifkan kembali produk ini agar muncul di katalog publik?')">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="btn-restore">Aktifkan Kembali</button>
                                </form>
                            @else
                                <form method="POST" action="{{ route('admin.products.archive', $product) }}" class="inline-form"
                                      onsubmit="return confirm('Arsipkan produk ini? Produk akan disembunyikan dari katalog publik tanpa menghapus riwayat transaksi.')">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="btn-archive">Arsipkan</button>
                                </form>
                            @endif

                            @if($product->canBeDeleted())
                                @php
                                    $imageCount = collect([$product->gambar, $product->gambar2, $product->gambar3])->filter()->unique()->count();
                                    $confirmDelete = "Hapus permanen produk \"{$product->nama}\"? Data terkait yang ikut dihapus: {$product->orders_count} pesanan dibatalkan, {$product->testimonials_count} testimoni terkait, dan {$imageCount} file gambar khusus produk ini. Tindakan ini tidak dapat dibatalkan.";
                                @endphp
                                <form method="POST" action="{{ route('admin.products.destroy', $product) }}" class="inline-form"
                                      onsubmit="return confirm({{ \Illuminate\Support\Js::from($confirmDelete) }})">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn-danger-soft">Hapus Permanen</button>
                                </form>
                            @else
                                <span class="admin-locked-note" title="Produk yang masih memiliki pesanan aktif atau transaksi selesai tidak dapat dihapus permanen.">Terkunci transaksi</span>
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6">Belum ada produk pada filter ini.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-3">{{ $products->links() }}</div>
@endsection
