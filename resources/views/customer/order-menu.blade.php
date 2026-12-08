@extends('layouts.customer')

@section('title', 'Pesan Menu — Dashboard Pangrango Space')

@php
    // =========================================================================
    // DATA FALLBACK DUMMY (Nantinya otomatis tertimpa oleh Controller Backend)
    // =========================================================================
    $roomTypes = $roomTypes ?? [
        'shared' => [
            'label' => 'Shared Space',
            'desc'  => 'Dine-in area kafe · pilih nomor meja',
            'locations' => ['Shared Lounge Lt. 1', 'Coffee Bar Area', 'Outdoor Garden Lt. 1'],
            'seats' => [
                ['code' => 'A1', 'booked' => false],
                ['code' => 'A2', 'booked' => false],
                ['code' => 'A3', 'booked' => false],
                ['code' => 'A4', 'booked' => true],
                ['code' => 'B1', 'booked' => false],
                ['code' => 'B2', 'booked' => false],
                ['code' => 'B3', 'booked' => false],
            ],
        ],
        'private' => [
            'label' => 'Private Space',
            'desc'  => 'Ruang kerja · pilih ruangan & kursi',
            'locations' => ['Private Room Saga (Lt. 2)', 'Private Room Pangrango', 'Chill Corner Lounge'],
            'seats' => [
                ['code' => 'P1', 'booked' => false],
                ['code' => 'P2', 'booked' => false],
                ['code' => 'P3', 'booked' => true],
                ['code' => 'P4', 'booked' => false],
                ['code' => 'P5', 'booked' => false],
            ],
        ],
    ];

    $categories = $categories ?? [
        ['slug' => 'semua', 'label' => 'Semua'],
        ['slug' => 'coffee', 'label' => 'Coffee'],
        ['slug' => 'non-coffee', 'label' => 'Non-Coffee'],
        ['slug' => 'pastry', 'label' => 'Pastry'],
        ['slug' => 'main', 'label' => 'Main'],
        ['slug' => 'snack', 'label' => 'Snack'],
    ];

    $menus = $menus ?? [
        (object) [
            'id' => 1,
            'name' => 'Fresh Focus Combo',
            'description' => 'Roti Bakar (Club / Telur, Daging, Keju, Sayur) + Lime Squash',
            'price' => 50000,
            'category' => 'Main',
            'image' => asset('images/sandwich.jpg'),
        ],
        (object) [
            'id' => 3,
            'name' => 'Butterscotch Sea Salt Latte',
            'description' => 'Espresso, Susu Creamy, Sirup Butterscotch, Sea Salt Foam',
            'price' => 30000,
            'category' => 'Coffee',
            'image' => asset('images/latte.jpg'),
        ],
        (object) [
            'id' => 4,
            'name' => 'Iced Pangrango Americano',
            'description' => 'Double shot espresso arabika Pangrango dengan air mineral dingin yang bold & segar.',
            'price' => 20000,
            'category' => 'Coffee',
            'image' => asset('images/americano.jpg'),
        ],
        (object) [
            'id' => 5,
            'name' => 'Hot Artisan Caffe Latte',
            'description' => 'Espresso single origin berpadu susu steamed halus dengan sentuhan latte art hangat.',
            'price' => 30000,
            'category' => 'Coffee',
            'image' => asset('images/butterscotch.jpg'),
        ],
        (object) [
            'id' => 6,
            'name' => 'Lychee Mint Iced Tea',
            'description' => 'Teh seduh premium dengan buah leci utuh manis dan daun mint dingin menyegarkan.',
            'price' => 28000,
            'category' => 'Non-Coffee',
            'image' => asset('images/lctea.jpg'),
        ],
        (object) [
            'id' => 7,
            'name' => 'Blue Citrus Sparkle',
            'description' => 'Mocktail soda biru dengan perasan jeruk nipis segar dan aroma daun mint dingin.',
            'price' => 32000,
            'category' => 'Non-Coffee',
            'image' => asset('images/mocktail.jpg'),
        ],
        (object) [
            'id' => 8,
            'name' => 'Beef Steak Spaghetti Aglio',
            'description' => 'Spaghetti tumis bawang putih dan jamur dengan irisan beef steak juicy & rosemary.',
            'price' => 60000,
            'category' => 'Main',
            'image' => asset('images/spaghetti.jpg'),
        ],
        (object) [
            'id' => 9,
            'name' => 'Crispy Chicken Katsu Bowl',
            'description' => 'Ayam katsu renyah disajikan dengan nasi hangat, tumis sayuran, dan saus wijen.',
            'price' => 40000,
            'category' => 'Main',
            'image' => asset('images/katsu.jpg'),
        ],
        (object) [
            'id' => 10,
            'name' => 'Sea Salt Butter Bread',
            'description' => 'Roti panggang lembut dengan isian butter gurih meleleh dan taburan sea salt.',
            'price' => 32000,
            'category' => 'Pastry',
            'image' => asset('images/saltbread.jpg'),
        ],
        (object) [
            'id' => 11,
            'name' => 'Choco Almond Croissant',
            'description' => 'Croissant berlapis renyah dengan siraman dark chocolate lumer dan almond panggang.',
            'price' => 32000,
            'category' => 'Pastry',
            'image' => asset('images/croissant.jpg'),
        ],
        (object) [
            'id' => 12,
            'name' => 'Crispy Cheese Potato Ball',
            'description' => 'Bola kentang goreng renyah isi keju lumer, lengkap dengan saus mayo dan sambal.',
            'price' => 30000,
            'category' => 'Snack',
            'image' => asset('images/ball.jpg'),
        ],
        (object) [
            'id' => 13,
            'name' => 'Cinnamon Churros',
            'description' => 'Churros renyah bertabur gula kayu manis hangat lengkap dengan cocolan dark chocolate.',
            'price' => 30000,
            'category' => 'Snack',
            'image' => asset('images/churros.jpg'),
        ],
    ];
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
    <div x-data="orderMenu()" @keydown.escape.window="checkoutOpen = false">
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
                        <span x-text="`Cowork · ${location} · ${seatLabel}`"></span>
                    </span>
                </div>

                {{-- Jenis Ruangan --}}
                <div class="mt-4">
                    <span class="block font-sans text-xs font-bold text-[#1B3800] mb-2">
                        Jenis Ruangan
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
                                <span class="block font-sans text-xs font-bold text-[#1B3800]">Shared Space</span>
                                <span class="block font-body text-[11px] text-slate-500">Dine-in area kafe &middot; pilih nomor meja</span>
                            </div>
                        </button>

                        <button
                            type="button"
                            @click="setRoomType('private')"
                            :class="roomType === 'private' ? 'border-2 border-[#1B3800]' : 'border border-slate-200 hover:border-[#94DD22]'"
                            class="flex items-center gap-3 p-3.5 rounded-xl bg-white text-left transition-all cursor-pointer"
                        >
                            <span
                                :class="roomType === 'private' ? 'bg-[#1B3800] text-[#94DD22]' : 'bg-slate-100 text-[#1B3800]'"
                                class="w-9 h-9 rounded-lg flex items-center justify-center shrink-0 transition-colors"
                            >
                                <iconify-icon icon="lucide:layout-grid" width="16" height="16"></iconify-icon>
                            </span>
                            <div>
                                <span class="block font-sans text-xs font-bold text-[#1B3800]">Private Space</span>
                                <span class="block font-body text-[11px] text-slate-500">Ruang kerja &middot; pilih ruangan &amp; kursi</span>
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
                        @change="syncSeatForLocation()"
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
                        <template x-for="s in currentSeats" :key="s.code">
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

                {{-- Total Bayar --}}
                <div class="mt-4 pt-3 border-t border-slate-200 flex items-center justify-between gap-2">
                    <span class="font-body text-xs font-medium text-slate-500">Total Bayar</span>
                    <span x-text="formatRupiah(cartTotal)" class="font-sans text-xl font-extrabold text-[#1B3800]"></span>
                </div>

                {{-- Tombol Bayar & Pesan Sekarang --}}
                <button
                    :disabled="cart.length === 0"
                    @click="checkoutOpen = true"
                    type="button"
                    class="mt-4 w-full py-3 px-5 rounded-full bg-[#94DD22] hover:bg-[#83CA10] disabled:bg-slate-200 disabled:text-slate-400 disabled:cursor-not-allowed text-[#1B3800] font-sans font-bold text-xs sm:text-sm shadow-sm transition-all hover:scale-[1.01] active:scale-95 cursor-pointer"
                >
                    Bayar &amp; Pesan Sekarang
                </button>
            </div>
        </aside>

    </div>

    {{-- ================= TOAST & MODAL KONFIRMASI PESANAN ================= --}}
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

    <template x-teleport="body">
        <div
            x-cloak
            x-show="checkoutOpen"
            x-transition.opacity
            @click.self="checkoutOpen = false"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/55 backdrop-blur-xs p-4"
        >
            <div x-show="checkoutOpen" x-transition class="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl">
                <div class="flex items-center justify-between">
                    <span class="px-3 py-1 rounded-full bg-[#94DD22]/30 text-[#1B3800] text-[11px] font-bold">
                        Konfirmasi Pesanan Menu
                    </span>
                    <button @click="checkoutOpen = false" type="button" class="w-8 h-8 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-700 flex items-center justify-center cursor-pointer">
                        <iconify-icon icon="lucide:x" width="16" height="16"></iconify-icon>
                    </button>
                </div>

                <h3 class="mt-4 font-sans text-xl font-extrabold text-[#1B3800]">
                    Ringkasan Pesanan Anda
                </h3>
                <p x-text="`Diantar ke ${location} · Kursi ${seat || '-'}`" class="mt-1 font-body text-xs text-slate-600"></p>

                <div class="mt-4 p-4 rounded-2xl bg-[#F7FAF1] border border-[#C3E69A] space-y-2 text-xs font-body">
                    <template x-for="item in cart" :key="item.id">
                        <div class="flex justify-between gap-2 text-[#1B3800]">
                            <span x-text="`${item.qty}x ${item.name}`"></span>
                            <span class="font-bold" x-text="formatRupiah(item.price * item.qty)"></span>
                        </div>
                    </template>
                </div>

                <div class="mt-4 flex items-center justify-between">
                    <span class="font-body text-xs font-semibold text-slate-600">Total Pembayaran</span>
                    <span x-text="formatRupiah(cartTotal)" class="font-sans text-xl font-extrabold text-[#1B3800]"></span>
                </div>

                <button
                    @click="completeOrder()"
                    :disabled="submitting"
                    type="button"
                    class="mt-5 w-full py-3 rounded-full bg-[#1B3800] hover:bg-[#274f02] disabled:opacity-60 text-white font-sans font-bold text-sm transition-colors cursor-pointer"
                >
                    <span x-text="submitting ? 'Memproses Pesanan...' : 'Selesaikan Pembayaran'">Selesaikan Pembayaran</span>
                </button>
            </div>
        </div>
    </template>
    </div>
