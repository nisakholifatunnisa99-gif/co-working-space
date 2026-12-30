@extends(app(\App\Services\RolePermissionService::class)->layoutForUser(auth()->user(), 'layouts.owner'))

@php
    $rows = $rows ?? [];
    $summary = $summary ?? [
        'total_accounts' => 0,
        'active_accounts' => 0,
        'total_activities' => 0,
        'total_active_label' => '0m',
        'avg_active_label' => '0m',
        'status_counts' => ['produktif' => 0, 'cukup' => 0, 'kurang' => 0, 'tidak_aktif' => 0],
    ];
    $filters = $filters ?? ['search' => '', 'role' => '', 'date_start' => null, 'date_end' => null];
    $roleOptions = $roleOptions ?? [];
    $statusLegend = $statusLegend ?? [];
    $periodLabel = $periodLabel ?? 'Semua Data';
    $filterSummary = $filterSummary ?? 'Semua Akun Staf';
    $activitySourceNote = $activitySourceNote ?? '';

    $permService = app(\App\Services\RolePermissionService::class);
    $userRole = (string) (auth()->user()?->peran ?? \App\Models\Pengguna::PERAN_OWNER);
    $canExportExcel = $permService->hasRoutePermission($userRole, ['ekspor_laporan_produktivitas_excel'], ['R'], [\App\Models\Pengguna::PERAN_OWNER], ['R', 'C', 'U', 'D', 'A']);
    $canExportPdf = $permService->hasRoutePermission($userRole, ['ekspor_laporan_produktivitas_pdf'], ['R'], [\App\Models\Pengguna::PERAN_OWNER], ['R', 'C', 'U', 'D', 'A']);

    $exportQuery = array_filter([
        'search' => $filters['search'] ?? '',
        'role' => $filters['role'] ?? '',
        'date_start' => $filters['date_start'] ?? '',
        'date_end' => $filters['date_end'] ?? '',
    ], fn ($v) => $v !== '' && $v !== null);

    $exportPdfUrl = route('owner.productivity.export.pdf', $exportQuery);
    $exportExcelUrl = route('owner.productivity.export.excel', $exportQuery);

    $detailPayload = collect($rows)->mapWithKeys(fn ($row) => [
        (int) $row['id'] => [
            'nama' => $row['nama'],
            'email' => $row['email'],
            'role' => $row['role'],
            'activities' => $row['activities'],
        ],
    ])->all();

    $statusStyles = [
        'produktif' => 'bg-[#D7F59E] text-[#1B3800] border-[#94DD22]',
        'cukup' => 'bg-sky-50 text-sky-800 border-sky-200',
        'kurang' => 'bg-amber-50 text-amber-800 border-amber-200',
        'tidak_aktif' => 'bg-slate-100 text-slate-600 border-slate-200',
    ];
@endphp

@section('title', 'Laporan Produktivitas Akun — Pangrango Space')

