{{-- Pop up Masuk / Daftar. Hanya ditampilkan untuk tamu (belum login). --}}
@php
    // Jika form dikirim lalu gagal validasi, pop up dibuka lagi pada tab yang sama.
    $authForm = old('_auth_form', request('auth'));
    $authForm = in_array($authForm, ['login', 'register'], true) ? $authForm : null;
@endphp

<div class="auth-modal" id="authModal" aria-hidden="{{ $authForm ? 'false' : 'true' }}"
     data-auto-open="{{ $authForm }}">
    <div class="auth-backdrop" data-auth-close></div>

    <div class="auth-dialog" role="dialog" aria-modal="true" aria-labelledby="authTitle">
        <button type="button" class="auth-close" data-auth-close aria-label="Tutup">
            <i class="fa-solid fa-xmark"></i>
        </button>

        <div class="auth-tabs" role="tablist">
            <button type="button" class="auth-tab" data-auth-tab="login" role="tab">Masuk</button>
            <button type="button" class="auth-tab" data-auth-tab="register" role="tab">Daftar</button>
        </div>

        {{-- ================= FORM MASUK ================= --}}
        <div class="auth-panel" data-auth-panel="login">
            <h2 id="authTitle">Selamat Datang</h2>
            <p class="auth-subtitle">Silakan masuk untuk melanjutkan.</p>
            @if($errors->any() && old('_auth_form') === 'login')
                <div class="notice error"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
            @endif

            <form method="POST" action="{{ route('login.store') }}">
                @csrf
                <input type="hidden" name="_auth_form" value="login">
                <input type="hidden" name="redirect_to" value="{{ old('_auth_form') === 'login' ? old('redirect_to', url()->current()) : url()->current() }}" data-default="{{ url()->current() }}">

                <label for="loginEmail">Email</label>
                <input id="loginEmail" name="email" type="email" required autocomplete="email"
                       placeholder="Masukkan email"
                       value="{{ old('_auth_form') === 'login' ? old('email') : '' }}">

                <label for="loginPassword">Password</label>
                <div class="auth-password">
                    <input id="loginPassword" name="password" type="password" required
                           autocomplete="current-password" placeholder="Masukkan password">
                    <i class="fa-solid fa-eye auth-eye" role="button" tabindex="0" aria-label="Tampilkan password"></i>
                </div>

                <label class="auth-remember"><input type="checkbox" name="remember" value="1"> Ingat Saya</label>

                <button type="submit" class="auth-submit">MASUK SEKARANG</button>
            </form>

            <p class="auth-switch">Belum punya akun?
                <a href="#" data-auth-tab="register">Daftar sekarang</a>
            </p>
        </div>

        {{-- ================= FORM DAFTAR ================= --}}
        <div class="auth-panel" data-auth-panel="register">
            <h2>Buat Akun</h2>
            <p class="auth-subtitle">Daftar untuk bergabung dengan {{ config('app.name') }}.</p>

            @if($errors->any() && old('_auth_form') === 'register')
                <div class="notice error"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
            @endif

            <form method="POST" action="{{ route('register.store') }}">
                @csrf
                <input type="hidden" name="_auth_form" value="register">
                <input type="hidden" name="redirect_to" value="{{ old('_auth_form') === 'register' ? old('redirect_to', url()->current()) : url()->current() }}" data-default="{{ url()->current() }}">

                <label for="regName">Nama</label>
                <input id="regName" name="name" required maxlength="80" autocomplete="name"
                       placeholder="Masukkan nama"
                       value="{{ old('_auth_form') === 'register' ? old('name') : '' }}">

                <label for="regEmail">Email</label>
                <input id="regEmail" name="email" type="email" required autocomplete="email"
                       placeholder="Masukkan email"
                       value="{{ old('_auth_form') === 'register' ? old('email') : '' }}">

                <label for="regPassword">Password</label>
                <div class="auth-password">
                    <input id="regPassword" name="password" type="password" required
                           autocomplete="new-password" placeholder="Minimal 8 karakter">
                    <i class="fa-solid fa-eye auth-eye" role="button" tabindex="0" aria-label="Tampilkan password"></i>
                </div>

                <label for="regPasswordConfirm">Konfirmasi Password</label>
                <input id="regPasswordConfirm" name="password_confirmation" type="password" required
                       autocomplete="new-password" placeholder="Ulangi password">

                <button type="submit" class="auth-submit">DAFTAR SEKARANG</button>
            </form>

            <p class="auth-switch">Sudah punya akun?
                <a href="#" data-auth-tab="login">Masuk</a>
            </p>
        </div>
    </div>
</div>
