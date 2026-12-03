@extends('layouts.app')

@php
    // =========================================================================
    // DATA FALLBACK DUMMY LENGKAP (ID 1 - 20)
    // Nantinya otomatis tertimpa oleh Controller Backend ($menu & $recommendations)
    // =========================================================================
    $allMenus = [
        1 => (object) [
            'id' => 1,
            'name' => 'Fresh Focus Combo',
            'category' => 'Paket',
            'sub_category' => 'Combo Meal & Drink',
            'flavor_profile' => 'Gurih renyah roti bakar dengan kesegaran lime squash.',
            'description' => 'Perpaduan club sandwich panggang isi telur, daging asap, keju leleh, dan sayuran segar lengkap dengan kentang goreng renyah serta segelas Lime Squash dingin untuk menjaga fokus kerja.',
            'price' => 50000,
            'image' => asset('images/sandwich.jpg'),
            'servings' => [],
            'sizes' => [
                ['label' => 'Reguler Combo', 'price' => 50000],
                ['label' => 'Large Combo', 'price' => 62000],
            ],
        ],
        2 => (object) [
            'id' => 2,
            'name' => 'Lunch Break Fuel',
            'category' => 'Paket',
            'sub_category' => 'Combo Meal & Drink',
            'flavor_profile' => 'Gurih sedap rempah nasi goreng dengan teh lemon segar.',
            'description' => 'Nasi goreng spesial racikan chef dengan potongan ayam panggang, telur, dan sayuran segar, dipadukan dengan Iced Lemon Tea atau Es Teh manis untuk mengisi ulang energimu.',
            'price' => 55000,
            'image' => asset('images/nasgor.jpg'),
            'servings' => [],
            'sizes' => [
                ['label' => 'Reguler Combo', 'price' => 55000],
                ['label' => 'Extra Ayam Combo', 'price' => 65000],
            ],
        ],
        3 => (object) [
            'id' => 3,
            'name' => 'Butterscotch Sea Salt Latte',
            'category' => 'Coffee',
            'sub_category' => 'Signature Coffee',
            'flavor_profile' => 'Manis karamel, creamy, buttery, dengan sentuhan gurih.',
            'description' => 'Sirup dengan cita rasa manis khas perpaduan gula karamel dan mentega, memberikan sentuhan rasa buttery yang lembut dengan aroma karamel yang harum. Cocok dipadukan dengan espresso dan susu creamy untuk menghasilkan rasa kopi yang manis dan kaya.',
            'price' => 35000,
            'image' => asset('images/latte.jpg'),
            'servings' => [
                ['key' => 'iced', 'label' => 'Dingin (Iced)'],
                ['key' => 'hot', 'label' => 'Panas (Hot)'],
            ],
            'sizes' => [
                ['label' => 'Reguler (250 ml)', 'price' => 35000],
                ['label' => 'Large (350 ml)', 'price' => 41000],
            ],
        ],
        4 => (object) [
            'id' => 4,
            'name' => 'Iced Pangrango Americano',
            'category' => 'Coffee',
            'sub_category' => 'Classic Espresso',
            'flavor_profile' => 'Bold, clean, sedikit floral dengan aftertaste cokelat hitam.',
            'description' => 'Double shot espresso dari biji arabika pilihan lereng Pangrango yang diseduh presisi bersama air mineral dingin untuk rasa kopi hitam yang bersih dan menyegarkan.',
            'price' => 20000,
            'image' => asset('images/americano.jpg'),
            'servings' => [
                ['key' => 'iced', 'label' => 'Dingin (Iced)'],
                ['key' => 'hot', 'label' => 'Panas (Hot)'],
            ],
            'sizes' => [
                ['label' => 'Reguler (250 ml)', 'price' => 20000],
                ['label' => 'Large (350 ml)', 'price' => 26000],
            ],
        ],
        5 => (object) [
            'id' => 5,
            'name' => 'Hot Artisan Caffe Latte',
            'category' => 'Coffee',
            'sub_category' => 'Signature Coffee',
            'flavor_profile' => 'Creamy susu steamed halus dengan aroma espresso seimbang.',
            'description' => 'Espresso single origin berpadu susu steamed micro-foam halus dengan sentuhan latte art hangat, teman ideal untuk pagi produktif.',
            'price' => 30000,
            'image' => asset('images/butterscotch.jpg'),
            'servings' => [
                ['key' => 'hot', 'label' => 'Panas (Hot)'],
                ['key' => 'iced', 'label' => 'Dingin (Iced)'],
            ],
            'sizes' => [
                ['label' => 'Reguler (250 ml)', 'price' => 30000],
                ['label' => 'Large (350 ml)', 'price' => 36000],
            ],
        ],
        6 => (object) [
            'id' => 6,
            'name' => 'Lychee Mint Iced Tea',
            'category' => 'Non-Coffee',
            'sub_category' => 'Artisan Tea',
            'flavor_profile' => 'Manis segar buah leci dengan aroma teh dan daun mint dingin.',
            'description' => 'Teh seduh premium dingin yang dipadukan dengan sirup dan buah leci utuh manis serta daun mint segar.',
            'price' => 28000,
            'image' => asset('images/lctea.jpg'),
            'servings' => [
                ['key' => 'iced', 'label' => 'Dingin (Iced)'],
            ],
            'sizes' => [
                ['label' => 'Reguler (300 ml)', 'price' => 28000],
                ['label' => 'Large (400 ml)', 'price' => 34000],
            ],
        ],
        7 => (object) [
            'id' => 7,
            'name' => 'Blue Citrus Sparkle',
            'category' => 'Non-Coffee',
            'sub_category' => 'Refreshing Mocktail',
            'flavor_profile' => 'Asam manis segar jeruk nipis dengan sensasi soda berkarbonasi.',
            'description' => 'Mocktail soda biru menyegarkan dengan perasan jeruk nipis asli, es batu kristal, dan daun mint untuk menyegarkan sore harimu.',
            'price' => 32000,
            'image' => asset('images/mocktail.jpg'),
            'servings' => [
                ['key' => 'iced', 'label' => 'Dingin (Iced)'],
            ],
            'sizes' => [
                ['label' => 'Reguler (300 ml)', 'price' => 32000],
                ['label' => 'Large (400 ml)', 'price' => 38000],
            ],
        ],
        8 => (object) [
            'id' => 8,
            'name' => 'Beef Steak Spaghetti Aglio',
            'category' => 'Main',
            'sub_category' => 'Pasta & Western',
            'flavor_profile' => 'Gurih bawang putih, smoky beef, dengan aroma rosemary.',
            'description' => 'Spaghetti al dente yang ditumis dengan minyak zaitun, bawang putih, jamur tumis, serta irisan beef steak panggang yang juicy dan harum daun rosemary.',
            'price' => 60000,
            'image' => asset('images/spaghetti.jpg'),
            'servings' => [],
            'sizes' => [
                ['label' => 'Reguler Plate', 'price' => 60000],
                ['label' => 'Large Plate', 'price' => 75000],
            ],
        ],
        9 => (object) [
            'id' => 9,
            'name' => 'Crispy Chicken Katsu Bowl',
            'category' => 'Main',
            'sub_category' => 'Rice Bowl',
            'flavor_profile' => 'Renyah daging ayam katsu dengan saus teriyaki wijen gurih manis.',
            'description' => 'Dada ayam fillet goreng tepung panko renyah disajikan dengan nasi putih hangat, tumis jagung buncis wortel, dan saus teriyaki tabur wijen.',
            'price' => 40000,
            'image' => asset('images/katsu.jpg'),
            'servings' => [],
            'sizes' => [
                ['label' => 'Reguler Bowl', 'price' => 40000],
                ['label' => 'Double Katsu', 'price' => 52000],
            ],
        ],
        10 => (object) [
            'id' => 10,
            'name' => 'Sea Salt Butter Bread',
            'category' => 'Pastry',
            'sub_category' => 'Artisan Bakery',
            'flavor_profile' => 'Lembut empuk dengan rasa butter gurih dan sentuhan sea salt.',
            'description' => 'Roti panggang ala Korea-Jepang yang renyah di bagian bawah, lembut berserat di dalam dengan isian salted butter dan taburan flaky sea salt.',
            'price' => 32000,
            'image' => asset('images/saltbread.jpg'),
            'servings' => [],
            'sizes' => [
                ['label' => '1 Pcs', 'price' => 18000],
                ['label' => 'Box Isi 2 Pcs', 'price' => 32000],
            ],
        ],
        11 => (object) [
            'id' => 11,
            'name' => 'Choco Almond Croissant',
            'category' => 'Pastry',
            'sub_category' => 'French Pastry',
            'flavor_profile' => 'Flaky renyah berpadu manis dark chocolate dan gurih almond.',
            'description' => 'Croissant butter berlapis renyah yang disiram dark chocolate lumer serta ditaburi irisan kacang almond panggang dan gula halus.',
            'price' => 32000,
            'image' => asset('images/croissant.jpg'),
            'servings' => [],
            'sizes' => [
                ['label' => 'Single (1 Pcs)', 'price' => 32000],
                ['label' => 'Duo Box (2 Pcs)', 'price' => 60000],
            ],
        ],
        12 => (object) [
            'id' => 12,
            'name' => 'Crispy Cheese Potato Ball',
            'category' => 'Snack',
            'sub_category' => 'Savory Bites',
            'flavor_profile' => 'Renyah di luar, lembut kentang dan keju lumer di dalam.',
            'description' => 'Bola-bola kentang goreng keemasan berisi keju mozzarella lumer, disajikan hangat dengan dua cocolan saus mayo creamy dan sambal.',
            'price' => 30000,
            'image' => asset('images/ball.jpg'),
            'servings' => [],
            'sizes' => [
                ['label' => 'Reguler (6 Pcs)', 'price' => 30000],
                ['label' => 'Sharing (10 Pcs)', 'price' => 45000],
            ],
        ],
        13 => (object) [
            'id' => 13,
            'name' => 'Cinnamon Churros',
            'category' => 'Snack',
            'sub_category' => 'Sweet Bites',
            'flavor_profile' => 'Renyah manis kayu manis berpadu dark chocolate pekat.',
            'description' => 'Churros goreng renyah di luar dan lembut di dalam, ditaburi gula kayu manis hangat serta disajikan bersama saus cocol dark chocolate.',
            'price' => 30000,
            'image' => asset('images/churros.jpg'),
            'servings' => [],
            'sizes' => [
                ['label' => 'Reguler (5 Pcs)', 'price' => 30000],
                ['label' => 'Sharing (9 Pcs)', 'price' => 48000],
            ],
        ],
        14 => (object) [
            'id' => 14,
            'name' => 'Classic Butter Croissant',
            'category' => 'Pastry',
            'sub_category' => 'French Pastry',
            'flavor_profile' => 'Aroma butter Prancis yang kaya dengan tekstur flaky lembut.',
            'description' => 'Croissant klasik autentik yang dipanggang fresh setiap pagi menggunakan butter premium, cocok disandingkan dengan kopi favoritmu.',
            'price' => 26000,
            'image' => asset('images/oricroissant.jpg'),
            'servings' => [],
            'sizes' => [
                ['label' => 'Single (1 Pcs)', 'price' => 26000],
                ['label' => 'Duo Box (2 Pcs)', 'price' => 48000],
            ],
        ],
        15 => (object) [
            'id' => 15,
            'name' => 'Strawberry Cream Shortcake',
            'category' => 'Pastry',
            'sub_category' => 'Artisan Cake',
            'flavor_profile' => 'Manis ringan whipped cream dengan segar asam stroberi.',
            'description' => 'Potongan sponge cake lembut berlapis whipped cream vanilla ringan dan potongan buah stroberi segar di setiap lapisannya.',
            'price' => 38000,
            'image' => asset('images/cake.jpg'),
            'servings' => [],
            'sizes' => [
                ['label' => '1 Slice', 'price' => 38000],
                ['label' => '2 Slices', 'price' => 72000],
            ],
        ],
        16 => (object) [
            'id' => 16,
            'name' => 'Blueberry Custard Pie',
            'category' => 'Pastry',
            'sub_category' => 'Tart & Pie',
            'flavor_profile' => 'Kulit pie renyah, custard vanilla lembut, dan blueberry segar.',
            'description' => 'Tartlet renyah berisi krim custard vanilla lembut yang ditutup dengan compote blueberry dan buah blueberry segar.',
            'price' => 34000,
            'image' => asset('images/pie.jpg'),
            'servings' => [],
            'sizes' => [
                ['label' => '1 Pcs', 'price' => 34000],
                ['label' => 'Box Isi 2 Pcs', 'price' => 64000],
            ],
        ],
        17 => (object) [
            'id' => 17,
            'name' => 'Vanilla Cream Choux',
            'category' => 'Snack',
            'sub_category' => 'Sweet Bites',
            'flavor_profile' => 'Kulit sus ringan dengan isian diplomat cream vanilla melimpah.',
            'description' => 'Kue sus klasik panggang dengan taburan gula halus dan isian krim custard vanilla dingin yang lumer di mulut.',
            'price' => 22000,
            'image' => asset('images/soes.jpg'),
            'servings' => [],
            'sizes' => [
                ['label' => 'Single (1 Pcs)', 'price' => 22000],
                ['label' => 'Box Isi 3 Pcs', 'price' => 60000],
            ],
        ],
        18 => (object) [
            'id' => 18,
            'name' => 'Matcha Cherry Macaroon',
            'category' => 'Snack',
            'sub_category' => 'Sweet Patisserie',
            'flavor_profile' => 'Matcha earthy berpadu manis-asam selai ceri dan krim susu.',
            'description' => 'Macaroon almond rasa matcha lembut dengan isian krim vanilla dan selai buah ceri segar di bagian tengah.',
            'price' => 28000,
            'image' => asset('images/macaroon.jpg'),
            'servings' => [],
            'sizes' => [
                ['label' => 'Isi 2 Pcs', 'price' => 28000],
                ['label' => 'Box Isi 4 Pcs', 'price' => 52000],
            ],
        ],
        19 => (object) [
            'id' => 19,
            'name' => 'Assorted Cream Mochi',
            'category' => 'Snack',
            'sub_category' => 'Japanese Dessert',
            'flavor_profile' => 'Kenyal lembut dengan isian buah, matcha, kacang merah, dan krim.',
            'description' => 'Mochi kenyal isi aneka varian rasa: stroberi utuh, matcha cream, red bean paste, dan milk custard.',
            'price' => 28000,
            'image' => asset('images/moci.jpg'),
            'servings' => [],
            'sizes' => [
                ['label' => 'Isi 2 Pcs', 'price' => 28000],
                ['label' => 'Assorted 4 Pcs', 'price' => 52000],
            ],
        ],
        20 => (object) [
            'id' => 20,
            'name' => 'Caramel Banana Roll',
            'category' => 'Snack',
            'sub_category' => 'Sweet Bites',
            'flavor_profile' => 'Manis karamel gula aren dengan pisang hangat dan kacang gurih.',
            'description' => 'Pisang manis digulung kulit lumpia renyah, disiram saus karamel gula aren hangat serta taburan irisan pisang dan kacang sangrai.',
            'price' => 25000,
            'image' => asset('images/pisang.jpg'),
            'servings' => [],
            'sizes' => [
                ['label' => 'Reguler (4 Pcs)', 'price' => 25000],
                ['label' => 'Large (6 Pcs)', 'price' => 35000],
            ],
        ],
    ];

    // Ambil menu sesuai $id dari route
    $menuId = (int) ($id ?? 3);
    $menu = $menu ?? ($allMenus[$menuId] ?? $allMenus[3]);

    // Ambil 3 rekomendasi menu lain (selain menu yang sedang dibuka)
    $recommendations = $recommendations ?? collect($allMenus)
        ->reject(fn ($item) => (int) $item->id === (int) $menu->id)
        ->take(3)
        ->values();

    $servings = $menu->servings ?? [];
    $sizes = $menu->sizes ?? [['label' => 'Reguler', 'price' => $menu->price]];
    $initialPrice = $sizes[0]['price'] ?? $menu->price;
