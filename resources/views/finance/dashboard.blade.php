@extends('layouts.finance')

@php
    $finance = $finance ?? (object) ['name' => 'Rina Oktavia'];
    $periodLabel = $periodLabel ?? 'Desember 2026';

    $summary = $summary ?? [
        'cash_in'             => 142650000,
        'total_transactions'  => 1284,
        'refund_count'        => 9,
        'pending_refunds'     => 3,
        'refund_total_amount' => 2150000,
    ];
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
            <span class="self-start sm:self-auto px-4 py-1.5 rounded-full bg-[#D7F59E] text-[#1B3800] font-sans text-xs font-bold">
                {{ $periodLabel }}
            </span>
        </div>

        {{-- Banner Sambutan Finance --}}
        <div class="rounded-3xl bg-[#1B3800] p-6 sm:p-8 text-white flex flex-col lg:flex-row lg:items-center justify-between gap-6 shadow-sm">
            <div class="max-w-xl">
                <span class="block font-sans text-[10px] font-bold tracking-widest uppercase text-[#94DD22]">
                    KEUANGAN &amp; REFUND &middot; PANGRANGO SPACE
                </span>
                <h2 class="mt-2 font-sans text-2xl sm:text-3xl font-extrabold">
                    Selamat Bertugas, {{ $finance->name }}!
                </h2>
                <p class="mt-2 font-body text-xs sm:text-sm text-slate-200/90 leading-relaxed">
                    Pantau arus uang masuk dari booking ruangan &amp; pesanan menu, serta proses persetujuan atau penolakan refund pelanggan.
                </p>
            </div>

            <a href="{{ route('finance.refunds') }}" class="self-start lg:self-center px-6 py-2.5 rounded-full bg-[#94DD22] hover:bg-[#83CA10] text-[#1B3800] font-sans text-xs font-extrabold transition-all shrink-0">
                Cek Daftar Refund ({{ $summary['pending_refunds'] }})
            </a>
        </div>

        {{-- 4 Kartu Ringkasan --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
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

    </div>
@endsection