@extends('layouts.customer')

@php
    $spaceMeta = [
        1 => ['name' => 'Shared Desk A', 'price' => 10000, 'seat' => 'Kursi A1'],
        2 => ['name' => 'Ruang Merapi (Private)', 'price' => 120000, 'seat' => 'M1–M6'],
        3 => ['name' => 'Shared Desk B', 'price' => 12000, 'seat' => 'Kursi T1'],
        4 => ['name' => 'Ruang Rinjani (Private)', 'price' => 45000, 'seat' => 'Pod R1'],
    ];

    $spaceId = (int) ($id ?? 1);
    $currentSpace = $spaceMeta[$spaceId] ?? $spaceMeta[1];

    $addonMenus = $addonMenus ?? [
        ['id' => 1, 'name' => 'Kopi Susu Gula Aren',     'category' => 'Minuman',        'price' => 32000, 'image' => asset('images/latte.jpg'),        'default_qty' => 1],
        ['id' => 2, 'name' => 'Matcha Oat Latte',        'category' => 'Minuman',        'price' => 40000, 'image' => asset('images/lctea.jpg'),        'default_qty' => 0],
        ['id' => 3, 'name' => 'Pangrango Pour Over',     'category' => 'Minuman',        'price' => 38000, 'image' => asset('images/americano.jpg'),    'default_qty' => 0],
        ['id' => 4, 'name' => 'Butter Croissant',        'category' => 'Pastry & Snack', 'price' => 28000, 'image' => asset('images/oricroissant.jpg'), 'default_qty' => 1],
        ['id' => 5, 'name' => 'Truffle Fries',           'category' => 'Pastry & Snack', 'price' => 34000, 'image' => asset('images/churros.jpg'),      'default_qty' => 0],
        ['id' => 6, 'name' => 'Chicken Katsu Rice Bowl', 'category' => 'Makanan Berat',  'price' => 48000, 'image' => asset('images/katsu.jpg'),        'default_qty' => 0],
    ];

    $categories = ['Semua', 'Minuman', 'Pastry & Snack', 'Makanan Berat'];
@endphp

@section('title', 'Tambahan Menu Add-on Berbayar — Pangrango Space')

@section('content')
    <div x-data="addonSelector()" class="space-y-6 animate-fade-up">

        {{-- ================= BACK LINK & HEADER ================= --}}
        <div>
            <a
                href="{{ route('customer.spaces.detail', $spaceId) }}"
                class="inline-flex items-center gap-1.5 font-sans text-xs font-bold text-[#1B3800] hover:underline"
            >
                <span>&larr; Kembali ke Detail Pesanan</span>
            </a>

            <div class="mt-3 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                <div>
                    <h1 class="font-sans text-2xl sm:text-3xl font-extrabold text-[#1B3800] tracking-tight">
                        Tambahan Menu Add-on Berbayar
                    </h1>
                    <p class="mt-1 font-body text-xs sm:text-sm text-slate-600">
                        Add-on digabungkan ke dalam satu pembayaran booking dan diantar ke
                        <strong x-text="`${booking.space_name} · ${booking.seat}`" class="text-[#1B3800]"></strong>.
                    </p>
                </div>

                {{-- Search Add-on --}}
                <div class="relative w-full lg:w-72 shrink-0">
                    <span class="absolute inset-y-0 left-3.5 flex items-center text-slate-400 pointer-events-none">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <circle cx="11" cy="11" r="8"/>
                            <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-4.3-4.3"/>
                        </svg>
                    </span>
                    <input
                        x-model="search"
                        type="search"
                        placeholder="Cari menu add-on..."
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

            {{-- Kolom Kiri: List Menu Add-on --}}
            <div class="xl:col-span-8 space-y-3">
                <template x-for="item in filteredItems" :key="item.id">
                    <div class="rounded-2xl border border-slate-200 bg-white px-4 py-3.5 flex items-center justify-between gap-4 hover:border-[#94DD22] transition-colors">
                        <div class="flex items-center gap-3.5 min-w-0">
                            <img :src="item.image" :alt="item.name" class="w-12 h-12 rounded-xl object-cover bg-slate-100 shrink-0">
                            <div class="min-w-0">
                                <h2 x-text="item.name" class="font-sans text-sm font-bold text-[#1B3800] truncate"></h2>
                                <p class="font-body text-xs text-slate-500 mt-0.5">
                                    <span x-text="formatRupiah(item.price)"></span>
                                    <span x-show="item.qty > 0" class="font-semibold text-[#1B3800]" x-text="` · Subtotal ${formatRupiah(item.price * item.qty)}`"></span>
                                </p>
                            </div>
                        </div>

                        <div class="flex items-center gap-3 shrink-0">
                            <button type="button" @click="item.qty = Math.max(0, item.qty - 1)" class="w-7 h-7 rounded-full bg-[#F4F6EE] hover:bg-slate-200 text-[#1B3800] font-bold text-sm flex items-center justify-center cursor-pointer">-</button>
                            <span x-text="item.qty" class="w-5 text-center font-sans text-xs font-bold text-[#1B3800]"></span>
                            <button type="button" @click="item.qty++" class="w-7 h-7 rounded-full bg-[#F4F6EE] hover:bg-[#94DD22] text-[#1B3800] font-bold text-sm flex items-center justify-center cursor-pointer">+</button>
                        </div>
                    </div>
                </template>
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
                            <p class="text-slate-400 italic">Belum ada menu add-on dipilih.</p>
                        </template>
                        <template x-for="item in chosenItems" :key="item.id">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-[#1B3800] font-medium" x-text="`${item.name} × ${item.qty}`"></span>
                                <span class="font-bold text-[#1B3800]" x-text="formatRupiah(item.price * item.qty)"></span>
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
        const spaceId = @json($spaceId);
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
            JSON.parse(sessionStorage.getItem(addonKey) || '[]').forEach((p) => { savedMap[p.id] = Number(p.qty); });
        } catch (e) {}

        const initialItems = @json($addonMenus).map((m) => ({
            ...m,
            qty: savedMap[m.id] !== undefined ? savedMap[m.id] : Number(m.default_qty || 0),
        }));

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
                    (!q || i.name.toLowerCase().includes(q))
                );
            },
            get chosenItems() { return this.items.filter((i) => i.qty > 0); },
            get addonTotal() { return this.chosenItems.reduce((s, i) => s + i.price * i.qty, 0); },
            saveAndBack() {
                sessionStorage.setItem(addonKey, JSON.stringify(this.chosenItems));
                window.location.href = @json(route('customer.spaces.detail', $spaceId));
            }
        };
    }
</script>
@endpush