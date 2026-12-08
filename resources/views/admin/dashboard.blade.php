@extends('layouts.admin')

@php
    $adminName = auth()->user()->nama ?? ($admin->name ?? 'Bagas Wijaya');
    $todayFormatted = \Carbon\Carbon::now()->locale('id')->translatedFormat('l, j F Y');

    $stats = $stats ?? [
        'booking_today'       => 18,
        'monthly_revenue'     => 'Rp 148,5 Jt',
        'menu_package_orders' => 1420,
        'refund_pending'      => 3,
        'menu_available'      => 24,
        'spaces_available'    => 7,
    ];

    $monthlyRevenue = $monthlyRevenue ?? [
        ['month' => 'Jul', 'label' => '62,4 jt', 'value' => 62.4, 'color' => 'bg-[#D7F59E]'],
        ['month' => 'Agu', 'label' => '68,1 jt', 'value' => 68.1, 'color' => 'bg-[#D7F59E]'],
        ['month' => 'Sep', 'label' => '71,5 jt', 'value' => 71.5, 'color' => 'bg-[#D7F59E]'],
        ['month' => 'Okt', 'label' => '74,8 jt', 'value' => 74.8, 'color' => 'bg-[#1B3800]'],
        ['month' => 'Nov', 'label' => '79,2 jt', 'value' => 79.2, 'color' => 'bg-[#1B3800]'],
        ['month' => 'Des', 'label' => '84,6 jt', 'value' => 84.6, 'color' => 'bg-[#94DD22]'],
    ];

    $monthlyBookings = $monthlyBookings ?? [
        ['month' => 'Jul', 'total' => 345, 'color' => 'bg-[#D7F59E]'],
        ['month' => 'Agu', 'total' => 390, 'color' => 'bg-[#D7F59E]'],
        ['month' => 'Sep', 'total' => 428, 'color' => 'bg-[#D7F59E]'],
        ['month' => 'Okt', 'total' => 485, 'color' => 'bg-[#1B3800]'],
        ['month' => 'Nov', 'total' => 510, 'color' => 'bg-[#1B3800]'],
        ['month' => 'Des', 'total' => 524, 'color' => 'bg-[#94DD22]'],
    ];

    $recentSubmissions = $recentSubmissions ?? [
        ['id' => 'CHG-014', 'summary' => 'Tambah Menu: Butterscotch Latte', 'date' => '01 Des 2026', 'status' => 'Menunggu Owner'],
        ['id' => 'CHG-013', 'summary' => 'Tarif Private Room Merapi',       'date' => '29 Nov 2026', 'status' => 'Disetujui'],
        ['id' => 'CHG-012', 'summary' => 'Tambah Paket Hemat Pagi',         'date' => '26 Nov 2026', 'status' => 'Disetujui'],
    ];

    $topProducts = $topProducts ?? [
        ['name' => 'Es Kopi Susu',            'meta' => '412 gelas terjual', 'revenue' => 11536000],
        ['name' => 'Private Room Merapi',     'meta' => '128 sesi booking',  'revenue' => 24320000],
        ['name' => 'Chicken Katsu Rice Bowl', 'meta' => '295 porsi terjual', 'revenue' => 13275000],
    ];

    $maxRevenue = max(array_column($monthlyRevenue, 'value')) ?: 1;
    $maxBooking = max(array_column($monthlyBookings, 'total')) ?: 1;
    $totalSixMonthBookings = array_sum(array_column($monthlyBookings, 'total'));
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
            <span class="pg-status-pulse self-start sm:self-auto px-4 py-1.5 rounded-full bg-[#D7F59E] text-[#1B3800] font-sans text-xs font-bold">
                Operasional Aktif
            </span>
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
                href="{{ route('admin.orders') }}"
                wire:navigate
                class="self-start lg:self-center px-6 py-2.5 rounded-full bg-[#94DD22] hover:bg-[#83CA10] text-[#1B3800] font-sans text-xs font-extrabold transition-all shrink-0"
            >
                Lihat Daftar Pesanan
            </a>
        </div>

        {{-- Section 2: 6 Kartu Metrik Utama (2 Baris x 3 Kolom) --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
            {{-- 1. Booking Hari Ini --}}
            <div class="rounded-2xl border border-slate-200 bg-white p-5 flex items-center justify-between gap-3">
                <div>
                    <span class="font-body text-xs text-slate-500">Booking Hari Ini</span>
                    <p class="mt-2 font-sans text-xl sm:text-2xl font-extrabold text-[#1B3800]">
                        {{ $stats['booking_today'] }} Booking
                    </p>
                </div>
                <span class="w-10 h-10 rounded-xl bg-[#F4F6EE] text-[#1B3800] inline-flex items-center justify-center shrink-0">
                    <iconify-icon icon="lucide:calendar" width="18" height="18" class="block"></iconify-icon>
                </span>
            </div>

            {{-- 2. Omset Bulan Ini --}}
            <div class="rounded-2xl border border-slate-200 bg-white p-5 flex items-center justify-between gap-3">
                <div>
                    <span class="font-body text-xs text-slate-500">Omset Bulan Ini (Des)</span>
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
                        {{ $stats['refund_pending'] }} Pengajuan
                    </p>
                </div>
                <span class="w-10 h-10 rounded-xl bg-orange-50 text-amber-700 inline-flex items-center justify-center shrink-0">
                    <iconify-icon icon="lucide:rotate-ccw" width="18" height="18" class="block"></iconify-icon>
                </span>
            </div>

            {{-- 5. Menu Tersedia --}}
            <div class="rounded-2xl border border-slate-200 bg-white p-5 flex items-center justify-between gap-3">
                <div>
                    <span class="font-body text-xs text-slate-500">Menu Tersedia</span>
                    <p class="mt-2 font-sans text-xl sm:text-2xl font-extrabold text-[#1B3800]">
                        {{ $stats['menu_available'] }} Menu
                    </p>
                </div>
                <span class="w-10 h-10 rounded-xl bg-[#F4F6EE] text-[#1B3800] inline-flex items-center justify-center shrink-0">
                    <iconify-icon icon="lucide:utensils" width="18" height="18" class="block"></iconify-icon>
                </span>
            </div>

            {{-- 6. Ruangan Tersedia --}}
            <div class="rounded-2xl border border-slate-200 bg-white p-5 flex items-center justify-between gap-3">
                <div>
                    <span class="font-body text-xs text-slate-500">Ruangan Tersedia</span>
                    <p class="mt-2 font-sans text-xl sm:text-2xl font-extrabold text-[#1B3800]">
                        {{ $stats['spaces_available'] }} Ruang
                    </p>
                </div>
                <span class="w-10 h-10 rounded-xl bg-[#F4F6EE] text-[#1B3800] inline-flex items-center justify-center shrink-0">
                    <iconify-icon icon="lucide:door-open" width="18" height="18" class="block"></iconify-icon>
                </span>
            </div>
        </div>

        {{-- Section 3: Grafik Penjualan & Omset + Statistik Daftar Booking --}}
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
            {{-- Grafik Penjualan & Omset --}}
            <section class="rounded-2xl border border-slate-200 bg-white p-5 sm:p-6 flex flex-col justify-between gap-5">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h3 class="font-sans text-base sm:text-lg font-extrabold text-[#1B3800]">Grafik Penjualan &amp; Omset</h3>
                        <p class="mt-0.5 font-body text-xs text-slate-500">Total pendapatan Menu &amp; Ruangan (Jul – Des 2026)</p>
                    </div>
                    <span class="px-3 py-1 rounded-full bg-[#D7F59E] text-[#1B3800] font-mono text-[11px] font-bold shrink-0">
                        +14,2% YoY
                    </span>
                </div>

                <div class="pt-2">
                    <div class="grid grid-cols-6 gap-2.5 sm:gap-4 items-end h-48 border-b border-slate-200 px-1 sm:px-3">
                        @foreach ($monthlyRevenue as $idx => $bar)
                            @php $heightPct = max(24, (int) round(($bar['value'] / $maxRevenue) * 100)); @endphp
                            <div class="flex flex-col items-center justify-end h-full group">
                                <span class="mb-1.5 font-mono text-[10px] sm:text-[11px] font-semibold text-slate-500 group-hover:text-[#1B3800] transition-colors whitespace-nowrap">
                                    {{ $bar['label'] }}
                                </span>
                                <div
                                    style="height: {{ $heightPct }}%; animation-delay: {{ 120 + ($idx * 75) }}ms;"
                                    class="pg-bar-rise w-8 sm:w-10 rounded-t-xl {{ $bar['color'] }} transition-all duration-300 group-hover:brightness-95"
                                ></div>
                            </div>
                        @endforeach
                    </div>

                    <div class="grid grid-cols-6 gap-2.5 sm:gap-4 px-1 sm:px-3 pt-2 text-center">
                        @foreach ($monthlyRevenue as $bar)
                            <span class="font-sans text-[11px] font-bold {{ $bar['month'] === 'Des' ? 'text-[#1B3800]' : 'text-slate-500' }}">
                                {{ $bar['month'] }}
                            </span>
                        @endforeach
                    </div>
                </div>

                <div class="pt-3 border-t border-slate-100 space-y-1 text-xs">
                    <p class="font-body text-slate-500">Menu F&amp;B: 54,6% &middot; Ruangan Coworking: 45,4%</p>
                    <p class="font-sans font-extrabold text-[#1B3800]">Rata-rata: Rp73,4 jt/bln</p>
                </div>
            </section>

            {{-- Statistik Daftar Booking 6 Bulan Terakhir --}}
            <section class="rounded-2xl border border-slate-200 bg-white p-5 sm:p-6 flex flex-col justify-between gap-5">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h3 class="font-sans text-base sm:text-lg font-extrabold text-[#1B3800]">Statistik Daftar Booking 6 Bulan Terakhir</h3>
                        <p class="mt-0.5 font-body text-xs text-slate-500">Total booking ruangan per bulan (Jul – Des 2026)</p>
                    </div>
                    <span class="px-3 py-1 rounded-full bg-[#D7F59E] text-[#1B3800] font-mono text-[11px] font-bold shrink-0">
                        Jul – Des 2026
                    </span>
                </div>

                <div class="pt-2">
                    <div class="grid grid-cols-6 gap-2.5 sm:gap-4 items-end h-48 border-b border-slate-200 px-1 sm:px-3">
                        @foreach ($monthlyBookings as $idx => $bar)
                            @php $heightPct = max(24, (int) round(($bar['total'] / $maxBooking) * 100)); @endphp
                            <div class="flex flex-col items-center justify-end h-full group">
                                <span class="mb-1.5 font-mono text-[10px] sm:text-[11px] font-semibold text-slate-500 group-hover:text-[#1B3800] transition-colors">
                                    {{ $bar['total'] }}
                                </span>
                                <div
                                    style="height: {{ $heightPct }}%; animation-delay: {{ 150 + ($idx * 75) }}ms;"
                                    class="pg-bar-rise w-8 sm:w-10 rounded-t-xl {{ $bar['color'] }} transition-all duration-300 group-hover:brightness-95"
                                ></div>
                            </div>
                        @endforeach
                    </div>

                    <div class="grid grid-cols-6 gap-2.5 sm:gap-4 px-1 sm:px-3 pt-2 text-center">
                        @foreach ($monthlyBookings as $bar)
                            <span class="font-sans text-[11px] font-bold {{ $bar['month'] === 'Des' ? 'text-[#1B3800]' : 'text-slate-500' }}">
                                {{ $bar['month'] }}
                            </span>
                        @endforeach
                    </div>
                </div>

                <div class="pt-3 border-t border-slate-100 flex flex-wrap items-center justify-between gap-2 text-xs">
                    <span class="font-body text-slate-500">Okupansi rata-rata ruang: 78%</span>
                    <span class="font-sans font-extrabold text-[#1B3800]">
                        Total 6 Bln: {{ number_format($totalSixMonthBookings, 0, ',', '.') }} sesi
                    </span>
                </div>
            </section>
        </div>

        {{-- Section 4: Pengajuan Perubahan Terbaru & Performa Produk Teratas --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
            {{-- Pengajuan Perubahan Terbaru --}}
            <section class="lg:col-span-7 rounded-2xl border border-slate-200 bg-white p-5 sm:p-6 space-y-4">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h3 class="font-sans text-base sm:text-lg font-extrabold text-[#1B3800]">Pengajuan Perubahan Terbaru</h3>
                        <p class="mt-0.5 font-body text-xs text-slate-500">Status usulan perubahan menu, paket, dan ruangan ke Owner</p>
                    </div>
                    <a
                        href="{{ route('admin.submissions') }}"
                        wire:navigate
                        class="inline-flex items-center gap-1 font-sans text-xs font-bold text-[#1B3800] hover:text-[#5b8e09] transition-colors shrink-0"
                    >
                        <span>Lihat Riwayat</span>
                        <iconify-icon icon="lucide:arrow-right" width="14" height="14" class="block"></iconify-icon>
                    </a>
                </div>

                <div class="overflow-x-auto">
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
                            @foreach ($recentSubmissions as $sub)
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
                                        <span class="px-3 py-1 rounded-full font-sans text-[11px] font-bold {{ $sub['status'] === 'Disetujui' ? 'bg-[#D7F59E] text-[#1B3800]' : 'bg-orange-100 text-amber-800' }}">
                                            {{ $sub['status'] }}
                                        </span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>

            {{-- Performa Produk Teratas --}}
            <section class="lg:col-span-5 rounded-2xl border border-slate-200 bg-white p-5 sm:p-6 space-y-4">
                <div>
                    <h3 class="font-sans text-base sm:text-lg font-extrabold text-[#1B3800]">Performa Produk Teratas</h3>
                    <p class="mt-0.5 font-body text-xs text-slate-500">Menu &amp; ruangan paling diminati bulan ini</p>
                </div>

                <div class="space-y-3">
                    @foreach ($topProducts as $product)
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
                    @endforeach
                </div>
            </section>
        </div>

    </div>
@endsection
