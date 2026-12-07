@extends('layouts.kasir')

@php
    $summary = $summary ?? [
        'total_shift_transactions' => 38,
        'fnb_revenue'              => 4280000,
        'qris_count'               => 29,
        'tunai_count'              => 9,
    ];

    $transactions = $transactions ?? [
        [
            'code'     => 'TRX-9045',
            'time'     => '11:18 WIB',
            'customer' => 'Dina Aulia',
            'location' => 'Corner #3 (Member)',
            'items'    => '2x Kopi Susu Gula Aren, 1x Butter Croissant',
            'method'   => 'QRIS',
            'total'    => 92000,
            'status'   => 'Disiapkan',
        ],
        [
            'code'     => 'TRX-9044',
            'time'     => '10:52 WIB',
            'customer' => 'Raka Pratama',
            'location' => 'Room Saga · 6 tamu',
            'items'    => '6x Paket Coffee Break + Truffle Fries',
            'method'   => 'Transfer · Poin',
            'total'    => 240000,
            'status'   => 'Telah disajikan',
        ],
        [
            'code'     => 'TRX-9043',
            'time'     => '10:20 WIB',
            'customer' => 'Walk-in Tamu',
            'location' => 'Takeaway Bar',
            'items'    => '1x Pangrango Pour Over, 1x Matcha Oat Latte',
            'method'   => 'Tunai',
            'total'    => 78000,
            'status'   => 'Telah disajikan',
        ],
        [
            'code'     => 'TRX-9042',
            'time'     => '09:45 WIB',
            'customer' => 'Sinta Maharani',
            'location' => 'Corner #2 (Member)',
            'items'    => '1x Chicken Katsu Bowl, 1x Es Americano',
            'method'   => 'QRIS',
            'total'    => 74000,
            'status'   => 'Telah disajikan',
        ],
    ];
@endphp

@section('title', 'Riwayat Transaksi Kasir — Pangrango Space')

