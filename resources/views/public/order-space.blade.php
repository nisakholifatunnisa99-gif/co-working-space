@extends('layouts.app')

@php
    $isShared = ($space->jenis_ruangan ?? 'shared') === 'shared';
    $availability = $availability ?? [
        'date' => date('Y-m-d'),
        'min_date' => date('Y-m-d'),
        'max_date' => date('Y-m-d', strtotime('+30 days')),
        'is_open' => true,
        'time_slots' => [],
        'seat_zones' => $space->zones ?? [],
    ];
    $defaultHour = $defaultHour ?? 11;
    $persenPajak = $persenPajak ?? 0;
    $bonusOptions = $space->bonus_options ?? [];
    $addonMenus = $addonMenus ?? [];
    $spaceDraft = $spaceDraft ?? null;

    $guestSpaceConfig = [
        'spaceId' => $space->id,
        'spaceName' => $space->name,
        'isShared' => $isShared,
        'maxParticipants' => (int) $space->max_participants,
        'rates' => $space->rates,
        'bonusOptions' => $bonusOptions,
        'addonMenus' => $addonMenus,
        'taxPct' => (float) $persenPajak,
        'availability' => $availability,
        'defaultHour' => $defaultHour,
        'defaultSeatId' => $space->default_seat_id,
        'defaultSeatCode' => $space->default_seat_code,
        'spaceDraft' => $spaceDraft,
        'availabilityUrl' => route('guest.order.space.availability', $space->id),
        'checkoutUrl' => route('guest.order.space.checkout', $space->id),
    ];
@endphp

@section('title', 'Pesan ' . $space->name . ' — Pangrango Space')

