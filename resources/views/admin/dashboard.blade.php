@extends('layouts.admin')

@php
    $admin = $admin ?? (object) ['name' => 'Bagas Wijaya'];
    $todayFormatted = \Carbon\Carbon::now()->locale('id')->translatedFormat('l, j F Y');

    $stats = $stats ?? [
        'booking_today'    => 18,
        'refund_pending'   => 3,
        'menu_available'   => 24,
        'spaces_available' => 7,
    ];

    $monthlyBookings = $monthlyBookings ?? [
        ['month' => 'Jul', 'total' => 340, 'color' => 'bg-[#D7F59E]'],
        ['month' => 'Agu', 'total' => 392, 'color' => 'bg-[#D7F59E]'],
        ['month' => 'Sep', 'total' => 418, 'color' => 'bg-[#D7F59E]'],
        ['month' => 'Okt', 'total' => 465, 'color' => 'bg-[#1B3800]'],
        ['month' => 'Nov', 'total' => 518, 'color' => 'bg-[#1B3800]'],
        ['month' => 'Des', 'total' => 524, 'color' => 'bg-[#94DD22]'],
    ];

    $maxBooking = max(array_column($monthlyBookings, 'total')) ?: 1;
@endphp

@section('title', 'Beranda Admin — Pangrango Space')

@section('content')
    <div class="space-y-6">

        {{-- Header --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h1 class="font-sans text-2xl sm:text-3xl font-extrabold text-[#1B3800] tracking-tight">Beranda Admin</h1>
                <p class="mt-0.5 font-body text-xs text-slate-500">{{ $todayFormatted }} &bull; Pangrango Space Coworking &amp; Coffee House</p>
            </div>
            <span class="self-start sm:self-auto px-4 py-1.5 rounded-full bg-[#D7F59E] text-[#1B3800] font-sans text-xs font-bold">
                Operasional Aktif
            </span>
        </div>

        {{-- Banner Sambutan Admin --}}
        <div class="rounded-3xl bg-[#1B3800] p-6 sm:p-8 text-white flex flex-col lg:flex-row lg:items-center justify-between gap-6 shadow-sm">
            <div class="max-w-xl">
                <span class="block font-sans text-[10px] font-bold tracking-widest uppercase text-[#94DD22]">
                    MANAJEMEN OPERASIONAL &middot; ADMIN
                </span>
                <h2 class="mt-2 font-sans text-2xl sm:text-3xl font-extrabold">
                    Selamat Bertugas, {{ $admin->name }}!
                </h2>
                <p class="mt-2 font-body text-xs sm:text-sm text-slate-200/90 leading-relaxed">
                    Pantau ketersediaan ruangan, katalog menu &amp; paket, pesanan harian, serta status pengajuan perubahan ke Owner.
                </p>
            </div>

            <a href="{{ route('admin.orders') }}" class="self-start lg:self-center px-6 py-2.5 rounded-full bg-[#94DD22] hover:bg-[#83CA10] text-[#1B3800] font-sans text-xs font-extrabold transition-all shrink-0">
                Lihat Daftar Pesanan
            </a>
        </div>

        {{-- 4 Kartu Statistik --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
            <div class="rounded-2xl border border-slate-200 bg-white p-5">
                <div class="flex items-center justify-between">
                    <span class="font-body text-xs text-slate-500">Booking Hari Ini</span>
                    <span class="text-[#1B3800]">
                        <iconify-icon icon="lucide:calendar" width="16" height="16" class="block"></iconify-icon>
                    </span>
                </div>
                <p class="mt-3 font-sans text-2xl font-extrabold text-[#1B3800]">{{ $stats['booking_today'] }} Booking</p>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-5">
                <div class="flex items-center justify-between">
                    <span class="font-body text-xs text-slate-500">Refund Menunggu</span>
                    <span class="text-amber-700">
                        <iconify-icon icon="lucide:alert-triangle" width="16" height="16" class="block"></iconify-icon>
                    </span>
                </div>
                <p class="mt-3 font-sans text-2xl font-extrabold text-amber-800">{{ $stats['refund_pending'] }} Pengajuan</p>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-5">
                <div class="flex items-center justify-between">
                    <span class="font-body text-xs text-slate-500">Menu Tersedia</span>
                    <span class="text-[#1B3800]">
                        <iconify-icon icon="lucide:utensils" width="16" height="16" class="block"></iconify-icon>
                    </span>
                </div>
                <p class="mt-3 font-sans text-2xl font-extrabold text-[#1B3800]">{{ $stats['menu_available'] }} Menu</p>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-5">
                <div class="flex items-center justify-between">
                    <span class="font-body text-xs text-slate-500">Ruangan Tersedia</span>
                    <span class="text-emerald-700">
                        <iconify-icon icon="lucide:door-open" width="16" height="16" class="block"></iconify-icon>
                    </span>
                </div>
                <p class="mt-3 font-sans text-2xl font-extrabold text-emerald-700">{{ $stats['spaces_available'] }} Ruang</p>
            </div>
        </div>

        {{-- Chart Statistik 6 Bulan Terakhir --}}
        <div class="rounded-3xl border border-slate-200 bg-white p-6">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div>
                    <h3 class="font-sans text-base sm:text-lg font-extrabold text-[#1B3800]">Statistik Daftar Booking 6 Bulan Terakhir</h3>
                    <p class="font-body text-xs text-slate-500">Jumlah total booking ruangan per bulan (Juli – Desember 2026)</p>
                </div>
                <span class="self-start px-3 py-1 rounded-full bg-[#D7F59E] text-[#1B3800] font-sans text-[11px] font-bold">
                    Jul – Des 2026
                </span>
            </div>

            <div class="mt-8 h-52 flex items-end justify-around gap-3 sm:gap-6 border-b border-slate-200 px-2 sm:px-6">
                @foreach ($monthlyBookings as $bar)
                    @php $heightPct = round(($bar['total'] / $maxBooking) * 100); @endphp
                    <div class="flex flex-col items-center flex-1 max-w-[70px] h-full justify-end">
                        <span class="font-mono text-[11px] font-bold text-slate-600 mb-1.5">{{ $bar['total'] }}</span>
                        <div class="w-full rounded-t-xl {{ $bar['color'] }} transition-all duration-500" style="height: {{ $heightPct }}%;"></div>
                    </div>
                @endforeach
            </div>

            <div class="mt-2 flex items-center justify-around gap-3 sm:gap-6 px-2 sm:px-6 font-sans text-xs font-bold text-[#1B3800]">
                @foreach ($monthlyBookings as $bar)
                    <span class="flex-1 max-w-[70px] text-center">{{ $bar['month'] }}</span>
                @endforeach
            </div>
        </div>

    </div>
@endsection