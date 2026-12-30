@extends('layouts.kasir')

@php
    $spaces = $spaces ?? [
        [
            'id'             => 1,
            'name'           => 'Shared Desk A',
            'category'       => 'shared',
            'type_label'     => 'Shared Desk',
            'capacity_label' => '8 kursi',
            'price'          => 10000,
            'description'    => 'Area komunal tenang dengan pencahayaan alami dan akses langsung ke area kopi.',
            'facilities'     => ['Wi-Fi', 'AC', 'Stop Kontak'],
            'bonus'          => 'Kopi Susu, Matcha Oat Latte, Teh Manis, Cokelat',
            'button_label'   => 'Pesan Shared Desk A',
            'image'          => asset('images/share.jpg'),
            'detail_url'     => route('kasir.spaces.detail', 1),
        ],
        [
            'id'             => 2,
            'name'           => 'Ruang Merapi (Private)',
            'category'       => 'private',
            'type_label'     => 'Private Room',
            'capacity_label' => '6 kursi',
            'price'          => 120000,
            'description'    => 'Ruang rapat privat berdinding kaca dengan Smart TV dan papan tulis untuk tim.',
            'facilities'     => ['Smart TV', 'Whiteboard', 'AC'],
            'bonus'          => 'Kopi Susu, Matcha Oat Latte, Teh Manis, Cokelat',
            'button_label'   => 'Pesan Ruang Merapi',
            'image'          => asset('images/private.jpg'),
            'detail_url'     => route('kasir.spaces.detail', 2),
        ],
        [
            'id'             => 3,
            'name'           => 'Shared Desk B',
            'category'       => 'shared',
            'type_label'     => 'Shared Desk',
            'capacity_label' => '6 kursi',
            'price'          => 12000,
            'description'    => 'Meja kerja ergonomis dekat taman indoor dengan stop kontak individu di tiap kursi.',
            'facilities'     => ['Wi-Fi', 'AC', 'Stop Kontak', 'Monitor'],
            'bonus'          => 'Kopi Susu, Matcha Oat Latte, Teh Manis, Cokelat',
            'button_label'   => 'Pesan Shared Desk B',
            'image'          => asset('images/share.jpg'),
            'detail_url'     => route('kasir.spaces.detail', 3),
        ],
        [
            'id'             => 4,
            'name'           => 'Ruang Rinjani (Private)',
            'category'       => 'private',
            'type_label'     => 'Private Pod',
            'capacity_label' => '2 kursi',
            'price'          => 45000,
            'description'    => 'Ruang fokus kedap suara dengan pencahayaan hangat dan koneksi Wi-Fi dedicated.',
            'facilities'     => ['Kedap Suara', 'Wi-Fi Dedicated', 'AC'],
            'bonus'          => 'Kopi Susu, Matcha Oat Latte, Teh Manis, Cokelat',
            'button_label'   => 'Pesan Ruang Rinjani',
            'image'          => asset('images/chill.jpg'),
            'detail_url'     => route('kasir.spaces.detail', 4),
        ],
    ];
@endphp

@section('title', 'Transaksi Ruangan Kasir — Pangrango Space')

@section('content')
    <div x-data="{ filter: 'all', spaces: @js($spaces), formatRupiah(n) { return 'Rp' + new Intl.NumberFormat('id-ID').format(Number(n) || 0); }, get filteredSpaces() { return this.filter === 'all' ? this.spaces : this.spaces.filter((s) => s.category === this.filter); } }" class="space-y-6">

        {{-- ================= HEADER & FILTER KATEGORI ================= --}}
        <div class="flex flex-col md:flex-row md:items-start md:justify-between gap-4">
            <div class="max-w-xl">
                <h1 class="font-sans text-2xl sm:text-3xl font-extrabold text-[#1B3800] tracking-tight">
                    Daftar Ruangan Coworking Space
                </h1>
                <p class="mt-1 font-body text-xs sm:text-sm text-slate-600 leading-relaxed">
                    Pilih salah satu ruangan di bawah ini lalu tekan tombol Pesan untuk membuka form pemesanan khusus ruangan tersebut.
                </p>
            </div>

            {{-- Tab Filter: Semua / Shared / Private --}}
            <div class="grid grid-cols-1 min-[380px]:grid-cols-3 sm:flex items-center gap-2 w-full sm:w-auto shrink-0">
                @foreach (['all' => 'Semua', 'shared' => 'Shared', 'private' => 'Private'] as $key => $label)
                    <button
                        type="button"
                        @click="filter = @js($key)"
                        :class="filter === @js($key)
                            ? 'bg-[#1B3800] text-white border-[#1B3800]'
                            : 'bg-white text-[#1B3800] border-slate-200 hover:border-[#94DD22]'"
                        class="px-4 py-2 sm:py-1.5 rounded-full text-xs font-semibold border text-center transition-all cursor-pointer"
                    >
                        {{ $label }}
                    </button>
                @endforeach
            </div>
        </div>

        {{-- ================= GRID 2 KOLOM KARTU RUANGAN ================= --}}
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <template x-for="space in filteredSpaces" :key="space.id">
                <article class="rounded-3xl border border-slate-200 bg-white overflow-hidden shadow-xs hover:border-[#94DD22] hover:shadow-md transition-all duration-300 flex flex-col justify-between">
                    <div>
                        {{-- Gambar Ruangan --}}
                        <div class="aspect-[16/9] bg-slate-100 overflow-hidden">
                            <img
                                :src="space.image"
                                :alt="space.name"
                                class="w-full h-full object-cover"
                            >
                        </div>

                        {{-- Konten Detail Kartu --}}
                        <div class="p-5 sm:p-6">
                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <p class="font-body text-[11px] font-medium text-slate-500" x-text="`${space.type_label} · ${space.capacity_label}`"></p>
                                    <h2 class="mt-0.5 font-sans text-lg sm:text-xl font-extrabold text-[#1B3800]" x-text="space.name"></h2>
                                </div>

                                <div class="text-right shrink-0">
                                    <p class="font-sans text-lg sm:text-xl font-extrabold text-[#1B3800]" x-text="formatRupiah(space.price)"></p>
                                    <span class="block font-body text-[11px] text-slate-500">per jam</span>
                                </div>
                            </div>

                            <p class="mt-3 font-body text-xs sm:text-[13px] text-slate-600 leading-relaxed" x-text="space.description"></p>

                            <div class="mt-3.5 space-y-1.5 font-body text-xs text-slate-700">
                                <p>
                                    <span class="font-bold text-[#1B3800]">Fasilitas:</span>
                                    <span x-text="space.facilities.join(' · ')"></span>
                                </p>
                                <p class="leading-relaxed">
                                    <span class="font-bold text-[#1B3800]">Bonus Ruangan (Gratis Rp0):</span>
                                    <span x-text="space.bonus"></span>
                                </p>
                            </div>
                        </div>
                    </div>

                    {{-- Tombol Pesan ke Halaman Detail Pesanan Ruangan --}}
                    <div class="px-5 sm:px-6 pb-5 sm:pb-6">
                        <a
                            :href="space.detail_url"
                            wire:navigate
                            class="w-full py-2.5 px-5 rounded-full bg-[#94DD22] hover:bg-[#83CA10] text-[#1B3800] font-sans font-bold text-xs sm:text-sm inline-flex items-center justify-center gap-2 transition-all active:scale-95"
                        >
                            <span x-text="space.button_label"></span>
                            <iconify-icon icon="lucide:arrow-right" width="16" height="16" class="shrink-0"></iconify-icon>
                        </a>
                    </div>
                </article>
            </template>
        </div>
    </div>
@endsection
