@extends('layouts.superadmin')

@php
    $roleColumns = $roleColumns ?? \App\Services\RolePermissionService::ROLE_COLUMNS;
    $matrix = $matrix ?? [];
    $permissionsConfig = [
        'roleColumns' => $roleColumns,
        'matrix'      => $matrix,
        'updateUrl'   => $updateUrl ?? route('superadmin.permissions.update'),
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
            crudaOptions: [
                { code: 'C', name: 'Create',  desc: 'Menambah data baru' },
                { code: 'R', name: 'Read',    desc: 'Melihat daftar & detail data' },
                { code: 'U', name: 'Update',  desc: 'Mengubah data yang ada' },
                { code: 'D', name: 'Delete',  desc: 'Menghapus data' },
                { code: 'A', name: 'Approve', desc: 'Menyetujui / memverifikasi aksi' },
            ],
            editing: null,
            draftPerms: [],
            submitting: false,
            modalError: '',
            toast: '',
            init() {
                const el = document.getElementById('superadmin-permissions-config');
                if (el) {
                    const cfg = JSON.parse(el.textContent || '{}');
                    this.roleColumns = Array.isArray(cfg.roleColumns) ? cfg.roleColumns : [];
                    this.matrix = Array.isArray(cfg.matrix) ? cfg.matrix : [];
                    this.updateUrl = cfg.updateUrl || '';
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
            openEditor(rowIdx, roleKey, roleLabel) {
                this.modalError = '';
                this.editing = { rowIdx, roleKey, roleLabel };
                this.draftPerms = [...(this.matrix[rowIdx]?.perms?.[roleKey] || [])];
            },
            toggleDraft(code) {
                if (this.draftPerms.includes(code)) {
                    this.draftPerms = this.draftPerms.filter((c) => c !== code);
                } else {
                    this.draftPerms.push(code);
                }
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

                    this.matrix[rowIdx].perms[roleKey] = Array.isArray(data.perms) ? data.perms : sortedPerms;
                    const modName = row.module;
                    this.editing = null;
                    this.draftPerms = [];
                    this.modalError = '';
                    this.toast = data.message || `Hak akses ${roleLabel} pada '${modName}' berhasil disimpan ke database.`;
                    setTimeout(() => { this.toast = ''; }, 4000);
                } catch (e) {
                    this.modalError = 'Terjadi kesalahan jaringan saat menyimpan hak akses.';
                } finally {
                    this.submitting = false;
                }
            }
        }"
        @keydown.escape.window="closeEditor()"
        class="space-y-5"
    >

        {{-- Header --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-slate-200/80">
            <div>
                <h1 class="font-sans text-2xl sm:text-3xl font-extrabold text-[#1B3800] tracking-tight">Manajemen Hak Akses Akun</h1>
                <p class="mt-0.5 font-body text-xs text-slate-500">Data hak akses CRUDA tersinkronisasi dengan database &middot; klik sel untuk mengubah izin setiap role</p>
            </div>

            <a
                href="{{ route('superadmin.accounts', ['tambah' => 1]) }}"
                class="self-start sm:self-auto px-5 py-2.5 rounded-full bg-[#94DD22] hover:bg-[#83CA10] text-[#1B3800] font-sans text-xs font-extrabold transition-all shadow-xs shrink-0"
            >
                + Tambah Akun
            </a>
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
            <table class="w-full text-left border-collapse min-w-[920px]">
                <thead>
                    <tr class="bg-[#F4F6EE] text-[#1B3800] font-sans text-xs font-bold">
                        <th class="py-3.5 px-5 w-64">Modul / Fitur</th>
                        @foreach ($roleColumns as $col)
                            <th class="py-3.5 px-2.5 text-center">{{ $col['label'] }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 font-body text-xs">
                    <template x-for="(row, rowIdx) in matrix" :key="row.code">
                        <tr class="hover:bg-slate-50/70">
                            <td class="py-3.5 px-5 font-sans text-xs font-bold text-[#1B3800]" x-text="row.module"></td>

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
                        </div>
                        <button @click="closeEditor()" :disabled="submitting" type="button" class="text-slate-400 hover:text-slate-700 disabled:opacity-50 cursor-pointer">
                            <iconify-icon icon="lucide:x" width="18" height="18" class="block"></iconify-icon>
                        </button>
                    </div>

                    <div x-show="modalError !== ''" class="p-3 rounded-xl bg-red-50 border border-red-200 text-xs font-semibold text-red-700" x-text="modalError"></div>

                    <div class="space-y-2">
                        <template x-for="opt in crudaOptions" :key="opt.code">
                            <label class="flex items-center justify-between p-3 rounded-xl border border-slate-200 hover:bg-[#F4F6EE]/70 cursor-pointer">
                                <div class="flex items-center gap-2.5">
                                    <span
                                        :class="opt.code === 'A' ? 'bg-[#94DD22] text-[#1B3800]' : 'bg-[#1B3800] text-white'"
                                        class="w-6 h-6 rounded-md font-sans text-[11px] font-extrabold inline-flex items-center justify-center"
                                        x-text="opt.code"
                                    ></span>
                                    <div>
                                        <p class="font-sans text-xs font-bold text-[#1B3800]" x-text="opt.name"></p>
                                        <p class="font-body text-[11px] text-slate-500" x-text="opt.desc"></p>
                                    </div>
                                </div>
                                <input
                                    type="checkbox"
                                    :checked="draftPerms.includes(opt.code)"
                                    @change="toggleDraft(opt.code)"
                                    class="w-4 h-4 accent-[#1B3800] rounded cursor-pointer"
                                >
                            </label>
                        </template>
                    </div>

                    <div class="flex items-center justify-between pt-2">
                        <div class="flex items-center gap-2">
                            <button @click="draftPerms = []" :disabled="submitting" type="button" class="font-sans text-[11px] font-bold text-slate-500 hover:text-red-600 disabled:opacity-50 cursor-pointer">Kosongkan</button>
                            <span class="text-slate-300">&middot;</span>
                            <button @click="draftPerms = ['C', 'R', 'U', 'D', 'A']" :disabled="submitting" type="button" class="font-sans text-[11px] font-bold text-[#1B3800] hover:underline disabled:opacity-50 cursor-pointer">Pilih Semua</button>
                        </div>
                        <button @click="applyEditor()" :disabled="submitting" type="button" class="px-5 py-2 rounded-full bg-[#94DD22] hover:bg-[#83CA10] disabled:opacity-50 font-sans text-xs font-extrabold text-[#1B3800] cursor-pointer" x-text="submitting ? 'Menyimpan...' : 'Simpan'">
                            Simpan
                        </button>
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
