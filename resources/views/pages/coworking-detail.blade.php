@extends('layouts.app')

@php
    // =========================================================================
    // DATA FALLBACK DUMMY PER RUANGAN (Nantinya ditimpa Controller Backend)
    // Setiap ruang punya harga, kapasitas, deskripsi, dan fasilitas berbeda
    // =========================================================================
    $allSpaces = [
        1 => (object) [
            'id' => 1,
            'name' => 'Chill Corner',
            'price' => 40000,
            'unit' => 'jam',
            'pax' => '1–4 Pax',
            'max_participants' => 4,
            'image' => asset('images/chill.jpg'),
            'description' => 'Ruang coworking bergaya lounge dengan sofa empuk, meja santai, dan pencahayaan hangat. Dilengkapi area duduk yang nyaman serta suasana tenang, cocok untuk bekerja, mengerjakan tugas, berdiskusi, maupun bersantai sambil menikmati kopi.',
            'facilities' => [
                ['icon' => 'wifi', 'label' => 'Wifi berkecepatan tinggi'],
                ['icon' => 'plug', 'label' => 'Stop kontak'],
                ['icon' => 'sofa', 'label' => 'Sofa dan tempat duduk yang nyaman'],
                ['icon' => 'tv', 'label' => 'Layar Display'],
                ['icon' => 'ac', 'label' => 'Air conditioning'],
                ['icon' => 'coffee', 'label' => 'Akses menu cafe'],
            ],
        ],
        2 => (object) [
            'id' => 2,
            'name' => 'Shared Spot',
            'price' => 50000,
            'unit' => 'jam',
            'pax' => '1 Pax',
            'max_participants' => 1,
            'image' => asset('images/share.jpg'),
            'description' => 'Area kerja terbuka (hot desking) dengan meja luas dan pencahayaan alami yang terang. Ideal bagi pekerja remote, freelancer, atau mahasiswa yang membutuhkan fokus tinggi dan suasana kerja yang produktif.',
            'facilities' => [
                ['icon' => 'wifi', 'label' => 'Wifi berkecepatan tinggi'],
                ['icon' => 'plug', 'label' => 'Stop kontak tiap meja'],
                ['icon' => 'desk', 'label' => 'Meja & kursi kerja ergonomis'],
                ['icon' => 'lamp', 'label' => 'Lampu meja pribadi'],
                ['icon' => 'ac', 'label' => 'Air conditioning'],
                ['icon' => 'coffee', 'label' => 'Akses menu cafe'],
            ],
        ],
        3 => (object) [
            'id' => 3,
            'name' => 'Private Space',
            'price' => 200000,
            'unit' => 'jam',
            'pax' => '6–10 Pax',
            'max_participants' => 10,
            'image' => asset('images/private.jpg'),
            'description' => 'Ruangan tertutup dan kedap suara yang dirancang khusus untuk rapat tim, presentasi klien, kelas kecil, atau acara privat tanpa terganggu keramaian area kafe.',
            'facilities' => [
                ['icon' => 'wifi', 'label' => 'Wifi dedicated 100 Mbps'],
                ['icon' => 'lock', 'label' => 'Ruang tertutup & kedap suara'],
                ['icon' => 'tv', 'label' => 'Smart TV & HDMI Presentasi'],
                ['icon' => 'board', 'label' => 'Whiteboard & spidol'],
                ['icon' => 'ac', 'label' => 'Air conditioning'],
                ['icon' => 'coffee', 'label' => 'Gratis air mineral & akses cafe'],
            ],
        ],
    ];

    $spaceId = (int) ($id ?? 1);
    $space = $space ?? ($allSpaces[$spaceId] ?? $allSpaces[1]);

    // Contoh dummy slot jam (status 'reserved' tampil abu-abu & disabled)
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

    // Contoh dummy denah Zona A - D (kursi 'booked' tampil abu-abu & disabled)
    $seatZones = $seatZones ?? [
        [
            'title' => 'MEJA ZONA A',
            'desk'  => 'Meja kerja A',
            'top'   => [
                ['code' => 'A1', 'booked' => false],
                ['code' => 'A2', 'booked' => false],
                ['code' => 'A3', 'booked' => false],
            ],
            'bottom' => [
                ['code' => 'A4', 'booked' => false],
                ['code' => 'A5', 'booked' => false],
                ['code' => 'A6', 'booked' => false],
            ],
        ],
        [
            'title' => 'MEJA ZONA B',
            'desk'  => 'Meja kerja B',
            'top'   => [
                ['code' => 'B1', 'booked' => true],
                ['code' => 'B2', 'booked' => true],
                ['code' => 'B3', 'booked' => true],
            ],
            'bottom' => [
                ['code' => 'B4', 'booked' => false],
                ['code' => 'B5', 'booked' => false],
                ['code' => 'B6', 'booked' => false],
            ],
        ],
        [
            'title' => 'MEJA ZONA C',
            'desk'  => 'Meja kerja C',
            'top'   => [
                ['code' => 'C1', 'booked' => true],
                ['code' => 'C2', 'booked' => true],
                ['code' => 'C3', 'booked' => true],
            ],
            'bottom' => [
                ['code' => 'C4', 'booked' => false],
                ['code' => 'C5', 'booked' => false],
                ['code' => 'C6', 'booked' => false],
            ],
        ],
        [
            'title' => 'MEJA ZONA D',
            'desk'  => 'Meja kerja D',
            'top'   => [
                ['code' => 'D1', 'booked' => true],
                ['code' => 'D2', 'booked' => true],
                ['code' => 'D3', 'booked' => true],
            ],
            'bottom' => [
                ['code' => 'D4', 'booked' => true],
                ['code' => 'D5', 'booked' => true],
                ['code' => 'D6', 'booked' => true],
            ],
        ],
    ];

    // Pilihan Paket F&B Opsional
    $fnbPackages = $fnbPackages ?? [
        ['id' => '',  'label' => 'Tanpa paket', 'price' => 0],
        ['id' => 1,   'label' => 'Fresh Focus Combo (+Rp 50.000)', 'price' => 50000],
        ['id' => 2,   'label' => 'Lunch Break Fuel (+Rp 55.000)', 'price' => 55000],
        ['id' => 3,   'label' => 'Butterscotch Sea Salt Latte (+Rp 35.000)', 'price' => 35000],
    ];
