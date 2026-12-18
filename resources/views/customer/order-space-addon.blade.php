@extends('layouts.customer')

@php
    $spaceIdentifier = $spaceIdentifier ?? ($id ?? 'shared-spot');
    $currentSpace = $currentSpace ?? [
        'id' => $spaceIdentifier,
        'name' => 'Shared Spot',
        'price' => 50000,
        'seat' => 'Kursi Dipilih',
    ];

    $addonMenus = $addonMenus ?? [
        ['id' => 1, 'name' => 'Butterscotch Sea Salt Latte', 'category' => 'Coffee', 'price' => 35000, 'image' => asset('images/latte.jpg'), 'default_qty' => 0],
    ];

    $categories = $categories ?? ['Semua', 'Coffee', 'Non-Coffee', 'Pastry', 'Main', 'Snack'];
@endphp

@section('title', 'Tambahan Menu Add-on Berbayar — Pangrango Space')

@section('content')
    <div x-data="addonSelector()" class="space-y-6 animate-fade-up">

        {{-- ================= BACK LINK & HEADER ================= --}}
        <div>
            <a
                href="{{ route('customer.spaces.detail', $spaceIdentifier) }}"
                wire:navigate
                class="group inline-flex items-center gap-2 pl-2 pr-4 py-1.5 rounded-full border border-[#C3E69A] bg-white hover:bg-[#F7FAF1] hover:border-[#94DD22] text-[#1B3800] font-sans text-xs font-bold shadow-2xs transition-all duration-200 active:scale-95"
            >
                <span class="w-6 h-6 rounded-full bg-[#F4F6EE] group-hover:bg-[#94DD22] text-[#1B3800] flex items-center justify-center transition-colors shrink-0">
                    <iconify-icon icon="lucide:arrow-left" width="13" height="13" class="block transition-transform duration-200 group-hover:-translate-x-0.5"></iconify-icon>
                </span>
                <span>Kembali ke Detail Pesanan</span>
            </a>

            <div class="mt-3 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                <div>
                    <h1 class="font-sans text-2xl sm:text-3xl font-extrabold text-[#1B3800] tracking-tight">
                        Tambahan Menu &amp; Paket Add-on Berbayar
                    </h1>
                    <p class="mt-1 font-body text-xs sm:text-sm text-slate-600">
                        Pilih menu satuan atau paket bundling hemat — digabungkan ke satu pembayaran booking dan diantar ke
                        <strong x-text="`${booking.space_name} · ${booking.seat}`" class="text-[#1B3800]"></strong>.
                    </p>
                </div>

                {{-- Search Add-on --}}
                <div class="relative w-full lg:w-72 shrink-0">
                    <span class="absolute inset-y-0 left-3.5 flex items-center text-slate-400 pointer-events-none">
                        <iconify-icon icon="lucide:search" width="16" height="16"></iconify-icon>
                    </span>
                    <input
                        x-model="search"
                        type="search"
                        placeholder="Cari menu atau paket add-on..."
                        class="w-full pl-10 pr-4 py-2 rounded-full border border-slate-200 bg-white font-body text-xs text-[#333333] placeholder-slate-400 focus:outline-none focus:border-[#94DD22]"
                    >
                </div>
            </div>
        </div>

        {{-- ================= TAB KATEGORI ================= --}}
        <div class="flex flex-wrap items-center gap-2">
            @foreach ($categories as $cat)
                <button
                    type="button"
                    @click="category = @js($cat)"
                    :class="category === @js($cat)
                        ? 'bg-[#1B3800] text-white border-[#1B3800]'
                        : 'bg-white text-[#1B3800] border-slate-200 hover:border-[#94DD22]'"
                    class="px-4 py-1.5 rounded-full text-xs font-semibold border transition-all cursor-pointer"
                >
                    {{ $cat }}
                </button>
            @endforeach
        </div>

        {{-- ================= KONTEN: DAFTAR MENU & RINGKASAN ================= --}}
        <div class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-start">

            {{-- Kolom Kiri: List Menu & Paket Add-on --}}
            <div class="xl:col-span-8 space-y-3">
                <template x-for="item in filteredItems" :key="item.key">
                    <div
                        :class="item.qty > 0 ? 'border-[#94DD22] bg-[#F8FAF4]/70 shadow-2xs' : 'border-slate-200 bg-white hover:border-[#94DD22]'"
                        class="rounded-2xl border px-4 py-3.5 flex items-center justify-between gap-4 transition-all"
                    >
                        <div class="flex items-center gap-3.5 min-w-0">
                            <img :src="item.image" :alt="item.name" class="w-14 h-14 rounded-xl object-cover bg-slate-100 border border-slate-200/70 shrink-0">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <span
                                        x-show="item.type === 'paket'"
                                        class="px-2 py-0.5 rounded-full bg-[#94DD22]/35 text-[#1B3800] font-sans text-[10px] font-extrabold uppercase tracking-wide shrink-0"
                                    >Paket</span>
                                    <h2 x-text="item.name" class="font-sans text-sm font-bold text-[#1B3800] truncate"></h2>
                                </div>
                                <p x-show="item.description" x-text="item.description" class="font-body text-[11px] text-slate-500 mt-0.5 line-clamp-1"></p>
                                <p class="font-body text-xs text-slate-600 mt-1 flex flex-wrap items-center gap-1.5">
                                    <span x-show="item.original_price && item.original_price > item.price" x-text="formatRupiah(item.original_price)" class="text-slate-400 line-through text-[11px]"></span>
                                    <span x-text="formatRupiah(item.price)" class="font-bold text-[#1B3800]"></span>
                                    <span x-show="item.qty > 0" class="font-semibold text-[#5b8e09]" x-text="`· Subtotal ${formatRupiah(item.price * item.qty)}`"></span>
                                </p>
                            </div>
                        </div>

                        <div class="flex items-center gap-2.5 shrink-0">
                            <button type="button" @click="item.qty = Math.max(0, item.qty - 1)" class="w-7 h-7 rounded-full bg-[#F4F6EE] hover:bg-slate-200 text-[#1B3800] font-bold text-sm flex items-center justify-center cursor-pointer transition-colors">-</button>
                            <span x-text="item.qty" class="w-5 text-center font-sans text-xs font-bold text-[#1B3800]"></span>
                            <button type="button" @click="item.qty++" class="w-7 h-7 rounded-full bg-[#94DD22] hover:bg-[#83CA10] text-[#1B3800] font-bold text-sm flex items-center justify-center cursor-pointer transition-colors">+</button>
                        </div>
                    </div>
                </template>

                <div x-cloak x-show="filteredItems.length === 0" class="rounded-2xl border border-dashed border-[#C3E69A] bg-[#F8FAF4] py-10 px-6 text-center">
                    <p class="font-sans text-sm font-bold text-[#1B3800]">Menu atau paket tidak ditemukan</p>
                    <p class="mt-1 font-body text-xs text-slate-500">Coba kata kunci lain atau pilih kategori Semua.</p>
                </div>
            </div>

            {{-- Kolom Kanan: Ringkasan Add-on --}}
            <aside class="xl:col-span-4 xl:sticky xl:top-6">
                <div class="rounded-3xl border border-slate-200 bg-white p-5 sm:p-6 shadow-xs space-y-4">
                    <div>
                        <h2 class="font-sans text-base font-extrabold text-[#1B3800]">Ringkasan Add-on</h2>
                        <p x-text="`${booking.space_name} · ${booking.seat} · ${booking.date}`" class="font-body text-[11px] text-slate-500 mt-0.5"></p>
                    </div>

                    <div class="pt-3 border-t border-slate-200 space-y-2 font-body text-xs">
                        <template x-if="chosenItems.length === 0">
                            <p class="text-slate-400 italic">Belum ada menu atau paket add-on dipilih.</p>
                        </template>
                        <template x-for="item in chosenItems" :key="item.key">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-[#1B3800] font-medium" x-text="`${item.type === 'paket' ? '[Paket] ' : ''}${item.name} × ${item.qty}`"></span>
                                <span class="font-bold text-[#1B3800] shrink-0" x-text="formatRupiah(item.price * item.qty)"></span>
                            </div>
                        </template>
                    </div>

                    <div class="pt-3 border-t border-slate-200 space-y-1.5 font-body text-xs">
                        <div class="flex items-center justify-between text-slate-500">
                            <span x-text="`Biaya Ruangan (${booking.duration} Jam)`"></span>
                            <span x-text="formatRupiah(booking.room_price)" class="font-semibold text-[#1B3800]"></span>
                        </div>
                        <div class="flex items-center justify-between text-slate-500">
                            <span>Total Add-on</span>
                            <span x-text="formatRupiah(addonTotal)" class="font-semibold text-[#1B3800]"></span>
                        </div>
                    </div>

                    <div class="pt-3 border-t border-slate-200 flex items-center justify-between">
                        <span class="font-sans text-xs sm:text-sm font-extrabold text-[#1B3800]">Total Pembayaran</span>
                        <span x-text="formatRupiah(booking.room_price + addonTotal)" class="font-sans text-xl font-extrabold text-[#1B3800]"></span>
                    </div>

                    <button
                        @click="saveAndBack()"
                        type="button"
                        class="w-full py-2.5 px-5 rounded-full bg-[#94DD22] hover:bg-[#83CA10] text-[#1B3800] font-sans font-bold text-xs sm:text-sm inline-flex items-center justify-center gap-2 transition-all cursor-pointer active:scale-95"
                    >
                        <span>Simpan Add-on &amp; Kembali &rarr;</span>
                    </button>
                </div>
            </aside>

        </div>
    </div>
@endsection

@push('scripts')
<script>
    function addonSelector() {
        const spaceId = @json($spaceIdentifier);
        const addonKey = `pangrango_addons_space_${spaceId}`;
        const bookingKey = `pangrango_booking_space_${spaceId}`;

        let savedBooking = {
            space_name: @json($currentSpace['name']),
            seat: @json($currentSpace['seat']),
            date: @json(date('d M Y')),
            duration: 1,
            room_price: @json((int) $currentSpace['price']),
        };
        try {
            const b = JSON.parse(sessionStorage.getItem(bookingKey) || 'null');
            if (b) savedBooking = { ...savedBooking, ...b };
        } catch (e) {}

        let savedMap = {};
        try {
            JSON.parse(sessionStorage.getItem(addonKey) || '[]').forEach((p) => {
                const k = p.key || `${p.type || 'menu'}-${p.id}`;
                savedMap[k] = Number(p.qty);
            });
        } catch (e) {}

        const initialItems = @json($addonMenus).map((m) => {
            const k = m.key || `${m.type || 'menu'}-${m.id}`;
            return {
                ...m,
                key: k,
                type: m.type || 'menu',
                qty: savedMap[k] !== undefined ? savedMap[k] : Number(m.default_qty || 0),
            };
        });

        return {
            category: 'Semua',
            search: '',
            booking: savedBooking,
            items: initialItems,
            formatRupiah(n) { return 'Rp' + new Intl.NumberFormat('id-ID').format(Number(n) || 0); },
            get filteredItems() {
                const q = this.search.trim().toLowerCase();
                return this.items.filter((i) =>
                    (this.category === 'Semua' || i.category === this.category) &&
                    (!q || i.name.toLowerCase().includes(q) || (i.description || '').toLowerCase().includes(q))
                );
            },
            get chosenItems() { return this.items.filter((i) => i.qty > 0); },
            get addonTotal() { return this.chosenItems.reduce((s, i) => s + i.price * i.qty, 0); },
            saveAndBack() {
                sessionStorage.setItem(addonKey, JSON.stringify(this.chosenItems));
                window.location.href = @json(route('customer.spaces.detail', $spaceIdentifier));
            }
        };
    }
</script>
@endpush