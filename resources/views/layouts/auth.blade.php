<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Pangrango Space — Masuk & Daftar')</title>

    {{-- Google Fonts: Plus Jakarta Sans & Inter --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">

    {{-- Tailwind CSS v4 CDN --}}
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>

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
    </style>
</head>
<body class="relative min-h-screen flex flex-col justify-center overflow-x-hidden antialiased font-sans bg-[#1B3800]">

    {{-- Background Foto Kafe Blur --}}
    <div class="fixed inset-0 -z-10">
        <img
            src="{{ asset('images/hero-cafe.jpg') }}"
            alt="Pangrango Space Cafe"
            class="w-full h-full object-cover blur-[4px] scale-105"
        >
        <div class="absolute inset-0 bg-black/45"></div>
    </div>

    {{-- Tombol Kembali ke Beranda (Floating Pojok Kiri Atas agar Card tetap Pas di Tengah) --}}
    <a
        href="{{ route('home') }}"
        class="fixed top-4 left-4 sm:top-6 sm:left-6 z-20 inline-flex items-center gap-2 px-3.5 py-1.5 sm:px-4 sm:py-2 rounded-full bg-white/90 hover:bg-white text-[#1B3800] text-xs font-bold shadow-sm backdrop-blur-sm transition-all hover:scale-105"
    >
        <svg class="w-3.5 h-3.5 sm:w-4 sm:h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M19 12H5m7-7-7 7 7 7"/>
        </svg>
        Kembali ke Beranda
    </a>

    {{-- Konten Card Auth (Center Horizontal & Vertical) --}}
    <main class="w-full min-h-screen px-4 pt-14 pb-6 sm:py-6 flex items-center justify-center">
        @yield('content')
    </main>

    {{-- Script Show / Hide Password untuk Semua Input Password --}}
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            document.querySelectorAll('[data-toggle-password]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    const targetId = btn.dataset.togglePassword;
                    const input = document.getElementById(targetId);
                    const iconShow = btn.querySelector('.icon-eye-open');
                    const iconHide = btn.querySelector('.icon-eye-off');
                    if (!input) return;

                    const isPassword = input.type === 'password';
                    input.type = isPassword ? 'text' : 'password';
                    iconShow?.classList.toggle('hidden', isPassword);
                    iconHide?.classList.toggle('hidden', !isPassword);
                });
            });
        });
    </script>
</body>
</html>