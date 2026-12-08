@extends('layouts.superadmin')

@php
    $roleColumns = [
        ['key' => 'customer',   'label' => 'Customer'],
        ['key' => 'kasir',      'label' => 'Kasir'],
        ['key' => 'finance',    'label' => 'Finance'],
        ['key' => 'admin',      'label' => 'Admin'],
        ['key' => 'superadmin', 'label' => 'Superadmin'],
        ['key' => 'owner',      'label' => 'Owner'],
    ];

    $matrix = $matrix ?? [
        [
            'module' => 'Registrasi & Profil Pribadi',
            'perms'  => [
                'customer'   => ['C', 'R', 'U'],
                'kasir'      => ['C', 'R', 'U'],
                'finance'    => ['C', 'R', 'U'],
                'admin'      => ['C', 'R', 'U'],
                'superadmin' => ['C', 'R', 'U', 'D', 'A'],
                'owner'      => ['C', 'R', 'U'],
            ],
        ],
        [
            'module' => 'Katalog & Pemesanan Mandiri',
            'perms'  => [
                'customer'   => ['C', 'R'],
                'kasir'      => [],
                'finance'    => [],
                'admin'      => [],
                'superadmin' => [],
                'owner'      => [],
            ],
        ],
        [
            'module' => 'Riwayat Transaksi Pribadi',
            'perms'  => [
                'customer'   => ['C', 'R', 'U'],
                'kasir'      => [],
                'finance'    => [],
                'admin'      => [],
                'superadmin' => [],
                'owner'      => [],
            ],
        ],
        [
            'module' => 'Transaksi POS / Penjualan Langsung',
            'perms'  => [
                'customer'   => [],
                'kasir'      => ['C', 'R', 'U'],
                'finance'    => [],
                'admin'      => ['C', 'R', 'U'],
                'superadmin' => ['C', 'R', 'U', 'D', 'A'],
                'owner'      => [],
            ],
        ],
        [
            'module' => 'Manajemen Ruangan',
            'perms'  => [
                'customer'   => ['R'],
                'kasir'      => ['R'],
                'finance'    => ['R'],
                'admin'      => ['C', 'R', 'U', 'D'],
                'superadmin' => ['C', 'R', 'U', 'D', 'A'],
                'owner'      => ['R'],
            ],
        ],
        [
            'module' => 'Manajemen Fasilitas',
            'perms'  => [
                'customer'   => ['R'],
                'kasir'      => ['R'],
                'finance'    => ['R'],
                'admin'      => ['C', 'R', 'U', 'D'],
                'superadmin' => ['C', 'R', 'U', 'D', 'A'],
                'owner'      => ['R'],
            ],
        ],
        [
            'module' => 'Manajemen Kategori',
            'perms'  => [
                'customer'   => [],
                'kasir'      => ['R'],
                'finance'    => ['R'],
                'admin'      => ['C', 'R', 'U', 'D'],
                'superadmin' => ['C', 'R', 'U', 'D', 'A'],
                'owner'      => ['R'],
            ],
        ],
        [
            'module' => 'Manajemen Menu & Paket Menu',
            'perms'  => [
                'customer'   => ['R'],
                'kasir'      => ['R'],
                'finance'    => ['R'],
                'admin'      => ['C', 'R', 'U', 'D'],
                'superadmin' => ['C', 'R', 'U', 'D', 'A'],
                'owner'      => ['R'],
            ],
        ],
        [
            'module' => 'Manajemen Pesanan & Pengiriman',
            'perms'  => [
                'customer'   => [],
                'kasir'      => ['R', 'U', 'A'],
                'finance'    => ['R'],
                'admin'      => ['C', 'R', 'U', 'A'],
                'superadmin' => ['C', 'R', 'U', 'D', 'A'],
                'owner'      => ['R'],
            ],
        ],
        [
            'module' => 'Verifikasi Pembayaran & Refund',
            'perms'  => [
                'customer'   => [],
                'kasir'      => [],
                'finance'    => ['R', 'U', 'A'],
                'admin'      => [],
                'superadmin' => ['C', 'R', 'U', 'D', 'A'],
                'owner'      => ['R'],
            ],
        ],
        [
            'module' => 'Laporan Keuangan & Laba Rugi',
            'perms'  => [
                'customer'   => [],
                'kasir'      => [],
                'finance'    => ['C', 'R'],
                'admin'      => [],
                'superadmin' => ['C', 'R', 'U', 'D', 'A'],
                'owner'      => ['R'],
            ],
        ],
        [
            'module' => 'Laporan Penjualan & Operasional',
            'perms'  => [
                'customer'   => [],
                'kasir'      => ['R'],
                'finance'    => ['C', 'R'],
                'admin'      => ['C', 'R'],
                'superadmin' => ['C', 'R', 'U', 'D', 'A'],
                'owner'      => ['R'],
            ],
        ],
        [
            'module' => 'Pengaturan Poin, Pajak & Hak Akses',
            'perms'  => [
                'customer'   => [],
                'kasir'      => [],
                'finance'    => [],
                'admin'      => [],
                'superadmin' => ['C', 'R', 'U', 'D', 'A'],
                'owner'      => ['R'],
            ],
        ],
    ];
