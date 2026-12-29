{{-- =========================================================================
     GLOBAL MOTION & INTERACTIVE SENSATION ENGINE — PANGRANGO SPACE
     100% compositor-friendly (transform + opacity only, zero blur lag).
     ========================================================================= --}}
@include('partials.theme-styles')

<style>
    :root {
        --ease-out-expo: cubic-bezier(0.22, 1, 0.36, 1);
        --ease-spring: cubic-bezier(0.34, 1.56, 0.64, 1);
    }

    /* Top Brand Scroll Progress Bar (100% GPU scaleX, zero layout reflow) */
    #pg-scroll-progress {
        position: fixed;
        top: 0;
        left: 0;
        height: 3px;
        width: 100%;
        z-index: 9999;
        background: linear-gradient(90deg, var(--pg-accent, #94DD22) 0%, var(--pg-accent-text, #5ea80a) 50%, var(--pg-primary, #1B3800) 100%);
        transform-origin: left center;
        transform: scaleX(0);
        pointer-events: none;
        will-change: transform;
    }

    #pg-top-sweep {
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 3px;
        z-index: 9998;
        pointer-events: none;
        background: linear-gradient(90deg, transparent, var(--pg-accent, #94DD22), var(--pg-accent-soft, #D7F59E), transparent);
        transform: translate3d(-100%, 0, 0);
        animation: pgTopSweep 0.75s var(--ease-out-expo) forwards;
    }

    @keyframes pgTopSweep {
        0%   { transform: translate3d(-100%, 0, 0); opacity: 1; }
        80%  { opacity: 1; }
        100% { transform: translate3d(100%, 0, 0); opacity: 0; }
    }

    /* 60fps Compositor-Only Keyframes (no filter: blur) */
    @keyframes pgFadeUp {
        from {
            opacity: 0;
            transform: translate3d(0, 16px, 0);
        }
        to {
            opacity: 1;
            transform: translate3d(0, 0, 0);
        }
    }

    @keyframes pgHeroReveal {
        from {
            opacity: 0;
            transform: translate3d(0, 18px, 0);
        }
        to {
            opacity: 1;
            transform: translate3d(0, 0, 0);
        }
    }

    @keyframes pgKenBurns {
        0%   { transform: scale(1.02) translateZ(0); }
        100% { transform: scale(1.08) translateZ(0); }
    }

    @keyframes pgBarRise {
        from {
            transform: scaleY(0);
            opacity: 0.25;
        }
        to {
            transform: scaleY(1);
            opacity: 1;
        }
    }

    @keyframes pgSoftPulse {
        0%, 100% {
            box-shadow: 0 0 0 0 rgba(var(--pg-accent-rgb, 148, 221, 34), 0.5);
        }
        50% {
            box-shadow: 0 0 0 7px rgba(var(--pg-accent-rgb, 148, 221, 34), 0);
        }
    }

    @keyframes pgSheen {
        from { transform: translate3d(-130%, 0, 0) skewX(-18deg); }
        to   { transform: translate3d(230%, 0, 0) skewX(-18deg); }
    }

    @keyframes pgCardPopIn {
        from {
            opacity: 0;
            transform: translate3d(0, 20px, 0) scale(0.975);
        }
        to {
            opacity: 1;
            transform: translate3d(0, 0, 0) scale(1);
        }
    }

    @keyframes pgCardGlint {
        0%   { transform: translate3d(-140%, 0, 0) skewX(-22deg); opacity: 0; }
        20%  { opacity: 1; }
        100% { transform: translate3d(240%, 0, 0) skewX(-22deg); opacity: 0; }
    }

    @keyframes pgCardFloat {
        0%, 100% { transform: translate3d(0, 0, 0); }
        50%      { transform: translate3d(0, -7px, 0); }
    }

    @keyframes pgPhotoDrift {
        0%   { transform: scale(1) translate3d(0, 0, 0); }
        100% { transform: scale(1.08) translate3d(0, -4px, 0); }
    }

    @keyframes pgIdleGlint {
        0%, 72% { transform: translate3d(-145%, 0, 0) skewX(-22deg); opacity: 0; }
        78%     { opacity: 0.85; }
        95%     { transform: translate3d(240%, 0, 0) skewX(-22deg); opacity: 0; }
        100%    { transform: translate3d(240%, 0, 0) skewX(-22deg); opacity: 0; }
    }

    @keyframes pgFloatOrb {
        0%, 100% { transform: translate3d(0, 0, 0) scale(1); }
        50%      { transform: translate3d(14px, -10px, 0) scale(1.06); }
    }

    @keyframes pgRippleOut {
        from {
            transform: translate(-50%, -50%) scale(0);
            opacity: 0.4;
        }
        to {
            transform: translate(-50%, -50%) scale(2.6);
            opacity: 0;
        }
    }

    /* Utility animation classes (only promote GPU layers while animating) */
    .pg-ken-burns {
        animation: pgKenBurns 24s ease-in-out infinite alternate;
    }

    .pg-hero-item {
        animation: pgHeroReveal 0.52s var(--ease-out-expo) both;
    }

    .pg-bar-rise {
        transform-origin: bottom center;
        animation: pgBarRise 0.85s var(--ease-out-expo) both;
    }

    .pg-status-pulse {
        animation: pgSoftPulse 2.4s ease-in-out infinite;
    }

    .pg-enter {
        animation: pgFadeUp 0.45s var(--ease-out-expo) both;
    }

    /* Smooth Public Reveal (no blur lag) */
    html.js-ready .reveal {
        opacity: 0;
        transform: translate3d(0, 22px, 0);
        transition: opacity 0.55s var(--ease-out-expo),
                    transform 0.55s var(--ease-out-expo);
    }

    html.js-ready .reveal.is-visible {
        opacity: 1;
        transform: translate3d(0, 0, 0);
    }

    /* Interactive Cursor Spotlight Glow on Cards & Banners */
    .pg-spotlight {
        position: relative;
        overflow: hidden;
    }

    .pg-spotlight::before {
        content: "";
        position: absolute;
        inset: 0;
        background: radial-gradient(
            320px circle at var(--mx, 50%) var(--my, 50%),
            rgba(var(--pg-accent-rgb, 148, 221, 34), 0.15),
            transparent 65%
        );
        opacity: 0;
        transition: opacity 0.28s ease;
        pointer-events: none;
        z-index: 1;
    }

    .pg-spotlight:hover::before {
        opacity: 1;
    }

    .pg-spotlight-dark::before {
        background: radial-gradient(
            400px circle at var(--mx, 50%) var(--my, 50%),
            rgba(var(--pg-accent-rgb, 148, 221, 34), 0.22),
            transparent 68%
        );
    }

    /* Dark forest banner sheen + floating ambient orbs */
    .pg-banner-sheen {
        position: relative;
        overflow: hidden;
    }

    .pg-banner-sheen > * {
        position: relative;
        z-index: 2;
    }

    .pg-banner-sheen::after {
        content: "";
        position: absolute;
        inset: 0;
        width: 48%;
        background: linear-gradient(
            90deg,
            rgba(255, 255, 255, 0) 0%,
            rgba(var(--pg-accent-rgb, 148, 221, 34), 0.14) 50%,
            rgba(255, 255, 255, 0) 100%
        );
        transform: translate3d(-140%, 0, 0) skewX(-18deg);
        pointer-events: none;
        z-index: 1;
    }

    .pg-banner-sheen:hover::after {
        animation: pgSheen 1s var(--ease-out-expo) forwards;
    }

    .pg-orb {
        position: absolute !important;
        border-radius: 9999px;
        pointer-events: none;
        z-index: 0 !important;
        animation: pgFloatOrb 12s ease-in-out infinite;
    }

    /* 3D Tilt Cards (physics-driven via rAF, promote layer only when actively tilting) */
    .pg-tilt {
        transition: box-shadow 0.34s var(--ease-out-expo),
                    border-color 0.28s ease;
    }

    .pg-tilt:hover {
        box-shadow: 0 14px 28px -14px rgba(var(--pg-primary-rgb, 27, 56, 0), 0.16);
        border-color: rgba(var(--pg-accent-rgb, 148, 221, 34), 0.75);
    }

    /* Enhanced Menu & Room Catalog Cards (Expressive, Smooth, Never Static)
       Matches both <article> and .grid > <div> cards (including dynamic Alpine x-for cards). */
    .pg-media-card,
    main article.rounded-3xl:has(img),
    main article.rounded-2xl:has(img),
    main .grid > div.rounded-3xl.border:has(img),
    main .grid > div.rounded-2xl.border:has(img) {
        position: relative;
        animation: pgCardFloat 3.6s ease-in-out var(--pg-float-delay, 0s) infinite;
        transition: box-shadow 0.36s var(--ease-out-expo),
                    border-color 0.28s ease,
                    background-color 0.25s ease;
    }

    main article.rounded-3xl:has(img):nth-of-type(3n+2),
    main article.rounded-2xl:has(img):nth-of-type(3n+2),
    main .grid > div.rounded-3xl.border:has(img):nth-of-type(3n+2),
    main .grid > div.rounded-2xl.border:has(img):nth-of-type(3n+2) {
        --pg-float-delay: -1.2s;
    }

    main article.rounded-3xl:has(img):nth-of-type(3n+3),
    main article.rounded-2xl:has(img):nth-of-type(3n+3),
    main .grid > div.rounded-3xl.border:has(img):nth-of-type(3n+3),
    main .grid > div.rounded-2xl.border:has(img):nth-of-type(3n+3) {
        --pg-float-delay: -2.4s;
    }

    .pg-media-card:hover,
    .pg-media-card.pg-tilting,
    main article.rounded-3xl:has(img):hover,
    main article.rounded-3xl:has(img).pg-tilting,
    main article.rounded-2xl:has(img):hover,
    main article.rounded-2xl:has(img).pg-tilting,
    main .grid > div.rounded-3xl.border:has(img):hover,
    main .grid > div.rounded-3xl.border:has(img).pg-tilting,
    main .grid > div.rounded-2xl.border:has(img):hover,
    main .grid > div.rounded-2xl.border:has(img).pg-tilting {
        animation: none !important;
    }

    .pg-media-card:hover,
    main article.rounded-3xl:has(img):hover,
    main article.rounded-2xl:has(img):hover,
    main .grid > div.rounded-3xl.border:has(img):hover,
    main .grid > div.rounded-2xl.border:has(img):hover {
        box-shadow: 0 30px 58px -12px rgba(var(--pg-primary-rgb, 27, 56, 0), 0.3),
                    0 0 0 1.5px rgba(var(--pg-accent-rgb, 148, 221, 34), 0.85);
        border-color: var(--pg-accent, #94DD22) !important;
    }

    /* Calm Catalog Mode (Dashboard Pelanggan & Kasir: Menu & Ruangan)
       Card diam saat idle, tanpa sheen/cahaya di gambar, tetap pop-up bersih saat hover. */
    .pg-calm-catalog .pg-media-card,
    .pg-calm-catalog article,
    .pg-calm-catalog .grid > div,
    .pg-calm-catalog .grid > button,
    .pg-calm-catalog img {
        animation: none !important;
    }

    .pg-calm-catalog .pg-media-frame::after,
    .pg-calm-catalog article > div > div:has(> img)::after,
    .pg-calm-catalog .grid > div > div > div:has(> img)::after,
    .pg-calm-catalog .grid > button > div:has(> img)::after,
    .pg-calm-catalog .pg-spotlight::before,
    .pg-calm-catalog .pg-media-card::before {
        display: none !important;
        animation: none !important;
        opacity: 0 !important;
    }

    .pg-calm-catalog .pg-media-card:hover,
    .pg-calm-catalog article.rounded-3xl:has(img):hover,
    .pg-calm-catalog article.rounded-2xl:has(img):hover,
    .pg-calm-catalog .grid > div.rounded-3xl.border:has(img):hover,
    .pg-calm-catalog .grid > div.rounded-2xl.border:has(img):hover,
    .pg-calm-catalog .grid > button.rounded-2xl.border:has(img):hover {
        box-shadow: 0 20px 38px -12px rgba(var(--pg-primary-rgb, 27, 56, 0), 0.2),
                    0 0 0 1.5px rgba(var(--pg-accent-rgb, 148, 221, 34), 0.78);
        border-color: var(--pg-accent, #94DD22) !important;
    }

    /* Compact Horizontal Cards (e.g. Bonus Menu): Gentle, Crisp Pop-Up */
    .pg-compact-card,
    .pg-compact-card img {
        animation: none !important;
    }

    .pg-compact-card:hover {
        box-shadow: 0 12px 24px -10px rgba(var(--pg-primary-rgb, 27, 56, 0), 0.16),
                    0 0 0 1px rgba(var(--pg-accent-rgb, 148, 221, 34), 0.65) !important;
        border-color: var(--pg-accent, #94DD22) !important;
    }

    .pg-compact-card::before {
        background: radial-gradient(
            240px circle at var(--mx, 50%) var(--my, 50%),
            rgba(var(--pg-accent-rgb, 148, 221, 34), 0.13),
            transparent 62%
        ) !important;
    }

    /* Harmonious Dark-Forest Surface Cards (e.g. Home #coworking section on #1B3800) */
    .pg-dark-surface-card:hover {
        box-shadow: 0 30px 56px -14px rgba(5, 14, 1, 0.85),
                    0 10px 24px -8px rgba(13, 35, 6, 0.6),
                    0 0 0 1px rgba(215, 245, 158, 0.45) !important;
        border-color: rgba(215, 245, 158, 0.45) !important;
    }

    .pg-dark-surface-card::before {
        background: radial-gradient(
            360px circle at var(--mx, 50%) var(--my, 50%),
            rgba(255, 255, 255, 0.16),
            rgba(244, 246, 238, 0.06) 44%,
            transparent 65%
        ) !important;
    }

    .pg-dark-surface-card .pg-media-frame::after,
    .pg-dark-surface-card > div > div:has(> img)::after,
    .pg-dark-surface-card > div > div > div:has(> img)::after {
        background: linear-gradient(
            115deg,
            rgba(255, 255, 255, 0) 15%,
            rgba(255, 255, 255, 0.24) 50%,
            rgba(255, 255, 255, 0) 85%
        ) !important;
    }

    .pg-media-card::before {
        background: radial-gradient(
            360px circle at var(--mx, 50%) var(--my, 50%),
            rgba(var(--pg-accent-rgb, 148, 221, 34), 0.24),
            rgba(215, 245, 158, 0.1) 42%,
            transparent 66%
        );
    }

    .pg-media-frame,
    main article.rounded-3xl > div > div:has(> img),
    main article.rounded-2xl > div > div:has(> img),
    main .grid > div.rounded-3xl.border > div > div:has(> img),
    main .grid > div.rounded-2xl.border > div > div:has(> img) {
        position: relative;
        overflow: hidden;
    }

    .pg-media-frame > img,
    main article.rounded-3xl:has(img) img,
    main article.rounded-2xl:has(img) img,
    main .grid > div.rounded-3xl.border:has(img) img,
    main .grid > div.rounded-2xl.border:has(img) img {
        animation: pgPhotoDrift 6s ease-in-out var(--pg-float-delay, 0s) infinite alternate;
    }

    .pg-media-card:hover .pg-media-frame > img,
    .pg-media-card.pg-tilting .pg-media-frame > img,
    main article.rounded-3xl:has(img):hover img,
    main article.rounded-3xl:has(img).pg-tilting img,
    main article.rounded-2xl:has(img):hover img,
    main article.rounded-2xl:has(img).pg-tilting img,
    main .grid > div.rounded-3xl.border:has(img):hover img,
    main .grid > div.rounded-3xl.border:has(img).pg-tilting img,
    main .grid > div.rounded-2xl.border:has(img):hover img,
    main .grid > div.rounded-2xl.border:has(img).pg-tilting img {
        animation: none !important;
    }

    .pg-media-frame::after,
    main article.rounded-3xl > div > div:has(> img)::after,
    main article.rounded-2xl > div > div:has(> img)::after,
    main .grid > div.rounded-3xl.border > div > div:has(> img)::after,
    main .grid > div.rounded-2xl.border > div > div:has(> img)::after {
        content: "";
        position: absolute;
        inset: 0;
        width: 55%;
        background: linear-gradient(
            115deg,
            rgba(255, 255, 255, 0) 15%,
            rgba(255, 255, 255, 0.45) 48%,
            rgba(215, 245, 158, 0.32) 58%,
            rgba(255, 255, 255, 0) 85%
        );
        transform: translate3d(-145%, 0, 0) skewX(-22deg);
        pointer-events: none;
        z-index: 5;
        animation: pgIdleGlint 6.5s var(--ease-out-expo) var(--pg-float-delay, 0s) infinite;
    }

    .pg-media-card:hover .pg-media-frame::after,
    main article.rounded-3xl:has(img):hover > div > div:has(> img)::after,
    main article.rounded-2xl:has(img):hover > div > div:has(> img)::after,
    main .grid > div.rounded-3xl.border:has(img):hover > div > div:has(> img)::after,
    main .grid > div.rounded-2xl.border:has(img):hover > div > div:has(> img)::after {
        animation: pgCardGlint 0.78s var(--ease-out-expo) forwards;
    }

    .pg-media-card h2,
    .pg-media-card h3,
    main article.rounded-3xl:has(img) h2,
    main article.rounded-2xl:has(img) h2,
    main .grid > div.rounded-3xl.border:has(img) h2,
    main .grid > div.rounded-2xl.border:has(img) h2 {
        transition: color 0.25s ease, transform 0.3s var(--ease-out-expo);
    }

    .pg-media-card:hover h2,
    .pg-media-card:hover h3,
    main article.rounded-3xl:has(img):hover h2,
    main article.rounded-2xl:has(img):hover h2,
    main .grid > div.rounded-3xl.border:has(img):hover h2,
    main .grid > div.rounded-2xl.border:has(img):hover h2 {
        color: var(--pg-text-heading, #1B3800);
        transform: translateX(3px);
    }

    .pg-media-card span.rounded-full,
    main article.rounded-3xl:has(img) span.rounded-full,
    main article.rounded-2xl:has(img) span.rounded-full,
    main .grid > div.rounded-3xl.border:has(img) span.rounded-full,
    main .grid > div.rounded-2xl.border:has(img) span.rounded-full {
        transition: transform 0.3s var(--ease-spring);
    }

    .pg-media-card:hover span.rounded-full,
    main article.rounded-3xl:has(img):hover span.rounded-full,
    main article.rounded-2xl:has(img):hover span.rounded-full,
    main .grid > div.rounded-3xl.border:has(img):hover span.rounded-full,
    main .grid > div.rounded-2xl.border:has(img):hover span.rounded-full {
        transform: translateY(-2px) scale(1.04);
    }

    .pg-media-card a.rounded-full,
    .pg-media-card button.rounded-full,
    main article.rounded-3xl:has(img) a.rounded-full,
    main article.rounded-3xl:has(img) button.rounded-full,
    main .grid > div.rounded-3xl.border:has(img) a.rounded-full,
    main .grid > div.rounded-3xl.border:has(img) button.rounded-full {
        transition: transform 0.28s var(--ease-spring), box-shadow 0.28s ease, background-color 0.2s ease, border-color 0.2s ease;
    }

    .pg-media-card:hover a.rounded-full,
    .pg-media-card:hover button.rounded-full:not(:disabled),
    main article.rounded-3xl:has(img):hover a.rounded-full,
    main article.rounded-3xl:has(img):hover button.rounded-full:not(:disabled),
    main .grid > div.rounded-3xl.border:has(img):hover a.rounded-full,
    main .grid > div.rounded-3xl.border:has(img):hover button.rounded-full:not(:disabled) {
        transform: translateY(-2px);
    }

    .pg-media-card a iconify-icon[icon="lucide:arrow-right"],
    .pg-media-card button iconify-icon[icon="lucide:arrow-right"],
    main article.rounded-3xl:has(img) iconify-icon[icon="lucide:arrow-right"],
    main .grid > div.rounded-3xl.border:has(img) iconify-icon[icon="lucide:arrow-right"] {
        transition: transform 0.26s var(--ease-spring);
    }

    .pg-media-card:hover a iconify-icon[icon="lucide:arrow-right"],
    .pg-media-card:hover button iconify-icon[icon="lucide:arrow-right"],
    main article.rounded-3xl:has(img):hover iconify-icon[icon="lucide:arrow-right"],
    main .grid > div.rounded-3xl.border:has(img):hover iconify-icon[icon="lucide:arrow-right"] {
        transform: translateX(5px);
    }

    .pg-tilt.pg-tilting,
    .pg-tilt.pg-tilting img {
        transition: none !important;
        will-change: transform;
    }

    /* Click Ripple Effect */
    .pg-ripple-host {
        position: relative;
        overflow: hidden;
    }

    .pg-ripple-wave {
        position: absolute;
        border-radius: 9999px;
        pointer-events: none;
        background: rgba(var(--pg-accent-rgb, 148, 221, 34), 0.42);
        animation: pgRippleOut 0.55s var(--ease-out-expo) forwards;
        z-index: 20;
    }

    /* Tactile spring press on buttons & pill links */
    main button:not(:disabled),
    main a.rounded-full,
    header button:not(:disabled) {
        transition: transform 0.18s var(--ease-spring),
                    background-color 0.2s ease,
                    border-color 0.2s ease,
                    color 0.2s ease,
                    box-shadow 0.22s ease;
    }

    main button:not(:disabled):active,
    main a.rounded-full:active,
    header button:not(:disabled):active {
        transform: scale(0.96);
    }

    /* Sidebar nav glide & icon bounce */
    aside nav {
        overflow-x: hidden;
        padding-right: 0.35rem;
    }

    aside nav a {
        transition: transform 0.2s var(--ease-out-expo),
                    background-color 0.18s ease,
                    color 0.18s ease;
    }

    aside nav a:hover {
        transform: translateX(3px);
    }

    aside nav a iconify-icon {
        transition: transform 0.22s var(--ease-spring);
    }

    aside nav a:hover iconify-icon {
        transform: scale(1.15) rotate(-5deg);
    }

    /* Table rows smooth hover */
    tbody tr {
        transition: background-color 0.18s ease;
    }

    tbody tr:hover {
        background-color: rgba(244, 246, 238, 0.65);
    }

    /* Facility icon pop on hover */
    .pg-icon-pop {
        transition: transform 0.3s var(--ease-spring), background-color 0.22s ease, color 0.22s ease;
    }

    .group:hover .pg-icon-pop {
        transform: translateY(-4px) scale(1.12) rotate(-5deg);
    }

    /* Floating Back-to-Top button */
    #pg-back-to-top {
        position: fixed;
        right: 1.25rem;
        bottom: 1.25rem;
        z-index: 40;
        opacity: 0;
        transform: translate3d(0, 14px, 0) scale(0.9);
        pointer-events: none;
        transition: opacity 0.25s var(--ease-out-expo),
                    transform 0.25s var(--ease-spring),
                    background-color 0.2s ease;
    }

    #pg-back-to-top.is-visible {
        opacity: 1;
        transform: translate3d(0, 0, 0) scale(1);
        pointer-events: auto;
    }

    #pg-back-to-top:hover {
        transform: translate3d(0, -3px, 0) scale(1.06);
    }

    /* Hilangkan panah naik/turun (spinner) di semua input angka */
    input[type="number"]::-webkit-inner-spin-button,
    input[type="number"]::-webkit-outer-spin-button {
        -webkit-appearance: none;
        margin: 0;
    }

    input[type="number"] {
        -moz-appearance: textfield;
        appearance: textfield;
    }

    /* Accessibility & Print */
    @media (prefers-reduced-motion: reduce) {
        *, *::before, *::after {
            animation-duration: 0.01ms !important;
            animation-iteration-count: 1 !important;
            transition-duration: 0.01ms !important;
            scroll-behavior: auto !important;
        }
    }

    @media print {
        #pg-scroll-progress,
        #pg-top-sweep,
        #pg-back-to-top,
        .pg-orb {
            display: none !important;
        }
    }
</style>

<script>
    (() => {
        if (window.__pgMotionEngineLoaded) return;
        window.__pgMotionEngineLoaded = true;

        const reducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        const isTouch = window.matchMedia && window.matchMedia('(pointer: coarse)').matches;
        const tiltStates = new Map();
        let rafId = null;
        let currentHoverEl = null;
        let scrollTicking = false;
        let isScrolling = false;
        let scrollIdleTimer = null;

        const updateScrollProgress = () => {
            const bar = document.getElementById('pg-scroll-progress');
            if (!bar) return;
            const doc = document.documentElement;
            const scrollable = doc.scrollHeight - doc.clientHeight;
            const ratio = scrollable > 0 ? Math.min(1, Math.max(0, window.scrollY / scrollable)) : 0;
            bar.style.transform = `scaleX(${ratio.toFixed(4)})`;
        };

        const updateParallax = () => {
            if (reducedMotion || isTouch) return;
            const y = window.scrollY;
            if (y > 800) return;
            document.querySelectorAll('[data-parallax]').forEach((el) => {
                const speed = parseFloat(el.dataset.parallax || '0.16');
                el.style.transform = `translate3d(0, ${(y * speed).toFixed(1)}px, 0)`;
            });
        };

        const updateBackToTop = () => {
            const btn = document.getElementById('pg-back-to-top');
            if (!btn) return;
            if (window.scrollY > 360) btn.classList.add('is-visible');
            else btn.classList.remove('is-visible');
        };

        window.addEventListener('scroll', () => {
            isScrolling = true;
            clearTimeout(scrollIdleTimer);
            scrollIdleTimer = setTimeout(() => { isScrolling = false; }, 120);

            if (!scrollTicking) {
                scrollTicking = true;
                requestAnimationFrame(() => {
                    updateScrollProgress();
                    updateParallax();
                    updateBackToTop();
                    scrollTicking = false;
                });
            }
        }, { passive: true });

        const enhanceMediaCard = (card, idx = 0) => {
            if (!card.classList.contains('pg-spotlight')) card.classList.add('pg-spotlight');
            if (!card.classList.contains('pg-tilt')) card.classList.add('pg-tilt');
            const img = card.querySelector('img');
            if (img) {
                if (!card.classList.contains('pg-media-card')) {
                    card.classList.add('pg-media-card');
                    card.style.setProperty('--pg-enter-delay', `${Math.min(idx * 55, 330)}ms`);
                    card.style.setProperty('--pg-float-delay', `${-((idx % 4) * 1.3).toFixed(1)}s`);
                }
                const frame = img.parentElement;
                if (frame && !frame.classList.contains('pg-media-frame')) {
                    frame.classList.add('pg-media-frame');
                }
            }
        };

        const CARD_SELECTOR = 'main article.rounded-3xl, main article.rounded-2xl, main .grid > div.rounded-3xl.border, main .grid > div.rounded-2xl.border, main .grid > button.rounded-2xl.border, main .grid > a.rounded-3xl.border, main .grid > a.rounded-2xl.border';

        const registerTiltCards = () => {
            if (isTouch || reducedMotion) return;
            document.querySelectorAll(CARD_SELECTOR).forEach((card, idx) => enhanceMediaCard(card, idx));
        };

        const initPgMotionPage = () => {
            tiltStates.clear();
            currentHoverEl = null;

            // 1. Scroll Progress Bar + Initial Lime Sweep
            if (!document.getElementById('pg-scroll-progress')) {
                const bar = document.createElement('div');
                bar.id = 'pg-scroll-progress';
                document.body.prepend(bar);
            }
            if (!reducedMotion && !document.getElementById('pg-top-sweep')) {
                const sweep = document.createElement('div');
                sweep.id = 'pg-top-sweep';
                document.body.prepend(sweep);
                setTimeout(() => sweep.remove(), 900);
            }
            updateScrollProgress();

            // 2. Ambient Orbs + Banner Sheen on all dark green hero banners
            document.querySelectorAll('main .bg-\\[\\#1B3800\\].rounded-3xl').forEach((banner) => {
                if (!banner.classList.contains('pg-banner-sheen')) {
                    banner.classList.add('pg-banner-sheen', 'pg-spotlight', 'pg-spotlight-dark');
                    if (!reducedMotion && !banner.querySelector('.pg-orb')) {
                        const orb1 = document.createElement('span');
                        orb1.className = 'pg-orb';
                        orb1.style.cssText = 'width:280px;height:280px;right:-60px;top:-90px;background:radial-gradient(circle, rgba(var(--pg-accent-rgb, 148, 221, 34), 0.28) 0%, rgba(var(--pg-accent-rgb, 148, 221, 34), 0) 70%);animation-delay:0s;';
                        const orb2 = document.createElement('span');
                        orb2.className = 'pg-orb';
                        orb2.style.cssText = 'width:220px;height:220px;left:15%;bottom:-95px;background:radial-gradient(circle, rgba(195,230,154,0.18) 0%, rgba(195,230,154,0) 70%);animation-delay:-4s;';
                        banner.prepend(orb1, orb2);
                    }
                }
            });

            // 3. Staggered Entrance + KPI Count-Up on Dashboards
            if (document.body.dataset.layout === 'dashboard') {
                const main = document.querySelector('main');
                if (main) {
                    const wrapper = main.firstElementChild;
                    const blocks = wrapper ? Array.from(wrapper.children) : Array.from(main.children);
                    let delay = 0;

                    blocks.forEach((el) => {
                        if (el.tagName === 'SCRIPT' || el.tagName === 'STYLE') return;
                        if (el.classList.contains('fixed') || el.hasAttribute('x-cloak')) return;
                        el.classList.add('pg-enter');
                        el.style.animationDelay = `${Math.min(delay, 220)}ms`;
                        delay += 50;
                    });

                    main.querySelectorAll('.grid').forEach((grid) => {
                        const cards = Array.from(grid.children).filter(
                            (c) => (c.tagName === 'DIV' || c.tagName === 'ARTICLE') && c.classList.contains('rounded-2xl') && c.classList.contains('border')
                        );
                        cards.forEach((card, idx) => {
                            card.classList.add('pg-enter', 'pg-spotlight');
                            card.style.animationDelay = `${60 + idx * 55}ms`;
                            if (!isTouch && !reducedMotion) card.classList.add('pg-tilt');
                        });
                    });

                    // KPI Count-Up Animation for static server-rendered dashboard numbers
                    if (!reducedMotion) {
                        const statNumbers = main.querySelectorAll('.grid > div.rounded-2xl.border p.font-extrabold');
                        statNumbers.forEach((el, idx) => {
                            if (el.dataset.pgCounted || el.hasAttribute('x-text') || el.querySelector('[x-text]')) return;
                            const raw = el.textContent.trim();
                            const match = raw.match(/^([^\d]*)([\d.]+)(.*)$/);
                            if (!match) return;
                            const prefix = match[1];
                            const numStr = match[2];
                            const suffix = match[3];
                            const target = parseInt(numStr.replace(/\./g, ''), 10);
                            if (!Number.isFinite(target) || target <= 0) return;
                            el.dataset.pgCounted = '1';
                            const useDots = numStr.includes('.') || target >= 1000;
                            const duration = 750 + Math.min(idx * 90, 300);
                            const startAt = performance.now() + 80 + idx * 50;

                            const tick = (now) => {
                                if (!document.body.contains(el)) return;
                                if (now < startAt) {
                                    requestAnimationFrame(tick);
                                    return;
                                }
                                const progress = Math.min(1, (now - startAt) / duration);
                                const eased = 1 - Math.pow(1 - progress, 4);
                                const val = Math.round(target * eased);
                                const formatted = useDots ? new Intl.NumberFormat('id-ID').format(val) : String(val);
                                el.textContent = `${prefix}${formatted}${suffix}`;
                                if (progress < 1) requestAnimationFrame(tick);
                                else el.textContent = raw;
                            };
                            requestAnimationFrame(tick);
                        });
                    }
                }
            }

            // 4. Public & Catalog Cards: Spotlight + Physics 3D Tilt + Image Parallax + Sheen
            registerTiltCards();
            setTimeout(registerTiltCards, 160);

            // Observe dynamic Alpine x-for cards inside <main>
            const mainEl = document.querySelector('main');
            if (mainEl && !mainEl.__pgObserved) {
                mainEl.__pgObserved = true;
                let obsTimer = null;
                const observer = new MutationObserver(() => {
                    clearTimeout(obsTimer);
                    obsTimer = setTimeout(registerTiltCards, 60);
                });
                observer.observe(mainEl, { childList: true, subtree: true });
            }

            // 5. Floating Back-to-Top Button on Public Pages
            if (!document.getElementById('pg-back-to-top') && document.body.dataset.layout === 'public') {
                const btn = document.createElement('button');
                btn.id = 'pg-back-to-top';
                btn.type = 'button';
                btn.setAttribute('aria-label', 'Kembali ke atas');
                btn.className = 'w-11 h-11 rounded-full bg-[#1B3800] hover:bg-[#274f02] text-[#94DD22] shadow-lg border border-[#94DD22]/40 inline-flex items-center justify-center cursor-pointer';
                btn.innerHTML = '<iconify-icon icon="lucide:arrow-up" width="18" height="18" class="block"></iconify-icon>';
                btn.addEventListener('click', () => window.scrollTo({ top: 0, behavior: 'smooth' }));
                document.body.appendChild(btn);
            }
            updateBackToTop();
        };

        // Global Physics-Lerped 3D Tilt + Image Depth Parallax (bound once)
        if (!isTouch && !reducedMotion) {
            const getTiltState = (el) => {
                let s = tiltStates.get(el);
                if (!s) {
                    const img = el.querySelector('img');
                    s = {
                        el,
                        img,
                        isImageCard: Boolean(img),
                        hovered: false,
                        rx: 0, ry: 0, lift: 0, scale: 1,
                        tRx: 0, tRy: 0, tLift: 0, tScale: 1,
                        ix: 0, iy: 0, iscale: 1,
                        tIx: 0, tIy: 0, tIscale: 1,
                        mx: 50, my: 50,
                        tMx: 50, tMy: 50,
                    };
                    tiltStates.set(el, s);
                }
                return s;
            };

            const stepTilt = () => {
                let active = false;
                const ease = 0.11;

                tiltStates.forEach((s) => {
                    if (!document.body.contains(s.el)) {
                        tiltStates.delete(s.el);
                        return;
                    }
                    s.rx += (s.tRx - s.rx) * ease;
                    s.ry += (s.tRy - s.ry) * ease;
                    s.lift += (s.tLift - s.lift) * ease;
                    s.scale += (s.tScale - s.scale) * ease;
                    s.ix += (s.tIx - s.ix) * ease;
                    s.iy += (s.tIy - s.iy) * ease;
                    s.iscale += (s.tIscale - s.iscale) * ease;
                    s.mx += (s.tMx - s.mx) * 0.16;
                    s.my += (s.tMy - s.my) * 0.16;

                    const settled =
                        !s.hovered &&
                        Math.abs(s.rx) < 0.02 &&
                        Math.abs(s.ry) < 0.02 &&
                        Math.abs(s.lift) < 0.04 &&
                        Math.abs(s.scale - 1) < 0.0008 &&
                        Math.abs(s.ix) < 0.04 &&
                        Math.abs(s.iy) < 0.04 &&
                        Math.abs(s.iscale - 1) < 0.001;

                    if (settled) {
                        s.el.classList.remove('pg-tilting');
                        s.el.style.transform = '';
                        if (s.img) s.img.style.transform = '';
                        tiltStates.delete(s.el);
                        return;
                    }

                    active = true;
                    s.el.classList.add('pg-tilting');
                    s.el.style.setProperty('--mx', `${s.mx.toFixed(1)}px`);
                    s.el.style.setProperty('--my', `${s.my.toFixed(1)}px`);
                    s.el.style.transform =
                        `perspective(1100px) translate3d(0, ${s.lift.toFixed(2)}px, 0) scale(${s.scale.toFixed(4)}) rotateX(${s.rx.toFixed(2)}deg) rotateY(${s.ry.toFixed(2)}deg)`;

                    if (s.img) {
                        s.img.style.transform =
                            `translate3d(${s.ix.toFixed(2)}px, ${s.iy.toFixed(2)}px, 0) scale(${s.iscale.toFixed(4)})`;
                    }
                });

                rafId = active ? requestAnimationFrame(stepTilt) : null;
            };

            const startTiltLoop = () => {
                if (!rafId) rafId = requestAnimationFrame(stepTilt);
            };

            document.addEventListener('pointermove', (e) => {
                if (isScrolling) return;
                let spot = e.target.closest('.pg-spotlight');
                if (!spot) {
                    const dynamicCard = e.target.closest(CARD_SELECTOR);
                    if (dynamicCard) {
                        enhanceMediaCard(dynamicCard, 0);
                        spot = dynamicCard;
                    }
                }

                if (currentHoverEl && currentHoverEl !== spot) {
                    const prev = tiltStates.get(currentHoverEl);
                    if (prev) {
                        prev.hovered = false;
                        prev.tRx = 0; prev.tRy = 0; prev.tLift = 0; prev.tScale = 1;
                        prev.tIx = 0; prev.tIy = 0; prev.tIscale = 1;
                        startTiltLoop();
                    }
                    currentHoverEl = null;
                }

                if (!spot) return;

                const rect = spot.getBoundingClientRect();
                const x = e.clientX - rect.left;
                const y = e.clientY - rect.top;

                if (!spot.classList.contains('pg-tilt')) {
                    spot.style.setProperty('--mx', `${x.toFixed(1)}px`);
                    spot.style.setProperty('--my', `${y.toFixed(1)}px`);
                    return;
                }

                currentHoverEl = spot;
                const s = getTiltState(spot);
                const nx = (x / rect.width) - 0.5;
                const ny = (y / rect.height) - 0.5;

                s.hovered = true;
                s.tMx = x;
                s.tMy = y;
                const isCalmCard = Boolean(spot.closest('.pg-calm-catalog'));
                const isCompactCard = spot.classList.contains('pg-compact-card') || rect.height < 120;
                const isWideCard = rect.width > 720;
                const maxRotY = isCalmCard ? 0 : (isCompactCard ? 1.0 : (isWideCard ? 0 : (s.isImageCard ? 2.8 : 1.2)));
                const maxRotX = isCalmCard ? 0 : (isCompactCard ? 0.6 : (isWideCard ? 0 : (s.isImageCard ? 2.0 : 0.8)));
                s.tRy = nx * (maxRotY * 2);
                s.tRx = -ny * (maxRotX * 2);
                s.tLift = isCalmCard ? (isWideCard ? -3 : -6) : (isCompactCard ? -3.5 : (isWideCard ? -3 : (s.isImageCard ? -11 : -4.5)));
                s.tScale = isCalmCard ? (isWideCard ? 1.005 : 1.018) : (isCompactCard ? 1.012 : (isWideCard ? 1.006 : (s.isImageCard ? 1.028 : 1.014)));

                if (s.img) {
                    s.tIx = (isCalmCard || isCompactCard) ? 0 : -nx * 10;
                    s.tIy = (isCalmCard || isCompactCard) ? 0 : -ny * 7;
                    s.tIscale = isCalmCard ? 1.035 : (isCompactCard ? 1.04 : 1.09);
                }

                startTiltLoop();
            }, { passive: true });

            document.addEventListener('pointerout', (e) => {
                if (!currentHoverEl) return;
                if (!e.relatedTarget || !currentHoverEl.contains(e.relatedTarget)) {
                    const prev = tiltStates.get(currentHoverEl);
                    if (prev) {
                        prev.hovered = false;
                        prev.tRx = 0; prev.tRy = 0; prev.tLift = 0; prev.tScale = 1;
                        prev.tIx = 0; prev.tIy = 0; prev.tIscale = 1;
                        startTiltLoop();
                    }
                    currentHoverEl = null;
                }
            });
        }

        // Global Click Ripple (bound once)
        if (!reducedMotion) {
            document.addEventListener('pointerdown', (e) => {
                const target = e.target.closest('main button:not(:disabled), main a.rounded-full, header button:not(:disabled)');
                if (!target) return;
                const style = window.getComputedStyle(target);
                if (style.position === 'static') target.classList.add('pg-ripple-host');
                else target.style.overflow = target.style.overflow || 'hidden';

                const rect = target.getBoundingClientRect();
                const size = Math.max(rect.width, rect.height);
                const wave = document.createElement('span');
                wave.className = 'pg-ripple-wave';
                wave.style.width = `${size}px`;
                wave.style.height = `${size}px`;
                wave.style.left = `${e.clientX - rect.left}px`;
                wave.style.top = `${e.clientY - rect.top}px`;
                target.appendChild(wave);
                setTimeout(() => wave.remove(), 580);
            });
        }

        // Cegah scroll mouse/touchpad mengubah angka pada input[type="number"]
        document.addEventListener('wheel', () => {
            if (document.activeElement && document.activeElement.type === 'number') {
                document.activeElement.blur();
            }
        }, { passive: true });

        // Format otomatis pemisah ribuan titik (.) pada input harga [data-rupiah-input]
        const formatRupiahDigits = (raw) => {
            const digits = String(raw ?? '').replace(/\D+/g, '').replace(/^0+(?=\d)/, '');
            if (!digits) return '';
            return digits.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
        };

        const syncAllRupiahInputs = () => {
            document.querySelectorAll('input[data-rupiah-input]').forEach((input) => {
                if (input.value !== '') {
                    input.value = formatRupiahDigits(input.value);
                }
            });
        };

        document.addEventListener('input', (e) => {
            const input = e.target;
            if (!input || !input.matches || !input.matches('input[data-rupiah-input]')) return;
            const prevLen = input.value.length;
            const cursor = input.selectionStart ?? prevLen;
            const formatted = formatRupiahDigits(input.value);
            if (input.value !== formatted) {
                input.value = formatted;
                const diff = formatted.length - prevLen;
                const nextPos = Math.max(0, Math.min(formatted.length, cursor + diff));
                try { input.setSelectionRange(nextPos, nextPos); } catch (_) {}
            }
        });

        document.addEventListener('DOMContentLoaded', () => {
            initPgMotionPage();
            syncAllRupiahInputs();
        });
        document.addEventListener('livewire:navigated', () => {
            requestAnimationFrame(() => {
                initPgMotionPage();
                syncAllRupiahInputs();
            });
        });
        document.addEventListener('alpine:initialized', () => requestAnimationFrame(registerTiltCards));
    })();
</script>