@endphp

@section('title', $menu->name . ' — Pangrango Space')

@push('styles')
<style>
    .font-body {
        font-family: "Inter", ui-sans-serif, system-ui, sans-serif;
    }

    @keyframes pricePop {
        0% { transform: scale(0.95); opacity: 0.6; }
        100% { transform: scale(1); opacity: 1; }
    }

    .price-animate {
        animation: pricePop 0.25s cubic-bezier(0.22, 1, 0.36, 1);
    }
</style>
@endpush

@section('content')
    <section class="bg-white pt-6 pb-16 sm:pt-8 sm:pb-20">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

            {{-- ================= BREADCRUMB ================= --}}
            <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-xs font-body text-slate-500 animate-fade-up">
                <a href="{{ route('home') }}" class="hover:text-[#1B3800] transition-colors">Beranda</a>
                <span>/</span>
                <a href="{{ route('menu') }}" class="hover:text-[#1B3800] transition-colors">Menu</a>
                <span>/</span>
                <span class="font-semibold text-[#1B3800]">Detail Menu</span>
            </nav>

            {{-- ================= DETAIL UTAMA (2 KOLOM) ================= --}}
            <div class="mt-6 grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12 items-start">

                {{-- Kolom Kiri: Foto Menu --}}
                <div class="lg:col-span-6 animate-fade-up">
                    <div class="rounded-3xl border border-[#C3E69A] bg-white p-3 sm:p-4 shadow-xs">
                        <div class="relative overflow-hidden rounded-2xl bg-slate-100 aspect-[4/3] sm:aspect-[5/4] group">
                            <img
                                src="{{ $menu->image }}"
                                alt="{{ $menu->name }}"
                                class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-700"
                            >
                        </div>
                    </div>
                </div>

                {{-- Kolom Kanan: Info & Pilihan Varian --}}
                <div class="lg:col-span-6 animate-fade-up">
                    {{-- Badge Kategori --}}
                    <span class="inline-block px-4 py-1.5 rounded-full bg-[#94DD22] text-[#1B3800] font-sans font-bold text-xs tracking-wider uppercase">
                        {{ $menu->category }}
                    </span>

                    {{-- Nama Menu --}}
                    <h1 class="mt-4 font-sans text-3xl sm:text-4xl lg:text-[42px] font-extrabold text-[#1B3800] leading-[1.15] tracking-tight">
                        {{ $menu->name }}
                    </h1>

                    {{-- Harga Dinamis + Keterangan Pajak --}}
                    <div class="mt-3 flex flex-wrap items-baseline gap-3">
                        <p id="detail-price" class="font-sans text-2xl sm:text-3xl font-extrabold text-[#1B3800]">
                            Rp {{ number_format((int) $initialPrice, 0, ',', '.') }}
                        </p>
                        <span class="font-body text-xs text-slate-500">
                            Sudah termasuk pajak
                        </span>
                    </div>

                    {{-- Deskripsi Menu --}}
                    <p class="mt-4 font-body text-sm text-[#333333] leading-[1.5]">
                        {{ $menu->description }}
                    </p>

                    {{-- Box Spesifikasi & Pilihan Varian --}}
                    <div class="mt-6 rounded-2xl border border-[#C3E69A] bg-white p-5 sm:p-6 shadow-xs">
                        {{-- Kategori & Profil Rasa --}}
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pb-4 border-b border-slate-200">
                            <div>
                                <span class="block text-[10px] font-bold tracking-wider uppercase text-slate-400">
                                    KATEGORI
                                </span>
                                <span class="mt-1 block font-body text-xs sm:text-sm font-semibold text-[#1B3800]">
                                    {{ $menu->sub_category ?? $menu->category }}
                                </span>
                            </div>

                            <div>
                                <span class="block text-[10px] font-bold tracking-wider uppercase text-slate-400">
                                    PROFIL RASA
                                </span>
                                <span class="mt-1 block font-body text-xs sm:text-sm font-medium text-[#333333] leading-snug">
                                    {{ $menu->flavor_profile ?? 'Cita rasa khas buatan dapur Pangrango Space.' }}
                                </span>
                            </div>
                        </div>

                        {{-- Pilihan Penyajian (Muncul jika menu memiliki opsi penyajian) --}}
                        @if (count($servings) > 0)
                            <div class="mt-4">
                                <label class="block text-xs font-bold text-[#1B3800] mb-2.5">
                                    Pilihan Penyajian
                                </label>
                                <div class="grid grid-cols-2 gap-3" id="serving-options">
                                    @foreach ($servings as $index => $serving)
                                        <button
                                            type="button"
                                            data-serving="{{ $serving['label'] }}"
                                            class="serving-btn flex items-center justify-center gap-2 py-2.5 px-3 rounded-full border text-xs sm:text-sm transition-all duration-200 cursor-pointer active:scale-95 {{ $index === 0 ? 'bg-[#94DD22]/45 border-[#94DD22] text-[#1B3800] font-bold' : 'bg-white border-slate-300 text-[#333333] font-medium hover:border-[#94DD22]' }}"
                                        >
                                            @if ($serving['key'] === 'iced')
                                                {{-- Ikon Es / Dingin --}}
                                                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 2v20m10-10H2m15.07-5.07-10.14 10.14m0-10.14 10.14 10.14"/>
                                                </svg>
                                            @else
                                                {{-- Ikon Panas / Cangkir --}}
                                                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M17 8h1a4 4 0 1 1 0 8h-1M3 8h14v9a4 4 0 0 1-4 4H7a4 4 0 0 1-4-4ZM6 2v2m4-2v2m4-2v2"/>
                                                </svg>
                                            @endif
                                            <span>{{ $serving['label'] }}</span>
                                        </button>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        {{-- Ukuran Tersedia --}}
                        <div class="mt-4">
                            <label class="block text-xs font-bold text-[#1B3800] mb-2.5">
                                Ukuran Tersedia
                            </label>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3" id="size-options">
                                @foreach ($sizes as $index => $size)
                                    <button
                                        type="button"
                                        data-size="{{ $size['label'] }}"
                                        data-price="{{ $size['price'] }}"
                                        class="size-btn flex items-center justify-between gap-2 py-2.5 px-4 rounded-full border text-xs transition-all duration-200 cursor-pointer active:scale-95 {{ $index === 0 ? 'bg-[#94DD22]/45 border-[#94DD22] text-[#1B3800] font-bold' : 'bg-white border-slate-300 text-[#333333] font-medium hover:border-[#94DD22]' }}"
                                    >
                                        <span>{{ $size['label'] }}</span>
                                        <span class="font-bold">Rp {{ number_format((int) $size['price'], 0, ',', '.') }}</span>
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    @auth
    <button
        id="btn-order-now"
        type="button"
        data-menu-name="{{ $menu->name }}"
        class="mt-5 w-full py-3.5 px-6 rounded-full bg-[#1B3800] hover:bg-[#274f02] text-white font-sans font-bold text-sm flex items-center justify-center gap-2.5 shadow-md transition-all duration-200 hover:scale-[1.01] active:scale-95 cursor-pointer"
    >
        <svg class="w-4 h-4 text-[#94DD22]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4ZM3 6h18M16 10a4 4 0 0 1-8 0"/>
        </svg>
        <span>Pesan Sekarang</span>
    </button>