@section('content')
    <script type="application/json" id="guest-order-space-config">@json($guestSpaceConfig)</script>

    <section class="bg-white pt-8 pb-20 sm:pt-10 sm:pb-24">
        <div
            x-data="guestSpaceOrder()"
            class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6"
        >
            {{-- Breadcrumb --}}
            <nav aria-label="Breadcrumb" class="flex items-center gap-2 font-body text-xs text-slate-500">
                <a href="{{ route('home') }}" wire:navigate class="hover:text-[#1B3800] transition-colors">Beranda</a>
                <span>/</span>
                <a href="{{ route('coworking') }}" wire:navigate class="hover:text-[#1B3800] transition-colors">Coworking Space</a>
                <span>/</span>
                <span class="font-semibold text-[#1B3800]">Pesan {{ $space->name }}</span>
            </nav>

            {{-- Header --}}
            <div class="animate-fade-up">
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-[#D7F59E] text-[#1B3800] font-sans text-[11px] font-bold">
                    <iconify-icon icon="lucide:sparkles" width="13" height="13"></iconify-icon>
                    <span>Booking Tanpa Login &middot; Login Saat Pembayaran</span>
                </div>
                <h1 class="mt-3 font-sans text-2xl sm:text-3xl font-extrabold text-[#1B3800] tracking-tight">
                    Booking {{ $space->name }}
                </h1>
                <p class="mt-1 font-body text-xs sm:text-sm text-slate-600">
                    Pilih tanggal, jam, durasi (1–8 jam), {{ $isShared ? 'kursi pada denah real-time,' : 'jumlah peserta,' }} dan tambahan menu opsional. Anda baru diminta login saat melanjutkan ke pembayaran.
                </p>
            </div>

            {{-- Grid Utama --}}
            <div class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-start">

                {{-- KOLOM KIRI --}}
                <div class="xl:col-span-8 space-y-5">

                    {{-- Banner Ruangan --}}
                    <div class="rounded-2xl border border-slate-200 bg-white px-5 py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-4 shadow-xs">
                        <div class="flex items-center gap-3.5">
                            <img src="{{ $space->image }}" alt="{{ $space->name }}" class="w-14 h-14 rounded-xl object-cover border border-slate-200 shrink-0">
                            <div>
                                <span class="block font-body text-[11px] text-slate-500">Ruangan Dipilih</span>
                                <h2 class="font-sans text-base font-extrabold text-[#1B3800]">{{ $space->name }}</h2>
                                <p class="font-body text-xs text-slate-600">
                                    {{ $space->type_label }} &middot;
                                    <span class="font-bold text-[#1B3800]">Rp {{ number_format((int) $space->price, 0, ',', '.') }}/jam</span>
                                </p>
                            </div>
                        </div>

                        <a
                            href="{{ route('coworking') }}"
                            wire:navigate
                            class="inline-flex items-center justify-center gap-2 px-4 py-2 rounded-full border border-[#C3E69A] bg-[#F4F6EE] hover:bg-[#D7F59E] text-xs font-sans font-bold text-[#1B3800] transition-colors shrink-0"
                        >
                            <iconify-icon icon="lucide:arrow-left" width="14" height="14"></iconify-icon>
                            <span>Ganti Ruangan</span>
                        </a>
                    </div>

                    {{-- Card Form --}}
                    <div class="reveal rounded-3xl border border-slate-200 bg-white p-5 sm:p-6 shadow-xs space-y-5" data-delay="60">

                        {{-- Tarif & Pax --}}
                        <div class="flex items-start justify-between gap-3 pb-4 border-b border-slate-200">
                            <div>
                                <span class="block font-body text-[11px] font-semibold text-[#6da813]">Mulai dari</span>
                                <p class="font-sans text-2xl sm:text-3xl font-extrabold text-[#1B3800]">
                                    Rp {{ number_format((int) $space->price, 0, ',', '.') }}
                                    <span class="font-body text-xs font-medium text-slate-500">/{{ $isShared ? 'kursi/jam' : 'jam' }}</span>
                                </p>
                                @if (!empty($space->rates['sesi_4_jam']) || !empty($space->rates['seharian_8_jam']))
                                    <div class="mt-1.5 flex flex-wrap gap-2 text-[11px] font-body text-[#1B3800]">
                                        @if (!empty($space->rates['sesi_4_jam']))
                                            <span class="px-2.5 py-0.5 rounded-full bg-[#F4F6EE] border border-[#C3E69A] font-semibold">
                                                Sesi 4 Jam: Rp {{ number_format((int) $space->rates['sesi_4_jam'], 0, ',', '.') }}
                                            </span>
                                        @endif
                                        @if (!empty($space->rates['seharian_8_jam']))
                                            <span class="px-2.5 py-0.5 rounded-full bg-[#F4F6EE] border border-[#C3E69A] font-semibold">
                                                Seharian 8 Jam: Rp {{ number_format((int) $space->rates['seharian_8_jam'], 0, ',', '.') }}
                                            </span>
                                        @endif
                                    </div>
                                @endif
                            </div>

                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-[#D7F59E] text-[#1B3800] text-xs font-bold shrink-0">
                                <iconify-icon icon="lucide:users" width="14" height="14"></iconify-icon>
                                {{ $space->pax_badge }}
                            </span>
                        </div>

                        {{-- Bonus Menu --}}
                        @if (count($bonusOptions) > 0)
                            <div class="rounded-2xl border border-[#94DD22]/75 bg-[#F4F6EE] p-4 space-y-2.5">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-sans text-xs font-extrabold text-[#1B3800] uppercase tracking-wide">Menu Gratis Bawaan Ruangan</span>
                                    <span class="px-2.5 py-0.5 rounded-full bg-[#94DD22] text-[#1B3800] font-sans text-[10px] font-extrabold uppercase">Gratis Rp 0</span>
                                </div>
                                <div class="grid grid-cols-1 {{ count($bonusOptions) > 1 ? 'sm:grid-cols-2' : '' }} gap-2.5">
                                    @foreach ($bonusOptions as $bonus)
                                        <button
                                            type="button"
                                            @click="bonusId = @js((string) $bonus['id'])"
                                            :class="String(bonusId) === @js((string) $bonus['id']) ? 'border-2 border-[#1B3800] bg-white' : 'border border-[#C3E69A] bg-white/80 hover:border-[#94DD22]'"
                                            class="rounded-xl p-3 flex items-center gap-3 text-left transition-all cursor-pointer"
                                        >
                                            <img src="{{ $bonus['image'] }}" alt="{{ $bonus['name'] }}" class="w-11 h-11 rounded-lg object-cover shrink-0">
                                            <div class="min-w-0 flex-1">
                                                <p class="font-sans text-xs font-extrabold text-[#1B3800] truncate">{{ $bonus['name'] }}</p>
                                                <p class="font-body text-[11px] text-[#5b8e09] font-semibold">{{ $bonus['qty_unit'] }}× per {{ $bonus['unit_label'] }} &middot; Rp 0</p>
                                            </div>
                                        </button>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        {{-- 1. Tanggal --}}
                        <div>
                            <label for="guest-booking-date" class="block text-[11px] font-bold tracking-wider uppercase text-[#1B3800] mb-1.5">
                                TANGGAL (WIB &middot; Maks H+30)
                            </label>
                            <input
                                id="guest-booking-date"
                                x-model="date"
                                @change="refreshAvailability()"
                                type="date"
                                min="{{ $availability['min_date'] }}"
                                max="{{ $availability['max_date'] }}"
                                class="w-full px-4 py-2.5 rounded-full border border-slate-300 font-body text-xs sm:text-sm text-[#333333] focus:outline-none focus:border-[#94DD22] focus:ring-2 focus:ring-[#94DD22]/25"
                            >
                        </div>

                        {{-- 2. Jam & Durasi --}}
                        <div class="grid grid-cols-1 sm:grid-cols-12 gap-4 items-start">
                            <div class="sm:col-span-7">
                                <span class="block text-[11px] font-bold tracking-wider uppercase text-[#1B3800] mb-1.5">PILIH JAM (WIB)</span>
                                <div class="grid grid-cols-[1fr_auto_1fr] items-center gap-2">
                                    <select
                                        id="guest-start-hour"
                                        x-model="startHour"
                                        @change="onStartHourChange()"
                                        aria-label="Jam Mulai"
                                        class="w-full px-3.5 py-2.5 rounded-full border border-slate-300 bg-white font-body text-xs sm:text-sm font-medium text-[#1B3800] focus:outline-none focus:border-[#94DD22] cursor-pointer"
                                    >
                                        <option value="">Jam mulai</option>
                                        <template x-for="slot in displayTimeSlots" :key="slot.value">
                                            <option :value="String(slot.value)" :disabled="Boolean(slot.reserved)" x-text="slot.reserved ? `${slot.hour} WIB (Tidak Tersedia)` : `${slot.hour} WIB`"></option>
                                        </template>
                                    </select>

                                    <span class="font-body text-xs font-semibold text-slate-400">s/d</span>

                                    <select
                                        id="guest-end-hour"
                                        x-model="endHour"
                                        @change="onEndHourChange()"
                                        :disabled="Boolean(!startHour || availableEndHours.length === 0)"
                                        aria-label="Jam Selesai"
                                        class="w-full px-3.5 py-2.5 rounded-full border border-slate-300 bg-white font-body text-xs sm:text-sm font-medium text-[#1B3800] focus:outline-none focus:border-[#94DD22] disabled:bg-slate-100 disabled:text-slate-400 cursor-pointer"
                                    >
                                        <option value="">Jam selesai</option>
                                        <template x-for="h in availableEndHours" :key="h">
                                            <option :value="String(h)" x-text="`${String(h).padStart(2, '0')}:00 WIB`"></option>
                                        </template>
                                    </select>
                                </div>
                                <p x-cloak x-show="loadingAvailability" class="mt-1.5 text-[11px] font-medium text-[#5b8e09]">
                                    Memeriksa ketersediaan slot &amp; kursi...
                                </p>
                            </div>

                            <div class="sm:col-span-5">
                                <span class="block text-[11px] font-bold tracking-wider uppercase text-[#1B3800] mb-1.5">DURASI</span>
                                <div class="w-full px-4 py-2.5 rounded-full border border-slate-200 bg-[#F4F6EE] font-body text-xs sm:text-sm font-bold text-[#1B3800] flex items-center justify-between">
                                    <span x-text="duration > 0 ? `${duration} Jam` : '-'"></span>
                                    <span
                                        x-cloak
                                        x-show="(duration === 4 && Boolean(rates.sesi_4_jam)) || (duration === 8 && Boolean(rates.seharian_8_jam))"
                                        class="px-2 py-0.5 rounded-full bg-[#D7F59E] text-[#1B3800] text-[10px] font-extrabold"
                                        x-text="duration === 4 ? 'Paket 4 Jam' : 'Paket 8 Jam'"
                                    ></span>
                                </div>
                            </div>
                        </div>

                        {{-- 3. Jumlah Peserta --}}
                        <div>
                            <label for="guest-participants" class="block text-[11px] font-bold tracking-wider uppercase text-[#1B3800] mb-1.5">
                                JUMLAH PESERTA {{ $isShared ? '(Mengikuti Jumlah Kursi Dipilih)' : "(Maks {$space->max_participants} Orang)" }}
                            </label>
                            <input
                                id="guest-participants"
                                x-model.number="participants"
                                type="number"
                                min="1"
                                max="{{ $space->max_participants }}"
                                @if ($isShared) readonly @endif
                                class="w-full px-4 py-2.5 rounded-full border border-slate-300 font-body text-xs sm:text-sm text-[#333333] {{ $isShared ? 'bg-[#F4F6EE]/70 cursor-not-allowed' : '' }} focus:outline-none focus:border-[#94DD22]"
                            >
                        </div>

                        {{-- 4. Denah Kursi (Shared) --}}
                        @if ($isShared)
                            <div>
                                <span class="block text-[11px] font-bold tracking-wider uppercase text-[#1B3800]">PILIH TEMPAT DUDUK (REAL-TIME)</span>
                                <div class="mt-2 w-full px-4 py-2.5 rounded-full bg-[#F4F6EE] border border-[#C3E69A] flex items-center justify-between text-xs font-bold text-[#1B3800]">
                                    <span x-text="seatSummaryLabel"></span>
                                    <iconify-icon icon="lucide:armchair" width="16" height="16"></iconify-icon>
                                </div>

                                <div class="mt-3 grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    <template x-for="zone in seatZones" :key="zone.title">
                                        <div class="rounded-2xl border border-slate-200 bg-white p-3.5 text-center">
                                            <p class="text-[10px] font-extrabold tracking-wider uppercase text-[#1B3800]" x-text="zone.title"></p>
                                            <div class="mt-2.5 grid grid-cols-2 gap-2">
                                                <template x-for="seat in zone.top" :key="seat.id">
                                                    <button
                                                        type="button"
                                                        :disabled="Boolean(seat.booked)"
                                                        @click="toggleSeat(seat)"
                                                        :class="seat.booked
                                                            ? 'bg-slate-200 text-slate-400 cursor-not-allowed'
                                                            : (selectedSeatIds.includes(seat.id) ? 'bg-[#1B3800] text-white cursor-pointer' : 'bg-[#94DD22] hover:bg-[#83CA10] text-[#1B3800] cursor-pointer')"
                                                        class="py-1.5 rounded-full text-[11px] font-bold transition-all"
                                                        x-text="seat.code"
                                                    ></button>
                                                </template>
                                            </div>
                                            <div class="my-2 py-1.5 rounded-full bg-[#F4F6EE] text-[10px] font-medium text-slate-600" x-text="zone.desk"></div>
                                            <div class="grid grid-cols-2 gap-2">
                                                <template x-for="seat in zone.bottom" :key="seat.id">
                                                    <button
                                                        type="button"
                                                        :disabled="Boolean(seat.booked)"
                                                        @click="toggleSeat(seat)"
                                                        :class="seat.booked
                                                            ? 'bg-slate-200 text-slate-400 cursor-not-allowed'
                                                            : (selectedSeatIds.includes(seat.id) ? 'bg-[#1B3800] text-white cursor-pointer' : 'bg-[#94DD22] hover:bg-[#83CA10] text-[#1B3800] cursor-pointer')"
                                                        class="py-1.5 rounded-full text-[11px] font-bold transition-all"
                                                        x-text="seat.code"
                                                    ></button>
                                                </template>
                                            </div>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        @endif

                        {{-- 5. Add-on Menu & Paket Opsional --}}
                        @if (count($addonMenus) > 0)
                            <div class="pt-4 border-t border-slate-200 space-y-3">
                                <div class="flex items-center justify-between gap-2">
                                    <div>
                                        <p class="font-sans text-sm font-extrabold text-[#1B3800]">Tambahan Menu &amp; Paket Add-on (Opsional)</p>
                                        <p class="font-body text-xs text-slate-500">Digabung dalam 1 pembayaran dan diantar langsung ke ruangan Anda.</p>
                                    </div>
                                    <button
                                        type="button"
                                        @click="showAddons = !showAddons"
                                        class="px-3.5 py-1.5 rounded-full bg-[#F4F6EE] hover:bg-[#D7F59E] border border-[#C3E69A] font-sans text-xs font-bold text-[#1B3800] cursor-pointer shrink-0"
                                        x-text="showAddons ? 'Sembunyikan' : (totalAddonQty > 0 ? `Ubah Add-on (${totalAddonQty})` : 'Pilih Add-on')"
                                    ></button>
                                </div>

                                <div x-cloak x-show="showAddons" x-transition class="grid grid-cols-1 sm:grid-cols-2 gap-3 max-h-72 overflow-y-auto pr-1">
                                    <template x-for="item in addonMenus" :key="item.key">
                                        <div class="rounded-xl border border-slate-200 bg-[#F4F6EE]/40 p-3 flex items-center justify-between gap-3">
                                            <div class="flex items-center gap-2.5 min-w-0">
                                                <img :src="item.image" :alt="item.name" class="w-10 h-10 rounded-lg object-cover shrink-0">
                                                <div class="min-w-0">
                                                    <p class="font-sans text-xs font-bold text-[#1B3800] truncate" x-text="item.name"></p>
                                                    <p class="font-body text-[11px] font-semibold text-slate-600" x-text="formatRupiah(item.price)"></p>
                                                </div>
                                            </div>
                                            <div class="flex items-center gap-1.5 shrink-0">
                                                <button
                                                    type="button"
                                                    @click="changeAddonQty(item, -1)"
                                                    :disabled="Boolean(addonQty(item.key) === 0)"
                                                    class="w-6 h-6 rounded-full bg-white border border-slate-300 disabled:opacity-40 text-[#1B3800] font-bold text-xs flex items-center justify-center cursor-pointer"
                                                >-</button>
                                                <span class="w-5 text-center font-sans text-xs font-bold text-[#1B3800]" x-text="addonQty(item.key)"></span>
                                                <button
                                                    type="button"
                                                    @click="changeAddonQty(item, 1)"
                                                    class="w-6 h-6 rounded-full bg-[#94DD22] hover:bg-[#83CA10] text-[#1B3800] font-bold text-xs flex items-center justify-center cursor-pointer"
                                                >+</button>
                                            </div>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        @endif

                        {{-- Catatan --}}
                        <div class="pt-3 border-t border-slate-200">
                            <label for="guest-space-notes" class="block font-sans text-[11px] font-bold uppercase tracking-wider text-[#1B3800] mb-1.5">
                                Catatan Tambahan (Opsional)
                            </label>
                            <textarea
                                id="guest-space-notes"
                                x-model="notes"
                                rows="2"
                                maxlength="500"
                                placeholder="Contoh: Butuh kabel HDMI tambahan atau penataan meja rapat..."
                                class="w-full px-3.5 py-2 rounded-xl border border-slate-300 font-body text-xs text-[#333333] focus:outline-none focus:border-[#94DD22] resize-none"
                            ></textarea>
                        </div>
                    </div>
                </div>

                {{-- KOLOM KANAN: RINGKASAN --}}
                <aside class="xl:col-span-4 xl:sticky xl:top-24">
                    <div class="rounded-3xl border border-slate-200 bg-white p-5 sm:p-6 shadow-xs space-y-4">
                        <h2 class="font-sans text-lg font-extrabold text-[#1B3800]">Ringkasan Booking</h2>

                        <div class="space-y-2 font-body text-xs">
                            <div class="flex justify-between gap-3">
                                <span class="text-slate-500">Ruangan</span>
                                <span class="font-bold text-[#1B3800] text-right">{{ $space->name }}</span>
                            </div>
                            <div class="flex justify-between gap-3">
                                <span class="text-slate-500">Tanggal</span>
                                <span x-text="formattedDate" class="font-bold text-[#1B3800] text-right"></span>
                            </div>
                            <div class="flex justify-between gap-3">
                                <span class="text-slate-500">Jam &amp; Durasi</span>
                                <span x-text="`${timeRangeText} WIB · ${duration} Jam`" class="font-bold text-[#1B3800] text-right"></span>
                            </div>
                            <div class="flex justify-between gap-3">
                                <span class="text-slate-500">Peserta</span>
                                <span x-text="`${effectiveParticipants} Pax`" class="font-bold text-[#1B3800] text-right"></span>
                            </div>
                            <div class="flex justify-between gap-3">
                                <span class="text-slate-500">Kursi / Mode</span>
                                <span x-text="seatSummaryLabel" class="font-bold text-[#1B3800] text-right"></span>
                            </div>
                            <div class="flex justify-between gap-3">
                                <span class="text-slate-500">Add-on Menu</span>
                                <span x-text="addonsSummaryLabel" class="font-bold text-[#1B3800] text-right"></span>
                            </div>
                        </div>

                        <div class="pt-3 border-t border-slate-200 space-y-1.5 font-body text-xs">
                            <div class="flex justify-between text-slate-600">
                                <span x-text="roomRateLabel"></span>
                                <span x-text="formatRupiah(roomSubtotal)" class="font-bold text-[#1B3800]"></span>
                            </div>
                            <div class="flex justify-between text-slate-600">
                                <span>Add-on Menu &amp; Paket</span>
                                <span x-text="formatRupiah(addonsTotal)" class="font-bold text-[#1B3800]"></span>
                            </div>
                            <div class="flex justify-between text-slate-600">
                                <span>Pajak ({{ $persenPajak }}%)</span>
                                <span x-text="formatRupiah(taxAmount)" class="font-bold text-[#1B3800]"></span>
                            </div>
                        </div>

                        <div class="pt-3 border-t border-slate-200 flex items-center justify-between">
                            <span class="font-sans text-sm font-extrabold text-[#1B3800]">Total Estimasi</span>
                            <span x-text="formatRupiah(grandTotal)" class="font-sans text-2xl font-extrabold text-[#1B3800]"></span>
                        </div>

                        <label class="flex items-start gap-2.5 text-[11px] font-body text-slate-600 cursor-pointer select-none">
                            <input type="checkbox" x-model="agreeSnk" class="mt-0.5 rounded border-slate-300 text-[#1B3800] focus:ring-[#94DD22]">
                            <span>Saya menyetujui <strong>Syarat &amp; Ketentuan</strong> booking Pangrango Space (hold 15 menit saat pembayaran).</span>
                        </label>

                        <div class="p-3 rounded-xl border border-[#C3E69A] bg-[#F4F6EE] text-[11px] font-body text-[#1B3800] flex items-start gap-2">
                            <iconify-icon icon="lucide:shield-check" width="15" height="15" class="text-[#5b8e09] shrink-0 mt-0.5"></iconify-icon>
                            <span>Setelah klik <strong>Lanjut ke Pembayaran</strong>, Anda akan diarahkan masuk/daftar lalu otomatis masuk ke halaman pembayaran.</span>
                        </div>

                        <div x-cloak x-show="submitError" class="p-3 rounded-xl border border-red-200 bg-red-50 text-xs font-body text-red-700" x-text="submitError"></div>

                        <button
                            type="button"
                            @click="proceedToPayment()"
                            :disabled="Boolean(submitting)"
                            class="w-full py-3 px-6 rounded-full bg-[#94DD22] hover:bg-[#83CA10] disabled:opacity-60 text-[#1B3800] font-sans font-extrabold text-xs sm:text-sm inline-flex items-center justify-center gap-2 shadow-sm transition-all cursor-pointer active:scale-95"
                        >
                            <span x-text="submitting ? 'Memproses Booking...' : 'Lanjut ke Pembayaran'">Lanjut ke Pembayaran</span>
                            <iconify-icon x-show="!submitting" icon="lucide:arrow-right" width="16" height="16"></iconify-icon>
                        </button>
                    </div>
                </aside>
            </div>
        </div>
    </section>
@endsection

@push('scripts')
<script>
    function guestSpaceOrder() {
        const cfgEl = document.getElementById('guest-order-space-config');
        const cfg = cfgEl ? JSON.parse(cfgEl.textContent || '{}') : {};
        const initialSlots = cfg.availability?.time_slots || [];
        const initialHour = cfg.defaultHour;
        const hasInitialHour = initialSlots.some((s) => Number(s.value) === Number(initialHour) && !s.reserved);
        const draft = cfg.spaceDraft || null;

        const initStart = draft?.start_hour ? String(draft.start_hour) : (hasInitialHour ? String(initialHour) : '');
        const initDur = draft?.duration ? Number(draft.duration) : (hasInitialHour ? 1 : 0);
        const initEnd = initStart && initDur ? String(Number(initStart) + initDur) : '';

        const initialAddonsMap = {};
        if (draft && Array.isArray(draft.addons)) {
            draft.addons.forEach((a) => {
                const key = a.id_paket_menu ? `paket-${a.id_paket_menu}` : `menu-${a.id_menu}`;
                initialAddonsMap[key] = Number(a.qty || 1);
            });
        }

        return {
            isShared: Boolean(cfg.isShared),
            maxParticipants: Number(cfg.maxParticipants || 1),
            rates: cfg.rates || {},
            bonusOptions: cfg.bonusOptions || [],
            addonMenus: cfg.addonMenus || [],
            taxPct: Number(cfg.taxPct || 0),
            availabilityUrl: cfg.availabilityUrl || '',
            checkoutUrl: cfg.checkoutUrl || '',
            date: draft?.date || cfg.availability?.date || '',
            timeSlots: initialSlots,
            seatZones: cfg.availability?.seat_zones || [],
            startHour: initStart,
            endHour: initEnd,
            duration: initDur,
            participants: Number(draft?.participants || 1),
            selectedSeatIds: Array.isArray(draft?.seat_ids) ? draft.seat_ids : ((cfg.isShared && cfg.defaultSeatId) ? [cfg.defaultSeatId] : []),
            selectedSeatCodes: Array.isArray(draft?.seat_codes) ? draft.seat_codes : ((cfg.isShared && cfg.defaultSeatCode) ? [cfg.defaultSeatCode] : []),
            bonusId: draft?.bonus_id ? String(draft.bonus_id) : (cfg.bonusOptions?.[0]?.id ? String(cfg.bonusOptions[0].id) : ''),
            addonQuantities: initialAddonsMap,
            showAddons: false,
            notes: draft?.notes || '',
            agreeSnk: false,
            loadingAvailability: false,
            submitting: false,
            submitError: '',

            formatRupiah(n) {
                return 'Rp ' + new Intl.NumberFormat('id-ID').format(Number(n) || 0);
            },
            get displayTimeSlots() {
                return (this.timeSlots || []).filter((s) => Number(s.value) < 21);
            },
            get availableEndHours() {
                if (!this.startHour) return [];
                const start = Number(this.startHour);
                const availableSet = new Set(this.displayTimeSlots.filter((s) => !s.reserved).map((s) => Number(s.value)));
                const ends = [];
                for (let step = 0; step < 8; step++) {
                    const h = start + step;
                    if (h >= 21 || !availableSet.has(h)) break;
                    ends.push(h + 1);
                }
                return ends;
            },
            get formattedDate() {
                if (!this.date) return '-';
                return new Date(this.date + 'T00:00:00').toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });
            },
            get timeRangeText() {
                if (!this.startHour || !this.duration) return '--:--';
                const s = String(Number(this.startHour)).padStart(2, '0') + ':00';
                const e = String(Number(this.startHour) + Number(this.duration)).padStart(2, '0') + ':00';
                return `${s} - ${e}`;
            },
            get effectiveParticipants() {
                return this.isShared ? Math.max(1, this.selectedSeatIds.length) : Math.max(1, Number(this.participants || 1));
            },
            get seatSummaryLabel() {
                if (!this.isShared) return `Ruangan Penuh (Private · maks ${this.maxParticipants} org)`;
                if (!this.selectedSeatCodes.length) return 'Belum ada kursi dipilih';
                return `Kursi ${[...this.selectedSeatCodes].sort().join(', ')}`;
            },
            get roomRateLabel() {
                const dur = Number(this.duration || 1);
                const mult = this.isShared ? ` × ${this.effectiveParticipants} kursi` : '';
                if (dur === 4 && this.rates.sesi_4_jam) return `Paket Sesi 4 Jam${mult}`;
                if (dur === 8 && this.rates.seharian_8_jam) return `Paket Seharian 8 Jam${mult}`;
                return `Sewa Ruang (${dur} Jam${mult})`;
            },
            get roomSubtotal() {
                const dur = Number(this.duration || 1);
                let unitTotal = Number(this.rates.per_jam || 0) * dur;
                if (dur === 4 && this.rates.sesi_4_jam) unitTotal = Number(this.rates.sesi_4_jam);
                else if (dur === 8 && this.rates.seharian_8_jam) unitTotal = Number(this.rates.seharian_8_jam);
                return unitTotal * (this.isShared ? this.effectiveParticipants : 1);
            },
            addonQty(key) {
                return Number(this.addonQuantities[key] || 0);
            },
            changeAddonQty(item, delta) {
                const next = Math.max(0, this.addonQty(item.key) + delta);
                this.addonQuantities = { ...this.addonQuantities, [item.key]: next };
            },
            get selectedAddonsList() {
                return this.addonMenus
                    .filter((item) => this.addonQty(item.key) > 0)
                    .map((item) => ({ ...item, qty: this.addonQty(item.key) }));
            },
            get totalAddonQty() {
                return this.selectedAddonsList.reduce((s, a) => s + a.qty, 0);
            },
            get addonsTotal() {
                return this.selectedAddonsList.reduce((s, a) => s + Number(a.price) * a.qty, 0);
            },
            get addonsSummaryLabel() {
                if (!this.selectedAddonsList.length) return 'Tanpa add-on';
                return this.selectedAddonsList.map((a) => `${a.name} × ${a.qty}`).join(', ');
            },
            get taxAmount() {
                return Math.round((this.roomSubtotal + this.addonsTotal) * (this.taxPct / 100));
            },
            get grandTotal() {
                return Math.max(0, this.roomSubtotal + this.addonsTotal + this.taxAmount);
            },
            onStartHourChange() {
                if (!this.startHour) {
                    this.endHour = '';
                    this.duration = 0;
                    return;
                }
                const ends = this.availableEndHours;
                if (!ends.length) {
                    this.endHour = '';
                    this.duration = 0;
                    return;
                }
                const chosenEnd = ends.includes(Number(this.endHour)) ? Number(this.endHour) : ends[0];
                this.endHour = String(chosenEnd);
                this.duration = chosenEnd - Number(this.startHour);
                this.refreshAvailability();
            },
            onEndHourChange() {
                if (!this.startHour || !this.endHour) {
                    this.duration = 0;
                    return;
                }
                this.duration = Math.max(0, Number(this.endHour) - Number(this.startHour));
                this.refreshAvailability();
            },
            toggleSeat(seat) {
                if (seat.booked) return;
                if (this.selectedSeatIds.includes(seat.id)) {
                    this.selectedSeatIds = this.selectedSeatIds.filter((id) => id !== seat.id);
                    this.selectedSeatCodes = this.selectedSeatCodes.filter((c) => c !== seat.code);
                } else {
                    this.selectedSeatIds = [...this.selectedSeatIds, seat.id];
                    this.selectedSeatCodes = [...this.selectedSeatCodes, seat.code];
                }
                this.participants = Math.max(1, this.selectedSeatIds.length);
            },
            async refreshAvailability() {
                this.loadingAvailability = true;
                this.submitError = '';
                try {
                    const params = new URLSearchParams({
                        date: this.date,
                        duration: String(this.duration || 1),
                    });
                    if (this.startHour) params.set('start_hour', String(this.startHour));
                    const res = await fetch(`${this.availabilityUrl}?${params.toString()}`, {
                        headers: { 'Accept': 'application/json' },
                    });
                    if (!res.ok) return;
                    const json = await res.json();
                    const avail = json?.data?.availability;
                    if (!avail) return;

                    this.timeSlots = avail.time_slots || [];
                    this.seatZones = avail.seat_zones || [];

                    const openValues = new Set(this.displayTimeSlots.filter((s) => !s.reserved).map((s) => Number(s.value)));
                    if (!this.startHour || !openValues.has(Number(this.startHour))) {
                        const firstOpen = this.displayTimeSlots.find((s) => !s.reserved);
                        if (firstOpen) {
                            this.startHour = String(firstOpen.value);
                            this.endHour = String(firstOpen.value + 1);
                            this.duration = 1;
                        } else {
                            this.startHour = '';
                            this.endHour = '';
                            this.duration = 0;
                        }
                    }

                    if (this.isShared) {
                        const bookedIds = new Set();
                        const idToCode = {};
                        this.seatZones.forEach((z) => {
                            [...z.top, ...z.bottom].forEach((s) => {
                                idToCode[s.id] = s.code;
                                if (s.booked) bookedIds.add(s.id);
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
            async proceedToPayment() {
                this.submitError = '';
                if (!this.startHour || !this.duration) {
                    this.submitError = 'Silakan pilih jam mulai dan durasi yang tersedia terlebih dahulu.';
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
                    const res = await fetch(this.checkoutUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content || '',
                        },
                        body: JSON.stringify({
                            date: this.date,
                            start_hour: Number(this.startHour),
                            duration: Number(this.duration),
                            participants: this.effectiveParticipants,
                            seat_ids: this.isShared ? this.selectedSeatIds : [],
                            bonus_id: this.bonusId ? Number(this.bonusId) : null,
                            addons: this.selectedAddonsList.map((a) => (a.type === 'paket'
                                ? { id_paket_menu: Number(a.id), qty: Number(a.qty) }
                                : { id_menu: Number(a.id), qty: Number(a.qty) }
                            )),
                            notes: this.notes || null,
                            agree_snk: this.agreeSnk,
                        }),
                    });

                    const json = await res.json().catch(() => ({}));
                    if (!res.ok || !json.ok) {
                        const fieldErrors = json?.errors || json?.error?.fields || {};
                        const firstErr = Object.values(fieldErrors).flat()[0];
                        this.submitError = firstErr || json?.error?.message || json?.message || 'Gagal menyimpan booking ruangan.';
                        return;
                    }

                    if (json.redirect_url) {
                        window.location.href = json.redirect_url;
                    }
                } catch (e) {
                    this.submitError = 'Terjadi gangguan koneksi. Silakan coba lagi.';
                } finally {
                    this.submitting = false;
                }
            }
        };
    }
</script>
@endpush
