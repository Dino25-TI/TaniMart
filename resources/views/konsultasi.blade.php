
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, interactive-widget=resizes-content">
    <title>TaniAI | Konsultasi Pertanian TaniMart</title>
    <meta name="description" content="Konsultasi perawatan tanaman, hama, pupuk, dan budidaya bersama TaniAI.">
    <meta name="theme-color" content="#04442c">

    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="stylesheet" href="{{ asset('css/tanimart.css') }}">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        /* DESAIN TANIAI — KHUSUS HALAMAN KONSULTASI */

        body.taniai-stitch {
            margin: 0;
            background: #effdf1;
            color: #1a3325;
            font-family: 'Plus Jakarta Sans', Arial, sans-serif;
            height: var(--ai-viewport-height, 100dvh);
            display: flex;
            flex-direction: column;
            overflow: hidden;
        }

        .taniai-stitch *,
        .taniai-stitch *::before,
        .taniai-stitch *::after {
            box-sizing: border-box;
        }

        /* LAYOUT TIGA KOLOM */

        .ai-layout {
            width: 100%;
            flex: 1;
            min-height: 0;
            max-width: 1500px;
            margin: 0 auto;
            padding: 24px;

            display: grid;
            grid-template-columns: 248px minmax(0, 1fr) 248px;
            gap: 22px;
            align-items: stretch;
        }

        .ai-panel {
            background: #fff;
            border: 1px solid #e4eee7;
            border-radius: 19px;
            box-shadow: 0 5px 22px #03422b08;
        }

        /* SIDEBAR KIRI */

        .ai-side {
            background: #e9f7ec;
            border-radius: 20px;
            padding: 17px;
            min-height: 0;
            overflow: hidden;

            display: flex;
            flex-direction: column;
            gap: 14px;
        }

        .ai-brand {
            display: flex;
            gap: 11px;
            align-items: center;
            padding: 3px;
        }

        .ai-logo {
            width: 43px;
            height: 43px;
            background: #245c42;
            color: #fff;
            border-radius: 13px;

            display: flex;
            align-items: center;
            justify-content: center;
            flex: none;
            font-size: 20px;
        }

        .ai-brand strong {
            font-size: 18px;
            color: #064b33;
            display: block;
        }

        .ai-brand small {
            display: block;
            color: #637b6a;
            font-size: 10px;
            line-height: 1.5;
        }

        .ai-primary {
            display: inline-flex;
            justify-content: center;
            align-items: center;
            gap: 8px;

            background: #245c42;
            color: #fff;
            border: 0;
            border-radius: 999px;
            padding: 12px 16px;

            text-decoration: none;
            font-family: inherit;
            font-weight: 800;
            font-size: 12px;
            cursor: pointer;
        }

        .ai-primary:hover {
            background: #04442c;
            color: #fff;
        }

        .ai-side-search {
            display: flex;
            align-items: center;
            gap: 9px;

            background: #fff;
            border-radius: 999px;
            padding: 11px 13px;
            border: 1px solid #e0ece3;
        }

        .ai-side-search input {
            border: 0;
            background: transparent;
            outline: 0;
            width: 100%;
            min-width: 0;
            font: inherit;
            font-size: 11px;
        }

        .ai-group-label {
            color: #718478;
            font-size: 10px;
            font-weight: 800;
            letter-spacing: .7px;
            margin: 12px 6px 6px;
        }

        .ai-history-item {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 10px 11px;

            border-radius: 11px;
            color: #385343;
            text-decoration: none;
            font-size: 11px;
            line-height: 1.5;
            min-width: 0;
        }

        .ai-history-item:hover {
            background: #dceee1;
            color: #164b31;
        }

        .ai-history-item.active {
            background: #245c42;
            color: #fff;
        }

        .ai-history-item span {
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .ai-history-list {
            flex: 1;
            min-height: 0;
            overflow-y: auto;
            scrollbar-width: thin;
        }

        .ai-side-bottom {
            margin-top: auto;
            display: grid;
            gap: 10px;
        }

        .ai-back {
            display: flex;
            justify-content: space-between;
            align-items: center;

            background: #d0ebd0;
            color: #29533b;
            padding: 12px;
            border-radius: 11px;
            text-decoration: none;
            font-weight: 700;
            font-size: 11px;
        }

        .ai-account {
            display: flex;
            align-items: center;
            gap: 10px;

            background: white;
            border-radius: 13px;
            padding: 10px;
            font-size: 11px;
            color: #36513f;
        }

        .ai-account i {
            width: 31px;
            height: 31px;
            border-radius: 50%;
            background: #04442c;
            color: #fff;
            display: grid;
            place-items: center;
        }

        /* AREA UTAMA */

        .ai-main {
            min-width: 0;
            min-height: 0;
            display: flex;
            flex-direction: column;
            gap: 17px;
        }

        .ai-header {
            padding: 17px 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }

        .ai-ident {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .ai-ident strong {
            display: block;
            font-size: 18px;
            color: #183b29;
        }

        .ai-ident small {
            font-size: 11px;
            color: #728477;
        }

        .ai-chip {
            background: #d6efd1;
            color: #315942;
            font-size: 10px;
            font-weight: 800;
            border-radius: 99px;
            padding: 4px 9px;
            margin-left: 7px;
        }

        .ai-light-button {
            padding: 11px 16px;
            border-radius: 999px;
            background: #d5ecd1;
            color: #2e5b3d;
            font-family: inherit;
            font-size: 11px;
            font-weight: 800;
            border: 0;
            cursor: pointer;
        }

        .ai-light-button:hover {
            background: #c2e4c2;
        }

        /* HALAMAN SAMBUTAN */

        .ai-intro {
            padding: 24px;
            background:
                radial-gradient(
                    circle at 92% 5%,
                    #dcf8e6,
                    transparent 38%
                ),
                #fff;
        }

        .ai-eyebrow {
            font-size: 10px;
            color: #2c6d4a;
            font-weight: 800;
            letter-spacing: .7px;
        }

        .ai-intro h1 {
            font-size: clamp(21px, 2.2vw, 29px);
            line-height: 1.32;
            margin: 9px 0;
            color: #193a28;
            letter-spacing: -.5px;
        }

        .ai-intro p {
            font-size: 12px;
            line-height: 1.8;
            color: #637668;
            margin: 0 0 18px;
        }

        .ai-suggestions {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 11px;
        }

        .ai-suggestion {
            background: #e9f7ed;
            border: 0;
            border-radius: 14px;
            padding: 14px;

            display: flex;
            align-items: flex-start;
            gap: 11px;

            cursor: pointer;
            text-align: left;
            color: #244231;
            font-family: inherit;
        }

        .ai-suggestion:hover {
            background: #d9f1e0;
        }

        .ai-suggestion i {
            width: 35px;
            height: 35px;
            display: grid;
            place-items: center;

            background: #d1ebd5;
            border-radius: 11px;
            color: #20573b;
            flex: none;
        }

        .ai-suggestion strong {
            display: block;
            font-size: 11px;
            margin: 1px 0 5px;
        }

        .ai-suggestion small {
            display: block;
            color: #667b6d;
            font-size: 10px;
            line-height: 1.55;
        }

        /* PESAN CHAT */

        .ai-stream {
            flex: 1;
            min-height: 0;
            overflow-y: auto;

            display: flex;
            flex-direction: column;
            gap: 15px;
            padding: 6px 0;
            scrollbar-width: thin;
            overscroll-behavior-y: contain;
            overflow-wrap: anywhere;
        }

        .ai-stream > * { flex-shrink: 0; }
        .ai-header, .ai-composer, .ai-disclaimer { flex-shrink: 0; }
        .ai-attachment { display: flex; flex-direction: column; gap: 6px; color: inherit; margin-top: 10px; overflow-wrap: anywhere; }
        .ai-attachment img { max-width: 100%; width: 240px; max-height: 240px; object-fit: contain; border-radius: 10px; }
        .ai-upload-control { display: flex; align-items: center; gap: 6px; position: relative; }
        .ai-upload-label { cursor: pointer; font-size: 28px; line-height: 1; width: 40px; height: 40px; color: #235c44; background: #edf7ef; border: 0; border-radius: 50%; }
        .ai-file-input { position: absolute; width: 1px; height: 1px; opacity: 0; }
        .ai-upload-control:focus-within .ai-upload-label { outline: 2px solid #235c44; outline-offset: 2px; }
        .ai-upload-preview:not([hidden]) { display: flex; gap: 8px; align-items: center; padding-top: 8px; }
        .ai-upload-preview img { width: 40px; height: 40px; object-fit: cover; border-radius: 6px; }
        .ai-upload-preview span { min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .ai-upload-preview button { flex-shrink: 0; cursor: pointer; }
        .ai-attachment-error { color: #b42318; font-size: 12px; }
        .ai-composer.is-dragging { outline: 2px dashed #235c44; outline-offset: -5px; background: #edf7ef; }
        .ai-compose-bottom { flex-wrap: wrap; gap: 6px; }
        body.taniai-stitch > header { flex-shrink: 0; }
        .ai-history-toggle { display: none; }

        .ai-bubble-user {
            align-self: flex-end;
            max-width: min(87%, 620px);

            border-radius: 17px 17px 5px 17px;
            background: #245c42;
            color: #fff;
            padding: 15px 18px;

            font-size: 12px;
            line-height: 1.85;
            overflow-wrap: anywhere;
        }

        .ai-bubble-bot {
            align-self: flex-start;
            max-width: 100%;
            padding: 18px 20px;

            border-radius: 17px;
            background: #fff;
            border: 1px solid #e6f0e8;
            box-shadow: 0 4px 18px #04442c08;
        }

        .ai-message-top {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            margin-bottom: 12px;
        }

        .ai-message-name {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 11px;
            font-weight: 800;
        }

        .ai-message-name i {
            color: #245c42;
            font-size: 18px;
        }

        .ai-copy {
            background: transparent;
            border: 0;
            color: #687c6f;
            cursor: pointer;
            border-radius: 9px;
            padding: 5px 8px;
        }

        .ai-copy:hover {
            background: #e9f7ed;
        }

        .ai-bot-content {
            white-space: pre-wrap;
            overflow-wrap: anywhere;

            color: #334e3c;
            font-size: 12px;
            line-height: 1.95;
        }

        /* INPUT PESAN */

        .ai-composer {
            padding: 16px;
        }

        .ai-composer textarea {
            width: 100%;
            min-height: 44px;
            max-height: 96px;
            border: 0;
            resize: none;
            overflow-y: auto;
            outline: 0;

            font: inherit;
            font-size: 12px;
            color: #233c2c;
            background: transparent;
        }

        .ai-composer textarea::placeholder {
            color: #809185;
        }

        .ai-compose-bottom {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }

        .ai-compose-bottom small {
            color: #8a9c90;
            font-size: 10px;
        }

        .ai-send {
            border: 0;
            border-radius: 999px;
            padding: 11px 19px;

            background: #245c42;
            color: #fff;
            font: inherit;
            font-size: 11px;
            font-weight: 800;
            cursor: pointer;
        }

        .ai-send:disabled {
            opacity: .6;
            cursor: wait;
        }

        .ai-disclaimer {
            margin: 0;
            text-align: center;
            color: #819286;
            font-size: 10px;
            line-height: 1.6;
        }

        .ai-alert {
            border-radius: 12px;
            padding: 11px 13px;
            background: #fff0ed;
            color: #aa3020;
            margin-bottom: 10px;
            font-size: 12px;
        }

        .ai-empty-message {
            text-align: center;
            margin: 0;
            padding: 10px;
            color: #758d7c;
            font-size: 12px;
        }

        /* SIDEBAR KANAN */

        .ai-aside-right {
            display: grid;
            align-content: start;
            min-height: 0;
            overflow-y: auto;
            overscroll-behavior-y: contain;
            gap: 15px;
        }

        .ai-info-card {
            padding: 18px;
        }

        .ai-info-card h3 {
            font-size: 12px;
            color: #244331;
            margin: 0 0 10px;

            display: flex;
            gap: 7px;
            align-items: center;
        }

        .ai-info-card p {
            font-size: 11px;
            color: #67796b;
            line-height: 1.8;
            margin: 0;
        }

        .ai-topics {
            display: flex;
            gap: 7px;
            flex-wrap: wrap;
        }

        .ai-topic {
            border: 0;
            border-radius: 999px;
            padding: 7px 11px;

            background: #e3f1e5;
            color: #44654c;
            font: inherit;
            font-size: 10px;
            cursor: pointer;
        }

        .ai-topic:hover {
            background: #cee8d0;
        }

        .ai-market-card {
            background: #245c42;
            color: #fff;
            border-radius: 19px;
            padding: 17px;
        }

        .ai-market-photo {
            height: 115px;
            border-radius: 12px;
            background: #16452f url(
                'https://images.unsplash.com/photo-1542838132-92c53300491e?auto=format&fit=crop&w=700&q=75'
            ) center/cover;
        }

        .ai-market-card h3 {
            font-size: 11px;
            margin: 16px 0 7px;
            color: #d6ecdc;
        }

        .ai-market-card p {
            font-size: 11px;
            line-height: 1.7;
            margin: 0 0 16px;
        }

        .ai-market-card a {
            display: block;
            text-align: center;
            background: #fff;
            color: #245c42;

            border-radius: 999px;
            text-decoration: none;
            padding: 11px;
            font-size: 11px;
            font-weight: 800;
        }

        .ai-delete-form {
            margin-top: 7px;
        }

        .ai-delete-btn {
            color: #9b4a39;
            background: transparent;
            border: 0;
            font: inherit;
            font-size: 10px;
            cursor: pointer;
            padding: 6px;
        }

        /* FOOTER */

        .ai-footer {
            max-width: 1500px;
            margin: 0 auto 30px;
            padding: 0 25px;

            display: flex;
            justify-content: space-between;
            gap: 15px;
            color: #78897d;
            font-size: 10px;
        }

        /* RESPONSIVE */

        @media (max-width: 1250px) {
            .ai-layout {
                grid-template-columns: 210px minmax(0, 1fr);
            }

            .ai-aside-right {
                display: none;
            }
        }

        @media (max-width: 850px) {
            .ai-layout {
                position: relative;
                grid-template-columns: minmax(0, 1fr);
                grid-template-rows: auto minmax(0, 1fr);
                padding: 10px;
                gap: 8px;
            }

            .ai-history-toggle { display: inline-flex; justify-self: start; align-items: center; gap: 8px; }
            .ai-side {
                display: none;
                position: absolute;
                z-index: 20;
                top: 52px;
                bottom: 10px;
                left: 10px;
                width: min(320px, calc(100% - 20px));
                border: 1px solid #cce2d2;
                box-shadow: 0 10px 30px #03422b20;
            }

            .ai-side.is-open { display: flex; }

            .ai-main {
                width: 100%;
                gap: 8px;
            }

            .ai-intro {
                padding: 18px;
            }

            .ai-bubble-bot {
                max-width: 100%;
            }

            .ai-footer {
                padding: 0 16px;
            }
        }

        @media (max-width: 540px) {
            .ai-header {
                padding: 13px;
                flex-wrap: wrap;
            }

            .ai-ident strong {
                font-size: 15px;
            }

            .ai-suggestions {
                grid-template-columns: 1fr;
            }

            .ai-intro h1 {
                font-size: 21px;
            }

            .ai-chip {
                display: none;
            }

            .ai-composer {
                padding: 12px;
            }

            .ai-bubble-user {
                max-width: 95%;
            }

            .ai-footer {
                display: block;
                text-align: center;
            }
        }

        @media (max-height: 520px) {
            .ai-header, .ai-disclaimer { display: none; }
            .ai-layout { padding-top: 6px; padding-bottom: 6px; gap: 6px; }
            .ai-composer { padding: 10px; }
            .ai-side { overflow-y: auto; }
        }
    </style>
</head>

<body class="taniai-stitch">

@include('partials.navbar')

<div class="ai-layout">
    <button class="ai-light-button ai-history-toggle" type="button" aria-expanded="false" aria-controls="aiHistory" id="aiHistoryToggle"><i class="fa-solid fa-clock-rotate-left" aria-hidden="true"></i> Riwayat konsultasi</button>

    <!-- SIDEBAR KIRI: RIWAYAT DARI DATABASE -->
    <aside class="ai-side" id="aiHistory" aria-label="Riwayat konsultasi">

        <div class="ai-brand">
            <span class="ai-logo">
                <i class="fa-solid fa-leaf"></i>
            </span>

            <div>
                <strong>TaniAI</strong>
                <small>Asisten Pertanian Digital</small>
            </div>
        </div>

        <!-- KONSULTASI BARU -->
        <form action="{{ route('konsultasi.reset') }}" method="POST">
            @csrf

            <button type="submit"
                    class="ai-primary"
                    style="width:100%">
                <i class="fa-solid fa-plus"></i>
                Konsultasi Baru
            </button>
        </form>

        @auth

            <!-- CARI RIWAYAT -->
            <form action="{{ route('konsultasi') }}"
                  method="GET"
                  class="ai-side-search">

                <i class="fa-solid fa-magnifying-glass"></i>

                <input
                    type="search"
                    name="cari"
                    value="{{ $pencarian }}"
                    placeholder="Cari riwayat konsultasi..."
                    maxlength="100"
                    aria-label="Cari riwayat"
                >
            </form>

            <!-- RIWAYAT PERCAKAPAN -->
            <div class="ai-history-list">

                @php
                    $nowLocal = now('Asia/Makassar');

                    $sections = [
                        'Hari Ini' => [],
                        'Kemarin' => [],
                        'Sebelumnya' => [],
                    ];

                    foreach ($daftarPercakapan as $chat) {
                        $day = $chat->updated_at
                            ->copy()
                            ->timezone('Asia/Makassar');

                        $group = $day->isSameDay($nowLocal)
                            ? 'Hari Ini'
                            : (
                                $day->isSameDay(
                                    $nowLocal->copy()->subDay()
                                )
                                ? 'Kemarin'
                                : 'Sebelumnya'
                            );

                        $sections[$group][] = $chat;
                    }
                @endphp

                @foreach($sections as $group => $conversations)

                    @if(count($conversations))

                        <div class="ai-group-label">
                            {{ $group }}
                        </div>

                        @foreach($conversations as $chat)

                            <a
                                class="ai-history-item {{ optional($percakapanAktif)->id === $chat->id ? 'active' : '' }}"
                                href="{{ route('konsultasi', ['percakapan' => $chat->id]) }}"
                                title="{{ $chat->title }}"
                            >
                                <i class="fa-regular fa-message"></i>
                                <span>{{ $chat->title }}</span>
                            </a>

                        @endforeach

                    @endif

                @endforeach

                @if($daftarPercakapan->isEmpty())
                    <p class="ai-empty-message">
                        {{
                            $pencarian !== ''
                                ? 'Riwayat tidak ditemukan.'
                                : 'Belum ada riwayat. Mulai konsultasi pertamamu!'
                        }}
                    </p>
                @endif

            </div>

            <!-- HAPUS PERCAKAPAN TERPILIH -->
            @if($percakapanAktif)

                <form
                    class="ai-delete-form"
                    method="POST"
                    action="{{ route('konsultasi.riwayat.hapus', ['conversation' => $percakapanAktif->id]) }}"
                    onsubmit="return confirm('Hapus percakapan ini beserta semua pesannya?');"
                >
                    @csrf
                    @method('DELETE')

                    <button type="submit" class="ai-delete-btn">
                        <i class="fa-solid fa-trash"></i>
                        Hapus percakapan ini
                    </button>
                </form>

            @endif

        @else

            <p style="color:#617a68;font-size:12px;line-height:1.8">
                <a href="{{ route('login') }}"
                   style="font-weight:800;color:#245c42">
                    Masuk
                </a>
                untuk menyimpan, mencari, dan membuka kembali
                riwayat konsultasimu. Kamu tetap bisa bertanya
                tanpa login.
            </p>

        @endauth

        <!-- AREA BAWAH SIDEBAR -->
        <div class="ai-side-bottom">

            <a class="ai-back" href="{{ url('/') }}">
                <span>
                    <i class="fa-solid fa-store"></i>
                    Kembali ke TaniMart
                </span>

                <i class="fa-solid fa-arrow-right"></i>
            </a>

            <div class="ai-account">
                <i class="fa-solid fa-user"></i>
                <span>
                    {{ auth()->user()->name ?? 'Pengunjung TaniMart' }}
                </span>
            </div>

        </div>

    </aside>


    <!-- AREA UTAMA KONSULTASI -->
    <main class="ai-main">

        <!-- HEADER CHAT -->
        <div class="ai-panel ai-header">

            <div class="ai-ident">

                <span class="ai-logo">
                    <i class="fa-solid fa-leaf"></i>
                </span>

                <div>
                    <strong>
                        TaniAI
                        <span class="ai-chip">
                            Asisten Pertanian
                        </span>
                    </strong>

                    <small>
                        Konsultasi budidaya, hama, pupuk, dan tanaman
                    </small>
                </div>

            </div>

            <form action="{{ route('konsultasi.reset') }}"
                  method="POST">
                @csrf

                <button type="submit" class="ai-light-button">
                    <i class="fa-solid fa-plus"></i>
                    Konsultasi Baru
                </button>
            </form>

        </div>


        <div class="ai-stream" id="chatMessages" role="log" aria-label="Isi percakapan" aria-live="polite" tabindex="0">
        <!-- SAMBUTAN SAAT BELUM ADA PESAN -->
        @if(empty($riwayat))

            <div class="ai-panel ai-intro">

                <span class="ai-eyebrow">
                    KONSULTASI CERDAS AGRO AI
                </span>

                <h1>
                    Halo! Siap Membantu Kebunmu
                    Tumbuh Lebih Baik?
                </h1>

                <p>
                    Tanyakan tentang tanaman, hama, penyakit,
                    pupuk, dan perawatan kebun.
                    Mulailah dari salah satu topik berikut.
                </p>

                <div class="ai-suggestions">

                    <button
                        type="button"
                        class="ai-suggestion"
                        data-prompt="Daun cabai saya mulai menguning. Apa kemungkinan penyebabnya?"
                    >
                        <i class="fa-solid fa-leaf"></i>

                        <span>
                            <strong>
                                Identifikasi Masalah Tanaman
                            </strong>

                            <small>
                                Ceritakan gejala yang kamu
                                temukan pada tanaman.
                            </small>
                        </span>
                    </button>

                    <button
                        type="button"
                        class="ai-suggestion"
                        data-prompt="Apa penyebab hama kutu daun pada cabai dan bagaimana mengendalikannya?"
                    >
                        <i class="fa-solid fa-bug"></i>

                        <span>
                            <strong>Hama dan Penyakit</strong>
                            <small>
                                Pelajari gangguan tanaman
                                dan cara menanganinya.
                            </small>
                        </span>
                    </button>

                    <button
                        type="button"
                        class="ai-suggestion"
                        data-prompt="Pupuk dan nutrisi apa yang sesuai untuk pertumbuhan tanaman tomat?"
                    >
                        <i class="fa-solid fa-flask"></i>

                        <span>
                            <strong>Pupuk dan Nutrisi</strong>
                            <small>
                                Kenali kebutuhan nutrisi tanamanmu.
                            </small>
                        </span>
                    </button>

                    <button
                        type="button"
                        class="ai-suggestion"
                        data-prompt="Apa saja produk pertanian yang cocok untuk menanam cabai di TaniMart?"
                    >
                        <i class="fa-solid fa-basket-shopping"></i>

                        <span>
                            <strong>Rekomendasi Produk</strong>
                            <small>
                                Cari kebutuhan pertanian yang relevan.
                            </small>
                        </span>
                    </button>

                </div>
            </div>

        @endif


        <!-- PESAN PENGGUNA DAN JAWABAN AI -->


            @foreach($riwayat as $pesan)

                @if($pesan['role'] === 'user')

                    <article class="ai-bubble-user">
                        {{ $pesan['content'] }}
                        @if(!empty($pesan['attachment']['url']))
                            <a class="ai-attachment" href="{{ $pesan['attachment']['url'] }}" target="_blank" rel="noopener">
                                @if(str_starts_with($pesan['attachment']['mime'], 'image/'))
                                    <img src="{{ $pesan['attachment']['url'] }}" alt="Foto yang dilampirkan" loading="lazy">
                                @endif
                                <span>{{ $pesan['attachment']['name'] }}</span>
                            </a>
                        @endif
                    </article>

                @else

                    <article class="ai-bubble-bot">

                        <div class="ai-message-top">

                            <div class="ai-message-name">
                                <i class="fa-solid fa-leaf"></i>
                                TaniAI
                            </div>

                            <button
                                type="button"
                                class="ai-copy"
                                title="Salin jawaban"
                                aria-label="Salin jawaban"
                            >
                                <i class="fa-regular fa-copy"></i>
                            </button>

                        </div>

                        @php
                            $safeAiHtml = e($pesan['content']);
                            $safeAiHtml = preg_replace('/^[\*\-]\s+/m', '• ', $safeAiHtml);
                            $safeAiHtml = preg_replace(
                                '/\[([^\]]+)\]\((\/(?:produk\/[a-zA-Z0-9\-_]+|#produk|#kategori|keranjang|konsultasi))\)/',
                                '<a href="$2" style="color:#04442c;font-weight:700;text-decoration:underline;">$1</a>',
                                $safeAiHtml
                            );
                            $safeAiHtml = preg_replace('/\*\*([^\*\n]+)\*\*/', '<strong>$1</strong>', $safeAiHtml);
                            $safeAiHtml = preg_replace('/\*([^\*\n]+)\*/', '<em>$1</em>', $safeAiHtml);
                        @endphp
                        <div class="ai-bot-content">{!! $safeAiHtml !!}</div>

                    </article>

                @endif

            @endforeach

        </div>


        <!-- FORM KIRIM PESAN -->
        <form
            action="{{ route('konsultasi.tanya') }}"
            method="POST"
            enctype="multipart/form-data"
            id="chatForm"
            class="ai-panel ai-composer"
        >
            @csrf

            <!-- ID percakapan yang sedang dibuka -->
            <input
                type="hidden"
                name="conversation_id"
                value="{{ optional($percakapanAktif)->id }}"
            >

            @if($errors->any())
                <div class="ai-alert">
                    {{ $errors->first() }}
                </div>
            @endif

            @if(session('ai_error'))
                <div class="ai-alert">
                    {{ session('ai_error') }}
                </div>
            @endif
            @if(session('ai_notice'))
                <small role="status">{{ session('ai_notice') }}</small>
            @endif

            @if(session('success'))
                <div style="padding:8px;color:#206c41;font-size:11px">
                    {{ session('success') }}
                </div>
            @endif

            <label
                for="pertanyaan"
                style="position:absolute;width:1px;height:1px;overflow:hidden;clip-path:inset(50%)"
            >
                Pertanyaan untuk TaniAI
            </label>

            <textarea
                name="pertanyaan"
                id="pertanyaan"
                rows="2"
                minlength="2"
                maxlength="1000"
                placeholder="Tanyakan sesuatu tentang pertanian..."
            >{{ old('pertanyaan') }}</textarea>

            <div class="ai-compose-bottom">

                @auth
                    <div class="ai-upload-control">
                        <button type="button" id="addAttachment" class="ai-upload-label" aria-label="Tambah foto atau file" title="JPG, PNG, WebP, PDF, TXT · Maks. 5 MB">+</button>
                        <input type="file" name="lampiran" id="lampiran" accept=".jpg,.jpeg,.png,.webp,.pdf,.txt" class="ai-file-input" tabindex="-1" aria-label="Pilih lampiran">
                    </div>
                @else
                    <a href="{{ route('login') }}">Masuk untuk melampirkan file</a>
                @endauth



                <button
                    class="ai-send"
                    type="submit"
                    id="sendButton"
                >
                    Kirim
                    <i class="fa-solid fa-paper-plane"></i>
                </button>

            </div>

            <div id="attachmentPreview" class="ai-upload-preview" hidden>
                <img id="attachmentImage" alt="Pratinjau foto" hidden>
                <span id="attachmentName"></span>
                <button type="button" id="removeAttachment" aria-label="Hapus lampiran">Hapus</button>
            </div>
            <small id="attachmentError" class="ai-attachment-error" role="alert" hidden></small>

            <small
                id="chatStatus"
                hidden
                style="color:#538564;font-size:11px"
            >
                🌱 TaniAI sedang menyiapkan jawaban...
            </small>

        </form>

        <p class="ai-disclaimer">
            Saran TaniAI adalah informasi awal,
            bukan diagnosis pasti kondisi tanaman.
        </p>

    </main>


    <!-- SIDEBAR KANAN: INFORMASI PERTANIAN -->
    <aside class="ai-aside-right"
           aria-label="Informasi pertanian">

        <div class="ai-panel ai-info-card">

            <h3>
                <i class="fa-regular fa-sun"></i>
                Tips Pertanian
            </h3>

            <p>
                Periksa kelembapan media tanam sebelum menyiram.
                Kebutuhan air setiap tanaman berbeda,
                tergantung jenis, cuaca, dan kondisi tanah.
            </p>

        </div>

        <div class="ai-panel ai-info-card">

            <h3>
                <i class="fa-solid fa-arrow-trend-up"></i>
                Topik Populer
            </h3>

            <div class="ai-topics">

                <button
                    type="button"
                    class="ai-topic"
                    data-prompt="Bagaimana cara merawat tanaman cabai yang baik?"
                >
                    Perawatan cabai
                </button>

                <button
                    type="button"
                    class="ai-topic"
                    data-prompt="Bagaimana mengatasi hama tanaman secara aman?"
                >
                    Hama tanaman
                </button>

                <button
                    type="button"
                    class="ai-topic"
                    data-prompt="Bagaimana menggunakan pupuk organik yang benar?"
                >
                    Pupuk organik
                </button>

                <button
                    type="button"
                    class="ai-topic"
                    data-prompt="Bagaimana membuat media tanam untuk pot yang sehat?"
                >
                    Media tanam
                </button>

            </div>

        </div>

        <div class="ai-market-card">

            <div
                class="ai-market-photo"
                role="img"
                aria-label="Aneka hasil pertanian segar"
            ></div>

            <h3>TANIMART MARKETPLACE</h3>

            <p>
                Temukan berbagai kebutuhan pertanianmu
                di TaniMart.
            </p>

            <a href="{{ url('/#produk') }}">
                Jelajahi Produk
                <i class="fa-solid fa-arrow-right"></i>
            </a>

        </div>

    </aside>

</div>





<!-- JAVASCRIPT CHAT -->
<script>
document.addEventListener('DOMContentLoaded', function () {

    const form = document.getElementById('chatForm');
    const textarea = document.getElementById('pertanyaan');
    const button = document.getElementById('sendButton');
    const status = document.getElementById('chatStatus');
    const messages = document.getElementById('chatMessages');
    const attachment = document.getElementById('lampiran');
    const preview = document.getElementById('attachmentPreview');
    const previewImage = document.getElementById('attachmentImage');
    let previewUrl = null;
    const attachmentError = document.getElementById('attachmentError');
    function showAttachmentError(message) {
        attachmentError.textContent = message;
        attachmentError.hidden = !message;
    }
    function clearAttachment() {
        if (previewUrl) URL.revokeObjectURL(previewUrl);
        previewUrl = null;
        if (attachment) { attachment.value = ''; attachment.setCustomValidity(''); }
        preview.hidden = true;
        previewImage.hidden = true;
        previewImage.removeAttribute('src');
        showAttachmentError('');
    }
    document.getElementById('removeAttachment').addEventListener('click', clearAttachment);
    document.getElementById('addAttachment')?.addEventListener('click', () => attachment.click());
    attachment?.addEventListener('change', function () {
        textarea.setCustomValidity('');
        if (previewUrl) URL.revokeObjectURL(previewUrl);
        previewUrl = null;
        preview.hidden = true;
        previewImage.hidden = true;
        previewImage.removeAttribute('src');
        attachment.setCustomValidity('');
        showAttachmentError('');
        const file = attachment.files[0];
        if (!file) return;
        if (file.size > 5 * 1024 * 1024 || !/\.(jpe?g|png|webp|pdf|txt)$/i.test(file.name)) {
            attachment.setCustomValidity('Pilih JPG, PNG, WebP, PDF, atau TXT maksimal 5 MB.');
            showAttachmentError(attachment.validationMessage);
            return;
        }
        preview.hidden = false;
        document.getElementById('attachmentName').textContent = file.name;
        if (['image/jpeg', 'image/png', 'image/webp'].includes(file.type)) {
            previewUrl = URL.createObjectURL(file);
            previewImage.src = previewUrl;
            previewImage.hidden = false;
        }
    });
    function acceptTransferredFiles(files) {
        if (!attachment) {
            showAttachmentError('Masuk ke akun untuk mengirim lampiran.');
            return;
        }
        if (files.length !== 1) {
            showAttachmentError('Pilih satu file per pesan.');
            return;
        }
        const file = files[0];
        if (file.size > 5 * 1024 * 1024 || !/\.(jpe?g|png|webp|pdf|txt)$/i.test(file.name)) {
            showAttachmentError('Pilih JPG, PNG, WebP, PDF, atau TXT maksimal 5 MB.');
            return;
        }
        const transfer = new DataTransfer();
        transfer.items.add(file);
        attachment.files = transfer.files;
        attachment.dispatchEvent(new Event('change'));
        textarea.focus({ preventScroll: true });
    }
    form.addEventListener('paste', function (event) {
        const files = Array.from(event.clipboardData?.files || []);
        if (!files.length) return;
        event.preventDefault();
        acceptTransferredFiles(files);
    });
    let dragDepth = 0;
    function isFileDrag(event) {
        return Array.from(event.dataTransfer?.types || []).includes('Files');
    }
    form.addEventListener('dragenter', function (event) {
        if (!isFileDrag(event)) return;
        event.preventDefault();
        dragDepth++;
        form.classList.add('is-dragging');
    });
    form.addEventListener('dragover', function (event) {
        if (!isFileDrag(event)) return;
        event.preventDefault();
        event.dataTransfer.dropEffect = 'copy';
    });
    form.addEventListener('dragleave', function (event) {
        if (!isFileDrag(event)) return;
        dragDepth = Math.max(0, dragDepth - 1);
        if (!dragDepth) form.classList.remove('is-dragging');
    });
    form.addEventListener('drop', function (event) {
        if (!isFileDrag(event)) return;
        event.preventDefault();
        dragDepth = 0;
        form.classList.remove('is-dragging');
        acceptTransferredFiles(Array.from(event.dataTransfer.files));
    });
    ['dragover', 'drop'].forEach(type => document.addEventListener(type, function (event) {
        if (isFileDrag(event)) event.preventDefault();
        if (type === 'drop') { dragDepth = 0; form.classList.remove('is-dragging'); }
    }));
    const historyToggle = document.getElementById('aiHistoryToggle');
    const historyPanel = document.getElementById('aiHistory');
    const compactLayout = window.matchMedia('(max-width: 850px)');

    function closeHistory() {
        historyPanel.classList.remove('is-open');
        historyToggle.setAttribute('aria-expanded', 'false');
    }

    historyToggle.addEventListener('click', function () {
        const open = historyPanel.classList.toggle('is-open');
        historyToggle.setAttribute('aria-expanded', String(open));
    });
    document.addEventListener('click', function (event) {
        if (compactLayout.matches && !historyPanel.contains(event.target) && !historyToggle.contains(event.target)) {
            closeHistory();
        }
    });
    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && historyPanel.classList.contains('is-open')) {
            closeHistory();
            historyToggle.focus();
        }
    });
    compactLayout.addEventListener('change', closeHistory);

    function resizeWorkspace() {
        const height = window.visualViewport?.height ?? window.innerHeight;
        document.body.style.setProperty('--ai-viewport-height', height + 'px');
    }
    resizeWorkspace();
    window.visualViewport?.addEventListener('resize', resizeWorkspace);
    window.addEventListener('resize', resizeWorkspace);

    function resizeComposer() {
        textarea.style.height = 'auto';
        textarea.style.height = Math.min(96, textarea.scrollHeight) + 'px';
    }
    textarea.addEventListener('input', resizeComposer);
    textarea.addEventListener('input', () => textarea.setCustomValidity(''));
    resizeComposer();

    let sending = false;

    // Tampilkan pesan terbaru saat membuka riwayat
    function scrollToLatest() {
        if (messages) {
            messages.scrollTop = messages.querySelector('.ai-bubble-user, .ai-bubble-bot') ? messages.scrollHeight : 0;
        }
    }

    requestAnimationFrame(scrollToLatest);

    // Klik kartu saran => isi textarea
    document.querySelectorAll('[data-prompt]').forEach(function (item) {
        item.addEventListener('click', function () {
            textarea.value = item.getAttribute('data-prompt') || '';
            resizeComposer();
            textarea.focus({ preventScroll: true });
        });
    });

    // Salin jawaban AI
    document.querySelectorAll('.ai-copy').forEach(function (copyButton) {
        copyButton.addEventListener('click', function () {

            const text = copyButton
                .closest('.ai-bubble-bot')
                ?.querySelector('.ai-bot-content')
                ?.textContent || '';

            if (navigator.clipboard && text) {
                navigator.clipboard.writeText(text)
                    .then(function () {
                        const origHtml = copyButton.innerHTML;
                        copyButton.title = 'Tersalin!';
                        copyButton.innerHTML = '<i class="fa-solid fa-check" style="color:#16a34a;"></i>';
                        setTimeout(function () {
                            copyButton.innerHTML = origHtml;
                            copyButton.title = 'Salin jawaban';
                        }, 1500);
                    })
                    .catch(function () {});
            }
        });
    });

    // Enter mengirim, Shift + Enter membuat baris baru
    textarea.addEventListener('keydown', function (event) {

        if (
            event.key === 'Enter' &&
            !event.shiftKey &&
            !event.isComposing
        ) {
            event.preventDefault();

            if (form.requestSubmit) {
                form.requestSubmit();
            } else {
                button.click();
            }
        }
    });

    // Mencegah pengiriman ganda
    form.addEventListener('submit', function (event) {

        if (sending) {
            event.preventDefault();
            return;
        }

        if (!textarea.value.trim() && !attachment?.files.length) {
            event.preventDefault();
            textarea.setCustomValidity('Tulis pertanyaan atau pilih lampiran.');
            textarea.reportValidity();
            return;
        }

        sending = true;
        button.disabled = true;
        button.innerHTML = 'Mengirim...';
        status.hidden = false;
    });

    // Pulihkan tombol ketika browser kembali ke halaman
    window.addEventListener('pageshow', function () {

        sending = false;
        button.disabled = false;

        button.innerHTML =
            'Kirim <i class="fa-solid fa-paper-plane"></i>';

        status.hidden = true;
        scrollToLatest();
    });

});
</script>

</body>
</html>