@section('content')
    <div x-data="kasirTransactions()" class="space-y-6">

        {{-- Header & Pencarian --}}
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 pb-4 border-b border-slate-200/80">
            <div>
                <div class="flex items-center gap-2.5 flex-wrap">
                    <h1 class="font-sans text-2xl sm:text-3xl font-extrabold text-[#1B3800] tracking-tight">Riwayat Transaksi Kasir</h1>
                    <span class="px-3 py-1 rounded-full bg-[#D7F59E] text-[#1B3800] font-sans text-[11px] font-bold">
                        Shift Aktif
                    </span>
                </div>
                <p class="mt-0.5 font-body text-xs text-slate-500">Daftar seluruh transaksi menu F&amp;B dan pembayaran walk-in pada shift hari ini</p>
            </div>

            <div class="relative w-full md:w-72">
                <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none">
                    <iconify-icon icon="lucide:search" width="16" height="16" class="block"></iconify-icon>
                </span>
                <input
                    x-model="search"
                    @input="page = 1"
                    type="search"
                    placeholder="Cari kode TRX / pelanggan..."
                    class="w-full pl-9 pr-4 py-2 rounded-full bg-[#F4F6EE] text-xs text-[#333333] placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-[#94DD22]"
                >
            </div>
        </div>

        {{-- 3 Kartu Ringkasan --}}
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="rounded-2xl border border-slate-200 bg-white p-5">
                <span class="font-body text-xs text-slate-500">Total Transaksi Shift</span>
                <p class="mt-2 font-sans text-xl sm:text-2xl font-extrabold text-[#1B3800]">
                    {{ $summary['total_shift_transactions'] }} Transaksi
                </p>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-5">
                <span class="font-body text-xs text-slate-500">Omzet Menu F&amp;B</span>
                <p class="mt-2 font-sans text-xl sm:text-2xl font-extrabold text-[#1B3800]">
                    Rp{{ number_format((int) $summary['fnb_revenue'], 0, ',', '.') }}
                </p>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-5">
                <span class="font-body text-xs text-slate-500">QRIS &amp; Tunai</span>
                <p class="mt-2 font-sans text-xl sm:text-2xl font-extrabold text-[#1B3800]">
                    {{ $summary['qris_count'] }} QRIS &middot; {{ $summary['tunai_count'] }} Tunai
                </p>
            </div>
        </div>

        {{-- Tabel Riwayat Transaksi --}}
        <div class="rounded-2xl border border-slate-200 bg-white overflow-x-auto">
            <table class="w-full text-left border-collapse min-w-[740px]">
                <thead>
                    <tr class="bg-[#F4F6EE] text-[#1B3800] font-sans text-xs font-bold">
                        <th class="py-3.5 px-5">Kode &amp; Waktu</th>
                        <th class="py-3.5 px-4">Pelanggan / Meja</th>
                        <th class="py-3.5 px-4">Detail Pesanan</th>
                        <th class="py-3.5 px-4">Metode</th>
                        <th class="py-3.5 px-4">Total</th>
                        <th class="py-3.5 px-5">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 font-body text-xs">
                    <template x-for="row in paginated" :key="row.code">
                        <tr class="hover:bg-slate-50/70">
                            <td class="py-4 px-5">
                                <p class="font-mono font-bold text-[#1B3800]" x-text="row.code"></p>
                                <p class="text-[11px] text-slate-400 mt-0.5" x-text="row.time"></p>
                            </td>
                            <td class="py-4 px-4">
                                <p class="font-sans font-bold text-[#1B3800]" x-text="row.customer"></p>
                                <p class="text-[11px] text-slate-500 mt-0.5" x-text="row.location"></p>
                            </td>
                            <td class="py-4 px-4 text-[#1B3800] max-w-xs" x-text="row.items"></td>
                            <td class="py-4 px-4 font-sans font-bold text-[#1B3800]" x-text="row.method"></td>
                            <td class="py-4 px-4 font-mono font-bold text-[#1B3800]" x-text="formatRupiah(row.total)"></td>
                            <td class="py-4 px-5">
                                <span
                                    :class="row.status === 'Disiapkan' ? 'bg-orange-100 text-orange-700' : 'bg-[#D7F59E] text-[#1B3800]'"
                                    class="px-3 py-1 rounded-full text-[11px] font-bold whitespace-nowrap"
                                    x-text="row.status"
                                ></span>
                            </td>
                        </tr>
                    </template>

                    <tr x-cloak x-show="paginated.length === 0">
                        <td colspan="6" class="py-10 px-5 text-center text-slate-400">
                            Tidak ada transaksi yang cocok dengan pencarian Anda.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        <div class="flex items-center justify-between text-xs text-slate-500">
            <span x-text="`Menampilkan halaman ${page} dari ${totalPages}`"></span>
            <div class="flex items-center gap-1.5">
                <button @click="if (page > 1) page--" :disabled="page === 1" type="button" class="px-3.5 py-1.5 rounded-full border border-slate-200 text-[#1B3800] font-semibold disabled:opacity-40 cursor-pointer">Sebelumnya</button>
                <template x-for="p in totalPages" :key="p">
                    <button @click="page = p" :class="page === p ? 'bg-[#1B3800] text-white border-[#1B3800]' : 'bg-white text-[#1B3800] border-slate-200'" type="button" class="w-8 h-8 rounded-full border font-bold cursor-pointer" x-text="p"></button>
                </template>
                <button @click="if (page < totalPages) page++" :disabled="page === totalPages" type="button" class="px-3.5 py-1.5 rounded-full border border-slate-200 text-[#1B3800] font-semibold disabled:opacity-40 cursor-pointer">Berikutnya</button>
            </div>
        </div>
    </div>

    <script>
        function kasirTransactions() {
            return {
                search: '',
                page: 1,
                perPage: 10,
                transactions: @js($transactions),
                formatRupiah(n) {
                    return 'Rp' + new Intl.NumberFormat('id-ID').format(Number(n) || 0);
                },
                get filtered() {
                    const q = this.search.trim().toLowerCase();
                    return this.transactions.filter((t) =>
                        !q || `${t.code} ${t.customer} ${t.location} ${t.items} ${t.method}`.toLowerCase().includes(q)
                    );
                },
                get totalPages() {
                    return Math.max(1, Math.ceil(this.filtered.length / this.perPage));
                },
                get paginated() {
                    const start = (this.page - 1) * this.perPage;
                    return this.filtered.slice(start, start + this.perPage);
                },
            };
        }
    </script>
@endsection
