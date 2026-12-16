@extends('layouts.customer')

@php
    $mulaiWib = $transaksi->waktu_mulai?->copy()->timezone('Asia/Jakarta');
    $selesaiWib = $transaksi->waktu_selesai?->copy()->timezone('Asia/Jakarta');
    $seatCodes = $transaksi->detailKursi->map(fn ($dk) => $dk->kursi?->kode_kursi)->filter()->values()->all();
    $isMenuOrder = (($transaksi->snapshot_harga['tipe_pesanan'] ?? null) === 'menu')
        || ((int) $transaksi->subtotal_ruangan === 0 && (int) $transaksi->subtotal_menu > 0);
    $menuLokasiAntar = (string) ($transaksi->snapshot_harga['lokasi_antar'] ?? ($transaksi->ruangan?->nama_ruangan ?? 'Area Cafe'));
    $menuKodeKursi = (string) ($transaksi->snapshot_harga['kode_kursi'] ?? '');
    $isWaiting = $transaksi->status_transaksi === 'menunggu_pembayaran';
    $isConfirmed = in_array($transaksi->status_transaksi, ['terkonfirmasi', 'checkin', 'selesai'], true);
    $expiresAtIso = $transaksi->batas_waktu_bayar?->copy()->utc()->toIso8601String();
@endphp

@section('title', 'Pembayaran · ' . $transaksi->kode_transaksi . ' — Pangrango Space')

