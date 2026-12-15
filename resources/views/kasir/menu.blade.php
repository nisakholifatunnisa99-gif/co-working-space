@extends('layouts.kasir')

@php
    $kasirDate = $kasirDate ?? 'Selasa, 1 Desember 2026 · Jl. Pinus Tinggi No. 27, Bogor';

    $categories = $categories ?? [
        ['slug' => 'semua',         'label' => 'Semua'],
        ['slug' => 'coffee',        'label' => 'Coffee'],
        ['slug' => 'non-coffee',    'label' => 'Non-coffee'],
        ['slug' => 'pastry',        'label' => 'Pastry'],
        ['slug' => 'main',          'label' => 'Main'],
        ['slug' => 'snack',         'label' => 'Snack'],
        ['slug' => 'shared-space',  'label' => 'Shared Space'],
        ['slug' => 'private-space', 'label' => 'Private Space'],
        ['slug' => 'lounge-space',  'label' => 'Lounge Space'],
        ['slug' => 'sewa-ruang',    'label' => 'Sewa Ruang'],
    ];

    $catalogItems = $catalogItems ?? [
        [
            'id' => 1,
            'name' => 'Fresh Focus Combo',
            'desc' => 'Roti Bakar (Club / Telur, Daging, Keju, Sayur) + Lime Squash',
            'price' => 50000,
            'category' => 'main',
            'image' => asset('images/sandwich.jpg'),
            'fallback' => 'https://images.unsplash.com/photo-1528735602780-2552fd46c7af?auto=format&fit=crop&w=800&q=80',
        ],
        [
            'id' => 2,
            'name' => 'Butterscotch Sea Salt Latte',
            'desc' => 'Espresso, Susu Creamy, Sirup Butterscotch, Sea Salt Foam',
            'price' => 30000,
            'category' => 'coffee',
            'image' => asset('images/butterscotch.jpg'),
            'fallback' => 'https://images.unsplash.com/photo-1461023058943-07fcbe16d735?auto=format&fit=crop&w=800&q=80',
        ],
        [
            'id' => 3,
            'name' => 'Matcha',
            'desc' => 'Premium Matcha, Fresh Milk, Sweet Cream',
            'price' => 30000,
            'category' => 'non-coffee',
            'image' => asset('images/lctea.jpg'),
            'fallback' => 'https://images.unsplash.com/photo-1515823064-d6e0c04616a7?auto=format&fit=crop&w=800&q=80',
        ],
        [
            'id' => 4,
            'name' => 'Chocolate',
            'desc' => 'Rich Chocolate, Espresso, Fresh Milk',
            'price' => 30000,
            'category' => 'non-coffee',
            'image' => asset('images/latte.jpg'),
            'fallback' => 'https://images.unsplash.com/photo-1542990253-0d0f5be5f0ed?auto=format&fit=crop&w=800&q=80',
        ],
        [
            'id' => 5,
            'name' => 'Chicken Katsu Bowl',
            'desc' => 'Ayam katsu renyah disajikan dengan nasi hangat, sayuran, dan saus wijen',
            'price' => 40000,
            'category' => 'main',
            'image' => asset('images/katsu.jpg'),
            'fallback' => 'https://images.unsplash.com/photo-1569050467447-ce54b3bbc37d?auto=format&fit=crop&w=800&q=80',
        ],
        [
            'id' => 6,
            'name' => 'Cinnamon Churros',
            'desc' => 'Churros renyah bertabur gula kayu manis dengan cocolan dark chocolate',
            'price' => 30000,
            'category' => 'snack',
            'image' => asset('images/churros.jpg'),
            'fallback' => 'https://images.unsplash.com/photo-1624371414361-e670edf4898a?auto=format&fit=crop&w=800&q=80',
        ],
        [
            'id' => 7,
            'name' => 'Choco Almond Croissant',
            'desc' => 'Croissant berlapis renyah dengan dark chocolate lumer dan almond panggang',
            'price' => 32000,
            'category' => 'pastry',
            'image' => asset('images/croissant.jpg'),
            'fallback' => 'https://images.unsplash.com/photo-1555507036-ab1f4038808a?auto=format&fit=crop&w=800&q=80',
        ],
        [
            'id' => 8,
            'name' => 'Shared Spot · 1 Jam',
            'desc' => 'Meja individu di area shared space dengan Wi-Fi 600 Mbps & stopkontak',
            'price' => 25000,
            'category' => 'shared-space',
            'is_room' => true,
            'image' => asset('images/share.jpg'),
            'fallback' => 'https://images.unsplash.com/photo-1497366216548-37526070297c?auto=format&fit=crop&w=800&q=80',
        ],
        [
            'id' => 9,
            'name' => 'Private Room Saga · 1 Jam',
            'desc' => 'Ruang rapat kedap suara kapasitas 6–10 orang dengan Smart TV & whiteboard',
            'price' => 150000,
            'category' => 'private-space',
            'is_room' => true,
            'image' => asset('images/private.jpg'),
            'fallback' => 'https://images.unsplash.com/photo-1497366811353-6870744d04b2?auto=format&fit=crop&w=800&q=80',
        ],
        [
            'id' => 10,
            'name' => 'Chill Corner Lounge · 1 Jam',
            'desc' => 'Area sofa santai kapasitas 1–4 orang untuk kerja ringan & diskusi santai',
            'price' => 35000,
            'category' => 'lounge-space',
            'is_room' => true,
            'image' => asset('images/chill.jpg'),
            'fallback' => 'https://images.unsplash.com/photo-1524758631624-e2822e304c36?auto=format&fit=crop&w=800&q=80',
        ],
    ];

    $initialCategory = request('kategori', 'semua');

    $serviceData = $serviceData ?? [
        'cafe' => [
            'locations' => ['Area Cafe Indoor', 'Area Cafe Outdoor', 'Meja Loft'],
            'tables' => [
                ['code' => 'C-01', 'booked' => false],
                ['code' => 'C-02', 'booked' => false],
                ['code' => 'C-03', 'booked' => true],
                ['code' => 'C-04', 'booked' => false],
                ['code' => 'C-05', 'booked' => false],
                ['code' => 'C-06', 'booked' => false],
                ['code' => 'C-07', 'booked' => true],
                ['code' => 'C-08', 'booked' => false],
            ],
        ],
        'cowork' => [
            'enabled' => true,
            'rooms' => [
                [
                    'id'            => 1,
                    'name'          => 'Shared Desk A',
                    'jenis_ruangan' => 'shared',
                    'seats'         => [
                        ['code' => 'A-01', 'booked' => false],
                        ['code' => 'A-02', 'booked' => false],
                        ['code' => 'A-03', 'booked' => true],
                        ['code' => 'A-04', 'booked' => false],
                        ['code' => 'A-05', 'booked' => false],
                        ['code' => 'A-06', 'booked' => false],
                    ],
                ],
                [
                    'id'            => 2,
                    'name'          => 'Shared Desk B',
                    'jenis_ruangan' => 'shared',
                    'seats'         => [
                        ['code' => 'B-01', 'booked' => false],
                        ['code' => 'B-02', 'booked' => true],
                        ['code' => 'B-03', 'booked' => false],
                        ['code' => 'B-04', 'booked' => false],
                    ],
                ],
                [
                    'id'            => 3,
                    'name'          => 'Ruang Merapi (Private)',
                    'jenis_ruangan' => 'private',
                    'seats'         => [],
                ],
                [
                    'id'            => 4,
                    'name'          => 'Ruang Rinjani (Private)',
                    'jenis_ruangan' => 'private',
                    'seats'         => [],
                ],
            ],
        ],
    ];
