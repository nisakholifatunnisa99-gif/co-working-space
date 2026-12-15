@extends('layouts.finance')

@php
    $transactions = $transactions ?? [];
    $transactionsConfig = [
        'transactions' => $transactions,
    ];
@endphp

@section('title', 'Riwayat Transaksi Finance — Pangrango Space')

@section('content')
    <script type="application/json" id="finance-transactions-config">@json($transactionsConfig)</script>

    <div
        x-data="{
            dateStart: '',
            dateEnd: '',
            search: '',
            page: 1,
            perPage: 10,
            transactions: [],
            init() {
                const el = document.getElementById('finance-transactions-config');
                if (el) {
                    const cfg = JSON.parse(el.textContent || '{}');
                    this.transactions = Array.isArray(cfg.transactions) ? cfg.transactions : [];
                }
            },
            formatRupiah(n) { return 'Rp' + new Intl.NumberFormat('id-ID').format(Number(n) || 0); },
            statusBadge(s) {
                if (s === 'Booked' || s === 'Check-in' || s === 'Selesai') return 'bg-[#D7F59E] text-[#1B3800]';
                if (s === 'Menunggu Bayar') return 'bg-amber-100 text-amber-800';
                return 'bg-red-100 text-red-700';
            },
            get dateRangeError() {
                if (this.dateStart && this.dateEnd && this.dateEnd < this.dateStart) {
                    return 'Tanggal akhir tidak boleh lebih awal dari tanggal mulai.';
                }
                return '';
            },
            get filtered() {
                if (this.dateRangeError !== '') return [];
                const q = this.search.trim().toLowerCase();
                return this.transactions.filter((t) =>
                    (!q || `${t.code} ${t.customer} ${t.room} ${t.method} ${t.status}`.toLowerCase().includes(q)) &&
                    (!this.dateStart || t.date >= this.dateStart) &&
                    (!this.dateEnd || t.date <= this.dateEnd)
                );
            },
            get totalPages() { return Math.max(1, Math.ceil(this.filtered.length / this.perPage)); },
            get paginated() {
                const s = (this.page - 1) * this.perPage;
                return this.filtered.slice(s, s + this.perPage);
            },
            exportCsv() {
                const dq = String.fromCharCode(34);
                const rows = [['Kode Transaksi', 'Nama Pelanggan', 'Nama Ruangan / Pesanan', 'Metode Bayaran', 'Total Bayar', 'Status'], ...this.filtered.map((t) => [t.code, t.customer, t.room, t.method, t.total, t.status])];
                const blob = new Blob([rows.map((r) => r.map((c) => dq + String(c).split(dq).join(dq + dq) + dq).join(',')).join('\n')], { type: 'text/csv;charset=utf-8;' });
                const a = document.createElement('a');
                a.href = URL.createObjectURL(blob);
                a.download = 'riwayat-transaksi-finance.csv';
                a.click();
            }
        }"
        class="space-y-6"
    >
        {{-- Header & Tombol Ekspor --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-slate-200">
            <div>
                <h1 class="font-sans text-2xl sm:text-3xl font-extrabold text-[#1B3800] tracking-tight">Riwayat Transaksi Finance</h1>
                <p class="mt-0.5 font-body text-xs sm:text-sm text-slate-600">Daftar seluruh transaksi pembayaran ruangan &amp; menu pelanggan dari database</p>
            </div>

            <div class="grid grid-cols-2 sm:flex items-center gap-2 w-full sm:w-auto shrink-0">
                <button @click="exportCsv()" type="button" class="w-full sm:w-auto justify-center px-4 py-2.5 sm:py-2 rounded-full border border-slate-200 hover:bg-[#F4F6EE] text-[#1B3800] font-sans text-xs font-bold inline-flex items-center gap-1.5 cursor-pointer">
                    <iconify-icon icon="lucide:file-spreadsheet" width="14" height="14" class="block"></iconify-icon>
                    <span>Ekspor Excel</span>
                </button>
                <button @click="window.print()" type="button" class="w-full sm:w-auto justify-center px-4 py-2.5 sm:py-2 rounded-full bg-[#1B3800] hover:bg-[#274f02] text-white font-sans text-xs font-bold inline-flex items-center gap-1.5 cursor-pointer">
                    <iconify-icon icon="lucide:file-text" width="14" height="14" class="block"></iconify-icon>
                    <span>Ekspor PDF</span>
                </button>
            </div>
        </div>

        {{-- Filter Card --}}
        <div class="rounded-2xl border border-slate-200 bg-white p-4 grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
            <div class="sm:col-span-3">
                <label class="block text-[11px] font-bold text-[#1B3800] mb-1">Tanggal Mulai</label>
                <input x-model="dateStart" :max="dateEnd || ''" @change="page = 1" type="date" class="w-full px-3.5 py-2 rounded-full bg-[#F4F6EE] text-xs text-[#333333]">
            </div>
            <div class="sm:col-span-3">
                <label class="block text-[11px] font-bold text-[#1B3800] mb-1">Tanggal Akhir</label>
                <input x-model="dateEnd" :min="dateStart || ''" @change="page = 1" type="date" class="w-full px-3.5 py-2 rounded-full bg-[#F4F6EE] text-xs text-[#333333]">
            </div>
            <div class="sm:col-span-6">
                <label class="block text-[11px] font-bold text-[#1B3800] mb-1">Cari Transaksi</label>
                <input x-model="search" @input="page = 1" type="search" placeholder="Cari kode transaksi, pelanggan, metode, atau ruangan..." class="w-full px-4 py-2 rounded-full bg-[#F4F6EE] text-xs text-[#333333] focus:outline-none focus:ring-2 focus:ring-[#94DD22]">
            </div>
        </div>

        <div x-cloak x-show="dateRangeError !== ''" class="rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-xs font-semibold text-red-700" x-text="dateRangeError"></div>

        {{-- Tabel Transaksi --}}
        <div class="rounded-2xl border border-slate-200 bg-white overflow-x-auto">
            <table class="w-full text-left border-collapse min-w-[700px]">
                <thead>
                    <tr class="bg-[#F4F6EE] text-[#1B3800] font-sans text-xs font-bold">
                        <th class="py-3.5 px-5">Kode Transaksi</th>
                        <th class="py-3.5 px-4">Nama Pelanggan</th>
                        <th class="py-3.5 px-4">Nama Ruangan / Pesanan</th>
                        <th class="py-3.5 px-4">Metode Bayaran</th>
                        <th class="py-3.5 px-4">Total Bayar</th>
                        <th class="py-3.5 px-5">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 font-body text-xs">
                    <template x-for="t in paginated" :key="t.code">
                        <tr class="hover:bg-slate-50/70">
                            <td class="py-4 px-5 font-mono font-semibold text-slate-600 whitespace-nowrap" x-text="t.code"></td>
                            <td class="py-4 px-4 font-sans font-bold text-[#1B3800]" x-text="t.customer"></td>
                            <td class="py-4 px-4 text-[#1B3800]" x-text="t.room"></td>
                            <td class="py-4 px-4 font-mono text-[11px] font-semibold text-slate-600 whitespace-nowrap" x-text="t.method"></td>
                            <td class="py-4 px-4 font-mono font-bold text-[#1B3800] whitespace-nowrap" x-text="formatRupiah(t.total)"></td>
                            <td class="py-4 px-5 whitespace-nowrap">
                                <span :class="statusBadge(t.status)" class="px-3 py-1 rounded-full text-[11px] font-bold" x-text="t.status"></span>
                            </td>
                        </tr>
                    </template>
                    <tr x-cloak x-show="filtered.length === 0">
                        <td colspan="6" class="py-10 px-5 text-center text-slate-500">
                            <span x-show="transactions.length === 0">Belum ada riwayat transaksi di database.</span>
                            <span x-show="transactions.length > 0">Tidak ada transaksi yang cocok dengan filter pencarian.</span>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        <div class="flex items-center justify-between text-xs text-slate-500">
            <span x-text="`Menampilkan halaman ${page} dari ${totalPages} (${filtered.length} transaksi)`"></span>
            <div class="flex items-center gap-1.5">
                <button @click="if (page > 1) page--" :disabled="page === 1" class="px-3.5 py-1.5 rounded-full border border-slate-200 text-[#1B3800] font-semibold disabled:opacity-40 cursor-pointer">Sebelumnya</button>
                <template x-for="p in totalPages" :key="p">
                    <button @click="page = p" :class="page === p ? 'bg-[#1B3800] text-white border-[#1B3800]' : 'bg-white text-[#1B3800] border-slate-200'" class="w-8 h-8 rounded-full border font-bold cursor-pointer" x-text="p"></button>
                </template>
                <button @click="if (page < totalPages) page++" :disabled="page === totalPages" class="px-3.5 py-1.5 rounded-full border border-slate-200 text-[#1B3800] font-semibold disabled:opacity-40 cursor-pointer">Berikutnya</button>
            </div>
        </div>
    </div>
@endsection
