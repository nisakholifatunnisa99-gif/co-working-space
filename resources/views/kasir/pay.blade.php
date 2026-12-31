@extends(app(\App\Services\RolePermissionService::class)->layoutForUser(auth()->user(), 'layouts.kasir'))

@php
    $tz = config('app.timezone', 'Asia/Jakarta');
    $mulaiWib = $transaksi->waktu_mulai?->copy()->timezone($tz);
    $selesaiWib = $transaksi->waktu_selesai?->copy()->timezone($tz);
    $isWaiting = $transaksi->status_transaksi === 'menunggu_pembayaran';
    $isConfirmed = in_array($transaksi->status_transaksi, ['terkonfirmasi', 'checkin', 'selesai'], true);
    $expiresAtIso = $transaksi->batas_waktu_bayar?->copy()->utc()->toIso8601String();
    $backRoute = $isMenuOrder ? route('kasir.menu') : route('kasir.rooms');
    $backLabel = $isMenuOrder ? 'Kembali ke Transaksi Menu' : 'Kembali ke Transaksi Ruangan';
    $autoPrintReceiptUrl = route('kasir.receipt', ['transaksi' => $transaksi, 'autoprint' => 1]);
@endphp

@section('title', 'Pembayaran Midtrans · ' . $transaksi->kode_transaksi . ' — Kasir Pangrango Space')