@endphp

@section('title', 'Transaksi Menu Kasir — Pangrango Space')

@section('content')
    <div x-data="kasirMenuPos()" @keydown.escape.window="paymentModal = false" class="space-y-5">

        {{-- Header & Search --}}
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 pb-4 border-b border-slate-200/80">
            <div>
                <div class="flex items-center gap-2.5 flex-wrap">
                    <h1 class="font-sans text-2xl sm:text-3xl font-extrabold text-[#1B3800] tracking-tight">Transaksi Menu</h1>
                    <span class="px-3 py-1 rounded-full bg-[#D7F59E] text-[#1B3800] font-sans text-[11px] font-bold">
                        Shift Aktif
                    </span>
                </div>
                <p class="mt-0.5 font-body text-xs text-slate-500">{{ $kasirDate }}</p>
            </div>

            <div class="relative w-full md:w-72">
                <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none">
                    <iconify-icon icon="lucide:search" width="16" height="16" class="block"></iconify-icon>
                </span>
                <input
                    x-model="search"
                    type="search"
                    placeholder="Cari menu atau kode PGW..."
                    class="w-full pl-9 pr-4 py-2 rounded-full bg-[#F4F6EE] text-xs text-[#333333] placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-[#94DD22]"
                >
            </div>
        </div>

        {{-- Grid Katalog & Panel Pesanan Aktif --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

            {{-- Katalog Menu (Kiri) --}}
            <div class="lg:col-span-8 space-y-5">

                {{-- ================= DETAIL LAYANAN & PENGANTARAN (SEPERTI DASHBOARD PENGGUNA) ================= --}}
                <div class="rounded-2xl border border-[#C3E69A]/70 bg-[#F4F6EE]/70 p-4 sm:p-5">
                    <div class="flex flex-wrap items-center justify-between gap-2.5">
                        <div>
                            <h2 class="font-sans text-sm sm:text-base font-extrabold text-[#1B3800]">
                                Detail Layanan &amp; Pengantaran
                            </h2>
                            <p class="font-body text-[11px] text-slate-600 mt-0.5">
                                Pilih area layanan agar pesanan diantar ke meja kafe atau ruangan coworking yang tepat.
                            </p>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-[#E2F4C7] text-[#1B3800] font-body text-[11px] font-semibold shrink-0">
                                <iconify-icon icon="lucide:map-pin" width="14" height="14" class="shrink-0"></iconify-icon>
                                <span x-text="deliveryBadgeText"></span>
                            </span>

                            <a
                                href="{{ route('kasir.spaces') }}"
                                wire:navigate
                                class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl bg-[#1B3800] hover:bg-[#274f02] text-white font-sans text-[11px] font-bold transition-colors shrink-0"
                            >
                                <iconify-icon icon="lucide:building-2" width="13" height="13" class="text-[#94DD22]"></iconify-icon>
                                <span>Transaksi Ruangan</span>
                                <iconify-icon icon="lucide:arrow-right" width="13" height="13"></iconify-icon>
                            </a>
                        </div>
                    </div>

                    {{-- Jenis Layanan: Cafe vs Coworking Space --}}
                    <div class="mt-4">
                        <span class="block font-sans text-xs font-bold text-[#1B3800] mb-2">
                            Jenis Layanan
                        </span>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <button
                                type="button"
                                @click="setServiceType('cafe')"
                                :class="serviceType === 'cafe' ? 'border-2 border-[#1B3800]' : 'border border-slate-200 hover:border-[#94DD22]'"
                                class="flex items-center gap-3 p-3.5 rounded-xl bg-white text-left transition-all cursor-pointer"
                            >
                                <span
                                    :class="serviceType === 'cafe' ? 'bg-[#1B3800] text-[#94DD22]' : 'bg-slate-100 text-[#1B3800]'"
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
                                @click="setServiceType('cowork')"
                                :class="serviceType === 'cowork' ? 'border-2 border-[#1B3800]' : 'border border-slate-200 hover:border-[#94DD22]'"
                                class="flex items-center gap-3 p-3.5 rounded-xl bg-white text-left transition-all cursor-pointer"
                            >
                                <span
                                    :class="serviceType === 'cowork' ? 'bg-[#1B3800] text-[#94DD22]' : 'bg-slate-100 text-[#1B3800]'"
                                    class="w-9 h-9 rounded-lg flex items-center justify-center shrink-0 transition-colors"
                                >
                                    <iconify-icon icon="lucide:layout-grid" width="16" height="16"></iconify-icon>
                                </span>
                                <div class="min-w-0 flex-1">
                                    <span class="block font-sans text-xs font-bold text-[#1B3800]">Coworking Space</span>
                                    <span class="block font-body text-[11px] text-slate-500">Antar ke ruangan Private / kursi Shared</span>
                                </div>
                            </button>
                        </div>
                    </div>

                    {{-- Pilih Area Cafe --}}
                    <div x-show="serviceType === 'cafe'" class="mt-4">
                        <label for="kasir-cafe-location" class="block font-sans text-xs font-bold text-[#1B3800] mb-1.5">
                            Area Cafe
                        </label>
                        <select
                            id="kasir-cafe-location"
                            x-model="cafeLocation"
                            class="w-full sm:w-80 px-4 py-2 rounded-xl border border-slate-300 bg-white font-body text-xs text-[#333333] focus:outline-none focus:border-[#94DD22] cursor-pointer"
                        >
                            <template x-for="loc in (serviceData.cafe?.locations || [])" :key="loc">
                                <option :value="loc" x-text="loc"></option>
                            </template>
                        </select>
                    </div>

                    {{-- Pilih Ruangan Coworking --}}
                    <div x-cloak x-show="serviceType === 'cowork'" class="mt-4">
                        <label for="kasir-cowork-room" class="block font-sans text-xs font-bold text-[#1B3800] mb-1.5">
                            Pilih Ruangan Coworking
                        </label>
                        <select
                            id="kasir-cowork-room"
                            x-model="selectedRoomId"
                            @change="onCoworkRoomChange()"
                            class="w-full sm:w-80 px-4 py-2 rounded-xl border border-slate-300 bg-white font-body text-xs text-[#333333] focus:outline-none focus:border-[#94DD22] cursor-pointer"
                        >
                            <template x-for="room in coworkRooms" :key="room.id">
                                <option :value="String(room.id)" x-text="`${room.name} (${room.jenis_ruangan === 'private' ? 'Private' : 'Shared'})`"></option>
                            </template>
                        </select>

                        <p
                            x-show="selectedCoworkRoom?.jenis_ruangan === 'private'"
                            class="mt-2 font-body text-[11px] text-[#5b8e09] font-semibold"
                        >
                            Ruang Private dipilih — pesanan akan diantarkan langsung ke ruangan tanpa perlu memilih kursi.
                        </p>
                    </div>

                    {{-- Pilih Nomor Meja (Cafe) / Pilih Kursi (Cowork Shared) --}}
                    <div x-show="needsSeatPicker" class="mt-4">
                        <div class="flex items-center gap-4 mb-2">
                            <span class="font-sans text-xs font-bold text-[#1B3800]" x-text="serviceType === 'cafe' ? 'Pilih Nomor Meja Cafe' : 'Pilih Kursi Ruangan'"></span>
                            <span x-text="`Tersedia: ${availableSeatsCount} ${serviceType === 'cafe' ? 'meja' : 'kursi'}`" class="font-body text-[11px] text-slate-500"></span>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <template x-for="s in activeSeats" :key="s.code">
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

                {{-- Grid Kartu Menu --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <template x-for="item in filteredCatalog" :key="item.id">
                        <button
                            @click="addToCart(item)"
                            type="button"
                            class="text-left rounded-2xl border border-slate-200 hover:border-[#94DD22] bg-white overflow-hidden transition-all hover:shadow-md flex flex-col justify-between group cursor-pointer"
                        >
                            <div class="h-44 w-full overflow-hidden bg-[#F4F6EE]">
                                <img
                                    :src="item.image"
                                    :alt="item.name"
                                    x-on:error="$el.src = item.fallback"
                                    class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300"
                                >
                            </div>

                            <div class="p-4 flex-1 flex flex-col justify-between w-full">
                                <div>
                                    <h3 class="font-sans text-base font-bold text-[#1B3800]" x-text="item.name"></h3>
                                    <p class="mt-1 font-body text-xs text-slate-500 leading-relaxed line-clamp-2" x-text="item.desc"></p>
                                </div>

                                <div class="mt-3 flex items-center justify-between">
                                    <span class="font-sans text-lg font-extrabold text-[#1B3800]" x-text="formatSpaceRupiah(item.price)"></span>
                                    <span class="w-7 h-7 rounded-full bg-[#F4F6EE] group-hover:bg-[#94DD22] text-[#1B3800] inline-flex items-center justify-center transition-colors">
                                        <iconify-icon icon="lucide:plus" width="15" height="15" class="block"></iconify-icon>
                                    </span>
                                </div>
                            </div>
                        </button>
                    </template>
                </div>

                <div x-cloak x-show="filteredCatalog.length === 0" class="rounded-2xl border border-dashed border-slate-300 bg-[#F4F6EE]/50 p-10 text-center">
                    <p class="font-sans text-sm font-bold text-[#1B3800]">Menu tidak ditemukan</p>
                    <p class="mt-1 font-body text-xs text-slate-500">Coba ubah kata kunci pencarian atau pilih kategori Lainnya.</p>
                </div>
            </div>

            {{-- Panel Pesanan Aktif (Kanan) --}}
            <aside class="lg:col-span-4 rounded-2xl border border-slate-200 bg-white p-5 sticky top-6 space-y-4 shadow-xs">
                <div class="flex items-start justify-between gap-2 pb-3 border-b border-slate-100">
                    <div>
                        <h2 class="font-sans text-base font-extrabold text-[#1B3800]">Pesanan Aktif</h2>
                        <p class="font-mono text-[11px] text-slate-500 mt-0.5" x-text="`${orderCode} · ${deliveryBadgeText}`"></p>
                    </div>
                    <button @click="resetCart()" type="button" class="font-sans text-xs font-bold text-red-600 hover:underline cursor-pointer">
                        Reset
                    </button>
                </div>

                {{-- Daftar Item Pesanan --}}
                <div class="space-y-3 max-h-60 overflow-y-auto pr-1">
                    <template x-for="row in cart" :key="row.id">
                        <div class="flex items-center justify-between gap-2">
                            <div class="min-w-0">
                                <p class="font-sans text-xs font-bold text-[#1B3800] truncate" x-text="row.name"></p>
                                <p class="font-body text-[11px] text-slate-500" x-text="formatCompactRupiah(row.price)"></p>
                            </div>
                            <div class="flex items-center gap-2 shrink-0">
                                <button
                                    @click="decrementQty(row.id)"
                                    type="button"
                                    class="w-6 h-6 rounded-full border border-slate-200 hover:bg-[#F4F6EE] text-[#1B3800] text-xs font-bold inline-flex items-center justify-center cursor-pointer"
                                >&minus;</button>
                                <span class="font-sans text-xs font-bold text-[#1B3800] w-4 text-center" x-text="row.qty"></span>
                                <button
                                    @click="incrementQty(row.id)"
                                    type="button"
                                    class="w-6 h-6 rounded-full border border-slate-200 hover:bg-[#F4F6EE] text-[#1B3800] text-xs font-bold inline-flex items-center justify-center cursor-pointer"
                                >+</button>
                            </div>
                        </div>
                    </template>

                    <div x-cloak x-show="cart.length === 0" class="py-6 text-center font-body text-xs text-slate-400">
                        Belum ada item dipilih. Klik menu di sebelah kiri untuk menambahkan.
                    </div>
                </div>

                {{-- Tukar Poin Member --}}
                <div class="rounded-2xl bg-[#F4F6EE] p-3.5 space-y-2.5 border border-[#C3E69A]/60">
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2 min-w-0">
                            <span class="text-[#1B3800] shrink-0">
                                <iconify-icon icon="lucide:plus-circle" width="16" height="16" class="block"></iconify-icon>
                            </span>
                            <div class="min-w-0">
                                <p class="font-sans text-[11px] font-bold text-[#1B3800]">Tukar Poin Member</p>
                                <p class="font-body text-[10px] text-slate-500 truncate" x-text="`${memberName} · Tersedia ${availablePoints} Poin`"></p>
                            </div>
                        </div>
                        <button
                            @click="togglePoints()"
                            :class="usePoints ? 'bg-[#1B3800] text-white' : 'bg-white text-slate-600 border border-slate-200'"
                            type="button"
                            class="px-2.5 py-1 rounded-full text-[10px] font-bold inline-flex items-center gap-1 shrink-0 cursor-pointer transition-colors"
                        >
                            <iconify-icon x-show="usePoints" icon="lucide:check" width="12" height="12" class="block"></iconify-icon>
                            <span x-text="usePoints ? 'Aktif' : 'Pakai'"></span>
                        </button>
                    </div>

                    <div x-show="usePoints" class="space-y-2 pt-1 border-t border-slate-200/80">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-body text-[10px] text-slate-600">Poin Ditukar (1 Poin = Rp100)</span>
                            <div class="flex items-center gap-1.5">
                                <input
                                    x-model.number="redeemPoints"
                                    @input="clampPoints()"
                                    type="number"
                                    min="0"
                                    :max="maxUsablePoints"
                                    class="w-14 px-2 py-1 rounded-lg bg-white border border-slate-200 text-center font-sans text-xs font-bold text-[#1B3800] focus:outline-none focus:ring-1 focus:ring-[#94DD22]"
                                >
                                <button
                                    @click="useAllPoints()"
                                    type="button"
                                    class="px-2.5 py-1 rounded-lg bg-white border border-slate-200 hover:bg-[#D7F59E] font-sans text-[10px] font-bold text-[#1B3800] cursor-pointer"
                                >
                                    Semua
                                </button>
                            </div>
                        </div>

                        <div class="flex items-center justify-between text-[10px] font-semibold">
                            <span class="text-slate-500" x-text="`Sisa Poin: ${availablePoints - effectivePoints} Poin`"></span>
                            <span class="text-[#1B3800]" x-text="`Potongan: -${formatCompactRupiah(pointDiscount)}`"></span>
                        </div>
                    </div>
                </div>

                {{-- Metode Pembayaran --}}
                <div>
                    <p class="font-sans text-[11px] font-bold text-slate-500 mb-2">Metode Pembayaran</p>
                    <div class="grid grid-cols-3 gap-2">
                        <template x-for="method in ['QRIS', 'Tunai', 'Kartu']" :key="method">
                            <button
                                @click="paymentMethod = method"
                                :class="paymentMethod === method
                                    ? 'bg-[#D7F59E] border-[#94DD22] text-[#1B3800] font-bold'
                                    : 'bg-white border-slate-200 text-slate-600 hover:border-[#1B3800]'"
                                type="button"
                                class="py-1.5 rounded-xl border font-sans text-xs transition-colors cursor-pointer"
                                x-text="method"
                            ></button>
                        </template>
                    </div>
                </div>

                {{-- Ringkasan Total --}}
                <div class="pt-3 border-t border-slate-100 space-y-1.5 text-xs">
                    <div class="flex items-center justify-between text-slate-600">
                        <span>Subtotal</span>
                        <span class="font-sans font-semibold text-[#1B3800]" x-text="formatCompactRupiah(subtotal)"></span>
                    </div>
                    <div x-show="pointDiscount > 0" class="flex items-center justify-between text-emerald-700">
                        <span x-text="`Potongan Poin (${effectivePoints} poin)`"></span>
                        <span class="font-sans font-semibold" x-text="`-${formatCompactRupiah(pointDiscount)}`"></span>
                    </div>
                    <div class="flex items-center justify-between pt-1.5 text-[#1B3800]">
                        <span class="font-sans text-sm font-extrabold">Total Bayar</span>
                        <span class="font-sans text-lg font-extrabold" x-text="formatCompactRupiah(totalPay)"></span>
                    </div>
                </div>

                <button
                    @click="openPayment()"
                    :disabled="cart.length === 0"
                    type="button"
                    class="w-full py-3 rounded-full bg-[#1B3800] hover:bg-[#274f02] disabled:opacity-40 text-white font-sans text-xs font-extrabold inline-flex items-center justify-center gap-2 transition-colors cursor-pointer"
                >
                    <iconify-icon icon="lucide:receipt" width="15" height="15" class="block"></iconify-icon>
                    <span x-text="`Proses Bayar · ${paymentMethod}`"></span>
                </button>
            </aside>
        </div>

        {{-- Modal Konfirmasi Pembayaran --}}
        <div x-cloak x-show="paymentModal" x-transition.opacity.duration.200ms class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/45 backdrop-blur-xs">
            <div x-show="paymentModal" x-transition.scale.95.duration.220ms @click.outside="paymentModal = false" class="w-full max-w-sm rounded-3xl bg-white p-6 shadow-xl space-y-4">
                <div class="flex items-center justify-between">
                    <h3 class="font-sans text-base font-extrabold text-[#1B3800]" x-text="`Pembayaran ${paymentMethod}`"></h3>
                    <button @click="paymentModal = false" type="button" class="text-slate-400 hover:text-slate-700 cursor-pointer">
                        <iconify-icon icon="lucide:x" width="18" height="18" class="block"></iconify-icon>
                    </button>
                </div>

                <div class="rounded-2xl bg-[#F4F6EE] p-4 space-y-1.5 text-xs">
                    <div class="flex justify-between">
                        <span class="text-slate-500">Kode Transaksi</span>
                        <span class="font-mono font-bold text-[#1B3800]" x-text="orderCode"></span>
                    </div>
                    <div class="flex justify-between gap-2">
                        <span class="text-slate-500 shrink-0">Layanan / Pelanggan</span>
                        <span class="font-semibold text-[#1B3800] text-right" x-text="`${memberName} · ${deliveryBadgeText}`"></span>
                    </div>
                    <div class="flex justify-between pt-2 border-t border-slate-200/80">
                        <span class="font-bold text-[#1B3800]">Total Tagihan</span>
                        <span class="font-sans text-base font-extrabold text-[#1B3800]" x-text="formatCompactRupiah(totalPay)"></span>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2">
                    <button @click="paymentModal = false" type="button" class="px-4 py-2 rounded-full border border-slate-200 font-sans text-xs font-bold text-[#1B3800] cursor-pointer">
                        Batal
                    </button>
                    <button @click="completePayment()" type="button" class="px-5 py-2 rounded-full bg-[#94DD22] hover:bg-[#83CA10] font-sans text-xs font-extrabold text-[#1B3800] cursor-pointer">
                        Konfirmasi Lunas
                    </button>
                </div>
            </div>
        </div>

        {{-- Toast Notifikasi --}}
        <div
            x-cloak
            x-show="toastMessage !== ''"
            x-transition
            class="fixed bottom-5 right-5 z-50 px-5 py-3 rounded-2xl bg-[#1B3800] text-white font-sans text-xs font-bold shadow-lg flex items-center gap-2"
        >
            <iconify-icon icon="lucide:check-circle-2" width="16" height="16" class="text-[#94DD22]"></iconify-icon>
            <span x-text="toastMessage"></span>
        </div>
    </div>

    <script>
        function kasirMenuPos() {
            const serviceData = @js($serviceData);
            const firstCafeSeat = (serviceData.cafe?.tables || []).find((t) => !t.booked)?.code || 'C-01';
            const firstRoom = (serviceData.cowork?.rooms || [])[0] || null;

            return {
                search: '',
                activeCategory: @js($initialCategory),
                serviceData,
                serviceType: 'cafe',
                cafeLocation: serviceData.cafe?.locations?.[0] || 'Area Cafe Indoor',
                selectedRoomId: firstRoom ? String(firstRoom.id) : '',
                seat: firstCafeSeat,
                orderCode: '#TRX-1042',
                tableName: 'Meja Loft #4',
                memberName: 'Dina Aulia',
                availablePoints: 200,
                usePoints: true,
                redeemPoints: 100,
                paymentMethod: 'QRIS',
                paymentModal: false,
                toastMessage: '',
                catalog: @js($catalogItems),
                cart: [
                    { id: 1, name: 'Fresh Focus Combo', price: 50000, qty: 1 },
                    { id: 2, name: 'Butterscotch Sea Salt Latte', price: 30000, qty: 1 },
                ],
                get coworkRooms() {
                    return this.serviceData.cowork?.rooms || [];
                },
                get selectedCoworkRoom() {
                    return this.coworkRooms.find((r) => String(r.id) === String(this.selectedRoomId)) || this.coworkRooms[0] || null;
                },
                get activeSeats() {
                    if (this.serviceType === 'cafe') {
                        return this.serviceData.cafe?.tables || [];
                    }
                    return this.selectedCoworkRoom?.seats || [];
                },
                get needsSeatPicker() {
                    if (this.serviceType === 'cafe') return true;
                    return this.selectedCoworkRoom?.jenis_ruangan !== 'private';
                },
                get availableSeatsCount() {
                    return this.activeSeats.filter((s) => !s.booked).length;
                },
                get deliveryBadgeText() {
                    if (this.serviceType === 'cafe') {
                        return `Cafe · ${this.cafeLocation}${this.seat ? ' · Meja ' + this.seat : ''}`;
                    }
                    const room = this.selectedCoworkRoom;
                    if (!room) return 'Coworking Space';
                    if (room.jenis_ruangan === 'private') {
                        return `Coworking · ${room.name}`;
                    }
                    return `Coworking · ${room.name}${this.seat ? ' · Kursi ' + this.seat : ''}`;
                },
                setServiceType(type) {
                    this.serviceType = type;
                    const firstAvail = this.activeSeats.find((s) => !s.booked);
                    this.seat = firstAvail ? firstAvail.code : '';
                },
                onCoworkRoomChange() {
                    const firstAvail = this.activeSeats.find((s) => !s.booked);
                    this.seat = firstAvail ? firstAvail.code : '';
                },
                get filteredCatalog() {
                    const q = this.search.trim().toLowerCase();
                    return this.catalog.filter((item) => {
                        const matchCat =
                            this.activeCategory === 'semua' ||
                            (this.activeCategory === 'sewa-ruang' ? Boolean(item.is_room) : item.category === this.activeCategory);
                        const matchSearch = !q || `${item.name} ${item.desc}`.toLowerCase().includes(q);
                        return matchCat && matchSearch;
                    });
                },
                get subtotal() {
                    return this.cart.reduce((sum, item) => sum + item.price * item.qty, 0);
                },
                get maxUsablePoints() {
                    return Math.min(this.availablePoints, Math.floor(this.subtotal / 100));
                },
                get effectivePoints() {
                    if (!this.usePoints) return 0;
                    return Math.max(0, Math.min(Number(this.redeemPoints) || 0, this.maxUsablePoints));
                },
                get pointDiscount() {
                    return this.effectivePoints * 100;
                },
                get totalPay() {
                    return Math.max(0, this.subtotal - this.pointDiscount);
                },
                formatSpaceRupiah(n) {
                    return 'Rp ' + new Intl.NumberFormat('id-ID').format(Number(n) || 0);
                },
                formatCompactRupiah(n) {
                    return 'Rp' + new Intl.NumberFormat('id-ID').format(Number(n) || 0);
                },
                addToCart(item) {
                    const found = this.cart.find((c) => c.id === item.id);
                    if (found) found.qty += 1;
                    else this.cart.push({ id: item.id, name: item.name, price: item.price, qty: 1 });
                    this.clampPoints();
                },
                incrementQty(id) {
                    const found = this.cart.find((c) => c.id === id);
                    if (found) found.qty += 1;
                    this.clampPoints();
                },
                decrementQty(id) {
                    const idx = this.cart.findIndex((c) => c.id === id);
                    if (idx === -1) return;
                    if (this.cart[idx].qty > 1) this.cart[idx].qty -= 1;
                    else this.cart.splice(idx, 1);
                    this.clampPoints();
                },
                togglePoints() {
                    this.usePoints = !this.usePoints;
                    this.clampPoints();
                },
                useAllPoints() {
                    this.redeemPoints = this.maxUsablePoints;
                },
                clampPoints() {
                    if (this.redeemPoints < 0) this.redeemPoints = 0;
                    if (this.redeemPoints > this.maxUsablePoints) this.redeemPoints = this.maxUsablePoints;
                },
                resetCart() {
                    this.cart = [];
                    this.redeemPoints = 0;
                },
                openPayment() {
                    if (this.cart.length > 0) this.paymentModal = true;
                },
                completePayment() {
                    this.paymentModal = false;
                    const paidCode = this.orderCode;
                    this.availablePoints = Math.max(0, this.availablePoints - this.effectivePoints);
                    this.cart = [];
                    this.redeemPoints = 0;
                    const nextNum = Number(paidCode.replace(/\D/g, '')) + 1;
                    this.orderCode = `#TRX-${nextNum}`;
                    this.toastMessage = `Transaksi ${paidCode} berhasil dibayar via ${this.paymentMethod}`;
                    setTimeout(() => { this.toastMessage = ''; }, 3500);
                },
            };
        }
    </script>
@endsection
