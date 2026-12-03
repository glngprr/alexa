@extends('layouts.app')

@section('title', 'Alexa - Refined Hydration')
@section('meta_description', 'Alexa creates premium, minimal insulated drinkware designed for considered daily routines.')
@section('body_class', 'is-landing')

@php
    $storeConfig = config('store');
    $landingCopy = config('landing');

    // Catalog-derived metrics (never hardcoded)
    $productCount = $products->count();
    $seriesCount = $collections->count();

    $mlValues = $products->map(function ($p) {
        if (preg_match('/(\d+)/', (string) $p->capacity, $m)) {
            return (int) $m[1];
        }
        return null;
    })->filter()->values();

    $minMl = $mlValues->min() ?? 0;
    $maxMl = $mlValues->max() ?? 0;

    // Best of Alexa: Alexa Forma, Alexa Sora, Alexa Flow, Alexa Rover (in order)
    $featuredSlugs = $landingCopy['featured']['productSlugs'] ?? [];
    $featuredProducts = collect($featuredSlugs)
        ->map(fn ($slug) => $products->firstWhere('slug', $slug))
        ->filter()
        ->values();

    if ($featuredProducts->isEmpty()) {
        $featuredProducts = $products->take(4);
    }

    // Service row items (only render when configured or always-on)
    $serviceItems = [];
    if (!empty($storeConfig['dispatchHours'])) {
        $serviceItems[] = [
            'title' => 'Fast delivery',
            'text' => 'Dispatched within ' . $storeConfig['dispatchHours'] . ' hours, tracked.',
        ];
    }
    if (!empty($storeConfig['warrantyDays'])) {
        $serviceItems[] = [
            'title' => 'Warranty',
            'text' => $storeConfig['warrantyDays'] . '-day warranty on every bottle.',
        ];
    }
    $serviceItems[] = [
        'title' => $landingCopy['service']['madeToLastTitle'],
        'text' => $landingCopy['service']['madeToLastBody'],
    ];
    if (!empty($storeConfig['paymentMethods'])) {
        $serviceItems[] = [
            'title' => 'Secure payment',
            'text' => $storeConfig['paymentMethods'],
        ];
    }

    // Optional hero bottle cut-out slot (null → wordmark-only hero)
    $heroBottleSrc = 'images/assets/hero-bottle.webp';
    $heroBottleFallback = 'images/assets/hero-bottle.png';
@endphp

