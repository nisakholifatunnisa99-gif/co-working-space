@extends('layouts.finance')

@php
    $refunds = $refunds ?? [
        [
            'id'              => 'RFD-101',
            'status'          => 'Menunggu',
            'tx'              => 'PGW-2034',
            'customer'        => 'Dina Aulia',
            'email'           => 'dina.aulia@email.com',
            'phone'           => '0812-3456-7890',
            'item_name'       => 'Ruang Saga (Meeting Room · 2 Jam)',
            'schedule'        => '02 Des 2026, 13:00–15:00 WIB',
            'payment_method'  => 'QRIS (BCA Mobile)',
            'refund_bank'     => 'BCA · 5210-8841-22',
            'refund_holder'   => 'a.n. Dina Aulia',
            'original_amount' => 80000,
            'admin_fee'       => 0,
            'amount'          => 80000,
            'reason'          => 'Jadwal rapat diundur mendadak',
            'reason_detail'   => 'Jadwal rapat diundur mendadak oleh klien sehingga ruangan tidak jadi digunakan.',
            'submitted_at'    => '01 Des 2026, 09:42 WIB',
            'date'            => '2026-12-01',
            'reject_note'     => '',
        ],
        [
            'id'              => 'RFD-102',
            'status'          => 'Menunggu',
            'tx'              => 'PGW-2029',
            'customer'        => 'Bima Putra',
            'email'           => 'bima.putra@email.com',
            'phone'           => '0813-7721-9045',
            'item_name'       => 'Private Room — Saga (6 Tamu · 3 Jam)',
            'schedule'        => '04 Des 2026, 13:00–16:00 WIB',
            'payment_method'  => 'Virtual Account BCA',
            'refund_bank'     => 'Mandiri · 1330-0192-8471',
            'refund_holder'   => 'a.n. Bima Putra',
            'original_amount' => 450000,
            'admin_fee'       => 20000,
            'amount'          => 430000,
            'reason'          => 'Salah pilih tanggal booking',
            'reason_detail'   => 'Salah pilih tanggal booking pada saat checkout sehingga reservasi dibatalkan terlebih dahulu.',
            'submitted_at'    => '01 Des 2026, 11:15 WIB',
            'date'            => '2026-12-01',
            'reject_note'     => '',
        ],
        [
            'id'              => 'RFD-100',
            'status'          => 'Disetujui',
            'tx'              => 'PGW-2018',
            'customer'        => 'Clara Sinta',
            'email'           => 'clara.sinta@email.com',
            'phone'           => '0856-9120-3348',
            'item_name'       => 'Dedicated Desk — Corner #3 (Fullday)',
            'schedule'        => '30 Nov 2026, 09:00–17:00 WIB',
            'payment_method'  => 'QRIS (GoPay)',
            'refund_bank'     => 'GoPay · 0856-9120-3348',
            'refund_holder'   => 'a.n. Clara Sinta',
            'original_amount' => 140000,
            'admin_fee'       => 10000,
            'amount'          => 130000,
            'reason'          => 'Pembatalan H-2 sebelum jadwal',
            'reason_detail'   => 'Pembatalan diajukan H-2 sebelum jadwal kunjungan karena perubahan agenda perjalanan dinas.',
            'submitted_at'    => '28 Nov 2026, 14:20 WIB',
            'date'            => '2026-11-28',
            'reject_note'     => '',
        ],
        [
            'id'              => 'RFD-099',
            'status'          => 'Ditolak',
            'tx'              => 'PGW-2009',
            'customer'        => 'Raka Pratama',
            'email'           => 'raka.pratama@email.com',
            'phone'           => '0819-4410-8812',
            'item_name'       => 'Private Room — Gede (2 Jam)',
            'schedule'        => '25 Nov 2026, 14:00–16:00 WIB',
            'payment_method'  => 'Virtual Account BNI',
            'refund_bank'     => 'BNI · 0891-2736-45',
            'refund_holder'   => 'a.n. Raka Pratama',
            'original_amount' => 150000,
            'admin_fee'       => 0,
            'amount'          => 150000,
            'reason'          => 'Pengajuan melewati batas waktu',
            'reason_detail'   => 'Pengajuan pembatalan dikirimkan pada hari-H kurang dari 3 jam sebelum jadwal mulai.',
            'submitted_at'    => '25 Nov 2026, 11:05 WIB',
            'date'            => '2026-11-25',
            'reject_note'     => 'Pengajuan diajukan kurang dari 24 jam (H-1) sebelum jadwal mulai.',
        ],
    ];
@endphp

@section('title', 'Daftar Refund — Finance Pangrango Space')

