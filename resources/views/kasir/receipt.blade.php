@extends('layouts.kasir')

@section('title', 'Struk Transaksi ' . $transaksi->kode_transaksi . ' — Pangrango Space')

@section('content')
    <div class="max-w-2xl mx-auto space-y-5">

        @if (session('success'))
            <div class="rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs font-semibold text-emerald-800 flex items-center gap-2 print:hidden">
                <iconify-icon icon="lucide:check-circle-2" width="16" height="16" class="shrink-0 text-emerald-600"></iconify-icon>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        {{-- Toolbar Aksi --}}
        <div class="flex flex-wrap items-center justify-between gap-2 print:hidden">
            <a
                href="{{ route('kasir.transactions') }}"
                wire:navigate
                class="group inline-flex items-center gap-2 pl-2 pr-4 py-1.5 rounded-full border border-[#C3E69A] bg-white hover:bg-[#F7FAF1] hover:border-[#94DD22] text-[#1B3800] font-sans text-xs font-bold shadow-2xs transition-all duration-200 active:scale-95"
            >
                <span class="w-6 h-6 rounded-full bg-[#F4F6EE] group-hover:bg-[#94DD22] text-[#1B3800] flex items-center justify-center transition-colors shrink-0">
                    <iconify-icon icon="lucide:arrow-left" width="13" height="13" class="block transition-transform duration-200 group-hover:-translate-x-0.5"></iconify-icon>
                </span>
                <span>Kembali ke Riwayat Transaksi</span>
            </a>

            <div class="flex flex-wrap items-center gap-2">
                <a
                    href="{{ route('kasir.menu') }}"
                    wire:navigate
                    class="px-4 py-2 rounded-full border border-slate-200 bg-white hover:bg-[#F4F6EE] text-[#1B3800] font-sans text-xs font-bold"
                >
                    + Pesan Menu Baru
                </a>
                <a
                    href="{{ route('kasir.rooms') }}"
                    wire:navigate
                    class="px-4 py-2 rounded-full border border-slate-200 bg-white hover:bg-[#F4F6EE] text-[#1B3800] font-sans text-xs font-bold"
                >
                    + Pesan Ruangan Baru
                </a>
                <button
                    onclick="window.print()"
                    type="button"
                    class="px-5 py-2 rounded-full bg-[#1B3800] hover:bg-[#274f02] text-white font-sans text-xs font-extrabold inline-flex items-center gap-1.5 cursor-pointer"
                >
                    <iconify-icon icon="lucide:printer" width="14" height="14" class="block"></iconify-icon>
                    <span>Cetak Struk</span>
                </button>
            </div>
        </div>

        {{-- Kartu Struk --}}
        <div class="rounded-3xl border border-slate-200 bg-white p-6 sm:p-8 shadow-xs space-y-6">
            {{-- Header Brand --}}
            <div class="text-center pb-5 border-b border-dashed border-slate-300">
                <div class="inline-flex items-center justify-center gap-2.5">
                    <img src="{{ asset('images/logo-dark.png') }}" alt="Pangrango Space" class="w-9 h-9 object-contain">
                    <div class="text-left">
                        <h1 class="font-sans text-lg font-extrabold text-[#1B3800] leading-tight">Pangrango Space</h1>
                        <p class="font-body text-[11px] text-slate-500">Coworking Space &amp; Coffee House · Bogor</p>
                    </div>
                </div>
                <p class="mt-2 font-body text-[11px] text-slate-400">Jl. Pinus Tinggi No. 27, Bogor</p>

                <div class="mt-3 inline-flex items-center gap-2 px-3 py-1 rounded-full bg-[#D7F59E] text-[#1B3800] font-sans text-[11px] font-bold">
                    <iconify-icon icon="lucide:check-circle-2" width="13" height="13" class="block"></iconify-icon>
                    <span>{{ $payment && $payment->status_pembayaran === 'lunas' ? 'LUNAS' : strtoupper($statusLabel) }}</span>
                </div>
            </div>

            {{-- Metadata Transaksi --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs bg-[#F4F6EE]/70 rounded-2xl p-4">
                <div>
                    <span class="text-slate-500 block">Kode Transaksi</span>
                    <span class="font-mono font-bold text-[#1B3800]">{{ $transaksi->kode_transaksi }}</span>
                </div>
                <div>
                    <span class="text-slate-500 block">Nomor Invoice</span>
                    <span class="font-mono font-bold text-[#1B3800]">{{ $transaksi->nomor_invoice ?? '-' }}</span>
                </div>
                <div>
                    <span class="text-slate-500 block">Waktu Transaksi</span>
                    <span class="font-semibold text-[#1B3800]">{{ $createdLabel }}</span>
                </div>
                <div>
                    <span class="text-slate-500 block">Kasir</span>
                    <span class="font-semibold text-[#1B3800]">{{ $transaksi->kasirPencatat?->nama ?? 'Sistem Online' }}</span>
                </div>
                <div>
                    <span class="text-slate-500 block">Pelanggan / Tamu</span>
                    <span class="font-semibold text-[#1B3800]">{{ $transaksi->nama_tamu ?: ($transaksi->pelanggan?->nama ?? 'Tamu Walk-in') }}</span>
                </div>
                <div>
                    <span class="text-slate-500 block">Lokasi / Ruangan</span>
                    <span class="font-semibold text-[#1B3800]">{{ $locationLabel }}</span>
                </div>
                @if ($isRoomOrder)
                    <div class="sm:col-span-2">
                        <span class="text-slate-500 block">Jadwal Penggunaan Ruangan</span>
                        <span class="font-semibold text-[#1B3800]">{{ $scheduleLabel }} ({{ $transaksi->jumlah_orang }} {{ $transaksi->ruangan?->jenis_ruangan === 'shared' ? 'kursi' : 'orang' }})</span>
                    </div>
                @endif
            </div>

            {{-- Rincian Item --}}
            <div class="space-y-3">
                <h2 class="font-sans text-xs font-extrabold uppercase tracking-wider text-slate-500">Rincian Pembelian</h2>

                <div class="divide-y divide-slate-100 text-xs">
                    @if ($isRoomOrder)
                        <div class="py-2.5 flex items-start justify-between gap-3">
                            <div>
                                <p class="font-sans font-bold text-[#1B3800]">Sewa {{ $transaksi->ruangan?->nama_ruangan ?? 'Ruangan' }}</p>
                                <p class="text-[11px] text-slate-500">
                                    {{ $scheduleLabel }}
                                    @if (!empty($seatCodes))
                                        · Kursi {{ implode(', ', $seatCodes) }}
                                    @endif
                                </p>
                            </div>
                            <span class="font-mono font-bold text-[#1B3800] shrink-0">
                                Rp {{ number_format((int) $transaksi->subtotal_ruangan, 0, ',', '.') }}
                            </span>
                        </div>
                    @endif

                    @foreach ($transaksi->detailMenu as $item)
                        <div class="py-2.5 flex items-start justify-between gap-3">
                            <div>
                                <p class="font-sans font-bold text-[#1B3800]">{{ $item->jumlah }}&times; {{ $item->nama_item_saat_pesan }}</p>
                                <p class="text-[11px] text-slate-500">
                                    @if ((int) $item->subtotal === 0 && (int) $item->jumlah_gratis > 0)
                                        Gratis (Bonus Ruangan)
                                    @else
                                        @ Rp {{ number_format((int) $item->harga_satuan_saat_pesan, 0, ',', '.') }}
                                    @endif
                                </p>
                            </div>
                            <span class="font-mono font-bold text-[#1B3800] shrink-0">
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
                    <span class="font-mono font-semibold text-[#1B3800]">Rp {{ number_format((int) $transaksi->subtotal_ruangan + (int) $transaksi->subtotal_menu, 0, ',', '.') }}</span>
                </div>
                @if ((int) $transaksi->nilai_diskon_poin > 0)
                    <div class="flex justify-between text-emerald-700">
                        <span>Potongan Poin ({{ (int) $transaksi->poin_digunakan }} poin)</span>
                        <span class="font-mono font-semibold">-Rp {{ number_format((int) $transaksi->nilai_diskon_poin, 0, ',', '.') }}</span>
                    </div>
                @endif
                @if ((int) $transaksi->pajak > 0)
                    <div class="flex justify-between text-slate-600">
                        <span>Pajak</span>
                        <span class="font-mono font-semibold text-[#1B3800]">Rp {{ number_format((int) $transaksi->pajak, 0, ',', '.') }}</span>
                    </div>
                @endif

                <div class="flex justify-between items-center pt-2 border-t border-slate-200 text-[#1B3800]">
                    <span class="font-sans text-sm font-extrabold">Total Bayar</span>
                    <span class="font-sans text-xl font-extrabold">Rp {{ number_format((int) $transaksi->total_bayar, 0, ',', '.') }}</span>
                </div>

                <div class="flex justify-between text-slate-600 pt-1">
                    <span>Metode Pembayaran</span>
                    <span class="font-sans font-bold text-[#1B3800]">{{ $paymentMethodLabel }}</span>
                </div>

                @if ($cashReceived !== null)
                    <div class="flex justify-between text-slate-600">
                        <span>Tunai Diterima</span>
                        <span class="font-mono font-semibold text-[#1B3800]">Rp {{ number_format($cashReceived, 0, ',', '.') }}</span>
                    </div>
                    <div class="flex justify-between text-emerald-700">
                        <span>Kembalian</span>
                        <span class="font-mono font-bold">Rp {{ number_format($cashChange, 0, ',', '.') }}</span>
                    </div>
                @endif

                @if ((int) $transaksi->poin_didapatkan > 0)
                    <div class="flex justify-between text-emerald-700 pt-1">
                        <span>Poin Diperoleh</span>
                        <span class="font-sans font-bold">+{{ (int) $transaksi->poin_didapatkan }} Poin</span>
                    </div>
                @endif
            </div>

            @if (filled($notes))
                <div class="rounded-xl bg-[#F4F6EE] px-4 py-3 text-xs text-slate-600">
                    <span class="font-bold text-[#1B3800]">Catatan:</span> {{ $notes }}
                </div>
            @endif

            <div class="text-center pt-3 border-t border-slate-100 text-[11px] text-slate-400">
                Terima kasih telah berkunjung ke Pangrango Space!
            </div>
        </div>
    </div>
@endsection
