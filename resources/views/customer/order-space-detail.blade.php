@extends('layouts.customer')

@php
    $isShared = ($space->jenis_ruangan ?? 'shared') === 'shared';
    $availability = $availability ?? [
        'date' => date('Y-m-d'),
        'min_date' => date('Y-m-d'),
        'max_date' => date('Y-m-d', strtotime('+30 days')),
        'is_open' => true,
        'time_slots' => $timeSlots ?? [],
        'seat_zones' => $space->zones ?? [],
    ];
    $defaultHour = $defaultHour ?? 11;
    $availablePoints = $availablePoints ?? 0;
    $minRedeemPoints = (int) ($aturanPoin?->minimal_tukar_poin ?? 10);
    $pointValueRp = (int) ($aturanPoin?->nilai_rupiah_per_poin ?? 100);
    $maxPointPct = (int) ($aturanPoin?->maksimal_persen_potong ?? 30);
    $persenPajak = $persenPajak ?? 0;
    $bonusOptions = $space->bonus_options ?? [];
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
                Lengkapi tanggal, jam, durasi (1–8 jam), jumlah peserta, {{ $isShared ? 'pilihan kursi pada denah zona,' : '' }} dan paket F&amp;B opsional.
            </p>
        </div>

        @if (session('success'))
            <div class="p-3.5 rounded-2xl border border-[#C3E69A] bg-lime-50 text-xs sm:text-sm font-body text-[#1B3800] flex items-center gap-2.5">
                <iconify-icon icon="lucide:check-circle-2" width="18" height="18" class="shrink-0 text-[#5b8e09]"></iconify-icon>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @if (!empty($activeHold))
            <div class="rounded-2xl border border-amber-300 bg-amber-50/90 px-5 py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="space-y-1">
                    <p class="font-sans text-xs sm:text-sm font-extrabold text-amber-950">
                        Hold Aktif: {{ $activeHold->kode_transaksi }} ({{ $activeHold->ruangan?->nama_ruangan }})
                    </p>
                    <p class="font-body text-xs text-amber-900">
                        Total <strong>Rp{{ number_format((int) $activeHold->total_bayar, 0, ',', '.') }}</strong>
                        &middot; Batas bayar s/d <strong>{{ $activeHold->batas_waktu_bayar?->copy()->timezone('Asia/Jakarta')->format('H:i') }} WIB</strong>.
                        Batalkan hold ini terlebih dahulu jika ingin membuat pesanan baru.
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
                        wire:navigate
                        class="inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-full border border-slate-300 bg-white hover:bg-slate-50 text-xs font-semibold text-[#1B3800] transition-colors shrink-0"
                    >
                        <span>&larr; Ganti Ruangan</span>
                    </a>
                </div>

                {{-- Card Utama Form Booking --}}
                <div class="rounded-3xl border border-slate-200 bg-white p-5 sm:p-6 shadow-xs space-y-5">

                    {{-- Header Harga Bertingkat & Badge Pax --}}
                    <div class="flex items-start justify-between gap-3 pb-4 border-b border-slate-200">
                        <div>
                            <span class="block font-body text-[11px] font-semibold text-[#6da813]">
                                Mulai dari
                            </span>
                            <p class="font-sans text-2xl sm:text-3xl font-extrabold text-[#1B3800]">
                                Rp{{ number_format((int) $space->price, 0, ',', '.') }}
                                <span class="font-body text-xs font-medium text-slate-500">/{{ $isShared ? 'kursi/jam' : 'jam' }}</span>
                            </p>
                            @if (!empty($space->rates['sesi_4_jam']) || !empty($space->rates['seharian_8_jam']))
                                <div class="mt-1.5 flex flex-wrap gap-2 text-[11px] font-body text-[#1B3800]">
                                    @if (!empty($space->rates['sesi_4_jam']))
                                        <span class="px-2.5 py-0.5 rounded-full bg-[#F4F6EE] border border-[#C3E69A] font-semibold">
                                            Sesi 4 Jam: Rp{{ number_format((int) $space->rates['sesi_4_jam'], 0, ',', '.') }}
                                        </span>
                                    @endif
                                    @if (!empty($space->rates['seharian_8_jam']))
                                        <span class="px-2.5 py-0.5 rounded-full bg-[#F4F6EE] border border-[#C3E69A] font-semibold">
                                            Seharian 8 Jam: Rp{{ number_format((int) $space->rates['seharian_8_jam'], 0, ',', '.') }}
                                        </span>
                                    @endif
                                </div>
                            @endif
                            <p class="mt-1.5 font-body text-[11px] text-slate-500">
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
                            TANGGAL (WIB &middot; Maks H+30)
                        </label>
                        <input
                            id="booking-date"
                            x-model="date"
                            @change="refreshAvailability()"
                            type="date"
                            min="{{ $availability['min_date'] }}"
                            max="{{ $availability['max_date'] }}"
                            class="w-full px-4 py-2.5 rounded-full border border-slate-300 font-body text-xs sm:text-sm text-[#333333] focus:outline-none focus:border-[#94DD22] focus:ring-2 focus:ring-[#94DD22]/25"
                        >
                    </div>

                    {{-- 2. PILIH JAM (CUSTOM DROPDOWN REAL-TIME) & DURASI (1-8 JAM) --}}
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="relative" @click.outside="timeOpen = false">
                            <label class="block text-[11px] font-bold tracking-wider uppercase text-[#1B3800] mb-1.5">
                                PILIH JAM MULAI / RENTANG
                            </label>

                            <button
                                @click="timeOpen = !timeOpen"
                                :aria-expanded="timeOpen"
                                type="button"
                                class="w-full px-4 py-2.5 rounded-full border border-slate-300 bg-white flex items-center justify-between gap-2 text-xs sm:text-sm text-[#1B3800] font-medium hover:border-[#94DD22] transition-colors cursor-pointer"
                            >
                                <span class="flex items-center gap-2 truncate">
                                    <iconify-icon icon="lucide:clock" width="16" height="16" class="shrink-0 text-slate-500"></iconify-icon>
                                    <span x-text="selectedHours.length ? `${timeRangeText} WIB` : 'Pilih jam tersedia'"></span>
                                </span>
                                <iconify-icon icon="lucide:chevron-down" width="16" height="16" :class="timeOpen && 'rotate-180'" class="shrink-0 text-slate-500 transition-transform duration-200"></iconify-icon>
                            </button>

                            <span class="block mt-1 text-[10px] text-slate-500">
                                *Pilih 1–8 jam secara berurutan (slot terisi otomatis dinonaktifkan)
                            </span>

                            {{-- Panel Dropdown Jam (Dinamis dari Server) --}}
                            <div
                                x-cloak
                                x-show="timeOpen"
                                x-transition
                                class="absolute left-0 right-0 top-[68px] z-30 rounded-xl border border-[#1B3800]/60 bg-white shadow-xl overflow-hidden max-h-60 overflow-y-auto"
                            >
                                <template x-for="slot in timeSlots" :key="slot.value">
                                    <div>
                                        <template x-if="slot.reserved">
                                            <div class="flex items-center justify-between px-3.5 py-2 bg-[#E2E8F0] border-b border-slate-300 text-xs text-slate-500 cursor-not-allowed select-none">
                                                <span class="font-medium" x-text="slot.hour"></span>
                                                <span class="flex items-center gap-2 text-[10px] font-medium" x-text="slotReasonLabel(slot.reason)"></span>
                                            </div>
                                        </template>
                                        <template x-if="!slot.reserved">
                                            <label class="flex items-center justify-between px-3.5 py-2 bg-white hover:bg-lime-50 border-b border-slate-200 text-xs text-[#1B3800] cursor-pointer transition-colors">
                                                <span class="font-semibold" x-text="slot.hour"></span>
                                                <input
                                                    type="checkbox"
                                                    :checked="selectedHours.includes(slot.value)"
                                                    @change="toggleHour(slot.value, $event.target)"
                                                    class="w-3.5 h-3.5 accent-[#1B3800] rounded cursor-pointer"
                                                >
                                            </label>
                                        </template>
                                    </div>
                                </template>
                            </div>
                        </div>

                        <div>
                            <label for="booking-duration" class="block text-[11px] font-bold tracking-wider uppercase text-[#1B3800] mb-1.5">
                                DURASI (1–8 JAM)
                            </label>
                            <select
                                id="booking-duration"
                                x-model.number="duration"
                                @change="onDurationChanged()"
                                class="w-full px-4 py-2.5 rounded-full border border-slate-300 bg-white font-body text-xs sm:text-sm text-[#333333] focus:outline-none focus:border-[#94DD22] cursor-pointer"
                            >
                                @for ($d = 1; $d <= 8; $d++)
                                    <option value="{{ $d }}">
                                        {{ $d }} Jam{{ $d === 4 && !empty($space->rates['sesi_4_jam']) ? ' — Paket Sesi 4 Jam (Hemat)' : ($d === 8 && !empty($space->rates['seharian_8_jam']) ? ' — Paket Seharian 8 Jam (Hemat)' : '') }}
                                    </option>
                                @endfor
                            </select>
                        </div>
                    </div>

                    <p x-cloak x-show="timeWarning" x-text="timeWarning" class="text-xs font-medium text-red-600"></p>
                    <p x-cloak x-show="loadingAvailability" class="text-xs font-medium text-[#5b8e09]">
                        Memeriksa ketersediaan slot &amp; kursi terbaru...
                    </p>

                    {{-- 3. JUMLAH PESERTA --}}
                    <div>
                        <label for="booking-participants" class="block text-[11px] font-bold tracking-wider uppercase text-[#1B3800] mb-1.5">
                            JUMLAH PESERTA {{ $isShared ? '(Mengikuti Jumlah Kursi Dipilih)' : "(Maks {$space->max_participants} Orang)" }}
                        </label>
                        <input
                            id="booking-participants"
                            x-model.number="participants"
                            type="number"
                            min="1"
                            max="{{ $space->max_participants }}"
                            @if ($isShared) readonly @endif
                            class="w-full px-4 py-2.5 rounded-full border border-slate-300 font-body text-xs sm:text-sm text-[#333333] {{ $isShared ? 'bg-[#F4F6EE]/70 cursor-not-allowed' : '' }} focus:outline-none focus:border-[#94DD22]"
                        >
                    </div>

                    {{-- 4. DENAH KURSI (SHARED) ATAU INFO RUANG PENUH (PRIVATE) --}}
                    @if ($isShared)
                        <div>
                            <label class="block text-[11px] font-bold tracking-wider uppercase text-[#1B3800]">
                                PILIH TEMPAT DUDUK (DENAH REAL-TIME)
                            </label>
                            <span class="block text-[10px] text-slate-500 mt-0.5 mb-2">
                                *Klik kursi hijau muda untuk memilih (1 kursi = 1 peserta, harga dikalikan jumlah kursi)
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
                                    Terpesan / Nonaktif (Abu-abu)
                                </span>
                            </div>

                            {{-- Grid Zona Tempat Duduk Dinamis --}}
                            <div class="mt-3 grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <template x-for="zone in seatZones" :key="zone.title">
                                    <div class="rounded-2xl border border-slate-200 bg-white p-3.5 text-center">
                                        <p class="text-[10px] font-extrabold tracking-wider uppercase text-[#1B3800]" x-text="zone.title"></p>

                                        {{-- Baris Atas --}}
                                        <div class="mt-2.5 grid grid-cols-2 gap-2">
                                            <template x-for="seat in zone.top" :key="seat.id">
                                                <button
                                                    type="button"
                                                    :disabled="seat.booked"
                                                    @click="toggleSeat(seat, zone.title)"
                                                    :class="seat.booked
                                                        ? 'bg-slate-200 text-slate-400 cursor-not-allowed'
                                                        : (selectedSeatIds.includes(seat.id)
                                                            ? 'bg-[#1B3800] text-white cursor-pointer'
                                                            : 'bg-[#94DD22] hover:bg-[#83CA10] text-[#1B3800] cursor-pointer')"
                                                    class="py-1.5 rounded-full text-[11px] font-bold transition-all active:scale-95"
                                                    x-text="seat.code"
                                                ></button>
                                            </template>
                                        </div>

                                        {{-- Label Meja --}}
                                        <div class="my-2 py-1.5 rounded-full bg-[#F4F6EE] text-[10px] font-medium text-slate-600" x-text="zone.desk"></div>

                                        {{-- Baris Bawah --}}
                                        <div class="grid grid-cols-2 gap-2">
                                            <template x-for="seat in zone.bottom" :key="seat.id">
                                                <button
                                                    type="button"
                                                    :disabled="seat.booked"
                                                    @click="toggleSeat(seat, zone.title)"
                                                    :class="seat.booked
                                                        ? 'bg-slate-200 text-slate-400 cursor-not-allowed'
                                                        : (selectedSeatIds.includes(seat.id)
                                                            ? 'bg-[#1B3800] text-white cursor-pointer'
                                                            : 'bg-[#94DD22] hover:bg-[#83CA10] text-[#1B3800] cursor-pointer')"
                                                    class="py-1.5 rounded-full text-[11px] font-bold transition-all active:scale-95"
                                                    x-text="seat.code"
                                                ></button>
                                            </template>
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </div>
                    @else
                        <div class="rounded-2xl border border-[#C3E69A] bg-[#F4F6EE]/70 p-4 space-y-2">
                            <div class="flex items-center gap-2 text-xs font-extrabold text-[#1B3800]">
                                <iconify-icon icon="lucide:lock" width="16" height="16"></iconify-icon>
                                <span>Mode Ruang Private (Sewa 1 Ruangan Penuh)</span>
                            </div>
                            <p class="font-body text-xs text-slate-600 leading-relaxed">
                                Ruangan ini disewa penuh untuk tim Anda hingga <strong>{{ $space->max_participants }} orang</strong> (tanpa pilih kursi per orang, harga berlaku per ruangan).
                            </p>
                            <div class="flex flex-wrap gap-1.5 pt-1">
                                @foreach ($space->facilities as $fas)
                                    <span class="px-2.5 py-1 rounded-full bg-white border border-slate-200 text-[11px] font-medium text-[#1B3800]">
                                        {{ $fas }}
                                    </span>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    {{-- 5. PAKET F&B & BONUS RUANGAN --}}
                    <div class="space-y-3 pt-1">
                        <div>
                            <label for="booking-fnb" class="block text-[11px] font-bold tracking-wider uppercase text-[#1B3800] mb-1.5">
                                PAKET F&amp;B COMBO (OPSIONAL)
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

                        @if (count($bonusOptions) > 0)
                            <div>
                                <label for="bonus-drink" class="block text-[11px] font-bold tracking-wider uppercase text-[#1B3800] mb-1.5">
                                    BONUS MINUMAN BAWAAN RUANGAN (GRATIS Rp0)
                                </label>
                                <select
                                    id="bonus-drink"
                                    x-model="bonusId"
                                    class="w-full px-4 py-2.5 rounded-full border border-[#C3E69A] bg-[#F4F6EE]/70 font-body text-xs sm:text-sm text-[#1B3800] font-medium focus:outline-none focus:border-[#94DD22] cursor-pointer"
                                >
                                    @foreach ($bonusOptions as $bonus)
                                        <option value="{{ $bonus['id'] }}">{{ $bonus['label'] }}</option>
                                    @endforeach
                                </select>
                            </div>
                        @endif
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

                    {{-- 7. TUKAR POIN LOYALITAS --}}
                    @if ($availablePoints >= $minRedeemPoints)
                        <div class="pt-4 border-t border-slate-200 space-y-2.5">
                            <div class="flex items-center justify-between gap-2">
                                <div>
                                    <p class="font-sans text-xs sm:text-sm font-bold text-[#1B3800]">
                                        Tukar Poin Loyalitas (Opsional)
                                    </p>
                                    <p class="font-body text-[11px] text-slate-500">
                                        Saldo tersedia: <strong class="text-[#1B3800]">{{ $availablePoints }} poin</strong>
                                        (1 poin = Rp{{ number_format($pointValueRp, 0, ',', '.') }}, min {{ $minRedeemPoints }} poin, maks potongan {{ $maxPointPct }}% subtotal)
                                    </p>
                                </div>
                                <button
                                    type="button"
                                    @click="useMaxPoints()"
                                    class="px-3 py-1.5 rounded-full bg-[#F4F6EE] hover:bg-[#94DD22]/40 border border-[#C3E69A] text-[11px] font-bold text-[#1B3800] cursor-pointer shrink-0"
                                >
                                    Pakai Maksimal
                                </button>
                            </div>

                            <input
                                x-model.number="pointsToUse"
                                type="number"
                                min="0"
                                :max="maxAllowedPoints"
                                placeholder="0 (tidak menukar poin)"
                                class="w-full px-4 py-2 rounded-full border border-slate-300 font-body text-xs sm:text-sm text-[#333333] focus:outline-none focus:border-[#94DD22]"
                            >
                        </div>
                    @endif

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
                            <span x-text="`${timeRangeText} WIB · ${duration} Jam`" class="font-bold text-[#1B3800] text-right"></span>
                        </div>
                        <div class="flex items-start justify-between gap-3">
                            <span class="text-slate-500">Jumlah Peserta</span>
                            <span x-text="`${effectiveParticipants} Pax`" class="font-bold text-[#1B3800] text-right"></span>
                        </div>
                        <div class="flex items-start justify-between gap-3">
                            <span class="text-slate-500">Kursi / Mode</span>
                            <span x-text="seatSummaryLabel" class="font-bold text-[#1B3800] text-right"></span>
                        </div>
                        @if (count($bonusOptions) > 0)
                            <div class="flex items-start justify-between gap-3">
                                <span class="text-slate-500">Bonus Ruangan</span>
                                <span x-text="selectedBonusLabel" class="font-bold text-[#1B3800] text-right"></span>
                            </div>
                        @endif
                        <div class="flex items-start justify-between gap-3">
                            <span class="text-slate-500">Paket F&amp;B / Add-on</span>
                            <span x-text="fnbSummaryName" class="font-bold text-[#1B3800] text-right"></span>
                        </div>
                    </div>

                    <div class="pt-3 border-t border-slate-200 space-y-2 font-body text-xs">
                        <div class="flex items-center justify-between text-slate-600">
                            <span x-text="roomRateLabel"></span>
                            <span x-text="formatRupiah(roomSubtotal)" class="font-bold text-[#1B3800]"></span>
                        </div>
                        <div class="flex items-center justify-between text-slate-600">
                            <span>Paket F&amp;B &amp; Add-on</span>
                            <span x-text="formatRupiah(fnbAndAddonTotal)" class="font-bold text-[#1B3800]"></span>
                        </div>
                        <div x-cloak x-show="pointDiscount > 0" class="flex items-center justify-between text-[#5b8e09]">
                            <span x-text="`Diskon Poin (${appliedPoints} poin)`"></span>
                            <span x-text="`- ${formatRupiah(pointDiscount)}`" class="font-bold"></span>
                        </div>
                        @if ($persenPajak > 0)
                            <div class="flex items-center justify-between text-slate-600">
                                <span>Pajak ({{ $persenPajak }}%)</span>
                                <span x-text="formatRupiah(taxAmount)" class="font-bold text-[#1B3800]"></span>
                            </div>
                        @endif
                    </div>

                    <div class="pt-3 border-t border-slate-200 flex items-center justify-between">
                        <span class="font-sans text-sm font-extrabold text-[#1B3800]">Total</span>
                        <span x-text="formatRupiah(grandTotal)" class="font-sans text-2xl font-extrabold text-[#1B3800]"></span>
                    </div>

                    {{-- Persetujuan S&K --}}
                    <label class="flex items-start gap-2.5 text-[11px] font-body text-slate-600 cursor-pointer select-none">
                        <input
                            type="checkbox"
                            x-model="agreeSnk"
                            class="mt-0.5 rounded border-slate-300 text-[#1B3800] focus:ring-[#94DD22]"
                        >
                        <span>
                            Saya menyetujui <strong>Syarat &amp; Ketentuan</strong> booking (hold 15 menit, reschedule maks 2× H-1, refund H-1 potongan admin 10%).
                        </span>
                    </label>

                    {{-- Pesan Error Validasi / Konflik 409 --}}
                    <div
                        x-cloak
                        x-show="submitError"
                        class="p-3 rounded-xl border border-red-200 bg-red-50 text-xs font-body text-red-700"
                        x-text="submitError"
                    ></div>

                    <button
                        @click="submitBooking()"
                        :disabled="submitting"
                        type="button"
                        class="w-full py-3 px-6 rounded-full bg-[#1B3800] hover:bg-[#274f02] disabled:opacity-60 text-white font-sans font-bold text-xs sm:text-sm inline-flex items-center justify-center gap-2 shadow-sm transition-all cursor-pointer active:scale-95"
                    >
                        <span x-show="!submitting">Pesan Sekarang</span>
                        <span x-cloak x-show="submitting">Memproses Pesanan...</span>
                        <iconify-icon x-show="!submitting" icon="lucide:arrow-right" width="16" height="16" class="shrink-0"></iconify-icon>
                    </button>

                    <p class="text-center font-body text-[11px] text-slate-500">
                        Slot &amp; poin ditahan selama 15 menit hingga pembayaran selesai
                    </p>
                </div>
            </aside>

        </div>

        {{-- ================= MODAL KONFIRMASI BOOKING NYATA ================= --}}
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
                    class="w-full max-w-md rounded-3xl bg-white p-6 text-center shadow-2xl space-y-4"
                >
                    <div class="w-12 h-12 rounded-2xl bg-[#94DD22]/30 text-[#1B3800] flex items-center justify-center mx-auto">
                        <iconify-icon icon="lucide:check" width="24" height="24"></iconify-icon>
                    </div>
                    <div>
                        <h3 class="font-sans text-lg font-extrabold text-[#1B3800]">Booking Ruangan Berhasil Dicatat</h3>
                        <p class="mt-1 font-mono text-sm font-extrabold text-[#5b8e09]" x-text="createdBooking?.kode_transaksi"></p>
                    </div>
                    <div class="rounded-2xl bg-[#F4F6EE] p-4 text-left text-xs font-body space-y-1.5 text-[#333333]">
                        <p><strong>Ruangan:</strong> <span x-text="createdBooking?.ruangan"></span></p>
                        <p><strong>Jadwal:</strong> <span x-text="`${createdBooking?.waktu_mulai_wib} – ${createdBooking?.waktu_selesai_wib} WIB`"></span></p>
                        <template x-if="createdBooking?.kursi?.length">
                            <p><strong>Kursi Terkunci:</strong> <span x-text="createdBooking.kursi.join(', ')"></span></p>
                        </template>
                        <p><strong>Total Bayar:</strong> <span class="font-bold text-[#1B3800]" x-text="formatRupiah(createdBooking?.total_bayar || 0)"></span></p>
                        <template x-if="createdBooking?.batas_waktu_bayar_wib">
                            <p><strong>Batas Hold 15 Menit:</strong> <span class="font-bold text-amber-700" x-text="createdBooking.batas_waktu_bayar_wib"></span></p>
                        </template>
                    </div>
                    <div class="flex flex-col sm:flex-row gap-2.5 pt-1">
                        <template x-if="createdBooking?.status_transaksi === 'menunggu_pembayaran'">
                            <a
                                :href="createdBooking?.pay_url"
                                class="flex-1 py-2.5 px-4 rounded-full bg-[#94DD22] hover:bg-[#83CA10] text-[#1B3800] font-sans font-bold text-xs text-center"
                            >
                                Bayar Sekarang (Hold 15 Mnt) &rarr;
                            </a>
                        </template>
                        <template x-if="createdBooking?.status_transaksi === 'terkonfirmasi'">
                            <a
                                :href="createdBooking?.receipt_url"
                                target="_blank"
                                class="flex-1 py-2.5 px-4 rounded-full bg-[#94DD22] hover:bg-[#83CA10] text-[#1B3800] font-sans font-bold text-xs text-center"
                            >
                                Lihat Struk &amp; QR E-Ticket
                            </a>
                        </template>
                        <a
                            :href="createdBooking?.orders_url || @js(route('customer.orders'))"
                            wire:navigate
                            class="flex-1 py-2.5 px-4 rounded-full bg-[#1B3800] hover:bg-[#274f02] text-white font-sans font-bold text-xs text-center"
                        >
                            Riwayat Pesanan
                        </a>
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
        const isShared = @json($isShared);
        const rates = @json($space->rates);
        const addonKey = `pangrango_addons_space_${spaceId}`;
        const bookingKey = `pangrango_booking_space_${spaceId}`;
        const fnbPackages = @json($fnbPackages);
        const bonusOptions = @json($bonusOptions);
        const availablePoints = @json((int) $availablePoints);
        const minRedeemPoints = @json($minRedeemPoints);
        const pointValueRp = @json($pointValueRp);
        const maxPointPct = @json($maxPointPct);
        const taxPct = @json((float) $persenPajak);
        const availabilityUrl = @json(route('customer.spaces.availability', $space->id));
        const storeUrl = @json(route('customer.spaces.store', $space->id));
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

        let savedAddons = [];
        try {
            const parsed = JSON.parse(sessionStorage.getItem(addonKey) || '[]');
            if (Array.isArray(parsed)) savedAddons = parsed;
        } catch (e) {}

        let savedDraft = null;
        try {
            savedDraft = JSON.parse(sessionStorage.getItem(bookingKey) || 'null');
        } catch (e) {}

        const initialSlots = @json($availability['time_slots']);
        const initialZones = @json($availability['seat_zones']);
        const initialHour = @json($defaultHour);
        const hasInitialHour = initialSlots.some((s) => s.value === initialHour && !s.reserved);
        const initialSeatId = @json($space->default_seat_id);
        const initialSeatCode = @json($space->default_seat_code);

        return {
            spaceName: @json($space->name),
            isShared,
            date: savedDraft?.raw_date || @json($availability['date']),
            timeSlots: initialSlots,
            seatZones: initialZones,
            loadingAvailability: false,
            timeOpen: false,
            timeWarning: '',
            selectedHours: Array.isArray(savedDraft?.selected_hours) && savedDraft.selected_hours.length
                ? savedDraft.selected_hours
                : (hasInitialHour ? [initialHour] : []),
            duration: Number(savedDraft?.duration || 1),
            participants: Number(savedDraft?.participants || 1),
            selectedSeatIds: Array.isArray(savedDraft?.selected_seat_ids)
                ? savedDraft.selected_seat_ids
                : ((isShared && initialSeatId) ? [initialSeatId] : []),
            selectedSeatCodes: Array.isArray(savedDraft?.selected_seat_codes)
                ? savedDraft.selected_seat_codes
                : ((isShared && initialSeatCode) ? [initialSeatCode] : []),
            selectedZone: initialZones[0]?.title || 'Ruang Private',
            fnbId: savedDraft?.fnb_id ?? '',
            bonusId: savedDraft?.bonus_id ?? (bonusOptions[0]?.id ? String(bonusOptions[0].id) : ''),
            pointsToUse: Number(savedDraft?.points_to_use || 0),
            agreeSnk: false,
            savedAddons,
            submitting: false,
            submitError: '',
            confirmOpen: false,
            createdBooking: null,
            idempotencyKey: `web-${Date.now()}-${Math.random().toString(36).slice(2, 10)}`,

            init() {
                if (savedDraft?.raw_date && savedDraft.raw_date !== @json($availability['date'])) {
                    this.refreshAvailability();
                }
            },

            formatRupiah(n) { return 'Rp' + new Intl.NumberFormat('id-ID').format(Number(n) || 0); },

            slotReasonLabel(reason) {
                if (reason === 'lewat') return 'sudah lewat';
                if (reason === 'maintenance') return 'maintenance';
                if (reason === 'tutup') return 'tutup';
                return 'terpesan';
            },

            get formattedDate() {
                if (!this.date) return '-';
                return new Date(this.date + 'T00:00:00').toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });
            },

            get effectiveParticipants() {
                return this.isShared ? Math.max(1, this.selectedSeatIds.length) : Math.max(1, Number(this.participants || 1));
            },

            get timeRangeText() {
                if (!this.selectedHours.length) return '--:--';
                const start = String(this.selectedHours[0]).padStart(2, '0') + ':00';
                const end = String(this.selectedHours[0] + Number(this.duration || 1)).padStart(2, '0') + ':00';
                return `${start} - ${end}`;
            },

            get seatSummaryLabel() {
                if (!this.isShared) return `Ruangan Penuh (Private · maks ${@json($space->max_participants)} org)`;
                if (!this.selectedSeatCodes.length) return 'Belum ada kursi dipilih';
                return `Kursi ${[...this.selectedSeatCodes].sort().join(', ')}`;
            },

            get selectedBonusLabel() {
                const b = bonusOptions.find((item) => String(item.id) === String(this.bonusId));
                if (!b) return '-';
                const qty = this.isShared ? b.qty_unit * this.effectiveParticipants : b.qty_unit;
                return `${qty}x ${b.name} (Rp0)`;
            },

            get selectedFnb() {
                return fnbPackages.find((p) => String(p.id) === String(this.fnbId)) || { price: 0, label: 'Tanpa paket' };
            },

            get roomRateLabel() {
                const dur = Number(this.duration || 1);
                const mult = this.isShared ? ` × ${this.effectiveParticipants} kursi` : '';
                if (dur === 4 && rates.sesi_4_jam) return `Paket Sesi 4 Jam${mult}`;
                if (dur === 8 && rates.seharian_8_jam) return `Paket Seharian 8 Jam${mult}`;
                return `Sewa Ruang (${dur} Jam${mult})`;
            },

            get roomSubtotal() {
                const dur = Number(this.duration || 1);
                let unitTotal = Number(rates.per_jam || 0) * dur;
                if (dur === 4 && rates.sesi_4_jam) unitTotal = Number(rates.sesi_4_jam);
                else if (dur === 8 && rates.seharian_8_jam) unitTotal = Number(rates.seharian_8_jam);
                return unitTotal * (this.isShared ? this.effectiveParticipants : 1);
            },

            get addonsTotal() {
                return this.savedAddons.reduce((s, a) => s + Number(a.price) * Number(a.qty || 1), 0);
            },

            get fnbAndAddonTotal() {
                return Number(this.selectedFnb.price || 0) + this.addonsTotal;
            },

            get grossSubtotal() {
                return this.roomSubtotal + this.fnbAndAddonTotal;
            },

            get maxAllowedPoints() {
                if (availablePoints < minRedeemPoints) return 0;
                const maxDiscountRp = Math.floor(this.grossSubtotal * maxPointPct / 100);
                const maxByPct = Math.floor(maxDiscountRp / Math.max(1, pointValueRp));
                return Math.min(availablePoints, maxByPct);
            },

            get appliedPoints() {
                const req = Math.max(0, Math.floor(Number(this.pointsToUse || 0)));
                if (req < minRedeemPoints) return 0;
                return Math.min(req, this.maxAllowedPoints);
            },

            get pointDiscount() {
                return this.appliedPoints * pointValueRp;
            },

            get taxAmount() {
                const taxable = Math.max(0, this.grossSubtotal - this.pointDiscount);
                return Math.round(taxable * taxPct / 100);
            },

            get grandTotal() {
                return Math.max(0, this.grossSubtotal - this.pointDiscount + this.taxAmount);
            },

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

            useMaxPoints() {
                this.pointsToUse = this.maxAllowedPoints;
            },

            async refreshAvailability() {
                this.loadingAvailability = true;
                this.submitError = '';
                try {
                    const params = new URLSearchParams({
                        date: this.date,
                        duration: String(this.duration || 1),
                    });
                    if (this.selectedHours.length) {
                        params.set('start_hour', String(this.selectedHours[0]));
                    }

                    const res = await fetch(`${availabilityUrl}?${params.toString()}`, {
                        headers: { 'Accept': 'application/json' },
                    });
                    if (!res.ok) return;
                    const json = await res.json();
                    const avail = json?.data?.availability;
                    if (!avail) return;

                    this.timeSlots = avail.time_slots || [];
                    this.seatZones = avail.seat_zones || [];

                    // Pastikan jam terpilih masih tersedia pada tanggal baru
                    const availableHourValues = new Set(this.timeSlots.filter((s) => !s.reserved).map((s) => s.value));
                    const stillValid = this.selectedHours.length > 0 && this.selectedHours.every((h) => availableHourValues.has(h));
                    if (!stillValid) {
                        const firstOpen = this.timeSlots.find((s) => !s.reserved);
                        this.selectedHours = firstOpen ? [firstOpen.value] : [];
                        this.duration = 1;
                    }

                    // Hapus kursi terpilih yang kini statusnya booked/rusak
                    if (this.isShared) {
                        const bookedIds = new Set();
                        const idToCode = {};
                        this.seatZones.forEach((z) => {
                            [...z.top, ...z.bottom].forEach((seat) => {
                                idToCode[seat.id] = seat.code;
                                if (seat.booked) bookedIds.add(seat.id);
                            });
                        });
                        this.selectedSeatIds = this.selectedSeatIds.filter((id) => !bookedIds.has(id) && idToCode[id]);
                        this.selectedSeatCodes = this.selectedSeatIds.map((id) => idToCode[id]);
                        this.participants = Math.max(1, this.selectedSeatIds.length);
                    }
                } finally {
                    this.loadingAvailability = false;
                }
            },

            toggleHour(hour, checkbox) {
                const next = checkbox.checked
                    ? [...this.selectedHours, hour].sort((a, b) => a - b)
                    : this.selectedHours.filter((h) => h !== hour);

                if (next.length > 8) {
                    checkbox.checked = false;
                    this.timeWarning = 'Maksimal durasi pemesanan adalah 8 jam per transaksi.';
                    return;
                }

                const ok = next.every((v, i) => i === 0 || v - next[i - 1] === 1);
                if (!ok) {
                    checkbox.checked = false;
                    this.timeWarning = 'Harap pilih jam secara berurutan (misal 11.00 dan 12.00).';
                    return;
                }

                this.timeWarning = '';
                this.selectedHours = next;
                if (next.length >= 1) {
                    this.duration = next.length;
                }
                this.refreshAvailability();
            },

            onDurationChanged() {
                if (!this.selectedHours.length) {
                    this.refreshAvailability();
                    return;
                }
                const start = this.selectedHours[0];
                const dur = Number(this.duration || 1);
                const availableSet = new Set(this.timeSlots.filter((s) => !s.reserved).map((s) => s.value));
                const nextRange = [];
                for (let h = start; h < start + dur; h++) {
                    if (!availableSet.has(h)) {
                        this.timeWarning = `Slot jam ${String(h).padStart(2, '0')}.00 tidak tersedia untuk durasi ${dur} jam.`;
                        this.duration = this.selectedHours.length;
                        return;
                    }
                    nextRange.push(h);
                }
                this.timeWarning = '';
                this.selectedHours = nextRange;
                this.refreshAvailability();
            },

            toggleSeat(seat, zone) {
                if (seat.booked) return;
                this.selectedZone = zone;
                if (this.selectedSeatIds.includes(seat.id)) {
                    this.selectedSeatIds = this.selectedSeatIds.filter((id) => id !== seat.id);
                    this.selectedSeatCodes = this.selectedSeatCodes.filter((c) => c !== seat.code);
                } else {
                    this.selectedSeatIds = [...this.selectedSeatIds, seat.id];
                    this.selectedSeatCodes = [...this.selectedSeatCodes, seat.code];
                }
                this.participants = Math.max(1, this.selectedSeatIds.length);
            },

            goToAddons() {
                sessionStorage.setItem(bookingKey, JSON.stringify({
                    space_name: this.spaceName,
                    seat: this.seatSummaryLabel,
                    date: this.formattedDate,
                    raw_date: this.date,
                    selected_hours: this.selectedHours,
                    selected_seat_ids: this.selectedSeatIds,
                    selected_seat_codes: this.selectedSeatCodes,
                    participants: this.effectiveParticipants,
                    fnb_id: this.fnbId,
                    bonus_id: this.bonusId,
                    points_to_use: this.pointsToUse,
                    duration: this.duration,
                    room_price: this.roomSubtotal,
                }));
                window.location.href = @json(route('customer.spaces.addon', $space->id));
            },

            async submitBooking() {
                this.submitError = '';

                if (!this.selectedHours.length) {
                    this.submitError = 'Silakan pilih jam mulai yang tersedia terlebih dahulu.';
                    return;
                }

                if (this.isShared && !this.selectedSeatIds.length) {
                    this.submitError = 'Silakan pilih minimal 1 kursi pada denah ruangan terlebih dahulu.';
                    return;
                }

                if (!this.agreeSnk) {
                    this.submitError = 'Silakan centang persetujuan Syarat & Ketentuan terlebih dahulu.';
                    return;
                }

                this.submitting = true;
                try {
                    const response = await fetch(storeUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                            'Idempotency-Key': this.idempotencyKey,
                        },
                        body: JSON.stringify({
                            date: this.date,
                            start_hour: this.selectedHours[0],
                            duration: Number(this.duration || 1),
                            participants: this.effectiveParticipants,
                            seat_ids: this.isShared ? this.selectedSeatIds : [],
                            paket_menu_id: this.fnbId ? Number(this.fnbId) : null,
                            bonus_id: this.bonusId ? Number(this.bonusId) : null,
                            addons: this.savedAddons.map((a) => ({
                                id_menu: Number(a.id),
                                qty: Number(a.qty || 1),
                            })),
                            poin_digunakan: this.appliedPoints,
                            agree_snk: this.agreeSnk,
                        }),
                    });

                    const json = await response.json().catch(() => ({}));

                    if (!response.ok) {
                        const fieldErrors = json?.errors || json?.error?.fields || {};
                        const firstFieldMsg = Object.values(fieldErrors).flat()[0];
                        this.submitError = firstFieldMsg || json?.error?.message || json?.message || 'Gagal membuat pesanan. Silakan periksa data Anda.';
                        return;
                    }

                    this.createdBooking = json.data;
                    this.confirmOpen = true;
                    this.savedAddons = [];
                    sessionStorage.removeItem(addonKey);
                    sessionStorage.removeItem(bookingKey);
                    this.idempotencyKey = `web-${Date.now()}-${Math.random().toString(36).slice(2, 10)}`;
                    await this.refreshAvailability();
                } catch (e) {
                    this.submitError = 'Terjadi gangguan koneksi saat mengirim pesanan. Silakan coba lagi.';
                } finally {
                    this.submitting = false;
                }
            }
        };
    }
</script>
@endpush
