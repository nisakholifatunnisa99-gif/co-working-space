@extends(app(\App\Services\RolePermissionService::class)->layoutForUser(auth()->user(), 'layouts.admin'))

@php
    $summary = $summary ?? [
        'total_transactions' => 0,
        'fnb_revenue'        => 0,
        'room_revenue'       => 0,
        'combined_revenue'   => 0,
        'qris_count'         => 0,
        'tunai_count'        => 0,
    ];
    $orders = $orders ?? [];
    $statusOptions = \App\Support\TransactionStatus::filterOptions();
    $ordersConfig = [
        'orders' => $orders,
    ];
@endphp

@section('title', 'Riwayat Transaksi — Admin Pangrango Space')

@section('content')
    <script type="application/json" id="admin-orders-config">@json($ordersConfig)</script>

    <div
        x-data="{
            status: 'semua',
            viewMode: 'table',
            dateStart: '',
            dateEnd: '',
            search: '',
            page: 1,
            perPage: 10,
            orders: [],
            init() {
                const el = document.getElementById('admin-orders-config');
                if (el) {
                    const cfg = JSON.parse(el.textContent || '{}');
                    this.orders = Array.isArray(cfg.orders) ? cfg.orders : [];
                }
            },
            formatRupiah(n) {
                return 'Rp' + new Intl.NumberFormat('id-ID').format(Number(n) || 0);
            },
            badgeClass(s, statusKey = '') {
                const key = statusKey || '';
                if (key === 'menunggu_pembayaran' || s === 'Menunggu Pembayaran') return 'bg-amber-100 text-amber-800';
                if (key === 'disiapkan' || s === 'Disiapkan') return 'bg-orange-100 text-orange-700';
                if (key === 'booked' || s === 'Booked') return 'bg-[#94DD22]/40 text-[#1B3800]';
                if (key === 'check_in' || s === 'Check-in') return 'bg-emerald-100 text-emerald-800';
                if (['check_out', 'telah_disajikan'].includes(key) || ['Selesai (Check-out)', 'Selesai (Telah Disajikan)'].includes(s)) return 'bg-[#D7F59E] text-[#1B3800]';
                if (['no_show', 'dibatalkan'].includes(key) || ['Selesai (No Show)', 'Dibatalkan'].includes(s)) return 'bg-red-100 text-red-700';
                return 'bg-slate-200/80 text-slate-600';
            },
            matchesStatus(o) {
                if (this.status === 'semua' || this.status === 'all') return true;
                if (this.status === 'selesai') return Boolean(o.is_completed);
                return o.status_key === this.status || o.status === this.status;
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
                return this.orders.filter((o) =>
                    this.matchesStatus(o) &&
                    (!q || `${o.code} ${o.customer} ${o.location} ${o.detail || ''} ${o.method || ''} ${o.status || ''}`.toLowerCase().includes(q)) &&
                    (!this.dateStart || (o.date && o.date >= this.dateStart)) &&
                    (!this.dateEnd || (o.date && o.date <= this.dateEnd))
                );
            },
            get totalPages() {
                return Math.max(1, Math.ceil(this.filtered.length / this.perPage));
            },
            get paginated() {
                const s = (this.page - 1) * this.perPage;
                return this.filtered.slice(s, s + this.perPage);
            }
        }"
        class="space-y-6"
    >
        {{-- Header --}}
        <div>
            <h1 class="font-sans text-2xl sm:text-3xl font-extrabold text-[#1B3800] tracking-tight">Riwayat Transaksi</h1>
            <p class="mt-0.5 font-body text-xs sm:text-sm text-slate-500">Daftar seluruh transaksi menu F&amp;B dan reservasi ruangan</p>
        </div>

        {{-- 5 Kartu Ringkasan --}}
        <div class="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-5 gap-3 sm:gap-4">
            <div class="rounded-2xl border border-slate-200 bg-white p-4 sm:p-5">
                <span class="font-body text-xs text-slate-500">Total Transaksi</span>
                <p class="mt-1.5 font-sans text-lg sm:text-xl font-extrabold text-[#1B3800]">
                    {{ (int) $summary['total_transactions'] }} Transaksi
                </p>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-4 sm:p-5">
                <span class="font-body text-xs text-slate-500">Omzet Menu F&amp;B</span>
                <p class="mt-1.5 font-sans text-lg sm:text-xl font-extrabold text-[#1B3800]">
                    Rp{{ number_format((int) $summary['fnb_revenue'], 0, ',', '.') }}
                </p>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-4 sm:p-5">
                <span class="font-body text-xs text-slate-500">Omzet Ruangan</span>
                <p class="mt-1.5 font-sans text-lg sm:text-xl font-extrabold text-[#1B3800]">
                    Rp{{ number_format((int) $summary['room_revenue'], 0, ',', '.') }}
                </p>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-4 sm:p-5">
                <span class="font-body text-xs text-slate-500">Omzet Ruangan + Menu</span>
                <p class="mt-1.5 font-sans text-lg sm:text-xl font-extrabold text-[#1B3800]">
                    Rp{{ number_format((int) $summary['combined_revenue'], 0, ',', '.') }}
                </p>
            </div>
            <div class="col-span-2 md:col-span-1 rounded-2xl border border-slate-200 bg-white p-4 sm:p-5">
                <span class="font-body text-xs text-slate-500">QRIS &amp; Tunai</span>
                <p class="mt-1.5 font-sans text-lg sm:text-xl font-extrabold text-[#1B3800]">
                    {{ (int) $summary['qris_count'] }} QRIS · {{ (int) $summary['tunai_count'] }} Tunai
                </p>
            </div>
        </div>

        {{-- Filter Bar --}}
        <div class="rounded-2xl border border-slate-200 bg-white p-4 grid grid-cols-2 lg:grid-cols-12 gap-2.5 sm:gap-3 items-end">
            <div class="col-span-2 sm:col-span-1 lg:col-span-2">
                <label class="block text-[11px] font-bold text-[#1B3800] mb-1">Status</label>
                <select x-model="status" @change="page = 1" class="w-full px-3.5 py-2 rounded-full bg-[#F4F6EE] text-xs font-semibold text-[#1B3800] cursor-pointer focus:outline-none focus:ring-2 focus:ring-[#94DD22]">
                    @foreach ($statusOptions as $opt)
                        <option value="{{ $opt['value'] }}">{{ $opt['label'] }}</option>
                    @endforeach
                </select>
            </div>
            <div class="lg:col-span-3">
                <label class="block text-[11px] font-bold text-[#1B3800] mb-1">Tanggal Mulai</label>
                <input x-model="dateStart" :max="dateEnd || ''" @change="page = 1" type="date" class="w-full px-3.5 py-2 rounded-full bg-[#F4F6EE] text-xs text-[#333333] focus:outline-none focus:ring-2 focus:ring-[#94DD22]">
            </div>
            <div class="lg:col-span-3">
                <label class="block text-[11px] font-bold text-[#1B3800] mb-1">Tanggal Akhir</label>
                <input x-model="dateEnd" :min="dateStart || ''" @change="page = 1" type="date" class="w-full px-3.5 py-2 rounded-full bg-[#F4F6EE] text-xs text-[#333333] focus:outline-none focus:ring-2 focus:ring-[#94DD22]">
            </div>
            <div class="col-span-2 lg:col-span-3">
                <label class="block text-[11px] font-bold text-[#1B3800] mb-1">Cari Transaksi</label>
                <input x-model="search" @input="page = 1" type="search" placeholder="Cari nomor pesanan, pelanggan, atau meja..." class="w-full px-4 py-2 rounded-full bg-[#F4F6EE] text-xs text-[#333333] placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-[#94DD22]">
            </div>
            <div class="col-span-2 lg:col-span-1 flex justify-end">
                @include('partials.view-mode-toggle', ['model' => 'viewMode', 'label' => 'Tampilan riwayat transaksi'])
            </div>
        </div>

        <div x-cloak x-show="dateRangeError !== ''" class="rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-xs font-semibold text-red-700" x-text="dateRangeError"></div>

        {{-- Tabel Riwayat Transaksi --}}
        <div x-show="viewMode === 'table'" class="rounded-2xl border border-slate-200 bg-white overflow-x-auto">
            <table class="w-full text-left border-collapse min-w-[820px]">
                <thead>
                    <tr class="bg-[#F4F6EE] text-[#1B3800] font-sans text-xs font-bold">
                        <th class="py-3.5 px-5">Kode &amp; Waktu</th>
                        <th class="py-3.5 px-4">Pelanggan / Meja</th>
                        <th class="py-3.5 px-4">Detail Pesanan</th>
                        <th class="py-3.5 px-4">Metode</th>
                        <th class="py-3.5 px-4">Total</th>
                        <th class="py-3.5 px-4">Status</th>
                        <th class="py-3.5 px-5 text-right">Struk</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 font-body text-xs">
                    <template x-for="o in paginated" :key="o.id || o.code">
                        <tr class="hover:bg-slate-50/70">
                            <td class="py-4 px-5 whitespace-nowrap">
                                <p class="font-mono font-bold text-[#1B3800]" x-text="o.code"></p>
                                <p class="text-[11px] text-slate-400 mt-0.5" x-text="o.time"></p>
                            </td>
                            <td class="py-4 px-4">
                                <p class="font-sans font-bold text-[#1B3800]" x-text="o.customer"></p>
                                <p class="text-[11px] text-slate-500 mt-0.5" x-text="o.location"></p>
                            </td>
                            <td class="py-4 px-4 text-slate-700 font-medium" x-text="o.detail"></td>
                            <td class="py-4 px-4 font-sans font-semibold text-slate-600 whitespace-nowrap" x-text="o.method"></td>
                            <td class="py-4 px-4 font-mono font-bold text-[#1B3800] whitespace-nowrap" x-text="formatRupiah(o.total)"></td>
                            <td class="py-4 px-4 whitespace-nowrap">
                                <span :class="o.badge_class || badgeClass(o.status, o.status_key)" class="px-3 py-1 rounded-full text-[11px] font-bold" x-text="o.status"></span>
                            </td>
                            <td class="py-4 px-5 text-right whitespace-nowrap">
                                <a
                                    :href="o.receipt_url"
                                    wire:navigate
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full border border-slate-200 bg-white hover:bg-[#F4F6EE] text-[#1B3800] font-sans text-xs font-bold transition-colors"
                                >
                                    <iconify-icon icon="lucide:receipt" width="13" height="13" class="block"></iconify-icon>
                                    <span>Struk</span>
                                </a>
                            </td>
                        </tr>
                    </template>
                    <tr x-cloak x-show="filtered.length === 0">
                        <td colspan="7" class="py-10 px-5 text-center text-slate-500">
                            <span x-show="orders.length === 0">Belum ada transaksi di database.</span>
                            <span x-show="orders.length > 0">Tidak ada transaksi yang cocok dengan filter pencarian.</span>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        {{-- Mode Kartu Grid --}}
        <div x-cloak x-show="viewMode === 'grid'" class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
            <template x-for="o in paginated" :key="`card-${o.id || o.code}`">
                <article class="rounded-2xl border border-slate-200 bg-white p-4 sm:p-5 flex flex-col justify-between gap-3.5 hover:border-[#C3E69A] transition-colors shadow-2xs">
                    <div class="space-y-2">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <p class="font-mono text-xs font-extrabold text-[#1B3800]" x-text="o.code"></p>
                                <p class="text-[11px] text-slate-400 mt-0.5" x-text="o.time"></p>
                            </div>
                            <span :class="o.badge_class || badgeClass(o.status, o.status_key)" class="px-3 py-1 rounded-full text-[11px] font-bold shrink-0" x-text="o.status"></span>
                        </div>
                        <div>
                            <p class="font-sans text-sm font-extrabold text-[#1B3800]" x-text="o.customer"></p>
                            <p class="text-[11px] text-slate-500" x-text="o.location"></p>
                        </div>
                        <p class="rounded-xl bg-[#F4F6EE]/80 px-3 py-2 text-xs text-slate-700 leading-relaxed" x-text="o.detail"></p>
                    </div>
                    <div class="pt-3 border-t border-slate-100 flex items-center justify-between gap-2">
                        <div>
                            <span class="block text-[10px] font-semibold uppercase tracking-wide text-slate-400" x-text="o.method"></span>
                            <span class="font-mono text-sm font-extrabold text-[#1B3800]" x-text="formatRupiah(o.total)"></span>
                        </div>
                        <a
                            :href="o.receipt_url"
                            wire:navigate
                            class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full border border-slate-200 bg-white hover:bg-[#F4F6EE] text-[#1B3800] font-sans text-xs font-bold transition-all active:scale-95"
                        >
                            <iconify-icon icon="lucide:receipt" width="13" height="13" class="block"></iconify-icon>
                            <span>Struk</span>
                        </a>
                    </div>
                </article>
            </template>
            <div x-cloak x-show="filtered.length === 0" class="md:col-span-2 xl:col-span-3 rounded-2xl border border-dashed border-slate-200 bg-white py-10 px-5 text-center text-xs text-slate-500">
                <span x-show="orders.length === 0">Belum ada transaksi di database.</span>
                <span x-show="orders.length > 0">Tidak ada transaksi yang cocok dengan filter pencarian.</span>
            </div>
        </div>

        {{-- Pagination --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs text-slate-500">
            <span x-text="`Menampilkan halaman ${page} dari ${totalPages} (${filtered.length} transaksi)`"></span>
            <div class="flex flex-wrap items-center gap-1.5">
                <button @click="if (page > 1) page--" :disabled="page === 1" type="button" class="h-8 px-3.5 rounded-full border border-slate-200 text-[#1B3800] font-semibold disabled:opacity-40 cursor-pointer">Sebelumnya</button>
                <template x-for="p in totalPages" :key="p">
                    <button @click="page = p" :class="page === p ? 'bg-[#1B3800] text-white border-[#1B3800]' : 'bg-white text-[#1B3800] border-slate-200'" type="button" class="w-8 h-8 aspect-square shrink-0 rounded-full border font-bold inline-flex items-center justify-center cursor-pointer" x-text="p"></button>
                </template>
                <button @click="if (page < totalPages) page++" :disabled="page === totalPages" type="button" class="h-8 px-3.5 rounded-full border border-slate-200 text-[#1B3800] font-semibold disabled:opacity-40 cursor-pointer">Berikutnya</button>
            </div>
        </div>
    </div>
@endsection
