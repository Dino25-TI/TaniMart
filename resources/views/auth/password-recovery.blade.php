<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Pemulihan Akun | TaniMart</title>
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
    @include('partials.interactions')
</head>
<body>
<main class="verification-main">
    <h1>{{ $token ? 'Buat kata sandi baru' : 'Lupa kata sandi' }}</h1>
    @if(session('success'))<p class="notice notice-success" role="status">{{ session('success') }}</p>@endif
    @if($errors->any())<p class="notice notice-error" role="alert">{{ $errors->first() }}</p>@endif
    <form class="panel order-details verification-form" method="POST" action="{{ route($token ? 'password.update' : 'password.email') }}">
        @csrf
        <label>Email<input name="email" type="email" value="{{ $email ?? old('email') }}" required autocomplete="email"></label>
        @if($token)
            <input type="hidden" name="token" value="{{ $token }}">
            <label>Kata sandi baru<input name="password" type="password" minlength="8" autocomplete="new-password" required></label>
            <label>Ulangi kata sandi<input name="password_confirmation" type="password" minlength="8" autocomplete="new-password" required></label>
        @endif
        <button class="action action-primary" type="submit">{{ $token ? 'Simpan kata sandi' : 'Kirim tautan pemulihan' }}</button>
    </form>
    <a href="{{ route('login') }}">Kembali ke login</a>
</main>
</body></html>
