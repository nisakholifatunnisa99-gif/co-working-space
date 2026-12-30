<header
    id="main-navbar"
    x-data="{ mobileOpen: false, scrolled: window.scrollY > 20 }"
    @scroll.window.passive="const s = window.scrollY > 20; if (scrolled !== s) scrolled = s"
    :class="scrolled ? 'bg-white shadow-sm border-b border-slate-200/70' : 'bg-white'"
    class="sticky top-0 z-50 transition-shadow duration-200"
>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-[clamp(3.75rem,7.8vh,5rem)] flex items-center justify-between gap-3">
        {{-- Logo --}}
        <a href="{{ route('home') }}" wire:navigate class="flex items-center gap-2.5 sm:gap-3 group min-w-0">
            <img
                src="{{ asset('images/logo-dark.png') }}"
                alt="Pangrango Space Logo"
                class="w-9 h-9 sm:w-10 sm:h-10 object-contain shrink-0 transition-transform duration-300 group-hover:-rotate-6 group-hover:scale-105"
            >
            <div class="leading-tight min-w-0">
                <span class="block font-bold text-base sm:text-lg text-[#17361F] tracking-tight truncate">
                    Pangrango Space
                </span>
                <span class="block text-[11px] sm:text-xs font-medium text-slate-600 truncate">
                    Coffee &amp; Work
                </span>
            </div>
        </a>

        {{-- Navigasi Desktop & Tablet --}}
        <nav class="hidden md:flex items-center gap-5 lg:gap-7 xl:gap-8 shrink-0">
            @php
    $isMenuRoute = request()->routeIs('menu');
    $isCoworkingRoute = request()->routeIs('coworking');
    $isAboutRoute = request()->routeIs('about');
    $isFaqRoute = request()->routeIs('faq');
    $isHomeRoute = request()->routeIs('home');

    $navLinks = [
        ['label' => 'Home', 'href' => $isHomeRoute ? '#home' : route('home'), 'active' => $isHomeRoute],
        ['label' => 'About', 'href' => route('about'), 'active' => $isAboutRoute],
        ['label' => 'Coworking', 'href' => route('coworking'), 'active' => $isCoworkingRoute],
        ['label' => 'Menu', 'href' => route('menu'), 'active' => $isMenuRoute],
        ['label' => 'FAQ', 'href' => route('faq'), 'active' => $isFaqRoute],
    ];
