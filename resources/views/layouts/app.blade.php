<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <!-- Favicons -->
    <link rel="icon" href="/favicon.ico?v=2" sizes="any">
    <link rel="icon" type="image/png" sizes="32x32" href="/icon-32.png?v=2">
    <link rel="icon" type="image/png" sizes="16x16" href="/icon-16.png?v=2">
    <link rel="apple-touch-icon" href="/apple-touch-icon.png?v=2">
    <title>@yield('title', 'Alexa - Refined Hydration')</title>
    <meta name="description" content="@yield('meta_description', 'Alexa creates premium, minimal insulated drinkware designed for considered daily routines.')">

    <script>document.documentElement.classList.add('js-ready');</script>

    <!-- Fonts: Playfair Display & Inter only -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Playfair+Display:ital,wght@0,400;0,500;0,600;1,400&display=swap" rel="stylesheet">

    <!-- Styles -->
    <style>
        :root {
            /* Existing site tokens (preserved for other pages) */
            --font-sans: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
            --font-serif: 'Playfair Display', Georgia, Cambria, 'Times New Roman', Times, serif;
            --color-bg: var(--bone);
            --color-surface: #F8F8F6;
            --color-surface-subtle: #F2F2EF;
            --color-text-main: #141414;
            --color-text-muted: #666663;
            --color-text-subtle: #999996;
            --color-border: var(--line);
            --color-border-dark: #141414;
            --color-accent: #8E8D88;

            /* Editorial landing & shared chrome tokens */
            --bone: #efede8;
            --stone: #dcd9d3;
            --ink: #101010;
            --mid: #66635d;
            --mid-light: #8a8781;
            --line: rgba(16, 16, 16, 0.14);
            --nav: 96px;
        }

        *, *::before, *::after {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        html {
            overflow-x: clip;
            scroll-behavior: auto;
            scroll-padding-top: calc(var(--nav) + 12px);
        }

        body {
            font-family: var(--font-sans);
            background-color: var(--color-bg);
            color: var(--ink);
            line-height: 1.6;
            overflow-x: clip;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
        }

        body.is-landing {
            background-color: var(--bone);
        }

        .serif {
            font-family: var(--font-serif);
        }

        a {
            color: inherit;
            text-decoration: none;
        }

        img {
            max-width: 100%;
            height: auto;
            display: block;
        }

        button {
            font-family: inherit;
            cursor: pointer;
            border: none;
            background: none;
        }

        .wrap {
            max-width: 1440px;
            margin: 0 auto;
            padding: 0 clamp(18px, 3.4vw, 44px);
        }

        .lbl {
            font-family: var(--font-sans);
            font-weight: 500;
            font-size: 10px;
            line-height: 1;
            letter-spacing: 0.22em;
            text-transform: uppercase;
        }

        .container-custom {
            width: 100%;
            max-width: 1360px;
            margin-left: auto;
            margin-right: auto;
            padding-left: 1.5rem;
            padding-right: 1.5rem;
        }

        @media (min-width: 768px) {
            .container-custom {
                padding-left: 2.5rem;
                padding-right: 2.5rem;
            }
        }

        @media (min-width: 1280px) {
            .container-custom {
                padding-left: 3.5rem;
                padding-right: 3.5rem;
            }
        }

        section[id] {
            scroll-margin-top: calc(var(--nav) + 12px);
        }

        /* ── Announcement Bar (above nav, not sticky) ─────────────────── */
        .ann {
            background: var(--ink);
            color: var(--bone);
            overflow: hidden;
        }

        .ann-row {
            display: flex;
            width: max-content;
        }

        .ann-tk {
            display: flex;
            align-items: center;
            flex: 0 0 auto;
            gap: 52px;
            padding-right: 52px;
            animation: tick 34s linear infinite;
            font-family: var(--font-sans);
            font-weight: 500;
            font-size: 10px;
            line-height: 1;
            letter-spacing: 0.2em;
            text-transform: uppercase;
            padding-top: 9px;
            padding-bottom: 9px;
            white-space: nowrap;
        }

        @keyframes tick {
            from { transform: translateX(0); }
            to { transform: translateX(-100%); }
        }

        .ann:hover .ann-tk,
        .ann:focus-within .ann-tk {
            animation-play-state: paused;
        }

        .ann-tk i {
            font-style: normal;
            opacity: 0.5;
        }

        .ann-tk a {
            text-decoration: none;
        }

        .ann-tk a:hover {
            text-decoration: underline;
            text-underline-offset: 3px;
        }

        .ann-tk a:focus-visible {
            outline: 2px solid var(--bone);
            outline-offset: 3px;
        }

        /* ── Sticky Navbar ───────────────────────────────────────────── */
        .site-nav {
            position: sticky;
            top: 0;
            z-index: 60;
            background: rgba(239, 237, 232, 0.9);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            border-bottom: 1px solid var(--line);
        }

        .nav-bar {
            display: grid;
            grid-template-columns: 1fr auto 1fr;
            align-items: center;
            gap: 20px;
            height: var(--nav);
        }

        .nav-brand-wrap {
            justify-self: start;
        }

        .nav-brand {
            font-family: var(--font-serif);
            font-size: 1.875rem;
            letter-spacing: -0.02em;
            color: var(--ink);
            font-weight: 500;
            line-height: 1;
            display: inline-block;
        }

        .nav-center {
            justify-self: center;
        }

        .nav-shop-link,
        .nav-util-link {
            font-family: var(--font-sans);
            font-weight: 500;
            font-size: 11px;
            line-height: 1;
            letter-spacing: 0.16em;
            text-transform: uppercase;
            color: var(--ink);
            position: relative;
            padding: 6px 0;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            white-space: nowrap;
        }

        .nav-shop-link::after,
        .nav-util-link::after {
            content: "";
            position: absolute;
            left: 0;
            right: 0;
            bottom: 0;
            height: 1px;
            background: var(--ink);
            transform: scaleX(0);
            transform-origin: right;
            transition: transform 0.4s cubic-bezier(0.6, 0, 0.2, 1);
        }

        .nav-shop-link:hover::after,
        .nav-shop-link.is-active::after,
        .nav-util-link:hover::after {
            transform: scaleX(1);
            transform-origin: left;
        }

        .nav-util {
            justify-self: end;
            display: flex;
            gap: 22px;
            justify-content: flex-end;
            align-items: center;
        }

        .nav-account-icon {
            display: none;
            width: 18px;
            height: 18px;
            stroke: currentColor;
            fill: none;
            stroke-width: 1.6;
            stroke-linecap: round;
            stroke-linejoin: round;
        }

        @media (max-width: 480px) {
            .nav-account-text {
                display: none;
            }
            .nav-account-icon {
                display: inline-block;
            }
            .nav-util {
                gap: 16px;
            }
        }

        .site-nav a:focus-visible,
        .site-nav button:focus-visible {
            outline: 2px solid var(--ink);
            outline-offset: 4px;
        }

        .cart-count-num {
            display: inline-block;
            font-weight: 600;
            font-variant-numeric: tabular-nums;
            transition: transform 0.3s cubic-bezier(0.2, 0.8, 0.3, 1);
        }

        .cart-count-num.is-pulsing {
            transform: scale(1.25);
        }

        /* Nav Scroll Progress Bar */
        #prog {
            position: absolute;
            left: 0;
            bottom: -1px;
            height: 2px;
            width: 100%;
            background: var(--ink);
            transform: scaleX(0);
            transform-origin: left;
            will-change: transform;
            z-index: 2;
            pointer-events: none;
        }

        /* Profile Dropdown */
        .nav-profile-dropdown-wrap {
            position: relative;
            display: inline-flex;
            align-items: center;
        }

        .profile-dropdown-menu {
            position: absolute;
            top: calc(100% + 0.75rem);
            right: 0;
            min-width: 220px;
            background: var(--color-surface);
            border: 1px solid var(--color-border);
            box-shadow: 0 12px 32px rgba(0, 0, 0, 0.08);
            padding: 0.75rem 0;
            opacity: 0;
            visibility: hidden;
            transform: translateY(-6px);
            transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1);
            z-index: 70;
        }

        .profile-dropdown-menu.open {
            opacity: 1;
            visibility: visible;
            transform: translateY(0);
        }

        .profile-dropdown-header {
            padding: 0.5rem 1.25rem 0.625rem;
            display: flex;
            flex-direction: column;
            gap: 0.125rem;
        }

        .profile-name {
            font-size: 0.8125rem;
            font-weight: 600;
            color: var(--color-text-main);
        }

        .profile-email {
            font-size: 0.75rem;
            color: var(--color-text-muted);
            word-break: break-all;
        }

        .profile-dropdown-divider {
            height: 1px;
            background: var(--color-border);
            margin: 0.375rem 0;
        }

        .profile-dropdown-item {
            width: 100%;
            display: flex;
            align-items: center;
            padding: 0.625rem 1.25rem;
            font-size: 0.8125rem;
            color: var(--color-text-main);
            background: none;
            border: none;
            text-align: left;
            cursor: pointer;
            transition: background-color 0.15s ease, color 0.15s ease;
            font-family: var(--font-sans);
        }

        .profile-dropdown-item:hover {
            background-color: var(--color-surface-subtle);
            color: #842029;
        }

        /* ── Shared landing-style buttons (ink slide hover) ─────────── */
        .btn {
            display: inline-block;
            background: var(--ink);
            color: var(--bone);
            padding: 16px 34px;
            font: 500 11px/1 'Inter', sans-serif;
            letter-spacing: .2em;
            text-transform: uppercase;
            border: none;
            cursor: pointer;
            text-decoration: none;
        }
        .btn span { position: relative; z-index: 2; display: block; transition: transform .45s cubic-bezier(.6,0,.2,1); }

        .btn,
        .btn-editorial-primary,
        .filter-tab.active {
            position: relative;
            overflow: hidden;
            isolation: isolate;
        }
        .btn::before,
        .btn-editorial-primary::before,
        .filter-tab.active::before {
            content: '';
            position: absolute;
            inset: 0;
            background: #2e2e2e;
            z-index: -1;
            transform: translateY(101%);
            transition: transform .45s cubic-bezier(.6,0,.2,1);
        }
        @media (hover: hover) {
            .btn:hover:not(:disabled)::before,
            .btn-editorial-primary:hover:not(:disabled)::before,
            .filter-tab.active:hover:not(:disabled)::before {
                transform: translateY(0);
            }
        }
        .btn:focus-visible,
        .btn-editorial-primary:focus-visible,
        .filter-tab.active:focus-visible {
            outline: 2px solid var(--ink);
            outline-offset: 2px;
        }
        .btn:disabled,
        .btn-editorial-primary:disabled,
        .filter-tab.active:disabled {
            opacity: .45;
            cursor: not-allowed;
        }
        .btn:disabled::before,
        .btn-editorial-primary:disabled::before,
        .filter-tab.active:disabled::before {
            display: none;
        }

        .btn-line {
            font: 500 11px/1 'Inter', sans-serif;
            letter-spacing: .2em;
            text-transform: uppercase;
            padding-bottom: 5px;
            border-bottom: 1px solid var(--ink);
            position: relative;
            display: inline-block;
            text-decoration: none;
            color: var(--ink);
        }
        .btn-line::after { content: ''; position: absolute; left: 0; bottom: -1px; width: 100%; height: 1px; background: var(--ink); transform: scaleX(0); transform-origin: right; transition: transform .45s cubic-bezier(.6,0,.2,1); }
        .btn-line:hover::after { transform: scaleX(1); transform-origin: left; }
        .btn-line:focus-visible { outline: 2px solid var(--ink); outline-offset: 4px; }

        /* ── Card image zoom ─────────────────────────────────────────── */
        .card-img-wrap { overflow: hidden; }
        .card-img-wrap img { transition: transform 1s cubic-bezier(.2,.8,.3,1); }
        .card-img-wrap:hover img { transform: scale(1.05); }

        /* ── Global focus-visible ─────────────────────────────────────── */
        :focus-visible { outline: 2px solid var(--ink); outline-offset: 3px; }

        /* ── Reduced motion ───────────────────────────────────────────── */
        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after { transition: none !important; animation: none !important; }
        }

        /* ── Shared Buttons & Utilities (used on other pages) ─────────── */
        .btn-editorial {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.75rem;
            padding: 1rem 2.25rem;
            font-size: 0.8125rem;
            text-transform: uppercase;
            letter-spacing: 0.14em;
            font-weight: 500;
            transition: all 0.3s cubic-bezier(0.16, 1, 0.3, 1);
            cursor: pointer;
        }

        .btn-editorial-primary {
            background-color: var(--color-text-main);
            color: #FFFFFF;
            border: 1px solid var(--color-text-main);
        }

        .btn-editorial-outline {
            background-color: transparent;
            color: var(--color-text-main);
            border: 1px solid var(--color-text-main);
        }

        .btn-editorial-outline:hover {
            background-color: var(--color-text-main);
            color: #FFFFFF;
        }

        .eyebrow {
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 0.18em;
            color: var(--color-text-muted);
            margin-bottom: 0.75rem;
            display: block;
        }

        /* Flash Alerts */
        .alert-toast {
            padding: 1rem 1.5rem;
            font-size: 0.875rem;
            margin-bottom: 2rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-radius: 2px;
        }

        .alert-toast.alert-success {
            background-color: #F0F5F0;
            border: 1px solid #D5E5D3;
            color: #2D5A27;
        }

        .alert-toast.alert-error {
            background-color: #FDF2F2;
            border: 1px solid #F8D7DA;
            color: #842029;
        }

        .alert-toast.alert-info {
            background-color: #F0F4F8;
            border: 1px solid #D0DCE5;
            color: #1A365D;
        }

        /* ── Footer (light --bone) ───────────────────────────────────── */
        .site-footer {
            background-color: var(--bone);
            color: var(--ink);
            border-top: 1px solid var(--line);
            padding: clamp(40px, 6vh, 72px) 0 32px;
        }

        .footer-cols {
            display: grid;
            grid-template-columns: 1.6fr 1fr 1fr;
            gap: clamp(20px, 3vw, 44px);
            margin-bottom: 44px;
        }

        .footer-cols.has-help {
            grid-template-columns: 1.6fr 1fr 1fr 1fr;
        }

        .footer-brand {
            font-family: var(--font-serif);
            font-size: 1.875rem;
            font-weight: 500;
            letter-spacing: -0.02em;
            line-height: 1;
            display: inline-block;
            margin-bottom: 14px;
            color: var(--ink);
        }

        .footer-desc {
            font-size: 13px;
            line-height: 1.9;
            color: var(--mid);
            max-width: 34ch;
        }

        .footer-email {
            display: inline-block;
            margin-top: 12px;
            font-size: 13px;
            color: #4a4741;
        }

        .footer-social {
            display: flex;
            align-items: center;
            gap: 14px;
            margin-top: 20px;
        }

        .footer-social-link,
        .footer-social-inert {
            width: 40px;
            height: 40px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: var(--ink);
        }

        .footer-social-inert {
            cursor: default;
        }

        .footer-social-link {
            transition: opacity 0.4s cubic-bezier(0.6, 0, 0.2, 1);
        }

        .footer-social-link:hover {
            opacity: 0.6;
        }

        .site-footer .footer-social-link:focus-visible {
            outline: 2px solid var(--ink);
            outline-offset: 2px;
        }

        .footer-heading {
            font-family: var(--font-sans);
            font-weight: 700;
            font-size: 11px;
            letter-spacing: 0.2em;
            text-transform: uppercase;
            color: var(--ink);
            margin-bottom: 16px;
        }

        .footer-links {
            list-style: none;
        }

        .footer-links li {
            margin-bottom: 2px;
        }

        .footer-link {
            display: inline-block;
            padding: 5px 0;
            font-size: 13.5px;
            color: #4a4741;
            position: relative;
            transition: color 0.3s ease;
        }

        .footer-link::after {
            content: "";
            position: absolute;
            left: 0;
            right: 0;
            bottom: 3px;
            height: 1px;
            background: var(--ink);
            transform: scaleX(0);
            transform-origin: right;
            transition: transform 0.4s cubic-bezier(0.6, 0, 0.2, 1);
        }

        .footer-link:hover {
            color: var(--ink);
        }

        .footer-link:hover::after {
            transform: scaleX(1);
            transform-origin: left;
        }

        .site-footer a:focus-visible {
            outline: 2px solid var(--ink);
            outline-offset: 3px;
        }

        .footer-bottom {
            border-top: 1px solid var(--line);
            padding-top: 22px;
            display: flex;
            justify-content: space-between;
            gap: 18px;
            flex-wrap: wrap;
            font-size: 11.5px;
            color: var(--mid);
        }

        @media (max-width: 820px) {
            .footer-cols,
            .footer-cols.has-help {
                grid-template-columns: 1fr 1fr;
            }
            .footer-brand-col {
                grid-column: 1 / -1;
            }
        }

        /* SVG Icons */
        .icon {
            display: inline-block;
            width: 1.25rem;
            height: 1.25rem;
            stroke-width: 1.5;
            stroke: currentColor;
            fill: none;
            stroke-linecap: round;
            stroke-linejoin: round;
            vertical-align: middle;
        }

        @media (prefers-reduced-motion: reduce) {
            .ann-tk {
                animation: none !important;
            }
            .ann-tk[aria-hidden="true"] {
                display: none;
            }
            .ann-row {
                width: 100%;
                justify-content: center;
            }
            .ann-tk {
                padding-right: 0;
            }
            .nav-shop-link::after,
            .nav-util-link::after,
            .footer-link::after,
            .cart-count-num {
                transition: none !important;
            }
        }
    </style>
    @stack('styles')
