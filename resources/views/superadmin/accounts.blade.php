@extends(app(\App\Services\RolePermissionService::class)->layoutForUser(auth()->user(), 'layouts.superadmin'))

@php
    $roles = $roles ?? ['Owner', 'Super Admin', 'Admin', 'Finance', 'Kasir', 'Customer'];
    $kasirShifts = $kasirShifts ?? \App\Models\Pengguna::kasirShiftOptions();
    $accounts = $accounts ?? [];
    $openAddModal = request()->boolean('tambah');

    $accountsConfig = [
        'accounts'      => $accounts,
        'kasirShifts'   => $kasirShifts,
        'openAddModal'  => $openAddModal,
        'storeUrl'      => $storeUrl ?? route('superadmin.accounts.store'),
        'currentUserId' => $currentUserId ?? (int) (auth()->id() ?? 0),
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
            kasirShifts: [],
            storeUrl: '',
            currentUserId: 0,
            modalOpen: false,
            deleteModalOpen: false,
            deleteTarget: null,
            submitting: false,
            deleting: false,
            savingShiftId: null,
            modalError: '',
            deleteError: '',
            toast: '',
            form: { id: null, name: '', email: '', phone: '', role: 'Admin', shift_kasir: '', status: 'Aktif', password: '', update_url: '', is_self: false },
            init() {
                const el = document.getElementById('superadmin-accounts-config');
                if (el) {
                    const cfg = JSON.parse(el.textContent || '{}');
                    this.accounts = Array.isArray(cfg.accounts) ? cfg.accounts : [];
                    this.kasirShifts = Array.isArray(cfg.kasirShifts) ? cfg.kasirShifts : [];
                    this.storeUrl = cfg.storeUrl || '';
                    this.currentUserId = Number(cfg.currentUserId) || 0;
                    if (cfg.openAddModal) {
                        this.openCreate();
                    }
                }
            },
            get filteredAccounts() {
                const q = this.search.trim().toLowerCase();
                return this.accounts.filter((a) =>
                    (this.roleFilter === 'all' || a.role === this.roleFilter) &&
                    (!q || `${a.name} ${a.email} ${a.phone || ''} ${a.role} ${a.shift_label || ''}`.toLowerCase().includes(q))
                );
            },
            openCreate() {
                this.modalError = '';
                this.form = { id: null, name: '', email: '', phone: '', role: 'Admin', shift_kasir: '', status: 'Aktif', password: '', update_url: '', is_self: false };
                this.modalOpen = true;
            },
            openEdit(acc) {
                this.modalError = '';
                this.form = {
                    id: acc.id,
                    name: acc.name,
                    email: acc.email,
                    phone: acc.phone || '',
                    role: acc.role,
                    shift_kasir: acc.shift_kasir || '',
                    status: acc.status,
                    password: '',
                    update_url: acc.update_url,
                    is_self: Boolean(acc.is_self)
                };
                this.modalOpen = true;
            },
            closeModal() {
                if (this.submitting) return;
                this.modalOpen = false;
                this.modalError = '';
            },
            openDelete(acc) {
                if (acc.is_self) return;
                this.deleteError = '';
                this.deleteTarget = acc;
                this.deleteModalOpen = true;
            },
            closeDeleteModal() {
                if (this.deleting) return;
                this.deleteModalOpen = false;
                this.deleteTarget = null;
                this.deleteError = '';
            },
            async saveAccount() {
                if (this.submitting) return;
                this.modalError = '';

                if (!this.form.id && this.form.password.length < 8) {
                    this.modalError = 'Kata sandi awal minimal 8 karakter.';
                    return;
                }
                if (this.form.id && this.form.password.length > 0 && this.form.password.length < 8) {
                    this.modalError = 'Kata sandi baru minimal 8 karakter.';
                    return;
                }

                const isEdit = Boolean(this.form.id);
                const url = isEdit ? this.form.update_url : this.storeUrl;
                const method = isEdit ? 'PUT' : 'POST';

                const payload = {
                    name: this.form.name.trim(),
                    email: this.form.email.trim(),
                    phone: this.form.phone.trim(),
                    role: this.form.role,
                    shift_kasir: this.form.role === 'Kasir' ? (this.form.shift_kasir || null) : null,
                    status: this.form.status,
                    password: this.form.password
                };

                this.submitting = true;
                try {
                    const res = await fetch(url, {
                        method,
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
                        this.modalError = firstErr || data.message || 'Gagal menyimpan data akun.';
                        return;
                    }

                    if (data.account) {
                        if (isEdit) {
                            const idx = this.accounts.findIndex((a) => a.id === data.account.id);
                            if (idx !== -1) {
                                this.accounts.splice(idx, 1, data.account);
                            }
                        } else {
                            this.accounts.push(data.account);
                        }
                    }

                    this.modalOpen = false;
                    this.showToast(data.message || (isEdit ? 'Akun berhasil diperbarui.' : 'Akun berhasil ditambahkan.'));
                } catch (e) {
                    this.modalError = 'Terjadi kesalahan jaringan saat menyimpan akun.';
                } finally {
                    this.submitting = false;
                }
            },
            async confirmDelete() {
                if (!this.deleteTarget || this.deleting) return;
                this.deleteError = '';
                this.deleting = true;

                try {
                    const res = await fetch(this.deleteTarget.delete_url, {
                        method: 'DELETE',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content || ''
                        }
                    });

                    const data = await res.json().catch(() => ({}));
                    if (!res.ok || !data.ok) {
                        const firstErr = data?.errors ? Object.values(data.errors).flat()[0] : null;
                        this.deleteError = firstErr || data.message || 'Gagal menghapus akun.';
                        return;
                    }

                    const deletedId = data.deleted_id ?? this.deleteTarget.id;
                    this.accounts = this.accounts.filter((a) => a.id !== deletedId);
                    this.deleteModalOpen = false;
                    this.deleteTarget = null;
                    this.showToast(data.message || 'Akun berhasil dihapus dari database.');
                } catch (e) {
                    this.deleteError = 'Terjadi kesalahan jaringan saat menghapus akun.';
                } finally {
                    this.deleting = false;
                }
            },
            showToast(msg) {
                this.toast = msg;
                setTimeout(() => { this.toast = ''; }, 4000);
            },
            async quickUpdateShift(acc, newShift) {
                if (!acc || acc.role_key !== 'kasir' || !acc.shift_url || this.savingShiftId === acc.id) return;
                this.savingShiftId = acc.id;
                try {
                    const res = await fetch(acc.shift_url, {
                        method: 'PATCH',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content || ''
                        },
                        body: JSON.stringify({ shift_kasir: newShift || null })
                    });
                    const data = await res.json().catch(() => ({}));
                    if (!res.ok || !data.ok) {
                        const firstErr = data?.errors ? Object.values(data.errors).flat()[0] : null;
                        this.showToast(firstErr || data.message || 'Gagal memperbarui shift kasir.');
                        return;
                    }
                    if (data.account) {
                        const idx = this.accounts.findIndex((a) => a.id === data.account.id);
                        if (idx !== -1) {
                            this.accounts.splice(idx, 1, data.account);
                        }
                    }
                    this.showToast(data.message || 'Shift kasir berhasil disimpan.');
                } catch (e) {
                    this.showToast('Terjadi kesalahan jaringan saat menyimpan shift kasir.');
                } finally {
                    this.savingShiftId = null;
                }
            }
        }"
        @keydown.escape.window="closeModal(); closeDeleteModal();"
        class="space-y-6"
    >

        {{-- Header --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-slate-200/80">
            <div>
                <h1 class="font-sans text-2xl sm:text-3xl font-extrabold text-[#1B3800] tracking-tight">Manajemen Akun</h1>
                <p class="mt-0.5 font-body text-xs text-slate-500">Tambah, edit, atau hapus akun pengguna di database &middot; cari atau filter berdasarkan role</p>
            </div>

            <button
                @click="openCreate()"
                type="button"
                class="w-full sm:w-auto text-center px-5 py-2.5 rounded-full bg-[#94DD22] hover:bg-[#83CA10] text-[#1B3800] font-sans text-xs font-extrabold transition-all shadow-xs cursor-pointer shrink-0"
            >
                + Tambah Akun
            </button>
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
            <table class="w-full text-left border-collapse min-w-[780px]">
                <thead>
                    <tr class="bg-[#F4F6EE] text-[#1B3800] font-sans text-xs font-bold">
                        <th class="py-3.5 px-6">Nama &amp; Email</th>
                        <th class="py-3.5 px-4">Role</th>
                        <th class="py-3.5 px-4">Shift Kasir</th>
                        <th class="py-3.5 px-4">Status</th>
                        <th class="py-3.5 px-6 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 font-body text-xs">
                    <template x-for="acc in filteredAccounts" :key="acc.id">
                        <tr class="hover:bg-slate-50/70">
                            <td class="py-4 px-6">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <p class="font-sans text-sm font-bold text-[#1B3800]" x-text="acc.name"></p>
                                    <span x-show="acc.is_self" class="px-2 py-0.5 rounded-full bg-[#D7F59E] text-[#1B3800] font-sans text-[10px] font-extrabold">Anda</span>
                                </div>
                                <p class="font-body text-xs text-slate-400 mt-0.5" x-text="acc.phone ? `${acc.email} · ${acc.phone}` : acc.email"></p>
                            </td>
                            <td class="py-4 px-4 font-sans text-xs font-bold text-[#1B3800]" x-text="acc.role"></td>
                            <td class="py-4 px-4">
                                <template x-if="acc.role_key === 'kasir'">
                                    <div class="flex flex-col gap-1 max-w-[190px]">
                                        <select
                                            :value="acc.shift_kasir || ''"
                                            @change="quickUpdateShift(acc, $event.target.value)"
                                            :disabled="savingShiftId === acc.id"
                                            class="w-full px-3 py-1.5 rounded-xl bg-[#F4F6EE] border border-slate-200/90 font-sans text-xs font-semibold text-[#1B3800] focus:outline-none focus:ring-2 focus:ring-[#94DD22] disabled:opacity-50 cursor-pointer"
                                        >
                                            <option value="">Belum diatur</option>
                                            <template x-for="opt in kasirShifts" :key="opt.value">
                                                <option :value="opt.value" x-text="opt.label"></option>
                                            </template>
                                        </select>
                                        <span x-show="acc.shift_schedule" class="font-body text-[11px] text-slate-500 pl-0.5" x-text="acc.shift_schedule"></span>
                                    </div>
                                </template>
                                <template x-if="acc.role_key !== 'kasir'">
                                    <span class="text-slate-400">—</span>
                                </template>
                            </td>
                            <td class="py-4 px-4">
                                <span
                                    :class="acc.status === 'Aktif' ? 'bg-[#D7F59E] text-[#1B3800]' : 'bg-slate-100 text-slate-500'"
                                    class="px-3.5 py-1 rounded-full text-[11px] font-bold"
                                    x-text="acc.status"
                                ></span>
                            </td>
                            <td class="py-4 px-6 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    <button
                                        @click="openEdit(acc)"
                                        type="button"
                                        class="px-4 py-1.5 rounded-full border border-slate-200 hover:bg-[#F4F6EE] text-[#1B3800] font-sans text-xs font-bold transition-colors cursor-pointer"
                                    >
                                        Edit
                                    </button>
                                    <button
                                        @click="openDelete(acc)"
                                        :disabled="acc.is_self"
                                        :title="acc.is_self ? 'Akun sendiri tidak dapat dihapus' : 'Hapus akun'"
                                        type="button"
                                        class="px-4 py-1.5 rounded-full border border-red-200 hover:bg-red-50 text-red-600 font-sans text-xs font-bold transition-colors disabled:opacity-35 disabled:cursor-not-allowed cursor-pointer"
                                    >
                                        Hapus
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </template>

                    <tr x-cloak x-show="filteredAccounts.length === 0">
                        <td colspan="5" class="py-10 px-6 text-center text-slate-400">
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
                <div x-show="modalOpen" x-transition.scale.95.duration.220ms @click.outside="closeModal()" class="w-full max-w-md rounded-3xl bg-white p-6 shadow-xl space-y-5">
                    <div class="flex items-center justify-between">
                        <h3 class="font-sans text-lg font-extrabold text-[#1B3800]" x-text="form.id ? 'Edit Akun Pengguna' : 'Tambah Akun Baru'"></h3>
                        <button @click="closeModal()" type="button" class="text-slate-400 hover:text-slate-700 cursor-pointer">
                            <iconify-icon icon="lucide:x" width="18" height="18" class="block"></iconify-icon>
                        </button>
                    </div>

                    <div x-show="modalError !== ''" class="p-3 rounded-xl bg-red-50 border border-red-200 text-xs font-semibold text-red-700" x-text="modalError"></div>

                    <form @submit.prevent="saveAccount()" class="space-y-4">
                        <div>
                            <label class="block font-sans text-xs font-bold text-[#1B3800] mb-1.5">Nama Lengkap <span class="text-red-600">*</span></label>
                            <input
                                x-model="form.name"
                                type="text"
                                required
                                maxlength="150"
                                placeholder="Contoh: Bagas Wijaya"
                                class="w-full px-4 py-2.5 rounded-xl bg-[#F4F6EE] border border-slate-200/80 text-xs text-[#1B3800] focus:outline-none focus:ring-2 focus:ring-[#94DD22]"
                            >
                        </div>

                        <div>
                            <label class="block font-sans text-xs font-bold text-[#1B3800] mb-1.5">Email <span class="text-red-600">*</span></label>
                            <input
                                x-model="form.email"
                                type="email"
                                required
                                maxlength="255"
                                placeholder="nama@pangrangoweb.id"
                                class="w-full px-4 py-2.5 rounded-xl bg-[#F4F6EE] border border-slate-200/80 text-xs text-[#1B3800] focus:outline-none focus:ring-2 focus:ring-[#94DD22]"
                            >
                        </div>

                        <div>
                            <label class="block font-sans text-xs font-bold text-[#1B3800] mb-1.5">Nomor HP <span class="font-normal text-slate-400">(opsional)</span></label>
                            <input
                                x-model="form.phone"
                                type="text"
                                maxlength="30"
                                placeholder="Contoh: 081234567890"
                                class="w-full px-4 py-2.5 rounded-xl bg-[#F4F6EE] border border-slate-200/80 text-xs text-[#1B3800] focus:outline-none focus:ring-2 focus:ring-[#94DD22]"
                            >
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block font-sans text-xs font-bold text-[#1B3800] mb-1.5">Role</label>
                                <select
                                    x-model="form.role"
                                    :disabled="form.is_self"
                                    class="w-full px-3.5 py-2.5 rounded-xl bg-[#F4F6EE] border border-slate-200/80 font-sans text-xs font-semibold text-[#1B3800] focus:outline-none focus:ring-2 focus:ring-[#94DD22] disabled:opacity-60 disabled:cursor-not-allowed"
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
                                    :disabled="form.is_self"
                                    class="w-full px-3.5 py-2.5 rounded-xl bg-[#F4F6EE] border border-slate-200/80 font-sans text-xs font-semibold text-[#1B3800] focus:outline-none focus:ring-2 focus:ring-[#94DD22] disabled:opacity-60 disabled:cursor-not-allowed"
                                >
                                    <option value="Aktif">Aktif</option>
                                    <option value="Nonaktif">Nonaktif</option>
                                </select>
                            </div>
                        </div>

                        <p x-show="form.is_self" class="text-[11px] text-slate-500 -mt-2">
                            Peran dan status akun Anda sendiri tidak dapat diubah dari sini.
                        </p>

                        <div x-show="form.role === 'Kasir'" x-transition>
                            <label class="block font-sans text-xs font-bold text-[#1B3800] mb-1.5">
                                Shift Kasir
                            </label>
                            <select
                                x-model="form.shift_kasir"
                                class="w-full px-3.5 py-2.5 rounded-xl bg-[#F4F6EE] border border-slate-200/80 font-sans text-xs font-semibold text-[#1B3800] focus:outline-none focus:ring-2 focus:ring-[#94DD22]"
                            >
                                <option value="">Belum diatur (Ikut jam login)</option>
                                @foreach ($kasirShifts as $shiftOpt)
                                    <option value="{{ $shiftOpt['value'] }}">{{ $shiftOpt['label'] }} ({{ $shiftOpt['schedule'] }})</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="block font-sans text-xs font-bold text-[#1B3800] mb-1.5">
                                <span x-text="form.id ? 'Kata Sandi Baru' : 'Kata Sandi Awal'"></span>
                                <span x-show="!form.id" class="text-red-600">*</span>
                                <span x-show="form.id" class="font-normal text-slate-400">(opsional)</span>
                            </label>
                            <input
                                x-model="form.password"
                                type="password"
                                :required="!form.id"
                                :placeholder="form.id ? 'Kosongkan jika tidak ingin mengubah kata sandi' : 'Minimal 8 karakter'"
                                class="w-full px-4 py-2.5 rounded-xl bg-[#F4F6EE] border border-slate-200/80 text-xs text-[#1B3800] focus:outline-none focus:ring-2 focus:ring-[#94DD22]"
                            >
                        </div>

                        <div class="pt-2 flex items-center justify-end gap-2">
                            <button @click="closeModal()" :disabled="submitting" type="button" class="px-4 py-2 rounded-full border border-slate-200 font-sans text-xs font-bold text-[#1B3800] disabled:opacity-50 cursor-pointer">
                                Batal
                            </button>
                            <button type="submit" :disabled="submitting" class="px-5 py-2 rounded-full bg-[#94DD22] hover:bg-[#83CA10] disabled:opacity-50 font-sans text-xs font-extrabold text-[#1B3800] cursor-pointer" x-text="submitting ? 'Menyimpan...' : 'Simpan Akun'">
                                Simpan Akun
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </template>

        {{-- Modal Konfirmasi Hapus Akun --}}
        <template x-teleport="body">
            <div x-cloak x-show="deleteModalOpen" x-transition.opacity.duration.200ms class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 backdrop-blur-xs">
                <div x-show="deleteModalOpen" x-transition.scale.95.duration.220ms @click.outside="closeDeleteModal()" class="w-full max-w-sm rounded-3xl bg-white p-6 shadow-xl space-y-4">
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex items-center gap-2.5">
                            <span class="w-9 h-9 rounded-xl bg-red-100 text-red-600 inline-flex items-center justify-center shrink-0">
                                <iconify-icon icon="lucide:trash-2" width="17" height="17" class="block"></iconify-icon>
                            </span>
                            <h3 class="font-sans text-base font-extrabold text-[#1B3800]">Hapus Akun Pengguna?</h3>
                        </div>
                        <button @click="closeDeleteModal()" type="button" class="text-slate-400 hover:text-slate-700 cursor-pointer">
                            <iconify-icon icon="lucide:x" width="18" height="18" class="block"></iconify-icon>
                        </button>
                    </div>

                    <p class="font-body text-xs text-slate-600 leading-relaxed">
                        Anda akan menghapus akun <strong class="text-[#1B3800]" x-text="deleteTarget?.name"></strong>
                        (<span x-text="deleteTarget?.email"></span> &middot; <span x-text="deleteTarget?.role"></span>) secara permanen dari database.
                    </p>

                    <div x-show="deleteError !== ''" class="p-3 rounded-xl bg-red-50 border border-red-200 text-xs font-semibold text-red-700" x-text="deleteError"></div>

                    <div class="grid grid-cols-2 gap-2.5 pt-1">
                        <button @click="closeDeleteModal()" :disabled="deleting" type="button" class="py-2.5 rounded-full border border-slate-200 font-sans text-xs font-bold text-[#1B3800] disabled:opacity-50 cursor-pointer">
                            Batal
                        </button>
                        <button @click="confirmDelete()" :disabled="deleting" type="button" class="py-2.5 rounded-full bg-red-600 hover:bg-red-700 disabled:opacity-50 font-sans text-xs font-extrabold text-white cursor-pointer" x-text="deleting ? 'Menghapus...' : 'Ya, Hapus'">
                            Ya, Hapus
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
