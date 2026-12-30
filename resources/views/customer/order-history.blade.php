@extends(app(\App\Services\RolePermissionService::class)->layoutForUser(auth()->user(), 'layouts.customer'))

@php
    $orders = $orders ?? collect();
    $orderSummary = $orderSummary ?? (object) [
        'total' => count($orders),
        'waiting' => 0,
        'active' => 0,
        'completed' => 0,
        'canceled' => 0,
        'total_spent' => 0,
    ];

    $allCount = count($orders);
    $roomCount = collect($orders)->where('type', 'ruangan')->count();
    $menuCount = collect($orders)->where('type', 'menu')->count();
@endphp

@section('title', 'Riwayat Pesanan — Pangrango Space')

@section('content')
    <script>
        window.orderHistory = function () {
            return {
                activeType: 'all',
                search: '',
                status: 'all',
                dateStart: '',
                dateEnd: '',
                perPage: 10,
                currentPage: 1,
                orders: @json($orders),
                formatRupiah(n) {
                    return 'Rp' + new Intl.NumberFormat('id-ID').format(Number(n) || 0);
                },
                get hasActiveFilter() {
                    return this.activeType !== 'all'
                        || this.search.trim() !== ''
                        || this.status !== 'all'
                        || this.dateStart !== ''
                        || this.dateEnd !== '';
                },
                get dateRangeError() {
                    if (this.dateStart && this.dateEnd && this.dateEnd < this.dateStart) {
                        return 'Tanggal akhir tidak boleh lebih awal dari tanggal mulai.';
                    }
                    return '';
                },
                get matchedOrders() {
                    if (this.dateRangeError !== '') return [];
                    const q = this.search.trim().toLowerCase();
                    return this.orders.filter((o) =>
                        (this.activeType === 'all' || o.type === this.activeType) &&
                        (this.status === 'all' || o.status === this.status) &&
                        (!q || `${o.code} ${o.invoice || ''} ${o.title} ${o.type_label} ${o.search_blob || ''}`.toLowerCase().includes(q)) &&
                        (!this.dateStart || o.date >= this.dateStart) &&
                        (!this.dateEnd || o.date <= this.dateEnd)
                    );
                },
                get totalPages() {
                    return Math.max(1, Math.ceil(this.matchedOrders.length / this.perPage));
                },
                get paginatedOrders() {
                    const safePage = Math.min(this.currentPage, this.totalPages);
                    const start = (safePage - 1) * this.perPage;
                    return this.matchedOrders.slice(start, start + this.perPage);
                },
                get pageRangeText() {
                    const total = this.matchedOrders.length;
                    if (total === 0) return '0 pesanan';
                    const safePage = Math.min(this.currentPage, this.totalPages);
                    const start = (safePage - 1) * this.perPage + 1;
                    const end = Math.min(safePage * this.perPage, total);
                    return `Menampilkan ${start}–${end} dari ${total} pesanan`;
                },
                resetFilters() {
                    this.activeType = 'all';
                    this.search = '';
                    this.status = 'all';
                    this.dateStart = '';
                    this.dateEnd = '';
                    this.currentPage = 1;
                }
            };
        };
    </script>

    <div
        x-data="orderHistory()"
        x-init="$watch('activeType', () => currentPage = 1); $watch('search', () => currentPage = 1); $watch('status', () => currentPage = 1); $watch('dateStart', () => currentPage = 1); $watch('dateEnd', () => currentPage = 1); $watch('perPage', () => currentPage = 1);"
        class="space-y-6"
    >
        {{-- ================= FLASH MESSAGES DARI SERVER ================= --}}
        @if (session('success'))
            <div class="rounded-2xl border border-[#C3E69A] bg-lime-50 px-4 py-3 text-xs font-body text-[#1B3800] flex items-center gap-2.5">
                <iconify-icon icon="lucide:check-circle-2" width="16" height="16" class="text-emerald-700 shrink-0"></iconify-icon>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @if (session('warning'))
            <div class="rounded-2xl border border-amber-300 bg-amber-50 px-4 py-3 text-xs font-body text-amber-900 flex items-center gap-2.5">
                <iconify-icon icon="lucide:alert-triangle" width="16" height="16" class="text-amber-600 shrink-0"></iconify-icon>
                <span>{{ session('warning') }}</span>
            </div>
        @endif

        @if (session('error'))
            <div class="rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-xs font-body text-red-700 flex items-center gap-2.5">
                <iconify-icon icon="lucide:x-circle" width="16" height="16" class="text-red-600 shrink-0"></iconify-icon>
                <span>{{ session('error') }}</span>
            </div>
        @endif

        {{-- ================= HEADER ================= --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 animate-fade-up">
            <div>
                <h1 class="font-sans text-2xl sm:text-3xl font-extrabold text-[#1B3800] tracking-tight">
                    Riwayat Pesanan (Ruangan &amp; Menu)
                </h1>
                <p class="mt-1 font-body text-xs sm:text-sm text-slate-600">
                    Pantau seluruh transaksi booking ruangan &amp; pesanan menu Anda, selesaikan pembayaran hold, atau lihat struk booking.
                </p>
            </div>

            <div class="grid grid-cols-2 sm:flex items-center gap-2 w-full sm:w-auto shrink-0">
                <a
                    href="{{ route('customer.spaces') }}"
                    wire:navigate
                    class="inline-flex items-center justify-center gap-1.5 px-4 py-2.5 sm:py-2 rounded-xl bg-[#94DD22] hover:bg-[#83CA10] text-[#1B3800] font-sans text-xs font-bold shadow-2xs transition-all"
                >
                    <iconify-icon icon="lucide:calendar-plus" width="14" height="14"></iconify-icon>
                    <span>Pesan Ruangan</span>
                </a>
                <a
                    href="{{ route('customer.menu') }}"
                    wire:navigate
                    class="inline-flex items-center justify-center gap-1.5 px-4 py-2.5 sm:py-2 rounded-xl border border-slate-200 bg-white hover:bg-[#F4F6EE] text-[#1B3800] font-sans text-xs font-bold transition-all"
                >
                    <iconify-icon icon="lucide:utensils" width="14" height="14"></iconify-icon>
                    <span>Pesan Menu</span>
                </a>
            </div>
        </div>

        {{-- ================= 4 KARTU RINGKASAN PESANAN ================= --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3.5 animate-fade-up">
            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-2xs">
                <p class="font-body text-[11px] text-slate-500">Total Pesanan</p>
                <p class="mt-1.5 font-sans text-2xl font-extrabold text-[#1B3800]">
                    {{ number_format($orderSummary->total) }}
                </p>
                <p class="mt-0.5 font-body text-[11px] text-slate-500">
                    Total belanja Rp{{ number_format($orderSummary->total_spent, 0, ',', '.') }}
                </p>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-2xs">
                <p class="font-body text-[11px] text-slate-500">Menunggu Bayar</p>
                <p class="mt-1.5 font-sans text-2xl font-extrabold text-amber-700">
                    {{ number_format($orderSummary->waiting) }}
                </p>
                <p class="mt-0.5 font-body text-[11px] text-slate-500">Hold aktif 15 menit</p>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-2xs">
                <p class="font-body text-[11px] text-slate-500">Terkonfirmasi / Selesai</p>
                <p class="mt-1.5 font-sans text-2xl font-extrabold text-emerald-700">
                    {{ number_format($orderSummary->active + $orderSummary->completed) }}
                </p>
                <p class="mt-0.5 font-body text-[11px] text-slate-500">
                    {{ $orderSummary->active }} aktif &middot; {{ $orderSummary->completed }} selesai
                </p>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-2xs">
                <p class="font-body text-[11px] text-slate-500">Dibatalkan / Kedaluwarsa</p>
                <p class="mt-1.5 font-sans text-2xl font-extrabold text-slate-700">
                    {{ number_format($orderSummary->canceled) }}
                </p>
                <p class="mt-0.5 font-body text-[11px] text-slate-500">Tidak diproses lebih lanjut</p>
            </div>
        </div>

        {{-- ================= SEGMENTED TABS ================= --}}
        <div class="flex flex-col sm:flex-row sm:flex-wrap sm:items-center justify-between gap-3">
            <div class="grid grid-cols-1 min-[380px]:grid-cols-3 sm:inline-flex items-center gap-1 p-1 rounded-2xl border border-slate-200 bg-white w-full sm:w-auto">
                @foreach (['all' => "Semua ($allCount)", 'ruangan' => "Ruangan ($roomCount)", 'menu' => "Menu ($menuCount)"] as $type => $label)
                    <button
                        type="button"
                        @click="activeType = @js($type)"
                        :class="activeType === @js($type) ? 'bg-[#1B3800] text-white' : 'text-[#1B3800] hover:bg-[#F4F6EE]'"
                        class="px-2.5 sm:px-4 py-2 rounded-xl text-[11px] sm:text-xs font-bold text-center transition-all cursor-pointer"
                    >
                        {{ $label }}
                    </button>
                @endforeach
            </div>

            <button
                x-cloak
                x-show="hasActiveFilter"
                @click="resetFilters()"
                type="button"
                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-slate-200 bg-slate-50 hover:bg-slate-100 text-slate-600 font-sans text-xs font-bold cursor-pointer"
            >
                <iconify-icon icon="lucide:rotate-ccw" width="13" height="13"></iconify-icon>
                <span>Reset Filter</span>
            </button>
        </div>

        {{-- ================= FILTER TOOLBAR ================= --}}
        <div class="rounded-2xl border border-slate-200 bg-white p-3 grid grid-cols-1 sm:grid-cols-2 lg:flex lg:flex-nowrap items-center gap-2.5">
            <div class="relative sm:col-span-2 lg:flex-1 lg:min-w-[210px]">
                <span class="absolute inset-y-0 left-3.5 flex items-center text-slate-400 pointer-events-none">
                    <iconify-icon icon="lucide:search" width="16" height="16"></iconify-icon>
                </span>
                <input
                    x-model="search"
                    type="search"
                    placeholder="Cari kode booking, invoice, ruangan, kursi, atau menu..."
                    class="w-full pl-9 pr-3 py-2 rounded-xl border border-slate-200 font-body text-xs text-[#333333] focus:outline-none focus:border-[#94DD22]"
                >
            </div>

            <select
                x-model="status"
                class="w-full lg:w-auto px-3.5 py-2 rounded-xl border border-slate-200 bg-white font-body text-xs text-[#1B3800] font-medium focus:outline-none focus:border-[#94DD22] cursor-pointer"
            >
                <option value="all">Semua Status</option>
                <option value="Menunggu Bayar">Menunggu Bayar</option>
                <option value="Terkonfirmasi">Terkonfirmasi</option>
                <option value="Sedang Disiapkan">Sedang Disiapkan</option>
                <option value="Sedang Check-in">Sedang Check-in</option>
                <option value="Telah Disajikan">Telah Disajikan</option>
                <option value="Selesai">Selesai</option>
                <option value="Dibatalkan">Dibatalkan</option>
                <option value="Kedaluwarsa">Kedaluwarsa</option>
                <option value="No Show">No Show</option>
            </select>

            <div class="grid grid-cols-[1fr_auto_1fr] sm:flex items-center gap-1.5 w-full lg:w-auto">
                <input x-model="dateStart" :max="dateEnd || ''" type="date" aria-label="Tanggal mulai" class="w-full sm:w-auto min-w-0 px-3 py-2 rounded-xl border border-slate-200 font-body text-xs text-[#333333] focus:outline-none focus:border-[#94DD22]">
                <span class="text-xs text-slate-400 text-center">-</span>
                <input x-model="dateEnd" :min="dateStart || ''" type="date" aria-label="Tanggal selesai" class="w-full sm:w-auto min-w-0 px-3 py-2 rounded-xl border border-slate-200 font-body text-xs text-[#333333] focus:outline-none focus:border-[#94DD22]">
            </div>

            <select
                x-model.number="perPage"
                class="w-full lg:w-auto px-3.5 py-2 rounded-xl border border-slate-200 bg-white font-body text-xs text-[#1B3800] font-medium focus:outline-none focus:border-[#94DD22] cursor-pointer"
            >
                <option value="10">10 / halaman</option>
                <option value="5">5 / halaman</option>
                <option value="20">20 / halaman</option>
            </select>
        </div>

        <div x-cloak x-show="dateRangeError !== ''" class="rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-xs font-semibold text-red-700" x-text="dateRangeError"></div>

        {{-- ================= DAFTAR KARTU PESANAN ================= --}}
        <div class="space-y-4">
            <template x-for="order in paginatedOrders" :key="order.id">
                <div class="rounded-3xl border border-slate-200 bg-white p-5 sm:p-6 shadow-xs transition-all hover:border-[#C3E69A]">
                    <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3 sm:gap-4">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2 mb-1.5">
                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-xl bg-[#F4F6EE] border border-[#C3E69A] font-mono text-xs sm:text-sm font-extrabold text-[#1B3800]">
                                    <span class="font-sans text-[11px] font-bold text-slate-600">No. Pesanan:</span>
                                    <span x-text="order.order_number" class="tracking-tight"></span>
                                </span>
                                <span class="font-body text-[11px] text-slate-500" x-text="`${order.type_label} · ${order.date_label} · ${order.time_label}`"></span>
                            </div>
                            <h2 class="mt-0.5 font-sans text-base sm:text-lg font-extrabold text-[#1B3800]" x-text="order.title"></h2>

                            <div class="mt-2.5 flex flex-wrap items-center gap-2">
                                <span
                                    class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold"
                                    :class="`${order.status_bg} ${order.status_color}`"
                                    x-text="order.status"
                                ></span>

                                <template x-if="order.points_earned > 0">
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-[#94DD22]/30 text-[#1B3800] text-[11px] font-bold">
                                        <iconify-icon icon="lucide:award" width="12" height="12"></iconify-icon>
                                        <span x-text="`+${order.points_earned} Poin`"></span>
                                    </span>
                                </template>

                                <template x-if="order.points_used > 0">
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-amber-50 border border-amber-200 text-amber-800 text-[11px] font-semibold">
                                        <span x-text="`Tukar ${order.points_used} Poin`"></span>
                                    </span>
                                </template>
                            </div>

                            <div class="mt-3 flex flex-wrap items-center gap-2">
                                <template x-if="order.can_pay_qris && order.pay_url">
                                    <a
                                        :href="order.pay_url"
                                        class="px-4 py-1.5 rounded-full bg-[#94DD22] hover:bg-[#83CA10] text-[#1B3800] font-sans text-xs font-bold transition-all inline-flex items-center gap-1"
                                    >
                                        <span>Bayar Sekarang</span>
                                        <span>&rarr;</span>
                                    </a>
                                </template>

                                <template x-if="order.can_pay_qris && order.cancel_url">
                                    <form
                                        :action="order.cancel_url"
                                        method="POST"
                                        class="inline"
                                        onsubmit="return confirm('Batalkan pesanan hold ini? Slot ruangan dan poin yang ditahan akan langsung dilepas.');"
                                    >
                                        @csrf
                                        <button
                                            type="submit"
                                            class="px-3.5 py-1.5 rounded-full border border-red-200 bg-white hover:bg-red-50 text-red-600 font-sans text-xs font-bold transition-all cursor-pointer"
                                        >
                                            Batalkan Hold
                                        </button>
                                    </form>
                                </template>

                                <template x-if="order.can_view_receipt && order.receipt_url">
                                    <a
                                        :href="order.receipt_url"
                                        target="_blank"
                                        class="px-4 py-1.5 rounded-full bg-[#1B3800] hover:bg-[#274f02] active:scale-95 text-white font-sans text-xs font-bold transition-all inline-flex items-center gap-1.5"
                                    >
                                        <iconify-icon icon="lucide:file-text" width="14" height="14"></iconify-icon>
                                        <span>Lihat Struk</span>
                                    </a>
                                </template>
                            </div>
                        </div>

                        <div class="flex items-center gap-3 shrink-0">
                            <div class="text-right">
                                <p class="font-sans text-base sm:text-lg font-extrabold text-[#1B3800]" x-text="formatRupiah(order.total)"></p>
                                <span class="block font-body text-[11px] font-semibold" :class="order.status_color" x-text="order.status"></span>
                            </div>

                            <button
                                type="button"
                                @click="order.expanded = !order.expanded"
                                :aria-expanded="order.expanded"
                                aria-label="Lihat detail pesanan"
                                class="w-8 h-8 rounded-full border border-slate-200 bg-white hover:bg-[#F4F6EE] text-[#1B3800] flex items-center justify-center cursor-pointer"
                            >
                                <iconify-icon icon="lucide:chevron-down" width="16" height="16" :class="order.expanded && 'rotate-180'" class="transition-transform duration-200"></iconify-icon>
                            </button>
                        </div>
                    </div>

                    <div x-cloak x-show="order.expanded" x-transition class="mt-4">
                        <div class="rounded-2xl bg-[#F4F6EE] border border-[#C3E69A]/70 p-4 space-y-2.5 font-body text-xs text-[#333333]">
                            <div class="pb-2.5 border-b border-[#C3E69A]/70 flex flex-col sm:flex-row sm:items-center justify-between gap-1">
                                <span class="font-sans text-[11px] font-bold uppercase tracking-wider text-[#5b8e09]">Nomor Pesanan</span>
                                <span class="font-mono text-base sm:text-lg font-extrabold text-[#1B3800] tracking-tight" x-text="order.order_number"></span>
                            </div>
                            <div class="space-y-1.5">
                                <template x-for="(value, label) in order.details" :key="label">
                                    <p x-show="label !== 'Nomor Pesanan'" class="leading-relaxed">
                                        <span class="font-bold text-[#1B3800]" x-text="`${label}:`"></span>
                                        <span x-text="value"></span>
                                    </p>
                                </template>
                            </div>
                        </div>
                    </div>
                </div>
            </template>
        </div>

        {{-- ================= PAGINATION ================= --}}
        <div
            x-cloak
            x-show="matchedOrders.length > 0"
            class="rounded-2xl border border-slate-200 bg-white px-4 py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs font-body text-slate-600"
        >
            <p x-text="pageRangeText"></p>

            <div x-show="totalPages > 1" class="flex items-center gap-2">
                <button
                    type="button"
                    @click="if (currentPage > 1) currentPage--"
                    :disabled="currentPage <= 1"
                    class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-[#F4F6EE] text-[#1B3800] font-semibold disabled:opacity-40 disabled:cursor-not-allowed cursor-pointer"
                >
                    Sebelumnya
                </button>
                <span class="px-2 font-mono text-[11px]" x-text="`Hal ${Math.min(currentPage, totalPages)} / ${totalPages}`"></span>
                <button
                    type="button"
                    @click="if (currentPage < totalPages) currentPage++"
                    :disabled="currentPage >= totalPages"
                    class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-[#F4F6EE] text-[#1B3800] font-semibold disabled:opacity-40 disabled:cursor-not-allowed cursor-pointer"
                >
                    Berikutnya
                </button>
            </div>
        </div>

        <div x-cloak x-show="orders.length === 0" class="rounded-2xl border border-slate-200 bg-[#F4F6EE] p-8 text-center space-y-3">
            <p class="font-sans text-sm font-bold text-[#1B3800]">Belum ada riwayat pesanan</p>
            <p class="font-body text-xs text-slate-600">
                Pesanan ruangan maupun pesanan menu yang Anda buat akan otomatis tersimpan dan tampil di halaman ini.
            </p>
            <div class="flex flex-wrap items-center justify-center gap-2 pt-1">
                <a href="{{ route('customer.spaces') }}" wire:navigate class="px-4 py-2 rounded-full bg-[#94DD22] hover:bg-[#83CA10] text-[#1B3800] font-sans text-xs font-bold">
                    Booking Ruangan
                </a>
                <a href="{{ route('customer.menu') }}" wire:navigate class="px-4 py-2 rounded-full bg-[#1B3800] hover:bg-[#274f02] text-white font-sans text-xs font-bold">
                    Pesan Menu Cafe
                </a>
            </div>
        </div>

        <p x-cloak x-show="orders.length > 0 && matchedOrders.length === 0" class="rounded-2xl border border-slate-200 bg-[#F4F6EE] p-6 text-center font-body text-xs text-slate-600">
            Tidak ada pesanan yang cocok dengan filter pencarian Anda.
        </p>
    </div>
@endsection
