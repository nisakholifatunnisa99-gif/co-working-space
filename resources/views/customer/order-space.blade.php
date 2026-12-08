@extends('layouts.customer')

@php
    // =========================================================================
    // DATA FALLBACK DUMMY DAFTAR RUANGAN (Nantinya ditimpa Controller Backend)
    // =========================================================================
    $spaces = $spaces ?? [
        (object) [
            'id' => 1,
            'name' => 'Shared Desk A',
            'button_label' => 'Pesan Shared Desk A',
            'category' => 'shared',
            'type_label' => 'Shared Desk',
            'capacity_label' => '8 kursi',
            'price' => 10000,
            'image' => asset('images/chill.jpg'),
            'description' => 'Area komunal tenang dengan pencahayaan alami dan akses langsung ke area kopi.',
            'facilities' => ['Wi-Fi', 'AC', 'Stop Kontak'],
            'bonus' => 'Kopi Susu, Matcha Oat Latte, Teh Manis, Cokelat',
        ],
        (object) [
            'id' => 2,
            'name' => 'Ruang Merapi (Private)',
            'button_label' => 'Pesan Ruang Merapi',
            'category' => 'private',
            'type_label' => 'Private Room',
            'capacity_label' => '6 kursi',
            'price' => 120000,
            'image' => asset('images/private.jpg'),
            'description' => 'Ruang rapat privat berdinding kaca dengan Smart TV dan papan tulis untuk tim.',
            'facilities' => ['Smart TV', 'Whiteboard', 'AC'],
            'bonus' => 'Kopi Susu, Matcha Oat Latte, Teh Manis, Cokelat',
        ],
        (object) [
            'id' => 3,
            'name' => 'Shared Desk B',
            'button_label' => 'Pesan Shared Desk B',
            'category' => 'shared',
            'type_label' => 'Shared Desk',
            'capacity_label' => '6 kursi',
            'price' => 12000,
            'image' => asset('images/share.jpg'),
            'description' => 'Meja kerja ergonomis dekat taman indoor dengan stop kontak individu di tiap kursi.',
            'facilities' => ['Wi-Fi', 'AC', 'Stop Kontak', 'Monitor'],
            'bonus' => 'Kopi Susu, Matcha Oat Latte, Teh Manis, Cokelat',
        ],
        (object) [
            'id' => 4,
            'name' => 'Ruang Rinjani (Private)',
            'button_label' => 'Pesan Ruang Rinjani',
            'category' => 'private',
            'type_label' => 'Private Pod',
            'capacity_label' => '2 kursi',
            'price' => 45000,
            'image' => asset('images/private.jpg'),
            'description' => 'Ruang fokus kedap suara dengan pencahayaan hangat dan koneksi Wi-Fi dedicated.',
            'facilities' => ['Kedap Suara', 'Wi-Fi Dedicated', 'AC'],
            'bonus' => 'Kopi Susu, Matcha Oat Latte, Teh Manis, Cokelat',
        ],
    ];
@endphp

@section('title', 'Pesan Ruangan — Pangrango Space')

