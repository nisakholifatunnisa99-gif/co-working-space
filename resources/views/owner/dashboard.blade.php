@extends('layouts.owner')

@php
    $owner = $owner ?? (object) ['name' => 'Hendra Kusuma'];
    $periodText = $periodText ?? 'Periode Desember 2026 · Pangrango Space Coworking & Coffee House';

    $summary = $summary ?? [
        'total_rooms'        => 12,
        'room_breakdown'     => '4 Private · 8 Shared',
        'total_revenue'      => 142650000,
        'revenue_growth'     => '+18%',
        'total_transactions' => 1284,
        'total_refund'       => 2150000,
        'refund_count'       => 9,
        'pending_approvals'  => 2,
    ];

    $monthlyRevenue = $monthlyRevenue ?? [
        ['month' => 'Jul', 'label' => 'Rp98 jt',    'amount' => 98000000,  'tone' => 'light'],
        ['month' => 'Agu', 'label' => 'Rp108 jt',   'amount' => 108000000, 'tone' => 'light'],
        ['month' => 'Sep', 'label' => 'Rp114 jt',   'amount' => 114000000, 'tone' => 'light'],
        ['month' => 'Okt', 'label' => 'Rp121 jt',   'amount' => 121000000, 'tone' => 'dark'],
        ['month' => 'Nov', 'label' => 'Rp136 jt',   'amount' => 136000000, 'tone' => 'dark'],
        ['month' => 'Des', 'label' => 'Rp142,6 jt', 'amount' => 142650000, 'tone' => 'lime'],
    ];

    $maxRevenue = max(1, ...array_column($monthlyRevenue, 'amount'));
@endphp

@section('title', 'Beranda Owner — Pangrango Space')

