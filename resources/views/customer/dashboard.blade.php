@extends('layouts.customer')

@section('title', 'Beranda Pelanggan — Pangrango Space')

@php
    // =========================================================================
    // DATA FALLBACK DUMMY (Nantinya otomatis tertimpa oleh Controller Backend)
    // =========================================================================
    $customer = $customer ?? (object) [
        'name' => auth()->user()->name ?? 'Dina Aulia',
        'membership' => 'Member Dedicated · Bogor',
    ];

    $firstName = explode(' ', trim($customer->name))[0];

    $stats = $stats ?? [
        'waiting_count'   => 1,
        'waiting_code'    => 'PGW-2058',
        'completed_count' => 12,
        'canceled_count'  => 1,
        'reward_points'   => 320,
        'reward_value'    => 32000,
    ];

    $bookings = $bookings ?? [
        (object) [
            'code'     => 'PGW-2056',
            'room'     => 'Dedicated Desk — Corner #3',
            'addon'    => 'Termasuk loker & monitor',
            'schedule' => 'Hari ini, 10:00-18:00',
            'status'   => 'Sedang Aktif',
            'badge'    => 'active', // active | done | canceled
        ],
        (object) [
            'code'     => 'PGW-2041',
            'room'     => 'Private Room — Saga (4 orang)',
            'addon'    => 'Add-on: 4x Coffee Break',
            'schedule' => '27 Nov, 14:00-16:00',
            'status'   => 'Selesai',
            'badge'    => 'done',
        ],
        (object) [
            'code'     => 'PGW-2034',
            'room'     => 'Hot Desk — Loft #2',
            'addon'    => 'Tanpa add-on F&B',
            'schedule' => '24 Nov, 09:00-13:00',
            'status'   => 'Dibatalkan',
            'badge'    => 'canceled',
        ],
    ];

    $todayFormatted = \Carbon\Carbon::now()->locale('id')->translatedFormat('l, j F Y');
@endphp

