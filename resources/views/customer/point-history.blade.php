@extends('layouts.customer')

@php
    $pointSummary = $pointSummary ?? (object) [
        'current_balance' => 0,
        'available_balance' => 0,
        'held_points' => 0,
        'point_debt' => 0,
        'balance_value' => 0,
        'available_value' => 0,
        'total_earned' => 0,
        'total_redeemed' => 0,
        'total_mutations' => 0,
    ];

    $pointRule = $pointRule ?? (object) [
        'versi' => 1,
        'nominal_per_poin' => 10000,
        'poin_diperoleh' => 1,
        'nilai_rupiah_per_poin' => 100,
        'minimal_tukar_poin' => 10,
        'maksimal_persen_potong' => 30,
    ];

    $activeHolds = $activeHolds ?? collect();
    $filters = $filters ?? ['type' => 'all', 'search' => ''];
    $hasActiveFilter = ($filters['type'] ?? 'all') !== 'all' || ($filters['search'] ?? '') !== '';
@endphp

@section('title', 'Riwayat Poin & Penukaran — Pangrango Space')

@section('content')
    <div class="space-y-6 animate-fade-up">

        {{-- ================= HEADER & BADGE SALDO AKTIF ================= --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-4 border-b border-slate-200/80">
            <div>
                <h1 class="font-sans text-2xl sm:text-3xl font-extrabold text-[#1B3800] tracking-tight">
                    Riwayat Poin &amp; Penukaran
                </h1>
                <p class="mt-1 font-body text-xs sm:text-sm text-slate-600">
                    Pantau saldo poin loyalitas, poin ditahan, serta riwayat perolehan &amp; penukaran poin Anda secara real-time.
                </p>
            </div>

            <span class="inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-full bg-[#94DD22] text-[#1B3800] font-sans text-xs font-extrabold shrink-0 shadow-2xs">
                <iconify-icon icon="lucide:award" width="15" height="15"></iconify-icon>
                <span>{{ number_format($pointSummary->current_balance) }} Poin Aktif &middot; Rp{{ number_format($pointSummary->balance_value, 0, ',', '.') }}</span>
            </span>
        </div>

        {{-- ================= 4 KARTU RINGKASAN POIN ================= --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs hover:border-[#94DD22] transition-colors">
                <div class="flex items-center justify-between gap-2">
                    <p class="font-body text-xs text-slate-500">Saldo Poin Saat Ini</p>
                    <span class="w-7 h-7 rounded-full bg-lime-50 text-[#5b8e09] flex items-center justify-center">
                        <iconify-icon icon="lucide:coins" width="14" height="14"></iconify-icon>
                    </span>
                </div>
                <p class="mt-2 font-sans text-2xl font-extrabold text-[#1B3800]">
                    {{ number_format($pointSummary->current_balance) }} Poin
                </p>
                <p class="mt-1 font-body text-[11px] text-slate-500">
                    Senilai Rp{{ number_format($pointSummary->balance_value, 0, ',', '.') }}
                    @if ($pointSummary->point_debt > 0)
                        &middot; <span class="text-red-600 font-semibold">Hutang: {{ number_format($pointSummary->point_debt) }} poin</span>
                    @endif
                </p>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs hover:border-[#94DD22] transition-colors">
                <div class="flex items-center justify-between gap-2">
                    <p class="font-body text-xs text-slate-500">Poin Siap Pakai</p>
                    <span class="w-7 h-7 rounded-full bg-emerald-50 text-emerald-700 flex items-center justify-center">
                        <iconify-icon icon="lucide:sparkles" width="14" height="14"></iconify-icon>
                    </span>
                </div>
                <p class="mt-2 font-sans text-2xl font-extrabold text-[#1B3800]">
                    {{ number_format($pointSummary->available_balance) }} Poin
                </p>
                <p class="mt-1 font-body text-[11px] text-slate-500">
                    @if ($pointSummary->held_points > 0)
                        <span class="text-amber-700 font-semibold">{{ number_format($pointSummary->held_points) }} poin sedang ditahan</span>
                    @else
                        Dapat ditukar Rp{{ number_format($pointSummary->available_value, 0, ',', '.') }}
                    @endif
                </p>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs hover:border-[#94DD22] transition-colors">
                <div class="flex items-center justify-between gap-2">
                    <p class="font-body text-xs text-slate-500">Total Poin Diperoleh</p>
                    <span class="w-7 h-7 rounded-full bg-emerald-50 text-emerald-700 flex items-center justify-center">
                        <iconify-icon icon="lucide:trending-up" width="14" height="14"></iconify-icon>
                    </span>
                </div>
                <p class="mt-2 font-sans text-2xl font-extrabold text-emerald-700">
                    +{{ number_format($pointSummary->total_earned) }} Poin
                </p>
                <p class="mt-1 font-body text-[11px] text-slate-500">
                    Dari transaksi ruangan, menu &amp; pengembalian
                </p>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs hover:border-[#94DD22] transition-colors">
                <div class="flex items-center justify-between gap-2">
                    <p class="font-body text-xs text-slate-500">Total Poin Ditukar / Keluar</p>
                    <span class="w-7 h-7 rounded-full bg-amber-50 text-amber-700 flex items-center justify-center">
                        <iconify-icon icon="lucide:ticket-percent" width="14" height="14"></iconify-icon>
                    </span>
                </div>
                <p class="mt-2 font-sans text-2xl font-extrabold text-[#1B3800]">
                    &minus;{{ number_format($pointSummary->total_redeemed) }} Poin
                </p>
                <p class="mt-1 font-body text-[11px] text-slate-500">
                    Total {{ number_format($pointSummary->total_mutations) }} catatan mutasi
                </p>
            </div>
        </div>

        {{-- ================= BANNER POIN SEDANG DITAHAN (HOLD 15 MENIT) ================= --}}
        @if ($activeHolds->isNotEmpty())
            <div class="rounded-2xl border border-amber-300 bg-amber-50/80 p-4 sm:p-5 space-y-3">
                <div class="flex items-center gap-2 text-amber-900">
                    <iconify-icon icon="lucide:clock" width="18" height="18" class="shrink-0"></iconify-icon>
                    <h2 class="font-sans text-sm font-extrabold">
                        Poin Sedang Ditahan Sementara ({{ number_format($pointSummary->held_points) }} Poin)
                    </h2>
                </div>
                <p class="font-body text-xs text-amber-800 leading-relaxed">
                    Poin di bawah ini sedang dikunci sementara untuk pesanan yang menunggu pembayaran. Poin akan dipotong permanen setelah pembayaran lunas, atau otomatis dilepas kembali jika pesanan dibatalkan / melewati batas 15 menit.
                </p>
                <div class="space-y-2">
                    @foreach ($activeHolds as $hold)
                        <div class="rounded-xl bg-white border border-amber-200 px-4 py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                            <div class="font-body text-xs">
                                <p class="font-sans font-bold text-[#1B3800]">
                                    {{ $hold->room }} &middot; <span class="font-mono">{{ $hold->code }}</span>
                                </p>
                                <p class="text-[11px] text-slate-500 mt-0.5">
                                    Ditahan: <strong class="text-amber-800">{{ number_format($hold->points) }} poin</strong> (potongan Rp{{ number_format($hold->discount_value, 0, ',', '.') }}) &middot; Batas hold: {{ $hold->expires_at }}
                                </p>
                            </div>
                            @if ($hold->pay_url)
                                <a
                                    href="{{ $hold->pay_url }}"
                                    class="inline-flex items-center justify-center gap-1 px-3.5 py-1.5 rounded-full bg-[#94DD22] hover:bg-[#83CA10] text-[#1B3800] font-sans text-xs font-bold shrink-0 transition-colors"
                                >
                                    <span>Lanjutkan Bayar</span>
                                    <span>&rarr;</span>
                                </a>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        {{-- ================= INFO ATURAN POIN AKTIF ================= --}}
        <div class="rounded-2xl border border-[#C3E69A] bg-[#F4F6EE] px-4 py-3.5 flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-start sm:items-center gap-2.5 text-xs font-body text-[#1B3800]">
                <span class="w-7 h-7 rounded-full bg-[#94DD22]/40 text-[#1B3800] flex items-center justify-center shrink-0">
                    <iconify-icon icon="lucide:info" width="15" height="15"></iconify-icon>
                </span>
                <p class="leading-relaxed">
                    <strong>Aturan Poin v{{ $pointRule->versi }}:</strong>
                    Dapatkan <strong>+{{ $pointRule->poin_diperoleh }} Poin</strong> setiap belanja <strong>Rp{{ number_format($pointRule->nominal_per_poin, 0, ',', '.') }}</strong> &bull;
                    <strong>1 Poin = Rp{{ number_format($pointRule->nilai_rupiah_per_poin, 0, ',', '.') }}</strong> &bull;
                    Minimal tukar <strong>{{ number_format($pointRule->minimal_tukar_poin) }} Poin</strong> (maks. potongan <strong>{{ $pointRule->maksimal_persen_potong }}%</strong> dari subtotal).
                </p>
            </div>
            <a
                href="{{ route('customer.spaces') }}"
                wire:navigate
                class="inline-flex items-center gap-1 text-xs font-sans font-bold text-[#1B3800] hover:text-[#5b8e09] shrink-0"
            >
                <span>Gunakan Poin di Booking</span>
                <span>&rarr;</span>
            </a>
        </div>

        {{-- ================= FILTER & PENCARIAN MUTASI ================= --}}
        <form
            action="{{ route('customer.points') }}"
            method="GET"
            class="rounded-2xl border border-slate-200 bg-white p-3 flex flex-wrap lg:flex-nowrap items-center gap-2.5"
        >
            <div class="relative flex-1 min-w-[210px]">
                <span class="absolute inset-y-0 left-3.5 flex items-center text-slate-400 pointer-events-none">
                    <iconify-icon icon="lucide:search" width="16" height="16"></iconify-icon>
                </span>
                <input
                    name="search"
                    type="search"
                    value="{{ $filters['search'] ?? '' }}"
                    placeholder="Cari kode transaksi, invoice, ruangan, atau keterangan..."
                    class="w-full pl-9 pr-3 py-2 rounded-xl border border-slate-200 font-body text-xs text-[#333333] focus:outline-none focus:border-[#94DD22]"
                >
            </div>

            <select
                name="type"
                class="px-3.5 py-2 rounded-xl border border-slate-200 bg-white font-body text-xs text-[#1B3800] font-medium focus:outline-none focus:border-[#94DD22] cursor-pointer"
            >
                <option value="all" @selected(($filters['type'] ?? 'all') === 'all')>Semua Tipe Mutasi</option>
                <option value="dapat" @selected(($filters['type'] ?? '') === 'dapat')>Perolehan</option>
                <option value="tukar" @selected(($filters['type'] ?? '') === 'tukar')>Penukaran</option>
                <option value="kembalikan_refund" @selected(($filters['type'] ?? '') === 'kembalikan_refund')>Pengembalian Refund</option>
                <option value="tarik_refund" @selected(($filters['type'] ?? '') === 'tarik_refund')>Penarikan Refund</option>
                <option value="penyesuaian" @selected(($filters['type'] ?? '') === 'penyesuaian')>Penyesuaian</option>
            </select>

            <button
                type="submit"
                class="px-4 py-2 rounded-xl bg-[#1B3800] hover:bg-[#274f02] text-white font-sans text-xs font-bold transition-colors cursor-pointer"
            >
                Filter
            </button>

            @if ($hasActiveFilter)
                <a
                    href="{{ route('customer.points') }}"
                    wire:navigate
                    class="px-3.5 py-2 rounded-xl border border-slate-200 bg-slate-50 hover:bg-slate-100 text-slate-600 font-sans text-xs font-bold transition-colors"
                >
                    Reset
                </a>
            @endif
        </form>

        {{-- ================= TABEL RIWAYAT POIN ================= --}}
        <div class="rounded-2xl border border-slate-200 bg-white overflow-hidden shadow-xs">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-[#F4F6EE] text-[#1B3800] font-sans text-xs font-bold">
                            <th class="py-3.5 px-5">Tanggal</th>
                            <th class="py-3.5 px-5">Aktivitas &amp; Referensi</th>
                            <th class="py-3.5 px-5">Tipe</th>
                            <th class="py-3.5 px-5 text-right">Perubahan Poin</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 font-body text-xs">
                        @forelse ($pointLogs as $log)
                            @php
                                $isEarned = $log->points >= 0;
                                $badgeClass = match ($log->type_raw ?? '') {
                                    'dapat' => 'bg-[#94DD22]/30 text-[#1B3800]',
                                    'kembalikan_refund' => 'bg-emerald-100 text-emerald-800',
                                    'tukar' => 'bg-amber-100 text-amber-800',
                                    'tarik_refund' => 'bg-red-100 text-red-700',
                                    default => 'bg-slate-100 text-slate-700',
                                };
                            @endphp
                            <tr class="hover:bg-slate-50/70 transition-colors">
                                <td class="py-4 px-5 text-slate-600 whitespace-nowrap font-mono text-[11px]">
                                    {{ $log->date }}
                                </td>
                                <td class="py-4 px-5">
                                    <p class="font-sans font-bold text-[#1B3800] text-xs sm:text-[13px]">
                                        {{ $log->title }}
                                    </p>
                                    <p class="text-[11px] text-slate-500 mt-0.5">
                                        {{ $log->reference }}
                                    </p>
                                </td>
                                <td class="py-4 px-5 whitespace-nowrap">
                                    <span class="inline-block px-3 py-1 rounded-full text-[11px] font-bold {{ $badgeClass }}">
                                        {{ $log->type }}
                                    </span>
                                </td>
                                <td class="py-4 px-5 text-right whitespace-nowrap font-mono font-bold {{ $isEarned ? 'text-emerald-700' : 'text-red-600' }}">
                                    {{ $isEarned ? '+' . number_format($log->points) : number_format($log->points) }} Poin
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="py-10 px-5 text-center text-slate-500">
                                    @if ($hasActiveFilter)
                                        Tidak ada mutasi poin yang cocok dengan filter pencarian Anda.
                                    @else
                                        Belum ada catatan mutasi poin. Poin akan otomatis tercatat saat Anda memperoleh atau menukarkan poin dari transaksi menu maupun booking ruangan.
                                    @endif
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($pointLogs instanceof \Illuminate\Pagination\LengthAwarePaginator && $pointLogs->hasPages())
                <div class="px-5 py-3.5 border-t border-slate-200 bg-[#F9FAF6] flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs font-body text-slate-600">
                    <p>
                        Menampilkan <strong>{{ $pointLogs->firstItem() }}&ndash;{{ $pointLogs->lastItem() }}</strong> dari <strong>{{ $pointLogs->total() }}</strong> mutasi poin
                    </p>
                    <div class="flex items-center gap-2">
                        @if ($pointLogs->onFirstPage())
                            <span class="px-3 py-1.5 rounded-lg border border-slate-200 text-slate-400 cursor-not-allowed">Sebelumnya</span>
                        @else
                            <a href="{{ $pointLogs->previousPageUrl() }}" wire:navigate class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-[#F4F6EE] text-[#1B3800] font-semibold">Sebelumnya</a>
                        @endif

                        <span class="px-2.5 py-1 text-[11px] font-mono text-slate-600">
                            Hal {{ $pointLogs->currentPage() }} / {{ $pointLogs->lastPage() }}
                        </span>

                        @if ($pointLogs->hasMorePages())
                            <a href="{{ $pointLogs->nextPageUrl() }}" wire:navigate class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-[#F4F6EE] text-[#1B3800] font-semibold">Berikutnya</a>
                        @else
                            <span class="px-3 py-1.5 rounded-lg border border-slate-200 text-slate-400 cursor-not-allowed">Berikutnya</span>
                        @endif
                    </div>
                </div>
            @endif
        </div>

    </div>
@endsection
