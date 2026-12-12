@include('partials.interactions')
@php
    $cartTotalQty = 0;
    $unreadChatCount = 0;
    $buyerActiveOrderCount = 0;
    $sellerActionCount = 0;
    $isSellerUser = false;

    if (auth()->check()) {
        $uid = auth()->id();
        $cartTotalQty = (int) \App\Models\CartItem::where('user_id', $uid)->sum('quantity');
        $unreadChatCount = (int) auth()->user()->unreadMessagesCount();
        $buyerActiveOrderCount = (int) \App\Models\Order::where('user_id', $uid)
            ->whereIn('status', ['belum_bayar', 'pending', 'dikirim'])
            ->count();
        $isSellerUser = auth()->user()->isSeller() || auth()->user()->products()->exists() || auth()->user()->sellerOrderItems()->exists();
        if ($isSellerUser) {
            $sellerActionCount = (int) \App\Models\Order::whereHas('items', fn ($q) => $q->where('seller_id', $uid))
                ->whereIn('status', ['dikemas', 'diproses'])
                ->count();
        }
    }

    // Filter navbar mengikuti pilihan aktif hanya di beranda.
    $navIsHome = request()->path() === '/';

    $navQuery = $navIsHome && is_string(request()->query('q', ''))
        ? trim(request()->query('q', ''))
        : '';

    $navCategory = $navIsHome && is_string(request()->query('kategori', ''))
        ? trim(request()->query('kategori', ''))
        : '';

    $navStockRaw = $navIsHome ? request()->query('stok', '') : '';

    $navStock = is_string($navStockRaw) &&
        in_array($navStockRaw, ['tersedia', 'habis'], true)
            ? $navStockRaw
            : '';

    $navSortRaw = $navIsHome
        ? request()->query('sort', 'terbaru')
        : 'terbaru';

    $navSort = is_string($navSortRaw) &&
        in_array($navSortRaw, ['terbaru', 'termurah', 'termahal'], true)
            ? $navSortRaw
            : 'terbaru';

    $navHasFilter = $navQuery !== '' ||
        $navCategory !== '' ||
        $navStock !== '' ||
        $navSort !== 'terbaru';
@endphp

