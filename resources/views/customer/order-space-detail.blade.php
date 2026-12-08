@extends('layouts.customer')

@php
    // =========================================================================
    // DATA FALLBACK DETAIL 4 RUANGAN (Nantinya ditimpa Controller Backend)
    // =========================================================================
    $allSpaces = [
        1 => (object) [
            'id' => 1,
            'name' => 'Shared Desk A',
            'type_label' => 'Shared Desk · 8 kursi',
            'pax_badge' => '1 Pax',
            'max_participants' => 8,
            'price' => 10000,
            'default_seat_label' => 'Kursi A1 (Meja Zona A)',
            'default_seat_code' => 'A1',
            'image' => asset('images/chill.jpg'),
            'facilities' => ['Wi-Fi', 'AC', 'Stop Kontak'],
            'bonus_drinks' => ['Kopi Susu', 'Matcha Oat Latte', 'Teh Manis', 'Cokelat'],
            'zones' => [
                [
                    'title' => 'MEJA ZONA A',
                    'desk' => 'Meja Kerja A',
                    'top' => [
                        ['code' => 'A1', 'booked' => false],
                        ['code' => 'A2', 'booked' => false],
                    ],
                    'bottom' => [
                        ['code' => 'A4', 'booked' => false],
                        ['code' => 'A5', 'booked' => false],
                    ],
                ],
                [
                    'title' => 'MEJA ZONA B',
                    'desk' => 'Meja Kerja B',
                    'top' => [
                        ['code' => 'B1', 'booked' => true],
                        ['code' => 'B2', 'booked' => true],
                    ],
                    'bottom' => [
                        ['code' => 'B4', 'booked' => false],
                        ['code' => 'B5', 'booked' => false],
                    ],
                ],
                [
                    'title' => 'MEJA ZONA C',
                    'desk' => 'Meja Kerja C',
                    'top' => [
                        ['code' => 'C1', 'booked' => true],
                        ['code' => 'C2', 'booked' => true],
                    ],
                    'bottom' => [
                        ['code' => 'C4', 'booked' => false],
                        ['code' => 'C5', 'booked' => false],
                    ],
                ],
                [
                    'title' => 'MEJA ZONA D',
                    'desk' => 'Meja Kerja D',
                    'top' => [
                        ['code' => 'D1', 'booked' => true],
                        ['code' => 'D2', 'booked' => true],
                    ],
                    'bottom' => [
                        ['code' => 'D4', 'booked' => true],
                        ['code' => 'D5', 'booked' => true],
                    ],
                ],
            ],
        ],
        2 => (object) [
            'id' => 2,
            'name' => 'Ruang Merapi (Private)',
            'type_label' => 'Private Room · 6 kursi',
            'pax_badge' => '1–6 Pax',
            'max_participants' => 6,
            'price' => 120000,
            'default_seat_label' => 'Ruang Merapi Full (M1–M6)',
            'default_seat_code' => 'M1',
            'image' => asset('images/private.jpg'),
            'facilities' => ['Smart TV', 'Whiteboard', 'AC'],
            'bonus_drinks' => ['Kopi Susu', 'Matcha Oat Latte', 'Teh Manis', 'Cokelat'],
            'zones' => [
                [
                    'title' => 'MEJA RAPAT MERAPI (UTAMA)',
                    'desk' => 'Meja Meeting Kaca + Smart TV',
                    'top' => [
                        ['code' => 'M1', 'booked' => false],
                        ['code' => 'M2', 'booked' => false],
                        ['code' => 'M3', 'booked' => false],
                    ],
                    'bottom' => [
                        ['code' => 'M4', 'booked' => false],
                        ['code' => 'M5', 'booked' => false],
                        ['code' => 'M6', 'booked' => false],
                    ],
                ],
            ],
        ],
        3 => (object) [
            'id' => 3,
            'name' => 'Shared Desk B',
            'type_label' => 'Shared Desk · 6 kursi',
            'pax_badge' => '1 Pax',
            'max_participants' => 6,
            'price' => 12000,
            'default_seat_label' => 'Kursi T1 (Zona Taman)',
            'default_seat_code' => 'T1',
            'image' => asset('images/share.jpg'),
            'facilities' => ['Wi-Fi', 'AC', 'Stop Kontak', 'Monitor'],
            'bonus_drinks' => ['Kopi Susu', 'Matcha Oat Latte', 'Teh Manis', 'Cokelat'],
            'zones' => [
                [
                    'title' => 'ZONA TAMAN INDOOR A',
                    'desk' => 'Meja Ergonomis + Monitor',
                    'top' => [
                        ['code' => 'T1', 'booked' => false],
                        ['code' => 'T2', 'booked' => false],
                    ],
                    'bottom' => [
                        ['code' => 'T3', 'booked' => true],
                        ['code' => 'T4', 'booked' => false],
                    ],
                ],
                [
                    'title' => 'ZONA TAMAN INDOOR B',
                    'desk' => 'Meja Sudut Tenang',
                    'top' => [
                        ['code' => 'T5', 'booked' => false],
                        ['code' => 'T6', 'booked' => true],
                    ],
                    'bottom' => [
                        ['code' => 'T7', 'booked' => false],
                        ['code' => 'T8', 'booked' => false],
                    ],
                ],
            ],
        ],
        4 => (object) [
            'id' => 4,
            'name' => 'Ruang Rinjani (Private)',
            'type_label' => 'Private Pod · 2 kursi',
            'pax_badge' => '1–2 Pax',
            'max_participants' => 2,
            'price' => 45000,
            'default_seat_label' => 'Pod Rinjani (Kursi R1)',
            'default_seat_code' => 'R1',
            'image' => asset('images/private.jpg'),
            'facilities' => ['Kedap Suara', 'Wi-Fi Dedicated', 'AC'],
            'bonus_drinks' => ['Kopi Susu', 'Matcha Oat Latte', 'Teh Manis', 'Cokelat'],
            'zones' => [
                [
                    'title' => 'PRIVATE POD RINJANI',
                    'desk' => 'Meja Fokus Kedap Suara',
                    'top' => [
                        ['code' => 'R1', 'booked' => false],
                    ],
                    'bottom' => [
                        ['code' => 'R2', 'booked' => false],
                    ],
                ],
            ],
        ],
    ];

    $spaceId = (int) ($id ?? 1);
    $space = $space ?? ($allSpaces[$spaceId] ?? $allSpaces[1]);

    // Contoh slot jam (status 'reserved' tampil abu-abu & disabled)
    $timeSlots = $timeSlots ?? [
        ['hour' => '08.00', 'value' => 8,  'reserved' => true],
        ['hour' => '09.00', 'value' => 9,  'reserved' => true],
        ['hour' => '10.00', 'value' => 10, 'reserved' => true],
        ['hour' => '11.00', 'value' => 11, 'reserved' => false],
        ['hour' => '12.00', 'value' => 12, 'reserved' => false],
        ['hour' => '13.00', 'value' => 13, 'reserved' => false],
        ['hour' => '14.00', 'value' => 14, 'reserved' => false],
        ['hour' => '15.00', 'value' => 15, 'reserved' => false],
        ['hour' => '16.00', 'value' => 16, 'reserved' => false],
        ['hour' => '17.00', 'value' => 17, 'reserved' => false],
        ['hour' => '18.00', 'value' => 18, 'reserved' => false],
        ['hour' => '19.00', 'value' => 19, 'reserved' => false],
        ['hour' => '20.00', 'value' => 20, 'reserved' => false],
    ];

    // Pilihan Paket F&B Opsional
    $fnbPackages = $fnbPackages ?? [
        ['id' => '', 'label' => 'Tanpa paket', 'price' => 0],
        ['id' => 1,  'label' => 'Fresh Focus Combo (+Rp 50.000)', 'price' => 50000],
        ['id' => 2,  'label' => 'Lunch Break Fuel (+Rp 55.000)', 'price' => 55000],
        ['id' => 3,  'label' => 'Butterscotch Sea Salt Latte (+Rp 35.000)', 'price' => 35000],
    ];

    // Pilihan Add-on Berbayar di Modal
    $addonItems = $addonItems ?? [
        ['id' => 101, 'name' => 'Butterscotch Sea Salt Latte', 'price' => 30000, 'image' => asset('images/butterscotch.jpg')],
        ['id' => 102, 'name' => 'Fresh Focus Combo', 'price' => 50000, 'image' => asset('images/sandwich.jpg')],
        ['id' => 103, 'name' => 'Almond Croissant', 'price' => 28000, 'image' => asset('images/croissant.jpg')],
        ['id' => 104, 'name' => 'Chicken Katsu Curry', 'price' => 45000, 'image' => asset('images/katsu.jpg')],
    ];
