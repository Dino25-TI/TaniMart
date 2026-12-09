<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Notifikasi | TaniMart</title>
    <link rel="stylesheet" href="{{ asset('css/tanimart.css') }}">
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
<body>
@include('partials.navbar')
<main class="verification-main">
    <h1>Notifikasi Marketplace</h1>
    <p class="muted">Aktivitas belanja dan jualan pribadi akun Anda.</p>
    @forelse($notices as $notice)
        <article class="panel order-details">
            <p>{{ $notice->message }}</p><small>{{ $notice->created_at }}</small>
            <form method="POST" action="{{ route('notices.read', $notice->id) }}">@csrf
                <button class="action" type="submit">{{ $notice->read_at ? 'Buka' : 'Baca notifikasi' }}</button>
            </form>
        </article>
    @empty
        <p>Belum ada notifikasi.</p>
    @endforelse
    @include('admin.pagination', ['list' => $notices, 'label' => 'Notifikasi'])
</main>
</body></html>
