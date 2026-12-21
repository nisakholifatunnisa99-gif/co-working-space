<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}?v=1">
    <title>@yield('title', 'Pangrango Space — Coffee & Work')</title>

    {{-- Google Fonts: Plus Jakarta Sans & Inter --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">

    {{-- Tailwind CSS v4 CDN & Iconify (Alpine.js disediakan otomatis oleh Livewire 3) --}}
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
    <script src="https://code.iconify.design/iconify-icon/3.0.5/iconify-icon.min.js"></script>
    @livewireStyles

    {{-- Konfigurasi Theme Tailwind v4 --}}
    <style type="text/tailwindcss">
        @theme {
            --font-sans: "Plus Jakarta Sans", ui-sans-serif, system-ui, sans-serif;
            --font-body: "Inter", ui-sans-serif, system-ui, sans-serif;

            --color-pangrango-primary: #1B3800;
            --color-pangrango-dark: #1B3800;
            --color-pangrango-forest: #17361F;
            --color-pangrango-lime: #94DD22;
            --color-pangrango-lime-hover: #83CA10;
            --color-pangrango-border: #C3E69A;
            --color-pangrango-body: #333333;
        }
    </style>

    @stack('styles')

    {{-- CSS Animasi --}}
    <style>
        @keyframes fadeUp {
            from {
                opacity: 0;
                transform: translateY(24px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .animate-fade-up {
            animation: fadeUp 0.7s cubic-bezier(0.22, 1, 0.36, 1) forwards;
        }

        @keyframes marquee {
            0% {
                transform: translateX(0%);
            }
            100% {
                transform: translateX(-50%);
            }
        }

        .animate-marquee {
            display: flex;
            width: max-content;
            animation: marquee 28s linear infinite;
        }

        .animate-marquee:hover {
            animation-play-state: paused;
        }

        /* Hanya sembunyikan sementara jika JS aktif */
        html.js-ready .reveal {
            opacity: 0;
            transform: translateY(24px) scale(0.985);
            transition: opacity 0.68s cubic-bezier(0.22, 1, 0.36, 1),
                        transform 0.68s cubic-bezier(0.22, 1, 0.36, 1);
        }

        html.js-ready .reveal.is-visible {
            opacity: 1;
            transform: translateY(0) scale(1);
        }

        [x-cloak] { display: none !important; }
    </style>

    @include('partials.motion-assets')
</head>
<body data-layout="public" class="bg-white text-slate-900 antialiased font-sans flex flex-col min-h-screen">

    @include('partials.navbar')

    <main class="flex-1">
        @yield('content')
    </main>

    @include('partials.footer')
    @include('partials.price-modal')

    {{-- Animasi Scroll Reveal & Counter Stats --}}
    <script>
        document.documentElement.classList.add('js-ready');

        const initPangrangoAnimations = () => {
            const revealEls = document.querySelectorAll('.reveal');
            const showElement = (el) => {
                el.style.transitionDelay = `${el.dataset.delay || '0'}ms`;
                el.classList.add('is-visible');
            };

            if ('IntersectionObserver' in window) {
                const revealObserver = new IntersectionObserver((entries, observer) => {
                    entries.forEach((entry) => {
                        if (entry.isIntersecting) {
                            showElement(entry.target);
                            observer.unobserve(entry.target);
                        }
                    });
                }, { threshold: 0.05 });
                revealEls.forEach((el) => revealObserver.observe(el));
            } else {
                revealEls.forEach(showElement);
            }

            document.querySelectorAll('.counter-value').forEach((counter) => {
                const target = parseFloat(counter.dataset.target || '0');
                const suffix = counter.dataset.suffix || '';
                const isDecimal = counter.dataset.decimal === 'true';
                const startTime = performance.now();

                const updateCounter = (now) => {
                    const progress = Math.min((now - startTime) / 1200, 1);
                    const current = target * (1 - Math.pow(1 - progress, 3));
                    counter.textContent = (isDecimal ? current.toFixed(1) : Math.floor(current)) + suffix;
                    if (progress < 1) requestAnimationFrame(updateCounter);
                    else counter.textContent = (isDecimal ? target.toFixed(1) : target) + suffix;
                };
                requestAnimationFrame(updateCounter);
            });
        };

        document.addEventListener('DOMContentLoaded', initPangrangoAnimations);
        document.addEventListener('livewire:navigated', initPangrangoAnimations);
    </script>

    @livewireScripts
    @stack('scripts')
</body>
</html>