<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Akses Ditolak (403) | TaniMart</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="stylesheet" href="{{ asset('css/tanimart.css') }}">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
<body style="background:#effdf1; margin:0; font-family:'Plus Jakarta Sans','Segoe UI',Arial,sans-serif;">
    @include('partials.navbar')

    <main style="max-width:680px; margin:5rem auto; padding:0 1.5rem; text-align:center;">
        <div style="background:#fff; border:1px solid #fecaca; border-radius:24px; padding:3rem 2rem; box-shadow:0 14px 36px rgba(185,28,28,0.06);">
            <div style="font-size:4.2rem; margin-bottom:0.75rem;">🔒</div>
            <span style="display:inline-block; background:#fee2e2; color:#b91c1c; font-weight:800; font-size:0.8rem; padding:4px 12px; border-radius:999px; margin-bottom:0.75rem;">ERROR 403</span>
            <h1 style="font-size:1.75rem; color:#1e293b; margin:0 0 0.75rem;">Akses Tidak Diizinkan</h1>
            <p style="color:#64748b; line-height:1.6; margin:0 0 1.75rem;">
                Maaf, halaman atau tindakan ini hanya dapat diakses oleh pemilik akun yang berwenang.
            </p>
            <a href="/" class="btn btn-primary" style="background:#04442c; border-radius:999px;">
                <i class="fa-solid fa-house"></i> Kembali ke Beranda
            </a>
        </div>
    </main>

    @include('partials.footer')
</body>
</html>