@section('content')
    <script type="application/json" id="owner-productivity-details">@json($detailPayload)</script>

    <div x-data="ownerProductivityReport()" class="space-y-6">
        {{-- Header & Ekspor --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-slate-200/80">
            <div>
                <h1 class="font-sans text-2xl sm:text-3xl font-extrabold text-[#1B3800] tracking-tight">
                    Laporan Produktivitas Akun
                </h1>
                <p class="mt-0.5 font-body text-xs sm:text-sm text-slate-500">
                    Rekap waktu aktif, status produktivitas, dan detail aktivitas berbasis log database
                </p>
            </div>

            @if ($canExportExcel || $canExportPdf)
                <div class="grid grid-cols-2 sm:flex items-center gap-2.5 w-full sm:w-auto shrink-0">
                    @if ($canExportExcel)
                        <a
                            href="{{ $exportExcelUrl }}"
                            class="w-full sm:w-auto justify-center px-4 py-2.5 sm:py-2 rounded-xl border border-slate-200 bg-white hover:bg-[#F4F6EE] text-[#1B3800] font-sans text-xs font-bold inline-flex items-center gap-1.5 transition-colors"
                        >
                            <iconify-icon icon="lucide:file-spreadsheet" width="14" height="14" class="block"></iconify-icon>
                            <span>Ekspor Excel</span>
                        </a>
                    @endif
                    @if ($canExportPdf)
                        <a
                            href="{{ $exportPdfUrl }}"
                            class="w-full sm:w-auto justify-center px-4 py-2.5 sm:py-2 rounded-xl bg-[#1B3800] hover:bg-[#274f02] text-white font-sans text-xs font-bold inline-flex items-center gap-1.5 transition-colors"
                        >
                            <iconify-icon icon="lucide:file-text" width="14" height="14" class="block"></iconify-icon>
                            <span>Ekspor PDF</span>
                        </a>
                    @endif
                </div>
            @endif
        </div>

        {{-- Kartu Ringkasan --}}
        <div class="grid grid-cols-2 lg:grid-cols-5 gap-3 sm:gap-4">
            <div class="rounded-2xl border border-slate-200 bg-white p-4 sm:p-5">
                <span class="font-body text-xs text-slate-500">Total Akun Staf</span>
                <p class="mt-2 font-sans text-2xl font-extrabold text-[#1B3800]">{{ number_format($summary['total_accounts'], 0, ',', '.') }}</p>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-4 sm:p-5">
                <span class="font-body text-xs text-slate-500">Akun Aktif</span>
                <p class="mt-2 font-sans text-2xl font-extrabold text-[#1B3800]">{{ number_format($summary['active_accounts'], 0, ',', '.') }}</p>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-4 sm:p-5">
                <span class="font-body text-xs text-slate-500">Total Aktivitas</span>
                <p class="mt-2 font-sans text-2xl font-extrabold text-[#1B3800]">{{ number_format($summary['total_activities'], 0, ',', '.') }}</p>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-4 sm:p-5">
                <span class="font-body text-xs text-slate-500">Total Waktu Aktif</span>
                <p class="mt-2 font-sans text-2xl font-extrabold text-[#1B3800]">{{ $summary['total_active_label'] }}</p>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-4 sm:p-5 col-span-2 lg:col-span-1">
                <span class="font-body text-xs text-slate-500">Rata-rata per Akun</span>
                <p class="mt-2 font-sans text-2xl font-extrabold text-[#1B3800]">{{ $summary['avg_active_label'] }}</p>
            </div>
        </div>

        {{-- Filter --}}
        <form method="GET" action="{{ route('owner.productivity') }}" class="rounded-2xl border border-[#C3E69A] bg-white p-4 sm:p-5 shadow-2xs">
            <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                <div>
                    <h2 class="font-sans text-sm font-extrabold text-[#1B3800]">Filter Laporan</h2>
                    <p class="mt-0.5 font-body text-xs text-slate-500">Periode: {{ $periodLabel }} · {{ $filterSummary }}</p>
                </div>
                <a href="{{ route('owner.productivity') }}" class="font-sans text-xs font-bold text-[#1B3800] hover:underline">Reset Filter</a>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
                <div class="lg:col-span-2">
                    <label class="block font-sans text-[11px] font-bold uppercase tracking-wider text-[#1B3800] mb-1">Cari Nama / Email</label>
                    <input type="text" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Nama akun atau email..."
                        class="w-full px-3.5 py-2.5 rounded-xl bg-[#F4F6EE] border border-slate-200/80 text-xs font-semibold text-[#1B3800] focus:outline-none focus:ring-2 focus:ring-[#94DD22]">
                </div>
                <div>
                    <label class="block font-sans text-[11px] font-bold uppercase tracking-wider text-[#1B3800] mb-1">Role</label>
                    <select name="role" class="w-full px-3.5 py-2.5 rounded-xl bg-[#F4F6EE] border border-slate-200/80 text-xs font-semibold text-[#1B3800] focus:outline-none focus:ring-2 focus:ring-[#94DD22]">
                        <option value="">Semua Role</option>
                        @foreach ($roleOptions as $option)
                            <option value="{{ $option['value'] }}" @selected(($filters['role'] ?? '') === $option['value'])>{{ $option['label'] }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block font-sans text-[11px] font-bold uppercase tracking-wider text-[#1B3800] mb-1">Tanggal Mulai</label>
                    <input type="date" name="date_start" value="{{ $filters['date_start'] ?? '' }}"
                        class="w-full px-3.5 py-2.5 rounded-xl bg-[#F4F6EE] border border-slate-200/80 text-xs font-semibold text-[#1B3800] focus:outline-none focus:ring-2 focus:ring-[#94DD22]">
                </div>
                <div>
                    <label class="block font-sans text-[11px] font-bold uppercase tracking-wider text-[#1B3800] mb-1">Tanggal Selesai</label>
                    <input type="date" name="date_end" value="{{ $filters['date_end'] ?? '' }}"
                        class="w-full px-3.5 py-2.5 rounded-xl bg-[#F4F6EE] border border-slate-200/80 text-xs font-semibold text-[#1B3800] focus:outline-none focus:ring-2 focus:ring-[#94DD22]">
                </div>
            </div>

            <div class="mt-3 flex justify-end">
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-[#1B3800] hover:bg-[#274f02] text-white font-sans text-xs font-bold transition-colors cursor-pointer">
                    Terapkan Filter
                </button>
            </div>
        </form>

        {{-- Keterangan Status & Sumber Data --}}
        <div class="rounded-2xl border border-slate-200 bg-white p-4 space-y-2">
            <div class="flex flex-wrap gap-2">
                @foreach ($statusLegend as $legend)
                    <span class="inline-flex items-center gap-1.5 rounded-full border px-3 py-1 text-[11px] font-bold {{ $statusStyles[$legend['key']] ?? 'bg-slate-100 text-slate-600 border-slate-200' }}">
                        {{ $legend['label'] }}
                        <span class="font-normal opacity-80">({{ $legend['rule'] }})</span>
                    </span>
                @endforeach
            </div>
            @if ($activitySourceNote !== '')
                <p class="font-body text-[11px] text-slate-500 leading-relaxed">{{ $activitySourceNote }}</p>
            @endif
        </div>

        {{-- Tabel Produktivitas --}}
        <div class="rounded-2xl border border-slate-200 bg-white overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse min-w-[1050px]">
                    <thead>
                        <tr class="bg-[#1B3800] text-white font-sans text-[11px] font-bold uppercase tracking-wider">
                            <th class="px-4 py-3">Nama Akun</th>
                            <th class="px-4 py-3">Email</th>
                            <th class="px-4 py-3">Role</th>
                            <th class="px-4 py-3">Mulai Aktif</th>
                            <th class="px-4 py-3">Terakhir Aktif</th>
                            <th class="px-4 py-3 text-center">Total Waktu Aktif</th>
                            <th class="px-4 py-3 text-center">Status Produktivitas</th>
                            <th class="px-4 py-3 text-center">Detail Aktivitas</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($rows as $row)
                            <tr class="hover:bg-[#F8FAF4] transition-colors">
                                <td class="px-4 py-3">
                                    <div class="font-sans text-xs font-bold text-[#1B3800]">{{ $row['nama'] }}</div>
                                    <div class="font-body text-[10px] text-slate-400">Akun: {{ $row['status_akun'] }}</div>
                                </td>
                                <td class="px-4 py-3 font-body text-xs text-slate-600">{{ $row['email'] }}</td>
                                <td class="px-4 py-3">
                                    <span class="inline-flex rounded-full bg-[#F4F6EE] px-2.5 py-1 font-sans text-[11px] font-bold text-[#1B3800]">{{ $row['role'] }}</span>
                                </td>
                                <td class="px-4 py-3 font-body text-xs text-slate-600">{{ $row['mulai_aktif'] }}</td>
                                <td class="px-4 py-3 font-body text-xs text-slate-600">{{ $row['terakhir_aktif'] }}</td>
                                <td class="px-4 py-3 text-center font-sans text-xs font-extrabold text-[#1B3800]">{{ $row['total_waktu_aktif'] }}</td>
                                <td class="px-4 py-3 text-center">
                                    <span class="inline-flex rounded-full border px-2.5 py-1 font-sans text-[11px] font-bold {{ $statusStyles[$row['status_key']] ?? 'bg-slate-100 text-slate-600 border-slate-200' }}">
                                        {{ $row['status_produktivitas'] }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-center">
                                    <button
                                        type="button"
                                        @click="openDetail({{ (int) $row['id'] }})"
                                        class="inline-flex items-center gap-1.5 rounded-full border border-[#94DD22] bg-white px-3 py-1.5 font-sans text-[11px] font-bold text-[#1B3800] hover:bg-[#D7F59E] transition-colors cursor-pointer"
                                    >
                                        <iconify-icon icon="lucide:list-filter" width="13" height="13" class="block"></iconify-icon>
                                        <span>Detail Aktivitas</span>
                                        <span class="rounded-full bg-[#1B3800] text-white px-1.5 py-0.5 text-[10px]" x-text="{{ (int) $row['activity_count'] }}"></span>
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-4 py-10 text-center font-body text-xs text-slate-500">
                                    Tidak ada akun staf yang cocok dengan filter yang dipilih.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Modal Detail Aktivitas --}}
        <div x-cloak x-show="selectedAccount !== null" x-transition class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4" @click.self="selectedAccount = null" @keydown.escape.window="selectedAccount = null">
            <div class="w-full max-w-3xl max-h-[85vh] rounded-2xl bg-white shadow-xl flex flex-col overflow-hidden">
                <div class="flex items-start justify-between gap-3 px-5 py-4 border-b border-slate-200">
                    <div>
                        <h3 class="font-sans text-base font-extrabold text-[#1B3800]" x-text="selectedAccount ? `Detail Aktivitas — ${selectedAccount.nama}` : ''"></h3>
                        <p class="mt-0.5 font-body text-xs text-slate-500" x-text="selectedAccount ? `${selectedAccount.role} · ${selectedAccount.email}` : ''"></p>
                    </div>
                    <button type="button" @click="selectedAccount = null" class="rounded-full p-1.5 text-slate-500 hover:bg-slate-100 cursor-pointer" aria-label="Tutup">
                        <iconify-icon icon="lucide:x" width="18" height="18" class="block"></iconify-icon>
                    </button>
                </div>

                <div class="overflow-y-auto p-5 space-y-2.5">
                    <template x-if="selectedAccount && selectedAccount.activities.length === 0">
                        <p class="font-body text-xs text-slate-500 text-center py-8">Belum ada aktivitas tercatat untuk akun ini pada periode yang dipilih.</p>
                    </template>
                    <template x-for="(act, idx) in (selectedAccount ? selectedAccount.activities : [])" :key="act.id + '-' + idx">
                        <div class="rounded-xl border border-slate-200 p-3.5 space-y-1">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="font-sans text-xs font-extrabold text-[#1B3800]" x-text="act.aksi"></span>
                                <span class="font-body text-[11px] text-slate-500" x-text="act.waktu + ' WIB'"></span>
                            </div>
                            <div class="flex flex-wrap items-center gap-2 font-body text-[11px] text-slate-500">
                                <span class="rounded-full bg-[#F4F6EE] px-2 py-0.5 font-semibold text-[#1B3800]" x-text="act.modul"></span>
                                <span x-show="act.target" x-text="act.target"></span>
                                <span x-show="act.ip && act.ip !== '-'" x-text="'IP: ' + act.ip"></span>
                            </div>
                            <p class="font-body text-[11px] text-slate-600 leading-relaxed" x-text="act.detail"></p>
                        </div>
                    </template>
                </div>
            </div>
        </div>
    </div>

    <script>
        function ownerProductivityReport() {
            return {
                details: {},
                selectedAccount: null,
                init() {
                    const el = document.getElementById('owner-productivity-details');
                    if (el) {
                        try {
                            this.details = JSON.parse(el.textContent || '{}');
                        } catch {
                            this.details = {};
                        }
                    }
                },
                openDetail(id) {
                    this.selectedAccount = this.details[String(id)] || this.details[id] || null;
                },
            };
        }
    </script>
@endsection
