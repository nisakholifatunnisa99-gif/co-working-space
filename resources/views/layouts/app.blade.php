<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Pangrango Space — Coffee & Work')</title>

    {{-- Google Fonts: Plus Jakarta Sans & Inter --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">

    {{-- Tailwind CSS v4 CDN --}}
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>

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
        html {
            scroll-behavior: smooth;
        }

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
            transform: translateY(24px);
            transition: opacity 0.65s cubic-bezier(0.22, 1, 0.36, 1),
                        transform 0.65s cubic-bezier(0.22, 1, 0.36, 1);
        }

        html.js-ready .reveal.is-visible {
            opacity: 1;
            transform: translateY(0);
        }
    </style>
</head>
<body class="bg-white text-slate-900 antialiased font-sans flex flex-col min-h-screen">

    @include('partials.navbar')

    <main class="flex-1">
        @yield('content')
    </main>

    @include('partials.footer')
    @include('partials.price-modal')

    {{-- JavaScript Interaktif & Animasi langsung di layout (tanpa perlu public/js/app.js) --}}
    <script>
        document.documentElement.classList.add('js-ready');

        document.addEventListener('DOMContentLoaded', () => {
            // 1. Navbar Scroll Effect
            const navbar = document.getElementById('main-navbar');
            if (navbar) {
                window.addEventListener('scroll', () => {
                    if (window.scrollY > 20) {
                        navbar.classList.add('bg-white/90', 'backdrop-blur-md', 'shadow-sm', 'border-b', 'border-slate-100');
                        navbar.classList.remove('bg-white');
                    } else {
                        navbar.classList.remove('bg-white/90', 'backdrop-blur-md', 'shadow-sm', 'border-b', 'border-slate-100');
                        navbar.classList.add('bg-white');
                    }
                });
            }

            // 2. Mobile Menu Toggle
            const mobileBtn = document.getElementById('mobile-menu-btn');
            const mobileMenu = document.getElementById('mobile-menu');
            const iconOpen = document.getElementById('menu-icon-open');
            const iconClose = document.getElementById('menu-icon-close');

            if (mobileBtn && mobileMenu) {
                mobileBtn.addEventListener('click', () => {
                    mobileMenu.classList.toggle('hidden');
                    iconOpen?.classList.toggle('hidden');
                    iconClose?.classList.toggle('hidden');
                });

                mobileMenu.querySelectorAll('a').forEach((link) => {
                    link.addEventListener('click', () => {
                        mobileMenu.classList.add('hidden');
                        iconOpen?.classList.remove('hidden');
                        iconClose?.classList.add('hidden');
                    });
                });
            }

            // 3. Scroll Reveal Observer
            const revealEls = document.querySelectorAll('.reveal');
            const showElement = (el) => {
                const delay = el.dataset.delay || '0';
                el.style.transitionDelay = `${delay}ms`;
                el.classList.add('is-visible');
            };

            if ('IntersectionObserver' in window) {
                const revealObserver = new IntersectionObserver(
                    (entries, observer) => {
                        entries.forEach((entry) => {
                            if (entry.isIntersecting) {
                                showElement(entry.target);
                                observer.unobserve(entry.target);
                            }
                        });
                    },
                    { threshold: 0.05 }
                );
                revealEls.forEach((el) => revealObserver.observe(el));
            } else {
                revealEls.forEach(showElement);
            }

            // 4. Counter Animation untuk Hero Stats
            document.querySelectorAll('.counter-value').forEach((counter) => {
                const target = parseFloat(counter.dataset.target || '0');
                const suffix = counter.dataset.suffix || '';
                const isDecimal = counter.dataset.decimal === 'true';
                const duration = 1200;
                const startTime = performance.now();

                const updateCounter = (now) => {
                    const progress = Math.min((now - startTime) / duration, 1);
                    const eased = 1 - Math.pow(1 - progress, 3);
                    const current = target * eased;

                    counter.textContent = (isDecimal ? current.toFixed(1) : Math.floor(current)) + suffix;
                    if (progress < 1) {
                        requestAnimationFrame(updateCounter);
                    } else {
                        counter.textContent = (isDecimal ? target.toFixed(1) : target) + suffix;
                    }
                };
                requestAnimationFrame(updateCounter);
            });

            // 5. Modal "Lihat Harga" Interaktif
            const modal = document.getElementById('price-modal');
            const modalBox = document.getElementById('price-modal-box');
            const closeBtns = document.querySelectorAll('[data-close-modal]');

            const formatRupiah = (val) =>
                new Intl.NumberFormat('id-ID', {
                    style: 'currency',
                    currency: 'IDR',
                    minimumFractionDigits: 0,
                }).format(Number(val) || 0);

            const openModal = (btn) => {
                if (!modal) return;
                document.getElementById('modal-image').src = btn.dataset.image || '';
                document.getElementById('modal-image').alt = btn.dataset.name || '';
                document.getElementById('modal-category').textContent = btn.dataset.categoryLabel || btn.dataset.category || 'Pangrango Space';
                document.getElementById('modal-title').textContent = btn.dataset.name || '';
                document.getElementById('modal-desc').textContent = btn.dataset.desc || '';

                const unitText = btn.dataset.unit ? ` / ${btn.dataset.unit}` : '';
                document.getElementById('modal-price').textContent = formatRupiah(btn.dataset.price) + unitText;

                modal.classList.remove('hidden');
                modal.classList.add('flex');
                requestAnimationFrame(() => {
                    modalBox.classList.remove('scale-95', 'opacity-0');
                    modalBox.classList.add('scale-100', 'opacity-100');
                });
            };

            const closeModal = () => {
                if (!modal) return;
                modalBox.classList.add('scale-95', 'opacity-0');
                modalBox.classList.remove('scale-100', 'opacity-100');
                setTimeout(() => {
                    modal.classList.add('hidden');
                    modal.classList.remove('flex');
                }, 200);
            };

            document.querySelectorAll('.btn-lihat-harga').forEach((btn) => {
                btn.addEventListener('click', () => openModal(btn));
            });

            closeBtns.forEach((btn) => btn.addEventListener('click', closeModal));
            modal?.addEventListener('click', (e) => {
                if (e.target === modal) closeModal();
            });
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') closeModal();
            });
        });
    </script>

    @stack('scripts')
</body>
</html>