@section('content')
    {{-- ================= HEADER SAPAAN & AKSI ================= --}}
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 animate-fade-up">
        <div>
            <h1 class="font-sans text-2xl sm:text-3xl font-extrabold text-[#1B3800] tracking-tight">
                Selamat Datang, {{ $firstName }}!
            </h1>
            <p class="mt-1 font-body text-xs text-slate-500">
                {{ $todayFormatted }} &bull; Pangrango Space Coworking &amp; Coffee House
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-3">
            <button
                id="btn-open-qr"
                type="button"
                class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl border border-slate-300 bg-white hover:border-[#94DD22] text-[#1B3800] font-sans font-semibold text-xs transition-all hover:scale-105 active:scale-95 cursor-pointer"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <rect width="5" height="5" x="3" y="3" rx="1"/><rect width="5" height="5" x="16" y="3" rx="1"/>
                    <rect width="5" height="5" x="3" y="16" rx="1"/><path d="M21 16h-3a2 2 0 0 0-2 2v3m5-5v5m-5-5h5M12 7v3m0 4h.01M12 3h.01M7 12h3"/>
                </svg>
                <span>QR Check-in</span>
            </button>

            <a
                href="{{ Route::has('coworking') ? route('coworking') : url('/coworking') }}"
                class="inline-flex items-center gap-1.5 px-5 py-2.5 rounded-xl bg-[#94DD22] hover:bg-[#83CA10] text-[#1B3800] font-sans font-bold text-xs shadow-xs transition-all hover:scale-105 active:scale-95"
            >
                <span>+ Booking Ruang Baru</span>
            </a>
        </div>
    </div>

    {{-- ================= 4 KARTU STATISTIK ================= --}}
    <div class="mt-6 grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 animate-fade-up">
        {{-- 1. Booking Menunggu --}}
        <div class="rounded-2xl border border-slate-200 bg-white p-4 sm:p-5 hover:border-[#94DD22] hover:shadow-md transition-all">
            <div class="flex items-center justify-between gap-2">
                <span class="font-body text-xs font-medium text-slate-600">Booking Menunggu</span>
                <span class="w-6 h-6 rounded-full bg-amber-50 text-amber-600 flex items-center justify-center">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <circle cx="12" cy="12" r="9"/>
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 7v5l3 2"/>
                    </svg>
                </span>
            </div>
            <div class="mt-4 flex items-end justify-between gap-2">
                <span class="stat-counter font-sans text-2xl font-extrabold text-[#1B3800]" data-target="{{ $stats['waiting_count'] }}">
                    {{ $stats['waiting_count'] }}
                </span>
                @if (!empty($stats['waiting_code']))
                    <span class="px-2.5 py-0.5 rounded-lg bg-orange-50 border border-orange-200 text-orange-700 font-sans text-[11px] font-bold">
                        {{ $stats['waiting_code'] }}
                    </span>
                @endif
            </div>
        </div>

        {{-- 2. Booking Selesai --}}
        <div class="rounded-2xl border border-slate-200 bg-white p-4 sm:p-5 hover:border-[#94DD22] hover:shadow-md transition-all">
            <div class="flex items-center justify-between gap-2">
                <span class="font-body text-xs font-medium text-slate-600">Booking Selesai</span>
                <span class="w-6 h-6 rounded-full bg-lime-50 text-[#5b8e09] flex items-center justify-center">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <circle cx="12" cy="12" r="9"/>
                        <path stroke-linecap="round" stroke-linejoin="round" d="m9 12 2 2 4-4"/>
                    </svg>
                </span>
            </div>
            <div class="mt-4 flex items-baseline justify-between gap-2">
                <span class="stat-counter font-sans text-2xl font-extrabold text-[#1B3800]" data-target="{{ $stats['completed_count'] }}">
                    {{ $stats['completed_count'] }}
                </span>
                <span class="font-body text-[11px] text-slate-500">Kunjungan tercatat</span>
            </div>
        </div>

        {{-- 3. Booking Dibatalkan --}}
        <div class="rounded-2xl border border-slate-200 bg-white p-4 sm:p-5 hover:border-[#94DD22] hover:shadow-md transition-all">
            <div class="flex items-center justify-between gap-2">
                <span class="font-body text-xs font-medium text-slate-600">Booking Dibatalkan</span>
                <span class="w-6 h-6 rounded-full bg-red-50 text-red-500 flex items-center justify-center">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <circle cx="12" cy="12" r="9"/>
                        <path stroke-linecap="round" stroke-linejoin="round" d="m15 9-6 6m0-6 6 6"/>
                    </svg>
                </span>
            </div>
            <div class="mt-4 flex items-baseline justify-between gap-2">
                <span class="stat-counter font-sans text-2xl font-extrabold text-[#1B3800]" data-target="{{ $stats['canceled_count'] }}">
                    {{ $stats['canceled_count'] }}
                </span>
                <span class="font-body text-[11px] text-slate-500">Refund diproses</span>
            </div>
        </div>

        {{-- 4. Saldo Reward Poin --}}
        <div class="rounded-2xl border border-slate-200 bg-white p-4 sm:p-5 hover:border-[#94DD22] hover:shadow-md transition-all">
            <div class="flex items-center justify-between gap-2">
                <span class="font-body text-xs font-medium text-slate-600">Saldo Reward Poin</span>
                <span class="w-6 h-6 rounded-full bg-lime-50 text-[#5b8e09] flex items-center justify-center">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <circle cx="12" cy="12" r="9"/>
                        <polygon points="12 7 13.3 10.2 16.5 10.6 14 12.8 14.7 16 12 14.3 9.3 16 10 12.8 7.5 10.6 10.7 10.2 12 7"/>
                    </svg>
                </span>
            </div>
            <div class="mt-4 flex items-baseline justify-between gap-2">
                <span class="font-sans text-xl sm:text-2xl font-extrabold text-[#1B3800]">
                    <span class="stat-counter" data-target="{{ $stats['reward_points'] }}">{{ $stats['reward_points'] }}</span> Poin
                </span>
                <span class="font-body text-[11px] text-slate-500">
                    Senilai Rp{{ number_format((int) $stats['reward_value'], 0, ',', '.') }}
                </span>
            </div>
        </div>
    </div>

    {{-- ================= KONTEN BAWAH: TABEL RIWAYAT & CTA MENU ================= --}}
    <div id="riwayat-pesanan" class="mt-8 grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

        {{-- Kiri: Tabel Booking & Riwayat Kunjungan --}}
        <div class="lg:col-span-8 animate-fade-up">
            <div class="flex items-baseline justify-between gap-4">
                <h2 class="font-sans text-lg sm:text-xl font-extrabold text-[#1B3800]">
                    Booking &amp; Riwayat Kunjungan
                </h2>
                <span class="font-body text-xs text-slate-500">
                    {{ count($bookings) }} transaksi terakhir
                </span>
            </div>

            <div class="mt-3 rounded-2xl border border-slate-200 bg-white overflow-x-auto shadow-2xs">
                <table class="w-full text-left border-collapse min-w-[540px]">
                    <thead>
                        <tr class="bg-[#F6F8F1] border-b border-slate-200 font-body text-[11px] font-semibold text-slate-600">
                            <th class="py-3.5 px-4">Kode</th>
                            <th class="py-3.5 px-4">Ruang &amp; Add-on</th>
                            <th class="py-3.5 px-4">Jadwal</th>
                            <th class="py-3.5 px-4 text-center">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 font-body text-xs">
                        @foreach ($bookings as $booking)
                            @php
                                $badgeClass = match ($booking->badge) {
                                    'active'   => 'bg-[#94DD22] text-[#1B3800] font-bold',
                                    'done'     => 'bg-lime-100 text-[#1B3800] font-semibold',
                                    default    => 'bg-slate-100 text-slate-500 font-semibold',
                                };
                            @endphp
                            <tr class="hover:bg-lime-50/40 transition-colors">
                                <td class="py-4 px-4 font-semibold text-slate-700 whitespace-nowrap">
                                    {{ $booking->code }}
                                </td>
                                <td class="py-4 px-4">
                                    <p class="font-sans font-bold text-[#1B3800]">
                                        {{ $booking->room }}
                                    </p>
                                    <p class="mt-0.5 text-[11px] text-slate-500">
                                        {{ $booking->addon }}
                                    </p>
                                </td>
                                <td class="py-4 px-4 text-[#333333] whitespace-nowrap">
                                    {{ $booking->schedule }}
                                </td>
                                <td class="py-4 px-4 text-center whitespace-nowrap">
                                    <span class="inline-block px-3.5 py-1 rounded-full text-[11px] {{ $badgeClass }}">
                                        {{ $booking->status }}
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Kanan: Kartu CTA Pesan Kopi & Camilan --}}
        <div class="lg:col-span-4 animate-fade-up">
            <div class="rounded-3xl bg-[#1B3800] p-6 sm:p-7 text-white shadow-lg">
                <div class="w-11 h-11 rounded-2xl bg-[#94DD22] text-[#1B3800] flex items-center justify-center">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 2v7c0 1.1.9 2 2 2h4a2 2 0 0 0 2-2V2M7 2v20M21 15V2a5 5 0 0 0-5 5v6c0 1.1.9 2 2 2h3Zm0 0v7"/>
                    </svg>
                </div>

                <h3 class="mt-5 font-sans text-xl font-extrabold text-white">
                    Pesan Kopi &amp; Camilan?
                </h3>

                <p class="mt-2.5 font-body text-xs text-slate-200/90 leading-[1.6]">
                    Pesan kopi spesialti, minuman non-kopi, pastry hangat, hingga makanan berat langsung dari katalog menu dan pantau pengantarannya ke meja Anda.
                </p>

                <a
                    href="{{ route('menu') }}"
                    class="mt-6 w-full py-3 px-5 rounded-full bg-[#94DD22] hover:bg-[#83CA10] text-[#1B3800] font-sans font-bold text-xs sm:text-sm flex items-center justify-center gap-2 shadow-md transition-all hover:scale-[1.02] active:scale-95"
                >
                    <span>Pesan Menu Sekarang</span>
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-7-7 7 7-7 7"/>
                    </svg>
                </a>

                <p class="mt-3 text-center font-body text-[10px] text-slate-300">
                    Setiap transaksi menu juga menambah Reward Poin
                </p>
            </div>
        </div>

    </div>

    {{-- ================= MODAL QR CHECK-IN ================= --}}
    <div id="qr-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/55 backdrop-blur-xs p-4">
        <div id="qr-modal-box" class="bg-white rounded-3xl max-w-sm w-full p-6 text-center shadow-2xl transform scale-95 opacity-0 transition-all duration-200">
            <div class="flex items-center justify-between">
                <span class="px-3 py-1 rounded-full bg-[#94DD22]/30 text-[#1B3800] text-[11px] font-bold">
                    QR Check-in Aktif
                </span>
                <button
                    id="btn-close-qr"
                    type="button"
                    aria-label="Tutup QR"
                    class="w-8 h-8 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-700 flex items-center justify-center cursor-pointer"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            {{-- Ilustrasi QR Code SVG --}}
            <div class="mt-5 mx-auto w-44 h-44 rounded-2xl border-2 border-[#C3E69A] bg-white p-4 flex items-center justify-center">
                <svg class="w-full h-full text-[#1B3800]" viewBox="0 0 24 24" fill="currentColor">
                    <path d="M3 3h7v7H3V3zm2 2v3h3V5H5zm9-2h7v7h-7V3zm2 2v3h3V5h-3zM3 14h7v7H3v-7zm2 2v3h3v-3H5zm9-2h2v2h-2v-2zm3 0h4v2h-4v-2zm-3 3h4v2h-4v-2zm5 0h2v4h-2v-4zm-5 3h2v1h-2v-1zm3 0h2v1h-2v-1zM11 3h2v4h-2V3zm0 6h2v2h-2V9zm-8 2h4v2H3v-2zm6 0h2v2H9v-2z"/>
                </svg>
            </div>

            <p class="mt-4 font-sans text-lg font-extrabold text-[#1B3800]">
                {{ $bookings[0]->code ?? 'PGW-2056' }}
            </p>
            <p class="mt-1 font-body text-xs text-slate-500">
                Tunjukkan kode QR ini ke kasir Pangrango Space saat tiba untuk check-in ruangan.
            </p>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        // 1. Animasi Counter Angka Statistik
        document.querySelectorAll('.stat-counter').forEach((el) => {
            const target = parseInt(el.dataset.target || '0', 10);
            const duration = 700;
            const start = performance.now();

            const tick = (now) => {
                const progress = Math.min((now - start) / duration, 1);
                const eased = 1 - Math.pow(1 - progress, 3);
                el.textContent = Math.floor(target * eased);
                if (progress < 1) {
                    requestAnimationFrame(tick);
                } else {
                    el.textContent = target;
                }
            };
            requestAnimationFrame(tick);
        });

        // 2. Modal QR Check-in Interaktif
        const qrModal = document.getElementById('qr-modal');
        const qrBox = document.getElementById('qr-modal-box');
        const openQrBtn = document.getElementById('btn-open-qr');
        const closeQrBtn = document.getElementById('btn-close-qr');

        const openQrModal = () => {
            if (!qrModal || !qrBox) return;
            qrModal.classList.remove('hidden');
            qrModal.classList.add('flex');
            requestAnimationFrame(() => {
                qrBox.classList.remove('scale-95', 'opacity-0');
                qrBox.classList.add('scale-100', 'opacity-100');
            });
        };

        const closeQrModal = () => {
            if (!qrModal || !qrBox) return;
            qrBox.classList.add('scale-95', 'opacity-0');
            qrBox.classList.remove('scale-100', 'opacity-100');
            setTimeout(() => {
                qrModal.classList.add('hidden');
                qrModal.classList.remove('flex');
            }, 200);
        };

        openQrBtn?.addEventListener('click', openQrModal);
        closeQrBtn?.addEventListener('click', closeQrModal);
        qrModal?.addEventListener('click', (e) => {
            if (e.target === qrModal) closeQrModal();
        });
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') closeQrModal();
        });
    });
</script>
@endpush