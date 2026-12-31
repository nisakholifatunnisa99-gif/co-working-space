@extends(app(\App\Services\RolePermissionService::class)->layoutForUser(auth()->user(), 'layouts.kasir'))

@php
    $summary = $summary ?? [
        'total_shift_transactions' => 0,
        'fnb_revenue'              => 0,
        'room_revenue'             => 0,
        'combined_revenue'         => 0,
        'qris_count'               => 0,
        'tunai_count'              => 0,
    ];

    $transactions = $transactions ?? [];
    $statusOptions = \App\Support\TransactionStatus::filterOptions();
@endphp

@section('title', 'Riwayat Transaksi Kasir — Pangrango Space')

@section('content')
    <script type="application/json" id="kasir-transactions-data">@json($transactions)</script>

    <div
        x-data="{
            search: '',
            statusFilter: 'semua',
            viewMode: 'table',
            page: 1,
            perPage: 10,
            transactions: [],
            init() {
                const el = document.getElementById('kasir-transactions-data');
                if (el) {
                    const parsed = JSON.parse(el.textContent || '[]');
                    this.transactions = Array.isArray(parsed) ? parsed : [];
                }
            },
            formatRupiah(n) {
                return 'Rp ' + new Intl.NumberFormat('id-ID').format(Number(n) || 0);
            },
            statusClass(status, statusKey = '') {
                const key = statusKey || '';
                if (key === 'menunggu_pembayaran' || status === 'Menunggu Pembayaran') {
                    return 'bg-amber-100 text-amber-800';
                }
                if (key === 'disiapkan' || status === 'Disiapkan') {
                    return 'bg-orange-100 text-orange-700';
                }
                if (key === 'booked' || status === 'Booked') {
                    return 'bg-[#94DD22]/40 text-[#1B3800]';
                }
                if (key === 'check_in' || status === 'Check-in') {
                    return 'bg-emerald-100 text-emerald-800';
                }
                if (['no_show', 'dibatalkan'].includes(key) || ['Selesai (No Show)', 'Dibatalkan'].includes(status)) {
                    return 'bg-red-100 text-red-700';
                }
                if (key === 'kedaluwarsa' || status === 'Kedaluwarsa') {
                    return 'bg-slate-200/80 text-slate-600';
                }
                return 'bg-[#D7F59E] text-[#1B3800]';
            },
            matchesStatus(t) {
                if (this.statusFilter === 'semua' || this.statusFilter === 'all') return true;
                if (this.statusFilter === 'selesai') return Boolean(t.is_completed);
                return t.status_key === this.statusFilter || t.status === this.statusFilter;
            },
            get filtered() {
                const q = this.search.trim().toLowerCase();
                return this.transactions.filter((t) =>
                    this.matchesStatus(t) &&
                    (!q || `${t.order_number || ''} ${t.code} ${t.customer} ${t.location} ${t.items} ${t.method} ${t.status}`.toLowerCase().includes(q))
                );
            },
            get totalPages() {
                return Math.max(1, Math.ceil(this.filtered.length / this.perPage));
            },
            get paginated() {
                const safePage = Math.min(this.page, this.totalPages);
                const start = (safePage - 1) * this.perPage;
                return this.filtered.slice(start, start + this.perPage);
            }
        }"
        class="space-y-6"
    >

        {{-- Header --}}
        <div class="pb-4 border-b border-slate-200/80">
            <div class="flex items-center gap-2.5 flex-wrap">
                <h1 class="font-sans text-2xl sm:text-3xl font-extrabold text-[#1B3800] tracking-tight">Riwayat Transaksi Kasir</h1>
                <span class="px-3 py-1 rounded-full bg-[#D7F59E] text-[#1B3800] font-sans text-[11px] font-bold">
                    {{ $shiftLabel ?? 'Shift Aktif' }} &middot; {{ $selectedDateLabel ?? now('Asia/Jakarta')->translatedFormat('d M Y') }}
                </span>
            </div>
            <p class="mt-0.5 font-body text-xs text-slate-500">Daftar transaksi kasir terpisah per shift (WIB) untuk memantau pemasukan Shift Pagi, Shift Sore, atau seluruh hari</p>
        </div>

        {{-- Filter Tanggal & Shift --}}
        <form method="GET" action="{{ route('kasir.transactions') }}" class="rounded-2xl border border-slate-200 bg-white p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="grid grid-cols-3 sm:flex sm:flex-wrap items-center gap-2 w-full sm:w-auto">
                @foreach (['pagi' => 'Shift Pagi', 'sore' => 'Shift Sore', 'semua' => 'Semua Shift'] as $shiftKey => $label)
                    <button
                        type="submit"
                        name="shift"
                        value="{{ $shiftKey }}"
                        class="px-2.5 sm:px-4 py-2 rounded-full text-[11px] sm:text-xs font-sans font-bold text-center whitespace-nowrap border transition-all active:scale-95 cursor-pointer {{ ($selectedShift ?? 'semua') === $shiftKey ? 'bg-[#1B3800] text-white border-[#1B3800]' : 'bg-[#F4F6EE] text-[#1B3800] border-slate-200 hover:border-[#94DD22]' }}"
                    >
                        {{ $label }}
                    </button>
                @endforeach
            </div>

            <div class="flex items-center gap-2">
                <label for="kasir-shift-date" class="font-sans text-[11px] font-bold text-[#1B3800] whitespace-nowrap">Tanggal:</label>
                <input
                    id="kasir-shift-date"
                    type="date"
                    name="tanggal"
                    value="{{ $selectedDate ?? now('Asia/Jakarta')->toDateString() }}"
                    onchange="if (!this.form.querySelector('input[name=shift][type=hidden]')) { const h = document.createElement('input'); h.type = 'hidden'; h.name = 'shift'; h.value = '{{ $selectedShift ?? 'semua' }}'; this.form.appendChild(h); } this.form.submit()"
                    class="px-3.5 py-2 rounded-full bg-[#F4F6EE] border border-slate-200 text-xs font-semibold text-[#1B3800] focus:outline-none focus:ring-2 focus:ring-[#94DD22]"
                >
            </div>
        </form>

        {{-- 5 Kartu Ringkasan --}}
        <div class="grid grid-cols-2 lg:grid-cols-3 xl:grid-cols-5 gap-3 sm:gap-4">
            <div class="rounded-2xl border border-slate-200 bg-white p-4 sm:p-5">
                <span class="font-body text-xs text-slate-500">Total Transaksi Tercatat</span>
                <p class="mt-2 font-sans text-lg sm:text-xl font-extrabold text-[#1B3800]">
                    {{ number_format((int) $summary['total_shift_transactions'], 0, ',', '.') }} Transaksi
                </p>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-4 sm:p-5">
                <span class="font-body text-xs text-slate-500">Omzet Menu F&amp;B</span>
                <p class="mt-2 font-sans text-lg sm:text-xl font-extrabold text-[#1B3800]">
                    Rp{{ number_format((int) $summary['fnb_revenue'], 0, ',', '.') }}
                </p>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-4 sm:p-5">
                <span class="font-body text-xs text-slate-500">Omzet Ruangan</span>
                <p class="mt-2 font-sans text-lg sm:text-xl font-extrabold text-[#1B3800]">
                    Rp{{ number_format((int) ($summary['room_revenue'] ?? 0), 0, ',', '.') }}
                </p>
            </div>

            <div class="rounded-2xl border border-[#C3E69A] bg-[#F4F6EE]/80 p-4 sm:p-5">
                <span class="font-body text-xs font-semibold text-[#1B3800]">Omzet Ruangan + Menu</span>
                <p class="mt-2 font-sans text-lg sm:text-xl font-extrabold text-[#1B3800]">
                    Rp{{ number_format((int) ($summary['combined_revenue'] ?? ($summary['fnb_revenue'] + ($summary['room_revenue'] ?? 0))), 0, ',', '.') }}
                </p>
            </div>

            <div class="col-span-2 lg:col-span-2 xl:col-span-1 rounded-2xl border border-slate-200 bg-white p-4 sm:p-5">
                <span class="font-body text-xs text-slate-500">QRIS &amp; Tunai</span>
                <p class="mt-2 font-sans text-lg sm:text-xl font-extrabold text-[#1B3800]">
                    {{ number_format((int) $summary['qris_count'], 0, ',', '.') }} QRIS &middot; {{ number_format((int) $summary['tunai_count'], 0, ',', '.') }} Tunai
                </p>
            </div>
        </div>

        {{-- Filter Status & Search Bar di Atas Tabel --}}
        <div class="rounded-2xl border border-slate-200 bg-white p-3.5 grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
            <div class="sm:col-span-5">
                <label for="kasir-trx-status-filter" class="block font-sans text-[11px] font-bold text-[#1B3800] mb-1">Status</label>
                <div class="relative">
                    <select
                        id="kasir-trx-status-filter"
                        x-model="statusFilter"
                        @change="page = 1"
                        class="w-full appearance-none pl-4 pr-9 py-2 rounded-full bg-[#F4F6EE] text-xs font-semibold text-[#1B3800] focus:outline-none focus:ring-2 focus:ring-[#94DD22] cursor-pointer"
                    >
                        @foreach ($statusOptions as $opt)
                            <option value="{{ $opt['value'] }}">{{ $opt['label'] }}</option>
                        @endforeach
                    </select>
                    <span class="absolute right-3 top-1/2 -translate-y-1/2 text-[#1B3800] pointer-events-none">
                        <iconify-icon icon="lucide:chevron-down" width="14" height="14" class="block"></iconify-icon>
                    </span>
                </div>
            </div>

            <div class="sm:col-span-5">
                <label for="kasir-trx-search" class="block font-sans text-[11px] font-bold text-[#1B3800] mb-1">Cari Transaksi</label>
                <div class="relative">
                    <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none">
                        <iconify-icon icon="lucide:search" width="16" height="16" class="block"></iconify-icon>
                    </span>
                    <input
                        id="kasir-trx-search"
                        x-model="search"
                        @input="page = 1"
                        type="search"
                        placeholder="Cari nomor pesanan, pelanggan, meja, atau detail pesanan..."
                        class="w-full pl-9 pr-4 py-2 rounded-full bg-[#F4F6EE] text-xs text-[#333333] placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-[#94DD22]"
                    >
                </div>
            </div>

            <div class="sm:col-span-2 flex justify-end">
                @include('partials.view-mode-toggle', ['model' => 'viewMode', 'label' => 'Tampilan riwayat transaksi'])
            </div>
        </div>

        {{-- Tabel Riwayat Transaksi --}}
        <div x-show="viewMode === 'table'" class="rounded-2xl border border-slate-200 bg-white overflow-x-auto">
            <table class="w-full text-left border-collapse min-w-[740px]">
                <thead>
                    <tr class="bg-[#F4F6EE] text-[#1B3800] font-sans text-xs font-bold">
                        <th class="py-3.5 px-5">Nomor Pesanan &amp; Waktu</th>
                        <th class="py-3.5 px-4">Pelanggan / Meja</th>
                        <th class="py-3.5 px-4">Detail Pesanan</th>
                        <th class="py-3.5 px-4">Metode</th>
                        <th class="py-3.5 px-4">Total</th>
                        <th class="py-3.5 px-4">Status</th>
                        <th class="py-3.5 px-5 text-right">Struk</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 font-body text-xs">
                    <template x-for="row in paginated" :key="row.id ?? row.code">
                        <tr class="hover:bg-slate-50/70">
                            <td class="py-4 px-5">
                                <p class="font-mono font-extrabold text-sm text-[#1B3800]" x-text="row.order_number || '-'"></p>
                                <p class="font-mono text-[11px] text-slate-500 mt-0.5" x-text="row.code"></p>
                                <p class="text-[11px] text-slate-400 mt-0.5" x-text="row.time"></p>
                            </td>
                            <td class="py-4 px-4">
                                <p class="font-sans font-bold text-[#1B3800]" x-text="row.customer"></p>
                                <p class="text-[11px] text-slate-500 mt-0.5" x-text="row.location"></p>
                            </td>
                            <td class="py-4 px-4 text-[#1B3800] max-w-xs" x-text="row.items"></td>
                            <td class="py-4 px-4 font-sans font-bold text-[#1B3800]" x-text="row.method"></td>
                            <td class="py-4 px-4 font-mono font-bold text-[#1B3800]" x-text="formatRupiah(row.total)"></td>
                            <td class="py-4 px-4">
                                <span
                                    :class="row.badge_class || statusClass(row.status, row.status_key)"
                                    class="px-3 py-1 rounded-full text-[11px] font-bold whitespace-nowrap"
                                    x-text="row.status"
                                ></span>
                            </td>
                            <td class="py-4 px-5 text-right">
                                <a
                                    :href="row.receipt_url"
                                    class="inline-flex items-center gap-1 px-3 py-1 rounded-full border border-slate-200 hover:bg-[#D7F59E] text-[#1B3800] font-sans text-[11px] font-bold whitespace-nowrap transition-colors"
                                >
                                    <iconify-icon icon="lucide:receipt" width="12" height="12" class="block"></iconify-icon>
                                    <span>Struk</span>
                                </a>
                            </td>
                        </tr>
                    </template>

                    <tr x-cloak x-show="paginated.length === 0">
                        <td colspan="7" class="py-10 px-5 text-center text-slate-400">
                            Belum ada transaksi yang cocok dengan pencarian Anda.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        {{-- Mode Kartu Grid --}}
        <div x-cloak x-show="viewMode === 'grid'" class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
            <template x-for="row in paginated" :key="`card-${row.id ?? row.code}`">
                <article class="rounded-2xl border border-slate-200 bg-white p-4 sm:p-5 flex flex-col justify-between gap-3.5 hover:border-[#C3E69A] transition-colors shadow-2xs">
                    <div class="space-y-2">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <p class="font-mono text-sm font-extrabold text-[#1B3800]" x-text="row.order_number || '-'"></p>
                                <p class="font-mono text-[11px] font-semibold text-slate-500" x-text="row.code"></p>
                                <p class="text-[11px] text-slate-400 mt-0.5" x-text="row.time"></p>
                            </div>
                            <span
                                :class="row.badge_class || statusClass(row.status, row.status_key)"
                                class="px-3 py-1 rounded-full text-[11px] font-bold whitespace-nowrap shrink-0"
                                x-text="row.status"
                            ></span>
                        </div>
                        <div>
                            <p class="font-sans text-sm font-extrabold text-[#1B3800]" x-text="row.customer"></p>
                            <p class="text-[11px] text-slate-500" x-text="row.location"></p>
                        </div>
                        <p class="rounded-xl bg-[#F4F6EE]/80 px-3 py-2 font-body text-xs text-[#1B3800] leading-relaxed" x-text="row.items"></p>
                    </div>
                    <div class="pt-3 border-t border-slate-100 flex items-center justify-between gap-2">
                        <div>
                            <span class="block text-[10px] font-semibold uppercase tracking-wide text-slate-400" x-text="row.method"></span>
                            <span class="font-mono text-sm font-extrabold text-[#1B3800]" x-text="formatRupiah(row.total)"></span>
                        </div>
                        <a
                            :href="row.receipt_url"
                            class="inline-flex items-center gap-1 px-3.5 py-1.5 rounded-full border border-slate-200 hover:bg-[#D7F59E] text-[#1B3800] font-sans text-xs font-bold whitespace-nowrap transition-all active:scale-95"
                        >
                            <iconify-icon icon="lucide:receipt" width="13" height="13" class="block"></iconify-icon>
                            <span>Struk</span>
                        </a>
                    </div>
                </article>
            </template>

            <div x-cloak x-show="paginated.length === 0" class="md:col-span-2 xl:col-span-3 rounded-2xl border border-dashed border-slate-200 bg-white py-10 px-5 text-center text-xs text-slate-400">
                Belum ada transaksi yang cocok dengan pencarian Anda.
            </div>
        </div>

        {{-- Pagination --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs text-slate-500">
            <span x-text="`Menampilkan halaman ${Math.min(page, totalPages)} dari ${totalPages} (${filtered.length} transaksi)`"></span>
            <div class="flex flex-wrap items-center gap-1.5">
                <button @click="if (page > 1) page--" :disabled="page <= 1" type="button" class="h-8 px-3.5 rounded-full border border-slate-200 text-[#1B3800] font-semibold disabled:opacity-40 cursor-pointer">Sebelumnya</button>
                <template x-for="p in totalPages" :key="p">
                    <button @click="page = p" :class="Math.min(page, totalPages) === p ? 'bg-[#1B3800] text-white border-[#1B3800]' : 'bg-white text-[#1B3800] border-slate-200'" type="button" class="w-8 h-8 aspect-square shrink-0 rounded-full border font-bold inline-flex items-center justify-center cursor-pointer" x-text="p"></button>
                </template>
                <button @click="if (page < totalPages) page++" :disabled="page >= totalPages" type="button" class="h-8 px-3.5 rounded-full border border-slate-200 text-[#1B3800] font-semibold disabled:opacity-40 cursor-pointer">Berikutnya</button>
            </div>
        </div>
    </div>
@endsection
