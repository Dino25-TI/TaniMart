<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Ringkasan') | TaniMart Admin</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
    @include('partials.interactions')
</head>
<body class="admin-workspace">
<a class="admin-skip" href="#admin-content">Langsung ke konten</a>
<button class="admin-sidebar-backdrop" aria-label="Tutup navigasi" hidden></button>
<aside class="admin-sidebar" id="admin-sidebar" aria-label="Panel admin">
    <a class="admin-brand" href="{{ route('admin.dashboard') }}"><span class="admin-brand-icon">@include('admin.icon', ['icon' => 'leaf'])</span><span>TaniMart<small>Admin Panel</small></span></a>
    <nav class="admin-nav" aria-label="Navigasi admin">
        @php
            $menuGroups = [
                'Utama' => [['Ringkasan', 'house', 'admin.dashboard', null]],
                'Manajemen marketplace' => [
                    ['Pengguna', 'users', 'admin.users.index', null], ['Produk', 'box', 'admin.products.index', null],
                    ['Pesanan', 'bag-shopping', 'admin.orders.index', 'orders'], ['Verifikasi Penjual', 'shield-halved', 'admin.sellers.index', 'verifications']],
                'Keuangan' => [['Refund', 'money-bill-transfer', 'admin.refunds.index', 'refunds'],
                    ['Pencairan Saldo', 'wallet', 'admin.withdrawals.index', 'withdrawals'], ['Catatan Transfer', 'receipt', 'admin.transfer-records.index', null]],
                'Layanan & operasional' => [['Komplain & Retur', 'clipboard', 'admin.complaints.index', 'complaints'],
                    ['Tindak Lanjut', 'calendar-check', 'admin.follow-up.index', 'follow-up'], ['Notifikasi', 'bell', 'admin.notices.index', 'notices'], ['Aktivitas', 'clock-rotate-left', 'admin.activity.index', null]],
            ];
        @endphp
        @foreach($menuGroups as $group => $items)
            <div class="admin-nav-group"><p>{{ $group }}</p>
                @foreach($items as [$label, $icon, $route, $task])
                    @php($active = $route === 'admin.dashboard' ? request()->routeIs($route) : request()->routeIs(str_replace('.index', '.*', $route)))
                    <a href="{{ route($route) }}" @if($active) aria-current="page" @endif>@include('admin.icon', ['icon' => $icon])<span>{{ $label }}</span>@if($task) @include('admin.task-badge', ['task' => $task]) @endif</a>
                @endforeach
            </div>
        @endforeach
    </nav>
    <a class="admin-return" href="{{ url('/') }}" aria-label="Buka marketplace">@include('admin.icon', ['icon' => 'store']) Kembali ke Marketplace</a>
</aside>
<header class="admin-topbar">
    <div class="admin-topbar-start"><button class="admin-menu-toggle" type="button" aria-label="Buka navigasi admin" aria-controls="admin-sidebar" aria-expanded="false">@include('admin.icon', ['icon' => 'bars'])</button><span>Admin <span class="muted">/ @yield('title', 'Ringkasan')</span></span></div>
    <div class="admin-header-actions">
        <a class="admin-topbar-notice" href="{{ route('admin.notices.index') }}" aria-label="Notifikasi">@include('admin.icon', ['icon' => 'bell'])@if(($adminTaskCounts['notices'] ?? 0) > 0)<span class="admin-unread-dot"></span>@endif</a>
        <details class="admin-account"><summary aria-label="Menu akun {{ auth()->user()->name }}"><span class="admin-avatar">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr(auth()->user()->name, 0, 1)) }}</span><span class="admin-account-name">{{ auth()->user()->name }}<small>Administrator</small></span>@include('admin.icon', ['icon' => 'chevron-down'])</summary>
            <div class="admin-account-menu"><form action="{{ route('logout') }}" method="POST">@csrf<button type="submit">Keluar dari akun</button></form></div>
        </details>
    </div>
</header>
<main class="admin-main" id="admin-content" tabindex="-1">@yield('content')</main>
<script>
    const menuButton = document.querySelector('.admin-menu-toggle');
    const backdrop = document.querySelector('.admin-sidebar-backdrop');
    const sidebar = document.querySelector('.admin-sidebar');
    function closeAdminMenu() { document.body.classList.remove('admin-menu-open'); menuButton.setAttribute('aria-expanded', 'false'); backdrop.hidden = true; }
    menuButton.addEventListener('click', () => { const open = !document.body.classList.contains('admin-menu-open'); document.body.classList.toggle('admin-menu-open', open); menuButton.setAttribute('aria-expanded', String(open)); backdrop.hidden = !open; if(open) sidebar.querySelector('a').focus(); });
    backdrop.addEventListener('click', closeAdminMenu);
    document.addEventListener('keydown', event => { if(event.key === 'Escape' && document.body.classList.contains('admin-menu-open')) { closeAdminMenu(); menuButton.focus(); } });
    sidebar.addEventListener('keydown', event => { if(event.key !== 'Tab' || !document.body.classList.contains('admin-menu-open')) return; const links = sidebar.querySelectorAll('a'); const first = links[0], last = links[links.length-1]; if(event.shiftKey && document.activeElement === first) { event.preventDefault(); last.focus(); } else if(!event.shiftKey && document.activeElement === last) { event.preventDefault(); first.focus(); } });
    window.matchMedia('(min-width: 1001px)').addEventListener('change', closeAdminMenu);
    const account = document.querySelector('.admin-account');
    document.addEventListener('click', event => { if (!account.contains(event.target)) account.open = false; });
    account.addEventListener('keydown', event => { if(event.key === 'Escape') { account.open = false; account.querySelector('summary').focus(); } });
    document.querySelectorAll('form[data-confirm]').forEach(form => form.addEventListener('submit', event => { if(!window.confirm(form.dataset.confirm)) event.preventDefault(); }));
    const legacySections = { '#pengguna': @json(route('admin.users.index')), '#produk': @json(route('admin.products.index')) };
    if (@json(request()->routeIs('admin.dashboard')) && legacySections[location.hash]) location.replace(legacySections[location.hash]);
</script>
</body></html>
