<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Admin — {{ config('app.name') }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="{{ asset('css/marketplace.css') }}">
</head>
<body class="admin-login-page">
    <div class="admin-login-card">
        <a href="{{ route('home') }}" class="admin-login-close" aria-label="Kembali ke beranda">
            <i class="fa-solid fa-xmark"></i>
        </a>

        <div class="admin-login-badge">ADMINISTRATOR</div>
        <h1>Masuk Admin</h1>
        <p class="admin-login-subtitle">Masuk menggunakan akun administrator {{ config('app.name') }} untuk mengelola produk dan transaksi.</p>

        @if($errors->any())
            <div class="notice error">
                <ul class="mb-0">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('admin.login.store') }}" class="admin-login-form">
            @csrf

            <label for="adminEmail">Email Admin</label>
            <input id="adminEmail" name="email" type="email" required autocomplete="email"
                   placeholder="admin@example.com" value="{{ old('email') }}">

            <label for="adminPassword">Password</label>
            <div class="admin-password-wrap">
                <input id="adminPassword" name="password" type="password" required
                       autocomplete="current-password" placeholder="Masukkan password">
                <button type="button" class="admin-password-toggle" aria-label="Tampilkan password" id="toggleAdminPass">
                    <i class="fa-solid fa-eye"></i>
                </button>
            </div>

            <label class="admin-remember">
                <input type="checkbox" name="remember" value="1">
                <span>Ingat saya</span>
            </label>

            <button type="submit" class="admin-login-submit">MASUK DASHBOARD</button>
        </form>

        <p class="admin-login-back">
            <a href="{{ route('home') }}">← Kembali ke Toko</a>
        </p>
    </div>

    <script>
        document.getElementById('toggleAdminPass')?.addEventListener('click', function () {
            const input = document.getElementById('adminPassword');
            const icon = this.querySelector('i');
            if (!input) return;
            const show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            icon?.classList.toggle('fa-eye', !show);
            icon?.classList.toggle('fa-eye-slash', show);
        });
    </script>
</body>
</html>
