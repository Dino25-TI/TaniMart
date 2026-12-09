<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Panel Admin') | TaniMart</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
</head>
<body>
    <header class="admin-header">
        <div class="admin-header-inner">
            <a class="admin-brand" href="{{ route('admin.dashboard') }}">
                <img src="{{ asset('favicon.svg') }}" width="30" height="30" alt="">
                <span>Tani<span class="admin-brand-accent">Mart</span></span>
                <small>Admin</small>
            </a>
            <nav class="admin-nav" aria-label="Navigasi admin">
                <a href="{{ route('admin.follow-up.index') }}" @if(request()->routeIs('admin.follow-up.*')) aria-current="page" @endif>Tindak lanjut @include('admin.task-badge', ['task' => 'follow-up'])</a>
                <a href="{{ route('admin.complaints.index') }}" @if(request()->routeIs('admin.complaints.*')) aria-current="page" @endif>Komplain @include('admin.task-badge', ['task' => 'complaints'])</a>
                <a href="{{ route('notices.index') }}">Notifikasi @include('admin.task-badge', ['task' => 'notices'])</a>
                <a href="{{ route('admin.activity.index') }}">Aktivitas</a>
                <a href="{{ route('admin.transfer-records.index') }}">Catatan transfer</a>
                <a href="{{ route('admin.withdrawals.index') }}" @if(request()->routeIs('admin.withdrawals.*')) aria-current="page" @endif>Pencairan @include('admin.task-badge', ['task' => 'withdrawals'])</a>
                <a href="{{ route('admin.dashboard') }}#ringkasan" @if(request()->routeIs('admin.dashboard')) aria-current="location" @endif>
                    <i class="fa-solid fa-house" aria-hidden="true"></i> Ringkasan
                </a>
                <a href="{{ route('admin.dashboard') }}#pengguna"><i class="fa-solid fa-users" aria-hidden="true"></i> Pengguna</a>
                <a href="{{ route('admin.dashboard') }}#produk"><i class="fa-solid fa-boxes-stacked" aria-hidden="true"></i> Produk</a>
                <a href="{{ route('admin.orders.index') }}" @if(request()->routeIs('admin.orders.*')) aria-current="page" @endif>
                    <i class="fa-solid fa-bag-shopping" aria-hidden="true"></i> Pesanan @include('admin.task-badge', ['task' => 'orders'])
                </a>
                <a href="{{ route('admin.refunds.index') }}" @if(request()->routeIs('admin.refunds.*')) aria-current="page" @endif>
                    <i class="fa-solid fa-money-bill-transfer" aria-hidden="true"></i> Refund @include('admin.task-badge', ['task' => 'refunds'])
                </a>
                <a href="{{ route('admin.sellers.index') }}" @if(request()->routeIs('admin.sellers.*')) aria-current="page" @endif>
                    <i class="fa-solid fa-id-card" aria-hidden="true"></i> Verifikasi @include('admin.task-badge', ['task' => 'verifications'])
                </a>
            </nav>
            <div class="admin-header-actions">
                <a class="admin-marketplace" href="{{ url('/') }}" aria-label="Buka marketplace">
                    <i class="fa-solid fa-store" aria-hidden="true"></i><span>Marketplace</span>
                </a>
                <details class="admin-account">
                    <summary aria-label="Menu akun {{ auth()->user()->name }}">
                        <span class="admin-avatar" aria-hidden="true">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr(auth()->user()->name, 0, 1)) }}</span>
                        <span class="admin-account-name">{{ auth()->user()->name }}</span>
                        <i class="fa-solid fa-chevron-down" aria-hidden="true"></i>
                    </summary>
                    <div class="admin-account-menu">
                        <form action="{{ route('logout') }}" method="POST">
                            @csrf
                            <button type="submit"><i class="fa-solid fa-right-from-bracket" aria-hidden="true"></i> Keluar</button>
                        </form>
                    </div>
                </details>
            </div>
        </div>
    </header>

    <main class="admin-main">
        @yield('content')
    </main>

    <script>
        @if(request()->routeIs('admin.dashboard'))
            const adminSections = document.querySelectorAll('.admin-nav a[href*="#"]');
            function markAdminSection() {
                const selected = Array.from(adminSections).find(link => link.hash === window.location.hash) ?? adminSections[0];
                adminSections.forEach(link => {
                    if (link === selected) {
                        link.setAttribute('aria-current', 'location');
                    } else {
                        link.removeAttribute('aria-current');
                    }
                });
            }
            markAdminSection();
            window.addEventListener('hashchange', markAdminSection);
        @endif

        const adminAccount = document.querySelector('.admin-account');
        document.addEventListener('click', function (event) {
            if (adminAccount.open && !adminAccount.contains(event.target)) {
                adminAccount.open = false;
            }
        });
        adminAccount.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && adminAccount.open) {
                adminAccount.open = false;
                adminAccount.querySelector('summary').focus();
            }
        });

        document.querySelectorAll('form[data-confirm]').forEach(function (form) {
            form.addEventListener('submit', function (event) {
                if (!window.confirm(form.dataset.confirm)) {
                    event.preventDefault();
                }
            });
        });
    </script>
</body>
</html>