</head>
<body class="@yield('body_class', '')">
    @php
        $storeConfig = config('store');
        $landingCopy = config('landing');

        $announcementItems = [];
        if (!empty($storeConfig['shippingMinSpend'])) {
            $announcementItems[] = ['text' => 'Free shipping over ' . $storeConfig['shippingMinSpend'], 'href' => null];
        }
        if (!empty($storeConfig['warrantyDays'])) {
            $announcementItems[] = ['text' => $storeConfig['warrantyDays'] . '-day warranty', 'href' => null];
        }
        $announcementItems[] = [
            'text' => $landingCopy['announcement']['newCollection'] ?? 'New: Alexa Hydration Collection',
            'href' => route('home') . '#palette',
        ];
        if (!empty($storeConfig['paymentMethods'])) {
            $announcementItems[] = ['text' => 'Secure payment · ' . $storeConfig['paymentMethods'], 'href' => null];
        }

        // Repeat messages inside each track so one track is wider than wide viewports
        $trackRepeat = max(4, (int) ceil(8 / max(1, count($announcementItems))));

        $cartItemCount = 0;
        if (auth()->check() && auth()->user()->cart) {
            $cartItemCount = auth()->user()->cart->itemsCount();
        }
    @endphp

    <!-- Announcement Bar (above nav, not sticky) -->
    <div class="ann" role="region" aria-label="Store announcements">
        <div class="ann-row">
            <div class="ann-tk">
                @for ($r = 0; $r < $trackRepeat; $r++)
                    @foreach ($announcementItems as $item)
                        @if ($item['href'])
                            <a href="{{ $item['href'] }}">{{ $item['text'] }}</a>
                        @else
                            <span>{{ $item['text'] }}</span>
                        @endif
                        <i aria-hidden="true">/</i>
                    @endforeach
                @endfor
            </div>
            <div class="ann-tk" aria-hidden="true">
                @for ($r = 0; $r < $trackRepeat; $r++)
                    @foreach ($announcementItems as $item)
                        @if ($item['href'])
                            <a href="{{ $item['href'] }}" tabindex="-1">{{ $item['text'] }}</a>
                        @else
                            <span>{{ $item['text'] }}</span>
                        @endif
                        <i>/</i>
                    @endforeach
                @endfor
            </div>
        </div>
    </div>

    <!-- Sticky Navbar -->
    <nav class="site-nav" aria-label="Primary navigation">
        <div class="wrap nav-bar">
            <!-- Left: Brand Logo -->
            <div class="nav-brand-wrap">
                <a href="{{ route('home') }}" class="nav-brand" id="nav-brand-logo">Alexa</a>
            </div>

            <!-- Center: Single SHOP link -->
            <div class="nav-center">
                <a href="{{ route('products.index') }}"
                   class="nav-shop-link {{ request()->routeIs('products.*') ? 'is-active' : '' }}"
                   id="nav-all-products">SHOP</a>
            </div>

            <!-- Right: ACCOUNT & CART (n) -->
            <div class="nav-util">
                @auth
                    <div class="nav-profile-dropdown-wrap" id="profile-dropdown-wrap">
                        <button type="button"
                                class="nav-util-link"
                                id="nav-profile-btn"
                                aria-label="Account"
                                aria-expanded="false">
                            <span class="nav-account-text">ACCOUNT</span>
                            <svg class="nav-account-icon" viewBox="0 0 24 24" aria-hidden="true">
                                <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                                <circle cx="12" cy="7" r="4"></circle>
                            </svg>
                        </button>
                        <div class="profile-dropdown-menu" id="profile-dropdown-menu">
                            <div class="profile-dropdown-header">
                                <span class="profile-name">{{ auth()->user()->name }}</span>
                                <span class="profile-email">{{ auth()->user()->email }}</span>
                            </div>
                            <div class="profile-dropdown-divider"></div>
                            <a href="{{ route('orders.index') }}" class="profile-dropdown-item" id="link-my-orders" style="color: #141414; font-weight: 500;">
                                <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" style="margin-right: 0.5rem; opacity: 0.7;">
                                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                                    <polyline points="14 2 14 8 20 8"></polyline>
                                    <line x1="16" y1="13" x2="8" y2="13"></line>
                                    <line x1="16" y1="17" x2="8" y2="17"></line>
                                    <polyline points="10 9 9 9 8 9"></polyline>
                                </svg>
                                My Orders
                            </a>
                            <div class="profile-dropdown-divider"></div>
                            @if(auth()->user()->isAdmin())
                                <a href="{{ route('admin.dashboard') }}" class="profile-dropdown-item" id="link-admin-dashboard" style="color: #141414; font-weight: 500;">
                                    <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" style="margin-right: 0.5rem; opacity: 0.7;">
                                        <rect x="3" y="3" width="7" height="7"></rect>
                                        <rect x="14" y="3" width="7" height="7"></rect>
                                        <rect x="14" y="14" width="7" height="7"></rect>
                                        <rect x="3" y="14" width="7" height="7"></rect>
                                    </svg>
                                    Admin Dashboard
                                </a>
                                <div class="profile-dropdown-divider"></div>
                            @endif
                            <form action="{{ route('logout') }}" method="POST" style="margin: 0;">
                                @csrf
                                <button type="submit" class="profile-dropdown-item" id="btn-dropdown-logout">
                                    <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" style="margin-right: 0.5rem; opacity: 0.7;">
                                        <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
                                        <polyline points="16 17 21 12 16 7"></polyline>
                                        <line x1="21" y1="12" x2="9" y2="12"></line>
                                    </svg>
                                    Sign Out
                                </button>
                            </form>
                        </div>
                    </div>
                @else
                    <a href="{{ route('login') }}" class="nav-util-link" id="nav-login-btn" aria-label="Account">
                        <span class="nav-account-text">ACCOUNT</span>
                        <svg class="nav-account-icon" viewBox="0 0 24 24" aria-hidden="true">
                            <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                            <circle cx="12" cy="7" r="4"></circle>
                        </svg>
                    </a>
                @endauth

                <a href="{{ route('cart.index') }}" class="nav-util-link" id="nav-cart-btn" aria-label="Cart">
                    CART (<span class="cart-count-num" id="cart-badge-count">{{ $cartItemCount }}</span>)
                </a>
            </div>
        </div>
        <i id="prog" aria-hidden="true"></i>
    </nav>

    <!-- Main Content Area -->
    <main>
        @if(session('success') || session('error') || session('info'))
            <div class="container-custom" style="padding-top: 1.5rem;">
                @if(session('success'))
                    <div class="alert-toast alert-success" id="flash-success">
                        <span>{{ session('success') }}</span>
                        <button type="button" onclick="this.parentElement.remove()" style="font-size: 1.25rem; line-height: 1; color: inherit;">&times;</button>
                    </div>
                @endif

                @if(session('error'))
                    <div class="alert-toast alert-error" id="flash-error">
                        <span>{{ session('error') }}</span>
                        <button type="button" onclick="this.parentElement.remove()" style="font-size: 1.25rem; line-height: 1; color: inherit;">&times;</button>
                    </div>
                @endif

                @if(session('info'))
                    <div class="alert-toast alert-info" id="flash-info">
                        <span>{{ session('info') }}</span>
                        <button type="button" onclick="this.parentElement.remove()" style="font-size: 1.25rem; line-height: 1; color: inherit;">&times;</button>
                    </div>
                @endif
            </div>
        @endif

        @yield('content')
    </main>

    <!-- Footer -->
    @php
        $helpLinks = is_array($storeConfig['helpLinks'] ?? null) ? $storeConfig['helpLinks'] : [];
        $socialConfig = is_array($storeConfig['social'] ?? null) ? $storeConfig['social'] : [];
        $socialItems = [
            'instagram' => ['label' => 'Instagram', 'url' => $socialConfig['instagram'] ?? null],
            'tiktok' => ['label' => 'TikTok', 'url' => $socialConfig['tiktok'] ?? null],
            'whatsapp' => ['label' => 'WhatsApp', 'url' => $socialConfig['whatsapp'] ?? null],
        ];
        $hasAnySocial = collect($socialItems)->contains(fn ($item) => !empty($item['url']));
    @endphp
    <footer class="site-footer">
        <div class="wrap">
            <div class="footer-cols {{ count($helpLinks) > 0 ? 'has-help' : '' }}">
                <!-- Brand -->
                <div class="footer-brand-col">
                    <a href="{{ route('home') }}" class="footer-brand">Alexa</a>
                    <p class="footer-desc">
                        {{ $landingCopy['footer']['description'] }}
                    </p>
                    <div class="footer-social" @if($hasAnySocial) aria-label="Social media" @else aria-hidden="true" @endif>
                        @foreach($socialItems as $key => $item)
                            @php
                                $svg = match($key) {
                                    'instagram' => '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2" y="2" width="20" height="20" rx="5" ry="5"></rect><path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z"></path><line x1="17.5" y1="6.5" x2="17.51" y2="6.5"></line></svg>',
                                    'tiktok' => '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 12a4 4 0 1 0 4 4V4a5 5 0 0 0 5 5"></path></svg>',
                                    'whatsapp' => '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 21l1.65-3.8a9 9 0 1 1 3.4 2.9L3 21"></path><path d="M9 10a.5.5 0 0 0 1 0V9a.5.5 0 0 0-1 0v1a5 5 0 0 0 5 5h1a.5.5 0 0 0 0-1h-1a.5.5 0 0 0 0 1"></path></svg>',
                                };
                            @endphp
                            @if(!empty($item['url']))
                                <a href="{{ $item['url'] }}" target="_blank" rel="noopener noreferrer" aria-label="{{ $item['label'] }}" class="footer-social-link">{!! $svg !!}</a>
                            @else
                                <span aria-hidden="true" class="footer-social-inert">{!! $svg !!}</span>
                            @endif
                        @endforeach
                    </div>
                    @if(!empty($storeConfig['contactEmail']))
                        <a href="mailto:{{ $storeConfig['contactEmail'] }}" class="footer-email footer-link">{{ $storeConfig['contactEmail'] }}</a>
                    @endif
                </div>

                <!-- Collections -->
                <div>
                    <h4 class="footer-heading">Collections</h4>
                    <ul class="footer-links">
                        <li><a href="{{ route('products.index', ['collection' => 'alexa-core']) }}" class="footer-link">Alexa Core</a></li>
                        <li><a href="{{ route('products.index', ['collection' => 'alexa-active']) }}" class="footer-link">Alexa Active</a></li>
                        <li><a href="{{ route('products.index', ['collection' => 'alexa-trek']) }}" class="footer-link">Alexa Trek</a></li>
                    </ul>
                </div>

                <!-- Explore -->
                <div>
                    <h4 class="footer-heading">Explore</h4>
                    <ul class="footer-links">
                        <li><a href="{{ route('products.index') }}" class="footer-link">All Products</a></li>
                        <li><a href="{{ route('cart.index') }}" class="footer-link">Cart</a></li>
                        <li><a href="{{ route('home') }}#story" class="footer-link">Story</a></li>
                        <li><a href="{{ route('home') }}#material" class="footer-link">Materials</a></li>
                    </ul>
                </div>

                <!-- Help (only when helpLinks is non-empty) -->
                @if(count($helpLinks) > 0)
                    <div>
                        <h4 class="footer-heading">Help</h4>
                        <ul class="footer-links">
                            @foreach($helpLinks as $helpLink)
                                @if(!empty($helpLink['label']) && !empty($helpLink['href']) && $helpLink['href'] !== '#')
                                    <li><a href="{{ $helpLink['href'] }}" class="footer-link">{{ $helpLink['label'] }}</a></li>
                                @endif
                            @endforeach
                        </ul>
                    </div>
                @endif
            </div>

            <div class="footer-bottom">
                <span>&copy; {{ date('Y') }} Alexa. All rights reserved.</span>
                <span>{{ $landingCopy['footer']['tagline'] }}</span>
            </div>
        </div>
    </footer>

    <!-- Shared Scripts: Profile Dropdown, Cart Count Pulse, Fallback Progress Bar -->
    <script>
        (function () {
            // Profile dropdown toggle
            const profileBtn = document.getElementById('nav-profile-btn');
            const profileDropdown = document.getElementById('profile-dropdown-menu');

            if (profileBtn && profileDropdown) {
                profileBtn.addEventListener('click', function (e) {
                    e.stopPropagation();
                    const isOpen = profileDropdown.classList.toggle('open');
                    profileBtn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
                });

                document.addEventListener('click', function (event) {
                    if (!profileBtn.contains(event.target) && !profileDropdown.contains(event.target)) {
                        profileDropdown.classList.remove('open');
                        profileBtn.setAttribute('aria-expanded', 'false');
                    }
                });

                document.addEventListener('keydown', function (e) {
                    if (e.key === 'Escape' && profileDropdown.classList.contains('open')) {
                        profileDropdown.classList.remove('open');
                        profileBtn.setAttribute('aria-expanded', 'false');
                        profileBtn.focus();
                    }
                });
            }

            // Global cart count updater with pulse
            window.alexaUpdateCartCount = function (newCount) {
                const badge = document.getElementById('cart-badge-count');
                if (!badge) return;
                const prev = parseInt(badge.textContent, 10) || 0;
                badge.textContent = String(newCount);
                if (newCount > prev && !matchMedia('(prefers-reduced-motion: reduce)').matches) {
                    badge.classList.remove('is-pulsing');
                    void badge.offsetWidth;
                    badge.classList.add('is-pulsing');
                    setTimeout(() => badge.classList.remove('is-pulsing'), 320);
                }
            };

            // Fallback progress bar for non-landing pages (landing page runs a single unified rAF scroll pass)
            if (!document.body.classList.contains('is-landing') && !matchMedia('(prefers-reduced-motion: reduce)').matches) {
                const bar = document.getElementById('prog');
                if (bar) {
                    let q = false;
                    const updateProg = () => {
                        q = false;
                        const h = document.documentElement.scrollHeight - innerHeight;
                        bar.style.transform = `scaleX(${h > 0 ? Math.min(1, Math.max(0, scrollY / h)) : 0})`;
                    };
                    addEventListener('scroll', () => {
                        if (!q) {
                            q = true;
                            requestAnimationFrame(updateProg);
                        }
                    }, { passive: true });
                    updateProg();
                }
            }
        })();
    </script>
    @stack('scripts')
</body>
</html>
