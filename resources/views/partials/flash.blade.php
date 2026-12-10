{{-- Notifikasi singkat (toast): pesan sukses dan galat umum, misalnya "akun sudah terjual". --}}
@php
    $flashSuccess = request()->routeIs('orders.index') ? null : session('success');
    $flashError = session('error') ?: (isset($errors) ? $errors->first('product') : null);
@endphp
@if($flashSuccess || $flashError)
    <div class="flash-toast {{ $flashError ? 'is-error' : 'is-success' }}" role="status">
        <span>{{ $flashError ?: $flashSuccess }}</span>
        <button type="button" class="flash-close" aria-label="Tutup">&times;</button>
    </div>
@endif