@section('content')
    <div class="space-y-6">

        {{-- Header --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-slate-200/80">
            <div>
                <h1 class="font-sans text-2xl sm:text-3xl font-extrabold text-[#1B3800] tracking-tight">Beranda Owner</h1>
                <p class="mt-0.5 font-body text-xs text-slate-500">{{ $periodText }}</p>
            </div>
            <span class="self-start sm:self-auto px-4 py-1.5 rounded-full border border-slate-200 bg-[#F4F6EE] text-[#1B3800] font-sans text-xs font-bold">
                6 Bulan Terakhir
            </span>
        </div>

        {{-- Banner Panel Eksekutif --}}
        <div class="rounded-3xl bg-[#1B3800] p-6 sm:p-8 text-white flex flex-col lg:flex-row lg:items-center justify-between gap-6 shadow-sm">
            <div class="max-w-xl">
                <span class="block font-sans text-[10px] font-bold tracking-widest uppercase text-[#94DD22]">
                    PANEL EKSEKUTIF &middot; PANGRANGO SPACE
                </span>
                <h2 class="mt-2 font-sans text-2xl sm:text-3xl font-extrabold">
                    Selamat Datang, {{ $owner->name }}!
                </h2>
                <p class="mt-2 font-body text-xs sm:text-sm text-slate-200/90 leading-relaxed">
                    Pantau performa ruangan, total pendapatan, transaksi, dan persetujuan perubahan operasional dari satu ringkasan.
                </p>
            </div>

            <a
                href="{{ route('owner.approvals') }}"
                class="self-start lg:self-center px-6 py-2.5 rounded-full bg-[#94DD22] hover:bg-[#83CA10] text-[#1B3800] font-sans text-xs font-extrabold transition-all shrink-0"
            >
                Lihat Persetujuan ({{ $summary['pending_approvals'] }})
            </a>
        </div>

        {{-- 4 Kartu Ringkasan --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
            <div class="rounded-2xl border border-slate-200 bg-white p-5">
                <div class="flex items-center justify-between">
                    <span class="font-body text-xs text-slate-500">Total Ruangan</span>
                    <span class="text-[#1B3800]">
                        <iconify-icon icon="lucide:door-open" width="16" height="16" class="block"></iconify-icon>
                    </span>
                </div>
                <p class="mt-3 font-sans text-xl sm:text-2xl font-extrabold text-[#1B3800]">
                    {{ $summary['total_rooms'] }} Ruang
                </p>
                <p class="mt-1 font-body text-[11px] text-slate-500">{{ $summary['room_breakdown'] }}</p>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-5">
                <div class="flex items-center justify-between">
                    <span class="font-body text-xs text-slate-500">Total Pendapatan</span>
                    <span class="text-[#1B3800]">
                        <iconify-icon icon="lucide:wallet" width="16" height="16" class="block"></iconify-icon>
                    </span>
                </div>
                <p class="mt-3 font-sans text-xl sm:text-2xl font-extrabold text-[#1B3800]">
                    Rp{{ number_format((int) $summary['total_revenue'], 0, ',', '.') }}
                </p>
                <span class="mt-1.5 inline-block px-2.5 py-0.5 rounded-full bg-[#D7F59E] text-[#1B3800] font-sans text-[10px] font-extrabold">
                    {{ $summary['revenue_growth'] }}
                </span>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-5 flex flex-col justify-between">
                <div class="flex items-center justify-between">
                    <span class="font-body text-xs text-slate-500">Total Transaksi</span>
                    <span class="text-[#1B3800]">
                        <iconify-icon icon="lucide:receipt-text" width="16" height="16" class="block"></iconify-icon>
                    </span>
                </div>
                <div class="mt-3 flex items-baseline justify-between gap-2">
                    <p class="font-sans text-xl sm:text-2xl font-extrabold text-[#1B3800]">
                        {{ number_format((int) $summary['total_transactions'], 0, ',', '.') }}
                    </p>
                    <span class="font-body text-[11px] text-slate-500">Ruangan &amp; Menu</span>
                </div>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-5">
                <div class="flex items-center justify-between">
                    <span class="font-body text-xs text-slate-500">Total Refund</span>
                    <span class="text-red-600">
                        <iconify-icon icon="lucide:receipt" width="16" height="16" class="block"></iconify-icon>
                    </span>
                </div>
                <p class="mt-3 font-sans text-xl sm:text-2xl font-extrabold text-[#1B3800]">
                    Rp{{ number_format((int) $summary['total_refund'], 0, ',', '.') }}
                </p>
                <p class="mt-1 font-body text-[11px] text-slate-500">{{ $summary['refund_count'] }} pengajuan selesai</p>
            </div>
        </div>

        {{-- Grafik Pendapatan 6 Bulan Terakhir --}}
        <section class="rounded-2xl border border-slate-200 bg-white p-6 space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h2 class="font-sans text-lg font-extrabold text-[#1B3800]">Grafik Pendapatan 6 Bulan Terakhir</h2>
                    <p class="mt-0.5 font-body text-xs text-slate-500">Akumulasi pendapatan booking ruangan dan menu F&amp;B (Juli – Desember 2026)</p>
                </div>
                <span class="self-start sm:self-auto px-3.5 py-1 rounded-full bg-[#D7F59E] text-[#1B3800] font-mono text-[11px] font-bold">
                    Jul – Des 2026
                </span>
            </div>

            <div class="pt-4">
                <div class="grid grid-cols-6 gap-3 sm:gap-6 items-end h-56 border-b border-slate-200 px-2 sm:px-6">
                    @foreach ($monthlyRevenue as $idx => $bar)
                        @php
                            $heightPct = max(22, (int) round(($bar['amount'] / $maxRevenue) * 100));
                            $barClass = match ($bar['tone']) {
                                'dark'  => 'bg-[#1B3800]',
                                'lime'  => 'bg-[#94DD22]',
                                default => 'bg-[#D1F59E]',
                            };
                        @endphp
                        <div class="flex flex-col items-center justify-end h-full group">
                            <span class="mb-2 font-mono text-[10px] sm:text-xs font-semibold text-slate-500 group-hover:text-[#1B3800] group-hover:-translate-y-0.5 transition-all">
                                {{ $bar['label'] }}
                            </span>
                            <div
                                style="height: {{ $heightPct }}%; animation-delay: {{ 150 + ($idx * 85) }}ms;"
                                title="{{ $bar['month'] }}: Rp{{ number_format((int) $bar['amount'], 0, ',', '.') }}"
                                class="pg-bar-rise w-10 sm:w-14 rounded-t-xl {{ $barClass }} transition-all duration-300 group-hover:brightness-95 group-hover:scale-x-105"
                            ></div>
                        </div>
                    @endforeach
                </div>

                <div class="grid grid-cols-6 gap-3 sm:gap-6 px-2 sm:px-6 pt-2.5 text-center">
                    @foreach ($monthlyRevenue as $bar)
                        <span class="font-sans text-xs font-bold text-[#1B3800]">{{ $bar['month'] }}</span>
                    @endforeach
                </div>
            </div>
        </section>

    </div>
@endsection
