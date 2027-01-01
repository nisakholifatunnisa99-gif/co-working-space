@extends(app(\App\Services\RolePermissionService::class)->layoutForUser(auth()->user(), 'layouts.owner'))

@php
    use App\Models\Pengguna;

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
    $periodLabel = $periodLabel ?? 'Semua Data';
    $filterSummary = $filterSummary ?? 'Semua Akun Staf';

    $permService = app(\App\Services\RolePermissionService::class);
    $userRole = (string) (auth()->user()?->peran ?? Pengguna::PERAN_OWNER);
    $canExportExcel = $permService->hasRoutePermission($userRole, ['ekspor_laporan_produktivitas_excel'], ['R'], [Pengguna::PERAN_OWNER], ['R', 'C', 'U', 'D', 'A']);
    $canExportPdf = $permService->hasRoutePermission($userRole, ['ekspor_laporan_produktivitas_pdf'], ['R'], [Pengguna::PERAN_OWNER], ['R', 'C', 'U', 'D', 'A']);

    $exportQuery = array_filter([
        'search' => $filters['search'] ?? '',
        'role' => $filters['role'] ?? '',
        'date_start' => $filters['date_start'] ?? '',
        'date_end' => $filters['date_end'] ?? '',
    ], fn ($v) => $v !== '' && $v !== null);

    $exportPdfUrl = route('owner.productivity.export.pdf', $exportQuery);
    $exportExcelUrl = route('owner.productivity.export.excel', $exportQuery);

    $accountsById = Pengguna::query()
        ->with(['shiftKasirs', 'shiftKasir'])
        ->whereIn('id_pengguna', collect($rows)->pluck('id')->filter()->all() ?: [0])
        ->get()
        ->keyBy('id_pengguna');

    $displayRows = collect($rows)->map(function ($row) use ($accountsById) {
        $account = $accountsById->get((int) ($row['id'] ?? 0));
        $shifts = collect();
        if ($account) {
            $shifts = $account->assignedKasirShifts()->map(fn ($s) => [
                'nama' => (string) $s->nama_shift,
                'jam' => trim((string) $s->jam_mulai . ' - ' . (string) $s->jam_akhir),
            ])->values();
        }

        $activities = collect($row['activities'] ?? [])->values();
        $lastLogin = $activities->first(fn ($a) => strtolower((string) ($a['aksi_raw'] ?? '')) === 'login');
        $lastLogout = $activities->first(fn ($a) => strtolower((string) ($a['aksi_raw'] ?? '')) === 'logout');

        $mappedActivities = $activities->map(function ($act) {
            $raw = strtolower((string) ($act['aksi_raw'] ?? ''));
            $modul = strtolower((string) ($act['modul'] ?? ''));
            $aksi = strtolower((string) ($act['aksi'] ?? ''));
            $category = 'perubahan';
            $categoryLabel = 'Perubahan';
            $icon = 'lucide:edit-3';
            $tone = 'slate';

            if (in_array($raw, ['login', 'logout'], true) || str_contains($modul, 'sesi') || str_contains($aksi, 'login') || str_contains($aksi, 'logout')) {
                $category = 'sesi';
                $categoryLabel = 'Sesi';
                $icon = $raw === 'logout' ? 'lucide:log-out' : 'lucide:log-in';
                $tone = 'slate';
            } elseif (str_contains($modul, 'transaksi') || str_contains($modul, 'order') || str_contains($modul, 'pesanan') || str_contains($aksi, 'pesanan') || str_contains($aksi, 'transaksi')) {
                $category = 'transaksi';
                $categoryLabel = 'Transaksi';
                $icon = 'lucide:receipt-text';
                $tone = 'lime';
            }

            return [
                'id' => $act['id'] ?? null,
                'waktu' => $act['waktu'] ?? '-',
                'aksi' => $act['aksi'] ?? '-',
                'aksi_raw' => $act['aksi_raw'] ?? '',
                'modul' => $act['modul'] ?? 'Sistem',
                'target' => $act['target'] ?? '',
                'detail' => $act['detail'] ?? '',
                'ip' => $act['ip'] ?? '-',
                'category' => $category,
                'categoryLabel' => $categoryLabel,
                'icon' => $icon,
                'tone' => $tone,
            ];
        })->values();

        $counts = [
            'all' => $mappedActivities->count(),
            'transaksi' => $mappedActivities->where('category', 'transaksi')->count(),
            'perubahan' => $mappedActivities->where('category', 'perubahan')->count(),
            'sesi' => $mappedActivities->where('category', 'sesi')->count(),
        ];

        return [
            'id' => (int) ($row['id'] ?? 0),
            'nama' => (string) ($row['nama'] ?? '-'),
            'email' => (string) ($row['email'] ?? '-'),
            'role' => (string) ($row['role'] ?? '-'),
            'status_akun' => (string) ($row['status_akun'] ?? '-'),
            'total_waktu_aktif' => (string) ($row['total_waktu_aktif'] ?? '0m'),
            'activity_count' => (int) ($row['activity_count'] ?? 0),
            'last_login' => $lastLogin['waktu'] ?? 'Belum pernah login',
            'last_logout' => $lastLogout['waktu'] ?? 'Belum pernah logout',
            'last_login_logout' => (($lastLogin['waktu'] ?? null) ? $lastLogin['waktu'] : '-') . ' / ' . (($lastLogout['waktu'] ?? null) ? $lastLogout['waktu'] : '-'),
            'shifts' => $shifts->all(),
            'activities' => $mappedActivities->all(),
            'activity_counts' => $counts,
        ];
    })->values()->all();

    $detailPayload = collect($displayRows)->mapWithKeys(fn ($row) => [(int) $row['id'] => $row])->all();
