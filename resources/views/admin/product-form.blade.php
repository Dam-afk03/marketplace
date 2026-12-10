@extends('layouts.admin')
@section('title', $product->exists ? 'Edit Produk' : 'Tambah Produk')
@section('heading', $product->exists ? 'Edit Produk' : 'Tambah Produk')
@section('content')
<form method="POST" enctype="multipart/form-data" action="{{ $product->exists ? route('admin.products.update', $product) : route('admin.products.store') }}" class="admin-form">
    @csrf
    @if($product->exists)
        @method('PUT')
    @endif

    <label>Nama akun
        <input name="nama" required value="{{ old('nama', $product->nama) }}">
    </label>

    <label>Game
        <select name="game" required>
            <option value="ff" @selected(old('game', $product->game) === 'ff')>Free Fire</option>
            <option value="ml" @selected(old('game', $product->game) === 'ml')>Mobile Legends</option>
        </select>
    </label>

    <label>Harga (rupiah)
        <input type="number" min="1" name="harga" required value="{{ old('harga', $product->harga) }}">
    </label>

    <label>Stok
        <input type="number" min="0" name="stok" required value="{{ old('stok', $product->stok ?? 1) }}">
    </label>

    <label>Rank
        <input name="rank" value="{{ old('rank', $product->rank) }}">
    </label>

    <label>Level
        <input type="number" min="1" name="level" value="{{ old('level', $product->level) }}">
    </label>

    <label>Login via
        <input name="login_via" value="{{ old('login_via', $product->login_via) }}">
    </label>

    <label>Status
        <select name="status">
            <option value="tersedia" @selected(old('status', $product->status ?? 'tersedia') === 'tersedia')>Tersedia</option>
            <option value="terjual" @selected(old('status', $product->status) === 'terjual')>Terjual</option>
        </select>
    </label>

    <label>Spesifikasi &amp; deskripsi <small>(satu poin per baris, mis. "Skin: 120+", "Diamond: 3.000")</small>
        <textarea name="deskripsi" rows="8">{{ old('deskripsi', $product->deskripsi) }}</textarea>
    </label>

    @foreach(['gambar' => 'Gambar utama', 'gambar2' => 'Gambar 2', 'gambar3' => 'Gambar 3'] as $field => $label)
        @php($previewUrl = $product->resolveImageUrl($product->$field))
        <label>{{ $label }} (JPG/PNG/WEBP, maks. 2 MB)
            <input type="file" name="{{ $field }}" accept=".jpg,.jpeg,.png,.webp">
            @if($previewUrl)
                <img src="{{ $previewUrl }}" alt="{{ $label }}" class="admin-thumb-preview">
                <small>File saat ini: {{ $product->$field }}</small>
            @elseif($product->$field)
                <small>File tidak ditemukan di penyimpanan ({{ $product->$field }}). Unggah ulang jika perlu.</small>
            @endif
        </label>
    @endforeach

    <div>
        <button type="submit">Simpan Produk</button>
        <a href="{{ route('admin.products.index') }}">Batal</a>
    </div>
</form>
@endsection