@push('styles')
<style>
    /* ── Shared Landing Buttons ──────────────────────────────────────── */
    .btn {
        display: inline-block;
        background: var(--ink);
        color: var(--bone);
        padding: 16px 34px;
        font-family: var(--font-sans);
        font-weight: 500;
        font-size: 11px;
        line-height: 1;
        letter-spacing: 0.2em;
        text-transform: uppercase;
        position: relative;
        overflow: hidden;
        isolation: isolate;
    }

    .btn span {
        position: relative;
        z-index: 2;
        display: block;
        transition: transform 0.45s cubic-bezier(0.6, 0, 0.2, 1);
    }

    .btn::before {
        content: "";
        position: absolute;
        inset: 0;
        background: #2e2e2e;
        z-index: 1;
        transform: translateY(101%);
        transition: transform 0.45s cubic-bezier(0.6, 0, 0.2, 1);
    }

    .btn:hover::before {
        transform: translateY(0);
    }

    .btn:focus-visible,
    .btn-line:focus-visible {
        outline: 2px solid var(--ink);
        outline-offset: 4px;
    }

    .btn-line {
        font-family: var(--font-sans);
        font-weight: 500;
        font-size: 11px;
        line-height: 1;
        letter-spacing: 0.2em;
        text-transform: uppercase;
        padding-bottom: 5px;
        border-bottom: 1px solid var(--ink);
        position: relative;
        display: inline-block;
    }

    .btn-line::after {
        content: "";
        position: absolute;
        left: 0;
        bottom: -1px;
        width: 100%;
        height: 1px;
        background: var(--ink);
        transform: scaleX(0);
        transform-origin: right;
        transition: transform 0.45s cubic-bezier(0.6, 0, 0.2, 1);
    }

    .btn-line:hover::after {
        transform: scaleX(1);
        transform-origin: left;
    }

    /* Section Headings: Playfair Display 400, sentence case, tight leading */
    .ed-heading {
        font-family: var(--font-serif);
        font-weight: 400;
        letter-spacing: -0.02em;
        line-height: 1.02;
        text-transform: none;
    }

    /* ── 1 · HERO ────────────────────────────────────────────────────── */
    #hero {
        --ann: 28px;
        --avail: calc(100svh - var(--nav) - var(--ann));
        --wm: min(clamp(96px, 22vw, 340px), calc(var(--avail) * 0.46));
        --bottle-h: min(calc(var(--wm) * 1.45), calc(var(--avail) * 0.58));
        position: relative;
        min-height: var(--avail);
        display: flex;
        flex-direction: column;
        justify-content: center;
        overflow: hidden;
        padding: clamp(20px, 4vh, 48px) 0 clamp(26px, 5vh, 60px);
    }

    #hero > .wrap {
        position: relative;
        width: 100%;
    }

    #hero .stage {
        position: relative;
        width: 100%;
        display: grid;
        place-items: center;
        min-height: max(min(58vh, 560px), calc(var(--bottle-h) + 32px));
    }

    #hero .word {
        position: absolute;
        inset: 0;
        display: grid;
        place-items: center;
        pointer-events: none;
    }

    #hero .word.back {
        z-index: 1;
        will-change: transform;
    }

    #hero .word h1 {
        font-family: var(--font-serif);
        font-weight: 400;
        font-size: var(--wm);
        letter-spacing: -0.03em;
        line-height: 0.9;
        white-space: nowrap;
        color: var(--ink);
        display: flex;
        justify-content: center;
    }

    /* Generous vertical padding inside overflow mask so ascenders never clip */
    #hero .char-mask {
        display: inline-block;
        overflow: hidden;
        padding-top: 0.12em;
        padding-bottom: 0.16em;
        margin-top: -0.12em;
        margin-bottom: -0.16em;
        vertical-align: bottom;
    }

    #hero .char-inner {
        display: inline-block;
    }

    .js-ready #hero .char-inner {
        transform: translateY(105%);
        transition: transform 1.1s cubic-bezier(0.19, 1, 0.22, 1);
    }

    .js-ready #hero .char-inner.on {
        transform: translateY(0);
    }

    #hero .model-wrap {
        position: absolute;
        left: calc(50% + var(--wm) * 0.212);
        top: 50%;
        translate: -50% -50%;
        z-index: 2;
        pointer-events: none;
    }

    #hero .model-wrap picture {
        display: block;
    }

    #hero .model {
        display: block;
        height: var(--bottle-h);
        width: auto;
        filter: drop-shadow(0 calc(var(--wm) * 0.05) calc(var(--wm) * 0.10) rgba(16, 16, 16, 0.18));
        will-change: transform;
    }

    #hero .tl {
        position: absolute;
        left: clamp(18px, 3.4vw, 44px);
        top: clamp(6px, 2vh, 22px);
        z-index: 4;
    }

    #hero .tl p {
        font-family: var(--font-sans);
        font-weight: 500;
        font-size: 12px;
        line-height: 1.9;
        letter-spacing: 0.24em;
        text-transform: uppercase;
        color: var(--ink);
        max-width: 195px;
    }

    #hero .tl .rule {
        width: 52px;
        height: 1px;
        background: var(--ink);
        margin-top: 12px;
    }

    #hero .br {
        position: absolute;
        right: clamp(18px, 3.4vw, 44px);
        bottom: clamp(52px, 9vh, 86px);
        z-index: 4;
        text-align: right;
    }

    #hero .br p {
        font-family: var(--font-sans);
        font-weight: 500;
        font-size: 11px;
        line-height: 1.9;
        letter-spacing: 0.24em;
        text-transform: uppercase;
        color: var(--ink);
    }

    #hero .acts {
        position: relative;
        z-index: 4;
        display: flex;
        gap: 18px;
        align-items: center;
        margin-top: clamp(14px, 3vh, 30px);
        flex-wrap: wrap;
    }

    @media (max-width: 820px) {
        #hero {
            --wm: clamp(72px, 24vw, 140px);
            --bottle-h: min(calc(var(--wm) * 1.45), calc(var(--avail) * 0.40));
        }

        #hero .stage {
            min-height: max(min(36vh, 280px), calc(var(--bottle-h) + 32px));
        }

        #hero .tl,
        #hero .br {
            position: static;
            text-align: left;
            margin-bottom: 14px;
        }
    }

    /* ── 2 · SERIES STRIP (ink) ──────────────────────────────────────── */
    #series {
        background: var(--ink);
        color: var(--bone);
        padding: clamp(28px, 5vh, 54px) 0;
    }

    #series .row {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: clamp(16px, 3vw, 48px);
    }

    #series a {
        display: grid;
        grid-template-columns: auto 1fr;
        gap: clamp(14px, 1.8vw, 26px);
        align-items: center;
        padding: 6px 0;
    }

    #series a:focus-visible {
        outline: 2px solid var(--bone);
        outline-offset: 6px;
    }

    #series .ph {
        width: clamp(78px, 7vw, 104px);
        aspect-ratio: 3 / 4;
        overflow: hidden;
        background: #e4e1dc;
        flex: 0 0 auto;
    }

    #series .ph img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        object-position: center;
        transition: transform 0.8s cubic-bezier(0.2, 0.8, 0.3, 1);
    }

    #series a:hover .ph img {
        transform: scale(1.09);
    }

    #series h3 {
        font-family: var(--font-serif);
        font-weight: 400;
        font-size: clamp(20px, 1.9vw, 26px);
        letter-spacing: -0.02em;
        line-height: 1.05;
        margin-bottom: 6px;
        color: var(--bone);
    }

    #series p {
        font-size: 12.5px;
        color: rgba(239, 237, 232, 0.72);
        margin-bottom: 10px;
        max-width: 36ch;
        line-height: 1.5;
    }

    #series .go {
        font-family: var(--font-sans);
        font-weight: 500;
        font-size: 10.5px;
        line-height: 1;
        letter-spacing: 0.18em;
        text-transform: uppercase;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        color: var(--bone);
    }

    #series .go i {
        font-style: normal;
        transition: transform 0.4s cubic-bezier(0.6, 0, 0.2, 1);
        display: inline-block;
    }

    #series a:hover .go i {
        transform: translateX(6px);
    }

    @media (max-width: 860px) {
        #series .row {
            grid-template-columns: 1fr;
            gap: 18px;
        }
    }

    /* ── 3 · THE PALETTE (split, image bleeds) ───────────────────────── */
    #palette {
        position: relative;
        background: var(--stone);
        overflow: hidden;
    }

    #palette .grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        align-items: center;
        min-height: min(78vh, 660px);
    }

    #palette .copy {
        padding: clamp(34px, 6vh, 72px) clamp(20px, 4vw, 60px);
        position: relative;
        z-index: 2;
    }

    #palette .kick {
        margin-bottom: 16px;
        color: #54514c;
    }

    #palette h2 {
        font-size: clamp(40px, 6vw, 88px);
        color: var(--ink);
    }

    #palette p {
        margin-top: 18px;
        max-width: 34ch;
        color: #4a4741;
        font-size: 14.5px;
        line-height: 1.65;
    }

    #palette .btn {
        margin-top: clamp(20px, 3.4vh, 34px);
    }

    #palette .shot {
        position: relative;
        align-self: stretch;
        overflow: hidden;
    }

    #palette .shot img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        object-position: 70% 40%;
    }

    @media (max-width: 860px) {
        #palette .grid {
            grid-template-columns: 1fr;
        }

        #palette .shot {
            aspect-ratio: 4 / 3;
            order: -1;
        }
    }

    /* ── 4 · SERVICE ROW ─────────────────────────────────────────────── */
    #service {
        border-top: 1px solid var(--line);
        border-bottom: 1px solid var(--line);
    }

    #service .row {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
        gap: clamp(14px, 2.6vw, 36px);
        padding: clamp(22px, 3.4vh, 34px) 0;
    }

    #service h4 {
        font-family: var(--font-sans);
        font-weight: 700;
        font-size: 12px;
        letter-spacing: 0.14em;
        text-transform: uppercase;
        color: var(--ink);
        margin-bottom: 5px;
    }

    #service p {
        font-size: 12.5px;
        color: var(--mid);
    }

    @media (max-width: 820px) {
        #service .row {
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 20px;
        }
    }

    /* ── 5 · BEST OF ALEXA (#shop) ───────────────────────────────────── */
    #shop {
        padding: clamp(40px, 7vh, 86px) 0 clamp(48px, 8vh, 96px);
    }

    #shop .hd {
        display: flex;
        justify-content: space-between;
        align-items: flex-end;
        gap: 20px;
        margin-bottom: clamp(20px, 3.4vh, 34px);
        flex-wrap: wrap;
    }

    #shop h2 {
        font-size: clamp(28px, 3.4vw, 44px);
        color: var(--ink);
    }

    #shop .grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: clamp(12px, 1.8vw, 26px);
    }

    .card {
        position: relative;
    }

    .card .ph {
        position: relative;
        aspect-ratio: 4 / 5;
        overflow: hidden;
        background: #e4e1dc;
    }

    .card .ph > a {
        display: block;
        width: 100%;
        height: 100%;
    }

    .card .ph img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        object-position: center;
        transition: transform 1s cubic-bezier(0.2, 0.8, 0.3, 1);
    }

    .card.is-sold-out .ph img {
        opacity: 0.6;
    }

    .card:hover .ph img {
        transform: scale(1.05);
    }

    .card .add {
        position: absolute;
        left: 10px;
        right: 10px;
        bottom: 10px;
        z-index: 3;
        background: var(--ink);
        color: var(--bone);
        border: 0;
        cursor: pointer;
        padding: 12px;
        font-family: var(--font-sans);
        font-weight: 500;
        font-size: 10px;
        line-height: 1;
        letter-spacing: 0.2em;
        text-transform: uppercase;
        opacity: 0;
        transform: translateY(12px);
        overflow: hidden;
        isolation: isolate;
        transition:
            opacity 0.45s cubic-bezier(0.2, 0.8, 0.3, 1),
            transform 0.45s cubic-bezier(0.2, 0.8, 0.3, 1);
    }

    .card .add::before {
        content: '';
        position: absolute;
        inset: 0;
        background: #2e2e2e;
        z-index: -1;
        transform: translateY(101%);
        transition: transform 0.45s cubic-bezier(0.6, 0, 0.2, 1);
    }

    @media (hover: hover) {
        .card .add:hover:not(:disabled)::before {
            transform: translateY(0);
        }
    }

    .card .add:disabled {
        cursor: not-allowed;
        opacity: 0.45;
    }

    .card .add:disabled::before {
        display: none;
    }

    .card:hover .add,
    .card:focus-within .add {
        opacity: 1;
        transform: none;
    }

    /* Touch devices: always show Add to cart without requiring hover */
    @media (hover: none) {
        .card .add {
            opacity: 1;
            transform: none;
        }
    }

    .card .add:focus-visible,
    .card a:focus-visible {
        outline: 2px solid var(--ink);
        outline-offset: 3px;
    }

    .card .meta {
        padding-top: 12px;
        display: flex;
        justify-content: space-between;
        gap: 12px;
        align-items: baseline;
    }

    .card .nm {
        font-family: var(--font-serif);
        font-weight: 400;
        font-size: 18px;
        line-height: 1.25;
        color: var(--ink);
        display: inline-block;
    }

    .card .ct {
        font-family: var(--font-sans);
        font-size: 11px;
        color: var(--mid);
        letter-spacing: 0.08em;
        text-transform: uppercase;
        margin-top: 4px;
    }

    .card .pr {
        font-family: var(--font-sans);
        font-weight: 600;
        font-size: 13.5px;
        font-variant-numeric: tabular-nums;
        color: var(--ink);
        white-space: nowrap;
    }

    .card .swatches {
        display: flex;
        align-items: center;
        gap: 6px;
        margin-top: 8px;
    }

    .card .swatch {
        width: 10px;
        height: 10px;
        border-radius: 50%;
        border: 1px solid rgba(16, 16, 16, 0.25);
        display: inline-block;
    }

    @media (max-width: 1000px) {
        #shop .grid {
            grid-template-columns: repeat(2, 1fr);
        }
    }

    /* ── 6 · LOOKBOOK ────────────────────────────────────────────────── */
    #lookbook {
        padding: clamp(44px, 7vh, 90px) 0 clamp(30px, 5vh, 60px);
    }

    #lookbook .lhd {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: clamp(20px, 4vw, 60px);
        align-items: end;
        margin-bottom: clamp(24px, 4vh, 46px);
    }

    #lookbook h2 {
        font-size: clamp(34px, 5vw, 72px);
        color: var(--ink);
    }

    #lookbook .lhd p {
        color: var(--mid);
        max-width: 36ch;
        font-size: 14px;
        line-height: 1.65;
    }

    #lookbook .lgrid {
        display: grid;
        grid-template-columns: repeat(12, 1fr);
        gap: clamp(12px, 1.8vw, 26px);
        align-items: start;
    }

    #lookbook .lg-a {
        grid-column: 1 / 6;
    }

    #lookbook .lg-b {
        grid-column: 6 / 13;
        margin-top: clamp(28px, 7vw, 96px);
    }

    #lookbook .lg-c {
        grid-column: 3 / 8;
        margin-top: clamp(16px, 3vw, 44px);
    }

    #lookbook .ph {
        overflow: hidden;
        background: #e4e1dc;
    }

    #lookbook .lg-a .ph { aspect-ratio: 3 / 4; }
    #lookbook .lg-b .ph { aspect-ratio: 4 / 3; }
    #lookbook .lg-c .ph { aspect-ratio: 1 / 1; }

    /* Separate .zoom wrapper so hover scale never conflicts with scroll scrub on img */
    #lookbook .zoom {
        width: 100%;
        height: 100%;
        transition: transform 1.1s cubic-bezier(0.2, 0.8, 0.3, 1);
    }

    #lookbook figure:hover .zoom {
        transform: scale(1.04);
    }

    #lookbook img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        clip-path: inset(calc((1 - var(--p, 1)) * 42%) 0 0 0);
        transform: scale(calc(1 + (1 - var(--p, 1)) * 0.06));
    }

    #lookbook figcaption {
        margin-top: 12px;
        font-family: var(--font-sans);
        font-weight: 500;
        font-size: 10.5px;
        line-height: 1;
        letter-spacing: 0.18em;
        text-transform: uppercase;
        color: var(--mid);
        display: flex;
        gap: 10px;
    }

    #lookbook figcaption span {
        color: var(--ink);
    }

    @media (max-width: 820px) {
        #lookbook .lhd {
            grid-template-columns: 1fr;
        }
        #lookbook .lgrid {
            grid-template-columns: 1fr;
        }
        #lookbook .lg-a,
        #lookbook .lg-b,
        #lookbook .lg-c {
            grid-column: 1 / -1;
            margin-top: 0;
        }
    }

    /* ── 7 · THE MATERIAL ────────────────────────────────────────────── */
    #material {
        background: var(--stone);
    }

    #material .cgrid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        align-items: stretch;
    }

    #material .ccopy {
        padding: clamp(34px, 6vh, 80px) clamp(20px, 4vw, 64px);
        align-self: center;
    }

    #material h2 {
        font-size: clamp(32px, 4.2vw, 58px);
        margin-bottom: 16px;
        color: var(--ink);
    }

    #material p {
        color: #4a4741;
        max-width: 34ch;
        font-size: 14px;
        line-height: 1.65;
    }

    #material dl {
        margin-top: 26px;
        border-top: 1px solid rgba(16, 16, 16, 0.18);
    }

    #material dl div {
        display: flex;
        justify-content: space-between;
        gap: 14px;
        padding: 11px 0;
        border-bottom: 1px solid rgba(16, 16, 16, 0.1);
        font-size: 12.5px;
    }

    #material dt {
        font-weight: 600;
        color: var(--ink);
    }

    #material dd {
        color: #5a574f;
    }

    #material .cshot {
        position: relative;
        overflow: hidden;
        min-height: min(62vh, 520px);
    }

    #material .cshot img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        object-position: 62% center;
    }

    @media (max-width: 820px) {
        #material .cgrid {
            grid-template-columns: 1fr;
        }
    }

    /* ── 8 · DESIGN PHILOSOPHY (#story) ──────────────────────────────── */
    #story {
        background: var(--ink);
        color: var(--bone);
    }

    #story .agrid {
        max-width: 1600px;
        margin: 0 auto;
        display: grid;
        grid-template-columns: 1fr 1fr;
        align-items: stretch;
    }

    #story .ashot {
        overflow: hidden;
        aspect-ratio: 1 / 1;
    }

    #story .ashot img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        object-position: 25% 50%;
    }

    #story .acopy {
        padding: clamp(34px, 6vh, 80px) clamp(20px, 4vw, 64px);
        align-self: center;
    }

    #story h2 {
        font-size: clamp(32px, 4.2vw, 58px);
        margin-bottom: 16px;
        color: var(--bone);
    }

    #story p {
        color: rgba(239, 237, 232, 0.72);
        max-width: 34ch;
        font-size: 14px;
        line-height: 1.65;
    }

    #story .acount {
        margin-top: 32px;
        display: flex;
        gap: clamp(20px, 4vw, 52px);
        flex-wrap: wrap;
        border-top: 1px solid rgba(239, 237, 232, 0.16);
        padding-top: 22px;
    }

    #story .acount b {
        display: block;
        font-family: var(--font-serif);
        font-weight: 400;
        font-size: clamp(32px, 3.6vw, 48px);
        font-variant-numeric: tabular-nums;
        line-height: 1;
        margin-bottom: 6px;
        color: var(--bone);
    }

    #story .acount span {
        font-family: var(--font-sans);
        font-size: 9.5px;
        letter-spacing: 0.18em;
        text-transform: uppercase;
        color: rgba(239, 237, 232, 0.65);
    }

    @media (max-width: 820px) {
        #story .agrid {
            grid-template-columns: 1fr;
        }
    }

    /* ── 9 · NEWSLETTER (#newsletter) ────────────────────────────────── */
    #newsletter {
        padding: clamp(46px, 8vh, 100px) 0;
        text-align: center;
    }

    #newsletter h2 {
        font-size: clamp(30px, 4.4vw, 60px);
        margin-bottom: 14px;
        color: var(--ink);
    }

    #newsletter p {
        color: var(--mid);
        max-width: 40ch;
        margin: 0 auto 28px;
        font-size: 14px;
        line-height: 1.65;
    }

    #newsletter form {
        display: flex;
        gap: 8px;
        justify-content: center;
        flex-wrap: wrap;
    }

    #newsletter input {
        flex: 1;
        min-width: min(300px, 80vw);
        max-width: 380px;
        padding: 16px 18px;
        border: 1px solid var(--line);
        background: transparent;
        font-family: var(--font-sans);
        font-weight: 400;
        font-size: 14px;
        color: var(--ink);
    }

    #newsletter input:focus {
        outline: 2px solid var(--ink);
        outline-offset: 2px;
    }

    #newsletter .nl-status {
        margin-top: 16px;
        font-family: var(--font-sans);
        font-weight: 500;
        font-size: 10.5px;
        line-height: 1;
        letter-spacing: 0.18em;
        text-transform: uppercase;
        opacity: 0;
        transition: opacity 0.45s ease;
        min-height: 1em;
    }

    #newsletter .nl-status.on {
        opacity: 1;
    }

    /* ── REVEAL & HERO MOTION (only hidden when .js-ready is on html) ─── */
    .js-ready .rv {
        opacity: 0;
        transform: translateY(26px);
        transition:
            opacity 0.9s cubic-bezier(0.22, 0.61, 0.36, 1),
            transform 0.9s cubic-bezier(0.22, 0.61, 0.36, 1);
    }

    .js-ready .rv.in {
        opacity: 1;
        transform: none;
    }

    .js-ready .hv {
        opacity: 0;
        transform: translateY(30px);
    }

    .js-ready .hv.on {
        opacity: 1;
        transform: none;
        transition:
            opacity 1s cubic-bezier(0.19, 1, 0.22, 1),
            transform 1.1s cubic-bezier(0.19, 1, 0.22, 1);
    }

    @media (prefers-reduced-motion: reduce) {
        * {
            animation: none !important;
            transition: none !important;
        }
        .js-ready .rv,
        .js-ready .hv,
        .js-ready #hero .char-inner {
            opacity: 1 !important;
            transform: none !important;
        }
        #lookbook img {
            clip-path: none !important;
            transform: none !important;
        }
    }
