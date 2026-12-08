@extends('layouts.customer')

@php
    // =========================================================================
    // DATA FALLBACK RIWAYAT POIN (Nantinya ditimpa Controller Backend)
    // =========================================================================
    $pointSummary = $pointSummary ?? (object) [
        'current_balance' => 320,
        'balance_value' => 32000,
        'total_earned' => 570,
        'total_redeemed' => 250,
    ];

    $pointLogs = $pointLogs ?? [
        (object) [
            'date' => '1 Des 2026',
            'title' => 'Booking Dedicated Corner #3',
            'reference' => 'Ref: PGW-2056 (Rp140.000)',
            'type' => 'Perolehan',
            'points' => 45,
        ],
        (object) [
            'date' => '30 Nov 2026',
            'title' => 'Potongan Checkout Private Room Saga',
            'reference' => 'Ref: PGW-2058 (Diskon Rp10.000)',
            'type' => 'Penukaran',
            'points' => -100,
        ],
        (object) [
            'date' => '28 Nov 2026',
            'title' => 'Pesanan Menu F&B (Katsu Bowl + Matcha)',
            'reference' => 'Ref: TRX-9012 (Rp88.000)',
            'type' => 'Perolehan',
            'points' => 15,
        ],
        (object) [
            'date' => '25 Nov 2026',
            'title' => 'Tukar Voucher Gratis Kopi Susu Gula Aren',
            'reference' => 'Ref: VCH-310',
            'type' => 'Penukaran',
            'points' => -150,
        ],
    ];
@endphp

@section('title', 'Riwayat Poin & Penukaran — Pangrango Space')

@section('content')
    <div class="space-y-6 animate-fade-up">

        {{-- ================= HEADER & BADGE SALDO AKTIF ================= --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-4 border-b border-slate-200/80">
            <div>
                <h1 class="font-sans text-2xl sm:text-3xl font-extrabold text-[#1B3800] tracking-tight">
                    Riwayat Poin &amp; Penukaran
                </h1>
                <p class="mt-1 font-body text-xs sm:text-sm text-slate-600">
                    Lacak perolehan poin dari transaksi ruangan &amp; menu serta riwayat penukaran poin Anda
                </p>
            </div>

            <span class="inline-flex items-center justify-center px-4 py-2 rounded-full bg-[#94DD22] text-[#1B3800] font-sans text-xs font-extrabold shrink-0">
                {{ number_format($pointSummary->current_balance) }} Poin Aktif &middot; Rp{{ number_format($pointSummary->balance_value, 0, ',', '.') }}
            </span>
        </div>

        {{-- ================= 3 KARTU RINGKASAN POIN ================= --}}
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
                <p class="font-body text-xs text-slate-500">Saldo Poin Saat Ini</p>
                <p class="mt-2 font-sans text-2xl font-extrabold text-[#1B3800]">
                    {{ number_format($pointSummary->current_balance) }} Poin
                </p>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
                <p class="font-body text-xs text-slate-500">Total Poin Diperoleh</p>
                <p class="mt-2 font-sans text-2xl font-extrabold text-emerald-700">
                    +{{ number_format($pointSummary->total_earned) }} Poin
                </p>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
                <p class="font-body text-xs text-slate-500">Total Poin Ditukar</p>
                <p class="mt-2 font-sans text-2xl font-extrabold text-[#1B3800]">
                    &minus;{{ number_format($pointSummary->total_redeemed) }} Poin
                </p>
            </div>
        </div>

        {{-- ================= TABEL RIWAYAT POIN ================= --}}
        <div class="rounded-2xl border border-slate-200 bg-white overflow-hidden shadow-xs">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-[#F4F6EE] text-[#1B3800] font-sans text-xs font-bold">
                            <th class="py-3.5 px-5">Tanggal</th>
                            <th class="py-3.5 px-5">Aktivitas &amp; Referensi</th>
                            <th class="py-3.5 px-5">Tipe</th>
                            <th class="py-3.5 px-5 text-right">Perubahan Poin</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 font-body text-xs">
                        @foreach ($pointLogs as $log)
                            @php $isEarned = $log->points >= 0; @endphp
                            <tr class="hover:bg-slate-50/70 transition-colors">
                                <td class="py-4 px-5 text-slate-600 whitespace-nowrap font-mono text-[11px]">
                                    {{ $log->date }}
                                </td>
                                <td class="py-4 px-5">
                                    <p class="font-sans font-bold text-[#1B3800] text-xs sm:text-[13px]">
                                        {{ $log->title }}
                                    </p>
                                    <p class="text-[11px] text-slate-500 mt-0.5">
                                        {{ $log->reference }}
                                    </p>
                                </td>
                                <td class="py-4 px-5 whitespace-nowrap">
                                    <span class="inline-block px-3 py-1 rounded-full text-[11px] font-bold {{ $isEarned ? 'bg-[#94DD22]/30 text-[#1B3800]' : 'bg-amber-100 text-amber-800' }}">
                                        {{ $log->type }}
                                    </span>
                                </td>
                                <td class="py-4 px-5 text-right whitespace-nowrap font-mono font-bold {{ $isEarned ? 'text-emerald-700' : 'text-red-600' }}">
                                    {{ $isEarned ? '+' . $log->points : $log->points }} Poin
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

    </div>
@endsection