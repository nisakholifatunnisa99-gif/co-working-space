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
    $pointValueRp = (int) ($aturanPoin?->nilai_rupiah_per_poin ?? 100);
    $maxPointPct = (int) ($aturanPoin?->maksimal_persen_potong ?? 100);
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
                Lengkapi tanggal, jam, durasi (1–8 jam), jumlah peserta, {{ $isShared ? 'pilihan kursi pada denah zona,' : '' }} dan tambahan menu atau paket add-on opsional.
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
                        class="group inline-flex items-center justify-center gap-2 pl-2 pr-4 py-1.5 rounded-full border border-[#C3E69A] bg-white hover:bg-[#F7FAF1] hover:border-[#94DD22] text-xs font-sans font-bold text-[#1B3800] shadow-2xs transition-all duration-200 active:scale-95 shrink-0"
                    >
                        <span class="w-6 h-6 rounded-full bg-[#F4F6EE] group-hover:bg-[#94DD22] text-[#1B3800] flex items-center justify-center transition-colors shrink-0">
                            <iconify-icon icon="lucide:arrow-left" width="13" height="13" class="block transition-transform duration-200 group-hover:-translate-x-0.5"></iconify-icon>
                        </span>
                        <span>Ganti Ruangan</span>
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
                        </div>

                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-[#94DD22]/30 text-[#1B3800] text-xs font-bold shrink-0">
                            <iconify-icon icon="lucide:users" width="14" height="14"></iconify-icon>
                            {{ $space->pax_badge }}
                        </span>
                    </div>

                    {{-- Fasilitas Ruangan dalam Container Rounded --}}
                    @if (!empty($space->facilities))
                        <div class="rounded-2xl border border-[#C3E69A]/80 bg-[#F8FAF4] p-4 space-y-2.5">
                            <div class="flex items-center gap-2 text-[#1B3800]">
                                <iconify-icon icon="lucide:sparkles" width="15" height="15" class="text-[#6da813] shrink-0"></iconify-icon>
                                <span class="font-sans text-xs font-extrabold tracking-wide uppercase">Fasilitas Ruangan</span>
                            </div>
                            <div class="flex flex-wrap gap-2">
                                @foreach ($space->facilities as $fac)
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white border border-[#C3E69A]/80 font-body text-xs font-semibold text-[#1B3800] shadow-2xs">
                                        <iconify-icon icon="lucide:check" width="13" height="13" class="text-[#6da813] shrink-0"></iconify-icon>
                                        <span>{{ $fac }}</span>
                                    </span>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    {{-- Menu Gratis Bawaan Ruangan (Gratis Rp0) --}}
                    <div class="rounded-2xl border border-[#94DD22]/75 bg-gradient-to-br from-[#F7FAF1] to-[#EBF9D2]/70 p-4 space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex items-center gap-2 text-[#1B3800]">
                                <span class="w-7 h-7 rounded-lg bg-[#1B3800] text-[#94DD22] flex items-center justify-center shrink-0">
                                    <iconify-icon icon="lucide:gift" width="15" height="15"></iconify-icon>
                                </span>
                                <div>
                                    <span class="block font-sans text-xs font-extrabold tracking-wide uppercase">Menu Gratis Bawaan Ruangan</span>
                                    <span class="block font-body text-[11px] text-slate-600">
                                        {{ count($bonusOptions) > 1 ? 'Pilih 1 menu komplimen gratis yang Anda inginkan' : 'Otomatis Anda dapatkan saat memesan ruangan ini' }}
                                    </span>
                                </div>
                            </div>
                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-[#94DD22] text-[#1B3800] font-sans text-[10px] font-extrabold uppercase tracking-wide">
                                <iconify-icon icon="lucide:badge-check" width="12" height="12"></iconify-icon>
                                <span>Gratis Rp0</span>
                            </span>
                        </div>

                        @if (count($bonusOptions) > 0)
                            <div class="grid grid-cols-1 {{ count($bonusOptions) > 1 ? 'sm:grid-cols-2' : '' }} gap-2.5">
                                @foreach ($bonusOptions as $bonus)
                                    <div
                                        @if (count($bonusOptions) > 1)
                                            role="button"
                                            tabindex="0"
                                            @click="bonusId = @js((string) $bonus['id'])"
                                            @keydown.enter.prevent="bonusId = @js((string) $bonus['id'])"
                                            :class="String(bonusId) === @js((string) $bonus['id']) ? 'border-2 border-[#1B3800] bg-white shadow-xs' : 'border border-[#C3E69A] bg-white/80 hover:border-[#94DD22]'"
                                            class="rounded-xl p-3 flex items-center gap-3 transition-all cursor-pointer"
                                        @else
                                            class="rounded-xl border border-[#C3E69A] bg-white p-3 flex items-center gap-3 shadow-2xs"
                                        @endif
                                    >
                                        <img
                                            src="{{ $bonus['image'] }}"
                                            alt="{{ $bonus['name'] }}"
                                            class="w-12 h-12 rounded-xl object-cover border border-slate-200 shrink-0"
                                        >
                                        <div class="min-w-0 flex-1">
                                            <div class="flex items-center justify-between gap-2">
                                                <p class="font-sans text-xs sm:text-sm font-extrabold text-[#1B3800] truncate">
                                                    {{ $bonus['name'] }}
                                                </p>
                                                <span
                                                    class="px-2 py-0.5 rounded-full bg-[#E2F4C7] text-[#1B3800] font-sans text-[10px] font-extrabold shrink-0"
                                                    x-text="`${isShared ? ({{ (int) $bonus['qty_unit'] }} * effectiveParticipants) : {{ (int) $bonus['qty_unit'] }}}× Gratis`"
                                                ></span>
                                            </div>
                                            <p class="mt-0.5 font-body text-[11px] text-slate-500 line-clamp-1">
                                                {{ $bonus['description'] }}
                                            </p>
                                            <div class="mt-1 flex flex-wrap items-center gap-2 text-[11px] font-body">
                                                <span class="font-semibold text-[#5b8e09]">
                                                    {{ $bonus['qty_unit'] }}× per {{ $bonus['unit_label'] }}
                                                </span>
                                                @if (!empty($bonus['normal_price']))
                                                    <span class="text-slate-400 line-through">
                                                        Rp{{ number_format((int) $bonus['normal_price'], 0, ',', '.') }}
                                                    </span>
                                                @endif
                                                <span class="font-bold text-[#1B3800]">Rp0</span>
                                            </div>
                                        </div>
                                        @if (count($bonusOptions) > 1)
                                            <span
                                                :class="String(bonusId) === @js((string) $bonus['id']) ? 'bg-[#1B3800] text-[#94DD22] border-[#1B3800]' : 'bg-white text-transparent border-slate-300'"
                                                class="w-5 h-5 rounded-full border flex items-center justify-center shrink-0 transition-colors"
                                            >
                                                <iconify-icon icon="lucide:check" width="12" height="12"></iconify-icon>
                                            </span>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <div class="rounded-xl border border-[#C3E69A] bg-white p-3 flex items-center gap-3 shadow-2xs">
                                <span class="w-11 h-11 rounded-xl bg-[#F4F6EE] text-[#1B3800] flex items-center justify-center shrink-0 border border-[#C3E69A]/70">
                                    <iconify-icon icon="lucide:cup-soda" width="20" height="20"></iconify-icon>
                                </span>
                                <div class="min-w-0 flex-1">
                                    <p class="font-sans text-xs sm:text-sm font-extrabold text-[#1B3800]">
                                        Free Flow Air Mineral
                                    </p>
                                    <p class="mt-0.5 font-body text-[11px] text-slate-500">
                                        Termasuk otomatis untuk setiap pemesanan ruangan ini · <strong>Gratis Rp0</strong>.
                                    </p>
                                </div>
                            </div>
                        @endif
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

                    {{-- 2. PILIH JAM (MULAI S/D SELESAI) & DURASI (OTOMATIS) --}}
                    <div class="grid grid-cols-1 sm:grid-cols-12 gap-4 items-start">
                        <div class="sm:col-span-7">
                            <span class="block text-[11px] font-bold tracking-wider uppercase text-[#1B3800] mb-1.5">
                                PILIH JAM (WIB)
                            </span>

                            <div class="grid grid-cols-[1fr_auto_1fr] items-center gap-2">
                                {{-- Custom Dropdown Jam Mulai (Slot Reserved Abu-abu Jelas) --}}
                                <div class="relative" @click.outside="timeOpen = false">
                                    <button
                                        id="booking-start-hour"
                                        type="button"
                                        @click="timeOpen = !timeOpen"
                                        :aria-expanded="timeOpen"
                                        class="w-full px-3.5 py-2.5 rounded-full border border-slate-300 bg-white hover:border-[#94DD22] flex items-center justify-between gap-1.5 font-body text-xs sm:text-sm font-medium text-[#1B3800] transition-colors cursor-pointer"
                                    >
                                        <span class="truncate" :class="!startHour && 'text-slate-400 font-normal'" x-text="startHour ? `${String(startHour).padStart(2, '0')}:00 WIB` : 'Jam mulai'"></span>
                                        <iconify-icon icon="lucide:chevron-down" width="15" height="15" :class="timeOpen && 'rotate-180'" class="shrink-0 text-slate-500 transition-transform duration-200"></iconify-icon>
                                    </button>

                                    <div
                                        x-cloak
                                        x-show="timeOpen"
                                        x-transition
                                        class="absolute left-0 right-0 top-[46px] z-30 rounded-xl border border-[#1B3800]/50 bg-white shadow-xl overflow-hidden max-h-60 overflow-y-auto"
                                    >
                                        <template x-for="slot in displayTimeSlots" :key="slot.value">
                                            <div>
                                                <template x-if="slot.reserved">
                                                    <div class="flex items-center justify-between gap-2 px-3.5 py-2.5 bg-slate-200/90 border-b border-slate-300/70 text-xs text-slate-500 cursor-not-allowed select-none">
                                                        <span class="font-semibold" x-text="`${slot.hour} WIB`"></span>
                                                        <span class="px-2 py-0.5 rounded-full bg-slate-300/80 font-sans text-[10px] font-bold text-slate-600" x-text="slotReasonLabel(slot.reason)"></span>
                                                    </div>
                                                </template>
                                                <template x-if="!slot.reserved">
                                                    <button
                                                        type="button"
                                                        @click="selectStartHour(slot.value)"
                                                        :class="String(startHour) === String(slot.value) ? 'bg-[#D7F59E]/60 font-bold' : 'bg-white hover:bg-[#F4F6EE]'"
                                                        class="w-full flex items-center justify-between gap-2 px-3.5 py-2.5 border-b border-slate-100 last:border-b-0 text-xs text-[#1B3800] cursor-pointer transition-colors text-left"
                                                    >
                                                        <span class="font-semibold" x-text="`${slot.hour} WIB`"></span>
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
                                        <option
                                            :value="String(h)"
                                            x-text="`${String(h).padStart(2, '0')}:00 WIB`"
                                        ></option>
                                    </template>
                                </select>
                            </div>

                            <span class="block mt-1 text-[10px] text-slate-500">
                                *Pilih jam mulai s/d jam selesai (maksimal 8 jam)
                            </span>
                            <p x-cloak x-show="timeWarning" class="mt-1 text-[11px] font-medium text-red-600" x-text="timeWarning"></p>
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
                                <span
                                    x-cloak
                                    x-show="(duration === 4 && @js(!empty($space->rates['sesi_4_jam']))) || (duration === 8 && @js(!empty($space->rates['seharian_8_jam'])))"
                                    class="px-2.5 py-0.5 rounded-full bg-[#D7F59E] text-[#1B3800] text-[10px] font-extrabold"
                                    x-text="duration === 4 ? 'Paket Sesi 4 Jam' : 'Paket Seharian 8 Jam'"
                                ></span>
                            </div>
                            <span class="block mt-1 text-[10px] text-slate-500">
                                Terisi otomatis sesuai jam yang dipilih
                            </span>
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
                
                        
                    @endif

                    {{-- 5. TAMBAHAN MENU & PAKET ADD-ON BERBAYAR (OPSIONAL) --}}
                    <div class="pt-4 border-t border-slate-200">
                        <div class="rounded-2xl border border-[#C3E69A] bg-gradient-to-br from-[#F8FAF4] via-white to-[#EFF9DC]/65 p-4 sm:p-5 space-y-3.5 shadow-2xs">
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                                <div class="flex items-start gap-3.5 min-w-0">
                                    <span class="w-11 h-11 rounded-2xl bg-[#1B3800] text-[#94DD22] flex items-center justify-center shrink-0 shadow-xs">
                                        <iconify-icon icon="lucide:utensils-crossed" width="20" height="20"></iconify-icon>
                                    </span>
                                    <div class="min-w-0">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <p class="font-sans text-sm sm:text-base font-extrabold text-[#1B3800]">
                                                Tambahan Menu Add-on Berbayar (Opsional)
                                            </p>
                                            <span
                                                x-cloak
                                                x-show="savedAddons.length > 0"
                                                x-text="`${totalAddonQty} item dipilih`"
                                                class="px-2.5 py-0.5 rounded-full bg-[#94DD22] text-[#1B3800] font-sans text-[10px] font-extrabold"
                                            ></span>
                                        </div>
                                        <p class="mt-0.5 font-body text-xs text-slate-600 leading-relaxed">
                                            Lengkapi sesi kerjamu dengan <strong>Menu Satuan</strong> atau <strong>Paket Bundling Hemat</strong> — digabung dalam 1 pembayaran &amp; langsung diantar ke {{ $isShared ? 'kursimu' : 'ruanganmu' }}.
                                        </p>
                                    </div>
                                </div>

                                <button
                                    @click="goToAddons()"
                                    type="button"
                                    class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-full bg-[#1B3800] hover:bg-[#274f02] text-white font-sans text-xs font-bold shadow-xs transition-all cursor-pointer active:scale-95 shrink-0"
                                >
                                    <iconify-icon icon="lucide:plus-circle" width="15" height="15" class="text-[#94DD22] shrink-0"></iconify-icon>
                                    <span x-text="savedAddons.length > 0 ? 'Ubah / Tambah Add-on' : 'Pilih Menu & Paket'">Pilih Menu &amp; Paket</span>
                                    <iconify-icon icon="lucide:arrow-right" width="14" height="14" class="shrink-0"></iconify-icon>
                                </button>
                            </div>

                            {{-- Preview Item Add-on Terpilih --}}
                            <div x-cloak x-show="savedAddons.length > 0" class="pt-3 border-t border-[#C3E69A]/70 space-y-2">
                                <div class="flex items-center justify-between text-[11px] font-sans font-bold text-[#1B3800]">
                                    <span>Daftar Add-on Dipilih:</span>
                                    <span class="text-[#5b8e09]" x-text="`Total Add-on: ${formatRupiah(addonsTotal)}`"></span>
                                </div>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                    <template x-for="item in savedAddons" :key="item.key || `${item.type || 'menu'}-${item.id}`">
                                        <div class="rounded-xl border border-[#C3E69A] bg-white px-3 py-2 flex items-center justify-between gap-2 shadow-2xs">
                                            <div class="min-w-0">
                                                <div class="flex items-center gap-1.5">
                                                    <span
                                                        x-show="item.type === 'paket'"
                                                        class="px-1.5 py-0.5 rounded-md bg-[#E2F4C7] text-[#1B3800] font-sans text-[9px] font-extrabold uppercase shrink-0"
                                                    >Paket</span>
                                                    <p x-text="item.name" class="font-sans text-xs font-bold text-[#1B3800] truncate"></p>
                                                </div>
                                                <p class="font-body text-[11px] text-slate-500 mt-0.5">
                                                    <span x-text="`${item.qty || 1}× ${formatRupiah(item.price)}`"></span>
                                                    <span class="font-bold text-[#1B3800]" x-text="` · ${formatRupiah(Number(item.price) * Number(item.qty || 1))}`"></span>
                                                </p>
                                            </div>
                                            <button
                                                type="button"
                                                @click="removeAddon(item.key || `${item.type || 'menu'}-${item.id}`)"
                                                title="Hapus add-on"
                                                class="w-6 h-6 rounded-full bg-slate-100 hover:bg-red-50 text-slate-500 hover:text-red-600 flex items-center justify-center shrink-0 transition-colors cursor-pointer"
                                            >
                                                <iconify-icon icon="lucide:x" width="13" height="13"></iconify-icon>
                                            </button>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </div>
                    </div>

                </div>
            </div>

            {{-- ================= KOLOM KANAN: RINGKASAN PEMBELIAN ================= --}}
            <aside class="xl:col-span-4 xl:sticky xl:top-6">
                <div class="rounded-3xl border border-slate-200 bg-white p-5 sm:p-6 shadow-xs space-y-4 xl:max-h-[calc(100vh-6rem)] xl:overflow-y-auto">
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
                        <div class="flex items-start justify-between gap-3">
                            <span class="text-slate-500">Menu Gratis</span>
                            <span x-text="selectedBonusLabel" class="font-bold text-[#5b8e09] text-right"></span>
                        </div>
                        <div class="flex items-start justify-between gap-3">
                            <span class="text-slate-500">Add-on Menu &amp; Paket</span>
                            <span x-text="fnbSummaryName" class="font-bold text-[#1B3800] text-right"></span>
                        </div>
                    </div>

                    {{-- Gunakan Poin (Ditampilkan Menonjol di Ringkasan Pembelian) --}}
                    <div class="rounded-2xl border-2 border-[#94DD22]/75 bg-gradient-to-br from-[#F4F6EE] to-[#E9F9CE]/65 p-3.5 space-y-2.5 shadow-2xs">
                        <div class="flex items-center justify-between gap-2.5">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <span class="w-9 h-9 rounded-xl bg-[#1B3800] text-[#94DD22] flex items-center justify-center shrink-0 shadow-xs">
                                    <iconify-icon icon="lucide:coins" width="18" height="18"></iconify-icon>
                                </span>
                                <div class="min-w-0">
                                    <span class="block font-sans text-xs font-extrabold text-[#1B3800]">Gunakan Poin?</span>
                                    <span class="block font-body text-[11px] text-slate-600">
                                        Saldo: <strong class="text-[#1B3800]">{{ $availablePoints }} poin</strong>
                                        &middot; 1 poin = Rp{{ number_format($pointValueRp, 0, ',', '.') }}
                                    </span>
                                </div>
                            </div>

                            <button
                                type="button"
                                @click="toggleUsePoints()"
                                :disabled="maxAllowedPoints === 0"
                                :class="usePoints ? 'bg-[#1B3800] text-[#94DD22] border-[#1B3800]' : 'bg-white text-[#1B3800] border-[#1B3800]/25 hover:border-[#1B3800]'"
                                class="px-3.5 py-1.5 rounded-full border font-sans text-[11px] font-extrabold transition-all disabled:opacity-40 cursor-pointer shrink-0 shadow-2xs"
                                x-text="usePoints ? 'Aktif ✓' : 'Pakai Poin'"
                            ></button>
                        </div>

                        <div x-cloak x-show="usePoints && maxAllowedPoints > 0" x-transition class="rounded-xl bg-white/95 border border-[#C3E69A] p-3 space-y-2">
                            <div class="flex items-center gap-2">
                                <input
                                    x-model="pointsToUse"
                                    type="number"
                                    min="0"
                                    :max="maxAllowedPoints"
                                    step="1"
                                    placeholder="0"
                                    class="w-full px-3 py-1.5 rounded-lg border bg-white font-mono text-xs font-bold text-[#1B3800] focus:outline-none"
                                    :class="pointError ? 'border-red-400 focus:border-red-500' : 'border-slate-300 focus:border-[#94DD22]'"
                                >
                                <button
                                    type="button"
                                    @click="useMaxPoints()"
                                    class="px-3 py-1.5 rounded-lg bg-[#94DD22] hover:bg-[#83CA10] text-[#1B3800] font-sans text-[11px] font-extrabold shrink-0 cursor-pointer transition-colors"
                                >
                                    Pakai Maks
                                </button>
                            </div>
                            <p x-cloak x-show="pointError !== ''" x-text="pointError" class="font-body text-[11px] font-semibold text-red-600"></p>
                            <div class="flex items-center justify-between gap-2 text-[10px] font-body">
                                <span class="text-slate-500" x-text="`Maks ${maxAllowedPoints} poin ({{ $maxPointPct >= 100 ? 'bisa sampai Gratis Rp0' : $maxPointPct . '%' }})`"></span>
                                <span x-show="pointDiscount > 0" class="font-bold text-[#1B3800]" x-text="`Hemat ${formatRupiah(pointDiscount)}`"></span>
                            </div>
                        </div>

                        @if ($availablePoints <= 0)
                            <p class="font-body text-[10px] text-slate-500">
                                Belum ada saldo poin tersedia untuk ditukarkan.
                            </p>
                        @endif
                    </div>

                    <div class="pt-3 border-t border-slate-200 space-y-2 font-body text-xs">
                        <div class="flex items-center justify-between text-slate-600">
                            <span x-text="roomRateLabel"></span>
                            <span x-text="formatRupiah(roomSubtotal)" class="font-bold text-[#1B3800]"></span>
                        </div>
                        <div class="flex items-center justify-between text-slate-600">
                            <span>Add-on Menu &amp; Paket</span>
                            <span x-text="formatRupiah(fnbAndAddonTotal)" class="font-bold text-[#1B3800]"></span>
                        </div>
                        <div x-cloak x-show="pointDiscount > 0" class="flex items-center justify-between text-[#5b8e09]">
                            <span x-text="`Diskon Poin (${appliedPoints} poin)`"></span>
                            <span x-text="`- ${formatRupiah(pointDiscount)}`" class="font-bold"></span>
                        </div>
                        <div class="flex items-center justify-between text-slate-600">
                            <span>Pajak ({{ $persenPajak }}%)</span>
                            <span x-text="formatRupiah(taxAmount)" class="font-bold text-[#1B3800]"></span>
                        </div>
                    </div>

                    <div class="pt-3 border-t border-slate-200 flex items-center justify-between">
                        <span class="font-sans text-sm font-extrabold text-[#1B3800]">Total</span>
                        <span x-text="formatRupiah(grandTotal)" class="font-sans text-2xl font-extrabold text-[#1B3800]"></span>
                    </div>

                    <div
                        x-cloak
                        x-show="grandTotal === 0 && appliedPoints > 0"
                        class="p-3 rounded-xl border border-[#94DD22] bg-[#F7FAF1] text-[11px] font-body font-semibold text-[#1B3800] flex items-center gap-2"
                    >
                        <iconify-icon icon="lucide:sparkles" width="15" height="15" class="text-[#5b8e09] shrink-0"></iconify-icon>
                        <span>Pesanan <strong>GRATIS (Rp0)</strong> dari potongan poin — langsung terkonfirmasi tanpa pembayaran Midtrans.</span>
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
                        :disabled="submitting || pointError !== ''"
                        type="button"
                        class="w-full py-3 px-6 rounded-full bg-[#1B3800] hover:bg-[#274f02] disabled:opacity-60 text-white font-sans font-bold text-xs sm:text-sm inline-flex items-center justify-center gap-2 shadow-sm transition-all cursor-pointer active:scale-95"
                    >
                        <span x-show="!submitting" x-text="grandTotal === 0 && appliedPoints > 0 ? 'Konfirmasi Booking Gratis (Poin)' : 'Pesan Sekarang'">Pesan Sekarang</span>
                        <span x-cloak x-show="submitting">Memproses Pesanan...</span>
                        <iconify-icon x-show="!submitting" icon="lucide:arrow-right" width="16" height="16" class="shrink-0"></iconify-icon>
                    </button>

                    <p class="text-center font-body text-[11px] text-slate-500" x-text="grandTotal === 0 && appliedPoints > 0 ? 'Total Rp0 — langsung lunas & terkonfirmasi tanpa Midtrans' : 'Slot & poin ditahan selama 15 menit hingga pembayaran selesai'">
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
                        <p><strong>Menu Gratis:</strong> <span class="font-semibold text-[#5b8e09]" x-text="selectedBonusLabel"></span></p>
                        <template x-if="(createdBooking?.addons?.length || confirmedAddons.length) > 0">
                            <div class="pt-1">
                                <p class="font-bold text-[#1B3800]">Add-on Menu &amp; Paket:</p>
                                <ul class="mt-1 space-y-1 pl-1">
                                    <template x-for="(ad, aIdx) in (createdBooking?.addons?.length ? createdBooking.addons : confirmedAddons)" :key="aIdx">
                                        <li class="flex items-center justify-between gap-2 text-[11px]">
                                            <span class="text-slate-700" x-text="`• ${ad.qty}× ${ad.name}`"></span>
                                            <span class="font-semibold text-[#1B3800] shrink-0" x-text="formatRupiah(ad.subtotal)"></span>
                                        </li>
                                    </template>
                                </ul>
                            </div>
                        </template>
                        <template x-if="(createdBooking?.addons?.length || confirmedAddons.length) === 0">
                            <p><strong>Add-on Menu &amp; Paket:</strong> <span class="text-slate-500">Tanpa add-on</span></p>
                        </template>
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
                                :href="createdBooking?.pay_url ? `${createdBooking.pay_url}?auto_pay=1` : '#'"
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
                                Lihat Struk Booking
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
        const bonusOptions = @json($bonusOptions);
        const availablePoints = @json((int) $availablePoints);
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
            startHour: Array.isArray(savedDraft?.selected_hours) && savedDraft.selected_hours.length
                ? String(savedDraft.selected_hours[0])
                : (hasInitialHour ? String(initialHour) : ''),
            endHour: Array.isArray(savedDraft?.selected_hours) && savedDraft.selected_hours.length
                ? String(savedDraft.selected_hours[0] + Number(savedDraft?.duration || savedDraft.selected_hours.length || 1))
                : (hasInitialHour ? String(initialHour + 1) : ''),
            duration: Array.isArray(savedDraft?.selected_hours) && savedDraft.selected_hours.length
                ? Number(savedDraft?.duration || savedDraft.selected_hours.length)
                : (hasInitialHour ? 1 : 0),
            participants: Number(savedDraft?.participants || 1),
            selectedSeatIds: Array.isArray(savedDraft?.selected_seat_ids)
                ? savedDraft.selected_seat_ids
                : ((isShared && initialSeatId) ? [initialSeatId] : []),
            selectedSeatCodes: Array.isArray(savedDraft?.selected_seat_codes)
                ? savedDraft.selected_seat_codes
                : ((isShared && initialSeatCode) ? [initialSeatCode] : []),
            selectedZone: initialZones[0]?.title || 'Ruang Private',
            bonusId: savedDraft?.bonus_id ?? (bonusOptions[0]?.id ? String(bonusOptions[0].id) : ''),
            pointsToUse: Number(savedDraft?.points_to_use || 0) > 0 ? String(Number(savedDraft?.points_to_use || 0)) : '',
            usePoints: Number(savedDraft?.points_to_use || 0) > 0,
            agreeSnk: false,
            savedAddons,
            submitting: false,
            submitError: '',
            confirmOpen: false,
            createdBooking: null,
            confirmedAddons: [],
            idempotencyKey: `web-${Date.now()}-${Math.random().toString(36).slice(2, 10)}`,

            init() {
                if (savedDraft?.raw_date && savedDraft.raw_date !== @json($availability['date'])) {
                    this.refreshAvailability();
                }
            },

            formatRupiah(n) { return 'Rp' + new Intl.NumberFormat('id-ID').format(Number(n) || 0); },

            slotReasonLabel(reason) {
                if (reason === 'lewat') return 'Sudah Lewat';
                if (reason === 'maintenance') return 'Maintenance';
                if (reason === 'tutup') return 'Tutup';
                return 'Reserved';
            },

            selectStartHour(val) {
                this.startHour = String(val);
                this.timeOpen = false;
                this.onStartHourChange();
            },

            get formattedDate() {
                if (!this.date) return '-';
                return new Date(this.date + 'T00:00:00').toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });
            },

            get effectiveParticipants() {
                return this.isShared ? Math.max(1, this.selectedSeatIds.length) : Math.max(1, Number(this.participants || 1));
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

            onStartHourChange() {
                this.timeWarning = '';
                if (!this.startHour) {
                    this.endHour = '';
                    this.selectedHours = [];
                    this.duration = 0;
                    return;
                }
                const start = Number(this.startHour);
                const ends = this.availableEndHours;
                if (!ends.length) {
                    this.endHour = '';
                    this.selectedHours = [];
                    this.duration = 0;
                    return;
                }
                const currentEnd = Number(this.endHour);
                const chosenEnd = ends.includes(currentEnd) ? currentEnd : ends[0];
                this.endHour = String(chosenEnd);
                this.duration = chosenEnd - start;
                this.selectedHours = Array.from({ length: this.duration }, (_, i) => start + i);
                this.refreshAvailability();
            },

            onEndHourChange() {
                this.timeWarning = '';
                if (!this.startHour || !this.endHour) {
                    this.selectedHours = [];
                    this.duration = 0;
                    return;
                }
                const start = Number(this.startHour);
                const end = Number(this.endHour);
                if (end <= start) {
                    this.selectedHours = [];
                    this.duration = 0;
                    return;
                }
                this.duration = end - start;
                this.selectedHours = Array.from({ length: this.duration }, (_, i) => start + i);
                this.refreshAvailability();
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
                if (!b) return 'Free Flow Air Mineral (Gratis Rp0)';
                const qty = this.isShared ? b.qty_unit * this.effectiveParticipants : b.qty_unit;
                return `${qty}× ${b.name} (Gratis Rp0)`;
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

            get totalAddonQty() {
                return this.savedAddons.reduce((s, a) => s + Number(a.qty || 1), 0);
            },

            get addonsTotal() {
                return this.savedAddons.reduce((s, a) => s + Number(a.price) * Number(a.qty || 1), 0);
            },

            get fnbAndAddonTotal() {
                return this.addonsTotal;
            },

            get grossSubtotal() {
                return this.roomSubtotal + this.fnbAndAddonTotal;
            },

            get maxPointsBySubtotal() {
                if (this.grossSubtotal <= 0) return 0;
                const rate = Math.max(1, pointValueRp);
                if (maxPointPct >= 100) {
                    return Math.ceil(this.grossSubtotal / rate);
                }
                const maxDiscountRp = Math.floor(this.grossSubtotal * maxPointPct / 100);
                return Math.floor(maxDiscountRp / rate);
            },

            get maxAllowedPoints() {
                if (availablePoints <= 0) return 0;
                return Math.min(availablePoints, this.maxPointsBySubtotal);
            },

            get rawPointsValue() {
                if (this.pointsToUse === '' || this.pointsToUse === null || this.pointsToUse === undefined) return 0;
                return Number(this.pointsToUse);
            },

            get pointError() {
                if (!this.usePoints) return '';
                if (String(this.pointsToUse ?? '').trim() === '') return '';
                const val = this.rawPointsValue;
                if (!Number.isFinite(val) || val < 0) return 'Jumlah poin tidak boleh negatif.';
                if (!Number.isInteger(val)) return 'Jumlah poin harus berupa angka bulat.';
                if (val > availablePoints) return `Poin yang dimasukkan (${val}) melebihi saldo poin Anda (${availablePoints} poin).`;
                if (val > this.maxPointsBySubtotal) return `Maksimal poin yang dapat dipakai untuk transaksi ini adalah ${this.maxPointsBySubtotal} poin.`;
                return '';
            },

            get appliedPoints() {
                if (!this.usePoints || this.pointError !== '') return 0;
                const val = this.rawPointsValue;
                if (!Number.isFinite(val) || val <= 0) return 0;
                return Math.floor(val);
            },

            get pointDiscount() {
                if (this.appliedPoints <= 0) return 0;
                return Math.min(this.grossSubtotal, this.appliedPoints * Math.max(1, pointValueRp));
            },

            get taxAmount() {
                const taxable = Math.max(0, this.grossSubtotal - this.pointDiscount);
                return Math.round(taxable * taxPct / 100);
            },

            get grandTotal() {
                return Math.max(0, this.grossSubtotal - this.pointDiscount + this.taxAmount);
            },

            get fnbSummaryName() {
                const names = this.savedAddons.map((a) => `${a.name} × ${a.qty || 1}`);
                return names.length ? names.join(', ') : 'Tanpa add-on';
            },

            removeAddon(targetKey) {
                this.savedAddons = this.savedAddons.filter((a) => (a.key || `${a.type || 'menu'}-${a.id}`) !== targetKey);
                sessionStorage.setItem(addonKey, JSON.stringify(this.savedAddons));
            },

            toggleUsePoints() {
                if (this.maxAllowedPoints === 0) return;
                this.usePoints = !this.usePoints;
                this.pointsToUse = this.usePoints ? String(this.maxAllowedPoints) : '';
            },

            useMaxPoints() {
                this.usePoints = this.maxAllowedPoints > 0;
                this.pointsToUse = this.maxAllowedPoints > 0 ? String(this.maxAllowedPoints) : '';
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
                        if (firstOpen) {
                            this.startHour = String(firstOpen.value);
                            this.endHour = String(firstOpen.value + 1);
                            this.selectedHours = [firstOpen.value];
                            this.duration = 1;
                        } else {
                            this.startHour = '';
                            this.endHour = '';
                            this.selectedHours = [];
                            this.duration = 0;
                        }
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

                if (this.pointError !== '') {
                    this.submitError = this.pointError;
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
                            bonus_id: this.bonusId ? Number(this.bonusId) : null,
                            addons: this.savedAddons.map((a) => (a.type === 'paket'
                                ? { id_paket_menu: Number(a.id), qty: Number(a.qty || 1) }
                                : { id_menu: Number(a.id), qty: Number(a.qty || 1) }
                            )),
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

                    this.confirmedAddons = this.savedAddons.map((a) => ({
                        name: a.name,
                        qty: Number(a.qty || 1),
                        subtotal: Number(a.price || 0) * Number(a.qty || 1),
                    }));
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
