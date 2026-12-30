@extends(app(\App\Services\RolePermissionService::class)->layoutForUser(auth()->user(), 'layouts.admin'))

@php
    $adminName = auth()->user()->nama ?? ($admin->name ?? 'Admin');
    $todayFormatted = \Carbon\Carbon::now('Asia/Jakarta')->locale('id')->translatedFormat('l, j F Y');

    $stats = $stats ?? [
        'booking_today' => 0,
        'monthly_revenue' => 'Rp 0',
        'current_month_short' => \Carbon\Carbon::now('Asia/Jakarta')->locale('id')->translatedFormat('M'),
        'menu_package_orders' => 0,
        'refund_pending' => 0,
        'menu_available' => 0,
        'package_available' => 0,
        'spaces_available' => 0,
    ];

    $monthlyRevenue = $monthlyRevenue ?? [];
    $monthlyBookings = $monthlyBookings ?? [];

    $chartMeta = $chartMeta ?? [
        'period_label' => '-',
        'growth_badge' => '0% MoM',
        'menu_pct' => '0,0',
        'room_pct' => '0,0',
        'avg_monthly_revenue' => 'Rp 0',
        'avg_monthly_bookings' => '0,0',
        'total_six_month_bookings' => 0,
    ];

    $recentSubmissions = $recentSubmissions ?? [];
    $topProducts = $topProducts ?? [];

    $maxRevenue = ! empty($monthlyRevenue) ? (max(array_column($monthlyRevenue, 'value')) ?: 1) : 1;
    $maxBooking = ! empty($monthlyBookings) ? (max(array_column($monthlyBookings, 'total')) ?: 1) : 1;
    $totalSixMonthBookings = (int) ($chartMeta['total_six_month_bookings'] ?? array_sum(array_column($monthlyBookings, 'total')));
@endphp

@section('title', 'Beranda Admin — Pangrango Space')