@section('content')
    <div
        x-data="paymentCountdown(@js($expiresAtIso), @js($isWaiting))"
        class="w-full space-y-6 animate-fade-up"
    >
        {{-- Header & Navigasi Kembali --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <a href="{{ route('customer.orders') }}" wire:navigate class="inline-flex items-center gap-1.5 text-xs font-bold text-[#1B3800] hover:underline">
                    <span>&larr; Kembali ke Riwayat Pesanan</span>
                </a>
                <h1 class="mt-2 font-sans text-2xl sm:text-3xl font-extrabold text-[#1B3800] tracking-tight">
                    Pembayaran Pesanan
                </h1>
                <p class="mt-0.5 font-mono text-xs sm:text-sm font-bold text-[#5b8e09]">
                    {{ $transaksi->kode_transaksi }}
                    @if ($transaksi->nomor_invoice)
                        &middot; {{ $transaksi->nomor_invoice }}
                    @endif
                </p>
            </div>

            @if ($isWaiting)
                <div class="px-4 py-2.5 rounded-2xl border border-amber-300 bg-amber-50 text-amber-950 text-right shrink-0">
                    <span class="block text-[10px] font-bold uppercase tracking-wider text-amber-700">Sisa Waktu Hold 15 Menit</span>
                    <span x-text="countdownText" class="font-mono text-xl font-extrabold"></span>
                </div>
            @elseif ($isConfirmed)
                <span class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-[#D7F59E] text-[#1B3800] font-sans text-xs font-extrabold self-start sm:self-center">
                    <iconify-icon icon="lucide:check-circle-2" width="16" height="16"></iconify-icon>
                    Terkonfirmasi &amp; Lunas
                </span>
            @else
                <span class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-slate-200 text-slate-700 font-sans text-xs font-extrabold self-start sm:self-center">
                    Status: {{ ucfirst(str_replace('_', ' ', $transaksi->status_transaksi)) }}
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
            {{-- Rincian Pesanan --}}
            <div class="lg:col-span-7 rounded-3xl border border-slate-200 bg-white p-6 shadow-xs space-y-4">
                <h2 class="font-sans text-base font-extrabold text-[#1B3800]">Rincian Transaksi</h2>

                <div class="space-y-2.5 font-body text-xs sm:text-sm">
                    @if ($isMenuOrder)
                        <div class="flex justify-between gap-3">
                            <span class="text-slate-500">Tipe Pesanan</span>
                            <span class="font-bold text-[#1B3800] text-right">Pesanan Menu F&amp;B</span>
                        </div>
                        <div class="flex justify-between gap-3">
                            <span class="text-slate-500">Lokasi Antar</span>
                            <span class="font-bold text-[#1B3800] text-right">
                                {{ $menuLokasiAntar }}{{ $menuKodeKursi !== '' ? ' · ' . $menuKodeKursi : '' }}
                            </span>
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
                            <span class="text-slate-500">Kode Order</span>
                            <span class="font-mono text-xs font-bold text-[#1B3800] text-right">{{ $pembayaran->kode_order }}</span>
                        </div>
                    @endif
                </div>

                @if ($transaksi->detailMenu->isNotEmpty())
                    <div class="pt-3 border-t border-slate-200 space-y-1.5 font-body text-xs">
                        <p class="font-sans font-bold text-[#1B3800]">Item F&amp;B &amp; Bonus Ruangan:</p>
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
                    <div class="flex justify-between text-slate-600">
                        <span>Subtotal Ruangan</span>
                        <span class="font-bold text-[#1B3800]">Rp{{ number_format((int) $transaksi->subtotal_ruangan, 0, ',', '.') }}</span>
                    </div>
                    <div class="flex justify-between text-slate-600">
                        <span>Subtotal F&amp;B</span>
                        <span class="font-bold text-[#1B3800]">Rp{{ number_format((int) $transaksi->subtotal_menu, 0, ',', '.') }}</span>
                    </div>
                    @if ($transaksi->nilai_diskon_poin > 0)
                        <div class="flex justify-between text-[#5b8e09]">
                            <span>Diskon Poin ({{ $transaksi->poin_digunakan }} poin)</span>
                            <span class="font-bold">- Rp{{ number_format((int) $transaksi->nilai_diskon_poin, 0, ',', '.') }}</span>
                        </div>
                    @endif
                    @if ($transaksi->pajak > 0)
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

            {{-- Panel Aksi Pembayaran --}}
            <div class="lg:col-span-5 rounded-3xl border border-slate-200 bg-white p-6 shadow-xs space-y-4">
                @if ($isWaiting)
                    <h2 class="font-sans text-base font-extrabold text-[#1B3800]">Selesaikan Pembayaran</h2>

                    {{-- Gunakan Poin di Halaman Pembayaran --}}
                    @if ($aturanPoin !== null)
                        <div
                            x-data="{
                                available: {{ (int) ($availablePointsForTx ?? 0) }},
                                maxRedeem: {{ (int) ($maxRedeemablePoints ?? 0) }},
                                inputVal: '{{ old('poin_digunakan', (int) $transaksi->poin_digunakan) }}',
                                get parsed() {
                                    if (this.inputVal === '' || this.inputVal === null) return 0;
                                    return Number(this.inputVal);
                                },
                                get errorText() {
                                    if (!Number.isFinite(this.parsed) || this.parsed < 0) return 'Jumlah poin tidak boleh negatif.';
                                    if (!Number.isInteger(this.parsed)) return 'Jumlah poin harus berupa angka bulat.';
                                    if (this.parsed > this.available) return `Poin yang dimasukkan (${this.parsed}) melebihi saldo Anda (${this.available} poin).`;
                                    if (this.parsed > this.maxRedeem) return `Maksimal poin untuk transaksi ini adalah ${this.maxRedeem} poin.`;
                                    return '';
                                }
                            }"
                            class="rounded-2xl border border-[#C3E69A] bg-[#F7FAF1] p-4 space-y-2.5"
                        >
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-sans text-xs font-extrabold text-[#1B3800]">Gunakan Poin?</span>
                                <span class="font-mono text-[11px] font-bold text-[#5b8e09]">
                                    Saldo: {{ number_format((int) ($availablePointsForTx ?? 0)) }} Poin
                                </span>
                            </div>
                            <p class="font-body text-[11px] text-slate-600">
                                1 Poin = Rp{{ number_format((int) $aturanPoin->nilai_rupiah_per_poin, 0, ',', '.') }}
                                &middot; Maks. {{ number_format((int) ($maxRedeemablePoints ?? 0)) }} poin ({{ (int) $aturanPoin->maksimal_persen_potong >= 100 ? 'bisa sampai Gratis Rp0 tanpa Midtrans' : ((int) $aturanPoin->maksimal_persen_potong . '%') }})
                            </p>

                            @error('poin_digunakan')
                                <p class="text-[11px] font-semibold text-red-600">{{ $message }}</p>
                            @enderror
                            <p x-cloak x-show="errorText !== ''" x-text="errorText" class="text-[11px] font-semibold text-red-600"></p>

                            <form
                                action="{{ route('customer.bookings.apply-points', $transaksi) }}"
                                method="POST"
                                @submit="if (errorText !== '') { $event.preventDefault(); }"
                                class="flex items-center gap-2"
                            >
                                @csrf
                                <input
                                    name="poin_digunakan"
                                    x-model="inputVal"
                                    type="number"
                                    min="0"
                                    max="{{ (int) ($maxRedeemablePoints ?? 0) }}"
                                    step="1"
                                    placeholder="0"
                                    class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white font-mono text-xs font-bold text-[#1B3800] focus:outline-none focus:border-[#94DD22]"
                                >
                                <button
                                    type="submit"
                                    :disabled="errorText !== ''"
                                    class="px-3.5 py-2 rounded-xl bg-[#1B3800] hover:bg-[#274f02] disabled:opacity-45 text-white font-sans text-xs font-bold shrink-0 cursor-pointer"
                                >
                                    Terapkan
                                </button>
                            </form>

                            <div class="flex flex-wrap items-center gap-2">
                                @if ((int) ($maxRedeemablePoints ?? 0) > 0 && (int) $transaksi->poin_digunakan !== (int) $maxRedeemablePoints)
                                    <form action="{{ route('customer.bookings.apply-points', $transaksi) }}" method="POST" class="inline">
                                        @csrf
                                        <input type="hidden" name="poin_digunakan" value="{{ (int) $maxRedeemablePoints }}">
                                        <button type="submit" class="text-[11px] font-sans font-bold text-[#5b8e09] hover:underline cursor-pointer">
                                            Pakai Maksimal ({{ (int) $maxRedeemablePoints }} Poin)
                                        </button>
                                    </form>
                                @endif
                                @if ((int) $transaksi->poin_digunakan > 0)
                                    <form action="{{ route('customer.bookings.apply-points', $transaksi) }}" method="POST" class="inline">
                                        @csrf
                                        <input type="hidden" name="poin_digunakan" value="0">
                                        <button type="submit" class="text-[11px] font-sans font-bold text-red-600 hover:underline cursor-pointer">
                                            Lepas Poin
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    @endif

                    @if (!$isSimulatorMode && !empty($snap['token_snap']))
                        <p class="font-body text-xs text-slate-600 leading-relaxed">
                            Klik tombol di bawah untuk membuka pop-up pembayaran aman Midtrans Snap (QRIS, GoPay, Virtual Account, atau Kartu Kredit).
                        </p>
                        <button
                            id="midtrans-pay-btn"
                            type="button"
                            class="w-full py-3 px-6 rounded-full bg-[#94DD22] hover:bg-[#83CA10] text-[#1B3800] font-sans font-bold text-sm shadow-xs transition-all cursor-pointer"
                        >
                            Bayar Sekarang via Midtrans Snap
                        </button>
                        <form action="{{ route('customer.bookings.sync-status', $transaksi) }}" method="POST">
                            @csrf
                            <button
                                type="submit"
                                class="w-full py-2.5 px-5 rounded-full border border-[#1B3800]/25 bg-[#F4F6EE] hover:bg-[#E2F4C7] text-[#1B3800] font-sans font-bold text-xs transition-all cursor-pointer"
                            >
                                Sudah Bayar? Cek Status Midtrans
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
                                Karena kunci Midtrans `.env` belum diisi, Anda dapat menguji langsung 4 skenario webhook SHA-512 di bawah ini.
                            </p>
                        </div>

                        <div class="space-y-2.5">
                            <form action="{{ route('customer.bookings.simulate', $transaksi) }}" method="POST">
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

                            <form action="{{ route('customer.bookings.simulate', $transaksi) }}" method="POST">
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
                                <form action="{{ route('customer.bookings.simulate', $transaksi) }}" method="POST">
                                    @csrf
                                    <input type="hidden" name="scenario" value="deny">
                                    <button
                                        type="submit"
                                        class="w-full py-2 px-3 rounded-full border border-red-200 bg-white hover:bg-red-50 text-red-700 font-sans font-bold text-xs cursor-pointer"
                                    >
                                        Simulasi Gagal
                                    </button>
                                </form>

                                <form action="{{ route('customer.bookings.simulate', $transaksi) }}" method="POST">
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
                        <form action="{{ route('customer.spaces.cancel-hold', $transaksi) }}" method="POST">
                            @csrf
                            <button
                                type="submit"
                                class="w-full py-2.5 px-4 rounded-full border border-red-300 bg-white hover:bg-red-50 text-red-700 font-sans font-bold text-xs transition-colors cursor-pointer"
                            >
                                Batalkan Pesanan &amp; Lepas Slot
                            </button>
                        </form>
                    </div>
                @elseif ($isConfirmed)
                    <div class="text-center space-y-3 py-2">
                        <div class="w-12 h-12 rounded-2xl bg-[#94DD22]/35 text-[#1B3800] flex items-center justify-center mx-auto">
                            <iconify-icon icon="lucide:check" width="24" height="24"></iconify-icon>
                        </div>
                        <h2 class="font-sans text-lg font-extrabold text-[#1B3800]">Pembayaran Berhasil!</h2>
                        @if ((int) $transaksi->poin_didapatkan > 0)
                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-[#94DD22]/35 text-[#1B3800] font-sans text-xs font-extrabold">
                                <iconify-icon icon="lucide:award" width="14" height="14"></iconify-icon>
                                <span>+{{ number_format((int) $transaksi->poin_didapatkan) }} Poin Loyalitas Diperoleh</span>
                            </span>
                        @endif
                        <p class="font-body text-xs text-slate-600 leading-relaxed">
                            Booking Anda sudah berstatus <strong>Terkonfirmasi</strong>. Silakan cetak struk atau tunjukkan kode booking ke kasir saat tiba di lokasi.
                        </p>

                        <div class="pt-2 space-y-2.5">
                            <a
                                href="{{ route('customer.bookings.receipt', $transaksi) }}"
                                target="_blank"
                                class="w-full py-3 px-5 rounded-full bg-[#1B3800] hover:bg-[#274f02] text-white font-sans font-bold text-xs sm:text-sm inline-flex items-center justify-center gap-2 transition-all"
                            >
                                <iconify-icon icon="lucide:receipt-text" width="16" height="16"></iconify-icon>
                                <span>Lihat Struk Booking</span>
                            </a>
                            <a
                                href="{{ route('customer.orders') }}"
                                wire:navigate
                                class="w-full py-2.5 px-5 rounded-full border border-slate-300 bg-white hover:bg-slate-50 text-[#1B3800] font-sans font-bold text-xs inline-flex items-center justify-center"
                            >
                                Ke Riwayat Pesanan
                            </a>
                        </div>
                    </div>
                @else
                    <div class="text-center space-y-3 py-2">
                        <div class="w-12 h-12 rounded-2xl bg-slate-100 text-slate-500 flex items-center justify-center mx-auto">
                            <iconify-icon icon="lucide:clock-alert" width="24" height="24"></iconify-icon>
                        </div>
                        <h2 class="font-sans text-lg font-extrabold text-[#1B3800]">
                            Pesanan {{ ucfirst(str_replace('_', ' ', $transaksi->status_transaksi)) }}
                        </h2>
                        <p class="font-body text-xs text-slate-600 leading-relaxed">
                            Slot ruangan dan poin yang sempat ditahan sudah dilepas kembali. Anda dapat membuat pemesanan baru kapan saja.
                        </p>
                        <a
                            href="{{ $isMenuOrder ? route('customer.menu') : route('customer.spaces') }}"
                            wire:navigate
                            class="w-full py-2.5 px-5 rounded-full bg-[#94DD22] hover:bg-[#83CA10] text-[#1B3800] font-sans font-bold text-xs inline-flex items-center justify-center"
                        >
                            {{ $isMenuOrder ? 'Pesan Menu Lagi' : 'Pesan Ruangan Lagi' }}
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
            const syncUrl = @json(route('customer.bookings.sync-status', $transaksi));
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            const snapToken = @json($snap['token_snap']);
            const autoPay = @json(request()->boolean('auto_pay'));

            async function syncThenReload() {
                try {
                    await fetch(syncUrl, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken
                        }
                    });
                } catch (e) {}
                window.location.reload();
            }

            function openMidtransSnap() {
                if (typeof window.snap !== 'undefined' && snapToken) {
                    window.snap.pay(snapToken, {
                        onSuccess: () => syncThenReload(),
                        onPending: () => syncThenReload(),
                        onError: () => window.location.reload(),
                    });
                }
            }

            document.getElementById('midtrans-pay-btn')?.addEventListener('click', openMidtransSnap);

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
    function paymentCountdown(expiresAtIso, isWaiting) {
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
