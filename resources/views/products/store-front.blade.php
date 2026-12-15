<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Toko {{ $user->name }} | TaniMart</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <meta name="description" content="Kunjungi toko {{ $user->name }} di TaniMart. Dapatkan bibit tanaman, hasil panen segar, dan perlengkapan tani langsung dari petani.">
    <meta name="theme-color" content="#04442c">
    <link rel="stylesheet" href="{{ asset('css/tanimart.css') }}">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body {
            background: #effdf1;
            font-family: 'Plus Jakarta Sans', 'Segoe UI', Arial, sans-serif;
            margin: 0;
        }
        .store-header-banner {
            background: linear-gradient(135deg, #04442c 0%, #1c6b48 100%);
            color: #ffffff;
            padding: 3rem 1.5rem;
            margin-bottom: 2.5rem;
        }
        .store-header-inner {
            max-width: 1150px;
            margin: 0 auto;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 1.5rem;
        }
        .store-avatar {
            width: 80px;
            height: 80px;
            background: rgba(255, 255, 255, 0.2);
            border: 3px solid rgba(255, 255, 255, 0.4);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2rem;
            font-weight: 800;
            color: #fff;
            flex-shrink: 0;
        }
        .store-meta-stats {
            display: flex;
            gap: 0.75rem;
            margin-top: 0.75rem;
            flex-wrap: wrap;
        }
        .store-stat-pill {
            background: rgba(255, 255, 255, 0.14);
            padding: 5px 12px;
            border-radius: 999px;
            font-size: 0.82rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .store-content-wrap {
            max-width: 1150px;
            margin: 0 auto 4rem;
            padding: 0 1.5rem;
        }
    </style>
</head>
<body>
    @include('partials.navbar')

    <div class="store-header-banner">
        <div class="store-header-inner">
            <div style="display: flex; align-items: center; gap: 1.25rem;">
                <div class="store-avatar">
                    {{ strtoupper(substr($user->name, 0, 1)) }}
                </div>
                <div>
                    <span style="font-size: 0.78rem; text-transform: uppercase; letter-spacing: 0.8px; opacity: 0.85;">
                        <i class="fa-solid fa-store"></i> Toko Mitra TaniMart
                    </span>
                    <h1 style="margin: 4px 0 6px; font-size: 1.75rem; font-weight: 800;">
                        {{ $user->name }}
                    </h1>
                    <div class="store-meta-stats">
                        <span class="store-stat-pill">
                            <i class="fa-solid fa-boxes-stacked"></i> {{ $products->count() }} Produk Aktif
                        </span>
                        <span class="store-stat-pill">
                            <i class="fa-solid fa-bag-shopping"></i> {{ $totalSold }} Terjual
                        </span>
                        <span class="store-stat-pill">
                            <i class="fa-solid fa-star" style="color: #facc15;"></i>
                            {{ $totalReviews > 0 ? number_format($avgRating, 1) . " ({$totalReviews} ulasan)" : 'Belum ada ulasan' }}
                        </span>
                    </div>
                </div>
            </div>

            <div>
                @if(!auth()->check() || auth()->id() !== $user->id)
                    <a href="{{ route('chat.index', ['user_id' => $user->id]) }}" class="btn btn-secondary" style="background: #ffffff; color: #04442c; font-weight: 700; border: none; border-radius: 999px; padding: 0.75rem 1.4rem;">
                        <i class="fa-solid fa-comments"></i> Chat Penjual
                    </a>
                @endif
            </div>
        </div>
    </div>

    <main class="store-content-wrap">
        <div style="margin-bottom: 1.5rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
            <h2 style="font-size: 1.4rem; font-weight: 800; color: #04442c; margin: 0;">
                Katalog Produk {{ $user->name }}
            </h2>
            <span style="font-size: 0.9rem; color: #516d5c; font-weight: 600;">
                {{ $products->count() }} Produk Tersedia
            </span>
        </div>

        <div class="product-grid">
            @forelse($products as $prod)
                @php
                    $stock = max(0, (int) ($prod->stock ?? 0));
                @endphp
                <article class="product-card" style="background:#fff;border:1px solid #d9ebdf;border-radius:20px;overflow:hidden;display:flex;flex-direction:column;">
                    <a href="{{ route('products.show', $prod->slug) }}" style="text-decoration: none; color: inherit; display: block;">
                        <div class="product-image">
                            @if($prod->image)
                                <img src="{{ asset($prod->image) }}" alt="{{ $prod->name }}" style="width: 100%; height: 100%; object-fit: cover;">
                            @else
                                <span class="product-emoji">{{ $prod->icon ?? '🌱' }}</span>
                            @endif
                            <span class="product-badge">{{ $prod->category }}</span>
                        </div>
                    </a>

                    <div class="product-info">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 4px;">
                            <p class="product-category" style="margin-bottom: 0;">{{ $prod->category }}</p>
                            <small style="color: #64748b; font-size: 11px;">
                                <i class="fa-solid fa-location-dot" style="color: #ef4444;"></i> {{ $prod->location ?? 'Indonesia' }}
                            </small>
                        </div>

                        <h3 class="product-name">
                            <a href="{{ route('products.show', $prod->slug) }}" style="text-decoration: none; color: inherit;">
                                {{ $prod->name }}
                            </a>
                        </h3>

                        <div style="display: flex; align-items: center; gap: 6px; font-size: 0.8rem; margin-bottom: 6px;">
                            <i class="fa-solid fa-star" style="color: #eab308;"></i>
                            @if($prod->total_reviews > 0)
                                <span style="font-weight: 700; color: #1e293b;">{{ $prod->avg_rating }}</span>
                                <span style="color: #64748b;">({{ $prod->total_reviews }})</span>
                            @else
                                <span style="color: #64748b;">Produk Baru</span>
                            @endif
                            <span style="color: #cbd5e1;">•</span>
                            <span style="font-weight: 700; color: {{ $stock > 0 ? '#166534' : '#dc2626' }};">
                                {{ $stock > 0 ? "Stok: {$stock}" : 'Stok Habis' }}
                            </span>
                        </div>

                        <p class="product-description">
                            {{ Str::limit($prod->description ?? 'Produk segar pilihan petani mitra TaniMart.', 85) }}
                        </p>

                        <div class="product-bottom">
                            <p class="product-price">
                                Rp{{ number_format($prod->price, 0, ',', '.') }}
                                <span style="font-size: 11px; font-weight: normal; color: #64748b;">/ {{ $prod->unit ?? 'pcs' }}</span>
                            </p>
                            @if($stock > 0 && (!auth()->check() || auth()->id() !== $prod->user_id))
                                <form action="{{ url('/keranjang/tambah/' . $prod->id) }}" method="POST" style="margin: 0;">
                                    @csrf
                                    <button class="add-cart" type="submit" title="Tambah ke keranjang">+</button>
                                </form>
                            @elseif($stock <= 0)
                                <span style="font-size: 11px; color: #dc2626; font-weight: 700; background: #fee2e2; padding: 4px 8px; border-radius: 6px;">
                                    Habis
                                </span>
                            @endif
                        </div>
                    </div>
                </article>
            @empty
                <div style="grid-column: 1 / -1; text-align: center; padding: 4rem 1rem; background: #fff; border-radius: 20px; border: 1px dashed #c8decb; color: #64748b;">
                    <p style="font-size: 1.1rem; margin-bottom: 1rem;">Toko ini belum memiliki produk aktif saat ini.</p>
                    <a href="/#produk" class="btn btn-primary">Lihat Produk Lainnya →</a>
                </div>
            @endforelse
        </div>
    </main>

    @include('partials.footer')
</body>
</html>
