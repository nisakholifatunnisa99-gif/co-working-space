@extends('layouts.finance')

@php
    $periodLabel = $periodLabel ?? 'Periode Desember 2026';

    $incomeSummary = $incomeSummary ?? [
        'booking'     => 79880000,
        'food_online' => 24350000,
        'food_offline'=> 38420000,
        'total'       => 142650000,
    ];

    $incomes = $incomes ?? [
        ['code' => 'PGW-2056', 'room' => 'Dedicated Desk — Corner #3', 'buyer' => 'Dina Aulia',   'method' => 'QRIS',  'date' => '2026-12-01', 'date_label' => '1 Des 2026', 'amount' => 140000],
        ['code' => 'TRX-9045', 'room' => 'Menu Online (Corner #3)',    'buyer' => 'Dina Aulia',   'method' => 'QRIS',  'date' => '2026-12-01', 'date_label' => '1 Des 2026', 'amount' => 92000],
        ['code' => 'TRX-9043', 'room' => 'Menu Offline (Walk-in Bar)', 'buyer' => 'Tamu Walk-in', 'method' => 'Tunai', 'date' => '2026-12-01', 'date_label' => '1 Des 2026', 'amount' => 78000],
    ];
@endphp

@section('title', 'Laporan Keuangan Finance — Pangrango Space')

