@extends('layouts.kasir')

@php
    $catalogSpaces = [
        1 => [
            'id'             => 1,
            'name'           => 'Shared Desk A',
            'category'       => 'shared',
            'type_label'     => 'Shared Desk',
            'capacity_label' => '8 kursi',
            'max_pax'        => 8,
            'price'          => 40000,
            'image'          => asset('images/share.jpg'),
        ],
        2 => [
            'id'             => 2,
            'name'           => 'Ruang Merapi (Private)',
            'category'       => 'private',
            'type_label'     => 'Private Room',
            'capacity_label' => '6 kursi',
            'max_pax'        => 6,
            'price'          => 120000,
            'image'          => asset('images/private.jpg'),
        ],
        3 => [
            'id'             => 3,
            'name'           => 'Shared Desk B',
            'category'       => 'shared',
            'type_label'     => 'Shared Desk',
            'capacity_label' => '6 kursi',
            'max_pax'        => 6,
            'price'          => 12000,
            'image'          => asset('images/share.jpg'),
        ],
        4 => [
            'id'             => 4,
            'name'           => 'Ruang Rinjani (Private)',
            'category'       => 'private',
            'type_label'     => 'Private Pod',
            'capacity_label' => '2 kursi',
            'max_pax'        => 2,
            'price'          => 45000,
            'image'          => asset('images/chill.jpg'),
        ],
    ];

    $space = $space ?? ($catalogSpaces[$spaceId ?? 1] ?? $catalogSpaces[1]);

    $fnbPackages = [
        ['id' => '', 'label' => 'Tanpa paket', 'price' => 0],
        ['id' => 'fresh-focus', 'label' => 'Fresh Focus Combo (+Rp50.000)', 'name' => 'Fresh Focus Combo', 'price' => 50000],
        ['id' => 'lunch-fuel',  'label' => 'Lunch Break Fuel (+Rp55.000)',  'name' => 'Lunch Break Fuel',  'price' => 55000],
        ['id' => 'coffee-pack', 'label' => 'Coffee & Pastry Pack (+Rp45.000)', 'name' => 'Coffee & Pastry Pack', 'price' => 45000],
    ];

    $seatZones = [
        [
            'zone'  => 'Meja Zona A',
            'label' => 'MEJA ZONA A',
            'table' => 'Meja Kerja A',
            'top'   => [
                ['code' => 'A1', 'status' => 'available'],
                ['code' => 'A2', 'status' => 'available'],
            ],
            'bottom' => [
                ['code' => 'A4', 'status' => 'available'],
                ['code' => 'A5', 'status' => 'available'],
            ],
        ],
        [
            'zone'  => 'Meja Zona B',
            'label' => 'MEJA ZONA B',
            'table' => 'Meja Kerja B',
            'top'   => [
                ['code' => 'B1', 'status' => 'occupied'],
                ['code' => 'B2', 'status' => 'occupied'],
            ],
            'bottom' => [
                ['code' => 'B4', 'status' => 'available'],
                ['code' => 'B5', 'status' => 'available'],
            ],
        ],
        [
            'zone'  => 'Meja Zona C',
            'label' => 'MEJA ZONA C',
            'table' => 'Meja Kerja C',
            'top'   => [
                ['code' => 'C1', 'status' => 'occupied'],
                ['code' => 'C2', 'status' => 'occupied'],
            ],
            'bottom' => [
                ['code' => 'C4', 'status' => 'available'],
                ['code' => 'C5', 'status' => 'available'],
            ],
        ],
        [
            'zone'  => 'Meja Zona D',
            'label' => 'MEJA ZONA D',
            'table' => 'Meja Kerja D',
            'top'   => [
                ['code' => 'D1', 'status' => 'occupied'],
                ['code' => 'D2', 'status' => 'occupied'],
            ],
            'bottom' => [
                ['code' => 'D4', 'status' => 'occupied'],
                ['code' => 'D5', 'status' => 'occupied'],
            ],
        ],
    ];
@endphp

@section('title', 'Detail Pesanan · ' . $space['name'] . ' — Kasir Pangrango Space')

