<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard Pelanggan — Pangrango Space')</title>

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

        @keyframes fadeUp {
            from { opacity: 0; transform: translateY(16px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .animate-fade-up {
            animation: fadeUp 0.5s cubic-bezier(0.22, 1, 0.36, 1) forwards;
        }
    </style>

    @stack('styles')
</head>
<body class="bg-white text-[#333333] antialiased font-sans min-h-screen flex">

    @php
        $userName = auth()->user()->name ?? ($customer->name ?? 'Dina Aulia');
        $userMeta = $customer->membership ?? 'Member Dedicated · Bogor';

        $sidebarMenus = [
            [
                'label' => 'Beranda',
                'href' => route('dashboard'),
                'active' => request()->routeIs('dashboard'),
                'icon' => 'home',
            ],
            [
                'label' => 'Pesan Menu',
                'href' => route('menu'),
                'active' => request()->routeIs('customer.menu*'),
                'icon' => 'utensils',
            ],
            [
                'label' => 'Pesan Ruangan',
                'href' => Route::has('coworking') ? route('coworking') : url('/coworking'),
                'active' => request()->routeIs('customer.spaces*'),
                'icon' => 'calendar',
            ],
            [
                'label' => 'Riwayat Pesanan',
                'href' => '#riwayat-pesanan',
                'active' => request()->routeIs('customer.orders*'),
                'icon' => 'receipt',
            ],
            [
                'label' => 'Riwayat Point',
                'href' => '#riwayat-point',
                'active' => request()->routeIs('customer.points*'),
                'icon' => 'award',
            ],
        ];
    @endphp

    {{-- Overlay Backdrop Mobile --}}
    <div id="sidebar-backdrop" class="fixed inset-0 z-40 bg-black/40 backdrop-blur-xs hidden lg:hidden"></div>

    {{-- ================= SIDEBAR KIRI ================= --}}
    <aside
        id="customer-sidebar"
        class="fixed lg:sticky top-0 left-0 z-50 h-screen w-64 shrink-0 bg-[#F4F6EE] border-r border-slate-200/80 flex flex-col justify-between px-4 py-6 -translate-x-full lg:translate-x-0 transition-transform duration-300"
    >
        <div>
            {{-- Logo Brand --}}
            <div class="flex items-center justify-between px-2">
                <a href="{{ route('home') }}" class="flex items-center gap-3 group">
                    <img
                        src="{{ asset('images/logo-dark.png') }}"
                        alt="Pangrango Space Logo"
                        class="w-9 h-9 object-contain transition-transform duration-300 group-hover:-rotate-6"
                    >
                    <div class="leading-tight">
                        <span class="block font-bold text-base text-[#1B3800] tracking-tight">
                            Pangrango Space
                        </span>
                        <span class="block text-[11px] font-medium text-slate-600">
                            Coffee &amp; Work
                        </span>
                    </div>
                </a>

                <button
                    id="sidebar-close-btn"
                    type="button"
                    aria-label="Tutup Menu"
                    class="lg:hidden p-1.5 rounded-lg text-slate-600 hover:bg-slate-200/70 cursor-pointer"
                >
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            {{-- Navigasi Sidebar --}}
            <nav class="mt-8 space-y-1.5">
                @foreach ($sidebarMenus as $nav)
                    <a
                        href="{{ $nav['href'] }}"
                        class="flex items-center gap-3 px-4 py-2.5 rounded-xl text-xs sm:text-[13px] transition-all duration-200 {{ $nav['active'] ? 'bg-[#1B3800] text-white font-semibold shadow-xs' : 'text-[#1B3800]/80 font-medium hover:bg-[#94DD22]/20 hover:text-[#1B3800]' }}"
                    >
                        @switch($nav['icon'])
                            @case('home')
                                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m3 10 9-7 9 7v10a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2Z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 22V12h6v10"/>
                                </svg>
                                @break
                            @case('utensils')
                                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 2v7c0 1.1.9 2 2 2h4a2 2 0 0 0 2-2V2M7 2v20M21 15V2a5 5 0 0 0-5 5v6c0 1.1.9 2 2 2h3Zm0 0v7"/>
                                </svg>
                                @break
                            @case('calendar')
                                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <rect width="18" height="18" x="3" y="4" rx="2"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M16 2v4M8 2v4M3 10h18"/>
                                </svg>
                                @break
                            @case('receipt')
                                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 2v20l3-2 2 2 3-2 3 2 2-2 3 2V2l-3 2-2-2-3 2-3-2-2 2-3-2Z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M8 10h8M8 14h5"/>
                                </svg>
                                @break
                            @default
                                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <circle cx="12" cy="12" r="9"/>
                                    <polygon points="12 7 13.5 10.5 17 11 14.5 13.5 15 17 12 15.2 9 17 9.5 13.5 7 11 10.5 10.5 12 7"/>
                                </svg>
                        @endswitch
                        <span>{{ $nav['label'] }}</span>
                    </a>
                @endforeach
            </nav>
        </div>

        {{-- Info User & Keluar Akun (Bawah Sidebar) --}}
        <div class="pt-4 border-t border-slate-200/80 px-2">
            <p class="font-sans text-xs font-bold text-[#1B3800]">
                {{ $userName }}
            </p>
            <p class="font-body text-[11px] text-slate-500 mt-0.5">
                {{ $userMeta }}
            </p>

            @if (Route::has('logout'))
                <form action="{{ route('logout') }}" method="POST" class="mt-3">
                    @csrf
                    <button
                        type="submit"
                        class="inline-flex items-center gap-2 text-xs font-bold text-[#1B3800] hover:text-red-600 transition-colors cursor-pointer"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4m7 14 5-5-5-5m5 5H9"/>
                        </svg>
                        <span>Keluar Akun</span>
                    </button>
                </form>
            @else
                <a
                    href="{{ route('home') }}"
                    class="mt-3 inline-flex items-center gap-2 text-xs font-bold text-[#1B3800] hover:text-red-600 transition-colors"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4m7 14 5-5-5-5m5 5H9"/>
                    </svg>
                    <span>Keluar Akun</span>
                </a>
            @endif
        </div>
    </aside>

    {{-- ================= KONTEN UTAMA KANAN ================= --}}
    <div class="flex-1 min-w-0 flex flex-col bg-white">
        {{-- Topbar Mobile (hanya muncul di layar kecil) --}}
        <div class="lg:hidden flex items-center justify-between px-4 py-3 border-b border-slate-200 bg-[#F4F6EE]">
            <div class="flex items-center gap-2.5">
                <img src="{{ asset('images/logo-dark.png') }}" alt="Logo" class="w-8 h-8 object-contain">
                <span class="font-bold text-sm text-[#1B3800]">Pangrango Space</span>
            </div>

            <button
                id="sidebar-open-btn"
                type="button"
                aria-label="Buka Menu"
                class="p-2 rounded-lg text-[#1B3800] hover:bg-slate-200/70 cursor-pointer"
            >
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
                </svg>
            </button>
        </div>

        <main class="flex-1 p-5 sm:p-8 lg:p-9 max-w-6xl w-full">
            @yield('content')
        </main>
    </div>

    {{-- Script Toggle Sidebar Mobile --}}
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const sidebar = document.getElementById('customer-sidebar');
            const backdrop = document.getElementById('sidebar-backdrop');
            const openBtn = document.getElementById('sidebar-open-btn');
            const closeBtn = document.getElementById('sidebar-close-btn');

            const openSidebar = () => {
                sidebar?.classList.remove('-translate-x-full');
                backdrop?.classList.remove('hidden');
            };

            const closeSidebar = () => {
                sidebar?.classList.add('-translate-x-full');
                backdrop?.classList.add('hidden');
            };

            openBtn?.addEventListener('click', openSidebar);
            closeBtn?.addEventListener('click', closeSidebar);
            backdrop?.addEventListener('click', closeSidebar);
        });
    </script>

    @stack('scripts')
</body>
</html>