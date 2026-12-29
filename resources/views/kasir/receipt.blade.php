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
    $isMandatoryPrint = !empty($mustPrint) && ($showPosActions ?? true);
    $confirmPrintUrlValue = $confirmPrintUrl ?? route('kasir.receipt.confirm-print', $transaksi);
    $receiptAlpineConfig = [
        'mustPrint' => (bool) $isMandatoryPrint,
        'autoPrint' => (bool) (!empty($autoPrint)),
        'confirmPrintUrl' => $confirmPrintUrlValue,
        'kodeTransaksi' => (string) $transaksi->kode_transaksi,
    ];
    $receiptPngData = [
        'kode' => $transaksi->kode_transaksi,
        'invoice' => $transaksi->nomor_invoice ?? '-',
        'waktu' => $createdLabel,
        'kasir' => $transaksi->kasirPencatat?->nama ?? 'Sistem Online',
        'pelanggan' => $transaksi->nama_tamu ?: ($transaksi->pelanggan?->nama ?? 'Tamu Walk-in'),
        'lokasi' => $locationLabel,
        'status' => $payment && $payment->status_pembayaran === 'lunas' ? 'LUNAS' : strtoupper($statusLabel),
        'isRoomOrder' => $isRoomOrder,
        'roomName' => $isRoomOrder ? ('Sewa ' . ($transaksi->ruangan?->nama_ruangan ?? 'Ruangan')) : null,
        'schedule' => $isRoomOrder ? $scheduleLabel : null,
        'seats' => !empty($seatCodes) ? implode(', ', $seatCodes) : null,
        'subtotalRuangan' => (int) $transaksi->subtotal_ruangan,
        'items' => $transaksi->detailMenu->map(fn ($item) => [
            'qty' => (int) $item->jumlah,
            'name' => $item->nama_item_saat_pesan,
            'unitPrice' => (int) $item->harga_satuan_saat_pesan,
            'subtotal' => (int) $item->subtotal,
            'isFree' => (int) $item->subtotal === 0 && (int) $item->jumlah_gratis > 0,
        ])->values()->all(),
        'subtotal' => (int) $transaksi->subtotal_ruangan + (int) $transaksi->subtotal_menu,
        'pointDiscount' => (int) $transaksi->nilai_diskon_poin,
        'pointsUsed' => (int) $transaksi->poin_digunakan,
        'tax' => (int) $transaksi->pajak,
        'total' => (int) $transaksi->total_bayar,
        'paymentMethod' => $paymentMethodLabel,
        'cashReceived' => $cashReceived,
        'cashChange' => $cashChange,
        'pointsEarned' => (int) $transaksi->poin_didapatkan,
        'notes' => $notes ?? '',
    ];
@endphp

