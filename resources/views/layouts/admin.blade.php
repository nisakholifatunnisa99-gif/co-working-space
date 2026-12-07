<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard Admin — Pangrango Space')</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">

    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <script src="https://code.iconify.design/iconify-icon/3.0.5/iconify-icon.min.js"></script>

    <style type="text/tailwindcss">
        @theme {
            --font-sans: "Plus Jakarta Sans", ui-sans-serif, system-ui, sans-serif;
            --font-body: "Inter", ui-sans-serif, system-ui, sans-serif;
        }
    </style>

    <style>
        .font-body { font-family: "Inter", ui-sans-serif, system-ui, sans-serif; }
        [x-cloak] { display: none !important; }
    </style>

    @stack('styles')
</head>
<body x-data="{ sidebarOpen: false }" @keydown.escape.window="sidebarOpen = false" class="bg-white text-[#333333] antialiased font-sans min-h-screen flex">

    @php
        $adminName = auth()->user()->name ?? ($admin->name ?? 'Bagas Wijaya');
        $adminMeta = $admin->role_label ?? 'Manajer · Bogor';
        $pendingOrdersBadge = $pendingOrdersBadge ?? 3;

        $adminMenus = [
            ['label' => 'Beranda',                'href' => route('admin.dashboard'),   'active' => request()->routeIs('admin.dashboard'),   'icon' => 'lucide:home'],
            ['label' => 'Manajemen Ruangan',      'href' => route('admin.spaces'),      'active' => request()->routeIs('admin.spaces*'),     'icon' => 'lucide:building-2'],
            ['label' => 'Manajemen Menu & Paket', 'href' => route('admin.menus'),       'active' => request()->routeIs('admin.menus*'),      'icon' => 'lucide:coffee'],
            ['label' => 'Manajemen Fasilitas',    'href' => route('admin.facilities'),  'active' => request()->routeIs('admin.facilities*'), 'icon' => 'lucide:sliders-horizontal'],
            ['label' => 'Daftar Pesanan',         'href' => route('admin.orders'),      'active' => request()->routeIs('admin.orders*'),     'icon' => 'lucide:clipboard-list', 'badge' => $pendingOrdersBadge],
            ['label' => 'Riwayat Pengajuan',      'href' => route('admin.submissions'), 'active' => request()->routeIs('admin.submissions*'),'icon' => 'lucide:history'],
        ];
    @endphp

    {{-- Backdrop Mobile --}}
    <div x-cloak x-show="sidebarOpen" x-transition.opacity @click="sidebarOpen = false" class="fixed inset-0 z-40 bg-black/40 backdrop-blur-xs lg:hidden"></div>

    {{-- ================= SIDEBAR KIRI ADMIN ================= --}}
    <aside
        :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
        class="fixed lg:sticky top-0 left-0 z-50 h-screen w-64 shrink-0 bg-[#F4F6EE] border-r border-slate-200/80 flex flex-col justify-between px-4 py-6 transition-transform duration-300"
    >
        <div>
            <div class="flex items-center justify-between px-2">
                <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3 group">
                    <img src="{{ asset('images/logo-dark.png') }}" alt="Pangrango Space Logo" class="w-9 h-9 object-contain">
                    <div class="leading-tight">
                        <span class="block font-bold text-base text-[#1B3800] tracking-tight">Pangrango Space</span>
                        <span class="block text-[11px] font-medium text-slate-600">Coffee &amp; Work</span>
                    </div>
                </a>

                <button @click="sidebarOpen = false" type="button" class="lg:hidden p-1.5 rounded-lg text-slate-600 hover:bg-slate-200/70 cursor-pointer">&times;</button>
            </div>

            <nav class="mt-8 space-y-1.5">
                @foreach ($adminMenus as $nav)
                    <a
                        href="{{ $nav['href'] }}"
                        class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-xs transition-all duration-200 {{ $nav['active'] ? 'bg-[#1B3800] text-white font-semibold shadow-xs' : 'text-[#1B3800]/80 font-medium hover:bg-[#94DD22]/20 hover:text-[#1B3800]' }}"
                    >
                        <iconify-icon icon="{{ $nav['icon'] }}" width="16" height="16" class="shrink-0"></iconify-icon>
                        <span class="flex-1 truncate">{{ $nav['label'] }}</span>

                        @if (!empty($nav['badge']))
                            <span class="w-5 h-5 rounded-full text-[10px] font-extrabold inline-flex items-center justify-center {{ $nav['active'] ? 'bg-[#94DD22] text-[#1B3800]' : 'bg-orange-100 text-orange-700' }}">
                                {{ $nav['badge'] }}
                            </span>
                        @endif
                    </a>
                @endforeach
            </nav>
        </div>

        {{-- Info Admin Bawah --}}
        <div class="pt-4 border-t border-slate-200/80 px-2">
            <p class="font-sans text-xs font-bold text-[#1B3800]">{{ $adminName }}</p>
            <p class="font-body text-[11px] text-slate-500 mt-0.5">{{ $adminMeta }}</p>

            <a href="{{ route('home') }}" class="mt-3 inline-flex items-center gap-2 text-xs font-bold text-[#1B3800] hover:text-red-600 transition-colors">
                <iconify-icon icon="lucide:log-out" width="16" height="16" class="shrink-0"></iconify-icon>
                <span>Keluar Akun</span>
            </a>
        </div>
    </aside>

    {{-- ================= KONTEN KANAN ================= --}}
    <div class="flex-1 min-w-0 flex flex-col bg-white">
        <div class="lg:hidden flex items-center justify-between px-4 py-3 border-b border-slate-200 bg-[#F4F6EE]">
            <div class="flex items-center gap-2.5">
                <img src="{{ asset('images/logo-dark.png') }}" alt="Logo" class="w-8 h-8 object-contain">
                <span class="font-bold text-sm text-[#1B3800]">Admin Pangrango</span>
            </div>
            <button @click="sidebarOpen = true" type="button" class="p-2 rounded-lg text-[#1B3800] hover:bg-slate-200/70 cursor-pointer">
                <iconify-icon icon="lucide:menu" width="20" height="20" class="block"></iconify-icon>
            </button>
        </div>

        <main class="flex-1 p-5 sm:p-8 lg:p-9 max-w-6xl w-full">
            @yield('content')
        </main>
    </div>

    @stack('scripts')
</body>
</html>