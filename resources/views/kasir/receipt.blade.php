@extends(app(\App\Services\RolePermissionService::class)->layoutForUser(auth()->user(), $layoutName ?? 'layouts.kasir'))

@section('title', 'Struk Transaksi ' . $transaksi->kode_transaksi . ' — Pangrango Space')

@push('styles')
    <style>
        @media print {
            @page { margin: 8mm; }
            html, body { background: #ffffff !important; }
            main { padding: 0 !important; max-width: 100% !important; }
            #kasir-receipt-card {
                border: 0 !important;
                box-shadow: none !important;
                border-radius: 12px !important;
                padding: 8px !important;
            }
            .receipt-notch { display: none !important; }
        }
    </style>
@endpush

@php
    $confirmPrintUrlValue = $confirmPrintUrl ?? route('kasir.receipt.confirm-print', $transaksi);
    $receiptConfig = [
        'kode' => (string) $transaksi->kode_transaksi,
        'orderNumber' => $transaksi->orderNumber(),
        'showPrintedAlert' => (bool) ($showPrintedAlert ?? false),
        'mustPrint' => false,
        'autoPrint' => false,
        'confirmPrintUrl' => (string) $confirmPrintUrlValue,
    ];
@endphp

@section('content')
    <script type="application/json" id="kasir-receipt-config">@json($receiptConfig)</script>
    <script>
        window.kasirReceiptPage = function () {
            let cfg = {};
            try {
                const el = document.getElementById('kasir-receipt-config');
                cfg = el ? JSON.parse(el.textContent || '{}') : {};
            } catch (_) {
                cfg = {};
            }

            return {
                printedAlertOpen: Boolean(cfg.showPrintedAlert),
                mustPrint: Boolean(cfg.mustPrint),
                printRequested: Boolean(cfg.autoPrint),
                afterPrintSeen: false,
                confirmingPrint: false,
                printWarning: '',
                printConfirmedMsg: '',
                confirmPrintUrl: cfg.confirmPrintUrl || '',
                receiptCode: cfg.kode || 'struk',
                _lockAbort: null,
                _alertTimer: null,
                closePrintedAlert() {
                    this.printedAlertOpen = false;
                    if (this._alertTimer) {
                        clearTimeout(this._alertTimer);
                        this._alertTimer = null;
                    }
                },
                showLockWarning() {
                    this.printWarning = 'Struk wajib dicetak terlebih dahulu sebelum keluar dari halaman ini.';
                },
                releaseLockListeners() {
                    if (this._lockAbort) {
                        this._lockAbort.abort();
                        this._lockAbort = null;
                    }
                },
                init() {
                    if (this._lockAbort) this._lockAbort.abort();
                    this._lockAbort = new AbortController();
                    const { signal } = this._lockAbort;

                    try {
                        const cleanUrl = new URL(window.location.href);
                        if (cleanUrl.searchParams.has('autoprint')) {
                            cleanUrl.searchParams.delete('autoprint');
                            window.history.replaceState({}, '', cleanUrl.toString());
                        }
                    } catch (_) {}

                    if (this.printedAlertOpen) {
                        if (this._alertTimer) clearTimeout(this._alertTimer);
                        this._alertTimer = setTimeout(() => {
                            this.printedAlertOpen = false;
                        }, 2600);
                    }

                    window.addEventListener('afterprint', () => {
                        this.afterPrintSeen = true;
                        this.printRequested = true;
                    }, { signal });
                },
                destroy() {
                    this.releaseLockListeners();
                    if (this._alertTimer) {
                        clearTimeout(this._alertTimer);
                        this._alertTimer = null;
                    }
                }
            };
        };
    </script>

    <div x-data="kasirReceiptPage()" @keydown.escape.window="closePrintedAlert()" class="max-w-2xl mx-auto space-y-5">

        {{-- Alert Tengah: Ceklis + "Struk berhasil dicetak" (hanya tampil 1x setelah bayar) --}}
        @if (!empty($showPrintedAlert))
            <template x-teleport="body">
                <div
                    x-cloak
                    x-show="printedAlertOpen"
                    x-transition.opacity.duration.200ms
                    @click="closePrintedAlert()"
                    role="alert"
                    class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/20 print:hidden"
                >
                    <div
                        x-show="printedAlertOpen"
                        x-transition:enter="transition ease-out duration-200"
                        x-transition:enter-start="opacity-0 scale-95"
                        x-transition:enter-end="opacity-100 scale-100"
                        class="w-full max-w-[290px] sm:max-w-xs rounded-2xl bg-white border border-slate-200 shadow-xl px-6 py-7 flex flex-col items-center text-center gap-3.5"
                    >
                        <div class="w-14 h-14 rounded-full bg-emerald-50 border-2 border-emerald-200 text-emerald-600 flex items-center justify-center">
                            <iconify-icon icon="lucide:check" width="28" height="28" class="block"></iconify-icon>
                        </div>
                        <p class="font-sans text-base font-bold text-[#1B3800]">
                            Struk berhasil dicetak
                        </p>
                    </div>
                </div>
            </template>
        @endif

        @if (session('success'))
            <div class="rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs font-semibold text-emerald-800 flex items-center gap-2 print:hidden">
                <iconify-icon icon="lucide:check-circle-2" width="16" height="16" class="shrink-0 text-emerald-600"></iconify-icon>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        <div x-cloak x-show="printWarning !== ''" class="rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-xs font-semibold text-red-700 print:hidden" x-text="printWarning"></div>

        {{-- Toolbar Aksi Atas (Kembali ke Riwayat Transaksi) --}}
        <div class="flex flex-wrap items-center justify-between gap-3 print:hidden">
            <a
                href="{{ $backUrl ?? route('kasir.transactions') }}"
                wire:navigate
                class="group inline-flex items-center self-start gap-2 pl-2 pr-4 py-1.5 rounded-full border border-[#C3E69A] bg-white hover:bg-[#F7FAF1] hover:border-[#94DD22] text-[#1B3800] font-sans text-xs font-bold shadow-2xs transition-all duration-200 active:scale-95 whitespace-nowrap"
            >
                <span class="w-6 h-6 rounded-full bg-[#F4F6EE] group-hover:bg-[#94DD22] text-[#1B3800] flex items-center justify-center transition-colors shrink-0">
                    <iconify-icon icon="lucide:arrow-left" width="13" height="13" class="block transition-transform duration-200 group-hover:-translate-x-0.5"></iconify-icon>
                </span>
                <span>Kembali ke Riwayat Transaksi</span>
            </a>

            <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-800 font-sans text-[11px] font-bold whitespace-nowrap">
                <iconify-icon icon="lucide:check" width="13" height="13" class="block"></iconify-icon>
                <span>Struk Tercetak</span>
            </span>
        </div>

        {{-- Kartu Struk --}}
        <div id="kasir-receipt-card" class="rounded-3xl border border-slate-200/90 bg-white shadow-lg shadow-[#1B3800]/5 overflow-hidden print:shadow-none">
            {{-- Header Brand --}}
            <div class="bg-gradient-to-br from-[#1B3800] via-[#1B3800] to-[#274F03] px-6 sm:px-8 py-5 text-white print:bg-none print:bg-white print:text-[#1B3800] print:border-b print:border-slate-300">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <div class="w-11 h-11 rounded-2xl bg-white p-1.5 shadow-sm shrink-0 flex items-center justify-center print:border print:border-slate-200">
                            <img src="{{ asset('images/logo-dark.png') }}" alt="Pangrango Space" class="w-full h-full object-contain">
                        </div>
                        <div>
                            <p class="font-sans text-[10px] font-bold uppercase tracking-[0.16em] text-[#94DD22] print:text-[#5b8e09]">
                                Pangrango Space &bull; Coffee &amp; Work
                            </p>
                            <h1 class="font-sans text-lg sm:text-xl font-extrabold leading-tight">
                                {{ $isRoomOrder ? 'Struk Reservasi Ruangan' : 'Struk Transaksi Kasir' }}
                            </h1>
                            <p class="font-body text-[11px] text-white/75 print:text-slate-500">Jl. Pinus Tinggi No. 27, Bogor</p>
                        </div>
                    </div>

                    <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-[#94DD22] text-[#1B3800] font-sans text-[11px] font-extrabold uppercase shrink-0">
                        <iconify-icon icon="lucide:check-circle-2" width="13" height="13" class="block"></iconify-icon>
                        <span>{{ $payment && $payment->status_pembayaran === 'lunas' ? 'LUNAS' : strtoupper($statusLabel) }}</span>
                    </div>
                </div>
            </div>

            {{-- Highlight Nomor Pesanan, Kode Transaksi & Invoice --}}
            <div class="px-6 sm:px-8 pt-5 pb-4">
                <div class="rounded-2xl border border-[#C3E69A] bg-[#F7FAF1] px-4 py-3.5 grid grid-cols-1 sm:grid-cols-3 gap-3 items-center">
                    <div>
                        <span class="block font-sans text-[10px] font-extrabold uppercase tracking-[0.14em] text-[#5b8e09]">Nomor Pesanan</span>
                        <span class="font-mono text-2xl font-extrabold text-[#1B3800] tracking-wider select-all">{{ $transaksi->orderNumber() }}</span>
                    </div>
                    <div class="sm:text-center">
                        <span class="block font-sans text-[10px] font-bold uppercase tracking-wider text-slate-500">Kode Transaksi</span>
                        <span class="font-mono text-xs font-bold text-[#1B3800] select-all">{{ $transaksi->kode_transaksi }}</span>
                    </div>
                    <div class="sm:text-right">
                        <span class="block font-sans text-[10px] font-bold uppercase tracking-wider text-slate-500">Nomor Invoice</span>
                        <span class="font-mono text-xs font-bold text-[#1B3800]">{{ $transaksi->nomor_invoice ?? '-' }}</span>
                    </div>
                </div>
            </div>

            {{-- Garis Perforasi Tiket --}}
            <div class="relative flex items-center px-6 sm:px-8">
                <span class="receipt-notch -ml-9 w-5 h-5 rounded-full bg-white border-r border-slate-200/90 shrink-0 shadow-inner"></span>
                <div class="flex-1 border-t-2 border-dashed border-slate-200"></div>
                <span class="receipt-notch -mr-9 w-5 h-5 rounded-full bg-white border-l border-slate-200/90 shrink-0 shadow-inner"></span>
            </div>

            <div class="p-6 sm:p-8 pt-5 space-y-6">
                {{-- Metadata Transaksi --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs bg-slate-50/85 border border-slate-200/75 rounded-2xl p-4">
                    <div>
                        <span class="text-slate-500 block text-[11px]">Waktu Transaksi</span>
                        <span class="font-semibold text-[#1B3800]">{{ $createdLabel }}</span>
                    </div>
                    <div>
                        <span class="text-slate-500 block text-[11px]">Kasir</span>
                        <span class="font-semibold text-[#1B3800]">{{ $transaksi->kasirPencatat?->nama ?? 'Sistem Online' }}</span>
                    </div>
                    <div>
                        <span class="text-slate-500 block text-[11px]">Pelanggan / Tamu</span>
                        <span class="font-semibold text-[#1B3800]">{{ $transaksi->nama_tamu ?: ($transaksi->pelanggan?->nama ?? 'Tamu Walk-in') }}</span>
                    </div>
                    <div>
                        <span class="text-slate-500 block text-[11px]">Lokasi / Ruangan</span>
                        <span class="font-semibold text-[#1B3800]">{{ $locationLabel }}</span>
                    </div>
                    @if ($isRoomOrder)
                        <div class="sm:col-span-2 pt-2 border-t border-slate-200/70">
                            <span class="text-slate-500 block text-[11px]">Jadwal Penggunaan Ruangan</span>
                            <span class="font-semibold text-[#1B3800]">{{ $scheduleLabel }} ({{ $transaksi->jumlah_orang }} {{ $transaksi->ruangan?->jenis_ruangan === 'shared' ? 'kursi' : 'orang' }})</span>
                        </div>
                    @endif
                </div>

                {{-- Rincian Item --}}
                <div class="space-y-2.5">
                    <div class="flex items-center justify-between">
                        <h2 class="font-sans text-[11px] font-extrabold uppercase tracking-[0.12em] text-slate-500">Rincian Pembelian</h2>
                        <span class="text-[11px] text-slate-400">
                            {{ ($isRoomOrder ? 1 : 0) + $transaksi->detailMenu->count() }} item
                        </span>
                    </div>

                    <div class="divide-y divide-slate-100 rounded-2xl border border-slate-200/80 px-4 text-xs">
                        @if ($isRoomOrder)
                            <div class="py-3 flex items-start justify-between gap-3">
                                <div>
                                    <p class="font-sans font-bold text-[#1B3800]">Sewa {{ $transaksi->ruangan?->nama_ruangan ?? 'Ruangan' }}</p>
                                    <p class="text-[11px] text-slate-500 mt-0.5">
                                        {{ $scheduleLabel }}
                                        @if (!empty($seatCodes))
                                            · Kursi {{ implode(', ', $seatCodes) }}
                                        @endif
                                    </p>
                                </div>
                                <span class="font-mono font-bold tabular-nums text-[#1B3800] shrink-0">
                                    Rp {{ number_format((int) $transaksi->subtotal_ruangan, 0, ',', '.') }}
                                </span>
                            </div>
                        @endif

                        @foreach ($transaksi->detailMenu as $item)
                            @php
                                $isBonusFree = (int) $item->subtotal === 0 && (int) $item->jumlah_gratis > 0;
                            @endphp
                            <div class="py-3 flex items-start justify-between gap-3">
                                <div>
                                    <p class="font-sans font-bold text-[#1B3800]">{{ $item->jumlah }}&times; {{ $item->nama_item_saat_pesan }}</p>
                                    @if ($isBonusFree)
                                        <span class="inline-flex items-center mt-1 px-2 py-0.5 rounded-full bg-[#D7F59E] text-[#1B3800] text-[10px] font-bold">
                                            Gratis (Bonus Ruangan)
                                        </span>
                                    @else
                                        <p class="text-[11px] text-slate-500 mt-0.5">
                                            @ Rp {{ number_format((int) $item->harga_satuan_saat_pesan, 0, ',', '.') }}
                                        </p>
                                    @endif
                                </div>
                                <span class="font-mono font-bold tabular-nums shrink-0 {{ $isBonusFree ? 'text-[#5b8e09]' : 'text-[#1B3800]' }}">
                                    Rp {{ number_format((int) $item->subtotal, 0, ',', '.') }}
                                </span>
                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- Ringkasan Total --}}
                <div class="pt-4 border-t border-dashed border-slate-300 space-y-2 text-xs">
                    <div class="flex justify-between text-slate-600">
                        <span>Subtotal</span>
                        <span class="font-mono font-semibold tabular-nums text-[#1B3800]">Rp {{ number_format((int) $transaksi->subtotal_ruangan + (int) $transaksi->subtotal_menu, 0, ',', '.') }}</span>
                    </div>
                    @if ((int) $transaksi->nilai_diskon_poin > 0)
                        <div class="flex justify-between text-emerald-700 font-medium">
                            <span>Potongan Poin ({{ (int) $transaksi->poin_digunakan }} poin)</span>
                            <span class="font-mono font-bold tabular-nums">-Rp {{ number_format((int) $transaksi->nilai_diskon_poin, 0, ',', '.') }}</span>
                        </div>
                    @endif
                    @if ((int) $transaksi->pajak > 0)
                        <div class="flex justify-between text-slate-600">
                            <span>Pajak</span>
                            <span class="font-mono font-semibold tabular-nums text-[#1B3800]">Rp {{ number_format((int) $transaksi->pajak, 0, ',', '.') }}</span>
                        </div>
                    @endif

                    <div class="my-2 rounded-2xl bg-[#1B3800] text-white px-4 py-3.5 flex justify-between items-center print:bg-[#F4F6EE] print:text-[#1B3800] print:border print:border-[#1B3800]">
                        <span class="font-sans text-sm font-extrabold">Total Bayar</span>
                        <span class="font-mono text-xl font-extrabold tabular-nums">Rp {{ number_format((int) $transaksi->total_bayar, 0, ',', '.') }}</span>
                    </div>

                    <div class="rounded-2xl bg-slate-50 border border-slate-200/75 px-4 py-3 space-y-1.5">
                        <div class="flex justify-between text-slate-600">
                            <span>Metode Pembayaran</span>
                            <span class="font-sans font-bold text-[#1B3800]">{{ $paymentMethodLabel }}</span>
                        </div>

                        @if ($cashReceived !== null)
                            <div class="flex justify-between text-slate-600">
                                <span>Tunai Diterima</span>
                                <span class="font-mono font-semibold tabular-nums text-[#1B3800]">Rp {{ number_format($cashReceived, 0, ',', '.') }}</span>
                            </div>
                            <div class="flex justify-between text-emerald-700 font-semibold">
                                <span>Kembalian</span>
                                <span class="font-mono font-bold tabular-nums">Rp {{ number_format($cashChange, 0, ',', '.') }}</span>
                            </div>
                        @endif

                        @if ((int) $transaksi->poin_didapatkan > 0)
                            <div class="flex justify-between text-[#5b8e09] pt-1 border-t border-slate-200/70">
                                <span class="font-semibold">Poin Diperoleh</span>
                                <span class="font-sans font-extrabold">+{{ (int) $transaksi->poin_didapatkan }} Poin</span>
                            </div>
                        @endif
                    </div>
                </div>

                @if (filled($notes))
                    <div class="rounded-xl bg-[#F4F6EE] border border-[#C3E69A]/70 px-4 py-3 text-xs text-slate-600">
                        <span class="font-bold text-[#1B3800]">Catatan:</span> {{ $notes }}
                    </div>
                @endif

                <div class="text-center pt-3 border-t border-dashed border-slate-200 space-y-1">
                    <p class="text-xs font-semibold text-[#1B3800]">Terima kasih telah berkunjung ke Pangrango Space!</p>
                    <p class="text-[11px] text-slate-400">Pangrango Space &bull; Jl. Pinus Tinggi No. 27, Bogor</p>
                </div>
            </div>
        </div>
    </div>
@endsection
