@extends(app(\App\Services\RolePermissionService::class)->layoutForUser(auth()->user(), 'layouts.kasir'))

@php
    $kasirDate = $kasirDate ?? \Carbon\Carbon::now()->locale('id')->translatedFormat('l, j F Y') . ' · Jl. Pinus Tinggi No. 27, Bogor';
    $categories = $categories ?? [['slug' => 'semua', 'label' => 'Semua']];
    $catalogItems = $catalogItems ?? [];
    $initialCategory = $initialCategory ?? 'semua';
    $initialCart = $initialCart ?? [];
    $nextOrderCode = $nextOrderCode ?? ('KSR-'.\Carbon\Carbon::now('Asia/Jakarta')->format('ymd').'-0001');
    $persenPajak = (float) ($persenPajak ?? 0);

    $posPayload = [
        'initialCategory' => $initialCategory,
        'orderCode' => $nextOrderCode,
        'catalog' => $catalogItems,
        'initialCart' => $initialCart,
        'persenPajak' => $persenPajak,
        'draftUrl' => route('kasir.menu.checkout.draft'),
    ];
@endphp

@section('title', 'Transaksi Menu Kasir — Pangrango Space')

@section('content')
    <script type="application/json" id="kasir-menu-pos-data">@json($posPayload)</script>

    <div
        x-data="{
            search: '',
            activeCategory: 'semua',
            orderCode: '',
            persenPajak: 0,
            draftUrl: '',
            catalog: [],
            cart: [],
            previewItem: null,
            submitting: false,
            errorMessage: '',
            init() {
                const el = document.getElementById('kasir-menu-pos-data');
                if (!el) return;
                const data = JSON.parse(el.textContent || '{}');
                this.activeCategory = data.initialCategory || 'semua';
                this.orderCode = data.orderCode || '';
                this.persenPajak = Number(data.persenPajak) || 0;
                this.draftUrl = data.draftUrl || '';
                this.catalog = Array.isArray(data.catalog) ? data.catalog : [];

                const rawDraft = Array.isArray(data.initialCart) ? data.initialCart : [];
                const restored = [];
                for (const entry of rawDraft) {
                    const found = this.catalog.find((item) => item.id === entry.id);
                    const qty = Math.max(0, Math.min(99, Number(entry.qty) || 0));
                    if (found && qty > 0) {
                        restored.push({
                            id: found.id,
                            name: found.name,
                            price: found.price,
                            qty,
                            item_type: found.item_type,
                        });
                    }
                }
                this.cart = restored;
            },
            get filteredCatalog() {
                const q = this.search.trim().toLowerCase();
                return this.catalog.filter((item) => {
                    const matchCat = this.activeCategory === 'semua' || item.category === this.activeCategory;
                    const matchSearch = !q || `${item.name} ${item.desc}`.toLowerCase().includes(q);
                    return matchCat && matchSearch;
                });
            },
            get totalItemsCount() {
                return this.cart.reduce((sum, item) => sum + item.qty, 0);
            },
            get subtotal() {
                return this.cart.reduce((sum, item) => sum + item.price * item.qty, 0);
            },
            get estimatedTax() {
                return Math.round(this.subtotal * (this.persenPajak / 100));
            },
            get estimatedTotal() {
                return this.subtotal + this.estimatedTax;
            },
            itemQty(id) {
                const found = this.cart.find((c) => c.id === id);
                return found ? found.qty : 0;
            },
            formatRupiah(n) {
                return 'Rp ' + new Intl.NumberFormat('id-ID').format(Number(n) || 0);
            },
            addToCart(item) {
                this.errorMessage = '';
                const found = this.cart.find((c) => c.id === item.id);
                if (found) {
                    if (found.qty < 99) found.qty += 1;
                } else {
                    this.cart.push({
                        id: item.id,
                        name: item.name,
                        price: item.price,
                        qty: 1,
                        item_type: item.item_type,
                    });
                }
            },
            incrementQty(id) {
                const found = this.cart.find((c) => c.id === id);
                if (found && found.qty < 99) found.qty += 1;
            },
            decrementQty(id) {
                const idx = this.cart.findIndex((c) => c.id === id);
                if (idx === -1) return;
                if (this.cart[idx].qty > 1) this.cart[idx].qty -= 1;
                else this.cart.splice(idx, 1);
            },
            resetCart() {
                this.cart = [];
                this.errorMessage = '';
            },
            async proceedToCheckout() {
                if (this.cart.length === 0 || this.submitting) return;
                this.submitting = true;
                this.errorMessage = '';

                try {
                    const token = document.querySelector('meta[name=csrf-token]')?.getAttribute('content') || '';
                    const response = await fetch(this.draftUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': token,
                        },
                        body: JSON.stringify({
                            items: this.cart.map((c) => ({ id: c.id, qty: c.qty })),
                        }),
                    });

                    const payload = await response.json().catch(() => ({}));
                    if (!response.ok || !payload.ok || !payload.redirect_url) {
                        this.errorMessage = payload.message || 'Gagal menyiapkan halaman checkout.';
                        this.submitting = false;
                        return;
                    }

                    window.location.href = payload.redirect_url;
                } catch (e) {
                    this.errorMessage = 'Terjadi gangguan koneksi. Silakan coba lagi.';
                    this.submitting = false;
                }
            }
        }"
        @keydown.escape.window="previewItem = null"
        class="space-y-5 pg-calm-catalog"
    >

        @if (session('warning'))
            <div class="rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs font-medium text-amber-800 flex items-center gap-2">
                <iconify-icon icon="lucide:alert-circle" width="16" height="16" class="shrink-0"></iconify-icon>
                <span>{{ session('warning') }}</span>
            </div>
        @endif

        {{-- Header & Search --}}
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 pb-4 border-b border-slate-200/80">
            <div>
                <div class="flex items-center gap-2.5 flex-wrap">
                    <h1 class="font-sans text-2xl sm:text-3xl font-extrabold text-[#1B3800] tracking-tight">
                        Transaksi Menu
                    </h1>
                    <span class="px-3 py-1 rounded-full bg-[#D7F59E] text-[#1B3800] font-sans text-[11px] font-bold">
                        POS Cafe &amp; Paket
                    </span>
                </div>
                <p class="mt-0.5 font-body text-xs text-slate-500">{{ $kasirDate }}</p>
            </div>

            <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5">
                <div class="relative w-full sm:w-64">
                    <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none">
                        <iconify-icon icon="lucide:search" width="16" height="16" class="block"></iconify-icon>
                    </span>
                    <input
                        x-model="search"
                        type="search"
                        placeholder="Cari kopi, makanan, paket..."
                        class="w-full pl-9 pr-4 py-2 rounded-full bg-[#F4F6EE] text-xs text-[#333333] placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-[#94DD22]"
                    >
                </div>

                <a
                    href="{{ route('kasir.rooms') }}"
                    wire:navigate
                    class="inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-full border border-[#1B3800]/20 bg-[#F4F6EE] hover:bg-[#D7F59E] text-[#1B3800] font-sans text-xs font-bold transition-colors shrink-0"
                >
                    <iconify-icon icon="lucide:door-open" width="14" height="14" class="block"></iconify-icon>
                    <span>Transaksi Ruangan</span>
                </a>
            </div>
        </div>

        {{-- Filter Kategori --}}
        <div class="flex flex-wrap items-center gap-2">
            @foreach ($categories as $cat)
                <button
                    @click="activeCategory = '{{ $cat['slug'] }}'"
                    :class="activeCategory === '{{ $cat['slug'] }}'
                        ? 'bg-[#1B3800] text-white border-[#1B3800]'
                        : 'bg-white text-slate-600 border-slate-200 hover:border-[#1B3800] hover:text-[#1B3800]'"
                    type="button"
                    class="px-3.5 py-1.5 rounded-full border font-sans text-xs font-semibold transition-colors cursor-pointer"
                >
                    {{ $cat['label'] }}
                </button>
            @endforeach
        </div>

        {{-- Grid Katalog & Panel Keranjang --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

            {{-- Katalog Menu & Paket (Kiri — Baris Ringkas Horizontal + Preview Foto) --}}
            <div class="lg:col-span-8 space-y-2.5">
                <template x-for="item in filteredCatalog" :key="item.id">
                    <div
                        :class="itemQty(item.id) > 0 ? 'border-[#94DD22] bg-[#F8FAF4]/70' : 'border-slate-200 bg-white hover:border-[#94DD22]'"
                        class="rounded-2xl border px-3.5 sm:px-4 py-3 flex items-center justify-between gap-3 sm:gap-4 transition-all hover:shadow-xs"
                    >
                        {{-- Kiri: Thumbnail Klik untuk Preview + Info Menu --}}
                        <div class="flex items-center gap-3 min-w-0 flex-1">
                            <button
                                type="button"
                                @click.stop="previewItem = item"
                                title="Lihat preview foto"
                                class="relative w-12 h-12 rounded-xl overflow-hidden bg-[#F4F6EE] border border-slate-200/80 shrink-0 group/thumb cursor-pointer"
                            >
                                <img
                                    :src="item.image"
                                    :alt="item.name"
                                    x-on:error="$el.src = item.fallback"
                                    class="w-full h-full object-cover"
                                >
                                <span class="absolute inset-0 bg-[#1B3800]/45 opacity-0 group-hover/thumb:opacity-100 transition-opacity flex items-center justify-center text-white">
                                    <iconify-icon icon="lucide:eye" width="15" height="15"></iconify-icon>
                                </span>
                            </button>

                            <div class="min-w-0 flex-1">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <h3 class="font-sans text-sm font-bold text-[#1B3800] truncate" x-text="item.name"></h3>
                                    <span
                                        x-show="item.item_type === 'paket'"
                                        class="px-2 py-0.5 rounded-full bg-[#1B3800] text-[#94DD22] font-sans text-[10px] font-bold shrink-0"
                                    >
                                        Paket
                                    </span>
                                    <span
                                        x-show="itemQty(item.id) > 0"
                                        class="px-2 py-0.5 rounded-full bg-[#94DD22] text-[#1B3800] font-sans text-[10px] font-extrabold shrink-0"
                                        x-text="`${itemQty(item.id)}x`"
                                    ></span>
                                </div>
                                <p class="mt-0.5 font-body text-xs text-slate-500 truncate" x-text="item.desc"></p>
                            </div>
                        </div>

                        {{-- Kanan: Harga + Preview + Tombol Tambah --}}
                        <div class="flex items-center gap-2 sm:gap-2.5 shrink-0">
                            <span class="font-sans text-xs sm:text-sm font-extrabold text-[#1B3800] whitespace-nowrap" x-text="formatRupiah(item.price)"></span>

                            <button
                                type="button"
                                @click.stop="previewItem = item"
                                title="Lihat foto menu"
                                class="w-8 h-8 rounded-full border border-slate-200 bg-white hover:bg-[#F4F6EE] hover:border-[#94DD22] text-slate-500 hover:text-[#1B3800] inline-flex items-center justify-center transition-colors cursor-pointer"
                            >
                                <iconify-icon icon="lucide:eye" width="14" height="14" class="block"></iconify-icon>
                            </button>

                            <button
                                type="button"
                                @click="addToCart(item)"
                                class="px-3 sm:px-3.5 py-1.5 rounded-full bg-[#94DD22] hover:bg-[#83CA10] text-[#1B3800] font-sans text-xs font-extrabold inline-flex items-center gap-1 transition-all active:scale-95 cursor-pointer"
                            >
                                <iconify-icon icon="lucide:plus" width="13" height="13" class="block"></iconify-icon>
                                <span class="hidden sm:inline">Tambah</span>
                            </button>
                        </div>
                    </div>
                </template>

                <div x-cloak x-show="filteredCatalog.length === 0" class="rounded-2xl border border-dashed border-slate-300 bg-[#F4F6EE]/50 p-10 text-center">
                    <p class="font-sans text-sm font-bold text-[#1B3800]">Menu tidak ditemukan</p>
                    <p class="mt-1 font-body text-xs text-slate-500">Coba ubah kata kunci pencarian atau pilih kategori lainnya.</p>
                </div>
            </div>

            {{-- Panel Rincian Pesanan Aktif (Kanan, Sticky + Internal Scroll) --}}
            <aside class="lg:col-span-4 rounded-2xl border border-slate-200 bg-white p-5 lg:sticky lg:top-20 lg:max-h-[calc(100vh-6rem)] flex flex-col gap-4 shadow-xs overflow-hidden">
                <div class="flex items-start justify-between gap-2 pb-3 border-b border-slate-100">
                    <div>
                        <h2 class="font-sans text-base font-extrabold text-[#1B3800]">Rincian Pesanan</h2>
                        <p class="font-mono text-[11px] text-slate-500 mt-0.5" x-text="`${orderCode} · ${totalItemsCount} item`"></p>
                    </div>
                    <button
                        @click="resetCart()"
                        x-show="cart.length > 0"
                        type="button"
                        class="font-sans text-xs font-bold text-red-600 hover:underline cursor-pointer"
                    >
                        Kosongkan
                    </button>
                </div>

                {{-- Daftar Item --}}
                <div class="space-y-3 flex-1 min-h-0 overflow-y-auto pr-1">
                    <template x-for="row in cart" :key="row.id">
                        <div class="flex items-center justify-between gap-2 pb-2.5 border-b border-slate-100 last:border-0 last:pb-0">
                            <div class="min-w-0">
                                <p class="font-sans text-xs font-bold text-[#1B3800] truncate" x-text="row.name"></p>
                                <p class="font-body text-[11px] text-slate-500" x-text="`${formatRupiah(row.price)} × ${row.qty}`"></p>
                            </div>
                            <div class="flex items-center gap-2 shrink-0">
                                <button
                                    @click="decrementQty(row.id)"
                                    type="button"
                                    class="w-6 h-6 rounded-full border border-slate-200 hover:bg-[#F4F6EE] text-[#1B3800] text-xs font-bold inline-flex items-center justify-center cursor-pointer"
                                >&minus;</button>
                                <span class="font-sans text-xs font-bold text-[#1B3800] w-5 text-center" x-text="row.qty"></span>
                                <button
                                    @click="incrementQty(row.id)"
                                    type="button"
                                    class="w-6 h-6 rounded-full border border-slate-200 hover:bg-[#F4F6EE] text-[#1B3800] text-xs font-bold inline-flex items-center justify-center cursor-pointer"
                                >+</button>
                            </div>
                        </div>
                    </template>

                    <div x-cloak x-show="cart.length === 0" class="py-8 text-center font-body text-xs text-slate-400">
                        Belum ada item dipilih. Klik kartu menu atau paket di sebelah kiri untuk menambahkan ke keranjang.
                    </div>
                </div>

                {{-- Ringkasan Sementara --}}
                <div class="pt-3 border-t border-slate-100 space-y-1.5 text-xs">
                    <div class="flex items-center justify-between text-slate-600">
                        <span>Subtotal Menu</span>
                        <span class="font-sans font-semibold text-[#1B3800]" x-text="formatRupiah(subtotal)"></span>
                    </div>
                    <div class="flex items-center justify-between text-slate-600">
                        <span x-text="`Pajak (${persenPajak}%)`"></span>
                        <span class="font-sans font-semibold text-[#1B3800]" x-text="formatRupiah(estimatedTax)"></span>
                    </div>
                    <div class="flex items-center justify-between pt-1.5 text-[#1B3800]">
                        <span class="font-sans text-sm font-extrabold">Estimasi Total</span>
                        <span class="font-sans text-lg font-extrabold" x-text="formatRupiah(estimatedTotal)"></span>
                    </div>
                    <p class="font-body text-[11px] text-slate-400 pt-0.5">
                        Pengaturan pelanggan/member, tukar poin, lokasi penyajian, dan pembayaran dilakukan di halaman Checkout.
                    </p>
                </div>

                <div x-cloak x-show="errorMessage !== ''" class="rounded-xl bg-red-50 border border-red-200 px-3 py-2 text-xs text-red-700 font-medium" x-text="errorMessage"></div>

                <button
                    @click="proceedToCheckout()"
                    :disabled="cart.length === 0 || submitting"
                    type="button"
                    class="w-full py-3 rounded-full bg-[#1B3800] hover:bg-[#274f02] disabled:opacity-40 text-white font-sans text-xs font-extrabold inline-flex items-center justify-center gap-2 transition-colors cursor-pointer"
                >
                    <iconify-icon icon="lucide:shopping-bag" width="15" height="15" class="block"></iconify-icon>
                    <span x-text="submitting ? 'Membuka Checkout...' : 'Lanjut ke Halaman Checkout'"></span>
                    <iconify-icon x-show="!submitting" icon="lucide:arrow-right" width="15" height="15" class="block"></iconify-icon>
                </button>
            </aside>
        </div>

        {{-- Modal Preview Foto Menu --}}
        <template x-teleport="body">
            <div
                x-cloak
                x-show="previewItem !== null"
                x-transition.opacity.duration.200ms
                @click.self="previewItem = null"
                class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/55 backdrop-blur-xs"
            >
                <div
                    x-show="previewItem !== null"
                    x-transition.scale.95.duration.200ms
                    class="w-full max-w-md rounded-3xl bg-white overflow-hidden shadow-2xl border border-slate-200"
                >
                    <div class="relative aspect-[16/10] bg-[#F4F6EE] overflow-hidden">
                        <img
                            :src="previewItem?.image"
                            :alt="previewItem?.name"
                            x-on:error="if (previewItem) $el.src = previewItem.fallback"
                            class="w-full h-full object-cover"
                        >
                        <button
                            type="button"
                            @click="previewItem = null"
                            class="absolute top-3 right-3 w-8 h-8 rounded-full bg-white/95 hover:bg-white text-[#1B3800] inline-flex items-center justify-center shadow-sm cursor-pointer"
                        >
                            <iconify-icon icon="lucide:x" width="16" height="16" class="block"></iconify-icon>
                        </button>
                        <span
                            x-show="previewItem?.item_type === 'paket'"
                            class="absolute top-3 left-3 px-3 py-1 rounded-full bg-[#1B3800]/90 text-[#94DD22] font-sans text-[11px] font-bold"
                        >
                            Paket Bundling
                        </span>
                    </div>

                    <div class="p-5 space-y-3">
                        <div class="flex items-start justify-between gap-3">
                            <h3 class="font-sans text-lg font-extrabold text-[#1B3800]" x-text="previewItem?.name"></h3>
                            <span class="font-sans text-base font-extrabold text-[#1B3800] shrink-0" x-text="formatRupiah(previewItem?.price)"></span>
                        </div>
                        <p class="font-body text-xs text-slate-600 leading-relaxed" x-text="previewItem?.desc || 'Menu pilihan Pangrango Space.'"></p>

                        <div class="pt-2 flex items-center justify-end gap-2">
                            <button
                                type="button"
                                @click="previewItem = null"
                                class="px-4 py-2 rounded-full border border-slate-200 hover:bg-slate-50 font-sans text-xs font-bold text-slate-600 cursor-pointer"
                            >
                                Tutup
                            </button>
                            <button
                                type="button"
                                @click="if (previewItem) { addToCart(previewItem); previewItem = null; }"
                                class="px-5 py-2 rounded-full bg-[#94DD22] hover:bg-[#83CA10] font-sans text-xs font-extrabold text-[#1B3800] inline-flex items-center gap-1.5 cursor-pointer"
                            >
                                <iconify-icon icon="lucide:plus" width="14" height="14" class="block"></iconify-icon>
                                <span>Tambah ke Pesanan</span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </template>
    </div>
@endsection
