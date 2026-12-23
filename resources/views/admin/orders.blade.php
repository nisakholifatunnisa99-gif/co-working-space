@extends(app(\App\Services\RolePermissionService::class)->layoutForUser(auth()->user(), 'layouts.admin'))

@php
    $orders = $orders ?? [];
    $ordersConfig = [
        'orders' => $orders,
    ];
@endphp

@section('title', 'Daftar Booking & Pesanan — Admin Pangrango Space')

@section('content')
    <script type="application/json" id="admin-orders-config">@json($ordersConfig)</script>

    <div
        x-data="{
            status: 'all',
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
            formatRupiah(n) { return 'Rp' + new Intl.NumberFormat('id-ID').format(Number(n) || 0); },
            badgeClass(s) {
                if (s === 'Check-in') return 'bg-[#D7F59E] text-[#1B3800]';
                if (s === 'Booked') return 'bg-[#94DD22] text-[#1B3800]';
                if (s === 'Menunggu Bayar') return 'bg-amber-100 text-amber-800';
                if (s === 'Dibatalkan' || s === 'Kedaluwarsa' || s === 'No Show') return 'bg-red-100 text-red-700';
                return 'bg-slate-200/80 text-slate-600';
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
                    (this.status === 'all' || o.status === this.status) &&
                    (!q || `${o.code} ${o.customer} ${o.room} ${o.detail || ''}`.toLowerCase().includes(q)) &&
                    (!this.dateStart || o.date >= this.dateStart) &&
                    (!this.dateEnd || o.date <= this.dateEnd)
                );
            },
            get totalPages() { return Math.max(1, Math.ceil(this.filtered.length / this.perPage)); },
            get paginated() {
                const s = (this.page - 1) * this.perPage;
                return this.filtered.slice(s, s + this.perPage);
            }
        }"
        class="space-y-6"
    >
        <div class="pb-4 border-b border-slate-200">
            <h1 class="font-sans text-2xl sm:text-3xl font-extrabold text-[#1B3800] tracking-tight">Daftar Booking &amp; Pesanan</h1>
            <p class="mt-0.5 font-body text-xs sm:text-sm text-slate-600">Pantau seluruh transaksi pesanan pelanggan dari database beserta jadwal, nominal, dan statusnya</p>
        </div>

        {{-- Filter Bar --}}
        <div class="rounded-2xl border border-slate-200 bg-white p-4 grid grid-cols-2 lg:grid-cols-12 gap-2.5 sm:gap-3 items-end">
            <div class="col-span-2 sm:col-span-1 lg:col-span-2">
                <label class="block text-[11px] font-bold text-[#1B3800] mb-1">Status</label>
                <select x-model="status" @change="page = 1" class="w-full px-3.5 py-2 rounded-full bg-[#F4F6EE] text-xs font-semibold text-[#1B3800] cursor-pointer">
                    <option value="all">Semua Status</option>
                    <option value="Menunggu Bayar">Menunggu Bayar</option>
                    <option value="Booked">Booked</option>
                    <option value="Check-in">Check-in</option>
                    <option value="Selesai">Selesai</option>
                    <option value="Dibatalkan">Dibatalkan</option>
                    <option value="Kedaluwarsa">Kedaluwarsa</option>
                    <option value="No Show">No Show</option>
                </select>
            </div>
            <div class="lg:col-span-3">
                <label class="block text-[11px] font-bold text-[#1B3800] mb-1">Tanggal Mulai</label>
                <input x-model="dateStart" :max="dateEnd || ''" @change="page = 1" type="date" class="w-full px-3.5 py-2 rounded-full bg-[#F4F6EE] text-xs text-[#333333]">
            </div>
            <div class="lg:col-span-3">
                <label class="block text-[11px] font-bold text-[#1B3800] mb-1">Tanggal Akhir</label>
                <input x-model="dateEnd" :min="dateStart || ''" @change="page = 1" type="date" class="w-full px-3.5 py-2 rounded-full bg-[#F4F6EE] text-xs text-[#333333]">
            </div>
            <div class="col-span-2 lg:col-span-4">
                <label class="block text-[11px] font-bold text-[#1B3800] mb-1">Cari Booking</label>
                <input x-model="search" @input="page = 1" type="search" placeholder="Cari kode transaksi, customer, atau ruangan..." class="w-full px-4 py-2 rounded-full bg-[#F4F6EE] text-xs text-[#333333] focus:outline-none focus:ring-2 focus:ring-[#94DD22]">
            </div>
        </div>

        <div x-cloak x-show="dateRangeError !== ''" class="rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-xs font-semibold text-red-700" x-text="dateRangeError"></div>

        {{-- Tabel Booking --}}
        <div class="rounded-2xl border border-slate-200 bg-white overflow-x-auto">
            <table class="w-full text-left border-collapse min-w-[700px]">
                <thead>
                    <tr class="bg-[#F4F6EE] text-[#1B3800] font-sans text-xs font-bold">
                        <th class="py-3.5 px-5">Kode Transaksi</th>
                        <th class="py-3.5 px-4">Nama Customer</th>
                        <th class="py-3.5 px-4">Ruangan / Pesanan</th>
                        <th class="py-3.5 px-4">Tanggal &amp; Jam Dipesan</th>
                        <th class="py-3.5 px-4">Nominal</th>
                        <th class="py-3.5 px-5">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 font-body text-xs">
                    <template x-for="o in paginated" :key="o.code">
                        <tr class="hover:bg-slate-50/70">
                            <td class="py-4 px-5 font-mono font-semibold text-slate-600 whitespace-nowrap" x-text="o.code"></td>
                            <td class="py-4 px-4 font-sans font-bold text-[#1B3800]" x-text="o.customer"></td>
                            <td class="py-4 px-4">
                                <p class="text-[#1B3800] font-medium" x-text="o.room"></p>
                                <p x-show="o.detail" class="text-[11px] text-slate-500 mt-0.5" x-text="o.detail"></p>
                            </td>
                            <td class="py-4 px-4 font-mono text-[11px] text-slate-600 whitespace-nowrap" x-text="o.schedule"></td>
                            <td class="py-4 px-4 font-mono font-bold text-[#1B3800] whitespace-nowrap" x-text="formatRupiah(o.total)"></td>
                            <td class="py-4 px-5 whitespace-nowrap">
                                <span :class="badgeClass(o.status)" class="px-3 py-1 rounded-full text-[11px] font-bold" x-text="o.status"></span>
                            </td>
                        </tr>
                    </template>
                    <tr x-cloak x-show="filtered.length === 0">
                        <td colspan="6" class="py-10 px-5 text-center text-slate-500">
                            <span x-show="orders.length === 0">Belum ada data pesanan di database.</span>
                            <span x-show="orders.length > 0">Tidak ada pesanan yang cocok dengan filter pencarian.</span>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        <div class="flex items-center justify-between text-xs text-slate-500">
            <span x-text="`Menampilkan halaman ${page} dari ${totalPages} (${filtered.length} pesanan)`"></span>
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
