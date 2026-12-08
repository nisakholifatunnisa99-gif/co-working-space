@extends('layouts.customer')

@php
    // =========================================================================
    // DATA FALLBACK RIWAYAT PESANAN (Nantinya ditimpa Controller Backend)
    // =========================================================================
    $orders = $orders ?? [
        (object) [
            'id' => 1,
            'type' => 'ruangan',
            'type_label' => 'Pesanan Ruangan',
            'code' => 'BK008',
            'date' => '2026-12-02',
            'date_label' => '02 Des 2026',
            'time_label' => '09:00-11:00',
            'title' => 'Shared Desk A',
            'total' => 93000,
            'status' => 'Confirmed',
            'status_color' => 'text-emerald-700',
            'expanded' => true,
            'can_reschedule' => true,
            'can_refund' => true,
            'can_pay_qris' => false,
            'details' => [
                'Kursi' => 'A02',
                'Fasilitas' => 'Wi-Fi 600 Mbps, Stopkontak Meja, Loker Pribadi',
                'Bonus F&B Gratis' => 'Minuman: Kopi Susu (Dingin, Small)',
                'Add-on' => 'Kopi Susu (Dingin, Small) (1), Americano (Dingin, Small) (1), Teh Manis (Dingin, Small) (1), Matcha Oat Latte (Dingin, Small) (1)',
                'Transaksi' => 'TRX017 via QRIS',
            ],
        ],
        (object) [
            'id' => 2,
            'type' => 'ruangan',
            'type_label' => 'Pesanan Ruangan',
            'code' => 'PGW-2058',
            'date' => '2026-12-03',
            'date_label' => '03 Des 2026',
            'time_label' => '14:00-16:00',
            'title' => 'Private Room — Saga',
            'total' => 290000,
            'status' => 'Menunggu Bayar',
            'status_color' => 'text-amber-700',
            'expanded' => false,
            'can_reschedule' => false,
            'can_refund' => false,
            'can_pay_qris' => true,
            'details' => [
                'Ruangan' => 'Private Room Saga (Kapasitas 6 Orang)',
                'Fasilitas' => 'Smart TV, Whiteboard, AC, Wi-Fi Dedicated',
                'Bonus F&B Gratis' => '4x Kopi Susu / Teh Manis',
                'Transaksi' => 'Menunggu pembayaran via QRIS',
            ],
        ],
        (object) [
            'id' => 3,
            'type' => 'menu',
            'type_label' => 'Pesanan Menu',
            'code' => 'TRX-9045',
            'date' => '2026-12-02',
            'date_label' => '02 Des 2026',
            'time_label' => '11:18',
            'title' => '2x Kopi Susu Gula Aren + Butter Croissant',
            'total' => 92000,
            'status' => 'Sedang Disiapkan',
            'status_color' => 'text-amber-700',
            'expanded' => false,
            'can_reschedule' => false,
            'can_refund' => false,
            'can_pay_qris' => false,
            'details' => [
                'Lokasi Antar' => 'Shared Lounge Lt. 1 · Kursi A2',
                'Item Pesanan' => '2x Kopi Susu Gula Aren (Rp64.000), 1x Butter Croissant (Rp28.000)',
                'Pembayaran' => 'Lunas via QRIS',
            ],
        ],
        (object) [
            'id' => 4,
            'type' => 'menu',
            'type_label' => 'Pesanan Menu',
            'code' => 'TRX-9012',
            'date' => '2026-11-28',
            'date_label' => '28 Nov 2026',
            'time_label' => '12:30',
            'title' => 'Chicken Katsu Bowl + Matcha Oat Latte',
            'total' => 88000,
            'status' => 'Telah Disajikan',
            'status_color' => 'text-emerald-700',
            'expanded' => false,
            'can_reschedule' => false,
            'can_refund' => false,
            'can_pay_qris' => false,
            'details' => [
                'Lokasi Antar' => 'Dedicated Corner #3',
                'Item Pesanan' => '1x Chicken Katsu Bowl (Rp48.000), 1x Matcha Oat Latte (Rp40.000)',
                'Poin Diperoleh' => '+15 Poin',
            ],
        ],
    ];

    $allCount = count($orders);
    $roomCount = collect($orders)->where('type', 'ruangan')->count();
    $menuCount = collect($orders)->where('type', 'menu')->count();
