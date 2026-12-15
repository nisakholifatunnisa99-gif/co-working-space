@extends('layouts.owner')

@php
    $transactions = $transactions ?? [];
    $refunds = $refunds ?? [];
    $financialConfig = [
        'transactions' => $transactions,
        'refunds'      => $refunds,
    ];
@endphp

@section('title', 'Laporan Keuangan Owner — Pangrango Space')

@section('content')
    <script type="application/json" id="owner-financial-config">@json($financialConfig)</script>

    <div
        x-data="{
            dateStart: '',
            dateEnd: '',
            page: 1,
            perPage: 10,
            transactions: [],
            refunds: [],
            init() {
                const el = document.getElementById('owner-financial-config');
                if (el) {
                    const cfg = JSON.parse(el.textContent || '{}');
                    this.transactions = Array.isArray(cfg.transactions) ? cfg.transactions : [];
                    this.refunds = Array.isArray(cfg.refunds) ? cfg.refunds : [];
                }
            },
            formatRupiah(n) {
                return 'Rp' + new Intl.NumberFormat('id-ID').format(Number(n) || 0);
            },
            refundBadge(s) {
                if (s === 'Disetujui' || s === 'Berhasil') return 'bg-[#D7F59E] text-[#1B3800]';
                if (s === 'Ditolak' || s === 'Gagal') return 'bg-red-100 text-red-700';
                return 'bg-orange-100 text-orange-700';
            },
            get filteredTransactions() {
                return this.transactions.filter((t) =>
                    (!this.dateStart || t.date >= this.dateStart) &&
                    (!this.dateEnd || t.date <= this.dateEnd)
                );
            },
            get filteredRefunds() {
                return this.refunds.filter((r) =>
                    (!this.dateStart || r.date >= this.dateStart) &&
                    (!this.dateEnd || r.date <= this.dateEnd)
                );
            },
            get totalPages() {
                return Math.max(1, Math.ceil(this.filteredTransactions.length / this.perPage));
            },
            get paginatedTransactions() {
                const start = (this.page - 1) * this.perPage;
                return this.filteredTransactions.slice(start, start + this.perPage);
            },
            exportCsv() {
                const dq = String.fromCharCode(34);
                const rows = [
                    ['Jenis', 'Kode Transaksi', 'Nama Ruangan / Pesanan', 'Keterangan / Metode', 'Nominal', 'Status / Waktu'],
                    ...this.filteredTransactions.map((t) => ['Transaksi', t.code, t.room, t.method, t.amount, t.paid_at]),
                    ...this.filteredRefunds.map((r) => ['Refund', r.code, r.room, r.customer, r.amount, r.status])
                ];
                const blob = new Blob([rows.map((r) => r.map((c) => dq + String(c).split(dq).join(dq + dq) + dq).join(',')).join('\n')], { type: 'text/csv;charset=utf-8;' });
                const a = document.createElement('a');
                a.href = URL.createObjectURL(blob);
                a.download = 'laporan-keuangan-owner.csv';
                a.click();
            }
        }"
        class="space-y-6"
    >

        {{-- Header & Toolbar Rentang Tanggal + Ekspor --}}
        <div class="pb-5 border-b border-slate-200/80 space-y-4">
            <div>
                <h1 class="font-sans text-2xl sm:text-3xl font-extrabold text-[#1B3800] tracking-tight">Laporan Keuangan Owner</h1>
                <p class="mt-0.5 font-body text-xs text-slate-500">Rincian transaksi pembayaran dan rincian refund dari database berdasarkan rentang tanggal</p>
            </div>

            <div class="flex flex-col sm:flex-row sm:flex-wrap sm:items-center gap-2.5">
                <div class="grid grid-cols-[1fr_auto_1fr] sm:flex items-center gap-2 w-full sm:w-auto">
                    <input x-model="dateStart" @change="page = 1" type="date" aria-label="Tanggal Mulai" class="w-full sm:w-auto min-w-0 px-3 sm:px-3.5 py-2 rounded-full bg-[#F4F6EE] text-xs text-[#333333]">
                    <span class="font-body text-xs text-slate-400">s/d</span>
                    <input x-model="dateEnd" @change="page = 1" type="date" aria-label="Tanggal Akhir" class="w-full sm:w-auto min-w-0 px-3 sm:px-3.5 py-2 rounded-full bg-[#F4F6EE] text-xs text-[#333333]">
                </div>

                <div class="grid grid-cols-2 sm:flex items-center gap-2.5 w-full sm:w-auto">
                    <button
                        @click="exportCsv()"
                        type="button"
                        class="w-full sm:w-auto justify-center px-4 py-2.5 sm:py-2 rounded-full bg-[#1B3800] hover:bg-[#274f02] text-white font-sans text-xs font-bold inline-flex items-center gap-1.5 cursor-pointer"
                    >
                        <iconify-icon icon="lucide:file-spreadsheet" width="14" height="14" class="block"></iconify-icon>
                        <span>Ekspor Excel</span>
                    </button>

                    <button
                        @click="window.print()"
                        type="button"
                        class="w-full sm:w-auto justify-center px-4 py-2.5 sm:py-2 rounded-full border border-slate-200 bg-[#F4F6EE] hover:bg-[#D7F59E]/60 text-[#1B3800] font-sans text-xs font-bold inline-flex items-center gap-1.5 cursor-pointer"
                    >
                        <iconify-icon icon="lucide:file-text" width="14" height="14" class="block"></iconify-icon>
                        <span>Ekspor PDF</span>
                    </button>
                </div>
            </div>
        </div>

        {{-- Section 1: Rincian Transaksi --}}
        <section class="space-y-3">
            <h2 class="font-sans text-lg font-extrabold text-[#1B3800]">Rincian Transaksi</h2>

            <div class="rounded-2xl border border-slate-200 bg-white overflow-x-auto">
                <table class="w-full text-left border-collapse min-w-[680px]">
                    <thead>
                        <tr class="bg-[#F4F6EE] text-[#1B3800] font-sans text-xs font-bold">
                            <th class="py-3.5 px-6">Kode Transaksi</th>
                            <th class="py-3.5 px-4">Nama Ruangan / Pesanan</th>
                            <th class="py-3.5 px-4">Metode Bayar</th>
                            <th class="py-3.5 px-4">Waktu Bayar</th>
                            <th class="py-3.5 px-6">Nominal</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 font-body text-xs">
                        <template x-for="t in paginatedTransactions" :key="t.code">
                            <tr class="hover:bg-slate-50/70">
                                <td class="py-4 px-6 font-mono font-bold text-[#1B3800] whitespace-nowrap" x-text="t.code"></td>
                                <td class="py-4 px-4 font-sans font-bold text-[#1B3800]" x-text="t.room"></td>
                                <td class="py-4 px-4 font-sans font-semibold text-slate-600 whitespace-nowrap" x-text="t.method"></td>
                                <td class="py-4 px-4 font-mono text-[11px] text-slate-500 whitespace-nowrap" x-text="t.paid_at"></td>
                                <td class="py-4 px-6 font-mono font-bold text-[#1B3800] whitespace-nowrap" x-text="formatRupiah(t.amount)"></td>
                            </tr>
                        </template>

                        <tr x-cloak x-show="paginatedTransactions.length === 0">
                            <td colspan="5" class="py-8 px-6 text-center text-slate-400">
                                <span x-show="transactions.length === 0">Belum ada transaksi pembayaran di database.</span>
                                <span x-show="transactions.length > 0">Tidak ada transaksi pada rentang tanggal ini.</span>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>

        {{-- Section 2: Rincian Refund --}}
        <section class="space-y-3">
            <h2 class="font-sans text-lg font-extrabold text-[#1B3800]">Rincian Refund</h2>

            <div class="rounded-2xl border border-slate-200 bg-white overflow-x-auto">
                <table class="w-full text-left border-collapse min-w-[680px]">
                    <thead>
                        <tr class="bg-[#F4F6EE] text-[#1B3800] font-sans text-xs font-bold">
                            <th class="py-3.5 px-6">Kode Transaksi</th>
                            <th class="py-3.5 px-4">Nama Ruangan / Pesanan</th>
                            <th class="py-3.5 px-4">Nama Customer</th>
                            <th class="py-3.5 px-4">Nominal</th>
                            <th class="py-3.5 px-6">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 font-body text-xs">
                        <template x-for="r in filteredRefunds" :key="r.id">
                            <tr class="hover:bg-slate-50/70">
                                <td class="py-4 px-6 font-mono font-bold text-[#1B3800] whitespace-nowrap" x-text="r.code"></td>
                                <td class="py-4 px-4 font-sans font-bold text-[#1B3800]" x-text="r.room"></td>
                                <td class="py-4 px-4 text-slate-600" x-text="r.customer"></td>
                                <td class="py-4 px-4 font-mono font-bold text-red-600 whitespace-nowrap" x-text="formatRupiah(r.amount)"></td>
                                <td class="py-4 px-6 whitespace-nowrap">
                                    <span
                                        :class="refundBadge(r.status)"
                                        class="px-3 py-1 rounded-full text-[11px] font-bold"
                                        x-text="r.status"
                                    ></span>
                                </td>
                            </tr>
                        </template>

                        <tr x-cloak x-show="filteredRefunds.length === 0">
                            <td colspan="5" class="py-8 px-6 text-center text-slate-400">
                                <span x-show="refunds.length === 0">Belum ada data refund di database.</span>
                                <span x-show="refunds.length > 0">Tidak ada data refund pada rentang tanggal ini.</span>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>

        {{-- Pagination --}}
        <div class="flex items-center justify-between text-xs text-slate-500">
            <span x-text="`Menampilkan halaman ${page} dari ${totalPages} (${filteredTransactions.length} transaksi)`"></span>
            <div class="flex items-center gap-1.5">
                <button @click="if (page > 1) page--" :disabled="page === 1" type="button" class="px-3.5 py-1.5 rounded-full border border-slate-200 text-[#1B3800] font-semibold disabled:opacity-40 cursor-pointer">Sebelumnya</button>
                <template x-for="p in totalPages" :key="p">
                    <button @click="page = p" :class="page === p ? 'bg-[#1B3800] text-white border-[#1B3800]' : 'bg-white text-[#1B3800] border-slate-200'" type="button" class="w-8 h-8 rounded-full border font-bold cursor-pointer" x-text="p"></button>
                </template>
                <button @click="if (page < totalPages) page++" :disabled="page === totalPages" type="button" class="px-3.5 py-1.5 rounded-full border border-slate-200 text-[#1B3800] font-semibold disabled:opacity-40 cursor-pointer">Berikutnya</button>
            </div>
        </div>
    </div>
@endsection