@section('content')
    <div x-data="kasirSpaceDetail()" @keydown.escape.window="confirmModal = false" class="space-y-6">

        {{-- Header --}}
        <div class="space-y-2.5">
            <a
                href="{{ route('kasir.rooms') }}"
                wire:navigate
                class="group inline-flex items-center gap-2 pl-2 pr-4 py-1.5 rounded-full border border-[#C3E69A] bg-white hover:bg-[#F7FAF1] hover:border-[#94DD22] text-xs font-sans font-bold text-[#1B3800] shadow-2xs transition-all duration-200 active:scale-95"
            >
                <span class="w-6 h-6 rounded-full bg-[#F4F6EE] group-hover:bg-[#94DD22] text-[#1B3800] flex items-center justify-center transition-colors shrink-0">
                    <iconify-icon icon="lucide:arrow-left" width="13" height="13" class="block transition-transform duration-200 group-hover:-translate-x-0.5"></iconify-icon>
                </span>
                <span>Kembali</span>
            </a>

            <h1 class="font-sans text-2xl sm:text-3xl font-extrabold text-[#1B3800] tracking-tight">
                Detail Pesanan &middot; {{ $space['name'] }}
            </h1>
            <p class="mt-1 font-body text-xs sm:text-sm text-slate-600">
                Lengkapi tanggal, jam, durasi, jumlah peserta, pilihan tempat duduk pada zona meja, dan paket F&amp;B opsional.
            </p>
        </div>

        {{-- Grid 2 Kolom: Kiri Form Detail (8/12), Kanan Ringkasan Pembelian (4/12) --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

            {{-- ================= KOLOM KIRI: FORM DETAIL PESANAN ================= --}}
            <div class="lg:col-span-8 space-y-5">

                {{-- Kartu Ruangan Dipilih --}}
                <div class="rounded-2xl border border-slate-200 bg-white p-4 sm:p-5 flex flex-wrap items-center justify-between gap-4 shadow-2xs">
                    <div class="flex items-center gap-3.5 min-w-0">
                        <img
                            src="{{ $space['image'] }}"
                            alt="{{ $space['name'] }}"
                            class="w-16 h-12 rounded-xl object-cover bg-slate-100 shrink-0"
                        >
                        <div class="min-w-0">
                            <span class="block font-body text-[11px] text-slate-500">Ruangan Dipilih</span>
                            <h2 class="font-sans text-sm sm:text-base font-extrabold text-[#1B3800] truncate">{{ $space['name'] }}</h2>
                            <p class="font-body text-[11px] text-slate-500">
                                {{ $space['type_label'] }} &middot; {{ $space['capacity_label'] }} &middot;
                                <strong class="text-[#1B3800]">Rp{{ number_format($space['price'], 0, ',', '.') }}/jam</strong>
                            </p>
                        </div>
                    </div>
                </div>

                {{-- Form Utama --}}
                <div class="rounded-3xl border border-slate-200 bg-white p-5 sm:p-6 space-y-5 shadow-2xs">

                    {{-- Harga Mulai Dari & Badge Pax --}}
                    <div class="flex items-start justify-between gap-3 pb-4 border-b border-slate-100">
                        <div>
                            <span class="block font-sans text-[11px] font-bold text-[#6da813]">Mulai dari</span>
                            <p class="font-sans text-2xl font-extrabold text-[#1B3800] tracking-tight">
                                Rp{{ number_format($space['price'], 0, ',', '.') }}<span class="text-xs font-normal text-slate-500">/jam</span>
                            </p>
                        </div>

                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-[#D7F59E] text-[#1B3800] font-sans text-[11px] font-bold">
                            <iconify-icon icon="lucide:users" width="13" height="13"></iconify-icon>
                            <span x-text="`${pax} Pax`"></span>
                        </span>
                    </div>

                    {{-- Data Tamu --}}
                    <div class="space-y-4">
                        <div>
                            <label for="guest-name" class="block font-sans text-[11px] font-extrabold uppercase tracking-wider text-[#1B3800] mb-1.5">
                                Nama Tamu
                            </label>
                            <input
                                id="guest-name"
                                x-model="guestName"
                                type="text"
                                required
                                placeholder="Contoh: Talita Azaria Cantik"
                                class="w-full px-4 py-2.5 rounded-xl border border-slate-200 bg-white font-body text-xs sm:text-sm text-[#1B3800] focus:outline-none focus:border-[#94DD22] focus:ring-2 focus:ring-[#94DD22]/20"
                            >
                        </div>

                        <div>
                            <label for="guest-phone" class="block font-sans text-[11px] font-extrabold uppercase tracking-wider text-[#1B3800] mb-1.5">
                                No HP Tamu
                            </label>
                            <input
                                id="guest-phone"
                                x-model="guestPhone"
                                type="tel"
                                required
                                placeholder="Contoh: 0815-7558-8582"
                                class="w-full px-4 py-2.5 rounded-xl border border-slate-200 bg-white font-body text-xs sm:text-sm text-[#1B3800] focus:outline-none focus:border-[#94DD22] focus:ring-2 focus:ring-[#94DD22]/20"
                            >
                        </div>

                        <div>
                            <label for="guest-email" class="block font-sans text-[11px] font-extrabold uppercase tracking-wider text-[#1B3800] mb-1.5">
                                Email Tamu
                            </label>
                            <input
                                id="guest-email"
                                x-model="guestEmail"
                                type="email"
                                placeholder="Contoh: talitacantik@gmail.com"
                                class="w-full px-4 py-2.5 rounded-xl border border-slate-200 bg-white font-body text-xs sm:text-sm text-[#1B3800] focus:outline-none focus:border-[#94DD22] focus:ring-2 focus:ring-[#94DD22]/20"
                            >
                        </div>

                        <div>
                            <label for="booking-date" class="block font-sans text-[11px] font-extrabold uppercase tracking-wider text-[#1B3800] mb-1.5">
                                Tanggal
                            </label>
                            <input
                                id="booking-date"
                                x-model="date"
                                type="date"
                                required
                                class="w-full px-4 py-2.5 rounded-xl border border-slate-200 bg-white font-body text-xs sm:text-sm text-[#1B3800] focus:outline-none focus:border-[#94DD22] focus:ring-2 focus:ring-[#94DD22]/20"
                            >
                        </div>

                        {{-- Pilih Jam (Mulai s/d Selesai) & Durasi (Otomatis) --}}
                        <div class="grid grid-cols-1 sm:grid-cols-12 gap-4 items-start">
                            <div class="sm:col-span-7">
                                <span class="block text-[11px] font-bold tracking-wider uppercase text-[#1B3800] mb-1.5">
                                    PILIH JAM (WIB)
                                </span>

                                <div class="grid grid-cols-[1fr_auto_1fr] items-center gap-2">
                                    {{-- Custom Dropdown Jam Mulai (Slot Reserved Abu-abu Jelas) --}}
                                    <div class="relative" @click.outside="startOpen = false">
                                        <button
                                            id="booking-start-hour"
                                            type="button"
                                            @click="startOpen = !startOpen"
                                            :aria-expanded="startOpen"
                                            class="w-full px-3.5 py-2.5 rounded-full border border-slate-300 bg-white hover:border-[#94DD22] flex items-center justify-between gap-1.5 font-body text-xs sm:text-sm font-medium text-[#1B3800] transition-colors cursor-pointer"
                                        >
                                            <span class="truncate" :class="!startHour && 'text-slate-400 font-normal'" x-text="startHour ? `${String(startHour).padStart(2, '0')}:00 WIB` : 'Jam mulai'"></span>
                                            <iconify-icon icon="lucide:chevron-down" width="15" height="15" :class="startOpen && 'rotate-180'" class="shrink-0 text-slate-500 transition-transform duration-200"></iconify-icon>
                                        </button>

                                        <div
                                            x-cloak
                                            x-show="startOpen"
                                            x-transition
                                            class="absolute left-0 right-0 top-[46px] z-30 rounded-xl border border-[#1B3800]/50 bg-white shadow-xl overflow-hidden max-h-60 overflow-y-auto"
                                        >
                                            <template x-for="slot in timeSlots" :key="slot.value">
                                                <div>
                                                    <template x-if="slot.reserved">
                                                        <div class="flex items-center justify-between gap-2 px-3.5 py-2.5 bg-slate-200/90 border-b border-slate-300/70 text-xs text-slate-500 cursor-not-allowed select-none">
                                                            <span class="font-semibold" x-text="`${slot.label} WIB`"></span>
                                                            <span class="px-2 py-0.5 rounded-full bg-slate-300/80 font-sans text-[10px] font-bold text-slate-600">Reserved</span>
                                                        </div>
                                                    </template>
                                                    <template x-if="!slot.reserved">
                                                        <button
                                                            type="button"
                                                            @click="selectStartHour(slot.value)"
                                                            :class="String(startHour) === String(slot.value) ? 'bg-[#D7F59E]/60 font-bold' : 'bg-white hover:bg-[#F4F6EE]'"
                                                            class="w-full flex items-center justify-between gap-2 px-3.5 py-2.5 border-b border-slate-100 last:border-b-0 text-xs text-[#1B3800] cursor-pointer transition-colors text-left"
                                                        >
                                                            <span class="font-semibold" x-text="`${slot.label} WIB`"></span>
                                                            <iconify-icon x-show="String(startHour) === String(slot.value)" icon="lucide:check" width="14" height="14" class="text-[#1B3800] shrink-0"></iconify-icon>
                                                        </button>
                                                    </template>
                                                </div>
                                            </template>
                                        </div>
                                    </div>

                                    <span class="font-body text-xs font-semibold text-slate-400">s/d</span>

                                    <select
                                        id="booking-end-hour"
                                        x-model="endHour"
                                        @change="onEndHourChange()"
                                        :disabled="!startHour || availableEndHours.length === 0"
                                        aria-label="Jam Selesai"
                                        class="w-full px-3.5 py-2.5 rounded-full border border-slate-300 bg-white font-body text-xs sm:text-sm font-medium text-[#1B3800] focus:outline-none focus:border-[#94DD22] focus:ring-2 focus:ring-[#94DD22]/25 disabled:bg-slate-100 disabled:text-slate-400 cursor-pointer"
                                    >
                                        <option value="">Jam selesai</option>
                                        <template x-for="h in availableEndHours" :key="h">
                                            <option :value="String(h)" x-text="`${String(h).padStart(2, '0')}:00 WIB`"></option>
                                        </template>
                                    </select>
                                </div>

                                <span class="block mt-1 text-[10px] text-slate-500">
                                    *Pilih jam mulai s/d jam selesai (maksimal 8 jam)
                                </span>
                            </div>

                            <div class="sm:col-span-5">
                                <span class="block text-[11px] font-bold tracking-wider uppercase text-[#1B3800] mb-1.5">
                                    DURASI (OTOMATIS)
                                </span>
                                <div
                                    id="booking-duration"
                                    class="w-full px-4 py-2.5 rounded-full border border-slate-200 bg-[#F4F6EE]/80 font-body text-xs sm:text-sm font-bold text-[#1B3800] flex items-center justify-between gap-2 select-none"
                                >
                                    <span :class="duration === 0 && 'text-slate-400 font-normal'" x-text="duration > 0 ? `${duration} Jam` : '-'"></span>
                                </div>
                                <span class="block mt-1 text-[10px] text-slate-500">
                                    Terisi otomatis sesuai jam yang dipilih
                                </span>
                            </div>
                        </div>

                        {{-- Jumlah Peserta --}}
                        <div>
                            <label for="booking-pax" class="block font-sans text-[11px] font-extrabold uppercase tracking-wider text-[#1B3800] mb-1.5">
                                Jumlah Peserta
                            </label>
                            <input
                                id="booking-pax"
                                x-model.number="pax"
                                type="number"
                                min="1"
                                max="{{ $space['max_pax'] }}"
                                class="w-full px-4 py-2.5 rounded-xl border border-slate-200 bg-white font-body text-xs sm:text-sm text-[#1B3800] focus:outline-none focus:border-[#94DD22]"
                            >
                        </div>
                    </div>

                    {{-- Pilih Tempat Duduk (Zona Meja A–D untuk Shared) --}}
                    @if ($space['category'] === 'shared')
                        <div class="pt-2 space-y-3">
                            <div>
                                <span class="block font-sans text-[11px] font-extrabold uppercase tracking-wider text-[#1B3800]">
                                    Pilih Tempat Duduk
                                </span>
                                <p class="mt-0.5 font-body text-[11px] text-red-500">*Silakan pilih tempat duduk yang tersedia</p>
                            </div>

                            {{-- Bar Kursi Terpilih --}}
                            <div class="rounded-xl bg-[#F4F6EE] border border-[#C3E69A]/70 px-4 py-2.5 flex items-center justify-between text-xs font-sans font-bold text-[#1B3800]">
                                <span x-text="`Kursi ${selectedSeat} (${selectedZone})`"></span>
                                <iconify-icon icon="lucide:armchair" width="16" height="16" class="text-[#1B3800]"></iconify-icon>
                            </div>

                            {{-- Legenda Warna Kursi --}}
                            <div class="flex flex-wrap items-center gap-4 font-body text-[11px] text-slate-600">
                                <span class="inline-flex items-center gap-1.5">
                                    <span class="w-2.5 h-2.5 rounded-full bg-[#83CA10]"></span>
                                    Tersedia (Hijau Muda)
                                </span>
                                <span class="inline-flex items-center gap-1.5">
                                    <span class="w-2.5 h-2.5 rounded-full bg-[#1B3800]"></span>
                                    Dipilih (Hijau Tua)
                                </span>
                                <span class="inline-flex items-center gap-1.5">
                                    <span class="w-2.5 h-2.5 rounded-full bg-[#DCE1D6]"></span>
                                    Terisi (Abu-abu)
                                </span>
                            </div>

                            {{-- Grid 2x2 Zona Meja A–D --}}
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                                @foreach ($seatZones as $z)
                                    <div class="rounded-2xl border border-slate-200 bg-white p-4 space-y-2.5">
                                        <p class="text-center font-sans text-[10px] font-extrabold uppercase tracking-wider text-[#1B3800]">
                                            {{ $z['label'] }}
                                        </p>

                                        {{-- Baris Atas Kursi --}}
                                        <div class="grid grid-cols-2 gap-2.5">
                                            @foreach ($z['top'] as $s)
                                                <button
                                                    type="button"
                                                    @if ($s['status'] === 'occupied') disabled @endif
                                                    @click="selectSeat(@js($s['code']), @js($z['zone']))"
                                                    :class="seatButtonClass(@js($s['code']), @js($s['status']))"
                                                    class="py-1.5 rounded-full font-sans text-[11px] font-bold transition-all"
                                                >
                                                    {{ $s['code'] }}
                                                </button>
                                            @endforeach
                                        </div>

                                        {{-- Meja Tengah --}}
                                        <div class="py-2 rounded-lg bg-[#EAECE6] text-center font-body text-[11px] font-medium text-slate-600">
                                            {{ $z['table'] }}
                                        </div>

                                        {{-- Baris Bawah Kursi --}}
                                        <div class="grid grid-cols-2 gap-2.5">
                                            @foreach ($z['bottom'] as $s)
                                                <button
                                                    type="button"
                                                    @if ($s['status'] === 'occupied') disabled @endif
                                                    @click="selectSeat(@js($s['code']), @js($z['zone']))"
                                                    :class="seatButtonClass(@js($s['code']), @js($s['status']))"
                                                    class="py-1.5 rounded-full font-sans text-[11px] font-bold transition-all"
                                                >
                                                    {{ $s['code'] }}
                                                </button>
                                            @endforeach
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @else
                        <div class="rounded-2xl bg-[#F4F6EE] border border-[#C3E69A]/70 p-4 flex items-center gap-3 text-xs text-[#1B3800]">
                            <iconify-icon icon="lucide:door-closed" width="18" height="18" class="shrink-0 text-[#1B3800]"></iconify-icon>
                            <p class="font-body leading-relaxed">
                                <strong>Ruang Private</strong> — seluruh ruangan ({{ $space['capacity_label'] }}) dipesan eksklusif untuk tamu tanpa perlu memilih nomor kursi.
                            </p>
                        </div>
                    @endif

                    {{-- Paket F&B (Opsional) --}}
                    <div class="pt-2">
                        <label for="fnb-package" class="block font-sans text-[11px] font-extrabold uppercase tracking-wider text-[#1B3800] mb-1.5">
                            Paket F&amp;B (Opsional)
                        </label>
                        <select
                            id="fnb-package"
                            x-model="selectedPackageId"
                            @change="persistDraft()"
                            class="w-full px-4 py-2.5 rounded-xl border border-slate-200 bg-white font-body text-xs sm:text-sm text-[#1B3800] focus:outline-none focus:border-[#94DD22] cursor-pointer"
                        >
                            @foreach ($fnbPackages as $pkg)
                                <option value="{{ $pkg['id'] }}">{{ $pkg['label'] }}</option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Tambahan Menu Add-on Berbayar (Opsional) --}}
                    <div class="pt-3 border-t border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div>
                            <p class="font-sans text-xs font-extrabold text-[#1B3800]">
                                Tambahan Menu Add-on Berbayar (Opsional)
                            </p>
                            <p class="font-body text-[11px] text-slate-500 mt-0.5" x-text="addonSummaryLine"></p>
                        </div>

                        <a
                            href="{{ route('kasir.spaces.addon', $space['id']) }}"
                            @click="persistDraft()"
                            wire:navigate
                            class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-[#1B3800] hover:bg-[#274f02] text-white font-sans text-xs font-bold transition-colors shrink-0"
                        >
                            <iconify-icon icon="lucide:shopping-bag" width="14" height="14" class="text-[#94DD22]"></iconify-icon>
                            <span>Ubah / Tambah Add-on</span>
                            <iconify-icon icon="lucide:arrow-right" width="14" height="14"></iconify-icon>
                        </a>
                    </div>
                </div>
            </div>

            {{-- ================= KOLOM KANAN: RINGKASAN PEMBELIAN (STICKY) ================= --}}
            <aside class="lg:col-span-4 lg:sticky lg:top-20 rounded-3xl border border-slate-200 bg-white p-5 sm:p-6 space-y-4 shadow-2xs">
                <h2 class="font-sans text-base sm:text-lg font-extrabold text-[#1B3800]">
                    Ringkasan Pembelian
                </h2>

                <div class="space-y-2.5 font-body text-xs">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-slate-500">Ruangan</span>
                        <span class="font-sans font-bold text-[#1B3800] text-right">{{ $space['name'] }}</span>
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-slate-500">Tanggal Penggunaan</span>
                        <span class="font-sans font-bold text-[#1B3800]" x-text="formattedDate"></span>
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-slate-500">Jam &amp; Durasi</span>
                        <span class="font-sans font-bold text-[#1B3800] text-right" x-text="selectedHours.length ? `${timeRangeText} WIB · ${duration} Jam` : '-'"></span>
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-slate-500">Jumlah Peserta</span>
                        <span class="font-sans font-bold text-[#1B3800]" x-text="`${pax} Pax`"></span>
                    </div>
                    @if ($space['category'] === 'shared')
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-slate-500">Kursi</span>
                            <span class="font-sans font-bold text-[#1B3800]" x-text="`${selectedSeat} (${selectedZone})`"></span>
                        </div>
                    @endif
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-slate-500">Paket F&amp;B</span>
                        <span class="font-sans font-semibold text-[#1B3800]" x-text="selectedPackageName"></span>
                    </div>
                </div>

                {{-- Rincian Biaya --}}
                <div class="pt-3 border-t border-slate-100 space-y-2 font-body text-xs">
                    <div class="flex items-center justify-between">
                        <span class="text-slate-500" x-text="`Sewa Ruang (${duration} Jam)`"></span>
                        <span class="font-sans font-semibold text-[#1B3800]" x-text="formatRupiah(roomTotal)"></span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-slate-500">Paket F&amp;B</span>
                        <span class="font-sans font-semibold text-[#1B3800]" x-text="formatRupiah(packageTotal)"></span>
                    </div>
                    <div x-show="addonTotal > 0" class="flex items-center justify-between">
                        <span class="text-slate-500" x-text="`Menu Add-on (${addonCount} item)`"></span>
                        <span class="font-sans font-semibold text-[#1B3800]" x-text="formatRupiah(addonTotal)"></span>
                    </div>
                </div>

                {{-- Total --}}
                <div class="pt-3 border-t border-slate-100 flex items-center justify-between">
                    <span class="font-sans text-sm font-extrabold text-[#1B3800]">Total</span>
                    <span class="font-sans text-xl font-extrabold text-[#1B3800]" x-text="formatRupiah(grandTotal)"></span>
                </div>

                {{-- Tombol Pesan Sekarang --}}
                <button
                    type="button"
                    @click="openConfirm()"
                    class="w-full py-3 px-5 rounded-full bg-[#1B3800] hover:bg-[#274f02] text-white font-sans text-xs sm:text-sm font-extrabold inline-flex items-center justify-center gap-2 shadow-sm transition-all active:scale-95 cursor-pointer"
                >
                    <span>Pesan Sekarang</span>
                    <iconify-icon icon="lucide:arrow-right" width="15" height="15"></iconify-icon>
                </button>

                <p class="text-center font-body text-[11px] text-slate-400">
                    Slot ditahan 15 menit sebelum dibayar
                </p>
            </aside>
        </div>

        {{-- ================= MODAL KONFIRMASI PEMBAYARAN KASIR ================= --}}
        <template x-teleport="body">
            <div x-cloak x-show="confirmModal" x-transition.opacity @click.self="confirmModal = false" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 backdrop-blur-xs">
                <div x-show="confirmModal" x-transition.scale.95 class="w-full max-w-md rounded-3xl bg-white p-6 shadow-2xl space-y-4">
                    <div class="flex items-center justify-between">
                        <h3 class="font-sans text-base font-extrabold text-[#1B3800]">Konfirmasi Pembayaran Ruangan</h3>
                        <button @click="confirmModal = false" type="button" class="text-slate-400 hover:text-slate-700 cursor-pointer">
                            <iconify-icon icon="lucide:x" width="18" height="18"></iconify-icon>
                        </button>
                    </div>

                    <div class="rounded-2xl bg-[#F4F6EE] p-4 space-y-1.5 text-xs">
                        <div class="flex justify-between">
                            <span class="text-slate-500">Tamu</span>
                            <span class="font-bold text-[#1B3800]" x-text="guestName || 'Tamu Walk-in'"></span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-500">Ruangan</span>
                            <span class="font-bold text-[#1B3800]">{{ $space['name'] }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-500">Jadwal</span>
                            <span class="font-semibold text-[#1B3800] text-right" x-text="`${formattedDate} · ${timeRangeText} WIB (${duration} Jam)`"></span>
                        </div>
                        <div class="flex justify-between pt-2 border-t border-slate-200/80">
                            <span class="font-bold text-[#1B3800]">Total Tagihan</span>
                            <span class="font-sans text-base font-extrabold text-[#1B3800]" x-text="formatRupiah(grandTotal)"></span>
                        </div>
                    </div>

                    <div>
                        <span class="block font-sans text-xs font-bold text-[#1B3800] mb-2">Metode Pembayaran</span>
                        <div class="grid grid-cols-3 gap-2">
                            <template x-for="m in ['QRIS', 'Tunai', 'Kartu']" :key="m">
                                <button
                                    type="button"
                                    @click="paymentMethod = m"
                                    :class="paymentMethod === m ? 'bg-[#D7F59E] border-[#94DD22] text-[#1B3800] font-bold' : 'bg-white border-slate-200 text-slate-600'"
                                    class="py-2 rounded-xl border font-sans text-xs cursor-pointer transition-colors"
                                    x-text="m"
                                ></button>
                            </template>
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-1">
                        <button @click="confirmModal = false" type="button" class="px-4 py-2 rounded-full border border-slate-200 font-sans text-xs font-bold text-[#1B3800] cursor-pointer">
                            Batal
                        </button>
                        <button @click="finishOrder()" type="button" class="px-5 py-2 rounded-full bg-[#94DD22] hover:bg-[#83CA10] font-sans text-xs font-extrabold text-[#1B3800] cursor-pointer">
                            Konfirmasi Lunas
                        </button>
                    </div>
                </div>
            </div>
        </template>

        {{-- Toast Notifikasi --}}
        <div
            x-cloak
            x-show="toast !== ''"
            x-transition
            class="fixed bottom-5 right-5 z-50 px-5 py-3 rounded-2xl bg-[#1B3800] text-white font-sans text-xs font-bold shadow-lg flex items-center gap-2"
        >
            <iconify-icon icon="lucide:check-circle-2" width="16" height="16" class="text-[#94DD22]"></iconify-icon>
            <span x-text="toast"></span>
        </div>
    </div>

    <script>
        function kasirSpaceDetail() {
            const space = @js($space);
            const packages = @js($fnbPackages);
            const storageKey = `kasir_space_draft_${space.id}`;

            const reservedSampleHours = [10, 11, 14];
            const timeSlots = Array.from({ length: 12 }, (_, idx) => {
                const h = 8 + idx;
                return {
                    value: h,
                    label: String(h).padStart(2, '0') + ':00',
                    reserved: reservedSampleHours.includes(h),
                };
            });

            return {
                space,
                packages,
                timeSlots,
                guestName: 'Talita Azaria Cantik',
                guestPhone: '0815-7558-8582',
                guestEmail: 'talitacantik@gmail.com',
                date: '2026-12-03',
                startOpen: false,
                startHour: '',
                endHour: '',
                selectedHours: [],
                pax: 1,
                selectedSeat: 'A1',
                selectedZone: 'Meja Zona A',
                selectedPackageId: '',
                addons: [],
                paymentMethod: 'QRIS',
                confirmModal: false,
                toast: '',
                init() {
                    try {
                        const raw = sessionStorage.getItem(storageKey);
                        if (raw) {
                            const saved = JSON.parse(raw);
                            if (saved.guestName) this.guestName = saved.guestName;
                            if (saved.guestPhone) this.guestPhone = saved.guestPhone;
                            if (saved.guestEmail) this.guestEmail = saved.guestEmail;
                            if (saved.date) this.date = saved.date;
                            if (Array.isArray(saved.selectedHours) && saved.selectedHours.length > 0) {
                                this.selectedHours = saved.selectedHours
                                    .map((h) => Number(h))
                                    .filter((h) => Number.isInteger(h) && h >= 8 && h <= 19)
                                    .sort((a, b) => a - b);
                                if (this.selectedHours.length > 0) {
                                    this.startHour = String(this.selectedHours[0]);
                                    this.endHour = String(this.selectedHours[this.selectedHours.length - 1] + 1);
                                }
                            }
                            if (saved.pax) this.pax = Number(saved.pax) || 1;
                            if (saved.selectedSeat) this.selectedSeat = saved.selectedSeat;
                            if (saved.selectedZone) this.selectedZone = saved.selectedZone;
                            if (saved.selectedPackageId !== undefined) this.selectedPackageId = saved.selectedPackageId;
                            if (Array.isArray(saved.addons)) this.addons = saved.addons;
                        }
                    } catch (e) {}
                },
                selectStartHour(val) {
                    this.startHour = String(val);
                    this.startOpen = false;
                    this.onStartHourChange();
                },
                get availableEndHours() {
                    if (!this.startHour) return [];
                    const start = Number(this.startHour);
                    const availableSet = new Set(this.timeSlots.filter((s) => !s.reserved).map((s) => s.value));
                    const ends = [];
                    for (let step = 0; step < 8; step++) {
                        const h = start + step;
                        if (!availableSet.has(h)) break;
                        ends.push(h + 1);
                    }
                    return ends;
                },
                onStartHourChange() {
                    if (!this.startHour) {
                        this.endHour = '';
                        this.selectedHours = [];
                        this.persistDraft();
                        return;
                    }
                    const start = Number(this.startHour);
                    const ends = this.availableEndHours;
                    const currentEnd = Number(this.endHour);
                    const chosenEnd = ends.includes(currentEnd) ? currentEnd : ends[0];
                    this.endHour = String(chosenEnd);
                    this.selectedHours = Array.from({ length: chosenEnd - start }, (_, i) => start + i);
                    this.persistDraft();
                },
                onEndHourChange() {
                    if (!this.startHour || !this.endHour) {
                        this.selectedHours = [];
                        this.persistDraft();
                        return;
                    }
                    const start = Number(this.startHour);
                    const end = Number(this.endHour);
                    this.selectedHours = end > start ? Array.from({ length: end - start }, (_, i) => start + i) : [];
                    this.persistDraft();
                },
                get duration() {
                    return this.selectedHours.length;
                },
                get startTime() {
                    if (!this.selectedHours.length) return '';
                    const first = Math.min(...this.selectedHours);
                    return String(first).padStart(2, '0') + ':00';
                },
                get timeRangeText() {
                    if (!this.selectedHours.length) return '--:--';
                    const sorted = [...this.selectedHours].sort((a, b) => a - b);
                    const start = String(sorted[0]).padStart(2, '0') + ':00';
                    const end = String(sorted[0] + Number(this.duration || 1)).padStart(2, '0') + ':00';
                    return `${start} - ${end}`;
                },
                persistDraft() {
                    try {
                        sessionStorage.setItem(storageKey, JSON.stringify({
                            guestName: this.guestName,
                            guestPhone: this.guestPhone,
                            guestEmail: this.guestEmail,
                            date: this.date,
                            selectedHours: this.selectedHours,
                            startTime: this.startTime,
                            duration: this.duration,
                            pax: this.pax,
                            selectedSeat: this.selectedSeat,
                            selectedZone: this.selectedZone,
                            selectedPackageId: this.selectedPackageId,
                            addons: this.addons,
                        }));
                    } catch (e) {}
                },
                selectSeat(code, zone) {
                    this.selectedSeat = code;
                    this.selectedZone = zone;
                    this.persistDraft();
                },
                seatButtonClass(code, status) {
                    if (status === 'occupied') return 'bg-[#E4E8DF] text-slate-400 cursor-not-allowed';
                    if (this.selectedSeat === code) return 'bg-[#1B3800] text-white shadow-xs cursor-pointer';
                    return 'bg-[#83CA10] hover:bg-[#94DD22] text-[#1B3800] cursor-pointer';
                },
                get formattedDate() {
                    if (!this.date) return '-';
                    const d = new Date(this.date + 'T00:00:00');
                    if (Number.isNaN(d.getTime())) return this.date;
                    return d.toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });
                },
                get selectedPackage() {
                    return this.packages.find((p) => p.id === this.selectedPackageId) || this.packages[0];
                },
                get selectedPackageName() {
                    return this.selectedPackage.id ? this.selectedPackage.name : 'Tanpa paket';
                },
                get roomTotal() {
                    return (Number(this.space.price) || 0) * (Number(this.duration) || 0);
                },
                get packageTotal() {
                    return Number(this.selectedPackage.price) || 0;
                },
                get addonCount() {
                    return this.addons.reduce((sum, a) => sum + (Number(a.qty) || 0), 0);
                },
                get addonTotal() {
                    return this.addons.reduce((sum, a) => sum + (Number(a.price) || 0) * (Number(a.qty) || 0), 0);
                },
                get addonSummaryLine() {
                    if (this.addonCount === 0) return 'Add-on digabungkan ke satu pembayaran & diantar ke kursimu.';
                    return `${this.addonCount} item add-on dipilih (${this.formatRupiah(this.addonTotal)}) — diantar ke kursimu.`;
                },
                get grandTotal() {
                    return this.roomTotal + this.packageTotal + this.addonTotal;
                },
                formatRupiah(n) {
                    return 'Rp' + new Intl.NumberFormat('id-ID').format(Number(n) || 0);
                },
                openConfirm() {
                    if (this.selectedHours.length === 0) {
                        document.getElementById('booking-start-hour')?.focus();
                        this.toast = 'Silakan pilih jam mulai dan jam selesai terlebih dahulu.';
                        setTimeout(() => { this.toast = ''; }, 3000);
                        return;
                    }
                    this.persistDraft();
                    this.confirmModal = true;
                },
                finishOrder() {
                    this.confirmModal = false;
                    try { sessionStorage.removeItem(storageKey); } catch (e) {}
                    this.addons = [];
                    this.toast = `Transaksi ${this.space.name} (${this.paymentMethod}) berhasil dibayar lunas.`;
                    setTimeout(() => { this.toast = ''; }, 4000);
                },
            };
        }
    </script>
@endsection