<style>
    /* ==========================================================================
       UNIFIED GLOBAL NAVBAR - TANIMART (100% Konsisten di Semua Halaman)
       ========================================================================== */
    header.tm-navbar-wrapper,
    header.tm-navbar-wrapper * {
        box-sizing: border-box;
    }

    header.tm-navbar-wrapper {
        position: sticky !important;
        top: 0 !important;
        z-index: 1050 !important;
        width: 100% !important;
        background: rgba(239, 253, 241, 0.96) !important;
        backdrop-filter: blur(14px) !important;
        -webkit-backdrop-filter: blur(14px) !important;
        border-bottom: 1px solid #d9ebdf !important;
        box-shadow: 0 4px 20px rgba(4, 68, 44, 0.05) !important;
        font-family: 'Plus Jakarta Sans', 'Segoe UI', Arial, sans-serif !important;
    }

    header.tm-navbar-wrapper .tm-navbar {
        width: 100% !important;
        max-width: 1460px !important;
        min-height: 70px !important;
        margin: 0 auto !important;
        padding: 10px 24px !important;
        display: flex !important;
        flex-wrap: nowrap !important;
        align-items: center !important;
        justify-content: space-between !important;
        gap: 16px !important;
    }

    /* Brand / Logo */
    header.tm-navbar-wrapper .tm-navbar-brand {
        display: inline-flex !important;
        align-items: center !important;
        gap: 8px !important;
        flex-shrink: 0 !important;
        text-decoration: none !important;
        font-size: 21px !important;
        font-weight: 800 !important;
        line-height: 1 !important;
        letter-spacing: -0.5px !important;
        color: #04442c !important;
        transition: transform 0.2s ease;
    }

    header.tm-navbar-wrapper .tm-navbar-brand:hover {
        transform: scale(1.02);
    }

    header.tm-navbar-wrapper .tm-brand-icon {
        font-size: 23px !important;
        display: inline-flex !important;
    }

    header.tm-navbar-wrapper .tm-brand-name {
        color: #04442c !important;
        font-weight: 800 !important;
        white-space: nowrap !important;
    }

    header.tm-navbar-wrapper .tm-brand-name span {
        color: #2d6a4f !important;
        font-weight: 700 !important;
    }

    /* Collapse container */
    header.tm-navbar-wrapper .tm-navbar-collapse {
        display: flex !important;
        align-items: center !important;
        justify-content: flex-end !important;
        flex: 1 1 auto !important;
        min-width: 0 !important;
        gap: 12px !important;
    }

    header.tm-navbar-wrapper .tm-nav-main {
        display: flex !important;
        flex-wrap: nowrap !important;
        align-items: center !important;
        gap: 4px !important;
        min-width: 0 !important;
        margin-right: auto !important;
        padding-left: 12px !important;
    }

    /* Nav Links */
    header.tm-navbar-wrapper .tm-nav-main .tm-nav-link {
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        flex-shrink: 0 !important;
        gap: 6px !important;
        min-height: 36px !important;
        padding: 7px 11px !important;
        border-radius: 10px !important;
        color: #365446 !important;
        font-size: 13px !important;
        font-weight: 600 !important;
        line-height: 1.2 !important;
        white-space: nowrap !important;
        text-decoration: none !important;
        background: transparent !important;
        border: 1px solid transparent !important;
        box-shadow: none !important;
        transition: background 0.18s ease, color 0.18s ease !important;
    }

    header.tm-navbar-wrapper .tm-nav-main .tm-nav-link:not(.tm-nav-sell) > i {
        font-size: 12px !important;
        opacity: 0.78;
    }

    header.tm-navbar-wrapper .tm-nav-main .tm-nav-link:hover {
        background: #dff1e5 !important;
        color: #04442c !important;
    }

    header.tm-navbar-wrapper .tm-nav-main .tm-nav-link.active {
        background: #d7efe0 !important;
        color: #04442c !important;
        font-weight: 800 !important;
    }

    /* Badge kecil di Pesanan Saya / Pesanan Masuk */
    header.tm-navbar-wrapper .tm-nav-mini-badge {
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        min-width: 18px !important;
        height: 18px !important;
        padding: 0 5px !important;
        border-radius: 999px !important;
        background: #ea580c !important;
        color: #ffffff !important;
        font-size: 10px !important;
        font-weight: 800 !important;
        line-height: 1 !important;
    }

    /* Tanya AI Link */
    header.tm-navbar-wrapper .tm-nav-main .tm-nav-ai {
        background: transparent !important;
        border: 1px solid transparent !important;
        color: #365446 !important;
        font-weight: 700 !important;
    }

    header.tm-navbar-wrapper .tm-nav-main .tm-nav-ai.active,
    header.tm-navbar-wrapper .tm-nav-main .tm-nav-ai:hover {
        background: #dff1e5 !important;
        color: #04442c !important;
    }

    header.tm-navbar-wrapper .tm-nav-ai .ai-sparkle {
        display: none !important;
    }

    header.tm-navbar-wrapper .tm-nav-ai .ai-badge-chip {
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        min-width: 26px !important;
        min-height: 19px !important;
        margin-left: 2px !important;
        padding: 2px 7px !important;
        background: #ffdfad !important;
        color: #77501b !important;
        border-radius: 999px !important;
        font-size: 0 !important;
        box-shadow: none !important;
    }

    header.tm-navbar-wrapper .tm-nav-ai .ai-badge-chip::after {
        content: "AI";
        font-size: 10px !important;
        font-weight: 800 !important;
        letter-spacing: 0.4px;
    }

    /* Jual Produk Pill */
    header.tm-navbar-wrapper .tm-nav-main .tm-nav-sell {
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        gap: 6px !important;
        min-height: 38px !important;
        padding: 8px 15px !important;
        margin-left: 6px !important;
        background: #04442c !important;
        border: 1px solid #04442c !important;
        border-radius: 999px !important;
        color: #ffffff !important;
        font-size: 12.5px !important;
        font-weight: 800 !important;
        white-space: nowrap !important;
    }

    header.tm-navbar-wrapper .tm-nav-main .tm-nav-sell i {
        color: #ffffff !important;
        font-size: 12px !important;
    }

    header.tm-navbar-wrapper .tm-nav-main .tm-nav-sell:hover,
    header.tm-navbar-wrapper .tm-nav-main .tm-nav-sell.active {
        background: #096346 !important;
        border-color: #096346 !important;
        color: #ffffff !important;
    }

    /* Right Actions Cluster */
    header.tm-navbar-wrapper .tm-nav-actions {
        display: flex !important;
        flex-direction: row !important;
        flex-wrap: nowrap !important;
        align-items: center !important;
        flex-shrink: 0 !important;
        gap: 8px !important;
        padding: 0 !important;
        border: 0 !important;
    }

    /* Circular Search Button */
    header.tm-navbar-wrapper .tm-search-open {
        flex: 0 0 40px !important;
        width: 40px !important;
        min-width: 40px !important;
        max-width: 40px !important;
        height: 40px !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        border: 1px solid #d5e6da !important;
        border-radius: 50% !important;
        background: #ffffff !important;
        color: #24583b !important;
        cursor: pointer;
        font-size: 15px !important;
        position: relative !important;
        padding: 0 !important;
        transition: background 0.18s ease, border-color 0.18s ease !important;
    }

    header.tm-navbar-wrapper .tm-search-open:hover,
    header.tm-navbar-wrapper .tm-search-open:focus-visible {
        background: #dff1e5 !important;
        border-color: #78b88c !important;
        outline: none;
    }

    header.tm-navbar-wrapper .tm-search-open.has-query::after {
        content: '';
        position: absolute;
        right: 5px;
        top: 5px;
        height: 7px;
        width: 7px;
        border-radius: 50%;
        background: #16a34a;
    }

    /* Circular Cart & Chat Icon Buttons */
    header.tm-navbar-wrapper .tm-nav-actions .tm-nav-cart {
        width: 40px !important;
        height: 40px !important;
        min-width: 40px !important;
        padding: 0 !important;
        gap: 0 !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        background: #ffffff !important;
        border: 1px solid #d5e6da !important;
        border-radius: 50% !important;
        box-shadow: none !important;
        color: #24583b !important;
        position: relative !important;
        text-decoration: none !important;
        transition: background 0.18s ease, border-color 0.18s ease !important;
    }

    header.tm-navbar-wrapper .tm-nav-actions .tm-nav-cart:hover,
    header.tm-navbar-wrapper .tm-nav-actions .tm-nav-cart.active {
        background: #dff1e5 !important;
        border-color: #78b88c !important;
    }

    header.tm-navbar-wrapper .tm-nav-cart > i {
        font-size: 16px !important;
        color: #24583b !important;
    }

    header.tm-navbar-wrapper .tm-nav-cart .cart-label {
        display: none !important;
    }

    header.tm-navbar-wrapper .tm-cart-badge {
        position: absolute !important;
        top: -4px !important;
        right: -4px !important;
        min-width: 18px !important;
        height: 18px !important;
        padding: 0 5px !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        border-radius: 999px !important;
        background: #b88724 !important;
        color: #ffffff !important;
        font-size: 10px !important;
        font-weight: 800 !important;
        line-height: 1 !important;
        border: 2px solid #effdf1 !important;
    }

    /* Admin Pill */
    header.tm-navbar-wrapper .tm-admin-pill {
        display: inline-flex !important;
        align-items: center !important;
        gap: 5px !important;
        padding: 6px 12px !important;
        border-radius: 999px !important;
        background: #e0f2fe !important;
        color: #0369a1 !important;
        border: 1px solid #bae6fd !important;
        font-size: 12px !important;
        font-weight: 800 !important;
        text-decoration: none !important;
        white-space: nowrap !important;
    }

    header.tm-navbar-wrapper .tm-admin-pill:hover,
    header.tm-navbar-wrapper .tm-admin-pill.active {
        background: #bae6fd !important;
        color: #075985 !important;
    }

    /* Account Capsule */
    header.tm-navbar-wrapper .tm-account-capsule {
        display: inline-flex !important;
        flex-shrink: 0 !important;
        align-items: center !important;
        padding: 2px 6px 2px 3px !important;
        gap: 0 !important;
        border: 1px solid #d5e6da !important;
        border-radius: 999px !important;
        background: #ffffff !important;
        box-shadow: 0 2px 8px rgba(4, 68, 44, 0.05) !important;
    }

    header.tm-navbar-wrapper .tm-user-dropdown {
        position: relative !important;
    }

    header.tm-navbar-wrapper .tm-user-trigger {
        display: inline-flex !important;
        align-items: center !important;
        gap: 7px !important;
        height: 36px !important;
        padding: 2px 6px 2px 2px !important;
        border: 0 !important;
        border-radius: 999px !important;
        background: transparent !important;
        cursor: pointer !important;
    }

    header.tm-navbar-wrapper .tm-avatar-circle {
        width: 30px !important;
        height: 30px !important;
        flex-shrink: 0 !important;
        border-radius: 50% !important;
        background: #04442c !important;
        color: #ffffff !important;
        display: flex !important;
        align-items: center !important;
        justify-content: center !important;
        font-size: 12px !important;
        font-weight: 800 !important;
    }

    header.tm-navbar-wrapper .tm-user-name {
        max-width: 96px !important;
        font-size: 12.5px !important;
        color: #1e3a29 !important;
        font-weight: 700 !important;
        overflow: hidden !important;
        text-overflow: ellipsis !important;
        white-space: nowrap !important;
    }

    header.tm-navbar-wrapper .tm-chevron {
        font-size: 10px !important;
        color: #64748b !important;
    }

    header.tm-navbar-wrapper .tm-account-capsule > .tm-capsule-sep,
    header.tm-navbar-wrapper .tm-account-capsule > form {
        display: none !important;
    }

    header.tm-navbar-wrapper .tm-dropdown-menu {
        z-index: 1200 !important;
    }

    /* Guest Login & Register Buttons */
    header.tm-navbar-wrapper .tm-btn-login {
        display: inline-flex !important;
        align-items: center !important;
        gap: 6px !important;
        padding: 8px 14px !important;
        border-radius: 999px !important;
        border: 1px solid #b9d9c3 !important;
        background: #ffffff !important;
        color: #04442c !important;
        font-size: 13px !important;
        font-weight: 700 !important;
        text-decoration: none !important;
        white-space: nowrap !important;
    }

    header.tm-navbar-wrapper .tm-btn-login:hover {
        background: #dff1e5 !important;
    }

    header.tm-navbar-wrapper .tm-btn-register {
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        padding: 8px 16px !important;
        border-radius: 999px !important;
        background: #04442c !important;
        color: #ffffff !important;
        font-size: 13px !important;
        font-weight: 800 !important;
        text-decoration: none !important;
        white-space: nowrap !important;
    }

    header.tm-navbar-wrapper .tm-btn-register:hover {
        background: #096346 !important;
    }

    /* Mobile Toggle */
    header.tm-navbar-wrapper .tm-mobile-toggle {
        display: none !important;
        flex-direction: column;
        justify-content: space-around;
        width: 34px !important;
        height: 34px !important;
        background: transparent;
        border: 0;
        cursor: pointer;
        padding: 5px;
        border-radius: 8px;
    }

    header.tm-navbar-wrapper .tm-mobile-toggle .toggle-bar {
        width: 100%;
        height: 2.5px;
        background: #04442c;
        border-radius: 2px;
    }

    /* Responsive Breakpoint */
    @media (max-width: 1240px) {
        header.tm-navbar-wrapper .tm-navbar {
            max-width: 100% !important;
            padding: 10px 18px !important;
            min-height: 64px !important;
        }

        header.tm-navbar-wrapper .tm-mobile-toggle {
            display: flex !important;
            margin-left: auto !important;
        }

        header.tm-navbar-wrapper .tm-navbar-collapse {
            display: none !important;
            position: absolute !important;
            top: 100% !important;
            left: 0 !important;
            right: 0 !important;
            padding: 18px 20px !important;
            max-height: calc(100vh - 64px) !important;
            overflow-y: auto !important;
            flex-direction: column !important;
            align-items: stretch !important;
            gap: 14px !important;
            background: #effdf1 !important;
            border-bottom: 1px solid #d9ebdf !important;
            box-shadow: 0 15px 28px rgba(4, 68, 44, 0.12) !important;
        }

        header.tm-navbar-wrapper .tm-navbar-collapse.show {
            display: flex !important;
        }

        header.tm-navbar-wrapper .tm-nav-main {
            flex-direction: column !important;
            align-items: stretch !important;
            gap: 4px !important;
            padding-left: 0 !important;
            margin-right: 0 !important;
        }

        header.tm-navbar-wrapper .tm-nav-main .tm-nav-link {
            justify-content: flex-start !important;
            padding: 11px 12px !important;
            font-size: 13.5px !important;
        }

        header.tm-navbar-wrapper .tm-nav-main .tm-nav-sell {
            margin: 6px 0 0 !important;
            width: fit-content !important;
        }

        header.tm-navbar-wrapper .tm-nav-actions {
            flex-wrap: wrap !important;
            justify-content: flex-start !important;
            gap: 10px !important;
            padding-top: 12px !important;
            border-top: 1px solid #d9ebdf !important;
        }

        header.tm-navbar-wrapper .tm-nav-actions .tm-nav-cart {
            width: auto !important;
            padding: 0 14px !important;
            gap: 7px !important;
            border-radius: 999px !important;
        }

        header.tm-navbar-wrapper .tm-nav-cart .cart-label {
            display: inline !important;
            font-size: 12.5px !important;
            font-weight: 700 !important;
        }
    }

    /* Popup Search Overlay */
    .tm-search-backdrop {
        position: fixed;
        inset: 0;
        z-index: 99980;
        background: rgba(15, 23, 42, 0.22);
        cursor: default;
    }

    .tm-search-overlay {
        position: fixed;
        top: 105px;
        left: 50%;
        transform: translateX(-50%);
        z-index: 99981;
        width: min(640px, calc(100vw - 24px));
        max-height: calc(100dvh - 125px);
        overflow-y: auto;
        background: #fff;
        border: 1px solid #dce8df;
        border-radius: 18px;
        padding: 16px;
        box-shadow: 0 20px 65px rgba(15, 23, 42, .22);
        box-sizing: border-box;
    }

    .tm-search-backdrop[hidden],
    .tm-search-overlay[hidden],
    .tm-search-suggestions[hidden],
    .tm-search-clear[hidden] {
        display: none !important;
    }

    .tm-search-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        margin-bottom: 12px;
        color: #1e3a29;
        font-size: 15px;
    }

    .tm-search-close {
        width: 34px;
        height: 34px;
        flex-shrink: 0;
        border: 0;
        border-radius: 9px;
        background: #f1f5f9;
        color: #475569;
        cursor: pointer;
    }

    .tm-search-close:hover {
        background: #e2e8f0;
    }

    .tm-search-overlay-form {
        display: flex;
        align-items: center;
        gap: 8px;
        border: 1.5px solid #a7d1b4;
        border-radius: 12px;
        padding: 7px 8px 7px 12px;
        background: #fff;
    }

    .tm-search-overlay-form > .tm-search-leading {
        color: #34754a;
    }

    .tm-search-overlay-input {
        display: block !important;
        flex: 1 1 auto !important;
        min-width: 0 !important;
        width: 100% !important;
        max-width: none !important;
        padding: 8px 2px !important;
        border: 0 !important;
        outline: none !important;
        box-shadow: none !important;
        background: transparent !important;
        color: #1e293b !important;
        font: inherit;
        font-size: 15px !important;
    }

    .tm-search-clear {
        flex-shrink: 0;
        border: 0;
        background: #f1f5f9;
        color: #64748b;
        cursor: pointer;
        width: 26px;
        height: 26px;
        border-radius: 50%;
    }

    .tm-search-submit {
        flex-shrink: 0;
        padding: 10px 14px;
        border: 0;
        border-radius: 9px;
        background: #34754a;
        color: #fff;
        cursor: pointer;
        font-size: 13px;
        font-weight: 700;
        white-space: nowrap;
    }

    .tm-search-submit:hover {
        background: #24583b;
    }

    .tm-search-help {
        font-size: 12px;
        color: #64748b;
        margin: 11px 2px 0;
    }

    .tm-search-suggestions {
        margin-top: 11px;
        border-top: 1px solid #f1f5f9;
        padding-top: 7px;
    }

    .tm-search-result-label {
        font-size: 11px;
        font-weight: 700;
        color: #64748b;
        padding: 5px 7px 8px;
    }

    .tm-search-result {
        display: flex;
        align-items: center;
        gap: 11px;
        padding: 9px 8px;
        border-radius: 10px;
        text-decoration: none;
        color: #1e293b;
    }

    .tm-search-result:hover,
    .tm-search-result.is-active {
        background: #f0fdf4;
    }

    .tm-search-thumb {
        width: 46px;
        height: 46px;
        flex-shrink: 0;
        background: #f0fdf4;
        border-radius: 9px;
        display: flex;
        align-items: center;
        justify-content: center;
        overflow: hidden;
        font-size: 24px;
    }

    .tm-search-thumb img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .tm-search-result-text {
        display: flex;
        flex: 1;
        min-width: 0;
        flex-direction: column;
        gap: 3px;
    }

    .tm-search-result-name {
        font-size: 13px;
        font-weight: 700;
        overflow: hidden;
        white-space: nowrap;
        text-overflow: ellipsis;
    }

    .tm-search-result-detail {
        font-size: 11px;
        color: #64748b;
    }

    .tm-search-result-stock {
        font-size: 11px;
        color: #15803d;
        font-weight: 700;
    }

    .tm-search-result-stock.empty {
        color: #b91c1c;
    }

    .tm-search-see-all {
        display: block;
        border-radius: 9px;
        padding: 11px;
        margin-top: 6px;
        background: #ecfdf3;
        color: #166534;
        font-weight: 700;
        font-size: 12px;
        text-align: center;
        text-decoration: none;
    }

    .tm-search-see-all:hover {
        background: #dcfce7;
    }

    .tm-search-empty {
        padding: 14px 9px;
        color: #64748b;
        font-size: 13px;
    }

    @media (max-width: 640px) {
        .tm-search-overlay {
            padding: 12px;
            border-radius: 14px;
        }

        .tm-search-submit {
            padding: 10px 11px;
        }
    }