</style>
@endpush

@section('content')
<!-- 1 · HERO -->
<header id="hero">
    <div class="wrap">
        <div class="tl hv" id="h1">
            <p>{!! nl2br(e($landingCopy['hero']['topLeft'])) !!}</p>
            <div class="rule" aria-hidden="true"></div>
        </div>

        <div class="stage">
            <div class="word back">
                <h1 aria-label="Alexa" id="hero-wordmark">@foreach (['A', 'l', 'e', 'x', 'a'] as $ch)<span class="char-mask"><span class="char-inner" aria-hidden="true">{{ $ch }}</span></span>@endforeach</h1>
            </div>
            @if ($heroBottleSrc)
                <div class="model-wrap hv" id="hm-wrap">
                    <picture>
                        <source srcset="{{ asset($heroBottleSrc) }}" type="image/webp">
                        <img
                            class="model"
                            id="hm"
                            src="{{ asset($heroBottleFallback) }}"
                            width="438"
                            height="1449"
                            alt="Alexa stainless steel bottle with a black carry handle"
                            loading="eager"
                            fetchpriority="high"
                            decoding="async"
                        >
                    </picture>
                </div>
            @endif
        </div>

        <div class="br hv" id="h2">
            <p>{!! nl2br(e($landingCopy['hero']['bottomRight'])) !!}</p>
        </div>

        <div class="acts hv" id="h3">
            <a href="{{ route('products.index') }}" class="btn" id="hero-cta-explore">
                <span>{{ $landingCopy['hero']['primaryCta'] }}</span>
            </a>
            <a href="#palette" class="btn-line" id="hero-cta-palette">
                {{ $landingCopy['hero']['secondaryCta'] }}
            </a>
        </div>
    </div>
