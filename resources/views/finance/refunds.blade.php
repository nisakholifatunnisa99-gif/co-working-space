@extends('layouts.finance')

@php
    $refunds = $refunds ?? [
        ['id' => 'RFD-101', 'status' => 'Menunggu',  'tx' => 'PGW-2034', 'customer' => 'Dina Aulia',  'reason' => 'Jadwal rapat diundur mendadak',  'amount' => 80000,  'date' => '2026-12-01'],
        ['id' => 'RFD-102', 'status' => 'Menunggu',  'tx' => 'PGW-2029', 'customer' => 'Bima Putra',  'reason' => 'Salah pilih tanggal booking',    'amount' => 430000, 'date' => '2026-12-01'],
        ['id' => 'RFD-100', 'status' => 'Disetujui', 'tx' => 'PGW-2018', 'customer' => 'Clara Sinta', 'reason' => 'Pembatalan H-2 sebelum jadwal',  'amount' => 130000, 'date' => '2026-11-28'],
        ['id' => 'RFD-099', 'status' => 'Ditolak',   'tx' => 'PGW-2009', 'customer' => 'Raka Pratama','reason' => 'Pengajuan melewati batas waktu', 'amount' => 150000, 'date' => '2026-11-25'],
    ];
@endphp

@section('title', 'Daftar Refund — Finance Pangrango Space')