@endphp

@section('title', 'Detail Pesanan · ' . $space->name . ' — Pangrango Space')

@section('content')
    <div x-data="spaceDetail()" @keydown.escape.window="confirmOpen = false" class="space-y-6 animate-fade-up">

        {{-- ================= HEADER JUDUL ================= --}}
        <div>
            <h1 class="font-sans text-2xl sm:text-3xl font-extrabold text-[#1B3800] tracking-tight">
                Detail Pesanan &middot; {{ $space->name }}
            </h1>
            <p class="mt-1 font-body text-xs sm:text-sm text-slate-600">
                Lengkapi tanggal, jam, durasi, jumlah peserta, pilihan tempat duduk pada zona meja, dan paket F&amp;B opsional.
            </p>
        </div>

        {{-- ================= GRID UTAMA: FORM KIRI & RINGKASAN KANAN ================= --}}
        <div class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-start">

            {{-- ================= KOLOM KIRI ================= --}}
            <div class="xl:col-span-8 space-y-5">

                {{-- Banner Ruangan Dipilih --}}
                <div class="rounded-2xl border border-slate-200 bg-white px-5 py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-4 shadow-xs">
                    <div class="flex items-center gap-3.5">
                        <img
                            src="{{ $space->image }}"
                            alt="{{ $space->name }}"
                            class="w-12 h-12 rounded-xl object-cover border border-slate-200 shrink-0"
                        >
                        <div>
                            <span class="block font-body text-[11px] text-slate-500">Ruangan Dipilih</span>
                            <h2 class="font-sans text-base font-extrabold text-[#1B3800]">
                                {{ $space->name }}
                            </h2>
                            <p class="font-body text-xs text-slate-600">
                                {{ $space->type_label }} &middot;
                                <span class="font-bold text-[#1B3800]">
                                    Rp{{ number_format((int) $space->price, 0, ',', '.') }}/jam
                                </span>
                            </p>
                        </div>
                    </div>

                    <a
                        href="{{ route('customer.spaces') }}"
                        class="inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-full border border-slate-300 bg-white hover:bg-slate-50 text-xs font-semibold text-[#1B3800] transition-colors shrink-0"
                    >
                        <span>&larr; Ganti Ruangan</span>
                    </a>
                </div>

                {{-- Card Utama Form Booking --}}
                <div class="rounded-3xl border border-slate-200 bg-white p-5 sm:p-6 shadow-xs space-y-5">

                    {{-- Header Harga & Badge Pax --}}
                    <div class="flex items-start justify-between gap-3 pb-4 border-b border-slate-200">
                        <div>
                            <span class="block font-body text-[11px] font-semibold text-[#6da813]">
                                Mulai dari
                            </span>
                            <p class="font-sans text-2xl sm:text-3xl font-extrabold text-[#1B3800]">
                                Rp{{ number_format((int) $space->price, 0, ',', '.') }}
                                <span class="font-body text-xs font-medium text-slate-500">/jam</span>
                            </p>
                            <p class="mt-1 font-body text-[11px] text-slate-500">
                                Fasilitas: {{ implode(' · ', $space->facilities) }}
                            </p>
                        </div>

                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-[#94DD22]/30 text-[#1B3800] text-xs font-bold shrink-0">
                            <iconify-icon icon="lucide:users" width="14" height="14"></iconify-icon>
                            {{ $space->pax_badge }}
                        </span>
                    </div>

                    {{-- 1. TANGGAL --}}
                    <div>
                        <label for="booking-date" class="block text-[11px] font-bold tracking-wider uppercase text-[#1B3800] mb-1.5">
                            TANGGAL
                        </label>
                        <input
                            id="booking-date"
                            x-model="date"
                            @change="window.location.href = '{{ route('customer.spaces.detail', $space->id) }}?date=' + $event.target.value"
                            type="date"
                            min="{{ date('Y-m-d') }}"
                            class="w-full px-4 py-2.5 rounded-full border border-slate-300 font-body text-xs sm:text-sm text-[#333333] focus:outline-none focus:border-[#94DD22] focus:ring-2 focus:ring-[#94DD22]/25"
                        >
                    </div>

                    {{-- 2. PILIH JAM (CUSTOM DROPDOWN) & DURASI --}}
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="relative" @click.outside="timeOpen = false">
                            <label class="block text-[11px] font-bold tracking-wider uppercase text-[#1B3800] mb-1.5">
                                PILIH JAM
                            </label>

                            <button
                                @click="timeOpen = !timeOpen"
                                :aria-expanded="timeOpen"
                                type="button"
                                class="w-full px-4 py-2.5 rounded-full border border-slate-300 bg-white flex items-center justify-between gap-2 text-xs sm:text-sm text-[#1B3800] font-medium hover:border-[#94DD22] transition-colors cursor-pointer"
                            >
                                <span class="flex items-center gap-2 truncate">
                                    <iconify-icon icon="lucide:clock" width="16" height="16" class="shrink-0 text-slate-500"></iconify-icon>
                                    <span x-text="selectedHours.length ? `${timeRangeText} WIB` : 'Pilih jam'"></span>
                                </span>
                                <iconify-icon icon="lucide:chevron-down" width="16" height="16" :class="timeOpen && 'rotate-180'" class="shrink-0 text-slate-500 transition-transform duration-200"></iconify-icon>
                            </button>

                            <span class="block mt-1 text-[10px] text-red-500">
                                *Pilih jam dengan berurutan
                            </span>

                            {{-- Panel Dropdown Jam --}}
                            <div
                                x-cloak
                                x-show="timeOpen"
                                x-transition
                                class="absolute left-0 right-0 top-[68px] z-30 rounded-xl border border-[#1B3800]/60 bg-white shadow-xl overflow-hidden max-h-60 overflow-y-auto"
                            >
                                @foreach ($timeSlots as $slot)
                                    @if ($slot['reserved'])
                                        <div class="flex items-center justify-between px-3.5 py-2 bg-[#B5B5B5] border-b border-slate-500/40 text-xs text-slate-800 cursor-not-allowed select-none">
                                            <span class="font-medium">{{ $slot['hour'] }}</span>
                                            <span class="flex items-center gap-2 text-[10px] font-medium">
                                                reserved
                                                <input type="checkbox" checked disabled class="w-3.5 h-3.5 accent-slate-700 rounded cursor-not-allowed">
                                            </span>
                                        </div>
                                    @else
                                        <label class="flex items-center justify-between px-3.5 py-2 bg-white hover:bg-lime-50 border-b border-slate-200 last:border-b-0 text-xs text-[#1B3800] cursor-pointer transition-colors">
                                            <span class="font-semibold">{{ $slot['hour'] }}</span>
                                            <input
                                                type="checkbox"
                                                :checked="selectedHours.includes({{ $slot['value'] }})"
                                                @change="toggleHour({{ $slot['value'] }}, $event.target)"
                                                class="w-3.5 h-3.5 accent-[#1B3800] rounded cursor-pointer"
                                            >
                                        </label>
                                    @endif
                                @endforeach
                            </div>
                        </div>

                        <div>
                            <label for="booking-duration" class="block text-[11px] font-bold tracking-wider uppercase text-[#1B3800] mb-1.5">
                                DURASI
                            </label>
                            <select
                                id="booking-duration"
                                x-model.number="duration"
                                class="w-full px-4 py-2.5 rounded-full border border-slate-300 bg-white font-body text-xs sm:text-sm text-[#333333] focus:outline-none focus:border-[#94DD22] cursor-pointer"
                            >
                                @for ($d = 1; $d <= 6; $d++)
                                    <option value="{{ $d }}">{{ $d }} Jam</option>
                                @endfor
                            </select>
                        </div>
                    </div>

                    <p x-cloak x-show="timeWarning" class="text-xs font-medium text-red-600">
                        Harap pilih jam secara berurutan (misal 11.00 dan 12.00).
                    </p>

                    {{-- 3. JUMLAH PESERTA --}}
                    <div>
                        <label for="booking-participants" class="block text-[11px] font-bold tracking-wider uppercase text-[#1B3800] mb-1.5">
                            JUMLAH PESERTA
                        </label>
                        <input
                            id="booking-participants"
                            x-model.number="participants"
                            type="number"
                            min="1"
                            max="{{ $space->max_participants }}"
                            class="w-full px-4 py-2.5 rounded-full border border-slate-300 font-body text-xs sm:text-sm text-[#333333] focus:outline-none focus:border-[#94DD22]"
                        >
                    </div>

                    {{-- 4. PILIH TEMPAT DUDUK & DENAH ZONA --}}
                    <div>
                        <label class="block text-[11px] font-bold tracking-wider uppercase text-[#1B3800]">
                            PILIH TEMPAT DUDUK
                        </label>
                        <span class="block text-[10px] text-red-500 mt-0.5 mb-2">
                            *Silakan pilih tempat duduk yang tersedia
                        </span>

                        {{-- Bar Preview Kursi Terpilih --}}
                        <div class="w-full px-4 py-2.5 rounded-full bg-[#F4F6EE] border border-[#C3E69A] flex items-center justify-between text-xs font-bold text-[#1B3800]">
                            <span x-text="seatSummaryLabel"></span>
                            <iconify-icon icon="lucide:armchair" width="16" height="16" class="text-[#1B3800]/70 shrink-0"></iconify-icon>
                        </div>

                        {{-- Legenda Status Kursi --}}
                        <div class="mt-3 flex flex-wrap items-center gap-4 text-[11px] text-slate-600">
                            <span class="inline-flex items-center gap-1.5">
                                <span class="w-2.5 h-2.5 rounded-full bg-[#94DD22]"></span>
                                Tersedia (Hijau Muda)
                            </span>
                            <span class="inline-flex items-center gap-1.5">
                                <span class="w-2.5 h-2.5 rounded-full bg-[#1B3800]"></span>
                                Dipilih (Hijau Tua)
                            </span>
                            <span class="inline-flex items-center gap-1.5">
                                <span class="w-2.5 h-2.5 rounded-full bg-slate-300"></span>
                                Terisi (Abu-abu)
                            </span>
                        </div>

                        {{-- Grid Zona Tempat Duduk --}}
                        <div class="mt-3 grid grid-cols-1 {{ count($space->zones) > 1 ? 'sm:grid-cols-2' : '' }} gap-3">
                            @foreach ($space->zones as $zone)
                                <div class="rounded-2xl border border-slate-200 bg-white p-3.5 text-center">
                                    <p class="text-[10px] font-extrabold tracking-wider uppercase text-[#1B3800]">
                                        {{ $zone['title'] }}
                                    </p>

                                    {{-- Baris Atas --}}
                                    <div class="mt-2.5 grid {{ count($zone['top']) === 3 ? 'grid-cols-3' : (count($zone['top']) === 1 ? 'grid-cols-1 max-w-[140px] mx-auto' : 'grid-cols-2') }} gap-2">
                                        @foreach ($zone['top'] as $seat)
                                            @if ($seat['booked'])
                                                <button
                                                    type="button"
                                                    disabled
                                                    class="py-1.5 rounded-full bg-slate-200 text-slate-400 text-[11px] font-bold cursor-not-allowed"
                                                >
                                                    {{ $seat['code'] }}
                                                </button>
                                            @else
                                                <button
                                                    type="button"
                                                    @click="toggleSeat(@js($seat['code']), @js($zone['title']))"
                                                    :class="selectedSeats.includes(@js($seat['code']))
                                                        ? 'bg-[#1B3800] text-white'
                                                        : 'bg-[#94DD22] hover:bg-[#83CA10] text-[#1B3800]'"
                                                    class="py-1.5 rounded-full text-[11px] font-bold transition-all cursor-pointer active:scale-95"
                                                >
                                                    {{ $seat['code'] }}
                                                </button>
                                            @endif
                                        @endforeach
                                    </div>

                                    {{-- Label Meja --}}
                                    <div class="my-2 py-1.5 rounded-full bg-[#F4F6EE] text-[10px] font-medium text-slate-600">
                                        {{ $zone['desk'] }}
                                    </div>

                                    {{-- Baris Bawah --}}
                                    <div class="grid {{ count($zone['bottom']) === 3 ? 'grid-cols-3' : (count($zone['bottom']) === 1 ? 'grid-cols-1 max-w-[140px] mx-auto' : 'grid-cols-2') }} gap-2">
                                        @foreach ($zone['bottom'] as $seat)
                                            @if ($seat['booked'])
                                                <button
                                                    type="button"
                                                    disabled
                                                    class="py-1.5 rounded-full bg-slate-200 text-slate-400 text-[11px] font-bold cursor-not-allowed"
                                                >
                                                    {{ $seat['code'] }}
                                                </button>
                                            @else
                                                <button
                                                    type="button"
                                                    @click="toggleSeat(@js($seat['code']), @js($zone['title']))"
                                                    :class="selectedSeats.includes(@js($seat['code']))
                                                        ? 'bg-[#1B3800] text-white'
                                                        : 'bg-[#94DD22] hover:bg-[#83CA10] text-[#1B3800]'"
                                                    class="py-1.5 rounded-full text-[11px] font-bold transition-all cursor-pointer active:scale-95"
                                                >
                                                    {{ $seat['code'] }}
                                                </button>
                                            @endif
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    {{-- 5. PAKET F&B & BONUS RUANGAN --}}
                    <div class="space-y-3 pt-1">
                        <div>
                            <label for="booking-fnb" class="block text-[11px] font-bold tracking-wider uppercase text-[#1B3800] mb-1.5">
                                PAKET F&amp;B (OPSIONAL)
                            </label>
                            <select
                                id="booking-fnb"
                                x-model="fnbId"
                                class="w-full px-4 py-2.5 rounded-full border border-slate-300 bg-white font-body text-xs sm:text-sm text-[#333333] focus:outline-none focus:border-[#94DD22] cursor-pointer"
                            >
                                @foreach ($fnbPackages as $pkg)
                                    <option value="{{ $pkg['id'] }}">{{ $pkg['label'] }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="bonus-drink" class="block text-[11px] font-bold tracking-wider uppercase text-[#1B3800] mb-1.5">
                                PILIH BONUS MINUMAN RUANGAN (GRATIS Rp0)
                            </label>
                            <select
                                id="bonus-drink"
                                x-model="bonusDrink"
                                class="w-full px-4 py-2.5 rounded-full border border-[#C3E69A] bg-[#F4F6EE]/70 font-body text-xs sm:text-sm text-[#1B3800] font-medium focus:outline-none focus:border-[#94DD22] cursor-pointer"
                            >
                                @foreach ($space->bonus_drinks as $drink)
                                    <option value="{{ $drink }}">{{ $drink }} (Gratis Rp0)</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    {{-- 6. TAMBAHAN MENU ADD-ON BERBAYAR --}}
                    <div class="pt-4 border-t border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div>
                            <p class="font-sans text-xs sm:text-sm font-bold text-[#1B3800]">
                                Tambahan Menu Add-on Berbayar (Opsional)
                            </p>
                            <p x-text="addonInfoText" class="font-body text-[11px] text-slate-500 mt-0.5"></p>
                        </div>

                        <button
                            @click="goToAddons()"
                            type="button"
                            class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-full bg-[#1B3800] hover:bg-[#274f02] text-white font-sans text-xs font-bold transition-all cursor-pointer shrink-0"
                        >
                            <span>Ubah / Tambah Add-on &rarr;</span>
                        </button>
                    </div>

                </div>
            </div>

            {{-- ================= KOLOM KANAN: RINGKASAN PEMBELIAN ================= --}}
            <aside class="xl:col-span-4 xl:sticky xl:top-6">
                <div class="rounded-3xl border border-slate-200 bg-white p-5 sm:p-6 shadow-xs space-y-4">
                    <h2 class="font-sans text-lg font-extrabold text-[#1B3800]">
                        Ringkasan Pembelian
                    </h2>

                    <div class="space-y-2.5 font-body text-xs">
                        <div class="flex items-start justify-between gap-3">
                            <span class="text-slate-500">Ruangan</span>
                            <span class="font-bold text-[#1B3800] text-right">{{ $space->name }}</span>
                        </div>
                        <div class="flex items-start justify-between gap-3">
                            <span class="text-slate-500">Tanggal Penggunaan</span>
                            <span x-text="formattedDate" class="font-bold text-[#1B3800] text-right"></span>
                        </div>
                        <div class="flex items-start justify-between gap-3">
                            <span class="text-slate-500">Jam &amp; Durasi</span>
                            <span x-text="`${timeRangeText} · ${duration} Jam`" class="font-bold text-[#1B3800] text-right"></span>
                        </div>
                        <div class="flex items-start justify-between gap-3">
                            <span class="text-slate-500">Jumlah Peserta</span>
                            <span x-text="`${participants} Pax`" class="font-bold text-[#1B3800] text-right"></span>
                        </div>
                        <div class="flex items-start justify-between gap-3">
                            <span class="text-slate-500">Kursi</span>
                            <span x-text="seatSummaryLabel" class="font-bold text-[#1B3800] text-right"></span>
                        </div>
                        <div class="flex items-start justify-between gap-3">
                            <span class="text-slate-500">Bonus Minuman</span>
                            <span x-text="`${bonusDrink} (Rp0)`" class="font-bold text-[#1B3800] text-right"></span>
                        </div>
                        <div class="flex items-start justify-between gap-3">
                            <span class="text-slate-500">Paket F&amp;B / Add-on</span>
                            <span x-text="fnbSummaryName" class="font-bold text-[#1B3800] text-right"></span>
                        </div>
                    </div>

                    <div class="pt-3 border-t border-slate-200 space-y-2 font-body text-xs">
                        <div class="flex items-center justify-between text-slate-600">
                            <span x-text="`Sewa Ruang (${duration} Jam)`"></span>
                            <span x-text="formatRupiah(roomSubtotal)" class="font-bold text-[#1B3800]"></span>
                        </div>
                        <div class="flex items-center justify-between text-slate-600">
                            <span>Paket F&amp;B &amp; Add-on</span>
                            <span x-text="formatRupiah(fnbAndAddonTotal)" class="font-bold text-[#1B3800]"></span>
                        </div>
                    </div>

                    <div class="pt-3 border-t border-slate-200 flex items-center justify-between">
                        <span class="font-sans text-sm font-extrabold text-[#1B3800]">Total</span>
                        <span x-text="formatRupiah(grandTotal)" class="font-sans text-2xl font-extrabold text-[#1B3800]"></span>
                    </div>

                    <button
                        @click="submitBooking()"
                        :disabled="submitting"
                        type="button"
                        class="w-full py-3 px-6 rounded-full bg-[#1B3800] hover:bg-[#274f02] disabled:opacity-60 text-white font-sans font-bold text-xs sm:text-sm inline-flex items-center justify-center gap-2 shadow-sm transition-all cursor-pointer active:scale-95"
                    >
                        <span x-text="submitting ? 'Menyimpan Booking...' : 'Pesan Sekarang'">Pesan Sekarang</span>
                        <iconify-icon icon="lucide:arrow-right" width="16" height="16" class="shrink-0"></iconify-icon>
                    </button>

                    <p class="text-center font-body text-[11px] text-slate-500">
                        Slot ditahan 15 menit sebelum dibayar
                    </p>
                </div>
            </aside>

        </div>

        {{-- ================= MODAL KONFIRMASI BOOKING ================= --}}
        <template x-teleport="body">
            <div
                x-cloak
                x-show="confirmOpen"
                x-transition.opacity
                @click.self="confirmOpen = false"
                class="fixed inset-0 z-50 flex items-center justify-center bg-black/55 backdrop-blur-xs p-4"
            >
                <div
                    x-show="confirmOpen"
                    x-transition:enter="transition ease-out duration-200"
                    x-transition:enter-start="scale-95 opacity-0"
                    x-transition:enter-end="scale-100 opacity-100"
                    class="w-full max-w-sm rounded-3xl bg-white p-6 text-center shadow-2xl"
                >
                    <div class="w-12 h-12 rounded-2xl bg-[#94DD22]/30 text-[#1B3800] flex items-center justify-center mx-auto">
                        <iconify-icon icon="lucide:check" width="24" height="24"></iconify-icon>
                    </div>
                    <h3 class="mt-3 font-sans text-lg font-extrabold text-[#1B3800]">Booking Ruangan Berhasil</h3>
                    <p
                        x-text="`Kode ${bookingCode || '-'} · Booking ${spaceName} pada ${formattedDate} (${timeRangeText} · ${duration} Jam) untuk ${seatSummaryLabel} dengan total ${formatRupiah(grandTotal)} berhasil disimpan ke database.`"
                        class="mt-1.5 font-body text-xs text-slate-600 leading-relaxed"
                    ></p>
                    <div class="mt-5 space-y-2">
                        <a
                            href="{{ route('customer.orders') }}"
                            class="block w-full py-2.5 rounded-full bg-[#94DD22] hover:bg-[#83CA10] text-[#1B3800] font-sans font-bold text-xs text-center"
                        >
                            Lihat Riwayat &amp; Bayar QRIS
                        </a>
                        <button
                            @click="confirmOpen = false"
                            type="button"
                            class="w-full py-2.5 rounded-full bg-[#1B3800] hover:bg-[#274f02] text-white font-sans font-bold text-xs cursor-pointer"
                        >
                            Tutup
                        </button>
                    </div>
                </div>
            </div>
        </template>
    </div>
@endsection

@push('scripts')
<script>
    function spaceDetail() {
        const spaceId = @json($space->id);
        const addonKey = `pangrango_addons_space_${spaceId}`;
        const bookingKey = `pangrango_booking_space_${spaceId}`;
        const fnbPackages = @json($fnbPackages);

        let savedAddons = [];
        try {
            const parsed = JSON.parse(sessionStorage.getItem(addonKey) || '[]');
            if (Array.isArray(parsed)) savedAddons = parsed;
        } catch (e) {}

        const firstAvailableHour = (@json($timeSlots).find((s) => !s.reserved) || { value: 11 }).value;
        const defaultSeat = @json($space->default_seat_code ?? null);

        return {
            spaceName: @json($space->name),
            basePrice: @json((int) $space->price),
            date: @json($selectedDate ?? date('Y-m-d')),
            timeOpen: false,
            timeWarning: false,
            selectedHours: [firstAvailableHour],
            duration: 1,
            participants: 1,
            selectedSeats: defaultSeat ? [defaultSeat] : [],
            selectedZone: @json($space->default_zone ?? ($space->zones[0]['title'] ?? 'Meja Kerja')),
            fnbId: '',
            bonusDrink: @json($space->bonus_drinks[0] ?? 'Kopi Susu'),
            savedAddons,
            confirmOpen: false,
            submitting: false,
            bookingCode: '',
            formatRupiah(n) { return 'Rp' + new Intl.NumberFormat('id-ID').format(Number(n) || 0); },
            get formattedDate() {
                if (!this.date) return '-';
                return new Date(this.date + 'T00:00:00').toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });
            },
            get timeRangeText() {
                if (!this.selectedHours.length) return '--:--';
                const start = String(this.selectedHours[0]).padStart(2, '0') + ':00';
                if (this.selectedHours.length === 1) return start;
                const end = String(this.selectedHours[this.selectedHours.length - 1] + 1).padStart(2, '0') + ':00';
                return `${start} - ${end}`;
            },
            get seatSummaryLabel() {
                if (!this.selectedSeats.length) return 'Belum ada kursi dipilih';
                return `Kursi ${[...this.selectedSeats].sort().join(', ')} (${this.selectedZone})`;
            },
            get selectedFnb() {
                return fnbPackages.find((p) => String(p.id) === String(this.fnbId)) || { price: 0, label: 'Tanpa paket' };
            },
            get roomSubtotal() { return this.basePrice * Number(this.duration || 1); },
            get addonsTotal() { return this.savedAddons.reduce((s, a) => s + Number(a.price) * Number(a.qty || 1), 0); },
            get fnbAndAddonTotal() { return Number(this.selectedFnb.price || 0) + this.addonsTotal; },
            get grandTotal() { return this.roomSubtotal + this.fnbAndAddonTotal; },
            get fnbSummaryName() {
                const names = [];
                if (this.selectedFnb.price > 0) names.push(this.selectedFnb.label.split(' (+')[0]);
                this.savedAddons.forEach((a) => names.push(`${a.name} × ${a.qty || 1}`));
                return names.length ? names.join(', ') : 'Tanpa paket';
            },
            get addonInfoText() {
                if (!this.savedAddons.length) return 'Add-on digabungkan ke satu pembayaran & diantar ke kursimu.';
                const count = this.savedAddons.reduce((s, a) => s + Number(a.qty || 1), 0);
                return `${count} item add-on dipilih (${this.savedAddons.map((a) => `${a.name} × ${a.qty || 1}`).join(', ')})`;
            },
            toggleHour(hour, checkbox) {
                const next = checkbox.checked
                    ? [...this.selectedHours, hour].sort((a, b) => a - b)
                    : this.selectedHours.filter((h) => h !== hour);
                const ok = next.every((v, i) => i === 0 || v - next[i - 1] === 1);
                if (!ok) {
                    checkbox.checked = false;
                    this.timeWarning = true;
                    return;
                }
                this.timeWarning = false;
                this.selectedHours = next;
                if (next.length && next.length <= 6) this.duration = next.length;
            },
            toggleSeat(code, zone) {
                this.selectedZone = zone;
                this.selectedSeats = this.selectedSeats.includes(code)
                    ? this.selectedSeats.filter((s) => s !== code)
                    : [...this.selectedSeats, code];
            },
            goToAddons() {
                sessionStorage.setItem(bookingKey, JSON.stringify({
                    space_name: this.spaceName,
                    seat: this.seatSummaryLabel,
                    date: this.formattedDate,
                    duration: this.duration,
                    room_price: this.roomSubtotal,
                }));
                window.location.href = @json(route('customer.spaces.addon', $space->id));
            },
            async submitBooking() {
                if (!this.selectedHours.length) {
                    alert('Silakan pilih minimal 1 slot jam terlebih dahulu.');
                    return;
                }
                if (!this.selectedSeats.length) {
                    alert('Silakan pilih minimal 1 kursi pada denah terlebih dahulu.');
                    return;
                }
                if (this.submitting) return;
                this.submitting = true;
                try {
                    const res = await fetch(@json(route('customer.spaces.store', $space->id)), {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
                        },
                        body: JSON.stringify({
                            date: this.date,
                            hours: this.selectedHours,
                            duration: Number(this.duration || 1),
                            participants: Number(this.participants || 1),
                            seats: this.selectedSeats,
                            fnb_id: this.fnbId ? Number(this.fnbId) : null,
                            bonus_drink: this.bonusDrink || null,
                            addons: this.savedAddons.map((a) => ({ id: Number(a.id), qty: Number(a.qty || 1) }))
                        })
                    });
                    const data = await res.json();
                    if (!res.ok || !data.ok) {
                        alert(data.message || 'Gagal membuat booking ruangan.');
                        return;
                    }
                    this.bookingCode = data.kode_transaksi || '';
                    sessionStorage.removeItem(addonKey);
                    sessionStorage.removeItem(bookingKey);
                    this.confirmOpen = true;
                } catch (e) {
                    alert('Terjadi kesalahan jaringan saat menyimpan booking.');
                } finally {
                    this.submitting = false;
                }
            }
        };
    }
</script>
@endpush