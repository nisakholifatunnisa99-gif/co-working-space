@extends('layouts.kasir')

@php
    $catalogSpaces = [
        1 => ['id' => 1, 'name' => 'Shared Desk A',           'price' => 40000,  'category' => 'shared'],
        2 => ['id' => 2, 'name' => 'Ruang Merapi (Private)',  'price' => 120000, 'category' => 'private'],
        3 => ['id' => 3, 'name' => 'Shared Desk B',           'price' => 12000,  'category' => 'shared'],
        4 => ['id' => 4, 'name' => 'Ruang Rinjani (Private)', 'price' => 45000,  'category' => 'private'],
    ];

    $space = $space ?? ($catalogSpaces[$spaceId ?? 1] ?? $catalogSpaces[1]);

    $addonMenus = $addonMenus ?? [
        ['id' => 1, 'name' => 'Kopi Susu Gula Aren',     'category' => 'Minuman',        'price' => 32000, 'image' => asset('images/latte.jpg')],
        ['id' => 2, 'name' => 'Matcha Oat Latte',        'category' => 'Minuman',        'price' => 40000, 'image' => asset('images/lctea.jpg')],
        ['id' => 3, 'name' => 'Pangrango Pour Over',     'category' => 'Minuman',        'price' => 38000, 'image' => asset('images/americano.jpg')],
        ['id' => 4, 'name' => 'Butter Croissant',        'category' => 'Pastry & Snack', 'price' => 28000, 'image' => asset('images/oricroissant.jpg')],
        ['id' => 5, 'name' => 'Truffle Fries',           'category' => 'Pastry & Snack', 'price' => 34000, 'image' => asset('images/churros.jpg')],
        ['id' => 6, 'name' => 'Chicken Katsu Rice Bowl', 'category' => 'Makanan Berat',  'price' => 48000, 'image' => asset('images/katsu.jpg')],
    ];
@endphp

@section('title', 'Tambahan Menu Add-on Berbayar — Kasir Pangrango Space')

