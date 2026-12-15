@extends('layouts.finance')

@php
    $financeName = auth()->user()->nama ?? ($finance->name ?? 'Finance');
    $periodLabel = $periodLabel ?? \Carbon\Carbon::now()->locale('id')->translatedFormat('F Y');

    $summary = $summary ?? [
        'cash_in'             => 0,
        'total_transactions'  => 0,
        'refund_count'        => 0,
        'pending_refunds'     => 0,
        'refund_total_amount' => 0,
    ];

    $monthlyRevenue = $monthlyRevenue ?? [];
    $chartSubtitle = $chartSubtitle ?? 'Total pendapatan Menu & Ruangan (6 bulan terakhir)';
    $growthLabel = $growthLabel ?? 'Belum Ada Omset';
    $menuSharePct = $menuSharePct ?? 0.0;
    $roomSharePct = $roomSharePct ?? 0.0;
    $avgMonthlyLabel = $avgMonthlyLabel ?? 'Rp0/bln';

    $values = array_column($monthlyRevenue, 'value');
    $maxRevenue = ! empty($values) ? max($values) : 0;
@endphp

@section('title', 'Beranda Finance — Pangrango Space')

@section('content')
    <div class="space-y-6">

        {{-- Header --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-slate-200/80">
            <div>
                <h1 class="font-sans text-2xl sm:text-3xl font-extrabold text-[#1B3800] tracking-tight">Beranda Finance</h1>
                <p class="mt-0.5 font-body text-xs text-slate-500">Ringkasan uang masuk, total transaksi, dan pengajuan refund Pangrango Space</p>
            </div>
            <div class="grid grid-cols-2 sm:flex items-center gap-2.5 w-full sm:w-auto">
                <a
                    href="{{ route('home') }}"
                    class="inline-flex items-center justify-center gap-1.5 px-4 py-2 sm:py-1.5 rounded-full bg-white border border-[#C3E69A] hover:bg-[#F4F6EE] hover:border-[#94DD22] text-[#1B3800] font-sans text-xs font-bold transition-all shadow-2xs"
                >
                    <iconify-icon icon="lucide:globe" width="14" height="14" class="shrink-0"></iconify-icon>
                    <span>Jelajahi Website</span>
                </a>
                <span class="inline-flex items-center justify-center px-4 py-2 sm:py-1.5 rounded-full bg-[#D7F59E] text-[#1B3800] font-sans text-xs font-bold text-center">
                    {{ $periodLabel }}
                </span>
            </div>
        </div>

        {{-- Banner Sambutan Finance --}}
        <div class="rounded-3xl bg-[#1B3800] p-6 sm:p-8 text-white flex flex-col lg:flex-row lg:items-center justify-between gap-6 shadow-sm">
            <div class="max-w-xl">
                <span class="block font-sans text-[10px] font-bold tracking-widest uppercase text-[#94DD22]">
                    KEUANGAN &amp; REFUND &middot; PANGRANGO SPACE
                </span>
                <h2 class="mt-2 font-sans text-2xl sm:text-3xl font-extrabold">
                    Selamat Bertugas, {{ $financeName }}!
                </h2>
                <p class="mt-2 font-body text-xs sm:text-sm text-slate-200/90 leading-relaxed">
                    Pantau arus uang masuk dari booking ruangan &amp; pesanan menu, serta proses persetujuan atau penolakan refund pelanggan.
                </p>
            </div>

            <a href="{{ route('finance.refunds') }}" wire:navigate class="w-full sm:w-auto text-center lg:self-center px-6 py-2.5 rounded-full bg-[#94DD22] hover:bg-[#83CA10] text-[#1B3800] font-sans text-xs font-extrabold transition-all shrink-0">
                Cek Daftar Refund ({{ $summary['pending_refunds'] }})
            </a>
        </div>

        {{-- 4 Kartu Ringkasan --}}
        <div class="grid grid-cols-2 xl:grid-cols-4 gap-3 sm:gap-4">
            <div class="rounded-2xl border border-slate-200 bg-white p-5">
                <div class="flex items-center justify-between">
                    <span class="font-body text-xs text-slate-500">Uang Masuk</span>
                    <span class="text-[#1B3800]">
                        <iconify-icon icon="lucide:banknote" width="16" height="16" class="block"></iconify-icon>
                    </span>
                </div>
                <p class="mt-3 font-sans text-xl sm:text-2xl font-extrabold text-[#1B3800]">
                    Rp{{ number_format((int) $summary['cash_in'], 0, ',', '.') }}
                </p>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-5">
                <div class="flex items-center justify-between">
                    <span class="font-body text-xs text-slate-500">Total Transaksi</span>
                    <span class="text-[#1B3800]">
                        <iconify-icon icon="lucide:receipt-text" width="16" height="16" class="block"></iconify-icon>
                    </span>
                </div>
                <p class="mt-3 font-sans text-xl sm:text-2xl font-extrabold text-[#1B3800]">
                    {{ number_format((int) $summary['total_transactions'], 0, ',', '.') }}
                </p>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-5">
                <div class="flex items-center justify-between">
                    <span class="font-body text-xs text-slate-500">Jumlah Refund</span>
                    <span class="text-amber-700">
                        <iconify-icon icon="lucide:wallet" width="16" height="16" class="block"></iconify-icon>
                    </span>
                </div>
                <p class="mt-3 font-sans text-xl sm:text-2xl font-extrabold text-[#1B3800]">
                    {{ $summary['refund_count'] }} Pengajuan
                </p>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-5">
                <div class="flex items-center justify-between">
                    <span class="font-body text-xs text-slate-500">Total Nominal Refund</span>
                    <span class="text-red-600">
                        <iconify-icon icon="lucide:arrow-left-right" width="16" height="16" class="block"></iconify-icon>
                    </span>
                </div>
                <p class="mt-3 font-sans text-xl sm:text-2xl font-extrabold text-red-600">
                    Rp{{ number_format((int) $summary['refund_total_amount'], 0, ',', '.') }}
                </p>
            </div>
        </div>

        {{-- Grafik Penjualan & Omset --}}
        <section class="rounded-2xl border border-slate-200 bg-white p-5 sm:p-6 flex flex-col justify-between gap-5">
            <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3">
                <div>
                    <h3 class="font-sans text-base sm:text-lg font-extrabold text-[#1B3800]">Grafik Penjualan &amp; Omset</h3>
                    <p class="mt-0.5 font-body text-xs text-slate-500">{{ $chartSubtitle }}</p>
                </div>
                <span class="self-start px-3 py-1 rounded-full bg-[#D7F59E] text-[#1B3800] font-mono text-[11px] font-bold shrink-0">
                    {{ $growthLabel }}
                </span>
            </div>

            <div class="pt-2">
                <div class="grid grid-cols-6 gap-3 sm:gap-6 items-end h-52 border-b border-slate-200 px-2 sm:px-6">
                    @foreach ($monthlyRevenue as $idx => $bar)
                        @php
                            $barVal = (int) ($bar['value'] ?? 0);
                            $heightPct = ($maxRevenue > 0 && $barVal > 0)
                                ? max(16, (int) round(($barVal / $maxRevenue) * 100))
                                : 6;
                        @endphp
                        <div class="flex flex-col items-center justify-end h-full group">
                            <span class="mb-1.5 font-mono text-[10px] sm:text-xs font-semibold text-slate-500 group-hover:text-[#1B3800] transition-colors whitespace-nowrap">
                                {{ $bar['label'] }}
                            </span>
                            <div
                                style="height: {{ $heightPct }}%; animation-delay: {{ 120 + ($idx * 75) }}ms;"
                                class="pg-bar-rise w-9 sm:w-12 rounded-t-xl {{ $barVal > 0 ? $bar['color'] : 'bg-slate-200' }} transition-all duration-300 group-hover:brightness-95"
                            ></div>
                        </div>
                    @endforeach
                </div>

                <div class="grid grid-cols-6 gap-3 sm:gap-6 px-2 sm:px-6 pt-2.5 text-center">
                    @foreach ($monthlyRevenue as $bar)
                        <span class="font-sans text-xs font-bold {{ !empty($bar['is_latest']) ? 'text-[#1B3800]' : 'text-slate-500' }}">
                            {{ $bar['month'] }}
                        </span>
                    @endforeach
                </div>
            </div>

            <div class="pt-3 border-t border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs">
                <p class="font-body text-slate-500">
                    Menu F&amp;B: {{ number_format((float) $menuSharePct, 1, ',', '.') }}% &middot; Ruangan Coworking: {{ number_format((float) $roomSharePct, 1, ',', '.') }}%
                </p>
                <p class="font-sans font-extrabold text-[#1B3800]">
                    Rata-rata: {{ $avgMonthlyLabel }}
                </p>
            </div>
        </section>

    </div>
@endsection
