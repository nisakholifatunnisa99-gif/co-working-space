@extends(($isPublicDevice ?? false) ? 'layouts.qr-display-standalone' : app(\App\Services\RolePermissionService::class)->layoutForUser(auth()->user(), 'layouts.kasir'))

@section('title', 'Device QR Display — Pangrango Space')

@php
    $qrDisplayConfig = [
        'isPublicDevice' => (bool) ($isPublicDevice ?? false),
        'pollUrl' => $pollUrl ?? route('kasir.qr-display.active'),
        'publicDeviceUrl' => $publicDeviceUrl ?? null,
        'resetTokenUrl' => $resetTokenUrl ?? null,
        'initialState' => $initialState ?? ['state' => 'idle', 'transaction' => null],
    ];
@endphp

@section('content')
    <script src="https://cdn.jsdelivr.net/npm/qrcode-generator@1.4.4/qrcode.min.js"></script>
    <script type="application/json" id="kasir-qr-display-config">@json($qrDisplayConfig)</script>

    <div
        x-data="{
            isPublicDevice: false,
            pollUrl: '',
            publicDeviceUrl: '',
            resetTokenUrl: '',
            state: 'idle',
            tx: null,
            qrHtml: '',
            linkQrHtml: '',
            countdownText: '00:00',
            clockText: '',
            copiedLink: false,
            resettingToken: false,
            lastOrderKey: '',
            pollTimer: null,
            clockTimer: null,
            buildQrSvg(text, size = 7) {
                if (!text || typeof window.qrcode !== 'function') return '';
                try {
                    const qr = window.qrcode(0, 'M');
                    qr.addData(String(text));
                    qr.make();
                    return qr.createSvgTag({ cellSize: size, margin: 3, scalable: true })
                        .replace('<svg ', `<svg class='w-full h-full block rounded-xl' `)
                        .replace(/#000000/g, '#1B3800');
                } catch (e) {
                    return '';
                }
            },
            init() {
                const el = document.getElementById('kasir-qr-display-config');
                if (el) {
                    const cfg = JSON.parse(el.textContent || '{}');
                    this.isPublicDevice = Boolean(cfg.isPublicDevice);
                    this.pollUrl = cfg.pollUrl || '';
                    this.publicDeviceUrl = cfg.publicDeviceUrl || '';
                    this.resetTokenUrl = cfg.resetTokenUrl || '';
                    this.applyPayload(cfg.initialState || { state: 'idle', transaction: null });
                    if (this.publicDeviceUrl) {
                        this.linkQrHtml = this.buildQrSvg(this.publicDeviceUrl, 4);
                    }
                }
                this.updateTimers();
                this.clockTimer = setInterval(() => this.updateTimers(), 1000);
                this.pollTimer = setInterval(() => this.fetchActive(), 2000);
            },
            destroy() {
                if (this.pollTimer) clearInterval(this.pollTimer);
                if (this.clockTimer) clearInterval(this.clockTimer);
            },
            applyPayload(data) {
                this.state = data?.state || 'idle';
                this.tx = data?.transaction || null;
                if (this.state === 'active' && this.tx) {
                    const key = `${this.tx.order_id}|${this.tx.qr_string || ''}`;
                    if (key !== this.lastOrderKey) {
                        this.lastOrderKey = key;
                        this.qrHtml = this.buildQrSvg(this.tx.qr_string, 7);
                    }
                } else if (this.state !== 'active') {
                    this.lastOrderKey = '';
                    this.qrHtml = '';
                }
                this.updateTimers();
            },
            updateTimers() {
                const now = new Date();
                this.clockText = now.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', second: '2-digit' }) + ' WIB';
                if (this.state === 'active' && this.tx && this.tx.expiry_time) {
                    const diffSec = Math.max(0, Math.floor((new Date(this.tx.expiry_time).getTime() - Date.now()) / 1000));
                    const mm = String(Math.floor(diffSec / 60)).padStart(2, '0');
                    const ss = String(diffSec % 60).padStart(2, '0');
                    this.countdownText = `${mm}:${ss}`;
                } else {
                    this.countdownText = '00:00';
                }
            },
            async fetchActive() {
                if (!this.pollUrl) return;
                try {
                    const res = await fetch(this.pollUrl, { headers: { 'Accept': 'application/json' }, cache: 'no-store' });
                    if (!res.ok) return;
                    const data = await res.json();
                    this.applyPayload(data);
                } catch (e) {}
            },
            formatRupiah(n) {
                return 'Rp ' + Number(n || 0).toLocaleString('id-ID');
            },
            async copyDeviceUrl() {
                if (!this.publicDeviceUrl) return;
                try {
                    await navigator.clipboard.writeText(this.publicDeviceUrl);
                    this.copiedLink = true;
                    setTimeout(() => { this.copiedLink = false; }, 2500);
                } catch (e) {}
            },
            async regenerateDeviceLink() {
                if (!this.resetTokenUrl || this.resettingToken) return;
                this.resettingToken = true;
                try {
                    const res = await fetch(this.resetTokenUrl, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content || ''
                        }
                    });
                    const data = await res.json().catch(() => ({}));
                    if (res.ok && data.ok && data.public_device_url) {
                        this.publicDeviceUrl = data.public_device_url;
                        this.linkQrHtml = this.buildQrSvg(this.publicDeviceUrl, 4);
                    }
                } finally {
                    this.resettingToken = false;
                }
            }
        }"
        class="space-y-6"
    >
        @if (!($isPublicDevice ?? false))
            {{-- Panel Pairing Device Lain (Hanya terlihat oleh Kasir) --}}
            <div class="rounded-3xl border border-[#C3E69A] bg-[#F7FAF1] p-5 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                <div class="space-y-1.5 flex-1">
                    <div class="flex items-center gap-2">
                        <span class="px-2.5 py-0.5 rounded-full bg-[#1B3800] text-[#94DD22] font-sans text-[10px] font-extrabold uppercase tracking-wider">Device QR Display</span>
                        <span class="font-body text-xs text-slate-500">Sinkron otomatis setiap 2 detik</span>
                    </div>
                    <h1 class="font-sans text-xl sm:text-2xl font-extrabold text-[#1B3800]">Layar QRIS Dinamis Pelanggan</h1>
                    <p class="font-body text-xs text-slate-600">
                        Buka tautan di bawah ini pada tablet, HP kedua, atau monitor kasir menghadap pelanggan agar QRIS Dinamis langsung muncul saat transaksi diproses:
                    </p>
                    <div class="pt-1 flex flex-wrap items-center gap-2">
                        <input
                            :value="publicDeviceUrl"
                            readonly
                            type="text"
                            class="flex-1 min-w-[240px] px-3.5 py-2 rounded-xl bg-white border border-slate-200 font-mono text-[11px] text-[#1B3800]"
                        >
                        <button
                            @click="copyDeviceUrl()"
                            type="button"
                            class="px-4 py-2 rounded-full bg-[#1B3800] hover:bg-[#2a5403] text-white font-sans text-xs font-bold inline-flex items-center gap-1.5 cursor-pointer"
                        >
                            <iconify-icon :icon="copiedLink ? 'lucide:check' : 'lucide:copy'" width="14" height="14"></iconify-icon>
                            <span x-text="copiedLink ? 'Tersalin!' : 'Salin Link Device'"></span>
                        </button>
                        <a
                            :href="publicDeviceUrl"
                            target="_blank"
                            rel="noopener"
                            class="px-4 py-2 rounded-full bg-[#94DD22] hover:bg-[#83CA10] text-[#1B3800] font-sans text-xs font-extrabold inline-flex items-center gap-1.5"
                        >
                            <iconify-icon icon="lucide:external-link" width="14" height="14"></iconify-icon>
                            <span>Buka Tab Display</span>
                        </a>
                        <button
                            @click="regenerateDeviceLink()"
                            :disabled="resettingToken"
                            type="button"
                            class="px-3.5 py-2 rounded-full border border-slate-200 bg-white hover:bg-slate-50 text-slate-600 font-sans text-xs font-bold cursor-pointer"
                            title="Buat token baru jika ingin memutus perangkat lama"
                        >
                            Reset Link
                        </button>
                    </div>
                </div>

                <div class="flex items-center gap-3 shrink-0 bg-white rounded-2xl p-3 border border-slate-200 self-start lg:self-center">
                    <div class="w-20 h-20 rounded-xl bg-[#F4F6EE] p-1 flex items-center justify-center overflow-hidden" x-html="linkQrHtml"></div>
                    <div class="text-xs leading-tight max-w-[130px]">
                        <p class="font-sans font-extrabold text-[#1B3800]">Scan untuk Pairing</p>
                        <p class="font-body text-[11px] text-slate-500 mt-0.5">Pindai dari HP/Tablet lain untuk langsung membuka QR Display.</p>
                    </div>
                </div>
            </div>
        @endif

        {{-- Layar Utama Customer-Facing QR Display --}}
        <div class="rounded-3xl border border-slate-200 bg-white shadow-sm overflow-hidden">
            {{-- Top Brand Bar --}}
            <div class="px-6 sm:px-8 py-4 bg-[#1B3800] text-white flex items-center justify-between gap-4">
                <div class="flex items-center gap-3">
                    <img src="{{ asset('images/logo-dark.png') }}" alt="Pangrango Space" class="w-9 h-9 rounded-xl bg-white p-1 object-contain">
                    <div>
                        <p class="font-sans text-sm sm:text-base font-extrabold leading-tight">Pangrango Space Coffee &amp; Work</p>
                        <p class="font-body text-[11px] text-[#D7F59E]">Layar Pembayaran QRIS Dinamis</p>
                    </div>
                </div>
                <div class="flex items-center gap-2.5">
                    <span class="hidden sm:inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white/10 text-[#D7F59E] text-xs font-bold">
                        <span class="w-2 h-2 rounded-full bg-[#94DD22] animate-pulse"></span>
                        <span>LIVE SYNC</span>
                    </span>
                    <span class="font-sans text-xs sm:text-sm font-bold text-white/90 tabular-nums" x-text="clockText"></span>
                </div>
            </div>

            {{-- STATE 1: STANDBY / IDLE --}}
            <div x-show="state === 'idle'" class="p-10 sm:p-16 text-center space-y-5">
                <div class="w-24 h-24 rounded-3xl bg-[#F4F6EE] border border-[#C3E69A] text-[#1B3800] mx-auto flex items-center justify-center">
                    <iconify-icon icon="lucide:qr-code" width="46" height="46"></iconify-icon>
                </div>
                <div class="space-y-2 max-w-md mx-auto">
                    <h2 class="font-sans text-2xl sm:text-3xl font-extrabold text-[#1B3800]">Selamat Datang di Pangrango Space</h2>
                    <p class="font-body text-sm text-slate-500">
                        Kode QRIS Dinamis beserta rincian nominal pembayaran akan muncul secara otomatis di layar ini saat kasir memproses pesanan Anda.
                    </p>
                </div>
                <div class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-[#F7FAF1] border border-[#C3E69A] text-xs font-bold text-[#1B3800]">
                    <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                    <span>Siap menerima transaksi QRIS berikutnya</span>
                </div>
            </div>

            {{-- STATE 2: ACTIVE DYNAMIC QRIS --}}
            <div x-cloak x-show="state === 'active' && tx" class="p-6 sm:p-10 grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
                <div class="lg:col-span-6 flex flex-col items-center justify-center space-y-4">
                    <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-[#D7F59E] text-[#1B3800] font-sans text-xs font-extrabold">
                        <iconify-icon icon="lucide:scan-line" width="16" height="16"></iconify-icon>
                        <span>SCAN QRIS UNTUK MEMBAYAR</span>
                    </div>

                    <div class="w-72 h-72 sm:w-80 sm:h-80 rounded-3xl border-4 border-[#1B3800] bg-white p-4 shadow-md flex items-center justify-center overflow-hidden">
                        <template x-if="qrHtml">
                            <div class="w-full h-full" x-html="qrHtml"></div>
                        </template>
                        <template x-if="!qrHtml && tx?.qr_image_url">
                            <img :src="tx.qr_image_url" alt="QRIS Dinamis" class="w-full h-full object-contain">
                        </template>
                    </div>

                    <div class="flex items-center gap-3 text-xs text-slate-600">
                        <span class="font-medium">Batas waktu scan:</span>
                        <span class="px-3 py-1 rounded-full bg-[#F4F6EE] border border-slate-200 font-sans font-extrabold text-[#1B3800] tabular-nums" x-text="countdownText"></span>
                    </div>
                </div>

                <div class="lg:col-span-6 space-y-5">
                    <div class="rounded-2xl bg-[#F4F6EE] border border-[#C3E69A]/70 p-5 space-y-1">
                        <div class="flex items-center justify-between text-xs text-slate-600">
                            <span x-text="tx?.kode_transaksi"></span>
                            <span class="font-semibold text-[#1B3800]" x-text="tx?.customer_name"></span>
                        </div>
                        <p class="font-body text-xs text-slate-500 pt-2">Total yang Harus Dibayar</p>
                        <p class="font-sans text-3xl sm:text-4xl font-extrabold text-[#1B3800] tracking-tight" x-text="formatRupiah(tx?.total_bayar)"></p>
                    </div>

                    <div class="rounded-2xl border border-slate-200 p-4 space-y-2.5 max-h-60 overflow-y-auto">
                        <p class="font-sans text-xs font-extrabold text-[#1B3800] uppercase tracking-wider">Rincian Pesanan</p>
                        <template x-for="(item, idx) in (tx?.items || [])" :key="idx">
                            <div class="flex items-center justify-between gap-2 text-xs py-1 border-b border-slate-100 last:border-b-0">
                                <span class="font-medium text-[#1B3800]" x-text="`${item.qty}x ${item.name}`"></span>
                                <span class="font-sans font-bold text-slate-700 shrink-0" x-text="formatRupiah(item.subtotal)"></span>
                            </div>
                        </template>
                        <div x-show="(tx?.nilai_diskon_poin || 0) > 0" class="flex items-center justify-between text-xs text-emerald-700 pt-1">
                            <span>Potongan Poin</span>
                            <span class="font-bold" x-text="`-${formatRupiah(tx?.nilai_diskon_poin)}`"></span>
                        </div>
                        <div x-show="(tx?.pajak || 0) > 0" class="flex items-center justify-between text-xs text-slate-600">
                            <span>Pajak</span>
                            <span class="font-bold" x-text="formatRupiah(tx?.pajak)"></span>
                        </div>
                    </div>

                    <p class="font-body text-xs text-slate-500 flex items-center gap-2">
                        <iconify-icon icon="lucide:shield-check" width="16" height="16" class="text-emerald-600 shrink-0"></iconify-icon>
                        <span>Dukung semua aplikasi QRIS (GoPay, OVO, ShopeePay, BCA Mobile, Mandiri, BRI, BNI, dll).</span>
                    </p>
                </div>
            </div>

            {{-- STATE 3: PAID CONFIRMATION --}}
            <div x-cloak x-show="state === 'paid' && tx" class="p-10 sm:p-16 text-center space-y-5 bg-[#F7FAF1]">
                <div class="w-24 h-24 rounded-full bg-[#94DD22] text-[#1B3800] mx-auto flex items-center justify-center shadow-md">
                    <iconify-icon icon="lucide:check-circle-2" width="52" height="52"></iconify-icon>
                </div>
                <div class="space-y-2 max-w-md mx-auto">
                    <h2 class="font-sans text-2xl sm:text-3xl font-extrabold text-[#1B3800]">Pembayaran Berhasil!</h2>
                    <p class="font-body text-sm text-slate-600">
                        Terima kasih <strong class="text-[#1B3800]" x-text="tx?.customer_name"></strong>. Pembayaran sebesar
                        <strong class="text-[#1B3800]" x-text="formatRupiah(tx?.total_bayar)"></strong> telah diterima lunas.
                    </p>
                    <p x-show="(tx?.poin_didapatkan || 0) > 0" class="inline-flex items-center gap-1.5 px-4 py-1.5 rounded-full bg-[#D7F59E] text-[#1B3800] font-sans text-xs font-extrabold">
                        <iconify-icon icon="lucide:sparkles" width="15" height="15"></iconify-icon>
                        <span x-text="`Anda mendapatkan +${tx?.poin_didapatkan} Poin Member!`"></span>
                    </p>
                </div>
            </div>
        </div>
    </div>
@endsection