@section('content')
    <div
        x-data="kasirPaymentCountdown(@js($expiresAtIso), @js($isWaiting))"
        class="w-full space-y-6 animate-fade-up"
    >
        {{-- Header & Navigasi Kembali --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <a
                    href="{{ $backRoute }}"
                    wire:navigate
                    class="group inline-flex items-center gap-2 pl-2 pr-4 py-1.5 rounded-full border border-[#C3E69A] bg-white hover:bg-[#F7FAF1] hover:border-[#94DD22] text-[#1B3800] font-sans text-xs font-bold shadow-2xs transition-all duration-200 active:scale-95"
                >
                    <span class="w-6 h-6 rounded-full bg-[#F4F6EE] group-hover:bg-[#94DD22] text-[#1B3800] flex items-center justify-center transition-colors shrink-0">
                        <iconify-icon icon="lucide:arrow-left" width="13" height="13" class="block transition-transform duration-200 group-hover:-translate-x-0.5"></iconify-icon>
                    </span>
                    <span>{{ $backLabel }}</span>
                </a>
                <h1 class="mt-2 font-sans text-2xl sm:text-3xl font-extrabold text-[#1B3800] tracking-tight">
                    Pembayaran Non Cash (Midtrans)
                </h1>
                <p class="mt-0.5 font-mono text-xs sm:text-sm font-bold text-[#5b8e09]">
                    {{ $transaksi->kode_transaksi }}
                    @if ($transaksi->nomor_invoice)
                        &middot; {{ $transaksi->nomor_invoice }}
                    @endif
                </p>
            </div>

            @if ($isWaiting)
                <span class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-amber-50 border border-amber-200 text-amber-900 font-sans text-xs font-extrabold self-start sm:self-center">
                    <iconify-icon icon="lucide:clock-3" width="16" height="16"></iconify-icon>
                    Menunggu Pembayaran
                </span>
            @elseif ($isConfirmed)
                <span class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-[#D7F59E] text-[#1B3800] font-sans text-xs font-extrabold self-start sm:self-center">
                    <iconify-icon icon="lucide:check-circle-2" width="16" height="16"></iconify-icon>
                    {{ \App\Support\TransactionStatus::resolve($transaksi)['label'] }}
                </span>
            @else
                <span class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-slate-200 text-slate-700 font-sans text-xs font-extrabold self-start sm:self-center">
                    Status: {{ \App\Support\TransactionStatus::resolve($transaksi)['label'] }}
                </span>
            @endif
        </div>

        @if (session('success'))
            <div class="p-3.5 rounded-2xl border border-[#C3E69A] bg-lime-50 text-xs sm:text-sm font-body text-[#1B3800] flex items-center gap-2.5">
                <iconify-icon icon="lucide:check-circle-2" width="18" height="18" class="shrink-0 text-[#5b8e09]"></iconify-icon>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @if (session('warning'))
            <div class="p-3.5 rounded-2xl border border-amber-300 bg-amber-50 text-xs sm:text-sm font-body text-amber-900 flex items-center gap-2.5">
                <iconify-icon icon="lucide:alert-triangle" width="18" height="18" class="shrink-0 text-amber-600"></iconify-icon>
                <span>{{ session('warning') }}</span>
            </div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            {{-- Rincian Transaksi --}}
            <div class="lg:col-span-7 rounded-3xl border border-slate-200 bg-white p-6 shadow-xs space-y-4">
                <h2 class="font-sans text-base font-extrabold text-[#1B3800]">Rincian Transaksi Kasir</h2>

                <div class="space-y-2.5 font-body text-xs sm:text-sm">
                    <div class="flex justify-between gap-3">
                        <span class="text-slate-500">Pelanggan / Tamu</span>
                        <span class="font-bold text-[#1B3800] text-right">
                            {{ $transaksi->nama_tamu ?: ($transaksi->pelanggan?->nama ?? 'Tamu Walk-in') }}
                        </span>
                    </div>

                    @if ($isMenuOrder)
                        <div class="flex justify-between gap-3">
                            <span class="text-slate-500">Tipe Pesanan</span>
                            <span class="font-bold text-[#1B3800] text-right">Pesanan Menu F&amp;B</span>
                        </div>
                        <div class="flex justify-between gap-3">
                            <span class="text-slate-500">Lokasi Penyajian</span>
                            <span class="font-bold text-[#1B3800] text-right">{{ $locationLabel }}</span>
                        </div>
                    @else
                        <div class="flex justify-between gap-3">
                            <span class="text-slate-500">Ruangan</span>
                            <span class="font-bold text-[#1B3800] text-right">{{ $transaksi->ruangan?->nama_ruangan }}</span>
                        </div>
                        <div class="flex justify-between gap-3">
                            <span class="text-slate-500">Jadwal</span>
                            <span class="font-bold text-[#1B3800] text-right">
                                {{ $mulaiWib?->format('d M Y, H:i') }} – {{ $selesaiWib?->format('H:i') }} WIB
                            </span>
                        </div>
                        <div class="flex justify-between gap-3">
                            <span class="text-slate-500">Peserta / Kursi</span>
                            <span class="font-bold text-[#1B3800] text-right">
                                {{ count($seatCodes) ? 'Kursi ' . implode(', ', $seatCodes) : $transaksi->jumlah_orang . ' Orang (Private)' }}
                            </span>
                        </div>
                    @endif

                    @if ($pembayaran)
                        <div class="flex justify-between gap-3">
                            <span class="text-slate-500">Kode Order Midtrans</span>
                            <span class="font-mono text-xs font-bold text-[#1B3800] text-right">{{ $pembayaran->kode_order }}</span>
                        </div>
                    @endif
                </div>

                @if ($transaksi->detailMenu->isNotEmpty())
                    <div class="pt-3 border-t border-slate-200 space-y-1.5 font-body text-xs">
                        <p class="font-sans font-bold text-[#1B3800]">Item F&amp;B &amp; Add-on:</p>
                        @foreach ($transaksi->detailMenu as $item)
                            <div class="flex justify-between gap-2 text-slate-600">
                                <span>{{ $item->jumlah }}× {{ $item->nama_item_saat_pesan }}</span>
                                <span class="font-semibold text-[#1B3800]">
                                    {{ (int) $item->subtotal === 0 ? 'Gratis Rp0' : 'Rp' . number_format((int) $item->subtotal, 0, ',', '.') }}
                                </span>
                            </div>
                        @endforeach
                    </div>
                @endif

                <div class="pt-3 border-t border-slate-200 space-y-1.5 font-body text-xs">
                    @if ((int) $transaksi->subtotal_ruangan > 0)
                        <div class="flex justify-between text-slate-600">
                            <span>Subtotal Ruangan</span>
                            <span class="font-bold text-[#1B3800]">Rp{{ number_format((int) $transaksi->subtotal_ruangan, 0, ',', '.') }}</span>
                        </div>
                    @endif
                    @if ((int) $transaksi->subtotal_menu > 0)
                        <div class="flex justify-between text-slate-600">
                            <span>Subtotal F&amp;B</span>
                            <span class="font-bold text-[#1B3800]">Rp{{ number_format((int) $transaksi->subtotal_menu, 0, ',', '.') }}</span>
                        </div>
                    @endif
                    @if ((int) $transaksi->nilai_diskon_poin > 0)
                        <div class="flex justify-between text-[#5b8e09]">
                            <span>Diskon Poin ({{ $transaksi->poin_digunakan }} poin)</span>
                            <span class="font-bold">- Rp{{ number_format((int) $transaksi->nilai_diskon_poin, 0, ',', '.') }}</span>
                        </div>
                    @endif
                    @if ((int) $transaksi->pajak > 0)
                        <div class="flex justify-between text-slate-600">
                            <span>Pajak</span>
                            <span class="font-bold text-[#1B3800]">Rp{{ number_format((int) $transaksi->pajak, 0, ',', '.') }}</span>
                        </div>
                    @endif
                </div>

                <div class="pt-3 border-t border-slate-200 flex items-center justify-between">
                    <span class="font-sans text-sm font-extrabold text-[#1B3800]">Total Pembayaran</span>
                    <span class="font-sans text-2xl font-extrabold text-[#1B3800]">
                        Rp{{ number_format((int) $transaksi->total_bayar, 0, ',', '.') }}
                    </span>
                </div>
            </div>

            {{-- Panel Payment Gateway Midtrans --}}
            <div class="lg:col-span-5 rounded-3xl border border-slate-200 bg-white p-6 shadow-xs space-y-4">
                @if ($isWaiting)
                    <h2 class="font-sans text-base font-extrabold text-[#1B3800]">Pembayaran Non Cash Midtrans</h2>

                    @if (!$isSimulatorMode && !empty($snap['token_snap']))
                        <p class="font-body text-xs text-slate-600 leading-relaxed">
                            Gunakan pop-up pembayaran aman <strong>Midtrans Snap</strong> untuk menerima pembayaran Non Cash (QRIS, GoPay, Virtual Account, atau Kartu Bank — tidak mendukung DANA).
                        </p>
                        <button
                            id="kasir-midtrans-pay-btn"
                            type="button"
                            class="w-full py-3 px-6 rounded-full bg-[#94DD22] hover:bg-[#83CA10] text-[#1B3800] font-sans font-bold text-sm shadow-xs transition-all cursor-pointer"
                        >
                            Konfirmasi Pembayaran
                        </button>
                        <p id="kasir-midtrans-error" role="alert" class="hidden rounded-xl border border-red-200 bg-red-50 px-3.5 py-2.5 text-xs font-semibold text-red-700"></p>
                        <form action="{{ route('kasir.pay.sync', $transaksi) }}" method="POST">
                            @csrf
                            <button
                                type="submit"
                                class="w-full py-2.5 px-5 rounded-full border border-[#1B3800]/25 bg-[#F4F6EE] hover:bg-[#E2F4C7] text-[#1B3800] font-sans font-bold text-xs transition-all cursor-pointer"
                            >
                               Cek Status Pembayaran
                            </button>
                        </form>
                    @elseif (!$isSimulatorMode && !empty($snap['error']))
                        <div class="rounded-2xl border border-red-200 bg-red-50 p-3.5 text-xs font-body text-red-700 space-y-1.5">
                            <p class="font-sans font-extrabold">Koneksi Midtrans Snap Gagal</p>
                            <p>{{ $snap['error'] }}</p>
                            <p class="text-[11px] text-red-600/90">Pastikan <code>MIDTRANS_SERVER_KEY</code> dan <code>MIDTRANS_CLIENT_KEY</code> di file <code>.env</code> sudah sesuai dengan Midtrans Sandbox/Production Anda.</p>
                        </div>
                    @else
                        <div class="rounded-2xl border border-[#C3E69A] bg-[#F4F6EE]/80 p-3.5 text-xs font-body text-[#1B3800] space-y-1">
                            <p class="font-sans font-extrabold">Mode Sandbox Simulator (SHA-512)</p>
                            <p class="text-slate-600">
                                Karena kunci Midtrans <code>.env</code> belum diisi, Anda dapat menguji langsung skenario pembayaran Non Cash di bawah ini.
                            </p>
                        </div>

                        <div class="space-y-2.5">
                            <form action="{{ route('kasir.pay.simulate', $transaksi) }}" method="POST">
                                @csrf
                                <input type="hidden" name="scenario" value="settlement">
                                <input type="hidden" name="payment_type" value="qris">
                                <button
                                    type="submit"
                                    class="w-full py-3 px-5 rounded-full bg-[#94DD22] hover:bg-[#83CA10] text-[#1B3800] font-sans font-bold text-xs sm:text-sm shadow-xs transition-all cursor-pointer active:scale-95"
                                >
                                    Bayar Sekarang (Simulasi Lunas QRIS)
                                </button>
                            </form>

                            <form action="{{ route('kasir.pay.simulate', $transaksi) }}" method="POST">
                                @csrf
                                <input type="hidden" name="scenario" value="capture_challenge">
                                <input type="hidden" name="payment_type" value="credit_card">
                                <button
                                    type="submit"
                                    class="w-full py-2.5 px-4 rounded-full border border-amber-300 bg-amber-50 hover:bg-amber-100 text-amber-900 font-sans font-bold text-xs transition-all cursor-pointer"
                                >
                                    Simulasi Kartu Kredit (Fraud Challenge)
                                </button>
                            </form>

                            <div class="grid grid-cols-2 gap-2">
                                <form action="{{ route('kasir.pay.simulate', $transaksi) }}" method="POST">
                                    @csrf
                                    <input type="hidden" name="scenario" value="deny">
                                    <button
                                        type="submit"
                                        class="w-full py-2 px-3 rounded-full border border-red-200 bg-white hover:bg-red-50 text-red-700 font-sans font-bold text-xs cursor-pointer"
                                    >
                                        Simulasi Gagal
                                    </button>
                                </form>

                                <form action="{{ route('kasir.pay.simulate', $transaksi) }}" method="POST">
                                    @csrf
                                    <input type="hidden" name="scenario" value="expire">
                                    <button
                                        type="submit"
                                        class="w-full py-2 px-3 rounded-full border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 font-sans font-bold text-xs cursor-pointer"
                                    >
                                        Simulasi Expired
                                    </button>
                                </form>
                            </div>
                        </div>
                    @endif

                    <div class="pt-4 border-t border-slate-200">
                        <form action="{{ route('kasir.pay.cancel', $transaksi) }}" method="POST">
                            @csrf
                            <button
                                type="submit"
                                class="w-full py-2.5 px-4 rounded-full border border-red-300 bg-white hover:bg-red-50 text-red-700 font-sans font-bold text-xs transition-colors cursor-pointer"
                            >
                                Batalkan Pembayaran
                            </button>
                        </form>
                    </div>
                @elseif ($isConfirmed)
                    <div class="text-center space-y-3 py-2">
                        <div class="w-12 h-12 rounded-2xl bg-[#94DD22]/35 text-[#1B3800] flex items-center justify-center mx-auto">
                            <iconify-icon icon="lucide:check" width="24" height="24"></iconify-icon>
                        </div>
                        <h2 class="font-sans text-lg font-extrabold text-[#1B3800]">Pembayaran Berhasil!</h2>
                        <p class="font-body text-xs text-slate-600 leading-relaxed">
                            Mengarahkan ke cetak struk otomatis...
                        </p>
                        <script>
                            window.location.replace(@json($autoPrintReceiptUrl));
                        </script>
                    </div>
                @else
                    <div class="text-center space-y-3 py-2">
                        <div class="w-12 h-12 rounded-2xl bg-slate-100 text-slate-500 flex items-center justify-center mx-auto">
                            <iconify-icon icon="lucide:clock-alert" width="24" height="24"></iconify-icon>
                        </div>
                        <h2 class="font-sans text-lg font-extrabold text-[#1B3800]">
                            Transaksi {{ \App\Support\TransactionStatus::resolve($transaksi)['label'] }}
                        </h2>
                        <p class="font-body text-xs text-slate-600 leading-relaxed">
                            Slot ruangan dan poin yang sempat ditahan sudah dilepas kembali.
                        </p>
                        <a
                            href="{{ $backRoute }}"
                            wire:navigate
                            class="w-full py-2.5 px-5 rounded-full bg-[#94DD22] hover:bg-[#83CA10] text-[#1B3800] font-sans font-bold text-xs inline-flex items-center justify-center"
                        >
                            {{ $backLabel }}
                        </a>
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection

@push('scripts')
@if ($isWaiting && !$isSimulatorMode && !empty($snap['snap_js_url']) && !empty($snap['client_key']))
    <script src="{{ $snap['snap_js_url'] }}" data-client-key="{{ $snap['client_key'] }}"></script>
    <script>
        (function () {
            const syncUrl = @json(route('kasir.pay.sync', $transaksi));
            const payPageUrl = @json(route('kasir.pay', $transaksi));
            const autoPrintReceiptUrl = @json($autoPrintReceiptUrl);
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            const snapToken = @json($snap['token_snap']);
            const autoPay = @json(request()->boolean('auto_pay'));

            let isSyncing = false;
            let hasRedirected = false;
            let pollTimer = null;

            function goToPrintReceipt(targetUrl) {
                if (hasRedirected) return;
                hasRedirected = true;
                if (pollTimer) clearInterval(pollTimer);
                try {
                    if (window.snap && typeof window.snap.hide === 'function') {
                        window.snap.hide();
                    }
                } catch (e) {}
                window.location.replace(targetUrl || autoPrintReceiptUrl);
            }

            async function checkMidtransStatus(forceReloadOnEnd = false) {
                if (isSyncing || hasRedirected) return false;
                isSyncing = true;
                try {
                    const res = await fetch(syncUrl, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken
                        }
                    });
                    const data = await res.json().catch(() => ({}));
                    const confirmedCodes = ['CONFIRMED', 'ALREADY_FINAL'];
                    const confirmedTxStatuses = ['terkonfirmasi', 'checkin', 'selesai'];
                    const closedCodes = ['KEDALUWARSA', 'DIBATALKAN'];
                    const closedTxStatuses = ['kedaluwarsa', 'dibatalkan'];

                    if (
                        confirmedCodes.includes(data?.code)
                        || confirmedTxStatuses.includes(data?.status_transaksi)
                        || data?.paid === true
                    ) {
                        goToPrintReceipt(data?.receipt_url || autoPrintReceiptUrl);
                        return true;
                    }

                    if (
                        closedCodes.includes(data?.code)
                        || closedTxStatuses.includes(data?.status_transaksi)
                    ) {
                        goToPrintReceipt(payPageUrl);
                        return true;
                    }
                } catch (e) {
                } finally {
                    isSyncing = false;
                }

                if (forceReloadOnEnd && !hasRedirected) {
                    goToPrintReceipt(payPageUrl);
                }
                return false;
            }

            async function handleSnapSuccess() {
                const done = await checkMidtransStatus(false);
                if (!done && !hasRedirected) {
                    setTimeout(() => checkMidtransStatus(true), 1200);
                }
            }

            function openMidtransSnap() {
                const errorEl = document.getElementById('kasir-midtrans-error');
                if (typeof window.snap === 'undefined' || !snapToken) {
                    if (errorEl) {
                        errorEl.textContent = 'Midtrans Snap belum berhasil dimuat. Periksa koneksi internet dan konfigurasi Client Key, lalu muat ulang halaman.';
                        errorEl.classList.remove('hidden');
                    }
                    return;
                }

                if (errorEl) errorEl.classList.add('hidden');
                window.snap.pay(snapToken, {
                    onSuccess: () => handleSnapSuccess(),
                    onPending: () => checkMidtransStatus(false),
                    onClose: () => checkMidtransStatus(false),
                    onError: async () => {
                        const done = await checkMidtransStatus(false);
                        if (!done && errorEl) {
                            errorEl.textContent = 'Midtrans belum dapat menyelesaikan pembayaran. Coba lagi atau pilih metode pembayaran lain di halaman Midtrans.';
                            errorEl.classList.remove('hidden');
                        }
                    },
                });
            }

            document.getElementById('kasir-midtrans-pay-btn')?.addEventListener('click', openMidtransSnap);

            pollTimer = setInterval(() => {
                if (!document.hidden) {
                    checkMidtransStatus(false);
                }
            }, 3000);

            document.addEventListener('visibilitychange', () => {
                if (!document.hidden) {
                    checkMidtransStatus(false);
                }
            });

            window.addEventListener('focus', () => {
                checkMidtransStatus(false);
            });

            if (autoPay) {
                try {
                    const cleanUrl = new URL(window.location.href);
                    cleanUrl.searchParams.delete('auto_pay');
                    window.history.replaceState({}, '', cleanUrl.toString());
                } catch (e) {}

                if (typeof window.snap !== 'undefined') {
                    openMidtransSnap();
                } else {
                    window.addEventListener('load', openMidtransSnap, { once: true });
                }
            }
        })();
    </script>
@endif
<script>
    function kasirPaymentCountdown(expiresAtIso, isWaiting) {
        return {
            countdownText: '15:00',
            init() {
                if (!isWaiting || !expiresAtIso) return;
                const deadline = new Date(expiresAtIso).getTime();
                const tick = () => {
                    const diffSec = Math.max(0, Math.floor((deadline - Date.now()) / 1000));
                    const mm = String(Math.floor(diffSec / 60)).padStart(2, '0');
                    const ss = String(diffSec % 60).padStart(2, '0');
                    this.countdownText = `${mm}:${ss}`;
                    if (diffSec === 0) {
                        clearInterval(timer);
                        window.location.reload();
                    }
                };
                tick();
                const timer = setInterval(tick, 1000);
            },
        };
    }
</script>
@endpush