@endphp

@section('title', 'Manajemen Hak Akses Akun — Pangrango Space')

@section('content')
    <div x-data="superAdminPermissions()" @keydown.escape.window="closeEditor()" class="space-y-5">

        {{-- Header --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-slate-200/80">
            <div>
                <h1 class="font-sans text-2xl sm:text-3xl font-extrabold text-[#1B3800] tracking-tight">Manajemen Hak Akses Akun</h1>
                <p class="mt-0.5 font-body text-xs text-slate-500">Centang fungsi yang diizinkan untuk masing-masing role pengguna</p>
            </div>

            <a
                href="{{ route('superadmin.accounts', ['tambah' => 1]) }}"
                class="self-start sm:self-auto px-5 py-2.5 rounded-full bg-[#94DD22] hover:bg-[#83CA10] text-[#1B3800] font-sans text-xs font-extrabold transition-all shadow-xs shrink-0"
            >
                + Tambah Akun
            </a>
        </div>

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
                    <template x-for="(row, rowIdx) in matrix" :key="row.module">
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
                </tbody>
            </table>
        </div>

        {{-- Modal Editor Hak Akses CRUDA --}}
        <div x-cloak x-show="editing !== null" x-transition.opacity.duration.200ms class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/45 backdrop-blur-xs">
            <div x-show="editing !== null" x-transition.scale.95.duration.220ms @click.outside="closeEditor()" class="w-full max-w-sm rounded-3xl bg-white p-6 shadow-xl space-y-4">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <span class="inline-block px-2.5 py-0.5 rounded-full bg-[#D7F59E] text-[#1B3800] font-sans text-[10px] font-extrabold" x-text="editing ? editing.roleLabel : ''"></span>
                        <h3 class="mt-1.5 font-sans text-base font-extrabold text-[#1B3800]" x-text="editing ? matrix[editing.rowIdx].module : ''"></h3>
                    </div>
                    <button @click="closeEditor()" type="button" class="text-slate-400 hover:text-slate-700 cursor-pointer">
                        <iconify-icon icon="lucide:x" width="18" height="18" class="block"></iconify-icon>
                    </button>
                </div>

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
                        <button @click="draftPerms = []" type="button" class="font-sans text-[11px] font-bold text-slate-500 hover:text-red-600 cursor-pointer">Kosongkan</button>
                        <span class="text-slate-300">&middot;</span>
                        <button @click="draftPerms = ['C', 'R', 'U', 'D', 'A']" type="button" class="font-sans text-[11px] font-bold text-[#1B3800] hover:underline cursor-pointer">Pilih Semua</button>
                    </div>
                    <button @click="applyEditor()" type="button" class="px-5 py-2 rounded-full bg-[#94DD22] hover:bg-[#83CA10] font-sans text-xs font-extrabold text-[#1B3800] cursor-pointer">
                        Simpan
                    </button>
                </div>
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
        function superAdminPermissions() {
            const order = ['C', 'R', 'U', 'D', 'A'];
            return {
                roleColumns: @js($roleColumns),
                matrix: @js($matrix),
                crudaOptions: [
                    { code: 'C', name: 'Create',  desc: 'Menambah data baru' },
                    { code: 'R', name: 'Read',    desc: 'Melihat daftar & detail data' },
                    { code: 'U', name: 'Update',  desc: 'Mengubah data yang ada' },
                    { code: 'D', name: 'Delete',  desc: 'Menghapus data' },
                    { code: 'A', name: 'Approve', desc: 'Menyetujui / memverifikasi aksi' },
                ],
                editing: null,
                draftPerms: [],
                toast: '',
                formatPerms(list) {
                    if (!list || list.length === 0) return 'Tidak Ada';
                    return order.filter((c) => list.includes(c)).join(', ');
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
                    this.editing = { rowIdx, roleKey, roleLabel };
                    this.draftPerms = [...(this.matrix[rowIdx].perms[roleKey] || [])];
                },
                toggleDraft(code) {
                    if (this.draftPerms.includes(code)) {
                        this.draftPerms = this.draftPerms.filter((c) => c !== code);
                    } else {
                        this.draftPerms.push(code);
                    }
                },
                applyEditor() {
                    if (!this.editing) return;
                    const { rowIdx, roleKey, roleLabel } = this.editing;
                    this.matrix[rowIdx].perms[roleKey] = order.filter((c) => this.draftPerms.includes(c));
                    const modName = this.matrix[rowIdx].module;
                    this.closeEditor();
                    this.toast = `Hak akses ${roleLabel} pada "${modName}" diperbarui`;
                    setTimeout(() => { this.toast = ''; }, 3000);
                },
                closeEditor() {
                    this.editing = null;
                    this.draftPerms = [];
                },
            };
        }
    </script>
@endsection
