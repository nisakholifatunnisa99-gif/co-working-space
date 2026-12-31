@extends(app(\App\Services\RolePermissionService::class)->layoutForUser(auth()->user(), 'layouts.owner'))

@php
    $approvals = $approvals ?? [];
    $permService = app(\App\Services\RolePermissionService::class);
    $userRole = (string) (auth()->user()?->peran ?? \App\Models\Pengguna::PERAN_OWNER);
    $canApproveChanges = $permService->hasRoutePermission(
        $userRole,
        ['persetujuan_perubahan'],
        ['R', 'A'],
        [\App\Models\Pengguna::PERAN_OWNER],
        ['A']
    );
    $approvalsConfig = [
        'approvals' => $approvals,
    ];
@endphp

@section('title', 'Persetujuan Perubahan Data Admin — Pangrango Space')

@section('content')
    <script type="application/json" id="owner-approvals-config">@json($approvalsConfig)</script>

    <div x-data="ownerApprovals()" @keydown.escape.window="closeModals()" class="space-y-6">

        {{-- Flash Messages --}}
        @if (session('success'))
            <div class="rounded-2xl border border-[#C3E69A] bg-lime-50 px-4 py-3 text-xs font-body font-semibold text-[#1B3800] flex items-center gap-2">
                <iconify-icon icon="lucide:check-circle-2" width="16" height="16" class="text-emerald-700 shrink-0"></iconify-icon>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @if ($errors->any())
            <div class="rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-xs font-body font-semibold text-red-700">
                {{ $errors->first() }}
            </div>
        @endif

        {{-- Header --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-slate-200/80">
            <div>
                <h1 class="font-sans text-2xl sm:text-3xl font-extrabold text-[#1B3800] tracking-tight">Persetujuan Perubahan Data Admin</h1>
                <p class="mt-0.5 font-body text-xs text-slate-500">
                    Tinjau perbandingan field sebelum menyetujui atau menolak pengajuan Admin. Penolakan wajib disertai alasan.
                </p>
            </div>

            <div class="flex items-center gap-2.5 self-start sm:self-auto shrink-0">
                <span
                    class="px-4 py-1.5 rounded-full bg-orange-100 text-orange-700 font-sans text-xs font-bold"
                    x-text="`${pendingCount} Menunggu Keputusan`"
                ></span>
                @include('partials.view-mode-toggle', ['model' => 'viewMode', 'label' => 'Tampilan perbandingan perubahan'])
            </div>
        </div>

        {{-- Filter Bar --}}
        <div class="grid grid-cols-2 lg:grid-cols-12 gap-2.5 sm:gap-3">
            <div class="relative col-span-2 lg:col-span-4">
                <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none">
                    <iconify-icon icon="lucide:search" width="15" height="15" class="block"></iconify-icon>
                </span>
                <input
                    x-model="search"
                    @input="page = 1"
                    type="search"
                    placeholder="Cari kode, ringkasan, atau pengaju..."
                    class="w-full pl-9 pr-4 py-2.5 rounded-xl bg-[#F4F6EE] text-xs text-[#333333] placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-[#94DD22]"
                >
            </div>

            <div class="lg:col-span-2">
                <select x-model="statusFilter" @change="page = 1" class="w-full px-3.5 py-2.5 rounded-xl bg-[#F4F6EE] font-sans text-xs font-semibold text-[#1B3800] focus:outline-none focus:ring-2 focus:ring-[#94DD22]">
                    <option value="all">Semua Status</option>
                    <option value="Pending">Pending</option>
                    <option value="Disetujui">Disetujui</option>
                    <option value="Ditolak">Ditolak</option>
                </select>
            </div>

            <div class="lg:col-span-2">
                <select x-model="typeFilter" @change="page = 1" class="w-full px-3.5 py-2.5 rounded-xl bg-[#F4F6EE] font-sans text-xs font-semibold text-[#1B3800] focus:outline-none focus:ring-2 focus:ring-[#94DD22]">
                    <option value="all">Semua Jenis Data</option>
                    <option value="Ruangan">Ruangan</option>
                    <option value="Menu">Menu</option>
                    <option value="Paket">Paket</option>
                    <option value="Fasilitas">Fasilitas</option>
                    <option value="Akun">Akun</option>
                </select>
            </div>

            <div class="lg:col-span-2">
                <input x-model="dateFilter" @change="page = 1" type="date" class="w-full px-3.5 py-2.5 rounded-xl bg-[#F4F6EE] text-xs text-[#333333]">
            </div>

            <div class="lg:col-span-2">
                <select x-model.number="perPage" @change="page = 1" class="w-full px-3.5 py-2.5 rounded-xl bg-[#F4F6EE] font-sans text-xs font-semibold text-[#1B3800]">
                    <option :value="10">10 / halaman</option>
                    <option :value="5">5 / halaman</option>
                    <option :value="25">25 / halaman</option>
                </select>
            </div>
        </div>

        {{-- Daftar Kartu Pengajuan --}}
        <div class="space-y-4">
            <template x-for="item in paginated" :key="item.code">
                <article class="rounded-2xl border border-slate-200 bg-white p-5 sm:p-6 space-y-4">
                    <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-2">
                        <div>
                            <p class="font-mono text-[11px] font-semibold text-slate-500">
                                <span class="text-[#1B3800] font-bold" x-text="item.code"></span>
                                &middot;
                                <span x-text="`${item.data_type} (${item.action})`"></span>
                                &middot;
                                <span x-text="`Pengaju: ${item.requester}`"></span>
                                &middot;
                                <span x-text="item.timestamp"></span>
                            </p>
                            <h2 class="mt-1.5 font-sans text-base sm:text-lg font-extrabold text-[#1B3800]" x-text="item.title"></h2>
                            <p class="mt-1 font-body text-xs text-slate-600" x-text="`Alasan Admin: ${item.reason}`"></p>
                            <p
                                x-show="item.status !== 'Pending' && item.reviewer"
                                class="mt-1 font-body text-[11px] text-slate-500"
                                x-text="`Diputuskan oleh ${item.reviewer}${item.decided_at ? ' · ' + item.decided_at : ''}`"
                            ></p>
                        </div>

                        <span
                            :class="{
                                'text-amber-700 bg-orange-50 border-orange-200': item.status === 'Pending',
                                'text-[#1B3800] bg-[#D7F59E] border-[#94DD22]': item.status === 'Disetujui',
                                'text-red-700 bg-red-50 border-red-200': item.status === 'Ditolak'
                            }"
                            class="self-start px-3 py-1 rounded-full border font-sans text-[11px] font-bold shrink-0"
                            x-text="item.status"
                        ></span>
                    </div>

                    {{-- Tabel Perbandingan Field --}}
                    <div x-show="viewMode === 'table'" class="rounded-xl border border-slate-200 overflow-x-auto">
                        <table class="w-full text-left border-collapse min-w-[520px]">
                            <thead>
                                <tr class="bg-[#F4F6EE] text-[#1B3800] font-sans text-xs font-bold">
                                    <th class="py-2.5 px-4 w-1/3">Field</th>
                                    <th class="py-2.5 px-4 w-1/3">Data Lama</th>
                                    <th class="py-2.5 px-4 w-1/3">Data Baru</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-200 font-body text-xs">
                                <template x-for="diff in item.diffs" :key="diff.field">
                                    <tr :class="diff.changed ? 'bg-[#EEFAD9]' : 'bg-white'">
                                        <td class="py-2.5 px-4 font-mono font-bold text-[#1B3800]" x-text="diff.field"></td>
                                        <td class="py-2.5 px-4 text-slate-600" x-text="diff.old"></td>
                                        <td class="py-2.5 px-4 font-semibold text-[#1B3800]" x-text="diff.new"></td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>

                    {{-- Mode Kartu Grid Perbandingan Field --}}
                    <div x-cloak x-show="viewMode === 'grid'" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2.5">
                        <template x-for="diff in item.diffs" :key="`card-${diff.field}`">
                            <div :class="diff.changed ? 'border-[#C3E69A] bg-[#EEFAD9]/70' : 'border-slate-200 bg-[#F9FAF6]'" class="rounded-xl border p-3 space-y-1.5 font-body text-xs">
                                <p class="font-mono font-bold text-[#1B3800]" x-text="diff.field"></p>
                                <div class="text-[11px] text-slate-500">
                                    <span class="font-semibold">Lama:</span>
                                    <span x-text="diff.old"></span>
                                </div>
                                <div class="text-[11px]" :class="diff.changed ? 'font-bold text-[#1B3800]' : 'text-slate-700'">
                                    <span class="font-semibold">Baru:</span>
                                    <span x-text="diff.new"></span>
                                </div>
                            </div>
                        </template>
                    </div>

                    {{-- Catatan Penolakan (Jika Ditolak) --}}
                    <div x-show="item.status === 'Ditolak' && (item.reject_note || item.decision_note)" class="rounded-xl bg-red-50 border border-red-200 px-4 py-2.5 font-body text-xs text-red-700">
                        <span class="font-bold">Alasan Penolakan Owner:</span>
                        <span x-text="item.reject_note || item.decision_note"></span>
                    </div>

                    {{-- Catatan Persetujuan Opsional (Jika Disetujui dan Ada Catatan) --}}
                    <div x-show="item.status === 'Disetujui' && item.decision_note" class="rounded-xl bg-lime-50 border border-[#C3E69A] px-4 py-2.5 font-body text-xs text-[#1B3800]">
                        <span class="font-bold">Catatan Owner:</span>
                        <span x-text="item.decision_note"></span>
                    </div>

                    {{-- Tombol Aksi --}}
                    @if ($canApproveChanges)
                        <div x-show="item.status === 'Pending'" class="grid grid-cols-1 sm:flex sm:flex-wrap items-center gap-2.5 pt-1">
                            <button
                                @click="openApprove(item)"
                                type="button"
                                class="w-full sm:w-auto text-center px-5 py-2.5 sm:py-2 rounded-full bg-[#94DD22] hover:bg-[#83CA10] text-[#1B3800] font-sans text-xs font-extrabold transition-colors cursor-pointer"
                            >
                                Setujui &amp; Terapkan Data
                            </button>
                            <button
                                @click="openReject(item)"
                                type="button"
                                class="w-full sm:w-auto text-center px-5 py-2.5 sm:py-2 rounded-full border border-red-200 hover:bg-red-50 text-red-600 font-sans text-xs font-bold transition-colors cursor-pointer"
                            >
                                Tolak Perubahan
                            </button>
                        </div>
                    @endif
                </article>
            </template>

            <div x-cloak x-show="paginated.length === 0" class="rounded-2xl border border-dashed border-slate-300 bg-[#F4F6EE]/50 p-10 text-center font-body text-xs text-slate-500">
                <span x-text="approvals.length === 0 ? 'Belum ada pengajuan perubahan di database.' : 'Tidak ada pengajuan perubahan yang cocok dengan filter.'"></span>
            </div>
        </div>

        {{-- Pagination Card --}}
        <div class="rounded-2xl border border-slate-200 bg-white px-5 py-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs text-slate-500">
            <span x-text="rangeLabel"></span>
            <div class="flex items-center gap-1.5">
                <button @click="if (page > 1) page--" :disabled="page === 1" type="button" class="px-3.5 py-1.5 rounded-full border border-slate-200 text-[#1B3800] font-semibold disabled:opacity-40 cursor-pointer">&lt; Sebelumnya</button>
                <template x-for="p in totalPages" :key="p">
                    <button @click="page = p" :class="page === p ? 'bg-[#1B3800] text-white border-[#1B3800]' : 'bg-white text-[#1B3800] border-slate-200'" type="button" class="w-8 h-8 rounded-full border font-bold cursor-pointer" x-text="p"></button>
                </template>
                <button @click="if (page < totalPages) page++" :disabled="page === totalPages" type="button" class="px-3.5 py-1.5 rounded-full border border-slate-200 text-[#1B3800] font-semibold disabled:opacity-40 cursor-pointer">Berikutnya &gt;</button>
            </div>
        </div>

        {{-- Modal Konfirmasi Setujui Perubahan --}}
        <template x-teleport="body">
            <div x-cloak x-show="approveModal !== null" x-transition.opacity.duration.200ms class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/45 backdrop-blur-xs">
                <div x-show="approveModal !== null" x-transition.scale.95.duration.220ms @click.outside="closeModals()" class="w-full max-w-md rounded-3xl bg-white p-6 shadow-xl space-y-4">
                    <div class="flex items-center justify-between">
                        <h3 class="font-sans text-base font-extrabold text-[#1B3800]">Setujui &amp; Terapkan Perubahan?</h3>
                        <button @click="closeModals()" :disabled="submitting" type="button" class="text-slate-400 hover:text-slate-700 disabled:opacity-50 cursor-pointer">
                            <iconify-icon icon="lucide:x" width="18" height="18" class="block"></iconify-icon>
                        </button>
                    </div>

                    <p class="font-body text-xs text-slate-600" x-text="approveModal ? `Pengajuan ${approveModal.code}: ${approveModal.title}` : ''"></p>
                    <p class="rounded-xl bg-[#F4F6EE] border border-[#C3E69A]/70 px-3.5 py-2.5 font-body text-[11px] text-[#1B3800]">
                        Data akan langsung diterapkan ke database dan (untuk ruangan/menu/paket baru) otomatis diaktifkan agar tampil di katalog pelanggan.
                    </p>

                    <div x-show="modalError !== ''" class="rounded-xl bg-red-50 border border-red-200 px-3.5 py-2.5 text-xs font-semibold text-red-700" x-text="modalError"></div>

                    <form @submit.prevent="confirmApprove()" class="space-y-4">
                        <div>
                            <label class="block font-sans text-xs font-bold text-[#1B3800] mb-1.5">
                                Catatan Owner <span class="font-normal text-slate-400">(opsional)</span>
                            </label>
                            <textarea
                                x-model="approveNote"
                                maxlength="255"
                                rows="2"
                                placeholder="Contoh: Disetujui, silakan promosikan mulai minggu ini..."
                                class="w-full px-4 py-2.5 rounded-xl bg-[#F4F6EE] border border-slate-200 text-xs text-[#1B3800] focus:outline-none focus:ring-2 focus:ring-[#94DD22]"
                            ></textarea>
                        </div>

                        <div class="flex items-center justify-end gap-2">
                            <button @click="closeModals()" :disabled="submitting" type="button" class="px-4 py-2 rounded-full border border-slate-200 font-sans text-xs font-bold text-[#1B3800] disabled:opacity-50 cursor-pointer">Batal</button>
                            <button
                                type="submit"
                                :disabled="submitting"
                                class="px-5 py-2 rounded-full bg-[#94DD22] hover:bg-[#83CA10] font-sans text-xs font-extrabold text-[#1B3800] disabled:opacity-60 cursor-pointer"
                                x-text="submitting ? 'Memproses...' : 'Ya, Setujui & Terapkan'"
                            ></button>
                        </div>
                    </form>
                </div>
            </div>
        </template>

        {{-- Modal Alasan Penolakan --}}
        <template x-teleport="body">
            <div x-cloak x-show="rejectModal !== null" x-transition.opacity.duration.200ms class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/45 backdrop-blur-xs">
                <div x-show="rejectModal !== null" x-transition.scale.95.duration.220ms @click.outside="closeModals()" class="w-full max-w-md rounded-3xl bg-white p-6 shadow-xl space-y-4">
                    <div class="flex items-center justify-between">
                        <h3 class="font-sans text-base font-extrabold text-[#1B3800]">Tolak Pengajuan Perubahan</h3>
                        <button @click="closeModals()" :disabled="submitting" type="button" class="text-slate-400 hover:text-slate-700 disabled:opacity-50 cursor-pointer">
                            <iconify-icon icon="lucide:x" width="18" height="18" class="block"></iconify-icon>
                        </button>
                    </div>

                    <p class="font-body text-xs text-slate-600" x-text="rejectModal ? `Pengajuan ${rejectModal.code}: ${rejectModal.title}` : ''"></p>

                    <div x-show="modalError !== ''" class="rounded-xl bg-red-50 border border-red-200 px-3.5 py-2.5 text-xs font-semibold text-red-700" x-text="modalError"></div>

                    <form @submit.prevent="confirmReject()" class="space-y-4">
                        <div>
                            <label class="block font-sans text-xs font-bold text-[#1B3800] mb-1.5">Alasan Penolakan (Wajib)</label>
                            <textarea
                                x-model="rejectReason"
                                required
                                minlength="3"
                                maxlength="255"
                                rows="3"
                                placeholder="Tuliskan alasan penolakan untuk Admin..."
                                class="w-full px-4 py-2.5 rounded-xl bg-[#F4F6EE] border border-slate-200 text-xs text-[#1B3800] focus:outline-none focus:ring-2 focus:ring-red-400"
                            ></textarea>
                            <p class="mt-1 font-body text-[11px] text-slate-400">Minimal 3 karakter, maksimal 255 karakter. Alasan akan tampil di Riwayat Pengajuan Admin.</p>
                        </div>

                        <div class="flex items-center justify-end gap-2">
                            <button @click="closeModals()" :disabled="submitting" type="button" class="px-4 py-2 rounded-full border border-slate-200 font-sans text-xs font-bold text-[#1B3800] disabled:opacity-50 cursor-pointer">Batal</button>
                            <button
                                type="submit"
                                :disabled="submitting"
                                class="px-5 py-2 rounded-full bg-red-600 hover:bg-red-700 font-sans text-xs font-extrabold text-white disabled:opacity-60 cursor-pointer"
                                x-text="submitting ? 'Memproses...' : 'Konfirmasi Tolak'"
                            ></button>
                        </div>
                    </form>
                </div>
            </div>
        </template>

        {{-- Toast Notifikasi --}}
        <div
            x-cloak
            x-show="toast !== ''"
            x-transition
            class="fixed bottom-5 right-5 z-50 px-5 py-3 rounded-2xl bg-[#1B3800] text-white font-sans text-xs font-bold shadow-lg flex items-center gap-2"
        >
            <iconify-icon icon="lucide:check-circle-2" width="16" height="16" class="text-[#94DD22]"></iconify-icon>
            <span x-text="toast"></span>
        </div>
    </div>

    <script>
        function ownerApprovals() {
            return {
                search: '',
                viewMode: 'table',
                statusFilter: 'all',
                typeFilter: 'all',
                dateFilter: '',
                page: 1,
                perPage: 10,
                approvals: [],
                approveModal: null,
                approveNote: '',
                rejectModal: null,
                rejectReason: '',
                submitting: false,
                modalError: '',
                toast: '',
                init() {
                    const el = document.getElementById('owner-approvals-config');
                    if (el) {
                        const cfg = JSON.parse(el.textContent || '{}');
                        this.approvals = Array.isArray(cfg.approvals) ? cfg.approvals : [];
                    }
                },
                get pendingCount() {
                    return this.approvals.filter((a) => a.status === 'Pending').length;
                },
                get filtered() {
                    const q = this.search.trim().toLowerCase();
                    return this.approvals.filter((a) =>
                        (this.statusFilter === 'all' || a.status === this.statusFilter) &&
                        (this.typeFilter === 'all' || a.data_type === this.typeFilter) &&
                        (!this.dateFilter || a.date === this.dateFilter) &&
                        (!q || `${a.code} ${a.title} ${a.requester} ${a.data_type} ${a.reason}`.toLowerCase().includes(q))
                    );
                },
                get totalPages() {
                    return Math.max(1, Math.ceil(this.filtered.length / this.perPage));
                },
                get paginated() {
                    const start = (this.page - 1) * this.perPage;
                    return this.filtered.slice(start, start + this.perPage);
                },
                get rangeLabel() {
                    if (this.filtered.length === 0) return 'Menampilkan 0 dari 0 data';
                    const start = (this.page - 1) * this.perPage + 1;
                    const end = Math.min(this.filtered.length, start + this.perPage - 1);
                    return `Menampilkan ${start}–${end} dari ${this.filtered.length} data`;
                },
                openApprove(item) {
                    this.modalError = '';
                    this.approveNote = '';
                    this.approveModal = item;
                },
                openReject(item) {
                    this.modalError = '';
                    this.rejectReason = '';
                    this.rejectModal = item;
                },
                closeModals() {
                    if (this.submitting) return;
                    this.approveModal = null;
                    this.approveNote = '';
                    this.rejectModal = null;
                    this.rejectReason = '';
                    this.modalError = '';
                },
                syncSidebarBadge(count) {
                    const numeric = Number(count) || 0;
                    document.querySelectorAll('[data-pending-approval-badge]').forEach((badge) => {
                        if (numeric > 0) {
                            badge.textContent = String(numeric);
                            badge.classList.remove('hidden');
                            badge.classList.add('inline-flex');
                        } else {
                            badge.textContent = '';
                            badge.classList.remove('inline-flex');
                            badge.classList.add('hidden');
                        }
                    });
                },
                replaceApproval(updated) {
                    if (!updated || !updated.code) return;
                    const idx = this.approvals.findIndex((a) => a.code === updated.code);
                    if (idx !== -1) {
                        this.approvals.splice(idx, 1, updated);
                    }
                },
                async confirmApprove() {
                    if (!this.approveModal || this.submitting) return;
                    this.submitting = true;
                    this.modalError = '';

                    try {
                        const res = await fetch(this.approveModal.approve_url, {
                            method: 'PATCH',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content || ''
                            },
                            body: JSON.stringify({
                                catatan_keputusan: this.approveNote.trim()
                            })
                        });

                        const data = await res.json().catch(() => ({}));
                        if (!res.ok || !data.ok) {
                            const firstErr = data?.errors ? Object.values(data.errors).flat()[0] : null;
                            this.modalError = firstErr || data.message || 'Gagal menyetujui pengajuan perubahan.';
                            return;
                        }

                        this.replaceApproval(data.approval);
                        this.syncSidebarBadge(data.pending_count ?? this.pendingCount);
                        const msg = data.message || `Pengajuan ${this.approveModal.code} disetujui dan diterapkan.`;
                        this.approveModal = null;
                        this.approveNote = '';
                        this.modalError = '';
                        this.showToast(msg);
                    } catch (e) {
                        this.modalError = 'Terjadi kesalahan jaringan saat menyetujui pengajuan.';
                    } finally {
                        this.submitting = false;
                    }
                },
                async confirmReject() {
                    if (!this.rejectModal || this.submitting) return;
                    const trimmed = this.rejectReason.trim();
                    if (trimmed.length < 3) {
                        this.modalError = 'Alasan penolakan minimal 3 karakter.';
                        return;
                    }

                    this.submitting = true;
                    this.modalError = '';

                    try {
                        const res = await fetch(this.rejectModal.reject_url, {
                            method: 'PATCH',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content || ''
                            },
                            body: JSON.stringify({
                                alasan_penolakan: trimmed
                            })
                        });

                        const data = await res.json().catch(() => ({}));
                        if (!res.ok || !data.ok) {
                            const firstErr = data?.errors ? Object.values(data.errors).flat()[0] : null;
                            this.modalError = firstErr || data.message || 'Gagal menolak pengajuan perubahan.';
                            return;
                        }

                        this.replaceApproval(data.approval);
                        this.syncSidebarBadge(data.pending_count ?? this.pendingCount);
                        const msg = data.message || `Pengajuan ${this.rejectModal.code} ditolak.`;
                        this.rejectModal = null;
                        this.rejectReason = '';
                        this.modalError = '';
                        this.showToast(msg);
                    } catch (e) {
                        this.modalError = 'Terjadi kesalahan jaringan saat menolak pengajuan.';
                    } finally {
                        this.submitting = false;
                    }
                },
                showToast(msg) {
                    this.toast = msg;
                    setTimeout(() => { this.toast = ''; }, 3500);
                },
            };
        }
    </script>
@endsection
