@extends('layouts.owner')

@php
    $approvals = $approvals ?? [
        [
            'code'      => 'APR001',
            'data_type' => 'Ruangan',
            'action'    => 'UPDATE',
            'requester' => 'Administrator Operasional',
            'timestamp' => '02 Des 2026, 09.59',
            'date'      => '2026-12-02',
            'title'     => 'Penyesuaian kapasitas Private Room A menjadi 6 orang dan tarif Rp60.000/jam',
            'reason'    => 'Penambahan 2 kursi ergonomis serta upgrade layar presentasi',
            'status'    => 'Pending',
            'reject_note' => '',
            'diffs'     => [
                ['field' => 'name',           'old' => 'Private Room A', 'new' => 'Private Room A', 'changed' => false],
                ['field' => 'capacity',       'old' => '4',              'new' => '6',              'changed' => true],
                ['field' => 'price_per_hour', 'old' => '50000',          'new' => '60000',          'changed' => true],
            ],
        ],
        [
            'code'      => 'APR002',
            'data_type' => 'Menu',
            'action'    => 'CREATE',
            'requester' => 'Bagas Wijaya (Admin)',
            'timestamp' => '01 Des 2026, 15.20',
            'date'      => '2026-12-01',
            'title'     => 'Penambahan menu baru Matcha Latte Oat dengan harga Rp34.000',
            'reason'    => 'Permintaan tinggi dari pelanggan untuk varian susu oat non-dairy',
            'status'    => 'Pending',
            'reject_note' => '',
            'diffs'     => [
                ['field' => 'name',     'old' => '-', 'new' => 'Matcha Latte Oat', 'changed' => true],
                ['field' => 'category', 'old' => '-', 'new' => 'Non-Coffee',       'changed' => true],
                ['field' => 'price',    'old' => '-', 'new' => '34000',            'changed' => true],
            ],
        ],
    ];
@endphp

@section('title', 'Persetujuan Perubahan Data Admin — Pangrango Space')

