@extends(app(\App\Services\RolePermissionService::class)->layoutForUser(auth()->user(), 'layouts.kasir'))

@php
    $checkoutPayload = [
        'items' => $cartItems ?? [],
        'persenPajak' => (float) ($persenPajak ?? 0),
        'cafeTables' => $cafeTables ?? [],
        'coworkRooms' => $coworkRooms ?? [],
        'initialMembers' => $initialMembers ?? [],
        'pointConfig' => $pointConfig ?? [
            'rupiah_per_point' => 100,
            'min_redeem' => 10,
            'max_discount_pct' => 30,
            'nominal_per_point' => 10000,
            'points_per_step' => 1,
        ],
        'storeUrl' => route('kasir.menu.store'),
        'draftUrl' => route('kasir.menu.checkout.draft'),
        'memberSearchUrl' => route('kasir.members.search'),
        'menuUrl' => route('kasir.menu'),
    ];
@endphp

@section('title', 'Checkout Pemesanan Menu — Pangrango Space')

@section('content')
    <script type="application/json" id="kasir-menu-checkout-data">@json($checkoutPayload)</script>
    @include('kasir.partials.qris-scripts')

    <div
        x-data="{
            ...window.pangrangoQrisModalMixin(),
            items: [],
            persenPajak: 0,
            cafeTables: [],
            coworkRooms: [],
            members: [],
            pointConfig: { rupiah_per_point: 100, min_redeem: 10, max_discount_pct: 30, nominal_per_point: 10000, points_per_step: 1 },
            storeUrl: '',
            draftUrl: '',
            memberSearchUrl: '',
            menuUrl: '',

            customerMode: 'walkin',
            namaTamu: '',
            noHpTamu: '',
            memberQuery: '',
            selectedMember: null,
            searchingMember: false,

            usePoints: false,
            redeemPointsText: '',

            serviceType: 'cafe',
            cafeZone: 'indoor',
            nomorMeja: 'IN-01',
            roomId: '',
            seatCode: '',
            catatan: '',

            paymentMethod: 'midtrans',
            uangDiterimaText: '',
            idempotencyKey: '',

            submitting: false,
            errorMessage: '',

            generateIdempotencyKey() {
                if (window.crypto && typeof window.crypto.randomUUID === 'function') {
                    return 'menu-' + window.crypto.randomUUID();
                }
                return 'menu-' + Date.now() + '-' + Math.random().toString(36).slice(2, 10);
            },
            init() {
                this.idempotencyKey = this.generateIdempotencyKey();
                const el = document.getElementById('kasir-menu-checkout-data');
                if (!el) return;
                const data = JSON.parse(el.textContent || '{}');
                this.items = Array.isArray(data.items) ? data.items : [];
                this.persenPajak = Number(data.persenPajak) || 0;
                this.cafeTables = Array.isArray(data.cafeTables) ? data.cafeTables : [];
                this.coworkRooms = Array.isArray(data.coworkRooms) ? data.coworkRooms : [];
                this.members = Array.isArray(data.initialMembers) ? data.initialMembers : [];
                if (data.pointConfig) this.pointConfig = data.pointConfig;
                this.storeUrl = data.storeUrl || '';
                this.draftUrl = data.draftUrl || '';
                this.memberSearchUrl = data.memberSearchUrl || '';
                this.menuUrl = data.menuUrl || '';
                if (this.coworkRooms.length > 0) {
                    this.roomId = String(this.coworkRooms[0].id);
                    if (this.coworkRooms[0].seats?.length > 0) {
                        this.seatCode = this.coworkRooms[0].seats[0];
                    }
                }
            },
            get selectedRoom() {
                return this.coworkRooms.find((r) => String(r.id) === String(this.roomId)) || null;
            },
            onRoomChange() {
                const room = this.selectedRoom;
                this.seatCode = room && Array.isArray(room.seats) && room.seats.length > 0 ? room.seats[0] : '';
            },
            selectCafeTable(code, zone) {
                this.nomorMeja = code;
                if (zone) this.cafeZone = zone;
            },
            get currentTableZoneLabel() {
                return String(this.nomorMeja).toUpperCase().startsWith('OUT-') ? 'Outdoor' : 'Indoor';
            },
            get subtotal() {
                return this.items.reduce((sum, row) => sum + (Number(row.harga_satuan_saat_pesan) * Number(row.jumlah)), 0);
            },
            get availablePoints() {
                return this.customerMode === 'member' && this.selectedMember ? Number(this.selectedMember.available_points || 0) : 0;
            },
            get maxPointsBySubtotal() {
                if (this.subtotal <= 0) return 0;
                const rate = Math.max(1, Number(this.pointConfig.rupiah_per_point) || 100);
                const maxPct = Number(this.pointConfig.max_discount_pct ?? 100);
                if (maxPct >= 100) {
                    return Math.ceil(this.subtotal / rate);
                }
                const maxDiscount = Math.floor(this.subtotal * maxPct / 100);
                return Math.floor(maxDiscount / rate);
            },
            get maxUsablePoints() {
                if (this.availablePoints <= 0) return 0;
                return Math.min(this.availablePoints, this.maxPointsBySubtotal);
            },
            get rawRequestedPoints() {
                if (!this.usePoints || this.customerMode !== 'member' || !this.selectedMember) return 0;
                return parseInt(String(this.redeemPointsText || '').replace(/\D+/g, ''), 10) || 0;
            },
            get pointValidationHint() {
                if (!this.usePoints || this.rawRequestedPoints === 0) return '';
                if (this.rawRequestedPoints > this.availablePoints) {
                    return `Saldo poin tersedia member hanya ${this.availablePoints} poin.`;
                }
                if (this.rawRequestedPoints > this.maxPointsBySubtotal) {
                    return `Maksimal poin untuk transaksi ini adalah ${this.maxPointsBySubtotal} poin.`;
                }
                return '';
            },
            get requestedPoints() {
                if (!this.usePoints || this.customerMode !== 'member' || !this.selectedMember || this.pointValidationHint !== '') return 0;
                return Math.max(0, this.rawRequestedPoints);
            },
            get pointDiscount() {
                if (this.requestedPoints <= 0) return 0;
                return Math.min(this.subtotal, this.requestedPoints * (Number(this.pointConfig.rupiah_per_point) || 100));
            },
            get taxableBase() {
                return Math.max(0, this.subtotal - this.pointDiscount);
            },
            get taxAmount() {
                return Math.round(this.taxableBase * (this.persenPajak / 100));
            },
            get totalPay() {
                return Math.max(0, this.taxableBase + this.taxAmount);
            },
            get estimatedEarnedPoints() {
                if (this.customerMode !== 'member' || !this.selectedMember) return 0;
                const nominal = Math.max(1, Number(this.pointConfig.nominal_per_point) || 10000);
                const step = Math.max(1, Number(this.pointConfig.points_per_step) || 1);
                return Math.floor(this.totalPay / nominal) * step;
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
            incrementQty(key) {
                const row = this.items.find((i) => i.key === key);
                if (row && row.jumlah < 99) {
                    row.jumlah += 1;
                    row.subtotal = row.harga_satuan_saat_pesan * row.jumlah;
                    this.syncDraft();
                }
            },
            decrementQty(key) {
                const idx = this.items.findIndex((i) => i.key === key);
                if (idx === -1) return;
                if (this.items[idx].jumlah > 1) {
                    this.items[idx].jumlah -= 1;
                    this.items[idx].subtotal = this.items[idx].harga_satuan_saat_pesan * this.items[idx].jumlah;
                } else {
                    this.items.splice(idx, 1);
                }
                if (this.items.length === 0) {
                    window.location.href = this.menuUrl;
                    return;
                }
                this.syncDraft();
            },
            async syncDraft() {
                if (!this.draftUrl || this.items.length === 0) return;
                const token = document.querySelector('meta[name=csrf-token]')?.getAttribute('content') || '';
                await fetch(this.draftUrl, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': token },
                    body: JSON.stringify({ items: this.items.map((i) => ({ id: i.key, qty: i.jumlah })) }),
                }).catch(() => {});
            },
            selectCustomerMode(mode) {
                this.customerMode = mode;
                if (mode === 'walkin') {
                    this.selectedMember = null;
                    this.usePoints = false;
                    this.redeemPointsText = '';
                }
            },
            selectMember(member) {
                this.selectedMember = member;
                this.namaTamu = member.nama;
                this.noHpTamu = '';
                this.usePoints = false;
                this.redeemPointsText = '';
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
                    if (data.ok && Array.isArray(data.members)) {
                        this.members = data.members;
                    }
                } catch (_) {
                } finally {
                    this.searchingMember = false;
                }
            },
            useMaxPoints() {
                this.usePoints = true;
                this.redeemPointsText = String(this.maxUsablePoints);
            },
            async loadSnapJs(url, clientKey) {
                if (window.snap) return true;
                if (this._snapPromise) return this._snapPromise;
                this._snapPromise = new Promise((resolve) => {
                    const existing = document.querySelector('script[data-midtrans-snap]');
                    if (existing) {
                        existing.addEventListener('load', () => resolve(!!window.snap), { once: true });
                        existing.addEventListener('error', () => resolve(false), { once: true });
                        return;
                    }
                    const script = document.createElement('script');
                    script.src = url;
                    script.setAttribute('data-client-key', clientKey || '');
                    script.setAttribute('data-midtrans-snap', '1');
                    script.onload = () => resolve(!!window.snap);
                    script.onerror = () => resolve(false);
                    document.head.appendChild(script);
                });
                return this._snapPromise;
            },
            async syncMidtransStatus(statusUrl) {
                if (!statusUrl) return null;
                try {
                    const res = await fetch(statusUrl, { headers: { 'Accept': 'application/json' } });
                    return await res.json().catch(() => null);
                } catch (_) { return null; }
            },
            async openMidtransPayment(payload) {
                const snap = payload.snap || {};
                const token = snap.token_snap;
                const statusUrl = payload.status_url;
                const receiptUrl = payload.receipt_url;
                const simulateUrl = payload.simulate_url;
                const redirectToReceipt = () => { if (receiptUrl) window.location.href = receiptUrl; };

                // Simulator mode (no real midtrans key): auto-simulate settlement then open receipt
                if (snap.mode === 'simulator' && simulateUrl) {
                    try {
                        const csrf = document.querySelector('meta[name=csrf-token]')?.getAttribute('content') || '';
                        const simRes = await fetch(simulateUrl, { method: 'POST', headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf } });
                        const simPayload = await simRes.json().catch(() => ({}));
                        if (simRes.ok && simPayload.ok) {
                            window.location.href = simPayload.receipt_url || receiptUrl;
                            return;
                        }
                    } catch (_) {}
                    // fallback: poll status briefly then redirect
                }

                if (!token) {
                    this.errorMessage = payload.message || 'Token pembayaran Midtrans tidak tersedia. Coba lagi.';
                    return;
                }

                const loaded = await this.loadSnapJs(snap.snap_js_url, snap.client_key);
                if (!loaded || !window.snap) {
                    // Fallback: buka halaman transaksi agar bisa ditindaklanjuti
                    this.errorMessage = 'Gagal memuat Midtrans Snap. Silakan coba lagi.';
                    if (statusUrl) await this.syncMidtransStatus(statusUrl);
                    return;
                }

                window.snap.pay(token, {
                    onSuccess: async () => {
                        const st = await this.syncMidtransStatus(statusUrl);
                        window.location.href = (st && st.receipt_url) ? st.receipt_url : receiptUrl;
                    },
                    onPending: async () => {
                        await this.syncMidtransStatus(statusUrl);
                        window.location.href = receiptUrl;
                    },
                    onClose: async () => {
                        const st = await this.syncMidtransStatus(statusUrl);
                        if (st && st.paid) {
                            window.location.href = st.receipt_url || receiptUrl;
                            return;
                        }
                        // tetap arahkan ke struk/status transaksi menunggu
                        window.location.href = receiptUrl;
                    },
                    onError: async () => {
                        const st = await this.syncMidtransStatus(statusUrl);
                        this.errorMessage = (st && st.message) ? st.message : 'Pembayaran Midtrans gagal atau dibatalkan.';
                        if (st && st.paid) window.location.href = st.receipt_url || receiptUrl;
                    }
                });
            },
            async submitCheckout() {
                if (this.submitting || this.items.length === 0) return;
                this.errorMessage = '';

                if (this.customerMode === 'member' && !this.selectedMember) {
                    this.errorMessage = 'Pilih akun member pelanggan terlebih dahulu atau ubah ke Tamu Walk-in.';
                    return;
                }
                if (this.pointValidationHint !== '') {
                    this.errorMessage = this.pointValidationHint;
                    return;
                }
                if (this.paymentMethod === 'tunai' && this.totalPay > 0) {
                    if (this.uangDiterimaText !== '' && this.cashReceivedNumeric < this.totalPay) {
                        this.errorMessage = `Uang diterima kurang dari total tagihan (${this.formatRupiah(this.totalPay)}).`;
                        return;
                    }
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
                            items: this.items.map((i) => ({ id: i.key, qty: i.jumlah })),
                            service_type: this.serviceType,
                            nomor_meja: this.serviceType === 'cafe' ? this.nomorMeja : '',
                            room_id: this.serviceType === 'cowork' ? this.roomId : null,
                            seat_code: this.serviceType === 'cowork' ? this.seatCode : '',
                            member_id: this.customerMode === 'member' && this.selectedMember ? this.selectedMember.id : null,
                            nama_tamu: this.namaTamu,
                            no_hp_tamu: this.noHpTamu,
                            poin_digunakan: this.usePoints && this.requestedPoints >= this.pointConfig.min_redeem ? this.requestedPoints : 0,
                            payment_method: this.paymentMethod,
                            uang_diterima: this.paymentMethod === 'tunai'
                                ? (this.uangDiterimaText !== '' ? this.cashReceivedNumeric : this.totalPay)
                                : null,
                            catatan: this.catatan,
                        }),
                    });

                    const payload = await response.json().catch(() => ({}));
                    if (!response.ok || !payload.ok) {
                        this.errorMessage = payload.message || 'Gagal memproses checkout pesanan menu.';
                        this.submitting = false;
                        return;
                    }

                    if (payload.requires_midtrans_payment && payload.pay_url) {
                        window.location.href = payload.pay_url;
                        return;
                    }

                    if (payload.requires_midtrans_payment) {
                        this.submitting = false;
                        await this.openMidtransPayment(payload);
                        return;
                    }

                    if (payload.requires_qris_display) {
                        this.submitting = false;
                        this.openQrisModal(payload);
                        return;
                    }

                    window.location.href = payload.receipt_url;
                } catch (e) {
                    this.errorMessage = 'Terjadi gangguan koneksi saat menyimpan transaksi.';
                    this.submitting = false;
                }
            }
        }"
        class="space-y-6"
    >
        {{-- Header --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-slate-200/80">
            <div>
                <a
                    href="{{ route('kasir.menu') }}"
                    wire:navigate
                    class="group inline-flex items-center gap-2 pl-2 pr-4 py-1.5 rounded-full border border-[#C3E69A] bg-white hover:bg-[#F7FAF1] hover:border-[#94DD22] text-[#1B3800] font-sans text-xs font-bold shadow-2xs transition-all duration-200 active:scale-95 mb-3"
                >
                    <span class="w-6 h-6 rounded-full bg-[#F4F6EE] group-hover:bg-[#94DD22] text-[#1B3800] flex items-center justify-center transition-colors shrink-0">
                        <iconify-icon icon="lucide:arrow-left" width="13" height="13" class="block transition-transform duration-200 group-hover:-translate-x-0.5"></iconify-icon>
                    </span>
                    <span>Kembali ke Katalog Menu</span>
                </a>
                <div class="flex items-center gap-2.5 flex-wrap">
                    <h1 class="font-sans text-2xl sm:text-3xl font-extrabold text-[#1B3800] tracking-tight">
                        Checkout Pesanan Menu
                    </h1>
                    <span class="px-3 py-1 rounded-full bg-[#D7F59E] text-[#1B3800] font-sans text-[11px] font-bold">
                        Kasir POS
                    </span>
                </div>
                <p class="mt-0.5 font-body text-xs text-slate-500">{{ $kasirDate }}</p>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            {{-- Kolom Kiri: Item, Pelanggan, Lokasi Antar --}}
            <div class="lg:col-span-7 space-y-5">

                {{-- 1. Daftar Item Pesanan --}}
                <section class="rounded-2xl border border-slate-200 bg-white p-5 space-y-4">
                    <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                        <h2 class="font-sans text-base font-extrabold text-[#1B3800]">Rincian Item Pesanan</h2>
                        <a href="{{ route('kasir.menu') }}" wire:navigate class="font-sans text-xs font-bold text-[#1B3800] hover:underline">
                            + Tambah Menu
                        </a>
                    </div>

                    <div class="divide-y divide-slate-100">
                        <template x-for="row in items" :key="row.key">
                            <div class="py-3 first:pt-0 last:pb-0 flex items-center justify-between gap-3">
                                <div class="flex items-center gap-3 min-w-0">
                                    <img :src="row.image" :alt="row.nama_item_saat_pesan" class="w-12 h-12 rounded-xl object-cover bg-[#F4F6EE] shrink-0">
                                    <div class="min-w-0">
                                        <p class="font-sans text-sm font-bold text-[#1B3800] truncate" x-text="row.nama_item_saat_pesan"></p>
                                        <p class="font-body text-xs text-slate-500" x-text="`${formatRupiah(row.harga_satuan_saat_pesan)} / porsi`"></p>
                                    </div>
                                </div>

                                <div class="flex items-center gap-4 shrink-0">
                                    <div class="flex items-center gap-2">
                                        <button @click="decrementQty(row.key)" type="button" class="w-7 h-7 rounded-full border border-slate-200 hover:bg-[#F4F6EE] text-[#1B3800] text-xs font-bold inline-flex items-center justify-center cursor-pointer">&minus;</button>
                                        <span class="font-sans text-xs font-bold text-[#1B3800] w-5 text-center" x-text="row.jumlah"></span>
                                        <button @click="incrementQty(row.key)" type="button" class="w-7 h-7 rounded-full border border-slate-200 hover:bg-[#F4F6EE] text-[#1B3800] text-xs font-bold inline-flex items-center justify-center cursor-pointer">+</button>
                                    </div>
                                    <span class="font-sans text-sm font-extrabold text-[#1B3800] w-24 text-right" x-text="formatRupiah(row.harga_satuan_saat_pesan * row.jumlah)"></span>
                                </div>
                            </div>
                        </template>
                    </div>
                </section>

                {{-- 2. Data Pelanggan & Member Poin --}}
                <section class="rounded-2xl border border-slate-200 bg-white p-5 space-y-4">
                    <h2 class="font-sans text-base font-extrabold text-[#1B3800]">Data Pelanggan</h2>

                    <div class="inline-flex items-center p-1 rounded-full bg-[#F4F6EE] border border-slate-200/70">
                        <button
                            @click="selectCustomerMode('walkin')"
                            :class="customerMode === 'walkin' ? 'bg-[#1B3800] text-white' : 'text-[#1B3800]'"
                            type="button"
                            class="px-4 py-1.5 rounded-full font-sans text-xs font-bold transition-colors cursor-pointer"
                        >
                            Tamu Walk-in
                        </button>
                        <button
                            @click="selectCustomerMode('member')"
                            :class="customerMode === 'member' ? 'bg-[#1B3800] text-white' : 'text-[#1B3800]'"
                            type="button"
                            class="px-4 py-1.5 rounded-full font-sans text-xs font-bold transition-colors cursor-pointer"
                        >
                            Member Terdaftar (Poin)
                        </button>
                    </div>

                    <div x-show="customerMode === 'walkin'" class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block font-sans text-xs font-bold text-[#1B3800] mb-1">Nama Tamu (opsional)</label>
                            <input
                                x-model="namaTamu"
                                type="text"
                                placeholder="Default: Tamu Walk-in"
                                class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs text-[#333333] focus:outline-none focus:ring-2 focus:ring-[#94DD22]"
                            >
                        </div>
                        <div>
                            <label class="block font-sans text-xs font-bold text-[#1B3800] mb-1">No. HP Tamu (opsional)</label>
                            <input
                                x-model="noHpTamu"
                                type="text"
                                placeholder="08xxxxxxxxxx"
                                class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs text-[#333333] focus:outline-none focus:ring-2 focus:ring-[#94DD22]"
                            >
                        </div>
                    </div>

                    <div x-cloak x-show="customerMode === 'member'" class="space-y-3">
                        <div class="flex gap-2">
                            <input
                                x-model="memberQuery"
                                @input.debounce.300ms="searchMembers()"
                                type="search"
                                placeholder="Cari nama, email, atau no. HP member..."
                                class="flex-1 px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs text-[#333333] focus:outline-none focus:ring-2 focus:ring-[#94DD22]"
                            >
                        </div>

                        <div class="max-h-40 overflow-y-auto space-y-1.5 pr-1">
                            <template x-for="m in members" :key="m.id">
                                <button
                                    @click="selectMember(m)"
                                    type="button"
                                    :class="selectedMember && selectedMember.id === m.id ? 'border-[#94DD22] bg-[#F4F6EE]' : 'border-slate-200 bg-white hover:bg-slate-50'"
                                    class="w-full text-left px-3.5 py-2.5 rounded-xl border flex items-center justify-between gap-2 transition-colors cursor-pointer"
                                >
                                    <div class="min-w-0">
                                        <p class="font-sans text-xs font-bold text-[#1B3800] truncate" x-text="m.nama"></p>
                                        <p class="font-body text-[11px] text-slate-500 truncate" x-text="`${m.email_masked}${m.no_hp_masked ? ' · ' + m.no_hp_masked : ''}`"></p>
                                    </div>
                                    <span class="px-2.5 py-1 rounded-full bg-[#D7F59E] text-[#1B3800] font-sans text-[11px] font-bold shrink-0" x-text="`${m.available_points} Poin`"></span>
                                </button>
                            </template>
                            <p x-show="memberQuery.trim().length < 2 && !selectedMember" class="text-xs text-slate-400 py-3 text-center">
                                Ketik minimal 2 karakter nama, email, atau no. HP untuk mencari member.
                            </p>
                            <p x-show="memberQuery.trim().length >= 2 && members.length === 0 && !searchingMember" class="text-xs text-slate-400 py-3 text-center">
                                Member tidak ditemukan.
                            </p>
                        </div>

                        {{-- Penukaran Poin Member --}}
                        <div x-show="selectedMember" class="rounded-2xl bg-[#F4F6EE] border border-[#C3E69A]/70 p-4 space-y-3">
                            <div class="flex items-center justify-between gap-2">
                                <div>
                                    <p class="font-sans text-xs font-bold text-[#1B3800]" x-text="`Tukar Poin — ${selectedMember?.nama || ''}`"></p>
                                    <p class="font-body text-[11px] text-slate-500" x-text="`Saldo ${availablePoints} poin · 1 poin = ${formatRupiah(pointConfig.rupiah_per_point)} · Maks ${maxUsablePoints} poin`"></p>
                                </div>
                                <button
                                    @click="usePoints = !usePoints; if (!usePoints) redeemPointsText = '';"
                                    :disabled="maxUsablePoints < pointConfig.min_redeem"
                                    :class="usePoints ? 'bg-[#1B3800] text-white' : 'bg-white text-[#1B3800] border border-slate-200'"
                                    type="button"
                                    class="px-3 py-1.5 rounded-full text-[11px] font-bold disabled:opacity-40 cursor-pointer"
                                >
                                    <span x-text="usePoints ? 'Aktif' : 'Pakai Poin'"></span>
                                </button>
                            </div>

                            <div x-show="usePoints" class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-slate-200/70">
                                <div class="flex items-center gap-2">
                                    <input
                                        x-model="redeemPointsText"
                                        type="text"
                                        inputmode="numeric"
                                        placeholder="Jumlah poin"
                                        class="w-28 px-3 py-1.5 rounded-xl bg-white border border-slate-200 font-sans text-xs font-bold text-[#1B3800] focus:outline-none focus:ring-2 focus:ring-[#94DD22]"
                                    >
                                    <button @click="useMaxPoints()" type="button" class="px-3 py-1.5 rounded-xl bg-white border border-slate-200 hover:bg-[#D7F59E] font-sans text-[11px] font-bold text-[#1B3800] cursor-pointer">
                                        Maksimal
                                    </button>
                                </div>
                                <span class="font-sans text-xs font-bold text-emerald-700" x-text="`Potongan: -${formatRupiah(pointDiscount)}`"></span>
                            </div>
                            <p x-show="pointValidationHint !== ''" class="text-[11px] text-amber-700 font-medium" x-text="pointValidationHint"></p>
                        </div>
                    </div>
                </section>

                {{-- 3. Lokasi Layanan & Catatan --}}
                <section class="rounded-2xl border border-slate-200 bg-white p-5 space-y-4">
                    <h2 class="font-sans text-base font-extrabold text-[#1B3800]">Lokasi Penyajian / Pengantaran</h2>

                    <div class="grid grid-cols-3 gap-2">
                        <button
                            @click="serviceType = 'cafe'"
                            :class="serviceType === 'cafe' ? 'bg-[#94DD22] border-[#83CA10] text-[#1B3800] font-extrabold shadow-2xs' : 'bg-white border-slate-200 text-slate-600 hover:border-[#94DD22]'"
                            type="button"
                            class="py-2.5 px-3 rounded-full border font-sans text-xs transition-colors cursor-pointer"
                        >
                            Area Cafe
                        </button>
                        <button
                            @click="serviceType = 'cowork'"
                            :class="serviceType === 'cowork' ? 'bg-[#94DD22] border-[#83CA10] text-[#1B3800] font-extrabold shadow-2xs' : 'bg-white border-slate-200 text-slate-600 hover:border-[#94DD22]'"
                            type="button"
                            class="py-2.5 px-3 rounded-full border font-sans text-xs transition-colors cursor-pointer"
                        >
                            Coworking Space
                        </button>
                        <button
                            @click="serviceType = 'takeaway'"
                            :class="serviceType === 'takeaway' ? 'bg-[#94DD22] border-[#83CA10] text-[#1B3800] font-extrabold shadow-2xs' : 'bg-white border-slate-200 text-slate-600 hover:border-[#94DD22]'"
                            type="button"
                            class="py-2.5 px-3 rounded-full border font-sans text-xs transition-colors cursor-pointer"
                        >
                            Takeaway
                        </button>
                    </div>

                    {{-- Denah Meja Cafe (Sudut Pandang Arah Kasir) --}}
                    <div x-show="serviceType === 'cafe'" class="space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="font-sans text-xs font-extrabold text-[#1B3800]">
                                Pilih Meja dari Denah Area Cafe
                            </span>
                            <span
                                class="px-3 py-1 rounded-full bg-[#D7F59E] text-[#1B3800] font-sans text-[11px] font-bold"
                                x-text="`Dipilih: Meja ${nomorMeja} · ${currentTableZoneLabel}`"
                            ></span>
                        </div>

                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
                            {{-- Switcher Indoor / Outdoor --}}
                            <div class="inline-flex items-center p-1 rounded-full bg-[#F4F6EE] border border-slate-200/80 self-start">
                                <button
                                    type="button"
                                    @click="cafeZone = 'indoor'"
                                    :class="cafeZone === 'indoor' ? 'bg-[#1B3800] text-white shadow-2xs' : 'text-[#1B3800] hover:bg-white/70'"
                                    class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full font-sans text-xs font-bold transition-colors cursor-pointer"
                                >
                                    <iconify-icon icon="lucide:store" width="13" height="13" class="block"></iconify-icon>
                                    <span>Indoor</span>
                                </button>
                                <button
                                    type="button"
                                    @click="cafeZone = 'outdoor'"
                                    :class="cafeZone === 'outdoor' ? 'bg-[#1B3800] text-white shadow-2xs' : 'text-[#1B3800] hover:bg-white/70'"
                                    class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full font-sans text-xs font-bold transition-colors cursor-pointer"
                                >
                                    <iconify-icon icon="lucide:trees" width="13" height="13" class="block"></iconify-icon>
                                    <span>Outdoor</span>
                                </button>
                            </div>

                            {{-- Legenda Status Meja --}}
                            <div class="flex flex-wrap items-center gap-3.5 font-body text-[11px] text-slate-600">
                                <span class="inline-flex items-center gap-1.5">
                                    <span class="w-2.5 h-2.5 rounded-full bg-[#1B3800]"></span>
                                    Dipilih
                                </span>
                                <span class="inline-flex items-center gap-1.5">
                                    <span class="w-2.5 h-2.5 rounded-full bg-white border border-slate-300"></span>
                                    Tersedia
                                </span>
                                <span class="inline-flex items-center gap-1.5">
                                    <span class="w-2.5 h-2.5 rounded-full bg-[#FBEAD8] border border-[#ECC8A6]"></span>
                                    Meja Kasir &amp; Bar
                                </span>
                            </div>
                        </div>

                        {{-- Kanvas Denah Area Cafe (Sudut Pandang Dari Arah Kasir) --}}
                        <div class="rounded-2xl border border-[#C3E69A]/70 bg-[#F4F6EE]/80 p-4 sm:p-5 space-y-5">
                            {{-- Baris Atas: Meja Kasir & Bar Kopi + Pintu Masuk (Orientasi Kasir) --}}
                            <div class="grid grid-cols-1 sm:grid-cols-12 gap-3">
                                <div class="sm:col-span-7 rounded-2xl border border-[#F0D3B5] bg-[#FDF1E4] px-4 py-3 flex items-center justify-between gap-3">
                                    <div class="flex items-center gap-3 min-w-0">
                                        <span class="w-9 h-9 rounded-xl bg-white/80 border border-[#EED0B0] text-[#7A4414] inline-flex items-center justify-center shrink-0">
                                            <iconify-icon icon="lucide:calculator" width="17" height="17" class="block"></iconify-icon>
                                        </span>
                                        <div class="min-w-0">
                                            <p class="font-sans text-xs font-extrabold text-[#5C310C] truncate">Meja Kasir &amp; Bar Kopi</p>
                                            <p class="font-body text-[10px] text-[#8B572A] truncate">Posisi kamu &middot; pengambilan &amp; pembayaran</p>
                                        </div>
                                    </div>
                                    <span class="px-2.5 py-1 rounded-full bg-white border border-[#F0D3B5] font-mono text-[10px] font-bold text-[#7A4414] shrink-0">
                                        POS 01
                                    </span>
                                </div>

                                <div class="sm:col-span-5 rounded-2xl border border-dashed border-slate-400/70 bg-[#EDF1E4] px-4 py-3 flex items-center justify-center gap-2 text-xs font-sans font-bold text-[#1B3800]">
                                    <iconify-icon icon="lucide:door-open" width="16" height="16" class="text-[#1B3800] shrink-0"></iconify-icon>
                                    <span>Pintu Masuk</span>
                                </div>
                            </div>

                            {{-- DENAH INDOOR (IN-01 s.d. IN-07) --}}
                            <div x-show="cafeZone === 'indoor'" class="grid grid-cols-1 md:grid-cols-12 gap-5 items-start">
                                {{-- Kiri: Indoor Area Jendela (IN-01 - IN-04 Bulat) --}}
                                <div class="md:col-span-6 space-y-3">
                                    <p class="font-sans text-[11px] font-semibold text-slate-500">Indoor &middot; Area Jendela</p>
                                    <div class="grid grid-cols-2 gap-4 sm:gap-5 justify-items-center py-1">
                                        @foreach (['IN-01', 'IN-02', 'IN-03', 'IN-04'] as $tbl)
                                            <button
                                                type="button"
                                                @click="selectCafeTable(@js($tbl), 'indoor')"
                                                class="group relative inline-flex flex-col items-center justify-center p-2 cursor-pointer focus:outline-none"
                                                aria-label="Pilih Meja {{ $tbl }}"
                                            >
                                                {{-- Kursi Atas --}}
                                                <span
                                                    :class="nomorMeja === @js($tbl) ? 'bg-[#3C5824]' : 'bg-[#D7DCD0] group-hover:bg-[#B8C9A4]'"
                                                    class="w-7 h-1.5 rounded-full mb-1.5 transition-colors"
                                                ></span>

                                                <div class="flex items-center">
                                                    {{-- Kursi Kiri --}}
                                                    <span
                                                        :class="nomorMeja === @js($tbl) ? 'bg-[#3C5824]' : 'bg-[#D7DCD0] group-hover:bg-[#B8C9A4]'"
                                                        class="w-1.5 h-7 rounded-full mr-1.5 transition-colors"
                                                    ></span>

                                                    {{-- Meja Bulat --}}
                                                    <span
                                                        :class="nomorMeja === @js($tbl)
                                                            ? 'bg-[#1B3800] text-white border-[#1B3800] shadow-md scale-105'
                                                            : 'bg-white text-[#1B3800] border-slate-200 group-hover:border-[#94DD22] shadow-2xs'"
                                                        class="w-14 h-14 rounded-full border-2 font-sans text-[11px] font-extrabold inline-flex items-center justify-center transition-all"
                                                    >
                                                        {{ $tbl }}
                                                    </span>

                                                    {{-- Kursi Kanan --}}
                                                    <span
                                                        :class="nomorMeja === @js($tbl) ? 'bg-[#3C5824]' : 'bg-[#D7DCD0] group-hover:bg-[#B8C9A4]'"
                                                        class="w-1.5 h-7 rounded-full ml-1.5 transition-colors"
                                                    ></span>
                                                </div>

                                                {{-- Kursi Bawah --}}
                                                <span
                                                    :class="nomorMeja === @js($tbl) ? 'bg-[#3C5824]' : 'bg-[#D7DCD0] group-hover:bg-[#B8C9A4]'"
                                                    class="w-7 h-1.5 rounded-full mt-1.5 transition-colors"
                                                ></span>
                                            </button>
                                        @endforeach
                                    </div>
                                </div>

                                {{-- Kanan: Indoor Area Tengah AC (IN-05, IN-06, IN-07 Persegi Panjang) --}}
                                <div class="md:col-span-6 space-y-3">
                                    <p class="font-sans text-[11px] font-semibold text-slate-500">Indoor &middot; Area Tengah AC</p>
                                    <div class="space-y-4 py-1">
                                        <div class="grid grid-cols-2 gap-4 justify-items-center">
                                            @foreach (['IN-05', 'IN-06'] as $tbl)
                                                <button
                                                    type="button"
                                                    @click="selectCafeTable(@js($tbl), 'indoor')"
                                                    class="group inline-flex flex-col items-center cursor-pointer focus:outline-none"
                                                    aria-label="Pilih Meja {{ $tbl }}"
                                                >
                                                    <div class="flex items-center gap-2 mb-1.5">
                                                        <span :class="nomorMeja === @js($tbl) ? 'bg-[#3C5824]' : 'bg-[#D7DCD0] group-hover:bg-[#B8C9A4]'" class="w-4 h-1.5 rounded-full transition-colors"></span>
                                                        <span :class="nomorMeja === @js($tbl) ? 'bg-[#3C5824]' : 'bg-[#D7DCD0] group-hover:bg-[#B8C9A4]'" class="w-4 h-1.5 rounded-full transition-colors"></span>
                                                    </div>
                                                    <span
                                                        :class="nomorMeja === @js($tbl)
                                                            ? 'bg-[#1B3800] text-white border-[#1B3800] shadow-md scale-105'
                                                            : 'bg-white text-[#1B3800] border-slate-200 group-hover:border-[#94DD22] shadow-2xs'"
                                                        class="w-20 h-12 rounded-2xl border-2 font-sans text-xs font-extrabold inline-flex items-center justify-center transition-all"
                                                    >
                                                        {{ $tbl }}
                                                    </span>
                                                    <div class="flex items-center gap-2 mt-1.5">
                                                        <span :class="nomorMeja === @js($tbl) ? 'bg-[#3C5824]' : 'bg-[#D7DCD0] group-hover:bg-[#B8C9A4]'" class="w-4 h-1.5 rounded-full transition-colors"></span>
                                                        <span :class="nomorMeja === @js($tbl) ? 'bg-[#3C5824]' : 'bg-[#D7DCD0] group-hover:bg-[#B8C9A4]'" class="w-4 h-1.5 rounded-full transition-colors"></span>
                                                    </div>
                                                </button>
                                            @endforeach
                                        </div>

                                        <div class="flex justify-center">
                                            <button
                                                type="button"
                                                @click="selectCafeTable('IN-07', 'indoor')"
                                                class="group inline-flex flex-col items-center cursor-pointer focus:outline-none"
                                                aria-label="Pilih Meja IN-07"
                                            >
                                                <div class="flex items-center gap-2 mb-1.5">
                                                    <span :class="nomorMeja === 'IN-07' ? 'bg-[#3C5824]' : 'bg-[#D7DCD0] group-hover:bg-[#B8C9A4]'" class="w-4 h-1.5 rounded-full transition-colors"></span>
                                                    <span :class="nomorMeja === 'IN-07' ? 'bg-[#3C5824]' : 'bg-[#D7DCD0] group-hover:bg-[#B8C9A4]'" class="w-4 h-1.5 rounded-full transition-colors"></span>
                                                    <span :class="nomorMeja === 'IN-07' ? 'bg-[#3C5824]' : 'bg-[#D7DCD0] group-hover:bg-[#B8C9A4]'" class="w-4 h-1.5 rounded-full transition-colors"></span>
                                                </div>
                                                <span
                                                    :class="nomorMeja === 'IN-07'
                                                        ? 'bg-[#1B3800] text-white border-[#1B3800] shadow-md scale-105'
                                                        : 'bg-white text-[#1B3800] border-slate-200 group-hover:border-[#94DD22] shadow-2xs'"
                                                    class="w-28 h-12 rounded-2xl border-2 font-sans text-xs font-extrabold inline-flex items-center justify-center transition-all"
                                                >
                                                    IN-07
                                                </span>
                                                <div class="flex items-center gap-2 mt-1.5">
                                                    <span :class="nomorMeja === 'IN-07' ? 'bg-[#3C5824]' : 'bg-[#D7DCD0] group-hover:bg-[#B8C9A4]'" class="w-4 h-1.5 rounded-full transition-colors"></span>
                                                    <span :class="nomorMeja === 'IN-07' ? 'bg-[#3C5824]' : 'bg-[#D7DCD0] group-hover:bg-[#B8C9A4]'" class="w-4 h-1.5 rounded-full transition-colors"></span>
                                                    <span :class="nomorMeja === 'IN-07' ? 'bg-[#3C5824]' : 'bg-[#D7DCD0] group-hover:bg-[#B8C9A4]'" class="w-4 h-1.5 rounded-full transition-colors"></span>
                                                </div>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            {{-- DENAH OUTDOOR (OUT-01 s.d. OUT-03) --}}
                            <div x-cloak x-show="cafeZone === 'outdoor'" class="space-y-3">
                                <p class="font-sans text-[11px] font-semibold text-slate-500">Outdoor &middot; Teras Taman (Depan Jendela Kasir)</p>
                                <div class="grid grid-cols-3 gap-4 justify-items-center py-2">
                                    @foreach (['OUT-01', 'OUT-02', 'OUT-03'] as $tbl)
                                        <button
                                            type="button"
                                            @click="selectCafeTable(@js($tbl), 'outdoor')"
                                            class="group inline-flex flex-col items-center cursor-pointer focus:outline-none"
                                            aria-label="Pilih Meja {{ $tbl }}"
                                        >
                                            <div class="flex items-center gap-2 mb-1.5">
                                                <span :class="nomorMeja === @js($tbl) ? 'bg-[#3C5824]' : 'bg-[#D7DCD0] group-hover:bg-[#B8C9A4]'" class="w-4 h-1.5 rounded-full transition-colors"></span>
                                                <span :class="nomorMeja === @js($tbl) ? 'bg-[#3C5824]' : 'bg-[#D7DCD0] group-hover:bg-[#B8C9A4]'" class="w-4 h-1.5 rounded-full transition-colors"></span>
                                            </div>
                                            <span
                                                :class="nomorMeja === @js($tbl)
                                                    ? 'bg-[#1B3800] text-white border-[#1B3800] shadow-md scale-105'
                                                    : 'bg-white text-[#1B3800] border-slate-200 group-hover:border-[#94DD22] shadow-2xs'"
                                                class="w-20 h-14 rounded-2xl border-2 font-sans text-xs font-extrabold inline-flex items-center justify-center transition-all"
                                            >
                                                {{ $tbl }}
                                            </span>
                                            <div class="flex items-center gap-2 mt-1.5">
                                                <span :class="nomorMeja === @js($tbl) ? 'bg-[#3C5824]' : 'bg-[#D7DCD0] group-hover:bg-[#B8C9A4]'" class="w-4 h-1.5 rounded-full transition-colors"></span>
                                                <span :class="nomorMeja === @js($tbl) ? 'bg-[#3C5824]' : 'bg-[#D7DCD0] group-hover:bg-[#B8C9A4]'" class="w-4 h-1.5 rounded-full transition-colors"></span>
                                            </div>
                                        </button>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    </div>

                    <div x-cloak x-show="serviceType === 'cowork'" class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block font-sans text-xs font-bold text-[#1B3800] mb-1">Pilih Ruangan</label>
                            <select
                                x-model="roomId"
                                @change="onRoomChange()"
                                class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs text-[#333333] bg-white focus:outline-none focus:ring-2 focus:ring-[#94DD22]"
                            >
                                <template x-for="room in coworkRooms" :key="room.id">
                                    <option :value="String(room.id)" x-text="`${room.name} (${room.jenis_ruangan === 'shared' ? 'Shared' : 'Private'})`"></option>
                                </template>
                            </select>
                        </div>
                        <div x-show="selectedRoom && selectedRoom.seats && selectedRoom.seats.length > 0">
                            <label class="block font-sans text-xs font-bold text-[#1B3800] mb-1">Nomor Kursi (Shared)</label>
                            <select
                                x-model="seatCode"
                                class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs text-[#333333] bg-white focus:outline-none focus:ring-2 focus:ring-[#94DD22]"
                            >
                                <template x-for="seat in (selectedRoom?.seats || [])" :key="seat">
                                    <option :value="seat" x-text="`Kursi ${seat}`"></option>
                                </template>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="block font-sans text-xs font-bold text-[#1B3800] mb-1">Catatan Pesanan (opsional)</label>
                        <input
                            x-model="catatan"
                            type="text"
                            placeholder="Contoh: Less ice, gula terpisah, bungkus rapi..."
                            class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs text-[#333333] focus:outline-none focus:ring-2 focus:ring-[#94DD22]"
                        >
                    </div>
                </section>
            </div>

            {{-- Kolom Kanan: Pembayaran & Ringkasan Final --}}
            <aside class="lg:col-span-5 rounded-2xl border border-slate-200 bg-white p-5 sticky top-20 space-y-5 shadow-xs">
                <h2 class="font-sans text-base font-extrabold text-[#1B3800] pb-3 border-b border-slate-100">
                     Pembayaran &amp; Ringkasan Tagihan
                </h2>

                <div>
                    <p class="font-sans text-xs font-bold text-[#1B3800] mb-2">Metode Pembayaran</p>
                    <div class="grid grid-cols-2 gap-2">
                        <button
                            @click="paymentMethod = 'tunai'"
                            :class="paymentMethod === 'tunai'
                                ? 'bg-[#D7F59E] border-[#94DD22] text-[#1B3800] font-bold shadow-2xs'
                                : 'bg-white border-slate-200 text-slate-600 hover:border-[#1B3800]'"
                            type="button"
                            class="py-3 px-3.5 rounded-xl border font-sans text-xs flex items-center justify-center gap-2 transition-colors cursor-pointer"
                        >
                            <iconify-icon icon="lucide:banknote" width="16" height="16"></iconify-icon>
                            <span>Cash</span>
                        </button>
                        <button
                            @click="paymentMethod = 'midtrans'"
                            :class="paymentMethod === 'midtrans'
                                ? 'bg-[#D7F59E] border-[#94DD22] text-[#1B3800] font-bold shadow-2xs'
                                : 'bg-white border-slate-200 text-slate-600 hover:border-[#1B3800]'"
                            type="button"
                            class="py-3 px-3.5 rounded-xl border font-sans text-xs flex items-center justify-center gap-2 transition-colors cursor-pointer"
                        >
                            <iconify-icon icon="lucide:credit-card" width="16" height="16"></iconify-icon>
                            <span>Non Cash</span>
                        </button>
                    </div>
                    <p x-cloak x-show="paymentMethod === 'midtrans'" class="mt-2 font-body text-[11px] text-slate-500">
                        Non Cash membuka Payment Gateway Midtrans Snap (seperti di halaman pelanggan).
                    </p>
                </div>

                {{-- Kalkulator Tunai --}}
                <div x-cloak x-show="paymentMethod === 'tunai' && totalPay > 0" class="rounded-2xl bg-[#F4F6EE] p-4 space-y-3 border border-slate-200/70">
                    <div>
                        <label class="block font-sans text-xs font-bold text-[#1B3800] mb-1">Uang Tunai Diterima</label>
                        <div class="relative">
                            <span class="absolute left-3.5 top-1/2 -translate-y-1/2 font-sans text-xs font-bold text-slate-500">Rp</span>
                            <input
                                x-model="uangDiterimaText"
                                type="text"
                                inputmode="numeric"
                                data-rupiah-input
                                :placeholder="formatDigits(totalPay)"
                                class="w-full pl-10 pr-4 py-2.5 rounded-xl bg-white border border-slate-200 font-sans text-sm font-bold text-[#1B3800] focus:outline-none focus:ring-2 focus:ring-[#94DD22]"
                            >
                        </div>
                    </div>

                    <div class="flex flex-wrap gap-1.5">
                        <button @click="setCashPreset(totalPay)" type="button" class="px-2.5 py-1 rounded-full bg-white border border-slate-200 hover:bg-[#D7F59E] font-sans text-[11px] font-bold text-[#1B3800] cursor-pointer">Uang Pas</button>
                        <button @click="setCashPreset(50000)" type="button" class="px-2.5 py-1 rounded-full bg-white border border-slate-200 hover:bg-[#D7F59E] font-sans text-[11px] font-bold text-[#1B3800] cursor-pointer">Rp 50.000</button>
                        <button @click="setCashPreset(100000)" type="button" class="px-2.5 py-1 rounded-full bg-white border border-slate-200 hover:bg-[#D7F59E] font-sans text-[11px] font-bold text-[#1B3800] cursor-pointer">Rp 100.000</button>
                        <button @click="setCashPreset(200000)" type="button" class="px-2.5 py-1 rounded-full bg-white border border-slate-200 hover:bg-[#D7F59E] font-sans text-[11px] font-bold text-[#1B3800] cursor-pointer">Rp 200.000</button>
                    </div>

                    <div class="flex items-center justify-between pt-2 border-t border-slate-200/80 text-xs">
                        <span class="font-medium text-slate-600">Kembalian</span>
                        <span
                            :class="cashInsufficient ? 'text-red-600' : 'text-emerald-700'"
                            class="font-sans text-sm font-extrabold"
                            x-text="cashInsufficient ? 'Uang Kurang' : formatRupiah(Math.max(0, cashChange))"
                        ></span>
                    </div>
                </div>

                {{-- Ringkasan Nominal --}}
                <div class="space-y-2 text-xs pt-2 border-t border-slate-100">
                    <div class="flex items-center justify-between text-slate-600">
                        <span>Subtotal Menu</span>
                        <span class="font-sans font-semibold text-[#1B3800]" x-text="formatRupiah(subtotal)"></span>
                    </div>
                    <div x-show="pointDiscount > 0" class="flex items-center justify-between text-emerald-700">
                        <span x-text="`Potongan Poin (${requestedPoints} poin)`"></span>
                        <span class="font-sans font-semibold" x-text="`-${formatRupiah(pointDiscount)}`"></span>
                    </div>
                    <div x-show="persenPajak > 0" class="flex items-center justify-between text-slate-600">
                        <span x-text="`Pajak (${persenPajak}%)`"></span>
                        <span class="font-sans font-semibold text-[#1B3800]" x-text="formatRupiah(taxAmount)"></span>
                    </div>
                    <div class="flex items-center justify-between pt-2.5 border-t border-slate-200/80 text-[#1B3800]">
                        <span class="font-sans text-sm font-extrabold">Total Tagihan</span>
                        <span class="font-sans text-2xl font-extrabold" x-text="formatRupiah(totalPay)"></span>
                    </div>
                    <div x-show="estimatedEarnedPoints > 0" class="flex items-center justify-between text-[11px] text-emerald-700 pt-1">
                        <span>Estimasi Poin Diperoleh Member</span>
                        <span class="font-bold" x-text="`+${estimatedEarnedPoints} Poin`"></span>
                    </div>
                </div>

                <div x-cloak x-show="errorMessage !== ''" class="rounded-xl bg-red-50 border border-red-200 px-3.5 py-2.5 text-xs text-red-700 font-medium" x-text="errorMessage"></div>

                <button
                    @click="submitCheckout()"
                    :disabled="submitting || items.length === 0 || cashInsufficient"
                    type="button"
                    class="w-full py-3.5 rounded-full bg-[#94DD22] hover:bg-[#83CA10] disabled:opacity-40 text-[#1B3800] font-sans text-sm font-extrabold inline-flex items-center justify-center gap-2 transition-colors shadow-xs cursor-pointer"
                >
                    <iconify-icon icon="lucide:check-circle-2" width="18" height="18" class="block"></iconify-icon>
                    <span x-text="submitting ? 'Memproses Transaksi...' : (paymentMethod !== 'tunai' && totalPay > 0 ? 'Bayar via Midtrans' : 'Konfirmasi & Bayar Tunai')"></span>
                </button>
            </aside>
        </div>

        @include('kasir.partials.qris-modal')
    </div>
@endsection