@endphp

            @foreach ($navLinks as $link)
                <a
                    href="{{ $link['href'] }}"
                    @if (!str_starts_with($link['href'], '#')) wire:navigate @endif
                    class="text-xs lg:text-sm font-semibold relative py-1 group transition-colors whitespace-nowrap {{ $link['active'] ? 'text-[#1B3800]' : 'text-slate-700 hover:text-[#1B3800]' }}"
                >
                    {{ $link['label'] }}
                    <span class="absolute bottom-0 left-0 h-0.5 bg-[#94DD22] transition-all duration-300 {{ $link['active'] ? 'w-full' : 'w-0 group-hover:w-full' }}"></span>
                </a>
            @endforeach
        </nav>

        {{-- Tombol Daftar & Masuk / User Auth + Hamburger Mobile --}}
        <div class="flex items-center gap-2 sm:gap-2.5 lg:gap-3 shrink-0">
            @auth
                <a
                    href="{{ route(auth()->user()->dashboardRouteName()) }}"
                    title="Buka Dashboard"
                    class="hidden sm:inline-flex items-center justify-center gap-1.5 lg:gap-2 px-3.5 lg:px-5 py-2 lg:py-2.5 rounded-full bg-[#94DD22] hover:bg-[#83CA10] text-[#1B3800] font-bold text-xs lg:text-sm shadow-sm transition-all hover:scale-105 active:scale-95 max-w-[11rem]"
                >
                    <iconify-icon icon="lucide:layout-dashboard" width="15" height="15" class="block shrink-0"></iconify-icon>
                    <span class="truncate">{{ auth()->user()->nama }}</span>
                </a>
                <form action="{{ route('logout') }}" method="POST" class="hidden sm:inline-flex">
                    @csrf
                    <button
                        type="submit"
                        title="Keluar Akun"
                        class="inline-flex items-center justify-center gap-1.5 px-3.5 lg:px-4 py-2 rounded-full border border-red-200 bg-red-50 hover:bg-red-600 text-red-600 hover:text-white hover:border-red-600 font-bold text-xs transition-all cursor-pointer"
                    >
                        <iconify-icon icon="lucide:log-out" width="14" height="14" class="block shrink-0"></iconify-icon>
                        <span>Keluar</span>
                    </button>
                </form>
            @else
                <a
                    href="{{ Route::has('register') ? route('register', ['clear_draft' => 1]) : url('/register') }}"
                    wire:navigate
                    class="hidden sm:inline-flex items-center justify-center px-4 lg:px-6 py-2 rounded-full border border-[#1B3800] text-[#1B3800] hover:bg-[#1B3800]/5 font-bold text-xs lg:text-sm transition-all hover:scale-105 active:scale-95"
                >
                    Daftar
                </a>
                <a
                    href="{{ Route::has('login') ? route('login', ['clear_draft' => 1]) : url('/login') }}"
                    wire:navigate
                    class="hidden sm:inline-flex items-center justify-center px-5 lg:px-7 py-2 lg:py-2.5 rounded-full bg-[#94DD22] hover:bg-[#83CA10] text-[#1B3800] font-bold text-xs lg:text-sm shadow-sm transition-all hover:scale-105 active:scale-95"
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
                <iconify-icon x-show="!mobileOpen" icon="lucide:menu" width="24" height="24" class="block"></iconify-icon>
                <iconify-icon x-cloak x-show="mobileOpen" icon="lucide:x" width="24" height="24" class="block"></iconify-icon>
            </button>
        </div>
    </div>

    {{-- Menu Drawer Mobile --}}
    <div x-cloak x-show="mobileOpen" x-transition @click="if ($event.target.closest('a')) mobileOpen = false" class="md:hidden bg-white border-t border-slate-100">
        <div class="px-4 py-4 flex flex-col gap-2">
            <a href="{{ $isHomeRoute ? '#home' : route('home') }}" @if (!$isHomeRoute) wire:navigate @endif class="py-2 px-3 rounded-lg text-sm font-semibold {{ $isHomeRoute ? 'bg-lime-50 text-[#1B3800]' : 'text-slate-700 hover:bg-lime-50 hover:text-[#1B3800]' }}">Home</a>
             <a href="{{ route('about') }}" wire:navigate class="py-2 px-3 rounded-lg text-sm font-semibold {{ $isAboutRoute ? 'bg-lime-50 text-[#1B3800]' : 'text-slate-700 hover:bg-lime-50 hover:text-[#1B3800]' }}">About</a>
            <a href="{{ route('coworking') }}" wire:navigate class="py-2 px-3 rounded-lg text-sm font-semibold {{ $isCoworkingRoute ? 'bg-lime-50 text-[#1B3800]' : 'text-slate-700 hover:bg-lime-50 hover:text-[#1B3800]' }}">Coworking</a>
            <a href="{{ route('menu') }}" wire:navigate class="py-2 px-3 rounded-lg text-sm font-semibold {{ $isMenuRoute ? 'bg-lime-50 text-[#1B3800]' : 'text-slate-700 hover:bg-lime-50 hover:text-[#1B3800]' }}">Menu</a>
            <a href="{{ route('faq') }}" wire:navigate class="py-2 px-3 rounded-lg text-sm font-semibold {{ $isFaqRoute ? 'bg-lime-50 text-[#1B3800]' : 'text-slate-700 hover:bg-lime-50 hover:text-[#1B3800]' }}">FAQ</a>

            @auth
                <div class="mt-2 grid grid-cols-1 min-[360px]:grid-cols-2 gap-2">
                    <a
                        href="{{ route(auth()->user()->dashboardRouteName()) }}"
                        wire:navigate
                        class="inline-flex items-center justify-center gap-1.5 py-2.5 px-3 rounded-full bg-[#94DD22] text-[#1B3800] font-bold text-sm"
                    >
                        <iconify-icon icon="lucide:layout-dashboard" width="15" height="15" class="block shrink-0"></iconify-icon>
                        <span class="truncate">{{ auth()->user()->nama }}</span>
                    </a>
                    <form action="{{ route('logout') }}" method="POST">
                        @csrf
                        <button
                            type="submit"
                            class="w-full inline-flex items-center justify-center gap-1.5 py-2.5 px-3 rounded-full border border-red-200 bg-red-50 text-red-600 font-bold text-sm cursor-pointer"
                        >
                            <iconify-icon icon="lucide:log-out" width="15" height="15" class="block shrink-0"></iconify-icon>
                            <span>Keluar</span>
                        </button>
                    </form>
                </div>
            @else
                <div class="mt-2 grid grid-cols-1 min-[360px]:grid-cols-2 gap-2">
                    <a
                        href="{{ Route::has('register') ? route('register', ['clear_draft' => 1]) : url('/register') }}"
                        wire:navigate
                        class="text-center py-2.5 rounded-full border border-[#1B3800] text-[#1B3800] font-bold text-sm"
                    >
                        Daftar
                    </a>
                    <a
                        href="{{ Route::has('login') ? route('login', ['clear_draft' => 1]) : url('/login') }}"
                        wire:navigate
                        class="text-center py-2.5 rounded-full bg-[#94DD22] text-[#1B3800] font-bold text-sm"
                    >
                        Masuk
                    </a>
                </div>
            @endauth
        </div>
    </div>
</header>