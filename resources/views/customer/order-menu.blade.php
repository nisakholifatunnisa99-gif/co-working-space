@extends('layouts.customer')

@section('title', 'Pesan Menu — Dashboard Pangrango Space')

@php
    $roomTypes = $roomTypes ?? [
        'shared' => [
            'label' => 'Cafe',
            'desc'  => 'Dine-in area kafe · pilih nomor meja',
            'enabled' => true,
            'locations' => ['Area Cafe'],
            'seats' => [],
        ],
        'private' => [
            'label' => 'Coworking Space',
            'desc'  => 'Pemesanan ruangan belum diaktifkan',
            'enabled' => false,
            'locations' => [],
            'seats' => [],
        ],
    ];

    $categories = $categories ?? [
        ['slug' => 'semua', 'label' => 'Semua'],
    ];

    $menus = $menus ?? [];
@endphp

@push('styles')
<style>
    @keyframes orderCardIn {
        from { opacity: 0; transform: translateY(14px) scale(0.98); }
        to { opacity: 1; transform: translateY(0) scale(1); }
    }

    .order-card-animate {
        animation: orderCardIn 0.35s cubic-bezier(0.22, 1, 0.36, 1) both;
    }
</style>
@endpush

@section('content')
    @php
        $orderMenuConfig = [
            'roomData'   => $roomTypes,
            'storeUrl'   => route('customer.menu.store'),
            'historyUrl' => route('customer.orders'),
        ];
    @endphp
    <script type="application/json" id="order-menu-config">@json($orderMenuConfig)</script>

    <div
        x-data="{
            roomData: { shared: { label: 'Cafe', enabled: true, locations: ['Area Cafe'], seats: [] }, private: { label: 'Coworking Space', enabled: false, locations: [], seats: [] } },
            storeUrl: '',
            historyUrl: '',
            roomType: 'shared',
            location: 'Area Cafe',
            seat: '',
            category: 'semua',
            search: '',
            paymentMethod: 'e_wallet',
            paymentChannel: 'GoPay',
            paymentOptions: {
                kartu_bank: {
                    label: 'Kartu Bank',
                    desc: 'Debit, Kredit & Virtual Account via Midtrans',
                    channels: ['BCA', 'Mandiri', 'BNI', 'BRI', 'Visa / Mastercard']
                },
                e_wallet: {
                    label: 'E-Wallet',
                    desc: 'Dompet digital & QRIS via Midtrans',
                    channels: ['GoPay', 'QRIS', 'DANA', 'OVO', 'ShopeePay']
                }
            },
            checkoutOpen: false,
            submitting: false,
            errorMsg: '',
            toast: '',
            lastOrderCode: '',
            cart: [],
            init() {
                const el = document.getElementById('order-menu-config');
                if (el) {
                    const cfg = JSON.parse(el.textContent || '{}');
                    if (cfg.roomData) this.roomData = cfg.roomData;
                    this.storeUrl = cfg.storeUrl || '';
                    this.historyUrl = cfg.historyUrl || '';
                }
                const shared = this.roomData.shared || { locations: ['Area Cafe'], seats: [] };
                this.location = shared.locations?.[0] || 'Area Cafe';
                this.seat = (shared.seats || []).find((s) => !s.booked)?.code || '';
            },
            get currentRoom() { return this.roomData[this.roomType] || this.roomData.shared; },
            get availableSeatsCount() { return (this.currentRoom?.seats || []).filter((s) => !s.booked).length; },
            get seatLabel() { return this.seat ? `Kursi ${this.seat}` : 'Tanpa Kursi'; },
            get cartTotal() { return this.cart.reduce((sum, i) => sum + i.price * i.qty, 0); },
            get currentPaymentMeta() { return this.paymentOptions[this.paymentMethod] || this.paymentOptions.e_wallet; },
            get visibleMenusCount() {
                const q = this.search.trim().toLowerCase();
                return Array.from(this.$refs.menuGrid?.querySelectorAll('[data-category]') || [])
                    .filter((el) => (this.category === 'semua' || el.dataset.category === this.category) && (!q || el.dataset.search.includes(q)))
                    .length;
            },
            formatRupiah(n) { return 'Rp' + new Intl.NumberFormat('id-ID').format(Number(n) || 0); },
            setRoomType(type) {
                const data = this.roomData[type];
                if (!data || data.enabled === false) return;
                this.roomType = type;
                const avail = (data.seats || []).filter((s) => !s.booked);
                if (!avail.some((s) => s.code === this.seat)) this.seat = avail[0]?.code || '';
                this.$nextTick(() => { this.location = data.locations?.[0] || 'Area Cafe'; });
            },
            selectPaymentMethod(method) {
                if (!this.paymentOptions[method]) return;
                this.paymentMethod = method;
                this.paymentChannel = this.paymentOptions[method].channels[0];
                this.errorMsg = '';
            },
            matches(cat, searchText) {
                const q = this.search.trim().toLowerCase();
                return (this.category === 'semua' || cat === this.category) && (!q || searchText.includes(q));
            },
            addToCart(item) {
                const found = this.cart.find((i) => i.id === item.id);
                if (found) found.qty++;
                else this.cart.push({ ...item, qty: 1 });
                this.errorMsg = '';
            },
            updateQty(idx, delta) {
                this.cart[idx].qty += delta;
                if (this.cart[idx].qty <= 0) this.cart.splice(idx, 1);
            },
            openCheckout() {
                if (this.cart.length === 0) {
                    this.toast = 'Pilih minimal 1 menu terlebih dahulu dengan klik + Tambah.';
                    this.lastOrderCode = '';
                    setTimeout(() => { if (!this.lastOrderCode) this.toast = ''; }, 3000);
                    return;
                }
                this.errorMsg = '';
                this.checkoutOpen = true;
            },
            async completeOrder() {
                if (this.submitting || !this.cart.length) return;
                this.submitting = true;
                this.errorMsg = '';
                try {
                    const res = await fetch(this.storeUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content || ''
                        },
                        body: JSON.stringify({
                            room_type: 'shared',
                            location: this.location,
                            seat: this.seat || null,
                            payment_method: this.paymentMethod,
                            payment_channel: this.paymentChannel,
                            items: this.cart.map((i) => ({ id: String(i.id), qty: Number(i.qty) }))
                        })
                    });
                    const data = await res.json();
                    if (!res.ok || !data.ok) {
                        const firstErr = data?.errors ? Object.values(data.errors).flat()[0] : null;
                        this.errorMsg = firstErr || data.message || 'Gagal menyimpan pesanan menu. Silakan coba lagi.';
                        return;
                    }
                    this.cart = [];
                    this.checkoutOpen = false;
                    this.lastOrderCode = data.kode_transaksi || '';
                    this.toast = data.message || 'Pesanan menu berhasil dibuat!';
                    setTimeout(() => { this.toast = ''; this.lastOrderCode = ''; }, 6500);
                } catch (e) {
                    this.errorMsg = 'Terjadi kesalahan jaringan saat menyimpan pesanan.';
                } finally {
                    this.submitting = false;
                }
            }
        }"
        @keydown.escape.window="checkoutOpen = false"
    >
    {{-- ================= HEADER & SEARCH BAR ================= --}}
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 animate-fade-up">
        <div>
            <h1 class="font-sans text-2xl sm:text-[28px] font-extrabold text-[#1B3800] tracking-tight">
                Pesan Menu (Minuman &amp; Makanan)
            </h1>
            <p class="mt-1 font-body text-xs text-slate-500">
                Pilih kopi, minuman non-kopi, pastry, dan makanan utama langsung ke
                <span x-text="`${location} · ${seatLabel}`" class="font-semibold text-[#1B3800]"></span>
            </p>
        </div>

        {{-- Search Input --}}
        <div class="relative w-full md:w-72 shrink-0">
            <span class="absolute inset-y-0 left-3.5 flex items-center text-slate-400 pointer-events-none">
                <iconify-icon icon="lucide:search" width="16" height="16"></iconify-icon>
            </span>
            <input
                x-model="search"
                type="text"
                placeholder="Cari menu makanan atau minuman"
                class="w-full pl-10 pr-4 py-2.5 rounded-full border border-slate-300 bg-[#F8FAF4] font-body text-xs text-[#333333] placeholder:text-slate-400 focus:outline-none focus:bg-white focus:border-[#94DD22] focus:ring-2 focus:ring-[#94DD22]/25 transition-all"
            >
        </div>
    </div>

    {{-- ================= LAYOUT 2 KOLOM: KONTEN MENU (KIRI) & KERANJANG (KANAN) ================= --}}
    <div class="mt-6 grid grid-cols-1 xl:grid-cols-12 gap-6 items-start">

        {{-- KOLOM KIRI (8/12): PILIH LOKASI + TAB KATEGORI + GRID MENU --}}
        <div class="xl:col-span-8 space-y-6">

            {{-- Box Detail Layanan & Lokasi Ruangan --}}
            <div class="rounded-2xl border border-[#C3E69A] bg-[#F7FAF1] p-5 sm:p-6 animate-fade-up">
                <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3">
                    <div>
                        <h2 class="font-sans text-sm sm:text-base font-extrabold text-[#1B3800]">
                            Detail Layanan &amp; Lokasi Ruangan
                        </h2>
                        <p class="mt-0.5 font-body text-xs text-slate-600">
                            Pilih jenis layanan dan lokasi ruangan yang ingin Anda gunakan.
                        </p>
                    </div>

                    <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-[#E2F4C7] text-[#1B3800] font-body text-[11px] font-semibold shrink-0">
                        <iconify-icon icon="lucide:map-pin" width="14" height="14" class="shrink-0"></iconify-icon>
                        <span x-text="`Cafe · ${location} · ${seatLabel}`"></span>
                    </span>
                </div>

                {{-- Jenis Ruangan --}}
                <div class="mt-4">
                    <span class="block font-sans text-xs font-bold text-[#1B3800] mb-2">
                        Jenis Layanan
                    </span>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <button
                            type="button"
                            @click="setRoomType('shared')"
                            :class="roomType === 'shared' ? 'border-2 border-[#1B3800]' : 'border border-slate-200 hover:border-[#94DD22]'"
                            class="flex items-center gap-3 p-3.5 rounded-xl bg-white text-left transition-all cursor-pointer"
                        >
                            <span
                                :class="roomType === 'shared' ? 'bg-[#1B3800] text-[#94DD22]' : 'bg-slate-100 text-[#1B3800]'"
                                class="w-9 h-9 rounded-lg flex items-center justify-center shrink-0 transition-colors"
                            >
                                <iconify-icon icon="lucide:coffee" width="16" height="16"></iconify-icon>
                            </span>
                            <div>
                                <span class="block font-sans text-xs font-bold text-[#1B3800]">Cafe</span>
                                <span class="block font-body text-[11px] text-slate-500">Dine-in area kafe &middot; pilih nomor meja</span>
                            </div>
                        </button>

                        <button
                            type="button"
                            disabled
                            aria-disabled="true"
                            title="Pemesanan ruangan Coworking Space belum diaktifkan pada halaman pesan menu"
                            class="flex items-center gap-3 p-3.5 rounded-xl bg-slate-50 border border-dashed border-slate-300 text-left opacity-65 cursor-not-allowed"
                        >
                            <span class="w-9 h-9 rounded-lg flex items-center justify-center shrink-0 bg-slate-200 text-slate-500">
                                <iconify-icon icon="lucide:layout-grid" width="16" height="16"></iconify-icon>
                            </span>
                            <div class="min-w-0 flex-1">
                                <div class="flex items-center gap-2">
                                    <span class="block font-sans text-xs font-bold text-slate-500">Coworking Space</span>
                                    <span class="px-2 py-0.5 rounded-full bg-slate-200 text-slate-600 font-sans text-[10px] font-bold">Belum Aktif</span>
                                </div>
                                <span class="block font-body text-[11px] text-slate-400">Pemesanan ruangan belum diaktifkan</span>
                            </div>
                        </button>
                    </div>
                </div>

                {{-- Pilih Lokasi Ruangan --}}
                <div class="mt-4">
                    <label for="location-select" class="block font-sans text-xs font-bold text-[#1B3800] mb-1.5">
                        Pilih Lokasi Ruangan
                    </label>
                    <select
                        id="location-select"
                        x-model="location"
                        class="w-full sm:w-80 px-4 py-2.5 rounded-xl border border-slate-300 bg-white font-body text-xs text-[#333333] focus:outline-none focus:border-[#94DD22] cursor-pointer"
                    >
                        <template x-for="loc in currentRoom.locations" :key="loc">
                            <option :value="loc" :selected="loc === location" x-text="loc"></option>
                        </template>
                    </select>
                </div>

                {{-- Pilih Tempat Duduk --}}
                <div class="mt-4">
                    <div class="flex items-center gap-4 mb-2">
                        <span class="font-sans text-xs font-bold text-[#1B3800]">Pilih Tempat Duduk</span>
                        <span x-text="`Tersedia: ${availableSeatsCount} kursi`" class="font-body text-[11px] text-slate-500"></span>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <template x-for="s in currentRoom.seats" :key="s.code">
                            <button
                                type="button"
                                :disabled="s.booked"
                                @click="if (!s.booked) seat = s.code"
                                :class="s.booked
                                    ? 'bg-slate-200/70 border-slate-200 text-slate-400 cursor-not-allowed'
                                    : (seat === s.code ? 'bg-[#1B3800] border-[#1B3800] text-white shadow-xs cursor-pointer' : 'bg-white border-slate-300 text-[#1B3800] hover:border-[#94DD22] cursor-pointer')"
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border text-[11px] font-bold transition-all"
                            >
                                <iconify-icon icon="lucide:armchair" width="14" height="14" class="shrink-0"></iconify-icon>
                                <span x-text="s.code"></span>
                            </button>
                        </template>
                    </div>
                </div>
            </div>

            {{-- Tab Kategori Menu --}}
            <div class="flex flex-wrap items-center gap-2" role="tablist" aria-label="Kategori Menu">
                @foreach ($categories as $cat)
                    <button
                        type="button"
                        role="tab"
                        @click="category = @js($cat['slug'])"
                        :class="category === @js($cat['slug'])
                            ? 'bg-[#1B3800] text-white font-bold shadow-2xs'
                            : 'bg-[#F4F6EE] text-[#333333] font-medium hover:bg-[#94DD22]/25 hover:text-[#1B3800]'"
                        class="px-4 py-1.5 rounded-full text-xs transition-all duration-200 cursor-pointer"
                    >
                        {{ $cat['label'] }}
                    </button>
                @endforeach
            </div>

            {{-- Grid Kartu Menu (2 Kolom) --}}
            <div x-ref="menuGrid" class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                @foreach ($menus as $item)
                    @php
                        $catSlug = $item->category_slug ?? \Illuminate\Support\Str::slug($item->category);
                        $searchStr = \Illuminate\Support\Str::lower($item->name . ' ' . $item->description . ' ' . $item->category);
                    @endphp
                    <article
                        x-show="matches(@js($catSlug), @js($searchStr))"
                        x-transition.opacity.duration.200ms
                        class="order-menu-card bg-white rounded-2xl border border-slate-300 hover:border-[#94DD22] overflow-hidden shadow-2xs hover:shadow-lg transition-all duration-300 flex flex-col justify-between group"
                        data-category="{{ $catSlug }}"
                        data-search="{{ $searchStr }}"
                    >
                        <div>
                            <div class="h-48 overflow-hidden bg-slate-100">
                                <img
                                    src="{{ $item->image }}"
                                    alt="{{ $item->name }}"
                                    loading="lazy"
                                    class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500"
                                >
                            </div>

                            <div class="p-4 sm:p-5 pb-2">
                                <h3 class="font-sans text-base sm:text-lg font-bold text-[#1B3800]">
                                    {{ $item->name }}
                                </h3>
                                <p class="mt-1 font-body text-xs text-[#333333] leading-[1.5]">
                                    {{ $item->description }}
                                </p>
                            </div>
                        </div>

                        <div class="px-4 sm:px-5 pb-4 sm:pb-5 pt-3 flex items-center justify-between gap-2">
                            <p class="font-sans text-lg sm:text-xl font-extrabold text-[#1B3800]">
                                Rp {{ number_format((int) $item->price, 0, ',', '.') }}
                            </p>

                            <button
                                type="button"
                                @click="addToCart({ id: @js($item->id), name: @js($item->name), price: {{ (int) $item->price }} })"
                                class="inline-flex items-center gap-1 px-4 py-2 rounded-full bg-[#94DD22] hover:bg-[#83CA10] text-[#1B3800] font-sans font-bold text-xs shadow-2xs transition-all hover:scale-105 active:scale-95 cursor-pointer"
                            >
                                + Tambah
                            </button>
                        </div>
                    </article>
                @endforeach
            </div>

            {{-- Empty State Search --}}
            <div x-cloak x-show="visibleMenusCount === 0" class="py-12 px-6 rounded-2xl border border-dashed border-[#C3E69A] bg-lime-50/40 text-center">
                <p class="font-sans text-sm font-bold text-[#1B3800]">Menu tidak ditemukan</p>
                <p class="mt-1 font-body text-xs text-slate-500">Coba kata kunci lain atau pilih kategori Semua.</p>
            </div>
        </div>

        {{-- KOLOM KANAN (4/12): KERANJANG PESANAN STICKY --}}
        <aside class="xl:col-span-4 xl:sticky xl:top-6">
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <h2 class="font-sans text-base font-extrabold text-[#1B3800]">
                            Keranjang Pesanan
                        </h2>
                        <p x-text="`Antar ke ${location} · ${seatLabel}`" class="mt-0.5 font-body text-[11px] text-slate-500"></p>
                    </div>

                    <button
                        @click="cart = []"
                        type="button"
                        class="font-body text-[11px] font-semibold text-red-500 hover:text-red-700 hover:underline cursor-pointer"
                    >
                        Kosongkan
                    </button>
                </div>

                {{-- Daftar Item Keranjang --}}
                <div x-show="cart.length > 0" class="mt-4 divide-y divide-slate-100">
                    <template x-for="(item, idx) in cart" :key="item.id">
                        <div class="py-3 flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <p x-text="item.name" class="font-sans text-xs font-bold text-[#1B3800] truncate"></p>
                                <p x-text="formatRupiah(item.price)" class="font-body text-[11px] text-slate-500 mt-0.5"></p>
                            </div>

                            <div class="flex items-center gap-2 shrink-0">
                                <button
                                    type="button"
                                    @click="updateQty(idx, -1)"
                                    class="w-6 h-6 rounded-full bg-[#94DD22] hover:bg-[#83CA10] text-[#1B3800] font-bold text-xs flex items-center justify-center cursor-pointer active:scale-90 transition-transform"
                                >-</button>
                                <span x-text="item.qty" class="w-4 text-center font-sans text-xs font-bold text-[#1B3800]"></span>
                                <button
                                    type="button"
                                    @click="updateQty(idx, 1)"
                                    class="w-6 h-6 rounded-full bg-[#94DD22] hover:bg-[#83CA10] text-[#1B3800] font-bold text-xs flex items-center justify-center cursor-pointer active:scale-90 transition-transform"
                                >+</button>
                            </div>
                        </div>
                    </template>
                </div>

                {{-- Empty State Keranjang --}}
                <div x-cloak x-show="cart.length === 0" class="py-8 text-center font-body text-xs text-slate-400">
                    Keranjang masih kosong.<br>Klik <span class="font-semibold text-[#1B3800]">+ Tambah</span> untuk memilih menu.
                </div>

                {{-- Metode Pembayaran (Midtrans Ready) --}}
                <div class="mt-4 pt-3 border-t border-slate-200 space-y-2.5">
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-sans text-xs font-bold text-[#1B3800]">Metode Pembayaran</span>
                        <span class="px-2 py-0.5 rounded-full bg-[#F4F6EE] border border-[#C3E69A] font-body text-[10px] font-semibold text-[#1B3800]">
                            Midtrans Ready
                        </span>
                    </div>

                    <div class="grid grid-cols-2 gap-2">
                        <button
                            type="button"
                            @click="selectPaymentMethod('kartu_bank')"
                            :class="paymentMethod === 'kartu_bank' ? 'border-2 border-[#1B3800] bg-[#F7FAF1]' : 'border border-slate-200 bg-white hover:border-[#94DD22]'"
                            class="p-2.5 rounded-xl text-left transition-all cursor-pointer flex items-center gap-2"
                        >
                            <span
                                :class="paymentMethod === 'kartu_bank' ? 'bg-[#1B3800] text-[#94DD22]' : 'bg-slate-100 text-[#1B3800]'"
                                class="w-7 h-7 rounded-lg flex items-center justify-center shrink-0 transition-colors"
                            >
                                <iconify-icon icon="lucide:credit-card" width="14" height="14"></iconify-icon>
                            </span>
                            <div class="min-w-0">
                                <span class="block font-sans text-[11px] font-bold text-[#1B3800] truncate">Kartu Bank</span>
                                <span class="block font-body text-[10px] text-slate-500 truncate">Debit / VA</span>
                            </div>
                        </button>

                        <button
                            type="button"
                            @click="selectPaymentMethod('e_wallet')"
                            :class="paymentMethod === 'e_wallet' ? 'border-2 border-[#1B3800] bg-[#F7FAF1]' : 'border border-slate-200 bg-white hover:border-[#94DD22]'"
                            class="p-2.5 rounded-xl text-left transition-all cursor-pointer flex items-center gap-2"
                        >
                            <span
                                :class="paymentMethod === 'e_wallet' ? 'bg-[#1B3800] text-[#94DD22]' : 'bg-slate-100 text-[#1B3800]'"
                                class="w-7 h-7 rounded-lg flex items-center justify-center shrink-0 transition-colors"
                            >
                                <iconify-icon icon="lucide:wallet" width="14" height="14"></iconify-icon>
                            </span>
                            <div class="min-w-0">
                                <span class="block font-sans text-[11px] font-bold text-[#1B3800] truncate">E-Wallet</span>
                                <span class="block font-body text-[10px] text-slate-500 truncate">GoPay / QRIS</span>
                            </div>
                        </button>
                    </div>

                    <div class="flex flex-wrap gap-1.5">
                        <template x-for="ch in currentPaymentMeta.channels" :key="ch">
                            <button
                                type="button"
                                @click="paymentChannel = ch"
                                :class="paymentChannel === ch ? 'bg-[#1B3800] text-white border-[#1B3800]' : 'bg-white text-slate-600 border-slate-200 hover:border-[#94DD22]'"
                                class="px-2.5 py-1 rounded-lg border font-body text-[10px] font-semibold transition-all cursor-pointer"
                                x-text="ch"
                            ></button>
                        </template>
                    </div>
                </div>

                {{-- Total Bayar --}}
                <div class="mt-4 pt-3 border-t border-slate-200 flex items-center justify-between gap-2">
                    <span class="font-body text-xs font-medium text-slate-500">Total Bayar</span>
                    <span x-text="formatRupiah(cartTotal)" class="font-sans text-xl font-extrabold text-[#1B3800]"></span>
                </div>

                {{-- Tombol Bayar & Pesan Sekarang --}}
                <button
                    @click="openCheckout()"
                    type="button"
                    :class="cart.length === 0 ? 'bg-[#94DD22]/55 text-[#1B3800]/75 hover:bg-[#94DD22]/75' : 'bg-[#94DD22] hover:bg-[#83CA10] text-[#1B3800] shadow-sm hover:scale-[1.01]'"
                    class="mt-4 w-full py-3 px-5 rounded-full font-sans font-bold text-xs sm:text-sm transition-all active:scale-95 cursor-pointer"
                >
                    Bayar &amp; Pesan Sekarang
                </button>
            </div>
        </aside>

    </div>

    {{-- ================= TOAST NOTIFIKASI (1 ROOT ELEMENT PER TELEPORT) ================= --}}
    <template x-teleport="body">
        <div
            x-cloak
            x-show="toast"
            x-transition
            class="fixed top-5 right-5 z-[60] max-w-sm rounded-2xl border border-[#C3E69A] bg-[#1B3800] text-white px-4 py-3 shadow-xl flex items-start gap-3"
        >
            <span class="w-6 h-6 rounded-full bg-[#94DD22] text-[#1B3800] flex items-center justify-center shrink-0 mt-0.5">
                <iconify-icon icon="lucide:check" width="14" height="14"></iconify-icon>
            </span>
            <div class="space-y-1 min-w-0">
                <p x-text="toast" class="font-body text-xs font-medium leading-snug"></p>
                <a
                    x-show="lastOrderCode && historyUrl"
                    :href="historyUrl"
                    class="inline-flex items-center gap-1 font-sans text-[11px] font-bold text-[#94DD22] hover:underline"
                >
                    <span>Lihat di Riwayat Pesanan</span>
                    <iconify-icon icon="lucide:arrow-right" width="12" height="12"></iconify-icon>
                </a>
            </div>
        </div>
    </template>

    {{-- ================= MODAL KONFIRMASI & PEMBAYARAN PESANAN ================= --}}
    <template x-teleport="body">
        <div
            x-cloak
            x-show="checkoutOpen"
            x-transition.opacity
            @click.self="checkoutOpen = false"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/55 backdrop-blur-xs p-4"
        >
            <div x-show="checkoutOpen" x-transition class="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl max-h-[90vh] overflow-y-auto">
                <div class="flex items-center justify-between">
                    <span class="px-3 py-1 rounded-full bg-[#94DD22]/30 text-[#1B3800] text-[11px] font-bold">
                        Konfirmasi &amp; Pembayaran Menu
                    </span>
                    <button @click="checkoutOpen = false" type="button" class="w-8 h-8 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-700 flex items-center justify-center cursor-pointer">
                        <iconify-icon icon="lucide:x" width="16" height="16"></iconify-icon>
                    </button>
                </div>

                <h3 class="mt-4 font-sans text-xl font-extrabold text-[#1B3800]">
                    Ringkasan Pesanan Anda
                </h3>
                <p x-text="`Diantar ke ${location} · ${seatLabel}`" class="mt-1 font-body text-xs text-slate-600"></p>

                <div class="mt-4 p-4 rounded-2xl bg-[#F7FAF1] border border-[#C3E69A] space-y-2 text-xs font-body">
                    <template x-for="item in cart" :key="item.id">
                        <div class="flex justify-between gap-2 text-[#1B3800]">
                            <span x-text="`${item.qty}x ${item.name}`"></span>
                            <span class="font-bold" x-text="formatRupiah(item.price * item.qty)"></span>
                        </div>
                    </template>
                </div>

                {{-- Pilih Metode Pembayaran di Modal --}}
                <div class="mt-4 space-y-2.5">
                    <div class="flex items-center justify-between">
                        <span class="font-sans text-xs font-bold text-[#1B3800]">Pilih Metode Pembayaran</span>
                        <span class="font-body text-[10px] font-semibold text-[#5b8e09]">Gateway Midtrans</span>
                    </div>

                    <div class="grid grid-cols-2 gap-2.5">
                        <button
                            type="button"
                            @click="selectPaymentMethod('kartu_bank')"
                            :class="paymentMethod === 'kartu_bank' ? 'border-2 border-[#1B3800] bg-[#F7FAF1]' : 'border border-slate-200 bg-white hover:border-[#94DD22]'"
                            class="p-3 rounded-xl text-left transition-all cursor-pointer flex items-center gap-2.5"
                        >
                            <span
                                :class="paymentMethod === 'kartu_bank' ? 'bg-[#1B3800] text-[#94DD22]' : 'bg-slate-100 text-[#1B3800]'"
                                class="w-8 h-8 rounded-lg flex items-center justify-center shrink-0"
                            >
                                <iconify-icon icon="lucide:credit-card" width="16" height="16"></iconify-icon>
                            </span>
                            <div>
                                <span class="block font-sans text-xs font-bold text-[#1B3800]">Kartu Bank</span>
                                <span class="block font-body text-[10px] text-slate-500">Debit / Kredit / VA</span>
                            </div>
                        </button>

                        <button
                            type="button"
                            @click="selectPaymentMethod('e_wallet')"
                            :class="paymentMethod === 'e_wallet' ? 'border-2 border-[#1B3800] bg-[#F7FAF1]' : 'border border-slate-200 bg-white hover:border-[#94DD22]'"
                            class="p-3 rounded-xl text-left transition-all cursor-pointer flex items-center gap-2.5"
                        >
                            <span
                                :class="paymentMethod === 'e_wallet' ? 'bg-[#1B3800] text-[#94DD22]' : 'bg-slate-100 text-[#1B3800]'"
                                class="w-8 h-8 rounded-lg flex items-center justify-center shrink-0"
                            >
                                <iconify-icon icon="lucide:wallet" width="16" height="16"></iconify-icon>
                            </span>
                            <div>
                                <span class="block font-sans text-xs font-bold text-[#1B3800]">E-Wallet</span>
                                <span class="block font-body text-[10px] text-slate-500">GoPay / QRIS / DANA</span>
                            </div>
                        </button>
                    </div>

                    <div class="flex flex-wrap gap-1.5">
                        <template x-for="ch in currentPaymentMeta.channels" :key="ch">
                            <button
                                type="button"
                                @click="paymentChannel = ch"
                                :class="paymentChannel === ch ? 'bg-[#1B3800] text-white border-[#1B3800]' : 'bg-slate-50 text-slate-700 border-slate-200 hover:border-[#94DD22]'"
                                class="px-3 py-1 rounded-full border font-body text-[11px] font-semibold transition-all cursor-pointer"
                                x-text="ch"
                            ></button>
                        </template>
                    </div>
                </div>

                <div x-cloak x-show="errorMsg" class="mt-3 p-3 rounded-xl bg-red-50 border border-red-200 text-red-700 font-body text-xs" x-text="errorMsg"></div>

                <div class="mt-4 pt-3 border-t border-slate-200 flex items-center justify-between">
                    <div>
                        <span class="block font-body text-xs font-semibold text-slate-600">Total Pembayaran</span>
                        <span class="block font-body text-[10px] text-slate-500" x-text="`${currentPaymentMeta.label} · ${paymentChannel}`"></span>
                    </div>
                    <span x-text="formatRupiah(cartTotal)" class="font-sans text-xl font-extrabold text-[#1B3800]"></span>
                </div>

                <button
                    @click="completeOrder()"
                    :disabled="submitting"
                    type="button"
                    class="mt-5 w-full py-3 rounded-full bg-[#1B3800] hover:bg-[#274f02] disabled:opacity-60 text-white font-sans font-bold text-sm transition-colors cursor-pointer"
                >
                    <span x-text="submitting ? 'Memproses Pembayaran...' : `Bayar Sekarang (${paymentChannel})`">Bayar Sekarang</span>
                </button>
            </div>
        </div>
    </template>
    </div>
@endsection