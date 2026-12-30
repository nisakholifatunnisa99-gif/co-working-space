@extends(app(\App\Services\RolePermissionService::class)->layoutForUser(auth()->user(), 'layouts.customer'))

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
    $periodDisplayLabel = $periodDisplayLabel ?? 'Semua Periode';
    $filters = $filters ?? ['type' => 'all', 'search' => '', 'date_start' => '', 'date_end' => ''];
    $dateStart = $filters['date_start'] ?? '';
    $dateEnd = $filters['date_end'] ?? '';
    $hasActiveFilter = ($filters['type'] ?? 'all') !== 'all'
        || ($filters['search'] ?? '') !== ''
        || $dateStart !== ''
        || $dateEnd !== '';
@endphp

@section('title', 'Riwayat Poin & Penukaran — Pangrango Space')

@section('content')
    <div class="space-y-6 animate-fade-up">

        {{-- ================= HEADER ================= --}}
        <div>
            <h1 class="font-sans text-2xl sm:text-3xl font-extrabold text-[#1B3800] tracking-tight">
                Riwayat Poin &amp; Penukaran
            </h1>
            <p class="mt-1 font-body text-xs sm:text-sm text-slate-600">
                Lacak perolehan poin dari transaksi ruangan &amp; menu serta riwayat penukaran poin Anda
            </p>
        </div>

        {{-- ================= 3 KARTU RINGKASAN POIN (FIGMA LAYOUT) ================= --}}
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            {{-- 1. Saldo Poin Aktif --}}
            <div class="rounded-2xl border border-[#C3E69A] bg-white p-5 flex items-center justify-between gap-4 shadow-2xs hover:border-[#94DD22] transition-colors">
                <div class="min-w-0">
                    <p class="font-body text-xs font-medium text-slate-500">Saldo Poin Aktif</p>
                    <p class="mt-1.5 font-sans text-2xl sm:text-3xl font-extrabold text-[#1B3800] tracking-tight">
                        {{ number_format($pointSummary->current_balance) }} Poin
                    </p>
                    @if ($pointSummary->held_points > 0)
                        <p class="mt-1 font-body text-[11px] text-amber-700 font-medium">
                            Siap pakai: <strong class="text-[#1B3800]">{{ number_format($pointSummary->available_balance) }} Poin</strong>
                            &middot; {{ number_format($pointSummary->held_points) }} poin sedang ditahan
                        </p>
                    @else
                        <p class="mt-1 font-body text-[11px] text-slate-500">
                            Siap pakai: {{ number_format($pointSummary->available_balance) }} Poin &middot; Senilai Rp{{ number_format($pointSummary->balance_value, 0, ',', '.') }}
                        </p>
                    @endif
                </div>
                <span class="w-11 h-11 rounded-full bg-[#D7F59E] text-[#1B3800] inline-flex items-center justify-center shrink-0">
                    <iconify-icon icon="lucide:star" width="20" height="20" class="block"></iconify-icon>
                </span>
            </div>

            {{-- 2. Total Poin Diperoleh --}}
            <div class="rounded-2xl border border-[#C3E69A] bg-white p-5 flex items-center justify-between gap-4 shadow-2xs hover:border-[#94DD22] transition-colors">
                <div class="min-w-0">
                    <p class="font-body text-xs font-medium text-slate-500">Total Poin Diperoleh</p>
                    <p class="mt-1.5 font-sans text-2xl sm:text-3xl font-extrabold text-[#1B3800] tracking-tight">
                        +{{ number_format($pointSummary->total_earned) }} Poin
                    </p>
                </div>
                <span class="w-11 h-11 rounded-full bg-[#D7F59E] text-[#1B3800] inline-flex items-center justify-center shrink-0">
                    <iconify-icon icon="lucide:trending-up" width="20" height="20" class="block"></iconify-icon>
                </span>
            </div>

            {{-- 3. Total Poin Ditukar --}}
            <div class="rounded-2xl border border-[#C3E69A] bg-white p-5 flex items-center justify-between gap-4 shadow-2xs hover:border-[#94DD22] transition-colors">
                <div class="min-w-0">
                    <p class="font-body text-xs font-medium text-slate-500">Total Poin Ditukar</p>
                    <p class="mt-1.5 font-sans text-2xl sm:text-3xl font-extrabold text-[#1B3800] tracking-tight">
                        &minus;{{ number_format($pointSummary->total_redeemed) }} Poin
                    </p>
                </div>
                <span class="w-11 h-11 rounded-full bg-[#F4F6EE] text-[#1B3800] inline-flex items-center justify-center shrink-0">
                    <iconify-icon icon="lucide:gift" width="20" height="20" class="block"></iconify-icon>
                </span>
            </div>
        </div>

        {{-- ================= BANNER POIN SEDANG DITAHAN (JIKA ADA HOLD AKTIF) ================= --}}
        @if ($activeHolds->isNotEmpty())
            <div class="rounded-2xl border border-amber-300 bg-amber-50/80 p-4 sm:p-5 space-y-3">
                <div class="flex items-center gap-2 text-amber-900">
                    <iconify-icon icon="lucide:clock" width="18" height="18" class="shrink-0"></iconify-icon>
                    <h2 class="font-sans text-sm font-extrabold">
                        Poin Sedang Ditahan Sementara ({{ number_format($pointSummary->held_points) }} Poin)
                    </h2>
                </div>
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

        {{-- ================= FILTER PERIODE & PENCARIAN RIWAYAT POIN ================= --}}
        <form
            x-ref="filterForm"
            x-data
            action="{{ route('customer.points') }}"
            method="GET"
            class="rounded-2xl border border-[#C3E69A] bg-white p-4 sm:p-5 space-y-3.5 shadow-2xs"
        >
            <div>
                <h2 class="font-sans text-sm font-extrabold text-[#1B3800]">Filter Periode Riwayat Poin</h2>
                <p class="mt-0.5 font-body text-xs text-slate-500 leading-relaxed">
                    Cari aktivitas poin atau pilih rentang tanggal mulai dan tanggal akhir untuk menampilkan riwayat poin.
                </p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:flex lg:items-end gap-2.5">
                {{-- Pencarian --}}
                <div class="sm:col-span-2 lg:flex-1 lg:min-w-[220px]">
                    <label for="point-search-input" class="block font-sans text-[11px] font-bold text-[#1B3800] mb-1">Pencarian</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-3.5 flex items-center text-slate-400 pointer-events-none">
                            <iconify-icon icon="lucide:search" width="15" height="15"></iconify-icon>
                        </span>
                        <input
                            id="point-search-input"
                            name="search"
                            type="search"
                            value="{{ $filters['search'] ?? '' }}"
                            placeholder="Cari kode transaksi, invoice, atau keterangan..."
                            class="w-full pl-9 pr-4 py-2 rounded-full border border-slate-200 bg-[#F8FAF4] font-body text-xs text-[#333333] focus:outline-none focus:bg-white focus:border-[#94DD22]"
                        >
                    </div>
                </div>

                {{-- Tipe Mutasi --}}
                <div class="w-full lg:w-44 shrink-0">
                    <label for="point-type-select" class="block font-sans text-[11px] font-bold text-[#1B3800] mb-1">Tipe Mutasi</label>
                    <select
                        id="point-type-select"
                        name="type"
                        @change="$refs.filterForm.submit()"
                        class="w-full px-3.5 py-2 rounded-full border border-slate-200 bg-white font-body text-xs text-[#1B3800] font-medium focus:outline-none focus:border-[#94DD22] cursor-pointer"
                    >
                        <option value="all" @selected(($filters['type'] ?? 'all') === 'all')>Semua Tipe</option>
                        <option value="dapat" @selected(($filters['type'] ?? '') === 'dapat')>Perolehan</option>
                        <option value="tukar" @selected(($filters['type'] ?? '') === 'tukar')>Penukaran</option>
                        <option value="kembalikan_refund" @selected(($filters['type'] ?? '') === 'kembalikan_refund')>Pengembalian Refund</option>
                        <option value="tarik_refund" @selected(($filters['type'] ?? '') === 'tarik_refund')>Penarikan Refund</option>
                        <option value="penyesuaian" @selected(($filters['type'] ?? '') === 'penyesuaian')>Penyesuaian</option>
                    </select>
                </div>

                {{-- Tanggal Mulai (sejajar di sebelah kanan pencarian) --}}
                <div class="w-full lg:w-40 shrink-0">
                    <label for="point-date-start" class="block font-sans text-[11px] font-bold text-[#1B3800] mb-1">Tanggal Mulai</label>
                    <input
                        id="point-date-start"
                        name="date_start"
                        type="date"
                        value="{{ $dateStart }}"
                        max="{{ $dateEnd }}"
                        @change="$refs.filterForm.submit()"
                        class="w-full px-3.5 py-2 rounded-full bg-[#F4F6EE] border border-slate-200/80 font-body text-xs text-[#1B3800] focus:outline-none focus:ring-2 focus:ring-[#94DD22]"
                    >
                </div>

                {{-- Tanggal Akhir --}}
                <div class="w-full lg:w-40 shrink-0">
                    <label for="point-date-end" class="block font-sans text-[11px] font-bold text-[#1B3800] mb-1">Tanggal Akhir</label>
                    <input
                        id="point-date-end"
                        name="date_end"
                        type="date"
                        value="{{ $dateEnd }}"
                        min="{{ $dateStart }}"
                        @change="$refs.filterForm.submit()"
                        class="w-full px-3.5 py-2 rounded-full bg-[#F4F6EE] border border-slate-200/80 font-body text-xs text-[#1B3800] focus:outline-none focus:ring-2 focus:ring-[#94DD22]"
                    >
                </div>

                {{-- Tombol Terapkan & Reset --}}
                <div class="sm:col-span-2 flex items-center gap-2 shrink-0">
                    
                    <a
                        href="{{ route('customer.points') }}"
                        wire:navigate
                        class="flex-1 lg:flex-none text-center px-5 py-2 rounded-full border border-slate-200 bg-white hover:bg-[#F4F6EE] text-[#1B3800] font-sans text-xs font-bold transition-colors"
                    >
                        Reset
                    </a>
                </div>
            </div>
        </form>

        {{-- ================= DAFTAR RIWAYAT POIN ================= --}}
        <div x-data="{ viewMode: 'table' }" class="rounded-2xl border border-slate-200 bg-white overflow-hidden shadow-2xs">
            <div class="px-5 py-4 border-b border-slate-100 flex flex-wrap items-center justify-between gap-2.5">
                <div>
                    <h2 class="font-sans text-base sm:text-lg font-extrabold text-[#1B3800]">
                        Daftar Riwayat Poin
                    </h2>
                    <span class="font-body text-xs text-slate-500">
                        Periode: <strong class="text-[#1B3800]">{{ $periodDisplayLabel }}</strong>
                    </span>
                </div>
                @include('partials.view-mode-toggle', ['model' => 'viewMode', 'label' => 'Tampilan riwayat poin'])
            </div>

            <div x-show="viewMode === 'table'" class="overflow-x-auto">
                <table class="w-full text-left border-collapse min-w-[640px]">
                    <thead>
                        <tr class="bg-[#F4F6EE]/80 text-[#1B3800] font-sans text-xs font-bold border-b border-slate-200/80">
                            <th class="py-3.5 px-5">Tanggal</th>
                            <th class="py-3.5 px-5">Aktivitas &amp; Referensi</th>
                            <th class="py-3.5 px-5 text-center">Tipe</th>
                            <th class="py-3.5 px-5 text-right">Perubahan Poin</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 font-body text-xs">
                        @forelse ($pointLogs as $log)
                            @php
                                $isEarned = $log->points >= 0;
                                $badgeClass = match ($log->type_raw ?? '') {
                                    'dapat' => 'bg-[#D7F59E] text-[#1B3800]',
                                    'kembalikan_refund' => 'bg-emerald-100 text-emerald-800',
                                    'tukar' => 'bg-white border border-slate-200 text-slate-600',
                                    'tarik_refund' => 'bg-red-50 border border-red-200 text-red-700',
                                    default => 'bg-slate-100 text-slate-700',
                                };
                            @endphp
                            <tr class="hover:bg-[#F8FAF4]/80 transition-colors">
                                <td class="py-4 px-5 text-slate-500 whitespace-nowrap text-xs">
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
                                <td class="py-4 px-5 whitespace-nowrap text-center">
                                    <span class="inline-block px-3.5 py-1 rounded-full text-[11px] font-bold {{ $badgeClass }}">
                                        {{ $log->type }}
                                    </span>
                                </td>
                                <td class="py-4 px-5 text-right whitespace-nowrap font-sans font-extrabold text-xs sm:text-[13px] {{ $isEarned ? 'text-[#1B3800]' : 'text-red-700' }}">
                                    {{ $isEarned ? '+' . number_format($log->points) : number_format($log->points) }} Poin
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="py-10 px-5 text-center text-slate-500">
                                    @if ($hasActiveFilter)
                                        Tidak ada mutasi poin yang cocok dengan filter periode atau pencarian Anda.
                                    @else
                                        Belum ada catatan mutasi poin. Poin akan otomatis tercatat saat Anda memperoleh atau menukarkan poin dari transaksi menu maupun booking ruangan.
                                    @endif
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Mode Kartu Grid --}}
            <div x-cloak x-show="viewMode === 'grid'" class="p-4 sm:p-5 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3.5">
                @forelse ($pointLogs as $log)
                    @php
                        $isEarned = $log->points >= 0;
                        $badgeClass = match ($log->type_raw ?? '') {
                            'dapat' => 'bg-[#D7F59E] text-[#1B3800]',
                            'kembalikan_refund' => 'bg-emerald-100 text-emerald-800',
                            'tukar' => 'bg-white border border-slate-200 text-slate-600',
                            'tarik_refund' => 'bg-red-50 border border-red-200 text-red-700',
                            default => 'bg-slate-100 text-slate-700',
                        };
                    @endphp
                    <div class="rounded-2xl border border-slate-200 bg-[#F9FAF6]/70 p-4 flex flex-col justify-between gap-3">
                        <div class="flex items-start justify-between gap-2">
                            <span class="text-[11px] font-medium text-slate-500">{{ $log->date }}</span>
                            <span class="inline-block px-3 py-0.5 rounded-full text-[11px] font-bold {{ $badgeClass }}">{{ $log->type }}</span>
                        </div>
                        <div>
                            <p class="font-sans font-bold text-[#1B3800] text-sm leading-snug">{{ $log->title }}</p>
                            <p class="text-[11px] text-slate-500 mt-1">{{ $log->reference }}</p>
                        </div>
                        <div class="pt-2 border-t border-slate-200/70 flex items-center justify-between">
                            <span class="text-[11px] text-slate-500">Perubahan Poin</span>
                            <span class="font-sans font-extrabold text-sm {{ $isEarned ? 'text-[#1B3800]' : 'text-red-700' }}">
                                {{ $isEarned ? '+' . number_format($log->points) : number_format($log->points) }} Poin
                            </span>
                        </div>
                    </div>
                @empty
                    <div class="sm:col-span-2 lg:col-span-3 py-10 px-5 text-center text-xs text-slate-500">
                        @if ($hasActiveFilter)
                            Tidak ada mutasi poin yang cocok dengan filter periode atau pencarian Anda.
                        @else
                            Belum ada catatan mutasi poin. Poin akan otomatis tercatat saat Anda memperoleh atau menukarkan poin dari transaksi menu maupun booking ruangan.
                        @endif
                    </div>
                @endforelse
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

        {{-- ================= CATATAN & ATURAN POIN ================= --}}
        <div class="rounded-2xl border border-slate-200 bg-white px-5 py-4 flex items-start gap-3 text-xs text-slate-600 shadow-2xs">
            <iconify-icon icon="lucide:info" width="16" height="16" class="text-[#1B3800] shrink-0 mt-0.5"></iconify-icon>
            <div class="space-y-1 leading-relaxed">
                <p>
                    <strong class="text-[#1B3800]">Catatan:</strong> Riwayat poin pelanggan yang ditampilkan mencakup data maksimal satu tahun. Data yang lebih lama dipindahkan ke arsip sesuai ketentuan sistem.
                </p>
                <p class="text-[11px] text-slate-500">
                    Aturan Aktif (v{{ $pointRule->versi }}): Dapatkan +{{ $pointRule->poin_diperoleh }} Poin setiap belanja Rp{{ number_format($pointRule->nominal_per_poin, 0, ',', '.') }} &bull; 1 Poin = Rp{{ number_format($pointRule->nilai_rupiah_per_poin, 0, ',', '.') }} &bull; Maksimal potongan {{ $pointRule->maksimal_persen_potong }}%.
                </p>
            </div>
        </div>

    </div>
@endsection