@section('content')
    <div
        x-data="{
            search: '',
            dateStart: '',
            dateEnd: '',
            incomes: @js($incomes),
            formatRupiah(n) { return 'Rp' + new Intl.NumberFormat('id-ID').format(Number(n) || 0); },
            get filtered() {
                const q = this.search.trim().toLowerCase();
                return this.incomes.filter((i) =>
                    (!q || `${i.code} ${i.room} ${i.buyer} ${i.method}`.toLowerCase().includes(q)) &&
                    (!this.dateStart || i.date >= this.dateStart) &&
                    (!this.dateEnd || i.date <= this.dateEnd)
                );
            },
            exportCsv() {
                const rows = [['Kode Transaksi', 'Nama Ruangan', 'Pembeli', 'Metode Bayar', 'Tanggal Pesanan', 'Nominal'], ...this.filtered.map((i) => [i.code, i.room, i.buyer, i.method, i.date_label, i.amount])];
                const blob = new Blob([rows.map((r) => r.join(',')).join('\n')], { type: 'text/csv;charset=utf-8;' });
                const a = document.createElement('a');
                a.href = URL.createObjectURL(blob);
                a.download = 'laporan-keuangan-finance.csv';
                a.click();
            }
        }"
        class="space-y-6"
    >
        {{-- Header --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-slate-200">
            <div>
                <h1 class="font-sans text-2xl sm:text-3xl font-extrabold text-[#1B3800] tracking-tight">Laporan Keuangan Finance</h1>
                <p class="mt-0.5 font-body text-xs sm:text-sm text-slate-600">Rekap pemasukan berdasarkan kanal dan rincian transaksi pemasukan</p>
            </div>
            <span class="self-start sm:self-auto px-4 py-1.5 rounded-full bg-[#D7F59E] text-[#1B3800] font-sans text-xs font-bold">
                {{ $periodLabel }}
            </span>
        </div>

        {{-- Rekap Pemasukan (4 Kartu) --}}
        <div class="space-y-3">
            <h2 class="font-sans text-base font-extrabold text-[#1B3800]">Rekap Pemasukan</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
                <div class="rounded-2xl border border-slate-200 bg-white p-5">
                    <span class="font-body text-xs text-slate-500">Booking Ruangan</span>
                    <p class="mt-2 font-sans text-xl font-extrabold text-[#1B3800]">Rp{{ number_format((int) $incomeSummary['booking'], 0, ',', '.') }}</p>
                </div>

                <div class="rounded-2xl border border-slate-200 bg-white p-5">
                    <span class="font-body text-xs text-slate-500">Pesanan Makanan Online</span>
                    <p class="mt-2 font-sans text-xl font-extrabold text-[#1B3800]">Rp{{ number_format((int) $incomeSummary['food_online'], 0, ',', '.') }}</p>
                </div>

                <div class="rounded-2xl border border-slate-200 bg-white p-5">
                    <span class="font-body text-xs text-slate-500">Pesanan Makanan Offline</span>
                    <p class="mt-2 font-sans text-xl font-extrabold text-[#1B3800]">Rp{{ number_format((int) $incomeSummary['food_offline'], 0, ',', '.') }}</p>
                </div>

                <div class="rounded-2xl bg-[#1B3800] p-5 text-white">
                    <span class="font-body text-xs text-slate-200">Total Pemasukan</span>
                    <p class="mt-2 font-sans text-xl font-extrabold text-[#94DD22]">Rp{{ number_format((int) $incomeSummary['total'], 0, ',', '.') }}</p>
                </div>
            </div>
        </div>

        {{-- Filter & Ekspor Toolbar --}}
        <div class="rounded-2xl border border-slate-200 bg-white p-3.5 flex flex-wrap lg:flex-nowrap items-center gap-2.5">
            <div class="relative flex-1 min-w-[200px]">
                <span class="absolute inset-y-0 left-3.5 flex items-center text-slate-400 pointer-events-none">
                    <iconify-icon icon="lucide:search" width="16" height="16" class="block"></iconify-icon>
                </span>
                <input x-model="search" type="search" placeholder="Cari kode transaksi, ruangan, atau pembeli..." class="w-full pl-9 pr-4 py-2 rounded-full bg-[#F4F6EE] text-xs focus:outline-none focus:ring-2 focus:ring-[#94DD22]">
            </div>

            <div class="flex items-center gap-2">
                <input x-model="dateStart" type="date" class="px-3.5 py-2 rounded-full bg-[#F4F6EE] text-xs text-[#333333]">
                <span class="text-xs text-slate-400">s/d</span>
                <input x-model="dateEnd" type="date" class="px-3.5 py-2 rounded-full bg-[#F4F6EE] text-xs text-[#333333]">
            </div>

            <div class="flex items-center gap-2 shrink-0">
                <button @click="exportCsv()" type="button" class="px-4 py-2 rounded-full bg-[#1B3800] hover:bg-[#274f02] text-white font-sans text-xs font-bold cursor-pointer">
                    Ekspor Excel
                </button>
                <button @click="window.print()" type="button" class="px-4 py-2 rounded-full border border-slate-200 hover:bg-[#F4F6EE] text-[#1B3800] font-sans text-xs font-bold cursor-pointer">
                    Ekspor PDF
                </button>
            </div>
        </div>

        {{-- Rincian Transaksi Pemasukan --}}
        <div class="space-y-3">
            <h2 class="font-sans text-base font-extrabold text-[#1B3800]">Rincian Transaksi Pemasukan</h2>

            <div class="rounded-2xl border border-slate-200 bg-white overflow-x-auto">
                <table class="w-full text-left border-collapse min-w-[680px]">
                    <thead>
                        <tr class="bg-[#F4F6EE] text-[#1B3800] font-sans text-xs font-bold">
                            <th class="py-3.5 px-5">Kode Transaksi</th>
                            <th class="py-3.5 px-4">Nama Ruangan</th>
                            <th class="py-3.5 px-4">Pembeli</th>
                            <th class="py-3.5 px-4">Metode Bayar</th>
                            <th class="py-3.5 px-4">Tanggal Pesanan</th>
                            <th class="py-3.5 px-5 text-right">Nominal</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 font-body text-xs">
                        <template x-for="row in filtered" :key="row.code">
                            <tr class="hover:bg-slate-50/70">
                                <td class="py-4 px-5 font-mono font-semibold text-slate-600" x-text="row.code"></td>
                                <td class="py-4 px-4 font-sans font-bold text-[#1B3800]" x-text="row.room"></td>
                                <td class="py-4 px-4 text-slate-600" x-text="row.buyer"></td>
                                <td class="py-4 px-4 font-mono text-[11px] font-semibold text-[#1B3800]" x-text="row.method"></td>
                                <td class="py-4 px-4 font-mono text-[11px] text-slate-600" x-text="row.date_label"></td>
                                <td class="py-4 px-5 text-right font-mono font-bold text-[#1B3800]" x-text="formatRupiah(row.amount)"></td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>

    </div>
@endsection