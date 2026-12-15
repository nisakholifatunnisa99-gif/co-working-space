@extends('layouts.kasir')

@php
    $roomsPayload = [
        'rooms' => $rooms ?? [],
        'initialRoomId' => $initialRoomId ?? null,
        'initialAvailability' => $initialAvailability ?? null,
        'addonMenus' => $addonMenus ?? [],
        'fnbPackages' => $fnbPackages ?? [],
        'initialMembers' => $initialMembers ?? [],
        'persenPajak' => (float) ($persenPajak ?? 0),
        'todayYmd' => $todayYmd ?? now('Asia/Jakarta')->toDateString(),
        'pointConfig' => $pointConfig ?? [
            'rupiah_per_point' => 100,
            'min_redeem' => 10,
            'max_discount_pct' => 30,
            'nominal_per_point' => 10000,
            'points_per_step' => 1,
        ],
        'storeUrl' => route('kasir.rooms.store'),
        'memberSearchUrl' => route('kasir.members.search'),
    ];
@endphp

@section('title', 'Transaksi Ruangan Kasir — Pangrango Space')

@section('content')
    <script type="application/json" id="kasir-rooms-pos-data">@json($roomsPayload)</script>

    <div
        x-data="{
            rooms: [],
            roomFilter: 'semua',
            selectedRoomId: null,
            availability: null,
            loadingAvailability: false,

            date: '',
            todayYmd: '',
            startHour: null,
            duration: 1,
            participants: 1,
            selectedSeatIds: [],

            bonusId: '',
            paketMenuId: '',
            addonMenus: [],
            fnbPackages: [],
            addonQtyMap: {},
            showAddons: false,

            members: [],
            customerMode: 'walkin',
            namaTamu: '',
            noHpTamu: '',
            emailTamu: '',
            memberQuery: '',
            selectedMember: null,
            searchingMember: false,
            usePoints: false,
            redeemPointsText: '',
            directCheckin: true,
            catatan: '',

            paymentMethod: 'qris',
            uangDiterimaText: '',
            persenPajak: 0,
            pointConfig: { rupiah_per_point: 100, min_redeem: 10, max_discount_pct: 30, nominal_per_point: 10000, points_per_step: 1 },
            storeUrl: '',
            memberSearchUrl: '',

            quote: null,
            quoteError: '',
            idempotencyKey: '',
            submitting: false,
            errorMessage: '',

            generateIdempotencyKey() {
                if (window.crypto && typeof window.crypto.randomUUID === 'function') {
                    return 'room-' + window.crypto.randomUUID();
                }
                return 'room-' + Date.now() + '-' + Math.random().toString(36).slice(2, 10);
            },
            init() {
                this.idempotencyKey = this.generateIdempotencyKey();
                const el = document.getElementById('kasir-rooms-pos-data');
                if (!el) return;
                const data = JSON.parse(el.textContent || '{}');
                this.rooms = Array.isArray(data.rooms) ? data.rooms : [];
                this.selectedRoomId = data.initialRoomId || (this.rooms[0]?.id ?? null);
                this.availability = data.initialAvailability || null;
                this.addonMenus = Array.isArray(data.addonMenus) ? data.addonMenus : [];
                this.fnbPackages = Array.isArray(data.fnbPackages) ? data.fnbPackages : [];
                this.members = Array.isArray(data.initialMembers) ? data.initialMembers : [];
                this.persenPajak = Number(data.persenPajak) || 0;
                this.todayYmd = data.todayYmd || '';
                if (data.pointConfig) this.pointConfig = data.pointConfig;
                this.storeUrl = data.storeUrl || '';
                this.memberSearchUrl = data.memberSearchUrl || '';

                this.date = this.availability?.date || this.todayYmd;
                this.syncDefaultRoomOptions();
                this.pickFirstAvailableSlotAndSeat();
                if (this.selectedRoom) {
                    this.refreshAvailability();
                }
            },
            get filteredRooms() {
                if (this.roomFilter === 'semua') return this.rooms;
                return this.rooms.filter((r) => r.jenis_ruangan === this.roomFilter);
            },
            get selectedRoom() {
                return this.rooms.find((r) => Number(r.id) === Number(this.selectedRoomId)) || null;
            },
            get isShared() {
                return this.selectedRoom?.jenis_ruangan === 'shared';
            },
            get isBookingToday() {
                return this.date === this.todayYmd;
            },
            get effectiveParticipants() {
                return this.isShared ? Math.max(1, this.selectedSeatIds.length) : Math.max(1, this.participants);
            },
            get selectedSeatCodes() {
                if (!this.availability || !Array.isArray(this.availability.seat_zones)) return [];
                const lookup = new Set(this.selectedSeatIds.map(Number));
                const codes = [];
                for (const zone of this.availability.seat_zones) {
                    for (const seat of [...(zone.top || []), ...(zone.bottom || [])]) {
                        if (lookup.has(Number(seat.id))) codes.push(seat.code);
                    }
                }
                return codes;
            },
            get activeAddonsList() {
                return Object.entries(this.addonQtyMap)
                    .map(([id, qty]) => ({ id_menu: Number(id), qty: Number(qty) || 0 }))
                    .filter((row) => row.qty > 0);
            },
            get scheduleLabel() {
                if (this.startHour === null || !this.date) return 'Pilih tanggal & jam';
                const start = String(this.startHour).padStart(2, '0') + ':00';
                const end = String(this.startHour + this.duration).padStart(2, '0') + ':00';
                return `${this.date} · ${start} – ${end} WIB (${this.duration} jam)`;
            },
            get subtotalRuangan() {
                if (this.quote) return Number(this.quote.subtotal_ruangan || 0);
                if (!this.selectedRoom) return 0;
                const rates = this.selectedRoom.rates || {};
                let unit = Number(rates.per_jam || 0) * this.duration;
                if (this.duration === 4 && rates.sesi_4_jam) unit = Number(rates.sesi_4_jam);
                if (this.duration === 8 && rates.seharian_8_jam) unit = Number(rates.seharian_8_jam);
                const mult = this.isShared ? Math.max(1, this.selectedSeatIds.length) : 1;
                return unit * mult;
            },
            get subtotalMenu() {
                if (this.quote) return Number(this.quote.subtotal_menu || 0);
                let total = 0;
                if (this.paketMenuId) {
                    const pkg = this.fnbPackages.find((p) => String(p.id) === String(this.paketMenuId));
                    if (pkg) total += Number(pkg.price || 0);
                }
                for (const row of this.activeAddonsList) {
                    const m = this.addonMenus.find((x) => Number(x.id) === row.id_menu);
                    if (m) total += Number(m.price || 0) * row.qty;
                }
                return total;
            },
            get availablePoints() {
                return this.customerMode === 'member' && this.selectedMember ? Number(this.selectedMember.available_points || 0) : 0;
            },
            get maxUsablePoints() {
                if (this.availablePoints <= 0) return 0;
                const gross = this.subtotalRuangan + this.subtotalMenu;
                const rate = Math.max(1, Number(this.pointConfig.rupiah_per_point) || 100);
                const maxPct = Number(this.pointConfig.max_discount_pct) || 30;
                return Math.min(this.availablePoints, Math.floor(Math.floor(gross * maxPct / 100) / rate));
            },
            get requestedPoints() {
                if (!this.usePoints || this.customerMode !== 'member' || !this.selectedMember) return 0;
                const raw = parseInt(String(this.redeemPointsText || '').replace(/\D+/g, ''), 10) || 0;
                return Math.max(0, Math.min(raw, this.maxUsablePoints));
            },
            get pointDiscount() {
                if (this.quote) return Number(this.quote.nilai_diskon_poin || 0);
                if (this.requestedPoints < this.pointConfig.min_redeem) return 0;
                return this.requestedPoints * (Number(this.pointConfig.rupiah_per_point) || 100);
            },
            get taxAmount() {
                if (this.quote) return Number(this.quote.pajak || 0);
                const base = Math.max(0, this.subtotalRuangan + this.subtotalMenu - this.pointDiscount);
                return Math.round(base * (this.persenPajak / 100));
            },
            get totalPay() {
                if (this.quote) return Number(this.quote.total_bayar || 0);
                return Math.max(0, this.subtotalRuangan + this.subtotalMenu - this.pointDiscount + this.taxAmount);
            },
            get paketTarifLabel() {
                const key = this.quote?.paket_tarif || '';
                if (key === 'sesi_4_jam') return 'Tarif Sesi 4 Jam';
                if (key === 'seharian_8_jam') return 'Tarif Seharian 8 Jam';
                return 'Tarif Per Jam';
            },
            get cashReceivedNumeric() {
                return parseInt(String(this.uangDiterimaText || '').replace(/\D+/g, ''), 10) || 0;
            },
            get cashChange() {
                if (this.paymentMethod !== 'tunai' || this.totalPay === 0) return 0;
                return this.cashReceivedNumeric - this.totalPay;
            },
            get cashInsufficient() {
                return this.paymentMethod === 'tunai' && this.totalPay > 0 && this.uangDiterimaText !== '' && this.cashReceivedNumeric < this.totalPay;
            },
            formatRupiah(n) {
                return 'Rp ' + new Intl.NumberFormat('id-ID').format(Number(n) || 0);
            },
            formatDigits(n) {
                const v = Number(n) || 0;
                return v > 0 ? new Intl.NumberFormat('id-ID').format(v) : '';
            },
            setCashPreset(amount) {
                this.uangDiterimaText = this.formatDigits(amount);
            },
            syncDefaultRoomOptions() {
                const room = this.selectedRoom;
                this.bonusId = room && room.bonus_options?.length > 0 ? String(room.bonus_options[0].id) : '';
                this.participants = 1;
                this.selectedSeatIds = [];
            },
            pickFirstAvailableSlotAndSeat() {
                const slots = this.availability?.time_slots || [];
                const validCurrent = slots.find((s) => Number(s.value) === Number(this.startHour) && !s.reserved);
                if (!validCurrent) {
                    const first = slots.find((s) => !s.reserved);
                    this.startHour = first ? Number(first.value) : null;
                }
                if (this.isShared) {
                    const bookedSet = new Set((this.availability?.booked_seat_ids || []).map(Number));
                    this.selectedSeatIds = this.selectedSeatIds.filter((id) => !bookedSet.has(Number(id)));
                    if (this.selectedSeatIds.length === 0) {
                        for (const zone of (this.availability?.seat_zones || [])) {
                            const free = [...(zone.top || []), ...(zone.bottom || [])].find((s) => !s.booked);
                            if (free) {
                                this.selectedSeatIds = [Number(free.id)];
                                break;
                            }
                        }
                    }
                }
            },
            async selectRoom(room) {
                this.selectedRoomId = room.id;
                this.errorMessage = '';
                this.syncDefaultRoomOptions();
                this.startHour = null;
                await this.refreshAvailability();
            },
            selectHour(slot) {
                if (slot.reserved) return;
                this.startHour = Number(slot.value);
                this.refreshAvailability();
            },
            selectDuration(d) {
                this.duration = d;
                this.refreshAvailability();
            },
            toggleSeat(seat) {
                if (seat.booked) return;
                const id = Number(seat.id);
                const idx = this.selectedSeatIds.indexOf(id);
                if (idx === -1) this.selectedSeatIds.push(id);
                else this.selectedSeatIds.splice(idx, 1);
                this.refreshAvailability();
            },
            adjustAddon(menuId, delta) {
                const current = Number(this.addonQtyMap[menuId] || 0);
                const next = Math.max(0, Math.min(99, current + delta));
                if (next === 0) delete this.addonQtyMap[menuId];
                else this.addonQtyMap[menuId] = next;
                this.refreshAvailability();
            },
            async refreshAvailability() {
                const room = this.selectedRoom;
                if (!room || !room.availability_url) return;
                this.loadingAvailability = true;

                try {
                    const params = new URLSearchParams();
                    if (this.date) params.set('date', this.date);
                    if (this.startHour !== null) params.set('start_hour', String(this.startHour));
                    params.set('duration', String(this.duration));
                    params.set('participants', String(this.effectiveParticipants));
                    if (this.paketMenuId) params.set('paket_menu_id', String(this.paketMenuId));
                    if (this.bonusId) params.set('bonus_id', String(this.bonusId));
                    if (this.customerMode === 'member' && this.selectedMember) {
                        params.set('member_id', String(this.selectedMember.id));
                        if (this.usePoints && this.requestedPoints >= this.pointConfig.min_redeem) {
                            params.set('poin_digunakan', String(this.requestedPoints));
                        }
                    }
                    this.activeAddonsList.forEach((row, idx) => {
                        params.set(`addons[${idx}][id_menu]`, String(row.id_menu));
                        params.set(`addons[${idx}][qty]`, String(row.qty));
                    });

                    const res = await fetch(`${room.availability_url}?${params.toString()}`, {
                        headers: { 'Accept': 'application/json' },
                    });
                    const payload = await res.json();
                    if (payload.ok) {
                        this.availability = payload.availability;
                        this.quote = payload.quote;
                        this.quoteError = payload.quote_error || '';
                        this.pickFirstAvailableSlotAndSeat();
                    }
                } catch (_) {
                } finally {
                    this.loadingAvailability = false;
                }
            },
            selectCustomerMode(mode) {
                this.customerMode = mode;
                if (mode === 'walkin') {
                    this.selectedMember = null;
                    this.usePoints = false;
                    this.redeemPointsText = '';
                }
                this.refreshAvailability();
            },
            selectMember(member) {
                this.selectedMember = member;
                this.namaTamu = member.nama;
                this.noHpTamu = '';
                this.emailTamu = '';
                this.usePoints = false;
                this.redeemPointsText = '';
                this.refreshAvailability();
            },
            async searchMembers() {
                if (this.memberQuery.trim().length < 2) {
                    this.members = [];
                    return;
                }
                this.searchingMember = true;
                try {
                    const res = await fetch(`${this.memberSearchUrl}?q=${encodeURIComponent(this.memberQuery.trim())}`, {
                        headers: { 'Accept': 'application/json' },
                    });
                    const data = await res.json();
                    if (data.ok && Array.isArray(data.members)) this.members = data.members;
                } catch (_) {
                } finally {
                    this.searchingMember = false;
                }
            },
            useMaxPoints() {
                this.usePoints = true;
                this.redeemPointsText = String(this.maxUsablePoints);
                this.refreshAvailability();
            },
            async submitRoomBooking() {
                if (this.submitting || !this.selectedRoom) return;
                this.errorMessage = '';

                if (this.startHour === null) {
                    this.errorMessage = 'Pilih jam mulai yang masih tersedia terlebih dahulu.';
                    return;
                }
                if (this.isShared && this.selectedSeatIds.length === 0) {
                    this.errorMessage = 'Pilih minimal 1 kursi pada denah ruangan Shared.';
                    return;
                }
                if (this.customerMode === 'member' && !this.selectedMember) {
                    this.errorMessage = 'Pilih akun member pelanggan terlebih dahulu atau gunakan mode Tamu Walk-in.';
                    return;
                }
                if (this.cashInsufficient) {
                    this.errorMessage = `Uang diterima kurang dari total tagihan (${this.formatRupiah(this.totalPay)}).`;
                    return;
                }

                this.submitting = true;
                try {
                    const token = document.querySelector('meta[name=csrf-token]')?.getAttribute('content') || '';
                    if (!this.idempotencyKey) {
                        this.idempotencyKey = this.generateIdempotencyKey();
                    }
                    const response = await fetch(this.storeUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': token,
                            'Idempotency-Key': this.idempotencyKey,
                        },
                        body: JSON.stringify({
                            ruangan_id: this.selectedRoom.id,
                            date: this.date,
                            start_hour: this.startHour,
                            duration: this.duration,
                            participants: this.effectiveParticipants,
                            seat_ids: this.isShared ? this.selectedSeatIds : [],
                            paket_menu_id: this.paketMenuId || null,
                            bonus_id: this.bonusId || null,
                            addons: this.activeAddonsList,
                            member_id: this.customerMode === 'member' && this.selectedMember ? this.selectedMember.id : null,
                            nama_tamu: this.namaTamu,
                            no_hp_tamu: this.noHpTamu,
                            email_tamu: this.emailTamu,
                            poin_digunakan: this.usePoints && this.requestedPoints >= this.pointConfig.min_redeem ? this.requestedPoints : 0,
                            payment_method: this.paymentMethod,
                            uang_diterima: this.paymentMethod === 'tunai'
                                ? (this.uangDiterimaText !== '' ? this.cashReceivedNumeric : this.totalPay)
                                : null,
                            direct_checkin: this.isBookingToday && this.directCheckin,
                            catatan: this.catatan,
                        }),
                    });

                    const payload = await response.json().catch(() => ({}));
                    if (!response.ok || !payload.ok) {
                        this.errorMessage = payload.message || 'Gagal mencatat pemesanan ruangan.';
                        this.submitting = false;
                        if (response.status === 409) {
                            this.refreshAvailability();
                        }
                        return;
                    }

                    window.location.href = payload.receipt_url;
                } catch (e) {
                    this.errorMessage = 'Terjadi gangguan koneksi saat menyimpan transaksi ruangan.';
                    this.submitting = false;
                }
            }
        }"
        class="space-y-6"
    >
        {{-- Header --}}
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 pb-4 border-b border-slate-200/80">
            <div>
                <div class="flex items-center gap-2.5 flex-wrap">
                    <h1 class="font-sans text-2xl sm:text-3xl font-extrabold text-[#1B3800] tracking-tight">
                        Transaksi Ruangan
                    </h1>
                    <span class="px-3 py-1 rounded-full bg-[#D7F59E] text-[#1B3800] font-sans text-[11px] font-bold">
                        POS Coworking Space
                    </span>
                </div>
                <p class="mt-0.5 font-body text-xs text-slate-500">{{ $kasirDate }}</p>
            </div>

            <div class="flex items-center gap-2">
                <a
                    href="{{ route('kasir.menu') }}"
                    wire:navigate
                    class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full border border-[#1B3800]/20 bg-[#F4F6EE] hover:bg-[#D7F59E] text-[#1B3800] font-sans text-xs font-bold transition-colors"
                >
                    <iconify-icon icon="lucide:utensils" width="14" height="14" class="block"></iconify-icon>
                    <span>Transaksi Menu</span>
                </a>
                <a
                    href="{{ route('kasir.status', ['tab' => 'ruangan']) }}"
                    wire:navigate
                    class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full border border-slate-200 bg-white hover:bg-[#F4F6EE] text-[#1B3800] font-sans text-xs font-bold transition-colors"
                >
                    <iconify-icon icon="lucide:arrow-left-right" width="14" height="14" class="block"></iconify-icon>
                    <span>Status Ruangan</span>
                </a>
            </div>
        </div>

        @if (empty($rooms))
            <div class="rounded-2xl border border-dashed border-slate-300 bg-[#F4F6EE]/60 p-10 text-center">
                <p class="font-sans text-sm font-bold text-[#1B3800]">Belum ada ruangan aktif yang disetujui</p>
                <p class="mt-1 font-body text-xs text-slate-500">Hubungi Admin/Owner untuk mengaktifkan ruangan coworking terlebih dahulu.</p>
            </div>
        @else
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

                {{-- Kolom Kiri (8 cols): Pilih Ruangan, Jadwal, Denah Kursi, Tamu --}}
                <div class="lg:col-span-8 space-y-5">

                    {{-- 1. Pilih Ruangan --}}
                    <section class="rounded-2xl border border-slate-200 bg-white p-5 space-y-4">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                            <h2 class="font-sans text-base font-extrabold text-[#1B3800]">1. Pilih Ruangan Coworking</h2>
                            <div class="inline-flex items-center gap-1.5">
                                <button @click="roomFilter = 'semua'" :class="roomFilter === 'semua' ? 'bg-[#1B3800] text-white' : 'bg-[#F4F6EE] text-[#1B3800]'" type="button" class="px-3 py-1 rounded-full text-[11px] font-bold cursor-pointer">Semua</button>
                                <button @click="roomFilter = 'shared'" :class="roomFilter === 'shared' ? 'bg-[#1B3800] text-white' : 'bg-[#F4F6EE] text-[#1B3800]'" type="button" class="px-3 py-1 rounded-full text-[11px] font-bold cursor-pointer">Shared</button>
                                <button @click="roomFilter = 'private'" :class="roomFilter === 'private' ? 'bg-[#1B3800] text-white' : 'bg-[#F4F6EE] text-[#1B3800]'" type="button" class="px-3 py-1 rounded-full text-[11px] font-bold cursor-pointer">Private</button>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                            <template x-for="room in filteredRooms" :key="room.id">
                                <button
                                    @click="selectRoom(room)"
                                    type="button"
                                    :class="Number(selectedRoomId) === Number(room.id)
                                        ? 'border-[#94DD22] ring-2 ring-[#94DD22]/40 bg-[#F4F6EE]/60'
                                        : 'border-slate-200 bg-white hover:border-[#1B3800]/40'"
                                    class="text-left rounded-2xl border overflow-hidden transition-all flex flex-col cursor-pointer"
                                >
                                    <div class="relative h-32 w-full bg-[#F4F6EE] overflow-hidden">
                                        <img :src="room.image" :alt="room.name" x-on:error="$el.src = room.fallback" class="w-full h-full object-cover">
                                        <span class="absolute top-2.5 left-2.5 px-2.5 py-0.5 rounded-full bg-[#1B3800]/90 text-[#94DD22] font-sans text-[10px] font-bold" x-text="room.type_label"></span>
                                        <span x-show="Number(selectedRoomId) === Number(room.id)" class="absolute top-2.5 right-2.5 w-6 h-6 rounded-full bg-[#94DD22] text-[#1B3800] inline-flex items-center justify-center">
                                            <iconify-icon icon="lucide:check" width="14" height="14" class="block"></iconify-icon>
                                        </span>
                                    </div>
                                    <div class="p-3.5 space-y-1.5 flex-1">
                                        <div class="flex items-start justify-between gap-2">
                                            <h3 class="font-sans text-sm font-extrabold text-[#1B3800]" x-text="room.name"></h3>
                                            <span class="font-sans text-xs font-extrabold text-[#1B3800] shrink-0" x-text="`${formatRupiah(room.rates.per_jam)}/jam`"></span>
                                        </div>
                                        <p class="font-body text-[11px] text-slate-500" x-text="room.capacity_label"></p>
                                        <div class="flex flex-wrap gap-1 pt-1">
                                            <template x-if="room.rates.sesi_4_jam">
                                                <span class="px-2 py-0.5 rounded-full bg-[#D7F59E]/70 text-[#1B3800] text-[10px] font-bold" x-text="`4 Jam: ${formatRupiah(room.rates.sesi_4_jam)}`"></span>
                                            </template>
                                            <template x-if="room.rates.seharian_8_jam">
                                                <span class="px-2 py-0.5 rounded-full bg-[#D7F59E]/70 text-[#1B3800] text-[10px] font-bold" x-text="`8 Jam: ${formatRupiah(room.rates.seharian_8_jam)}`"></span>
                                            </template>
                                        </div>
                                    </div>
                                </button>
                            </template>
                        </div>
                    </section>

                    {{-- 2. Tanggal, Jam Mulai, Durasi, & Kursi / Jumlah Tamu --}}
                    <section x-show="selectedRoom" class="rounded-2xl border border-slate-200 bg-white p-5 space-y-5">
                        <div class="flex items-center justify-between">
                            <h2 class="font-sans text-base font-extrabold text-[#1B3800]">2. Jadwal &amp; Ketersediaan Real-time</h2>
                            <span x-show="loadingAvailability" class="text-[11px] font-semibold text-slate-400">Memuat ketersediaan...</span>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block font-sans text-xs font-bold text-[#1B3800] mb-1.5">Tanggal Booking</label>
                                <input
                                    x-model="date"
                                    @change="refreshAvailability()"
                                    :min="availability?.min_date || todayYmd"
                                    :max="availability?.max_date || ''"
                                    type="date"
                                    class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs font-semibold text-[#1B3800] focus:outline-none focus:ring-2 focus:ring-[#94DD22]"
                                >
                            </div>

                            <div>
                                <label class="block font-sans text-xs font-bold text-[#1B3800] mb-1.5">Durasi Sewa (1–8 Jam)</label>
                                <div class="grid grid-cols-4 gap-1.5">
                                    <template x-for="d in [1,2,3,4,5,6,7,8]" :key="d">
                                        <button
                                            @click="selectDuration(d)"
                                            :class="duration === d ? 'bg-[#1B3800] text-white border-[#1B3800]' : 'bg-[#F4F6EE] text-[#1B3800] border-slate-200 hover:border-[#1B3800]'"
                                            type="button"
                                            class="py-1.5 rounded-xl border font-sans text-xs font-bold transition-colors cursor-pointer"
                                            x-text="`${d} Jam`"
                                        ></button>
                                    </template>
                                </div>
                            </div>
                        </div>

                        {{-- Slot Jam --}}
                        <div>
                            <label class="block font-sans text-xs font-bold text-[#1B3800] mb-2">Pilih Jam Mulai (WIB)</label>
                            <div class="grid grid-cols-3 sm:grid-cols-5 md:grid-cols-7 gap-2">
                                <template x-for="slot in (availability?.time_slots || [])" :key="slot.value">
                                    <button
                                        @click="selectHour(slot)"
                                        :disabled="slot.reserved"
                                        :class="{
                                            'bg-[#94DD22] border-[#1B3800] text-[#1B3800] font-extrabold': Number(startHour) === Number(slot.value) && !slot.reserved,
                                            'bg-white border-slate-200 text-[#1B3800] hover:border-[#94DD22]': Number(startHour) !== Number(slot.value) && !slot.reserved,
                                            'bg-slate-100 border-slate-200 text-slate-400 line-through cursor-not-allowed': slot.reserved
                                        }"
                                        type="button"
                                        class="py-2 rounded-xl border font-mono text-xs font-bold transition-colors cursor-pointer"
                                        :title="slot.reserved ? (slot.reason || 'Tidak tersedia') : 'Tersedia'"
                                        x-text="slot.hour"
                                    ></button>
                                </template>
                            </div>
                            <p x-show="availability && !availability.is_open" class="mt-2 text-xs text-red-600 font-medium">
                                Ruangan tutup atau di luar batas hari pemesanan pada tanggal tersebut.
                            </p>
                        </div>

                        {{-- Private: Jumlah Peserta --}}
                        <div x-show="!isShared" class="flex items-center justify-between rounded-2xl bg-[#F4F6EE] p-4">
                            <div>
                                <p class="font-sans text-xs font-bold text-[#1B3800]">Jumlah Tamu (Private Room)</p>
                                <p class="font-body text-[11px] text-slate-500" x-text="`Kapasitas maksimal ${selectedRoom?.capacity || 1} orang · Harga tetap per ruangan`"></p>
                            </div>
                            <div class="flex items-center gap-3">
                                <button
                                    @click="if (participants > 1) { participants--; refreshAvailability(); }"
                                    type="button"
                                    class="w-8 h-8 rounded-full bg-white border border-slate-200 hover:bg-[#D7F59E] text-[#1B3800] font-bold inline-flex items-center justify-center cursor-pointer"
                                >&minus;</button>
                                <span class="font-sans text-sm font-extrabold text-[#1B3800] w-8 text-center" x-text="participants"></span>
                                <button
                                    @click="if (participants < (selectedRoom?.capacity || 1)) { participants++; refreshAvailability(); }"
                                    type="button"
                                    class="w-8 h-8 rounded-full bg-white border border-slate-200 hover:bg-[#D7F59E] text-[#1B3800] font-bold inline-flex items-center justify-center cursor-pointer"
                                >+</button>
                            </div>
                        </div>

                        {{-- Shared: Denah Kursi Real-time --}}
                        <div x-cloak x-show="isShared" class="space-y-3">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <p class="font-sans text-xs font-bold text-[#1B3800]">Pilih Kursi Shared Workspace</p>
                                    <p class="font-body text-[11px] text-slate-500">Klik satu atau lebih kursi tersedia untuk rentang jam dipilih.</p>
                                </div>
                                <div class="flex items-center gap-3 text-[11px] font-medium">
                                    <span class="inline-flex items-center gap-1"><span class="w-3 h-3 rounded bg-white border border-slate-300 inline-block"></span> Tersedia</span>
                                    <span class="inline-flex items-center gap-1"><span class="w-3 h-3 rounded bg-[#94DD22] border border-[#1B3800] inline-block"></span> Dipilih</span>
                                    <span class="inline-flex items-center gap-1"><span class="w-3 h-3 rounded bg-slate-200 inline-block"></span> Terisi</span>
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <template x-for="zone in (availability?.seat_zones || [])" :key="zone.title">
                                    <div class="rounded-2xl border border-slate-200 bg-[#F4F6EE]/60 p-3.5 space-y-2.5">
                                        <p class="font-sans text-[11px] font-extrabold text-[#1B3800] uppercase tracking-wide" x-text="zone.title"></p>
                                        <div class="flex flex-wrap gap-1.5">
                                            <template x-for="seat in [...(zone.top || []), ...(zone.bottom || [])]" :key="seat.id">
                                                <button
                                                    @click="toggleSeat(seat)"
                                                    :disabled="seat.booked"
                                                    :class="{
                                                        'bg-[#94DD22] border-[#1B3800] text-[#1B3800] font-extrabold': selectedSeatIds.includes(Number(seat.id)) && !seat.booked,
                                                        'bg-white border-slate-200 text-[#1B3800] hover:border-[#94DD22]': !selectedSeatIds.includes(Number(seat.id)) && !seat.booked,
                                                        'bg-slate-200 border-slate-200 text-slate-400 cursor-not-allowed': seat.booked
                                                    }"
                                                    type="button"
                                                    class="px-3 py-1.5 rounded-xl border font-mono text-xs font-bold transition-colors cursor-pointer"
                                                    x-text="seat.code"
                                                ></button>
                                            </template>
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </section>

                    {{-- 3. Bonus & Add-on F&B (Opsional) --}}
                    <section class="rounded-2xl border border-slate-200 bg-white p-5 space-y-4">
                        <div class="flex items-center justify-between">
                            <h2 class="font-sans text-base font-extrabold text-[#1B3800]">3. Bonus &amp; Add-on Menu (Opsional)</h2>
                            <button
                                @click="showAddons = !showAddons"
                                type="button"
                                class="font-sans text-xs font-bold text-[#1B3800] hover:underline cursor-pointer"
                                x-text="showAddons ? 'Sembunyikan Add-on Satuan' : '+ Tambah Menu Satuan'"
                            ></button>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div x-show="selectedRoom && selectedRoom.bonus_options && selectedRoom.bonus_options.length > 0">
                                <label class="block font-sans text-xs font-bold text-[#1B3800] mb-1">Bonus Bawaan Ruangan (Gratis)</label>
                                <select
                                    x-model="bonusId"
                                    @change="refreshAvailability()"
                                    class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs bg-white text-[#333333] focus:outline-none focus:ring-2 focus:ring-[#94DD22]"
                                >
                                    <template x-for="b in (selectedRoom?.bonus_options || [])" :key="b.id">
                                        <option :value="String(b.id)" x-text="b.label"></option>
                                    </template>
                                </select>
                            </div>

                            <div>
                                <label class="block font-sans text-xs font-bold text-[#1B3800] mb-1">Paket F&amp;B Tambahan</label>
                                <select
                                    x-model="paketMenuId"
                                    @change="refreshAvailability()"
                                    class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs bg-white text-[#333333] focus:outline-none focus:ring-2 focus:ring-[#94DD22]"
                                >
                                    <option value="">Tanpa Paket F&amp;B</option>
                                    <template x-for="pkg in fnbPackages" :key="pkg.id">
                                        <option :value="String(pkg.id)" x-text="`${pkg.name} (+${formatRupiah(pkg.price)})`"></option>
                                    </template>
                                </select>
                            </div>
                        </div>

                        <div x-cloak x-show="showAddons" class="pt-3 border-t border-slate-100 max-h-56 overflow-y-auto grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                            <template x-for="m in addonMenus" :key="m.id">
                                <div class="flex items-center justify-between gap-2 px-3 py-2 rounded-xl border border-slate-200 bg-[#F4F6EE]/40">
                                    <div class="min-w-0">
                                        <p class="font-sans text-xs font-bold text-[#1B3800] truncate" x-text="m.name"></p>
                                        <p class="font-body text-[11px] text-slate-500" x-text="formatRupiah(m.price)"></p>
                                    </div>
                                    <div class="flex items-center gap-1.5 shrink-0">
                                        <button @click="adjustAddon(m.id, -1)" type="button" class="w-6 h-6 rounded-full bg-white border border-slate-200 text-xs font-bold text-[#1B3800] cursor-pointer">&minus;</button>
                                        <span class="font-sans text-xs font-bold w-4 text-center" x-text="addonQtyMap[m.id] || 0"></span>
                                        <button @click="adjustAddon(m.id, 1)" type="button" class="w-6 h-6 rounded-full bg-white border border-slate-200 text-xs font-bold text-[#1B3800] cursor-pointer">+</button>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </section>

                    {{-- 4. Data Tamu & Member Poin --}}
                    <section class="rounded-2xl border border-slate-200 bg-white p-5 space-y-4">
                        <h2 class="font-sans text-base font-extrabold text-[#1B3800]">4. Data Tamu &amp; Opsi Check-in</h2>

                        <div class="inline-flex items-center p-1 rounded-full bg-[#F4F6EE] border border-slate-200/70">
                            <button @click="selectCustomerMode('walkin')" :class="customerMode === 'walkin' ? 'bg-[#1B3800] text-white' : 'text-[#1B3800]'" type="button" class="px-4 py-1.5 rounded-full font-sans text-xs font-bold cursor-pointer">Tamu Walk-in</button>
                            <button @click="selectCustomerMode('member')" :class="customerMode === 'member' ? 'bg-[#1B3800] text-white' : 'text-[#1B3800]'" type="button" class="px-4 py-1.5 rounded-full font-sans text-xs font-bold cursor-pointer">Member Terdaftar (Poin)</button>
                        </div>

                        <div x-show="customerMode === 'walkin'" class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <div>
                                <label class="block font-sans text-xs font-bold text-[#1B3800] mb-1">Nama Tamu</label>
                                <input x-model="namaTamu" type="text" placeholder="Default: Tamu Walk-in" class="w-full px-3.5 py-2 rounded-xl border border-slate-200 text-xs focus:outline-none focus:ring-2 focus:ring-[#94DD22]">
                            </div>
                            <div>
                                <label class="block font-sans text-xs font-bold text-[#1B3800] mb-1">No. HP (opsional)</label>
                                <input x-model="noHpTamu" type="text" placeholder="08xxxxxxxxxx" class="w-full px-3.5 py-2 rounded-xl border border-slate-200 text-xs focus:outline-none focus:ring-2 focus:ring-[#94DD22]">
                            </div>
                            <div>
                                <label class="block font-sans text-xs font-bold text-[#1B3800] mb-1">Email (opsional)</label>
                                <input x-model="emailTamu" type="email" placeholder="tamu@email.com" class="w-full px-3.5 py-2 rounded-xl border border-slate-200 text-xs focus:outline-none focus:ring-2 focus:ring-[#94DD22]">
                            </div>
                        </div>

                        <div x-cloak x-show="customerMode === 'member'" class="space-y-3">
                            <input
                                x-model="memberQuery"
                                @input.debounce.300ms="searchMembers()"
                                type="search"
                                placeholder="Cari nama, email, atau no. HP member..."
                                class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs focus:outline-none focus:ring-2 focus:ring-[#94DD22]"
                            >
                            <div class="max-h-36 overflow-y-auto space-y-1.5 pr-1">
                                <template x-for="m in members" :key="m.id">
                                    <button
                                        @click="selectMember(m)"
                                        type="button"
                                        :class="selectedMember && selectedMember.id === m.id ? 'border-[#94DD22] bg-[#F4F6EE]' : 'border-slate-200 bg-white hover:bg-slate-50'"
                                        class="w-full text-left px-3.5 py-2 rounded-xl border flex items-center justify-between gap-2 cursor-pointer"
                                    >
                                        <div class="min-w-0">
                                            <p class="font-sans text-xs font-bold text-[#1B3800] truncate" x-text="m.nama"></p>
                                            <p class="font-body text-[11px] text-slate-500 truncate" x-text="`${m.email_masked}${m.no_hp_masked ? ' · ' + m.no_hp_masked : ''}`"></p>
                                        </div>
                                        <span class="px-2.5 py-0.5 rounded-full bg-[#D7F59E] text-[#1B3800] font-sans text-[11px] font-bold shrink-0" x-text="`${m.available_points} Poin`"></span>
                                    </button>
                                </template>
                                <p x-show="memberQuery.trim().length < 2 && !selectedMember" class="text-xs text-slate-400 py-2 text-center">
                                    Ketik minimal 2 karakter nama, email, atau no. HP untuk mencari member.
                                </p>
                                <p x-show="memberQuery.trim().length >= 2 && members.length === 0 && !searchingMember" class="text-xs text-slate-400 py-2 text-center">
                                    Member tidak ditemukan.
                                </p>
                            </div>

                            <div x-show="selectedMember" class="rounded-2xl bg-[#F4F6EE] border border-[#C3E69A]/70 p-3.5 space-y-2.5">
                                <div class="flex items-center justify-between gap-2">
                                    <div>
                                        <p class="font-sans text-xs font-bold text-[#1B3800]" x-text="`Tukar Poin — ${selectedMember?.nama || ''}`"></p>
                                        <p class="font-body text-[11px] text-slate-500" x-text="`Tersedia ${availablePoints} poin · Maks ${maxUsablePoints} poin`"></p>
                                    </div>
                                    <button
                                        @click="usePoints = !usePoints; if (!usePoints) { redeemPointsText = ''; } refreshAvailability();"
                                        :disabled="maxUsablePoints < pointConfig.min_redeem"
                                        :class="usePoints ? 'bg-[#1B3800] text-white' : 'bg-white text-[#1B3800] border border-slate-200'"
                                        type="button"
                                        class="px-3 py-1 rounded-full text-[11px] font-bold disabled:opacity-40 cursor-pointer"
                                        x-text="usePoints ? 'Aktif' : 'Pakai Poin'"
                                    ></button>
                                </div>
                                <div x-show="usePoints" class="flex items-center gap-2">
                                    <input
                                        x-model="redeemPointsText"
                                        @input.debounce.300ms="refreshAvailability()"
                                        type="text"
                                        inputmode="numeric"
                                        placeholder="Jumlah poin"
                                        class="w-28 px-3 py-1.5 rounded-xl bg-white border border-slate-200 font-sans text-xs font-bold text-[#1B3800]"
                                    >
                                    <button @click="useMaxPoints()" type="button" class="px-3 py-1.5 rounded-xl bg-white border border-slate-200 hover:bg-[#D7F59E] font-sans text-[11px] font-bold text-[#1B3800] cursor-pointer">Maksimal</button>
                                </div>
                            </div>
                        </div>

                        <label x-show="isBookingToday" class="flex items-center gap-2.5 rounded-xl bg-[#F4F6EE] px-3.5 py-2.5 cursor-pointer">
                            <input x-model="directCheckin" type="checkbox" class="rounded accent-[#1B3800] w-4 h-4">
                            <span class="font-sans text-xs font-bold text-[#1B3800]">Langsung Check-in sekarang (tamu langsung masuk ruangan)</span>
                        </label>

                        <div>
                            <label class="block font-sans text-xs font-bold text-[#1B3800] mb-1">Catatan (opsional)</label>
                            <input x-model="catatan" type="text" placeholder="Contoh: Butuh kabel HDMI tambahan / proyektor..." class="w-full px-3.5 py-2 rounded-xl border border-slate-200 text-xs focus:outline-none focus:ring-2 focus:ring-[#94DD22]">
                        </div>
                    </section>
                </div>

                {{-- Kolom Kanan (4 cols): Ringkasan & Pembayaran --}}
                <aside class="lg:col-span-4 rounded-2xl border border-slate-200 bg-white p-5 sticky top-20 space-y-4 shadow-xs">
                    <div class="pb-3 border-b border-slate-100">
                        <h2 class="font-sans text-base font-extrabold text-[#1B3800]">Ringkasan Booking</h2>
                        <p class="font-body text-xs text-slate-500 mt-0.5" x-text="selectedRoom?.name || '-'"></p>
                    </div>

                    <div class="rounded-2xl bg-[#F4F6EE]/80 p-3.5 space-y-1.5 text-xs">
                        <div class="flex justify-between gap-2">
                            <span class="text-slate-500">Jadwal</span>
                            <span class="font-semibold text-[#1B3800] text-right" x-text="scheduleLabel"></span>
                        </div>
                        <div class="flex justify-between gap-2">
                            <span class="text-slate-500" x-text="isShared ? 'Kursi Dipilih' : 'Kapasitas'"></span>
                            <span class="font-semibold text-[#1B3800] text-right" x-text="isShared ? (selectedSeatCodes.length ? selectedSeatCodes.join(', ') : 'Belum dipilih') : `${participants} Orang (Private)`"></span>
                        </div>
                        <div class="flex justify-between gap-2">
                            <span class="text-slate-500">Skema Tarif</span>
                            <span class="font-bold text-[#1B3800]" x-text="paketTarifLabel"></span>
                        </div>
                    </div>

                    {{-- Metode Pembayaran --}}
                    <div>
                        <p class="font-sans text-xs font-bold text-[#1B3800] mb-2">Metode Pembayaran</p>
                        <div class="grid grid-cols-2 gap-2">
                            <template x-for="opt in [
                                { value: 'qris', label: 'QRIS' },
                                { value: 'tunai', label: 'Tunai' },
                                { value: 'kartu_bank', label: 'Kartu Bank' },
                                { value: 'e_wallet', label: 'E-Wallet' }
                            ]" :key="opt.value">
                                <button
                                    @click="paymentMethod = opt.value"
                                    :class="paymentMethod === opt.value
                                        ? 'bg-[#D7F59E] border-[#94DD22] text-[#1B3800] font-bold'
                                        : 'bg-white border-slate-200 text-slate-600 hover:border-[#1B3800]'"
                                    type="button"
                                    class="py-2 rounded-xl border font-sans text-xs transition-colors cursor-pointer"
                                    x-text="opt.label"
                                ></button>
                            </template>
                        </div>
                    </div>

                    {{-- Input Uang Tunai --}}
                    <div x-cloak x-show="paymentMethod === 'tunai' && totalPay > 0" class="rounded-2xl bg-[#F4F6EE] p-3.5 space-y-2.5 border border-slate-200/70">
                        <div>
                            <label class="block font-sans text-[11px] font-bold text-[#1B3800] mb-1">Uang Diterima</label>
                            <div class="relative">
                                <span class="absolute left-3 top-1/2 -translate-y-1/2 font-sans text-xs font-bold text-slate-500">Rp</span>
                                <input
                                    x-model="uangDiterimaText"
                                    type="text"
                                    inputmode="numeric"
                                    data-rupiah-input
                                    :placeholder="formatDigits(totalPay)"
                                    class="w-full pl-9 pr-3 py-2 rounded-xl bg-white border border-slate-200 font-sans text-xs font-bold text-[#1B3800] focus:outline-none focus:ring-2 focus:ring-[#94DD22]"
                                >
                            </div>
                        </div>
                        <div class="flex flex-wrap gap-1.5">
                            <button @click="setCashPreset(totalPay)" type="button" class="px-2.5 py-1 rounded-full bg-white border border-slate-200 hover:bg-[#D7F59E] text-[10px] font-bold text-[#1B3800] cursor-pointer">Uang Pas</button>
                            <button @click="setCashPreset(100000)" type="button" class="px-2.5 py-1 rounded-full bg-white border border-slate-200 hover:bg-[#D7F59E] text-[10px] font-bold text-[#1B3800] cursor-pointer">Rp 100.000</button>
                            <button @click="setCashPreset(200000)" type="button" class="px-2.5 py-1 rounded-full bg-white border border-slate-200 hover:bg-[#D7F59E] text-[10px] font-bold text-[#1B3800] cursor-pointer">Rp 200.000</button>
                            <button @click="setCashPreset(500000)" type="button" class="px-2.5 py-1 rounded-full bg-white border border-slate-200 hover:bg-[#D7F59E] text-[10px] font-bold text-[#1B3800] cursor-pointer">Rp 500.000</button>
                        </div>
                        <div class="flex items-center justify-between pt-2 border-t border-slate-200/70 text-xs">
                            <span class="text-slate-600">Kembalian</span>
                            <span :class="cashInsufficient ? 'text-red-600' : 'text-emerald-700'" class="font-sans font-extrabold" x-text="cashInsufficient ? 'Uang Kurang' : formatRupiah(Math.max(0, cashChange))"></span>
                        </div>
                    </div>

                    {{-- Breakdown Harga --}}
                    <div class="space-y-1.5 text-xs pt-2 border-t border-slate-100">
                        <div class="flex justify-between text-slate-600">
                            <span>Sewa Ruangan</span>
                            <span class="font-sans font-semibold text-[#1B3800]" x-text="formatRupiah(subtotalRuangan)"></span>
                        </div>
                        <div x-show="subtotalMenu > 0" class="flex justify-between text-slate-600">
                            <span>Add-on / Paket F&amp;B</span>
                            <span class="font-sans font-semibold text-[#1B3800]" x-text="formatRupiah(subtotalMenu)"></span>
                        </div>
                        <div x-show="pointDiscount > 0" class="flex justify-between text-emerald-700">
                            <span>Potongan Poin</span>
                            <span class="font-sans font-semibold" x-text="`-${formatRupiah(pointDiscount)}`"></span>
                        </div>
                        <div x-show="taxAmount > 0" class="flex justify-between text-slate-600">
                            <span x-text="`Pajak (${persenPajak}%)`"></span>
                            <span class="font-sans font-semibold text-[#1B3800]" x-text="formatRupiah(taxAmount)"></span>
                        </div>
                        <div class="flex justify-between items-center pt-2 border-t border-slate-200 text-[#1B3800]">
                            <span class="font-sans text-sm font-extrabold">Total Tagihan</span>
                            <span class="font-sans text-xl font-extrabold" x-text="formatRupiah(totalPay)"></span>
                        </div>
                    </div>

                    <div x-cloak x-show="quoteError !== ''" class="rounded-xl bg-amber-50 border border-amber-200 px-3 py-2 text-xs text-amber-800" x-text="quoteError"></div>
                    <div x-cloak x-show="errorMessage !== ''" class="rounded-xl bg-red-50 border border-red-200 px-3 py-2 text-xs text-red-700 font-medium" x-text="errorMessage"></div>

                    <button
                        @click="submitRoomBooking()"
                        :disabled="submitting || startHour === null || (isShared && selectedSeatIds.length === 0) || cashInsufficient"
                        type="button"
                        class="w-full py-3.5 rounded-full bg-[#94DD22] hover:bg-[#83CA10] disabled:opacity-40 text-[#1B3800] font-sans text-xs font-extrabold inline-flex items-center justify-center gap-2 transition-colors shadow-xs cursor-pointer"
                    >
                        <iconify-icon icon="lucide:calendar-check" width="16" height="16" class="block"></iconify-icon>
                        <span x-text="submitting ? 'Menyimpan Booking...' : 'Konfirmasi & Catat Booking'"></span>
                    </button>
                </aside>
            </div>
        @endif
    </div>
@endsection
