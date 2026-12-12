
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $product->name }} | TaniMart</title>
    <meta name="description" content="{{ Str::limit($product->description ?? $product->name . ' - Produk pertanian berkualitas dari TaniMart.', 160) }}">
    <link rel="stylesheet" href="{{ asset('css/tanimart.css') }}">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    @php
        $stock = max(0, (int) ($product->stock ?? 0));
        $isAvailable = ($product->status ?? 'tersedia') === 'tersedia';
        $canAddToCart = $isAvailable && $stock > 0;
    @endphp

    <style>
        /* ===== BREADCRUMB ===== */
        .breadcrumb-wrap {
            background: #fff;
            border-bottom: 1px solid var(--border);
            padding: 10px 7%;
        }
        .breadcrumb {
            display: flex;
            align-items: center;
            gap: 6px;
            font-size: 13px;
            color: var(--text-muted);
            flex-wrap: wrap;
        }
        .breadcrumb a {
            color: var(--green-main);
            font-weight: 500;
            transition: color 0.2s;
        }
        .breadcrumb a:hover { color: var(--green-dark); }
        .breadcrumb-sep { opacity: 0.4; }
        .breadcrumb-current {
            color: var(--text-main);
            font-weight: 600;
        }

        /* ===== PRODUCT DETAIL SECTION ===== */
        .product-detail-section {
            max-width: 1100px;
            margin: 0 auto;
            padding: 2.5rem 5% 3rem;
        }
        .product-detail-grid {
            display: grid;
            grid-template-columns: 1fr 1.15fr;
            gap: 2.5rem;
            align-items: start;
        }

        /* ===== IMAGE ===== */
        .product-detail-image-col {
            position: sticky;
            top: 90px;
        }
        .product-image-box {
            position: relative;
            background: linear-gradient(135deg, #f0f7ec 0%, #e3f0de 100%);
            border-radius: 20px;
            aspect-ratio: 1 / 1;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            border: 1.5px solid var(--border);
            box-shadow: 0 8px 32px rgba(36, 88, 59, 0.1);
        }
        .product-image-box img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            border-radius: 20px;
        }
        .product-image-emoji {
            font-size: 8rem;
            line-height: 1;
            filter: drop-shadow(0 4px 12px rgba(0,0,0,0.12));
        }
        .stock-overlay {
            position: absolute;
            top: 16px;
            left: 16px;
            z-index: 2;
            background: #b42318;
            color: #fff;
            padding: 8px 13px;
            border-radius: 10px;
            font-size: 13px;
            font-weight: 800;
            box-shadow: 0 3px 12px rgba(0,0,0,.12);
        }

        /* ===== PRODUCT INFO ===== */
        .product-detail-info {
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }
        .product-detail-category-badge {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            background: var(--green-light);
            color: var(--green-dark);
            border-radius: 50px;
            padding: 4px 14px;
            font-size: 12px;
            font-weight: 700;
            letter-spacing: 0.5px;
            text-transform: uppercase;
            width: fit-content;
        }
        .product-detail-name {
            font-size: 2rem;
            font-weight: 800;
            color: var(--text-main);
            line-height: 1.25;
            margin: 0;
        }
        .product-detail-price-block {
            display: flex;
            align-items: baseline;
            gap: 8px;
        }
        .product-detail-price {
            font-size: 2.2rem;
            font-weight: 800;
            color: var(--green-dark);
        }
        .product-detail-unit {
            font-size: 1rem;
            color: var(--text-muted);
            font-weight: 500;
        }
        .product-meta-row {
            display: flex;
            flex-wrap: wrap;
            gap: 1rem;
        }
        .product-meta-chip {
            display: flex;
            align-items: center;
            gap: 6px;
            background: #f8f7f0;
            border: 1px solid var(--border);
            border-radius: 50px;
            padding: 6px 14px;
            font-size: 13px;
            font-weight: 500;
            color: var(--text-main);
        }
        .product-meta-chip i {
            color: var(--green-main);
        }
        .stock-badge-ok {
            color: #16a34a;
            font-weight: 700;
        }
        .stock-badge-low {
            color: #d97706;
            font-weight: 700;
        }
        .product-detail-divider {
            height: 1px;
            background: var(--border);
            border: none;
            margin: 0.25rem 0;
        }
        .product-detail-desc-label {
            font-size: 13px;
            font-weight: 700;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 0.8px;
        }
        .product-detail-desc {
            font-size: 15px;
            line-height: 1.75;
            color: #3a4a3f;
            white-space: pre-line;
        }

        /* ===== SELLER CARD ===== */
        .seller-card {
            display: flex;
            align-items: center;
            gap: 14px;
            background: #fff;
            border: 1.5px solid var(--border);
            border-radius: 16px;
            padding: 16px 20px;
            box-shadow: 0 2px 12px rgba(36, 88, 59, 0.05);
        }
        .seller-avatar {
            width: 48px;
            height: 48px;
            border-radius: 50%;
            background: var(--green-dark);
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            font-weight: 800;
            flex-shrink: 0;
        }
        .seller-info strong {
            display: block;
            font-size: 15px;
            font-weight: 700;
            color: var(--text-main);
        }
        .seller-info small {
            font-size: 12px;
            color: var(--text-muted);
        }

        /* ===== ACTION BUTTONS ===== */
        .product-actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }
        .btn-add-cart {
            flex: 1;
            min-width: 160px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            background: var(--green-dark);
            color: #fff;
            border: none;
            border-radius: 14px;
            padding: 0.9rem 1.5rem;
            font-size: 15px;
            font-weight: 700;
            cursor: pointer;
            transition: background 0.2s, transform 0.15s, box-shadow 0.2s;
            box-shadow: 0 4px 16px rgba(36, 88, 59, 0.25);
        }
        .btn-add-cart:hover {
            background: #1b4529;
            transform: translateY(-2px);
            box-shadow: 0 8px 24px rgba(36, 88, 59, 0.3);
        }
        .btn-add-cart:active {
            transform: translateY(0);
        }
        .btn-add-cart:disabled,
        .btn-add-cart:disabled:hover {
            background: #9ca3af;
            color: #fff;
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
            opacity: 1;
        }
        .btn-chat-penjual {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            background: #fff;
            color: var(--green-dark);
            border: 2px solid var(--green-dark);
            border-radius: 14px;
            padding: 0.9rem 1.4rem;
            font-size: 15px;
            font-weight: 700;
            transition: background 0.2s, color 0.2s, transform 0.15s;
            white-space: nowrap;
        }
        .btn-chat-penjual:hover {
            background: var(--green-light);
            transform: translateY(-2px);
        }

        /* ===== RELATED PRODUCTS ===== */
        .related-section {
            max-width: 1100px;
            margin: 0 auto;
            padding: 0 5% 4rem;
        }
        .related-title {
            font-size: 1.5rem;
            font-weight: 800;
            color: var(--text-main);
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .related-title::after {
            content: '';
            flex: 1;
            height: 2px;
            background: var(--border);
            border-radius: 2px;
        }
        .related-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
            gap: 1.25rem;
        }
        .related-card {
            background: #fff;
            border-radius: 16px;
            border: 1.5px solid var(--border);
            overflow: hidden;
            transition: transform 0.2s, box-shadow 0.2s;
            text-decoration: none;
            color: inherit;
            display: block;
        }
        .related-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 32px rgba(36, 88, 59, 0.12);
        }
        .related-card-img {
            position: relative;
            background: linear-gradient(135deg, #f0f7ec, #e3f0de);
            height: 130px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 3.5rem;
            overflow: hidden;
        }
        .related-card-img img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .related-stock-label {
            position: absolute;
            top: 8px;
            left: 8px;
            background: #b42318;
            color: #fff;
            font-size: 11px;
            font-weight: 700;
            padding: 5px 8px;
            border-radius: 7px;
        }
        .related-card-body {
            padding: 12px 14px;
        }
        .related-card-name {
            font-size: 14px;
            font-weight: 700;
            color: var(--text-main);
            margin-bottom: 4px;
            line-height: 1.3;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        .related-card-price {
            font-size: 14px;
            font-weight: 800;
            color: var(--green-dark);
        }
        .related-card-unit {
            font-size: 11px;
            color: var(--text-muted);
            font-weight: 400;
        }

        /* ===== FOOTER ===== */
        .page-footer {
            background: var(--green-dark);
            color: rgba(255,255,255,0.75);
            text-align: center;
            padding: 1.5rem;
            font-size: 13px;
        }
        .page-footer a {
            color: rgba(255,255,255,0.9);
            font-weight: 600;
        }

        /* ===== RESPONSIVE ===== */
        @media (max-width: 768px) {
            .product-detail-grid {
                grid-template-columns: 1fr;
                gap: 1.5rem;
            }
            .product-detail-image-col {
                position: static;
            }
            .product-image-box {
                max-height: 280px;
            }
            .product-detail-name {
                font-size: 1.5rem;
            }
            .product-detail-price {
                font-size: 1.75rem;
            }
            .related-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            .product-detail-section,
            .related-section {
                padding-left: 1rem;
                padding-right: 1rem;
            }
        }
    </style>
</head>
<body>

    @include('partials.navbar')
    <main id="tm-main-content" tabindex="-1">

    {{-- ===== BREADCRUMB ===== --}}
    <div class="breadcrumb-wrap">
        <nav class="breadcrumb" aria-label="breadcrumb">
            <a href="/">
                <i class="fa-solid fa-house" style="font-size:11px;"></i>
                Beranda
            </a>
            <span class="breadcrumb-sep">/</span>
            <a href="/?kategori={{ urlencode($product->category) }}">
                {{ $product->category }}
            </a>
            <span class="breadcrumb-sep">/</span>
            <span class="breadcrumb-current">{{ $product->name }}</span>
        </nav>
    </div>

    {{-- ===== TOAST SUCCESS ===== --}}
    @if(session('success'))
        <div class="site-toast site-toast-success" id="toastMsg">
            <span>✅ {{ session('success') }}</span>
            <span style="cursor:pointer; opacity:.7; margin-left:8px;"
                  onclick="this.parentElement.remove()">✕</span>
        </div>
        <script>
            setTimeout(() => {
                const el = document.getElementById('toastMsg');
                if (el) el.remove();
            }, 5000);
        </script>
    @endif

    {{-- ===== TOAST ERROR ===== --}}
    @if(session('error'))
        <div class="site-toast site-toast-error" id="toastErrorMsg" role="alert">
            <span>⚠️ {{ session('error') }}</span>
            <span style="cursor:pointer; opacity:.7; margin-left:8px;"
                  onclick="this.parentElement.remove()">✕</span>
        </div>
        <script>
            setTimeout(() => {
                const el = document.getElementById('toastErrorMsg');
                if (el) el.remove();
            }, 5000);
        </script>
    @endif

    {{-- ===== PRODUCT DETAIL ===== --}}
    <div class="product-detail-section">
        <div class="product-detail-grid">

            {{-- LEFT: IMAGE --}}
            <div class="product-detail-image-col">
                <div class="product-image-box">
                    @if($product->image)
                        <img src="{{ asset($product->image) }}" alt="{{ $product->name }}">
                    @else
                        <span class="product-image-emoji">
                            {{ $product->icon ?? '🌱' }}
                        </span>
                    @endif

                    @if($stock === 0)
                        <span class="stock-overlay">Stok Habis</span>
                    @elseif(!$isAvailable)
                        <span class="stock-overlay">Tidak Tersedia</span>
                    @endif
                </div>
            </div>

            {{-- RIGHT: PRODUCT INFO --}}
            <div class="product-detail-info">

                {{-- Category Badge --}}
                <div>
                    <span class="product-detail-category-badge">
                        <i class="fa-solid fa-tag" style="font-size:10px;"></i>
                        {{ $product->category }}
                    </span>
                </div>

                {{-- Product Name --}}
                <h1 class="product-detail-name">{{ $product->name }}</h1>

                {{-- Rating Summary --}}
                <div style="display:flex; align-items:center; gap:8px; font-size:0.95rem; margin-top:-4px;">
                    <div style="display:flex; gap:2px;">
                        @for($i = 1; $i <= 5; $i++)
                            <i class="fa-solid fa-star" style="color: {{ ($product->total_reviews > 0 && $i <= round($product->avg_rating)) ? '#eab308' : '#cbd5e1' }}; font-size:0.9rem;"></i>
                        @endfor
                    </div>
                    @if($product->total_reviews > 0)
                        <span style="font-weight:800; color:#1e293b;">{{ number_format($product->avg_rating, 1) }}</span>
                        <span style="color:#64748b; font-size:0.85rem;">({{ $product->total_reviews }} Ulasan Pembeli)</span>
                    @else
                        <span style="color:#64748b; font-size:0.85rem;">Belum ada ulasan</span>
                    @endif
                </div>

                {{-- Price --}}
                <div class="product-detail-price-block">
                    <span class="product-detail-price">
                        Rp{{ number_format($product->price, 0, ',', '.') }}
                    </span>
                    <span class="product-detail-unit">
                        / {{ $product->unit ?? 'pcs' }}
                    </span>
                </div>

                {{-- Stock and Location --}}
                <div class="product-meta-row">
                    <div class="product-meta-chip">
                        <i class="fa-solid fa-boxes-stacking"></i>

                        @if($stock > 10)
                            <span class="stock-badge-ok">
                                Stok: {{ $stock }} {{ $product->unit ?? 'pcs' }}
                            </span>
                        @elseif($stock > 0)
                            <span class="stock-badge-low">
                                Stok Terbatas: {{ $stock }}
                                {{ $product->unit ?? 'pcs' }}
                            </span>
                        @else
                            <span style="color:#ef4444; font-weight:700;">
                                Stok Habis
                            </span>
                        @endif
                    </div>

                    @if($product->location)
                        <div class="product-meta-chip">
                            <i class="fa-solid fa-location-dot"
                               style="color:#ef4444;"></i>
                            {{ $product->location }}
                        </div>
                    @endif

                    <div class="product-meta-chip">
                        <i class="fa-solid {{ $canAddToCart ? 'fa-circle-check' : 'fa-circle-xmark' }}"
                           style="color:{{ $canAddToCart ? '#16a34a' : '#dc2626' }};"></i>
                        {{ $stock === 0 ? 'Stok Habis' : ($isAvailable ? 'Tersedia' : 'Tidak Tersedia') }}
                    </div>
                </div>

                <hr class="product-detail-divider">

                {{-- Description --}}
                <div>
                    <p class="product-detail-desc-label">Deskripsi Produk</p>
                    <p class="product-detail-desc">
                        {{ $product->description ?? 'Produk pertanian berkualitas dari mitra terpercaya TaniMart.' }}
                    </p>
                </div>

                <hr class="product-detail-divider">

                {{-- Seller Card --}}
                <div class="seller-card" style="justify-content:space-between; flex-wrap:wrap;">
                    <div style="display:flex; align-items:center; gap:14px;">
                        <div class="seller-avatar">
                            {{ strtoupper(substr($product->user->name ?? 'T', 0, 1)) }}
                        </div>
                        <div class="seller-info">
                            <strong>
                                {{ $product->user->name ?? 'Mitra TaniMart' }}
                            </strong>
                            <small>
                                <i class="fa-solid fa-store"
                                   style="margin-right:4px;"></i>
                                Penjual Produk
                            </small>
                        </div>
                    </div>
                    @if($product->user)
                        <a href="{{ route('toko.show', $product->user->id) }}"
                           style="font-size:0.82rem; padding:7px 14px; font-weight:700; text-decoration:none; border:1.5px solid #a3d9b4; color:#166534; background:#e8f5ed; border-radius:10px; white-space:nowrap;">
                            <i class="fa-solid fa-store"></i> Kunjungi Toko
                        </a>
                    @endif
                </div>

                {{-- Action Buttons --}}
                <div class="product-actions">
                    <form action="{{ url('/keranjang/tambah/' . $product->id) }}"
                          method="POST"
                          style="flex:1; margin:0;">
                        @csrf

                        <button type="submit"
                                class="btn-add-cart"
                                style="width:100%;"
                                @disabled(!$canAddToCart)>
                            <i class="fa-solid {{ $canAddToCart ? 'fa-cart-plus' : 'fa-ban' }}"></i>

                            {{ $stock === 0 ? 'Stok Habis' : ($isAvailable ? 'Tambah ke Keranjang' : 'Tidak Tersedia') }}
                        </button>
                    </form>

                    @auth
                        @if($product->user_id && auth()->id() !== $product->user_id)
                            <a href="{{ route('chat.index', ['user_id' => $product->user_id, 'product_id' => $product->id]) }}"
                               class="btn-chat-penjual">
                                <i class="fa-solid fa-comment-dots"></i>
                                Chat Penjual
                            </a>
                        @endif
                    @else
                        <a href="{{ route('chat.index', ['user_id' => $product->user_id ?? 0, 'product_id' => $product->id]) }}"
                           class="btn-chat-penjual">
                            <i class="fa-solid fa-comment-dots"></i>
                            Chat Penjual
                        </a>
                    @endauth
                </div>
            </div>
        </div>
    </div>

    {{-- ===== REVIEWS SECTION ===== --}}
    <div class="related-section" style="padding-top: 1.5rem; padding-bottom: 1.5rem;">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:1.25rem; flex-wrap:wrap; gap:1rem;">
            <div>
                <h2 class="related-title" style="margin:0 0 4px;">
                    <i class="fa-solid fa-star" style="color:#eab308;"></i> Penilaian &amp; Ulasan Pembeli
                </h2>
                <span style="font-size:0.9rem; color:#64748b;">Ulasan terverifikasi dari pembeli produk ini</span>
            </div>
            @if($product->total_reviews > 0)
                <div style="display:flex; align-items:center; gap:10px; background:#fefce8; border:1px solid #fef08a; padding:8px 18px; border-radius:14px;">
                    <span style="font-size:1.75rem; font-weight:800; color:#854d0e;">{{ number_format($product->avg_rating, 1) }}</span>
                    <div>
                        <div style="color:#eab308; font-size:0.95rem;">
                            @for($i = 1; $i <= 5; $i++)
                                <i class="fa-solid fa-star" style="color: {{ $i <= round($product->avg_rating) ? '#eab308' : '#cbd5e1' }};"></i>
                            @endfor
                        </div>
                        <small style="color:#a16207; font-weight:600;">{{ $product->total_reviews }} Ulasan</small>
                    </div>
                </div>
            @endif
        </div>

        @if($product->reviews->count() > 0)
            <div style="display:grid; gap:1rem;">
                @foreach($product->reviews as $rev)
                    @php
                        $reviewerName = $rev->order && $rev->order->user
                            ? $rev->order->user->name
                            : ($rev->order ? $rev->order->customer_name : 'Pembeli TaniMart');
                    @endphp
                    <div style="background:#ffffff; border:1px solid var(--border); border-radius:16px; padding:1.25rem; box-shadow:0 2px 10px rgba(0,0,0,0.02);">
                        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:6px; gap:8px;">
                            <div style="display:flex; align-items:center; gap:10px;">
                                <div style="width:36px; height:36px; border-radius:50%; background:#e8f5ed; color:#166534; display:flex; align-items:center; justify-content:center; font-weight:700; font-size:0.9rem;">
                                    {{ strtoupper(substr($reviewerName, 0, 1)) }}
                                </div>
                                <div>
                                    <strong style="font-size:0.92rem; color:#1e293b; display:block;">{{ $reviewerName }}</strong>
                                    <div style="color:#eab308; font-size:0.78rem;">
                                        @for($i = 1; $i <= 5; $i++)
                                            <i class="fa-solid fa-star" style="color: {{ $i <= $rev->rating ? '#eab308' : '#cbd5e1' }};"></i>
                                        @endfor
                                    </div>
                                </div>
                            </div>
                            <span style="font-size:0.78rem; color:#94a3b8;">
                                {{ $rev->reviewed_at ? $rev->reviewed_at->format('d M Y, H:i') : '' }}
                            </span>
                        </div>
                        @if($rev->review)
                            <p style="margin:8px 0 0; font-size:0.92rem; color:#334155; line-height:1.6; padding-left:46px;">
                                {{ $rev->review }}
                            </p>
                        @endif
                    </div>
                @endforeach
            </div>
        @else
            <div style="text-align:center; padding:2rem 1rem; background:#ffffff; border-radius:16px; border:1.5px dashed var(--border); color:#64748b;">
                <span style="font-size:1.8rem; display:block; margin-bottom:6px;">⭐</span>
                <p style="margin:0 0 4px; font-size:1rem; font-weight:700; color:#26392d;">Belum ada ulasan untuk produk ini.</p>
                <small style="color:#758176;">Beli produk ini dan jadilah yang pertama memberikan penilaian!</small>
            </div>
        @endif
    </div>

    {{-- ===== RELATED PRODUCTS ===== --}}
    @if($related->count() > 0)
        <div class="related-section">
            <h2 class="related-title">Produk Terkait</h2>

            <div class="related-grid">
                @foreach($related as $rel)
                    <a href="{{ route('products.show', $rel->slug) }}"
                       class="related-card">

                        <div class="related-card-img">
                            @if($rel->image)
                                <img src="{{ asset($rel->image) }}"
                                     alt="{{ $rel->name }}">
                            @else
                                {{ $rel->icon ?? '🌱' }}
                            @endif

                            @if((int) ($rel->stock ?? 0) <= 0)
                                <span class="related-stock-label">
                                    Stok Habis
                                </span>
                            @elseif(($rel->status ?? 'tersedia') !== 'tersedia')
                                <span class="related-stock-label">
                                    Tidak Tersedia
                                </span>
                            @endif
                        </div>

                        <div class="related-card-body">
                            <p class="related-card-name">{{ $rel->name }}</p>

                            <p class="related-card-price">
                                Rp{{ number_format($rel->price, 0, ',', '.') }}

                                <span class="related-card-unit">
                                    / {{ $rel->unit ?? 'pcs' }}
                                </span>
                            </p>
                        </div>
                    </a>
                @endforeach
            </div>
        </div>
    @endif

    {{-- ===== FOOTER ===== --}}
    </main>
    @include('partials.footer')

</body>
</html>