@section('content')
    <div x-data="ownerApprovals()" @keydown.escape.window="rejectModal = null" class="space-y-6">

        {{-- Header --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-slate-200/80">
            <div>
                <h1 class="font-sans text-2xl sm:text-3xl font-extrabold text-[#1B3800] tracking-tight">Persetujuan Perubahan Data Admin</h1>
                <p class="mt-0.5 font-body text-xs text-slate-500">
                    Tinjau perbandingan field sebelum menyetujui atau menolak pengajuan Admin. Penolakan wajib disertai alasan.
                </p>
            </div>

            <span
                class="self-start sm:self-auto px-4 py-1.5 rounded-full bg-orange-100 text-orange-700 font-sans text-xs font-bold shrink-0"
                x-text="`${pendingCount} Menunggu Keputusan`"
            ></span>
        </div>

        {{-- Filter Bar --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3">
            <div class="relative lg:col-span-4">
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
                    <div class="rounded-xl border border-slate-200 overflow-x-auto">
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

                    {{-- Catatan Penolakan (Jika Ditolak) --}}
                    <div x-show="item.status === 'Ditolak' && item.reject_note" class="rounded-xl bg-red-50 border border-red-200 px-4 py-2.5 font-body text-xs text-red-700">
                        <span class="font-bold">Alasan Penolakan Owner:</span>
                        <span x-text="item.reject_note"></span>
                    </div>

                    {{-- Tombol Aksi --}}
                    <div x-show="item.status === 'Pending'" class="flex flex-wrap items-center gap-2.5 pt-1">
                        <button
                            @click="approveItem(item.code)"
                            type="button"
                            class="px-5 py-2 rounded-full bg-[#94DD22] hover:bg-[#83CA10] text-[#1B3800] font-sans text-xs font-extrabold transition-colors cursor-pointer"
                        >
                            Setujui &amp; Terapkan Data
                        </button>
                        <button
                            @click="openReject(item)"
                            type="button"
                            class="px-5 py-2 rounded-full border border-red-200 hover:bg-red-50 text-red-600 font-sans text-xs font-bold transition-colors cursor-pointer"
                        >
                            Tolak Perubahan
                        </button>
                    </div>
                </article>
            </template>

            <div x-cloak x-show="paginated.length === 0" class="rounded-2xl border border-dashed border-slate-300 bg-[#F4F6EE]/50 p-10 text-center font-body text-xs text-slate-500">
                Tidak ada pengajuan perubahan yang cocok dengan filter.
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

        {{-- Modal Alasan Penolakan --}}
        <div x-cloak x-show="rejectModal !== null" x-transition.opacity.duration.200ms class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/45 backdrop-blur-xs">
            <div x-show="rejectModal !== null" x-transition.scale.95.duration.220ms @click.outside="rejectModal = null" class="w-full max-w-md rounded-3xl bg-white p-6 shadow-xl space-y-4">
                <div class="flex items-center justify-between">
                    <h3 class="font-sans text-base font-extrabold text-[#1B3800]">Tolak Pengajuan Perubahan</h3>
                    <button @click="rejectModal = null" type="button" class="text-slate-400 hover:text-slate-700 cursor-pointer">
                        <iconify-icon icon="lucide:x" width="18" height="18" class="block"></iconify-icon>
                    </button>
                </div>

                <p class="font-body text-xs text-slate-600" x-text="rejectModal ? `Pengajuan ${rejectModal.code}: ${rejectModal.title}` : ''"></p>

                <form @submit.prevent="confirmReject()" class="space-y-4">
                    <div>
                        <label class="block font-sans text-xs font-bold text-[#1B3800] mb-1.5">Alasan Penolakan (Wajib)</label>
                        <textarea
                            x-model="rejectReason"
                            required
                            rows="3"
                            placeholder="Tuliskan alasan penolakan untuk Admin..."
                            class="w-full px-4 py-2.5 rounded-xl bg-[#F4F6EE] border border-slate-200 text-xs text-[#1B3800] focus:outline-none focus:ring-2 focus:ring-red-400"
                        ></textarea>
                    </div>

                    <div class="flex items-center justify-end gap-2">
                        <button @click="rejectModal = null" type="button" class="px-4 py-2 rounded-full border border-slate-200 font-sans text-xs font-bold text-[#1B3800] cursor-pointer">Batal</button>
                        <button type="submit" class="px-5 py-2 rounded-full bg-red-600 hover:bg-red-700 font-sans text-xs font-extrabold text-white cursor-pointer">Konfirmasi Tolak</button>
                    </div>
                </form>
            </div>
        </div>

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
                statusFilter: 'all',
                typeFilter: 'all',
                dateFilter: '',
                page: 1,
                perPage: 10,
                approvals: @js($approvals),
                rejectModal: null,
                rejectReason: '',
                toast: '',
                get pendingCount() {
                    return this.approvals.filter((a) => a.status === 'Pending').length;
                },
                get filtered() {
                    const q = this.search.trim().toLowerCase();
                    return this.approvals.filter((a) =>
                        (this.statusFilter === 'all' || a.status === this.statusFilter) &&
                        (this.typeFilter === 'all' || a.data_type === this.typeFilter) &&
                        (!this.dateFilter || a.date === this.dateFilter) &&
                        (!q || `${a.code} ${a.title} ${a.requester} ${a.data_type}`.toLowerCase().includes(q))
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
                approveItem(code) {
                    const target = this.approvals.find((a) => a.code === code);
                    if (target) {
                        target.status = 'Disetujui';
                        this.showToast(`Pengajuan ${code} disetujui dan diterapkan`);
                    }
                },
                openReject(item) {
                    this.rejectModal = item;
                    this.rejectReason = '';
                },
                confirmReject() {
                    if (!this.rejectModal || !this.rejectReason.trim()) return;
                    const target = this.approvals.find((a) => a.code === this.rejectModal.code);
                    if (target) {
                        target.status = 'Ditolak';
                        target.reject_note = this.rejectReason.trim();
                        this.showToast(`Pengajuan ${target.code} ditolak`);
                    }
                    this.rejectModal = null;
                    this.rejectReason = '';
                },
                showToast(msg) {
                    this.toast = msg;
                    setTimeout(() => { this.toast = ''; }, 3000);
                },
            };
        }
    </script>
@endsection
