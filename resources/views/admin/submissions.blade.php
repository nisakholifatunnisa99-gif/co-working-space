@extends(app(\App\Services\RolePermissionService::class)->layoutForUser(auth()->user(), 'layouts.admin'))

@php
    $submissions = $submissions ?? [];
@endphp

@section('title', 'Riwayat Pengajuan Perubahan — Admin Pangrango Space')

@section('content')
    <div x-data="adminSubmissions()" class="space-y-6">

        {{-- Header --}}
        <div class="pb-4 border-b border-slate-200/80 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h1 class="font-sans text-2xl sm:text-3xl font-extrabold text-[#1B3800] tracking-tight">Riwayat Pengajuan Perubahan</h1>
                <p class="mt-0.5 font-body text-xs sm:text-sm text-slate-600">
                    Pantau status pengajuan ruangan baru, menu baru, dan paket baru ke Owner
                </p>
            </div>
            @include('partials.view-mode-toggle', ['model' => 'viewMode', 'label' => 'Tampilan perbandingan pengajuan'])
        </div>

        {{-- Filter Bar --}}
        <div class="grid grid-cols-2 lg:flex lg:flex-wrap items-center gap-2.5">
            {{-- Pencarian --}}
            <div class="relative col-span-2 lg:flex-1 lg:min-w-[210px]">
                <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none">
                    <iconify-icon icon="lucide:search" width="15" height="15" class="block"></iconify-icon>
                </span>
                <input
                    x-model="search"
                    @input="page = 1"
                    type="search"
                    placeholder="Cari kode, ringkasan, atau jenis..."
                    class="w-full pl-9 pr-4 py-2 rounded-full bg-[#F4F6EE] border border-slate-200/80 text-xs text-[#1B3800] placeholder:text-slate-400 focus:outline-none focus:border-[#94DD22]"
                >
            </div>

            {{-- Tanggal Mulai --}}
            <label class="flex flex-col lg:flex-row lg:items-center gap-1 lg:gap-2 text-[11px] font-medium text-slate-500">
                <span class="whitespace-nowrap pl-1 lg:pl-0">Tanggal Mulai</span>
                <input
                    x-model="startDate"
                    :max="endDate || ''"
                    @change="page = 1"
                    type="date"
                    class="w-full lg:w-auto px-3 py-2 rounded-full bg-[#F4F6EE] border border-slate-200/80 text-xs text-[#1B3800] focus:outline-none focus:border-[#94DD22]"
                >
            </label>

            {{-- Tanggal Akhir --}}
            <label class="flex flex-col lg:flex-row lg:items-center gap-1 lg:gap-2 text-[11px] font-medium text-slate-500">
                <span class="whitespace-nowrap pl-1 lg:pl-0">Tanggal Akhir</span>
                <input
                    x-model="endDate"
                    :min="startDate || ''"
                    @change="page = 1"
                    type="date"
                    class="w-full lg:w-auto px-3 py-2 rounded-full bg-[#F4F6EE] border border-slate-200/80 text-xs text-[#1B3800] focus:outline-none focus:border-[#94DD22]"
                >
            </label>

            {{-- Filter Status --}}
            <select
                x-model="statusFilter"
                @change="page = 1"
                class="w-full lg:w-auto px-3.5 py-2 rounded-full bg-[#F4F6EE] border border-slate-200/80 font-sans text-xs font-semibold text-[#1B3800] cursor-pointer focus:outline-none focus:border-[#94DD22]"
            >
                <option value="all">Semua Status</option>
                <option value="Pending">Pending</option>
                <option value="Disetujui">Disetujui</option>
                <option value="Ditolak">Ditolak</option>
            </select>

            {{-- Filter Jenis Data --}}
            <select
                x-model="typeFilter"
                @change="page = 1"
                class="w-full lg:w-auto px-3.5 py-2 rounded-full bg-[#F4F6EE] border border-slate-200/80 font-sans text-xs font-semibold text-[#1B3800] cursor-pointer focus:outline-none focus:border-[#94DD22]"
            >
                <option value="all">Semua Jenis Data</option>
                <option value="Ruangan">Ruangan</option>
                <option value="Menu">Menu</option>
                <option value="Paket">Paket</option>
                <option value="Fasilitas">Fasilitas</option>
            </select>

            {{-- Jumlah per Halaman --}}
            <select
                x-model.number="perPage"
                @change="page = 1"
                class="col-span-2 sm:col-span-1 lg:w-auto w-full px-3.5 py-2 rounded-full bg-[#F4F6EE] border border-slate-200/80 font-sans text-xs font-semibold text-[#1B3800] cursor-pointer focus:outline-none focus:border-[#94DD22]"
            >
                <option :value="10">10 / halaman</option>
                <option :value="5">5 / halaman</option>
                <option :value="25">25 / halaman</option>
            </select>
        </div>

        <div x-cloak x-show="dateRangeError !== ''" class="rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-xs font-semibold text-red-700" x-text="dateRangeError"></div>

        {{-- Daftar Kartu Pengajuan --}}
        <div class="space-y-4">
            <template x-for="item in paginated" :key="item.code">
                <article class="rounded-2xl border border-slate-200 bg-white p-5 sm:p-6 space-y-4">
                    {{-- Baris Atas: Meta, Judul, Alasan & Badge Status --}}
                    <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-2.5">
                        <div>
                            <p class="font-body text-[11px] text-slate-500">
                                <span class="font-mono font-bold text-[#1B3800]" x-text="item.code"></span>
                                <span class="mx-1">&middot;</span>
                                <span class="font-sans font-bold text-[#1B3800]" x-text="`${item.data_type} (${item.action})`"></span>
                                <span class="mx-1">&middot;</span>
                                <span x-text="`Pengaju: ${item.requester}`"></span>
                                <span class="mx-1">&middot;</span>
                                <span x-text="item.timestamp"></span>
                            </p>
                            <h2 class="mt-1.5 font-sans text-base sm:text-lg font-extrabold text-[#1B3800]" x-text="item.title"></h2>
                            <p class="mt-1 font-body text-xs text-slate-500" x-text="`Alasan Pengajuan: ${item.reason}`"></p>
                        </div>

                        <span
                            :class="{
                                'bg-orange-50 text-amber-700 border-orange-200': item.status === 'Pending',
                                'bg-[#D7F59E] text-[#1B3800] border-[#94DD22]': item.status === 'Disetujui',
                                'bg-red-50 text-red-700 border-red-200': item.status === 'Ditolak'
                            }"
                            class="self-start px-3 py-1 rounded-full border font-sans text-[11px] font-bold shrink-0"
                            x-text="item.status"
                        ></span>
                    </div>

                    {{-- Tabel Perbandingan Field --}}
                    <div x-show="viewMode === 'table'" class="rounded-xl border border-slate-200/80 overflow-x-auto">
                        <table class="w-full text-left border-collapse min-w-[520px]">
                            <thead>
                                <tr class="bg-[#F4F6EE] text-[#1B3800] font-sans text-xs font-bold">
                                    <th class="py-2.5 px-5 w-1/3">Field</th>
                                    <th class="py-2.5 px-5 w-1/3">Data Lama</th>
                                    <th class="py-2.5 px-5 w-1/3">Data Baru</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-200/80 font-body text-xs">
                                <template x-for="diff in item.diffs" :key="diff.field">
                                    <tr :class="diff.changed ? 'bg-[#EEFAD9]' : 'bg-white'">
                                        <td class="py-2.5 px-5 font-mono font-bold text-[#1B3800]" x-text="diff.field"></td>
                                        <td class="py-2.5 px-5 text-slate-500" x-text="diff.old"></td>
                                        <td
                                            :class="diff.changed ? 'font-bold text-[#1B3800]' : 'text-slate-600'"
                                            class="py-2.5 px-5"
                                            x-text="diff.new"
                                        ></td>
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

                    {{-- Catatan Owner (jika ada) --}}
                    <div
                        x-show="item.owner_note"
                        :class="item.status === 'Ditolak'
                            ? 'bg-red-50 border-red-200 text-red-700'
                            : 'bg-[#F8FAF4] border-slate-200/80 text-slate-700'"
                        class="rounded-xl border px-4 py-2.5 flex items-start gap-2 font-body text-xs"
                    >
                        <iconify-icon
                            icon="lucide:message-square-text"
                            width="15"
                            height="15"
                            :class="item.status === 'Ditolak' ? 'text-red-600' : 'text-[#1B3800]'"
                            class="shrink-0 mt-0.5 block"
                        ></iconify-icon>
                        <p>
                            <span
                                :class="item.status === 'Ditolak' ? 'text-red-800' : 'text-[#1B3800]'"
                                class="font-sans font-bold"
                            >Catatan Owner:</span>
                            <span x-text="item.owner_note"></span>
                        </p>
                    </div>
                </article>
            </template>

            <div x-cloak x-show="paginated.length === 0" class="rounded-2xl border border-dashed border-slate-300 bg-[#F4F6EE]/50 p-10 text-center font-body text-xs text-slate-500">
                Tidak ada riwayat pengajuan perubahan yang cocok dengan filter.
            </div>
        </div>

        {{-- Pagination Footer --}}
        <div class="rounded-2xl border border-slate-200 bg-white px-5 py-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3 font-body text-xs text-slate-500">
            <span x-text="rangeLabel"></span>
            <div class="flex items-center gap-1.5">
                <button
                    @click="if (page > 1) page--"
                    :disabled="page === 1"
                    type="button"
                    class="px-3.5 py-1.5 rounded-full border border-slate-200 text-[#1B3800] font-semibold disabled:opacity-40 cursor-pointer hover:bg-[#F4F6EE] transition-colors"
                >
                    &lt; Sebelumnya
                </button>
                <template x-for="p in totalPages" :key="p">
                    <button
                        @click="page = p"
                        :class="page === p ? 'bg-[#1B3800] text-white border-[#1B3800]' : 'bg-white text-[#1B3800] border-slate-200 hover:bg-[#F4F6EE]'"
                        type="button"
                        class="w-8 h-8 rounded-full border font-bold cursor-pointer transition-colors"
                        x-text="p"
                    ></button>
                </template>
                <button
                    @click="if (page < totalPages) page++"
                    :disabled="page === totalPages"
                    type="button"
                    class="px-3.5 py-1.5 rounded-full border border-slate-200 text-[#1B3800] font-semibold disabled:opacity-40 cursor-pointer hover:bg-[#F4F6EE] transition-colors"
                >
                    Berikutnya &gt;
                </button>
            </div>
        </div>
    </div>

    <script>
        function adminSubmissions() {
            return {
                search: '',
                viewMode: 'table',
                startDate: '',
                endDate: '',
                statusFilter: 'all',
                typeFilter: 'all',
                page: 1,
                perPage: 10,
                submissions: @js($submissions),
                get dateRangeError() {
                    if (this.startDate && this.endDate && this.endDate < this.startDate) {
                        return 'Tanggal akhir tidak boleh lebih awal dari tanggal mulai.';
                    }
                    return '';
                },
                get filtered() {
                    if (this.dateRangeError !== '') return [];
                    const q = this.search.trim().toLowerCase();
                    return this.submissions.filter((item) => {
                        const matchStatus = this.statusFilter === 'all' || item.status === this.statusFilter;
                        const matchType = this.typeFilter === 'all' || item.data_type === this.typeFilter;
                        const matchStart = !this.startDate || item.date >= this.startDate;
                        const matchEnd = !this.endDate || item.date <= this.endDate;
                        const matchQuery = !q || `${item.code} ${item.title} ${item.data_type} ${item.action} ${item.reason}`.toLowerCase().includes(q);
                        return matchStatus && matchType && matchStart && matchEnd && matchQuery;
                    });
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
            };
        }
    </script>
@endsection
