@extends('layouts.app')

@section('title', 'Pesan Menu — Pangrango Space')

@php
    $serviceData = $serviceData ?? [
        'cafe' => [
            'label' => 'Cafe',
            'desc' => 'Dine-in area kafe · pilih nomor meja',
            'enabled' => true,
            'locations' => ['Area Cafe Indoor', 'Area Cafe Outdoor'],
            'tables' => [],
        ],
        'cowork' => [
            'label' => 'Coworking Space',
            'desc' => 'Antar ke ruangan Private atau kursi Shared Anda',
            'enabled' => false,
            'rooms' => [],
        ],
    ];
    $categories = $categories ?? [['slug' => 'semua', 'label' => 'Semua']];
    $menus = $menus ?? [];
    $lockedTable = $lockedTable ?? null;
    $menuDraft = $menuDraft ?? null;

    $guestOrderConfig = [
        'serviceData' => $serviceData,
        'lockedTable' => $lockedTable,
        'menuDraft' => $menuDraft,
        'checkoutUrl' => route('guest.order.menu.checkout'),
    ];
@endphp

@section('content')
    <script type="application/json" id="guest-order-menu-config">@json($guestOrderConfig)</script>

    <section
        x-data="{
            serviceData: { cafe: { locations: ['Area Cafe Indoor'], tables: [] }, cowork: { enabled: false, rooms: [] } },
            lockedTable: null,
            checkoutUrl: '',
            serviceType: 'cafe',
            cafeLocation: 'Area Cafe Indoor',
            selectedRoomId: '',
            seat: '',
            notes: '',
            category: 'semua',
            search: '',
            selectedVariants: {},
            cart: [],
            submitting: false,
            errorMsg: '',
            toast: '',
            toastTimer: null,
            init() {
                const el = document.getElementById('guest-order-menu-config');
                if (el) {
                    const cfg = JSON.parse(el.textContent || '{}');
                    if (cfg.serviceData) this.serviceData = cfg.serviceData;
                    this.lockedTable = cfg.lockedTable || null;
                    this.checkoutUrl = cfg.checkoutUrl || '';

                    const firstRoom = (this.serviceData.cowork?.rooms || [])[0];
                    if (firstRoom) {
                        this.selectedRoomId = String(firstRoom.id);
                    }

                    if (this.lockedTable && this.lockedTable.locked) {
                        this.serviceType = this.lockedTable.service_type === 'cowork' ? 'cowork' : 'cafe';
                        if (this.serviceType === 'cafe') {
                            this.cafeLocation = this.lockedTable.area || 'Area Cafe Indoor';
                        } else if (this.lockedTable.room_id) {
                            this.selectedRoomId = String(this.lockedTable.room_id);
                        }
                        this.seat = this.lockedTable.seat_code || this.lockedTable.code || '';
                    } else if (cfg.menuDraft) {
                        this.serviceType = cfg.menuDraft.service_type === 'cowork' ? 'cowork' : 'cafe';
                        if (this.serviceType === 'cafe' && cfg.menuDraft.location) {
                            this.cafeLocation = cfg.menuDraft.location;
                        }
                        if (this.serviceType === 'cowork' && cfg.menuDraft.room_id) {
                            this.selectedRoomId = String(cfg.menuDraft.room_id);
                        }
                        this.seat = cfg.menuDraft.seat || (this.serviceData.cafe?.tables || [])[0]?.code || '';
                    } else {
                        this.cafeLocation = this.serviceData.cafe?.locations?.[0] || 'Area Cafe Indoor';
                        this.seat = (this.serviceData.cafe?.tables || [])[0]?.code || '';
                    }

                    if (cfg.menuDraft && Array.isArray(cfg.menuDraft.items)) {
                        this.cart = cfg.menuDraft.items.map((item) => ({
                            key: item.raw_id + (item.variant ? '::' + item.variant : ''),
                            id: String(item.raw_id),
                            name: item.name,
                            price: Number(item.unit_price) || 0,
                            qty: Number(item.qty) || 1,
                            variant: item.variant || ''
                        }));
                        this.notes = cfg.menuDraft.notes || '';
                    }
                }
                this.$watch('category', () => this.$nextTick(() => window.refreshPangrangoReveals?.()));
                this.$watch('search', () => this.$nextTick(() => window.refreshPangrangoReveals?.()));
            },
            get isTableLocked() {
                return Boolean(this.lockedTable && this.lockedTable.locked);
            },
            get coworkRooms() {
                return this.serviceData.cowork?.rooms || [];
            },
            get selectedCoworkRoom() {
                return this.coworkRooms.find((r) => String(r.id) === String(this.selectedRoomId)) || this.coworkRooms[0] || null;
            },
            get activeSeats() {
                if (this.serviceType === 'cafe') {
                    const tables = this.serviceData.cafe?.tables || [];
                    const filtered = tables.filter((t) => !t.area || t.area === this.cafeLocation);
                    return filtered.length > 0 ? filtered : tables;
                }
                const room = this.selectedCoworkRoom;
                return room && room.jenis_ruangan === 'shared' ? (room.seats || []) : [];
            },
            get needsSeatPicker() {
                if (this.serviceType === 'cafe') return this.activeSeats.length > 0;
                return this.selectedCoworkRoom?.jenis_ruangan === 'shared';
            },
            get deliveryLocation() {
                if (this.isTableLocked) {
                    return this.lockedTable.area || 'Area Cafe Indoor';
                }
                if (this.serviceType === 'cowork') {
                    return this.selectedCoworkRoom?.name || 'Coworking Space';
                }
                return this.cafeLocation;
            },
            get seatLabel() {
                if (this.isTableLocked) {
                    return this.lockedTable.label || this.lockedTable.code || 'Meja Terkunci';
                }
                if (this.serviceType === 'cafe') {
                    return this.seat ? `Meja ${this.seat}` : 'Area Cafe';
                }
                if (this.selectedCoworkRoom?.jenis_ruangan === 'private') {
                    return 'Ruang Private';
                }
                return this.seat ? `Kursi ${this.seat}` : 'Pilih Kursi';
            },
            get deliveryBadgeText() {
                const prefix = this.serviceType === 'cowork' ? 'Cowork' : 'Cafe';
                return `${prefix} · ${this.deliveryLocation} · ${this.seatLabel}`;
            },
            get cartSubtotal() {
                return this.cart.reduce((sum, i) => sum + i.price * i.qty, 0);
            },
            get cartItemCount() {
                return this.cart.reduce((sum, i) => sum + i.qty, 0);
            },
            get visibleMenusCount() {
                const q = this.search.trim().toLowerCase();
                return Array.from(this.$refs.menuGrid?.querySelectorAll('[data-category]') || [])
                    .filter((el) => (this.category === 'semua' || el.dataset.category === this.category) && (!q || el.dataset.search.includes(q)))
                    .length;
            },
            formatRupiah(n) {
                return 'Rp ' + new Intl.NumberFormat('id-ID').format(Number(n) || 0);
            },
            setServiceType(type) {
                if (this.isTableLocked) return;
                if (type === 'cowork' && !this.serviceData.cowork?.enabled) return;
                this.serviceType = type;
                this.syncDefaultSeat();
            },
            onCafeLocationChange() {
                if (this.isTableLocked) return;
                this.syncDefaultSeat();
            },
            onCoworkRoomChange() {
                if (this.isTableLocked) return;
                this.syncDefaultSeat();
            },
            syncDefaultSeat() {
                if (this.isTableLocked) return;
                if (this.serviceType === 'cafe') {
                    const tables = this.activeSeats;
                    if (!tables.some((t) => t.code === this.seat)) {
                        this.seat = tables[0]?.code || '';
                    }
                    return;
                }
                const room = this.selectedCoworkRoom;
                if (room && room.jenis_ruangan === 'shared') {
                    const avail = (room.seats || []).filter((s) => !s.booked);
                    this.seat = avail[0]?.code || '';
                } else {
                    this.seat = '';
                }
            },
            selectSeat(code, booked) {
                if (this.isTableLocked || booked) return;
                this.seat = code;
            },
            setVariant(itemId, variantLabel) {
                this.selectedVariants = { ...this.selectedVariants, [itemId]: variantLabel };
            },
            getVariant(itemId, fallback) {
                return this.selectedVariants[itemId] || fallback || '';
            },
            matches(cat, searchText) {
                const q = this.search.trim().toLowerCase();
                return (this.category === 'semua' || cat === this.category) && (!q || searchText.includes(q));
            },
            addToCart(item, defaultVariant) {
                const variant = this.getVariant(item.id, defaultVariant);
                const key = item.id + (variant ? '::' + variant : '');
                const found = this.cart.find((i) => i.key === key);
                if (found) found.qty++;
                else this.cart.push({ key, id: item.id, name: item.name, price: Number(item.price) || 0, qty: 1, variant });
                this.errorMsg = '';
                const label = variant ? `${item.name} (${variant})` : item.name;
                this.showCartToast(`${label} telah ditambahkan ke pesanan.`);
            },
            showCartToast(msg) {
                this.toast = msg;
                if (this.toastTimer) clearTimeout(this.toastTimer);
                this.toastTimer = setTimeout(() => {
                    this.toast = '';
                }, 3200);
            },
            scrollToCart() {
                document.getElementById('guest-cart-panel')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
            },
            updateQty(idx, delta) {
                this.cart[idx].qty += delta;
                if (this.cart[idx].qty <= 0) this.cart.splice(idx, 1);
            },
            async proceedToPayment() {
                if (this.submitting) return;
                if (this.cart.length === 0) {
                    this.errorMsg = 'Pilih minimal 1 menu terlebih dahulu sebelum melanjutkan ke pembayaran.';
                    return;
                }
                if (!this.isTableLocked && this.serviceType === 'cowork' && this.selectedCoworkRoom?.jenis_ruangan === 'shared' && !this.seat) {
                    this.errorMsg = 'Silakan pilih nomor kursi terlebih dahulu untuk ruangan Shared.';
                    return;
                }

                this.submitting = true;
                this.errorMsg = '';
                try {
                    const res = await fetch(this.checkoutUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content || ''
                        },
                        body: JSON.stringify({
                            service_type: this.serviceType,
                            room_id: this.serviceType === 'cowork' ? Number(this.selectedCoworkRoom?.id || 0) : null,
                            location: this.deliveryLocation,
                            seat: this.seat || null,
                            notes: this.notes || null,
                            items: this.cart.map((i) => ({
                                id: String(i.id),
                                qty: Number(i.qty),
                                variant: i.variant || null
                            }))
                        })
                    });

                    const data = await res.json().catch(() => ({}));
                    if (!res.ok || !data.ok) {
                        const firstErr = data?.errors ? Object.values(data.errors).flat()[0] : null;
                        this.errorMsg = firstErr || data.message || 'Gagal memproses pesanan. Silakan coba lagi.';
                        return;
                    }

                    if (data.redirect_url) {
                        window.location.href = data.redirect_url;
                    }
                } catch (e) {
                    this.errorMsg = 'Terjadi kesalahan jaringan. Silakan coba lagi.';
                } finally {
                    this.submitting = false;
                }
            }
        }"
        class="bg-white pt-8 pb-20 sm:pt-10 sm:pb-24"
    >
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

            {{-- ================= HEADER ================= --}}
            <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-4 animate-fade-up">
                <div>
                    <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-[#D7F59E] text-[#1B3800] font-sans text-[11px] font-bold">
                        <iconify-icon icon="lucide:sparkles" width="13" height="13"></iconify-icon>
                        <span>Pesan Langsung Tanpa Login &middot; Login Saat Pembayaran</span>
                    </div>
                    <h1 class="mt-3 font-sans text-2xl sm:text-3xl lg:text-4xl font-extrabold text-[#1B3800] tracking-tight">
                        Pesan Menu Pangrango Space
                    </h1>
                    <p class="mt-1.5 font-body text-xs sm:text-sm text-slate-600 max-w-2xl">
                        Pilih kopi, minuman segar, pastry, atau paket hemat langsung ke meja atau ruang kerja Anda. Masuk akun hanya dibutuhkan saat melanjutkan ke pembayaran.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                    @if (empty($lockedTable))
                        <a
                            href="{{ route('table.qr.scanner') }}"
                            class="inline-flex items-center gap-2 px-4 py-2.5 rounded-full bg-[#1B3800] hover:bg-[#274f02] text-white font-sans text-xs font-bold shadow-xs transition-all active:scale-95"
                        >
                            <iconify-icon icon="lucide:qr-code" width="15" height="15" class="text-[#94DD22]"></iconify-icon>
                            <span>Scan Barcode Meja</span>
                        </a>
                    @endif

                    <div class="relative w-full sm:w-64">
                        <span class="absolute inset-y-0 left-3.5 flex items-center text-slate-400 pointer-events-none">
                            <iconify-icon icon="lucide:search" width="16" height="16"></iconify-icon>
                        </span>
                        <input
                            x-model="search"
                            type="text"
                            placeholder="Cari menu favorit..."
                            aria-label="Cari menu"
                            class="w-full pl-10 pr-4 py-2.5 rounded-full border border-slate-300 bg-[#F4F6EE]/70 font-body text-xs text-[#333333] placeholder:text-slate-400 focus:outline-none focus:bg-white focus:border-[#94DD22] focus:ring-2 focus:ring-[#94DD22]/25 transition-all"
                        >
                    </div>
                </div>
            </div>

            {{-- ================= FLASH ALERTS ================= --}}
            @if (session('success'))
                <div class="mt-5 p-3.5 rounded-2xl border border-[#94DD22] bg-[#F4F6EE] text-xs sm:text-sm font-body text-[#1B3800] flex items-center gap-2.5">
                    <iconify-icon icon="lucide:check-circle-2" width="18" height="18" class="text-[#5b8e09] shrink-0"></iconify-icon>
                    <span>{{ session('success') }}</span>
                </div>
            @endif

            @if (session('warning'))
                <div class="mt-5 p-3.5 rounded-2xl border border-amber-300 bg-amber-50 text-xs sm:text-sm font-body text-amber-900 flex items-center gap-2.5">
                    <iconify-icon icon="lucide:alert-circle" width="18" height="18" class="text-amber-600 shrink-0"></iconify-icon>
                    <span>{{ session('warning') }}</span>
                </div>
            @endif

            {{-- ================= LAYOUT 2 KOLOM ================= --}}
            <div class="mt-6 grid grid-cols-1 xl:grid-cols-12 gap-6 items-start">

                {{-- KOLOM KIRI (8/12): MEJA/LOKASI + KATEGORI + MENU --}}
                <div class="xl:col-span-8 space-y-6">

                    {{-- BOX LOKASI & NOMOR MEJA --}}
                    @if (!empty($lockedTable))
                        <div class="rounded-2xl border-2 border-[#1B3800] bg-[#F4F6EE] p-5 sm:p-6 shadow-xs">
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                <div class="flex items-start gap-3">
                                    <span class="w-10 h-10 rounded-xl bg-[#1B3800] text-[#94DD22] flex items-center justify-center shrink-0">
                                        <iconify-icon icon="lucide:lock" width="18" height="18"></iconify-icon>
                                    </span>
                                    <div>
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-[#D7F59E] text-[#1B3800] font-sans text-[10px] font-extrabold uppercase tracking-wide">
                                            <iconify-icon icon="lucide:qr-code" width="11" height="11"></iconify-icon>
                                            <span>Terkunci via Scan Barcode Meja</span>
                                        </span>
                                        <h2 class="mt-1.5 font-sans text-base sm:text-lg font-extrabold text-[#1B3800]">
                                            {{ $lockedTable['label'] ?? $lockedTable['code'] }} &middot; {{ $lockedTable['area'] ?? 'Area Cafe' }}
                                        </h2>
                                        <p class="mt-0.5 font-body text-xs text-slate-600">
                                            Nomor meja otomatis dikunci dari hasil scan QR dan tidak dapat diubah manual agar pesanan tepat sasaran.
                                        </p>
                                    </div>
                                </div>

                                <div class="sm:w-52 shrink-0">
                                    <label for="locked-table-display" class="block font-sans text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">
                                        Nomor Meja (Terkunci)
                                    </label>
                                    <input
                                        id="locked-table-display"
                                        type="text"
                                        value="{{ $lockedTable['code'] }} — {{ $lockedTable['label'] ?? $lockedTable['code'] }}"
                                        readonly
                                        disabled
                                        class="w-full px-3.5 py-2 rounded-xl border border-[#1B3800]/30 bg-white/80 font-mono text-xs font-extrabold text-[#1B3800] cursor-not-allowed select-none"
                                    >
                                </div>
                            </div>
                        </div>
                    @else
                        <div class="rounded-2xl border border-[#C3E69A] bg-[#F4F6EE] p-5 sm:p-6">
                            <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3">
                                <div>
                                    <h2 class="font-sans text-sm sm:text-base font-extrabold text-[#1B3800]">
                                        Lokasi Pengantaran &amp; Nomor Meja
                                    </h2>
                                    <p class="mt-0.5 font-body text-xs text-slate-600">
                                        Pilih nomor meja Cafe, ruangan Coworking, atau scan QR yang tersedia di meja Anda.
                                    </p>
                                </div>

                                <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-[#D7F59E] text-[#1B3800] font-body text-[11px] font-bold shrink-0">
                                    <iconify-icon icon="lucide:map-pin" width="14" height="14" class="shrink-0"></iconify-icon>
                                    <span x-text="deliveryBadgeText"></span>
                                </span>
                            </div>

                            {{-- Jenis Layanan --}}
                            <div class="mt-4 grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <button
                                    type="button"
                                    @click="setServiceType('cafe')"
                                    :disabled="Boolean(isTableLocked)"
                                    :class="serviceType === 'cafe' ? 'border-2 border-[#1B3800]' : 'border border-slate-200 hover:border-[#94DD22]'"
                                    class="flex items-center gap-3 p-3.5 rounded-xl bg-white text-left transition-all cursor-pointer"
                                >
                                    <span
                                        :class="serviceType === 'cafe' ? 'bg-[#1B3800] text-[#94DD22]' : 'bg-slate-100 text-[#1B3800]'"
                                        class="w-9 h-9 rounded-lg flex items-center justify-center shrink-0 transition-colors"
                                    >
                                        <iconify-icon icon="lucide:coffee" width="16" height="16"></iconify-icon>
                                    </span>
                                    <div>
                                        <span class="block font-sans text-xs font-bold text-[#1B3800]">Cafe</span>
                                        <span class="block font-body text-[11px] text-slate-500">Dine-in area kafe &middot; pilih nomor meja</span>
                                    </div>
                                </button>

                                <button
                                    type="button"
                                    @click="setServiceType('cowork')"
                                    :disabled="Boolean(isTableLocked || !serviceData.cowork?.enabled)"
                                    :class="!serviceData.cowork?.enabled
                                        ? 'bg-slate-50 border border-dashed border-slate-300 opacity-65 cursor-not-allowed'
                                        : (serviceType === 'cowork' ? 'border-2 border-[#1B3800] bg-white cursor-pointer' : 'border border-slate-200 bg-white hover:border-[#94DD22] cursor-pointer')"
                                    class="flex items-center gap-3 p-3.5 rounded-xl text-left transition-all"
                                >
                                    <span
                                        :class="serviceType === 'cowork' ? 'bg-[#1B3800] text-[#94DD22]' : 'bg-slate-100 text-[#1B3800]'"
                                        class="w-9 h-9 rounded-lg flex items-center justify-center shrink-0 transition-colors"
                                    >
                                        <iconify-icon icon="lucide:layout-grid" width="16" height="16"></iconify-icon>
                                    </span>
                                    <div class="min-w-0 flex-1">
                                        <span class="block font-sans text-xs font-bold text-[#1B3800]">Coworking Space</span>
                                        <span class="block font-body text-[11px] text-slate-500">Antar ke ruangan Private / kursi Shared</span>
                                    </div>
                                </button>
                            </div>

                            {{-- Pilih Area Cafe --}}
                            <div x-show="serviceType === 'cafe'" class="mt-4">
                                <label for="guest-cafe-location" class="block font-sans text-xs font-bold text-[#1B3800] mb-1.5">
                                    Area Cafe
                                </label>
                                <select
                                    id="guest-cafe-location"
                                    x-model="cafeLocation"
                                    @change="onCafeLocationChange()"
                                    :disabled="Boolean(isTableLocked)"
                                    class="w-full sm:w-80 px-4 py-2.5 rounded-xl border border-slate-300 bg-white font-body text-xs text-[#333333] focus:outline-none focus:border-[#94DD22] cursor-pointer"
                                >
                                    <template x-for="loc in (serviceData.cafe?.locations || [])" :key="loc">
                                        <option :value="loc" x-text="loc"></option>
                                    </template>
                                </select>
                            </div>

                            {{-- Pilih Ruangan Coworking --}}
                            <div x-cloak x-show="serviceType === 'cowork'" class="mt-4">
                                <label for="guest-cowork-room" class="block font-sans text-xs font-bold text-[#1B3800] mb-1.5">
                                    Pilih Ruangan Coworking
                                </label>
                                <select
                                    id="guest-cowork-room"
                                    x-model="selectedRoomId"
                                    @change="onCoworkRoomChange()"
                                    :disabled="Boolean(isTableLocked)"
                                    class="w-full sm:w-80 px-4 py-2.5 rounded-xl border border-slate-300 bg-white font-body text-xs text-[#333333] focus:outline-none focus:border-[#94DD22] cursor-pointer"
                                >
                                    <template x-for="room in coworkRooms" :key="room.id">
                                        <option :value="String(room.id)" x-text="`${room.name} (${room.jenis_ruangan === 'private' ? 'Private' : 'Shared'})`"></option>
                                    </template>
                                </select>

                                <p x-show="selectedCoworkRoom?.jenis_ruangan === 'private'" class="mt-2 font-body text-[11px] text-[#5b8e09] font-semibold">
                                    Ruang Private dipilih — pesanan diantarkan langsung ke ruangan.
                                </p>
                            </div>

                            {{-- Pilih Nomor Meja / Kursi --}}
                            <div x-show="needsSeatPicker" class="mt-4">
                                <span class="block font-sans text-xs font-bold text-[#1B3800] mb-2" x-text="serviceType === 'cafe' ? 'Pilih Nomor Meja Cafe' : 'Pilih Kursi Ruangan'"></span>
                                <div class="flex flex-wrap items-center gap-2">
                                    <template x-for="s in activeSeats" :key="s.code">
                                        <button
                                            type="button"
                                            :disabled="Boolean(s.booked || isTableLocked)"
                                            @click="selectSeat(s.code, s.booked)"
                                            :class="s.booked
                                                ? 'bg-slate-200/70 border-slate-200 text-slate-400 cursor-not-allowed'
                                                : (seat === s.code ? 'bg-[#1B3800] border-[#1B3800] text-white shadow-xs cursor-pointer' : 'bg-white border-slate-300 text-[#1B3800] hover:border-[#94DD22] cursor-pointer')"
                                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border text-[11px] font-bold transition-all"
                                        >
                                            <iconify-icon icon="lucide:armchair" width="14" height="14" class="shrink-0"></iconify-icon>
                                            <span x-text="s.label || s.code"></span>
                                        </button>
                                    </template>
                                </div>
                            </div>
                        </div>
                    @endif

                    {{-- TAB KATEGORI --}}
                    <div class="flex flex-wrap items-center gap-2" role="tablist" aria-label="Kategori Menu">
                        @foreach ($categories as $cat)
                            <button
                                type="button"
                                role="tab"
                                @click="category = @js($cat['slug'])"
                                :class="category === @js($cat['slug'])
                                    ? 'bg-[#1B3800] text-white font-bold shadow-2xs'
                                    : 'bg-[#F4F6EE] text-[#333333] font-medium hover:bg-[#94DD22]/25 hover:text-[#1B3800]'"
                                class="px-4 py-1.5 rounded-full text-xs transition-all duration-200 cursor-pointer"
                            >
                                {{ $cat['label'] }}
                            </button>
                        @endforeach
                    </div>

                    {{-- GRID MENU --}}
                    <div x-ref="menuGrid" class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                        @foreach ($menus as $idx => $item)
                            @php
                                $catSlug = $item->category_slug ?? \Illuminate\Support\Str::slug($item->category);
                                $searchStr = \Illuminate\Support\Str::lower($item->name.' '.$item->description.' '.$item->category);
                                $servings = is_array($item->servings ?? null) ? $item->servings : [];
                                $defaultServing = $servings[0] ?? '';
                            @endphp
                            <article
                                x-show="matches(@js($catSlug), @js($searchStr))"
                                x-transition.opacity.duration.200ms
                                class="reveal bg-white rounded-2xl border border-slate-300 hover:border-[#94DD22] overflow-hidden shadow-2xs hover:shadow-lg transition-all duration-300 flex flex-col justify-between group"
                                data-delay="{{ ($idx % 4) * 50 }}"
                                data-category="{{ $catSlug }}"
                                data-search="{{ $searchStr }}"
                            >
                                <div>
                                    <div class="relative h-48 overflow-hidden bg-slate-100">
                                        <img
                                            src="{{ $item->image }}"
                                            alt="{{ $item->name }}"
                                            loading="lazy"
                                            class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500"
                                        >
                                        <span class="absolute top-3 right-3 px-2.5 py-1 rounded-full bg-[#1B3800]/85 text-[#94DD22] text-[10px] font-bold">
                                            {{ $item->category }}
                                        </span>
                                    </div>

                                    <div class="p-4 sm:p-5 pb-2">
                                        <h3 class="font-sans text-base sm:text-lg font-bold text-[#1B3800]">
                                            {{ $item->name }}
                                        </h3>
                                        <p class="mt-1 font-body text-xs text-[#333333] leading-[1.5]">
                                            {{ $item->description }}
                                        </p>

                                        @if (count($servings) > 0)
                                            <div class="mt-3 flex flex-wrap gap-1.5">
                                                @foreach ($servings as $srv)
                                                    <button
                                                        type="button"
                                                        @click="setVariant(@js($item->id), @js($srv))"
                                                        :class="getVariant(@js($item->id), @js($defaultServing)) === @js($srv)
                                                            ? 'bg-[#D7F59E] border-[#1B3800] text-[#1B3800] font-bold'
                                                            : 'bg-white border-slate-200 text-slate-600 hover:border-[#94DD22]'"
                                                        class="px-2.5 py-1 rounded-full border text-[10px] transition-colors cursor-pointer"
                                                    >
                                                        {{ $srv }}
                                                    </button>
                                                @endforeach
                                            </div>
                                        @endif
                                    </div>
                                </div>

                                <div class="px-4 sm:px-5 pb-4 sm:pb-5 pt-3 flex items-center justify-between gap-2">
                                    <p class="font-sans text-lg sm:text-xl font-extrabold text-[#1B3800]">
                                        Rp {{ number_format((int) $item->price, 0, ',', '.') }}
                                    </p>

                                    <button
                                        type="button"
                                        @click="addToCart({ id: @js($item->id), name: @js($item->name), price: {{ (int) $item->price }} }, @js($defaultServing))"
                                        class="inline-flex items-center gap-1 px-4 py-2 rounded-full bg-[#94DD22] hover:bg-[#83CA10] text-[#1B3800] font-sans font-bold text-xs shadow-2xs transition-all hover:scale-105 active:scale-95 cursor-pointer"
                                    >
                                        + Tambah
                                    </button>
                                </div>
                            </article>
                        @endforeach
                    </div>

                    <div x-cloak x-show="visibleMenusCount === 0" class="py-12 px-6 rounded-2xl border border-dashed border-[#C3E69A] bg-[#F4F6EE]/60 text-center">
                        <p class="font-sans text-sm font-bold text-[#1B3800]">Menu tidak ditemukan</p>
                        <p class="mt-1 font-body text-xs text-slate-500">Coba kata kunci lain atau pilih kategori Semua.</p>
                    </div>
                </div>

                {{-- KOLOM KANAN (4/12): KERANJANG STICKY --}}
                <aside id="guest-cart-panel" class="xl:col-span-4 xl:sticky xl:top-24 scroll-mt-24 reveal" data-delay="90">
                    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs flex flex-col">
                        <div class="flex items-start justify-between gap-2 pb-3 border-b border-slate-100">
                            <div class="min-w-0">
                                <h2 class="font-sans text-base font-extrabold text-[#1B3800]">
                                    Keranjang Pesanan
                                </h2>
                                <div class="mt-1.5 inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-[#F4F6EE] border border-[#C3E69A]/80 text-[#1B3800]">
                                    <iconify-icon :icon="isTableLocked ? 'lucide:lock' : 'lucide:map-pin'" width="13" height="13" class="text-[#5b8e09] shrink-0"></iconify-icon>
                                    <span x-text="`${deliveryLocation} · ${seatLabel}`" class="font-sans text-xs font-bold leading-snug"></span>
                                </div>
                            </div>

                            <button
                                x-show="cart.length > 0"
                                @click="cart = []"
                                type="button"
                                class="font-body text-[11px] font-semibold text-red-500 hover:text-red-700 hover:underline cursor-pointer shrink-0"
                            >
                                Kosongkan
                            </button>
                        </div>

                        {{-- Item Keranjang --}}
                        <div x-show="cart.length > 0" class="mt-2 divide-y divide-slate-100 max-h-72 overflow-y-auto pr-1">
                            <template x-for="(item, idx) in cart" :key="item.key">
                                <div class="py-3 flex items-center justify-between gap-3">
                                    <div class="min-w-0">
                                        <p x-text="item.name" class="font-sans text-xs font-bold text-[#1B3800] truncate"></p>
                                        <p x-show="item.variant" x-text="item.variant" class="font-body text-[10px] font-semibold text-[#5b8e09]"></p>
                                        <p x-text="formatRupiah(item.price)" class="font-body text-[11px] text-slate-500 mt-0.5"></p>
                                    </div>

                                    <div class="flex items-center gap-2 shrink-0">
                                        <button
                                            type="button"
                                            @click="updateQty(idx, -1)"
                                            class="w-6 h-6 rounded-full bg-[#94DD22] hover:bg-[#83CA10] text-[#1B3800] font-bold text-xs flex items-center justify-center cursor-pointer active:scale-90 transition-transform"
                                        >-</button>
                                        <span x-text="item.qty" class="w-4 text-center font-sans text-xs font-bold text-[#1B3800]"></span>
                                        <button
                                            type="button"
                                            @click="updateQty(idx, 1)"
                                            class="w-6 h-6 rounded-full bg-[#94DD22] hover:bg-[#83CA10] text-[#1B3800] font-bold text-xs flex items-center justify-center cursor-pointer active:scale-90 transition-transform"
                                        >+</button>
                                    </div>
                                </div>
                            </template>
                        </div>

                        <div x-cloak x-show="cart.length === 0" class="py-8 text-center font-body text-xs text-slate-400">
                            Keranjang masih kosong.<br>Klik <span class="font-semibold text-[#1B3800]">+ Tambah</span> pada menu pilihan Anda.
                        </div>

                        {{-- Catatan Pesanan --}}
                        <div class="mt-3 pt-3 border-t border-slate-100">
                            <label for="guest-order-notes" class="block font-sans text-[11px] font-bold text-[#1B3800] mb-1">
                                Catatan Pesanan (Opsional)
                            </label>
                            <textarea
                                id="guest-order-notes"
                                x-model="notes"
                                rows="2"
                                maxlength="500"
                                placeholder="Contoh: Less sugar, es dipisah, tanpa saus pedas..."
                                class="w-full px-3 py-2 rounded-xl border border-slate-200 font-body text-xs text-[#333333] placeholder:text-slate-400 focus:outline-none focus:border-[#94DD22] resize-none"
                            ></textarea>
                        </div>

                        {{-- Info Login Saat Pembayaran --}}
                        <div class="mt-3 p-3 rounded-xl border border-[#C3E69A] bg-[#F4F6EE] text-[11px] font-body text-[#1B3800] flex items-start gap-2">
                            <iconify-icon icon="lucide:shield-check" width="15" height="15" class="text-[#5b8e09] shrink-0 mt-0.5"></iconify-icon>
                            <span>Saat klik <strong>Lanjut ke Pembayaran</strong>, Anda akan diarahkan untuk masuk / daftar agar transaksi tercatat di akun Anda.</span>
                        </div>

                        <div x-cloak x-show="errorMsg" class="mt-3 p-3 rounded-xl bg-red-50 border border-red-200 text-red-700 font-body text-xs" x-text="errorMsg"></div>

                        {{-- Total & Tombol CTA --}}
                        <div class="mt-4 pt-3 border-t border-slate-200 space-y-1.5">
                            <div class="flex items-center justify-between text-xs text-slate-600">
                                <span x-text="`Total Item (${cartItemCount})`"></span>
                                <span x-text="formatRupiah(cartSubtotal)" class="font-bold text-[#1B3800]"></span>
                            </div>
                            <div class="pt-1.5 border-t border-slate-100 flex items-center justify-between">
                                <span class="font-sans text-xs font-extrabold text-[#1B3800]">Total Estimasi</span>
                                <span x-text="formatRupiah(cartSubtotal)" class="font-sans text-xl font-extrabold text-[#1B3800]"></span>
                            </div>

                            <button
                                type="button"
                                @click="proceedToPayment()"
                                :disabled="Boolean(submitting || cart.length === 0)"
                                class="mt-3 w-full py-3 px-5 rounded-full bg-[#94DD22] hover:bg-[#83CA10] disabled:opacity-50 text-[#1B3800] font-sans font-extrabold text-xs sm:text-sm inline-flex items-center justify-center gap-2 shadow-sm transition-all active:scale-95 cursor-pointer"
                            >
                                <span x-text="submitting ? 'Menyimpan Pesanan...' : 'Lanjut ke Pembayaran'">Lanjut ke Pembayaran</span>
                                <iconify-icon x-show="!submitting" icon="lucide:arrow-right" width="16" height="16"></iconify-icon>
                            </button>
                        </div>
                    </div>
                </aside>
            </div>
        </div>

        {{-- Toast Alert Pesanan Ditambahkan (Terutama untuk tampilan Mobile) --}}
        <template x-teleport="body">
            <div
                x-cloak
                x-show="toast !== ''"
                x-transition.opacity.duration.200ms
                role="status"
                aria-live="polite"
                class="fixed bottom-4 inset-x-4 sm:inset-x-auto sm:bottom-5 sm:right-5 z-[60] sm:max-w-sm rounded-2xl border border-[#C3E69A] bg-[#1B3800] text-white px-4 py-3 shadow-xl flex items-center justify-between gap-3"
            >
                <div class="flex items-center gap-2.5 min-w-0">
                    <span class="w-7 h-7 rounded-full bg-[#94DD22] text-[#1B3800] flex items-center justify-center shrink-0">
                        <iconify-icon icon="lucide:check" width="15" height="15"></iconify-icon>
                    </span>
                    <p x-text="toast" class="font-body text-xs font-semibold leading-snug line-clamp-2"></p>
                </div>
                <button
                    type="button"
                    @click="scrollToCart(); toast = ''"
                    x-show="cartItemCount > 0"
                    class="xl:hidden shrink-0 px-3 py-1.5 rounded-full bg-[#94DD22] hover:bg-[#83CA10] text-[#1B3800] font-sans text-[11px] font-extrabold whitespace-nowrap active:scale-95 transition-transform cursor-pointer"
                >
                    <span x-text="`Keranjang (${cartItemCount})`"></span>
                </button>
            </div>
        </template>
    </section>
@endsection