@endphp

@section('title', 'Riwayat Pesanan — Pangrango Space')

@section('content')
    <div x-data="orderHistory()" @keydown.escape.window="modal = null" class="space-y-6">

        {{-- Toast Notifikasi --}}
        <template x-teleport="body">
            <div
                x-cloak
                x-show="toast"
                x-transition
                class="fixed top-5 right-5 z-[60] max-w-sm rounded-2xl border border-[#C3E69A] bg-[#1B3800] text-white px-4 py-3 shadow-xl flex items-center gap-3"
            >
                <span class="w-6 h-6 rounded-full bg-[#94DD22] text-[#1B3800] flex items-center justify-center shrink-0">
                    <iconify-icon icon="lucide:check" width="14" height="14"></iconify-icon>
                </span>
                <p x-text="toast" class="font-body text-xs font-medium leading-snug"></p>
            </div>
        </template>

        {{-- ================= HEADER ================= --}}
        <div class="animate-fade-up">
            <h1 class="font-sans text-2xl sm:text-3xl font-extrabold text-[#1B3800] tracking-tight">
                Riwayat Pesanan (Ruangan &amp; Menu)
            </h1>
            <p class="mt-1 font-body text-xs sm:text-sm text-slate-600">
                Filter pesanan ruangan &amp; menu, lihat detail pesanan, atau ajukan Refund &amp; Reschedule.
            </p>
        </div>

        {{-- ================= SEGMENTED TABS ================= --}}
        <div class="inline-flex flex-wrap items-center gap-1 p-1 rounded-2xl border border-slate-200 bg-white">
            @foreach (['all' => "Semua Pesanan ($allCount)", 'ruangan' => "Pesanan Ruangan ($roomCount)", 'menu' => "Pesanan Menu ($menuCount)"] as $type => $label)
                <button
                    type="button"
                    @click="activeType = @js($type)"
                    :class="activeType === @js($type) ? 'bg-[#1B3800] text-white' : 'text-[#1B3800] hover:bg-[#F4F6EE]'"
                    class="px-4 py-2 rounded-xl text-xs font-bold transition-all cursor-pointer"
                >
                    {{ $label }}
                </button>
            @endforeach
        </div>

        {{-- ================= FILTER TOOLBAR ================= --}}
        <div class="rounded-2xl border border-slate-200 bg-white p-3 flex flex-wrap lg:flex-nowrap items-center gap-2.5">
            <div class="relative flex-1 min-w-[210px]">
                <span class="absolute inset-y-0 left-3.5 flex items-center text-slate-400 pointer-events-none">
                    <iconify-icon icon="lucide:search" width="16" height="16"></iconify-icon>
                </span>
                <input
                    x-model="search"
                    type="search"
                    placeholder="Cari kode booking/order, nama ruangan, menu..."
                    class="w-full pl-9 pr-3 py-2 rounded-xl border border-slate-200 font-body text-xs text-[#333333] focus:outline-none focus:border-[#94DD22]"
                >
            </div>

            <select
                x-model="status"
                class="px-3.5 py-2 rounded-xl border border-slate-200 bg-white font-body text-xs text-[#1B3800] font-medium focus:outline-none focus:border-[#94DD22] cursor-pointer"
            >
                <option value="all">Semua Status</option>
                <option value="Menunggu Bayar">Menunggu Bayar</option>
                <option value="Terkonfirmasi">Terkonfirmasi</option>
                <option value="Sedang Check-in">Sedang Check-in</option>
                <option value="Selesai">Selesai</option>
                <option value="Dibatalkan">Dibatalkan</option>
                <option value="Kedaluwarsa">Kedaluwarsa</option>
            </select>

            <div class="flex items-center gap-1.5">
                <input x-model="dateStart" type="date" class="px-3 py-2 rounded-xl border border-slate-200 font-body text-xs text-[#333333] focus:outline-none focus:border-[#94DD22]">
                <span class="text-xs text-slate-400">-</span>
                <input x-model="dateEnd" type="date" class="px-3 py-2 rounded-xl border border-slate-200 font-body text-xs text-[#333333] focus:outline-none focus:border-[#94DD22]">
            </div>

            <select
                x-model.number="perPage"
                class="px-3.5 py-2 rounded-xl border border-slate-200 bg-white font-body text-xs text-[#1B3800] font-medium focus:outline-none focus:border-[#94DD22] cursor-pointer"
            >
                <option value="10">10 / halaman</option>
                <option value="5">5 / halaman</option>
                <option value="20">20 / halaman</option>
            </select>
        </div>

        {{-- ================= DAFTAR KARTU PESANAN ================= --}}
        <div class="space-y-4">
            <template x-for="order in filteredOrders" :key="order.id">
                <article class="rounded-3xl border border-slate-200 bg-white p-5 sm:p-6 shadow-xs transition-all">
                    <div class="flex items-start justify-between gap-4">
                        <div class="min-w-0">
                            <p class="font-body text-[11px] text-slate-500" x-text="`${order.type_label} · ${order.code} · ${order.date_label} · ${order.time_label}`"></p>
                            <h2 class="mt-0.5 font-sans text-base sm:text-lg font-extrabold text-[#1B3800]" x-text="order.title"></h2>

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
                                    <form :action="order.cancel_url" method="POST" class="inline">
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
                                        class="px-4 py-1.5 rounded-full bg-[#1B3800] hover:bg-[#274f02] text-white font-sans text-xs font-bold transition-all inline-flex items-center gap-1.5"
                                    >
                                        <iconify-icon icon="lucide:qr-code" width="14" height="14"></iconify-icon>
                                        <span>Struk &amp; QR E-Ticket</span>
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
                                class="w-8 h-8 rounded-full border border-slate-200 bg-white hover:bg-[#F4F6EE] text-[#1B3800] flex items-center justify-center cursor-pointer"
                            >
                                <iconify-icon icon="lucide:chevron-down" width="16" height="16" :class="order.expanded && 'rotate-180'" class="transition-transform duration-200"></iconify-icon>
                            </button>
                        </div>
                    </div>

                    <div x-cloak x-show="order.expanded" x-transition class="mt-4 space-y-3.5">
                        <div class="rounded-2xl bg-[#F4F6EE] p-4 space-y-1.5 font-body text-xs text-[#333333]">
                            <template x-for="(value, label) in order.details" :key="label">
                                <p class="leading-relaxed">
                                    <span class="font-bold text-[#1B3800]" x-text="`${label}:`"></span>
                                    <span x-text="value"></span>
                                </p>
                            </template>
                        </div>

                        <div x-show="order.can_reschedule || order.can_refund" class="flex flex-wrap items-center gap-2.5">
                            <button
                                x-show="order.can_reschedule"
                                @click="modal = { mode: 'reschedule', order }"
                                type="button"
                                class="px-4 py-2 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-[#1B3800] font-sans text-xs font-bold cursor-pointer"
                            >
                                Reschedule
                            </button>

                            <button
                                x-show="order.can_refund"
                                @click="modal = { mode: 'refund', order }"
                                type="button"
                                class="px-4 py-2 rounded-xl border border-red-200 bg-white hover:bg-red-50 text-red-600 font-sans text-xs font-bold cursor-pointer"
                            >
                                Ajukan Refund
                            </button>
                        </div>
                    </div>
                </article>
            </template>
        </div>

        <p x-cloak x-show="filteredOrders.length === 0" class="rounded-2xl border border-slate-200 bg-[#F4F6EE] p-6 text-center font-body text-xs text-slate-600">
            Tidak ada pesanan yang cocok dengan filter pencarianmu.
        </p>

        {{-- ================= MODAL AKSI (RESCHEDULE / REFUND / QRIS) ================= --}}
        <template x-teleport="body">
            <div
                x-cloak
                x-show="modal"
                x-transition.opacity
                @click.self="modal = null"
                class="fixed inset-0 z-50 flex items-center justify-center bg-black/55 backdrop-blur-xs p-4"
            >
                <div
                    x-show="modal"
                    x-transition:enter="transition ease-out duration-200"
                    x-transition:enter-start="scale-95 opacity-0"
                    x-transition:enter-end="scale-100 opacity-100"
                    class="w-full max-w-sm rounded-3xl bg-white p-6 shadow-2xl space-y-4"
                >
                    <div class="flex items-center justify-between">
                        <span
                            class="px-3 py-1 rounded-full bg-[#94DD22]/30 text-[#1B3800] font-sans text-[11px] font-bold"
                            x-text="modalBadgeText"
                        ></span>
                        <button
                            @click="modal = null"
                            type="button"
                            aria-label="Tutup modal"
                            class="w-8 h-8 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-700 flex items-center justify-center cursor-pointer"
                        >
                            <iconify-icon icon="lucide:x" width="16" height="16"></iconify-icon>
                        </button>
                    </div>

                    <div>
                        <h3 class="font-sans text-lg font-extrabold text-[#1B3800]" x-text="modalTitle"></h3>
                        <p class="mt-0.5 font-body text-xs text-slate-500" x-text="modal?.order?.title"></p>
                    </div>

                    {{-- Form Reschedule --}}
                    <div x-show="modal?.mode === 'reschedule'" class="font-body text-xs text-slate-600 space-y-3">
                        <div>
                            <label class="block text-[11px] font-bold text-[#1B3800] mb-1">Tanggal Baru</label>
                            <input x-model="rescheduleDate" type="date" min="{{ date('Y-m-d') }}" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-xs focus:outline-none focus:border-[#94DD22]">
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-[#1B3800] mb-1">Jam Mulai Baru</label>
                            <input x-model="rescheduleTime" type="time" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-xs focus:outline-none focus:border-[#94DD22]">
                        </div>
                    </div>

                    {{-- Form Refund --}}
                    <div x-show="modal?.mode === 'refund'" class="font-body text-xs text-slate-600 space-y-2">
                        <label class="block text-[11px] font-bold text-[#1B3800]">Alasan Pengajuan Refund</label>
                        <textarea x-model="refundReason" rows="3" placeholder="Tuliskan alasan pembatalan pesanan..." class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-xs focus:outline-none focus:border-[#94DD22] resize-none"></textarea>
                    </div>

                    {{-- Tampilan QRIS --}}
                    <div x-show="modal?.mode === 'qris'" class="space-y-4 text-center">
                        <div class="rounded-2xl bg-[#F4F6EE] border border-[#C3E69A] px-4 py-3 flex items-center justify-between text-xs">
                            <span class="font-body text-slate-600">Total Tagihan</span>
                            <span class="font-sans text-base font-extrabold text-[#1B3800]" x-text="formatRupiah(modal?.order?.total)"></span>
                        </div>

                        <div class="mx-auto w-44 h-44 rounded-2xl border-2 border-[#C3E69A] bg-white p-4 flex items-center justify-center shadow-2xs">
                            <svg class="w-full h-full text-[#1B3800]" viewBox="0 0 24 24" fill="currentColor">
                                <path d="M3 3h7v7H3V3zm2 2v3h3V5H5zm9-2h7v7h-7V3zm2 2v3h3V5h-3zM3 14h7v7H3v-7zm2 2v3h3v-3H5zm9-2h2v2h-2v-2zm3 0h4v2h-4v-2zm-3 3h4v2h-4v-2zm5 0h2v4h-2v-4zm-5 3h2v1h-2v-1zm3 0h2v1h-2v-1zM11 3h2v4h-2V3zm0 6h2v2h-2V9zm-8 2h4v2H3v-2zm6 0h2v2H9v-2z"/>
                            </svg>
                        </div>

                        <p class="font-body text-[11px] text-slate-500 leading-relaxed">
                            Scan kode QRIS di atas melalui e-wallet atau mobile banking atas nama <strong class="text-[#1B3800]">Pangrango Space</strong>.
                        </p>
                    </div>

                    <button
                        @click="confirmAction()"
                        type="button"
                        class="w-full py-2.5 rounded-full bg-[#94DD22] hover:bg-[#83CA10] text-[#1B3800] font-sans font-bold text-xs shadow-xs transition-all cursor-pointer active:scale-95"
                        x-text="modalBtnText"
                    ></button>
                </div>
            </div>
        </template>
    </div>
@endsection

@push('scripts')
<script>
    function orderHistory() {
        return {
            activeType: 'all',
            search: '',
            status: 'all',
            dateStart: '',
            dateEnd: '',
            perPage: 10,
            modal: null,
            toast: '',
            rescheduleDate: @json(date('Y-m-d')),
            rescheduleTime: '10:00',
            refundReason: '',
            orders: @json($orders),
            formatRupiah(n) { return 'Rp' + new Intl.NumberFormat('id-ID').format(Number(n) || 0); },
            get filteredOrders() {
                const q = this.search.trim().toLowerCase();
                return this.orders.filter((o) =>
                    (this.activeType === 'all' || o.type === this.activeType) &&
                    (this.status === 'all' || o.status === this.status) &&
                    (!q || `${o.code} ${o.title} ${o.type_label}`.toLowerCase().includes(q)) &&
                    (!this.dateStart || o.date >= this.dateStart) &&
                    (!this.dateEnd || o.date <= this.dateEnd)
                ).slice(0, this.perPage);
            },
            get modalBadgeText() {
                if (!this.modal) return '';
                if (this.modal.mode === 'reschedule') return 'Ajukan Perubahan Jadwal';
                if (this.modal.mode === 'refund') return 'Pengajuan Refund';
                return 'Pembayaran QRIS';
            },
            get modalTitle() {
                if (!this.modal) return '';
                if (this.modal.mode === 'reschedule') return `Reschedule · ${this.modal.order.code}`;
                if (this.modal.mode === 'refund') return `Refund · ${this.modal.order.code}`;
                return `Bayar QRIS · ${this.modal.order.code}`;
            },
            get modalBtnText() {
                if (!this.modal) return 'Konfirmasi';
                if (this.modal.mode === 'reschedule') return 'Ajukan Reschedule';
                if (this.modal.mode === 'refund') return 'Kirim Pengajuan Refund';
                return 'Saya Sudah Membayar';
            },
            showToast(msg) {
                this.toast = msg;
                setTimeout(() => { this.toast = ''; }, 3500);
            },
            confirmAction() {
                if (!this.modal) return;
                const target = this.modal.order;
                if (this.modal.mode === 'qris') {
                    target.status = 'Confirmed';
                    target.status_color = 'text-emerald-700';
                    target.can_pay_qris = false;
                    this.showToast(`Pembayaran ${target.code} berhasil dikonfirmasi.`);
                } else if (this.modal.mode === 'reschedule') {
                    this.showToast(`Permintaan reschedule ${target.code} telah dikirim.`);
                } else {
                    target.status = 'Refund Diajukan';
                    target.status_color = 'text-amber-700';
                    target.can_reschedule = false;
                    target.can_refund = false;
                    this.refundReason = '';
                    this.showToast(`Pengajuan refund ${target.code} sedang diproses.`);
                }
                this.modal = null;
            }
        };
    }
</script>
@endpush