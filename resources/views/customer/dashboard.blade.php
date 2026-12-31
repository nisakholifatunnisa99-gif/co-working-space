@extends(app(\App\Services\RolePermissionService::class)->layoutForUser(auth()->user(), 'layouts.customer'))

@section('title', 'Beranda Pelanggan — Pangrango Space')

@php
    $customer = $customer ?? (object) [
        'name' => auth()->user()->nama ?? auth()->user()->name ?? 'Pelanggan',
        'membership' => 'Member Dedicated · Bogor',
    ];

    $firstName = explode(' ', trim($customer->name))[0];

    $stats = $stats ?? [
        'waiting_count'   => 0,
        'waiting_code'    => null,
        'completed_count' => 0,
        'canceled_count'  => 0,
        'reward_points'   => 0,
        'reward_value'    => 0,
    ];

    $bookings = $bookings ?? [];

    $todayFormatted = \Carbon\Carbon::now()->locale('id')->translatedFormat('l, j F Y');
    $permService = app(\App\Services\RolePermissionService::class);
    $customerRole = (string) (auth()->user()?->peran ?? \App\Models\Pengguna::PERAN_PELANGGAN);
    $canOrderMenu = $permService->hasPermission($customerRole, 'pesan_menu_pelanggan', 'R');
    $canOrderSpace = $permService->hasPermission($customerRole, 'pesan_ruangan_pelanggan', 'R');
    $canSelfHistory = $permService->hasPermission($customerRole, 'riwayat_pesanan_pribadi', 'R');
@endphp