@else
    <a
        href="{{ route('register') }}"
        class="mt-5 w-full py-3.5 px-6 rounded-full bg-[#1B3800] hover:bg-[#274f02] text-white font-sans font-bold text-sm flex items-center justify-center gap-2.5 shadow-md transition-all duration-200 hover:scale-[1.01] active:scale-95"
    >
        <svg class="w-4 h-4 text-[#94DD22]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4ZM3 6h18M16 10a4 4 0 0 1-8 0"/>
        </svg>
        <span>Daftar / Masuk untuk Memesan</span>
    </a>
@endauth
                </div>
            </div>

            {{-- ================= SECTION: REKOMENDASI MENU LAINNYA ================= --}}
            <div class="mt-16 pt-12 border-t border-slate-200">
                <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
                    <div>
                        <h2 class="font-sans text-2xl sm:text-3xl font-extrabold text-[#1B3800]">
                            Rekomendasi Menu Lainnya
                        </h2>
                        <p class="mt-1.5 font-body text-xs sm:text-sm text-[#333333]">
                            Pilihan minuman dan sajian artisan lain yang pas menemani aktivitas Anda di Pangrango Space
                        </p>
                    </div>

                    <a
                        href="{{ route('menu') }}"
                        class="inline-flex items-center gap-1.5 text-xs sm:text-sm font-bold text-[#1B3800] hover:text-[#5b8e09] transition-colors group shrink-0"
                    >
                        <span>Lihat Semua Menu</span>
                        <svg class="w-4 h-4 group-hover:translate-x-1 transition-transform" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-7-7 7 7-7 7"/>
                        </svg>
                    </a>
                </div>

                <div class="mt-8 grid grid-cols-1 md:grid-cols-3 gap-6">
                    @foreach ($recommendations as $rec)
                        <a
                            href="{{ route('menu.show', $rec->id) }}"
                            class="bg-white rounded-2xl border border-slate-300 hover:border-[#94DD22] overflow-hidden shadow-xs hover:shadow-xl hover:-translate-y-1.5 transition-all duration-300 flex flex-col justify-between group"
                        >
                            <div>
                                <div class="h-52 overflow-hidden bg-slate-100">
                                    <img
                                        src="{{ $rec->image }}"
                                        alt="{{ $rec->name }}"
                                        class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500"
                                    >
                                </div>
                                <div class="p-5 pb-2">
                                    <h3 class="font-sans text-base sm:text-lg font-bold text-[#1B3800]">
                                        {{ $rec->name }}
                                    </h3>
                                    <p class="mt-1.5 font-body text-xs sm:text-[13px] text-[#333333] leading-[1.5]">
                                        {{ $rec->description }}
                                    </p>
                                </div>
                            </div>

                            <div class="px-5 pb-5 pt-2 flex justify-end">
                                <p class="font-sans text-lg sm:text-xl font-extrabold text-[#1B3800]">
                                    Rp {{ number_format((int) $rec->price, 0, ',', '.') }}
                                </p>
                            </div>
                        </a>
                    @endforeach
                </div>
            </div>

        </div>
    </section>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const servingBtns = document.querySelectorAll('.serving-btn');
        const sizeBtns = document.querySelectorAll('.size-btn');
        const priceEl = document.getElementById('detail-price');
        const orderBtn = document.getElementById('btn-order-now');
        const orderToast = document.getElementById('order-toast');
        const orderToastText = document.getElementById('order-toast-text');

        let selectedServing = servingBtns[0]?.dataset.serving || '';
        let selectedSize = sizeBtns[0]?.dataset.size || '';
        let selectedPrice = Number(sizeBtns[0]?.dataset.price || 0);

        const activeStyle = ['bg-[#94DD22]/45', 'border-[#94DD22]', 'text-[#1B3800]', 'font-bold'];
        const inactiveStyle = ['bg-white', 'border-slate-300', 'text-[#333333]', 'font-medium', 'hover:border-[#94DD22]'];

        const formatRupiah = (angka) =>
            'Rp ' + new Intl.NumberFormat('id-ID').format(Number(angka) || 0);

        const setActiveButton = (buttons, clickedBtn) => {
            buttons.forEach((btn) => {
                if (btn === clickedBtn) {
                    btn.classList.remove(...inactiveStyle);
                    btn.classList.add(...activeStyle);
                } else {
                    btn.classList.remove(...activeStyle);
                    btn.classList.add(...inactiveStyle);
                }
            });
        };

        // 1. Pilihan Penyajian (Dingin / Panas)
        servingBtns.forEach((btn) => {
            btn.addEventListener('click', () => {
                selectedServing = btn.dataset.serving || '';
                setActiveButton(servingBtns, btn);
            });
        });

        // 2. Pilihan Ukuran & Update Harga Otomatis
        sizeBtns.forEach((btn) => {
            btn.addEventListener('click', () => {
                selectedSize = btn.dataset.size || '';
                selectedPrice = Number(btn.dataset.price || 0);
                setActiveButton(sizeBtns, btn);

                if (priceEl) {
                    priceEl.textContent = formatRupiah(selectedPrice);
                    priceEl.classList.remove('price-animate');
                    void priceEl.offsetWidth; // restart animasi
                    priceEl.classList.add('price-animate');
                }
            });
        });

        // 3. Aksi Tombol "Pesan Sekarang"
        orderBtn?.addEventListener('click', () => {
            const menuName = orderBtn.dataset.menuName || 'Menu';
            const detailVarian = [selectedServing, selectedSize].filter(Boolean).join(' • ');

            if (orderToast && orderToastText) {
                orderToastText.innerHTML =
                    `<strong>${menuName}</strong> (${detailVarian}) — <strong>${formatRupiah(selectedPrice)}</strong> siap dipesan.`;
                orderToast.classList.remove('hidden');
            }
        });
    });
</script>
@endpush