@endsection

@push('scripts')
<script>
    function orderMenu() {
        const roomData = @json($roomTypes);
        const initialLocation = roomData.shared?.locations?.[0] || '-';
        const initialSeats = roomData.shared?.seatsByLocation?.[initialLocation] || roomData.shared?.seats || [];
        const firstSeat = initialSeats.find((s) => !s.booked)?.code || '';
        return {
            roomData,
            roomType: 'shared',
            location: initialLocation,
            seat: firstSeat,
            category: 'semua',
            search: '',
            checkoutOpen: false,
            submitting: false,
            toast: '',
            cart: [],
            get currentRoom() { return this.roomData[this.roomType]; },
            get currentSeats() {
                return this.currentRoom.seatsByLocation?.[this.location] || this.currentRoom.seats || [];
            },
            get availableSeatsCount() { return this.currentSeats.filter((s) => !s.booked).length; },
            get seatLabel() { return this.seat ? `Kursi ${this.seat}` : 'Pilih Kursi'; },
            get cartTotal() { return this.cart.reduce((sum, i) => sum + i.price * i.qty, 0); },
            get visibleMenusCount() {
                const q = this.search.trim().toLowerCase();
                return Array.from(this.$refs.menuGrid?.querySelectorAll('[data-category]') || [])
                    .filter((el) => (this.category === 'semua' || el.dataset.category === this.category) && (!q || el.dataset.search.includes(q)))
                    .length;
            },
            formatRupiah(n) { return 'Rp' + new Intl.NumberFormat('id-ID').format(Number(n) || 0); },
            syncSeatForLocation() {
                const avail = this.currentSeats.filter((s) => !s.booked);
                if (!avail.some((s) => s.code === this.seat)) {
                    this.seat = avail[0]?.code || '';
                }
            },
            setRoomType(type) {
                this.roomType = type;
                const data = this.roomData[type];
                this.location = data.locations[0] || '-';
                this.$nextTick(() => {
                    this.location = data.locations[0] || '-';
                    this.syncSeatForLocation();
                });
            },
            matches(cat, searchText) {
                const q = this.search.trim().toLowerCase();
                return (this.category === 'semua' || cat === this.category) && (!q || searchText.includes(q));
            },
            addToCart(item) {
                const found = this.cart.find((i) => i.id === item.id);
                if (found) found.qty++;
                else this.cart.push({ ...item, qty: 1 });
            },
            updateQty(idx, delta) {
                this.cart[idx].qty += delta;
                if (this.cart[idx].qty <= 0) this.cart.splice(idx, 1);
            },
            async completeOrder() {
                if (this.submitting || !this.cart.length) return;
                this.submitting = true;
                try {
                    const res = await fetch(@json(route('customer.menu.store')), {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
                        },
                        body: JSON.stringify({
                            room_type: this.roomType,
                            location: this.location,
                            seat: this.seat || null,
                            items: this.cart.map((i) => ({ id: String(i.id), qty: Number(i.qty) }))
                        })
                    });
                    const data = await res.json();
                    if (!res.ok || !data.ok) {
                        alert(data.message || 'Gagal menyimpan pesanan menu. Silakan coba lagi.');
                        return;
                    }
                    this.cart = [];
                    this.checkoutOpen = false;
                    this.toast = data.message || 'Pesanan menu berhasil dibuat!';
                    setTimeout(() => { this.toast = ''; }, 4500);
                } catch (e) {
                    alert('Terjadi kesalahan jaringan saat menyimpan pesanan.');
                } finally {
                    this.submitting = false;
                }
            }
        };
    }
</script>
@endpush