</header>

<!-- 2 · SERIES STRIP (black) -->
<section id="series" aria-label="Product series">
    <div class="wrap row">
        @foreach ($landingCopy['series'] as $s)
            <a href="{{ route('products.index', ['collection' => $s['slug']]) }}"
               class="rv"
               id="series-card-{{ $s['slug'] }}">
                <div class="ph">
                    <img src="{{ asset($s['image']) }}" alt="{{ $s['alt'] }}" loading="lazy" width="104" height="139">
                </div>
                <div>
                    <h3>{{ $s['title'] }}</h3>
                    <p>{{ $s['description'] }}</p>
                    <span class="go">{{ $s['cta'] }} <i aria-hidden="true">&rarr;</i></span>
                </div>
            </a>
        @endforeach
    </div>
</section>

<!-- 3 · THE PALETTE (split, image bleeds) -->
<section id="palette" aria-labelledby="palette-heading">
    <div class="grid">
        <div class="copy">
            <div class="kick lbl rv">{{ $landingCopy['palette']['label'] }}</div>
            <h2 class="ed-heading rv" id="palette-heading">{!! nl2br(e($landingCopy['palette']['heading'])) !!}</h2>
            <p class="rv">{{ $landingCopy['palette']['body'] }}</p>
            <a href="{{ route('products.index') }}" class="btn rv">
                <span>{{ $landingCopy['palette']['cta'] }}</span>
            </a>
        </div>
        <div class="shot">
            <img
                id="paletteImg"
                src="{{ asset($landingCopy['palette']['image']) }}"
                alt="{{ $landingCopy['palette']['alt'] }}"
                loading="lazy"
                width="2000"
                height="1560"
            >
        </div>
    </div>