@section('content')
    <script type="application/json" id="kasir-receipt-png-data">@json($receiptPngData)</script>
    <script type="application/json" id="kasir-receipt-alpine-config">@json($receiptAlpineConfig)</script>
    <script>
        window.kasirReceiptPage = function () {
            const cfgEl = document.getElementById('kasir-receipt-alpine-config');
            let cfg = {};
            try {
                cfg = JSON.parse(cfgEl?.textContent || '{}');
            } catch (_) {
                cfg = {};
            }

            return {
                savingPng: false,
                pngError: '',
                mustPrint: Boolean(cfg.mustPrint),
                printRequested: Boolean(cfg.autoPrint),
                afterPrintSeen: false,
                confirmingPrint: false,
                printWarning: '',
                printConfirmedMsg: '',
                confirmPrintUrl: cfg.confirmPrintUrl || '',
                kodeTransaksi: cfg.kodeTransaksi || 'TRANSAKSI',
                init() {
                    window.addEventListener('afterprint', () => {
                        this.afterPrintSeen = true;
                        this.printRequested = true;
                    });
                    window.addEventListener('beforeunload', (e) => {
                        if (!this.mustPrint) return;
                        e.preventDefault();
                        e.returnValue = '';
                    });
                    document.addEventListener('click', (e) => {
                        if (!this.mustPrint) return;
                        const link = e.target.closest('a[href]');
                        if (!link) return;
                        const href = link.getAttribute('href') || '';
                        if (link.hasAttribute('download') || href.startsWith('#') || href.startsWith('blob:') || href.startsWith('data:')) return;
                        e.preventDefault();
                        e.stopPropagation();
                        this.printWarning = 'Struk wajib dicetak terlebih dahulu. Klik Cetak Struk Sekarang lalu konfirmasi Ya, Struk Sudah Tercetak sebelum berpindah halaman.';
                    }, true);
                },
                triggerManualPrint() {
                    this.printWarning = '';
                    this.printRequested = true;
                    window.print();
                },
                async confirmPrinted() {
                    if (this.confirmingPrint) return;
                    this.confirmingPrint = true;
                    this.printWarning = '';
                    try {
                        const res = await fetch(this.confirmPrintUrl, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content || ''
                            }
                        });
                        const data = await res.json().catch(() => ({}));
                        if (!res.ok || !data.ok) {
                            this.printWarning = data.message || 'Gagal mengonfirmasi pencetakan struk. Silakan coba lagi.';
                            return;
                        }
                        this.mustPrint = false;
                        this.printConfirmedMsg = 'Pencetakan struk telah dikonfirmasi. Anda sekarang dapat melanjutkan transaksi berikutnya.';
                    } catch (e) {
                        this.printWarning = 'Terjadi gangguan koneksi saat mengonfirmasi cetak struk.';
                    } finally {
                        this.confirmingPrint = false;
                    }
                },
                async saveAsPng() {
                    if (this.savingPng) return;
                    this.savingPng = true;
                    this.pngError = '';
                    const filename = `struk-${this.kodeTransaksi}.png`;
                    try {
                        const dataUrl = await window.captureKasirReceiptPng('kasir-receipt-card', 'kasir-receipt-png-data');
                        const link = document.createElement('a');
                        link.download = filename;
                        link.href = dataUrl;
                        document.body.appendChild(link);
                        link.click();
                        link.remove();
                    } catch (e) {
                        this.pngError = 'Gagal membuat gambar PNG struk. Silakan coba lagi atau gunakan Cetak Struk.';
                    } finally {
                        this.savingPng = false;
                    }
                }
            };
        };
    </script>

    <div x-data="kasirReceiptPage()" class="max-w-2xl mx-auto space-y-5">

        @if (session('success'))
            <div class="rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs font-semibold text-emerald-800 flex items-center gap-2 print:hidden">
                <iconify-icon icon="lucide:check-circle-2" width="16" height="16" class="shrink-0 text-emerald-600"></iconify-icon>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        <div x-cloak x-show="pngError !== ''" class="rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-xs font-semibold text-red-700 print:hidden" x-text="pngError"></div>

        <div
            x-cloak
            x-show="mustPrint"
            data-mandatory-print-banner="1"
            class="rounded-2xl border-2 border-amber-300 bg-amber-50 p-4 space-y-3 print:hidden"
        >
            <div class="flex items-start gap-2.5">
                <iconify-icon icon="lucide:printer" width="18" height="18" class="shrink-0 text-amber-700 mt-0.5"></iconify-icon>
                <div class="text-xs text-amber-900 space-y-0.5">
                    <p class="font-sans font-extrabold">Struk Wajib Dicetak Sebelum Meninggalkan Halaman Ini</p>
                    <p class="font-body text-amber-800/90">Dialog cetak akan terbuka otomatis. Pastikan struk sudah keluar dari printer lalu klik tombol konfirmasi di bawah untuk membuka kembali navigasi.</p>
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <button
                    @click="triggerManualPrint()"
                    type="button"
                    class="px-4 py-2 rounded-full bg-[#1B3800] hover:bg-[#274f02] text-white font-sans text-xs font-extrabold inline-flex items-center gap-1.5 cursor-pointer"
                >
                    <iconify-icon icon="lucide:printer" width="14" height="14" class="block"></iconify-icon>
                    <span x-text="afterPrintSeen ? 'Cetak Ulang Struk' : 'Cetak Struk Sekarang'">Cetak Struk Sekarang</span>
                </button>
                <button
                    x-show="printRequested || afterPrintSeen"
                    @click="confirmPrinted()"
                    :disabled="confirmingPrint"
                    type="button"
                    class="px-4 py-2 rounded-full bg-[#94DD22] hover:bg-[#83CA10] disabled:opacity-60 text-[#1B3800] font-sans text-xs font-extrabold inline-flex items-center gap-1.5 cursor-pointer"
                >
                    <iconify-icon icon="lucide:check-circle-2" width="14" height="14" class="block"></iconify-icon>
                    <span x-text="confirmingPrint ? 'Menyimpan...' : 'Ya, Struk Sudah Tercetak'">Ya, Struk Sudah Tercetak</span>
                </button>
            </div>
        </div>

        <div x-cloak x-show="printWarning !== ''" class="rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-xs font-semibold text-red-700 print:hidden" x-text="printWarning"></div>
        <div x-cloak x-show="printConfirmedMsg !== ''" class="rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs font-semibold text-emerald-800 print:hidden" x-text="printConfirmedMsg"></div>

        {{-- Toolbar Aksi Atas (Kembali di Kiri, Simpan PNG & Cetak Struk di Kanan) --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 print:hidden">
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

            <div class="grid grid-cols-2 sm:flex items-center gap-2 w-full sm:w-auto shrink-0">
                <button
                    @click="saveAsPng()"
                    :disabled="savingPng"
                    type="button"
                    class="justify-center px-4 py-2 rounded-full bg-[#94DD22] hover:bg-[#83CA10] disabled:opacity-60 text-[#1B3800] font-sans text-xs font-extrabold inline-flex items-center gap-1.5 transition-colors cursor-pointer whitespace-nowrap"
                >
                    <iconify-icon :icon="savingPng ? 'lucide:loader-2' : 'lucide:download'" width="14" height="14" :class="savingPng && 'animate-spin'" class="block shrink-0"></iconify-icon>
                    <span x-text="savingPng ? 'Menyimpan...' : 'Simpan PNG'">Simpan PNG</span>
                </button>
                <button
                    onclick="window.print()"
                    type="button"
                    class="justify-center px-4 py-2 rounded-full bg-[#1B3800] hover:bg-[#274f02] text-white font-sans text-xs font-extrabold inline-flex items-center gap-1.5 transition-colors cursor-pointer whitespace-nowrap"
                >
                    <iconify-icon icon="lucide:printer" width="14" height="14" class="block shrink-0"></iconify-icon>
                    <span>Cetak Struk</span>
                </button>
            </div>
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

            {{-- Highlight Nomor Pesanan & Invoice --}}
            <div class="px-6 sm:px-8 pt-5 pb-4">
                <div class="rounded-2xl border border-[#C3E69A] bg-[#F7FAF1] px-4 py-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                    <div>
                        <span class="block font-sans text-[10px] font-extrabold uppercase tracking-[0.14em] text-[#5b8e09]">Nomor Pesanan / Kode Transaksi</span>
                        <span class="font-mono text-base sm:text-lg font-extrabold text-[#1B3800] tracking-wider select-all">{{ $transaksi->kode_transaksi }}</span>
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

        @if ($showPosActions ?? true)
            {{-- Aksi Cepat Transaksi Baru --}}
            <div class="rounded-2xl border border-[#C3E69A] bg-[#F7FAF1] p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 print:hidden">
                <div>
                    <p class="font-sans text-xs font-extrabold text-[#1B3800]">Buat Transaksi Baru</p>
                    <p class="font-body text-[11px] text-slate-500">Lanjut melayani pesanan menu atau reservasi ruangan berikutnya.</p>
                </div>
                <div class="grid grid-cols-2 sm:flex items-center gap-2 shrink-0">
                    <a
                        href="{{ route('kasir.menu') }}"
                        wire:navigate
                        class="inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-full border border-[#C3E69A] bg-white hover:bg-[#D7F59E]/50 text-[#1B3800] font-sans text-xs font-bold transition-colors whitespace-nowrap"
                    >
                        <iconify-icon icon="lucide:coffee" width="14" height="14" class="block text-[#5b8e09]"></iconify-icon>
                        <span>+ Pesan Menu</span>
                    </a>
                    <a
                        href="{{ route('kasir.rooms') }}"
                        wire:navigate
                        class="inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-full border border-[#C3E69A] bg-white hover:bg-[#D7F59E]/50 text-[#1B3800] font-sans text-xs font-bold transition-colors whitespace-nowrap"
                    >
                        <iconify-icon icon="lucide:armchair" width="14" height="14" class="block text-[#5b8e09]"></iconify-icon>
                        <span>+ Pesan Ruangan</span>
                    </a>
                </div>
            </div>
        @endif
    </div>

    <script>
        window.captureKasirReceiptPng = async function (cardId, dataId) {
            const cardEl = document.getElementById(cardId);
            if (!cardEl) throw new Error('Elemen struk tidak ditemukan');

            // 1. Coba render DOM presisi dengan html-to-image (mendukung Tailwind v4 oklch)
            try {
                if (!window.htmlToImage) {
                    await new Promise((resolve, reject) => {
                        const s = document.createElement('script');
                        s.src = 'https://cdn.jsdelivr.net/npm/html-to-image@1.11.13/dist/html-to-image.js';
                        s.async = true;
                        s.onload = resolve;
                        s.onerror = reject;
                        document.head.appendChild(s);
                    });
                }

                if (window.htmlToImage && typeof window.htmlToImage.toPng === 'function') {
                    return await window.htmlToImage.toPng(cardEl, {
                        pixelRatio: 2,
                        backgroundColor: '#ffffff',
                        cacheBust: true,
                    });
                }
            } catch (_) {
                // Lanjut ke fallback Canvas 2D bawaan browser
            }

            // 2. Fallback Canvas 2D (bekerja 100% offline tanpa CDN)
            const raw = document.getElementById(dataId)?.textContent || '{}';
            const d = JSON.parse(raw);
            const rp = (n) => 'Rp ' + new Intl.NumberFormat('id-ID').format(Number(n) || 0);

            const W = 720;
            const pad = 44;
            const lines = [];
            if (d.isRoomOrder) {
                lines.push({ left: d.roomName, sub: `${d.schedule || ''}${d.seats ? ' · Kursi ' + d.seats : ''}`, right: rp(d.subtotalRuangan) });
            }
            (d.items || []).forEach((it) => {
                lines.push({
                    left: `${it.qty}x ${it.name}`,
                    sub: it.isFree ? 'Gratis (Bonus Ruangan)' : `@ ${rp(it.unitPrice)}`,
                    right: rp(it.subtotal),
                });
            });

            const estimatedH = 470 + (lines.length * 52) + (d.cashReceived !== null ? 64 : 0) + (d.notes ? 64 : 0) + (d.pointDiscount > 0 ? 30 : 0) + (d.tax > 0 ? 30 : 0);
            const canvas = document.createElement('canvas');
            canvas.width = W * 2;
            canvas.height = estimatedH * 2;
            const ctx = canvas.getContext('2d');
            ctx.scale(2, 2);

            ctx.fillStyle = '#ffffff';
            ctx.fillRect(0, 0, W, estimatedH);

            ctx.strokeStyle = '#e2e8f0';
            ctx.lineWidth = 2;
            ctx.strokeRect(12, 12, W - 24, estimatedH - 24);

            let y = 58;
            ctx.textAlign = 'center';
            ctx.fillStyle = '#1B3800';
            ctx.font = '800 24px "Plus Jakarta Sans", sans-serif';
            ctx.fillText('Pangrango Space', W / 2, y);
            y += 22;
            ctx.fillStyle = '#64748b';
            ctx.font = '500 13px Inter, sans-serif';
            ctx.fillText('Coworking Space & Coffee House · Jl. Pinus Tinggi No. 27, Bogor', W / 2, y);
            y += 28;

            // Badge status
            ctx.fillStyle = '#D7F59E';
            const badgeW = 120;
            ctx.beginPath();
            ctx.roundRect((W - badgeW) / 2, y - 16, badgeW, 26, 13);
            ctx.fill();
            ctx.fillStyle = '#1B3800';
            ctx.font = '700 12px "Plus Jakarta Sans", sans-serif';
            ctx.fillText(d.status || 'LUNAS', W / 2, y + 1);
            y += 30;

            const drawDash = () => {
                ctx.save();
                ctx.setLineDash([6, 4]);
                ctx.strokeStyle = '#cbd5e1';
                ctx.beginPath();
                ctx.moveTo(pad, y);
                ctx.lineTo(W - pad, y);
                ctx.stroke();
                ctx.restore();
                y += 24;
            };

            drawDash();

            // Metadata
            const meta = [
                ['Kode Transaksi', d.kode],
                ['Nomor Invoice', d.invoice],
                ['Waktu', d.waktu],
                ['Kasir', d.kasir],
                ['Pelanggan', d.pelanggan],
                ['Lokasi / Ruangan', d.lokasi],
            ];
            ctx.textAlign = 'left';
            meta.forEach(([k, v]) => {
                ctx.fillStyle = '#64748b';
                ctx.font = '500 12px Inter, sans-serif';
                ctx.fillText(k, pad, y);
                ctx.textAlign = 'right';
                ctx.fillStyle = '#1B3800';
                ctx.font = '700 12px Inter, sans-serif';
                ctx.fillText(String(v || '-'), W - pad, y);
                ctx.textAlign = 'left';
                y += 22;
            });

            y += 8;
            drawDash();

            // Items
            ctx.fillStyle = '#64748b';
            ctx.font = '800 11px "Plus Jakarta Sans", sans-serif';
            ctx.fillText('RINCIAN PEMBELIAN', pad, y);
            y += 24;

            lines.forEach((ln) => {
                ctx.fillStyle = '#1B3800';
                ctx.font = '700 13px "Plus Jakarta Sans", sans-serif';
                ctx.fillText(ln.left, pad, y);
                ctx.textAlign = 'right';
                ctx.fillText(ln.right, W - pad, y);
                ctx.textAlign = 'left';
                y += 17;
                if (ln.sub) {
                    ctx.fillStyle = '#64748b';
                    ctx.font = '400 11px Inter, sans-serif';
                    ctx.fillText(ln.sub, pad, y);
                }
                y += 28;
            });

            drawDash();

            const drawRow = (label, val, bold = false, color = '#1B3800') => {
                ctx.fillStyle = bold ? '#1B3800' : '#475569';
                ctx.font = bold ? '800 15px "Plus Jakarta Sans", sans-serif' : '500 13px Inter, sans-serif';
                ctx.fillText(label, pad, y);
                ctx.textAlign = 'right';
                ctx.fillStyle = color;
                ctx.font = bold ? '800 18px "Plus Jakarta Sans", sans-serif' : '700 13px Inter, sans-serif';
                ctx.fillText(val, W - pad, y);
                ctx.textAlign = 'left';
                y += bold ? 30 : 24;
            };

            drawRow('Subtotal', rp(d.subtotal));
            if (d.pointDiscount > 0) drawRow(`Potongan Poin (${d.pointsUsed} poin)`, `-${rp(d.pointDiscount)}`, false, '#047857');
            if (d.tax > 0) drawRow('Pajak', rp(d.tax));
            y += 4;
            drawRow('Total Bayar', rp(d.total), true);
            drawRow('Metode Pembayaran', d.paymentMethod || '-');
            if (d.cashReceived !== null) {
                drawRow('Tunai Diterima', rp(d.cashReceived));
                drawRow('Kembalian', rp(d.cashChange), false, '#047857');
            }
            if (d.pointsEarned > 0) {
                drawRow('Poin Diperoleh', `+${d.pointsEarned} Poin`, false, '#047857');
            }

            if (d.notes) {
                y += 8;
                ctx.fillStyle = '#475569';
                ctx.font = '500 12px Inter, sans-serif';
                ctx.fillText(`Catatan: ${d.notes}`, pad, y);
                y += 24;
            }

            y += 14;
            ctx.textAlign = 'center';
            ctx.fillStyle = '#94a3b8';
            ctx.font = '500 12px Inter, sans-serif';
            ctx.fillText('Terima kasih telah berkunjung ke Pangrango Space!', W / 2, y);

            return canvas.toDataURL('image/png');
        };
    </script>

    @if (!empty($autoPrint))
        <script data-auto-print-receipt="1">
            (() => {
                try {
                    const cleanUrl = new URL(window.location.href);
                    if (cleanUrl.searchParams.has('autoprint')) {
                        cleanUrl.searchParams.delete('autoprint');
                        window.history.replaceState({}, '', cleanUrl.toString());
                    }
                } catch (_) {}

                const triggerAutoPrint = () => {
                    const fontsReady = document.fonts && document.fonts.ready
                        ? Promise.race([
                            document.fonts.ready.catch(() => {}),
                            new Promise((resolve) => setTimeout(resolve, 700)),
                        ])
                        : Promise.resolve();
                    fontsReady.then(() => {
                        setTimeout(() => window.print(), 250);
                    });
                };

                if (document.readyState === 'complete') {
                    triggerAutoPrint();
                } else {
                    window.addEventListener('load', triggerAutoPrint, { once: true });
                }
            })();
        </script>
    @endif
@endsection
