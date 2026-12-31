@extends(app(\App\Services\RolePermissionService::class)->layoutForUser(auth()->user(), 'layouts.kasir'))

@php
    $kasir = $kasir ?? (object) [
        'name'  => auth()->user()?->nama ?? 'Kasir',
        'shift' => 'SHIFT AKTIF · PANGRANGO SPACE',
        'date'  => \Carbon\Carbon::now()->locale('id')->translatedFormat('l, j F Y'),
    ];

    $summary = $summary ?? [
        'transactions_count' => 0,
        'shift_revenue'      => 0,
        'preparing_menus'    => 0,
        'waiting_checkin'    => 0,
    ];
@endphp

@section('title', 'Beranda Kasir — Pangrango Space')

@section('content')
    <div class="space-y-6">

        {{-- Header --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-slate-200/80">
            <div>
                <div class="flex items-center gap-2.5 flex-wrap">
                    <h1 class="font-sans text-2xl sm:text-3xl font-extrabold text-[#1B3800] tracking-tight">Beranda Kasir</h1>
                    <span class="pg-status-pulse px-3 py-1 rounded-full bg-[#D7F59E] text-[#1B3800] font-sans text-[11px] font-bold">
                        Shift Aktif
                    </span>
                </div>
                <p class="mt-0.5 font-body text-xs text-slate-500">
                    {{ $kasir->date }} &middot; Pangrango Space Coworking &amp; Coffee House
                </p>
            </div>

            <div class="grid grid-cols-2 sm:flex sm:flex-wrap items-center gap-2.5 w-full sm:w-auto shrink-0">
                <a
                    href="{{ route('home') }}"
                    class="w-full sm:w-auto justify-center inline-flex items-center gap-1.5 px-4 py-2.5 rounded-full bg-white border border-[#C3E69A] hover:bg-[#F4F6EE] hover:border-[#94DD22] text-[#1B3800] font-sans text-xs font-bold transition-all shadow-2xs"
                >
                    <iconify-icon icon="lucide:globe" width="14" height="14" class="shrink-0"></iconify-icon>
                    <span>Jelajahi Website</span>
                </a>
                <a
                    href="{{ route('kasir.menu') }}"
                    class="w-full sm:w-auto text-center px-5 py-2.5 rounded-full bg-[#94DD22] hover:bg-[#83CA10] text-[#1B3800] font-sans text-xs font-extrabold transition-all shadow-xs"
                >
                    + Transaksi Menu Baru
                </a>
            </div>
        </div>

        {{-- Banner Sambutan Kasir --}}
        <div class="rounded-3xl bg-[#1B3800] p-6 sm:p-8 text-white shadow-sm">
            <span class="block font-sans text-[10px] font-bold tracking-widest uppercase text-[#94DD22]">
                {{ $kasir->shift }}
            </span>
            <h2 class="mt-2 font-sans text-2xl sm:text-3xl font-extrabold">
                Selamat Bertugas, {{ $kasir->name }}!
            </h2>
            <p class="mt-2 font-body text-xs sm:text-sm text-slate-200/90 leading-relaxed max-w-2xl">
                Pantau pesanan menu yang masuk, layani transaksi walk-in, dan perbarui status penyajian serta kehadiran tamu ruangan dari satu tempat.
            </p>

            <div class="mt-6 flex flex-wrap items-center gap-3">
                <a
                    href="{{ route('kasir.menu') }}"
                    class="px-5 py-2.5 rounded-full bg-[#94DD22] hover:bg-[#83CA10] text-[#1B3800] font-sans text-xs font-extrabold transition-all"
                >
                    Buka Transaksi Menu
                </a>
                <a
                    href="{{ route('kasir.rooms') }}"
                    class="px-5 py-2.5 rounded-full bg-[#94DD22] hover:bg-[#83CA10] text-[#1B3800] font-sans text-xs font-extrabold transition-all"
                >
                    Buka Transaksi Ruangan
                </a>
                <a
                    href="{{ route('kasir.status') }}"
                    class="px-5 py-2.5 rounded-full bg-white hover:bg-[#F4F6EE] text-[#1B3800] font-sans text-xs font-extrabold transition-all"
                >
                    Cek Status Transaksi
                </a>
            </div>
        </div>

        {{-- 4 Kartu Ringkasan Shift --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
            <div class="rounded-2xl border border-slate-200 bg-white p-5">
                <span class="font-body text-xs text-slate-500">Transaksi Shift Ini</span>
                <p class="mt-3 font-sans text-xl sm:text-2xl font-extrabold text-[#1B3800]">
                    {{ number_format((int) $summary['transactions_count'], 0, ',', '.') }}
                </p>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-5">
                <span class="font-body text-xs text-slate-500">Total Pendapatan Shift</span>
                <p class="mt-3 font-sans text-xl sm:text-2xl font-extrabold text-[#1B3800]">
                    Rp{{ number_format((int) $summary['shift_revenue'], 0, ',', '.') }}
                </p>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-5">
                <span class="font-body text-xs text-slate-500">Menu Disiapkan</span>
                <p class="mt-3 font-sans text-xl sm:text-2xl font-extrabold text-amber-700">
                    {{ $summary['preparing_menus'] }} Pesanan
                </p>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-5">
                <span class="font-body text-xs text-slate-500">Ruangan Booked (Belum Check-in)</span>
                <p class="mt-3 font-sans text-xl sm:text-2xl font-extrabold text-[#1B3800]">
                    {{ $summary['waiting_checkin'] }} Booking
                </p>
            </div>
        </div>

    </div>
@endsection
