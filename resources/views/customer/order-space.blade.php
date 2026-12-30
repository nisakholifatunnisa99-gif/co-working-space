@extends(app(\App\Services\RolePermissionService::class)->layoutForUser(auth()->user(), 'layouts.customer'))

@php
    $spaces = $spaces ?? [];
    $bookingEnabled = $bookingEnabled ?? true;
@endphp

@section('title', 'Pesan Ruangan — Pangrango Space')

@section('content')
    <div x-data="{ filter: 'all' }" class="space-y-6 animate-fade-up pg-calm-catalog">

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

        @if (!empty($activeHold))
            <div class="rounded-2xl border border-amber-300 bg-amber-50/90 px-5 py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="space-y-1">
                    <p class="font-sans text-xs sm:text-sm font-extrabold text-amber-950">
                        Anda memiliki pesanan menunggu pembayaran ({{ $activeHold->kode_transaksi }})
                    </p>
                    <p class="font-body text-xs text-amber-900">
                        {{ $activeHold->ruangan?->nama_ruangan }} &middot; Total
                        <strong>Rp{{ number_format((int) $activeHold->total_bayar, 0, ',', '.') }}</strong>
                        &middot; Batas bayar s/d
                        <strong>{{ $activeHold->batas_waktu_bayar?->copy()->timezone('Asia/Jakarta')->format('H:i') }} WIB</strong>.
                        Selesaikan atau batalkan hold ini sebelum membuat pesanan baru.
                    </p>
                </div>

                <div class="grid grid-cols-2 sm:flex items-center gap-2 w-full sm:w-auto shrink-0">
                    <a
                        href="{{ route('customer.bookings.pay', $activeHold) }}"
                        wire:navigate
                        class="text-center px-4 py-2 rounded-full bg-[#94DD22] hover:bg-[#83CA10] text-[#1B3800] font-sans text-xs font-bold transition-colors"
                    >
                        Bayar Sekarang &rarr;
                    </a>
                    <form action="{{ route('customer.spaces.cancel-hold', $activeHold) }}" method="POST" class="w-full sm:w-auto">
                        @csrf
                        <button
                            type="submit"
                            class="w-full sm:w-auto text-center px-4 py-2 rounded-full border border-red-300 bg-white hover:bg-red-50 text-red-700 font-sans text-xs font-bold transition-colors cursor-pointer"
                        >
                            Batalkan Hold
                        </button>
                    </form>
                </div>
            </div>
        @endif

        @if (! $bookingEnabled)
            <div class="rounded-2xl border border-[#C3E69A] bg-[#F7FAF1] px-5 py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="flex items-start gap-3">
                    <span class="w-8 h-8 rounded-xl bg-[#1B3800] text-[#94DD22] flex items-center justify-center shrink-0 mt-0.5">
                        <iconify-icon icon="lucide:eye" width="16" height="16"></iconify-icon>
                    </span>
                    <div class="space-y-0.5">
                        <p class="font-sans text-xs sm:text-sm font-extrabold text-[#1B3800]">
                            Mode Lihat Daftar Ruangan (Pemesanan Ruangan Belum Aktif)
                        </p>
                        <p class="font-body text-xs text-slate-600">
                            Saat ini daftar ruangan hanya dapat dilihat. Fitur yang sudah aktif adalah pemesanan makanan &amp; minuman di halaman Pesan Menu.
                        </p>
                    </div>
                </div>

                <a
                    href="{{ route('customer.menu') }}"
                    wire:navigate
                    class="inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-full bg-[#94DD22] hover:bg-[#83CA10] text-[#1B3800] font-sans text-xs font-bold transition-all shrink-0"
                >
                    <span>Ke Pesan Menu</span>
                    <iconify-icon icon="lucide:arrow-right" width="14" height="14"></iconify-icon>
                </a>
            </div>
        @endif

        {{-- ================= HEADER & FILTER KATEGORI ================= --}}
        <div class="flex flex-col md:flex-row md:items-start md:justify-between gap-4">
            <div class="max-w-xl">
                <h1 class="font-sans text-2xl sm:text-3xl font-extrabold text-[#1B3800] tracking-tight">
                    Daftar Ruangan Coworking Space
                </h1>
                <p class="mt-1 font-body text-xs sm:text-sm text-slate-600 leading-relaxed">
                    @if ($bookingEnabled)
                        Pilih salah satu ruangan di bawah ini lalu tekan tombol Pesan untuk membuka form pemesanan khusus ruangan tersebut.
                    @else
                        Lihat informasi daftar ruangan, kapasitas, fasilitas, dan tarif yang tersedia di Pangrango Space.
                    @endif
                </p>
            </div>

            {{-- Tab Filter: Semua / Shared / Private --}}
            <div class="grid grid-cols-1 min-[380px]:grid-cols-3 sm:flex items-center gap-2 w-full sm:w-auto shrink-0">
                @foreach (['all' => 'Semua', 'shared' => 'Shared', 'private' => 'Private'] as $key => $label)
                    <button
                        type="button"
                        @click="filter = @js($key)"
                        :class="filter === @js($key)
                            ? 'bg-[#1B3800] text-white border-[#1B3800]'
                            : 'bg-white text-[#1B3800] border-slate-200 hover:border-[#94DD22]'"
                        class="px-4 py-2 sm:py-1.5 rounded-full text-xs font-semibold border text-center transition-all cursor-pointer"
                    >
                        {{ $label }}
                    </button>
                @endforeach
            </div>
        </div>

        {{-- ================= GRID 4 KARTU RUANGAN ================= --}}
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            @foreach ($spaces as $space)
                <article
                    x-show="filter === 'all' || filter === @js($space->category)"
                    x-transition.opacity.duration.200ms
                    class="rounded-3xl border border-slate-200 bg-white overflow-hidden shadow-xs hover:border-[#94DD22] hover:shadow-md transition-all duration-300 flex flex-col justify-between"
                >
                    <div>
                        {{-- Gambar Ruangan --}}
                        <div class="aspect-[16/9] bg-slate-100 overflow-hidden">
                            <img
                                src="{{ $space->image }}"
                                alt="{{ $space->name }}"
                                class="w-full h-full object-cover hover:scale-105 transition-transform duration-500"
                            >
                        </div>

                        {{-- Konten Detail Kartu --}}
                        <div class="p-5 sm:p-6">
                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <p class="font-body text-[11px] font-medium text-slate-500">
                                        {{ $space->type_label }} &middot; {{ $space->capacity_label }}
                                    </p>
                                    <h2 class="mt-0.5 font-sans text-lg sm:text-xl font-extrabold text-[#1B3800]">
                                        {{ $space->name }}
                                    </h2>
                                </div>

                                <div class="text-right shrink-0">
                                    <p class="font-sans text-lg sm:text-xl font-extrabold text-[#1B3800]">
                                        Rp{{ number_format((int) $space->price, 0, ',', '.') }}
                                    </p>
                                    <span class="block font-body text-[11px] text-slate-500">
                                        per jam
                                    </span>
                                </div>
                            </div>

                            <p class="mt-3 font-body text-xs sm:text-[13px] text-slate-600 leading-relaxed">
                                {{ $space->description }}
                            </p>

                            <div class="mt-3.5 space-y-1.5 font-body text-xs text-slate-700">
                                <p>
                                    <span class="font-bold text-[#1B3800]">Fasilitas:</span>
                                    {{ implode(' · ', $space->facilities) }}
                                </p>
                                <p class="leading-relaxed">
                                    <span class="font-bold text-[#1B3800]">Bonus Ruangan (Gratis Rp0):</span>
                                    {{ $space->bonus }}
                                </p>
                            </div>
                        </div>
                    </div>

                    {{-- Tombol Pesan ke Detail Ruangan --}}
                    <div class="px-5 sm:px-6 pb-5 sm:pb-6">
                        @if ($bookingEnabled)
                            <a
                                href="{{ route('customer.spaces.detail', $space->id) }}"
                                wire:navigate
                                class="w-full py-2.5 px-5 rounded-full bg-[#94DD22] hover:bg-[#83CA10] text-[#1B3800] font-sans font-bold text-xs sm:text-sm inline-flex items-center justify-center gap-2 transition-all active:scale-95"
                            >
                                <span>{{ $space->button_label }}</span>
                                <iconify-icon icon="lucide:arrow-right" width="16" height="16" class="shrink-0"></iconify-icon>
                            </a>
                        @else
                            <button
                                type="button"
                                disabled
                                aria-disabled="true"
                                class="w-full py-2.5 px-5 rounded-full bg-slate-100 border border-slate-200 text-slate-500 font-sans font-bold text-xs sm:text-sm inline-flex items-center justify-center gap-2 cursor-not-allowed"
                            >
                                <iconify-icon icon="lucide:lock" width="15" height="15" class="shrink-0"></iconify-icon>
                                <span>Pemesanan Belum Aktif</span>
                            </button>
                        @endif
                    </div>
                </article>
            @endforeach
        </div>

    </div>
@endsection
