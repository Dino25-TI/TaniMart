
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil Saya | TaniMart</title>
    <meta name="theme-color" content="#04442c">

    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="stylesheet" href="{{ asset('css/tanimart.css') }}">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        body.tm-profile-page {
            --tp-green: #06452e;
            --tp-green-light: #e8f7ea;
            --tp-background: #effcf0;
            --tp-border: #e0ebe2;
            --tp-text: #253d2e;
            --tp-muted: #738676;

            margin: 0;
            background: var(--tp-background);
            font-family: 'Plus Jakarta Sans', sans-serif;
            color: var(--tp-text);
        }

        .tm-profile-page *,
        .tm-profile-page *::before,
        .tm-profile-page *::after {
            box-sizing: border-box;
        }

        .tm-profile-page [hidden] {
            display: none !important;
        }

        .tp-container {
            width: min(94%, 1370px);
            margin: 0 auto;
            padding: 30px 0 85px;
        }

        .tp-breadcrumb {
            display: flex;
            align-items: center;
            gap: 9px;
            font-size: 11px;
            color: #738676;
            margin-bottom: 22px;
        }

        .tp-breadcrumb a {
            color: #416c50;
            text-decoration: none;
        }

        .tp-heading {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 15px;
            margin-bottom: 28px;
        }

        .tp-heading h1 {
            font-size: clamp(27px, 3vw, 36px);
            letter-spacing: -0.8px;
            font-weight: 800;
            color: #1c3427;
            margin: 0 0 8px;
        }

        .tp-heading p {
            font-size: 12px;
            line-height: 1.8;
            color: var(--tp-muted);
            margin: 0;
        }

        .tp-heading-label {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: #e2f3e3;
            color: #406f4b;
            padding: 9px 13px;
            border-radius: 999px;
            font-size: 10px;
            font-weight: 700;
        }

        .tp-alert {
            padding: 14px 18px;
            border-radius: 13px;
            background: #dff3e4;
            border: 1px solid #c5e6ce;
            color: #226241;
            margin-bottom: 18px;
            font-size: 12px;
            line-height: 1.8;
        }

        .tp-alert.error {
            background: #fff0ef;
            border-color: #f1d2cf;
            color: #a53b35;
        }

        .tp-alert ul {
            margin: 7px 0 0;
            padding-left: 20px;
        }

        /* =================================
           BANNER PROFIL
        ================================= */

        .tp-hero {
            position: relative;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 23px;
            min-height: 175px;
            padding: 31px 36px;
            background: linear-gradient(115deg, #06452e, #286348);
            border-radius: 19px;
            overflow: hidden;
            color: #fff;
            box-shadow: 0 8px 20px #06452e1a;
        }

        .tp-hero::after {
            content: "";
            position: absolute;
            width: 260px;
            height: 260px;
            border: 45px solid #ffffff0b;
            border-radius: 50%;
            right: 18%;
            top: -150px;
            pointer-events: none;
        }

        .tp-hero-left {
            display: flex;
            align-items: center;
            gap: 20px;
            min-width: 0;
            position: relative;
            z-index: 1;
        }

        .tp-avatar-container {
            position: relative;
            flex: 0 0 91px;
            width: 91px;
            height: 91px;
        }

        .tp-avatar {
            display: grid;
            place-items: center;
            width: 91px;
            height: 91px;
            border-radius: 50%;
            border: 4px solid #ffffff50;
            background: #ddf0e2;
            color: #17472f;
            font-size: 35px;
            font-weight: 800;
            overflow: hidden;
        }

        .tp-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .tp-camera-button {
            position: absolute;
            bottom: 0;
            right: -4px;
            width: 33px;
            height: 33px;
            border-radius: 50%;
            background: #dbf1df;
            color: #195b3c;
            border: 2px solid #fff;
            display: grid;
            place-items: center;
            cursor: pointer;
        }

        .tp-hero-info {
            min-width: 0;
        }

        .tp-hero-name {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 11px;
        }

        .tp-hero-name h2 {
            margin: 0;
            font-size: clamp(20px, 2.5vw, 27px);
            font-weight: 800;
            overflow-wrap: anywhere;
        }

        .tp-role-badge {
            padding: 6px 12px;
            border-radius: 999px;
            background: #cfead4;
            color: #255f3e;
            font-size: 10px;
            font-weight: 800;
        }

        .tp-hero-meta {
            display: flex;
            flex-wrap: wrap;
            gap: 9px 16px;
            margin-top: 12px;
            color: #c8e8d2;
            font-size: 11px;
            line-height: 1.8;
        }

        .tp-hero-meta span {
            overflow-wrap: anywhere;
        }

        .tp-hero-right {
            position: relative;
            z-index: 1;
            display: flex;
            flex-direction: column;
            align-items: flex-end;
            gap: 15px;
        }

        .tp-hero-status {
            background: #ffffff23;
            padding: 9px 12px;
            border-radius: 999px;
            font-size: 10px;
        }

        .tp-btn-light {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 11px 20px;
            background: #fff;
            color: #23593d;
            border-radius: 999px;
            border: 0;
            font-size: 11px;
            font-weight: 800;
            cursor: pointer;
        }

        .tp-btn-light:hover {
            background: #e8f6eb;
        }

        /* =================================
           STATISTIK
        ================================= */

        .tp-stats {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 18px;
            margin: 31px 0;
        }

        .tp-stat {
            min-width: 0;
            background: #fff;
            border: 1px solid #e5efe7;
            border-radius: 17px;
            padding: 22px;
        }

        .tp-stat-header {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            margin-bottom: 23px;
            gap: 10px;
        }

        .tp-stat-icon {
            display: grid;
            place-items: center;
            width: 43px;
            height: 43px;
            background: #e7f4e9;
            color: #286a46;
            border-radius: 12px;
            font-size: 18px;
        }

        .tp-stat-tag {
            background: #e4f0e7;
            color: #59745c;
            padding: 5px 9px;
            border-radius: 999px;
            font-size: 9px;
            font-weight: 800;
        }

        .tp-stat-label {
            display: block;
            font-size: 11px;
            color: #7a8b7f;
            margin-bottom: 7px;
        }

        .tp-stat strong {
            display: block;
            font-size: 24px;
            font-weight: 800;
            color: #213c2b;
            overflow-wrap: anywhere;
        }

        .tp-stat small {
            display: block;
            margin-top: 8px;
            font-size: 10px;
            line-height: 1.6;
            color: #758a7b;
        }

        /* =================================
           FORM INFORMASI & PASSWORD
        ================================= */

        .tp-settings {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 22px;
            align-items: start;
        }

        .tp-card {
            background: #fff;
            border: 1px solid #e5efe7;
            border-radius: 18px;
            padding: 27px;
            min-width: 0;
        }

        .tp-card-heading {
            display: flex;
            align-items: flex-start;
            gap: 12px;
            margin-bottom: 25px;
        }

        .tp-card-heading > i {
            font-size: 19px;
            color: #246341;
            margin-top: 3px;
        }

        .tp-card-heading h3 {
            margin: 0 0 6px;
            font-size: 18px;
            color: #253c2c;
            font-weight: 800;
        }

        .tp-card-heading p {
            margin: 0;
            color: #839286;
            font-size: 11px;
            line-height: 1.7;
        }

        .tp-field {
            margin-bottom: 20px;
        }

        .tp-field label {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 8px;
            font-size: 11px;
            color: #334b3b;
            font-weight: 800;
            margin-bottom: 9px;
        }

        .tp-field label small {
            font-size: 10px;
            color: #859787;
            font-weight: 500;
        }

        .tp-input-wrap {
            position: relative;
        }

        .tp-input-wrap > i {
            position: absolute;
            left: 14px;
            top: 50%;
            transform: translateY(-50%);
            color: #74947f;
            font-size: 13px;
            pointer-events: none;
        }

        .tp-input,
        .tp-textarea {
            display: block;
            width: 100%;
            padding: 14px 15px;
            min-height: 47px;
            border: 1px solid #d6e6da;
            border-radius: 11px;
            background: #edf8ef;
            color: #294b35;
            outline: none;
            font-size: 12px;
            font-family: inherit;
        }

        .tp-input-wrap .tp-input {
            padding-left: 40px;
        }

        .tp-input:focus,
        .tp-textarea:focus {
            border-color: #478b61;
            box-shadow: 0 0 0 3px #478b611c;
        }

        .tp-input[readonly] {
            color: #6d8775;
            background: #f1f6f2;
            cursor: not-allowed;
        }

        .tp-textarea {
            resize: vertical;
            min-height: 94px;
            line-height: 1.7;
        }

        .tp-field-help {
            display: block;
            margin-top: 9px;
            color: #849587;
            font-size: 10px;
            line-height: 1.7;
        }

        .tp-input-wrap.has-toggle .tp-input {
            padding-right: 49px;
        }

        .tp-show-password {
            position: absolute;
            right: 9px;
            top: 50%;
            transform: translateY(-50%);
            background: transparent;
            color: #64806d;
            border: 0;
            padding: 9px;
            cursor: pointer;
        }

        .tp-submit {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            padding: 13px 22px;
            min-height: 43px;
            border: 0;
            border-radius: 999px;
            background: #245c42;
            color: #fff;
            cursor: pointer;
            font-size: 11px;
            font-weight: 800;
            font-family: inherit;
        }

        .tp-submit:hover {
            background: #06452e;
        }

        .tp-password-meter {
            height: 6px;
            background: #e5eee6;
            border-radius: 999px;
            margin-top: 10px;
            overflow: hidden;
        }

        .tp-password-meter > span {
            display: block;
            width: 0;
            height: 100%;
            background: #cd9b3c;
            transition: width .2s;
        }

        .tp-password-label {
            display: block;
            color: #7d8d80;
            font-size: 10px;
            margin-top: 7px;
        }

        /* =================================
           KELOLA FOTO
        ================================= */

        .tp-photo-settings {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
            margin-top: 10px;
        }

        .tp-photo-settings form {
            margin: 0;
        }

        .tp-remove-avatar {
            border: 1px solid #f0d2ce;
            background: #fff5f4;
            border-radius: 999px;
            padding: 9px 13px;
            font-size: 10px;
            color: #aa4b42;
            cursor: pointer;
        }

        /* =================================
           AKTIVITAS
        ================================= */

        .tp-activity-heading {
            margin: 40px 0 17px;
        }

        .tp-activity-heading h2 {
            display: flex;
            align-items: center;
            gap: 11px;
            margin: 0 0 8px;
            font-size: 23px;
            font-weight: 800;
            color: #254330;
        }

        .tp-activity-heading p {
            margin: 0;
            color: #758978;
            font-size: 12px;
        }

        .tp-activities {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 18px;
        }

        .tp-activity-card {
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            min-width: 0;
            padding: 25px;
            background: #fff;
            border-radius: 17px;
            border: 1px solid #e5efe7;
            text-decoration: none;
            color: inherit;
            transition: transform .2s;
        }

        .tp-activity-card:hover {
            transform: translateY(-3px);
        }

        .tp-activity-card > i {
            width: 42px;
            height: 42px;
            display: grid;
            place-items: center;
            border-radius: 11px;
            background: #e9f6ec;
            color: #286b47;
            font-size: 18px;
            margin-bottom: 17px;
        }

        .tp-activity-card h3 {
            font-size: 16px;
            margin: 0 0 9px;
            color: #243e2c;
        }

        .tp-activity-card p {
            font-size: 11px;
            color: #788b7c;
            line-height: 1.8;
            margin: 0 0 21px;
            flex: 1;
        }

        .tp-activity-card strong {
            font-size: 11px;
            color: #176043;
        }

        @media (max-width: 1100px) {
            .tp-stats {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width: 800px) {
            .tp-settings {
                grid-template-columns: 1fr;
            }

            .tp-activities {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 580px) {
            .tp-container {
                width: 93%;
            }

            .tp-hero {
                padding: 23px;
            }

            .tp-hero-left {
                align-items: flex-start;
                flex-wrap: wrap;
            }

            .tp-hero-right {
                align-items: flex-start;
            }

            .tp-stats {
                gap: 12px;
            }

            .tp-stat {
                padding: 16px;
            }

            .tp-stat strong {
                font-size: 20px;
            }

            .tp-card {
                padding: 19px;
            }

            .tp-hero-meta {
                flex-direction: column;
                gap: 5px;
            }
        }
    </style>
</head>

<body class="tm-profile-page">

@include('partials.navbar')

@php
    $profileName = $user->name ?? 'Pengguna TaniMart';

    $initial = mb_strtoupper(
        mb_substr($profileName, 0, 1)
    );

    $avatarUrl = !empty($user->avatar_path)
        ? asset($user->avatar_path)
        : null;

    $joinedDate = $user->created_at
        ? $user->created_at->translatedFormat('d F Y')
        : '-';
@endphp

<main class="tp-container">

    <!-- BREADCRUMB -->

    <nav class="tp-breadcrumb" aria-label="Breadcrumb">
        <a href="{{ url('/') }}">
            <i class="fa-solid fa-house"></i>
            Beranda
        </a>

        <i class="fa-solid fa-chevron-right"></i>

        <span>Profil Saya</span>
    </nav>

    <!-- HEADER -->

    <header class="tp-heading">
        <div>
            <h1>Profil Saya</h1>

            <p>
                Kelola informasi pribadi, keamanan,
                dan aktivitas akun TaniMart kamu.
            </p>
        </div>

        <span class="tp-heading-label">
            <i class="fa-solid fa-circle-check"></i>
            Akun TaniMart
        </span>
    </header>

    <!-- NOTIFIKASI -->

    @if(session('success'))
        <div class="tp-alert" role="status">
            <i class="fa-solid fa-circle-check"></i>
            {{ session('success') }}
        </div>
    @endif

    @if($errors->any())
        <div class="tp-alert error" role="alert">
            <div>
                <strong>Ada informasi yang perlu diperbaiki:</strong>

                <ul>
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif

    <!-- BANNER PROFIL -->

    <section class="tp-hero">

        <div class="tp-hero-left">

            <div class="tp-avatar-container">

                <div class="tp-avatar">

                    @if($avatarUrl)
                        <img
                            src="{{ $avatarUrl }}"
                            alt="Foto profil {{ $profileName }}"
                        >
                    @else
                        {{ $initial }}
                    @endif

                </div>

                <button
                    type="button"
                    class="tp-camera-button"
                    id="changeAvatarButton"
                    title="Ganti foto profil"
                    aria-label="Ganti foto profil"
                >
                    <i class="fa-solid fa-camera"></i>
                </button>

            </div>

            <div class="tp-hero-info">

                <div class="tp-hero-name">
                    <h2>{{ $profileName }}</h2>

                    <span class="tp-role-badge">
                        Akun TaniMart
                    </span>
                </div>

                <div class="tp-hero-meta">

                    <span>
                        <i class="fa-regular fa-envelope"></i>
                        {{ $user->email }}
                    </span>

                    <span>
                        <i class="fa-regular fa-calendar"></i>
                        Bergabung sejak {{ $joinedDate }}
                    </span>

                    <span>
                        ID Akun #{{ $user->id }}
                    </span>

                </div>

            </div>

        </div>

        <div class="tp-hero-right">

            <span class="tp-hero-status">
                <i class="fa-solid fa-lock"></i>
                Pengaturan Akun
            </span>

            <button
                type="button"
                id="editProfileButton"
                class="tp-btn-light"
            >
                <i class="fa-solid fa-pen"></i>
                Edit Profil
            </button>

        </div>

    </section>

    <!-- UPLOAD FOTO: FORM TERPISAH -->

    <div class="tp-photo-settings">

        <form
            id="avatarUploadForm"
            action="{{ route('profil.avatar.update') }}"
            method="POST"
            enctype="multipart/form-data"
        >
            @csrf

            <input
                type="file"
                name="avatar"
                id="avatarInput"
                accept="image/jpeg,image/png,image/webp"
                required
                hidden
            >

            <small style="color:#7a8b7d;font-size:10px;">
                Klik ikon kamera untuk mengganti foto.
                Maksimal 2 MB.
            </small>
        </form>

        @if($avatarUrl)

            <form
                action="{{ route('profil.avatar.remove') }}"
                method="POST"
                onsubmit="return confirm('Hapus foto profil ini?');"
            >
                @csrf
                @method('DELETE')

                <button type="submit" class="tp-remove-avatar">
                    <i class="fa-solid fa-trash-can"></i>
                    Hapus Foto Profil
                </button>
            </form>

        @endif

    </div>

    <!-- STATISTIK ASLI DATABASE -->

    <section class="tp-stats">

        <article class="tp-stat">

            <div class="tp-stat-header">
                <span class="tp-stat-icon">
                    <i class="fa-solid fa-seedling"></i>
                </span>

                <span class="tp-stat-tag">Katalog</span>
            </div>

            <span class="tp-stat-label">Total Produk</span>

            <strong>{{ $totalProducts ?? 0 }}</strong>

            <small>
                {{ $activeProducts ?? 0 }} produk aktif
                dan tidak diarsipkan
            </small>

        </article>

        <article class="tp-stat">

            <div class="tp-stat-header">
                <span class="tp-stat-icon">
                    <i class="fa-solid fa-receipt"></i>
                </span>

                <span class="tp-stat-tag">Pesanan</span>
            </div>

            <span class="tp-stat-label">Total Pesanan Saya</span>

            <strong>{{ $totalOrders ?? 0 }}</strong>

            <small>
                {{ $completedOrders ?? 0 }} selesai,
                {{ $ongoingOrders ?? 0 }} dalam proses
            </small>

        </article>

        <article class="tp-stat">

            <div class="tp-stat-header">
                <span class="tp-stat-icon">
                    <i class="fa-solid fa-robot"></i>
                </span>

                <span class="tp-stat-tag">TaniAI</span>
            </div>

            <span class="tp-stat-label">Sesi Konsultasi TaniAI</span>

            <strong>{{ $totalAiSessions ?? 0 }}</strong>

            <small>
                Percakapan tersimpan di akun ini
            </small>

        </article>

        <article class="tp-stat">

            <div class="tp-stat-header">
                <span class="tp-stat-icon">
                    <i class="fa-solid fa-shield-halved"></i>
                </span>

                <span class="tp-stat-tag">Akun</span>
            </div>

            <span class="tp-stat-label">Status Akun</span>

            <strong>Aktif</strong>

            <small>
                Akun sedang digunakan untuk login
            </small>

        </article>

    </section>

    <!-- PENGATURAN PROFIL -->

    <section class="tp-settings">

        <!-- INFORMASI PRIBADI -->

        <article class="tp-card" id="personalInfo">

            <div class="tp-card-heading">

                <i class="fa-regular fa-user"></i>

                <div>
                    <h3>Informasi Pribadi</h3>

                    <p>
                        Perbarui informasi akun dan
                        identitas profilmu.
                    </p>
                </div>

            </div>

            <form
                action="{{ route('profil.update') }}"
                method="POST"
            >
                @csrf

                <div class="tp-field">

                    <label for="profileName">
                        Nama Lengkap
                        <small>Nama akun</small>
                    </label>

                    <div class="tp-input-wrap">
                        <i class="fa-regular fa-user"></i>

                        <input
                            type="text"
                            name="name"
                            id="profileName"
                            class="tp-input"
                            minlength="2"
                            maxlength="100"
                            value="{{ old('name', $user->name) }}"
                            required
                        >
                    </div>

                </div>

                <div class="tp-field">

                    <label for="profileEmail">
                        Alamat Email
                        <small>Tidak diubah di formulir ini</small>
                    </label>

                    <div class="tp-input-wrap">
                        <i class="fa-regular fa-envelope"></i>

                        <input
                            type="email"
                            id="profileEmail"
                            class="tp-input"
                            value="{{ $user->email }}"
                            readonly
                        >
                    </div>

                    <small class="tp-field-help">
                        Email digunakan sebagai identitas login akun.
                    </small>

                </div>

                <div class="tp-field">

                    <label for="profilePhone">
                        Nomor Telepon
                        <small>Opsional</small>
                    </label>

                    <div class="tp-input-wrap">
                        <i class="fa-solid fa-phone"></i>

                        <input
                            type="tel"
                            name="phone"
                            id="profilePhone"
                            class="tp-input"
                            maxlength="30"
                            placeholder="Contoh: 081234567890"
                            value="{{ old('phone', $user->phone) }}"
                        >
                    </div>

                </div>

                <div class="tp-field">

                    <label for="profileLocation">
                        Lokasi
                        <small>Opsional</small>
                    </label>

                    <div class="tp-input-wrap">
                        <i class="fa-solid fa-location-dot"></i>

                        <input
                            type="text"
                            name="location"
                            id="profileLocation"
                            class="tp-input"
                            maxlength="150"
                            placeholder="Contoh: Denpasar, Bali"
                            value="{{ old('location', $user->location) }}"
                        >
                    </div>

                </div>

                <div class="tp-field">

                    <label for="profileBio">
                        Bio Singkat
                        <small>Maksimal 160 karakter</small>
                    </label>

                    <textarea
                        name="bio"
                        id="profileBio"
                        class="tp-textarea"
                        rows="3"
                        maxlength="160"
                        placeholder="Ceritakan sedikit tentang dirimu..."
                    >{{ old('bio', $user->bio) }}</textarea>

                </div>

                <button class="tp-submit" type="submit">
                    <i class="fa-solid fa-floppy-disk"></i>
                    Simpan Perubahan
                </button>

            </form>

        </article>

        <!-- KEAMANAN AKUN -->

        <article class="tp-card">

            <div class="tp-card-heading">

                <i class="fa-solid fa-shield-halved"></i>

                <div>
                    <h3>Keamanan Akun</h3>

                    <p>
                        Perbarui password secara berkala
                        untuk membantu menjaga keamanan akun.
                    </p>
                </div>

            </div>

            <form
                action="{{ route('profil.password.update') }}"
                method="POST"
                autocomplete="off"
            >
                @csrf

                <div class="tp-field">

                    <label for="currentPassword">
                        Password Saat Ini
                    </label>

                    <div class="tp-input-wrap has-toggle">
                        <i class="fa-solid fa-lock"></i>

                        <input
                            type="password"
                            name="current_password"
                            id="currentPassword"
                            class="tp-input"
                            autocomplete="current-password"
                            required
                        >

                        <button
                            type="button"
                            class="tp-show-password"
                            data-toggle-password="currentPassword"
                            aria-label="Tampilkan password saat ini"
                        >
                            <i class="fa-regular fa-eye"></i>
                        </button>
                    </div>

                </div>

                <div class="tp-field">

                    <label for="newPassword">
                        Password Baru
                    </label>

                    <div class="tp-input-wrap has-toggle">
                        <i class="fa-solid fa-key"></i>

                        <input
                            type="password"
                            name="password"
                            id="newPassword"
                            class="tp-input"
                            minlength="8"
                            autocomplete="new-password"
                            required
                        >

                        <button
                            type="button"
                            class="tp-show-password"
                            data-toggle-password="newPassword"
                            aria-label="Tampilkan password baru"
                        >
                            <i class="fa-regular fa-eye"></i>
                        </button>
                    </div>

                    <div class="tp-password-meter">
                        <span id="passwordMeter"></span>
                    </div>

                    <small
                        id="passwordStrengthLabel"
                        class="tp-password-label"
                    >
                        Gunakan minimal 8 karakter.
                    </small>

                </div>

                <div class="tp-field">

                    <label for="passwordConfirmation">
                        Konfirmasi Password Baru
                    </label>

                    <div class="tp-input-wrap has-toggle">
                        <i class="fa-solid fa-check"></i>

                        <input
                            type="password"
                            name="password_confirmation"
                            id="passwordConfirmation"
                            class="tp-input"
                            minlength="8"
                            autocomplete="new-password"
                            required
                        >

                        <button
                            type="button"
                            class="tp-show-password"
                            data-toggle-password="passwordConfirmation"
                            aria-label="Tampilkan konfirmasi password"
                        >
                            <i class="fa-regular fa-eye"></i>
                        </button>
                    </div>

                    <small class="tp-field-help">
                        Ulangi password baru dengan tepat.
                    </small>

                </div>

                <button class="tp-submit" type="submit">
                    <i class="fa-solid fa-key"></i>
                    Perbarui Password
                </button>

            </form>

        </article>

    </section>

    <!-- AKTIVITAS PENGGUNA -->

    <header class="tp-activity-heading">

        <h2>
            <i class="fa-solid fa-table-cells-large"></i>
            Aktivitas Saya
        </h2>

        <p>
            Akses aktivitas dan transaksi kamu di TaniMart.
        </p>

    </header>

    <section class="tp-activities">

        <a
            href="{{ route('products.my') }}"
            class="tp-activity-card"
        >

            <i class="fa-solid fa-store"></i>

            <h3>Produk Saya</h3>

            <p>
                Kelola produk pertanian yang kamu jual,
                pantau stok, perbarui harga, serta
                aktifkan atau arsipkan produk.
            </p>

            <strong>
                Buka Seller Center
                <i class="fa-solid fa-arrow-right"></i>
            </strong>

        </a>

        <a
            href="{{ route('pesanan.saya') }}"
            class="tp-activity-card"
        >

            <i class="fa-solid fa-bag-shopping"></i>

            <h3>Riwayat Pesanan</h3>

            <p>
                Lihat transaksi pembelianmu,
                periksa status pesanan,
                dan pantau proses pengiriman.
            </p>

            <strong>
                Lihat Semua Pesanan
                <i class="fa-solid fa-arrow-right"></i>
            </strong>

        </a>

        <a
            href="{{ route('chat.index') }}"
            class="tp-activity-card"
        >

            <i class="fa-regular fa-comments"></i>

            <h3>Obrolan Saya</h3>

            <p>
                Lanjutkan percakapan dengan
                pembeli atau penjual melalui
                fitur pesan TaniMart.
            </p>

            <strong>
                Buka Obrolan
                <i class="fa-solid fa-arrow-right"></i>
            </strong>

        </a>

    </section>

<section style="background:white;border:1px solid #dce5de;border-radius:16px;padding:24px;margin-top:24px" id="rekening-refund">
    <form action="{{ route('refund.account.update') }}" method="POST">
        @csrf
        @method('PUT')
        @include('auth.refund-fields', ['refundUser' => $user])
        <button type="submit" class="tp-btn">Simpan rekening refund</button>
    </form>
</section>
</main>

@include('partials.footer')

<script>
document.addEventListener('DOMContentLoaded', function () {

    // ==========================================
    // TOMBOL EDIT PROFIL
    // ==========================================

    const editProfileButton =
        document.getElementById('editProfileButton');

    const personalInfo =
        document.getElementById('personalInfo');

    if (editProfileButton && personalInfo) {

        editProfileButton.addEventListener('click', function () {

            personalInfo.scrollIntoView({
                behavior: 'smooth',
                block: 'start'
            });

            setTimeout(function () {
                document.getElementById('profileName').focus();
            }, 300);

        });

    }

    // ==========================================
    // UPLOAD FOTO PROFIL
    // ==========================================

    const changeAvatarButton =
        document.getElementById('changeAvatarButton');

    const avatarInput =
        document.getElementById('avatarInput');

    const avatarUploadForm =
        document.getElementById('avatarUploadForm');

    if (changeAvatarButton && avatarInput && avatarUploadForm) {

        changeAvatarButton.addEventListener('click', function () {
            avatarInput.click();
        });

        avatarInput.addEventListener('change', function () {

            if (!avatarInput.files.length) {
                return;
            }

            const file = avatarInput.files[0];

            const allowed = [
                'image/jpeg',
                'image/png',
                'image/webp'
            ];

            if (!allowed.includes(file.type)) {
                alert('Pilih foto JPEG, PNG, atau WebP.');
                avatarInput.value = '';
                return;
            }

            if (file.size > 2 * 1024 * 1024) {
                alert('Ukuran foto maksimal 2 MB.');
                avatarInput.value = '';
                return;
            }

            avatarUploadForm.submit();

        });

    }

    // ==========================================
    // TAMPILKAN / SEMBUNYIKAN PASSWORD
    // ==========================================

    document.querySelectorAll('[data-toggle-password]')
        .forEach(function (button) {

            button.addEventListener('click', function () {

                const targetId =
                    button.getAttribute('data-toggle-password');

                const input =
                    document.getElementById(targetId);

                if (!input) {
                    return;
                }

                const showing =
                    input.type === 'password';

                input.type = showing ? 'text' : 'password';

                button.innerHTML = showing
                    ? '<i class="fa-regular fa-eye-slash"></i>'
                    : '<i class="fa-regular fa-eye"></i>';

            });

        });

    // ==========================================
    // INDIKATOR PANJANG / VARIASI PASSWORD
    // Hanya panduan tampilan, bukan validasi server.
    // ==========================================

    const newPassword =
        document.getElementById('newPassword');

    const meter =
        document.getElementById('passwordMeter');

    const strengthLabel =
        document.getElementById('passwordStrengthLabel');

    if (newPassword && meter && strengthLabel) {

        newPassword.addEventListener('input', function () {

            const value = newPassword.value;

            if (value.length === 0) {
                meter.style.width = '0%';
                strengthLabel.textContent =
                    'Gunakan minimal 8 karakter.';
                return;
            }

            let score = 0;

            if (value.length >= 8) score++;
            if (value.length >= 12) score++;
            if (/[a-z]/.test(value) && /[A-Z]/.test(value)) score++;
            if (/\d/.test(value) && /[^a-zA-Z0-9]/.test(value)) score++;

            const percentage = score * 25;

            meter.style.width = percentage + '%';

            if (score <= 1) {
                meter.style.background = '#d67560';
                strengthLabel.textContent =
                    'Password masih sederhana.';
            } else if (score <= 2) {
                meter.style.background = '#d6a443';
                strengthLabel.textContent =
                    'Tambahkan variasi karakter.';
            } else {
                meter.style.background = '#35885d';
                strengthLabel.textContent =
                    'Variasi karakter sudah baik.';
            }

        });

    }

});
</script>

</body>
</html>
