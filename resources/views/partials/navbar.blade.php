<header
    id="main-navbar"
    x-data="{ mobileOpen: false, scrolled: window.scrollY > 20 }"
    @scroll.window="scrolled = window.scrollY > 20"
    :class="scrolled ? 'bg-white/90 backdrop-blur-md shadow-sm border-b border-slate-100' : 'bg-white'"
    class="sticky top-0 z-50 transition-all duration-300"
>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-20 flex items-center justify-between">
        {{-- Logo --}}
        <a href="{{ url('/') }}" class="flex items-center gap-3 group">
            <img
                src="{{ asset('images/logo-dark.png') }}"
                alt="Pangrango Space Logo"
                class="w-10 h-10 object-contain transition-transform duration-300 group-hover:-rotate-6 group-hover:scale-105"
            >
            <div class="leading-tight">
                <span class="block font-bold text-lg text-[#17361F] tracking-tight">
                    Pangrango Space
                </span>
                <span class="block text-xs font-medium text-slate-600">
                    Coffee &amp; Work
                </span>
            </div>
        </a>

        {{-- Navigasi Desktop --}}
        <nav class="hidden md:flex items-center gap-8">
            @php
    $isMenuRoute = request()->routeIs('menu');
    $isCoworkingRoute = request()->routeIs('coworking');
    $isAboutRoute = request()->routeIs('about');
    $isFaqRoute = request()->routeIs('faq');
    $isHomeRoute = request()->routeIs('home');

    $navLinks = [
        ['label' => 'Home', 'href' => $isHomeRoute ? '#home' : route('home'), 'active' => $isHomeRoute],
        ['label' => 'Coworking', 'href' => route('coworking'), 'active' => $isCoworkingRoute],
        ['label' => 'Menu', 'href' => route('menu'), 'active' => $isMenuRoute],
        ['label' => 'About', 'href' => route('about'), 'active' => $isAboutRoute],
        ['label' => 'FAQ', 'href' => route('faq'), 'active' => $isFaqRoute],
    ];
@endphp

            @foreach ($navLinks as $link)
                <a
                    href="{{ $link['href'] }}"
                    class="text-sm font-semibold relative py-1 group transition-colors {{ $link['active'] ? 'text-[#1B3800]' : 'text-slate-700 hover:text-[#1B3800]' }}"
                >
                    {{ $link['label'] }}
                    <span class="absolute bottom-0 left-0 h-0.5 bg-[#94DD22] transition-all duration-300 {{ $link['active'] ? 'w-full' : 'w-0 group-hover:w-full' }}"></span>
                </a>
            @endforeach
        </nav>

        {{-- Tombol Daftar & Masuk / User Auth + Hamburger Mobile --}}
        <div class="flex items-center gap-3">
            @auth
                <a
                    href="{{ url('/dashboard') }}"
                    class="hidden sm:inline-flex items-center justify-center px-6 py-2.5 rounded-full bg-[#94DD22] hover:bg-[#83CA10] text-[#1B3800] font-bold text-sm shadow-sm transition-all hover:scale-105 active:scale-95"
                >
                    {{ auth()->user()->name }}
                </a>
            @else
                <a
                    href="{{ Route::has('register') ? route('register') : url('/register') }}"
                    class="hidden sm:inline-flex items-center justify-center px-6 py-2 rounded-full border border-[#1B3800] text-[#1B3800] hover:bg-[#1B3800]/5 font-bold text-sm transition-all hover:scale-105 active:scale-95"
                >
                    Daftar
                </a>
                <a
                    href="{{ Route::has('login') ? route('login') : url('/login') }}"
                    class="hidden sm:inline-flex items-center justify-center px-7 py-2.5 rounded-full bg-[#94DD22] hover:bg-[#83CA10] text-[#1B3800] font-bold text-sm shadow-sm transition-all hover:scale-105 active:scale-95"
                >
                    Masuk
                </a>
            @endauth

            <button
                @click="mobileOpen = !mobileOpen"
                :aria-expanded="mobileOpen"
                type="button"
                class="md:hidden p-2 rounded-lg text-slate-700 hover:bg-slate-100 cursor-pointer"
                aria-label="Toggle Menu"
            >
                <svg x-show="!mobileOpen" class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
                </svg>
                <svg x-cloak x-show="mobileOpen" class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>
    </div>

    {{-- Menu Drawer Mobile --}}
    <div x-cloak x-show="mobileOpen" x-transition @click="if ($event.target.closest('a')) mobileOpen = false" class="md:hidden bg-white border-t border-slate-100">
        <div class="px-4 py-4 flex flex-col gap-2">
            <a href="{{ $isHomeRoute ? '#home' : route('home') }}" class="py-2 px-3 rounded-lg text-sm font-semibold {{ $isHomeRoute ? 'bg-lime-50 text-[#1B3800]' : 'text-slate-700 hover:bg-lime-50 hover:text-[#1B3800]' }}">Home</a>
            <a href="{{ route('coworking') }}" class="py-2 px-3 rounded-lg text-sm font-semibold {{ $isCoworkingRoute ? 'bg-lime-50 text-[#1B3800]' : 'text-slate-700 hover:bg-lime-50 hover:text-[#1B3800]' }}">Coworking</a>
            <a href="{{ route('menu') }}" class="py-2 px-3 rounded-lg text-sm font-semibold {{ $isMenuRoute ? 'bg-lime-50 text-[#1B3800]' : 'text-slate-700 hover:bg-lime-50 hover:text-[#1B3800]' }}">Menu</a>
            <a href="{{ route('about') }}" class="py-2 px-3 rounded-lg text-sm font-semibold {{ $isAboutRoute ? 'bg-lime-50 text-[#1B3800]' : 'text-slate-700 hover:bg-lime-50 hover:text-[#1B3800]' }}">About</a>
            <a href="{{ route('faq') }}" class="py-2 px-3 rounded-lg text-sm font-semibold {{ $isFaqRoute ? 'bg-lime-50 text-[#1B3800]' : 'text-slate-700 hover:bg-lime-50 hover:text-[#1B3800]' }}">FAQ</a>

            @auth
                <a
                    href="{{ url('/dashboard') }}"
                    class="mt-2 text-center py-2.5 rounded-full bg-[#94DD22] text-[#1B3800] font-bold text-sm"
                >
                    {{ auth()->user()->name }}
                </a>
            @else
                <div class="mt-2 grid grid-cols-2 gap-2">
                    <a
                        href="{{ Route::has('register') ? route('register') : url('/register') }}"
                        class="text-center py-2.5 rounded-full border border-[#1B3800] text-[#1B3800] font-bold text-sm"
                    >
                        Daftar
                    </a>
                    <a
                        href="{{ Route::has('login') ? route('login') : url('/login') }}"
                        class="text-center py-2.5 rounded-full bg-[#94DD22] text-[#1B3800] font-bold text-sm"
                    >
                        Masuk
                    </a>
                </div>
            @endauth
        </div>
    </div>
</header>