@section('content')
    <div x-data="{ filter: 'all' }" class="space-y-6 animate-fade-up">

        @if (session('success'))
            <div class="p-3.5 rounded-2xl border border-[#C3E69A] bg-lime-50 text-xs sm:text-sm font-body text-[#1B3800] flex items-center gap-2.5">
                <iconify-icon icon="lucide:check-circle-2" width="18" height="18" class="shrink-0 text-[#5b8e09]"></iconify-icon>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @if (session('warning'))
            <div class="p-3.5 rounded-2xl border border-amber-300 bg-amber-50 text-xs sm:text-sm font-body text-amber-900 flex items-center gap-2.5">
                <iconify-icon icon="lucide:alert-triangle" width="18" height="18" class="shrink-0 text-amber-600"></iconify-icon>
                <span>{{ session('warning') }}</span>
            </div>
        @endif

        @if (!empty($activeHold))
            <div class="rounded-2xl border border-amber-300 bg-amber-50/90 px-5 py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="space-y-1">
                    <p class="font-sans text-xs sm:text-sm font-extrabold text-amber-950">
                        Anda memiliki pesanan menunggu pembayaran ({{ $activeHold->kode_transaksi }})
                    </p>
                    <p class="font-body text-xs text-amber-900">
                        {{ $activeHold->ruangan?->nama_ruangan }} &middot; Total
                        <strong>Rp{{ number_format((int) $activeHold->total_bayar, 0, ',', '.') }}</strong>
                        &middot; Batas bayar s/d
                        <strong>{{ $activeHold->batas_waktu_bayar?->copy()->timezone('Asia/Jakarta')->format('H:i') }} WIB</strong>.
                        Selesaikan atau batalkan hold ini sebelum membuat pesanan baru.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    <a
                        href="{{ route('customer.bookings.pay', $activeHold) }}"
                        wire:navigate
                        class="px-4 py-2 rounded-full bg-[#94DD22] hover:bg-[#83CA10] text-[#1B3800] font-sans text-xs font-bold transition-colors"
                    >
                        Bayar Sekarang &rarr;
                    </a>
                    <form action="{{ route('customer.spaces.cancel-hold', $activeHold) }}" method="POST">
                        @csrf
                        <button
                            type="submit"
                            class="px-4 py-2 rounded-full border border-red-300 bg-white hover:bg-red-50 text-red-700 font-sans text-xs font-bold transition-colors cursor-pointer"
                        >
                            Batalkan Hold
                        </button>
                    </form>
                </div>
            </div>
        @endif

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
            <div class="flex items-center gap-2 shrink-0">
                @foreach (['all' => 'Semua', 'shared' => 'Shared', 'private' => 'Private'] as $key => $label)
                    <button
                        type="button"
                        @click="filter = @js($key)"
                        :class="filter === @js($key)
                            ? 'bg-[#1B3800] text-white border-[#1B3800]'
                            : 'bg-white text-[#1B3800] border-slate-200 hover:border-[#94DD22]'"
                        class="px-4 py-1.5 rounded-full text-xs font-semibold border transition-all cursor-pointer"
                    >
                        {{ $label }}
                    </button>
                @endforeach
            </div>
        </div>

        {{-- ================= GRID 4 KARTU RUANGAN ================= --}}
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            @foreach ($spaces as $space)
                <article
                    x-show="filter === 'all' || filter === @js($space->category)"
                    x-transition.opacity.duration.200ms
                    class="rounded-3xl border border-slate-200 bg-white overflow-hidden shadow-xs hover:border-[#94DD22] hover:shadow-md transition-all duration-300 flex flex-col justify-between"
                >
                    <div>
                        {{-- Gambar Ruangan --}}
                        <div class="aspect-[16/9] bg-slate-100 overflow-hidden">
                            <img
                                src="{{ $space->image }}"
                                alt="{{ $space->name }}"
                                class="w-full h-full object-cover hover:scale-105 transition-transform duration-500"
                            >
                        </div>

                        {{-- Konten Detail Kartu --}}
                        <div class="p-5 sm:p-6">
                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <p class="font-body text-[11px] font-medium text-slate-500">
                                        {{ $space->type_label }} &middot; {{ $space->capacity_label }}
                                    </p>
                                    <h2 class="mt-0.5 font-sans text-lg sm:text-xl font-extrabold text-[#1B3800]">
                                        {{ $space->name }}
                                    </h2>
                                </div>

                                <div class="text-right shrink-0">
                                    <p class="font-sans text-lg sm:text-xl font-extrabold text-[#1B3800]">
                                        Rp{{ number_format((int) $space->price, 0, ',', '.') }}
                                    </p>
                                    <span class="block font-body text-[11px] text-slate-500">
                                        per jam
                                    </span>
                                </div>
                            </div>

                            <p class="mt-3 font-body text-xs sm:text-[13px] text-slate-600 leading-relaxed">
                                {{ $space->description }}
                            </p>

                            <div class="mt-3.5 space-y-1.5 font-body text-xs text-slate-700">
                                <p>
                                    <span class="font-bold text-[#1B3800]">Fasilitas:</span>
                                    {{ implode(' · ', $space->facilities) }}
                                </p>
                                <p class="leading-relaxed">
                                    <span class="font-bold text-[#1B3800]">Bonus Ruangan (Gratis Rp0):</span>
                                    {{ $space->bonus }}
                                </p>
                            </div>
                        </div>
                    </div>

                    {{-- Tombol Pesan ke Detail Ruangan --}}
                    <div class="px-5 sm:px-6 pb-5 sm:pb-6">
                        <a
                            href="{{ route('customer.spaces.detail', $space->id) }}"
                            wire:navigate
                            class="w-full py-2.5 px-5 rounded-full bg-[#94DD22] hover:bg-[#83CA10] text-[#1B3800] font-sans font-bold text-xs sm:text-sm inline-flex items-center justify-center gap-2 transition-all active:scale-95"
                        >
                            <span>{{ $space->button_label }}</span>
                            <iconify-icon icon="lucide:arrow-right" width="16" height="16" class="shrink-0"></iconify-icon>
                        </a>
                    </div>
                </article>
            @endforeach
        </div>

    </div>
@endsection