</style>

<header class="tm-navbar-wrapper">
    <nav class="tm-navbar" aria-label="Navigasi utama TaniMart">

        <!-- Logo & Brand -->
        <a href="/" class="tm-navbar-brand">
            <span class="tm-brand-icon">🌱</span>
            <span class="tm-brand-name">
                Tani<span>Mart</span>
            </span>
        </a>

        <!-- Mobile Toggle -->
        <button
            class="tm-mobile-toggle"
            type="button"
            aria-label="Buka navigasi"
            aria-controls="tmNavbarMenu"
            aria-expanded="false"
            onclick="toggleMobileNav(event)"
        >
            <span class="toggle-bar"></span>
            <span class="toggle-bar"></span>
            <span class="toggle-bar"></span>
        </button>

        <div class="tm-navbar-collapse" id="tmNavbarMenu">

            <!-- Menu Utama -->
            <div class="tm-nav-main">

                <a
                    href="/"
                    class="tm-nav-link {{ $navIsHome && !$navHasFilter ? 'active' : '' }}"
                >
                    <i class="fa-solid fa-house"></i>
                    Beranda
                </a>

                <a
                    href="/#kategori"
                    class="tm-nav-link {{ $navIsHome && $navCategory !== '' ? 'active' : '' }}"
                >
                    <i class="fa-solid fa-shapes"></i>
                    Kategori
                </a>

                <a
                    href="/#produk"
                    class="tm-nav-link {{ ($navIsHome && $navHasFilter) || request()->is('produk/*', 'toko/*') ? 'active' : '' }}"
                >
                    <i class="fa-solid fa-basket-shopping"></i>
                    Produk Pasar
                </a>

                <a
                    href="/konsultasi"
                    class="tm-nav-link tm-nav-ai {{ request()->is('konsultasi*') ? 'active' : '' }}"
                >
                    <span class="ai-sparkle">✨</span>
                    Tanya AI
                    <span class="ai-badge-chip">Gemini</span>
                </a>

                @auth

                    <!-- Pesanan Saya -->
                    <a
                        href="{{ route('pesanan.saya') }}"
                        class="tm-nav-link {{ request()->is('pesanan-saya', 'riwayat-pesanan') ? 'active' : '' }}"
                        title="Pantau Pesanan Saya"
                    >
                        <i class="fa-solid fa-bag-shopping"></i>
                        Pesanan Saya
                        @if($buyerActiveOrderCount > 0)
                            <span class="tm-nav-mini-badge">{{ $buyerActiveOrderCount > 99 ? '99+' : $buyerActiveOrderCount }}</span>
                        @endif
                    </a>

                    <!-- Pesanan Masuk Seller -->
                    @if($isSellerUser)
                        <a
                            href="{{ route('pesanan.penjual') }}"
                            class="tm-nav-link {{ request()->is('pesanan-masuk*') ? 'active' : '' }}"
                            title="Kelola Pesanan Masuk Toko"
                        >
                            <i class="fa-solid fa-store"></i>
                            Pesanan Masuk
                            @if($sellerActionCount > 0)
                                <span class="tm-nav-mini-badge" style="background:#0284c7 !important;">{{ $sellerActionCount > 99 ? '99+' : $sellerActionCount }}</span>
                            @endif
                        </a>
                    @endif

                    <!-- Jual Produk -->
                    <a
                        href="{{ route(auth()->user()->canSell() ? 'products.create' : 'seller.verification.show') }}"
                        class="tm-nav-link tm-nav-sell {{ request()->is('jual-produk*', 'verifikasi-penjual') ? 'active' : '' }}"
                    >
                        <i class="fa-solid fa-circle-plus"></i>
                        {{ auth()->user()->canSell() ? 'Jual Produk' : 'Daftar Penjual' }}
                    </a>

                @endauth

            </div>

            <!-- Navbar Actions -->
            <div class="tm-nav-actions">

                <!-- Tombol Pencarian -->
                <button
                    id="tmSearchOpen"
                    type="button"
                    class="tm-search-open {{ $navQuery !== '' ? 'has-query' : '' }}"
                    aria-controls="tmSearchOverlay"
                    aria-expanded="false"
                    aria-label="Buka pencarian produk"
                    title="Cari produk"
                >
                    <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                </button>

                <!-- Keranjang -->
                <a
                    href="/keranjang"
                    class="tm-nav-cart {{ request()->is('keranjang*') || request()->is('checkout*') ? 'active' : '' }}"
                    title="Keranjang Belanja"
                >
                    <i class="fa-solid fa-cart-shopping"></i>
                    <span class="cart-label">Keranjang</span>

                    @if($cartTotalQty > 0)
                        <span class="tm-cart-badge">
                            {{ $cartTotalQty > 99 ? '99+' : $cartTotalQty }}
                        </span>
                    @endif
                </a>

                <!-- Chat -->
                @auth
                    <a
                        href="{{ route('chat.index') }}"
                        class="tm-nav-cart {{ request()->is('pesan*') || request()->is('chat*') ? 'active' : '' }}"
                        title="Obrolan Pesan"
                    >
                        <i class="fa-solid fa-comments"></i>
                        <span class="cart-label">Pesan</span>

                        @if($unreadChatCount > 0)
                            <span
                                class="tm-cart-badge"
                                style="background:#16a34a !important;"
                            >
                                {{ $unreadChatCount > 99 ? '99+' : $unreadChatCount }}
                            </span>
                        @endif
                    </a>

                    <!-- Admin -->
                    @if(auth()->user()->isAdmin())
                        <a
                            href="{{ route('admin.dashboard') }}"
                            class="tm-admin-pill {{ request()->is('admin*') ? 'active' : '' }}"
                            title="Dashboard Administrator"
                        >
                            <i class="fa-solid fa-shield-halved"></i>
                            <span>Admin</span>
                        </a>
                    @endif

                    <!-- Account Capsule -->
                    <div class="tm-account-capsule">

                        <div
                            class="tm-user-dropdown"
                            id="tmUserDropdownContainer"
                        >
                            <button
                                type="button"
                                class="tm-user-trigger"
                                id="tmUserTrigger"
                                onclick="toggleUserDropdown(event)"
                                aria-label="Menu Akun Saya"
                                aria-expanded="false"
                            >
                                <div class="tm-avatar-circle">
                                    {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                                </div>

                                <span class="tm-user-name">
                                    {{ Str::limit(auth()->user()->name, 11) }}
                                </span>

                                <i
                                    class="fa-solid fa-chevron-down tm-chevron"
                                    id="tmDropdownChevron"
                                ></i>
                            </button>

                            <!-- Account Dropdown -->
                            <div
                                class="tm-dropdown-menu"
                                id="tmDropdownMenu"
                            >
                                <div class="tm-dropdown-header">

                                    <div class="tm-dropdown-avatar">
                                        {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                                    </div>

                                    <div class="tm-dropdown-info">
                                        <strong>
                                            {{ auth()->user()->name }}
                                        </strong>

                                        <small>
                                            {{ auth()->user()->email }}
                                        </small>

        <a href="{{ route('notices.index') }}" class="tm-dropdown-item"><i class="fa-solid fa-bell" aria-hidden="true"></i><span>Notifikasi</span></a>
                                @if(auth()->user()->canSell())
<a href="{{ route('seller.wallet') }}" class="tm-dropdown-item"><i class="fa-solid fa-wallet" aria-hidden="true"></i><span>Saldo penjual</span></a>
                                @endif
                                @if(auth()->user()->isAdmin())
                                            <span class="tm-role-tag tm-role-admin">
                                                🛡️ Administrator
                                            </span>
                                        @elseif(auth()->user()->isSeller())
                                            <span class="tm-role-tag tm-role-user">Penjual terverifikasi</span>
                                        @else
                                            <span class="tm-role-tag tm-role-user">
                                                🌱 Petani / Pembeli
                                            </span>
                                        @endif
                                    </div>
                                </div>

                                <div class="tm-dropdown-divider"></div>

                                @if(auth()->user()->isAdmin())
                                    <a
                                        href="{{ route('admin.dashboard') }}"
                                        class="tm-dropdown-item tm-item-admin"
                                    >
                                        <i class="fa-solid fa-shield-halved"></i>
                                        <span>Dashboard Admin</span>
                                    </a>
                                @endif

                                <a
                                    href="{{ route('pesanan.saya') }}"
                                    class="tm-dropdown-item"
                                    style="color:#166534;font-weight:700;"
                                >
                                    <i class="fa-solid fa-bag-shopping" style="color:#34754a;"></i>
                                    <span>Pesanan Saya</span>
                                    @if($buyerActiveOrderCount > 0)
                                        <span class="tm-dropdown-badge">{{ $buyerActiveOrderCount }}</span>
                                    @endif
                                </a>

                                @if($isSellerUser)
                                    <a
                                        href="{{ route('pesanan.penjual') }}"
                                        class="tm-dropdown-item"
                                        style="color:#0369a1;font-weight:700;"
                                    >
                                        <i class="fa-solid fa-store" style="color:#0284c7;"></i>
                                        <span>Pesanan Masuk Toko</span>
                                        @if($sellerActionCount > 0)
                                            <span class="tm-dropdown-badge" style="background:#0284c7;">{{ $sellerActionCount }}</span>
                                        @endif
                                    </a>
                                @endif

                                <a
                                    href="{{ route('profil') }}"
                                    class="tm-dropdown-item"
                                >
                                    <i class="fa-solid fa-user-gear"></i>
                                    <span>Profil Saya</span>
                                </a>

                                <a
                                    href="{{ route('products.my') }}"
                                    class="tm-dropdown-item"
                                >
                                    <i class="fa-solid fa-box-archive"></i>
                                    <span>Kelola Produk Saya</span>
                                </a>

                                <a
                                    href="{{ route('chat.index') }}"
                                    class="tm-dropdown-item"
                                >
                                    <i class="fa-solid fa-comments"></i>
                                    <span>Obrolan &amp; Pesan</span>

                                    @if($unreadChatCount > 0)
                                        <span class="tm-dropdown-badge">
                                            {{ $unreadChatCount }}
                                        </span>
                                    @endif
                                </a>

                                <div class="tm-dropdown-divider"></div>

                                <form
                                    action="{{ route('logout') }}"
                                    method="POST"
                                    style="margin:0;"
                                >
                                    @csrf

                                    <button
                                        type="submit"
                                        class="tm-dropdown-logout-btn"
                                    >
                                        <i class="fa-solid fa-arrow-right-from-bracket"></i>
                                        <span>Keluar dari Akun</span>
                                    </button>
                                </form>

                            </div>
                        </div>

                        <div class="tm-capsule-sep"></div>

                        <form
                            action="{{ route('logout') }}"
                            method="POST"
                            style="margin:0;"
                        >
                            @csrf

                            <button
                                type="submit"
                                class="tm-capsule-logout"
                                title="Keluar dari akun"
                            >
                                <i class="fa-solid fa-arrow-right-from-bracket"></i>
                                <span class="tm-logout-label">Keluar</span>
                            </button>
                        </form>

                    </div>

                @else

                    <!-- Guest Login/Register -->
                    <a
                        href="{{ route('login') }}"
                        class="tm-btn-login"
                    >
                        <i class="fa-solid fa-right-to-bracket"></i>
                        Masuk
                    </a>

                    <a
                        href="{{ route('register') }}"
                        class="tm-btn-register"
                    >
                        Daftar Akun
                    </a>

                @endauth
            </div>
        </div>
    </nav>
</header>

<!-- SEARCH POPUP BERADA DI LUAR HEADER -->
<div
    id="tmSearchBackdrop"
    class="tm-search-backdrop"
    hidden
></div>

<section
    id="tmSearchOverlay"
    class="tm-search-overlay"
    role="dialog"
    aria-modal="true"
    aria-label="Pencarian produk TaniMart"
    hidden
>
    <div class="tm-search-head">
        <strong>
            <i
                class="fa-solid fa-magnifying-glass"
                style="color:#34754a;"
            ></i>
            Cari Produk TaniMart
        </strong>

        <button
            id="tmSearchClose"
            class="tm-search-close"
            type="button"
            aria-label="Tutup pencarian"
        >
            <i class="fa-solid fa-xmark"></i>
        </button>
    </div>

    <form
        id="tmSearchForm"
        class="tm-search-overlay-form"
        action="{{ url('/') }}#produk"
        method="GET"
        data-suggestions-url="{{ route('products.suggestions') }}"
        role="search"
    >
        <i
            class="fa-solid fa-magnifying-glass tm-search-leading"
            aria-hidden="true"
        ></i>

        <input
            id="tmSearchInput"
            class="tm-search-overlay-input"
            type="search"
            name="q"
            placeholder="Ketik nama bibit, pupuk, alat tani..."
            value="{{ $navQuery }}"
            maxlength="100"
            autocomplete="off"
            aria-label="Kata kunci pencarian produk"
            aria-controls="tmSearchResults"
            aria-expanded="false"
            aria-autocomplete="list"
        >

        <input type="hidden" name="kategori" value="{{ $navCategory }}">
        <input type="hidden" name="stok" value="{{ $navStock }}">
        <input type="hidden" name="sort" value="{{ $navSort }}">

        <button
            id="tmSearchClear"
            class="tm-search-clear"
            type="button"
            aria-label="Hapus kata kunci"
            title="Hapus kata kunci"
            {{ $navQuery === '' ? 'hidden' : '' }}
        >
            <i class="fa-solid fa-xmark"></i>
        </button>

        <button type="submit" class="tm-search-submit">
            Cari <i class="fa-solid fa-arrow-right"></i>
        </button>
    </form>

    <p class="tm-search-help">
        Ketik minimal 2 huruf untuk melihat saran produk.
        Tekan Enter untuk mencari semua hasil.
    </p>

    <div
        id="tmSearchResults"
        class="tm-search-suggestions"
        role="listbox"
        aria-label="Saran produk"
        hidden
    ></div>
</section>

<script>
    function toggleMobileNav(event) {
        event.stopPropagation();
        const menu = document.getElementById('tmNavbarMenu');
        if (!menu) return;
        const isOpen = menu.classList.toggle('show');
        event.currentTarget.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
    }

    function toggleUserDropdown(event) {
        event.stopPropagation();
        const menu = document.getElementById('tmDropdownMenu');
        const container = document.getElementById('tmUserDropdownContainer');
        const trigger = document.getElementById('tmUserTrigger');
        if (!menu) return;
        const opened = menu.classList.toggle('show');
        if (container) container.classList.toggle('active', opened);
        if (trigger) trigger.setAttribute('aria-expanded', opened ? 'true' : 'false');
    }

    document.addEventListener('click', function(event) {
        const container = document.getElementById('tmUserDropdownContainer');
        const dropdown = document.getElementById('tmDropdownMenu');
        if (dropdown && dropdown.classList.contains('show') && (!container || !container.contains(event.target))) {
            dropdown.classList.remove('show');
            if (container) container.classList.remove('active');
            const trigger = document.getElementById('tmUserTrigger');
            if (trigger) trigger.setAttribute('aria-expanded', 'false');
        }
    });

    document.addEventListener('keydown', function(event) {
        if (event.key !== 'Escape') return;
        const searchDialog = document.getElementById('tmSearchOverlay');
        if (searchDialog && !searchDialog.hidden) return;
        const dropdown = document.getElementById('tmDropdownMenu');
        const container = document.getElementById('tmUserDropdownContainer');
        const trigger = document.getElementById('tmUserTrigger');
        const wasOpen = dropdown && dropdown.classList.contains('show');
        if (dropdown) dropdown.classList.remove('show');
        if (container) container.classList.remove('active');
        if (trigger) trigger.setAttribute('aria-expanded', 'false');
        if (wasOpen && trigger) trigger.focus();
        const mobileMenu = document.getElementById('tmNavbarMenu');
        const mobileTrigger = document.querySelector('[aria-controls="tmNavbarMenu"]');
        if (mobileMenu?.classList.contains('show')) {
            mobileMenu.classList.remove('show');
            mobileTrigger?.setAttribute('aria-expanded', 'false');
            if (!wasOpen) mobileTrigger?.focus();
        }
    });

    (function () {
        const openBtn = document.getElementById('tmSearchOpen');
        const closeBtn = document.getElementById('tmSearchClose');
        const backdrop = document.getElementById('tmSearchBackdrop');
        const overlay = document.getElementById('tmSearchOverlay');
        const form = document.getElementById('tmSearchForm');
        const input = document.getElementById('tmSearchInput');
        const clearBtn = document.getElementById('tmSearchClear');
        const results = document.getElementById('tmSearchResults');

        if (!openBtn || !closeBtn || !backdrop || !overlay || !form || !input || !results) {
            return;
        }

        let timer = null;
        let controller = null;
        let version = 0;
        let selectedIndex = -1;
        let links = [];
        const inertBackground = new Map();

        function el(tag, cls, content) {
            const node = document.createElement(tag);
            if (cls) node.className = cls;
            if (content !== undefined) node.textContent = content;
            return node;
        }

        function updateClear() {
            clearBtn.hidden = input.value.trim() === '';
        }

        function hideResults() {
            results.hidden = true;
            results.replaceChildren();
            links = [];
            selectedIndex = -1;
            input.setAttribute('aria-expanded', 'false');
        }

        function cancelLookup() {
            clearTimeout(timer);
            version++;
            if (controller) controller.abort();
            controller = null;
        }

        function closeSearch() {
            cancelLookup();
            hideResults();
            overlay.hidden = true;
            backdrop.hidden = true;
            inertBackground.forEach((previous, element) => { element.inert = previous; });
            inertBackground.clear();
            openBtn.setAttribute('aria-expanded', 'false');
            openBtn.focus();
        }

        function positionSearch() {
            const navbar = document.querySelector('.tm-navbar-wrapper');
            const bottom = navbar ? navbar.getBoundingClientRect().bottom : 90;
            const top = Math.max(10, Math.min(window.innerHeight - 140, bottom + 10));
            overlay.style.top = top + 'px';
            overlay.style.maxHeight = 'calc(100dvh - ' + (top + 12) + 'px)';
        }

        function openSearch() {
            positionSearch();
            backdrop.hidden = false;
            overlay.hidden = false;
            Array.from(document.body.children).forEach(element => {
                if (element === overlay || element === backdrop || ['SCRIPT','STYLE','LINK','TEMPLATE'].includes(element.tagName)) return;
                inertBackground.set(element, element.inert);
                element.inert = true;
            });
            openBtn.setAttribute('aria-expanded', 'true');
            input.focus();
            input.select();
            if (input.value.trim().length >= 2) {
                scheduleLookup();
            }
        }

        openBtn.addEventListener('click', openSearch);
        closeBtn.addEventListener('click', closeSearch);
        backdrop.addEventListener('click', closeSearch);
        overlay.addEventListener('keydown', function(event) {
            if (event.key !== 'Tab') return;
            const focusable = Array.from(overlay.querySelectorAll('button:not(:disabled),input:not(:disabled),a[href],[tabindex="0"]'))
                .filter(element => !element.hidden && element.getClientRects().length);
            const first = focusable[0], last = focusable[focusable.length-1];
            if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last.focus(); }
            else if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first.focus(); }
        });

        window.addEventListener('resize', function() {
            if (!overlay.hidden) positionSearch();
        });

        function allResultsUrl() {
            return form.action.split('#')[0] + '?' + new URLSearchParams(new FormData(form)).toString() + '#produk';
        }

        function appendFooter(query) {
            const footer = el('a', 'tm-search-see-all', 'Lihat semua hasil untuk "' + query + '" →');
            footer.href = allResultsUrl();
            results.appendChild(footer);
        }

        function render(items, keyword) {
            results.replaceChildren();
            links = [];
            selectedIndex = -1;

            if (!items.length) {
                results.appendChild(el('div', 'tm-search-empty', 'Tidak ada saran yang cocok. Coba lihat semua hasil pencarian.'));
            } else {
                results.appendChild(el('div', 'tm-search-result-label', 'SARAN PRODUK'));

                items.forEach(function(p, i) {
                    const url = new URL(p.url, window.location.origin);
                    if (url.origin !== window.location.origin) return;

                    const link = el('a', 'tm-search-result');
                    link.href = url.href;
                    link.id = 'tm-search-option-' + i;
                    link.setAttribute('role', 'option');
                    link.setAttribute('aria-selected', 'false');

                    const thumb = el('span', 'tm-search-thumb');
                    if (p.image) {
                        const img = document.createElement('img');
                        img.src = p.image;
                        img.alt = '';
                        img.loading = 'lazy';
                        thumb.appendChild(img);
                    } else {
                        thumb.textContent = p.icon || '🌱';
                    }

                    const detail = el('span', 'tm-search-result-text');
                    detail.appendChild(el('span', 'tm-search-result-name', p.name || 'Produk'));
                    detail.appendChild(el('span', 'tm-search-result-detail', (p.category || 'Produk') + ' · ' + (p.price || '')));
                    detail.appendChild(el('span', 'tm-search-result-stock' + (Number(p.stock) <= 0 ? ' empty' : ''), Number(p.stock) <= 0 ? 'Stok habis' : 'Stok ' + p.stock));

                    link.appendChild(thumb);
                    link.appendChild(detail);
                    results.appendChild(link);
                    links.push(link);
                });
            }

            appendFooter(keyword);
            results.hidden = false;
            input.setAttribute('aria-expanded', 'true');
        }

        async function lookup() {
            const keyword = input.value.trim();
            cancelLookup();
            const id = version;

            if (keyword.length < 2 || overlay.hidden) {
                hideResults();
                return;
            }

            results.replaceChildren(el('div', 'tm-search-empty', 'Mencari produk...'));
            results.hidden = false;
            input.setAttribute('aria-expanded', 'true');

            const qs = new URLSearchParams();
            qs.set('q', keyword);
            const category = form.querySelector('[name="kategori"]').value;
            const stock = form.querySelector('[name="stok"]').value;
            if (category) qs.set('kategori', category);
            if (stock) qs.set('stok', stock);

            controller = new AbortController();

            try {
                const response = await fetch(form.dataset.suggestionsUrl + '?' + qs.toString(), {
                    signal: controller.signal,
                    headers: { Accept: 'application/json' }
                });
                if (!response.ok) throw new Error('Pencarian gagal');
                const data = await response.json();
                if (id !== version || overlay.hidden || keyword !== input.value.trim()) return;
                render(Array.isArray(data.suggestions) ? data.suggestions : [], keyword);
            } catch (error) {
                if (error.name !== 'AbortError' && id === version) {
                    results.replaceChildren(el('div', 'tm-search-empty', 'Saran tidak dapat dimuat. Tekan Cari untuk melihat hasil lengkap.'));
                    appendFooter(keyword);
                    results.hidden = false;
                }
            }
        }

        function scheduleLookup() {
            cancelLookup();
            hideResults();
            if (input.value.trim().length >= 2) {
                timer = setTimeout(lookup, 280);
            }
        }

        input.addEventListener('input', function() {
            updateClear();
            scheduleLookup();
        });

        clearBtn.addEventListener('click', function() {
            input.value = '';
            updateClear();
            cancelLookup();
            hideResults();
            input.focus();
        });

        input.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                e.preventDefault();
                closeSearch();
                return;
            }
            if (results.hidden || !links.length) return;
            if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
                e.preventDefault();
                selectedIndex = e.key === 'ArrowDown'
                    ? (selectedIndex + 1) % links.length
                    : (selectedIndex <= 0 ? links.length - 1 : selectedIndex - 1);
                links.forEach(function(link, i) {
                    const active = i === selectedIndex;
                    link.classList.toggle('is-active', active);
                    link.setAttribute('aria-selected', active ? 'true' : 'false');
                });
            } else if (e.key === 'Enter' && selectedIndex >= 0) {
                e.preventDefault();
                window.location.assign(links[selectedIndex].href);
            }
        });

        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape' && !overlay.hidden) {
                e.preventDefault();
                closeSearch();
            }
        });

        form.addEventListener('submit', cancelLookup);
        updateClear();
    })();
</script>