@endphp

@section('title', 'Laporan Produktivitas Akun — Pangrango Space')

@section('content')
    <script type="application/json" id="owner-productivity-details">@json($detailPayload)</script>

    <div x-data="ownerProductivityReport()" @keydown.escape.window="closeDetail()" class="space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-4 pb-5 border-b border-slate-200/80">
            <div>
                <h1 class="font-sans text-2xl sm:text-[32px] font-extrabold text-[#1B3800] tracking-tight leading-tight">
                    Laporan Produktivitas Akun
                </h1>
                <p class="mt-1 font-body text-xs sm:text-sm text-slate-500">
                    Rekap waktu aktif, status produktivitas, dan detail aktivitas berbasis log database
                </p>
            </div>

            @if ($canExportExcel || $canExportPdf)
                <div class="flex items-center gap-2.5 w-full sm:w-auto shrink-0">
                    @if ($canExportExcel)
                        <a href="{{ $exportExcelUrl }}" class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl border border-slate-200 bg-white hover:bg-[#F8FAF4] text-[#1B3800] font-sans text-xs font-bold transition-colors shadow-sm">
                            <iconify-icon icon="lucide:file-spreadsheet" width="15" height="15" class="block"></iconify-icon>
                            <span>Ekspor Excel</span>
                        </a>
                    @endif
                    @if ($canExportPdf)
                        <a href="{{ $exportPdfUrl }}" class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-[#1B3800] hover:bg-[#274f02] text-white font-sans text-xs font-bold transition-colors shadow-sm">
                            <iconify-icon icon="lucide:file-text" width="15" height="15" class="block"></iconify-icon>
                            <span>Ekspor PDF</span>
                        </a>
                    @endif
                </div>
            @endif
        </div>

        <div class="grid grid-cols-2 xl:grid-cols-5 gap-4">
            <div class="rounded-[18px] border border-slate-200 bg-white px-5 py-5 shadow-[0_1px_2px_rgba(15,23,42,0.03)]">
                <p class="font-body text-[13px] text-slate-500">Total Akun Staf</p>
                <p class="mt-3 font-sans text-[34px] leading-none font-extrabold text-[#1B3800]">{{ number_format($summary['total_accounts'], 0, ',', '.') }}</p>
            </div>
            <div class="rounded-[18px] border border-slate-200 bg-white px-5 py-5 shadow-[0_1px_2px_rgba(15,23,42,0.03)]">
                <p class="font-body text-[13px] text-slate-500">Akun Aktif</p>
                <p class="mt-3 font-sans text-[34px] leading-none font-extrabold text-[#1B3800]">{{ number_format($summary['active_accounts'], 0, ',', '.') }}</p>
            </div>
            <div class="rounded-[18px] border border-slate-200 bg-white px-5 py-5 shadow-[0_1px_2px_rgba(15,23,42,0.03)]">
                <p class="font-body text-[13px] text-slate-500">Total Aktivitas</p>
                <p class="mt-3 font-sans text-[34px] leading-none font-extrabold text-[#1B3800]">{{ number_format($summary['total_activities'], 0, ',', '.') }}</p>
            </div>
            <div class="rounded-[18px] border border-slate-200 bg-white px-5 py-5 shadow-[0_1px_2px_rgba(15,23,42,0.03)]">
                <p class="font-body text-[13px] text-slate-500">Total Waktu Aktif</p>
                <p class="mt-3 font-sans text-[34px] leading-none font-extrabold text-[#1B3800]">{{ $summary['total_active_label'] }}</p>
            </div>
            <div class="rounded-[18px] border border-slate-200 bg-white px-5 py-5 shadow-[0_1px_2px_rgba(15,23,42,0.03)] col-span-2 xl:col-span-1">
                <p class="font-body text-[13px] text-slate-500 leading-snug">Rata-rata Waktu Aktif per Akun</p>
                <p class="mt-3 font-sans text-[34px] leading-none font-extrabold text-[#1B3800]">{{ $summary['avg_active_label'] }}</p>
            </div>
        </div>

        <form method="GET" action="{{ route('owner.productivity') }}" class="rounded-[18px] border border-[#CFE6A6] bg-white p-4 sm:p-5 shadow-[0_1px_2px_rgba(15,23,42,0.03)]">
            <div class="flex items-start justify-between gap-3 mb-4">
                <div>
                    <h2 class="font-sans text-sm font-extrabold text-[#1B3800]">Filter Laporan</h2>
                    <p class="mt-0.5 font-body text-xs text-slate-500">Data {{ $periodLabel }} • {{ $filterSummary }}</p>
                </div>
                <a href="{{ route('owner.productivity') }}" class="font-sans text-xs font-bold text-[#1B3800] hover:underline">Reset Filter</a>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-12 gap-3 items-end">
                <div class="xl:col-span-4">
                    <label class="block font-sans text-[10px] font-extrabold uppercase tracking-[0.08em] text-[#1B3800] mb-1.5">Cari Nama / Email</label>
                    <input type="text" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Nama akun atau email..."
                        class="w-full px-4 py-2.5 rounded-xl bg-[#F4F6EE] border border-[#DDE6CC] text-xs font-medium text-[#1B3800] placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-[#94DD22]">
                </div>
                <div class="xl:col-span-2">
                    <label class="block font-sans text-[10px] font-extrabold uppercase tracking-[0.08em] text-[#1B3800] mb-1.5">Role</label>
                    <div class="relative">
                        <select name="role" class="w-full appearance-none px-4 pr-10 py-2.5 rounded-xl bg-[#F4F6EE] border border-[#DDE6CC] text-xs font-semibold text-[#1B3800] focus:outline-none focus:ring-2 focus:ring-[#94DD22]">
                            <option value="">Semua Role</option>
                            @foreach ($roleOptions as $option)
                                <option value="{{ $option['value'] }}" @selected(($filters['role'] ?? '') === $option['value'])>{{ $option['label'] }}</option>
                            @endforeach
                        </select>
                        <span class="absolute right-3 top-1/2 -translate-y-1/2 text-[#1B3800] pointer-events-none">
                            <iconify-icon icon="lucide:chevron-down" width="15" height="15" class="block"></iconify-icon>
                        </span>
                    </div>
                </div>
                <div class="xl:col-span-2">
                    <label class="block font-sans text-[10px] font-extrabold uppercase tracking-[0.08em] text-[#1B3800] mb-1.5">Tanggal Mulai</label>
                    <input type="date" name="date_start" value="{{ $filters['date_start'] ?? '' }}"
                        class="w-full px-4 py-2.5 rounded-xl bg-[#F4F6EE] border border-[#DDE6CC] text-xs font-semibold text-[#1B3800] focus:outline-none focus:ring-2 focus:ring-[#94DD22]">
                </div>
                <div class="xl:col-span-2">
                    <label class="block font-sans text-[10px] font-extrabold uppercase tracking-[0.08em] text-[#1B3800] mb-1.5">Tanggal Selesai</label>
                    <input type="date" name="date_end" value="{{ $filters['date_end'] ?? '' }}"
                        class="w-full px-4 py-2.5 rounded-xl bg-[#F4F6EE] border border-[#DDE6CC] text-xs font-semibold text-[#1B3800] focus:outline-none focus:ring-2 focus:ring-[#94DD22]">
                </div>
                <div class="xl:col-span-2">
                    <button type="submit" class="w-full px-5 py-2.5 rounded-xl bg-[#1B3800] hover:bg-[#274f02] text-white font-sans text-xs font-bold transition-colors cursor-pointer">
                        Terapkan Filter
                    </button>
                </div>
            </div>
        </form>

        <div class="rounded-[20px] border border-slate-200 bg-white overflow-hidden shadow-[0_1px_2px_rgba(15,23,42,0.03)]">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse min-w-[1120px]">
                    <thead>
                        <tr class="bg-[#F7F8F5] border-b border-slate-200 text-[#5E6B52] font-sans text-[10px] font-extrabold uppercase tracking-[0.08em]">
                            <th class="px-4 py-3.5">Nama Akun</th>
                            <th class="px-4 py-3.5">Email</th>
                            <th class="px-4 py-3.5">Role</th>
                            <th class="px-4 py-3.5">Shift</th>
                            <th class="px-4 py-3.5">Terakhir Login</th>
                            <th class="px-4 py-3.5">Terakhir Logout</th>
                            <th class="px-4 py-3.5 text-center">Total Waktu Aktif</th>
                            <th class="px-4 py-3.5 text-center">Total Aktivitas</th>
                            <th class="px-4 py-3.5 text-center">Detail Aktivitas</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($displayRows as $row)
                            <tr class="hover:bg-[#FAFCF7] transition-colors align-top">
                                <td class="px-4 py-4">
                                    <div class="font-sans text-[13px] font-bold text-[#1B3800] leading-snug">{{ $row['nama'] }}</div>
                                    <div class="mt-0.5 font-body text-[10px] text-slate-400">Akun: {{ $row['status_akun'] }}</div>
                                </td>
                                <td class="px-4 py-4 font-body text-[12px] text-slate-600 whitespace-nowrap">{{ $row['email'] }}</td>
                                <td class="px-4 py-4 font-sans text-[12px] font-semibold text-slate-700 whitespace-nowrap">{{ $row['role'] }}</td>
                                <td class="px-4 py-4">
                                    @if (($row['role'] ?? '') === 'Kasir' && count($row['shifts']) > 0)
                                        <div class="flex flex-wrap gap-1.5 max-w-[170px]">
                                            @foreach ($row['shifts'] as $shift)
                                                <span class="inline-flex items-center rounded-full border border-[#D7E8BF] bg-[#F4F8EC] px-2.5 py-1 font-sans text-[10px] font-bold text-[#56702D] whitespace-nowrap">{{ $shift['nama'] }}</span>
                                            @endforeach
                                        </div>
                                    @else
                                        <span class="font-body text-[12px] text-slate-400">-</span>
                                    @endif
                                </td>
                                <td class="px-4 py-4 font-body text-[12px] text-slate-600 whitespace-nowrap">{{ $row['last_login'] }}</td>
                                <td class="px-4 py-4 font-body text-[12px] text-slate-600 whitespace-nowrap">{{ $row['last_logout'] }}</td>
                                <td class="px-4 py-4 text-center font-sans text-[13px] font-extrabold text-[#1B3800] whitespace-nowrap">{{ $row['total_waktu_aktif'] }}</td>
                                <td class="px-4 py-4 text-center font-sans text-[13px] font-extrabold text-[#1B3800]">{{ $row['activity_count'] }}</td>
                                <td class="px-4 py-4 text-center">
                                    <button type="button" @click="openDetail({{ (int) $row['id'] }})" class="inline-flex items-center gap-1.5 text-[#56702D] hover:text-[#1B3800] font-sans text-[12px] font-bold transition-colors cursor-pointer">
                                        <iconify-icon icon="lucide:external-link" width="14" height="14" class="block"></iconify-icon>
                                        <span>Detail Aktivitas</span>
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="px-4 py-10 text-center font-body text-xs text-slate-500">
                                    Tidak ada akun staf yang cocok dengan filter yang dipilih.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <template x-teleport="body">
            <div x-cloak x-show="selectedAccount !== null" x-transition.opacity.duration.200ms class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/45 backdrop-blur-[2px]" @click.self="closeDetail()">
                <div x-show="selectedAccount !== null" x-transition.scale.95.duration.220ms class="w-full max-w-[760px] max-h-[88vh] rounded-[28px] bg-white shadow-2xl flex flex-col overflow-hidden">
                    <div class="px-6 sm:px-7 pt-6 pb-4 border-b border-slate-200/80">
                        <div class="flex items-start justify-between gap-4">
                            <div class="min-w-0">
                                <h3 class="font-sans text-[28px] sm:text-[34px] leading-none font-extrabold text-[#1B3800] tracking-tight" x-text="selectedAccount ? selectedAccount.nama : ''"></h3>
                                <div class="mt-2 flex flex-wrap items-center gap-x-2 gap-y-1 font-body text-sm text-slate-500">
                                    <span x-text="selectedAccount ? selectedAccount.role : ''"></span>
                                    <span class="text-slate-300">•</span>
                                    <span class="break-all" x-text="selectedAccount ? selectedAccount.email : ''"></span>
                                </div>
                                <div class="mt-2 flex flex-wrap gap-1.5" x-show="selectedAccount && (selectedAccount.shifts || []).length > 0">
                                    <template x-for="(shift, idx) in (selectedAccount ? (selectedAccount.shifts || []) : [])" :key="`modal-shift-${idx}`">
                                        <span class="inline-flex items-center rounded-full border border-[#D7E8BF] bg-[#F4F8EC] px-2.5 py-1 font-sans text-[10px] font-bold text-[#56702D] whitespace-nowrap" x-text="shift.nama"></span>
                                    </template>
                                </div>
                            </div>
                            <button type="button" @click="closeDetail()" class="shrink-0 p-1.5 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100 cursor-pointer" aria-label="Tutup">
                                <iconify-icon icon="lucide:x" width="22" height="22" class="block"></iconify-icon>
                            </button>
                        </div>

                        <div class="mt-5 grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <div class="rounded-2xl bg-[#F7F8F5] border border-slate-100 px-4 py-3.5">
                                <div class="flex items-center gap-2 font-sans text-[10px] font-extrabold uppercase tracking-[0.08em] text-slate-500">
                                    <span class="inline-flex items-center justify-center w-5 h-5 rounded-md bg-[#EDF4DE] text-[#6A8A36]">
                                        <iconify-icon icon="lucide:activity" width="12" height="12" class="block"></iconify-icon>
                                    </span>
                                    <span>Total Aktivitas</span>
                                </div>
                                <p class="mt-2 font-sans text-[24px] leading-none font-extrabold text-[#1B3800]">
                                    <span x-text="selectedAccount ? selectedAccount.activity_count : 0"></span>
                                </p>
                            </div>
                            <div class="rounded-2xl bg-[#F7F8F5] border border-slate-100 px-4 py-3.5">
                                <div class="flex items-center gap-2 font-sans text-[10px] font-extrabold uppercase tracking-[0.08em] text-slate-500">
                                    <span class="inline-flex items-center justify-center w-5 h-5 rounded-md bg-[#EDF4DE] text-[#6A8A36]">
                                        <iconify-icon icon="lucide:clock-3" width="12" height="12" class="block"></iconify-icon>
                                    </span>
                                    <span>Total Waktu Aktif</span>
                                </div>
                                <p class="mt-2 font-sans text-[24px] leading-none font-extrabold text-[#1B3800]" x-text="selectedAccount ? selectedAccount.total_waktu_aktif : '0m'"></p>
                            </div>
                            <div class="rounded-2xl bg-[#F7F8F5] border border-slate-100 px-4 py-3.5">
                                <div class="flex items-center gap-2 font-sans text-[10px] font-extrabold uppercase tracking-[0.08em] text-slate-500">
                                    <span class="inline-flex items-center justify-center w-5 h-5 rounded-md bg-[#EDF4DE] text-[#6A8A36]">
                                        <iconify-icon icon="lucide:log-in" width="12" height="12" class="block"></iconify-icon>
                                    </span>
                                    <span>Terakhir Login / Logout</span>
                                </div>
                                <p class="mt-2 font-sans text-[18px] leading-tight font-extrabold text-[#1B3800]" x-text="selectedAccount ? selectedAccount.last_login_logout : '-' "></p>
                            </div>
                        </div>

                        <div class="mt-4 flex items-center gap-2 text-[#6A8A36]">
                            <iconify-icon icon="lucide:calendar" width="14" height="14" class="block"></iconify-icon>
                            <p class="font-body text-[12px] text-slate-500">
                                <span>Periode: </span>
                                <span class="font-semibold text-slate-700" x-text="selectedAccount ? (selectedAccount.period_label || @js($periodLabel)) : @js($periodLabel)"></span>
                            </p>
                        </div>
                    </div>

                    <div class="px-6 sm:px-7 py-4 border-b border-slate-200/80">
                        <div class="flex flex-col sm:flex-row sm:items-center gap-3 justify-between">
                            <div class="flex flex-wrap items-center gap-2">
                                <template x-for="tab in detailTabs" :key="tab.key">
                                    <button type="button" @click="activeTab = tab.key; page = 1"
                                        :class="activeTab === tab.key ? 'bg-[#DFF3A8] text-[#1B3800] border-[#CFE68B]' : 'bg-[#F4F6F1] text-slate-600 border-transparent hover:bg-[#EDF2E3]'"
                                        class="inline-flex items-center gap-2 px-3.5 py-2 rounded-full border font-sans text-xs font-bold transition-colors cursor-pointer">
                                        <span x-text="tab.label"></span>
                                        <span class="inline-flex items-center justify-center min-w-[20px] h-5 px-1.5 rounded-full text-[10px] font-extrabold"
                                            :class="activeTab === tab.key ? 'bg-[#1B3800] text-white' : 'bg-white text-slate-500 border border-slate-200'"
                                            x-text="tabCount(tab.key)"></span>
                                    </button>
                                </template>
                            </div>
                            <div class="relative w-full sm:w-[240px]">
                                <span class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none">
                                    <iconify-icon icon="lucide:search" width="15" height="15" class="block"></iconify-icon>
                                </span>
                                <input x-model="detailSearch" @input="page = 1" type="text" placeholder="Cari aktivitas..." class="w-full pl-9 pr-3 py-2.5 rounded-xl border border-slate-200 bg-white text-xs text-[#1B3800] placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-[#94DD22]">
                            </div>
                        </div>
                    </div>

                    <div class="overflow-y-auto px-6 sm:px-7 py-4 bg-white min-h-[260px]">
                        <div class="divide-y divide-slate-100">
                            <template x-for="(act, idx) in pagedActivities()" :key="(act.id || idx) + '-' + idx">
                                <div class="flex items-start gap-3 py-4">
                                    <span class="mt-0.5 inline-flex items-center justify-center w-8 h-8 rounded-full shrink-0"
                                        :class="act.category === 'transaksi' ? 'bg-[#EEF8D8] text-[#6A8A36]' : 'bg-[#F3F4F1] text-slate-500'">
                                        <iconify-icon :icon="act.icon || 'lucide:activity'" width="15" height="15" class="block"></iconify-icon>
                                    </span>
                                    <div class="min-w-0 flex-1">
                                        <div class="flex items-start justify-between gap-4">
                                            <div class="min-w-0">
                                                <p class="font-sans text-[14px] font-bold text-[#1B3800] leading-snug" x-text="act.aksi"></p>
                                                <div class="mt-2">
                                                    <span class="inline-flex items-center rounded-md px-2.5 py-1 text-[11px] font-semibold"
                                                        :class="act.category === 'transaksi' ? 'bg-[#EDF7D8] text-[#5E7E2A]' : (act.category === 'sesi' ? 'bg-[#F1F2EF] text-slate-600' : 'bg-[#F6F1E7] text-[#8A6A2F]')"
                                                        x-text="act.categoryLabel"></span>
                                                </div>
                                            </div>
                                            <span class="shrink-0 pt-0.5 font-body text-[12px] text-slate-400 whitespace-nowrap" x-text="act.waktu"></span>
                                        </div>
                                    </div>
                                </div>
                            </template>
                            <div x-show="filteredActivities().length === 0" class="py-10 text-center">
                                <p class="font-body text-sm text-slate-500">Belum ada aktivitas yang cocok.</p>
                            </div>
                        </div>
                    </div>

                    <div class="px-6 sm:px-7 py-4 border-t border-slate-200/80 flex flex-col sm:flex-row items-center justify-between gap-4">
                        <p class="font-body text-[13px] text-slate-500" x-text="paginationLabel()"></p>
                        <div class="flex items-center gap-3">
                            <div class="flex items-center gap-1.5" x-show="totalPages() > 1">
                                <button type="button" @click="prevPage()" :disabled="page === 1" class="w-8 h-8 rounded-full inline-flex items-center justify-center text-slate-400 hover:bg-slate-100 disabled:opacity-40 disabled:cursor-not-allowed cursor-pointer transition-colors">
                                    <iconify-icon icon="lucide:chevron-left" width="16" height="16" class="block"></iconify-icon>
                                </button>
                                <template x-for="p in pageNumbers()" :key="`page-${p}`">
                                    <button type="button" @click="goPage(p)"
                                        :class="p === page ? 'bg-[#1B3800] text-white border-[#1B3800]' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-50'"
                                        class="w-8 h-8 rounded-full border inline-flex items-center justify-center font-sans text-xs font-bold cursor-pointer transition-colors"
                                        x-text="p"></button>
                                </template>
                                <button type="button" @click="nextPage()" :disabled="page === totalPages()" class="w-8 h-8 rounded-full inline-flex items-center justify-center text-slate-400 hover:bg-slate-100 disabled:opacity-40 disabled:cursor-not-allowed cursor-pointer transition-colors">
                                    <iconify-icon icon="lucide:chevron-right" width="16" height="16" class="block"></iconify-icon>
                                </button>
                            </div>
                            <button type="button" @click="closeDetail()" class="px-6 py-2.5 rounded-full bg-[#94DD22] hover:bg-[#83CA10] text-[#1B3800] font-sans text-sm font-bold cursor-pointer transition-colors shadow-sm">Tutup</button>
                        </div>
                    </div>
                </div>
            </div>
        </template>
    </div>

    <script>
        function ownerProductivityReport() {
            return {
                details: {},
                selectedAccount: null,
                activeTab: 'all',
                detailSearch: '',
                page: 1,
                perPage: 5,
                detailTabs: [
                    { key: 'all', label: 'Semua' },
                    { key: 'transaksi', label: 'Transaksi' },
                    { key: 'perubahan', label: 'Perubahan' },
                    { key: 'sesi', label: 'Sesi' },
                ],
                init() {
                    const el = document.getElementById('owner-productivity-details');
                    if (el) {
                        try { this.details = JSON.parse(el.textContent || '{}'); } catch { this.details = {}; }
                    }
                },
                openDetail(id) {
                    const row = this.details[String(id)] || this.details[id] || null;
                    if (!row) return;
                    this.selectedAccount = { ...row, period_label: @js($periodLabel) };
                    this.activeTab = 'all';
                    this.detailSearch = '';
                    this.page = 1;
                },
                closeDetail() {
                    this.selectedAccount = null;
                },
                tabCount(key) {
                    if (!this.selectedAccount) return 0;
                    if (key === 'all') return (this.selectedAccount.activities || []).length;
                    return (this.selectedAccount.activities || []).filter(a => a.category === key).length;
                },
                filteredActivities() {
                    if (!this.selectedAccount) return [];
                    const q = (this.detailSearch || '').toLowerCase().trim();
                    return (this.selectedAccount.activities || []).filter(a => {
                        const matchTab = this.activeTab === 'all' ? true : a.category === this.activeTab;
                        const hay = `${a.aksi || ''} ${a.detail || ''} ${a.modul || ''} ${a.target || ''}`.toLowerCase();
                        const matchQ = q === '' ? true : hay.includes(q);
                        return matchTab && matchQ;
                    });
                },
                totalPages() {
                    return Math.max(1, Math.ceil(this.filteredActivities().length / this.perPage));
                },
                pageNumbers() {
                    const total = this.totalPages();
                    const pages = [];
                    for (let i = 1; i <= total; i++) pages.push(i);
                    return pages;
                },
                goPage(p) {
                    const total = this.totalPages();
                    this.page = Math.min(Math.max(1, p), total);
                },
                prevPage() { this.goPage(this.page - 1); },
                nextPage() { this.goPage(this.page + 1); },
                pagedActivities() {
                    const items = this.filteredActivities();
                    const total = this.totalPages();
                    if (this.page > total) this.page = total;
                    const start = (this.page - 1) * this.perPage;
                    return items.slice(start, start + this.perPage);
                },
                paginationLabel() {
                    const items = this.filteredActivities();
                    if (items.length === 0) return 'Menampilkan 0 aktivitas';
                    const total = this.totalPages();
                    if (this.page > total) this.page = total;
                    const start = (this.page - 1) * this.perPage + 1;
                    const end = Math.min(items.length, start + this.perPage - 1);
                    return `Menampilkan ${start}-${end} dari ${items.length} aktivitas`;
                }
            };
        }
    </script>
@endsection
