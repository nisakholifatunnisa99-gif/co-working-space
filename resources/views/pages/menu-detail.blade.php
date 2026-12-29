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

    $orderMenuUrl = route('booking');
    if (auth()->check()) {
        $dashboardRoute = auth()->user()->dashboardRouteName();
        $orderMenuUrl = $dashboardRoute === 'dashboard'
            ? route('customer.menu')
            : route($dashboardRoute);
    }

    $catLower = strtolower((string) ($menu->category ?? ''));
    $pairingText = match (true) {
        str_contains($catLower, 'non-coffee') || str_contains($catLower, 'non coffee') => 'Cinnamon Churros atau Crispy Cheese Potato Ball — pas untuk bersantai di Chill Corner.',
        str_contains($catLower, 'coffee') || str_contains($catLower, 'kopi')          => 'Classic Butter Croissant atau Sea Salt Butter Bread — pas menemani fokus di Shared Spot.',
        str_contains($catLower, 'pastry') || str_contains($catLower, 'snack')          => 'Butterscotch Sea Salt Latte atau Iced Pangrango Americano untuk rasa yang seimbang.',
        default                                                                         => 'Lychee Mint Iced Tea atau Iced Pangrango Americano — cocok dinikmati di area kafe maupun ruang kerja.',
    };
@endphp

@section('title', $menu->name . ' — Pangrango Space')

@push('styles')
<style>
    .font-body {
        font-family: "Inter", ui-sans-serif, system-ui, sans-serif;
    }
</style>
@endpush

@section('content')
    <section class="bg-white pt-6 pb-16 sm:pt-8 sm:pb-20">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

            {{-- ================= BREADCRUMB ================= --}}
            <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-xs font-body text-slate-500 animate-fade-up">
                <a href="{{ route('home') }}" wire:navigate class="hover:text-[#1B3800] transition-colors">Beranda</a>
                <span>/</span>
                <a href="{{ route('menu') }}" wire:navigate class="hover:text-[#1B3800] transition-colors">Menu</a>
                <span>/</span>
                <span class="font-semibold text-[#1B3800]">Detail Menu</span>
            </nav>

            {{-- ================= DETAIL UTAMA (2 KOLOM BERSIH SESUAI MOCKUP) ================= --}}
            <div class="mt-6 grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12 items-center">

                {{-- Kolom Kiri: Foto Menu --}}
                <div class="lg:col-span-6 pg-hero-item" style="animation-delay: 0ms;">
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

                {{-- Kolom Kanan: Kategori, Nama, Harga, Deskripsi & Tombol Pesan Sekarang --}}
                <div class="lg:col-span-6 pg-hero-item space-y-4" style="animation-delay: 80ms;">
                    {{-- Badge Kategori --}}
                    <span class="inline-block px-4 py-1.5 rounded-full bg-[#94DD22] text-[#1B3800] font-sans font-bold text-xs tracking-wider uppercase">
                        {{ $menu->category }}
                    </span>

                    {{-- Nama Menu --}}
                    <h1 class="font-sans text-3xl sm:text-4xl lg:text-[42px] font-extrabold text-[#1B3800] leading-[1.15] tracking-tight">
                        {{ $menu->name }}
                    </h1>

                    {{-- Harga + Keterangan Pajak --}}
                    <div class="flex flex-wrap items-baseline gap-3">
                        <p class="font-sans text-2xl sm:text-3xl font-extrabold text-[#1B3800]">
                            Rp {{ number_format((int) $initialPrice, 0, ',', '.') }}
                        </p>
                        <span class="font-body text-xs text-slate-500">
                            Sudah termasuk pajak
                        </span>
                    </div>

                    {{-- Deskripsi Menu --}}
                    <p class="font-body text-sm sm:text-[15px] text-[#333333] leading-[1.7] max-w-xl">
                        {{ $menu->description }}
                    </p>

                    {{-- Cocok Dipadukan Dengan --}}
                    <div class="rounded-2xl bg-[#F4F6EE]/85 border border-[#C3E69A]/80 px-4 py-3.5 flex items-start gap-3 max-w-xl">
                        <span class="w-8 h-8 rounded-xl bg-white border border-[#C3E69A]/70 text-[#1B3800] flex items-center justify-center shrink-0 mt-0.5">
                            <iconify-icon icon="lucide:sparkles" width="16" height="16"></iconify-icon>
                        </span>
                        <div>
                            <span class="block font-sans text-xs font-extrabold text-[#1B3800]">Cocok Dipadukan Dengan</span>
                            <p class="mt-0.5 font-body text-xs text-slate-600 leading-relaxed">{{ $pairingText }}</p>
                        </div>
                    </div>

                    {{-- Tombol Pesan Sekarang --}}
                    <div class="pt-2">
                        <a
                            href="{{ $orderMenuUrl }}"
                            class="group w-full py-3.5 px-6 rounded-full bg-[#94DD22] hover:bg-[#83CA10] text-[#1B3800] font-sans font-extrabold text-sm flex items-center justify-center gap-2 shadow-sm hover:shadow-md transition-all duration-200 hover:scale-[1.01] active:scale-95"
                        >
                            <span>Pesan Sekarang</span>
                            <iconify-icon icon="lucide:arrow-right" width="17" height="17" class="group-hover:translate-x-1 transition-transform"></iconify-icon>
                        </a>
                        @guest
                            <p class="mt-2 font-body text-[11px] text-slate-500">
                                Anda akan diarahkan untuk masuk akun pelanggan sebelum melakukan pemesanan menu.
                            </p>
                        @endguest
                    </div>
                </div>
            </div>

            {{-- ================= SECTION: REKOMENDASI MENU LAINNYA ================= --}}
            <div class="mt-16 pt-12 border-t border-slate-200">
                <div class="reveal flex flex-col sm:flex-row sm:items-end justify-between gap-4">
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
                        <iconify-icon icon="lucide:arrow-right" width="16" height="16" class="group-hover:translate-x-1 transition-transform"></iconify-icon>
                    </a>
                </div>

                <div class="mt-8 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                    @foreach ($recommendations as $recIdx => $rec)
                        <a
                            href="{{ route('menu.show', $rec->id) }}"
                            class="reveal bg-white rounded-2xl border border-slate-300 hover:border-[#94DD22] overflow-hidden shadow-xs hover:shadow-xl hover:-translate-y-1.5 transition-all duration-300 flex flex-col justify-between group"
                            data-delay="{{ $recIdx * 90 }}"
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