@section('content')
    <div x-data="{ qrOpen: false }" @keydown.escape.window="qrOpen = false">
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

        <div class="grid grid-cols-1 min-[360px]:grid-cols-2 sm:flex items-center gap-2.5 w-full sm:w-auto">
            <a
                href="{{ route('home') }}"
                class="inline-flex items-center justify-center gap-1.5 px-3.5 sm:px-4 py-2.5 rounded-xl bg-white border border-[#C3E69A] hover:bg-[#F4F6EE] hover:border-[#94DD22] text-[#1B3800] font-sans font-bold text-xs shadow-2xs transition-all active:scale-95"
            >
                <iconify-icon icon="lucide:globe" width="14" height="14" class="shrink-0"></iconify-icon>
                <span>Jelajahi Website</span>
            </a>

            @if ($canOrderSpace)
                <a
                    href="{{ route('customer.spaces') }}"
                    class="inline-flex items-center justify-center gap-1.5 px-3.5 sm:px-5 py-2.5 rounded-xl bg-[#94DD22] hover:bg-[#83CA10] text-[#1B3800] font-sans font-bold text-xs shadow-xs transition-all hover:scale-105 active:scale-95 text-center"
                >
                    <span>+ Booking Ruang Baru</span>
                </a>
            @endif
        </div>
    </div>

    {{-- ================= 4 KARTU STATISTIK ================= --}}
    <div class="mt-6 grid grid-cols-2 xl:grid-cols-4 gap-3 sm:gap-4 animate-fade-up">
        {{-- 1. Booking Menunggu --}}
        <div class="rounded-2xl border border-slate-200 bg-white p-4 sm:p-5 hover:border-[#94DD22] hover:shadow-md transition-all">
            <div class="flex items-center justify-between gap-2">
                <span class="font-body text-xs font-medium text-slate-600">Booking Menunggu</span>
                <span class="w-6 h-6 rounded-full bg-amber-50 text-amber-600 flex items-center justify-center">
                    <iconify-icon icon="lucide:clock" width="14" height="14"></iconify-icon>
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
                    <iconify-icon icon="lucide:check-circle-2" width="14" height="14"></iconify-icon>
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
                    <iconify-icon icon="lucide:x-circle" width="14" height="14"></iconify-icon>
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
        <a
            href="{{ route('customer.points') }}"
            wire:navigate
            class="block rounded-2xl border border-slate-200 bg-white p-4 sm:p-5 hover:border-[#94DD22] hover:shadow-md transition-all group"
        >
            <div class="flex items-center justify-between gap-2">
                <span class="font-body text-xs font-medium text-slate-600">Saldo Reward Poin</span>
                <span class="w-6 h-6 rounded-full bg-lime-50 text-[#5b8e09] flex items-center justify-center group-hover:bg-[#94DD22] group-hover:text-[#1B3800] transition-colors">
                    <iconify-icon icon="lucide:award" width="14" height="14"></iconify-icon>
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
            <p class="mt-2 font-sans text-[11px] font-bold text-[#5b8e09] group-hover:text-[#1B3800] transition-colors">
                Lihat Riwayat Poin &rarr;
            </p>
        </a>
    </div>

    {{-- ================= KONTEN BAWAH: TABEL RIWAYAT & CTA MENU ================= --}}
    <div id="riwayat-pesanan" class="mt-8 grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

        {{-- Kiri: Tabel Booking & Riwayat Kunjungan --}}
        <div x-data="{ viewMode: 'table' }" class="{{ $canOrderMenu ? 'lg:col-span-8' : 'lg:col-span-12' }} animate-fade-up">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="font-sans text-lg sm:text-xl font-extrabold text-[#1B3800]">
                        Booking &amp; Riwayat Kunjungan
                    </h2>
                    <span class="font-body text-xs text-slate-500">
                        {{ count($bookings) }} transaksi terakhir
                    </span>
                </div>
                <div class="flex items-center gap-2.5 ml-auto">
                    @include('partials.view-mode-toggle', ['model' => 'viewMode', 'label' => 'Tampilan riwayat kunjungan'])
                    @if ($canSelfHistory)
                        <a
                            href="{{ route('customer.orders') }}"
                            wire:navigate
                            class="font-sans text-xs font-bold text-[#1B3800] hover:text-[#5b8e09] shrink-0 transition-colors"
                        >
                            Lihat Semua Riwayat &rarr;
                        </a>
                    @endif
                </div>
            </div>

            <div x-show="viewMode === 'table'" class="mt-3 rounded-2xl border border-slate-200 bg-white overflow-x-auto shadow-2xs">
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
                        @forelse ($bookings as $booking)
                            @php
                                $badgeClass = match ($booking->status_key ?? '') {
                                    'menunggu_pembayaran' => 'bg-amber-100 text-amber-800 font-bold',
                                    'disiapkan' => 'bg-orange-100 text-orange-700 font-bold',
                                    'booked' => 'bg-[#94DD22]/40 text-[#1B3800] font-bold',
                                    'check_in' => 'bg-emerald-100 text-emerald-800 font-bold',
                                    'check_out', 'telah_disajikan' => 'bg-[#D7F59E] text-[#1B3800] font-semibold',
                                    'no_show', 'dibatalkan' => 'bg-red-100 text-red-700 font-semibold',
                                    default => 'bg-slate-200/80 text-slate-600 font-semibold',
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
                        @empty
                            <tr>
                                <td colspan="4" class="py-8 px-4 text-center text-slate-500">
                                    Belum ada transaksi. Mulai pesan ruangan atau menu dari sidebar!
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Mode Kartu Grid --}}
            <div x-cloak x-show="viewMode === 'grid'" class="mt-3 grid grid-cols-1 sm:grid-cols-2 gap-3">
                @forelse ($bookings as $booking)
                    @php
                        $badgeClass = match ($booking->status_key ?? '') {
                            'menunggu_pembayaran' => 'bg-amber-100 text-amber-800 font-bold',
                            'disiapkan' => 'bg-orange-100 text-orange-700 font-bold',
                            'booked' => 'bg-[#94DD22]/40 text-[#1B3800] font-bold',
                            'check_in' => 'bg-emerald-100 text-emerald-800 font-bold',
                            'check_out', 'telah_disajikan' => 'bg-[#D7F59E] text-[#1B3800] font-semibold',
                            'no_show', 'dibatalkan' => 'bg-red-100 text-red-700 font-semibold',
                            default => 'bg-slate-200/80 text-slate-600 font-semibold',
                        };
                    @endphp
                    <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-2xs space-y-2.5 hover:border-[#C3E69A] transition-colors">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-mono text-xs font-bold text-[#1B3800] bg-[#F4F6EE] px-2.5 py-0.5 rounded-lg border border-[#C3E69A]/70">{{ $booking->code }}</span>
                            <span class="inline-block px-3 py-0.5 rounded-full text-[11px] {{ $badgeClass }}">{{ $booking->status }}</span>
                        </div>
                        <div>
                            <p class="font-sans text-sm font-extrabold text-[#1B3800]">{{ $booking->room }}</p>
                            <p class="mt-0.5 font-body text-[11px] text-slate-500">{{ $booking->addon }}</p>
                        </div>
                        <p class="pt-2 border-t border-slate-100 font-body text-[11px] text-slate-600 flex items-center gap-1.5">
                            <iconify-icon icon="lucide:calendar" width="13" height="13" class="text-[#5b8e09] shrink-0"></iconify-icon>
                            <span>{{ $booking->schedule }}</span>
                        </p>
                    </div>
                @empty
                    <div class="sm:col-span-2 rounded-2xl border border-dashed border-slate-200 bg-white py-8 px-4 text-center text-xs text-slate-500">
                        Belum ada transaksi. Mulai pesan ruangan atau menu dari sidebar!
                    </div>
                @endforelse
            </div>
        </div>

        {{-- Kanan: Kartu CTA Pesan Kopi & Camilan --}}
        @if ($canOrderMenu)
            <div class="lg:col-span-4 animate-fade-up">
                <div class="rounded-3xl bg-[#1B3800] p-6 sm:p-7 text-white shadow-lg">
                    <div class="w-11 h-11 rounded-2xl bg-[#94DD22] text-[#1B3800] flex items-center justify-center">
                        <iconify-icon icon="lucide:utensils" width="20" height="20"></iconify-icon>
                    </div>

                    <h3 class="mt-5 font-sans text-xl font-extrabold text-white">
                        Pesan Kopi &amp; Camilan?
                    </h3>

                    <p class="mt-2.5 font-body text-xs text-slate-200/90 leading-[1.6]">
                        Pesan kopi spesialti, minuman non-kopi, pastry hangat, hingga makanan berat langsung dari katalog menu dan pantau pengantarannya ke meja Anda.
                    </p>

                    <a
                        href="{{ route('customer.menu') }}"
                        class="mt-6 w-full py-3 px-5 rounded-full bg-[#94DD22] hover:bg-[#83CA10] text-[#1B3800] font-sans font-bold text-xs sm:text-sm flex items-center justify-center gap-2 shadow-md transition-all hover:scale-[1.02] active:scale-95"
                    >
                        <span>Pesan Menu Sekarang</span>
                        <iconify-icon icon="lucide:arrow-right" width="16" height="16" class="shrink-0"></iconify-icon>
                    </a>

                    <p class="mt-3 text-center font-body text-[10px] text-slate-300">
                        Setiap transaksi menu juga menambah Reward Poin
                    </p>
                </div>
            </div>
        @endif

    </div>

    {{-- ================= MODAL QR CHECK-IN ================= --}}
    <template x-teleport="body">
        <div
            x-cloak
            x-show="qrOpen"
            x-transition.opacity
            @click.self="qrOpen = false"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/55 backdrop-blur-xs p-4"
        >
            <div
                x-show="qrOpen"
                x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="scale-95 opacity-0"
                x-transition:enter-end="scale-100 opacity-100"
                class="bg-white rounded-3xl max-w-sm w-full p-6 text-center shadow-2xl"
            >
                <div class="flex items-center justify-between">
                    <span class="px-3 py-1 rounded-full bg-[#94DD22]/30 text-[#1B3800] text-[11px] font-bold">
                        QR Check-in Aktif
                    </span>
                    <button
                        @click="qrOpen = false"
                        type="button"
                        aria-label="Tutup QR"
                        class="w-8 h-8 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-700 flex items-center justify-center cursor-pointer"
                    >
                        <iconify-icon icon="lucide:x" width="16" height="16"></iconify-icon>
                    </button>
                </div>

            </div>
        </div>
    </template>
    </div>
@endsection

@push('scripts')
<script>
    (function () {
        const animateStats = () => {
            document.querySelectorAll('.stat-counter').forEach((el) => {
                const target = parseInt(el.dataset.target || '0', 10);
                const start = performance.now();
                const tick = (now) => {
                    const progress = Math.min((now - start) / 700, 1);
                    el.textContent = Math.floor(target * (1 - Math.pow(1 - progress, 3)));
                    if (progress < 1) requestAnimationFrame(tick);
                    else el.textContent = target;
                };
                requestAnimationFrame(tick);
            });
        };
        document.addEventListener('DOMContentLoaded', animateStats);
        document.addEventListener('livewire:navigated', animateStats);
    })();
</script>
@endpush