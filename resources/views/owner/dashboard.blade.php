@extends(app(\App\Services\RolePermissionService::class)->layoutForUser(auth()->user(), 'layouts.owner'))

@php
    $owner = $owner ?? (object) ['name' => auth()->user()?->nama ?? 'Owner'];
    $periodText = $periodText ?? ('Periode ' . \Carbon\Carbon::now()->locale('id')->translatedFormat('F Y') . ' · Pangrango Space Coworking & Coffee House');

    $summary = $summary ?? [
        'total_rooms'        => 0,
        'room_breakdown'     => '0 Private · 0 Shared',
        'total_revenue'      => 0,
        'revenue_growth'     => '0%',
        'total_transactions' => 0,
        'total_refund'       => 0,
        'refund_count'       => 0,
        'pending_approvals'  => 0,
    ];

    $monthlyRevenue = $monthlyRevenue ?? [];
    $chartRangeShort = $chartRangeShort ?? '6 Bulan Terakhir';
    $chartRangeLong = $chartRangeLong ?? '6 bulan terakhir';

    $amounts = array_column($monthlyRevenue, 'amount');
    $maxRevenue = ! empty($amounts) ? max($amounts) : 0;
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
            <div class="grid grid-cols-2 sm:flex items-center gap-2.5 w-full sm:w-auto">
                <a
                    href="{{ route('home') }}"
                    class="inline-flex items-center justify-center gap-1.5 px-4 py-2 sm:py-1.5 rounded-full bg-white border border-[#C3E69A] hover:bg-[#F4F6EE] hover:border-[#94DD22] text-[#1B3800] font-sans text-xs font-bold transition-all shadow-2xs"
                >
                    <iconify-icon icon="lucide:globe" width="14" height="14" class="shrink-0"></iconify-icon>
                    <span>Jelajahi Website</span>
                </a>
                <span class="inline-flex items-center justify-center px-4 py-2 sm:py-1.5 rounded-full border border-slate-200 bg-[#F4F6EE] text-[#1B3800] font-sans text-xs font-bold text-center">
                    6 Bulan Terakhir
                </span>
            </div>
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
                wire:navigate
                class="w-full sm:w-auto text-center lg:self-center px-6 py-2.5 rounded-full bg-[#94DD22] hover:bg-[#83CA10] text-[#1B3800] font-sans text-xs font-extrabold transition-all shrink-0"
            >
                Lihat Persetujuan ({{ $summary['pending_approvals'] }})
            </a>
        </div>

        {{-- 4 Kartu Ringkasan --}}
        <div class="grid grid-cols-2 xl:grid-cols-4 gap-3 sm:gap-4">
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
                    <p class="mt-0.5 font-body text-xs text-slate-500">Akumulasi pendapatan booking ruangan dan menu F&amp;B ({{ $chartRangeLong }})</p>
                </div>
                <span class="self-start sm:self-auto px-3.5 py-1 rounded-full bg-[#D7F59E] text-[#1B3800] font-mono text-[11px] font-bold">
                    {{ $chartRangeShort }}
                </span>
            </div>

            <div class="pt-4">
                <div class="grid grid-cols-6 gap-3 sm:gap-6 items-end h-56 border-b border-slate-200 px-2 sm:px-6">
                    @foreach ($monthlyRevenue as $idx => $bar)
                        @php
                            $barAmount = (int) ($bar['amount'] ?? 0);
                            $heightPct = ($maxRevenue > 0 && $barAmount > 0)
                                ? max(16, (int) round(($barAmount / $maxRevenue) * 100))
                                : 6;
                            $barClass = $barAmount <= 0
                                ? 'bg-slate-200'
                                : match ($bar['tone'] ?? 'light') {
                                    'dark'  => 'bg-[#1B3800]',
                                    'lime'  => 'bg-[#94DD22]',
                                    default => 'bg-[#D1F59E]',
                                };
                        @endphp
                        <div class="flex flex-col items-center justify-end h-full group">
                            <span class="mb-2 font-mono text-[10px] sm:text-xs font-semibold text-slate-500 group-hover:text-[#1B3800] group-hover:-translate-y-0.5 transition-all whitespace-nowrap">
                                {{ $bar['label'] }}
                            </span>
                            <div
                                style="height: {{ $heightPct }}%; animation-delay: {{ 150 + ($idx * 85) }}ms;"
                                title="{{ $bar['month'] }}: Rp{{ number_format($barAmount, 0, ',', '.') }}"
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
