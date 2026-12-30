@extends('layouts.app')

@section('title', 'Menu Cafe — Pangrango Space')

@php
    // =========================================================================
    // DATA FALLBACK DUMMY (Nantinya otomatis tertimpa oleh variabel Controller)
    // Controller cukup mengirim $menus (Collection/Array object menu) & opsional $categories
    // =========================================================================
    $categories = $categories ?? [
        ['slug' => 'semua', 'label' => 'Semua'],
        ['slug' => 'coffee', 'label' => 'Coffee'],
        ['slug' => 'non-coffee', 'label' => 'Non-Coffee'],
        ['slug' => 'pastry', 'label' => 'Pastry'],
        ['slug' => 'main', 'label' => 'Main'],
        ['slug' => 'snack', 'label' => 'Snack'],
        ['slug' => 'paket', 'label' => 'Paket'],
    ];

    $menus = $menus ?? [
        (object) [
            'id' => 1,
            'name' => 'Fresh Focus Combo',
            'description' => 'Roti Bakar (Club / Telur, Daging, Keju, Sayur) + Kentang Goreng & Lime Squash.',
            'price' => 50000,
            'badge' => 'Best Seller',
            'category' => 'Paket',
            'image' => asset('images/sandwich.jpg'),
        ],
        (object) [
            'id' => 2,
            'name' => 'Lunch Break Fuel',
            'description' => 'Nasi Goreng Spesial (Ayam Panggang, Telur, Sayuran Segar) + Iced Lemon Tea / Es Teh.',
            'price' => 55000,
            'badge' => 'Best Seller',
            'category' => 'Paket',
            'image' => asset('images/nasgor.jpg'),
        ],
        (object) [
            'id' => 3,
            'name' => 'Butterscotch Sea Salt Latte',
            'description' => 'Espresso, Susu Creamy, Sirup Butterscotch, dan Sea Salt Foam yang gurih lembut.',
            'price' => 35000,
            'badge' => 'Signature',
            'category' => 'Coffee',
            'image' => asset('images/latte.jpg'),
        ],
        (object) [
            'id' => 4,
            'name' => 'Iced Pangrango Americano',
            'description' => 'Double shot espresso arabika Pangrango dengan air mineral dingin yang bold & segar.',
            'price' => 20000,
            'badge' => null,
            'category' => 'Coffee',
            'image' => asset('images/americano.jpg'),
        ],
        (object) [
            'id' => 5,
            'name' => 'Hot Artisan Caffe Latte',
            'description' => 'Espresso single origin berpadu susu steamed halus dengan sentuhan latte art hangat.',
            'price' => 30000,
            'badge' => 'Signature',
            'category' => 'Coffee',
            'image' => asset('images/butterscotch.jpg'),
        ],
        (object) [
            'id' => 6,
            'name' => 'Lychee Mint Iced Tea',
            'description' => 'Teh seduh premium dengan buah leci utuh manis dan daun mint dingin menyegarkan.',
            'price' => 28000,
            'badge' => 'Favorit',
            'category' => 'Non-Coffee',
            'image' => asset('images/lctea.jpg'),
        ],
        (object) [
            'id' => 7,
            'name' => 'Blue Citrus Sparkle',
            'description' => 'Mocktail soda biru dengan perasan jeruk nipis segar dan aroma daun mint dingin.',
            'price' => 32000,
            'badge' => null,
            'category' => 'Non-Coffee',
            'image' => asset('images/mocktail.jpg'),
        ],
        (object) [
            'id' => 8,
            'name' => 'Beef Steak Spaghetti Aglio',
            'description' => 'Spaghetti tumis bawang putih dan jamur dengan irisan beef steak juicy & rosemary.',
            'price' => 60000,
            'badge' => 'Chef Choice',
            'category' => 'Main',
            'image' => asset('images/spaghetti.jpg'),
        ],
        (object) [
            'id' => 9,
            'name' => 'Crispy Chicken Katsu Bowl',
            'description' => 'Ayam katsu renyah disajikan dengan nasi hangat, tumis sayuran, dan saus wijen.',
            'price' => 40000,
            'badge' => 'Best Seller',
            'category' => 'Main',
            'image' => asset('images/katsu.jpg'),
        ],
        (object) [
            'id' => 10,
            'name' => 'Sea Salt Butter Bread',
            'description' => 'Roti panggang lembut dengan isian butter gurih meleleh dan taburan sea salt.',
            'price' => 32000,
            'badge' => 'Fresh Baked',
            'category' => 'Pastry',
            'image' => asset('images/saltbread.jpg'),
        ],
        (object) [
            'id' => 11,
            'name' => 'Choco Almond Croissant',
            'description' => 'Croissant berlapis renyah dengan siraman dark chocolate lumer dan almond panggang.',
            'price' => 32000,
            'badge' => 'Best Seller',
            'category' => 'Pastry',
            'image' => asset('images/croissant.jpg'),
        ],
        (object) [
            'id' => 12,
            'name' => 'Crispy Cheese Potato Ball',
            'description' => 'Bola kentang goreng renyah isi keju lumer, lengkap dengan saus mayo dan sambal.',
            'price' => 30000,
            'badge' => null,
            'category' => 'Snack',
            'image' => asset('images/ball.jpg'),
        ],
        (object) [
            'id' => 13,
            'name' => 'Cinnamon Churros',
            'description' => 'Churros renyah bertabur gula kayu manis hangat lengkap dengan cocolan dark chocolate.',
            'price' => 30000,
            'badge' => 'Favorit',
            'category' => 'Snack',
            'image' => asset('images/churros.jpg'),
        ],
        (object) [
            'id' => 14,
            'name' => 'Classic Butter Croissant',
            'description' => 'Croissant klasik Prancis dengan aroma butter premium, renyah di luar dan lembut.',
            'price' => 26000,
            'badge' => null,
            'category' => 'Pastry',
            'image' => asset('images/oricroissant.jpg'),
        ],
        (object) [
            'id' => 15,
            'name' => 'Strawberry Cream Shortcake',
            'description' => 'Sponge cake lembut berlapis whipped cream ringan dengan potongan stroberi segar.',
            'price' => 38000,
            'badge' => null,
            'category' => 'Pastry',
            'image' => asset('images/cake.jpg'),
        ],
        (object) [
            'id' => 16,
            'name' => 'Blueberry Custard Pie',
            'description' => 'Tartlet renyah berisi custard vanila lembut dengan selai blueberry & beri segar.',
            'price' => 34000,
            'badge' => null,
            'category' => 'Pastry',
            'image' => asset('images/pie.jpg'),
        ],
        (object) [
            'id' => 17,
            'name' => 'Vanilla Cream Choux',
            'description' => 'Kue sus renyah dengan isian krim custard vanila melimpah dan taburan gula halus.',
            'price' => 22000,
            'badge' => null,
            'category' => 'Snack',
            'image' => asset('images/soes.jpg'),
        ],
        (object) [
            'id' => 18,
            'name' => 'Matcha Cherry Macaroon',
            'description' => 'Macaroon matcha renyah-lembut berpadu isian selai ceri manis dan krim vanila.',
            'price' => 28000,
            'badge' => null,
            'category' => 'Snack',
            'image' => asset('images/macaroon.jpg'),
        ],
        (object) [
            'id' => 19,
            'name' => 'Assorted Cream Mochi',
            'description' => 'Mochi kenyal aneka rasa: stroberi segar, matcha creamy, kacang merah, dan susu.',
            'price' => 28000,
            'badge' => null,
            'category' => 'Snack',
            'image' => asset('images/moci.jpg'),
        ],
        (object) [
            'id' => 20,
            'name' => 'Caramel Banana Roll',
            'description' => 'Pisang gulung karamel renyah dengan siraman saus gula aren dan kacang sangrai.',
            'price' => 25000,
            'badge' => null,
            'category' => 'Snack',
            'image' => asset('images/pisang.jpg'),
        ],
    ];

    $activeCategory = \Illuminate\Support\Str::slug(request('category', 'semua'));