@section('content')
    <div x-data="kasirSpaceAddon()" class="space-y-6">

        {{-- Back Link & Header --}}
        <div class="space-y-2">
            <a
                href="{{ route('kasir.spaces.detail', $space['id']) }}"
                wire:navigate
                class="group inline-flex items-center gap-2 pl-2 pr-4 py-1.5 rounded-full border border-[#C3E69A] bg-white hover:bg-[#F7FAF1] hover:border-[#94DD22] text-[#1B3800] font-sans text-xs font-bold shadow-2xs transition-all duration-200 active:scale-95"
            >
                <span class="w-6 h-6 rounded-full bg-[#F4F6EE] group-hover:bg-[#94DD22] text-[#1B3800] flex items-center justify-center transition-colors shrink-0">
                    <iconify-icon icon="lucide:arrow-left" width="13" height="13" class="block transition-transform duration-200 group-hover:-translate-x-0.5"></iconify-icon>
                </span>
                <span>Kembali ke Detail Pesanan</span>
            </a>

            <div class="flex flex-col md:flex-row md:items-end justify-between gap-4">
                <div>
                    <h1 class="font-sans text-2xl sm:text-3xl font-extrabold text-[#1B3800] tracking-tight">
                        Tambahan Menu Add-on Berbayar
                    </h1>
                    <p class="mt-1 font-body text-xs sm:text-sm text-slate-600">
                        Add-on digabungkan ke dalam satu pembayaran booking dan diantarkan ke
                        <strong class="text-[#1B3800]" x-text="destinationLabel"></strong>.
                    </p>
                </div>

                {{-- Pencarian Menu Add-on --}}
                <div class="relative w-full md:w-72">
                    <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none">
                        <iconify-icon icon="lucide:search" width="15" height="15" class="block"></iconify-icon>
                    </span>
                    <input
                        x-model="search"
                        type="search"
                        placeholder="Cari menu add-on..."
                        class="w-full pl-9 pr-4 py-2 rounded-full bg-white border border-slate-200 text-xs text-[#1B3800] placeholder:text-slate-400 focus:outline-none focus:border-[#94DD22]"
                    >
                </div>
            </div>
        </div>

        {{-- Filter Kategori --}}
        <div class="flex flex-wrap items-center gap-2">
            @foreach (['Semua', 'Minuman', 'Pastry & Snack', 'Makanan Berat'] as $cat)
                <button
                    type="button"
                    @click="activeCategory = @js($cat)"
                    :class="activeCategory === @js($cat)
                        ? 'bg-[#1B3800] text-white border-[#1B3800]'
                        : 'bg-white text-slate-600 border-slate-200 hover:border-[#1B3800] hover:text-[#1B3800]'"
                    class="px-4 py-1.5 rounded-full border font-sans text-xs font-bold transition-colors cursor-pointer"
                >
                    {{ $cat }}
                </button>
            @endforeach
        </div>

        {{-- Grid 2 Kolom: Kiri Daftar Menu Add-on (8/12), Kanan Ringkasan Add-on (4/12) --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

            {{-- Daftar Menu Add-on --}}
            <div class="lg:col-span-8 space-y-3">
                <template x-for="item in filteredMenus" :key="item.id">
                    <div class="rounded-2xl border border-slate-200 bg-white px-4 py-3.5 flex items-center justify-between gap-4 hover:border-[#C3E69A] transition-colors">
                        <div class="flex items-center gap-3.5 min-w-0">
                            <img
                                :src="item.image"
                                :alt="item.name"
                                class="w-12 h-12 rounded-xl object-cover bg-[#F4F6EE] shrink-0"
                            >
                            <div class="min-w-0">
                                <h3 class="font-sans text-sm font-extrabold text-[#1B3800] truncate" x-text="item.name"></h3>
                                <p class="mt-0.5 font-body text-xs text-slate-500">
                                    <span x-text="formatRupiah(item.price)"></span>
                                    <template x-if="item.qty > 0">
                                        <span class="font-semibold text-[#1B3800]" x-text="` · Subtotal ${formatRupiah(item.price * item.qty)}`"></span>
                                    </template>
                                </p>
                            </div>
                        </div>

                        {{-- Stepper Jumlah --}}
                        <div class="flex items-center gap-2.5 shrink-0">
                            <button
                                type="button"
                                @click="decrement(item)"
                                :disabled="item.qty === 0"
                                class="w-8 h-8 rounded-full border border-slate-200 bg-[#F8FAF4] hover:bg-[#F4F6EE] disabled:opacity-40 text-[#1B3800] font-bold inline-flex items-center justify-center cursor-pointer transition-colors"
                            >&minus;</button>
                            <span class="w-5 text-center font-sans text-xs font-extrabold text-[#1B3800]" x-text="item.qty"></span>
                            <button
                                type="button"
                                @click="increment(item)"
                                class="w-8 h-8 rounded-full border border-[#C3E69A] bg-[#F4F6EE] hover:bg-[#94DD22] text-[#1B3800] font-bold inline-flex items-center justify-center cursor-pointer transition-colors"
                            >+</button>
                        </div>
                    </div>
                </template>

                <div x-cloak x-show="filteredMenus.length === 0" class="rounded-2xl border border-dashed border-slate-300 bg-[#F4F6EE]/50 p-8 text-center font-body text-xs text-slate-500">
                    Menu add-on tidak ditemukan.
                </div>
            </div>

            {{-- Ringkasan Add-on (Sticky Kanan) --}}
            <aside class="lg:col-span-4 lg:sticky lg:top-20 rounded-3xl border border-slate-200 bg-white p-5 sm:p-6 space-y-4 shadow-2xs">
                <div>
                    <h2 class="font-sans text-base sm:text-lg font-extrabold text-[#1B3800]">Ringkasan Add-on</h2>
                    <p class="mt-0.5 font-body text-[11px] text-slate-500" x-text="`${destinationLabel} · ${formattedDate}`"></p>
                </div>

                {{-- Daftar Item Terpilih --}}
                <div class="space-y-2 pt-2 border-t border-slate-100 font-body text-xs">
                    <template x-for="sel in selectedItems" :key="sel.id">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-slate-700 truncate" x-text="`${sel.name} × ${sel.qty}`"></span>
                            <span class="font-sans font-semibold text-[#1B3800] shrink-0" x-text="formatRupiah(sel.price * sel.qty)"></span>
                        </div>
                    </template>

                    <p x-show="selectedItems.length === 0" class="text-slate-400 text-[11px]">
                        Belum ada menu add-on dipilih.
                    </p>
                </div>

                {{-- Rincian Total --}}
                <div class="pt-3 border-t border-slate-100 space-y-2 font-body text-xs">
                    <div class="flex items-center justify-between">
                        <span class="text-slate-500" x-text="`Biaya Ruangan (${duration} Jam)`"></span>
                        <span class="font-sans font-semibold text-[#1B3800]" x-text="formatRupiah(roomTotal)"></span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-slate-500">Total Add-on</span>
                        <span class="font-sans font-semibold text-[#1B3800]" x-text="formatRupiah(addonTotal)"></span>
                    </div>
                </div>

                <div class="pt-3 border-t border-slate-100 flex items-center justify-between">
                    <span class="font-sans text-sm font-extrabold text-[#1B3800]">Total Pembayaran</span>
                    <span class="font-sans text-xl font-extrabold text-[#1B3800]" x-text="formatRupiah(grandTotal)"></span>
                </div>

                <button
                    type="button"
                    @click="saveAndReturn()"
                    class="w-full py-3 px-5 rounded-full bg-[#94DD22] hover:bg-[#83CA10] text-[#1B3800] font-sans text-xs sm:text-sm font-extrabold inline-flex items-center justify-center gap-2 shadow-sm transition-all active:scale-95 cursor-pointer"
                >
                    <span>Simpan Add-on &amp; Kembali</span>
                    <iconify-icon icon="lucide:arrow-right" width="15" height="15"></iconify-icon>
                </button>
            </aside>
        </div>
    </div>

    <script>
        function kasirSpaceAddon() {
            const space = @js($space);
            const storageKey = `kasir_space_draft_${space.id}`;
            const returnUrl = @js(route('kasir.spaces.detail', $space['id']));

            return {
                space,
                search: '',
                activeCategory: 'Semua',
                date: '2026-12-03',
                duration: 1,
                selectedSeat: 'A1',
                menus: @js($addonMenus).map((m) => ({ ...m, qty: 0 })),
                init() {
                    try {
                        const raw = sessionStorage.getItem(storageKey);
                        if (raw) {
                            const saved = JSON.parse(raw);
                            if (saved.date) this.date = saved.date;
                            if (saved.duration) this.duration = Number(saved.duration) || 1;
                            if (saved.selectedSeat) this.selectedSeat = saved.selectedSeat;
                            if (Array.isArray(saved.addons)) {
                                saved.addons.forEach((a) => {
                                    const target = this.menus.find((m) => m.id === a.id);
                                    if (target) target.qty = Number(a.qty) || 0;
                                });
                            }
                        }
                    } catch (e) {}
                },
                get filteredMenus() {
                    const q = this.search.trim().toLowerCase();
                    return this.menus.filter((m) =>
                        (this.activeCategory === 'Semua' || m.category === this.activeCategory) &&
                        (!q || m.name.toLowerCase().includes(q))
                    );
                },
                get selectedItems() {
                    return this.menus.filter((m) => m.qty > 0);
                },
                get destinationLabel() {
                    return this.space.category === 'shared'
                        ? `${this.space.name} · Kursi ${this.selectedSeat}`
                        : this.space.name;
                },
                get formattedDate() {
                    const d = new Date(this.date + 'T00:00:00');
                    if (Number.isNaN(d.getTime())) return this.date;
                    return d.toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });
                },
                get roomTotal() {
                    return (Number(this.space.price) || 0) * (Number(this.duration) || 1);
                },
                get addonTotal() {
                    return this.selectedItems.reduce((sum, m) => sum + m.price * m.qty, 0);
                },
                get grandTotal() {
                    return this.roomTotal + this.addonTotal;
                },
                increment(item) {
                    item.qty += 1;
                },
                decrement(item) {
                    if (item.qty > 0) item.qty -= 1;
                },
                formatRupiah(n) {
                    return 'Rp' + new Intl.NumberFormat('id-ID').format(Number(n) || 0);
                },
                saveAndReturn() {
                    try {
                        const existing = JSON.parse(sessionStorage.getItem(storageKey) || '{}');
                        existing.addons = this.selectedItems.map((m) => ({
                            id: m.id,
                            name: m.name,
                            price: m.price,
                            qty: m.qty,
                        }));
                        sessionStorage.setItem(storageKey, JSON.stringify(existing));
                    } catch (e) {}
                    window.location.href = returnUrl;
                },
            };
        }
    </script>
@endsection
