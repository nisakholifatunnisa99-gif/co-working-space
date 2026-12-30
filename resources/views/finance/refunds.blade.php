@extends(app(\App\Services\RolePermissionService::class)->layoutForUser(auth()->user(), 'layouts.finance'))

@php
    $refunds = $refunds ?? [];
    $permService = app(\App\Services\RolePermissionService::class);
    $userRole = (string) (auth()->user()?->peran ?? \App\Models\Pengguna::PERAN_FINANCE);
    $canApproveRefund = $permService->hasPermission($userRole, 'daftar_refund', 'A');
    $refundsConfig = [
        'refunds' => $refunds,
    ];
@endphp

@section('title', 'Daftar Refund — Finance Pangrango Space')

@section('content')
    <script type="application/json" id="finance-refunds-config">@json($refundsConfig)</script>

    <div
        x-data="{
            status: 'all',
            viewMode: 'table',
            dateStart: '',
            dateEnd: '',
            search: '',
            page: 1,
            perPage: 10,
            selectedRefund: null,
            modal: null,
            rejectNote: '',
            approveNote: '',
            submitting: false,
            modalError: '',
            toast: '',
            refunds: [],
            init() {
                const el = document.getElementById('finance-refunds-config');
                if (el) {
                    const cfg = JSON.parse(el.textContent || '{}');
                    this.refunds = Array.isArray(cfg.refunds) ? cfg.refunds : [];
                }
            },
            formatRupiah(n) {
                return 'Rp ' + new Intl.NumberFormat('id-ID').format(Number(n) || 0);
            },
            statusBadge(s) {
                if (s === 'Disetujui' || s === 'Berhasil') return 'bg-[#D7F59E] text-[#1B3800]';
                if (s === 'Diproses') return 'bg-sky-100 text-sky-800';
                if (s === 'Ditolak' || s === 'Gagal') return 'bg-red-100 text-red-700';
                return 'bg-orange-100 text-orange-800';
            },
            get dateRangeError() {
                if (this.dateStart && this.dateEnd && this.dateEnd < this.dateStart) {
                    return 'Tanggal akhir tidak boleh lebih awal dari tanggal mulai.';
                }
                return '';
            },
            get filtered() {
                if (this.dateRangeError !== '') return [];
                const q = this.search.trim().toLowerCase();
                return this.refunds.filter((r) =>
                    (this.status === 'all' || r.status === this.status) &&
                    (!q || `${r.id} ${r.tx} ${r.customer} ${r.reason}`.toLowerCase().includes(q)) &&
                    (!this.dateStart || r.date >= this.dateStart) &&
                    (!this.dateEnd || r.date <= this.dateEnd)
                );
            },
            get totalPages() {
                return Math.max(1, Math.ceil(this.filtered.length / this.perPage));
            },
            get paginated() {
                const s = (this.page - 1) * this.perPage;
                return this.filtered.slice(s, s + this.perPage);
            },
            toggleDetail(item) {
                if (this.selectedRefund && this.selectedRefund.id === item.id) {
                    this.selectedRefund = null;
                    return;
                }
                this.selectedRefund = item;
                this.$nextTick(() => {
                    this.$refs.detailPanel?.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                });
            },
            openModal(action, item) {
                this.modal = { action, item };
                this.rejectNote = '';
                this.approveNote = '';
                this.modalError = '';
            },
            closeModal() {
                if (this.submitting) return;
                this.modal = null;
                this.rejectNote = '';
                this.approveNote = '';
                this.modalError = '';
            },
            async confirmDecision() {
                if (!this.modal || this.submitting) return;
                const { action, item } = this.modal;
                this.modalError = '';

                if (action === 'reject') {
                    const trimmed = this.rejectNote.trim();
                    if (trimmed.length < 3) {
                        this.modalError = 'Alasan penolakan refund wajib diisi (minimal 3 karakter).';
                        return;
                    }
                }

                const url = action === 'approve' ? item.approve_url : item.reject_url;
                const payload = action === 'approve'
                    ? { catatan_keputusan: this.approveNote.trim() }
                    : { alasan_ditolak: this.rejectNote.trim() };

                this.submitting = true;
                try {
                    const res = await fetch(url, {
                        method: 'PATCH',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content || ''
                        },
                        body: JSON.stringify(payload)
                    });

                    const data = await res.json().catch(() => ({}));
                    if (!res.ok || !data.ok) {
                        const firstErr = data?.errors ? Object.values(data.errors).flat()[0] : null;
                        this.modalError = firstErr || data.message || 'Gagal memproses keputusan refund.';
                        return;
                    }

                    if (data.refund) {
                        const idx = this.refunds.findIndex((r) => r.refund_id === data.refund.refund_id || r.id === data.refund.id);
                        if (idx !== -1) {
                            this.refunds.splice(idx, 1, data.refund);
                        }
                        if (this.selectedRefund && (this.selectedRefund.refund_id === data.refund.refund_id || this.selectedRefund.id === data.refund.id)) {
                            this.selectedRefund = data.refund;
                        }
                        if (this.page > this.totalPages) {
                            this.page = this.totalPages;
                        }
                    }

                    if (typeof data.pending_count === 'number') {
                        document.querySelectorAll('[data-pending-refund-badge]').forEach((badge) => {
                            if (data.pending_count > 0) {
                                badge.textContent = String(data.pending_count);
                                badge.classList.remove('hidden');
                                badge.classList.add('inline-flex');
                            } else {
                                badge.textContent = '';
                                badge.classList.remove('inline-flex');
                                badge.classList.add('hidden');
                            }
                        });
                    }

                    this.toast = data.message || `Refund ${item.id} berhasil diperbarui.`;
                    this.modal = null;
                    this.rejectNote = '';
                    this.approveNote = '';
                    this.modalError = '';
                    setTimeout(() => { this.toast = ''; }, 4000);
                } catch (e) {
                    this.modalError = 'Terjadi kesalahan jaringan saat memproses keputusan refund.';
                } finally {
                    this.submitting = false;
                }
            }
        }"
        @keydown.escape.window="closeModal()"
        class="space-y-6"
    >

        {{-- Header --}}
        <div class="pb-4 border-b border-slate-200">
            <h1 class="font-sans text-2xl sm:text-3xl font-extrabold text-[#1B3800] tracking-tight">Daftar Refund</h1>
            <p class="mt-0.5 font-body text-xs sm:text-sm text-slate-600">Kelola pengajuan refund pelanggan dari database beserta rincian nominal, persetujuan, dan alasan penolakan</p>
        </div>

        @if (session('success'))
            <div class="p-3.5 rounded-2xl bg-lime-50 border border-[#C3E69A] text-xs font-semibold text-[#1B3800]">
                {{ session('success') }}
            </div>
        @endif

        @if (session('error'))
            <div class="p-3.5 rounded-2xl bg-red-50 border border-red-200 text-xs font-semibold text-red-700">
                {{ session('error') }}
            </div>
        @endif

        {{-- Filter Bar --}}
        <div class="grid grid-cols-2 lg:grid-cols-12 gap-2.5 sm:gap-3 items-end">
            <div class="col-span-2 sm:col-span-1 lg:col-span-2">
                <label class="block text-[11px] font-bold text-[#1B3800] mb-1">Status</label>
                <select x-model="status" @change="page = 1" class="w-full px-3.5 py-2 rounded-full bg-[#F4F6EE] text-xs font-semibold text-[#1B3800] cursor-pointer">
                    <option value="all">Semua Status</option>
                    <option value="Menunggu">Menunggu</option>
                    <option value="Disetujui">Disetujui</option>
                    <option value="Diproses">Diproses</option>
                    <option value="Berhasil">Berhasil</option>
                    <option value="Ditolak">Ditolak</option>
                    <option value="Gagal">Gagal</option>
                </select>
            </div>
            <div class="lg:col-span-2">
                <label class="block text-[11px] font-bold text-[#1B3800] mb-1">Tanggal Mulai</label>
                <input x-model="dateStart" :max="dateEnd || ''" @change="page = 1" type="date" class="w-full px-3 py-2 rounded-full bg-[#F4F6EE] text-xs text-[#333333]">
            </div>
            <div class="lg:col-span-2">
                <label class="block text-[11px] font-bold text-[#1B3800] mb-1">Tanggal Akhir</label>
                <input x-model="dateEnd" :min="dateStart || ''" @change="page = 1" type="date" class="w-full px-3 py-2 rounded-full bg-[#F4F6EE] text-xs text-[#333333]">
            </div>
            <div class="col-span-2 lg:col-span-5">
                <label class="block text-[11px] font-bold text-[#1B3800] mb-1">Cari Refund</label>
                <input x-model="search" @input="page = 1" type="search" placeholder="Cari kode refund, kode transaksi, atau kustomer..." class="w-full px-4 py-2 rounded-full bg-[#F4F6EE] text-xs text-[#333333] focus:outline-none focus:ring-2 focus:ring-[#94DD22]">
            </div>
            <div class="col-span-2 lg:col-span-1 flex justify-end">
                @include('partials.view-mode-toggle', ['model' => 'viewMode', 'label' => 'Tampilan daftar refund'])
            </div>
        </div>

        <div x-cloak x-show="dateRangeError !== ''" class="rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-xs font-semibold text-red-700" x-text="dateRangeError"></div>

        {{-- Tabel Refund --}}
        <div x-show="viewMode === 'table'" class="rounded-2xl border border-slate-200 bg-white overflow-x-auto">
            <table class="w-full text-left border-collapse min-w-[860px]">
                <thead>
                    <tr class="bg-[#F4F6EE] text-[#1B3800] font-sans text-xs font-bold">
                        <th class="py-3.5 px-5">Refund</th>
                        <th class="py-3.5 px-4">Status</th>
                        <th class="py-3.5 px-4">Kode Transaksi</th>
                        <th class="py-3.5 px-4">Nama Kustomer</th>
                        <th class="py-3.5 px-4">Alasan</th>
                        <th class="py-3.5 px-4">Nominal</th>
                        <th class="py-3.5 px-5">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 font-body text-xs">
                    <template x-for="r in paginated" :key="r.id">
                        <tr :class="selectedRefund?.id === r.id ? 'bg-[#F4F6EE]/80' : 'hover:bg-slate-50/70'">
                            <td class="py-4 px-5 font-mono font-semibold text-slate-600" x-text="r.id"></td>
                            <td class="py-4 px-4">
                                <span :class="statusBadge(r.status)" class="px-3 py-1 rounded-full text-[11px] font-bold" x-text="r.status"></span>
                            </td>
                            <td class="py-4 px-4 font-mono text-slate-600" x-text="r.tx"></td>
                            <td class="py-4 px-4 font-sans font-bold text-[#1B3800]" x-text="r.customer"></td>
                            <td class="py-4 px-4 text-slate-600">
                                <span x-text="r.reason"></span>
                                <p x-show="r.status === 'Ditolak' && r.reject_note" class="mt-1 text-[11px] font-medium text-red-600" x-text="`Alasan tolak: ${r.reject_note}`"></p>
                            </td>
                            <td class="py-4 px-4 font-mono font-bold" :class="r.status === 'Menunggu' ? 'text-red-600' : 'text-[#1B3800]'" x-text="formatRupiah(r.amount)"></td>
                            <td class="py-4 px-5 whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    <button
                                        @click="toggleDetail(r)"
                                        :class="selectedRefund?.id === r.id
                                            ? 'bg-[#1B3800] text-white border-[#1B3800]'
                                            : 'bg-white text-[#1B3800] border-slate-300 hover:bg-[#F4F6EE] hover:border-[#1B3800]'"
                                        type="button"
                                        class="px-3 py-1 rounded-full border font-sans text-[11px] font-bold inline-flex items-center gap-1 transition-colors cursor-pointer"
                                    >
                                        <iconify-icon icon="lucide:eye" width="12" height="12" class="block"></iconify-icon>
                                        <span>Detail</span>
                                    </button>

                                    @if ($canApproveRefund)
                                        <template x-if="r.status === 'Menunggu'">
                                            <div class="inline-flex items-center gap-1.5">
                                                <button @click="openModal('approve', r)" type="button" class="px-3.5 py-1 rounded-full bg-[#94DD22] hover:bg-[#83CA10] text-[#1B3800] font-sans text-[11px] font-bold cursor-pointer">Setuju</button>
                                                <button @click="openModal('reject', r)" type="button" class="px-3.5 py-1 rounded-full border border-red-200 hover:bg-red-50 text-red-600 font-sans text-[11px] font-bold cursor-pointer">Tolak</button>
                                            </div>
                                        </template>
                                    @endif
                                    <template x-if="r.status !== 'Menunggu'">
                                        <span class="font-sans text-[11px] font-bold text-slate-500 pl-1">Selesai</span>
                                    </template>
                                </div>
                            </td>
                        </tr>
                    </template>
                    <tr x-cloak x-show="filtered.length === 0">
                        <td colspan="7" class="py-10 px-5 text-center text-slate-500">
                            <span x-show="refunds.length === 0">Belum ada pengajuan refund di database.</span>
                            <span x-show="refunds.length > 0">Tidak ada data refund yang cocok dengan filter pencarian.</span>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        {{-- Mode Kartu Grid Refund --}}
        <div x-cloak x-show="viewMode === 'grid'" class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
            <template x-for="r in paginated" :key="`card-${r.id}`">
                <article :class="selectedRefund?.id === r.id ? 'border-[#94DD22] bg-[#F4F6EE]/70' : 'border-slate-200 bg-white hover:border-[#C3E69A]'" class="rounded-2xl border p-4 sm:p-5 flex flex-col justify-between gap-3.5 transition-colors shadow-2xs">
                    <div class="space-y-2">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <p class="font-mono text-xs font-extrabold text-[#1B3800]" x-text="r.id"></p>
                                <p class="font-mono text-[11px] text-slate-500 mt-0.5" x-text="r.tx"></p>
                            </div>
                            <span :class="statusBadge(r.status)" class="px-3 py-1 rounded-full text-[11px] font-bold shrink-0" x-text="r.status"></span>
                        </div>
                        <div>
                            <p class="font-sans text-sm font-extrabold text-[#1B3800]" x-text="r.customer"></p>
                            <p class="font-mono text-sm font-extrabold mt-0.5" :class="r.status === 'Menunggu' ? 'text-red-600' : 'text-[#1B3800]'" x-text="formatRupiah(r.amount)"></p>
                        </div>
                        <div class="rounded-xl bg-[#F4F6EE]/80 px-3 py-2 text-xs text-slate-600">
                            <span x-text="r.reason"></span>
                            <p x-show="r.status === 'Ditolak' && r.reject_note" class="mt-1 text-[11px] font-medium text-red-600" x-text="`Alasan tolak: ${r.reject_note}`"></p>
                        </div>
                    </div>
                    <div class="pt-3 border-t border-slate-100 flex flex-wrap items-center justify-between gap-2">
                        <button
                            @click="toggleDetail(r)"
                            :class="selectedRefund?.id === r.id ? 'bg-[#1B3800] text-white border-[#1B3800]' : 'bg-white text-[#1B3800] border-slate-300 hover:bg-[#F4F6EE]'"
                            type="button"
                            class="px-3.5 py-1.5 rounded-full border font-sans text-xs font-bold inline-flex items-center gap-1 transition-all active:scale-95 cursor-pointer"
                        >
                            <iconify-icon icon="lucide:eye" width="13" height="13" class="block"></iconify-icon>
                            <span>Detail</span>
                        </button>
                        @if ($canApproveRefund)
                            <template x-if="r.status === 'Menunggu'">
                                <div class="inline-flex items-center gap-1.5">
                                    <button @click="openModal('approve', r)" type="button" class="px-3.5 py-1.5 rounded-full bg-[#94DD22] hover:bg-[#83CA10] active:scale-95 text-[#1B3800] font-sans text-xs font-bold cursor-pointer">Setuju</button>
                                    <button @click="openModal('reject', r)" type="button" class="px-3.5 py-1.5 rounded-full border border-red-200 hover:bg-red-50 active:scale-95 text-red-600 font-sans text-xs font-bold cursor-pointer">Tolak</button>
                                </div>
                            </template>
                        @endif
                        <template x-if="r.status !== 'Menunggu'">
                            <span class="font-sans text-[11px] font-bold text-slate-500">Selesai</span>
                        </template>
                    </div>
                </article>
            </template>
            <div x-cloak x-show="filtered.length === 0" class="md:col-span-2 xl:col-span-3 rounded-2xl border border-dashed border-slate-200 bg-white py-10 px-5 text-center text-xs text-slate-500">
                <span x-show="refunds.length === 0">Belum ada pengajuan refund di database.</span>
                <span x-show="refunds.length > 0">Tidak ada data refund yang cocok dengan filter pencarian.</span>
            </div>
        </div>

        {{-- Pagination --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs text-slate-500">
            <span x-text="`Menampilkan halaman ${page} dari ${totalPages} (${filtered.length} pengajuan)`"></span>
            <div class="flex flex-wrap items-center gap-1.5">
                <button @click="if (page > 1) page--" :disabled="page === 1" type="button" class="h-8 px-3.5 rounded-full border border-slate-200 text-[#1B3800] font-semibold disabled:opacity-40 cursor-pointer">Sebelumnya</button>
                <template x-for="p in totalPages" :key="p">
                    <button @click="page = p" :class="page === p ? 'bg-[#1B3800] text-white border-[#1B3800]' : 'bg-white text-[#1B3800] border-slate-200'" type="button" class="w-8 h-8 aspect-square shrink-0 rounded-full border font-bold inline-flex items-center justify-center cursor-pointer" x-text="p"></button>
                </template>
                <button @click="if (page < totalPages) page++" :disabled="page === totalPages" type="button" class="h-8 px-3.5 rounded-full border border-slate-200 text-[#1B3800] font-semibold disabled:opacity-40 cursor-pointer">Berikutnya</button>
            </div>
        </div>

        {{-- Panel Detail Pengajuan Refund --}}
        <section
            x-ref="detailPanel"
            x-cloak
            x-show="selectedRefund !== null"
            x-transition:enter="transition ease-out duration-250"
            x-transition:enter-start="opacity-0 translate-y-3"
            x-transition:enter-end="opacity-100 translate-y-0"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="opacity-100 translate-y-0"
            x-transition:leave-end="opacity-0 translate-y-2"
            class="rounded-3xl border-2 border-[#C3E69A] bg-white p-5 sm:p-6 shadow-sm space-y-5"
        >
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-slate-200/80">
                <div class="flex items-center gap-3 flex-wrap">
                    <span class="w-10 h-10 rounded-xl bg-[#D7F59E] text-[#1B3800] inline-flex items-center justify-center shrink-0">
                        <iconify-icon icon="lucide:file-text" width="18" height="18" class="block"></iconify-icon>
                    </span>
                    <div>
                        <div class="flex items-center gap-2 flex-wrap">
                            <h2 class="font-sans text-base sm:text-lg font-extrabold text-[#1B3800]" x-text="selectedRefund ? `Detail Pengajuan Refund · ${selectedRefund.id}` : ''"></h2>
                            <span
                                x-show="selectedRefund"
                                :class="selectedRefund ? statusBadge(selectedRefund.status) : ''"
                                class="px-3 py-0.5 rounded-full font-sans text-[11px] font-bold"
                                x-text="selectedRefund?.status"
                            ></span>
                        </div>
                        <p class="font-body text-xs text-slate-500 mt-0.5" x-text="selectedRefund ? `Diajukan oleh ${selectedRefund.customer} pada ${selectedRefund.submitted_at}` : ''"></p>
                    </div>
                </div>

                <button
                    @click="selectedRefund = null"
                    type="button"
                    class="self-start sm:self-auto inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full border border-slate-200 hover:bg-[#F4F6EE] text-slate-600 hover:text-[#1B3800] font-sans text-xs font-bold cursor-pointer"
                >
                    <iconify-icon icon="lucide:x" width="14" height="14" class="block"></iconify-icon>
                    <span>Tutup Detail</span>
                </button>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-xs" x-show="selectedRefund">
                <div class="rounded-2xl bg-[#F4F6EE]/80 border border-slate-200/70 p-4 space-y-3">
                    <p class="font-sans text-[11px] font-extrabold uppercase tracking-wider text-slate-500">INFORMASI KUSTOMER</p>
                    <div>
                        <p class="font-sans text-sm font-extrabold text-[#1B3800]" x-text="selectedRefund?.customer"></p>
                        <p class="font-body text-xs text-slate-600 mt-0.5" x-text="selectedRefund ? `${selectedRefund.email} · ${selectedRefund.phone}` : ''"></p>
                    </div>
                    <div class="pt-2 border-t border-slate-200/80">
                        <span class="block text-[11px] font-semibold text-slate-500">Item / Layanan</span>
                        <p class="font-sans font-bold text-[#1B3800] mt-0.5" x-text="selectedRefund?.item_name"></p>
                        <p class="font-body text-[11px] text-slate-600 mt-0.5" x-text="selectedRefund ? `Jadwal: ${selectedRefund.schedule}` : ''"></p>
                    </div>
                </div>

                <div class="rounded-2xl bg-[#F4F6EE]/80 border border-slate-200/70 p-4 space-y-3">
                    <p class="font-sans text-[11px] font-extrabold uppercase tracking-wider text-slate-500">PEMBAYARAN &amp; REKENING TUJUAN</p>
                    <div>
                        <span class="block text-[11px] font-semibold text-slate-500">Metode Pembayaran Awal</span>
                        <p class="font-sans font-bold text-[#1B3800] mt-0.5" x-text="selectedRefund?.payment_method"></p>
                    </div>
                    <div class="pt-2 border-t border-slate-200/80">
                        <span class="block text-[11px] font-semibold text-slate-500">Tujuan Transfer Refund</span>
                        <p class="font-mono font-bold text-[#1B3800] mt-0.5" x-text="selectedRefund?.refund_bank"></p>
                        <p class="font-body text-[11px] text-slate-600 mt-0.5" x-text="selectedRefund?.refund_holder"></p>
                    </div>
                </div>

                <div class="rounded-2xl bg-[#F4F6EE]/80 border border-slate-200/70 p-4 space-y-3">
                    <p class="font-sans text-[11px] font-extrabold uppercase tracking-wider text-slate-500">ALASAN &amp; RINCIAN</p>
                    <div>
                        <span class="block text-[11px] font-semibold text-slate-500">Alasan Pengajuan</span>
                        <p class="font-body text-xs text-slate-700 leading-relaxed mt-0.5" x-text="selectedRefund?.reason_detail || selectedRefund?.reason"></p>
                    </div>
                    <div class="pt-2 border-t border-slate-200/80 space-y-1.5">
                        <div class="flex items-center justify-between">
                            <span class="text-slate-500">Total Dibayar</span>
                            <span class="font-mono font-bold text-[#1B3800]" x-text="formatRupiah(selectedRefund?.original_amount)"></span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-slate-500">Potongan Administrasi</span>
                            <span class="font-mono font-bold text-[#1B3800]" x-text="formatRupiah(selectedRefund?.admin_fee)"></span>
                        </div>
                        <div class="flex items-center justify-between pt-1 border-t border-slate-200/60">
                            <span class="font-semibold text-[#1B3800]">Dana Dikembalikan</span>
                            <span class="font-mono font-extrabold text-[#1B3800]" x-text="formatRupiah(selectedRefund?.amount)"></span>
                        </div>
                    </div>
                </div>
            </div>

            <div x-show="selectedRefund?.status === 'Ditolak' && selectedRefund?.reject_note" class="rounded-2xl border border-red-200 bg-red-50/70 p-4 text-xs text-red-700 space-y-1">
                <div>
                    <span class="font-sans font-bold">Alasan Penolakan Finance:</span>
                    <span x-text="selectedRefund?.reject_note"></span>
                </div>
                <p x-show="selectedRefund?.reviewer || selectedRefund?.decided_at" class="text-[11px] text-red-600/80" x-text="`Diputuskan oleh ${selectedRefund?.reviewer || 'Finance'}${selectedRefund?.decided_at ? ' · ' + selectedRefund.decided_at : ''}`"></p>
            </div>

            <div x-show="selectedRefund?.status === 'Disetujui' || selectedRefund?.status === 'Berhasil'" class="rounded-2xl border border-[#C3E69A] bg-[#F4F6EE] p-4 text-xs text-[#1B3800] space-y-1">
                <div>
                    <span class="font-sans font-bold">Keputusan Finance:</span>
                    <span>Refund disetujui<span x-show="selectedRefund?.decision_note" x-text="` — ${selectedRefund?.decision_note}`"></span>.</span>
                </div>
                <p x-show="selectedRefund?.reviewer || selectedRefund?.decided_at" class="text-[11px] text-slate-600" x-text="`Diputuskan oleh ${selectedRefund?.reviewer || 'Finance'}${selectedRefund?.decided_at ? ' · ' + selectedRefund.decided_at : ''}`"></p>
            </div>

            @if ($canApproveRefund)
                <div x-show="selectedRefund?.status === 'Menunggu'" class="flex flex-wrap items-center justify-end gap-2.5 pt-1">
                    <button
                        @click="openModal('reject', selectedRefund)"
                        type="button"
                        class="px-5 py-2 rounded-full border border-red-200 hover:bg-red-50 text-red-600 font-sans text-xs font-bold cursor-pointer"
                    >
                        Tolak Pengajuan
                    </button>
                    <button
                        @click="openModal('approve', selectedRefund)"
                        type="button"
                        class="px-5 py-2 rounded-full bg-[#94DD22] hover:bg-[#83CA10] text-[#1B3800] font-sans text-xs font-extrabold cursor-pointer"
                    >
                        Setujui Refund
                    </button>
                </div>
            @endif
        </section>

        {{-- Toast Notifikasi --}}
        <template x-teleport="body">
            <div x-cloak x-show="toast" x-transition class="fixed top-5 right-5 z-[60] max-w-sm rounded-2xl border border-[#C3E69A] bg-[#1B3800] text-white px-4 py-3 shadow-xl text-xs font-medium flex items-center gap-2">
                <iconify-icon icon="lucide:check-circle-2" width="16" height="16" class="text-[#94DD22] shrink-0"></iconify-icon>
                <span x-text="toast"></span>
            </div>
        </template>

        {{-- Modal Konfirmasi Setuju/Tolak --}}
        <template x-teleport="body">
            <div x-cloak x-show="modal" x-transition.opacity @click.self="closeModal()" class="fixed inset-0 z-50 flex items-center justify-center bg-black/55 backdrop-blur-xs p-4">
                <div x-show="modal" x-transition class="w-full max-w-md rounded-3xl bg-white p-6 shadow-2xl space-y-4">
                    <h3 class="font-sans text-lg font-extrabold text-[#1B3800]" x-text="modal?.action === 'approve' ? `Setujui Refund ${modal?.item?.id}?` : `Tolak Refund ${modal?.item?.id}?`"></h3>
                    <p class="font-body text-xs text-slate-600">
                        Pengajuan milik <strong x-text="modal?.item?.customer"></strong> sebesar <strong x-text="formatRupiah(modal?.item?.amount)"></strong>.
                    </p>

                    <div x-show="modalError !== ''" class="p-3 rounded-xl bg-red-50 border border-red-200 text-xs font-semibold text-red-700" x-text="modalError"></div>

                    <div x-show="modal?.action === 'approve'">
                        <label class="block text-[11px] font-bold text-[#1B3800] mb-1">Catatan Persetujuan <span class="font-normal text-slate-400">(opsional)</span></label>
                        <textarea x-model="approveNote" rows="2" maxlength="255" placeholder="Catatan tambahan untuk persetujuan refund..." class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-xs focus:outline-none focus:border-[#94DD22] resize-none"></textarea>
                    </div>

                    <div x-show="modal?.action === 'reject'">
                        <label class="block text-[11px] font-bold text-[#1B3800] mb-1">Alasan Penolakan <span class="text-red-600">*</span></label>
                        <textarea x-model="rejectNote" rows="3" maxlength="255" placeholder="Wajib tuliskan alasan penolakan refund..." class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-xs focus:outline-none focus:border-red-400 resize-none"></textarea>
                        <p class="mt-1 text-[10px] text-slate-400">Alasan ini akan tersimpan di database dan ditampilkan pada rincian refund.</p>
                    </div>

                    <div class="grid grid-cols-2 gap-2.5 pt-1">
                        <button @click="closeModal()" :disabled="submitting" type="button" class="py-2.5 rounded-full border border-slate-300 font-sans text-xs font-bold text-[#1B3800] disabled:opacity-50 cursor-pointer">Batal</button>
                        <button
                            @click="confirmDecision()"
                            :disabled="submitting"
                            type="button"
                            :class="modal?.action === 'approve' ? 'bg-[#94DD22] hover:bg-[#83CA10] text-[#1B3800]' : 'bg-red-600 hover:bg-red-700 text-white'"
                            class="py-2.5 rounded-full font-sans text-xs font-bold disabled:opacity-50 cursor-pointer"
                            x-text="submitting ? 'Memproses...' : (modal?.action === 'approve' ? 'Ya, Setujui' : 'Ya, Tolak')"
                        ></button>
                    </div>
                </div>
            </div>
        </template>
    </div>
@endsection
