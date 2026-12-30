@extends(app(\App\Services\RolePermissionService::class)->layoutForUser(auth()->user(), 'layouts.kasir'))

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
            viewMode: 'list',
            rooms: [],
            roomFilter: 'semua',
            selectedRoomId: null,
            availability: null,
            loadingAvailability: false,

            date: '',
            todayYmd: '',
            startOpen: false,
            startHour: null,
            endHour: '',
            selectedHours: [],
            timeWarning: '',
            duration: 0,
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

            paymentMethod: 'midtrans',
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
            get canDirectCheckinToday() {
                if (!this.isBookingToday || this.startHour === null || this.startHour === '' || !this.endHour) return false;
                try {
                    const parts = new Intl.DateTimeFormat('en-GB', {
                        timeZone: 'Asia/Jakarta', hour: '2-digit', minute: '2-digit', hour12: false,
                    }).formatToParts(new Date());
                    const hour = Number(parts.find((p) => p.type === 'hour')?.value ?? 0) % 24;
                    const minute = Number(parts.find((p) => p.type === 'minute')?.value ?? 0);
                    const nowMinutes = hour * 60 + minute;
                    return nowMinutes >= Number(this.startHour) * 60 && nowMinutes < Number(this.endHour) * 60;
                } catch {
                    return false;
                }
            },
            get effectiveParticipants() {
                return this.isShared ? Math.max(1, this.selectedSeatIds.length) : Math.max(1, Number(this.participants) || 1);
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
            get activeAddonsCount() {
                return this.activeAddonsList.reduce((sum, r) => sum + r.qty, 0);
            },
            get displayTimeSlots() {
                return (this.availability?.time_slots || []).filter((s) => Number(s.value) < 21);
            },
            get availableEndHours() {
                if (this.startHour === null || this.startHour === '') return [];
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
                const d = new Date(this.date + 'T00:00:00');
                if (Number.isNaN(d.getTime())) return this.date;
                return d.toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });
            },
            get timeRangeText() {
                if (!this.selectedHours.length) return '';
                const sorted = [...this.selectedHours].sort((a, b) => a - b);
                const start = String(sorted[0]).padStart(2, '0') + '.00';
                const end = String(sorted[sorted.length - 1] + 1).padStart(2, '0') + '.00';
                return `${start} - ${end}`;
            },
            get scheduleLabel() {
                if (!this.selectedHours.length || this.duration <= 0) return '-';
                return `${this.timeRangeText} WIB · ${this.duration} Jam`;
            },
            get subtotalRuangan() {
                if (this.duration <= 0) return 0;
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
                if (this.duration <= 0) return 0;
                if (this.quote) return Number(this.quote.total_bayar || 0);
                return Math.max(0, this.subtotalRuangan + this.subtotalMenu - this.pointDiscount + this.taxAmount);
            },
            get paketTarifLabel() {
                const key = this.quote?.paket_tarif || '';
                if (key === 'sesi_4_jam') return 'Paket Sesi 4 Jam';
                if (key === 'seharian_8_jam') return 'Paket Seharian 8 Jam';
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
            slotReasonLabel(reason) {
                if (reason === 'lewat') return 'Sudah Lewat';
                if (reason === 'maintenance') return 'Maintenance';
                if (reason === 'tutup') return 'Tutup';
                return 'Reserved';
            },
            formatRupiah(n) {
                return 'Rp' + new Intl.NumberFormat('id-ID').format(Number(n) || 0);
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
            async openRoomDetail(room) {
                this.selectedRoomId = room.id;
                this.viewMode = 'detail';
                this.errorMessage = '';
                this.quote = null;
                this.quoteError = '';
                this.startOpen = false;
                this.startHour = null;
                this.endHour = '';
                this.selectedHours = [];
                this.timeWarning = '';
                this.duration = 0;
                this.syncDefaultRoomOptions();
                window.scrollTo({ top: 0, behavior: 'smooth' });
                await this.refreshAvailability(true);
            },
            backToRoomList() {
                this.viewMode = 'list';
                this.startOpen = false;
                this.errorMessage = '';
                window.scrollTo({ top: 0, behavior: 'smooth' });
            },
            syncSeatSelection() {
                if (!this.isShared) return;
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
            },
            slotShortLabel(val) {
                return String(val).padStart(2, '0') + '.00';
            },
            slotRangeLabel(val) {
                const start = String(val).padStart(2, '0') + '.00';
                const end = String(Number(val) + 1).padStart(2, '0') + ':00';
                return `${start} - ${end}`;
            },
            toggleHour(hour) {
                const isSelected = this.selectedHours.includes(hour);
                const next = isSelected
                    ? this.selectedHours.filter((h) => h !== hour)
                    : [...this.selectedHours, hour].sort((a, b) => a - b);

                if (next.length > 8) {
                    this.timeWarning = 'Maksimal durasi pemesanan adalah 8 jam per transaksi.';
                    return;
                }

                const ok = next.every((v, i) => i === 0 || v - next[i - 1] === 1);
                if (!ok) {
                    this.timeWarning = 'Harap pilih jam secara berurutan (misal 11.00 dan 12.00), atau lepas centang jam awal/akhir.';
                    return;
                }

                this.timeWarning = '';
                this.selectedHours = next;
                this.duration = next.length;
                this.startHour = next.length ? next[0] : null;
                this.endHour = next.length ? String(next[next.length - 1] + 1) : '';
                if (!next.length) {
                    this.quote = null;
                    this.quoteError = '';
                }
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
            async refreshAvailability(keepEmptyTime = false) {
                const room = this.selectedRoom;
                if (!room || !room.availability_url) return;
                this.loadingAvailability = true;

                try {
                    const params = new URLSearchParams();
                    if (this.date) params.set('date', this.date);
                    if (this.startHour !== null && this.duration > 0) {
                        params.set('start_hour', String(this.startHour));
                        params.set('duration', String(this.duration));
                    } else {
                        params.set('duration', '1');
                    }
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
                        this.quote = (this.startHour !== null && this.duration > 0) ? payload.quote : null;
                        this.quoteError = (this.startHour !== null && this.duration > 0) ? (payload.quote_error || '') : '';

                        if (!keepEmptyTime && this.selectedHours.length > 0) {
                            const availableSet = new Set(this.displayTimeSlots.filter((s) => !s.reserved).map((s) => Number(s.value)));
                            const allValid = this.selectedHours.every((h) => availableSet.has(h));
                            if (!allValid) {
                                this.selectedHours = [];
                                this.startHour = null;
                                this.endHour = '';
                                this.duration = 0;
                                this.quote = null;
                            }
                        }

                        this.syncSeatSelection();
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
                }

                if (!token) {
                    this.errorMessage = payload.message || 'Token pembayaran Midtrans tidak tersedia. Coba lagi.';
                    return;
                }

                const loaded = await this.loadSnapJs(snap.snap_js_url, snap.client_key);
                if (!loaded || !window.snap) {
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
                        window.location.href = receiptUrl;
                    },
                    onError: async () => {
                        const st = await this.syncMidtransStatus(statusUrl);
                        this.errorMessage = (st && st.message) ? st.message : 'Pembayaran Midtrans gagal atau dibatalkan.';
                        if (st && st.paid) window.location.href = st.receipt_url || receiptUrl;
                    }
                });
            },
            async submitRoomBooking() {
                if (this.submitting || !this.selectedRoom) return;
                this.errorMessage = '';

                if (this.startHour === null || this.duration <= 0) {
                    this.errorMessage = 'Pilih minimal 1 jam yang tersedia terlebih dahulu.';
                    this.startOpen = true;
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
                            direct_checkin: this.canDirectCheckinToday && this.directCheckin,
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
                    this.errorMessage = 'Terjadi gangguan koneksi saat menyimpan transaksi ruangan.';
                    this.submitting = false;
                }
            }
        }"
        class="space-y-6 pg-calm-catalog"
    >
        @if (empty($rooms))
            <div class="rounded-2xl border border-dashed border-slate-300 bg-[#F4F6EE]/60 p-10 text-center">
                <p class="font-sans text-sm font-bold text-[#1B3800]">Belum ada ruangan aktif yang disetujui</p>
                <p class="mt-1 font-body text-xs text-slate-500">Hubungi Admin/Owner untuk mengaktifkan ruangan coworking terlebih dahulu.</p>
            </div>
        @else
            {{-- ================= VIEW 1: DAFTAR RUANGAN COWORKING SPACE ================= --}}
            <div x-show="viewMode === 'list'" class="space-y-6">
                <div class="flex flex-col md:flex-row md:items-start md:justify-between gap-4">
                    <div class="max-w-xl">
                        <h1 class="font-sans text-2xl sm:text-3xl font-extrabold text-[#1B3800] tracking-tight">
                            Daftar Ruangan Coworking Space
                        </h1>
                        <p class="mt-1 font-body text-xs sm:text-sm text-slate-600 leading-relaxed">
                            Transaksi Ruangan &middot; Pilih salah satu ruangan di bawah ini lalu tekan tombol Pesan untuk membuka form pemesanan khusus ruangan tersebut.
                        </p>
                    </div>

                    {{-- Tab Filter: Semua / Shared / Private --}}
                    <div class="grid grid-cols-1 min-[380px]:grid-cols-3 sm:flex items-center gap-2 w-full sm:w-auto shrink-0">
                        @foreach (['semua' => 'Semua', 'shared' => 'Shared', 'private' => 'Private'] as $key => $label)
                            <button
                                type="button"
                                @click="roomFilter = @js($key)"
                                :class="roomFilter === @js($key)
                                    ? 'bg-[#1B3800] text-white border-[#1B3800]'
                                    : 'bg-white text-[#1B3800] border-slate-200 hover:border-[#94DD22]'"
                                class="px-4 py-2 sm:py-1.5 rounded-full text-xs font-semibold border text-center transition-all cursor-pointer"
                            >
                                {{ $label }}
                            </button>
                        @endforeach
                    </div>
                </div>

                {{-- Grid 2 Kolom Kartu Ruangan --}}
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <template x-for="room in filteredRooms" :key="room.id">
                        <article class="rounded-3xl border border-slate-200 bg-white overflow-hidden shadow-xs hover:border-[#94DD22] hover:shadow-md transition-all duration-300 flex flex-col justify-between">
                            <div>
                                <div class="aspect-[16/9] bg-slate-100 overflow-hidden">
                                    <img
                                        :src="room.image"
                                        :alt="room.name"
                                        x-on:error="$el.src = room.fallback"
                                        class="w-full h-full object-cover"
                                    >
                                </div>

                                <div class="p-5 sm:p-6">
                                    <div class="flex items-start justify-between gap-3">
                                        <div>
                                            <p class="font-body text-[11px] font-medium text-slate-500" x-text="`${room.type_label} · ${room.capacity_label}`"></p>
                                            <h2 class="mt-0.5 font-sans text-lg sm:text-xl font-extrabold text-[#1B3800]" x-text="room.name"></h2>
                                        </div>

                                        <div class="text-right shrink-0">
                                            <p class="font-sans text-lg sm:text-xl font-extrabold text-[#1B3800]" x-text="formatRupiah(room.rates.per_jam)"></p>
                                            <p class="font-body text-[10px] text-slate-500">/jam</p>
                                        </div>
                                    </div>

                                    <p x-show="room.description" class="mt-2.5 font-body text-xs text-slate-600 leading-relaxed line-clamp-2" x-text="room.description"></p>

                                    <div class="mt-3 flex flex-wrap gap-3.5">
                                        <template x-if="room.rates.sesi_4_jam">
                                            <span class="px-3 py-1 rounded-full bg-[#F4F6EE] border border-[#C3E69A]/70 text-[#1B3800] font-sans text-[11px] font-semibold" x-text="`Sesi 4 Jam: ${formatRupiah(room.rates.sesi_4_jam)}`"></span>
                                        </template>
                                        <template x-if="room.rates.seharian_8_jam">
                                            <span class="px-3 py-1 rounded-full bg-[#F4F6EE] border border-[#C3E69A]/70 text-[#1B3800] font-sans text-[11px] font-semibold" x-text="`Seharian 8 Jam: ${formatRupiah(room.rates.seharian_8_jam)}`"></span>
                                        </template>
                                    </div>

                                    <template x-if="room.bonus_options && room.bonus_options.length > 0">
                                        <p class="mt-3 pt-3 border-t border-slate-100 font-body text-[11px] text-slate-500">
                                            <strong class="text-[#1B3800]">Bonus Gratis:</strong>
                                            <span x-text="room.bonus_options.map((b) => b.name || b.label).join(', ')"></span>
                                        </p>
                                    </template>
                                </div>
                            </div>

                            <div class="px-5 sm:px-6 pb-5 sm:pb-6">
                                <button
                                    type="button"
                                    @click="openRoomDetail(room)"
                                    class="w-full py-2.5 px-5 rounded-full bg-[#94DD22] hover:bg-[#83CA10] text-[#1B3800] font-sans text-xs sm:text-sm font-extrabold inline-flex items-center justify-center gap-2 transition-all active:scale-95 cursor-pointer shadow-2xs"
                                >
                                    <span x-text="`Pesan ${room.name}`"></span>
                                    <iconify-icon icon="lucide:arrow-right" width="15" height="15"></iconify-icon>
                                </button>
                            </div>
                        </article>
                    </template>
                </div>
            </div>

            {{-- ================= VIEW 2: DETAIL PESANAN RUANGAN ================= --}}
            <div x-cloak x-show="viewMode === 'detail' && selectedRoom" class="space-y-6">

                {{-- Header Detail --}}
                <div class="space-y-2.5">
                    <button
                        type="button"
                        @click="backToRoomList()"
                        class="group inline-flex items-center gap-2 pl-2 pr-4 py-1.5 rounded-full border border-[#C3E69A] bg-white hover:bg-[#F7FAF1] hover:border-[#94DD22] text-xs font-sans font-bold text-[#1B3800] shadow-2xs transition-all duration-200 active:scale-95 cursor-pointer"
                    >
                        <span class="w-6 h-6 rounded-full bg-[#F4F6EE] group-hover:bg-[#94DD22] text-[#1B3800] flex items-center justify-center transition-colors shrink-0">
                            <iconify-icon icon="lucide:arrow-left" width="13" height="13" class="block transition-transform duration-200 group-hover:-translate-x-0.5"></iconify-icon>
                        </span>
                        <span>Kembali</span>
                    </button>

                    <h1 class="font-sans text-2xl sm:text-3xl font-extrabold text-[#1B3800] tracking-tight">
                        Detail Pesanan &middot; <span x-text="selectedRoom?.name"></span>
                    </h1>
                    <p class="mt-1 font-body text-xs sm:text-sm text-slate-600">
                        Lengkapi data tamu, tanggal, jam mulai s/d selesai, pilihan kursi, dan paket F&amp;B opsional.
                    </p>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

                    {{-- ================= KOLOM KIRI: FORM DETAIL PESANAN ================= --}}
                    <div class="lg:col-span-8 space-y-5">

                        {{-- Kartu Ruangan Dipilih --}}
                        <div class="rounded-2xl border border-slate-200 bg-white p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4 shadow-2xs">
                            <div class="flex items-center gap-3.5 min-w-0">
                                <img
                                    :src="selectedRoom?.image"
                                    :alt="selectedRoom?.name"
                                    x-on:error="$el.src = selectedRoom?.fallback"
                                    class="w-16 h-12 rounded-xl object-cover bg-slate-100 shrink-0"
                                >
                                <div class="min-w-0">
                                    <span class="block font-body text-[11px] text-slate-500">Ruangan Dipilih</span>
                                    <h2 class="font-sans text-sm sm:text-base font-extrabold text-[#1B3800] truncate" x-text="selectedRoom?.name"></h2>
                                    <p class="font-body text-[11px] text-slate-500">
                                        <span x-text="`${selectedRoom?.type_label || ''} · ${selectedRoom?.capacity_label || ''} · `"></span>
                                        <strong class="text-[#1B3800]" x-text="`${formatRupiah(selectedRoom?.rates?.per_jam)}/jam`"></strong>
                                    </p>
                                </div>
                            </div>
                        </div>

                        {{-- Card Utama Form --}}
                        <div class="rounded-3xl border border-slate-200 bg-white p-5 sm:p-6 space-y-5 shadow-2xs">

                            {{-- Harga Mulai Dari & Badge Pax --}}
                            <div class="flex items-start justify-between gap-3 pb-4 border-b border-slate-100">
                                <div>
                                    <span class="block font-sans text-[11px] font-bold text-[#6da813]">Mulai dari</span>
                                    <p class="font-sans text-2xl font-extrabold text-[#1B3800] tracking-tight">
                                        <span x-text="formatRupiah(selectedRoom?.rates?.per_jam)"></span><span class="text-xs font-normal text-slate-500">/jam</span>
                                    </p>
                                    <div class="mt-2 flex flex-wrap gap-2.5">
                                        <template x-if="selectedRoom?.rates?.sesi_4_jam">
                                            <span class="px-3 py-1 rounded-full bg-[#F4F6EE] border border-[#C3E69A] font-body text-[11px] font-semibold text-[#1B3800]" x-text="`Sesi 4 Jam: ${formatRupiah(selectedRoom.rates.sesi_4_jam)}`"></span>
                                        </template>
                                        <template x-if="selectedRoom?.rates?.seharian_8_jam">
                                            <span class="px-3 py-1 rounded-full bg-[#F4F6EE] border border-[#C3E69A] font-body text-[11px] font-semibold text-[#1B3800]" x-text="`Seharian 8 Jam: ${formatRupiah(selectedRoom.rates.seharian_8_jam)}`"></span>
                                        </template>
                                    </div>
                                </div>

                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-[#D7F59E] text-[#1B3800] font-sans text-[11px] font-bold shrink-0">
                                    <iconify-icon icon="lucide:users" width="13" height="13"></iconify-icon>
                                    <span x-text="`${effectiveParticipants} Pax`"></span>
                                </span>
                            </div>

                            {{-- Data Tamu / Member --}}
                            <div class="space-y-3.5">
                                <div class="grid grid-cols-2 sm:inline-flex items-center p-1 rounded-full bg-[#F4F6EE] border border-slate-200/70 w-full sm:w-auto">
                                    <button @click="selectCustomerMode('walkin')" :class="customerMode === 'walkin' ? 'bg-[#1B3800] text-white' : 'text-[#1B3800]'" type="button" class="px-4 py-1.5 rounded-full font-sans text-xs font-bold text-center cursor-pointer transition-colors">Tamu Walk-in</button>
                                    <button @click="selectCustomerMode('member')" :class="customerMode === 'member' ? 'bg-[#1B3800] text-white' : 'text-[#1B3800]'" type="button" class="px-4 py-1.5 rounded-full font-sans text-xs font-bold text-center cursor-pointer transition-colors">Member (Poin)</button>
                                </div>

                                <div x-show="customerMode === 'walkin'" class="space-y-3.5">
                                    <div>
                                        <label for="guest-name" class="block font-sans text-[11px] font-extrabold uppercase tracking-wider text-[#1B3800] mb-1.5">
                                            Nama Tamu
                                        </label>
                                        <input
                                            id="guest-name"
                                            x-model="namaTamu"
                                            type="text"
                                            placeholder="Default: Tamu Walk-in"
                                            class="w-full px-4 py-2.5 rounded-xl border border-slate-200 bg-white font-body text-xs sm:text-sm text-[#1B3800] focus:outline-none focus:border-[#94DD22] focus:ring-2 focus:ring-[#94DD22]/20"
                                        >
                                    </div>
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                                        <div>
                                            <label for="guest-phone" class="block font-sans text-[11px] font-extrabold uppercase tracking-wider text-[#1B3800] mb-1.5">
                                                No HP Tamu (Opsional)
                                            </label>
                                            <input
                                                id="guest-phone"
                                                x-model="noHpTamu"
                                                type="tel"
                                                placeholder="08xxxxxxxxxx"
                                                class="w-full px-4 py-2.5 rounded-xl border border-slate-200 bg-white font-body text-xs sm:text-sm text-[#1B3800] focus:outline-none focus:border-[#94DD22] focus:ring-2 focus:ring-[#94DD22]/20"
                                            >
                                        </div>
                                        <div>
                                            <label for="guest-email" class="block font-sans text-[11px] font-extrabold uppercase tracking-wider text-[#1B3800] mb-1.5">
                                                Email Tamu (Opsional)
                                            </label>
                                            <input
                                                id="guest-email"
                                                x-model="emailTamu"
                                                type="email"
                                                placeholder="tamu@email.com"
                                                class="w-full px-4 py-2.5 rounded-xl border border-slate-200 bg-white font-body text-xs sm:text-sm text-[#1B3800] focus:outline-none focus:border-[#94DD22] focus:ring-2 focus:ring-[#94DD22]/20"
                                            >
                                        </div>
                                    </div>
                                </div>

                                <div x-cloak x-show="customerMode === 'member'" class="space-y-3">
                                    <input
                                        x-model="memberQuery"
                                        @input.debounce.300ms="searchMembers()"
                                        type="search"
                                        placeholder="Cari nama, email, atau no. HP member..."
                                        class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-xs focus:outline-none focus:border-[#94DD22] focus:ring-2 focus:ring-[#94DD22]/20"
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
                                        <p x-show="memberQuery.trim().length < 2 && !selectedMember" class="text-xs text-slate-400 py-1.5 text-center">
                                            Ketik minimal 2 karakter nama, email, atau no. HP untuk mencari member.
                                        </p>
                                        <p x-show="memberQuery.trim().length >= 2 && members.length === 0 && !searchingMember" class="text-xs text-slate-400 py-1.5 text-center">
                                            Member tidak ditemukan.
                                        </p>
                                    </div>

                                    <div x-show="selectedMember" class="rounded-2xl bg-[#F4F6EE] border border-[#C3E69A]/70 p-3.5 space-y-2.5">
                                        <div class="flex items-center justify-between gap-2">
                                            <div>
                                                <p class="font-sans text-xs font-bold text-[#1B3800]" x-text="`Gunakan Poin — ${selectedMember?.nama || ''}`"></p>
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
                            </div>

                            {{-- Tanggal --}}
                            <div>
                                <div class="flex items-center justify-between mb-1.5">
                                    <label for="booking-date" class="block font-sans text-[11px] font-extrabold uppercase tracking-wider text-[#1B3800]">
                                        Tanggal
                                    </label>
                                    <span x-show="loadingAvailability" class="text-[11px] font-semibold text-slate-400">Memuat ketersediaan...</span>
                                </div>
                                <input
                                    id="booking-date"
                                    x-model="date"
                                    @change="refreshAvailability()"
                                    :min="availability?.min_date || todayYmd"
                                    :max="availability?.max_date || ''"
                                    type="date"
                                    required
                                    class="w-full px-4 py-2.5 rounded-full border border-slate-300 bg-white font-body text-xs sm:text-sm text-[#1B3800] focus:outline-none focus:border-[#94DD22] focus:ring-2 focus:ring-[#94DD22]/20"
                                >
                            </div>

                            {{-- Pilih Jam (Checklist Tunggal) & Durasi (Otomatis) --}}
                            <div class="grid grid-cols-1 sm:grid-cols-12 gap-4 items-start">
                                <div class="sm:col-span-7">
                                    <span class="block font-sans text-[11px] font-extrabold uppercase tracking-wider text-[#1B3800] mb-1.5">
                                        Pilih Jam (WIB)
                                    </span>

                                    {{-- Single Dropdown Checklist Jam (Tanpa Field s/d) --}}
                                    <div class="relative" @click.outside="startOpen = false">
                                        <button
                                            id="booking-time-select"
                                            type="button"
                                            @click="startOpen = !startOpen"
                                            :aria-expanded="startOpen"
                                            :class="startOpen ? 'rounded-t-2xl border-[#1B3800]' : 'rounded-2xl border-slate-300 hover:border-[#94DD22]'"
                                            class="w-full px-3.5 py-2.5 border bg-white flex items-center justify-between gap-2 font-body text-xs sm:text-sm font-semibold text-[#1B3800] transition-colors cursor-pointer"
                                        >
                                            <span class="flex items-center gap-2.5 min-w-0">
                                                <iconify-icon icon="lucide:clock" width="17" height="17" class="shrink-0 text-[#1B3800]"></iconify-icon>
                                                <span class="truncate" :class="!selectedHours.length && 'text-slate-400 font-normal'" x-text="selectedHours.length ? `${timeRangeText} WIB` : 'Pilih jam'"></span>
                                            </span>
                                            <iconify-icon icon="lucide:chevron-down" width="16" height="16" :class="startOpen && 'rotate-180'" class="shrink-0 text-[#1B3800] transition-transform duration-200"></iconify-icon>
                                        </button>

                                        <div
                                            x-cloak
                                            x-show="startOpen"
                                            x-transition
                                            class="absolute left-0 right-0 top-full z-30 rounded-b-2xl border border-t-0 border-[#1B3800] bg-white shadow-xl overflow-hidden max-h-64 overflow-y-auto divide-y divide-[#1B3800]/20"
                                        >
                                            <template x-for="slot in displayTimeSlots" :key="slot.value">
                                                <div>
                                                    <template x-if="slot.reserved">
                                                        <div class="flex items-center justify-between gap-3 px-4 py-2.5 bg-[#B5B8B4]/80 text-xs sm:text-sm text-slate-800 cursor-not-allowed select-none">
                                                            <span class="font-medium tabular-nums" x-text="slotShortLabel(slot.value)"></span>
                                                            <span class="inline-flex items-center gap-2">
                                                                <span class="font-body text-xs text-slate-700" x-text="slotReasonLabel(slot.reason).toLowerCase()"></span>
                                                                <span class="w-4 h-4 rounded-[3px] border border-slate-700/70 bg-transparent inline-flex items-center justify-center">
                                                                    <iconify-icon icon="lucide:check" width="12" height="12" class="text-slate-800"></iconify-icon>
                                                                </span>
                                                            </span>
                                                        </div>
                                                    </template>
                                                    <template x-if="!slot.reserved">
                                                        <button
                                                            type="button"
                                                            @click="toggleHour(Number(slot.value))"
                                                            :class="selectedHours.includes(Number(slot.value)) ? 'bg-[#D7F59E]/45 font-bold' : 'bg-white hover:bg-[#F4F6EE]'"
                                                            class="w-full flex items-center justify-between gap-3 px-4 py-2.5 text-xs sm:text-sm text-[#1B3800] cursor-pointer transition-colors text-left"
                                                        >
                                                            <span class="font-medium tabular-nums" x-text="slotRangeLabel(slot.value)"></span>
                                                            <span
                                                                :class="selectedHours.includes(Number(slot.value)) ? 'bg-[#1B3800] border-[#1B3800] text-white' : 'bg-white border-[#1B3800]/70'"
                                                                class="w-4 h-4 rounded-[3px] border inline-flex items-center justify-center shrink-0 transition-colors"
                                                            >
                                                                <iconify-icon x-show="selectedHours.includes(Number(slot.value))" icon="lucide:check" width="12" height="12"></iconify-icon>
                                                            </span>
                                                        </button>
                                                    </template>
                                                </div>
                                            </template>
                                        </div>
                                    </div>

                                    <span class="block mt-1 text-[10px] text-slate-500">
                                        *Centang jam secara berurutan (maksimal 8 jam)
                                    </span>
                                    <p x-cloak x-show="timeWarning" x-text="timeWarning" class="mt-1 text-xs text-red-600 font-medium"></p>
                                    <p x-show="availability && !availability.is_open" class="mt-1 text-xs text-red-600 font-medium">
                                        Ruangan tutup atau di luar batas hari pemesanan pada tanggal tersebut.
                                    </p>
                                </div>

                                <div class="sm:col-span-5">
                                    <span class="block font-sans text-[11px] font-extrabold uppercase tracking-wider text-[#1B3800] mb-1.5">
                                        Durasi (Otomatis)
                                    </span>
                                    <div
                                        id="booking-duration"
                                        class="w-full px-4 py-2.5 rounded-2xl border border-slate-200 bg-[#F4F6EE]/80 font-body text-xs sm:text-sm font-bold text-[#1B3800] flex items-center justify-between gap-2 select-none"
                                    >
                                        <span :class="duration === 0 && 'text-slate-400 font-normal'" x-text="duration > 0 ? `${duration} Jam` : '-'"></span>
                                        <span
                                            x-cloak
                                            x-show="(duration === 4 && selectedRoom?.rates?.sesi_4_jam) || (duration === 8 && selectedRoom?.rates?.seharian_8_jam)"
                                            class="px-2.5 py-0.5 rounded-full bg-[#D7F59E] text-[#1B3800] text-[10px] font-extrabold"
                                            x-text="duration === 4 ? 'Hemat 4 Jam' : 'Hemat 8 Jam'"
                                        ></span>
                                    </div>
                                    <span class="block mt-1 text-[10px] text-slate-500">
                                        Terisi otomatis sesuai jam yang dipilih
                                    </span>
                                </div>
                            </div>

                            {{-- Private: Jumlah Peserta --}}
                            <div x-show="!isShared" class="flex items-center justify-between rounded-2xl bg-[#F4F6EE] p-4">
                                <div>
                                    <p class="font-sans text-xs font-bold text-[#1B3800]">Jumlah Peserta (Private Room)</p>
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
                            <div x-cloak x-show="isShared" class="pt-2 space-y-3">
                                <div>
                                    <span class="block font-sans text-[11px] font-extrabold uppercase tracking-wider text-[#1B3800]">
                                        Pilih Tempat Duduk
                                    </span>
                                    <p class="mt-0.5 font-body text-[11px] text-slate-500">Klik satu atau lebih kursi yang tersedia pada zona meja.</p>
                                </div>

                                <div class="rounded-xl bg-[#F4F6EE] border border-[#C3E69A]/70 px-4 py-2.5 flex items-center justify-between text-xs font-sans font-bold text-[#1B3800]">
                                    <span x-text="selectedSeatCodes.length ? `Kursi dipilih: ${selectedSeatCodes.join(', ')}` : 'Belum ada kursi dipilih'"></span>
                                    <iconify-icon icon="lucide:armchair" width="16" height="16" class="text-[#1B3800] shrink-0"></iconify-icon>
                                </div>

                                <div class="flex flex-wrap items-center gap-4 font-body text-[11px] text-slate-600">
                                    <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-[#83CA10]"></span> Tersedia</span>
                                    <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-[#1B3800]"></span> Dipilih</span>
                                    <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-[#DCE1D6]"></span> Terisi</span>
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                                    <template x-for="zone in (availability?.seat_zones || [])" :key="zone.title">
                                        <div class="rounded-2xl border border-slate-200 bg-white p-4 space-y-2.5">
                                            <p class="text-center font-sans text-[10px] font-extrabold uppercase tracking-wider text-[#1B3800]" x-text="zone.title"></p>
                                            <div class="grid grid-cols-2 gap-2">
                                                <template x-for="seat in (zone.top || [])" :key="seat.id">
                                                    <button
                                                        type="button"
                                                        :disabled="seat.booked"
                                                        @click="toggleSeat(seat)"
                                                        :class="{
                                                            'bg-[#1B3800] text-white shadow-xs cursor-pointer': selectedSeatIds.includes(Number(seat.id)) && !seat.booked,
                                                            'bg-[#83CA10] hover:bg-[#94DD22] text-[#1B3800] cursor-pointer': !selectedSeatIds.includes(Number(seat.id)) && !seat.booked,
                                                            'bg-[#E4E8DF] text-slate-400 cursor-not-allowed': seat.booked
                                                        }"
                                                        class="py-1.5 rounded-full font-sans text-[11px] font-bold transition-all"
                                                        x-text="seat.code"
                                                    ></button>
                                                </template>
                                            </div>
                                            <div class="py-2 rounded-lg bg-[#EAECE6] text-center font-body text-[11px] font-medium text-slate-600" x-text="zone.table || zone.title"></div>
                                            <div class="grid grid-cols-2 gap-2">
                                                <template x-for="seat in (zone.bottom || [])" :key="seat.id">
                                                    <button
                                                        type="button"
                                                        :disabled="seat.booked"
                                                        @click="toggleSeat(seat)"
                                                        :class="{
                                                            'bg-[#1B3800] text-white shadow-xs cursor-pointer': selectedSeatIds.includes(Number(seat.id)) && !seat.booked,
                                                            'bg-[#83CA10] hover:bg-[#94DD22] text-[#1B3800] cursor-pointer': !selectedSeatIds.includes(Number(seat.id)) && !seat.booked,
                                                            'bg-[#E4E8DF] text-slate-400 cursor-not-allowed': seat.booked
                                                        }"
                                                        class="py-1.5 rounded-full font-sans text-[11px] font-bold transition-all"
                                                        x-text="seat.code"
                                                    ></button>
                                                </template>
                                            </div>
                                        </div>
                                    </template>
                                </div>
                            </div>

                            {{-- Bonus & Paket F&B --}}
                            <div class="pt-2 grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div x-show="selectedRoom && selectedRoom.bonus_options && selectedRoom.bonus_options.length > 0">
                                    <label class="block font-sans text-[11px] font-extrabold uppercase tracking-wider text-[#1B3800] mb-1.5">
                                        Bonus Bawaan (Gratis)
                                    </label>
                                    <select
                                        x-model="bonusId"
                                        @change="refreshAvailability()"
                                        class="w-full px-4 py-2.5 rounded-xl border border-slate-200 bg-white font-body text-xs sm:text-sm text-[#1B3800] focus:outline-none focus:border-[#94DD22] cursor-pointer"
                                    >
                                        <template x-for="b in (selectedRoom?.bonus_options || [])" :key="b.id">
                                            <option :value="String(b.id)" x-text="b.label"></option>
                                        </template>
                                    </select>
                                </div>

                                <div>
                                    <label class="block font-sans text-[11px] font-extrabold uppercase tracking-wider text-[#1B3800] mb-1.5">
                                        Paket F&amp;B (Opsional)
                                    </label>
                                    <select
                                        x-model="paketMenuId"
                                        @change="refreshAvailability()"
                                        class="w-full px-4 py-2.5 rounded-xl border border-slate-200 bg-white font-body text-xs sm:text-sm text-[#1B3800] focus:outline-none focus:border-[#94DD22] cursor-pointer"
                                    >
                                        <option value="">Tanpa paket</option>
                                        <template x-for="pkg in fnbPackages" :key="pkg.id">
                                            <option :value="String(pkg.id)" x-text="`${pkg.name} (+${formatRupiah(pkg.price)})`"></option>
                                        </template>
                                    </select>
                                </div>
                            </div>

                            {{-- Tambahan Menu Add-on Satuan --}}
                            <div class="pt-3 border-t border-slate-100 space-y-3">
                                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                    <div>
                                        <p class="font-sans text-xs font-extrabold text-[#1B3800]">
                                            Tambahan Menu Add-on Berbayar (Opsional)
                                        </p>
                                        <p class="font-body text-[11px] text-slate-500 mt-0.5" x-text="activeAddonsCount > 0 ? `${activeAddonsCount} item add-on dipilih — digabungkan ke satu pembayaran.` : 'Add-on digabungkan ke satu pembayaran & diantar ke ruangan.'"></p>
                                    </div>
                                    <button
                                        @click="showAddons = !showAddons"
                                        type="button"
                                        class="inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-xl bg-[#1B3800] hover:bg-[#274f02] text-white font-sans text-xs font-bold transition-colors shrink-0 cursor-pointer"
                                    >
                                        <iconify-icon icon="lucide:shopping-bag" width="14" height="14" class="text-[#94DD22]"></iconify-icon>
                                        <span x-text="showAddons ? 'Sembunyikan Add-on' : 'Pilih Menu Add-on'"></span>
                                    </button>
                                </div>

                                <div x-cloak x-show="showAddons" class="max-h-56 overflow-y-auto grid grid-cols-1 sm:grid-cols-2 gap-2.5 pt-1">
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
                            </div>

                            {{-- Opsi Check-in & Catatan --}}
                            <div class="pt-3 border-t border-slate-100 space-y-3">
                                <label x-show="canDirectCheckinToday" class="flex items-center gap-2.5 rounded-xl bg-[#F4F6EE] px-3.5 py-2.5 cursor-pointer">
                                    <input x-model="directCheckin" type="checkbox" class="rounded accent-[#1B3800] w-4 h-4">
                                    <span class="font-sans text-xs font-bold text-[#1B3800]">Langsung Check-in sekarang (tamu langsung masuk ruangan)</span>
                                </label>
                                <p x-show="isBookingToday && !canDirectCheckinToday" class="font-sans text-[11px] text-slate-500">
                                    Check-in langsung hanya tersedia jika waktu booking hari ini sudah dimulai.
                                </p>

                                <div>
                                    <label class="block font-sans text-[11px] font-extrabold uppercase tracking-wider text-[#1B3800] mb-1.5">
                                        Catatan (Opsional)
                                    </label>
                                    <input
                                        x-model="catatan"
                                        type="text"
                                        placeholder="Contoh: Butuh kabel HDMI tambahan / proyektor..."
                                        class="w-full px-4 py-2.5 rounded-xl border border-slate-200 bg-white font-body text-xs sm:text-sm text-[#1B3800] focus:outline-none focus:border-[#94DD22]"
                                    >
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- ================= KOLOM KANAN: RINGKASAN PEMBELIAN (STICKY) ================= --}}
                    <aside class="lg:col-span-4 lg:sticky lg:top-20 lg:max-h-[calc(100vh-6rem)] lg:overflow-y-auto rounded-3xl border border-slate-200 bg-white p-5 sm:p-6 space-y-4 shadow-2xs">
                        <h2 class="font-sans text-base sm:text-lg font-extrabold text-[#1B3800]">
                            Ringkasan Pembelian
                        </h2>

                        <div class="space-y-2.5 font-body text-xs">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-slate-500">Ruangan</span>
                                <span class="font-sans font-bold text-[#1B3800] text-right" x-text="selectedRoom?.name || '-'"></span>
                            </div>
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-slate-500">Tanggal Penggunaan</span>
                                <span class="font-sans font-bold text-[#1B3800]" x-text="formattedDate"></span>
                            </div>
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-slate-500">Jam &amp; Durasi</span>
                                <span class="font-sans font-bold text-[#1B3800] text-right" x-text="scheduleLabel"></span>
                            </div>
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-slate-500" x-text="isShared ? 'Kursi' : 'Jumlah Peserta'"></span>
                                <span class="font-sans font-bold text-[#1B3800] text-right" x-text="isShared ? (selectedSeatCodes.length ? selectedSeatCodes.join(', ') : '-') : `${effectiveParticipants} Pax`"></span>
                            </div>
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-slate-500">Skema Tarif</span>
                                <span class="font-sans font-bold text-[#1B3800]" x-text="paketTarifLabel"></span>
                            </div>
                        </div>

                        {{-- Metode Pembayaran --}}
                        <div class="pt-3 border-t border-slate-100">
                            <span class="block font-sans text-xs font-bold text-[#1B3800] mb-2">Metode Pembayaran</span>
                            <div class="grid grid-cols-2 gap-2">
                                <button
                                    @click="paymentMethod = 'tunai'"
                                    :class="paymentMethod === 'tunai'
                                        ? 'bg-[#D7F59E] border-[#94DD22] text-[#1B3800] font-bold shadow-2xs'
                                        : 'bg-white border-slate-200 text-slate-600 hover:border-[#1B3800]'"
                                    type="button"
                                    class="py-2.5 px-3 rounded-xl border font-sans text-xs flex items-center justify-center gap-1.5 transition-colors cursor-pointer"
                                >
                                    <iconify-icon icon="lucide:banknote" width="15" height="15"></iconify-icon>
                                    <span>Cash</span>
                                </button>
                                <button
                                    @click="paymentMethod = 'midtrans'"
                                    :class="paymentMethod === 'midtrans'
                                        ? 'bg-[#D7F59E] border-[#94DD22] text-[#1B3800] font-bold shadow-2xs'
                                        : 'bg-white border-slate-200 text-slate-600 hover:border-[#1B3800]'"
                                    type="button"
                                    class="py-2.5 px-3 rounded-xl border font-sans text-xs flex items-center justify-center gap-1.5 transition-colors cursor-pointer"
                                >
                                    <iconify-icon icon="lucide:credit-card" width="15" height="15"></iconify-icon>
                                    <span>Non Cash</span>
                                </button>
                            </div>
                            <p x-cloak x-show="paymentMethod === 'midtrans'" class="mt-2 font-body text-[11px] text-slate-500">
                                Non Cash membuka Payment Gateway Midtrans Snap (seperti di halaman pelanggan).
                            </p>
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

                        {{-- Rincian Biaya --}}
                        <div class="pt-3 border-t border-slate-100 space-y-2 font-body text-xs">
                            <div class="flex items-center justify-between">
                                <span class="text-slate-500" x-text="duration > 0 ? `Sewa Ruang (${duration} Jam)` : 'Sewa Ruang'"></span>
                                <span class="font-sans font-semibold text-[#1B3800]" x-text="formatRupiah(subtotalRuangan)"></span>
                            </div>
                            <div x-show="subtotalMenu > 0" class="flex items-center justify-between">
                                <span class="text-slate-500">Paket F&amp;B / Add-on</span>
                                <span class="font-sans font-semibold text-[#1B3800]" x-text="formatRupiah(subtotalMenu)"></span>
                            </div>
                            <div x-show="pointDiscount > 0" class="flex items-center justify-between text-emerald-700">
                                <span>Potongan Poin</span>
                                <span class="font-sans font-semibold" x-text="`-${formatRupiah(pointDiscount)}`"></span>
                            </div>
                            <div class="flex items-center justify-between">
                                <span class="text-slate-500" x-text="`Pajak (${persenPajak}%)`"></span>
                                <span class="font-sans font-semibold text-[#1B3800]" x-text="formatRupiah(taxAmount)"></span>
                            </div>
                        </div>

                        {{-- Total --}}
                        <div class="pt-3 border-t border-slate-100 flex items-center justify-between">
                            <span class="font-sans text-sm font-extrabold text-[#1B3800]">Total</span>
                            <span class="font-sans text-xl font-extrabold text-[#1B3800]" x-text="formatRupiah(totalPay)"></span>
                        </div>

                        <div x-cloak x-show="quoteError !== ''" class="rounded-xl bg-amber-50 border border-amber-200 px-3 py-2 text-xs text-amber-800" x-text="quoteError"></div>
                        <div x-cloak x-show="errorMessage !== ''" class="rounded-xl bg-red-50 border border-red-200 px-3 py-2 text-xs text-red-700 font-medium" x-text="errorMessage"></div>

                        {{-- Tombol Pesan Sekarang --}}
                        <button
                            type="button"
                            @click="submitRoomBooking()"
                            :disabled="submitting || startHour === null || duration <= 0 || (isShared && selectedSeatIds.length === 0) || cashInsufficient"
                            class="w-full py-3 px-5 rounded-full bg-[#1B3800] hover:bg-[#274f02] disabled:opacity-40 text-white font-sans text-xs sm:text-sm font-extrabold inline-flex items-center justify-center gap-2 shadow-sm transition-all active:scale-95 cursor-pointer"
                        >
                            <span x-text="submitting ? 'Menyimpan Booking...' : (paymentMethod !== 'tunai' && totalPay > 0 ? 'Bayar via Midtrans' : 'Pesan & Catat Pembayaran (Tunai)')"></span>
                            <iconify-icon icon="lucide:arrow-right" width="15" height="15"></iconify-icon>
                        </button>
                    </aside>
                </div>
            </div>
        @endif
    </div>
@endsection
