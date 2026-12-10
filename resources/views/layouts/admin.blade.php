<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Admin ' . config('app.name'))</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="{{ asset('css/admin-dashboard.css') }}">
</head>
<body class="admin-layout">
    <div class="admin-shell" id="adminShell">
        @include('partials.admin-sidebar')
        <div class="admin-sidebar-backdrop" id="adminSidebarBackdrop"></div>

        <div class="admin-workspace">
            <header class="admin-topbar">
                <div class="admin-topbar-left">
                    <button type="button" class="admin-icon-btn admin-desktop-collapse" id="adminCollapseBtn"
                            aria-label="Ciutkan sidebar" title="Ciutkan / Perluas Sidebar">
                        <i class="fa-solid fa-bars"></i>
                    </button>
                    <button type="button" class="admin-icon-btn admin-mobile-toggle" id="adminMobileMenuBtn"
                            aria-label="Buka menu admin">
                        <i class="fa-solid fa-bars"></i>
                    </button>
                    <h1>@yield('heading', 'Dashboard Admin')</h1>
                </div>

                <div class="admin-topbar-right">
                    @php
                        $topbarUnread = \Illuminate\Support\Facades\Schema::hasTable('notifications')
                            ? (auth()->user()?->unreadNotifications()->count() ?? 0)
                            : 0;
                    @endphp
                    <a href="{{ route('admin.notifications.index') }}" class="admin-icon-btn" aria-label="Notifikasi" title="Notifikasi">
                        <i class="fa-regular fa-bell"></i>
                        @if($topbarUnread > 0)
                            <span class="admin-topbar-dot"></span>
                        @endif
                    </a>
                    <span class="admin-user-pill">
                        <i class="fa-regular fa-user"></i>
                        {{ auth()->user()?->name }}
                    </span>
                </div>
            </header>

            <main class="admin-main">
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

                @yield('content')
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    document.addEventListener('DOMContentLoaded', () => {
        const shell = document.getElementById('adminShell');
        const collapseBtn = document.getElementById('adminCollapseBtn');
        const mobileBtn = document.getElementById('adminMobileMenuBtn');
        const backdrop = document.getElementById('adminSidebarBackdrop');

        if (shell && localStorage.getItem('ks_admin_sidebar_collapsed') === '1' && window.innerWidth > 992) {
            shell.classList.add('is-collapsed');
        }

        collapseBtn?.addEventListener('click', () => {
            if (!shell) return;
            const collapsed = shell.classList.toggle('is-collapsed');
            localStorage.setItem('ks_admin_sidebar_collapsed', collapsed ? '1' : '0');
        });

        mobileBtn?.addEventListener('click', () => {
            shell?.classList.toggle('is-mobile-open');
        });

        backdrop?.addEventListener('click', () => {
            shell?.classList.remove('is-mobile-open');
        });

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                shell?.classList.remove('is-mobile-open');
            }
        });
    });
    </script>
    @stack('scripts')
</body>
</html>
