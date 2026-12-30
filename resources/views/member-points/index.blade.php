@extends(app(\App\Services\RolePermissionService::class)->layoutForUser(auth()->user(), 'layouts.superadmin'))

@php
    $kasirDate = $kasirDate ?? (\Carbon\Carbon::now('Asia/Jakarta')->locale('id')->translatedFormat('l, j F Y') . ' · Jl. Pinus Tinggi No. 27, Bogor');
    $members = $members ?? [];
    $summary = $summary ?? [
        'total_members' => 0,
        'total_active_points' => 0,
        'total_earned' => 0,
        'total_used' => 0,
    ];
    $pointRule = $pointRule ?? [
        'rupiah_per_point' => 100,
        'nominal_per_point' => 10000,
        'poin_diperoleh' => 1,
    ];
    $canAdjust = (bool) ($canAdjust ?? false);

    $config = [
        'members' => $members,
        'canAdjust' => $canAdjust,
    ];
@endphp

@section('title', 'Poin Member — Pangrango Space')

@section('content')
    <script type="application/json" id="member-points-config">@json($config)</script>

    <div
        x-data="{
            search: '',
            viewMode: 'table',
            page: 1,
            perPage: 5,
            members: [],
            canAdjust: false,
            toast: '',
            errorMsg: '',

            historyOpen: false,
            historyLoading: false,
            historyMember: null,
            mutations: [],

            adjustOpen: false,
            adjustSubmitting: false,
            adjustTarget: null,
            adjustDirection: 'add',
            adjustAmount: '',
            adjustReason: '',
            adjustError: '',

            init() {
                const el = document.getElementById('member-points-config');
                if (el) {
                    const cfg = JSON.parse(el.textContent || '{}');
                    this.members = Array.isArray(cfg.members) ? cfg.members : [];
                    this.canAdjust = Boolean(cfg.canAdjust);
                }
            },
            formatNumber(n) {
                return new Intl.NumberFormat('id-ID').format(Number(n) || 0);
            },
            formatRupiah(n) {
                return 'Rp ' + this.formatNumber(n);
            },
            get filtered() {
                const q = this.search.trim().toLowerCase();
                return this.members.filter((m) =>
                    !q || `${m.name} ${m.email} ${m.phone}`.toLowerCase().includes(q)
                );
            },
            get totalPages() {
                return Math.max(1, Math.ceil(this.filtered.length / this.perPage));
            },
            get paginated() {
                const safePage = Math.min(this.page, this.totalPages);
                const s = (safePage - 1) * this.perPage;
                return this.filtered.slice(s, s + this.perPage);
            },
            get rangeSummaryText() {
                const total = this.filtered.length;
                if (total === 0) return 'Menampilkan 0 member';
                const safePage = Math.min(this.page, this.totalPages);
                const start = (safePage - 1) * this.perPage + 1;
                const end = Math.min(safePage * this.perPage, total);
                return `Menampilkan ${start}\u2013${end} dari ${total} member`;
            },
            async openHistory(member) {
                this.historyOpen = true;
                this.historyLoading = true;
                this.historyMember = member;
                this.mutations = [];
                this.errorMsg = '';

                try {
                    const res = await fetch(member.history_url, {
                        headers: { 'Accept': 'application/json' },
                    });
                    const data = await res.json().catch(() => ({}));
                    if (res.ok && data.ok) {
                        this.mutations = Array.isArray(data.mutations) ? data.mutations : [];
                        if (data.member) {
                            this.historyMember = { ...member, total_poin: data.member.total_poin };
                        }
                    } else {
                        this.errorMsg = data.message || 'Gagal memuat riwayat mutasi poin.';
                    }
                } catch (_) {
                    this.errorMsg = 'Terjadi kesalahan jaringan saat memuat riwayat poin.';
                } finally {
                    this.historyLoading = false;
                }
            },
            openAdjust(member) {
                if (!this.canAdjust) return;
                this.adjustTarget = member;
                this.adjustDirection = 'add';
                this.adjustAmount = '';
                this.adjustReason = '';
                this.adjustError = '';
                this.adjustOpen = true;
            },
            async submitAdjust() {
                if (!this.adjustTarget || this.adjustSubmitting) return;
                const amount = parseInt(String(this.adjustAmount || '').replace(/\D+/g, ''), 10) || 0;
                if (amount < 1) {
                    this.adjustError = 'Masukkan jumlah poin minimal 1.';
                    return;
                }
                if (this.adjustReason.trim().length < 3) {
                    this.adjustError = 'Alasan penyesuaian minimal 3 karakter.';
                    return;
                }

                this.adjustSubmitting = true;
                this.adjustError = '';

                try {
                    const token = document.querySelector('meta[name=csrf-token]')?.content || '';
                    const res = await fetch(this.adjustTarget.adjust_url, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': token,
                        },
                        body: JSON.stringify({
                            direction: this.adjustDirection,
                            amount,
                            reason: this.adjustReason.trim(),
                        }),
                    });

                    const data = await res.json().catch(() => ({}));
                    if (!res.ok || !data.ok) {
                        const firstErr = data?.errors ? Object.values(data.errors).flat()[0] : null;
                        this.adjustError = firstErr || data.message || 'Gagal menyesuaikan poin member.';
                        return;
                    }

                    const idx = this.members.findIndex((m) => m.id === this.adjustTarget.id);
                    if (idx !== -1) {
                        const old = this.members[idx];
                        const delta = this.adjustDirection === 'add' ? amount : -amount;
                        const updated = {
                            ...old,
                            total_poin: data.total_poin,
                            available_poin: data.available_poin,
                            total_earned: delta > 0 ? old.total_earned + delta : old.total_earned,
                            total_used: delta < 0 ? old.total_used + Math.abs(delta) : old.total_used,
                            mutation_count: old.mutation_count + 1,
                        };
                        this.members[idx] = updated;
                        if (this.historyMember && this.historyMember.id === updated.id) {
                            this.historyMember = updated;
                            await this.openHistory(updated);
                        }
                    }

                    this.adjustOpen = false;
                    this.toast = data.message || 'Saldo poin member berhasil diperbarui.';
                    setTimeout(() => { this.toast = ''; }, 4000);
                } catch (_) {
                    this.adjustError = 'Terjadi gangguan jaringan saat menyimpan penyesuaian poin.';
                } finally {
                    this.adjustSubmitting = false;
                }
            }
        }"
        @keydown.escape.window="if (!adjustSubmitting && adjustOpen) { adjustOpen = false } else if (historyOpen) { historyOpen = false }"
        class="space-y-6"
    >
        {{-- Header --}}
        <div class="flex flex-col md:flex-row md:items-end justify-between gap-2">
            <div>
                <h1 class="font-sans text-2xl sm:text-3xl font-extrabold text-[#1B3800] tracking-tight">Poin Member</h1>
                <p class="mt-0.5 font-body text-xs sm:text-sm text-slate-500">
                    Lihat informasi saldo dan riwayat poin setiap member Pangrango Space.
                </p>
            </div>
            <p class="font-body text-xs text-slate-500 md:text-right shrink-0">
                {{ $kasirDate }}
            </p>
        </div>

        @if (session('success'))
            <div class="rounded-2xl border border-[#C3E69A] bg-lime-50 px-4 py-3 text-xs font-semibold text-[#1B3800]">
                {{ session('success') }}
            </div>
        @endif

        <div x-cloak x-show="errorMsg !== ''" class="rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-xs font-semibold text-red-700" x-text="errorMsg"></div>

        {{-- Kartu Daftar Member --}}
        <div class="rounded-3xl border border-slate-200 bg-white overflow-hidden shadow-2xs">
            {{-- Toolbar Daftar Member --}}
            <div class="p-5 sm:p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-3.5">
                <div>
                    <h2 class="font-sans text-base sm:text-lg font-extrabold text-[#1B3800]">Daftar Member</h2>
                    <p class="mt-0.5 font-body text-xs text-slate-500">
                        Pilih tombol Detail untuk melihat informasi saldo dan riwayat poin member.
                    </p>
                </div>

                <div class="flex flex-wrap sm:flex-nowrap items-center gap-2.5 w-full sm:w-auto shrink-0">
                    <div class="relative flex-1 sm:w-72">
                        <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none">
                            <iconify-icon icon="lucide:search" width="15" height="15" class="block"></iconify-icon>
                        </span>
                        <input
                            x-model="search"
                            @input="page = 1"
                            type="search"
                            placeholder="Cari nama, email, atau nomor HP..."
                            class="w-full pl-9 pr-4 py-2 rounded-full border border-slate-200 bg-[#F8FAF4] text-xs text-[#333333] placeholder:text-slate-400 focus:outline-none focus:bg-white focus:ring-2 focus:ring-[#94DD22]"
                        >
                    </div>
                    @include('partials.view-mode-toggle', ['model' => 'viewMode', 'label' => 'Tampilan daftar member'])
                </div>
            </div>

            {{-- Tabel Member --}}
            <div x-show="viewMode === 'table'" class="overflow-x-auto border-t border-slate-200/80">
                <table class="w-full text-left border-collapse min-w-[700px]">
                    <thead>
                        <tr class="bg-[#F4F6EE] text-[#1B3800] font-sans text-xs font-bold">
                            <th class="py-3.5 px-6 w-16">No.</th>
                            <th class="py-3.5 px-4">Nama Member</th>
                            <th class="py-3.5 px-4">Email</th>
                            <th class="py-3.5 px-4">Nomor HP</th>
                            <th class="py-3.5 px-4 text-right">Saldo Poin</th>
                            <th class="py-3.5 px-6 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200/80 font-body text-xs">
                        <template x-for="(m, idx) in paginated" :key="m.id">
                            <tr class="hover:bg-slate-50/70 transition-colors">
                                <td class="py-4 px-6 text-slate-500 font-medium" x-text="(Math.min(page, totalPages) - 1) * perPage + idx + 1"></td>
                                <td class="py-4 px-4 font-sans font-bold text-[#1B3800]" x-text="m.name"></td>
                                <td class="py-4 px-4 text-slate-600" x-text="m.email"></td>
                                <td class="py-4 px-4 text-slate-600 font-mono text-[11px]" x-text="m.phone"></td>
                                <td class="py-4 px-4 text-right font-sans font-extrabold text-[#1B3800]" x-text="formatNumber(m.total_poin)"></td>
                                <td class="py-4 px-6 text-right whitespace-nowrap">
                                    <button
                                        @click="openHistory(m)"
                                        type="button"
                                        class="inline-flex items-center gap-1.5 px-4 py-1.5 rounded-full bg-[#1B3800] hover:bg-[#274f02] text-white font-sans text-[11px] font-bold transition-colors cursor-pointer"
                                    >
                                        <iconify-icon icon="lucide:eye" width="13" height="13" class="block"></iconify-icon>
                                        <span>Detail</span>
                                    </button>
                                </td>
                            </tr>
                        </template>
                        <tr x-cloak x-show="paginated.length === 0">
                            <td colspan="6" class="py-10 px-6 text-center text-slate-400">
                                Belum ada data member pelanggan yang cocok.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            {{-- Mode Kartu Grid Member --}}
            <div x-cloak x-show="viewMode === 'grid'" class="border-t border-slate-200/80 p-5 sm:p-6 grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-4">
                <template x-for="(m, idx) in paginated" :key="`card-${m.id}`">
                    <article class="rounded-2xl border border-slate-200 bg-[#F9FAF6]/70 p-4 flex flex-col justify-between gap-3 hover:border-[#C3E69A] transition-colors">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <span class="text-[10px] font-mono font-bold text-slate-400" x-text="`#${(Math.min(page, totalPages) - 1) * perPage + idx + 1}`"></span>
                                <h3 class="font-sans text-sm font-extrabold text-[#1B3800] truncate" x-text="m.name"></h3>
                                <p class="text-[11px] text-slate-500 truncate mt-0.5" x-text="m.email"></p>
                                <p class="font-mono text-[11px] text-slate-600 mt-0.5" x-text="m.phone"></p>
                            </div>
                            <span class="px-3 py-1 rounded-full bg-[#D7F59E] text-[#1B3800] font-sans text-xs font-extrabold shrink-0" x-text="`${formatNumber(m.total_poin)} Poin`"></span>
                        </div>
                        <div class="pt-3 border-t border-slate-200/70 flex justify-end">
                            <button
                                @click="openHistory(m)"
                                type="button"
                                class="w-full inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-full bg-[#1B3800] hover:bg-[#274f02] text-white font-sans text-xs font-bold transition-all active:scale-95 cursor-pointer"
                            >
                                <iconify-icon icon="lucide:eye" width="13" height="13" class="block"></iconify-icon>
                                <span>Detail</span>
                            </button>
                        </div>
                    </article>
                </template>
                <div x-cloak x-show="paginated.length === 0" class="sm:col-span-2 xl:col-span-3 py-10 px-6 text-center text-xs text-slate-400">
                    Belum ada data member pelanggan yang cocok.
                </div>
            </div>

            {{-- Footer Pagination --}}
            <div class="bg-[#E5ECDA]/75 border-t border-slate-200/80 px-5 sm:px-6 py-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs text-slate-600">
                <span x-text="rangeSummaryText"></span>

                <div class="flex flex-wrap items-center gap-1.5">
                    <button
                        @click="if (page > 1) page--"
                        :disabled="page <= 1"
                        type="button"
                        class="h-8 px-3.5 rounded-full bg-white/90 border border-slate-200 text-[#1B3800] font-semibold disabled:opacity-45 disabled:cursor-not-allowed cursor-pointer hover:bg-white transition-colors"
                    >
                        Sebelumnya
                    </button>
                    <template x-for="p in totalPages" :key="p">
                        <button
                            @click="page = p"
                            :class="Math.min(page, totalPages) === p ? 'bg-[#1B3800] text-white border-[#1B3800]' : 'bg-white text-[#1B3800] border-slate-200 hover:bg-[#F4F6EE]'"
                            type="button"
                            class="w-8 h-8 aspect-square shrink-0 rounded-full border font-bold text-[11px] inline-flex items-center justify-center cursor-pointer transition-colors"
                            x-text="p"
                        ></button>
                    </template>
                    <button
                        @click="if (page < totalPages) page++"
                        :disabled="page >= totalPages"
                        type="button"
                        class="h-8 px-3.5 rounded-full bg-white border border-slate-200 text-[#1B3800] font-semibold disabled:opacity-45 disabled:cursor-not-allowed cursor-pointer hover:bg-[#F4F6EE] transition-colors"
                    >
                        Berikutnya
                    </button>
                </div>
            </div>
        </div>

        {{-- Modal Detail Saldo & Riwayat Mutasi Poin --}}
        <template x-teleport="body">
            <div x-cloak x-show="historyOpen" x-transition.opacity.duration.200ms class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/45 backdrop-blur-xs">
                <div @click.outside="if (!adjustOpen) historyOpen = false" class="w-full max-w-2xl rounded-3xl bg-white p-6 shadow-2xl space-y-4 max-h-[85vh] flex flex-col">
                    <div class="flex items-start justify-between gap-3 pb-3 border-b border-slate-100">
                        <div>
                            <h3 class="font-sans text-base sm:text-lg font-extrabold text-[#1B3800]" x-text="`Detail Poin — ${historyMember?.name || ''}`"></h3>
                            <p class="font-body text-xs text-slate-500 mt-0.5" x-text="`${historyMember?.email || '-'} · ${historyMember?.phone || '-'}`"></p>
                        </div>
                        <button @click="historyOpen = false" type="button" class="p-1.5 rounded-lg text-slate-500 hover:bg-slate-100 cursor-pointer">
                            <iconify-icon icon="lucide:x" width="18" height="18" class="block"></iconify-icon>
                        </button>
                    </div>

                    {{-- Ringkasan Saldo Member --}}
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                        <div class="rounded-2xl bg-[#1B3800] text-white p-3.5">
                            <span class="block text-[10px] text-slate-200">Saldo Poin</span>
                            <span class="mt-1 block font-sans text-lg font-extrabold text-[#94DD22]" x-text="`${formatNumber(historyMember?.total_poin || 0)} Poin`"></span>
                        </div>
                        <div class="rounded-2xl bg-[#F4F6EE] border border-slate-200/80 p-3.5">
                            <span class="block text-[10px] text-slate-500">Ditahan</span>
                            <span class="mt-1 block font-sans text-lg font-extrabold text-amber-700" x-text="`${formatNumber(historyMember?.held_poin || 0)} Poin`"></span>
                        </div>
                        <div class="rounded-2xl bg-[#F4F6EE] border border-[#C3E69A] p-3.5">
                            <span class="block text-[10px] text-slate-500">Poin Tersedia</span>
                            <span class="mt-1 block font-sans text-lg font-extrabold text-[#1B3800]" x-text="`${formatNumber(historyMember?.available_poin || 0)} Poin`"></span>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-2 text-[11px] text-slate-500">
                        <span>
                            Aturan aktif: Belanja Rp {{ number_format((int) $pointRule['nominal_per_point'], 0, ',', '.') }} = +{{ (int) $pointRule['poin_diperoleh'] }} Poin · 1 Poin = Rp {{ number_format((int) $pointRule['rupiah_per_point'], 0, ',', '.') }}
                        </span>
                        <button
                            x-show="canAdjust && historyMember"
                            @click="openAdjust(historyMember)"
                            type="button"
                            class="px-3.5 py-1.5 rounded-full bg-[#94DD22] hover:bg-[#83CA10] text-[#1B3800] font-sans text-[11px] font-extrabold cursor-pointer transition-colors"
                        >
                            Sesuaikan Poin
                        </button>
                    </div>

                    <div class="flex-1 min-h-0 overflow-y-auto space-y-2 pr-1 pt-1">
                        <p x-show="historyLoading" class="py-10 text-center text-xs text-slate-400">Memuat riwayat mutasi...</p>
                        <p x-show="!historyLoading && mutations.length === 0" class="py-10 text-center text-xs text-slate-400">Belum ada riwayat mutasi poin untuk member ini.</p>
                        <template x-for="mut in mutations" :key="mut.id">
                            <div class="rounded-2xl border border-slate-200 p-3.5 flex items-start justify-between gap-3 text-xs">
                                <div class="min-w-0">
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <span class="px-2 py-0.5 rounded-full bg-[#F4F6EE] text-[#1B3800] font-sans text-[10px] font-bold" x-text="mut.type_label"></span>
                                        <span x-show="mut.code !== '-'" class="font-mono text-[11px] font-semibold text-slate-600" x-text="mut.code"></span>
                                        <span class="text-[11px] text-slate-400" x-text="mut.date_label"></span>
                                    </div>
                                    <p class="mt-1 text-slate-700 font-medium" x-text="mut.description"></p>
                                    <p class="mt-0.5 text-[10px] text-slate-400" x-text="`Oleh: ${mut.actor}`"></p>
                                </div>
                                <span
                                    :class="mut.delta >= 0 ? 'text-emerald-700 bg-emerald-50 border-emerald-200' : 'text-red-700 bg-red-50 border-red-200'"
                                    class="px-2.5 py-1 rounded-full border font-sans text-xs font-extrabold shrink-0"
                                    x-text="mut.delta >= 0 ? `+${formatNumber(mut.delta)}` : formatNumber(mut.delta)"
                                ></span>
                            </div>
                        </template>
                    </div>
                </div>
            </div>
        </template>

        {{-- Modal Penyesuaian Poin --}}
        <template x-teleport="body">
            <div x-cloak x-show="adjustOpen" x-transition.opacity.duration.200ms class="fixed inset-0 z-[60] flex items-center justify-center p-4 bg-black/45 backdrop-blur-xs">
                <div @click.outside="if (!adjustSubmitting) adjustOpen = false" class="w-full max-w-md rounded-3xl bg-white p-6 shadow-2xl space-y-4">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <h3 class="font-sans text-base font-extrabold text-[#1B3800]">Sesuaikan Poin Member</h3>
                            <p class="font-body text-xs text-slate-500 mt-0.5" x-text="`${adjustTarget?.name || ''} · Saldo tersedia ${formatNumber(adjustTarget?.available_poin || 0)} poin`"></p>
                        </div>
                        <button @click="if (!adjustSubmitting) adjustOpen = false" type="button" class="p-1.5 rounded-lg text-slate-500 hover:bg-slate-100 cursor-pointer">
                            <iconify-icon icon="lucide:x" width="18" height="18" class="block"></iconify-icon>
                        </button>
                    </div>

                    <div class="grid grid-cols-2 gap-2">
                        <button
                            @click="adjustDirection = 'add'"
                            :class="adjustDirection === 'add' ? 'bg-[#D7F59E] border-[#94DD22] text-[#1B3800] font-extrabold' : 'bg-white border-slate-200 text-slate-600'"
                            type="button"
                            class="py-2.5 rounded-xl border font-sans text-xs cursor-pointer"
                        >
                            + Tambah Poin
                        </button>
                        <button
                            @click="adjustDirection = 'subtract'"
                            :class="adjustDirection === 'subtract' ? 'bg-red-50 border-red-300 text-red-700 font-extrabold' : 'bg-white border-slate-200 text-slate-600'"
                            type="button"
                            class="py-2.5 rounded-xl border font-sans text-xs cursor-pointer"
                        >
                            &minus; Kurangi Poin
                        </button>
                    </div>

                    <div>
                        <label class="block font-sans text-xs font-bold text-[#1B3800] mb-1">Jumlah Poin</label>
                        <input
                            x-model="adjustAmount"
                            type="text"
                            inputmode="numeric"
                            placeholder="Contoh: 10"
                            class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs font-bold text-[#1B3800] focus:outline-none focus:ring-2 focus:ring-[#94DD22]"
                        >
                    </div>

                    <div>
                        <label class="block font-sans text-xs font-bold text-[#1B3800] mb-1">Alasan Penyesuaian</label>
                        <textarea
                            x-model="adjustReason"
                            rows="2"
                            placeholder="Contoh: Bonus apresiasi / koreksi transaksi..."
                            class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs text-[#333333] focus:outline-none focus:ring-2 focus:ring-[#94DD22]"
                        ></textarea>
                    </div>

                    <div x-cloak x-show="adjustError !== ''" class="rounded-xl bg-red-50 border border-red-200 px-3.5 py-2.5 text-xs text-red-700 font-medium" x-text="adjustError"></div>

                    <div class="flex items-center justify-end gap-2 pt-1">
                        <button @click="adjustOpen = false" :disabled="adjustSubmitting" type="button" class="px-4 py-2 rounded-full border border-slate-200 text-slate-600 font-sans text-xs font-bold cursor-pointer">Batal</button>
                        <button @click="submitAdjust()" :disabled="adjustSubmitting" type="button" class="px-5 py-2 rounded-full bg-[#1B3800] hover:bg-[#274f02] text-white font-sans text-xs font-bold disabled:opacity-50 cursor-pointer" x-text="adjustSubmitting ? 'Menyimpan...' : 'Simpan Penyesuaian'"></button>
                    </div>
                </div>
            </div>
        </template>

        {{-- Toast --}}
        <template x-teleport="body">
            <div x-cloak x-show="toast !== ''" x-transition class="fixed bottom-5 right-5 z-50 px-5 py-3 rounded-2xl bg-[#1B3800] text-white font-sans text-xs font-bold shadow-lg flex items-center gap-2">
                <iconify-icon icon="lucide:check-circle-2" width="16" height="16" class="text-[#94DD22]"></iconify-icon>
                <span x-text="toast"></span>
            </div>
        </template>
    </div>
@endsection
