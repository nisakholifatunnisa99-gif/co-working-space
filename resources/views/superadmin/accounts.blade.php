@extends(app(\App\Services\RolePermissionService::class)->layoutForUser(auth()->user(), 'layouts.superadmin'))

@php
    $roles = $roles ?? ['Owner', 'Super Admin', 'Admin', 'Finance', 'Kasir', 'Customer'];
    $accounts = $accounts ?? [];
    $shifts = $shifts ?? [];
    $openAddModal = request()->boolean('tambah');

    $accountsConfig = [
        'accounts'      => $accounts,
        'shifts'        => $shifts,
        'openAddModal'  => $openAddModal,
        'storeUrl'      => $storeUrl ?? route('superadmin.accounts.store'),
        'storeShiftUrl' => $storeShiftUrl ?? route('superadmin.shifts.store'),
        'currentUserId' => $currentUserId ?? (int) (auth()->id() ?? 0),
    ];
@endphp

@section('title', 'Manajemen Akun — Pangrango Space')

@section('content')
    <script type="application/json" id="superadmin-accounts-config">@json($accountsConfig)</script>

    <div
        x-data="{
            search: '',
            viewMode: 'table',
            roleFilter: 'all',
            accounts: [],
            shifts: [],
            storeUrl: '',
            storeShiftUrl: '',
            shiftForm: { id: null, nama_shift: '', jam_mulai: '08:00', jam_akhir: '16:00' },
            shiftSubmitting: false,
            shiftDeletingId: null,
            shiftError: '',
            currentUserId: 0,
            modalOpen: false,
            deleteModalOpen: false,
            deleteTarget: null,
            submitting: false,
            deleting: false,
            modalError: '',
            deleteError: '',
            toast: '',
            form: { id: null, name: '', email: '', phone: '', role: 'Admin', kasir_shifts: [], status: 'Aktif', password: '', update_url: '', is_self: false },
            init() {
                const el = document.getElementById('superadmin-accounts-config');
                if (el) {
                    const cfg = JSON.parse(el.textContent || '{}');
                    this.accounts = Array.isArray(cfg.accounts) ? cfg.accounts : [];
                    this.shifts = Array.isArray(cfg.shifts) ? cfg.shifts : [];
                    this.storeUrl = cfg.storeUrl || '';
                    this.storeShiftUrl = cfg.storeShiftUrl || '';
                    this.currentUserId = Number(cfg.currentUserId) || 0;
                    if (cfg.openAddModal) {
                        this.openCreate();
                    }
                }
                this.$watch('form.role', (nextRole) => {
                    if (nextRole === 'Kasir' && (!Array.isArray(this.form.kasir_shifts) || this.form.kasir_shifts.length === 0)) {
                        const first = this.availableShifts[0];
                        this.form.kasir_shifts = first ? [this.shiftRowFromMaster(first)] : [];
                    }
                });
            },
            get isKasirRole() {
                return this.form.role === 'Kasir';
            },
            get isEditingShift() {
                return this.shiftForm.id !== null;
            },
            get availableShifts() {
                return [...(this.shifts || [])].sort((a, b) =>
                    (a.jam_mulai || '').localeCompare(b.jam_mulai || '') || Number(a.id) - Number(b.id)
                );
            },
            get filteredAccounts() {
                const q = this.search.trim().toLowerCase();
                return this.accounts.filter((a) =>
                    (this.roleFilter === 'all' || a.role === this.roleFilter) &&
                    (!q || `${a.name} ${a.email} ${a.phone || ''} ${a.role} ${a.shift_label || ''}`.toLowerCase().includes(q))
                );
            },
            shiftRowFromMaster(shift) {
                return {
                    id: Number(shift.id),
                    nama_shift: shift.nama_shift,
                    jam_mulai: shift.jam_mulai,
                    jam_akhir: shift.jam_akhir
                };
            },
            buildShiftLabel(rows) {
                return (rows || []).map((s) => `${s.nama_shift} (${s.jam_mulai}–${s.jam_akhir})`).join(', ');
            },
            syncAccountsForShifts() {
                this.accounts = (this.accounts || []).map((acc) => {
                    if (acc.role !== 'Kasir') return acc;
                    const rows = (acc.kasir_shifts || [])
                        .map((s) => this.shifts.find((m) => Number(m.id) === Number(s.id)))
                        .filter(Boolean)
                        .map((s) => this.shiftRowFromMaster(s));
                    return {
                        ...acc,
                        kasir_shifts: rows,
                        shift_id: rows.length > 0 ? rows[0].id : null,
                        shift_label: this.buildShiftLabel(rows)
                    };
                });
                if (this.modalOpen && this.isKasirRole) {
                    this.form.kasir_shifts = (this.form.kasir_shifts || [])
                        .map((s) => this.shifts.find((m) => Number(m.id) === Number(s.id)))
                        .filter(Boolean)
                        .map((s) => this.shiftRowFromMaster(s));
                }
            },
            addShiftRow() {
                const usedIds = (this.form.kasir_shifts || []).map((s) => Number(s.id));
                const next = this.availableShifts.find((s) => !usedIds.includes(Number(s.id)));
                if (next) {
                    this.form.kasir_shifts.push(this.shiftRowFromMaster(next));
                }
            },
            removeShiftRow(idx) {
                this.form.kasir_shifts.splice(idx, 1);
            },
            applySelectedShift(idx) {
                const row = this.form.kasir_shifts[idx];
                if (!row || !row.id) return;
                const master = this.shifts.find((s) => Number(s.id) === Number(row.id));
                if (master) {
                    this.form.kasir_shifts[idx] = this.shiftRowFromMaster(master);
                }
            },
            startCreateShift() {
                this.shiftError = '';
                this.shiftForm = { id: null, nama_shift: '', jam_mulai: '08:00', jam_akhir: '16:00' };
            },
            startEditShift(shift) {
                this.shiftError = '';
                this.shiftForm = {
                    id: Number(shift.id),
                    nama_shift: shift.nama_shift,
                    jam_mulai: shift.jam_mulai,
                    jam_akhir: shift.jam_akhir
                };
                const el = document.getElementById('kelola-shift-kasir');
                if (el) el.scrollIntoView({ behavior: 'smooth', block: 'start' });
            },
            async saveShift() {
                if (this.shiftSubmitting) return;
                this.shiftError = '';
                const s = this.shiftForm;
                const name = (s.nama_shift || '').trim();
                if (name.length < 2) {
                    this.shiftError = 'Nama shift minimal 2 karakter.';
                    return;
                }
                if (!s.jam_mulai || !s.jam_akhir) {
                    this.shiftError = 'Lengkapi Jam Mulai dan Jam Selesai.';
                    return;
                }
                if (s.jam_mulai === s.jam_akhir) {
                    this.shiftError = 'Jam selesai tidak boleh sama dengan jam mulai.';
                    return;
                }

                const isEdit = this.isEditingShift;
                const master = isEdit ? this.shifts.find((m) => Number(m.id) === Number(s.id)) : null;
                const url = isEdit ? (master?.update_url || '') : this.storeShiftUrl;
                if (!url) {
                    this.shiftError = 'Data shift tidak ditemukan. Muat ulang halaman dan coba lagi.';
                    return;
                }

                this.shiftSubmitting = true;
                try {
                    const res = await fetch(url, {
                        method: isEdit ? 'PUT' : 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content || ''
                        },
                        body: JSON.stringify({
                            nama_shift: name,
                            jam_mulai: s.jam_mulai,
                            jam_akhir: s.jam_akhir,
                        })
                    });
                    const data = await res.json().catch(() => ({}));
                    if (!res.ok || !data.ok) {
                        const firstErr = data?.errors ? Object.values(data.errors).flat()[0] : null;
                        this.shiftError = firstErr || data.message || 'Gagal menyimpan shift kasir.';
                        return;
                    }
                    if (data.shift) {
                        const idx = this.shifts.findIndex((m) => Number(m.id) === Number(data.shift.id));
                        if (idx !== -1) {
                            this.shifts.splice(idx, 1, data.shift);
                        } else {
                            this.shifts.push(data.shift);
                        }
                        this.shifts = this.availableShifts;
                        this.syncAccountsForShifts();
                    }
                    this.startCreateShift();
                    this.showToast(data.message || (isEdit ? 'Shift kasir berhasil diperbarui.' : 'Shift kasir berhasil ditambahkan.'));
                } catch (e) {
                    this.shiftError = 'Terjadi kesalahan jaringan saat menyimpan shift kasir.';
                } finally {
                    this.shiftSubmitting = false;
                }
            },
            async deleteShift(shift) {
                if (!shift?.delete_url || this.shiftDeletingId !== null) return;
                if (!confirm(`Hapus shift ${shift.nama_shift} (${shift.time_label})? Akun Kasir yang memakai shift ini akan dilepaskan.`)) return;
                this.shiftError = '';
                this.shiftDeletingId = shift.id;
                try {
                    const res = await fetch(shift.delete_url, {
                        method: 'DELETE',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content || ''
                        }
                    });
                    const data = await res.json().catch(() => ({}));
                    if (!res.ok || (data.ok === false)) {
                        this.shiftError = data.message || 'Gagal menghapus shift kasir.';
                        return;
                    }
                    this.shifts = this.shifts.filter((s) => Number(s.id) !== Number(shift.id));
                    if (this.isEditingShift && Number(this.shiftForm.id) === Number(shift.id)) {
                        this.startCreateShift();
                    }
                    this.syncAccountsForShifts();
                    this.showToast(data.message || 'Shift kasir berhasil dihapus.');
                } catch (e) {
                    this.shiftError = 'Terjadi kesalahan jaringan saat menghapus shift kasir.';
                } finally {
                    this.shiftDeletingId = null;
                }
            },
            openCreate() {
                this.modalError = '';
                this.form = {
                    id: null,
                    name: '',
                    email: '',
                    phone: '',
                    role: 'Admin',
                    kasir_shifts: [],
                    status: 'Aktif',
                    password: '',
                    update_url: '',
                    is_self: false
                };
                this.modalOpen = true;
            },
            openEdit(acc) {
                this.modalError = '';
                const fromMaster = (s) => {
                    const master = this.shifts.find((m) => Number(m.id) === Number(s.id));
                    return master ? this.shiftRowFromMaster(master) : null;
                };
                const existingShifts = Array.isArray(acc.kasir_shifts) && acc.kasir_shifts.length > 0
                    ? acc.kasir_shifts.map(fromMaster).filter(Boolean)
                    : (acc.role === 'Kasir' && this.availableShifts[0] ? [this.shiftRowFromMaster(this.availableShifts[0])] : []);

                this.form = {
                    id: acc.id,
                    name: acc.name,
                    email: acc.email,
                    phone: acc.phone || '',
                    role: acc.role,
                    kasir_shifts: existingShifts,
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
                if (this.isKasirRole) {
                    for (let i = 0; i < this.form.kasir_shifts.length; i++) {
                        const s = this.form.kasir_shifts[i];
                        if (!s.id || !s.nama_shift || !s.jam_mulai || !s.jam_akhir) {
                            this.modalError = `Pilih Shift #${i + 1} dari daftar master shift terlebih dahulu.`;
                            return;
                        }
                        if (s.jam_mulai === s.jam_akhir) {
                            this.modalError = `Jam selesai pada Shift #${i + 1} tidak boleh sama dengan jam mulai.`;
                            return;
                        }
                    }
                }

                const isEdit = Boolean(this.form.id);
                const url = isEdit ? this.form.update_url : this.storeUrl;
                const method = isEdit ? 'PUT' : 'POST';

                const payload = {
                    name: this.form.name.trim(),
                    email: this.form.email.trim(),
                    phone: this.form.phone.trim(),
                    role: this.form.role,
                    kasir_shifts: this.isKasirRole ? this.form.kasir_shifts.map((s) => ({
                        id: s.id,
                        nama_shift: s.nama_shift,
                        jam_mulai: s.jam_mulai,
                        jam_akhir: s.jam_akhir
                    })) : [],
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
            }
        }"
        @keydown.escape.window="closeModal(); closeDeleteModal();"
        class="space-y-6"
    >

        {{-- Header --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-slate-200/80">
            <div>
                <h1 class="font-sans text-2xl sm:text-3xl font-extrabold text-[#1B3800] tracking-tight">Manajemen Akun</h1>
                <p class="mt-0.5 font-body text-xs text-slate-500">Tambah, edit, atau hapus akun pengguna serta atur jadwal shift untuk akun Kasir</p>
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

        {{-- Filter & Pencarian --}}
        <div class="rounded-2xl border border-slate-200 bg-white p-3.5 flex flex-col sm:flex-row gap-3 items-stretch sm:items-center justify-between">
            <div class="relative flex-1">
                <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none">
                    <iconify-icon icon="lucide:search" width="16" height="16" class="block"></iconify-icon>
                </span>
                <input
                    x-model="search"
                    type="search"
                    placeholder="Cari nama, email, atau nomor HP..."
                    class="w-full pl-9 pr-4 py-2 rounded-full bg-[#F4F6EE] text-xs text-[#333333] placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-[#94DD22]"
                >
            </div>

            <div class="relative w-full sm:w-52 shrink-0">
                <select
                    x-model="roleFilter"
                    aria-label="Filter Role"
                    class="w-full appearance-none pl-4 pr-9 py-2 rounded-full bg-[#F4F6EE] font-sans text-xs font-semibold text-[#1B3800] focus:outline-none focus:ring-2 focus:ring-[#94DD22] cursor-pointer"
                >
                    <option value="all">Semua Role</option>
                    @foreach ($roles as $role)
                        <option value="{{ $role }}">{{ $role }}</option>
                    @endforeach
                </select>
                <span class="absolute right-3 top-1/2 -translate-y-1/2 text-[#1B3800] pointer-events-none">
                    <iconify-icon icon="lucide:chevron-down" width="15" height="15" class="block"></iconify-icon>
                </span>
            </div>
            @include('partials.view-mode-toggle', ['model' => 'viewMode', 'label' => 'Tampilan daftar akun'])
        </div>

        {{-- Tabel Daftar Akun --}}
        <div x-show="viewMode === 'table'" class="rounded-2xl border border-slate-200 bg-white overflow-x-auto">
            <table class="w-full text-left border-collapse min-w-[680px]">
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
                                <div class="flex items-center gap-2 flex-wrap">
                                    <p class="font-sans text-sm font-bold text-[#1B3800]" x-text="acc.name"></p>
                                    <span x-show="acc.is_self" class="px-2 py-0.5 rounded-full bg-[#D7F59E] text-[#1B3800] font-sans text-[10px] font-extrabold">Anda</span>
                                </div>
                                <p class="font-body text-xs text-slate-400 mt-0.5" x-text="acc.phone ? `${acc.email} · ${acc.phone}` : acc.email"></p>
                            </td>
                            <td class="py-4 px-4">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <span class="font-sans text-xs font-bold text-[#1B3800]" x-text="acc.role"></span>
                                    <template x-for="(s, sIdx) in (acc.kasir_shifts || [])" :key="`badge-${acc.id}-${sIdx}`">
                                        <span
                                            x-show="acc.role === 'Kasir'"
                                            class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-[#F4F6EE] border border-[#C3E69A] text-[10px] font-semibold text-[#1B3800]"
                                            x-text="`${s.nama_shift} (${s.jam_mulai}–${s.jam_akhir})`"
                                        ></span>
                                    </template>
                                </div>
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
                        <td colspan="4" class="py-10 px-6 text-center text-slate-400">
                            <span x-show="accounts.length === 0">Belum ada data akun pengguna di database.</span>
                            <span x-show="accounts.length > 0">Tidak ada akun yang cocok dengan filter pencarian.</span>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        {{-- Mode Kartu Grid Daftar Akun --}}
        <div x-cloak x-show="viewMode === 'grid'" class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
            <template x-for="acc in filteredAccounts" :key="`card-${acc.id}`">
                <article class="rounded-2xl border border-slate-200 bg-white p-4 sm:p-5 flex flex-col justify-between gap-3.5 hover:border-[#C3E69A] transition-colors shadow-2xs">
                    <div class="space-y-2.5">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <div class="flex items-center gap-1.5 flex-wrap">
                                    <h3 class="font-sans text-sm font-extrabold text-[#1B3800]" x-text="acc.name"></h3>
                                    <span x-show="acc.is_self" class="px-2 py-0.5 rounded-full bg-[#D7F59E] text-[#1B3800] font-sans text-[10px] font-extrabold">Anda</span>
                                </div>
                                <p class="font-body text-[11px] text-slate-500 truncate mt-0.5" x-text="acc.phone ? `${acc.email} ? ${acc.phone}` : acc.email"></p>
                            </div>
                            <span
                                :class="acc.status === 'Aktif' ? 'bg-[#D7F59E] text-[#1B3800]' : 'bg-slate-100 text-slate-500'"
                                class="px-3 py-0.5 rounded-full text-[11px] font-bold shrink-0"
                                x-text="acc.status"
                            ></span>
                        </div>
                        <div class="flex flex-wrap items-center gap-1.5">
                            <span class="px-2.5 py-0.5 rounded-full bg-[#F4F6EE] text-[#1B3800] font-sans text-[11px] font-bold" x-text="acc.role"></span>
                            <template x-for="(s, sIdx) in (acc.kasir_shifts || [])" :key="`card-badge-${acc.id}-${sIdx}`">
                                <span
                                    x-show="acc.role === 'Kasir'"
                                    class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-[#F4F6EE] border border-[#C3E69A] text-[10px] font-semibold text-[#1B3800]"
                                    x-text="`${s.nama_shift} (${s.jam_mulai}?${s.jam_akhir})`"
                                ></span>
                            </template>
                        </div>
                    </div>
                    <div class="pt-3 border-t border-slate-100 flex items-center gap-2">
                        <button
                            @click="openEdit(acc)"
                            type="button"
                            class="flex-1 py-2 px-4 rounded-full border border-slate-200 hover:bg-[#F4F6EE] active:bg-[#D7F59E] active:scale-95 text-[#1B3800] font-sans text-xs font-bold transition-all cursor-pointer"
                        >
                            Edit
                        </button>
                        <button
                            @click="openDelete(acc)"
                            :disabled="acc.is_self"
                            :title="acc.is_self ? 'Akun sendiri tidak dapat dihapus' : 'Hapus akun'"
                            type="button"
                            class="px-4 py-2 rounded-full border border-red-200 hover:bg-red-50 active:bg-red-100 active:scale-95 text-red-600 font-sans text-xs font-bold transition-all disabled:opacity-35 disabled:cursor-not-allowed cursor-pointer"
                        >
                            Hapus
                        </button>
                    </div>
                </article>
            </template>
            <div x-cloak x-show="filteredAccounts.length === 0" class="md:col-span-2 xl:col-span-3 rounded-2xl border border-dashed border-slate-200 bg-white py-10 px-6 text-center text-xs text-slate-400">
                <span x-show="accounts.length === 0">Belum ada data akun pengguna di database.</span>
                <span x-show="accounts.length > 0">Tidak ada akun yang cocok dengan filter pencarian.</span>
            </div>
        </div>

        {{-- Kelola Shift Kasir --}}
        <div id="kelola-shift-kasir" class="rounded-2xl border border-[#C3E69A] bg-white p-4 sm:p-5 space-y-4 shadow-2xs">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div>
                    <h2 class="font-sans text-sm font-extrabold text-[#1B3800]">Kelola Shift Kasir</h2>
                    <p class="mt-0.5 font-body text-[11px] text-slate-500">
                        Input, edit, atau hapus master shift (Nama Shift, Jam Mulai, Jam Selesai). Shift yang tersedia akan muncul saat menambah atau mengedit akun ber-role Kasir.
                    </p>
                </div>
                <span class="font-sans text-[11px] font-bold text-[#1B3800] bg-[#F4F6EE] rounded-full px-3 py-1 self-start sm:self-auto" x-text="`${shifts.length} shift tersedia`"></span>
            </div>

            <div x-cloak x-show="shiftError !== ''" class="rounded-xl bg-red-50 border border-red-200 px-3.5 py-2 font-body text-xs font-semibold text-red-700" x-text="shiftError"></div>

            <div class="rounded-2xl border border-slate-200 bg-[#F8FAF4] p-3.5 sm:p-4 space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h3 class="font-sans text-xs font-extrabold text-[#1B3800]" x-text="isEditingShift ? `Edit Shift #${shiftForm.id}` : 'Tambah Shift Baru'"></h3>
                    <button
                        x-cloak x-show="isEditingShift"
                        @click="startCreateShift()"
                        :disabled="shiftSubmitting"
                        type="button"
                        class="font-sans text-[11px] font-bold text-slate-500 hover:text-[#1B3800] underline cursor-pointer"
                    >
                        Batal Edit
                    </button>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-4 gap-3 items-end">
                    <div class="sm:col-span-2">
                        <label class="block font-sans text-[11px] font-bold uppercase tracking-wider text-[#1B3800] mb-1">Nama Shift <span class="text-red-600">*</span></label>
                        <input
                            x-model="shiftForm.nama_shift"
                            type="text"
                            placeholder="Contoh: Shift Pagi"
                            maxlength="100"
                            class="w-full px-3.5 py-2.5 rounded-xl bg-white border border-slate-200/80 text-xs font-semibold text-[#1B3800] focus:outline-none focus:ring-2 focus:ring-[#94DD22]"
                        >
                    </div>
                    <div>
                        <label class="block font-sans text-[11px] font-bold uppercase tracking-wider text-[#1B3800] mb-1">Jam Mulai <span class="text-red-600">*</span></label>
                        <input
                            x-model="shiftForm.jam_mulai"
                            type="time"
                            class="w-full px-3.5 py-2.5 rounded-xl bg-white border border-slate-200/80 text-xs font-semibold text-[#1B3800] focus:outline-none focus:ring-2 focus:ring-[#94DD22]"
                        >
                    </div>
                    <div>
                        <label class="block font-sans text-[11px] font-bold uppercase tracking-wider text-[#1B3800] mb-1">Jam Selesai <span class="text-red-600">*</span></label>
                        <input
                            x-model="shiftForm.jam_akhir"
                            type="time"
                            class="w-full px-3.5 py-2.5 rounded-xl bg-white border border-slate-200/80 text-xs font-semibold text-[#1B3800] focus:outline-none focus:ring-2 focus:ring-[#94DD22]"
                        >
                    </div>
                </div>

                <div class="flex justify-end">
                    <button
                        @click="saveShift()"
                        :disabled="shiftSubmitting"
                        type="button"
                        class="px-4 py-2 rounded-full bg-[#1B3800] hover:bg-[#274f02] text-white font-sans text-xs font-bold transition-colors disabled:opacity-50 cursor-pointer"
                    >
                        <span x-text="shiftSubmitting ? 'Menyimpan...' : (isEditingShift ? 'Simpan Perubahan' : '+ Simpan Shift')"></span>
                    </button>
                </div>
            </div>

            <div class="overflow-x-auto rounded-2xl border border-slate-200">
                <table class="w-full text-left border-collapse min-w-[540px]">
                    <thead>
                        <tr class="bg-[#F4F6EE] text-[#1B3800] font-sans text-[11px] font-bold uppercase tracking-wider">
                            <th class="py-2.5 px-4">Nama Shift</th>
                            <th class="py-2.5 px-4">Jam Mulai</th>
                            <th class="py-2.5 px-4">Jam Selesai</th>
                            <th class="py-2.5 px-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 font-body text-xs">
                        <template x-for="shift in availableShifts" :key="`master-shift-${shift.id}`">
                            <tr :class="isEditingShift && Number(shiftForm.id) === Number(shift.id) ? 'bg-[#F4F9EC]' : 'bg-white'">
                                <td class="py-2.5 px-4 font-sans font-bold text-[#1B3800]" x-text="shift.nama_shift"></td>
                                <td class="py-2.5 px-4 text-slate-600" x-text="shift.jam_mulai"></td>
                                <td class="py-2.5 px-4 text-slate-600" x-text="shift.jam_akhir"></td>
                                <td class="py-2.5 px-4 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5">
                                        <button
                                            @click="startEditShift(shift)"
                                            type="button"
                                            class="px-3 py-1 rounded-full border border-slate-200 hover:bg-[#F4F6EE] text-[#1B3800] font-sans text-[11px] font-bold transition-colors cursor-pointer"
                                        >
                                            Edit
                                        </button>
                                        <button
                                            @click="deleteShift(shift)"
                                            :disabled="shiftDeletingId === shift.id"
                                            type="button"
                                            class="px-3 py-1 rounded-full border border-red-200 hover:bg-red-50 text-red-600 font-sans text-[11px] font-bold transition-colors disabled:opacity-40 cursor-pointer"
                                        >
                                            Hapus
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        </template>
                        <tr x-cloak x-show="shifts.length === 0">
                            <td colspan="4" class="py-8 px-4 text-center text-slate-400">
                                Belum ada master shift. Tambahkan shift baru menggunakan form di atas.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Modal Tambah / Edit Akun --}}
        <template x-teleport="body">
            <div x-cloak x-show="modalOpen" x-transition.opacity.duration.200ms class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/45 backdrop-blur-xs">
                <div
                    x-show="modalOpen"
                    x-transition.scale.95.duration.220ms
                    @click.outside="closeModal()"
                    class="w-full max-w-lg max-h-[92vh] overflow-y-auto rounded-3xl bg-white p-6 shadow-xl space-y-5"
                >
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
                                class="w-full px-4 py-2.5 rounded-full bg-[#F4F6EE] border border-slate-200/80 text-xs text-[#1B3800] placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-[#94DD22]"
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
                                class="w-full px-4 py-2.5 rounded-full bg-[#F4F6EE] border border-slate-200/80 text-xs text-[#1B3800] placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-[#94DD22]"
                            >
                        </div>

                        <div>
                            <label class="block font-sans text-xs font-bold text-[#1B3800] mb-1.5">Nomor HP <span class="font-normal text-slate-400">(opsional)</span></label>
                            <input
                                x-model="form.phone"
                                type="text"
                                maxlength="30"
                                placeholder="Contoh: 081234567890"
                                class="w-full px-4 py-2.5 rounded-full bg-[#F4F6EE] border border-slate-200/80 text-xs text-[#1B3800] placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-[#94DD22]"
                            >
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block font-sans text-xs font-bold text-[#1B3800] mb-1.5">Role</label>
                                <div class="relative">
                                    <select
                                        x-model="form.role"
                                        :disabled="form.is_self"
                                        class="w-full appearance-none pl-4 pr-9 py-2.5 rounded-full bg-[#F4F6EE] border border-slate-200/80 font-sans text-xs font-semibold text-[#1B3800] focus:outline-none focus:ring-2 focus:ring-[#94DD22] disabled:opacity-60 disabled:cursor-not-allowed cursor-pointer"
                                    >
                                        @foreach ($roles as $role)
                                            <option value="{{ $role }}">{{ $role }}</option>
                                        @endforeach
                                    </select>
                                    <span class="absolute right-3.5 top-1/2 -translate-y-1/2 text-slate-500 pointer-events-none">
                                        <iconify-icon icon="lucide:chevron-down" width="14" height="14" class="block"></iconify-icon>
                                    </span>
                                </div>
                            </div>

                            <div>
                                <label class="block font-sans text-xs font-bold text-[#1B3800] mb-1.5">Status</label>
                                <div class="relative">
                                    <select
                                        x-model="form.status"
                                        :disabled="form.is_self"
                                        class="w-full appearance-none pl-4 pr-9 py-2.5 rounded-full bg-[#F4F6EE] border border-slate-200/80 font-sans text-xs font-semibold text-[#1B3800] focus:outline-none focus:ring-2 focus:ring-[#94DD22] disabled:opacity-60 disabled:cursor-not-allowed cursor-pointer"
                                    >
                                        <option value="Aktif">Aktif</option>
                                        <option value="Nonaktif">Nonaktif</option>
                                    </select>
                                    <span class="absolute right-3.5 top-1/2 -translate-y-1/2 text-slate-500 pointer-events-none">
                                        <iconify-icon icon="lucide:chevron-down" width="14" height="14" class="block"></iconify-icon>
                                    </span>
                                </div>
                            </div>
                        </div>

                        <p x-show="form.is_self" class="text-[11px] text-slate-500 -mt-2">
                            Peran dan status akun Anda sendiri tidak dapat diubah dari sini.
                        </p>

                        {{-- Jadwal Shift Kasir (muncul otomatis saat memilih Role Kasir) --}}
                        <div x-cloak x-show="isKasirRole" x-transition class="rounded-2xl border-2 border-[#94DD22] bg-white p-4 space-y-3">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <h4 class="font-sans text-sm font-extrabold text-[#1B3800]">Jadwal Shift Kasir</h4>
                                    <p class="mt-0.5 font-body text-[11px] text-slate-500 leading-relaxed">
                                        Pilih master shift yang tersedia (bisa lebih dari 1). Perubahan pada master shift di panel <strong>Kelola Shift Kasir</strong> akan langsung muncul di sini.
                                    </p>
                                </div>
                                <button
                                    x-cloak x-show="shifts.length > 0 && form.kasir_shifts.length < shifts.length"
                                    @click="addShiftRow()"
                                    type="button"
                                    class="px-3.5 py-1.5 rounded-full bg-[#5C6E52] hover:bg-[#495941] text-white font-sans text-xs font-bold inline-flex items-center gap-1 transition-colors shrink-0 cursor-pointer whitespace-nowrap"
                                >
                                    <span>+ Tambah Shift</span>
                                </button>
                            </div>

                            <div class="space-y-3">
                                <template x-for="(shiftItem, idx) in form.kasir_shifts" :key="`shift-row-${idx}`">
                                    <div class="rounded-2xl border border-slate-200 bg-white p-4 space-y-2.5">
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="font-sans text-[11px] font-bold uppercase tracking-wider text-slate-500" x-text="`SHIFT #${idx + 1}`"></span>
                                            <button
                                                @click="removeShiftRow(idx)"
                                                type="button"
                                                class="inline-flex items-center gap-1 font-sans text-xs font-bold text-red-600 hover:text-red-700 cursor-pointer"
                                            >
                                                <iconify-icon icon="lucide:trash-2" width="13" height="13" class="block"></iconify-icon>
                                                <span>Hapus</span>
                                            </button>
                                        </div>

                                        <div>
                                            <label class="block font-sans text-xs font-bold text-[#1B3800] mb-1.5">Pilih Shift <span class="text-red-600">*</span></label>
                                            <div class="relative">
                                                <select
                                                    x-model.number="shiftItem.id"
                                                    @change="applySelectedShift(idx)"
                                                    required
                                                    class="w-full appearance-none pl-4 pr-9 py-2.5 rounded-full bg-[#F4F6EE] border border-slate-200/80 font-sans text-xs font-semibold text-[#1B3800] focus:outline-none focus:ring-2 focus:ring-[#94DD22] cursor-pointer"
                                                >
                                                    <template x-for="master in availableShifts" :key="`shift-opt-${idx}-${master.id}`">
                                                        <option :value="Number(master.id)" x-text="`${master.nama_shift} (${master.jam_mulai}–${master.jam_akhir} WIB)`"></option>
                                                    </template>
                                                </select>
                                                <span class="absolute right-3.5 top-1/2 -translate-y-1/2 text-slate-500 pointer-events-none">
                                                    <iconify-icon icon="lucide:chevron-down" width="14" height="14" class="block"></iconify-icon>
                                                </span>
                                            </div>
                                        </div>

                                        <div class="flex flex-wrap items-center gap-2 font-body text-[11px] text-slate-500">
                                            <span class="rounded-full bg-[#F4F6EE] px-2.5 py-0.5 font-semibold text-[#1B3800]" x-text="`Mulai ${shiftItem.jam_mulai}`"></span>
                                            <span class="rounded-full bg-[#F4F6EE] px-2.5 py-0.5 font-semibold text-[#1B3800]" x-text="`Selesai ${shiftItem.jam_akhir}`"></span>
                                        </div>
                                    </div>
                                </template>

                                <div x-cloak x-show="shifts.length === 0" class="rounded-xl border border-dashed border-amber-300 bg-amber-50 py-4 px-3 text-center text-[11px] text-amber-800">
                                    Belum ada master shift. Tambahkan shift terlebih dahulu di panel <strong>Kelola Shift Kasir</strong> di atas.
                                </div>
                                <div x-cloak x-show="shifts.length > 0 && form.kasir_shifts.length === 0" class="rounded-xl border border-dashed border-slate-200 py-4 px-3 text-center text-[11px] text-slate-400">
                                    Belum ada jadwal shift dipilih. Klik <strong>+ Tambah Shift</strong> di atas untuk memilih master shift.
                                </div>
                            </div>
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
                                class="w-full px-4 py-2.5 rounded-full bg-[#F4F6EE] border border-slate-200/80 text-xs text-[#1B3800] placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-[#94DD22]"
                            >
                        </div>

                        <div class="pt-2 flex items-center justify-end gap-2">
                            <button @click="closeModal()" :disabled="submitting" type="button" class="px-5 py-2.5 rounded-full border border-slate-200 font-sans text-xs font-bold text-[#1B3800] hover:bg-slate-50 disabled:opacity-50 cursor-pointer">
                                Batal
                            </button>
                            <button type="submit" :disabled="submitting" class="px-6 py-2.5 rounded-full bg-[#94DD22] hover:bg-[#83CA10] disabled:opacity-50 font-sans text-xs font-extrabold text-[#1B3800] cursor-pointer" x-text="submitting ? 'Menyimpan...' : 'Simpan Akun'">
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
                        <button @click="confirmDelete()" :disabled="deleting" type="button" class="py-2.5 rounded-full bg-red-600 hover:bg-red-700 text-white font-sans text-xs font-bold disabled:opacity-50 cursor-pointer" x-text="deleting ? 'Menghapus...' : 'Ya, Hapus'">
                            Ya, Hapus
                        </button>
                    </div>
                </div>
            </div>
        </template>

        {{-- Toast --}}
        <template x-teleport="body">
            <div x-cloak x-show="toast !== ''" x-transition class="fixed bottom-5 right-5 z-50 px-5 py-3 rounded-2xl bg-[#1B3800] text-white font-sans text-xs font-bold shadow-lg flex items-center gap-2">
                <iconify-icon icon="lucide:check-circle-2" width="16" height="16" class="text-[#94DD22]"></iconify-icon>
                <span x-text="toast"></span>
            </div>
        </template>
    </div>
@endsection
