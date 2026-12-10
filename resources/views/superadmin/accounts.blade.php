@extends('layouts.superadmin')

@php
    $roles = $roles ?? ['Owner', 'Super Admin', 'Admin', 'Finance', 'Kasir', 'Customer'];
    $accounts = $accounts ?? [];
    $openAddModal = request()->boolean('tambah');

    $accountsConfig = [
        'accounts'     => $accounts,
        'openAddModal' => $openAddModal,
    ];
@endphp

@section('title', 'Manajemen Akun — Pangrango Space')

@section('content')
    <script type="application/json" id="superadmin-accounts-config">@json($accountsConfig)</script>

    <div
        x-data="{
            search: '',
            roleFilter: 'all',
            accounts: [],
            modalOpen: false,
            toast: '',
            form: { id: null, name: '', email: '', role: 'Admin', status: 'Aktif', password: '' },
            init() {
                const el = document.getElementById('superadmin-accounts-config');
                if (el) {
                    const cfg = JSON.parse(el.textContent || '{}');
                    this.accounts = Array.isArray(cfg.accounts) ? cfg.accounts : [];
                    this.modalOpen = Boolean(cfg.openAddModal);
                }
            },
            get filteredAccounts() {
                const q = this.search.trim().toLowerCase();
                return this.accounts.filter((a) =>
                    (this.roleFilter === 'all' || a.role === this.roleFilter) &&
                    (!q || `${a.name} ${a.email} ${a.phone || ''} ${a.role}`.toLowerCase().includes(q))
                );
            },
            openCreate() {
                this.form = { id: null, name: '', email: '', role: 'Admin', status: 'Aktif', password: '' };
                this.modalOpen = true;
            },
            openEdit(acc) {
                this.form = { id: acc.id, name: acc.name, email: acc.email, role: acc.role, status: acc.status, password: '' };
                this.modalOpen = true;
            },
            saveAccount() {
                if (this.form.id) {
                    const idx = this.accounts.findIndex((a) => a.id === this.form.id);
                    if (idx !== -1) {
                        this.accounts[idx] = { ...this.accounts[idx], name: this.form.name, email: this.form.email, role: this.form.role, status: this.form.status };
                    }
                    this.showToast(`Akun ${this.form.name} berhasil diperbarui`);
                } else {
                    const nextId = Math.max(0, ...this.accounts.map((a) => a.id)) + 1;
                    this.accounts.unshift({ id: nextId, name: this.form.name, email: this.form.email, phone: '-', role: this.form.role, status: this.form.status });
                    this.showToast(`Akun ${this.form.name} berhasil ditambahkan`);
                }
                this.modalOpen = false;
            },
            showToast(msg) {
                this.toast = msg;
                setTimeout(() => { this.toast = ''; }, 3000);
            }
        }"
        @keydown.escape.window="modalOpen = false"
        class="space-y-6"
    >

        {{-- Header --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-slate-200/80">
            <div>
                <h1 class="font-sans text-2xl sm:text-3xl font-extrabold text-[#1B3800] tracking-tight">Manajemen Akun</h1>
                <p class="mt-0.5 font-body text-xs text-slate-500">Daftar seluruh akun pengguna dari database &middot; cari atau filter berdasarkan role</p>
            </div>

            <button
                @click="openCreate()"
                type="button"
                class="self-start sm:self-auto px-5 py-2.5 rounded-full bg-[#94DD22] hover:bg-[#83CA10] text-[#1B3800] font-sans text-xs font-extrabold transition-all shadow-xs cursor-pointer shrink-0"
            >
                + Tambah Akun
            </button>
        </div>

        {{-- Filter Bar --}}
        <div class="rounded-2xl border border-slate-200 bg-white p-3.5 flex flex-col sm:flex-row items-stretch sm:items-center gap-3">
            <div class="relative flex-1">
                <span class="absolute left-4 top-1/2 -translate-y-1/2 text-slate-500 pointer-events-none">
                    <iconify-icon icon="lucide:search" width="16" height="16" class="block"></iconify-icon>
                </span>
                <input
                    x-model="search"
                    type="search"
                    placeholder="Cari nama, email, atau nomor HP pengguna..."
                    class="w-full pl-10 pr-4 py-2.5 rounded-xl bg-[#F4F6EE] text-xs text-[#333333] placeholder:text-slate-500 focus:outline-none focus:ring-2 focus:ring-[#94DD22]"
                >
            </div>

            <div class="relative sm:w-44">
                <select
                    x-model="roleFilter"
                    class="w-full appearance-none pl-4 pr-9 py-2.5 rounded-xl bg-[#F4F6EE] font-sans text-xs font-semibold text-[#1B3800] focus:outline-none focus:ring-2 focus:ring-[#94DD22] cursor-pointer"
                >
                    <option value="all">Semua role</option>
                    @foreach ($roles as $role)
                        <option value="{{ $role }}">{{ $role }}</option>
                    @endforeach
                </select>
                <span class="absolute right-3 top-1/2 -translate-y-1/2 text-[#1B3800] pointer-events-none">
                    <iconify-icon icon="lucide:chevron-down" width="15" height="15" class="block"></iconify-icon>
                </span>
            </div>
        </div>

        {{-- Tabel Daftar Akun --}}
        <div class="rounded-2xl border border-slate-200 bg-white overflow-x-auto">
            <table class="w-full text-left border-collapse min-w-[640px]">
                <thead>
                    <tr class="bg-[#F4F6EE] text-[#1B3800] font-sans text-xs font-bold">
                        <th class="py-3.5 px-6">Nama &amp; Email</th>
                        <th class="py-3.5 px-4">Role</th>
                        <th class="py-3.5 px-4">Status</th>
                        <th class="py-3.5 px-6 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 font-body text-xs">
                    <template x-for="acc in filteredAccounts" :key="acc.id">
                        <tr class="hover:bg-slate-50/70">
                            <td class="py-4 px-6">
                                <p class="font-sans text-sm font-bold text-[#1B3800]" x-text="acc.name"></p>
                                <p class="font-body text-xs text-slate-400 mt-0.5" x-text="acc.phone && acc.phone !== '-' ? `${acc.email} · ${acc.phone}` : acc.email"></p>
                            </td>
                            <td class="py-4 px-4 font-sans text-xs font-bold text-[#1B3800]" x-text="acc.role"></td>
                            <td class="py-4 px-4">
                                <span
                                    :class="acc.status === 'Aktif' ? 'bg-[#D7F59E] text-[#1B3800]' : 'bg-slate-100 text-slate-500'"
                                    class="px-3.5 py-1 rounded-full text-[11px] font-bold"
                                    x-text="acc.status"
                                ></span>
                            </td>
                            <td class="py-4 px-6 text-right">
                                <button
                                    @click="openEdit(acc)"
                                    type="button"
                                    class="px-4 py-1.5 rounded-full border border-slate-200 hover:bg-[#F4F6EE] text-[#1B3800] font-sans text-xs font-bold transition-colors cursor-pointer"
                                >
                                    Edit
                                </button>
                            </td>
                        </tr>
                    </template>

                    <tr x-cloak x-show="filteredAccounts.length === 0">
                        <td colspan="4" class="py-10 px-6 text-center text-slate-400">
                            <span x-show="accounts.length === 0">Belum ada data akun pengguna di database.</span>
                            <span x-show="accounts.length > 0">Tidak ada akun yang cocok dengan filter pencarian.</span>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        {{-- Modal Tambah / Edit Akun --}}
        <template x-teleport="body">
            <div x-cloak x-show="modalOpen" x-transition.opacity.duration.200ms class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/45 backdrop-blur-xs">
                <div x-show="modalOpen" x-transition.scale.95.duration.220ms @click.outside="modalOpen = false" class="w-full max-w-md rounded-3xl bg-white p-6 shadow-xl space-y-5">
                    <div class="flex items-center justify-between">
                        <h3 class="font-sans text-lg font-extrabold text-[#1B3800]" x-text="form.id ? 'Edit Akun Pengguna' : 'Tambah Akun Baru'"></h3>
                        <button @click="modalOpen = false" type="button" class="text-slate-400 hover:text-slate-700 cursor-pointer">
                            <iconify-icon icon="lucide:x" width="18" height="18" class="block"></iconify-icon>
                        </button>
                    </div>

                    <form @submit.prevent="saveAccount()" class="space-y-4">
                        <div>
                            <label class="block font-sans text-xs font-bold text-[#1B3800] mb-1.5">Nama Lengkap</label>
                            <input
                                x-model="form.name"
                                type="text"
                                required
                                placeholder="Contoh: Bagas Wijaya"
                                class="w-full px-4 py-2.5 rounded-xl bg-[#F4F6EE] border border-slate-200/80 text-xs text-[#1B3800] focus:outline-none focus:ring-2 focus:ring-[#94DD22]"
                            >
                        </div>

                        <div>
                            <label class="block font-sans text-xs font-bold text-[#1B3800] mb-1.5">Email</label>
                            <input
                                x-model="form.email"
                                type="email"
                                required
                                placeholder="nama@pangrangoweb.id"
                                class="w-full px-4 py-2.5 rounded-xl bg-[#F4F6EE] border border-slate-200/80 text-xs text-[#1B3800] focus:outline-none focus:ring-2 focus:ring-[#94DD22]"
                            >
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block font-sans text-xs font-bold text-[#1B3800] mb-1.5">Role</label>
                                <select
                                    x-model="form.role"
                                    class="w-full px-3.5 py-2.5 rounded-xl bg-[#F4F6EE] border border-slate-200/80 font-sans text-xs font-semibold text-[#1B3800] focus:outline-none focus:ring-2 focus:ring-[#94DD22]"
                                >
                                    @foreach ($roles as $role)
                                        <option value="{{ $role }}">{{ $role }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <label class="block font-sans text-xs font-bold text-[#1B3800] mb-1.5">Status</label>
                                <select
                                    x-model="form.status"
                                    class="w-full px-3.5 py-2.5 rounded-xl bg-[#F4F6EE] border border-slate-200/80 font-sans text-xs font-semibold text-[#1B3800] focus:outline-none focus:ring-2 focus:ring-[#94DD22]"
                                >
                                    <option value="Aktif">Aktif</option>
                                    <option value="Nonaktif">Nonaktif</option>
                                </select>
                            </div>
                        </div>

                        <div x-show="!form.id">
                            <label class="block font-sans text-xs font-bold text-[#1B3800] mb-1.5">Kata Sandi Awal</label>
                            <input
                                x-model="form.password"
                                type="password"
                                placeholder="Minimal 8 karakter"
                                class="w-full px-4 py-2.5 rounded-xl bg-[#F4F6EE] border border-slate-200/80 text-xs text-[#1B3800] focus:outline-none focus:ring-2 focus:ring-[#94DD22]"
                            >
                        </div>

                        <div class="pt-2 flex items-center justify-end gap-2">
                            <button @click="modalOpen = false" type="button" class="px-4 py-2 rounded-full border border-slate-200 font-sans text-xs font-bold text-[#1B3800] cursor-pointer">
                                Batal
                            </button>
                            <button type="submit" class="px-5 py-2 rounded-full bg-[#94DD22] hover:bg-[#83CA10] font-sans text-xs font-extrabold text-[#1B3800] cursor-pointer">
                                Simpan Akun
                            </button>
                        </div>
                    </form>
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