@section('content')
    <div x-data="financeRefunds()" @keydown.escape.window="modal = null" class="space-y-6">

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
                            <td class="py-4 px-4 text-slate-600" x-text="r.reason"></td>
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

                                    <template x-if="r.status === 'Menunggu'">
                                        <div class="inline-flex items-center gap-1.5">
                                            <button @click="modal = { action: 'approve', item: r }" type="button" class="px-3.5 py-1 rounded-full bg-[#94DD22] hover:bg-[#83CA10] text-[#1B3800] font-sans text-[11px] font-bold cursor-pointer">Setuju</button>
                                            <button @click="modal = { action: 'reject', item: r }" type="button" class="px-3.5 py-1 rounded-full border border-red-200 hover:bg-red-50 text-red-600 font-sans text-[11px] font-bold cursor-pointer">Tolak</button>
                                        </div>
                                    </template>
                                    <template x-if="r.status !== 'Menunggu'">
                                        <span class="font-sans text-[11px] font-bold text-slate-500 pl-1">Selesai</span>
                                    </template>
                                </div>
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
                <button @click="if (page > 1) page--" :disabled="page === 1" type="button" class="px-3.5 py-1.5 rounded-full border border-slate-200 text-[#1B3800] font-semibold disabled:opacity-40 cursor-pointer">Sebelumnya</button>
                <template x-for="p in totalPages" :key="p">
                    <button @click="page = p" :class="page === p ? 'bg-[#1B3800] text-white border-[#1B3800]' : 'bg-white text-[#1B3800] border-slate-200'" type="button" class="w-8 h-8 rounded-full border font-bold cursor-pointer" x-text="p"></button>
                </template>
                <button @click="if (page < totalPages) page++" :disabled="page === totalPages" type="button" class="px-3.5 py-1.5 rounded-full border border-slate-200 text-[#1B3800] font-semibold disabled:opacity-40 cursor-pointer">Berikutnya</button>
            </div>
        </div>

        {{-- Panel Detail Pengajuan Refund (Muncul di Bawah Saat Tombol Detail Diklik) --}}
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
                {{-- Kolom 1: INFORMASI KUSTOMER --}}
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

                {{-- Kolom 2: PEMBAYARAN & REKENING TUJUAN --}}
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

                {{-- Kolom 3: ALASAN & RINCIAN --}}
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
                    </div>
                </div>
            </div>

            {{-- Catatan Penolakan (Jika Ditolak) --}}
            <div x-show="selectedRefund?.status === 'Ditolak' && selectedRefund?.reject_note" class="rounded-2xl border border-red-200 bg-red-50/70 p-4 text-xs text-red-700">
                <span class="font-sans font-bold">Catatan Penolakan Finance:</span>
                <span x-text="selectedRefund?.reject_note"></span>
            </div>

            {{-- Aksi Cepat dari Panel Detail --}}
            <div x-show="selectedRefund?.status === 'Menunggu'" class="flex flex-wrap items-center justify-end gap-2.5 pt-1">
                <button
                    @click="modal = { action: 'reject', item: selectedRefund }"
                    type="button"
                    class="px-5 py-2 rounded-full border border-red-200 hover:bg-red-50 text-red-600 font-sans text-xs font-bold cursor-pointer"
                >
                    Tolak Pengajuan
                </button>
                <button
                    @click="modal = { action: 'approve', item: selectedRefund }"
                    type="button"
                    class="px-5 py-2 rounded-full bg-[#94DD22] hover:bg-[#83CA10] text-[#1B3800] font-sans text-xs font-extrabold cursor-pointer"
                >
                    Setujui Refund
                </button>
            </div>
        </section>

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

    <script>
        function financeRefunds() {
            return {
                status: 'all',
                dateStart: '',
                dateEnd: '',
                search: '',
                page: 1,
                perPage: 3,
                selectedRefund: null,
                modal: null,
                rejectNote: '',
                toast: '',
                refunds: @js($refunds),
                formatRupiah(n) {
                    return 'Rp' + new Intl.NumberFormat('id-ID').format(Number(n) || 0);
                },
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
                confirmDecision() {
                    if (!this.modal) return;
                    const { action, item } = this.modal;
                    item.status = action === 'approve' ? 'Disetujui' : 'Ditolak';
                    if (action === 'reject' && this.rejectNote.trim()) {
                        item.reject_note = this.rejectNote.trim();
                    }
                    this.toast = `Refund ${item.id} (${item.customer}) berhasil ${item.status.toLowerCase()}.`;
                    this.modal = null;
                    this.rejectNote = '';
                    setTimeout(() => { this.toast = ''; }, 3500);
                },
            };
        }
    </script>
@endsection