@endphp

@section('title', $space->name . ' — Coworking Pangrango Space')

@push('styles')
<style>
    .font-body {
        font-family: "Inter", ui-sans-serif, system-ui, sans-serif;
    }

    @keyframes dropdownIn {
        from { opacity: 0; transform: translateY(-6px) scale(0.98); }
        to { opacity: 1; transform: translateY(0) scale(1); }
    }

    .dropdown-open {
        animation: dropdownIn 0.2s cubic-bezier(0.22, 1, 0.36, 1) forwards;
    }
</style>
@endpush

@section('content')
    <section class="bg-white pt-8 pb-20 sm:pt-10 sm:pb-24">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-10 items-start">

                {{-- ================= KOLOM KIRI: FOTO, DESKRIPSI & FASILITAS ================= --}}
                <div class="lg:col-span-7 animate-fade-up">
                    {{-- Foto Ruangan --}}
                    <div class="rounded-3xl border border-[#C3E69A] bg-white p-2.5 sm:p-3 shadow-xs">
                        <div class="relative overflow-hidden rounded-2xl bg-slate-100 aspect-[4/3] group">
                            <img
                                src="{{ $space->image }}"
                                alt="{{ $space->name }}"
                                class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-700"
                            >
                        </div>
                    </div>

                    {{-- Tentang Ruang Ini --}}
                    <div class="mt-7">
                        <h1 class="font-sans text-2xl sm:text-3xl font-extrabold text-[#1B3800]">
                            Tentang Ruang ini
                        </h1>
                        <p class="mt-3 font-body text-sm sm:text-[15px] text-[#333333] leading-[1.6]">
                            {{ $space->description }}
                        </p>
                    </div>

                    {{-- Fasilitas Ruang (Berbeda per ruangan) --}}
                    <div class="mt-8">
                        <h2 class="font-sans text-xl sm:text-2xl font-extrabold text-[#1B3800]">
                            Fasilitas ruang
                        </h2>

                        <div class="mt-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                            @foreach ($space->facilities as $facility)
                                <div class="rounded-2xl border border-slate-300 bg-white px-4 py-3 flex items-center gap-3 hover:border-[#94DD22] hover:bg-lime-50/40 transition-all duration-200">
                                    <span class="w-8 h-8 rounded-xl bg-[#94DD22]/15 text-[#75b812] flex items-center justify-center shrink-0">
                                        @switch($facility['icon'])
                                            @case('wifi')
                                                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13a10 10 0 0 1 14 0M8.5 16.5a5 5 0 0 1 7 0M12 20h.01M2 9.5a15 15 0 0 1 20 0"/>
                                                </svg>
                                                @break
                                            @case('plug')
                                                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 22v-5m-3-9V2m6 6V2M6 8h12v3a6 6 0 0 1-12 0V8Z"/>
                                                </svg>
                                                @break
                                            @case('sofa')
                                            @case('desk')
                                                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9V6a2 2 0 0 0-2-2H7a2 2 0 0 0-2 2v3m14 0a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2m14 0H5m2 9v2m10-2v2"/>
                                                </svg>
                                                @break
                                            @case('tv')
                                                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                    <rect width="20" height="14" x="2" y="3" rx="2"/>
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M8 21h8m-4-4v4"/>
                                                </svg>
                                                @break
                                            @case('ac')
                                                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                    <rect width="20" height="8" x="2" y="4" rx="2"/>
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 16v3m6-3v4m6-4v3"/>
                                                </svg>
                                                @break
                                            @case('lock')
                                                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                    <rect width="18" height="11" x="3" y="11" rx="2"/>
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M7 11V7a5 5 0 0 1 10 0v4"/>
                                                </svg>
                                                @break
                                            @case('board')
                                                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                    <rect width="18" height="12" x="3" y="4" rx="2"/>
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M7 20l5-4 5 4"/>
                                                </svg>
                                                @break
                                            @case('lamp')
                                                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 18h6m-5 3h4M8 14a5 5 0 1 1 8 0c-.6.6-1 1.4-1 2H9c0-.6-.4-1.4-1-2Z"/>
                                                </svg>
                                                @break
                                            @default
                                                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M17 8h1a4 4 0 1 1 0 8h-1M3 8h14v9a4 4 0 0 1-4 4H7a4 4 0 0 1-4-4Z"/>
                                                </svg>
                                        @endswitch
                                    </span>
                                    <span class="font-body text-xs font-medium text-[#333333] leading-snug">
                                        {{ $facility['label'] }}
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>

                {{-- ================= KOLOM KANAN: FORM BOOKING & DENAH KURSI ================= --}}
                <div class="lg:col-span-5 animate-fade-up">
                    <form
                        id="coworking-booking-form"
                        action="{{ Route::has('booking') ? route('booking') : url('/booking') }}"
                        method="GET"
                        class="rounded-3xl border border-[#1B3800]/35 bg-white p-5 sm:p-6 shadow-sm"
                    >
                        <input type="hidden" name="space_id" value="{{ $space->id }}">
                        <input type="hidden" name="selected_hours" id="input-selected-hours" value="">
                        <input type="hidden" name="selected_seats" id="input-selected-seats" value="">

                        {{-- Header Harga & Kapasitas --}}
                        <div class="flex items-start justify-between gap-3 pb-4 border-b border-slate-200">
                            <div>
                                <span class="block font-body text-[11px] font-semibold text-[#6da813]">
                                    Mulai dari
                                </span>
                                <p class="font-sans text-2xl sm:text-3xl font-extrabold text-[#1B3800] leading-tight">
                                    Rp {{ number_format((int) $space->price, 0, ',', '.') }}
                                    <span class="font-body text-xs font-medium text-slate-600">/{{ $space->unit }}</span>
                                </p>
                            </div>

                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-[#94DD22]/30 text-[#1B3800] text-[11px] font-bold">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/>
                                    <circle cx="9" cy="7" r="4"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/>
                                </svg>
                                {{ $space->pax }}
                            </span>
                        </div>

                        <div class="mt-4 space-y-3.5">
                            {{-- 1. TANGGAL --}}
                            <div>
                                <label for="booking-date" class="block text-[10px] font-bold tracking-wider uppercase text-[#1B3800] mb-1">
                                    TANGGAL
                                </label>
                                <input
                                    id="booking-date"
                                    name="date"
                                    type="date"
                                    value="{{ date('Y-m-d') }}"
                                    min="{{ date('Y-m-d') }}"
                                    class="w-full px-4 py-2 rounded-full border border-slate-400 font-body text-xs text-[#333333] focus:outline-none focus:border-[#94DD22] focus:ring-2 focus:ring-[#94DD22]/25"
                                >
                            </div>

                            {{-- 2. PILIH JAM (CUSTOM DROPDOWN) & DURASI --}}
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                {{-- Pilih Jam --}}
                                <div class="relative" id="time-picker-wrapper">
                                    <label class="block text-[10px] font-bold tracking-wider uppercase text-[#1B3800]">
                                        PILIH JAM
                                    </label>
                                    <span class="block text-[9px] text-red-500 mb-1">
                                        *pilihlah jam dengan berurutan
                                    </span>

                                    <button
                                        id="time-dropdown-btn"
                                        type="button"
                                        aria-expanded="false"
                                        class="w-full px-3.5 py-2 rounded-full border border-[#1B3800]/60 bg-white flex items-center justify-between gap-2 text-xs text-[#1B3800] font-medium hover:border-[#94DD22] transition-colors cursor-pointer"
                                    >
                                        <span class="flex items-center gap-2 truncate">
                                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                <circle cx="12" cy="12" r="9"/>
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 7v5l3 2"/>
                                            </svg>
                                            <span id="time-selected-label">--:-- --</span>
                                        </span>
                                        <svg id="time-chevron" class="w-4 h-4 shrink-0 transition-transform duration-200" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6"/>
                                        </svg>
                                    </button>

                                    {{-- Panel Opsi Jam (Muncul saat tombol Pilih Jam diklik, sesuai desain kedua) --}}
                                    <div
                                        id="time-dropdown-menu"
                                        class="hidden absolute left-0 right-0 mt-1.5 z-30 rounded-xl border border-[#1B3800]/60 bg-white shadow-xl overflow-hidden max-h-60 overflow-y-auto"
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
                                                <label class="time-slot-row flex items-center justify-between px-3.5 py-2 bg-white hover:bg-lime-50 border-b border-slate-200 last:border-b-0 text-xs text-[#1B3800] cursor-pointer transition-colors">
                                                    <span class="font-semibold">{{ $slot['hour'] }}</span>
                                                    <input
                                                        type="checkbox"
                                                        value="{{ $slot['value'] }}"
                                                        data-label="{{ $slot['hour'] }}"
                                                        class="time-slot-checkbox w-3.5 h-3.5 accent-[#1B3800] rounded cursor-pointer"
                                                    >
                                                </label>
                                            @endif
                                        @endforeach
                                    </div>
                                </div>

                                {{-- Durasi --}}
                                <div>
                                    <label for="booking-duration" class="block text-[10px] font-bold tracking-wider uppercase text-[#1B3800] mb-1 sm:mt-[15px]">
                                        DURASI
                                    </label>
                                    <select
                                        id="booking-duration"
                                        name="duration"
                                        class="w-full px-3.5 py-2 rounded-full border border-slate-400 bg-white font-body text-xs text-[#333333] focus:outline-none focus:border-[#94DD22] cursor-pointer"
                                    >
                                        @for ($d = 1; $d <= 6; $d++)
                                            <option value="{{ $d }}">{{ $d }} Jam</option>
                                        @endfor
                                    </select>
                                </div>
                            </div>

                            {{-- Pesan Peringatan Jika Pilih Jam Tidak Berurutan --}}
                            <p id="time-warning" class="hidden text-[11px] font-medium text-red-600">
                                Harap pilih jam secara berurutan (misal 11.00 dan 12.00).
                            </p>

                            {{-- 3. JUMLAH PESERTA --}}
                            <div>
                                <label for="booking-participants" class="block text-[10px] font-bold tracking-wider uppercase text-[#1B3800] mb-1">
                                    JUMLAH PESERTA
                                </label>
                                <input
                                    id="booking-participants"
                                    name="participants"
                                    type="number"
                                    min="1"
                                    max="{{ $space->max_participants }}"
                                    value="1"
                                    class="w-full px-4 py-2 rounded-full border border-slate-400 font-body text-xs text-[#333333] focus:outline-none focus:border-[#94DD22]"
                                >
                            </div>

                            {{-- 4. PILIH TEMPAT DUDUK & DENAH ZONA A - D --}}
                            <div>
                                <label class="block text-[10px] font-bold tracking-wider uppercase text-[#1B3800]">
                                    PILIH TEMPAT DUDUK
                                </label>
                                <span class="block text-[9px] text-red-500 mb-1">
                                    *silahkan pilih tempat duduk yang tersedia
                                </span>

                                {{-- Kotak Preview Kursi yang Dipilih --}}
                                <input
                                    id="seat-display"
                                    type="text"
                                    readonly
                                    placeholder="Klik kursi hijau pada denah..."
                                    class="w-full px-4 py-2 rounded-full border border-slate-400 bg-slate-50 font-body text-xs font-semibold text-[#1B3800] focus:outline-none"
                                >

                                {{-- Legenda Denah --}}
                                <div class="mt-2.5 flex flex-wrap items-center justify-between gap-2 text-[9px] sm:text-[10px] text-slate-600">
                                    <span class="inline-flex items-center gap-1">
                                        <span class="w-2.5 h-2.5 rounded-full bg-[#94DD22] inline-block"></span>
                                        Tersedia (Hijau Muda)
                                    </span>
                                    <span class="inline-flex items-center gap-1">
                                        <span class="w-2.5 h-2.5 rounded-full bg-[#1B3800] inline-block"></span>
                                        Dipilih (Hijau Tua)
                                    </span>
                                    <span class="inline-flex items-center gap-1">
                                        <span class="w-2.5 h-2.5 rounded-full bg-slate-300 inline-block"></span>
                                        Terisi (Abu-abu)
                                    </span>
                                </div>

                                {{-- Denah 4 Zona (Meja Zona A, B, C, D) --}}
                                <div class="mt-2.5 grid grid-cols-2 gap-2.5">
                                    @foreach ($seatZones as $zone)
                                        <div class="rounded-2xl border border-slate-300 bg-white p-2.5 text-center">
                                            <p class="text-[9px] font-extrabold tracking-wider uppercase text-[#1B3800]">
                                                {{ $zone['title'] }}
                                            </p>

                                            {{-- Kursi Baris Atas --}}
                                            <div class="mt-1.5 grid grid-cols-3 gap-1">
                                                @foreach ($zone['top'] as $seat)
                                                    @if ($seat['booked'])
                                                        <button
                                                            type="button"
                                                            disabled
                                                            class="py-1 rounded-md bg-slate-200 text-slate-400 text-[9px] font-bold cursor-not-allowed"
                                                        >
                                                            {{ $seat['code'] }}
                                                        </button>
                                                    @else
                                                        <button
                                                            type="button"
                                                            data-seat="{{ $seat['code'] }}"
                                                            class="seat-btn py-1 rounded-md bg-[#94DD22] hover:bg-[#83CA10] text-[#1B3800] text-[9px] font-bold transition-all cursor-pointer active:scale-95"
                                                        >
                                                            {{ $seat['code'] }}
                                                        </button>
                                                    @endif
                                                @endforeach
                                            </div>

                                            {{-- Label Meja Kerja --}}
                                            <div class="my-1.5 py-0.5 rounded bg-lime-100/70 text-[8px] font-semibold text-[#1B3800]">
                                                {{ $zone['desk'] }}
                                            </div>

                                            {{-- Kursi Baris Bawah --}}
                                            <div class="grid grid-cols-3 gap-1">
                                                @foreach ($zone['bottom'] as $seat)
                                                    @if ($seat['booked'])
                                                        <button
                                                            type="button"
                                                            disabled
                                                            class="py-1 rounded-md bg-slate-200 text-slate-400 text-[9px] font-bold cursor-not-allowed"
                                                        >
                                                            {{ $seat['code'] }}
                                                        </button>
                                                    @else
                                                        <button
                                                            type="button"
                                                            data-seat="{{ $seat['code'] }}"
                                                            class="seat-btn py-1 rounded-md bg-[#94DD22] hover:bg-[#83CA10] text-[#1B3800] text-[9px] font-bold transition-all cursor-pointer active:scale-95"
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

                            {{-- 5. PAKET F&B (OPSIONAL) --}}
                            <div>
                                <label for="booking-fnb" class="block text-[10px] font-bold tracking-wider uppercase text-[#1B3800] mb-1">
                                    PAKET F&amp;B (OPSIONAL)
                                </label>
                                <select
                                    id="booking-fnb"
                                    name="fnb_package"
                                    class="w-full px-4 py-2 rounded-full border border-slate-400 bg-white font-body text-xs text-[#333333] focus:outline-none focus:border-[#94DD22] cursor-pointer"
                                >
                                    @foreach ($fnbPackages as $pkg)
                                        <option value="{{ $pkg['id'] }}" data-price="{{ $pkg['price'] }}">
                                            {{ $pkg['label'] }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        {{-- Ringkasan Biaya --}}
                        <div class="mt-4 pt-3 border-t border-slate-200 space-y-1.5 text-xs">
                            <div class="flex items-center justify-between text-slate-600">
                                <span id="summary-room-label">Sewa Ruang (1 Jam)</span>
                                <span id="summary-room-price" class="font-semibold text-[#1B3800]">
                                    Rp {{ number_format((int) $space->price, 0, ',', '.') }}
                                </span>
                            </div>

                            <div id="summary-fnb-row" class="hidden items-center justify-between text-slate-600">
                                <span>Paket F&amp;B</span>
                                <span id="summary-fnb-price" class="font-semibold text-[#1B3800]">Rp 0</span>
                            </div>

                            <div class="pt-2 border-t border-slate-200 flex items-center justify-between">
                                <span class="font-sans text-sm font-extrabold text-[#1B3800]">Total</span>
                                <span id="summary-total-price" class="font-sans text-lg font-extrabold text-[#1B3800]">
                                    Rp {{ number_format((int) $space->price, 0, ',', '.') }}
                                </span>
                            </div>
                        </div>

                        {{-- Tombol Pesan Sekarang --}}
                        <button
                            type="submit"
                            class="mt-4 w-full py-3 px-6 rounded-full bg-[#1B3800] hover:bg-[#274f02] text-white font-sans font-bold text-xs sm:text-sm flex items-center justify-center gap-2 shadow-md transition-all duration-200 hover:scale-[1.01] active:scale-95 cursor-pointer"
                        >
                            <span>Pesan Sekarang</span>
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-7-7 7 7-7 7"/>
                            </svg>
                        </button>

                        <p class="mt-2.5 text-center font-body text-[10px] text-slate-500">
                            Slot ditahan 15 menit sebelum dibayar
                        </p>
                    </form>
                </div>

            </div>
        </div>
    </section>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const basePricePerHour = @json((int) $space->price);

        // Elemen Pilih Jam (Dropdown Custom)
        const timeWrapper = document.getElementById('time-picker-wrapper');
        const timeBtn = document.getElementById('time-dropdown-btn');
        const timeMenu = document.getElementById('time-dropdown-menu');
        const timeChevron = document.getElementById('time-chevron');
        const timeLabel = document.getElementById('time-selected-label');
        const timeCheckboxes = Array.from(document.querySelectorAll('.time-slot-checkbox'));
        const timeWarning = document.getElementById('time-warning');
        const inputSelectedHours = document.getElementById('input-selected-hours');

        // Elemen Durasi, F&B, Ringkasan Total
        const durationSelect = document.getElementById('booking-duration');
        const fnbSelect = document.getElementById('booking-fnb');
        const roomLabelEl = document.getElementById('summary-room-label');
        const roomPriceEl = document.getElementById('summary-room-price');
        const fnbRowEl = document.getElementById('summary-fnb-row');
        const fnbPriceEl = document.getElementById('summary-fnb-price');
        const totalPriceEl = document.getElementById('summary-total-price');

        // Elemen Denah Kursi
        const seatBtns = document.querySelectorAll('.seat-btn');
        const seatDisplay = document.getElementById('seat-display');
        const inputSelectedSeats = document.getElementById('input-selected-seats');
        const selectedSeats = new Set();

        const formatRupiah = (angka) =>
            'Rp ' + new Intl.NumberFormat('id-ID').format(Number(angka) || 0);

        const formatHour = (hourInt) =>
            String(hourInt).padStart(2, '0') + '.00';

        // 1. Toggle Dropdown Pilih Jam
        const toggleTimeDropdown = (forceClose = false) => {
            if (!timeMenu || !timeBtn) return;
            const willOpen = forceClose ? false : timeMenu.classList.contains('hidden');

            timeMenu.classList.toggle('hidden', !willOpen);
            timeMenu.classList.toggle('dropdown-open', willOpen);
            timeBtn.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
            timeChevron?.classList.toggle('rotate-180', willOpen);
        };

        timeBtn?.addEventListener('click', (e) => {
            e.stopPropagation();
            toggleTimeDropdown();
        });

        document.addEventListener('click', (e) => {
            if (timeWrapper && !timeWrapper.contains(e.target)) {
                toggleTimeDropdown(true);
            }
        });

        // 2. Hitung Total Biaya Sewa Ruang + F&B
        const updateSummary = () => {
            const duration = Number(durationSelect?.value || 1);
            const selectedOption = fnbSelect?.options[fnbSelect.selectedIndex];
            const fnbPrice = Number(selectedOption?.dataset.price || 0);

            const roomSubtotal = basePricePerHour * duration;
            const grandTotal = roomSubtotal + fnbPrice;

            if (roomLabelEl) roomLabelEl.textContent = `Sewa Ruang (${duration} Jam)`;
            if (roomPriceEl) roomPriceEl.textContent = formatRupiah(roomSubtotal);

            if (fnbRowEl && fnbPriceEl) {
                if (fnbPrice > 0) {
                    fnbRowEl.classList.remove('hidden');
                    fnbRowEl.classList.add('flex');
                    fnbPriceEl.textContent = formatRupiah(fnbPrice);
                } else {
                    fnbRowEl.classList.add('hidden');
                    fnbRowEl.classList.remove('flex');
                }
            }

            if (totalPriceEl) totalPriceEl.textContent = formatRupiah(grandTotal);
        };

        // 3. Validasi & Sinkronisasi Slot Jam Berurutan
        timeCheckboxes.forEach((cb) => {
            cb.addEventListener('change', () => {
                const checkedValues = timeCheckboxes
                    .filter((item) => item.checked)
                    .map((item) => Number(item.value))
                    .sort((a, b) => a - b);

                if (checkedValues.length === 0) {
                    timeWarning?.classList.add('hidden');
                    if (timeLabel) timeLabel.textContent = '--:-- --';
                    if (inputSelectedHours) inputSelectedHours.value = '';
                    updateSummary();
                    return;
                }

                // Cek apakah jam yang dicentang berurutan (selisih masing-masing 1 jam)
                let isConsecutive = true;
                for (let i = 1; i < checkedValues.length; i++) {
                    if (checkedValues[i] - checkedValues[i - 1] !== 1) {
                        isConsecutive = false;
                        break;
                    }
                }

                if (!isConsecutive) {
                    cb.checked = false;
                    timeWarning?.classList.remove('hidden');
                    return;
                }

                timeWarning?.classList.add('hidden');
                const startHour = checkedValues[0];
                const endHour = checkedValues[checkedValues.length - 1] + 1;
                const duration = checkedValues.length;

                if (timeLabel) {
                    timeLabel.textContent = `${formatHour(startHour)} - ${formatHour(endHour)}`;
                }
                if (inputSelectedHours) {
                    inputSelectedHours.value = checkedValues.join(',');
                }
                if (durationSelect && duration <= 6) {
                    durationSelect.value = String(duration);
                }

                updateSummary();
            });
        });

        durationSelect?.addEventListener('change', updateSummary);
        fnbSelect?.addEventListener('change', updateSummary);

        // 4. Interaksi Klik Kursi pada Denah Zona A - D
        seatBtns.forEach((btn) => {
            btn.addEventListener('click', () => {
                const seatCode = btn.dataset.seat;
                if (!seatCode) return;

                if (selectedSeats.has(seatCode)) {
                    selectedSeats.delete(seatCode);
                    btn.classList.remove('bg-[#1B3800]', 'text-white', 'ring-2', 'ring-[#94DD22]');
                    btn.classList.add('bg-[#94DD22]', 'text-[#1B3800]');
                } else {
                    selectedSeats.add(seatCode);
                    btn.classList.remove('bg-[#94DD22]', 'text-[#1B3800]');
                    btn.classList.add('bg-[#1B3800]', 'text-white', 'ring-2', 'ring-[#94DD22]');
                }

                const seatList = Array.from(selectedSeats).sort().join(', ');
                if (seatDisplay) seatDisplay.value = seatList;
                if (inputSelectedSeats) inputSelectedSeats.value = seatList;
            });
        });

        updateSummary();
    });
</script>
@endpush