</section>

<!-- 4 · SERVICE ROW -->
<section id="service" aria-label="Store commitments">
    <div class="wrap row">
        @foreach ($serviceItems as $svc)
            <div class="rv">
                <h4>{{ $svc['title'] }}</h4>
                <p>{{ $svc['text'] }}</p>
            </div>
        @endforeach
    </div>
</section>

<!-- 5 · BEST OF ALEXA (#shop) -->
<section id="shop" aria-labelledby="shop-heading">
    <div class="wrap">
        <div class="hd">
            <h2 class="ed-heading rv" id="shop-heading">{{ $landingCopy['featured']['heading'] }}</h2>
            <a href="{{ route('products.index') }}" class="btn-line rv" id="home-view-all-link">
                VIEW ALL {{ $productCount }}
            </a>
        </div>

        <div class="grid" id="featured-grid">
            @foreach ($featuredProducts as $product)
                @php
                    $defaultVar = $product->defaultVariant();
                    $activeVariants = $product->variants->where('status', 'active');
                    $inStockVar = $activeVariants->first(fn ($v) => $v->isInStock());
                    $targetVariant = ($defaultVar && $defaultVar->isInStock()) ? $defaultVar : ($inStockVar ?? $defaultVar);
                    $isInStock = $activeVariants->some(fn ($v) => $v->isInStock());
                    $minPrice = $activeVariants->min('price') ?? ($targetVariant?->price ?? 0);
                @endphp
                <article class="card rv {{ !$isInStock ? 'is-sold-out' : '' }}" id="featured-product-{{ $product->slug }}">
                    <div class="ph">
                        <a href="{{ route('products.show', $product) }}" aria-label="View {{ $product->name }}">
                            @if ($defaultVar && $defaultVar->image)
                                <img
                                    src="{{ asset($defaultVar->image) }}"
                                    alt="{{ $product->name }} in {{ $defaultVar->color_name }}"
                                    loading="lazy"
                                    width="1024"
                                    height="1280"
                                >
                            @endif
                        </a>
                        @if ($isInStock && $targetVariant)
                            <button
                                type="button"
                                class="add js-add-to-cart"
                                data-variant-id="{{ $targetVariant->id }}"
                            >ADD TO CART</button>
                        @else
                            <button type="button" class="add" disabled>SOLD OUT</button>
                        @endif
                    </div>

                    <div class="meta">
                        <div>
                            <a href="{{ route('products.show', $product) }}" class="nm">{{ $product->name }}</a>
                            <div class="ct">{{ strtoupper($product->collection->name ?? 'Alexa') }} &middot; {{ strtoupper($product->capacity) }}</div>
                            @if ($activeVariants->isNotEmpty())
                                <div class="swatches" aria-label="Available colors">
                                    @foreach ($activeVariants as $variant)
                                        <span
                                            class="swatch"
                                            style="background-color: {{ $variant->color_hex }};"
                                            title="{{ $variant->color_name }}"
                                        ></span>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                        <div class="pr">Rp {{ number_format($minPrice, 0, ',', '.') }}</div>
                    </div>
                </article>
            @endforeach
        </div>
    </div>
</section>

<!-- 6 · LOOKBOOK -->
<section id="lookbook" aria-labelledby="lookbook-heading">
    <div class="wrap">
        <div class="lhd">
            <div>
                <div class="lbl rv" style="margin-bottom: 14px; color: var(--mid);">{{ $landingCopy['lookbook']['label'] }}</div>
                <h2 class="ed-heading rv" id="lookbook-heading">{!! nl2br(e($landingCopy['lookbook']['heading'])) !!}</h2>
            </div>
            <p class="rv">{{ $landingCopy['lookbook']['body'] }}</p>
        </div>

        <div class="lgrid">
            @foreach ($landingCopy['lookbook']['plates'] as $plate)
                <figure class="{{ $plate['class'] }} rv" data-scrub="" data-speed="{{ $plate['speed'] }}">
                    <div class="ph">
                        <div class="zoom">
                            <img
                                src="{{ asset($plate['image']) }}"
                                alt="{{ $plate['alt'] }}"
                                style="object-position: {{ $plate['objectPosition'] }};"
                                loading="lazy"
                            >
                        </div>
                    </div>
                    <figcaption>
                        <span>{{ $plate['number'] }}</span> {{ $plate['caption'] }}
                    </figcaption>
                </figure>
            @endforeach
        </div>
    </div>
</section>

<!-- 7 · THE MATERIAL -->
<section id="material" aria-labelledby="material-heading">
    <div class="cgrid">
        <div class="ccopy">
            <div class="lbl rv" style="margin-bottom: 16px; color: var(--mid);">{{ $landingCopy['material']['label'] }}</div>
            <h2 class="ed-heading rv" id="material-heading">{!! nl2br(e($landingCopy['material']['heading'])) !!}</h2>
            <p class="rv">{{ $landingCopy['material']['body'] }}</p>
            <dl class="rv">
                @foreach ($landingCopy['material']['specs'] as $spec)
                    <div>
                        <dt>{{ $spec['term'] }}</dt>
                        <dd>{{ $spec['value'] }}</dd>
                    </div>
                @endforeach
                <div>
                    <dt>Capacity</dt>
                    <dd>{{ $minMl }} &ndash; {{ $maxMl }} ml</dd>
                </div>
            </dl>
        </div>
        <figure class="cshot rv" data-speed="0.05">
            <img
                src="{{ asset($landingCopy['material']['image']) }}"
                alt="{{ $landingCopy['material']['alt'] }}"
                loading="lazy"
            >
        </figure>
    </div>
</section>

<!-- 8 · DESIGN PHILOSOPHY (#story) -->
<section id="story" aria-labelledby="story-heading">
    <div class="agrid">
        <figure class="ashot rv" data-speed="0.05">
            <img
                src="{{ asset($landingCopy['story']['image']) }}"
                alt="{{ $landingCopy['story']['alt'] }}"
                loading="lazy"
                width="1727"
                height="1861"
            >
        </figure>
        <div class="acopy">
            <div class="lbl rv" style="margin-bottom: 16px; color: rgba(239, 237, 232, 0.65);">{{ $landingCopy['story']['label'] }}</div>
            <h2 class="ed-heading rv" id="story-heading">{!! nl2br(e($landingCopy['story']['heading'])) !!}</h2>
            <p class="rv">{{ $landingCopy['story']['body'] }}</p>
            <div class="acount rv">
                <div><b data-to="{{ $seriesCount }}">0</b><span>Series</span></div>
                <div><b data-to="{{ $productCount }}">0</b><span>Models</span></div>
                <div><b data-to="{{ $maxMl }}">0</b><span>ML max capacity</span></div>
            </div>
        </div>
    </div>
</section>

<!-- 9 · NEWSLETTER (only rendered when storeConfig.newsletterEnabled === true) -->
@if (!empty($storeConfig['newsletterEnabled']))
<section id="newsletter" aria-labelledby="newsletter-heading">
    <div class="wrap">
        <h2 class="ed-heading rv" id="newsletter-heading">{!! nl2br(e($landingCopy['newsletter']['heading'])) !!}</h2>
        <p class="rv">{{ $landingCopy['newsletter']['body'] }}</p>
        <form class="rv" id="nl-form" novalidate>
            <input
                type="email"
                id="nl-email"
                required
                placeholder="{{ $landingCopy['newsletter']['placeholder'] }}"
                aria-label="Email address"
            >
            <button class="btn" type="submit" id="nl-submit">
                <span>{{ $landingCopy['newsletter']['cta'] }}</span>
            </button>
        </form>
        <div class="nl-status" id="nl-status" role="status" aria-live="polite"></div>
    </div>
</section>
@endif
@endsection

@push('scripts')
<script>
(function () {
    const RM = matchMedia('(prefers-reduced-motion: reduce)').matches;
    const HERO_BOTTLE_SRC = @json($heroBottleSrc);

    /* ── 1 · Hero load sequence (runs once) ───────────────────────────── */
    function runHeroLoad() {
        const chars = [...document.querySelectorAll('#hero .char-inner')];
        if (RM) {
            document.querySelectorAll('#hero .hv').forEach((el) => el.classList.add('on'));
            chars.forEach((c) => c.classList.add('on'));
            return;
        }
        const h1 = document.getElementById('h1');
        const hmWrap = document.getElementById('hm-wrap');
        const h2 = document.getElementById('h2');
        const h3 = document.getElementById('h3');

        if (h1) setTimeout(() => h1.classList.add('on'), 120);
        chars.forEach((ch, i) => {
            setTimeout(() => ch.classList.add('on'), 260 + i * 60);
        });
        if (HERO_BOTTLE_SRC && hmWrap) setTimeout(() => hmWrap.classList.add('on'), 480);
        if (h2) setTimeout(() => h2.classList.add('on'), 700);
        if (h3) setTimeout(() => h3.classList.add('on'), 840);
    }

    if (document.readyState === 'complete') {
        runHeroLoad();
    } else {
        addEventListener('load', runHeroLoad, { once: true });
    }

    /* ── 2 · Scroll reveals (IntersectionObserver + scroll-sweep fallback) */
    const pending = new Set(document.querySelectorAll('.rv'));
    const io = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting || entry.boundingClientRect.top < 0) {
                    showRv(entry.target);
                }
            });
        },
        { threshold: 0.12, rootMargin: '0px 0px -6% 0px' }
    );

    function showRv(el) {
        el.classList.add('in');
        pending.delete(el);
        io.unobserve(el);
    }

    if (RM) {
        pending.forEach((el) => el.classList.add('in'));
        pending.clear();
    } else {
        [...pending].forEach((el, i) => {
            el.style.transitionDelay = (i % 4) * 70 + 'ms';
            io.observe(el);
        });
    }

    function sweepRv() {
        if (!pending.size) return;
        [...pending].forEach((el) => {
            if (el.getBoundingClientRect().top < innerHeight * 0.94) {
                showRv(el);
            }
        });
    }

    /* ── 3 · Unified rAF-batched passive scroll system ───────────────── */
    const progBar = document.getElementById('prog');
    const heroWord = document.querySelector('#hero .word.back');
    const heroModel = document.getElementById('hm');
    const paletteImg = document.getElementById('paletteImg');
    const speeds = [...document.querySelectorAll('[data-speed]')];
    const scrubs = [...document.querySelectorAll('[data-scrub]')];

    let scrollTicking = false;

    function scrollPass() {
        scrollTicking = false;

        // Reveal safety sweep
        sweepRv();

        if (RM) return;

        // Nav progress bar
        if (progBar) {
            const h = document.documentElement.scrollHeight - innerHeight;
            progBar.style.transform = `scaleX(${h > 0 ? Math.min(1, Math.max(0, scrollY / h)) : 0})`;
        }

        // Hero parallax (only while scrollY < innerHeight * 1.2)
        if (scrollY < innerHeight * 1.2) {
            if (heroWord) {
                heroWord.style.transform = `translateY(${scrollY * 0.14}px)`;
            }
            if (HERO_BOTTLE_SRC && heroModel) {
                heroModel.style.transform = `translateY(${scrollY * -0.06}px) scale(${1 + scrollY * 0.00006})`;
            }
        }

        // Palette split image parallax
        if (paletteImg) {
            const r = paletteImg.parentElement.getBoundingClientRect();
            if (r.bottom > 0 && r.top < innerHeight) {
                paletteImg.style.transform = `scale(1.12) translateY(${(r.top / innerHeight) * -26}px)`;
            }
        }

        // data-speed parallax elements
        for (const el of speeds) {
            const r = el.getBoundingClientRect();
            if (r.bottom < -200 || r.top > innerHeight + 200) continue;
            const c = (r.top + r.height / 2 - innerHeight / 2) / innerHeight;
            el.style.transform = `translate3d(0, ${c * -parseFloat(el.dataset.speed) * 100}px, 0)`;
        }

        // Lookbook curtain scrub
        for (const el of scrubs) {
            const r = el.getBoundingClientRect();
            if (r.bottom < 0 || r.top > innerHeight) continue;
            const p = Math.max(0, Math.min(1, 1 - (r.top - innerHeight * 0.25) / (innerHeight * 0.6)));
            el.style.setProperty('--p', p.toFixed(3));
        }
    }

    function onScroll() {
        if (!scrollTicking) {
            scrollTicking = true;
            requestAnimationFrame(scrollPass);
        }
    }

    addEventListener('scroll', onScroll, { passive: true });
    addEventListener('resize', scrollPass, { passive: true });
    addEventListener('load', sweepRv, { once: true });
    scrollPass();

    /* ── 4 · Count-up numbers in Design Philosophy ───────────────────── */
    (function () {
        const nums = [...document.querySelectorAll('#story .acount b')];
        if (!nums.length) return;
        if (RM) {
            nums.forEach((n) => (n.textContent = n.dataset.to));
            return;
        }
        const runCount = (n) => {
            const to = +n.dataset.to;
            const t0 = performance.now();
            const D = 1100;
            (function step(now) {
                const p = Math.min(1, (now - t0) / D);
                const eased = 1 - Math.pow(1 - p, 3);
                n.textContent = Math.round(to * eased);
                if (p < 1) requestAnimationFrame(step);
            })(t0);
        };
        const countIo = new IntersectionObserver(
            (entries) => {
                entries.forEach((e) => {
                    if (e.isIntersecting) {
                        runCount(e.target);
                        countIo.unobserve(e.target);
                    }
                });
            },
            { threshold: 0.6 }
        );
        nums.forEach((n) => countIo.observe(n));
    })();

    /* ── 5 · Add to Cart (AJAX using existing cart route) ────────────── */
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const cartStoreUrl = @json(route('cart.items.store'));
    const loginUrl = @json(route('login'));

    document.getElementById('featured-grid')?.addEventListener('click', async (e) => {
        const btn = e.target.closest('.js-add-to-cart');
        if (!btn || btn.disabled) return;

        const variantId = btn.dataset.variantId;
        if (!variantId) return;

        btn.disabled = true;
        const originalText = 'ADD TO CART';

        try {
            const res = await fetch(cartStoreUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify({ variant_id: Number(variantId), quantity: 1 }),
            });

            if (res.status === 401) {
                window.location.href = loginUrl;
                return;
            }

            if (res.ok && res.redirected && res.url.includes('/cart')) {
                const badge = document.getElementById('cart-badge-count');
                const current = parseInt(badge?.textContent || '0', 10) || 0;
                if (typeof window.alexaUpdateCartCount === 'function') {
                    window.alexaUpdateCartCount(current + 1);
                }
                btn.textContent = 'ADDED';
                setTimeout(() => {
                    btn.textContent = originalText;
                    btn.disabled = false;
                }, 1300);
                return;
            }

            throw new Error('Cart request failed');
        } catch (err) {
            btn.textContent = 'TRY AGAIN';
            setTimeout(() => {
                btn.textContent = originalText;
                btn.disabled = false;
            }, 1600);
        }
    });

    /* ── 6 · Newsletter (only active when newsletterEnabled === true) ── */
    async function subscribeNewsletter(email) {
        // TODO: Wire to a real newsletter subscription endpoint when created.
        throw new Error('TODO: No newsletter subscription endpoint exists.');
    }

    const nlForm = document.getElementById('nl-form');
    if (nlForm) {
        nlForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const input = document.getElementById('nl-email');
            const submitBtn = document.getElementById('nl-submit');
            const statusEl = document.getElementById('nl-status');
            const email = input.value.trim();

            if (!email || !input.checkValidity()) {
                statusEl.textContent = 'Please enter a valid email address.';
                statusEl.classList.add('on');
                input.focus();
                return;
            }

            submitBtn.disabled = true;
            submitBtn.querySelector('span').textContent = 'JOINING\u2026';
            statusEl.textContent = '';
            statusEl.classList.remove('on');

            try {
                await subscribeNewsletter(email);
                statusEl.textContent = "You're on the list. Thank you.";
                statusEl.classList.add('on');
                input.value = '';
            } catch (err) {
                statusEl.textContent = 'Something went wrong. Please try again.';
                statusEl.classList.add('on');
            } finally {
                submitBtn.disabled = false;
                submitBtn.querySelector('span').textContent = @json($landingCopy['newsletter']['cta']);
            }
        });
    }
})();
</script>
@endpush
