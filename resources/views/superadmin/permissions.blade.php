@extends(app(\App\Services\RolePermissionService::class)->layoutForUser(auth()->user(), 'layouts.superadmin'))

@php
    $roleColumns = $roleColumns ?? \App\Services\RolePermissionService::ROLE_COLUMNS;
    $matrix = $matrix ?? [];
    $permissionsConfig = [
        'roleColumns' => $roleColumns,
        'matrix'      => $matrix,
        'updateUrl'   => $updateUrl ?? route('superadmin.permissions.update'),
        'resetUrl'    => $resetUrl ?? route('superadmin.permissions.reset'),
    ];
@endphp

@section('title', 'Manajemen Hak Akses Akun — Pangrango Space')

@section('content')
    <script type="application/json" id="superadmin-permissions-config">@json($permissionsConfig)</script>

    <div
        x-data="{
            order: ['C', 'R', 'U', 'D', 'A'],
            roleColumns: [],
            matrix: [],
            updateUrl: '',
            resetUrl: '',
            moduleHints: {
                registrasi_profil: 'Halaman Ubah Password & profil akun',
                katalog_pemesanan_mandiri: 'Pesan Menu & Pesan Ruangan (Customer)',
                riwayat_transaksi_pribadi: 'Riwayat Pesanan, Riwayat Poin & Bayar (Customer)',
                transaksi_pos: 'Transaksi Menu, Ruangan & Riwayat Kasir',
                manajemen_ruangan: 'Manajemen Ruangan Admin & Persetujuan Owner',
                manajemen_fasilitas: 'Manajemen Fasilitas Admin & Persetujuan Owner',
                manajemen_kategori: 'Tambah / Kelola Kategori Menu Admin',
                manajemen_menu_paket: 'Manajemen Menu & Paket Admin & Persetujuan Owner',
                manajemen_pesanan: 'Riwayat Transaksi Admin & Perubahan Status Kasir',
                verifikasi_pembayaran_refund: 'Daftar Refund & Riwayat Transaksi Finance',
                laporan_keuangan: 'Laporan Keuangan Finance & Owner (PDF/Excel)',
                laporan_operasional: 'Laporan Operasional Owner & Riwayat Pengajuan Admin',
                pengaturan_sistem: 'Manajemen Akun, Hak Akses, Poin/Pajak & Audit Log Owner',
            },
            crudaOptions: [
                { code: 'C', name: 'Create',  desc: 'Menambah data / membuat transaksi baru' },
                { code: 'R', name: 'Read',    desc: 'Membuka halaman & melihat daftar/detail data' },
                { code: 'U', name: 'Update',  desc: 'Mengubah data atau status yang ada' },
                { code: 'D', name: 'Delete',  desc: 'Menghapus data' },
                { code: 'A', name: 'Approve', desc: 'Menyetujui / menolak pengajuan & refund' },
            ],
            editing: null,
            draftPerms: [],
            submitting: false,
            resetModalOpen: false,
            resetting: false,
            modalError: '',
            toast: '',
            init() {
                const el = document.getElementById('superadmin-permissions-config');
                if (el) {
                    const cfg = JSON.parse(el.textContent || '{}');
                    this.roleColumns = Array.isArray(cfg.roleColumns) ? cfg.roleColumns : [];
                    this.matrix = Array.isArray(cfg.matrix) ? cfg.matrix : [];
                    this.updateUrl = cfg.updateUrl || '';
                    this.resetUrl = cfg.resetUrl || '';
                }
            },
            formatPerms(list) {
                if (!list || list.length === 0) return 'Tidak Ada';
                return this.order.filter((c) => list.includes(c)).join(', ');
            },
            cellPillClass(list) {
                if (!list || list.length === 0) {
                    return 'bg-[#F4F6EE] border-transparent text-slate-400';
                }
                if (list.includes('A')) {
                    return 'bg-[#D7F59E] border-[#94DD22] text-[#1B3800]';
                }
                return 'bg-[#E9F9D2] border-[#1B3800]/60 text-[#1B3800]';
            },
            isLockedPerm(code) {
                if (!this.editing) return false;
                const row = this.matrix[this.editing.rowIdx];
                return Boolean(
                    row &&
                    row.code === 'pengaturan_sistem' &&
                    this.editing.roleKey === 'superadmin' &&
                    (code === 'R' || code === 'U')
                );
            },
            openEditor(rowIdx, roleKey, roleLabel) {
                this.modalError = '';
                this.editing = { rowIdx, roleKey, roleLabel };
                this.draftPerms = [...(this.matrix[rowIdx]?.perms?.[roleKey] || [])];
            },
            toggleDraft(code) {
                if (this.isLockedPerm(code)) return;
                if (this.draftPerms.includes(code)) {
                    this.draftPerms = this.draftPerms.filter((c) => c !== code);
                } else {
                    this.draftPerms = [...this.draftPerms, code];
                }
            },
            clearDraft() {
                if (!this.editing) return;
                const row = this.matrix[this.editing.rowIdx];
                if (row && row.code === 'pengaturan_sistem' && this.editing.roleKey === 'superadmin') {
                    this.draftPerms = ['R', 'U'];
                    return;
                }
                this.draftPerms = [];
            },
            selectAllDraft() {
                this.draftPerms = ['C', 'R', 'U', 'D', 'A'];
            },
            closeEditor() {
                if (this.submitting) return;
                this.editing = null;
                this.draftPerms = [];
                this.modalError = '';
            },
            async applyEditor() {
                if (!this.editing || this.submitting || !this.updateUrl) return;
                const { rowIdx, roleKey, roleLabel } = this.editing;
                const row = this.matrix[rowIdx];
                if (!row) return;

                const sortedPerms = this.order.filter((c) => this.draftPerms.includes(c));
                this.modalError = '';
                this.submitting = true;

                try {
                    const res = await fetch(this.updateUrl, {
                        method: 'PUT',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content || ''
                        },
                        body: JSON.stringify({
                            module_code: row.code,
                            role: roleKey,
                            perms: sortedPerms
                        })
                    });

                    const data = await res.json().catch(() => ({}));
                    if (!res.ok || !data.ok) {
                        const firstErr = data?.errors ? Object.values(data.errors).flat()[0] : null;
                        this.modalError = firstErr || data.message || 'Gagal menyimpan perubahan hak akses.';
                        return;
                    }

                    const updatedPerms = Array.isArray(data.perms) ? data.perms : sortedPerms;
                    this.matrix[rowIdx].perms = {
                        ...this.matrix[rowIdx].perms,
                        [roleKey]: updatedPerms,
                    };
                    const modName = row.module;
                    this.editing = null;
                    this.draftPerms = [];
                    this.modalError = '';
                    this.toast = data.message || `Hak akses ${roleLabel} pada '${modName}' berhasil disimpan ke database.`;
                    setTimeout(() => { this.toast = ''; }, 4500);
                } catch (e) {
                    this.modalError = 'Terjadi kesalahan jaringan saat menyimpan hak akses.';
                } finally {
                    this.submitting = false;
                }
            },
            async confirmResetDefault() {
                if (this.resetting || !this.resetUrl) return;
                this.resetting = true;
                try {
                    const res = await fetch(this.resetUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content || ''
                        }
                    });
                    const data = await res.json().catch(() => ({}));
                    if (res.ok && data.ok && Array.isArray(data.matrix)) {
                        this.matrix = data.matrix;
                        this.resetModalOpen = false;
                        this.toast = data.message || 'Matriks hak akses berhasil dikembalikan ke default.';
                        setTimeout(() => { this.toast = ''; }, 4500);
                    }
                } finally {
                    this.resetting = false;
                }
            }
        }"
        @keydown.escape.window="closeEditor(); if (!resetting) resetModalOpen = false"
        class="space-y-5"
    >

        {{-- Header --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-slate-200/80">
            <div>
                <h1 class="font-sans text-2xl sm:text-3xl font-extrabold text-[#1B3800] tracking-tight">Manajemen Hak Akses Akun</h1>
                <p class="mt-0.5 font-body text-xs text-slate-500">Perubahan izin langsung berlaku pada menu sidebar dan akses rute setiap role secara real-time</p>
            </div>

            <div class="flex flex-wrap items-center gap-2 shrink-0">
                <button
                    @click="resetModalOpen = true"
                    type="button"
                    class="px-4 py-2.5 rounded-full border border-slate-200 bg-[#F4F6EE] hover:bg-[#D7F59E]/60 text-[#1B3800] font-sans text-xs font-bold inline-flex items-center gap-1.5 transition-colors cursor-pointer"
                >
                    <iconify-icon icon="lucide:rotate-ccw" width="14" height="14" class="block"></iconify-icon>
                    <span>Reset Default</span>
                </button>
                <a
                    href="{{ route('superadmin.accounts', ['tambah' => 1]) }}"
                    class="px-5 py-2.5 rounded-full bg-[#94DD22] hover:bg-[#83CA10] text-[#1B3800] font-sans text-xs font-extrabold transition-all shadow-xs"
                >
                    + Tambah Akun
                </a>
            </div>
        </div>

        @if (session('success'))
            <div class="p-3.5 rounded-2xl bg-lime-50 border border-[#C3E69A] text-xs font-semibold text-[#1B3800]">
                {{ session('success') }}
            </div>
        @endif

        {{-- Legend Kode Akses (CRUDA) --}}
        <div class="rounded-2xl border border-slate-200 bg-white px-4 py-3 flex flex-wrap items-center gap-x-5 gap-y-2 text-xs">
            <span class="font-sans font-bold text-[#1B3800]">Kode Akses (CRUDA):</span>

            <span class="inline-flex items-center gap-1.5 text-slate-600">
                <span class="w-5 h-5 rounded-md bg-[#1B3800] text-white font-sans text-[10px] font-extrabold inline-flex items-center justify-center">C</span>
                Create
            </span>
            <span class="inline-flex items-center gap-1.5 text-slate-600">
                <span class="w-5 h-5 rounded-md bg-[#1B3800] text-white font-sans text-[10px] font-extrabold inline-flex items-center justify-center">R</span>
                Read
            </span>
            <span class="inline-flex items-center gap-1.5 text-slate-600">
                <span class="w-5 h-5 rounded-md bg-[#1B3800] text-white font-sans text-[10px] font-extrabold inline-flex items-center justify-center">U</span>
                Update
            </span>
            <span class="inline-flex items-center gap-1.5 text-slate-600">
                <span class="w-5 h-5 rounded-md bg-[#1B3800] text-white font-sans text-[10px] font-extrabold inline-flex items-center justify-center">D</span>
                Delete
            </span>
            <span class="inline-flex items-center gap-1.5 text-slate-600">
                <span class="w-5 h-5 rounded-md bg-[#94DD22] text-[#1B3800] font-sans text-[10px] font-extrabold inline-flex items-center justify-center">A</span>
                Approve
            </span>
        </div>

        {{-- Tabel Matriks Hak Akses --}}
        <div class="rounded-2xl border border-slate-200 bg-white overflow-x-auto">
            <table class="w-full text-left border-collapse min-w-[940px]">
                <thead>
                    <tr class="bg-[#F4F6EE] text-[#1B3800] font-sans text-xs font-bold">
                        <th class="py-3.5 px-5 w-72">Modul / Fitur</th>
                        @foreach ($roleColumns as $col)
                            <th class="py-3.5 px-2.5 text-center">{{ $col['label'] }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 font-body text-xs">
                    <template x-for="(row, rowIdx) in matrix" :key="row.code">
                        <tr class="hover:bg-slate-50/70">
                            <td class="py-3.5 px-5">
                                <p class="font-sans text-xs font-bold text-[#1B3800]" x-text="row.module"></p>
                                <p x-show="moduleHints[row.code]" class="mt-0.5 text-[10px] text-slate-400" x-text="moduleHints[row.code]"></p>
                            </td>

                            <template x-for="col in roleColumns" :key="col.key">
                                <td class="py-3 px-2 text-center">
                                    <button
                                        @click="openEditor(rowIdx, col.key, col.label)"
                                        :class="cellPillClass(row.perms[col.key])"
                                        type="button"
                                        class="w-full min-w-[100px] px-3 py-1.5 rounded-full border font-sans text-[11px] font-bold inline-flex items-center justify-between gap-1.5 transition-all hover:opacity-90 cursor-pointer"
                                    >
                                        <span class="truncate" x-text="formatPerms(row.perms[col.key])"></span>
                                        <iconify-icon icon="lucide:chevron-down" width="12" height="12" class="shrink-0 opacity-70"></iconify-icon>
                                    </button>
                                </td>
                            </template>
                        </tr>
                    </template>

                    <tr x-cloak x-show="matrix.length === 0">
                        <td colspan="{{ count($roleColumns) + 1 }}" class="py-10 px-5 text-center text-slate-400">
                            Belum ada data hak akses di database.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        {{-- Modal Editor Hak Akses CRUDA --}}
        <template x-teleport="body">
            <div x-cloak x-show="editing !== null" x-transition.opacity.duration.200ms class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/45 backdrop-blur-xs">
                <div x-show="editing !== null" x-transition.scale.95.duration.220ms @click.outside="closeEditor()" class="w-full max-w-sm rounded-3xl bg-white p-6 shadow-xl space-y-4">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <span class="inline-block px-2.5 py-0.5 rounded-full bg-[#D7F59E] text-[#1B3800] font-sans text-[10px] font-extrabold" x-text="editing ? editing.roleLabel : ''"></span>
                            <h3 class="mt-1.5 font-sans text-base font-extrabold text-[#1B3800]" x-text="editing ? matrix[editing.rowIdx]?.module : ''"></h3>
                            <p x-show="editing && moduleHints[matrix[editing.rowIdx]?.code]" class="mt-0.5 font-body text-[11px] text-slate-500" x-text="editing ? moduleHints[matrix[editing.rowIdx]?.code] : ''"></p>
                        </div>
                        <button @click="closeEditor()" :disabled="Boolean(submitting)" type="button" class="text-slate-400 hover:text-slate-700 disabled:opacity-50 cursor-pointer">
                            <iconify-icon icon="lucide:x" width="18" height="18" class="block"></iconify-icon>
                        </button>
                    </div>

                    <div x-show="modalError !== ''" class="p-3 rounded-xl bg-red-50 border border-red-200 text-xs font-semibold text-red-700" x-text="modalError"></div>

                    <div class="space-y-2">
                        <template x-for="opt in crudaOptions" :key="opt.code">
                            <label
                                :class="isLockedPerm(opt.code) ? 'bg-[#F4F6EE]/80 border-[#C3E69A] cursor-not-allowed' : 'border-slate-200 hover:bg-[#F4F6EE]/70 cursor-pointer'"
                                class="flex items-center justify-between p-3 rounded-xl border"
                            >
                                <div class="flex items-center gap-2.5">
                                    <span
                                        :class="opt.code === 'A' ? 'bg-[#94DD22] text-[#1B3800]' : 'bg-[#1B3800] text-white'"
                                        class="w-6 h-6 rounded-md font-sans text-[11px] font-extrabold inline-flex items-center justify-center shrink-0"
                                        x-text="opt.code"
                                    ></span>
                                    <div>
                                        <p class="font-sans text-xs font-bold text-[#1B3800] inline-flex items-center gap-1.5">
                                            <span x-text="opt.name"></span>
                                            <span x-show="isLockedPerm(opt.code)" class="px-1.5 py-0.5 rounded bg-[#D7F59E] text-[#1B3800] text-[9px] font-extrabold">Wajib</span>
                                        </p>
                                        <p class="font-body text-[11px] text-slate-500" x-text="opt.desc"></p>
                                    </div>
                                </div>
                                <input
                                    type="checkbox"
                                    :checked="draftPerms.includes(opt.code)"
                                    :disabled="Boolean(submitting || isLockedPerm(opt.code))"
                                    @change="toggleDraft(opt.code)"
                                    class="w-4 h-4 accent-[#1B3800] rounded cursor-pointer disabled:opacity-60"
                                >
                            </label>
                        </template>
                    </div>

                    <div class="flex items-center justify-between pt-2">
                        <div class="flex items-center gap-2">
                            <button @click="clearDraft()" :disabled="Boolean(submitting)" type="button" class="font-sans text-[11px] font-bold text-slate-500 hover:text-red-600 disabled:opacity-50 cursor-pointer">Kosongkan</button>
                            <span class="text-slate-300">&middot;</span>
                            <button @click="selectAllDraft()" :disabled="Boolean(submitting)" type="button" class="font-sans text-[11px] font-bold text-[#1B3800] hover:underline disabled:opacity-50 cursor-pointer">Pilih Semua</button>
                        </div>
                        <button @click="applyEditor()" :disabled="Boolean(submitting)" type="button" class="px-5 py-2 rounded-full bg-[#94DD22] hover:bg-[#83CA10] disabled:opacity-50 font-sans text-xs font-extrabold text-[#1B3800] cursor-pointer" x-text="submitting ? 'Menyimpan...' : 'Simpan'">
                            Simpan
                        </button>
                    </div>
                </div>
            </div>
        </template>

        {{-- Modal Konfirmasi Reset Default --}}
        <template x-teleport="body">
            <div x-cloak x-show="resetModalOpen" x-transition.opacity.duration.200ms class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/45 backdrop-blur-xs">
                <div x-show="resetModalOpen" x-transition.scale.95.duration.220ms @click.outside="if (!resetting) resetModalOpen = false" class="w-full max-w-sm rounded-3xl bg-white p-6 shadow-xl space-y-4">
                    <h3 class="font-sans text-base font-extrabold text-[#1B3800]">Reset Hak Akses ke Default?</h3>
                    <p class="font-body text-xs text-slate-600 leading-relaxed">
                        Seluruh pengaturan CRUDA pada 13 modul untuk semua role akan dikembalikan ke konfigurasi standar sistem.
                    </p>
                    <div class="flex items-center justify-end gap-2 pt-1">
                        <button @click="resetModalOpen = false" :disabled="Boolean(resetting)" type="button" class="px-4 py-2 rounded-full border border-slate-200 text-slate-600 font-sans text-xs font-bold hover:bg-slate-50 cursor-pointer">Batal</button>
                        <button @click="confirmResetDefault()" :disabled="Boolean(resetting)" type="button" class="px-5 py-2 rounded-full bg-[#1B3800] hover:bg-[#274f02] text-white font-sans text-xs font-bold disabled:opacity-50 cursor-pointer" x-text="resetting ? 'Mereset...' : 'Ya, Reset Default'">Ya, Reset Default</button>
                    </div>
                </div>
            </div>
        </template>

        {{-- Toast Notifikasi --}}
        <template x-teleport="body">
            <div
                x-cloak
                x-show="toast !== ''"
                x-transition
                class="fixed bottom-5 right-5 z-50 px-5 py-3 rounded-2xl bg-[#1B3800] text-white font-sans text-xs font-bold shadow-lg flex items-center gap-2"
            >
                <iconify-icon icon="lucide:check-circle-2" width="16" height="16" class="text-[#94DD22]"></iconify-icon>
                <span x-text="toast"></span>
            </div>
        </template>
    </div>
@endsection
