@extends($layout ?? app(\App\Services\RolePermissionService::class)->layoutForUser(auth()->user(), 'layouts.kasir'))

@php
    $members = $members ?? [];
    $summary = $summary ?? [
        'total_members' => 0,
        'active_members' => 0,
        'total_points' => 0,
        'nilai_per_poin' => 100,
    ];
@endphp

@section('title', 'Poin Member — Pangrango Space')

@section('content')
    <div
        x-data="{
            search: '',
            statusFilter: 'all',
            members: @js($members),
            get filteredMembers() {
                const q = this.search.trim().toLowerCase();
                return this.members.filter((m) => {
                    const matchStatus = this.statusFilter === 'all'
                        || (this.statusFilter === 'aktif' && m.status_aktif)
                        || (this.statusFilter === 'nonaktif' && !m.status_aktif);
                    const matchQuery = !q || `${m.nama} ${m.email} ${m.no_hp}`.toLowerCase().includes(q);
                    return matchStatus && matchQuery;
                });
            },
            formatNumber(n) {
                return new Intl.NumberFormat('id-ID').format(Number(n) || 0);
            },
            formatRupiah(n) {
                return 'Rp ' + new Intl.NumberFormat('id-ID').format(Number(n) || 0);
            }
        }"
        class="space-y-6 animate-fade-up"
    >
        {{-- Header --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-slate-200/80">
            <div>
                <h1 class="font-sans text-2xl sm:text-3xl font-extrabold text-[#1B3800] tracking-tight">
                    Poin Member
                </h1>
                <p class="mt-0.5 font-body text-xs sm:text-sm text-slate-600">
                    Daftar nama member pelanggan beserta total poin loyalitas yang dimiliki secara real-time dari database.
                </p>
            </div>

            <span class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-[#D7F59E] text-[#1B3800] font-sans text-xs font-extrabold self-start sm:self-center shrink-0">
                <iconify-icon icon="lucide:award" width="15" height="15" class="block"></iconify-icon>
                <span>{{ number_format((int) $summary['total_members'], 0, ',', '.') }} Member Terdaftar</span>
            </span>
        </div>

        {{-- Kartu Ringkasan --}}
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs">
                <div class="flex items-center justify-between gap-2">
                    <p class="font-body text-xs text-slate-500">Total Member</p>
                    <span class="w-8 h-8 rounded-xl bg-[#F4F6EE] text-[#1B3800] inline-flex items-center justify-center">
                        <iconify-icon icon="lucide:users" width="16" height="16" class="block"></iconify-icon>
                    </span>
                </div>
                <p class="mt-2 font-sans text-2xl font-extrabold text-[#1B3800]">
                    {{ number_format((int) $summary['total_members'], 0, ',', '.') }}
                </p>
                <p class="mt-1 font-body text-[11px] text-slate-500">
                    {{ number_format((int) $summary['active_members'], 0, ',', '.') }} akun aktif
                </p>
            </div>

            <div class="rounded-2xl border border-[#C3E69A] bg-[#F7FAF1] p-5 shadow-2xs">
                <div class="flex items-center justify-between gap-2">
                    <p class="font-body text-xs text-[#1B3800] font-semibold">Total Poin Seluruh Member</p>
                    <span class="w-8 h-8 rounded-xl bg-[#1B3800] text-[#94DD22] inline-flex items-center justify-center">
                        <iconify-icon icon="lucide:coins" width="16" height="16" class="block"></iconify-icon>
                    </span>
                </div>
                <p class="mt-2 font-sans text-2xl font-extrabold text-[#1B3800]">
                    {{ number_format((int) $summary['total_points'], 0, ',', '.') }} Poin
                </p>
                <p class="mt-1 font-body text-[11px] text-[#5b8e09] font-semibold">
                    Senilai Rp {{ number_format((int) $summary['total_points'] * (int) $summary['nilai_per_poin'], 0, ',', '.') }}
                </p>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs">
                <div class="flex items-center justify-between gap-2">
                    <p class="font-body text-xs text-slate-500">Nilai Tukar Aktif</p>
                    <span class="w-8 h-8 rounded-xl bg-[#F4F6EE] text-[#1B3800] inline-flex items-center justify-center">
                        <iconify-icon icon="lucide:badge-percent" width="16" height="16" class="block"></iconify-icon>
                    </span>
                </div>
                <p class="mt-2 font-sans text-2xl font-extrabold text-[#1B3800]">
                    Rp {{ number_format((int) $summary['nilai_per_poin'], 0, ',', '.') }}
                </p>
                <p class="mt-1 font-body text-[11px] text-slate-500">
                    Potongan per 1 poin loyalitas
                </p>
            </div>
        </div>

        {{-- Filter & Pencarian --}}
        <div class="rounded-2xl border border-slate-200 bg-white p-3.5 flex flex-col sm:flex-row items-stretch sm:items-center gap-3">
            <div class="relative flex-1">
                <span class="absolute left-4 top-1/2 -translate-y-1/2 text-slate-500 pointer-events-none">
                    <iconify-icon icon="lucide:search" width="16" height="16" class="block"></iconify-icon>
                </span>
                <input
                    x-model="search"
                    type="search"
                    placeholder="Cari nama member, email, atau nomor HP..."
                    class="w-full pl-10 pr-4 py-2.5 rounded-xl bg-[#F4F6EE] text-xs text-[#333333] placeholder:text-slate-500 focus:outline-none focus:ring-2 focus:ring-[#94DD22]"
                >
            </div>

            <div class="relative sm:w-44">
                <select
                    x-model="statusFilter"
                    class="w-full appearance-none pl-4 pr-9 py-2.5 rounded-xl bg-[#F4F6EE] font-sans text-xs font-semibold text-[#1B3800] focus:outline-none focus:ring-2 focus:ring-[#94DD22] cursor-pointer"
                >
                    <option value="all">Semua Status</option>
                    <option value="aktif">Aktif</option>
                    <option value="nonaktif">Nonaktif</option>
                </select>
                <span class="absolute right-3 top-1/2 -translate-y-1/2 text-[#1B3800] pointer-events-none">
                    <iconify-icon icon="lucide:chevron-down" width="15" height="15" class="block"></iconify-icon>
                </span>
            </div>
        </div>

        {{-- Tabel Daftar Poin Member --}}
        <div class="rounded-2xl border border-slate-200 bg-white overflow-x-auto shadow-2xs">
            <table class="w-full text-left border-collapse min-w-[640px]">
                <thead>
                    <tr class="bg-[#F4F6EE] text-[#1B3800] font-sans text-xs font-bold">
                        <th class="py-3.5 px-6 w-14">No</th>
                        <th class="py-3.5 px-4">Nama Member</th>
                        <th class="py-3.5 px-4">Kontak</th>
                        <th class="py-3.5 px-4">Status</th>
                        <th class="py-3.5 px-6 text-right">Total Poin Dimiliki</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 font-body text-xs">
                    <template x-for="(member, index) in filteredMembers" :key="member.id">
                        <tr class="hover:bg-[#F7FAF1]/60 transition-colors">
                            <td class="py-4 px-6 font-mono text-xs text-slate-500" x-text="index + 1"></td>
                            <td class="py-4 px-4">
                                <div class="flex items-center gap-3">
                                    <span
                                        class="w-8 h-8 rounded-full bg-[#1B3800] text-[#94DD22] font-sans text-xs font-extrabold inline-flex items-center justify-center shrink-0"
                                        x-text="(member.nama || 'M').slice(0, 1).toUpperCase()"
                                    ></span>
                                    <div class="min-w-0">
                                        <p class="font-sans text-sm font-bold text-[#1B3800] truncate" x-text="member.nama"></p>
                                        <p x-show="member.poin_ditahan > 0" class="font-body text-[11px] text-amber-700 mt-0.5" x-text="`${formatNumber(member.poin_ditahan)} poin sedang ditahan · Tersedia ${formatNumber(member.poin_tersedia)} poin`"></p>
                                    </div>
                                </div>
                            </td>
                            <td class="py-4 px-4">
                                <p class="font-body text-xs text-slate-700" x-text="member.email"></p>
                                <p class="font-body text-[11px] text-slate-400 mt-0.5" x-text="member.no_hp"></p>
                            </td>
                            <td class="py-4 px-4">
                                <span
                                    :class="member.status_aktif ? 'bg-[#D7F59E] text-[#1B3800]' : 'bg-slate-100 text-slate-500'"
                                    class="px-3 py-1 rounded-full text-[11px] font-bold"
                                    x-text="member.status_aktif ? 'Aktif' : 'Nonaktif'"
                                ></span>
                            </td>
                            <td class="py-4 px-6 text-right">
                                <span class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full bg-[#F4F6EE] border border-[#C3E69A] font-sans text-sm font-extrabold text-[#1B3800]">
                                    <iconify-icon icon="lucide:award" width="14" height="14" class="text-[#5b8e09] shrink-0"></iconify-icon>
                                    <span x-text="`${formatNumber(member.total_poin)} Poin`"></span>
                                </span>
                                <p class="font-body text-[11px] text-slate-500 mt-1" x-text="`Senilai ${formatRupiah(member.nilai_rupiah)}`"></p>
                            </td>
                        </tr>
                    </template>

                    <tr x-cloak x-show="filteredMembers.length === 0">
                        <td colspan="5" class="py-10 px-6 text-center text-slate-400">
                            <span x-show="members.length === 0">Belum ada data member terdaftar di database.</span>
                            <span x-show="members.length > 0">Tidak ada member yang cocok dengan pencarian Anda.</span>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
@endsection