@section('content')
    <div class="space-y-6">

        {{-- Header --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-slate-200/80">
            <div>
                <h1 class="font-sans text-2xl sm:text-3xl font-extrabold text-[#1B3800] tracking-tight">Beranda Admin</h1>
                <p class="mt-0.5 font-body text-xs text-slate-500">{{ $todayFormatted }} &middot; Pangrango Space Coworking &amp; Coffee House</p>
            </div>
            <div class="grid grid-cols-2 sm:flex items-center gap-2.5 w-full sm:w-auto">
                <a
                    href="{{ route('home') }}"
                    class="inline-flex items-center justify-center gap-1.5 px-4 py-2 sm:py-1.5 rounded-full bg-white border border-[#C3E69A] hover:bg-[#F4F6EE] hover:border-[#94DD22] text-[#1B3800] font-sans text-xs font-bold transition-all shadow-2xs"
                >
                    <iconify-icon icon="lucide:globe" width="14" height="14" class="shrink-0"></iconify-icon>
                    <span>Jelajahi Website</span>
                </a>
                <span class="pg-status-pulse inline-flex items-center justify-center px-4 py-2 sm:py-1.5 rounded-full bg-[#D7F59E] text-[#1B3800] font-sans text-xs font-bold text-center">
                    Operasional Aktif
                </span>
            </div>
        </div>

        {{-- Section 1: Banner Sambutan Admin --}}
        <div class="rounded-3xl bg-[#1B3800] p-6 sm:p-8 text-white flex flex-col lg:flex-row lg:items-center justify-between gap-6 shadow-sm">
            <div class="max-w-xl">
                <span class="block font-sans text-[10px] font-bold tracking-widest uppercase text-[#94DD22]">
                    MANAJEMEN OPERASIONAL &middot; ADMIN
                </span>
                <h2 class="mt-2 font-sans text-2xl sm:text-3xl font-extrabold">
                    Selamat Bertugas, {{ $adminName }}!
                </h2>
                <p class="mt-2 font-body text-xs sm:text-sm text-slate-200/90 leading-relaxed">
                    Pantau ketersediaan ruangan, katalog menu &amp; paket, pesanan harian, serta status pengajuan perubahan ke Owner.
                </p>
            </div>

            <a
                href="{{ route('finance.transactions') }}"
                wire:navigate
                class="w-full sm:w-auto text-center lg:self-center px-6 py-2.5 rounded-full bg-[#94DD22] hover:bg-[#83CA10] text-[#1B3800] font-sans text-xs font-extrabold transition-all shrink-0"
            >
                Lihat Riwayat Transaksi
            </a>
        </div>

        {{-- Section 2: 6 Kartu Metrik Utama (2 Baris x 3 Kolom) --}}
        <div class="grid grid-cols-2 lg:grid-cols-3 gap-3 sm:gap-4">
            {{-- 1. Booking Hari Ini --}}
            <div class="rounded-2xl border border-slate-200 bg-white p-5 flex items-center justify-between gap-3">
                <div>
                    <span class="font-body text-xs text-slate-500">Booking Hari Ini</span>
                    <p class="mt-2 font-sans text-xl sm:text-2xl font-extrabold text-[#1B3800]">
                        {{ number_format((int) $stats['booking_today'], 0, ',', '.') }} Booking
                    </p>
                </div>
                <span class="w-10 h-10 rounded-xl bg-[#F4F6EE] text-[#1B3800] inline-flex items-center justify-center shrink-0">
                    <iconify-icon icon="lucide:calendar" width="18" height="18" class="block"></iconify-icon>
                </span>
            </div>

            {{-- 2. Omset Bulan Ini --}}
            <div class="rounded-2xl border border-slate-200 bg-white p-5 flex items-center justify-between gap-3">
                <div>
                    <span class="font-body text-xs text-slate-500">Omset Bulan Ini ({{ $stats['current_month_short'] }})</span>
                    <p class="mt-2 font-sans text-xl sm:text-2xl font-extrabold text-[#1B3800]">
                        {{ $stats['monthly_revenue'] }}
                    </p>
                </div>
                <span class="w-10 h-10 rounded-xl bg-[#D7F59E] text-[#1B3800] inline-flex items-center justify-center shrink-0">
                    <iconify-icon icon="lucide:banknote" width="18" height="18" class="block"></iconify-icon>
                </span>
            </div>

            {{-- 3. Penjualan Menu & Paket --}}
            <div class="rounded-2xl border border-slate-200 bg-white p-5 flex items-center justify-between gap-3">
                <div>
                    <span class="font-body text-xs text-slate-500">Penjualan Menu &amp; Paket</span>
                    <p class="mt-2 font-sans text-xl sm:text-2xl font-extrabold text-[#1B3800]">
                        {{ number_format((int) $stats['menu_package_orders'], 0, ',', '.') }} Order
                    </p>
                </div>
                <span class="w-10 h-10 rounded-xl bg-[#F4F6EE] text-[#1B3800] inline-flex items-center justify-center shrink-0">
                    <iconify-icon icon="lucide:shopping-bag" width="18" height="18" class="block"></iconify-icon>
                </span>
            </div>

            {{-- 4. Refund Menunggu --}}
            <div class="rounded-2xl border border-slate-200 bg-white p-5 flex items-center justify-between gap-3">
                <div>
                    <span class="font-body text-xs text-slate-500">Refund Menunggu</span>
                    <p class="mt-2 font-sans text-xl sm:text-2xl font-extrabold text-amber-700">
                        {{ number_format((int) $stats['refund_pending'], 0, ',', '.') }} Pengajuan
                    </p>
                </div>
                <span class="w-10 h-10 rounded-xl bg-orange-50 text-amber-700 inline-flex items-center justify-center shrink-0">
                    <iconify-icon icon="lucide:rotate-ccw" width="18" height="18" class="block"></iconify-icon>
                </span>
            </div>

            {{-- 5. Menu Tersedia --}}
            <a href="{{ route('admin.menus') }}" wire:navigate class="rounded-2xl border border-slate-200 bg-white p-5 flex items-center justify-between gap-3 hover:border-[#94DD22] transition-colors">
                <div>
                    <span class="font-body text-xs text-slate-500">Menu &amp; Paket Tersedia</span>
                    <p class="mt-2 font-sans text-xl sm:text-2xl font-extrabold text-[#1B3800]">
                        {{ number_format((int) $stats['menu_available'], 0, ',', '.') }} Menu
                    </p>
                    @if ((int) ($stats['package_available'] ?? 0) > 0)
                        <span class="font-body text-[11px] text-slate-500">+ {{ number_format((int) $stats['package_available'], 0, ',', '.') }} Paket aktif</span>
                    @endif
                </div>
                <span class="w-10 h-10 rounded-xl bg-[#F4F6EE] text-[#1B3800] inline-flex items-center justify-center shrink-0">
                    <iconify-icon icon="lucide:utensils" width="18" height="18" class="block"></iconify-icon>
                </span>
            </a>

            {{-- 6. Ruangan Tersedia --}}
            <a href="{{ route('admin.spaces') }}" wire:navigate class="rounded-2xl border border-slate-200 bg-white p-5 flex items-center justify-between gap-3 hover:border-[#94DD22] transition-colors">
                <div>
                    <span class="font-body text-xs text-slate-500">Ruangan Tersedia</span>
                    <p class="mt-2 font-sans text-xl sm:text-2xl font-extrabold text-[#1B3800]">
                        {{ number_format((int) $stats['spaces_available'], 0, ',', '.') }} Ruang
                    </p>
                </div>
                <span class="w-10 h-10 rounded-xl bg-[#F4F6EE] text-[#1B3800] inline-flex items-center justify-center shrink-0">
                    <iconify-icon icon="lucide:door-open" width="18" height="18" class="block"></iconify-icon>
                </span>
            </a>
        </div>

        {{-- Section 3: Grafik Penjualan & Omset + Statistik Daftar Booking --}}
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
            {{-- Grafik Penjualan & Omset --}}
            <section class="rounded-2xl border border-slate-200 bg-white p-5 sm:p-6 flex flex-col justify-between gap-5">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h3 class="font-sans text-base sm:text-lg font-extrabold text-[#1B3800]">Grafik Penjualan &amp; Omset</h3>
                        <p class="mt-0.5 font-body text-xs text-slate-500">Total pendapatan Menu &amp; Ruangan ({{ $chartMeta['period_label'] }})</p>
                    </div>
                    <span class="px-3 py-1 rounded-full bg-[#D7F59E] text-[#1B3800] font-mono text-[11px] font-bold shrink-0">
                        {{ $chartMeta['growth_badge'] }}
                    </span>
                </div>

                <div class="pt-2">
                    <div class="grid grid-cols-6 gap-2.5 sm:gap-4 items-end h-48 border-b border-slate-200 px-1 sm:px-3">
                        @foreach ($monthlyRevenue as $idx => $bar)
                            @php
                                $hasVal = (int) $bar['value'] > 0;
                                $heightPct = $hasVal ? max(18, (int) round(($bar['value'] / $maxRevenue) * 100)) : 6;
                                $barBg = $hasVal ? $bar['color'] : 'bg-slate-200';
                            @endphp
                            <div class="flex flex-col items-center justify-end h-full group">
                                <span class="mb-1.5 font-mono text-[10px] sm:text-[11px] font-semibold text-slate-500 group-hover:text-[#1B3800] transition-colors whitespace-nowrap">
                                    {{ $bar['label'] }}
                                </span>
                                <div
                                    style="height: {{ $heightPct }}%; animation-delay: {{ 120 + ($idx * 75) }}ms;"
                                    class="pg-bar-rise w-8 sm:w-10 rounded-t-xl {{ $barBg }} transition-all duration-300 group-hover:brightness-95"
                                ></div>
                            </div>
                        @endforeach
                    </div>

                    <div class="grid grid-cols-6 gap-2.5 sm:gap-4 px-1 sm:px-3 pt-2 text-center">
                        @foreach ($monthlyRevenue as $bar)
                            <span class="font-sans text-[11px] font-bold {{ !empty($bar['is_current']) ? 'text-[#1B3800]' : 'text-slate-500' }}">
                                {{ $bar['month'] }}
                            </span>
                        @endforeach
                    </div>
                </div>

                <div class="pt-3 border-t border-slate-100 space-y-1 text-xs">
                    <p class="font-body text-slate-500">Menu F&amp;B: {{ $chartMeta['menu_pct'] }}% &middot; Ruangan Coworking: {{ $chartMeta['room_pct'] }}%</p>
                    <p class="font-sans font-extrabold text-[#1B3800]">Rata-rata: {{ $chartMeta['avg_monthly_revenue'] }}/bln</p>
                </div>
            </section>

            {{-- Statistik Daftar Booking 6 Bulan Terakhir --}}
            <section class="rounded-2xl border border-slate-200 bg-white p-5 sm:p-6 flex flex-col justify-between gap-5">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h3 class="font-sans text-base sm:text-lg font-extrabold text-[#1B3800]">Statistik Daftar Booking 6 Bulan Terakhir</h3>
                        <p class="mt-0.5 font-body text-xs text-slate-500">Total booking ruangan per bulan ({{ $chartMeta['period_label'] }})</p>
                    </div>
                    <span class="px-3 py-1 rounded-full bg-[#D7F59E] text-[#1B3800] font-mono text-[11px] font-bold shrink-0">
                        {{ $chartMeta['period_label'] }}
                    </span>
                </div>

                <div class="pt-2">
                    <div class="grid grid-cols-6 gap-2.5 sm:gap-4 items-end h-48 border-b border-slate-200 px-1 sm:px-3">
                        @foreach ($monthlyBookings as $idx => $bar)
                            @php
                                $hasVal = (int) $bar['total'] > 0;
                                $heightPct = $hasVal ? max(18, (int) round(($bar['total'] / $maxBooking) * 100)) : 6;
                                $barBg = $hasVal ? $bar['color'] : 'bg-slate-200';
                            @endphp
                            <div class="flex flex-col items-center justify-end h-full group">
                                <span class="mb-1.5 font-mono text-[10px] sm:text-[11px] font-semibold text-slate-500 group-hover:text-[#1B3800] transition-colors">
                                    {{ $bar['total'] }}
                                </span>
                                <div
                                    style="height: {{ $heightPct }}%; animation-delay: {{ 150 + ($idx * 75) }}ms;"
                                    class="pg-bar-rise w-8 sm:w-10 rounded-t-xl {{ $barBg }} transition-all duration-300 group-hover:brightness-95"
                                ></div>
                            </div>
                        @endforeach
                    </div>

                    <div class="grid grid-cols-6 gap-2.5 sm:gap-4 px-1 sm:px-3 pt-2 text-center">
                        @foreach ($monthlyBookings as $bar)
                            <span class="font-sans text-[11px] font-bold {{ !empty($bar['is_current']) ? 'text-[#1B3800]' : 'text-slate-500' }}">
                                {{ $bar['month'] }}
                            </span>
                        @endforeach
                    </div>
                </div>

                <div class="pt-3 border-t border-slate-100 flex flex-wrap items-center justify-between gap-2 text-xs">
                    <span class="font-body text-slate-500">Rata-rata: {{ $chartMeta['avg_monthly_bookings'] }} sesi/bln</span>
                    <span class="font-sans font-extrabold text-[#1B3800]">
                        Total 6 Bln: {{ number_format($totalSixMonthBookings, 0, ',', '.') }} sesi
                    </span>
                </div>
            </section>
        </div>

        {{-- Section 4: Pengajuan Perubahan Terbaru & Performa Produk Teratas --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
            {{-- Pengajuan Perubahan Terbaru --}}
            <section x-data="{ viewMode: 'table' }" class="lg:col-span-7 rounded-2xl border border-slate-200 bg-white p-5 sm:p-6 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h3 class="font-sans text-base sm:text-lg font-extrabold text-[#1B3800]">Pengajuan Perubahan Terbaru</h3>
                        <p class="mt-0.5 font-body text-xs text-slate-500">Status usulan perubahan menu, paket, dan ruangan ke Owner</p>
                    </div>
                    <div class="flex items-center gap-2.5 ml-auto">
                        @include('partials.view-mode-toggle', ['model' => 'viewMode', 'label' => 'Tampilan pengajuan perubahan'])
                        <a
                            href="{{ route('admin.submissions') }}"
                            wire:navigate
                            class="inline-flex items-center gap-1 font-sans text-xs font-bold text-[#1B3800] hover:text-[#5b8e09] transition-colors shrink-0"
                        >
                            <span>Lihat Riwayat</span>
                            <iconify-icon icon="lucide:arrow-right" width="14" height="14" class="block"></iconify-icon>
                        </a>
                    </div>
                </div>

                <div x-show="viewMode === 'table'" class="overflow-x-auto">
                    <table class="w-full text-left border-collapse min-w-[460px]">
                        <thead>
                            <tr class="border-b border-slate-200 text-slate-500 font-sans text-[11px] font-semibold">
                                <th class="py-2.5 pr-3">ID</th>
                                <th class="py-2.5 px-3">Ringkasan Perubahan</th>
                                <th class="py-2.5 px-3">Tanggal</th>
                                <th class="py-2.5 pl-3 text-right">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 font-body text-xs">
                            @forelse ($recentSubmissions as $sub)
                                @php
                                    $subBadge = match ($sub['status_raw'] ?? $sub['status']) {
                                        'disetujui', 'Disetujui' => 'bg-[#D7F59E] text-[#1B3800]',
                                        'ditolak', 'Ditolak' => 'bg-red-100 text-red-700',
                                        default => 'bg-orange-100 text-amber-800',
                                    };
                                @endphp
                                <tr>
                                    <td class="py-3.5 pr-3 font-mono text-[11px] font-bold text-[#1B3800] whitespace-nowrap">
                                        {{ $sub['id'] }}
                                    </td>
                                    <td class="py-3.5 px-3 font-sans font-bold text-[#1B3800]">
                                        {{ $sub['summary'] }}
                                    </td>
                                    <td class="py-3.5 px-3 text-slate-500 whitespace-nowrap">
                                        {{ $sub['date'] }}
                                    </td>
                                    <td class="py-3.5 pl-3 text-right whitespace-nowrap">
                                        <span class="px-3 py-1 rounded-full font-sans text-[11px] font-bold {{ $subBadge }}">
                                            {{ $sub['status'] }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="py-8 text-center text-slate-500">
                                        Belum ada pengajuan perubahan data ke Owner.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                {{-- Mode Kartu Grid --}}
                <div x-cloak x-show="viewMode === 'grid'" class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    @forelse ($recentSubmissions as $sub)
                        @php
                            $subBadge = match ($sub['status_raw'] ?? $sub['status']) {
                                'disetujui', 'Disetujui' => 'bg-[#D7F59E] text-[#1B3800]',
                                'ditolak', 'Ditolak' => 'bg-red-100 text-red-700',
                                default => 'bg-orange-100 text-amber-800',
                            };
                        @endphp
                        <div class="rounded-2xl border border-slate-200 bg-[#F9FAF6]/70 p-4 space-y-2">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-mono text-[11px] font-bold text-[#1B3800]">{{ $sub['id'] }}</span>
                                <span class="px-2.5 py-0.5 rounded-full font-sans text-[11px] font-bold {{ $subBadge }}">{{ $sub['status'] }}</span>
                            </div>
                            <p class="font-sans text-xs font-bold text-[#1B3800] leading-snug">{{ $sub['summary'] }}</p>
                            <p class="font-body text-[11px] text-slate-500">{{ $sub['date'] }}</p>
                        </div>
                    @empty
                        <div class="sm:col-span-2 py-8 text-center text-xs text-slate-500">
                            Belum ada pengajuan perubahan data ke Owner.
                        </div>
                    @endforelse
                </div>
            </section>

            {{-- Performa Produk Teratas --}}
            <section class="lg:col-span-5 rounded-2xl border border-slate-200 bg-white p-5 sm:p-6 space-y-4">
                <div>
                    <h3 class="font-sans text-base sm:text-lg font-extrabold text-[#1B3800]">Performa Produk Teratas</h3>
                    <p class="mt-0.5 font-body text-xs text-slate-500">Menu &amp; ruangan paling diminati bulan ini</p>
                </div>

                <div class="space-y-3">
                    @forelse ($topProducts as $product)
                        <div class="rounded-2xl bg-[#F4F6EE]/85 border border-slate-200/70 px-4 py-3.5 flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <p class="font-sans text-xs sm:text-sm font-bold text-[#1B3800] truncate">
                                    {{ $product['name'] }}
                                </p>
                                <p class="font-body text-[11px] text-slate-500 mt-0.5">
                                    {{ $product['meta'] }}
                                </p>
                            </div>
                            <span class="font-mono text-xs sm:text-sm font-extrabold text-[#1B3800] shrink-0">
                                Rp{{ number_format((int) $product['revenue'], 0, ',', '.') }}
                            </span>
                        </div>
                    @empty
                        <div class="rounded-2xl bg-[#F4F6EE]/85 border border-slate-200/70 px-4 py-8 text-center font-body text-xs text-slate-500">
                            Belum ada transaksi menu atau booking ruangan pada bulan ini.
                        </div>
                    @endforelse
                </div>
            </section>
        </div>

    </div>
@endsection
