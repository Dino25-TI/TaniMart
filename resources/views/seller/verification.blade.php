<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Verifikasi penjual | TaniMart</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="stylesheet" href="{{ asset('css/tanimart.css') }}">
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
<body>
    @include('partials.navbar')
    <main class="verification-main">
        <h1>Verifikasi penjual</h1>
        @if(session('success'))
            <p class="notice notice-success" role="status">{{ session('success') }}</p>
        @endif
        @if(session('error'))
            <p class="notice notice-error" role="alert">{{ session('error') }}</p>
        @endif
        @if($errors->any())
            <div class="notice notice-error" role="alert">
                <ul class="verification-errors">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if((auth()->user()->isAdmin() || $verification?->status === 'approved') && !$accountChange)
            <div class="panel order-details">
                <h2>Akses jualan tersedia</h2>
                <p>Mulai dengan menambahkan produk ke katalog.</p>
                <a class="action action-primary" href="{{ route('products.create') }}">Tambah produk</a>
                <a class="action" href="{{ route('products.my') }}">Produk saya</a>
                @if(auth()->user()->isSeller())
                    <a class="action" href="{{ route('seller.verification.show', ['ubah_rekening' => 1]) }}">Ajukan perubahan rekening</a>
                @endif
            </div>
        @elseif($verification?->status === 'pending')
            <div class="panel order-details">
                <h2>Menunggu peninjauan</h2>
                <p>Pengajuan dikirim pada {{ $verification->created_at->format('d/m/Y H:i') }}. Cek kembali halaman ini untuk melihat keputusan admin.</p>
            </div>
        @else
            @if($verification?->status === 'rejected')
                <p class="notice notice-error">Pengajuan ditolak. {{ $verification->review_note }} Kamu bisa mengajukan ulang.</p>
            @endif
            <form class="panel order-details verification-form" action="{{ route('seller.verification.store') }}" method="POST" enctype="multipart/form-data">
                @csrf
                @if($accountChange)<input type="hidden" name="account_change" value="1">@endif
                <p>Lengkapi identitas dan rekening untuk ditinjau admin. Dokumen disimpan sebagai berkas privat dan tidak ditampilkan ke pembeli.</p>
                <label>Nama sesuai KTP<input name="legal_name" autocomplete="name" maxlength="100" required></label>
                <label>Alamat lengkap<textarea name="seller_address" autocomplete="street-address" rows="3" maxlength="500" required></textarea></label>
                <div class="verification-fields">
                    <label>Nama bank<input name="bank_name" maxlength="80" required></label>
                    <label>Nama pemilik rekening<input name="account_holder" maxlength="100" required></label>
                </div>
                <label>Nomor rekening<input name="account_number" inputmode="numeric" pattern="[0-9]{5,32}" maxlength="32" autocomplete="off" required></label>
                <label>Foto KTP <small>JPG atau PNG, maksimal 3 MB.</small>
                    <input name="identity_document" type="file" accept="image/jpeg,image/png" required>
                </label>
                <button class="action action-primary" type="submit">Kirim pengajuan</button>
            </form>
        @endif
    </main>
</body>
</html>