@endphp

@push('styles')
<style>
    .font-body {
        font-family: "Inter", ui-sans-serif, system-ui, sans-serif;
    }

    @keyframes menuCardPop {
        0% {
            opacity: 0;
            transform: translateY(18px) scale(0.97);
        }
        100% {
            opacity: 1;
            transform: translateY(0) scale(1);
        }
    }

    .menu-card-animate {
        animation: menuCardPop 0.42s cubic-bezier(0.22, 1, 0.36, 1) both;
    }
</style>
@endpush

@section('content')
    <section
        x-data="{
            category: @js($activeCategory ?: 'semua'),
            query: @js(request('q', '')),
            showTop: false,
            matches(cat, search) {
                const q = this.query.trim().toLowerCase();
                return (this.category === 'semua' || cat === this.category) && (q === '' || search.includes(q));
            },
            get visibleCount() {
                const q = this.query.trim().toLowerCase();
                return Array.from(this.$refs.grid?.querySelectorAll('[data-category]') || [])
                    .filter((el) => (this.category === 'semua' || el.dataset.category === this.category) && (q === '' || el.dataset.search.includes(q)))
                    .length;
            },
            syncUrl() {
                const url = new URL(window.location.href);
                if (this.category && this.category !== 'semua') url.searchParams.set('category', this.category);
                else url.searchParams.delete('category');
                if (this.query.trim()) url.searchParams.set('q', this.query.trim());
                else url.searchParams.delete('q');
                window.history.replaceState({}, '', url);
            },
            resetFilters() {
                this.category = 'semua';
                this.query = '';
                this.syncUrl();
            }
        }"
        x-init="$watch('category', () => { syncUrl(); $nextTick(() => window.refreshPangrangoReveals && window.refreshPangrangoReveals()); }); $watch('query', () => { syncUrl(); $nextTick(() => window.refreshPangrangoReveals && window.refreshPangrangoReveals()); })"
        @scroll.window="showTop = window.scrollY > 320"
        @keydown.window="if ($event.key === '/' && !['INPUT', 'TEXTAREA'].includes(document.activeElement?.tagName)) { $event.preventDefault(); $refs.searchInput.focus(); }"
        class="bg-white pt-10 pb-20 sm:pt-12 sm:pb-24"
    >
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

            {{-- ================= HEADER SECTION ================= --}}
            <div class="animate-fade-up flex flex-col lg:flex-row lg:items-end justify-between gap-5">
                <div>
                    <div class="inline-flex items-center gap-2.5 text-xs sm:text-sm font-bold tracking-wider uppercase text-[#1B3800]">
                        <iconify-icon icon="lucide:coffee" width="24" height="24" class="text-[#1B3800]"></iconify-icon>
                        <span>MENU CAFE</span>
                    </div>

                    <h1 class="mt-3 font-sans text-3xl sm:text-4xl lg:text-[42px] font-extrabold text-[#1B3800] leading-[1.15] tracking-tight">
                        Jelajahi Beragam Rasa, Temukan Favoritmu.
                    </h1>

                    <p class="mt-3 font-body text-sm sm:text-[15px] text-[#333333] leading-[1.5] max-w-3xl">
                        Dari kopi pilihan hingga hidangan lezat, temukan berbagai sajian yang dibuat untuk menemani setiap momen.
                        Pilih menu favoritmu dan nikmati pengalaman berbeda di Pangrango Space.
                    </p>
                </div>

                @php
                    $menuOrderHref = auth()->check() && auth()->user()->peran === \App\Models\Pengguna::PERAN_PELANGGAN
                        ? route('customer.menu')
                        : route('guest.order.menu');
                @endphp
                <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                    <a
                        href="{{ $menuOrderHref }}"
                        class="inline-flex items-center gap-2 px-6 py-3 rounded-full bg-[#94DD22] hover:bg-[#83CA10] text-[#1B3800] font-sans text-xs sm:text-sm font-extrabold shadow-sm transition-all hover:scale-105 active:scale-95"
                    >
                        <iconify-icon icon="lucide:shopping-bag" width="16" height="16"></iconify-icon>
                        <span>Pesan Sekarang</span>
                    </a>
                    <a
                        href="{{ route('table.qr.scanner') }}"
                        class="inline-flex items-center gap-2 px-5 py-3 rounded-full border border-[#1B3800] bg-white hover:bg-[#F4F6EE] text-[#1B3800] font-sans text-xs sm:text-sm font-bold transition-all active:scale-95"
                    >
                        <iconify-icon icon="lucide:qr-code" width="16" height="16"></iconify-icon>
                        <span>Scan Barcode Meja</span>
                    </a>
                </div>
            </div>

            {{-- ================= FILTER KATEGORI & SEARCH BAR ================= --}}
            <div class="mt-8 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                {{-- Tombol Filter Kategori --}}
                <div class="flex flex-wrap items-center gap-2.5" role="tablist" aria-label="Filter Kategori Menu">
                    @foreach ($categories as $cat)
                        <button
                            type="button"
                            role="tab"
                            :aria-selected="category === @js($cat['slug'])"
                            @click="category = @js($cat['slug'])"
                            :class="category === @js($cat['slug'])
                                ? 'bg-[#94DD22] border-[#94DD22] text-[#1B3800] font-bold shadow-xs'
                                : 'bg-white border-slate-300 text-[#333333] font-medium hover:border-[#94DD22] hover:bg-[#94DD22]/10'"
                            class="px-5 py-2 rounded-full text-xs sm:text-sm border transition-all duration-200 cursor-pointer active:scale-95"
                        >
                            {{ $cat['label'] }}
                        </button>
                    @endforeach
                </div>

                {{-- Search Input --}}
                <div class="relative w-full lg:w-72 shrink-0">
                    <span class="absolute inset-y-0 left-3.5 flex items-center text-slate-400 pointer-events-none">
                        <iconify-icon icon="lucide:search" width="16" height="16"></iconify-icon>
                    </span>

                    <input
                        x-ref="searchInput"
                        x-model="query"
                        type="text"
                        placeholder="Cari menu..."
                        aria-label="Cari menu"
                        class="w-full pl-10 pr-9 py-2.5 rounded-full border border-slate-300 bg-white font-body text-xs sm:text-sm text-[#333333] placeholder:text-slate-400 focus:outline-none focus:border-[#94DD22] focus:ring-2 focus:ring-[#94DD22]/25 transition-all"
                    >

                    <button
                        x-cloak
                        x-show="query.trim().length > 0"
                        @click="query = ''; $refs.searchInput.focus()"
                        type="button"
                        aria-label="Hapus pencarian"
                        class="absolute inset-y-0 right-3 flex items-center text-slate-400 hover:text-[#1B3800] cursor-pointer"
                    >
                        <iconify-icon icon="lucide:x" width="16" height="16"></iconify-icon>
                    </button>
                </div>
            </div>

            {{-- Info Jumlah Menu Aktif --}}
            <div class="mt-5 flex items-center justify-between text-xs font-body text-slate-500">
                <p>
                    Menampilkan <span x-text="visibleCount" class="font-semibold text-[#1B3800]">{{ count($menus) }}</span> menu pilihan
                </p>
                <p class="hidden sm:block text-[11px] text-slate-400">
                    Klik kartu menu untuk melihat detail &bull; Tekan <kbd class="px-1.5 py-0.5 rounded bg-slate-100 border border-slate-200 text-slate-600 font-sans">/</kbd> untuk mencari
                </p>
            </div>

            {{-- ================= GRID MENU (4 KOLOM DESKTOP) ================= --}}
            <div x-ref="grid" class="mt-6 grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 xl:grid-cols-4 gap-5 lg:gap-6">
                @foreach ($menus as $idx => $item)
                    @php
                        $categoryName = is_object($item->category ?? null)
                            ? ($item->category->name ?? 'Menu')
                            : ($item->category ?? 'Menu');

                        $categorySlug = \Illuminate\Support\Str::slug($categoryName);
                        $imageUrl = \Illuminate\Support\Str::startsWith($item->image, ['http://', 'https://', '/'])
                            ? $item->image
                            : asset($item->image);
                    @endphp

                    <a
                        href="{{ route('menu.show', $item->id) }}"
                        x-show="matches(@js($categorySlug), @js(\Illuminate\Support\Str::lower($item->name . ' ' . $item->description . ' ' . $categoryName)))"
                        x-transition.opacity.duration.200ms
                        class="reveal menu-card bg-white rounded-2xl border border-slate-300 hover:border-[#94DD22] overflow-hidden shadow-xs hover:shadow-xl hover:-translate-y-1.5 transition-all duration-300 flex flex-col justify-between group"
                        data-delay="{{ ($idx % 4) * 70 }}"
                        data-category="{{ $categorySlug }}"
                        data-category-label="{{ $categoryName }}"
                        data-search="{{ \Illuminate\Support\Str::lower($item->name . ' ' . $item->description . ' ' . $categoryName) }}"
                    >
                        <div>
                            {{-- Foto Menu --}}
                            <div class="relative h-48 sm:h-52 overflow-hidden bg-slate-100">
                                <img
                                    src="{{ $imageUrl }}"
                                    alt="{{ $item->name }}"
                                    loading="lazy"
                                    class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500"
                                >

                                {{-- Badge Kategori saat Hover --}}
                                <span class="absolute top-3 right-3 px-2.5 py-1 rounded-full bg-[#1B3800]/85 text-[#94DD22] text-[10px] font-semibold tracking-wide backdrop-blur-xs opacity-0 group-hover:opacity-100 translate-y-1 group-hover:translate-y-0 transition-all duration-300">
                                    {{ $categoryName }}
                                </span>

                                {{-- Badge Rekomendasi --}}
                                @if (!empty($item->badge))
                                    <span class="absolute bottom-3 left-3 inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white/95 backdrop-blur-sm text-[11px] font-bold text-[#1B3800] shadow-sm">
                                        <iconify-icon icon="lucide:thumbs-up" width="14" height="14" class="text-[#94DD22]"></iconify-icon>
                                        {{ $item->badge }}
                                    </span>
                                @endif
                            </div>

                            {{-- Nama & Deskripsi Menu --}}
                            <div class="p-4 sm:p-5 pb-2">
                                <h2 class="font-sans text-base sm:text-[17px] font-bold text-[#1B3800] leading-snug">
                                    {{ $item->name }}
                                </h2>
                                <p class="mt-1.5 font-body text-xs sm:text-[13px] text-[#333333] leading-[1.5]">
                                    {{ $item->description }}
                                </p>
                            </div>
                        </div>

                        {{-- Harga Menu (Kiri) & Detail (Kanan) --}}
                        <div class="px-4 sm:px-5 pb-4 sm:pb-5 pt-2 flex items-center justify-between gap-2">
                            <p class="font-sans text-lg sm:text-xl font-extrabold text-[#1B3800] tracking-tight">
                                Rp {{ number_format((int) $item->price, 0, ',', '.') }}
                            </p>

                            <span class="inline-flex items-center gap-1 text-[11px] font-semibold text-[#5b8e09] opacity-100 lg:opacity-0 lg:group-hover:opacity-100 lg:translate-x-1 lg:group-hover:translate-x-0 transition-all duration-200 shrink-0">
                                Detail
                                <iconify-icon icon="lucide:arrow-right" width="14" height="14"></iconify-icon>
                            </span>
                        </div>
                    </a>
                @endforeach
            </div>

            {{-- ================= EMPTY STATE JIKA TIDAK ADA HASIL ================= --}}
            <div x-cloak x-show="visibleCount === 0" class="mt-12 py-16 px-6 rounded-3xl border border-dashed border-[#C3E69A] bg-lime-50/40 text-center">
                <div class="w-14 h-14 mx-auto rounded-2xl bg-[#94DD22]/20 text-[#1B3800] flex items-center justify-center">
                    <iconify-icon icon="lucide:search" width="28" height="28"></iconify-icon>
                </div>
                <h3 class="mt-4 font-sans text-lg font-extrabold text-[#1B3800]">
                    Menu tidak ditemukan
                </h3>
                <p class="mt-1.5 font-body text-sm text-[#333333] max-w-md mx-auto">
                    Coba gunakan kata kunci lain atau pilih kategori <span class="font-semibold">Semua</span> untuk melihat seluruh sajian kami.
                </p>
                <button
                    @click="resetFilters()"
                    type="button"
                    class="mt-5 inline-flex items-center gap-2 px-6 py-2.5 rounded-full bg-[#94DD22] hover:bg-[#83CA10] text-[#1B3800] font-bold text-sm transition-all hover:scale-105 active:scale-95 cursor-pointer"
                >
                    Tampilkan Semua Menu
                </button>
            </div>
        </div>

        {{-- Floating Scroll to Top Button --}}
        <button
            x-cloak
            x-show="showTop"
            x-transition
            @click="window.scrollTo({ top: 0, behavior: 'smooth' })"
            type="button"
            aria-label="Kembali ke atas"
            class="fixed bottom-6 right-6 z-40 w-11 h-11 rounded-full bg-[#1B3800] text-[#94DD22] shadow-lg flex items-center justify-center hover:scale-110 active:scale-95 transition-all duration-300 cursor-pointer"
        >
            <iconify-icon icon="lucide:chevron-up" width="20" height="20"></iconify-icon>
        </button>
    </section>
@endsection