@section('content')
    <div
        x-data="{
            status: 'all',
            dateStart: '',
            dateEnd: '',
            search: '',
            page: 1,
            perPage: 3,
            modal: null,
            rejectNote: '',
            toast: '',
            refunds: @js($refunds),
            formatRupiah(n) { return 'Rp' + new Intl.NumberFormat('id-ID').format(Number(n) || 0); },
            statusBadge(s) {
                if (s === 'Disetujui') return 'bg-[#D7F59E] text-[#1B3800]';
                if (s === 'Ditolak') return 'bg-red-100 text-red-700';
                return 'bg-orange-100 text-orange-800';
            },
            get filtered() {
                const q = this.search.trim().toLowerCase();
                return this.refunds.filter((r) =>
                    (this.status === 'all' || r.status === this.status) &&
                    (!q || `${r.id} ${r.tx} ${r.customer} ${r.reason}`.toLowerCase().includes(q)) &&
                    (!this.dateStart || r.date >= this.dateStart) &&
                    (!this.dateEnd || r.date <= this.dateEnd)
                );
            },
            get totalPages() { return Math.max(1, Math.ceil(this.filtered.length / this.perPage)); },
            get paginated() {
                const s = (this.page - 1) * this.perPage;
                return this.filtered.slice(s, s + this.perPage);
            },
            confirmDecision() {
                if (!this.modal) return;
                const { action, item } = this.modal;
                item.status = action === 'approve' ? 'Disetujui' : 'Ditolak';
                this.toast = `Refund ${item.id} (${item.customer}) berhasil ${item.status.toLowerCase()}.`;
                this.modal = null;
                this.rejectNote = '';
                setTimeout(() => { this.toast = ''; }, 3500);
            }
        }"
        @keydown.escape.window="modal = null"
        class="space-y-6"
    >
        {{-- Header --}}
        <div class="pb-4 border-b border-slate-200">
            <h1 class="font-sans text-2xl sm:text-3xl font-extrabold text-[#1B3800] tracking-tight">Daftar Refund</h1>
            <p class="mt-0.5 font-body text-xs sm:text-sm text-slate-600">Kelola pengajuan refund pelanggan dengan konfirmasi Setuju atau Tolak</p>
        </div>

        {{-- Filter Bar --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-end">
            <div class="lg:col-span-2">
                <label class="block text-[11px] font-bold text-[#1B3800] mb-1">Status</label>
                <select x-model="status" @change="page = 1" class="w-full px-3.5 py-2 rounded-full bg-[#F4F6EE] text-xs font-semibold text-[#1B3800] cursor-pointer">
                    <option value="all">Semua Status</option>
                    <option value="Menunggu">Menunggu</option>
                    <option value="Disetujui">Disetujui</option>
                    <option value="Ditolak">Ditolak</option>
                </select>
            </div>
            <div class="lg:col-span-2">
                <label class="block text-[11px] font-bold text-[#1B3800] mb-1">Tanggal Mulai</label>
                <input x-model="dateStart" @change="page = 1" type="date" class="w-full px-3 py-2 rounded-full bg-[#F4F6EE] text-xs text-[#333333]">
            </div>
            <div class="lg:col-span-2">
                <label class="block text-[11px] font-bold text-[#1B3800] mb-1">Tanggal Akhir</label>
                <input x-model="dateEnd" @change="page = 1" type="date" class="w-full px-3 py-2 rounded-full bg-[#F4F6EE] text-xs text-[#333333]">
            </div>
            <div class="lg:col-span-6">
                <label class="block text-[11px] font-bold text-[#1B3800] mb-1">Cari Refund</label>
                <input x-model="search" @input="page = 1" type="search" placeholder="Cari kode transaksi atau kustomer..." class="w-full px-4 py-2 rounded-full bg-[#F4F6EE] text-xs text-[#333333] focus:outline-none focus:ring-2 focus:ring-[#94DD22]">
            </div>
        </div>

        {{-- Tabel Refund --}}
        <div class="rounded-2xl border border-slate-200 bg-white overflow-x-auto">
            <table class="w-full text-left border-collapse min-w-[780px]">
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
                        <tr class="hover:bg-slate-50/70">
                            <td class="py-4 px-5 font-mono font-semibold text-slate-600" x-text="r.id"></td>
                            <td class="py-4 px-4">
                                <span :class="statusBadge(r.status)" class="px-3 py-1 rounded-full text-[11px] font-bold" x-text="r.status"></span>
                            </td>
                            <td class="py-4 px-4 font-mono text-slate-600" x-text="r.tx"></td>
                            <td class="py-4 px-4 font-sans font-bold text-[#1B3800]" x-text="r.customer"></td>
                            <td class="py-4 px-4 text-slate-600" x-text="r.reason"></td>
                            <td class="py-4 px-4 font-mono font-bold" :class="r.status === 'Menunggu' ? 'text-red-600' : 'text-[#1B3800]'" x-text="formatRupiah(r.amount)"></td>
                            <td class="py-4 px-5 whitespace-nowrap">
                                <template x-if="r.status === 'Menunggu'">
                                    <div class="inline-flex items-center gap-1.5">
                                        <button @click="modal = { action: 'approve', item: r }" type="button" class="px-3.5 py-1 rounded-full bg-[#94DD22] hover:bg-[#83CA10] text-[#1B3800] font-sans text-[11px] font-bold cursor-pointer">Setuju</button>
                                        <button @click="modal = { action: 'reject', item: r }" type="button" class="px-3.5 py-1 rounded-full border border-red-200 hover:bg-red-50 text-red-600 font-sans text-[11px] font-bold cursor-pointer">Tolak</button>
                                    </div>
                                </template>
                                <template x-if="r.status !== 'Menunggu'">
                                    <span class="font-sans font-bold text-[#1B3800]">Selesai</span>
                                </template>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        <div class="flex items-center justify-between text-xs text-slate-500">
            <span x-text="`Menampilkan halaman ${page} dari ${totalPages}`"></span>
            <div class="flex items-center gap-1.5">
                <button @click="if (page > 1) page--" :disabled="page === 1" class="px-3.5 py-1.5 rounded-full border border-slate-200 text-[#1B3800] font-semibold disabled:opacity-40 cursor-pointer">Sebelumnya</button>
                <template x-for="p in totalPages" :key="p">
                    <button @click="page = p" :class="page === p ? 'bg-[#1B3800] text-white border-[#1B3800]' : 'bg-white text-[#1B3800] border-slate-200'" class="w-8 h-8 rounded-full border font-bold cursor-pointer" x-text="p"></button>
                </template>
                <button @click="if (page < totalPages) page++" :disabled="page === totalPages" class="px-3.5 py-1.5 rounded-full border border-slate-200 text-[#1B3800] font-semibold disabled:opacity-40 cursor-pointer">Berikutnya</button>
            </div>
        </div>

        {{-- Toast & Modal Konfirmasi Setuju/Tolak --}}
        <template x-teleport="body">
            <div>
                <div x-cloak x-show="toast" x-transition class="fixed top-5 right-5 z-[60] max-w-sm rounded-2xl border border-[#C3E69A] bg-[#1B3800] text-white px-4 py-3 shadow-xl text-xs font-medium" x-text="toast"></div>

                <div x-cloak x-show="modal" x-transition.opacity @click.self="modal = null" class="fixed inset-0 z-50 flex items-center justify-center bg-black/55 backdrop-blur-xs p-4">
                    <div x-show="modal" x-transition class="w-full max-w-sm rounded-3xl bg-white p-6 shadow-2xl space-y-4">
                        <h3 class="font-sans text-lg font-extrabold text-[#1B3800]" x-text="modal?.action === 'approve' ? `Setujui Refund ${modal?.item?.id}?` : `Tolak Refund ${modal?.item?.id}?`"></h3>
                        <p class="font-body text-xs text-slate-600">
                            Pengajuan milik <strong x-text="modal?.item?.customer"></strong> sebesar <strong x-text="formatRupiah(modal?.item?.amount)"></strong>.
                        </p>

                        <div x-show="modal?.action === 'reject'">
                            <label class="block text-[11px] font-bold text-[#1B3800] mb-1">Catatan Penolakan</label>
                            <textarea x-model="rejectNote" rows="3" placeholder="Alasan penolakan refund..." class="w-full px-3.5 py-2 rounded-xl border border-slate-300 text-xs focus:outline-none focus:border-[#94DD22] resize-none"></textarea>
                        </div>

                        <div class="grid grid-cols-2 gap-2.5">
                            <button @click="modal = null" type="button" class="py-2.5 rounded-full border border-slate-300 font-sans text-xs font-bold text-[#1B3800] cursor-pointer">Batal</button>
                            <button
                                @click="confirmDecision()"
                                type="button"
                                :class="modal?.action === 'approve' ? 'bg-[#94DD22] text-[#1B3800]' : 'bg-red-600 text-white'"
                                class="py-2.5 rounded-full font-sans text-xs font-bold cursor-pointer"
                                x-text="modal?.action === 'approve' ? 'Ya, Setujui' : 'Ya, Tolak'"
                            ></button>
                        </div>
                    </div>
                </div>
            </div>
        </template>
    </div>
@endsection