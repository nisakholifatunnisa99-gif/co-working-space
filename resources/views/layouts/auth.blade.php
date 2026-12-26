<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}?v=1">
    <title>@yield('title', 'Pangrango Space — Masuk & Daftar')</title>

    {{-- Google Fonts: Plus Jakarta Sans & Inter --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">

    {{-- Tailwind CSS v4 CDN & Iconify (Alpine.js disediakan otomatis oleh Livewire 3) --}}
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
    <script src="https://code.iconify.design/iconify-icon/3.0.5/iconify-icon.min.js"></script>
    @livewireStyles

    <style type="text/tailwindcss">
        @theme {
            --font-sans: "Plus Jakarta Sans", ui-sans-serif, system-ui, sans-serif;
            --font-body: "Inter", ui-sans-serif, system-ui, sans-serif;
        }
    </style>

    <style>
        .font-body {
            font-family: "Inter", ui-sans-serif, system-ui, sans-serif;
        }

        @keyframes authCardIn {
            from {
                opacity: 0;
                transform: translateY(20px) scale(0.98);
            }
            to {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }

        .animate-auth-card {
            animation: authCardIn 0.55s cubic-bezier(0.22, 1, 0.36, 1) forwards;
        }

        [x-cloak] { display: none !important; }
    </style>

    @include('partials.motion-assets')
</head>
<body data-layout="auth" class="relative min-h-screen flex flex-col justify-center overflow-x-hidden antialiased font-sans bg-[#1B3800]">

    {{-- Background Foto Kafe Blur --}}
    <div class="fixed inset-0 -z-10 overflow-hidden">
        <img
            src="{{ asset('images/hero-cafe.jpg') }}"
            alt="Pangrango Space Cafe"
            class="w-full h-full object-cover blur-[4px] pg-ken-burns"
        >
        <div class="absolute inset-0 bg-black/45"></div>
    </div>

    {{-- Tombol Kembali ke Beranda (Floating Pojok Kiri Atas agar Card tetap Pas di Tengah) --}}
    <a
        href="{{ route('home') }}"
        wire:navigate
        class="fixed top-4 left-4 sm:top-6 sm:left-6 z-20 inline-flex items-center gap-2 px-3.5 py-1.5 sm:px-4 sm:py-2 rounded-full bg-white/90 hover:bg-white text-[#1B3800] text-xs font-bold shadow-sm backdrop-blur-sm transition-all hover:scale-105"
    >
        <iconify-icon icon="lucide:arrow-left" width="15" height="15" class="shrink-0"></iconify-icon>
        Kembali ke Beranda
    </a>

    {{-- Konten Card Auth (Center Horizontal & Vertical) --}}
    <main class="w-full min-h-screen px-4 pt-14 pb-6 sm:py-6 flex items-center justify-center">
        @yield('content')
    </main>

    @livewireScripts
</body>
</html>