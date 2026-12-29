<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}?v=1">
    <title>@yield('title', 'Dashboard Kasir — Pangrango Space')</title>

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
        .font-body { font-family: "Inter", ui-sans-serif, system-ui, sans-serif; }
        [x-cloak] { display: none !important; }
    </style>

    @stack('styles')
    @include('partials.motion-assets')
</head>
<body
    data-layout="dashboard"
    x-data="{ sidebarOpen: false }"
    @keydown.escape.window="sidebarOpen = false"
    @keydown.window.ctrl.b.prevent="sidebarOpen = !sidebarOpen"
    class="bg-white text-[#333333] antialiased font-sans min-h-screen flex flex-col"
>

    @php
        $kasirTz = config('app.timezone', 'Asia/Jakarta');
        $kasirLoginRaw = session('kasir_login_at');
        $kasirLoginAt = $kasirLoginRaw
            ? \Carbon\Carbon::parse($kasirLoginRaw)->timezone($kasirTz)
            : \Carbon\Carbon::now($kasirTz);
        $kasirMorning = (int) $kasirLoginAt->format('H') < 16;
        $kasirUser = auth()->user();
        $assignedKasirShifts = $kasirUser?->assignedKasirShifts() ?? collect();
        $shiftTitle = $assignedKasirShifts->isNotEmpty()
            ? $assignedKasirShifts->pluck('nama_shift')->unique()->implode(' & ')
            : ($kasirMorning ? 'Shift Pagi' : 'Shift Sore');
        $defaultShiftMeta = $shiftTitle . ' · Login ' . $kasirLoginAt->format('H:i') . ' WIB';

        $kasirName = $kasirUser?->nama ?? ($kasir->name ?? 'Kasir');
        $kasirMeta = $kasir->shift_label ?? $defaultShiftMeta;
        $pendingStatusBadge = $pendingStatusBadge ?? 0;

        $rolePerms = app(\App\Services\RolePermissionService::class)->permissionsForRole(
            (string) (auth()->user()?->peran ?? \App\Models\Pengguna::PERAN_KASIR)
        );
        $canAccess = static fn (string $mod, string $act = 'R'): bool => in_array($act, $rolePerms[$mod] ?? [], true);

        $kasirMenus = array_values(array_filter([
            ['label' => 'Beranda',                    'href' => route('kasir.dashboard'),    'active' => request()->routeIs('kasir.dashboard'),                    'icon' => 'lucide:home',            'visible' => $canAccess('beranda_kasir', 'R')],
            ['label' => 'Transaksi Menu',             'href' => route('kasir.menu'),         'active' => request()->routeIs('kasir.menu*'),                        'icon' => 'lucide:utensils',        'visible' => $canAccess('transaksi_menu_kasir', 'R')],
            ['label' => 'Transaksi Ruangan',          'href' => route('kasir.rooms'),        'active' => request()->routeIs('kasir.rooms*'),                       'icon' => 'lucide:door-open',       'visible' => $canAccess('transaksi_ruangan_kasir', 'R')],
            ['label' => 'QR Display',                 'href' => route('kasir.qr-display'),   'active' => request()->routeIs('kasir.qr-display*'),                  'icon' => 'lucide:qr-code',         'visible' => $canAccess('transaksi_menu_kasir', 'R') || $canAccess('transaksi_ruangan_kasir', 'R')],
            ['label' => 'Riwayat Transaksi Kasir',    'href' => route('kasir.transactions'),   'active' => request()->routeIs('kasir.transactions*', 'kasir.receipt'), 'icon' => 'lucide:receipt-text',    'visible' => $canAccess('riwayat_transaksi_kasir', 'R')],
            ['label' => 'Perubahan Status Transaksi', 'href' => route('kasir.status'),         'active' => request()->routeIs('kasir.status*'),                      'icon' => 'lucide:arrow-left-right', 'badge' => $pendingStatusBadge, 'badge_key' => 'pending_status', 'visible' => $canAccess('perubahan_status_transaksi', 'R')],
            ['label' => 'Poin Member',                'href' => route('member-points.index'),  'active' => request()->routeIs('member-points.*'),                    'icon' => 'lucide:coins',           'visible' => $canAccess('poin_member', 'R')],
            ['label' => 'Ubah Password',              'href' => route('password.change'),    'active' => request()->routeIs('password.change'),                    'icon' => 'lucide:key-round',       'visible' => $canAccess('ubah_password', 'U') || $canAccess('ubah_password', 'R')],
        ], static fn (array $item): bool => (bool) ($item['visible'] ?? true)));
    @endphp

    {{-- Backdrop --}}
    <div x-cloak x-show="sidebarOpen" x-transition.opacity.duration.150ms @click="sidebarOpen = false" class="fixed inset-0 z-40 bg-black/30 print:hidden"></div>

    {{-- ================= SIDEBAR DRAWER DINAMIS KASIR ================= --}}
    <aside
        x-cloak
        x-show="sidebarOpen"
        x-transition:enter="transition-transform duration-200 ease-out"
        x-transition:enter-start="-translate-x-full"
        x-transition:enter-end="translate-x-0"
        x-transition:leave="transition-transform duration-150 ease-in"
        x-transition:leave-start="translate-x-0"
        x-transition:leave-end="-translate-x-full"
        class="fixed top-0 left-0 z-50 h-dvh w-72 max-w-[85vw] bg-[#F4F6EE] border-r border-slate-200/80 shadow-2xl flex flex-col justify-between px-4 py-6 will-change-transform print:hidden"
    >
        <div class="flex-1 min-h-0 flex flex-col">
            <div class="flex items-center justify-between px-2 shrink-0">
                <a href="{{ route('kasir.dashboard') }}" wire:navigate class="flex items-center gap-3">
                    <img src="{{ asset('images/logo-dark.png') }}" alt="Pangrango Space Logo" class="w-9 h-9 object-contain">
                    <div class="leading-tight">
                        <span class="block font-bold text-base text-[#1B3800] tracking-tight">Pangrango Space</span>
                        <span class="block text-[11px] font-medium text-slate-600">Coffee &amp; Work</span>
                    </div>
                </a>

                <button @click="sidebarOpen = false" type="button" aria-label="Tutup Menu" class="p-1.5 rounded-lg text-slate-600 hover:bg-slate-200/70 hover:text-[#1B3800] transition-colors cursor-pointer">
                    <iconify-icon icon="lucide:x" width="18" height="18" class="block"></iconify-icon>
                </button>
            </div>

            <div class="mt-6 flex-1 min-h-0 overflow-y-auto pr-1 pb-4">
                <nav class="space-y-1.5">
                    @foreach ($kasirMenus as $nav)
                        <a
                            href="{{ $nav['href'] }}"
                            wire:navigate
                            @click="sidebarOpen = false"
                            class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-xs transition-all duration-200 {{ $nav['active'] ? 'bg-[#1B3800] text-white font-semibold shadow-xs' : 'text-[#1B3800]/80 font-medium hover:bg-[#94DD22]/20 hover:text-[#1B3800]' }}"
                        >
                            <iconify-icon icon="{{ $nav['icon'] }}" width="16" height="16" class="shrink-0"></iconify-icon>
                            <span class="flex-1 truncate">{{ $nav['label'] }}</span>

                            @if (($nav['badge_key'] ?? null) === 'pending_status')
                                <span
                                    data-pending-status-badge
                                    class="w-5 h-5 rounded-full text-[10px] font-extrabold items-center justify-center bg-[#94DD22] text-[#1B3800] {{ !empty($nav['badge']) ? 'inline-flex' : 'hidden' }}"
                                >
                                    {{ !empty($nav['badge']) ? $nav['badge'] : '' }}
                                </span>
                            @elseif (!empty($nav['badge']))
                                <span class="w-5 h-5 rounded-full text-[10px] font-extrabold inline-flex items-center justify-center bg-[#94DD22] text-[#1B3800]">
                                    {{ $nav['badge'] }}
                                </span>
                            @endif
                        </a>
                    @endforeach
                </nav>

                @include('partials.extra-role-nav')
            </div>
        </div>

        <div class="pt-4 border-t border-slate-200/80 px-2 shrink-0">
            <p class="font-sans text-xs font-bold text-[#1B3800]">{{ $kasirName }}</p>
            <p class="font-body text-[11px] text-slate-500 mt-0.5">{{ $kasirMeta }}</p>

            <form action="{{ route('logout') }}" method="POST" class="mt-3">
                @csrf
                <button @click="sidebarOpen = false" type="submit" class="w-full inline-flex items-center justify-center gap-2 px-3.5 py-2.5 rounded-xl bg-red-600 hover:bg-red-700 text-white border border-red-600 hover:border-red-700 font-sans text-xs font-bold transition-all duration-200 shadow-xs hover:shadow-md active:scale-95 cursor-pointer">
                    <iconify-icon icon="lucide:log-out" width="16" height="16" class="shrink-0"></iconify-icon>
                    <span>Tutup Shift / Keluar</span>
                </button>
            </form>
        </div>
    </aside>

    {{-- ================= KONTEN UTAMA ================= --}}
    <div class="flex-1 min-w-0 overflow-x-clip flex flex-col bg-white">
        <header class="sticky top-0 z-30 flex items-center justify-between gap-2 px-4 sm:px-6 lg:px-8 py-3 border-b border-slate-200/80 bg-[#F4F6EE] shadow-2xs print:hidden">
            <div class="flex items-center gap-2.5 sm:gap-3 min-w-0">
                <button
                    @click="sidebarOpen = !sidebarOpen"
                    type="button"
                    aria-label="Buka atau Tutup Menu"
                    title="Menu Navigasi (Ctrl+B)"
                    class="group inline-flex items-center gap-2 px-3.5 sm:px-4 py-2 rounded-full bg-[#1B3800] border border-[#1B3800] text-white hover:bg-[#D7F59E] hover:text-[#1B3800] hover:border-[#94DD22] transition-all duration-200 shadow-xs hover:shadow-sm active:scale-95 cursor-pointer shrink-0"
                >
                    <iconify-icon icon="lucide:panel-left-open" width="17" height="17" class="block text-[#94DD22] group-hover:text-[#1B3800] transition-colors"></iconify-icon>
                    <span class="hidden sm:inline font-sans text-xs font-bold">Menu</span>
                </button>

                <a href="{{ route('kasir.dashboard') }}" wire:navigate class="flex items-center gap-2.5 min-w-0">
                    <img src="{{ asset('images/logo-dark.png') }}" alt="Logo" class="w-8 h-8 object-contain shrink-0">
                    <div class="leading-tight min-w-0">
                        <span class="block font-bold text-sm text-[#1B3800] tracking-tight truncate">Pangrango Space</span>
                        <span class="block text-[10px] font-medium text-slate-500">Kasir</span>
                    </div>
                </a>
            </div>

            <div class="flex items-center gap-2.5 shrink-0">
                <div class="hidden sm:block text-right leading-tight">
                    <span class="block font-sans text-xs font-bold text-[#1B3800]">{{ $kasirName }}</span>
                    <span class="block font-body text-[10px] text-slate-500">{{ $kasirMeta }}</span>
                </div>
                <span class="w-8 h-8 rounded-full bg-[#1B3800] text-[#94DD22] font-sans text-xs font-extrabold inline-flex items-center justify-center">
                    {{ strtoupper(substr($kasirName, 0, 1)) }}
                </span>
            </div>
        </header>

        <main class="flex-1 p-4 sm:p-6 lg:p-8 max-w-7xl mx-auto w-full">
            @yield('content')
        </main>
    </div>

    @livewireScripts
    @stack('scripts')
</body>
</html>
